<?php

namespace App\Models;

use CodeIgniter\Model;

class RecordAccessGrantModel extends Model
{
    protected $table            = 'hmis_record_access_grants';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'approver_user_id',
        'patient_id',
        'module_scope',
        'entity_type',
        'entity_id',
        'action_type',
        'required_permission',
        'approval_request_uuid',
        'reason',
        'auto_lock_on_finalize',
        'granted_at',
        'expires_at',
        'closed_at',
        'closed_reason',
        'closed_by',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Check whether a user currently holds an active, unexpired, non-closed grant
     * for a specific record (entity_type + entity_id) and optional action_type.
     */
    public function findActiveGrant(
        int $userId,
        string $entityType,
        string $entityId,
        ?string $actionType = null
    ): ?array {
        if ($userId <= 0 || trim($entityType) === '' || trim($entityId) === '' || ! $this->db->tableExists($this->table)) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $builder = $this->where('user_id', $userId)
            ->where('entity_type', trim($entityType))
            ->where('entity_id', trim($entityId))
            ->where('closed_at IS NULL', null, false)
            ->where('expires_at >=', $now);

        if ($actionType !== null && trim($actionType) !== '') {
            $builder->where('action_type', trim($actionType));
        }

        $row = $builder->orderBy('id', 'DESC')->first();
        return is_array($row) ? $row : null;
    }

    /**
     * Auto-lock / close all open grants for a specific record when finalized or re-confirmed.
     */
    public function closeGrantsForEntity(
        string $entityType,
        string $entityId,
        string $reason = 'finalized',
        ?int $userId = null,
        ?int $closedBy = null
    ): int {
        if (trim($entityType) === '' || trim($entityId) === '' || ! $this->db->tableExists($this->table)) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $builder = $this->db->table($this->table)
            ->where('entity_type', trim($entityType))
            ->where('entity_id', trim($entityId))
            ->where('closed_at IS NULL', null, false);

        if ($userId !== null && $userId > 0) {
            $builder->where('user_id', $userId);
        }

        $builder->update([
            'closed_at'     => $now,
            'closed_reason' => mb_substr(trim($reason), 0, 80),
            'closed_by'     => $closedBy,
            'updated_at'    => $now,
        ]);

        return $this->db->affectedRows();
    }

    /**
     * Revoke a specific grant immediately by ID.
     */
    public function revokeById(int $grantId, int $revokedBy): bool
    {
        if ($grantId <= 0 || ! $this->db->tableExists($this->table)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table($this->table)
            ->where('id', $grantId)
            ->where('closed_at IS NULL', null, false)
            ->update([
                'closed_at'     => $now,
                'closed_reason' => 'revoked',
                'closed_by'     => $revokedBy,
                'updated_at'    => $now,
            ]);

        return $this->db->affectedRows() === 1;
    }

    /**
     * List active (open & unexpired) record-scoped grants for Admin monitoring / revocation.
     *
     * @return list<array<string, mixed>>
     */
    public function getActiveGrantsList(int $limit = 100): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $now = date('Y-m-d H:i:s');
        return $this->db->table($this->table . ' g')
            ->select('g.*')
            ->select('u1.username as staff_username, p1.full_name as staff_name')
            ->select('u2.username as approver_username, p2.full_name as approver_name')
            ->select('pm.p_code as patient_uhid, pm.p_fname as patient_name')
            ->join('users u1', 'u1.id = g.user_id', 'left')
            ->join('user_profiles p1', 'p1.user_id = g.user_id', 'left')
            ->join('users u2', 'u2.id = g.approver_user_id', 'left')
            ->join('user_profiles p2', 'p2.user_id = g.approver_user_id', 'left')
            ->join('patient_master pm', 'pm.id = g.patient_id', 'left')
            ->where('g.closed_at IS NULL', null, false)
            ->where('g.expires_at >=', $now)
            ->orderBy('g.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}
