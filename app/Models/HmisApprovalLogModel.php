<?php

namespace App\Models;

use CodeIgniter\Model;

class HmisApprovalLogModel extends Model
{
    protected $table            = 'hmis_approval_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'request_uuid',
        'action_type',
        'reference_id',
        'requested_by_user_id',
        'approver_email',
        'status',
        'decided_by_email',
        'decision_note',
        'decided_at',
        'expires_at',
        'consumed_at',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function findByUuid(string $requestUuid): ?array
    {
        $requestUuid = trim($requestUuid);
        if ($requestUuid === '') {
            return null;
        }

        $row = $this->where('request_uuid', $requestUuid)->first();
        return is_array($row) ? $row : null;
    }

    /**
     * Atomically mark an approved, unconsumed request as consumed.
     * Prevents replay attacks where the same approval UUID is reused.
     */
    public function markConsumedAtomically(
        string $requestUuid,
        string $expectedActionType,
        ?string $expectedRefId = null
    ): bool {
        $requestUuid = trim($requestUuid);
        if ($requestUuid === '' || ! $this->db->tableExists($this->table)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $builder = $this->db->table($this->table)
            ->where('request_uuid', $requestUuid)
            ->where('action_type', $expectedActionType)
            ->where('status', 'approved')
            ->where('consumed_at IS NULL', null, false);

        if ($expectedRefId !== null && trim($expectedRefId) !== '') {
            $builder->where('reference_id', trim($expectedRefId));
        }

        $builder->update([
            'consumed_at' => $now,
            'updated_at'  => $now,
        ]);

        return $this->db->affectedRows() === 1;
    }
}
