<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddHospitalStoreSupplierLedgerAndPayouts extends Migration
{
    public function up()
    {
        // 1. Add payment_status and paid_amount to hsm_grns
        if ($this->db->tableExists('hsm_grns')) {
            $cols = array_map(static fn($f) => $f->name, $this->db->getFieldData('hsm_grns'));
            $add = [];
            if (! in_array('paid_amount', $cols, true)) {
                $add['paid_amount'] = ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0];
            }
            if (! in_array('payment_status', $cols, true)) {
                $add['payment_status'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'unpaid'];
            }
            if ($add !== []) {
                $this->forge->addColumn('hsm_grns', $add);
            }
        }

        // 2. Supplier Running Ledger (Credit = Invoice Payable, Debit = Payment / Return)
        if (! $this->db->tableExists('hsm_supplier_ledger')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'supplier_id'   => ['type' => 'INT', 'unsigned' => true],
                'entry_date'    => ['type' => 'DATE'],
                'entry_type'    => ['type' => 'VARCHAR', 'constraint' => 30], // grn_invoice, purchase_return, payout_payment, opening_balance, adjustment
                'ref_table'     => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'ref_id'        => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'ref_no'        => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'debit_amount'  => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'credit_amount' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'balance_after' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'payment_mode'  => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'payment_ref'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'remarks'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_by'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['supplier_id', 'entry_date']);
            $this->forge->addKey(['ref_table', 'ref_id']);
            $this->forge->createTable('hsm_supplier_ledger', true);
        }

        // 3. Supplier Payout Requests (Raised from Store -> Approved & Paid by Accounts/Finance)
        if (! $this->db->tableExists('hsm_supplier_payouts')) {
            $this->forge->addField([
                'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'payout_no'           => ['type' => 'VARCHAR', 'constraint' => 40],
                'supplier_id'         => ['type' => 'INT', 'unsigned' => true],
                'grn_id'              => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'supplier_invoice_no' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'invoice_amount'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'requested_amount'    => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'paid_amount'         => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'status'              => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'requested'], // requested, approved, paid, rejected
                'payment_mode'        => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Cash'],
                'payment_ref'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'finance_cash_txn_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'finance_outgoing_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'requested_by'        => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'requested_by_name'   => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'requested_at'        => ['type' => 'DATETIME', 'null' => true],
                'approved_by'         => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'approved_by_name'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'approved_at'         => ['type' => 'DATETIME', 'null' => true],
                'paid_by'             => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'paid_by_name'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'paid_at'             => ['type' => 'DATETIME', 'null' => true],
                'remarks'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'accounts_remarks'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('payout_no');
            $this->forge->addKey('supplier_id');
            $this->forge->addKey('grn_id');
            $this->forge->addKey('status');
            $this->forge->createTable('hsm_supplier_payouts', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('hsm_supplier_payouts', true);
        $this->forge->dropTable('hsm_supplier_ledger', true);
    }
}
