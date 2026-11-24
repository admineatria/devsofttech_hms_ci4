<?php

namespace App\Libraries;

use App\Models\ClinicalAuditTrailModel;
use CodeIgniter\I18n\Time;

class ClinicalAuditTrail
{
    private ClinicalAuditTrailModel $auditModel;

    public function __construct(?ClinicalAuditTrailModel $auditModel = null)
    {
        $this->auditModel = $auditModel ?? new ClinicalAuditTrailModel();
    }

    /**
     * @param string|int|null $recordId
     * @param string|int|null $userId
     * @param mixed $oldValue
     * @param mixed $newValue
     */
    public function logFieldUpdate(
        string $module,
        $recordId,
        string $fieldName,
        $oldValue,
        $newValue,
        $userId,
        string $reason = ''
    ): bool {
        $actionAt = Time::now('Asia/Kolkata')->toDateTimeString();

        $oldValueJson = $this->toJson($oldValue);
        $newValueJson = $this->toJson($newValue);
        $recordIdText = (string) $recordId;
        $userIdText = $userId === null || $userId === '' ? 'system' : (string) $userId;

        $hash = hash(
            'sha256',
            $module . '|' . $recordIdText . '|' . $fieldName . '|' . $oldValueJson . '|' . $newValueJson . '|' . $userIdText . '|' . $actionAt
        );

        $payload = [
            'module' => $module,
            'record_id' => $recordIdText,
            'field_name' => $fieldName,
            'old_value' => $oldValueJson,
            'new_value' => $newValueJson,
            'user_id' => $userIdText,
            'action_at' => $actionAt,
            'hash' => $hash,
        ];
        if (trim($reason) !== '') {
            $payload['reason'] = mb_substr(trim($reason), 0, 255);
        }

        try {
            return (bool) $this->auditModel->insert($payload);
        } catch (\Throwable $e) {
            log_message('error', 'Clinical audit insert failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Verify SHA-256 tamper-evident hash for a clinical_audit_trail row (NABH IMS.4b).
     *
     * @param array<string, mixed> $row
     */
    public function verifyRowHash(array $row): bool
    {
        $expected = hash(
            'sha256',
            (string) ($row['module'] ?? '') . '|'
            . (string) ($row['record_id'] ?? '') . '|'
            . (string) ($row['field_name'] ?? '') . '|'
            . (string) ($row['old_value'] ?? '') . '|'
            . (string) ($row['new_value'] ?? '') . '|'
            . (string) ($row['user_id'] ?? '') . '|'
            . (string) ($row['action_at'] ?? '')
        );

        return hash_equals($expected, (string) ($row['hash'] ?? ''));
    }

    /**
     * Log clinical record access (view / print / export / break_glass) for NABH IMS.4a.
     */
    public static function logRecordAccess(
        string $module,
        ?int $patientId = null,
        string $uhid = '',
        string $recordId = '',
        string $action = 'view',
        string $reason = ''
    ): void {
        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('clinical_record_access_log')) {
                return;
            }
            $user = function_exists('auth') ? auth()->user() : null;
            $userId = $user ? (int) ($user->id ?? 0) : null;
            $username = $user ? (string) ($user->username ?? $user->email ?? 'user') : 'guest';
            $roles = ($user && method_exists($user, 'getGroups')) ? implode(',', (array) $user->getGroups()) : '';
            $request = service('request');
            $ip = method_exists($request, 'getIPAddress') ? (string) $request->getIPAddress() : '';

            $db->table('clinical_record_access_log')->insert([
                'patient_id' => $patientId ?: null,
                'uhid' => trim($uhid) !== '' ? mb_substr(trim($uhid), 0, 60) : null,
                'module' => mb_substr(trim($module), 0, 60),
                'record_id' => trim($recordId) !== '' ? mb_substr(trim($recordId), 0, 60) : null,
                'action' => mb_substr(trim($action), 0, 30),
                'user_id' => $userId ?: null,
                'username' => mb_substr($username, 0, 120),
                'user_role' => mb_substr($roles, 0, 120),
                'ip_address' => mb_substr($ip, 0, 64),
                'reason' => trim($reason) !== '' ? mb_substr(trim($reason), 0, 255) : null,
                'accessed_at' => Time::now('Asia/Kolkata')->toDateTimeString(),
            ]);
        } catch (\Throwable $e) {
            log_message('warning', 'Clinical record access log failed: ' . $e->getMessage());
        }
    }

    /**
     * @param array<string, mixed> $oldData
     * @param array<string, mixed> $newData
     * @param string|int|null $recordId
     * @param string|int|null $userId
     */
    public function logChangedFields(string $module, $recordId, array $oldData, array $newData, $userId): void
    {
        foreach ($newData as $field => $newValue) {
            $oldValue = $oldData[$field] ?? null;

            if ($oldValue === $newValue) {
                continue;
            }

            $this->logFieldUpdate($module, $recordId, (string) $field, $oldValue, $newValue, $userId);
        }
    }

    /**
     * @param mixed $value
     */
    private function toJson($value): string
    {
        return (string) json_encode(
            $value,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}
