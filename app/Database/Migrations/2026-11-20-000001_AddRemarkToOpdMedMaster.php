<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRemarkToOpdMedMaster extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('opd_med_master')) {
            return;
        }

        $fields = $this->db->getFieldNames('opd_med_master');
        if (! in_array('remark', $fields, true)) {
            $this->forge->addColumn('opd_med_master', [
                'remark' => [
                    'type' => 'VARCHAR',
                    'constraint' => 255,
                    'null' => true,
                    'default' => null,
                ],
            ]);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('opd_med_master')) {
            return;
        }

        $fields = $this->db->getFieldNames('opd_med_master');
        if (in_array('remark', $fields, true)) {
            $this->forge->dropColumn('opd_med_master', 'remark');
        }
    }
}
