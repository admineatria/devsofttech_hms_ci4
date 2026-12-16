<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserApproversAndRecordGrants extends Migration
{
    public function up()
    {
        // 1. Department-wise per-user approver & alert routing table
        if (! $this->db->tableExists('hmis_user_approvers')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'constraint'     => 20,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'approver_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'module_scope' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'null'       => false,
                    'default'    => 'all',
                    'comment'    => 'all, billing, ipd, opd, pharmacy, diagnosis, finance, settings',
                ],
                'can_approve' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'null'       => false,
                    'default'    => 1,
                ],
                'receive_alerts' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'null'       => false,
                    'default'    => 1,
                ],
                'priority' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'null'       => false,
                    'default'    => 1,
                ],
                'is_active' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'null'       => false,
                    'default'    => 1,
                ],
                'created_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'default'    => null,
                ],
                'created_at' => [
                    'type'    => 'DATETIME',
                    'null'    => true,
                    'default' => null,
                ],
                'updated_at' => [
                    'type'    => 'DATETIME',
                    'null'    => true,
                    'default' => null,
                ],
            ]);

            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['user_id', 'approver_user_id', 'module_scope'], 'uk_hmis_user_approver_scope');
            $this->forge->addKey(['user_id', 'module_scope', 'is_active'], false, false, 'idx_hmis_ua_lookup');
            $this->forge->addKey('approver_user_id', false, false, 'idx_hmis_ua_approver');
            $this->forge->createTable('hmis_user_approvers', true);
        }

        // 2. Record-scoped (patient_id + entity_type + entity_id) access grants with auto-lock on finalize
        if (! $this->db->tableExists('hmis_record_access_grants')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'constraint'     => 20,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'approver_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'patient_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => false,
                    'default'    => 0,
                ],
                'module_scope' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'null'       => false,
                    'default'    => 'billing',
                ],
                'entity_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'null'       => false,
                    'comment'    => 'charge_invoice, ipd, opd, med_invoice, lab_request, refund_order, patient_report_view',
                ],
                'entity_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                    'null'       => false,
                ],
                'action_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'null'       => false,
                ],
                'required_permission' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                    'default'    => null,
                ],
                'approval_request_uuid' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                    'null'       => false,
                ],
                'reason' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'default'    => null,
                ],
                'auto_lock_on_finalize' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'null'       => false,
                    'default'    => 1,
                ],
                'granted_at' => [
                    'type'    => 'DATETIME',
                    'null'    => false,
                ],
                'expires_at' => [
                    'type'    => 'DATETIME',
                    'null'    => false,
                ],
                'closed_at' => [
                    'type'    => 'DATETIME',
                    'null'    => true,
                    'default' => null,
                ],
                'closed_reason' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                    'null'       => true,
                    'default'    => null,
                ],
                'closed_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'default'    => null,
                ],
                'created_at' => [
                    'type'    => 'DATETIME',
                    'null'    => true,
                    'default' => null,
                ],
                'updated_at' => [
                    'type'    => 'DATETIME',
                    'null'    => true,
                    'default' => null,
                ],
            ]);

            $this->forge->addKey('id', true);
            $this->forge->addKey(['user_id', 'entity_type', 'entity_id', 'closed_at'], false, false, 'idx_hmis_rag_active');
            $this->forge->addKey(['patient_id', 'entity_type'], false, false, 'idx_hmis_rag_patient');
            $this->forge->addKey('approval_request_uuid', false, false, 'idx_hmis_rag_uuid');
            $this->forge->createTable('hmis_record_access_grants', true);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('hmis_record_access_grants')) {
            $this->forge->dropTable('hmis_record_access_grants', true);
        }
        if ($this->db->tableExists('hmis_user_approvers')) {
            $this->forge->dropTable('hmis_user_approvers', true);
        }
    }
}
