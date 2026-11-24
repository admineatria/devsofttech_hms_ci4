<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNabhAiAuditLogsTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('ai_audit_logs')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `ai_audit_logs` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `assistant_type` VARCHAR(60) NOT NULL,
                    `user_id` INT UNSIGNED NULL DEFAULT NULL,
                    `username` VARCHAR(120) NULL DEFAULT NULL,
                    `user_role` VARCHAR(120) NULL DEFAULT NULL,
                    `patient_id` INT UNSIGNED NULL DEFAULT NULL,
                    `uhid` VARCHAR(60) NULL DEFAULT NULL,
                    `pii_masked` TINYINT(1) NOT NULL DEFAULT 1,
                    `engine_mode` VARCHAR(40) NOT NULL DEFAULT 'rule_engine',
                    `prompt_summary` TEXT NULL DEFAULT NULL,
                    `response_text` LONGTEXT NULL DEFAULT NULL,
                    `is_draft_only` TINYINT(1) NOT NULL DEFAULT 1,
                    `ip_address` VARCHAR(64) NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_aal_type_time` (`assistant_type`, `created_at`),
                    INDEX `idx_aal_user` (`user_id`),
                    INDEX `idx_aal_uhid` (`uhid`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
    }

    public function down()
    {
        // Non-destructive down to preserve AI governance audit logs.
    }
}
