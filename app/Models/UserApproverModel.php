<?php

namespace App\Models;

use CodeIgniter\Model;

class UserApproverModel extends Model
{
    public const MODULE_SCOPES = [
        'all'       => 'All Departments (Default)',
        'billing'   => 'Billing (OPD / Charges / Refunds)',
        'ipd'       => 'IPD Billing & Discharge',
        'opd'       => 'OPD & Consultations',
        'pharmacy'  => 'Pharmacy / Medical Store',
        'diagnosis' => 'Diagnosis (Pathology & Radiology)',
        'finance'   => 'Finance & Accounts',
        'settings'  => 'Admin & User Security',
    ];

    protected $table            = 'hmis_user_approvers';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'approver_user_id',
        'module_scope',
        'can_approve',
        'receive_alerts',
        'priority',
        'is_active',
        'created_by',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get all active approver mappings for a specific staff user.
     *
     * @return list<array<string, mixed>>
     */
    public function getApproversForUser(int $userId, ?string $moduleScope = null): array
    {
        if ($userId <= 0 || ! $this->db->tableExists($this->table)) {
            return [];
        }

        $builder = $this->db->table($this->table . ' ua')
            ->select('ua.*, u.username as approver_username, u.active as approver_active, p.full_name as approver_name, p.notify_google_email as approver_email, p.notify_role as approver_notify_role, p.notify_enabled as approver_notify_enabled')
            ->join('users u', 'u.id = ua.approver_user_id', 'inner')
            ->join('user_profiles p', 'p.user_id = ua.approver_user_id', 'left')
            ->where('ua.user_id', $userId)
            ->where('ua.is_active', 1)
            ->where('u.active', 1);

        if ($moduleScope !== null && $moduleScope !== '' && $moduleScope !== 'all') {
            $builder->whereIn('ua.module_scope', [$moduleScope, 'all']);
            // Prefer exact module_scope match over 'all', then lower priority number
            $builder->orderBy("CASE WHEN ua.module_scope = " . $this->db->escape($moduleScope) . " THEN 0 ELSE 1 END", 'ASC', false);
        }

        $builder->orderBy('ua.priority', 'ASC')->orderBy('ua.id', 'ASC');

        return $builder->get()->getResultArray();
    }

    /**
     * Get all approver mappings across the hospital for the Admin UI.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllMappings(): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        return $this->db->table($this->table . ' ua')
            ->select('ua.*')
            ->select('u1.username as staff_username, p1.full_name as staff_name')
            ->select('u2.username as approver_username, p2.full_name as approver_name, p2.notify_google_email as approver_email, p2.notify_enabled as approver_notify_enabled')
            ->join('users u1', 'u1.id = ua.user_id', 'inner')
            ->join('user_profiles p1', 'p1.user_id = ua.user_id', 'left')
            ->join('users u2', 'u2.id = ua.approver_user_id', 'inner')
            ->join('user_profiles p2', 'p2.user_id = ua.approver_user_id', 'left')
            ->where('ua.is_active', 1)
            ->orderBy('u1.username', 'ASC')
            ->orderBy('ua.module_scope', 'ASC')
            ->orderBy('ua.priority', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * List all active HMIS users who have Mobile App Notify linked & enabled (eligible approvers).
     *
     * @return list<array<string, mixed>>
     */
    public function getEligibleApproverUsers(): array
    {
        if (! $this->db->tableExists('user_profiles') || ! $this->db->fieldExists('notify_google_email', 'user_profiles')) {
            return [];
        }

        $rows = $this->db->table('users u')
            ->select('u.id, u.username, p.full_name, p.department, p.designation, p.notify_google_email, p.notify_role, p.notify_enabled')
            ->join('user_profiles p', 'p.user_id = u.id', 'inner')
            ->where('u.active', 1)
            ->where('u.deleted_at IS NULL', null, false)
            ->where('p.notify_enabled', 1)
            ->where('p.notify_google_email IS NOT NULL', null, false)
            ->where('p.notify_google_email !=', '')
            ->orderBy('p.full_name', 'ASC')
            ->orderBy('u.username', 'ASC')
            ->get()
            ->getResultArray();

        $groups = $this->db->table('auth_groups_users')->get()->getResultArray();
        $groupMap = [];
        foreach ($groups as $g) {
            $groupMap[(int) $g['user_id']][] = (string) $g['group'];
        }

        foreach ($rows as &$r) {
            $r['groups'] = $groupMap[(int) $r['id']] ?? [];
        }
        unset($r);

        return $rows;
    }

    /**
     * Upsert a user -> approver mapping for a module scope.
     */
    public function saveMapping(
        int $userId,
        int $approverUserId,
        string $moduleScope = 'all',
        bool $canApprove = true,
        bool $receiveAlerts = true,
        int $priority = 1,
        ?int $createdBy = null
    ): bool {
        if ($userId <= 0 || $approverUserId <= 0 || $userId === $approverUserId) {
            return false;
        }

        $moduleScope = strtolower(trim($moduleScope));
        if (! array_key_exists($moduleScope, self::MODULE_SCOPES)) {
            $moduleScope = 'all';
        }

        $existing = $this->where('user_id', $userId)
            ->where('approver_user_id', $approverUserId)
            ->where('module_scope', $moduleScope)
            ->first();

        $data = [
            'user_id'          => $userId,
            'approver_user_id' => $approverUserId,
            'module_scope'     => $moduleScope,
            'can_approve'      => $canApprove ? 1 : 0,
            'receive_alerts'   => $receiveAlerts ? 1 : 0,
            'priority'         => max(1, min(9, $priority)),
            'is_active'        => 1,
        ];

        if (is_array($existing) && ! empty($existing['id'])) {
            return (bool) $this->update((int) $existing['id'], $data);
        }

        $data['created_by'] = $createdBy;
        return (bool) $this->insert($data);
    }
}
