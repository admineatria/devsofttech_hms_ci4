<?php

namespace App\Models;

use CodeIgniter\Model;

class UserProfileModel extends Model
{
    protected $table = 'user_profiles';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'user_id',
        'full_name',
        'phone_no',
        'doctor_id',
        'nurse_id',
        'department',
        'designation',
        'employee_code',
        'avatar',
        'notify_google_email',
        'notify_role',
        'notify_enabled',
        'notify_synced_at',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get profile for a specific user.
     */
    public function getProfile(int $userId): ?array
    {
        if ($userId <= 0 || ! $this->db->tableExists($this->table)) {
            return null;
        }

        return $this->where('user_id', $userId)->first();
    }

    /**
     * Save or update user profile.
     */
    public function saveProfile(int $userId, array $data): bool
    {
        if ($userId <= 0 || ! $this->db->tableExists($this->table)) {
            return false;
        }

        $existing = $this->where('user_id', $userId)->first();
        $fields = [
            'full_name'     => isset($data['full_name']) ? trim((string) $data['full_name']) : null,
            'phone_no'      => isset($data['phone_no']) ? trim((string) $data['phone_no']) : null,
            'doctor_id'     => ! empty($data['doctor_id']) ? (int) $data['doctor_id'] : null,
            'nurse_id'      => ! empty($data['nurse_id']) ? (int) $data['nurse_id'] : null,
            'department'    => isset($data['department']) ? trim((string) $data['department']) : null,
            'designation'   => isset($data['designation']) ? trim((string) $data['designation']) : null,
            'employee_code' => isset($data['employee_code']) ? trim((string) $data['employee_code']) : null,
        ];

        if (isset($data['avatar'])) {
            $fields['avatar'] = trim((string) $data['avatar']);
        }
        $hasNotifyCols = $this->db->fieldExists('notify_google_email', $this->table);
        if ($hasNotifyCols && array_key_exists('notify_google_email', $data)) {
            $emailVal = trim((string) ($data['notify_google_email'] ?? ''));
            $fields['notify_google_email'] = $emailVal !== '' ? strtolower($emailVal) : null;
        }
        if ($hasNotifyCols && array_key_exists('notify_role', $data)) {
            $roleVal = strtolower(trim((string) ($data['notify_role'] ?? 'staff')));
            $fields['notify_role'] = in_array($roleVal, ['admin', 'doctor', 'staff'], true) ? $roleVal : 'staff';
        }
        if ($hasNotifyCols && array_key_exists('notify_enabled', $data)) {
            $fields['notify_enabled'] = ! empty($data['notify_enabled']) ? 1 : 0;
        }
        if ($hasNotifyCols && array_key_exists('notify_synced_at', $data)) {
            $fields['notify_synced_at'] = $data['notify_synced_at'] ?: null;
        }

        if ($existing) {
            return (bool) $this->update($existing['id'], $fields);
        }

        $fields['user_id'] = $userId;
        return (bool) $this->insert($fields);
    }

    /**
     * Save or update only mobile notification settings for a user without clobbering profile fields.
     */
    public function saveNotifySettings(int $userId, array $data): bool
    {
        if ($userId <= 0 || ! $this->db->tableExists($this->table) || ! $this->db->fieldExists('notify_google_email', $this->table)) {
            return false;
        }

        $fields = [];
        if (array_key_exists('notify_google_email', $data)) {
            $emailVal = trim((string) ($data['notify_google_email'] ?? ''));
            $fields['notify_google_email'] = $emailVal !== '' ? strtolower($emailVal) : null;
        }
        if (array_key_exists('notify_role', $data)) {
            $roleVal = strtolower(trim((string) ($data['notify_role'] ?? 'staff')));
            $fields['notify_role'] = in_array($roleVal, ['admin', 'doctor', 'staff'], true) ? $roleVal : 'staff';
        }
        if (array_key_exists('notify_enabled', $data)) {
            $fields['notify_enabled'] = ! empty($data['notify_enabled']) ? 1 : 0;
        }
        if (array_key_exists('notify_synced_at', $data)) {
            $fields['notify_synced_at'] = $data['notify_synced_at'] ?: null;
        }

        if ($fields === []) {
            return true;
        }

        $existing = $this->where('user_id', $userId)->first();
        if ($existing) {
            return (bool) $this->update($existing['id'], $fields);
        }

        $fields['user_id'] = $userId;
        return (bool) $this->insert($fields);
    }

    /**
     * Delete profile for a specific user.
     */
    public function deleteProfile(int $userId): bool
    {
        if ($userId <= 0 || ! $this->db->tableExists($this->table)) {
            return false;
        }

        return (bool) $this->where('user_id', $userId)->delete();
    }

