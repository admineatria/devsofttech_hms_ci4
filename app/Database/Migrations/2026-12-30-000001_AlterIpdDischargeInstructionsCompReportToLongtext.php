<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AlterIpdDischargeInstructionsCompReportToLongtext extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('ipd_discharge_instructions')) {
            return;
        }

        if (! $this->db->fieldExists('comp_report', 'ipd_discharge_instructions')) {
            return;
        }

        $this->forge->modifyColumn('ipd_discharge_instructions', [
            'comp_report' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        // Keep LONGTEXT on rollback to avoid truncating existing HTML/JSON instruction payloads.
    }
}
