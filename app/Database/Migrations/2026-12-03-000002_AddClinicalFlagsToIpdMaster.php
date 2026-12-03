<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddClinicalFlagsToIpdMaster extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('ipd_master')) {
            return;
        }

        $fields = [];
        if (! $this->db->fieldExists('flag_accident', 'ipd_master')) {
            $fields['flag_accident'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
                'comment'    => 'RTA / Accident clinical flag',
            ];
        }
        if (! $this->db->fieldExists('flag_substance', 'ipd_master')) {
            $fields['flag_substance'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
                'comment'    => 'Alcohol / Substance Abuse clinical flag',
            ];
        }
        if (! $this->db->fieldExists('flag_maternity', 'ipd_master')) {
            $fields['flag_maternity'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
                'comment'    => 'Maternity clinical flag',
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn('ipd_master', $fields);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('ipd_master')) {
            return;
        }

        foreach (['flag_accident', 'flag_substance', 'flag_maternity'] as $col) {
            if ($this->db->fieldExists($col, 'ipd_master')) {
                $this->forge->dropColumn('ipd_master', $col);
            }
        }
    }
}
