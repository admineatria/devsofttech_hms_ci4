<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAiDocumentMemoryTables extends Migration
{
    public function up()
    {
        // 1. Standard FHIR-Aligned Structured Document Store (1 row per scanned file in file_upload_data)
        if (! $this->db->tableExists('patient_document_structured')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'file_id' => [
                    'type'     => 'BIGINT',
                    'unsigned' => true,
                    'default'  => 0,
                ],
                'p_id' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'default'  => 0,
                ],
                'opd_id' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'default'  => 0,
                ],
                'file_sha256' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                    'default'    => '',
                ],
                'doc_date' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                    'default'    => '',
                ],
                'doc_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 48,
                    'default'    => 'document',
                ],
                'extraction_engine' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'default'    => 'local_ocr', // local_pdf | local_ocr | gemini_vision
                ],
                'ocr_confidence' => [
                    'type'    => 'DECIMAL',
                    'constraint' => '5,2',
                    'default' => 0,
                ],
                'summary_one_line' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'default'    => '',
                ],
                'raw_text' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'structured_json' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'red_flags_json' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                    'default'    => 'done', // done | failed | skipped
                ],
                'error_message' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'processed_at' => [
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
            $this->forge->addUniqueKey('file_id');
            $this->forge->addKey('p_id');
            $this->forge->addKey('opd_id');
            $this->forge->addKey('file_sha256');
            $this->forge->createTable('patient_document_structured', true);
        }

        // 2. Rolling Compact Patient AI Clinical Memory (1 row per patient p_id -> <50ms instant brief!)
        if (! $this->db->tableExists('patient_ai_clinical_memory')) {
            $this->forge->addField([
                'p_id' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                ],
                'last_opd_id' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'default'  => 0,
                ],
                'last_file_id' => [
                    'type'     => 'BIGINT',
                    'unsigned' => true,
                    'default'  => 0,
                ],
                'docs_count' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'default'  => 0,
                ],
                'memory_json' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'pre_consult_brief_json' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('p_id', true);
            $this->forge->createTable('patient_ai_clinical_memory', true);
        }

        // 3. Priority Pre-Warm Queue (Waiting OPD = Priority 1, New Scan = Priority 3, Backfill = Priority 9)
        if (! $this->db->tableExists('opd_ai_prep_queue')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'p_id' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'default'  => 0,
                ],
                'opd_id' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'default'  => 0,
                ],
                'file_id' => [
                    'type'     => 'BIGINT',
                    'unsigned' => true,
                    'default'  => 0,
                ],
                'job_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'default'    => 'patient_prewarm', // patient_prewarm | file_ocr
                ],
                'priority' => [
                    'type'     => 'TINYINT',
                    'unsigned' => true,
                    'default'  => 5,
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                    'default'    => 'pending', // pending | processing | done | failed
                ],
                'attempts' => [
                    'type'     => 'TINYINT',
                    'unsigned' => true,
                    'default'  => 0,
                ],
                'last_error' => [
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
            $this->forge->addKey(['status', 'priority', 'id']);
            $this->forge->addKey('p_id');
            $this->forge->createTable('opd_ai_prep_queue', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('opd_ai_prep_queue', true);
        $this->forge->dropTable('patient_ai_clinical_memory', true);
        $this->forge->dropTable('patient_document_structured', true);
    }
}
