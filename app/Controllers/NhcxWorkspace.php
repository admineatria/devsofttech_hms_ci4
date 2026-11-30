<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * NhcxWorkspace
 *
 * Server-to-server proxy & controller for the NHCX / PMJAY Insurance Workspace
 * and Pre-Authorization / Enhancement / Claim Wizard.
 *
 * Keeps the ABDM Bridge Bearer token strictly on the server while proxying
 * workspace listing, case snapshots/history, KYC verification, document uploads,
 * FHIR record sharing, and wizard save/submit operations to:
 *   <BRIDGE_ORIGIN>/api/v3/nhcx/*
 */
class NhcxWorkspace extends BaseController
{
    private const ALLOWED_WORKSPACE_PARAMS = [
        'scheme',
        'filter',
        'q',
        'status',
        'smart',
        'age_op',
        'age_days',
        'date_from',
        'date_to',
    ];

    /**
     * Renders the NHCX / PMJAY Insurance Workspace SPA view
     * (loaded inside HIMS SPA via load_form()).
     *
     * Route: GET nhcx/workspace
     */
    public function index()
    {
        $denied = $this->authorizeAccess(false);
        if ($denied !== null) {
            return $denied;
        }

        $cfg = $this->resolveBridgeConfig();

        return view('nhcx/workspace', [
            'isConfigured' => $cfg['token'] !== '',
            'bridgeOrigin' => $cfg['origin'],
        ]);
    }

    /**
     * Route: GET nhcx/api/workspace
     * Proxies: GET /api/v3/nhcx/workspace
     */
    public function workspaceJson(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $params = [];
        foreach (self::ALLOWED_WORKSPACE_PARAMS as $key) {
            $val = trim((string) ($this->request->getGet($key) ?? ''));
            if ($val !== '') {
                $params[$key] = $val;
            }
        }

        $path = '/api/v3/nhcx/workspace';
        if ($params !== []) {
            $path .= '?' . http_build_query($params);
        }

        return $this->proxyJsonRequest('GET', $path);
    }

    /**
     * Route: GET nhcx/api/case/(:num)/snapshot
     * Proxies: GET /api/v3/nhcx/case/{id}/snapshot
     */
    public function caseSnapshot(int $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        return $this->proxyJsonRequest('GET', '/api/v3/nhcx/case/' . $id . '/snapshot');
    }

    /**
     * Route: GET nhcx/api/case/(:num)/history
     * Proxies: GET /api/v3/nhcx/case/{id}/history
     */
    public function caseHistory(int $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        return $this->proxyJsonRequest('GET', '/api/v3/nhcx/case/' . $id . '/history');
    }

    /**
     * Route: POST nhcx/api/case/(:num)/discard
     * Proxies: POST /api/v3/nhcx/case/{id}/discard
     */
    public function caseDiscard(int $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $id . '/discard', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:num)/kyc/search
     * Proxies: POST /api/v3/nhcx/case/{id}/kyc/search
     */
    public function kycSearch(int $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $id . '/kyc/search', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:num)/kyc/otp/generate
     * Proxies: POST /api/v3/nhcx/case/{id}/kyc/otp/generate
     */
    public function kycOtpGenerate(int $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $id . '/kyc/otp/generate', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:num)/kyc/otp/verify
     * Proxies: POST /api/v3/nhcx/case/{id}/kyc/otp/verify
     */
    public function kycOtpVerify(int $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $id . '/kyc/otp/verify', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:num)/kyc/direct
     * Proxies: POST /api/v3/nhcx/case/{id}/kyc/direct
     *
     * Supports BOTH JSON and multipart/form-data (with optional uploaded consent_file).
     */
    public function kycDirect(int $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $contentType = strtolower($this->request->getHeaderLine('Content-Type'));
        $consentFile = $this->request->getFile('consent_file');
        $isMultipart = str_contains($contentType, 'multipart/form-data')
            || ($consentFile !== null && $consentFile->getError() !== UPLOAD_ERR_NO_FILE);

        if ($isMultipart) {
            $postFields = $this->flattenMultipartFields($this->stripCsrfFields((array) ($this->request->getPost() ?? [])));

            if ($consentFile !== null && $consentFile->getError() !== UPLOAD_ERR_NO_FILE) {
                if (! $consentFile->isValid() || $consentFile->hasMoved()) {
                    return $this->jsonError(422, 'Invalid consent_file upload: ' . $consentFile->getErrorString());
                }

                $postFields['consent_file'] = new \CURLFile(
                    $consentFile->getTempName(),
                    $consentFile->getClientMimeType() ?: 'application/octet-stream',
                    $consentFile->getClientName()
                );
            }

            return $this->proxyMultipartRequest('/api/v3/nhcx/case/' . $id . '/kyc/direct', $postFields);
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $id . '/kyc/direct', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:num)/documents/upload
     * Proxies: POST /api/v3/nhcx/case/{id}/documents/upload
     *
     * Multipart/form-data: file, doc_code, doc_title, stage
     */
    public function uploadDocument(int $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $file = $this->request->getFile('file');
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return $this->jsonError(422, 'Document file is required.');
        }

        if (! $file->isValid() || $file->hasMoved()) {
            return $this->jsonError(422, 'Invalid document upload: ' . $file->getErrorString());
        }

        $postFields = $this->flattenMultipartFields($this->stripCsrfFields((array) ($this->request->getPost() ?? [])));
        $postFields['doc_code']  = (string) ($this->request->getPost('doc_code') ?? $postFields['doc_code'] ?? '');
        $postFields['doc_title'] = (string) ($this->request->getPost('doc_title') ?? $postFields['doc_title'] ?? '');
        $postFields['stage']     = (string) ($this->request->getPost('stage') ?? $postFields['stage'] ?? '');
        $postFields['file']      = new \CURLFile(
            $file->getTempName(),
            $file->getClientMimeType() ?: 'application/octet-stream',
            $file->getClientName()
        );

        return $this->proxyMultipartRequest('/api/v3/nhcx/case/' . $id . '/documents/upload', $postFields);
    }

