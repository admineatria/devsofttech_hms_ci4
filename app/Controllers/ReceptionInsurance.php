<?php

namespace App\Controllers;

use App\Models\NhcxClaimStatusCacheModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * ReceptionInsurance
 *
 * Read-only server-to-server proxy & live status board for PMJAY and Private TPA
 * claim statuses fetched from the ABDM Bridge Gateway, plus an HMAC-SHA256
 * verified webhook endpoint for real-time IPD Current Admissions status badges.
 */
class ReceptionInsurance extends BaseController
{
    private const ALLOWED_SCHEMES = ['ALL', 'PMJAY', 'PRIVATE'];
    private const ALLOWED_BUCKETS = ['all', 'processing', 'under_review', 'queries', 'approved', 'ready', 'settled', 'rejected'];

    /**
     * Renders the read-only Reception & Reporting Live Claim Status Board
     * (loaded inside HIMS SPA via load_form()).
     */
    public function index()
    {
        $denied = $this->authorizeReadOnlyAccess(false);
        if ($denied !== null) {
            return $denied;
        }

        if (hospital_setting_value('HMS_NHCX_ENABLED', '0') !== '1') {
            return '<div class="card border-0 shadow-sm"><div class="card-body py-5 text-center">'
                . '<i class="bi bi-shield-slash fs-1 text-secondary mb-3 d-block"></i>'
                . '<h5 class="fw-bold mb-2">Live Claim Status (NHCX) is Disabled</h5>'
                . '<p class="text-muted mb-0">NHCX integration is currently disabled in Hospital Profile. Enable <strong>NHCX / PMJAY Integration</strong> under <em>Admin &rarr; Hospital Profile</em> when NHCX goes live.</p>'
                . '</div></div>';
        }

        $cfg = $this->resolveBridgeConfig();

        return view('reception/claim_status_board', [
            'bridgePortalUrl' => $cfg['origin'] . '/portal/reception-status',
            'isConfigured'    => $cfg['token'] !== '',
        ]);
    }

    /**
     * Server-to-server proxy for:
     *   GET <BRIDGE_ORIGIN>/api/v3/nhcx/hmis/reception-dashboard?scheme=...&bucket=...&q=...
     *
     * Keeps the Bearer token strictly on the server so remote reception browsers
     * work over HTTPS without exposing credentials.
     */
    public function statusJson(): ResponseInterface
    {
        $denied = $this->authorizeReadOnlyAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        if (hospital_setting_value('HMS_NHCX_ENABLED', '0') !== '1') {
            return $this->response->setJSON([
                'status'       => 'disabled',
                'unread_count' => 0,
                'summary'      => ['queries_pending' => 0],
            ]);
        }

        $cfg = $this->resolveBridgeConfig();
        if ($cfg['token'] === '') {
            return $this->response
                ->setStatusCode(503)
                ->setJSON([
                    'status'  => 'error',
                    'message' => 'ABDM Bridge API token is not configured. Configure EATRIA_BRIDGE_TOKEN in Admin → ABDM Gateway Settings or ABDM_BRIDGE_TOKEN in .env.',
                ]);
        }

        $scheme = strtoupper(trim((string) ($this->request->getGet('scheme') ?? 'ALL')));
        if (! in_array($scheme, self::ALLOWED_SCHEMES, true)) {
            $scheme = 'ALL';
        }

        $bucket = strtolower(trim((string) ($this->request->getGet('bucket') ?? 'all')));
        if (! in_array($bucket, self::ALLOWED_BUCKETS, true)) {
            $bucket = 'all';
        }

        $q     = trim((string) ($this->request->getGet('q') ?? ''));
        $since = trim((string) ($this->request->getGet('since') ?? ''));

        $params = [
            'scheme' => $scheme,
            'bucket' => $bucket,
            'q'      => $q,
        ];
        if ($since !== '') {
            $params['since'] = $since;
        }

        $query = http_build_query($params);

        $url = $cfg['origin'] . '/api/v3/nhcx/hmis/reception-dashboard?' . $query;

        try {
            $client = \Config\Services::curlrequest([
                'timeout' => 10,
                'verify'  => $cfg['ssl_verify'],
            ]);

            $res = $client->get($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $cfg['token'],
                    'Accept'        => 'application/json',
                ],
                'http_errors' => false,
            ]);

