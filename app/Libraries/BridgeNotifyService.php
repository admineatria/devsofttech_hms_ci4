<?php

namespace App\Libraries;

use App\Models\HmisApprovalLogModel;

/**
 * BridgeNotifyService
 *
 * Reusable HTTP client for the e-Atria Bridge Notification & Permission Approval Relay
 * (https://abdm-bridge.e-atria.in).
 *
 * Security rules:
 * - Zero Firebase keys/secrets or Google OAuth credentials in HMIS.
 * - Communicates ONLY with the existing configured Bridge Base URL using the
 *   existing hospital Bearer API Key and optional X-HFR-ID header.
 * - Uses short HTTP timeouts (6s) and catches all network exceptions gracefully so
 *   notification/relay issues never block or crash clinical/billing screens.
 */
class BridgeNotifyService
{
    private const DEFAULT_BASE_URL = 'https://abdm-bridge.e-atria.in';
    private const DEFAULT_TIMEOUT_SEC = 6;
    private const DEFAULT_CONNECT_TIMEOUT_SEC = 4;

    private string $baseOrigin = self::DEFAULT_BASE_URL;
    private string $apiKey = '';
    private string $hfrId = '';
    private bool $sslVerify = true;
    private int $timeoutSec = self::DEFAULT_TIMEOUT_SEC;
    private bool $settingsLoaded = false;

    public function __construct(?int $timeoutSec = null)
    {
        if ($timeoutSec !== null && $timeoutSec >= 2 && $timeoutSec <= 15) {
            $this->timeoutSec = $timeoutSec;
        }
        $this->loadConfig();
    }

    /**
     * Returns true when a Bridge URL and Bearer API key are configured.
     */
    public function isConfigured(): bool
    {
        $this->loadConfig();
        return $this->baseOrigin !== '' && $this->apiKey !== '';
    }

    /**
     * Non-sensitive configuration summary for admin diagnostics UI.
     *
     * @return array<string, mixed>
     */
    public function getConfigurationSummary(): array
    {
        $this->loadConfig();
        return [
            'configured' => $this->isConfigured(),
            'base_url'   => $this->baseOrigin,
            'hfr_id'     => $this->hfrId,
            'has_key'    => $this->apiKey !== '',
        ];
    }

