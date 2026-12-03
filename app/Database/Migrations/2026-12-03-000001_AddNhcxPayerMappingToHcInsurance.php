<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNhcxPayerMappingToHcInsurance extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('hc_insurance')) {
            $hcFields = [];

            if (! $this->db->fieldExists('nhcx_payer_id', 'hc_insurance')) {
                $hcFields['nhcx_payer_id'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ];
            }
            if (! $this->db->fieldExists('nhcx_processing_id', 'hc_insurance')) {
                $hcFields['nhcx_processing_id'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ];
            }
            if (! $this->db->fieldExists('nhcx_scheme_code', 'hc_insurance')) {
                $hcFields['nhcx_scheme_code'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'null'       => true,
                ];
            }
            if (! $this->db->fieldExists('nhcx_payer_name', 'hc_insurance')) {
                $hcFields['nhcx_payer_name'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'null'       => true,
                ];
            }
            if (! $this->db->fieldExists('nhcx_enabled', 'hc_insurance')) {
                $hcFields['nhcx_enabled'] = [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'null'       => false,
                ];
            }

            if ($hcFields !== []) {
                $this->forge->addColumn('hc_insurance', $hcFields);
            }
        }

        if ($this->db->tableExists('organization_case_master')) {
            $orgFields = [];

            if (! $this->db->fieldExists('nhcx_claim_id', 'organization_case_master')) {
                $orgFields['nhcx_claim_id'] = [
                    'type' => 'INT',
                    'null' => true,
                ];
            }
            if (! $this->db->fieldExists('nhcx_claim_no', 'organization_case_master')) {
                $orgFields['nhcx_claim_no'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'null'       => true,
                ];
            }

            if ($orgFields !== []) {
                $this->forge->addColumn('organization_case_master', $orgFields);
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('hc_insurance')) {
            foreach (['nhcx_payer_id', 'nhcx_processing_id', 'nhcx_scheme_code', 'nhcx_payer_name', 'nhcx_enabled'] as $col) {
                if ($this->db->fieldExists($col, 'hc_insurance')) {
                    $this->forge->dropColumn('hc_insurance', $col);
                }
            }
        }

        if ($this->db->tableExists('organization_case_master')) {
            foreach (['nhcx_claim_id', 'nhcx_claim_no'] as $col) {
                if ($this->db->fieldExists($col, 'organization_case_master')) {
                    $this->forge->dropColumn('organization_case_master', $col);
                }
            }
        }
    }
}