    /**
     * Route: POST nhcx/api/case/(:num)/share-fhir-record
     * Proxies: POST /api/v3/nhcx/case/{id}/share-fhir-record
     */
    public function shareFhirRecord(int $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $id . '/share-fhir-record', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:num)/wizard/save
     * Proxies: POST /api/v3/nhcx/case/{id}/wizard/save
     *
     * Server-side guardrail: if mode is 'preauth' or 'enhancement', strip
     * 'discharge_date' and 'treatment_stage_at_discharge' from the forwarded JSON payload.
     */
    public function wizardSave(int $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $payload = $this->readRequestPayload();
        $mode    = strtolower(trim((string) ($payload['mode'] ?? '')));

        if (in_array($mode, ['preauth', 'enhancement'], true)) {
            unset($payload['discharge_date'], $payload['treatment_stage_at_discharge']);
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $id . '/wizard/save', $payload);
    }

    /**
     * Checks authenticated access for TPA / Billing / ABDM / Admin staff.
     */
    private function authorizeAccess(bool $asJson): ?ResponseInterface
    {
        $user = function_exists('auth') ? auth()->user() : null;
        if (! $user) {
            if ($asJson) {
                return $this->jsonError(401, 'Authentication required.');
            }

            return redirect()->to('/login');
        }

        $isAdmin = method_exists($user, 'inGroup') && $user->inGroup('superadmin', 'admin', 'developer');
        $allowed = $isAdmin;

        if (! $allowed && method_exists($user, 'can')) {
            foreach ([
                'billing.access',
                'billing.ipd.access',
                'billing.ipd.invoice',
                'billing.*',
                'abdm.access',
                'abdm.gateway.use',
                'abdm.*',
            ] as $perm) {
                if ($user->can($perm)) {
                    $allowed = true;
                    break;
                }
            }
        }

        if (! $allowed) {
            if ($asJson) {
                return $this->jsonError(403, 'You do not have permission to access the NHCX / PMJAY Workspace.');
            }

            return $this->response->setStatusCode(403)->setBody(
                '<div class="alert alert-danger m-3">You do not have permission to access the NHCX / PMJAY Workspace.</div>'
            );
        }

        return null;
    }

    /**
     * Proxies a GET or JSON POST request to the ABDM Bridge Gateway.
     *
     * @param array<string, mixed>|null $jsonPayload
     */
    private function proxyJsonRequest(string $method, string $path, ?array $jsonPayload = null): ResponseInterface
    {
        $cfg = $this->resolveBridgeConfig();
        if ($cfg['token'] === '') {
            return $this->jsonError(
                503,
                'ABDM Bridge API token is not configured. Configure EATRIA_BRIDGE_TOKEN in Admin → ABDM Gateway Settings or ABDM_BRIDGE_TOKEN in .env.'
            );
        }

        $url = $cfg['origin'] . $path;

        try {
            $client = \Config\Services::curlrequest([
                'timeout' => 25,
                'verify'  => $cfg['ssl_verify'],
            ]);

            $options = [
                'headers' => [
                    'Authorization' => 'Bearer ' . $cfg['token'],
                    'Accept'        => 'application/json',
                ],
                'http_errors' => false,
            ];

            if (strtoupper($method) === 'POST') {
                $options['headers']['Content-Type'] = 'application/json';
                $options['body'] = json_encode(
                    $jsonPayload === null ? new \stdClass() : ($jsonPayload === [] ? new \stdClass() : $jsonPayload),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                $res = $client->post($url, $options);
            } else {
                $res = $client->get($url, $options);
            }

            $statusCode = $res->getStatusCode();
            $body       = (string) $res->getBody();

            return $this->buildProxyResponse($statusCode, $body);
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::proxyJsonRequest] {method} {path} failed: {msg}', [
                'method' => $method,
                'path'   => $path,
                'msg'    => $e->getMessage(),
            ]);

