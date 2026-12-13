<?php

namespace App\Database\Migrations;

use App\Libraries\RoleRegistry;
use CodeIgniter\Database\Migration;

class AddOpdQueueScopePermissions extends Migration
{
    public function up()
    {
        if (! $this->tableExists('auth_roles') || ! $this->tableExists('auth_role_permissions')) {
            return;
        }

        $role = $this->db->table('auth_roles')->select('id')->where('alias', 'doctor')->get(1)->getRowArray();
        if ($role !== null) {
            $roleId = (int) $role['id'];
            $exists = $this->db->table('auth_role_permissions')
                ->where('role_id', $roleId)
                ->where('permission', 'doctor_work.appointment.view_self')
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('auth_role_permissions')->insert([
                    'role_id'    => $roleId,
                    'permission' => 'doctor_work.appointment.view_self',
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        (new RoleRegistry($this->db))->publish();
    }

    public function down()
    {
        if (! $this->tableExists('auth_roles') || ! $this->tableExists('auth_role_permissions')) {
            return;
        }

        $this->db->table('auth_role_permissions')
            ->whereIn('permission', ['doctor_work.appointment.view_self', 'doctor_work.appointment.view_others'])
            ->delete();

        (new RoleRegistry($this->db))->publish();
    }

    private function tableExists(string $table): bool
    {
        return $this->db->query('SHOW TABLES LIKE ' . $this->db->escape($table))->getRowArray() !== null;
    }
}