    /**
     * POST /api/v1/hmis/notify/link-user
     * Link, update, or deactivate an HMIS user's Gmail for the mobile app.
     *
     * @return array<string, mixed>
     */
    public function linkUser(
        string $hmisUserId,
        string $userName,
        string $googleEmail,
        string $role = 'staff',
        bool $isActive = true
    ): array {
        $hmisUserId = trim($hmisUserId);
        $userName = trim($userName);
        $googleEmail = strtolower(trim($googleEmail));
        $role = strtolower(trim($role));
        if (! in_array($role, ['admin', 'doctor', 'staff'], true)) {
            $role = 'staff';
        }

        if ($hmisUserId === '' || $googleEmail === '' || ! filter_var($googleEmail, FILTER_VALIDATE_EMAIL)) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Valid HMIS user ID and Google email are required.',
                'data'    => null,
            ];
        }

        return $this->request('POST', '/api/v1/hmis/notify/link-user', [
            'hmis_user_id' => $hmisUserId,
            'user_name'    => $userName !== '' ? $userName : $hmisUserId,
            'google_email' => $googleEmail,
            'role'         => $role,
            'is_active'    => $isActive,
        ]);
    }

    /**
     * POST /api/v1/hmis/notify/send
     * Send an alert, audit log, OTP, or message to google_email, hmis_user_id, or role.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function sendNotification(array $payload): array
    {
        $body = [
            'category'           => (string) ($payload['category'] ?? 'alert'),
            'priority'           => (string) ($payload['priority'] ?? 'normal'),
            'title'              => trim((string) ($payload['title'] ?? '')),
            'body'               => trim((string) ($payload['body'] ?? '')),
            'payload'            => is_array($payload['payload'] ?? null) ? $payload['payload'] : [],
            'expires_in_seconds' => (int) ($payload['expires_in_seconds'] ?? 86400),
        ];

        foreach (['google_email', 'hmis_user_id', 'role'] as $targetKey) {
            if (! empty($payload[$targetKey])) {
                $val = trim((string) $payload[$targetKey]);
                if ($targetKey === 'google_email') {
                    $val = strtolower($val);
                }
                $body[$targetKey] = $val;
            }
        }

        if ($body['title'] === '' || $body['body'] === '') {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Notification title and body are required.',
                'data'    => null,
            ];
        }

        return $this->request('POST', '/api/v1/hmis/notify/send', $body);
    }

    /**
     * Convenience wrapper: send a non-blocking alert to all linked hospital admins.
     *
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    public function sendAdminAlert(
        string $title,
        string $body,
        array $metadata = [],
        string $priority = 'high'
    ): array {
        try {
            if (! $this->isConfigured()) {
                return [
                    'ok'      => false,
                    'status'  => 0,
                    'message' => 'Bridge notify service is not configured.',
                    'data'    => null,
                ];
            }

            return $this->sendNotification([
                'role'               => 'admin',
                'category'           => 'alert',
                'priority'           => in_array($priority, ['high', 'normal'], true) ? $priority : 'high',
                'title'              => $title,
                'body'               => $body,
                'payload'            => $metadata,
                'expires_in_seconds' => 86400,
            ]);
        } catch (\Throwable $e) {
            log_message('warning', '[BridgeNotify] sendAdminAlert failed silently: ' . $e->getMessage());
            return [
                'ok'      => false,
                'status'  => 0,
                'message' => $e->getMessage(),
                'data'    => null,
            ];
        }
    }

    /**
     * POST /api/v1/hmis/permissions/request
     * Request Admin/Doctor approval (with optional 6-digit OTP).
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function requestPermission(array $payload): array
    {
        $body = [
            'requested_by_user_id' => trim((string) ($payload['requested_by_user_id'] ?? '')),
            'requested_by_name'    => trim((string) ($payload['requested_by_name'] ?? '')),
            'approver_role'        => strtolower(trim((string) ($payload['approver_role'] ?? 'admin'))),
            'action_type'          => trim((string) ($payload['action_type'] ?? '')),
            'reference_id'         => trim((string) ($payload['reference_id'] ?? '')),
            'summary'              => trim((string) ($payload['summary'] ?? '')),
            'details'              => is_array($payload['details'] ?? null) ? $payload['details'] : [],
            'expires_in_seconds'   => max(60, min(3600, (int) ($payload['expires_in_seconds'] ?? 300))),
            'generate_otp'         => array_key_exists('generate_otp', $payload) ? (bool) $payload['generate_otp'] : true,
        ];

        if (! empty($payload['approver_email'])) {
            $body['approver_email'] = strtolower(trim((string) $payload['approver_email']));
        }
        if (! empty($payload['approver_user_id'])) {
            $body['approver_user_id'] = trim((string) $payload['approver_user_id']);
        }

        if ($body['action_type'] === '' || $body['summary'] === '') {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'action_type and summary are required.',
                'data'    => null,
            ];
        }

        return $this->request('POST', '/api/v1/hmis/permissions/request', $body);
    }

    /**
     * GET /api/v1/hmis/permissions/{request_uuid}/status
     * Poll approval status from Bridge.
     *
     * @return array<string, mixed>
     */
    public function getPermissionStatus(string $requestUuid): array
    {
        $requestUuid = trim($requestUuid);
        if ($requestUuid === '' || preg_match('/^[A-Za-z0-9._-]+$/', $requestUuid) !== 1) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Invalid request_uuid.',
                'data'    => null,
            ];
        }

        return $this->request('GET', '/api/v1/hmis/permissions/' . rawurlencode($requestUuid) . '/status');
    }

    /**
     * POST /api/v1/hmis/permissions/{request_uuid}/verify-otp
     * Verify 6-digit OTP entered at HMIS counter.
     *
     * @return array<string, mixed>
     */
    public function verifyPermissionOtp(string $requestUuid, string $otp, ?string $note = null): array
    {
        $requestUuid = trim($requestUuid);
        $otp = preg_replace('/\D+/', '', trim($otp)) ?? '';

        if ($requestUuid === '' || preg_match('/^[A-Za-z0-9._-]+$/', $requestUuid) !== 1) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Invalid request_uuid.',
                'data'    => null,
            ];
        }

        if (strlen($otp) !== 6) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Please enter a valid 6-digit OTP.',
                'data'    => null,
            ];
        }

        $body = ['otp' => $otp];
        if ($note !== null && trim($note) !== '') {
            $body['note'] = trim($note);
        }

        return $this->request('POST', '/api/v1/hmis/permissions/' . rawurlencode($requestUuid) . '/verify-otp', $body);
    }

    /**
     * Verify an approval request is approved (double-checking Bridge if still pending locally)
     * and atomically mark it consumed so the approval UUID can only be used once.
     */
    public function consumeApprovedRequest(
        string $requestUuid,
        string $expectedActionType,
        ?string $expectedRefId = null
    ): bool {
        $requestUuid = trim($requestUuid);
        $expectedActionType = trim($expectedActionType);
        if ($requestUuid === '' || $expectedActionType === '') {
            return false;
        }

        $model = new HmisApprovalLogModel();
        $row = $model->findByUuid($requestUuid);
        if ($row === null) {
            return false;
        }

        if (($row['action_type'] ?? '') !== $expectedActionType) {
            return false;
        }

        if ($expectedRefId !== null && trim($expectedRefId) !== '' && (string) ($row['reference_id'] ?? '') !== trim($expectedRefId)) {
            return false;
        }

        if (! empty($row['consumed_at'])) {
            return false;
        }

        $status = strtolower((string) ($row['status'] ?? 'pending'));

        // If still pending locally, double-check live status from Bridge
        if ($status === 'pending') {
            $bridgeRes = $this->getPermissionStatus($requestUuid);
            if (($bridgeRes['ok'] ?? false) === true && is_array($bridgeRes['data'] ?? null)) {
                $data = $bridgeRes['data'];
                $liveStatus = strtolower((string) ($data['status'] ?? 'pending'));
                $updateData = ['status' => $liveStatus];
                if (! empty($data['decided_by_email'])) {
                    $updateData['decided_by_email'] = (string) $data['decided_by_email'];
                }
                if (! empty($data['decision_note'])) {
                    $updateData['decision_note'] = (string) $data['decision_note'];
                }
                if (! empty($data['decided_at'])) {
                    $updateData['decided_at'] = self::normalizeDateTime((string) $data['decided_at']);
                }
                $model->update((int) $row['id'], $updateData);
                $status = $liveStatus;
            }
        }

        if ($status !== 'approved') {
            return false;
        }

        // Reject expired approvals if not already decided before expiry
        if (! empty($row['expires_at']) && empty($row['decided_at'])) {
            $expTs = strtotime((string) $row['expires_at']);
            if ($expTs !== false && $expTs < time()) {
                $model->update((int) $row['id'], ['status' => 'expired']);
                return false;
            }
        }

        return $model->markConsumedAtomically($requestUuid, $expectedActionType, $expectedRefId);
    }

    /**
     * Check whether an approval threshold/gate is configured for a given hospital setting key.
     * Example: MOBILE_APPROVAL_DISCOUNT_LIMIT (in Rs). Returns 0.0 when not set.
     */
    public function getNumericSetting(string $settingKey, float $default = 0.0): float
    {
        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('hospital_setting')) {
                return $default;
            }

            $row = $db->table('hospital_setting')
                ->select('s_value')
                ->where('s_name', $settingKey)
                ->get(1)
                ->getRowArray();

            if (! is_array($row) || trim((string) ($row['s_value'] ?? '')) === '') {
                return $default;
            }

            return max(0.0, (float) $row['s_value']);
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Check whether at least one active mobile approver (e.g. role=admin) is linked in HMIS.
     */
    public function hasActiveApprover(string $role = 'admin'): bool
    {
        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('user_profiles') || ! $db->fieldExists('notify_enabled', 'user_profiles')) {
                return false;
            }

            $count = $db->table('user_profiles')
                ->where('notify_enabled', 1)
                ->where('notify_role', strtolower(trim($role)))
                ->where('notify_google_email IS NOT NULL', null, false)
                ->where('notify_google_email !=', '')
                ->countAllResults();

            return $count > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Normalize ISO-8601 / timestamp strings from Bridge into MySQL DATETIME.
     */
    public static function normalizeDateTime(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        return $ts !== false ? date('Y-m-d H:i:s', $ts) : null;
    }

    /**
     * Perform an HTTP JSON request to the Bridge relay.
     *
     * @param array<string, mixed>|null $jsonBody
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $jsonBody = null): array
    {
        $this->loadConfig(true);

        if ($this->baseOrigin === '' || $this->apiKey === '') {
            return [
                'ok'      => false,
                'status'  => 0,
                'message' => 'Bridge URL or API Key is not configured in HMIS (EATRIA_BRIDGE_URL / EATRIA_BRIDGE_TOKEN).',
                'data'    => null,
            ];
        }

        $url = rtrim($this->baseOrigin, '/') . '/' . ltrim($path, '/');
        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        if ($this->hfrId !== '') {
            $headers[] = 'X-HFR-ID: ' . $this->hfrId;
        }

        $upperMethod = strtoupper($method);

        try {
            $ch = curl_init($url);
            if ($ch === false) {
                throw new \RuntimeException('Failed to initialize cURL.');
            }

            $curlOpts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER         => false,
                CURLOPT_CUSTOMREQUEST  => $upperMethod,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_TIMEOUT        => $this->timeoutSec,
                CURLOPT_CONNECTTIMEOUT => self::DEFAULT_CONNECT_TIMEOUT_SEC,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => $this->sslVerify,
                CURLOPT_SSL_VERIFYHOST => $this->sslVerify ? 2 : 0,
            ];

            if ($jsonBody !== null && $upperMethod !== 'GET') {
                $encoded = json_encode($jsonBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $curlOpts[CURLOPT_POSTFIELDS] = $encoded !== false ? $encoded : '{}';
            }

            curl_setopt_array($ch, $curlOpts);
            $rawBody = curl_exec($ch);
            $curlErrNo = curl_errno($ch);
            $curlErr = curl_error($ch);
            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($rawBody === false || $curlErrNo !== 0) {
                throw new \RuntimeException($curlErr !== '' ? $curlErr : ('cURL error #' . $curlErrNo));
            }

            $rawBody = (string) $rawBody;
            $decoded = json_decode($rawBody, true);

            $isSuccess = $statusCode >= 200 && $statusCode < 300;
            $message = '';
            $data = null;

            if (is_array($decoded)) {
                $data = $decoded['data'] ?? $decoded;
                $message = (string) ($decoded['message'] ?? $decoded['error'] ?? '');
                if (array_key_exists('status', $decoded) && is_bool($decoded['status'])) {
                    $isSuccess = $isSuccess && $decoded['status'];
                }
                if (array_key_exists('success', $decoded) && is_bool($decoded['success'])) {
                    $isSuccess = $isSuccess && $decoded['success'];
                }
            } elseif (! $isSuccess) {
                $message = 'Bridge returned HTTP ' . $statusCode;
            }

            if (! $isSuccess) {
                log_message('warning', sprintf(
                    '[BridgeNotify] %s %s failed (HTTP %d): %s',
                    $upperMethod,
                    $path,
                    $statusCode,
                    $message !== '' ? $message : mb_substr($rawBody, 0, 250)
                ));
            }

            return [
                'ok'      => $isSuccess,
                'status'  => $statusCode,
                'message' => $message !== '' ? $message : ($isSuccess ? 'OK' : 'Bridge request failed'),
                'data'    => $data,
                'raw'     => is_array($decoded) ? $decoded : null,
            ];
        } catch (\Throwable $e) {
            log_message('warning', sprintf(
                '[BridgeNotify] %s %s exception: %s',
                $upperMethod,
                $path,
                $e->getMessage()
            ));

            return [
                'ok'      => false,
                'status'  => 0,
                'message' => 'Unable to reach notification relay: ' . $e->getMessage(),
                'data'    => null,
            ];
        }
    }

    /**
     * Load Bridge Base URL, API Key, HFR ID, and SSL Verify from Config\AbdmConnector, .env, and hospital_setting.
     * Matches EAtriaBridgeConnector precedence so there is only ONE Bridge configuration in HMIS.
     */
    private function loadConfig(bool $refreshDb = false): void
    {
        if ($this->settingsLoaded && ! $refreshDb) {
            return;
        }

        $config = config('AbdmConnector');

        // 1. Config / .env defaults
        $rawUrl = trim((string) (getenv('EATRIA_BRIDGE_URL') ?: ($config->eatriaBridgeUrl ?? self::DEFAULT_BASE_URL)));
        if ($rawUrl === '') {
            $rawUrl = trim((string) (getenv('ABDM_BRIDGE_URL') ?: ($config->abdmBridgeUrl ?? self::DEFAULT_BASE_URL)));
        }

        $rawToken = $this->sanitizeBearerToken((string) (getenv('EATRIA_BRIDGE_TOKEN') ?: ($config->eatriaBridgeToken ?? '')));
        if ($rawToken === '') {
            $rawToken = $this->sanitizeBearerToken((string) (getenv('ABDM_BRIDGE_TOKEN') ?: ($config->abdmBridgeToken ?? '')));
        }

        $rawHfr = trim((string) (getenv('ABDM_HFR_ID') ?: ''));
        $sslVerify = true;
        $envSsl = strtolower(trim((string) (getenv('ABDM_BRIDGE_SSL_VERIFY') ?: '')));
        if ($envSsl !== '') {
            $sslVerify = ! in_array($envSsl, ['0', 'false', 'no', 'off'], true);
        } elseif (defined('ENVIRONMENT') && in_array((string) ENVIRONMENT, ['development', 'testing'], true)) {
            // Respect local dev CA quirks unless explicitly enabled in DB
            $sslVerify = true;
        }

        // 2. hospital_setting DB table (authoritative runtime Admin Panel config, same as EAtriaBridgeConnector)
        try {
            $db = \Config\Database::connect();
            if ($db->tableExists('hospital_setting')) {
                $settingFields = $db->getFieldNames('hospital_setting') ?? [];
                $orderCol = null;
                foreach (['id', 's_id'] as $candidateCol) {
                    if (in_array($candidateCol, $settingFields, true)) {
                        $orderCol = $candidateCol;
                        break;
                    }
                }

                $builder = $db->table('hospital_setting')
                    ->select('s_name, s_value')
                    ->whereIn('s_name', [
                        'EATRIA_BRIDGE_URL',
                        'EATRIA_BRIDGE_TOKEN',
                        'ABDM_BRIDGE_URL',
                        'ABDM_BRIDGE_TOKEN',
                        'ABDM_HFR_ID',
                        'H_HFR_ID',
                        'ABDM_HOSPITAL_HFR_ID',
                        'ABDM_BRIDGE_SSL_VERIFY',
                    ]);

                if ($orderCol !== null) {
                    $builder->orderBy($orderCol, 'DESC');
                }

                $rows = $builder->get()->getResultArray();
                $dbMap = [];
                foreach ($rows as $row) {
                    $k = trim((string) ($row['s_name'] ?? ''));
                    if ($k === '' || array_key_exists($k, $dbMap)) {
                        continue;
                    }
                    $dbMap[$k] = trim((string) ($row['s_value'] ?? ''));
                }

                $dbToken = $this->sanitizeBearerToken((string) ($dbMap['EATRIA_BRIDGE_TOKEN'] ?? ''));
                if ($dbToken === '') {
                    $dbToken = $this->sanitizeBearerToken((string) ($dbMap['ABDM_BRIDGE_TOKEN'] ?? ''));
                }
                if ($dbToken !== '') {
                    $rawToken = $dbToken;
                }

                $dbUrl = (string) ($dbMap['EATRIA_BRIDGE_URL'] ?? $dbMap['ABDM_BRIDGE_URL'] ?? '');
                if ($dbUrl !== '') {
                    $host = strtolower((string) (parse_url($dbUrl, PHP_URL_HOST) ?? ''));
                    if ($host !== '' && ! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
                        $rawUrl = $dbUrl;
                    }
                }

                $dbHfr = (string) ($dbMap['ABDM_HFR_ID'] ?? $dbMap['H_HFR_ID'] ?? $dbMap['ABDM_HOSPITAL_HFR_ID'] ?? '');
                if ($dbHfr !== '') {
                    $rawHfr = $dbHfr;
                }

                if ($envSsl === '' && isset($dbMap['ABDM_BRIDGE_SSL_VERIFY']) && $dbMap['ABDM_BRIDGE_SSL_VERIFY'] !== '') {
                    $dbSsl = strtolower($dbMap['ABDM_BRIDGE_SSL_VERIFY']);
                    $sslVerify = ! in_array($dbSsl, ['0', 'false', 'no', 'off'], true);
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', '[BridgeNotify] loadConfig DB read failed: ' . $e->getMessage());
        }

        $this->baseOrigin = $this->normalizeBaseOrigin($rawUrl);
        $this->apiKey = $rawToken;
        $this->hfrId = $rawHfr;
        $this->sslVerify = $sslVerify;
        $this->settingsLoaded = true;
    }

    /**
     * Strip /api, /api/v1, /api/v1/bridge, /api/v3 suffixes from configured Bridge URL
     * so /api/v1/hmis/* paths are never double-prefixed.
     */
    private function normalizeBaseOrigin(string $url): string
    {
        $url = rtrim(trim($url), '/');
        if ($url === '') {
            return self::DEFAULT_BASE_URL;
        }

        $url = (string) preg_replace('#/api(?:/v[0-9]+(?:/bridge)?)?$#i', '', $url);
        return rtrim($url, '/');
    }

    private function sanitizeBearerToken(string $token): string
    {
        $token = trim($token);
        if ($token === '') {
            return '';
        }

        if (stripos($token, 'Bearer ') === 0) {
            $token = trim(substr($token, 7));
        }

        $token = trim($token, " \t\n\r\0\x0B\"'");
        return (string) preg_replace('/\s+/u', '', $token);
    }
}
