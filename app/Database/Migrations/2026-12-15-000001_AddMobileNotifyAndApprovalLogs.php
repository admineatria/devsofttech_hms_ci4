<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMobileNotifyAndApprovalLogs extends Migration
{
    public function up()
    {
        // 1. Add mobile notification columns to user_profiles
        if ($this->db->tableExists('user_profiles')) {
            $fields = [];

            if (! $this->db->fieldExists('notify_google_email', 'user_profiles')) {
                $fields['notify_google_email'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 191,
                    'null'       => true,
                    'default'    => null,
                    'comment'    => 'Gmail address linked to E-Atria HMS Notify mobile app',
                ];
            }

            if (! $this->db->fieldExists('notify_role', 'user_profiles')) {
                $fields['notify_role'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => false,
                    'default'    => 'staff',
                    'comment'    => 'Mobile notify role: admin, doctor, staff',
                ];
            }

            if (! $this->db->fieldExists('notify_enabled', 'user_profiles')) {
                $fields['notify_enabled'] = [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'null'       => false,
                    'default'    => 0,
                    'comment'    => 'Whether mobile push notifications are active for this user',
                ];
            }

            if (! $this->db->fieldExists('notify_synced_at', 'user_profiles')) {
                $fields['notify_synced_at'] = [
                    'type'    => 'DATETIME',
                    'null'    => true,
                    'default' => null,
                    'comment' => 'Last timestamp user link was synced to abdm-bridge.e-atria.in',
                ];
            }

            if ($fields !== []) {
                $this->forge->addColumn('user_profiles', $fields);
            }
        }

        // 2. Create hmis_approval_logs table for single-use permission approvals
        if (! $this->db->tableExists('hmis_approval_logs')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'constraint'     => 20,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'request_uuid' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                    'null'       => false,
                ],
                'action_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                    'null'       => false,
                ],
                'reference_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                    'default'    => null,
                ],
                'requested_by_user_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                    'null'       => false,
                ],
                'approver_email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 191,
                    'null'       => true,
                    'default'    => null,
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                    'null'       => false,
                    'default'    => 'pending',
                ],
                'decided_by_email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 191,
                    'null'       => true,
                    'default'    => null,
                ],
                'decision_note' => [
                    'type'    => 'TEXT',
                    'null'    => true,
                    'default' => null,
                ],
                'decided_at' => [
                    'type'    => 'DATETIME',
                    'null'    => true,
                    'default' => null,
                ],
                'expires_at' => [
                    'type'    => 'DATETIME',
                    'null'    => true,
                    'default' => null,
                ],
                'consumed_at' => [
                    'type'    => 'DATETIME',
                    'null'    => true,
                    'default' => null,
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
            $this->forge->addUniqueKey('request_uuid', 'uk_hmis_approval_logs_uuid');
            $this->forge->addKey(['action_type', 'reference_id'], false, false, 'idx_hmis_approval_action_ref');
            $this->forge->addKey('status', false, false, 'idx_hmis_approval_status');
            $this->forge->addKey('requested_by_user_id', false, false, 'idx_hmis_approval_req_user');
            $this->forge->createTable('hmis_approval_logs', true);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('hmis_approval_logs')) {
            $this->forge->dropTable('hmis_approval_logs', true);
        }

        if ($this->db->tableExists('user_profiles')) {
            foreach (['notify_google_email', 'notify_role', 'notify_enabled', 'notify_synced_at'] as $col) {
                if ($this->db->fieldExists($col, 'user_profiles')) {
                    $this->forge->dropColumn('user_profiles', $col);
                }
            }
        }
    }
}
