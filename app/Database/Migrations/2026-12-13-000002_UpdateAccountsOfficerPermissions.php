<?php

namespace App\Database\Migrations;

use App\Libraries\RoleRegistry;
use CodeIgniter\Database\Migration;

class UpdateAccountsOfficerPermissions extends Migration
{
    /**
     * @var list<string>
     */
    private const ADDED_PERMISSIONS = [
        'finance.access',
        'finance.bank.deposit.create',
        'finance.compliance.view',
        'finance.doctor_payout.manage',
        'finance.vendor.manage',
        'finance.po.manage',
        'finance.grn.manage',
        'finance.invoice.manage',
        'reports.access',
        'reports.collection.view',
        'reports.insurance_credit.view',
        'reports.billing_operations.view',
        'billing.refund.view',
        'billing.refund.manage',
        'billing.payment_request.view',
        'billing.payment_request.manage',
    ];

    public function up()
    {
        if (! $this->tableExists('auth_roles') || ! $this->tableExists('auth_role_permissions')) {
            return;
        }

        $role = $this->db->table('auth_roles')->select('id')->where('alias', 'accounts_officer')->get(1)->getRowArray();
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

        (new RoleRegistry($this->db))->publish();
    }

    public function down()
    {
        if (! $this->tableExists('auth_roles') || ! $this->tableExists('auth_role_permissions')) {
            return;
        }

        $role = $this->db->table('auth_roles')->select('id')->where('alias', 'accounts_officer')->get(1)->getRowArray();
        if ($role === null) {
            return;
        }

        $this->db->table('auth_role_permissions')
            ->where('role_id', (int) $role['id'])
            ->whereIn('permission', self::ADDED_PERMISSIONS)
            ->delete();

        (new RoleRegistry($this->db))->publish();
    }

    private function tableExists(string $table): bool
    {
        return $this->db->query('SHOW TABLES LIKE ' . $this->db->escape($table))->getRowArray() !== null;
    }
}
