<?php

namespace App\Database\Migrations;

use App\Libraries\PermissionCatalog;
use App\Libraries\RoleRegistry;
use CodeIgniter\Database\Migration;

class CleanupUnusedAuthRoles extends Migration
{
    /**
     * Legacy / boilerplate / duplicate stock roles that should no longer be locked as built-in.
     * Any of these with 0 assigned non-deleted users will be deactivated automatically.
     * Roles that still have assigned users (e.g. `user`) remain active until those users
     * are reassigned, after which they can be deactivated and deleted from Role Master.
     *
     * @var list<string>
     */
    private const UNUSED_ROLES = [
        'beta',
        'department_head',
        'developer',
        'stock_requester',
        'stock_issuer',
        'user',
    ];

    public function up()
    {
        if (! $this->tableExists('auth_roles') || ! $this->tableExists('auth_role_permissions')) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        foreach (self::UNUSED_ROLES as $alias) {
            $role = $this->db->table('auth_roles')->where('alias', $alias)->get(1)->getRowArray();
            if ($role === null) {
                continue;
            }

            $assignedUsers = $this->countAssignedUsers($alias);
            $update = [
                'is_builtin' => 0,
                'updated_at' => $now,
            ];

            if ($assignedUsers === 0) {
                $update['is_active'] = 0;
            }

            $this->db->table('auth_roles')->where('id', (int) $role['id'])->update($update);
        }

        // Remove redundant child permissions already covered by a scope.* wildcard on the same role
        $roles = $this->db->table('auth_roles')->select('id, alias')->get()->getResultArray();
        foreach ($roles as $role) {
            if (($role['alias'] ?? '') === 'superadmin') {
                continue;
            }
            $roleId = (int) $role['id'];
            $rawPerms = array_column(
                $this->db->table('auth_role_permissions')->select('permission')->where('role_id', $roleId)->get()->getResultArray(),
                'permission'
            );
            $normalized = PermissionCatalog::normalize($rawPerms);
            $redundant = array_diff($rawPerms, $normalized);
            if (! empty($redundant)) {
                $this->db->table('auth_role_permissions')
                    ->where('role_id', $roleId)
                    ->whereIn('permission', array_values($redundant))
                    ->delete();
            }
        }

        (new RoleRegistry($this->db))->publish();
    }

    public function down()
    {
        if (! $this->tableExists('auth_roles')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('auth_roles')
            ->whereIn('alias', self::UNUSED_ROLES)
            ->update([
                'is_builtin' => 1,
                'is_active'  => 1,
                'updated_at' => $now,
            ]);

        (new RoleRegistry($this->db))->publish();
    }

    private function countAssignedUsers(string $alias): int
    {
        if (! $this->tableExists('auth_groups_users') || ! $this->tableExists('users')) {
            return 0;
        }

        return (int) $this->db->table('auth_groups_users gu')
            ->join('users u', 'u.id = gu.user_id')
            ->where('gu.group', $alias)
            ->where('u.deleted_at IS NULL')
            ->countAllResults();
    }

    private function tableExists(string $table): bool
    {
        return $this->db->query('SHOW TABLES LIKE ' . $this->db->escape($table))->getRowArray() !== null;
    }
}
