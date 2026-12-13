<?php

namespace App\Database\Migrations;

use App\Libraries\RoleRegistry;
use CodeIgniter\Database\Migration;

class UpdateBillingCashierPermissions extends Migration
{
    /**
     * Safe counter-cashier permission set (replaces billing.* wildcard and removes
     * supervisor/destructive overrides and master-rate editing).
     *
     * @var list<string>
     */
    private const PERMISSIONS = [
        'billing.access',
        'billing.opd.edit',
        'billing.opd.pay',
        'billing.charges.view',
        'billing.charges.edit',
        'billing.charges.pay',
        'billing.ipd.access',
        'billing.ipd.current-admission',
        'billing.ipd.invoice',
        'billing.ipd.cash-balance',
        'billing.ipd.admission.edit',
        'billing.ipd.bill.print',
        'billing.payment_request.view',
        'billing.refund.view',
        'billing.items.view',
        'billing.packages.view',
        'finance.workflow.view',
        'finance.cash.billing.submit',
        'finance.bank.deposit.create',
        'abdm.abha.create',
        'ipd_discharge.view',
        'reports.collection.view',
        'settings.bed_status.view',
    ];

    public function up()
    {
        if (! $this->tableExists('auth_roles') || ! $this->tableExists('auth_role_permissions')) {
            return;
        }

        $role = $this->db->table('auth_roles')->select('id')->where('alias', 'billing_cashier')->get(1)->getRowArray();
        if ($role === null) {
            return;
        }

        $roleId = (int) $role['id'];
        $now = date('Y-m-d H:i:s');

        $this->db->transStart();
        $this->db->table('auth_role_permissions')->where('role_id', $roleId)->delete();
        foreach (self::PERMISSIONS as $permission) {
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
        // Keep current permissions on rollback to avoid breaking live billing counters.
    }

    private function tableExists(string $table): bool
    {
        return $this->db->query('SHOW TABLES LIKE ' . $this->db->escape($table))->getRowArray() !== null;
    }
}
