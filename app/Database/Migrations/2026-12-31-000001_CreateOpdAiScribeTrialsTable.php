<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOpdAiScribeTrialsTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('opd_ai_scribe_trials')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'opd_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'p_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'doc_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'user_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'session_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'default'    => '',
            ],
            'mode' => [
                'type'       => 'VARCHAR',
                'constraint' => 24,
                'default'    => 'beta_shadow',
            ],
            'language_hint' => [
                'type'       => 'VARCHAR',
                'constraint' => 24,
                'default'    => 'hi-en',
            ],
            'patient_context_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'pre_consult_brief_json' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'transcript_text' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'ai_live_notes_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'ai_final_synthesis_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'grounded_rx_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'model_used' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'default'    => '',
            ],
            'latency_ms' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'doctor_rating' => [
                'type'     => 'TINYINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'doctor_feedback' => [
                'type' => 'TEXT',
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
        $this->forge->addKey('opd_id');
        $this->forge->addKey('p_id');
        $this->forge->addKey('doc_id');
        $this->forge->addKey('created_at');

        $this->forge->createTable('opd_ai_scribe_trials', true);
    }

    public function down()
    {
        $this->forge->dropTable('opd_ai_scribe_trials', true);
    }
}