            $statusCode = $res->getStatusCode();
            $body       = (string) $res->getBody();

            // Opportunistically cache live IPD statuses for Current Admissions badges
            if ($statusCode === 200 && $body !== '') {
                $decoded = json_decode($body, true);
                if (is_array($decoded) && isset($decoded['cases']) && is_array($decoded['cases'])) {
                    if (! empty($decoded['cases'])) {
                        $this->syncCasesToCache($decoded['cases']);
                    }

                    // Optional reversible display cutoff date (hides older cases during demos without deleting data)
                    $visibleFrom = function_exists('hospital_setting_value')
                        ? trim((string) hospital_setting_value('NHCX_VISIBLE_FROM_DATE', ''))
                        : '';
                    if ($visibleFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $visibleFrom)) {
                        $cutoffTs = strtotime($visibleFrom . ' 00:00:00');
                        if ($cutoffTs !== false) {
                            $filteredCases = array_values(array_filter($decoded['cases'], static function ($c) use ($cutoffTs): bool {
                                if (! is_array($c)) {
                                    return false;
                                }
                                $rawDate = trim((string) ($c['updated_at'] ?? $c['created_at'] ?? ''));
                                if ($rawDate === '') {
                                    return true;
                                }
                                $ts = strtotime($rawDate);
                                return $ts === false || $ts >= $cutoffTs;
                            }));
                            $decoded['cases'] = $filteredCases;

                            if (isset($decoded['recent_updates']) && is_array($decoded['recent_updates'])) {
                                $decoded['recent_updates'] = array_values(array_filter($decoded['recent_updates'], static function ($u) use ($cutoffTs): bool {
                                    if (! is_array($u)) {
                                        return false;
                                    }
                                    $rawDate = trim((string) ($u['created_at'] ?? $u['updated_at'] ?? $u['timestamp'] ?? ''));
                                    if ($rawDate === '') {
                                        return true;
                                    }
                                    $ts = strtotime($rawDate);
                                    return $ts === false || $ts >= $cutoffTs;
                                }));
                            }

                            $sum = [
                                'total_cases'          => count($filteredCases),
                                'processing_submitted' => 0,
                                'under_review'         => 0,
                                'queries_pending'      => 0,
                                'approved'             => 0,
                                'settled_paid'         => 0,
                                'pmjay_count'          => 0,
                                'private_count'        => 0,
                                'ready_to_claim'       => 0,
                            ];
                            foreach ($filteredCases as $fc) {
                                $sc = strtoupper((string) ($fc['scheme_code'] ?? $fc['scheme'] ?? ''));
                                if ($sc === 'PMJAY') {
                                    $sum['pmjay_count']++;
                                } else {
                                    $sum['private_count']++;
                                }
                                $bkt = strtolower((string) ($fc['bucket'] ?? ''));
                                $st  = strtolower((string) ($fc['status'] ?? $fc['status_label'] ?? ''));
                                if ($bkt === 'queries_pending' || strpos($st, 'quer') !== false) {
                                    $sum['queries_pending']++;
                                } elseif ($bkt === 'settled_paid' || strpos($st, 'settl') !== false || strpos($st, 'paid') !== false) {
                                    $sum['settled_paid']++;
                                } elseif ($bkt === 'approved' || strpos($st, 'approv') !== false) {
                                    $sum['approved']++;
                                } elseif ($bkt === 'under_review' || strpos($st, 'review') !== false) {
                                    $sum['under_review']++;
                                } elseif ($bkt === 'processing_submitted' || strpos($st, 'submit') !== false || strpos($st, 'eligib') !== false || strpos($st, 'queued') !== false) {
                                    $sum['processing_submitted']++;
                                }
                                if (! empty($fc['ready_to_claim']) || $bkt === 'ready_to_claim') {
                                    $sum['ready_to_claim']++;
                                }
                            }
                            $decoded['summary'] = array_merge(is_array($decoded['summary'] ?? null) ? $decoded['summary'] : [], $sum);
                            $reEncoded = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                            if ($reEncoded !== false) {
                                $body = $reEncoded;
                            }
                        }
                    }
                }
            }

            return $this->response
                ->setStatusCode($statusCode)
                ->setContentType('application/json')
                ->setBody($body);
        } catch (\Throwable $e) {
            log_message('error', '[ReceptionInsurance::statusJson] Bridge request failed: {msg}', [
                'msg' => $e->getMessage(),
            ]);

            return $this->response
                ->setStatusCode(502)
                ->setJSON([
                    'status'  => 'error',
                    'message' => 'Unable to reach ABDM Bridge Gateway. Please verify connectivity and try again.',
                ]);
        }
    }

    /**
     * Real-time HMAC-SHA256 verified webhook receiver for ABDM Bridge NHCX events:
     *   nhcx.preauth.decided, nhcx.query.received, nhcx.claim.decided, nhcx.payment.received
     *
     * Endpoint: POST /api/v3/nhcx/webhook
     */
    public function webhook(): ResponseInterface
    {
        $rawBody = (string) $this->request->getBody();
        if ($rawBody === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Empty webhook payload.',
            ]);
        }

        $secret = $this->resolveWebhookSecret();
        if ($secret === '') {
            log_message('warning', '[ReceptionInsurance::webhook] Rejected webhook: ABDM_BRIDGE_WEBHOOK_SECRET is not configured.');

            return $this->response->setStatusCode(503)->setJSON([
                'status'  => 'error',
                'message' => 'Webhook secret is not configured on HIMS.',
            ]);
        }

        $providedSig = trim((string) ($this->request->getHeaderLine('X-ABDM-Signature') ?? ''));
        if ($providedSig === '' || ! $this->verifyHmacSignature($rawBody, $providedSig, $secret)) {
            log_message('warning', '[ReceptionInsurance::webhook] Invalid X-ABDM-Signature header.');

            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Invalid signature.',
            ]);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Invalid JSON payload.',
            ]);
        }

        $event = trim((string) ($payload['event'] ?? $payload['event_type'] ?? ''));
        $data  = (isset($payload['data']) && is_array($payload['data'])) ? $payload['data'] : $payload;

        $ipdCode = trim((string) (
            $data['ipd_admission_number']
            ?? $data['ipd_no']
            ?? $data['ipd_code']
            ?? $payload['ipd_admission_number']
            ?? $payload['ipd_no']
            ?? $payload['ipd_code']
            ?? ''
        ));

        if ($ipdCode === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Missing ipd_admission_number / ipd_code in webhook payload.',
            ]);
        }

        $status = strtolower(trim((string) ($data['status'] ?? $payload['status'] ?? 'pending')));
        $bucket = strtolower(trim((string) ($data['bucket'] ?? $payload['bucket'] ?? '')));
        if ($bucket === '') {
            $bucket = $this->inferBucket($event, $status);
        }

        $record = [
            'ipd_code'              => $ipdCode,
            'claim_id'              => $data['claim_id'] ?? $payload['claim_id'] ?? null,
            'claim_no'              => $data['claim_no'] ?? $payload['claim_no'] ?? null,
            'scheme_code'           => $data['scheme_code'] ?? $payload['scheme_code'] ?? null,
            'payer_name'            => $data['payer_name'] ?? $payload['payer_name'] ?? null,
            'status'                => $status,
            'bucket'                => $bucket,
            'patient_facing_status' => $data['patient_facing_status'] ?? $payload['patient_facing_status'] ?? null,
            'action_for_reception'  => $data['action_for_reception'] ?? $payload['action_for_reception'] ?? null,
            'last_event'            => $event !== '' ? $event : null,
            'bridge_updated_at'     => $data['updated_at'] ?? $payload['updated_at'] ?? $payload['timestamp'] ?? date('Y-m-d H:i:s'),
        ];

        foreach (['claimed_amount', 'approved_amount', 'paid_amount', 'balance_amount'] as $amountKey) {
            if (array_key_exists($amountKey, $data)) {
                $record[$amountKey] = (float) $data[$amountKey];
            } elseif (array_key_exists($amountKey, $payload)) {
                $record[$amountKey] = (float) $payload[$amountKey];
            }
        }

        try {
            $cacheModel = new NhcxClaimStatusCacheModel();
            $cacheModel->upsertByIpdCode($record);
        } catch (\Throwable $e) {
            log_message('error', '[ReceptionInsurance::webhook] Failed to upsert status cache: {msg}', [
                'msg' => $e->getMessage(),
            ]);

            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Failed to persist claim status.',
            ]);
        }

        // Sync financial/settlement fields to linked HMIS organization_case_master row (non-blocking)
        $this->syncOrgCaseFromWebhook($event, $record);

        return $this->response->setStatusCode(200)->setJSON([
            'status'   => 'ok',
            'ipd_code' => $ipdCode,
            'bucket'   => $bucket,
        ]);
    }

    /**
     * Checks authenticated read-only access for reception, billing, reporting, ABDM, or admin staff.
     */
    private function authorizeReadOnlyAccess(bool $asJson): ?ResponseInterface
    {
        $user = function_exists('auth') ? auth()->user() : null;
        if (! $user) {
            if ($asJson) {
                return $this->response->setStatusCode(401)->setJSON([
                    'status'  => 'error',
                    'message' => 'Authentication required.',
                ]);
            }

            return redirect()->to('/login');
        }

        $isAdmin = method_exists($user, 'inGroup') && $user->inGroup('superadmin', 'admin', 'developer');
        $allowed = $isAdmin;

        if (! $allowed && method_exists($user, 'can')) {
            foreach ([
                'billing.access',
                'billing.ipd.access',
                'billing.ipd.current-admission',
                'billing.ipd.invoice',
                'reports.access',
                'reports.insurance_credit.view',
                'reports.collection.view',
                'abdm.access',
                'abdm.taskboard.access',
            ] as $perm) {
                if ($user->can($perm)) {
                    $allowed = true;
                    break;
                }
            }
        }

        if (! $allowed) {
            if ($asJson) {
                return $this->response->setStatusCode(403)->setJSON([
                    'status'  => 'error',
                    'message' => 'You do not have permission to view live claim status.',
                ]);
            }

            return $this->response->setStatusCode(403)->setBody(
                '<div class="alert alert-danger m-3">You do not have permission to view Live Claim Status.</div>'
            );
        }

        return null;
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
            $dbSettings['EATRIA_BRIDGE_URL']
            ?? $dbSettings['ABDM_BRIDGE_URL']
            ?? env('ABDM_BRIDGE_URL', '')
            ?: env('EATRIA_BRIDGE_URL', '')
            ?: (config('AbdmConnector')->eatriaBridgeUrl ?? 'https://abdm-bridge.e-atria.in')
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
        if (isset($dbSettings['ABDM_BRIDGE_SSL_VERIFY']) && $dbSettings['ABDM_BRIDGE_SSL_VERIFY'] !== '') {
            $val = strtolower(trim($dbSettings['ABDM_BRIDGE_SSL_VERIFY']));
            $sslVerify = ! in_array($val, ['0', 'false', 'off', 'no'], true);
        }

        return [
            'origin'     => $origin,
            'token'      => trim($token),
            'ssl_verify' => $sslVerify,
        ];
    }

    private function resolveWebhookSecret(): string
    {
        $dbSettings = $this->loadBridgeDbSettings([
            'ABDM_BRIDGE_WEBHOOK_SECRET',
            'NHCX_WEBHOOK_SECRET',
        ]);

        $secret = trim((string) (
            ($dbSettings['ABDM_BRIDGE_WEBHOOK_SECRET'] ?? '') !== '' ? $dbSettings['ABDM_BRIDGE_WEBHOOK_SECRET'] : (
                ($dbSettings['NHCX_WEBHOOK_SECRET'] ?? '') !== '' ? $dbSettings['NHCX_WEBHOOK_SECRET'] : (
                    trim((string) env('ABDM_BRIDGE_WEBHOOK_SECRET', '')) !== '' ? env('ABDM_BRIDGE_WEBHOOK_SECRET', '') : env('NHCX_WEBHOOK_SECRET', '')
                )
            )
        ));

        return $secret;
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
     * <origin>/api/v3/nhcx/hmis/reception-dashboard regardless of whether the
     * configured URL includes /api or /api/v1/bridge.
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

    private function verifyHmacSignature(string $rawBody, string $providedSig, string $secret): bool
    {
        $expected = hash_hmac('sha256', $rawBody, $secret);
        $cleanSig = preg_replace('/^sha256=/i', '', trim($providedSig)) ?? '';

        return hash_equals(strtolower($expected), strtolower($cleanSig));
    }

    private function inferBucket(string $event, string $status): string
    {
        $e = strtolower($event);
        $s = strtolower($status);

        if ($e === 'nhcx.query.received' || str_contains($s, 'quer')) {
            return 'queries';
        }
        if ($e === 'nhcx.payment.received' || in_array($s, ['settled', 'paid'], true)) {
            return 'settled';
        }
        if (in_array($s, ['rejected', 'denied', 'cancelled'], true)) {
            return 'rejected';
        }
        if (in_array($s, ['approved', 'preauth_approved', 'partially_approved'], true)) {
            return 'approved';
        }
        if (in_array($s, ['ready', 'ready_to_claim'], true)) {
            return 'ready';
        }
        if (in_array($s, ['under_review', 'in_review', 'review'], true)) {
            return 'under_review';
        }

        return 'processing';
    }

    /**
     * Non-blocking sync of fetched dashboard cases into nhcx_claim_status_cache
     * so IPD Current Admissions badges stay up to date.
     *
     * @param array<int, array<string, mixed>> $cases
     */
    private function syncCasesToCache(array $cases): void
    {
        try {
            $cacheModel = new NhcxClaimStatusCacheModel();
            foreach ($cases as $c) {
                if (! is_array($c)) {
                    continue;
                }
                $ipdNo = trim((string) ($c['ipd_no'] ?? $c['ipd_admission_number'] ?? ''));
                if ($ipdNo === '') {
                    continue;
                }
                $cacheModel->upsertByIpdCode([
                    'ipd_code'              => $ipdNo,
                    'claim_id'              => $c['claim_id'] ?? null,
                    'claim_no'              => $c['claim_no'] ?? null,
                    'scheme_code'           => $c['scheme_code'] ?? null,
                    'payer_name'            => $c['payer_name'] ?? null,
                    'status'                => $c['status'] ?? 'pending',
                    'bucket'                => $c['bucket'] ?? null,
                    'patient_facing_status' => $c['patient_facing_status'] ?? null,
                    'action_for_reception'  => $c['action_for_reception'] ?? null,
                    'claimed_amount'        => (float) ($c['claimed_amount'] ?? 0),
                    'approved_amount'       => (float) ($c['approved_amount'] ?? 0),
                    'paid_amount'           => (float) ($c['paid_amount'] ?? 0),
                    'balance_amount'        => (float) ($c['balance_amount'] ?? 0),
                    'bridge_updated_at'     => $c['updated_at'] ?? date('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable $e) {
            log_message('debug', '[ReceptionInsurance::syncCasesToCache] Skipped cache sync: {msg}', [
                'msg' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Non-blocking sync of NHCX webhook financial/settlement updates into the linked
     * HMIS organization_case_master record (matched by nhcx_claim_id, nhcx_claim_no, or ipd_id via ipd_code).
     *
     * @param array<string, mixed> $record
     */
    private function syncOrgCaseFromWebhook(string $event, array $record): void
    {
        try {
            if (! $this->db || ! $this->db->tableExists('organization_case_master')) {
                return;
            }

            $fields   = $this->db->getFieldNames('organization_case_master') ?? [];
            $fieldSet = array_flip($fields);

            $claimId = isset($record['claim_id']) && is_numeric($record['claim_id']) ? (int) $record['claim_id'] : 0;
            $claimNo = trim((string) ($record['claim_no'] ?? ''));
            $ipdCode = trim((string) ($record['ipd_code'] ?? ''));

            $orgRow = null;

            // 1. Match by nhcx_claim_id
            if ($orgRow === null && $claimId > 0 && isset($fieldSet['nhcx_claim_id'])) {
                $row = $this->db->table('organization_case_master')
                    ->where('nhcx_claim_id', $claimId)
                    ->orderBy('id', 'DESC')
                    ->limit(1)
                    ->get()
                    ->getRowArray();
                if (is_array($row)) {
                    $orgRow = $row;
                }
            }

            // 2. Match by nhcx_claim_no
            if ($orgRow === null && $claimNo !== '' && isset($fieldSet['nhcx_claim_no'])) {
                $row = $this->db->table('organization_case_master')
                    ->where('nhcx_claim_no', $claimNo)
                    ->orderBy('id', 'DESC')
                    ->limit(1)
                    ->get()
                    ->getRowArray();
                if (is_array($row)) {
                    $orgRow = $row;
                }
            }

            // 3. Match by ipd_id resolved via ipd_master.ipd_code
            if ($orgRow === null && $ipdCode !== '' && isset($fieldSet['ipd_id']) && $this->db->tableExists('ipd_master')) {
                $ipdRow = $this->db->table('ipd_master')
                    ->select('id')
                    ->where('ipd_code', $ipdCode)
                    ->orderBy('id', 'DESC')
                    ->limit(1)
                    ->get()
                    ->getRowArray();
                $ipdId = is_array($ipdRow) ? (int) ($ipdRow['id'] ?? 0) : 0;
                if ($ipdId > 0) {
                    $row = $this->db->table('organization_case_master')
                        ->where('ipd_id', $ipdId)
                        ->orderBy('id', 'DESC')
                        ->limit(1)
                        ->get()
                        ->getRowArray();
                    if (is_array($row)) {
                        $orgRow = $row;
                    }
                }
            }

            if ($orgRow === null || empty($orgRow['id'])) {
                return;
            }

            $e           = strtolower(trim($event));
            $status      = strtolower(trim((string) ($record['status'] ?? '')));
            $bucket      = strtolower(trim((string) ($record['bucket'] ?? '')));
            $approvedAmt = (float) ($record['approved_amount'] ?? 0);
            $paidAmt     = (float) ($record['paid_amount'] ?? 0);
            $statusLabel = trim((string) ($record['patient_facing_status'] ?? ''));
            if ($statusLabel === '') {
                $statusLabel = $status !== '' ? ucwords(str_replace('_', ' ', $status)) : 'Updated';
            }

            $candidateUpdate = [];

            if ($e === 'nhcx.preauth.decided') {
                if ($approvedAmt > 0) {
                    $candidateUpdate['org_approved_amount'] = $approvedAmt;
                }
                $candidateUpdate['org_approved_status'] = $statusLabel;
            } elseif ($e === 'nhcx.claim.decided') {
                if ($approvedAmt > 0) {
                    $candidateUpdate['final_approve_amount'] = $approvedAmt;
                }
                $candidateUpdate['org_approved_status'] = $statusLabel;
            }

            if ($e === 'nhcx.payment.received' || $bucket === 'settled') {
                if ($paidAmt > 0) {
                    $candidateUpdate['amount_recived'] = $paidAmt;
                }
                $candidateUpdate['pay_date_received']   = date('Y-m-d');
                $candidateUpdate['org_approved_status'] = 'Settled';
                $candidateUpdate['status']              = 1;
            }

            $updateData = [];
            foreach ($candidateUpdate as $col => $val) {
                if (isset($fieldSet[$col])) {
                    $updateData[$col] = $val;
                }
            }

            if ($updateData !== []) {
                $this->db->table('organization_case_master')
                    ->where('id', (int) $orgRow['id'])
                    ->update($updateData);
            }
        } catch (\Throwable $e) {
            log_message('debug', '[ReceptionInsurance::syncOrgCaseFromWebhook] Skipped org case sync: {msg}', [
                'msg' => $e->getMessage(),
            ]);
        }
    }
}