            return $this->jsonError(
                502,
                'Unable to reach ABDM Bridge Gateway. Please verify connectivity and try again.'
            );
        }
    }

    /**
     * Proxies a multipart/form-data POST request (including CURLFile uploads)
     * directly via cURL to the ABDM Bridge Gateway.
     *
     * @param array<string, mixed> $postFields
     */
    private function proxyMultipartRequest(string $path, array $postFields): ResponseInterface
    {
        $cfg = $this->resolveBridgeConfig();
        if ($cfg['token'] === '') {
            return $this->jsonError(
                503,
                'ABDM Bridge API token is not configured. Configure EATRIA_BRIDGE_TOKEN in Admin → ABDM Gateway Settings or ABDM_BRIDGE_TOKEN in .env.'
            );
        }

        $url = $cfg['origin'] . $path;
        $ch  = curl_init($url);
        if ($ch === false) {
            return $this->jsonError(502, 'Failed to initialize HTTP client for ABDM Bridge Gateway.');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => $cfg['ssl_verify'],
            CURLOPT_SSL_VERIFYHOST => $cfg['ssl_verify'] ? 2 : 0,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $cfg['token'],
                'Accept: application/json',
            ],
        ]);

        $body       = curl_exec($ch);
        $curlErr    = curl_error($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $statusCode === 0) {
            log_message('error', '[NhcxWorkspace::proxyMultipartRequest] POST {path} failed: {err}', [
                'path' => $path,
                'err'  => $curlErr !== '' ? $curlErr : 'Unknown cURL error',
            ]);

            return $this->jsonError(
                502,
                'Unable to reach ABDM Bridge Gateway for file upload. Please verify connectivity and try again.'
            );
        }

        return $this->buildProxyResponse($statusCode, (string) $body);
    }

    /**
     * Formats upstream response as JSON and attaches refreshed X-CSRF-TOKEN header
     * so csrf-guard.js stays synchronized across SPA requests.
     */
    private function buildProxyResponse(int $statusCode, string $body): ResponseInterface
    {
        $response = $this->response
            ->setStatusCode($statusCode > 0 ? $statusCode : 502)
            ->setHeader(csrf_header(), csrf_hash())
            ->setContentType('application/json');

        if (trim($body) === '') {
            return $response->setBody(json_encode(['status' => $statusCode >= 200 && $statusCode < 300 ? 'ok' : 'error']));
        }

        return $response->setBody($body);
    }

    private function jsonError(int $statusCode, string $message): ResponseInterface
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setHeader(csrf_header(), csrf_hash())
            ->setJSON([
                'status'    => 'error',
                'message'   => $message,
                'csrf_hash' => csrf_hash(),
            ]);
    }

    /**
     * Reads JSON request body (falling back to POST form fields) and strips CI4 CSRF keys.
     *
     * @return array<string, mixed>
     */
    private function readRequestPayload(): array
    {
        $raw = trim((string) $this->request->getBody());
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $this->stripCsrfFields($decoded);
            }
        }

        $post = $this->request->getPost();
        if (is_array($post) && $post !== []) {
            return $this->stripCsrfFields($post);
        }

        return [];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function stripCsrfFields(array $data): array
    {
        unset($data['csrf_test_name'], $data[csrf_token()]);

        return $data;
    }

    /**
     * Flattens nested array POST fields into bracket-notation keys required by cURL multipart.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private function flattenMultipartFields(array $fields, string $prefix = ''): array
    {
        $out = [];
        foreach ($fields as $key => $value) {
            $fullKey = $prefix === '' ? (string) $key : $prefix . '[' . $key . ']';
            if (is_array($value)) {
                $out += $this->flattenMultipartFields($value, $fullKey);
            } elseif ($value !== null) {
                $out[$fullKey] = (string) $value;
            }
        }

        return $out;
    }

    /**
     * Resolves ABDM Bridge origin URL, Bearer token, and SSL verify flag from
     * hospital_setting DB (authoritative), .env, and Config\AbdmConnector.
     *
     * @return array{origin: string, token: string, ssl_verify: bool}
     */
    private function resolveBridgeConfig(): array
    {
        $dbSettings = $this->loadBridgeDbSettings([
            'EATRIA_BRIDGE_URL',
            'EATRIA_BRIDGE_TOKEN',
            'ABDM_BRIDGE_URL',
            'ABDM_BRIDGE_TOKEN',
            'ABDM_BRIDGE_SSL_VERIFY',
        ]);

        $rawUrl = trim((string) (
            ($dbSettings['EATRIA_BRIDGE_URL'] ?? '') !== '' ? $dbSettings['EATRIA_BRIDGE_URL'] : (
                ($dbSettings['ABDM_BRIDGE_URL'] ?? '') !== '' ? $dbSettings['ABDM_BRIDGE_URL'] : (
                    trim((string) env('ABDM_BRIDGE_URL', '')) !== '' ? env('ABDM_BRIDGE_URL', '') : (
                        trim((string) env('EATRIA_BRIDGE_URL', '')) !== '' ? env('EATRIA_BRIDGE_URL', '') : (
                            config('AbdmConnector')->eatriaBridgeUrl ?? 'https://abdm-bridge.e-atria.in'
                        )
                    )
                )
            )
        ));

        $origin = $this->extractOrigin($rawUrl);

        $rawToken = trim((string) (
            ($dbSettings['EATRIA_BRIDGE_TOKEN'] ?? '') !== '' ? $dbSettings['EATRIA_BRIDGE_TOKEN'] : (
                ($dbSettings['ABDM_BRIDGE_TOKEN'] ?? '') !== '' ? $dbSettings['ABDM_BRIDGE_TOKEN'] : (
                    trim((string) env('ABDM_BRIDGE_TOKEN', '')) !== '' ? env('ABDM_BRIDGE_TOKEN', '') : (
                        trim((string) env('EATRIA_BRIDGE_TOKEN', '')) !== '' ? env('EATRIA_BRIDGE_TOKEN', '') : (
                            config('AbdmConnector')->eatriaBridgeToken ?? ''
                        )
                    )
                )
            )
        ));

        $token = preg_replace('/^Bearer\s+/i', '', trim($rawToken)) ?? '';

        $sslVerify = true;
        $sslRaw    = $dbSettings['ABDM_BRIDGE_SSL_VERIFY'] ?? (string) env('ABDM_BRIDGE_SSL_VERIFY', '');
        if (trim($sslRaw) !== '') {
            $val       = strtolower(trim($sslRaw));
            $sslVerify = ! in_array($val, ['0', 'false', 'off', 'no'], true);
        }

        return [
            'origin'     => $origin,
            'token'      => trim($token),
            'ssl_verify' => $sslVerify,
        ];
    }

    /**
     * @param list<string> $keys
     * @return array<string, string>
     */
    private function loadBridgeDbSettings(array $keys): array
    {
        $result = [];
        try {
            if (! $this->db || ! $this->db->tableExists('hospital_setting')) {
                return $result;
            }

            $fields   = $this->db->getFieldNames('hospital_setting') ?? [];
            $orderCol = in_array('id', $fields, true) ? 'id' : (in_array('s_id', $fields, true) ? 's_id' : null);

            $builder = $this->db->table('hospital_setting')
                ->select('s_name, s_value')
                ->whereIn('s_name', $keys);

            if ($orderCol !== null) {
                $builder->orderBy($orderCol, 'DESC');
            }

            foreach ($builder->get()->getResultArray() as $row) {
                $k = trim((string) ($row['s_name'] ?? ''));
                if ($k !== '' && ! array_key_exists($k, $result)) {
                    $result[$k] = trim((string) ($row['s_value'] ?? ''));
                }
            }
        } catch (\Throwable $e) {
            // Fall back cleanly to .env / Config
        }

        return $result;
    }

    /**
     * Extracts scheme + host (+ optional port) so we always call
     * <origin>/api/v3/nhcx/* regardless of whether the configured URL
     * includes /api or /api/v1/bridge.
     */
    private function extractOrigin(string $rawUrl): string
    {
        $parts = parse_url($rawUrl);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return 'https://abdm-bridge.e-atria.in';
        }

        $origin = $parts['scheme'] . '://' . $parts['host'];
        if (! empty($parts['port'])) {
            $origin .= ':' . (int) $parts['port'];
        }

        return rtrim($origin, '/');
    }
}
