<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNhcxClaimStatusCacheTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('nhcx_claim_status_cache')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'ipd_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'claim_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'claim_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'scheme_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'null'       => true,
            ],
            'payer_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'pending',
            ],
            'bucket' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'patient_facing_status' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'action_for_reception' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'claimed_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => '0.00',
            ],
            'approved_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => '0.00',
            ],
            'paid_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => '0.00',
            ],
            'balance_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => '0.00',
            ],
            'last_event' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'bridge_updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ipd_code', 'uk_nhcx_claim_status_ipd_code');
        $this->forge->addKey('claim_no', false, false, 'idx_nhcx_claim_status_claim_no');
        $this->forge->addKey('bucket', false, false, 'idx_nhcx_claim_status_bucket');

        $this->forge->createTable('nhcx_claim_status_cache', true);
    }

    public function down()
    {
        $this->forge->dropTable('nhcx_claim_status_cache', true);
    }
}
