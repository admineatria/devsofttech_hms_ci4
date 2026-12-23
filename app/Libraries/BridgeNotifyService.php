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
    private const DEFAULT_TIMEOUT_SEC = 5;
    private const DEFAULT_CONNECT_TIMEOUT_SEC = 3;
    private const OUTBOX_TABLE = 'hmis_notify_outbox';
    private const OUTBOX_MAX_ATTEMPTS = 8;

    private static ?bool $outboxTableReady = null;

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
     * Build a normalized /api/v1/hmis/notify/send payload.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function buildNotificationBody(array $payload): array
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

        return $body;
    }

    /**
     * Ensure the local async outbox table exists (safe fallback if migration hasn't run yet).
     */
    private function ensureOutboxTable(): bool
    {
        if (self::$outboxTableReady !== null) {
            return self::$outboxTableReady;
        }

        try {
            $db = \Config\Database::connect();
            if ($db->tableExists(self::OUTBOX_TABLE)) {
                self::$outboxTableReady = true;
                return true;
            }

            $db->query(
                "CREATE TABLE IF NOT EXISTS `hmis_notify_outbox` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `payload_json` LONGTEXT NOT NULL,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
                    `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                    `last_error` VARCHAR(500) NULL DEFAULT NULL,
                    `next_retry_at` DATETIME NULL DEFAULT NULL,
                    `sent_at` DATETIME NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    `updated_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_notify_outbox_status_retry` (`status`, `next_retry_at`, `id`),
                    KEY `idx_notify_outbox_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
            );

            self::$outboxTableReady = $db->tableExists(self::OUTBOX_TABLE);
            return self::$outboxTableReady;
        } catch (\Throwable $e) {
            log_message('warning', '[BridgeNotify] ensureOutboxTable failed: ' . $e->getMessage());
            self::$outboxTableReady = false;
            return false;
        }
    }

    /**
     * Offline-first non-blocking notification enqueue.
     * Never makes an outbound network/cURL call during HTTP form submits.
     * Queued rows are delivered in the background by `php spark notify:flush` / `bridge:sync`.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function enqueueNotification(array $payload): array
    {
        $body = $this->buildNotificationBody($payload);
        if ($body['title'] === '' || $body['body'] === '') {
            return [
                'ok'      => false,
                'queued'  => false,
                'status'  => 422,
                'message' => 'Notification title and body are required.',
                'data'    => null,
            ];
        }

        if (! $this->isConfigured()) {
            return [
                'ok'      => false,
                'queued'  => false,
                'status'  => 0,
                'message' => 'Bridge notify service is not configured.',
                'data'    => null,
            ];
        }

        try {
            if (! $this->ensureOutboxTable()) {
                return [
                    'ok'      => false,
                    'queued'  => false,
                    'status'  => 0,
                    'message' => 'Notification outbox table unavailable.',
                    'data'    => null,
                ];
            }

            $encoded = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encoded === false) {
                return [
                    'ok'      => false,
                    'queued'  => false,
                    'status'  => 500,
                    'message' => 'Failed to encode notification payload.',
                    'data'    => null,
                ];
            }

            $now = date('Y-m-d H:i:s');
            $db = \Config\Database::connect();
            $db->table(self::OUTBOX_TABLE)->insert([
                'payload_json'  => $encoded,
                'status'        => 'pending',
                'attempts'      => 0,
                'last_error'    => null,
                'next_retry_at' => $now,
                'sent_at'       => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);

            return [
                'ok'      => true,
                'queued'  => true,
                'status'  => 202,
                'message' => 'Notification queued for background delivery.',
                'data'    => ['outbox_id' => (int) $db->insertID()],
            ];
        } catch (\Throwable $e) {
            log_message('warning', '[BridgeNotify] enqueueNotification failed: ' . $e->getMessage());
            return [
                'ok'      => false,
                'queued'  => false,
                'status'  => 0,
                'message' => $e->getMessage(),
                'data'    => null,
            ];
        }
    }

    /**
     * Process queued notifications from hmis_notify_outbox (intended for CLI/cron).
     * Short-circuits immediately if the Bridge is unreachable/offline so cron does not stall.
     *
     * @return array<string, mixed>
     */
    public function processOutbox(int $limit = 50): array
    {
        $summary = [
            'processed' => 0,
            'sent'      => 0,
            'deferred'  => 0,
            'failed'    => 0,
            'pruned'    => 0,
            'message'   => 'OK',
        ];

        if (! $this->isConfigured()) {
            $summary['message'] = 'Bridge notify service is not configured.';
            return $summary;
        }

        if (! $this->ensureOutboxTable()) {
            $summary['message'] = 'Outbox table unavailable.';
            return $summary;
        }

        $limit = max(1, min(500, $limit));
        $now = date('Y-m-d H:i:s');
        $db = \Config\Database::connect();

        $rows = $db->table(self::OUTBOX_TABLE)
            ->where('status', 'pending')
            ->groupStart()
                ->where('next_retry_at IS NULL', null, false)
                ->orWhere('next_retry_at <=', $now)
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->get($limit)
            ->getResultArray();

        if (empty($rows)) {
            $summary['message'] = 'No pending notifications.';
        } else {
            $backoffMinutes = [1, 3, 5, 15, 30, 60, 120, 240];

            foreach ($rows as $row) {
                $id = (int) ($row['id'] ?? 0);
                $attempts = (int) ($row['attempts'] ?? 0) + 1;
                $payload = json_decode((string) ($row['payload_json'] ?? ''), true);

                if (! is_array($payload)) {
                    $db->table(self::OUTBOX_TABLE)->where('id', $id)->update([
                        'status'     => 'failed',
                        'attempts'   => $attempts,
                        'last_error' => 'Invalid JSON payload',
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                    $summary['processed']++;
                    $summary['failed']++;
                    continue;
                }

                $res = $this->request('POST', '/api/v1/hmis/notify/send', $payload);
                $summary['processed']++;

                if (($res['ok'] ?? false) === true) {
                    $ts = date('Y-m-d H:i:s');
                    $db->table(self::OUTBOX_TABLE)->where('id', $id)->update([
                        'status'     => 'sent',
                        'attempts'   => $attempts,
                        'last_error' => null,
                        'sent_at'    => $ts,
                        'updated_at' => $ts,
                    ]);
                    $summary['sent']++;
                    continue;
                }

                $statusCode = (int) ($res['status'] ?? 0);
                $errMsg = mb_substr((string) ($res['message'] ?? 'Delivery failed'), 0, 480);
                $isNetworkError = ($statusCode === 0 || $statusCode >= 500 || $statusCode === 429);
                $isPermanent4xx = ($statusCode >= 400 && $statusCode < 500 && $statusCode !== 429);

                if ($isPermanent4xx || $attempts >= self::OUTBOX_MAX_ATTEMPTS) {
                    $db->table(self::OUTBOX_TABLE)->where('id', $id)->update([
                        'status'     => 'failed',
                        'attempts'   => $attempts,
                        'last_error' => $errMsg,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                    $summary['failed']++;
                } else {
                    $delayMin = $backoffMinutes[min($attempts - 1, count($backoffMinutes) - 1)];
                    $db->table(self::OUTBOX_TABLE)->where('id', $id)->update([
                        'status'        => 'pending',
                        'attempts'      => $attempts,
                        'last_error'    => $errMsg,
                        'next_retry_at' => date('Y-m-d H:i:s', time() + ($delayMin * 60)),
                        'updated_at'    => date('Y-m-d H:i:s'),
                    ]);
                    $summary['deferred']++;
                }

                // If hospital internet / Bridge is offline, stop this batch immediately
                if ($isNetworkError) {
                    $summary['message'] = 'Bridge unreachable (offline/timeout); remaining items deferred.';
                    break;
                }
            }
        }

        // Auto-prune old completed/failed records (> 7 days) so table stays small
        try {
            $cutoff = date('Y-m-d H:i:s', time() - (7 * 86400));
            $db->table(self::OUTBOX_TABLE)
                ->whereIn('status', ['sent', 'failed'])
                ->where('created_at <', $cutoff)
                ->delete();
            $summary['pruned'] = (int) $db->affectedRows();
        } catch (\Throwable $e) {
        }

        return $summary;
    }

    /**
     * POST /api/v1/hmis/notify/send
     * Send an alert, audit log, OTP, or message immediately (used by Admin Test Notification).
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function sendNotification(array $payload): array
    {
        $body = $this->buildNotificationBody($payload);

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
     * Convenience wrapper: queue a non-blocking alert to all linked hospital admins.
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

            return $this->enqueueNotification([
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
     * Catalog of configurable HMIS notification & approval rules.
     * Stored in hospital_setting with value '1' (enabled) or '0' (disabled).
     *
     * @return array<string, array{label:string,phase:string,mode:string,target:string,default:bool}>
     */
    public static function ruleCatalog(): array
    {
        return [
            'NOTIFY_RULE_BILL_DISCOUNT' => [
                'label'   => 'OPD/Charges & IPD Bill Discount Approval (above limit)',
                'phase'   => 'Phase 1',
                'mode'    => 'permission',
                'target'  => 'admin',
                'default' => true,
            ],
            'NOTIFY_RULE_IPD_BILL_UNLOCK' => [
                'label'   => 'Re-open / Unlock Finalized IPD Discharge Bill',
                'phase'   => 'Phase 1',
                'mode'    => 'permission',
                'target'  => 'admin',
                'default' => true,
            ],
            'NOTIFY_RULE_PHARMACY_BILL_UNLOCK' => [
                'label'   => 'Unlock Finalized Pharmacy Invoice / IPD Medical Lock',
                'phase'   => 'Phase 1',
                'mode'    => 'permission',
                'target'  => 'admin',
                'default' => true,
            ],
            'NOTIFY_RULE_PHARMACY_DISCOUNT' => [
                'label'   => 'Pharmacy Bill / IPD Group Discount Approval (above limit)',
                'phase'   => 'Phase 1',
                'mode'    => 'permission',
                'target'  => 'admin',
                'default' => true,
            ],
            'NOTIFY_RULE_REFUND_APPROVAL' => [
                'label'   => 'Patient Cash Refund Approval (above refund limit) + Alert',
                'phase'   => 'Phase 1',
                'mode'    => 'permission',
                'target'  => 'admin',
                'default' => true,
            ],
            'NOTIFY_RULE_BILL_CORRECTION' => [
                'label'   => 'Post-Payment Bill Correction Approval (Credit/Debit)',
                'phase'   => 'Phase 1',
                'mode'    => 'permission',
                'target'  => 'admin',
                'default' => true,
            ],
            'NOTIFY_RULE_PAYMENT_MODE_CASH' => [
                'label'   => 'Payment Mode Changed to Cash (Card/UPI -> Cash)',
                'phase'   => 'Phase 1',
                'mode'    => 'alert',
                'target'  => 'admin',
                'default' => true,
            ],
            'NOTIFY_RULE_IPD_CHARGE_DELETE' => [
                'label'   => 'IPD Charge / Nursing Charge / Package Deleted',
                'phase'   => 'Phase 1',
                'mode'    => 'alert',
                'target'  => 'admin',
                'default' => true,
            ],
            'NOTIFY_RULE_IPD_ADMIT_DOCTOR' => [
                'label'   => 'IPD Admission Alert to Assigned Doctor',
                'phase'   => 'Phase 2',
                'mode'    => 'alert',
                'target'  => 'doctor',
                'default' => true,
            ],
            'NOTIFY_RULE_IPD_DISCHARGE' => [
                'label'   => 'IPD Discharge Finalized Alert (Doctor + Admin)',
                'phase'   => 'Phase 2',
                'mode'    => 'alert',
                'target'  => 'doctor + admin',
                'default' => true,
            ],
            'NOTIFY_RULE_OT_SCHEDULED' => [
                'label'   => 'OT / Surgery Scheduled Alert to Assigned Doctor',
                'phase'   => 'Phase 2',
                'mode'    => 'alert',
                'target'  => 'doctor',
                'default' => true,
            ],
            'NOTIFY_RULE_NABH_INCIDENT' => [
                'label'   => 'NABH Incident / Sentinel Event / ADR Alert',
                'phase'   => 'Phase 2',
                'mode'    => 'alert',
                'target'  => 'admin + doctor',
                'default' => true,
            ],
            'NOTIFY_RULE_DIAGNOSIS_CRITICAL' => [
                'label'   => 'Critical Lab / Diagnostic Report Alert to Doctor',
                'phase'   => 'Phase 2',
                'mode'    => 'alert',
                'target'  => 'doctor',
                'default' => true,
            ],
            'NOTIFY_RULE_DIAGNOSIS_REEDIT' => [
                'label'   => 'Re-Edit Verified Lab / Radiology Report (Record-Scoped)',
                'phase'   => 'Phase 2',
                'mode'    => 'permission',
                'target'  => 'diagnosis head',
                'default' => true,
            ],
            'NOTIFY_RULE_OLD_REPORT_PRINT' => [
                'label'   => 'Reprint / View Archived Old Report (beyond configured days)',
                'phase'   => 'Phase 2',
                'mode'    => 'permission',
                'target'  => 'diagnosis head',
                'default' => true,
            ],
            'NOTIFY_RULE_FINANCE_APPROVALS' => [
                'label'   => 'Doctor Payout & Medical Store Credit Approvals',
                'phase'   => 'Phase 3',
                'mode'    => 'alert',
                'target'  => 'admin',
                'default' => true,
            ],
            'NOTIFY_RULE_FINANCE_ALERTS' => [
                'label'   => 'Bank Reconcile Unmatch & Payout Draft Deletion',
                'phase'   => 'Phase 3',
                'mode'    => 'alert',
                'target'  => 'admin',
                'default' => true,
            ],
            'NOTIFY_RULE_PHARMACY_STORE_ALERTS' => [
                'label'   => 'Pharmacy Medicine Return & Stock Audit Reconciliation',
                'phase'   => 'Phase 3',
                'mode'    => 'alert',
                'target'  => 'admin',
                'default' => true,
            ],
            'NOTIFY_RULE_USER_SECURITY' => [
                'label'   => 'User Created, Permissions Changed, or Password Reset',
                'phase'   => 'Phase 3',
                'mode'    => 'alert',
                'target'  => 'admin',
                'default' => true,
            ],
            'NOTIFY_RULE_SYSTEM_OPS' => [
                'label'   => 'System Update, DB Backup & Maintenance Operations',
                'phase'   => 'Phase 3',
                'mode'    => 'log',
                'target'  => 'admin',
                'default' => true,
            ],
        ];
    }

    /**
     * Check whether a specific notification/approval rule is enabled in hospital_setting.
     */
    public function isRuleEnabled(string $ruleKey, bool $default = true): bool
    {
        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('hospital_setting')) {
                return $default;
            }

            $row = $db->table('hospital_setting')
                ->select('s_value')
                ->where('s_name', $ruleKey)
                ->get(1)
                ->getRowArray();

            if (! is_array($row) || trim((string) ($row['s_value'] ?? '')) === '') {
                return $default;
            }

            $val = strtolower(trim((string) $row['s_value']));
            return ! in_array($val, ['0', 'false', 'no', 'off'], true);
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Load current thresholds and rule toggles for Admin UI.
     *
     * @return array<string, mixed>
     */
    public function getRulesConfig(): array
    {
        $catalog = self::ruleCatalog();
        $rules = [];
        foreach ($catalog as $key => $meta) {
            $rules[$key] = array_merge($meta, [
                'key'     => $key,
                'enabled' => $this->isRuleEnabled($key, $meta['default']),
            ]);
        }

        return [
            'discount_limit'  => $this->getNumericSetting('MOBILE_APPROVAL_DISCOUNT_LIMIT', 500.0),
            'refund_limit'    => $this->getNumericSetting('MOBILE_APPROVAL_REFUND_LIMIT', 1000.0),
            'old_report_days' => (int) $this->getNumericSetting('MOBILE_APPROVAL_OLD_REPORT_DAYS', 0.0),
            'rules'           => $rules,
        ];
    }

    /**
     * Persist threshold settings and rule toggles into hospital_setting.
     *
     * @param array<string, mixed> $input
     */
    public function saveRulesConfig(array $input): bool
    {
        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('hospital_setting')) {
                return false;
            }

            $toSave = [];
            if (array_key_exists('discount_limit', $input)) {
                $toSave['MOBILE_APPROVAL_DISCOUNT_LIMIT'] = (string) max(0, round((float) $input['discount_limit'], 2));
            }
            if (array_key_exists('refund_limit', $input)) {
                $toSave['MOBILE_APPROVAL_REFUND_LIMIT'] = (string) max(0, round((float) $input['refund_limit'], 2));
            }
            if (array_key_exists('old_report_days', $input)) {
                $toSave['MOBILE_APPROVAL_OLD_REPORT_DAYS'] = (string) max(0, (int) $input['old_report_days']);
            }

            $enabledMap = is_array($input['rules'] ?? null) ? $input['rules'] : [];
            foreach (array_keys(self::ruleCatalog()) as $ruleKey) {
                $toSave[$ruleKey] = ! empty($enabledMap[$ruleKey]) ? '1' : '0';
            }

            foreach ($toSave as $name => $value) {
                $existing = $db->table('hospital_setting')->where('s_name', $name)->get(1)->getRowArray();
                if (is_array($existing) && $existing !== []) {
                    $db->table('hospital_setting')->where('s_name', $name)->update(['s_value' => $value]);
                } else {
                    $db->table('hospital_setting')->insert([
                        's_name'  => $name,
                        's_value' => $value,
                    ]);
                }
            }

            return true;
        } catch (\Throwable $e) {
            log_message('warning', '[BridgeNotify] saveRulesConfig failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Unified check for whether a sensitive action currently requires mobile Admin approval.
     */
    public function requiresAdminApproval(
        string $ruleKey,
        float $amount = 0.0,
        ?string $limitSettingKey = null,
        float $defaultLimit = 0.0
    ): bool {
        if (! $this->isRuleEnabled($ruleKey, true)) {
            return false;
        }
        if ($limitSettingKey !== null) {
            $limit = $this->getNumericSetting($limitSettingKey, $defaultLimit);
            if ($amount <= 0 || $amount <= $limit) {
                return false;
            }
        }
        return $this->isConfigured() && $this->hasActiveApprover('admin');
    }

    /**
     * Resolve the eligible Department Approver for a given staff user and module scope.
     *
     * STRICT SECURITY RULES:
     * 1. Approver cannot be the requester themselves (no self-approval).
     * 2. Approver must have active Mobile App Notify (notify_enabled = 1 & valid Gmail).
     * 3. If $requiredPermission is provided (comma-separated OR list), the approver MUST
     *    hold at least one of those permissions in Shield. If not, returns null (Access Denied).
     *
     * @return array{approver_user_id:int,approver_name:string,approver_email:string,module_scope:string}|null
     */
    public function resolveApproverForUser(
        int $requesterUserId,
        string $moduleScope = 'all',
        ?string $requiredPermission = null
    ): ?array {
        if ($requesterUserId <= 0) {
            return null;
        }

        $model = new \App\Models\UserApproverModel();
        $candidates = $model->getApproversForUser($requesterUserId, $moduleScope);
        if (empty($candidates)) {
            return null;
        }

        $permList = [];
        if ($requiredPermission !== null && trim($requiredPermission) !== '') {
            foreach (explode(',', $requiredPermission) as $p) {
                $p = trim($p);
                if ($p !== '') {
                    $permList[] = $p;
                }
            }
        }

        $userModel = ! empty($permList) ? model(\CodeIgniter\Shield\Models\UserModel::class) : null;

        foreach ($candidates as $cand) {
            $approverId = (int) ($cand['approver_user_id'] ?? 0);
            if ($approverId <= 0 || $approverId === $requesterUserId) {
                continue;
            }
            if ((int) ($cand['can_approve'] ?? 0) !== 1 || (int) ($cand['approver_notify_enabled'] ?? 0) !== 1) {
                continue;
            }
            $email = strtolower(trim((string) ($cand['approver_email'] ?? '')));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            if (! empty($permList) && $userModel !== null) {
                $approverEntity = $userModel->withGroups()->withPermissions()->find($approverId);
                if ($approverEntity === null || ! $this->userHasAnyPermission($approverEntity, $permList)) {
                    continue;
                }
            }

            $name = trim((string) ($cand['approver_name'] ?? ''));
            if ($name === '') {
                $name = trim((string) ($cand['approver_username'] ?? ('Approver #' . $approverId)));
            }

            return [
                'approver_user_id' => $approverId,
                'approver_name'    => $name,
                'approver_email'   => $email,
                'module_scope'     => (string) ($cand['module_scope'] ?? 'all'),
            ];
        }

        return null;
    }

    /**
     * Check whether a Shield User entity holds ANY of the listed permissions.
     *
     * @param list<string> $permissions
     */
    public function userHasAnyPermission(object $userEntity, array $permissions): bool
    {
        if (empty($permissions)) {
            return true;
        }
        if (method_exists($userEntity, 'inGroup') && $userEntity->inGroup('superadmin')) {
            return true;
        }
        if (! method_exists($userEntity, 'can')) {
            return false;
        }
        foreach ($permissions as $perm) {
            if ($userEntity->can($perm)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Resolve assigned alert recipient emails for an actor and module scope.
     *
     * @return list<string>
     */
    public function resolveAlertRecipientsForUser(int $actorUserId, string $moduleScope = 'all'): array
    {
        if ($actorUserId <= 0) {
            return [];
        }

        $model = new \App\Models\UserApproverModel();
        $candidates = $model->getApproversForUser($actorUserId, $moduleScope);
        $emails = [];
        foreach ($candidates as $cand) {
            if ((int) ($cand['receive_alerts'] ?? 0) !== 1 || (int) ($cand['approver_notify_enabled'] ?? 0) !== 1) {
                continue;
            }
            $email = strtolower(trim((string) ($cand['approver_email'] ?? '')));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && ! in_array($email, $emails, true)) {
                $emails[] = $email;
            }
        }

        return $emails;
    }

    /**
     * Check if a staff user currently has an active record-scoped grant for a specific entity.
     */
    public function hasActiveRecordGrant(
        int $userId,
        string $entityType,
        string $entityId,
        ?string $actionType = null
    ): bool {
        $grant = (new \App\Models\RecordAccessGrantModel())->findActiveGrant($userId, $entityType, $entityId, $actionType);
        return $grant !== null;
    }

    /**
     * Record a scoped unlock grant in hmis_record_access_grants after an approval UUID is consumed.
     */
    public function recordAccessGrant(
        int $userId,
        int $approverUserId,
        int $patientId,
        string $moduleScope,
        string $entityType,
        string $entityId,
        string $actionType,
        string $approvalRequestUuid,
        ?string $requiredPermission = null,
        string $reason = '',
        bool $autoLockOnFinalize = true,
        int $ttlMinutes = 30
    ): ?int {
        $model = new \App\Models\RecordAccessGrantModel();
        $db = \Config\Database::connect();
        if (! $db->tableExists('hmis_record_access_grants')) {
            return null;
        }

        $nowTs = time();
        $inserted = $model->insert([
            'user_id'               => $userId,
            'approver_user_id'      => $approverUserId,
            'patient_id'            => max(0, $patientId),
            'module_scope'          => $moduleScope !== '' ? $moduleScope : 'billing',
            'entity_type'           => $entityType,
            'entity_id'             => $entityId,
            'action_type'           => $actionType,
            'required_permission'   => $requiredPermission !== '' ? $requiredPermission : null,
            'approval_request_uuid' => $approvalRequestUuid,
            'reason'                => $reason !== '' ? mb_substr($reason, 0, 255) : null,
            'auto_lock_on_finalize' => $autoLockOnFinalize ? 1 : 0,
            'granted_at'            => date('Y-m-d H:i:s', $nowTs),
            'expires_at'            => date('Y-m-d H:i:s', $nowTs + (max(5, min(240, $ttlMinutes)) * 60)),
        ]);

        return $inserted ? (int) $model->getInsertID() : null;
    }

    /**
     * Auto-lock / close open record-scoped grants when a bill is finalized or report re-confirmed.
     */
    public function closeRecordGrants(
        string $entityType,
        string $entityId,
        string $reason = 'finalized',
        ?int $userId = null,
        ?int $closedBy = null
    ): int {
        return (new \App\Models\RecordAccessGrantModel())->closeGrantsForEntity($entityType, $entityId, $reason, $userId, $closedBy);
    }

    /**
     * Map metadata module string to a canonical hmis_user_approvers.module_scope.
     */
    private function normalizeModuleScope(string $raw): string
    {
        $raw = strtolower(trim($raw));
        if ($raw === '' || $raw === 'all') {
            return 'all';
        }
        if (str_contains($raw, 'pharm') || str_contains($raw, 'med')) {
            return 'pharmacy';
        }
        if (str_contains($raw, 'diag') || str_contains($raw, 'lab') || str_contains($raw, 'rad')) {
            return 'diagnosis';
        }
        if (str_contains($raw, 'ipd')) {
            return 'ipd';
        }
        if (str_contains($raw, 'opd')) {
            return 'opd';
        }
        if (str_contains($raw, 'fin')) {
            return 'finance';
        }
        if (str_contains($raw, 'bill') || str_contains($raw, 'refund') || str_contains($raw, 'pay')) {
            return 'billing';
        }
        if (str_contains($raw, 'user') || str_contains($raw, 'auth') || str_contains($raw, 'sys') || str_contains($raw, 'set')) {
            return 'settings';
        }
        return 'all';
    }

    /**
     * Send a non-blocking admin alert/log if the given rule is enabled.
     * Routes to the current user's assigned Dept Head(s) when mapped in hmis_user_approvers,
     * falling back to role='admin' when no per-user mapping exists.
     *
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    public function sendRuleAdminAlert(
        string $ruleKey,
        string $title,
        string $body,
        array $metadata = [],
        string $priority = 'high',
        string $category = 'alert'
    ): array {
        try {
            if (! $this->isRuleEnabled($ruleKey, true) || ! $this->isConfigured()) {
                return ['ok' => false, 'status' => 0, 'message' => 'Rule disabled or Bridge not configured.', 'data' => null];
            }

            $cat = in_array($category, ['alert', 'log', 'message'], true) ? $category : 'alert';
            $prio = in_array($priority, ['high', 'normal'], true) ? $priority : 'high';
            $payloadMeta = array_merge(['rule' => $ruleKey], $metadata);

            // Department-wise routing: send directly to actor's assigned approver(s) if configured
            $actorUserId = (function_exists('auth') && auth()->loggedIn()) ? (int) (auth()->user()->id ?? 0) : 0;
            $scope = $this->normalizeModuleScope((string) ($metadata['module_scope'] ?? $metadata['module'] ?? 'all'));
            $deptRecipients = $actorUserId > 0 ? $this->resolveAlertRecipientsForUser($actorUserId, $scope) : [];

            if (! empty($deptRecipients)) {
                $lastRes = ['ok' => false, 'status' => 0, 'message' => '', 'data' => null];
                foreach ($deptRecipients as $email) {
                    $lastRes = $this->enqueueNotification([
                        'google_email'       => $email,
                        'category'           => $cat,
                        'priority'           => $prio,
                        'title'              => $title,
                        'body'               => $body,
                        'payload'            => $payloadMeta,
                        'expires_in_seconds' => 86400,
                    ]);
                }
                return $lastRes;
            }

            return $this->enqueueNotification([
                'role'               => 'admin',
                'category'           => $cat,
                'priority'           => $prio,
                'title'              => $title,
                'body'               => $body,
                'payload'            => $payloadMeta,
                'expires_in_seconds' => 86400,
            ]);
        } catch (\Throwable $e) {
            log_message('warning', '[BridgeNotify] sendRuleAdminAlert failed: ' . $e->getMessage());
            return ['ok' => false, 'status' => 0, 'message' => $e->getMessage(), 'data' => null];
        }
    }

    /**
     * Send a targeted non-blocking notification to a specific doctor (mapped via user_profiles.doctor_id).
     *
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    public function sendDoctorAlert(
        int $doctorId,
        string $title,
        string $body,
        array $metadata = [],
        string $priority = 'normal'
    ): array {
        try {
            if ($doctorId <= 0 || ! $this->isConfigured()) {
                return ['ok' => false, 'status' => 0, 'message' => 'Invalid doctor or Bridge not configured.', 'data' => null];
            }

            $db = \Config\Database::connect();
            if (! $db->tableExists('user_profiles') || ! $db->fieldExists('notify_google_email', 'user_profiles')) {
                return ['ok' => false, 'status' => 0, 'message' => 'Doctor notify mapping unavailable.', 'data' => null];
            }

            $profile = $db->table('user_profiles')
                ->select('notify_google_email, notify_enabled')
                ->where('doctor_id', $doctorId)
                ->where('notify_enabled', 1)
                ->where('notify_google_email IS NOT NULL', null, false)
                ->where('notify_google_email !=', '')
                ->get(1)
                ->getRowArray();

            $googleEmail = strtolower(trim((string) ($profile['notify_google_email'] ?? '')));
            if ($googleEmail === '') {
                return ['ok' => false, 'status' => 0, 'message' => 'No active mobile notify Gmail linked for doctor #' . $doctorId, 'data' => null];
            }

            return $this->enqueueNotification([
                'google_email'       => $googleEmail,
                'category'           => 'alert',
                'priority'           => in_array($priority, ['high', 'normal'], true) ? $priority : 'normal',
                'title'              => $title,
                'body'               => $body,
                'payload'            => array_merge(['doctor_id' => $doctorId], $metadata),
                'expires_in_seconds' => 86400,
            ]);
        } catch (\Throwable $e) {
            log_message('warning', '[BridgeNotify] sendDoctorAlert failed: ' . $e->getMessage());
            return ['ok' => false, 'status' => 0, 'message' => $e->getMessage(), 'data' => null];
        }
    }

    /**
     * Send a rule-gated doctor alert (and optionally also notify admins).
     *
     * @param array<string, mixed> $metadata
     */
    public function sendRuleDoctorAlert(
        string $ruleKey,
        int $doctorId,
        string $title,
        string $body,
        array $metadata = [],
        string $priority = 'normal',
        bool $alsoNotifyAdmin = false
    ): void {
        try {
            if (! $this->isRuleEnabled($ruleKey, true) || ! $this->isConfigured()) {
                return;
            }
            if ($doctorId > 0) {
                $this->sendDoctorAlert($doctorId, $title, $body, array_merge(['rule' => $ruleKey], $metadata), $priority);
            }
            if ($alsoNotifyAdmin) {
                $this->sendAdminAlert($title, $body, array_merge(['rule' => $ruleKey, 'doctor_id' => $doctorId], $metadata), $priority);
            }
        } catch (\Throwable $e) {
        }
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
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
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
