<?php

namespace App\Database\Migrations;

use App\Libraries\RoleRegistry;
use CodeIgniter\Database\Migration;

class UpdateStockManagerPermissions extends Migration
{
    public function up()
    {
        if (! $this->tableExists('auth_roles') || ! $this->tableExists('auth_role_permissions')) {
            return;
        }

        $role = $this->db->table('auth_roles')->select('id')->where('alias', 'stock_manager')->get(1)->getRowArray();
        if ($role === null) {
            return;
        }

        $roleId = (int) $role['id'];
        $now = date('Y-m-d H:i:s');

        $this->db->transStart();
        $this->db->table('auth_role_permissions')->where('role_id', $roleId)->delete();
        foreach (['hospital_stock.*', 'settings.bed_status.view'] as $permission) {
            $this->db->table('auth_role_permissions')->insert([
                'role_id'    => $roleId,
                'permission' => $permission,
                'created_at' => $now,
            ]);
        }
        $this->db->transComplete();

        (new RoleRegistry($this->db))->publish();
    }

    public function down()
    {
        // Keep current permissions on rollback.
    }

    private function tableExists(string $table): bool
    {
        return $this->db->query('SHOW TABLES LIKE ' . $this->db->escape($table))->getRowArray() !== null;
    }
}
