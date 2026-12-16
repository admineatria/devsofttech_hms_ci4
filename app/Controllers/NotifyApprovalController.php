<?php

namespace App\Controllers;

use App\Libraries\BridgeNotifyService;
use App\Models\HmisApprovalLogModel;
use App\Models\UserProfileModel;

/**
 * NotifyApprovalController
 *
 * Reusable permission approval endpoints backed by abdm-bridge.e-atria.in
 * and local single-use enforcement via hmis_approval_logs.
 */
class NotifyApprovalController extends BaseController
{
    /**
     * POST /notify-approval/request
     * Creates an approval request on Bridge and logs it locally.
     */
    public function request()
    {
        if (! function_exists('auth') || ! auth()->loggedIn()) {
            return $this->response->setStatusCode(401)->setJSON([
                'ok'      => false,
                'message' => 'Authentication required.',
            ]);
        }

        $input = $this->readInput();

        $actionType = trim((string) ($input['action_type'] ?? ''));
        $referenceId = trim((string) ($input['reference_id'] ?? ''));
        $approverRole = strtolower(trim((string) ($input['approver_role'] ?? 'admin')));
        if (! in_array($approverRole, ['admin', 'doctor', 'staff'], true)) {
            $approverRole = 'admin';
        }
        $approverEmail = strtolower(trim((string) ($input['approver_email'] ?? '')));
        $moduleScope = strtolower(trim((string) ($input['module_scope'] ?? 'all')));
        $requiredPermission = trim((string) ($input['required_permission'] ?? ''));
        $strictApprover = ! empty($input['strict_approver']);
        $summary = trim((string) ($input['summary'] ?? ''));
        $expiresInSeconds = max(60, min(3600, (int) ($input['expires_in_seconds'] ?? 300)));
        $generateOtp = array_key_exists('generate_otp', $input) ? (bool) $input['generate_otp'] : true;

        $details = $input['details'] ?? [];
        if (is_string($details) && trim($details) !== '') {
            $decodedDetails = json_decode($details, true);
            $details = is_array($decodedDetails) ? $decodedDetails : ['info' => $details];
        }
        if (! is_array($details)) {
            $details = [];
        }

        if ($actionType === '' || $summary === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'       => false,
                'message'  => 'action_type and summary are required.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $user = auth()->user();
        $userId = (int) ($user->id ?? 0);
        $profile = model(UserProfileModel::class)->getProfile($userId) ?? [];
        $requestedByUserId = trim((string) ($profile['employee_code'] ?? ''));
        if ($requestedByUserId === '') {
            $requestedByUserId = trim((string) ($user->username ?? '')) ?: ('USER_' . $userId);
        }
        $requestedByName = trim((string) ($profile['full_name'] ?? ''));
        if ($requestedByName === '') {
            $requestedByName = trim((string) ($user->username ?? 'HMIS Staff'));
        }
        $userGroups = method_exists($user, 'getGroups') ? (array) ($user->getGroups() ?? []) : [];
        if (! isset($details['requested_by_role']) && ! empty($userGroups)) {
            $details['requested_by_role'] = implode(', ', $userGroups);
        }

        $notifySvc = new BridgeNotifyService();

        // Department-wise Approver Routing + Strict Authority Check
        $resolvedApprover = null;
        if ($approverEmail === '' && $userId > 0) {
            $resolvedApprover = $notifySvc->resolveApproverForUser(
                $userId,
                $moduleScope !== '' ? $moduleScope : 'all',
                $requiredPermission !== '' ? $requiredPermission : null
            );

            if ($resolvedApprover !== null) {
                $approverEmail = $resolvedApprover['approver_email'];
                $details['assigned_approver'] = $resolvedApprover['approver_name'];
                $details['module_scope'] = $resolvedApprover['module_scope'];
            } else {
                $hasAnyMapping = ! empty((new \App\Models\UserApproverModel())->getApproversForUser($userId, $moduleScope !== '' ? $moduleScope : 'all'));
                if ($strictApprover || ($requiredPermission !== '' && $hasAnyMapping)) {
                    return $this->response->setStatusCode(403)->setJSON([
                        'ok'       => false,
                        'message'  => 'Access Denied: Your assigned department approver does not have permission for this action (or no eligible approver is mapped to your account).',
                        'csrfName' => csrf_token(),
                        'csrfHash' => csrf_hash(),
                    ]);
                }
            }
        }

        $payload = [
            'requested_by_user_id' => $requestedByUserId,
            'requested_by_name'    => $requestedByName,
            'approver_role'        => $approverRole,
            'action_type'          => $actionType,
            'reference_id'         => $referenceId,
            'summary'              => $summary,
            'details'              => $details,
            'expires_in_seconds'   => $expiresInSeconds,
            'generate_otp'         => $generateOtp,
        ];
        if ($approverEmail !== '' && filter_var($approverEmail, FILTER_VALIDATE_EMAIL)) {
            $payload['approver_email'] = $approverEmail;
        }

        $res = $notifySvc->requestPermission($payload);

        if (($res['ok'] ?? false) !== true || ! is_array($res['data'] ?? null)) {
            return $this->response->setStatusCode(502)->setJSON([
                'ok'       => false,
                'message'  => (string) ($res['message'] ?? 'Unable to create approval request on Bridge.'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $data = $res['data'];
        $requestUuid = trim((string) ($data['request_uuid'] ?? ''));
        if ($requestUuid === '') {
            return $this->response->setStatusCode(502)->setJSON([
                'ok'       => false,
                'message'  => 'Bridge did not return a valid request_uuid.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $bridgeApproverEmail = trim((string) ($data['approver_email'] ?? $approverEmail));
        $status = strtolower(trim((string) ($data['status'] ?? 'pending'))) ?: 'pending';
        $expiresAtRaw = (string) ($data['expires_at'] ?? '');
        $expiresAt = BridgeNotifyService::normalizeDateTime($expiresAtRaw) ?? date('Y-m-d H:i:s', time() + $expiresInSeconds);

        $logModel = new HmisApprovalLogModel();
        if ($this->db->tableExists('hmis_approval_logs')) {
            $logModel->insert([
                'request_uuid'         => $requestUuid,
                'action_type'          => $actionType,
                'reference_id'         => $referenceId !== '' ? $referenceId : null,
                'requested_by_user_id' => $requestedByUserId,
                'approver_email'       => $bridgeApproverEmail !== '' ? $bridgeApproverEmail : null,
                'status'               => $status,
                'expires_at'           => $expiresAt,
            ]);
        }

        return $this->response->setStatusCode(201)->setJSON([
            'ok'                 => true,
            'request_uuid'       => $requestUuid,
            'approver_email'     => $bridgeApproverEmail,
            'status'             => $status,
            'expires_at'         => $expiresAtRaw !== '' ? $expiresAtRaw : $expiresAt,
            'expires_in_seconds' => $expiresInSeconds,
            'csrfName'           => csrf_token(),
            'csrfHash'           => csrf_hash(),
        ]);
    }

    /**
     * GET /notify-approval/status/(:segment)
     * Polls Bridge for current approval status and syncs to hmis_approval_logs.
     */
    public function status(string $requestUuid)
    {
        if (! function_exists('auth') || ! auth()->loggedIn()) {
            return $this->response->setStatusCode(401)->setJSON([
                'ok'      => false,
                'message' => 'Authentication required.',
            ]);
        }

        $requestUuid = trim($requestUuid);
        $notifySvc = new BridgeNotifyService();
        $res = $notifySvc->getPermissionStatus($requestUuid);

        $logModel = new HmisApprovalLogModel();
        $localRow = $this->db->tableExists('hmis_approval_logs') ? $logModel->findByUuid($requestUuid) : null;

        if (($res['ok'] ?? false) !== true || ! is_array($res['data'] ?? null)) {
            return $this->response->setStatusCode(502)->setJSON([
                'ok'      => false,
                'status'  => (string) ($localRow['status'] ?? 'pending'),
                'message' => (string) ($res['message'] ?? 'Unable to fetch approval status from Bridge.'),
            ]);
        }

        $data = $res['data'];
        $status = strtolower(trim((string) ($data['status'] ?? 'pending'))) ?: 'pending';
        $decidedByEmail = trim((string) ($data['decided_by_email'] ?? ''));
        $decidedAtRaw = (string) ($data['decided_at'] ?? '');
        $decisionNote = trim((string) ($data['decision_note'] ?? ''));

        if ($localRow !== null) {
            $update = ['status' => $status];
            if ($decidedByEmail !== '') {
                $update['decided_by_email'] = $decidedByEmail;
            }
            if ($decisionNote !== '') {
                $update['decision_note'] = $decisionNote;
            }
            if ($decidedAtRaw !== '') {
                $update['decided_at'] = BridgeNotifyService::normalizeDateTime($decidedAtRaw);
            }
            $logModel->update((int) $localRow['id'], $update);
        }

        return $this->response->setJSON([
            'ok'               => true,
            'request_uuid'     => $requestUuid,
            'status'           => $status,
            'decided_by_email' => $decidedByEmail !== '' ? $decidedByEmail : ($localRow['decided_by_email'] ?? null),
            'decided_at'       => $decidedAtRaw !== '' ? $decidedAtRaw : ($localRow['decided_at'] ?? null),
            'decision_note'    => $decisionNote !== '' ? $decisionNote : ($localRow['decision_note'] ?? null),
            'expires_at'       => $localRow['expires_at'] ?? null,
        ]);
    }

    /**
     * POST /notify-approval/verify-otp/(:segment)
     * Verifies 6-digit OTP entered at HMIS counter and marks request approved locally.
     */
    public function verifyOtp(string $requestUuid)
    {
        if (! function_exists('auth') || ! auth()->loggedIn()) {
            return $this->response->setStatusCode(401)->setJSON([
                'ok'      => false,
                'message' => 'Authentication required.',
            ]);
        }

        $input = $this->readInput();

        $otp = trim((string) ($input['otp'] ?? ''));
        $note = trim((string) ($input['note'] ?? 'Verified at HMIS counter'));

        $notifySvc = new BridgeNotifyService();
        $res = $notifySvc->verifyPermissionOtp($requestUuid, $otp, $note);

        $data = is_array($res['data'] ?? null) ? $res['data'] : [];
        $verified = ($res['ok'] ?? false) === true && (! array_key_exists('verified', $data) || (bool) $data['verified'] === true);

        if (! $verified) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'       => false,
                'verified' => false,
                'message'  => (string) ($res['message'] ?? 'Invalid or expired OTP.'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $logModel = new HmisApprovalLogModel();
        if ($this->db->tableExists('hmis_approval_logs')) {
            $localRow = $logModel->findByUuid($requestUuid);
            if ($localRow !== null) {
                $logModel->update((int) $localRow['id'], [
                    'status'           => 'approved',
                    'decided_by_email' => (string) ($data['decided_by_email'] ?? $localRow['approver_email'] ?? 'otp-verified'),
                    'decision_note'    => $note,
                    'decided_at'       => date('Y-m-d H:i:s'),
                ]);
            }
        }

        return $this->response->setJSON([
            'ok'           => true,
            'verified'     => true,
            'status'       => 'approved',
            'request_uuid' => $requestUuid,
            'message'      => 'OTP verified. Approval granted.',
            'csrfName'     => csrf_token(),
            'csrfHash'     => csrf_hash(),
        ]);
    }

    /**
     * POST /notify-approval/grant-record-access
     * Consumes an approved request UUID and issues a record-scoped grant
     * (patient_id + entity_type + entity_id) with auto-lock on finalize.
     */
    public function grantRecordAccess()
    {
        if (! function_exists('auth') || ! auth()->loggedIn()) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Authentication required.']);
        }

        $input = $this->readInput();
        $requestUuid = trim((string) ($input['approval_request_uuid'] ?? $input['request_uuid'] ?? ''));
        $patientId = (int) ($input['patient_id'] ?? 0);
        $moduleScope = strtolower(trim((string) ($input['module_scope'] ?? 'billing')));
        $entityType = trim((string) ($input['entity_type'] ?? ''));
        $entityId = trim((string) ($input['entity_id'] ?? ''));
        $actionType = trim((string) ($input['action_type'] ?? ''));
        $referenceId = trim((string) ($input['reference_id'] ?? ''));
        $requiredPermission = trim((string) ($input['required_permission'] ?? ''));
        $reason = trim((string) ($input['reason'] ?? ''));
        $ttlMinutes = max(5, min(120, (int) ($input['ttl_minutes'] ?? 30)));

        if ($requestUuid === '' || $entityType === '' || $entityId === '' || $actionType === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'       => false,
                'message'  => 'Missing required record-grant fields.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $userId = (int) (auth()->user()->id ?? 0);
        $notifySvc = new BridgeNotifyService();

        // Re-verify approver authority server-side (zero privilege escalation)
        $resolvedApprover = $notifySvc->resolveApproverForUser(
            $userId,
            $moduleScope !== '' ? $moduleScope : 'all',
            $requiredPermission !== '' ? $requiredPermission : null
        );
        if ($requiredPermission !== '' && $resolvedApprover === null) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'       => false,
                'message'  => 'Access Denied: No eligible department approver holds the required permission.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        if (! $notifySvc->consumeApprovedRequest($requestUuid, $actionType, $referenceId !== '' ? $referenceId : null)) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'       => false,
                'message'  => 'Approval is invalid, expired, rejected, or already consumed.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $approverUserId = (int) ($resolvedApprover['approver_user_id'] ?? 0);
        $grantId = $notifySvc->recordAccessGrant(
            $userId,
            $approverUserId,
            $patientId,
            $moduleScope,
            $entityType,
            $entityId,
            $actionType,
            $requestUuid,
            $requiredPermission !== '' ? $requiredPermission : null,
            $reason,
            true,
            $ttlMinutes
        );

        $this->auditClinicalUpdate('mobile_record_grant', $actionType, $entityType . ':' . $entityId, null, [
            'grant_id'         => $grantId,
            'patient_id'       => $patientId,
            'user_id'          => $userId,
            'approver_user_id' => $approverUserId,
            'approval_uuid'    => $requestUuid,
            'ttl_minutes'      => $ttlMinutes,
        ]);

        return $this->response->setJSON([
            'ok'       => true,
            'grant_id' => $grantId,
            'message'  => 'Record access granted (will auto-lock after finalize).',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /**
     * POST /notify-approval/revoke-grant/(:num)
     * Immediately revokes an active record-scoped grant.
     */
    public function revokeGrant(int $grantId)
    {
        if (! function_exists('auth') || ! auth()->loggedIn()) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Authentication required.']);
        }

        $actor = auth()->user();
        if (! $actor->can('users.edit') && ! $actor->can('users.manage-admins') && ! $actor->inGroup('superadmin', 'admin')) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'Permission denied.']);
        }

        $revoked = (new \App\Models\RecordAccessGrantModel())->revokeById($grantId, (int) ($actor->id ?? 0));

        return $this->response->setJSON([
            'ok'       => $revoked,
            'message'  => $revoked ? 'Record grant revoked and locked immediately.' : 'Grant already closed or not found.',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /**
     * Safely read either JSON or form-encoded POST input without throwing on non-JSON bodies.
     *
     * @return array<string, mixed>
     */
    private function readInput(): array
    {
        $contentType = strtolower((string) $this->request->getHeaderLine('Content-Type'));
        if (str_contains($contentType, 'application/json')) {
            try {
                $json = $this->request->getJSON(true);
                if (is_array($json) && $json !== []) {
                    return $json;
                }
            } catch (\Throwable $e) {
            }
        }

        $post = $this->request->getPost();
        return is_array($post) ? $post : [];
    }

    /**
     * Reusable server-side helper: verifies approval & atomically marks consumed_at
     * so an approval UUID cannot be replayed.
     */
    public static function consumeApprovedRequest(
        string $requestUuid,
        string $expectedActionType,
        ?string $expectedRefId = null
    ): bool {
        return (new BridgeNotifyService())->consumeApprovedRequest(
            $requestUuid,
            $expectedActionType,
            $expectedRefId
        );
    }
}
