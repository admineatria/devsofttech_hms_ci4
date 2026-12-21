<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnhanceHospitalStockNabhAndGrn extends Migration
{
    public function up()
    {
        $this->extendItemsTable();
        $this->extendSuppliersTable();
        $this->createLocationsTable();
        $this->createStockBatchesTable();
        $this->extendPurchaseOrderTables();
        $this->createGrnTables();
        $this->createPurchaseReturnTables();
        $this->extendIssueTables();
        $this->extendStockLedgerTable();
        $this->createBatchRecallsTable();
        $this->createTemperatureLogsTable();
        $this->seedDefaultLocations();
        $this->seedDefaultCategories();
    }

    public function down()
    {
        $this->forge->dropTable('hsm_temperature_logs', true);
        $this->forge->dropTable('hsm_batch_recalls', true);
        $this->forge->dropTable('hsm_purchase_return_items', true);
        $this->forge->dropTable('hsm_purchase_returns', true);
        $this->forge->dropTable('hsm_grn_items', true);
        $this->forge->dropTable('hsm_grns', true);
        $this->forge->dropTable('hsm_stock_batches', true);
        $this->forge->dropTable('hsm_locations', true);
    }

    private function extendItemsTable(): void
    {
        if (! $this->db->tableExists('hsm_items')) {
            return;
        }
        $cols = $this->getColumns('hsm_items');
        $add = [];
        $defs = [
            'generic_name'     => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'hsn_code'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'gst_percent'      => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'max_stock_level'  => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'mrp'              => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'is_high_alert'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_lasa'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'tallman_name'     => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'is_cold_chain'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_narcotic'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_implant'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'batch_mandatory'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'default_billable' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'legacy_ref_id'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ];
        foreach ($defs as $name => $spec) {
            if (! in_array($name, $cols, true)) {
                $add[$name] = $spec;
            }
        }
        if ($add !== []) {
            $this->forge->addColumn('hsm_items', $add);
        }
    }

    private function extendSuppliersTable(): void
    {
        if (! $this->db->tableExists('hsm_suppliers')) {
            return;
        }
        $cols = $this->getColumns('hsm_suppliers');
        $add = [];
        $defs = [
            'drug_license_no' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'pan_no'          => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'credit_days'     => ['type' => 'INT', 'default' => 0],
            'legacy_ref_id'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ];
        foreach ($defs as $name => $spec) {
            if (! in_array($name, $cols, true)) {
                $add[$name] = $spec;
            }
        }
        if ($add !== []) {
            $this->forge->addColumn('hsm_suppliers', $add);
        }
    }

    private function createLocationsTable(): void
    {
        if ($this->db->tableExists('hsm_locations')) {
            return;
        }
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'code'              => ['type' => 'VARCHAR', 'constraint' => 30],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 120],
            'location_type'     => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'department'],
            'incharge_name'     => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'requires_temp_log' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'temp_min_c'        => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'temp_max_c'        => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('hsm_locations', true);
    }

    private function createStockBatchesTable(): void
    {
        if ($this->db->tableExists('hsm_stock_batches')) {
            return;
        }
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'item_id'           => ['type' => 'INT', 'unsigned' => true],
            'location_id'       => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'grn_id'            => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'batch_no'          => ['type' => 'VARCHAR', 'constraint' => 60],
            'mfg_date'          => ['type' => 'DATE', 'null' => true],
            'expiry_date'       => ['type' => 'DATE', 'null' => true],
            'qty_received'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'qty_available'     => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'unit_cost'         => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'mrp'               => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'gst_percent'       => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'active'],
            'quarantine_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['item_id', 'location_id']);
        $this->forge->addKey('batch_no');
        $this->forge->addKey('expiry_date');
        $this->forge->addKey('status');
        $this->forge->createTable('hsm_stock_batches', true);
    }

    private function extendPurchaseOrderTables(): void
    {
        if ($this->db->tableExists('hsm_purchase_orders')) {
            $cols = $this->getColumns('hsm_purchase_orders');
            $add = [];
            $defs = [
                'payment_terms'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'subtotal_amount'  => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'tax_amount'       => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'grand_total'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'approved_by'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'approved_at'      => ['type' => 'DATETIME', 'null' => true],
                'cancelled_by'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'cancelled_at'     => ['type' => 'DATETIME', 'null' => true],
                'cancelled_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            ];
            foreach ($defs as $name => $spec) {
                if (! in_array($name, $cols, true)) {
                    $add[$name] = $spec;
                }
            }
            if ($add !== []) {
                $this->forge->addColumn('hsm_purchase_orders', $add);
            }
            $this->db->query("ALTER TABLE hsm_purchase_orders MODIFY COLUMN status VARCHAR(30) NOT NULL DEFAULT 'draft'");
        }

        if ($this->db->tableExists('hsm_purchase_order_items')) {
            $cols = $this->getColumns('hsm_purchase_order_items');
            $add = [];
            $defs = [
                'gst_percent'   => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
                'line_total'    => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'remaining_qty' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'item_status'   => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            ];
            foreach ($defs as $name => $spec) {
                if (! in_array($name, $cols, true)) {
                    $add[$name] = $spec;
                }
            }
            if ($add !== []) {
                $this->forge->addColumn('hsm_purchase_order_items', $add);
            }
        }
    }

    private function createGrnTables(): void
    {
        if (! $this->db->tableExists('hsm_grns')) {
            $this->forge->addField([
                'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'grn_no'              => ['type' => 'VARCHAR', 'constraint' => 40],
                'po_id'               => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'supplier_id'         => ['type' => 'INT', 'unsigned' => true],
                'location_id'         => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'challan_no'          => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'supplier_invoice_no' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'invoice_date'        => ['type' => 'DATE', 'null' => true],
                'grn_date'            => ['type' => 'DATE'],
                'subtotal_amount'     => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'tax_amount'          => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'discount_amount'     => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'net_amount'          => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'qc_status'           => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'passed'],
                'qc_remarks'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'status'              => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'draft'],
                'received_by'         => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'verified_by'         => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'verified_at'         => ['type' => 'DATETIME', 'null' => true],
                'posted_by'           => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'posted_at'           => ['type' => 'DATETIME', 'null' => true],
                'remarks'             => ['type' => 'TEXT', 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('grn_no');
            $this->forge->addKey('po_id');
            $this->forge->addKey('supplier_id');
            $this->forge->addKey('status');
            $this->forge->createTable('hsm_grns', true);
        }

        if (! $this->db->tableExists('hsm_grn_items')) {
            $this->forge->addField([
                'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'grn_id'            => ['type' => 'INT', 'unsigned' => true],
                'po_item_id'        => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'item_id'           => ['type' => 'INT', 'unsigned' => true],
                'batch_no'          => ['type' => 'VARCHAR', 'constraint' => 60],
                'mfg_date'          => ['type' => 'DATE', 'null' => true],
                'expiry_date'       => ['type' => 'DATE', 'null' => true],
                'ordered_qty'       => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'received_qty'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'free_qty'          => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'rejected_qty'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'conversion_factor' => ['type' => 'DECIMAL', 'constraint' => '14,4', 'default' => 1],
                'stock_units_added' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'unit_cost'         => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'mrp'               => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'gst_percent'       => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
                'tax_amount'        => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'line_total'        => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'qc_pass'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'qc_note'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('grn_id');
            $this->forge->addKey('item_id');
            $this->forge->createTable('hsm_grn_items', true);
        }
    }

    private function createPurchaseReturnTables(): void
    {
        if (! $this->db->tableExists('hsm_purchase_returns')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'return_no'    => ['type' => 'VARCHAR', 'constraint' => 40],
                'supplier_id'  => ['type' => 'INT', 'unsigned' => true],
                'grn_id'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'return_date'  => ['type' => 'DATE'],
                'reason'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'total_amount' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'status'       => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'posted'],
                'created_by'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('return_no');
            $this->forge->addKey('supplier_id');
            $this->forge->createTable('hsm_purchase_returns', true);
        }

        if (! $this->db->tableExists('hsm_purchase_return_items')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'return_id'   => ['type' => 'INT', 'unsigned' => true],
                'item_id'     => ['type' => 'INT', 'unsigned' => true],
                'batch_id'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'batch_no'    => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'expiry_date' => ['type' => 'DATE', 'null' => true],
                'qty'         => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'unit_cost'   => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'line_total'  => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'reason'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('return_id');
            $this->forge->createTable('hsm_purchase_return_items', true);
        }
    }

    private function extendIssueTables(): void
    {
        if ($this->db->tableExists('hsm_issues')) {
            $this->db->query('ALTER TABLE hsm_issues MODIFY COLUMN indent_id INT UNSIGNED NULL');
            $cols = $this->getColumns('hsm_issues');
            $add = [];
            $defs = [
                'issue_type'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'department'],
                'from_location_id' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'to_location_id'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'patient_id'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'patient_uhid'     => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'patient_name'     => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
                'ipd_id'           => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'ipd_code'         => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'opd_id'           => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'doctor_id'        => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'doctor_name'      => ['type' => 'VARCHAR', 'constraint' => 140, 'null' => true],
                'billing_mode'     => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'non_billable'],
                'billing_status'   => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'na'],
                'received_by_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'verified_by'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'verified_by_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'total_cost'       => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'total_billable'   => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            ];
            foreach ($defs as $name => $spec) {
                if (! in_array($name, $cols, true)) {
                    $add[$name] = $spec;
                }
            }
            if ($add !== []) {
                $this->forge->addColumn('hsm_issues', $add);
            }
        }

        if ($this->db->tableExists('hsm_issue_items')) {
            $cols = $this->getColumns('hsm_issue_items');
            $add = [];
            $defs = [
                'batch_id'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'batch_no'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'expiry_date'   => ['type' => 'DATE', 'null' => true],
                'unit_cost'     => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'mrp'           => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'billing_mode'  => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'non_billable'],
                'line_cost'     => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
                'line_billable' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            ];
            foreach ($defs as $name => $spec) {
                if (! in_array($name, $cols, true)) {
                    $add[$name] = $spec;
                }
            }
            if ($add !== []) {
                $this->forge->addColumn('hsm_issue_items', $add);
            }
        }
    }

    private function extendStockLedgerTable(): void
    {
        if (! $this->db->tableExists('hsm_stock_ledger')) {
            return;
        }
        $this->db->query("ALTER TABLE hsm_stock_ledger MODIFY COLUMN txn_type VARCHAR(40) NOT NULL DEFAULT 'adjustment_in'");
        $cols = $this->getColumns('hsm_stock_ledger');
        $add = [];
        $defs = [
            'batch_id'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'batch_no'    => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'location_id' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'unit_cost'   => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
        ];
        foreach ($defs as $name => $spec) {
            if (! in_array($name, $cols, true)) {
                $add[$name] = $spec;
            }
        }
        if ($add !== []) {
            $this->forge->addColumn('hsm_stock_ledger', $add);
        }
    }

    private function createBatchRecallsTable(): void
    {
        if ($this->db->tableExists('hsm_batch_recalls')) {
            return;
        }
        $this->forge->addField([
            'id'                         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'recall_code'                => ['type' => 'VARCHAR', 'constraint' => 40],
            'item_id'                    => ['type' => 'INT', 'unsigned' => true],
            'batch_no'                   => ['type' => 'VARCHAR', 'constraint' => 60],
            'recall_date'                => ['type' => 'DATE'],
            'authority'                  => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Manufacturer'],
            'reason'                     => ['type' => 'TEXT'],
            'quarantined_qty'            => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'affected_departments_count' => ['type' => 'INT', 'default' => 0],
            'affected_patients_count'    => ['type' => 'INT', 'default' => 0],
            'status'                     => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'quarantined'],
            'action_taken'               => ['type' => 'TEXT', 'null' => true],
            'created_by'                 => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'                 => ['type' => 'DATETIME', 'null' => true],
            'updated_at'                 => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('recall_code');
        $this->forge->addKey(['item_id', 'batch_no']);
        $this->forge->createTable('hsm_batch_recalls', true);
    }

    private function createTemperatureLogsTable(): void
    {
        if ($this->db->tableExists('hsm_temperature_logs')) {
            return;
        }
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'location_id'       => ['type' => 'INT', 'unsigned' => true],
            'log_date'          => ['type' => 'DATE'],
            'shift'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'AM'],
            'temp_c'            => ['type' => 'DECIMAL', 'constraint' => '5,2'],
            'humidity_pct'      => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'is_out_of_range'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'corrective_action' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'recorded_by'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'recorded_by_name'  => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['location_id', 'log_date']);
        $this->forge->createTable('hsm_temperature_logs', true);
    }

    private function seedDefaultLocations(): void
    {
        if (! $this->db->tableExists('hsm_locations')) {
            return;
        }
        $count = (int) $this->db->table('hsm_locations')->countAllResults();
        if ($count > 0) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $defaults = [
            ['code' => 'MAIN-STORE', 'name' => 'Central Hospital Store', 'location_type' => 'central_store', 'requires_temp_log' => 1, 'temp_min_c' => 15.0, 'temp_max_c' => 25.0, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'COLD-STORE', 'name' => 'Cold Chain Refrigerator (2-8°C)', 'location_type' => 'cold_storage', 'requires_temp_log' => 1, 'temp_min_c' => 2.0, 'temp_max_c' => 8.0, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'OT-MAIN', 'name' => 'Operation Theatre (OT)', 'location_type' => 'ot', 'requires_temp_log' => 1, 'temp_min_c' => 18.0, 'temp_max_c' => 22.0, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'RAD-XRAY', 'name' => 'X-Ray & Radiology Dept', 'location_type' => 'radiology', 'requires_temp_log' => 0, 'temp_min_c' => null, 'temp_max_c' => null, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'PATH-LAB', 'name' => 'Pathology & Diagnostics Lab', 'location_type' => 'pathology', 'requires_temp_log' => 1, 'temp_min_c' => 2.0, 'temp_max_c' => 8.0, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'ICU-HDU', 'name' => 'ICU / HDU Nursing Station', 'location_type' => 'icu', 'requires_temp_log' => 0, 'temp_min_c' => null, 'temp_max_c' => null, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'WARD-GEN', 'name' => 'General IPD Ward', 'location_type' => 'ward', 'requires_temp_log' => 0, 'temp_min_c' => null, 'temp_max_c' => null, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'ER-CASUALTY', 'name' => 'Emergency / Casualty', 'location_type' => 'opd', 'requires_temp_log' => 0, 'temp_min_c' => null, 'temp_max_c' => null, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
        ];
        $this->db->table('hsm_locations')->insertBatch($defaults);
    }

    private function seedDefaultCategories(): void
    {
        if (! $this->db->tableExists('hsm_categories')) {
            return;
        }
        $count = (int) $this->db->table('hsm_categories')->countAllResults();
        if ($count > 0) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $defaults = [
            ['name' => 'Surgical & OT Consumables', 'description' => 'Sutures, gloves, drapes, gauze, OT disposables', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Implants & Lenses (Billable)', 'description' => 'IOL lenses, orthopedic implants, stents, meshes', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Radiology & X-Ray Films', 'description' => 'X-Ray films, contrast media, USG gel, thermal rolls', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Pathology Reagents & Kits', 'description' => 'Lab reagents, vacutainers, rapid test kits, slides', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'IV Fluids & Medical Liquids', 'description' => 'IV fluids, disinfectants, sanitizers, antiseptics', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Hospital Medicines (Ward/OT)', 'description' => 'Direct ward/OT/emergency medicines & injections', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'General & Stationery', 'description' => 'Printed forms, registers, housekeeping & general supplies', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
        ];
        $this->db->table('hsm_categories')->insertBatch($defaults);
    }

    /**
     * @return string[]
     */
    private function getColumns(string $table): array
    {
        $result = $this->db->query('SHOW COLUMNS FROM ' . $this->db->protectIdentifiers($table))->getResultArray();
        return array_map(static fn (array $row): string => (string) ($row['Field'] ?? ''), $result);
    }
}
