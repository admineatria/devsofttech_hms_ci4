<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Central AI Gateway Client for HMS CI4.
 *
 * Connects to E-Atria Central AI Gateway (default: https://ai.e-atria.net)
 * using the hospital's existing ABDM Bridge Bearer token (EATRIA_BRIDGE_TOKEN / ABDM_BRIDGE_TOKEN).
 */
class AiGatewayService
{
    public const DEFAULT_GATEWAY_URL = 'https://ai.e-atria.net';

    private BaseConnection $db;

    /** @var array<string, string>|null */
    private ?array $settingsCache = null;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function getBaseUrl(): string
    {
        $configured = rtrim($this->readSetting('DIAGNOSIS_AI_SERVER_URL'), '/');
        if ($configured !== '' && ! str_contains($configured, '139.59.13.39')) {
            return $configured;
        }

        $envUrl = rtrim(trim((string) env('EATRIA_AI_GATEWAY_URL', '')), '/');
        if ($envUrl !== '' && ! str_contains($envUrl, '139.59.13.39')) {
            return $envUrl;
        }

        return self::DEFAULT_GATEWAY_URL;
    }

    public function isUsingDefaultUrl(): bool
    {
        return rtrim($this->getBaseUrl(), '/') === self::DEFAULT_GATEWAY_URL;
    }

    public function getAuthToken(): string
    {
        // 1. Primary: ABDM Bridge hospital token (shared authentication)
        foreach (['EATRIA_BRIDGE_TOKEN', 'ABDM_BRIDGE_TOKEN'] as $key) {
            $val = $this->readSetting($key);
            if ($val !== '') {
                return $val;
            }
            $envVal = trim((string) env($key, ''));
            if ($envVal !== '') {
                return $envVal;
            }
        }

        // 2. Fallback: explicit AI override token if configured
        $override = $this->readSetting('DIAGNOSIS_AI_PARSE_TOKEN');
        if ($override !== '') {
            return $override;
        }

        return '';
    }

    public function getAuthSource(): string
    {
        foreach (['EATRIA_BRIDGE_TOKEN', 'ABDM_BRIDGE_TOKEN'] as $key) {
            if ($this->readSetting($key) !== '' || trim((string) env($key, '')) !== '') {
                return 'abdm_bridge';
            }
        }

        if ($this->readSetting('DIAGNOSIS_AI_PARSE_TOKEN') !== '') {
            return 'custom_token';
        }

        return 'missing';
    }

    public function getTimeoutSeconds(): int
    {
        $val = (int) $this->readSetting('DIAGNOSIS_AI_TIMEOUT_SECONDS');
        if ($val < 5 || $val > 180) {
            return 60;
        }
        return $val;
    }

    public function getMaxRetries(): int
    {
        $val = (int) $this->readSetting('DIAGNOSIS_AI_RETRY_ATTEMPTS');
        if ($val < 1 || $val > 5) {
            return 2;
        }
        return $val;
    }

    public function getImagingPromptTemplate(): string
    {
        return $this->readSetting('DIAGNOSIS_AI_IMAGING_PROMPT');
    }

    /**
     * @return array<string, mixed>
     */
    public function health(?string $overrideBaseUrl = null): array
    {
        $base = $overrideBaseUrl !== null && trim($overrideBaseUrl) !== ''
            ? rtrim(trim($overrideBaseUrl), '/')
            : $this->getBaseUrl();

        return $this->requestJson('GET', $base . '/v1/health', [], false, 10, 1);
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyAuth(?string $overrideBaseUrl = null, ?string $overrideToken = null): array
    {
        $base = $overrideBaseUrl !== null && trim($overrideBaseUrl) !== ''
            ? rtrim(trim($overrideBaseUrl), '/')
            : $this->getBaseUrl();

        return $this->requestJson('GET', $base . '/v1/auth/verify', [], true, 15, 1, $overrideToken);
    }

    /**
     * @return array<string, mixed>
     */
    public function getGatewayUsage(): array
    {
        return $this->requestJson('GET', $this->getBaseUrl() . '/v1/usage', [], true, 10, 1);
    }

    /**
     * @return array<string, mixed>
     */
    public function radiologyDiagnosis(
        string $studyName,
        string $filePath,
        string $mime = 'image/jpeg',
        string $patientName = 'Unknown',
        int $patientAge = 0,
        string $patientGender = 'Unknown',
        string $promptOverride = ''
    ): array {
        if (! is_file($filePath)) {
            return ['error' => 'Image file not found: ' . basename($filePath)];
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $isDicom = in_array($ext, ['dcm', 'dicom'], true) || str_contains(strtolower($mime), 'dicom');
        $uploadMime = $isDicom ? 'application/dicom' : ($mime !== '' ? $mime : $this->detectMime($filePath));
        $uploadName = $isDicom ? 'study.dcm' : basename($filePath);

        $res = $this->requestMultipart(
            $this->getBaseUrl() . '/v1/radiology/report',
            [
                'file'                => new \CURLFile($filePath, $uploadMime, $uploadName),
                'patient_name'        => $patientName !== '' ? $patientName : 'Unknown',
                'patient_age'         => (string) max(0, $patientAge),
                'patient_gender'      => $patientGender !== '' ? $patientGender : 'Unknown',
                'clinical_indication' => $studyName !== '' ? $studyName : 'Imaging study',
                'report_prompt'       => $promptOverride,
            ]
        );

        if (! ($res['ok'] ?? false)) {
            return ['error' => (string) ($res['error'] ?? 'AI radiology diagnosis failed.')];
        }

        $data = is_array($res['data'] ?? null) ? $res['data'] : [];
        $report = $data['diagnosis_report'] ?? null;
        if (! is_array($report)) {
            return ['error' => (string) ($data['detail'] ?? 'AI gateway response missing diagnosis_report.')];
        }

        return [
            'provider' => (string) ($data['provider'] ?? 'google-gemini'),
            'model'    => (string) ($data['model'] ?? 'gemini'),
            'report'   => $report,
            'raw'      => $data,
            'error'    => '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dicomPreview(string $filePath): array
    {
        if (! is_file($filePath)) {
            return ['error' => 'DICOM file not found on server.'];
        }

        $token = $this->getAuthToken();
        $url = $this->getBaseUrl() . '/v1/radiology/dicom-preview';
        $attempts = $this->getMaxRetries();
        $lastError = 'DICOM preview request failed.';

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $ch = curl_init($url);
            $headers = ['Accept: image/*'];
            if ($token !== '') {
                $headers[] = 'Authorization: Bearer ' . $token;
            }
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $this->getTimeoutSeconds(),
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_SSL_VERIFYPEER => $this->shouldVerifySsl(),
                CURLOPT_POSTFIELDS     => [
                    'file' => new \CURLFile($filePath, 'application/dicom', basename($filePath)),
                ],
            ]);

            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $contentType = strtolower(trim((string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE)));
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($body !== false && $curlErr === '' && $status >= 200 && $status < 300 && str_starts_with($contentType, 'image/')) {
                return [
                    'bytes' => (string) $body,
                    'mime'  => $contentType,
                    'error' => '',
                ];
            }

            $lastError = $curlErr !== '' ? $curlErr : ('AI gateway HTTP ' . $status);
        }

        return ['error' => $lastError];
    }

    public function ocrFile(string $filePath, string $mime = ''): string
    {
        if (! is_file($filePath)) {
            return '';
        }

        $mime = $mime !== '' ? $mime : $this->detectMime($filePath);
        if (! str_starts_with($mime, 'image/') && $mime !== 'application/pdf') {
            return '';
        }

        $res = $this->requestMultipart(
            $this->getBaseUrl() . '/v1/pathology/ocr',
            [
                'file' => new \CURLFile($filePath, $mime, basename($filePath)),
            ]
        );

        if (! ($res['ok'] ?? false)) {
            return '';
        }

        $data = is_array($res['data'] ?? null) ? $res['data'] : [];
        foreach (['ocr_text', 'text', 'extracted_text'] as $key) {
            $val = trim((string) ($data[$key] ?? ''));
            if ($val !== '') {
                return $val;
            }
        }

        return '';
    }

    /**
     * @return array<string, mixed>
     */
    public function parseLabValues(string $ocrText, string $panelName = ''): array
    {
        $res = $this->requestJson(
            'POST',
            $this->getBaseUrl() . '/v1/pathology/parse-lab-values',
            [
                'ocr_text'   => mb_substr($ocrText, 0, 20000),
                'panel_name' => $panelName,
            ]
        );

        if (! ($res['ok'] ?? false)) {
            return [
                'provider' => 'none',
                'model'    => '',
                'values'   => [],
                'raw'      => [],
                'error'    => (string) ($res['error'] ?? 'AI lab parse failed.'),
            ];
        }

        $data = is_array($res['data'] ?? null) ? $res['data'] : [];
        $values = $data['values'] ?? [];

        return [
            'provider' => (string) ($data['provider'] ?? 'google-gemini'),
            'model'    => (string) ($data['model'] ?? 'gemini'),
            'values'   => is_array($values) ? $values : [],
            'raw'      => $data,
            'error'    => '',
        ];
    }

    /**
     * Single-call multimodal PDF/Image -> OCR + Structured Lab Values.
     *
     * @return array<string, mixed>
     */
    public function extractLabReport(string $filePath, string $panelName = '', string $mime = ''): array
    {
        if (! is_file($filePath)) {
            return ['ok' => false, 'error' => 'File not found.'];
        }

        $mime = $mime !== '' ? $mime : $this->detectMime($filePath);
        $res = $this->requestMultipart(
            $this->getBaseUrl() . '/v1/pathology/extract',
            [
                'file'       => new \CURLFile($filePath, $mime, basename($filePath)),
                'panel_name' => $panelName,
            ]
        );

        if (! ($res['ok'] ?? false)) {
            return ['ok' => false, 'error' => (string) ($res['error'] ?? 'AI lab extraction failed.')];
        }

        $data = is_array($res['data'] ?? null) ? $res['data'] : [];
        return [
            'ok'       => true,
            'provider' => (string) ($data['provider'] ?? 'google-gemini'),
            'model'    => (string) ($data['model'] ?? 'gemini'),
            'ocr_text' => (string) ($data['ocr_text'] ?? ''),
            'values'   => is_array($data['values'] ?? null) ? $data['values'] : [],
            'raw'      => $data,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function transcribeAudio(
        string $filePath,
        string $mime = 'audio/webm',
        string $filename = 'audio.webm',
        string $lang = 'en-IN',
        string $medicalContext = ''
    ): array {
        return $this->requestMultipart(
            $this->getBaseUrl() . '/v1/stt/transcribe',
            [
                'audio'           => new \CURLFile($filePath, $mime, $filename),
                'lang'            => $lang,
                'medical_context' => $medicalContext,
            ],
            45,
            1
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function translateText(string $text, string $targetLang = 'hi'): array
    {
        return $this->requestJson(
            'POST',
            $this->getBaseUrl() . '/v1/opd/translate',
            [
                'text'        => $text,
                'target_lang' => $targetLang,
            ],
            true,
            25,
            1
        );
    }

    public function clinicalDraft(string $prompt, int $maxOutputTokens = 800, bool $jsonMode = false): ?string
    {
        $res = $this->requestJson(
            'POST',
            $this->getBaseUrl() . '/v1/opd/clinical-draft',
            [
                'prompt'            => $prompt,
                'max_output_tokens' => max(64, min(4096, $maxOutputTokens)),
                'json_mode'         => $jsonMode,
            ],
            true,
            40,
            1
        );

        if (! ($res['ok'] ?? false)) {
            return null;
        }

        $text = trim((string) ($res['data']['text'] ?? ''));
        return $text !== '' ? $text : null;
    }

    /**
     * Live Google Search Grounded Indian pharmacy medicine search.
     *
     * @return array<string, mixed>
     */
    public function searchMedicineWithGoogleAi(string $medicineName, string $formulation = '', int $limit = 5): array
    {
        return $this->requestJson(
            'POST',
            $this->getBaseUrl() . '/v1/medicine/google-search',
            [
                'medicine_name' => trim($medicineName),
                'formulation'   => trim($formulation),
                'limit'         => max(1, min(6, $limit)),
            ],
            true,
            45,
            1
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function requestJson(
        string $method,
        string $url,
        array $payload = [],
        bool $withAuth = true,
        ?int $timeout = null,
        ?int $retries = null,
        ?string $overrideToken = null
    ): array {
        $token = $overrideToken !== null && trim($overrideToken) !== ''
            ? trim($overrideToken)
            : ($withAuth ? $this->getAuthToken() : '');

        if ($withAuth && $token === '') {
            return [
                'ok'     => false,
                'status' => 401,
                'error'  => 'ABDM Bridge token not configured. Connect HMS to ABDM Bridge to enable AI.',
            ];
        }

        $timeout = $timeout ?? $this->getTimeoutSeconds();
        $attempts = max(1, $retries ?? $this->getMaxRetries());
        $lastError = 'AI Gateway request failed.';
        $lastStatus = 0;

        for ($i = 1; $i <= $attempts; $i++) {
            $ch = curl_init($url);
            $headers = ['Accept: application/json'];
            if ($token !== '') {
                $headers[] = 'Authorization: Bearer ' . $token;
            }

            $opts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_SSL_VERIFYPEER => $this->shouldVerifySsl(),
            ];

            if (strtoupper($method) === 'POST') {
                $headers[] = 'Content-Type: application/json';
                $opts[CURLOPT_POST] = true;
                $opts[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            $opts[CURLOPT_HTTPHEADER] = $headers;
            curl_setopt_array($ch, $opts);

            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            $lastStatus = $status;

            if ($body === false || $curlErr !== '') {
                $lastError = 'AI Gateway unreachable: ' . $curlErr;
                continue;
            }

            $decoded = json_decode((string) $body, true);
            if ($status >= 200 && $status < 300 && is_array($decoded)) {
                return [
                    'ok'     => true,
                    'status' => $status,
                    'data'   => $decoded,
                ];
            }

            $detail = is_array($decoded) ? trim((string) ($decoded['detail'] ?? $decoded['error'] ?? '')) : '';
            $lastError = $detail !== '' ? $detail : ('AI Gateway HTTP ' . $status . ': ' . mb_substr((string) $body, 0, 200));
            if ($status === 401 || $status === 403 || $status === 400) {
                break; // Do not retry auth or client errors
            }
        }

        return [
            'ok'     => false,
            'status' => $lastStatus,
            'error'  => $lastError,
        ];
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private function requestMultipart(
        string $url,
        array $fields,
        ?int $timeout = null,
        ?int $retries = null
    ): array {
        $token = $this->getAuthToken();
        if ($token === '') {
            return [
                'ok'     => false,
                'status' => 401,
                'error'  => 'ABDM Bridge token not configured. Connect HMS to ABDM Bridge to enable AI.',
            ];
        }

        $timeout = $timeout ?? $this->getTimeoutSeconds();
        $attempts = max(1, $retries ?? $this->getMaxRetries());
        $lastError = 'AI Gateway upload request failed.';
        $lastStatus = 0;

        for ($i = 1; $i <= $attempts; $i++) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_SSL_VERIFYPEER => $this->shouldVerifySsl(),
                CURLOPT_HTTPHEADER     => [
                    'Accept: application/json',
                    'Authorization: Bearer ' . $token,
                ],
                CURLOPT_POSTFIELDS     => $fields,
            ]);

            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            $lastStatus = $status;

            if ($body === false || $curlErr !== '') {
                $lastError = 'AI Gateway unreachable: ' . $curlErr;
                continue;
            }

            $decoded = json_decode((string) $body, true);
            if ($status >= 200 && $status < 300 && is_array($decoded)) {
                return [
                    'ok'     => true,
                    'status' => $status,
                    'data'   => $decoded,
                ];
            }

            $detail = is_array($decoded) ? trim((string) ($decoded['detail'] ?? $decoded['error'] ?? '')) : '';
            $lastError = $detail !== '' ? $detail : ('AI Gateway HTTP ' . $status . ': ' . mb_substr((string) $body, 0, 200));
            if ($status === 401 || $status === 403 || $status === 400) {
                break;
            }
        }

        return [
            'ok'     => false,
            'status' => $lastStatus,
            'error'  => $lastError,
        ];
    }

    private function shouldVerifySsl(): bool
    {
        if (defined('ENVIRONMENT') && in_array((string) ENVIRONMENT, ['development', 'testing'], true)) {
            return false;
        }
        return true;
    }

    private function detectMime(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return match ($ext) {
            'dcm', 'dicom' => 'application/dicom',
            'pdf'          => 'application/pdf',
            'png'          => 'image/png',
            'webp'         => 'image/webp',
            'jpg', 'jpeg'  => 'image/jpeg',
            'webm'         => 'audio/webm',
            'mp3'          => 'audio/mpeg',
            'wav'          => 'audio/wav',
            default        => (string) (@mime_content_type($path) ?: 'application/octet-stream'),
        };
    }

    private function readSetting(string $name): string
    {
        if (defined($name)) {
            $val = trim((string) constant($name));
            if ($val !== '') {
                return $val;
            }
        }

        if ($this->settingsCache === null) {
            $this->settingsCache = [];
            if ($this->db->tableExists('hospital_setting')) {
                $rows = $this->db->table('hospital_setting')
                    ->select('s_name, s_value')
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $k = strtoupper(trim((string) ($row['s_name'] ?? '')));
                    $v = trim((string) ($row['s_value'] ?? ''));
                    if ($k !== '' && $v !== '') {
                        $this->settingsCache[$k] = $v;
                    }
                }
            }
        }

        return $this->settingsCache[strtoupper(trim($name))] ?? '';
    }
}
