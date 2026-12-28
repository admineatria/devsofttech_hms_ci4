<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SeedIpdDischargeStatusMaster extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('ipd_discharg_status')) {
            $this->forge->addField([
                'id' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'null' => false,
                ],
                'status_desc' => [
                    'type' => 'VARCHAR',
                    'constraint' => 50,
                    'null' => true,
                    'default' => null,
                ],
                'status_details' => [
                    'type' => 'MEDIUMTEXT',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('ipd_discharg_status', true);
        }

        $defaults = [
            ['id' => 0, 'status_desc' => 'Status Pending', 'status_details' => ''],
            ['id' => 1, 'status_desc' => 'Improved/ Recovered', 'status_details' => 'Discharge Summary'],
            ['id' => 2, 'status_desc' => 'LAMA', 'status_details' => 'Leave Against Medical Advice'],
            ['id' => 3, 'status_desc' => 'Referred', 'status_details' => 'Refer To Higher Centre'],
            ['id' => 4, 'status_desc' => 'Satisfactory', 'status_details' => 'Discharge Summary'],
            ['id' => 5, 'status_desc' => 'Expired', 'status_details' => 'Dead Summary'],
            ['id' => 6, 'status_desc' => 'Admission Cancelled', 'status_details' => ''],
            ['id' => 7, 'status_desc' => 'Discharge on Request', 'status_details' => 'Discharge on Request'],
        ];

        $table = $this->db->table('ipd_discharg_status');
        foreach ($defaults as $row) {
            $exists = $table->where('id', $row['id'])->countAllResults();
            if ($exists === 0) {
                $table->insert($row);
            }
        }
    }

    public function down()
    {
        // Master lookup rows are intentionally preserved on rollback.
    }
}
