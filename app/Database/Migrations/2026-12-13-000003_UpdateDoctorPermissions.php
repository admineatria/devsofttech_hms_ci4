<?php

namespace App\Database\Migrations;

use App\Libraries\RoleRegistry;
use CodeIgniter\Database\Migration;

class UpdateDoctorPermissions extends Migration
{
    /**
     * @var list<string>
     */
    private const ADDED_PERMISSIONS = [
        'doctor_work.appointment.view',
        'doctor_work.rx_group.manage',
        'doctor_work.template_workspace.access',
    ];

    /**
     * @var list<string>
     */
    private const REMOVED_PERMISSIONS = [
        'diagnosis.access',
    ];

    public function up()
    {
        if (! $this->tableExists('auth_roles') || ! $this->tableExists('auth_role_permissions')) {
            return;
        }

        $role = $this->db->table('auth_roles')->select('id')->where('alias', 'doctor')->get(1)->getRowArray();
        if ($role === null) {
            return;
        }

        $roleId = (int) $role['id'];
        $now = date('Y-m-d H:i:s');

        foreach (self::ADDED_PERMISSIONS as $permission) {
            $exists = $this->db->table('auth_role_permissions')
                ->where('role_id', $roleId)
                ->where('permission', $permission)
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('auth_role_permissions')->insert([
                    'role_id'    => $roleId,
                    'permission' => $permission,
                    'created_at' => $now,
                ]);
            }
        }

        $this->db->table('auth_role_permissions')
            ->where('role_id', $roleId)
            ->whereIn('permission', self::REMOVED_PERMISSIONS)
            ->delete();

        (new RoleRegistry($this->db))->publish();
    }

    public function down()
    {
        if (! $this->tableExists('auth_roles') || ! $this->tableExists('auth_role_permissions')) {
            return;
        }

        $role = $this->db->table('auth_roles')->select('id')->where('alias', 'doctor')->get(1)->getRowArray();
        if ($role === null) {
            return;
        }

        $roleId = (int) $role['id'];
        $now = date('Y-m-d H:i:s');

        $this->db->table('auth_role_permissions')
            ->where('role_id', $roleId)
            ->whereIn('permission', self::ADDED_PERMISSIONS)
            ->delete();

        foreach (self::REMOVED_PERMISSIONS as $permission) {
            $exists = $this->db->table('auth_role_permissions')
                ->where('role_id', $roleId)
                ->where('permission', $permission)
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('auth_role_permissions')->insert([
                    'role_id'    => $roleId,
                    'permission' => $permission,
                    'created_at' => $now,
                ]);
            }
        }

        (new RoleRegistry($this->db))->publish();
    }

    private function tableExists(string $table): bool
    {
        return $this->db->query('SHOW TABLES LIKE ' . $this->db->escape($table))->getRowArray() !== null;
    }
}
