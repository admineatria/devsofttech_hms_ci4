<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNotifyOutboxTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('hmis_notify_outbox')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'payload_json' => [
                'type' => 'LONGTEXT',
                'null' => false,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
                'default'    => 'pending',
            ],
            'attempts' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'null'       => false,
                'default'    => 0,
            ],
            'last_error' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
                'default'    => null,
            ],
            'next_retry_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
            ],
            'sent_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['status', 'next_retry_at', 'id'], false, false, 'idx_notify_outbox_status_retry');
        $this->forge->addKey('created_at', false, false, 'idx_notify_outbox_created');
        $this->forge->createTable('hmis_notify_outbox', true);
    }

    public function down()
    {
        if ($this->db->tableExists('hmis_notify_outbox')) {
            $this->forge->dropTable('hmis_notify_outbox', true);
        }
    }
}