    /**
     * Get users with full profile, clinical link, and identity information.
     */
    public function getUsersList(array $filters = []): array
    {
        $hasProfiles = $this->db->tableExists('user_profiles');
        $hasNotifyCols = $hasProfiles && $this->db->fieldExists('notify_google_email', 'user_profiles');
        $hasDoctors = $hasProfiles && $this->db->tableExists('doctor_master');
        $hasDoctorReg = $hasDoctors && $this->db->fieldExists('doctor_reg_no', 'doctor_master');
        $hasNurses = $hasProfiles && $this->db->tableExists('nurse_master');

        $builder = $this->db->table('users u')
            ->select('u.id, u.username, u.active, u.status, u.created_at, u.deleted_at')
            ->select('ai.secret as email, ai.force_reset')
            ->join('auth_identities ai', 'ai.user_id = u.id AND ai.type = "email_password"', 'left');

        if ($hasProfiles) {
            $builder->select('p.full_name, p.phone_no, p.doctor_id, p.nurse_id, p.department, p.designation, p.employee_code, p.avatar')
                ->join('user_profiles p', 'p.user_id = u.id', 'left');

            if ($hasNotifyCols) {
                $builder->select('p.notify_google_email, p.notify_role, p.notify_enabled, p.notify_synced_at');
            }
        } else {
            $builder->select('NULL as full_name, NULL as phone_no, NULL as doctor_id, NULL as nurse_id, NULL as department, NULL as designation, NULL as employee_code, NULL as avatar', false);
        }

        if ($hasDoctors) {
            $builder->select('(CASE WHEN p.doctor_id IS NOT NULL AND d.id IS NOT NULL THEN TRIM(CONCAT(COALESCE(d.p_title, "Dr."), " ", COALESCE(d.p_fname, ""), " ", COALESCE(d.p_lname, ""))) ELSE NULL END) as linked_doctor_name', false)
                ->join('doctor_master d', 'd.id = p.doctor_id', 'left');
            if ($hasDoctorReg) {
                $builder->select('d.doctor_reg_no as linked_doctor_reg');
            } else {
                $builder->select('NULL as linked_doctor_reg', false);
            }
        } else {
            $builder->select('NULL as linked_doctor_name, NULL as linked_doctor_reg', false);
        }

        if ($hasNurses) {
            $builder->select('(CASE WHEN p.nurse_id IS NOT NULL AND n.id IS NOT NULL THEN n.name ELSE NULL END) as linked_nurse_name, n.nurse_code as linked_nurse_code', false)
                ->join('nurse_master n', 'n.id = p.nurse_id', 'left');
        } else {
            $builder->select('NULL as linked_nurse_name, NULL as linked_nurse_code', false);
        }

        // By default show non-deleted users
        if (! empty($filters['include_deleted'])) {
            // Include soft-deleted
        } else {
            $builder->where('u.deleted_at IS NULL');
        }

        if (isset($filters['active']) && $filters['active'] !== '') {
            $builder->where('u.active', (int) $filters['active']);
        }

        if (! empty($filters['search'])) {
            $s = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('u.username', $s)
                ->orLike('ai.secret', $s);
            if ($hasProfiles) {
                $builder->orLike('p.full_name', $s)
                    ->orLike('p.phone_no', $s)
                    ->orLike('p.employee_code', $s)
                    ->orLike('p.department', $s);
            }
            $builder->groupEnd();
        }

        $builder->orderBy('u.id', 'ASC');
        $users = $builder->get()->getResultArray();

        // Attach groups/roles
        $groups = $this->db->table('auth_groups_users')->get()->getResultArray();
        $userGroups = [];
        foreach ($groups as $g) {
            $userGroups[(int) $g['user_id']][] = $g['group'];
        }

        foreach ($users as &$user) {
            $uid = (int) $user['id'];
            $user['groups'] = $userGroups[$uid] ?? [];
        }
        unset($user);

        // Filter by role if requested
        if (! empty($filters['role'])) {
            $roleFilter = strtolower(trim((string) $filters['role']));
            $users = array_values(array_filter($users, fn($u) => in_array($roleFilter, $u['groups'], true)));
        }

        return $users;
    }

    /**
     * Get active doctors for dropdown mapping.
     */
    public function getActiveDoctors(): array
    {
        if (! $this->db->tableExists('doctor_master')) {
            return [];
        }

        $select = 'id, p_title, p_fname, p_lname, email1, mphone1, active';
        if ($this->db->fieldExists('doctor_reg_no', 'doctor_master')) {
            $select .= ', doctor_reg_no';
        }

        return $this->db->table('doctor_master')
            ->select($select)
            ->where('active', '1')
            ->orWhere('active', 1)
            ->orderBy('p_fname', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Get active nurses for dropdown mapping.
     */
    public function getActiveNurses(): array
    {
        if (! $this->db->tableExists('nurse_master')) {
            return [];
        }

        return $this->db->table('nurse_master')
            ->select('id, nurse_code, name, email, contact_no, designation, is_active')
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Get user profile by linked doctor ID.
     */
    public function getByDoctorId(int $doctorId): ?array
    {
        if ($doctorId <= 0 || ! $this->db->tableExists($this->table)) {
            return null;
        }

        return $this->where('doctor_id', $doctorId)->first();
    }

    /**
     * Get user profile by linked nurse ID.
     */
    public function getByNurseId(int $nurseId): ?array
    {
        if ($nurseId <= 0 || ! $this->db->tableExists($this->table)) {
            return null;
        }

        return $this->where('nurse_id', $nurseId)->first();
    }
}
