<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNabhImsCoreTables extends Migration
{
    public function up()
    {
        // 1. IMS.4a — Clinical Record Access Log (view / print / export / break_glass)
        if (! $this->db->tableExists('clinical_record_access_log')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `clinical_record_access_log` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `patient_id` INT UNSIGNED NULL DEFAULT NULL,
                    `uhid` VARCHAR(60) NULL DEFAULT NULL,
                    `module` VARCHAR(60) NOT NULL,
                    `record_id` VARCHAR(60) NULL DEFAULT NULL,
                    `action` VARCHAR(30) NOT NULL DEFAULT 'view',
                    `user_id` INT UNSIGNED NULL DEFAULT NULL,
                    `username` VARCHAR(120) NULL DEFAULT NULL,
                    `user_role` VARCHAR(120) NULL DEFAULT NULL,
                    `ip_address` VARCHAR(64) NULL DEFAULT NULL,
                    `reason` VARCHAR(255) NULL DEFAULT NULL,
                    `accessed_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_cral_patient` (`patient_id`),
                    INDEX `idx_cral_uhid` (`uhid`),
                    INDEX `idx_cral_user_time` (`user_id`, `accessed_at`),
                    INDEX `idx_cral_module_time` (`module`, `accessed_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // 2. IMS.4b — Add optional amendment reason to clinical_audit_trail
        if ($this->db->tableExists('clinical_audit_trail')) {
            $this->ensureClinicalAuditTrailReasonColumn();
        }

        // 3. IMS.2b — Missing Sheet Notes for hybrid physical/digital records
        if (! $this->db->tableExists('nabh_missing_sheet_notes')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `nabh_missing_sheet_notes` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `patient_id` INT UNSIGNED NOT NULL,
                    `uhid` VARCHAR(60) NULL DEFAULT NULL,
                    `encounter_type` VARCHAR(20) NOT NULL DEFAULT 'IPD',
                    `encounter_id` INT UNSIGNED NULL DEFAULT NULL,
                    `sheet_name` VARCHAR(150) NOT NULL,
                    `note` TEXT NOT NULL,
                    `recorded_by` VARCHAR(120) NULL DEFAULT NULL,
                    `recorded_user_id` INT UNSIGNED NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_nmsn_patient` (`patient_id`),
                    INDEX `idx_nmsn_encounter` (`encounter_type`, `encounter_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // 4. IMS.5a — Document Control Register (Policies, SOPs, Forms, Formats)
        if (! $this->db->tableExists('nabh_controlled_documents')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `nabh_controlled_documents` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `doc_code` VARCHAR(60) NOT NULL,
                    `title` VARCHAR(200) NOT NULL,
                    `doc_type` VARCHAR(40) NOT NULL DEFAULT 'SOP',
                    `department` VARCHAR(100) NULL DEFAULT NULL,
                    `version` VARCHAR(20) NOT NULL DEFAULT '1.0',
                    `owner_name` VARCHAR(120) NULL DEFAULT NULL,
                    `approver_name` VARCHAR(120) NULL DEFAULT NULL,
                    `effective_date` DATE NULL DEFAULT NULL,
                    `last_review_date` DATE NULL DEFAULT NULL,
                    `next_review_date` DATE NULL DEFAULT NULL,
                    `status` VARCHAR(30) NOT NULL DEFAULT 'active',
                    `remarks` TEXT NULL DEFAULT NULL,
                    `created_by` INT UNSIGNED NULL DEFAULT NULL,
                    `updated_by` INT UNSIGNED NULL DEFAULT NULL,
                    `created_at` DATETIME NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_ncd_code` (`doc_code`),
                    INDEX `idx_ncd_status_review` (`status`, `next_review_date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // 5. IMS.5b — Record Retention Policies
        if (! $this->db->tableExists('nabh_retention_policies')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `nabh_retention_policies` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `record_category` VARCHAR(60) NOT NULL,
                    `retention_years` INT NOT NULL DEFAULT 3,
                    `is_permanent` TINYINT(1) NOT NULL DEFAULT 0,
                    `legal_basis` VARCHAR(200) NULL DEFAULT NULL,
                    `destruction_method` VARCHAR(120) NULL DEFAULT 'Cross-cut Shredding / Secure Digital Purge',
                    `remarks` TEXT NULL DEFAULT NULL,
                    `updated_by` VARCHAR(120) NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_nrp_category` (`record_category`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // 6. IMS.5c-d — Record Destruction Proposals & Immutable Destruction Log
        if (! $this->db->tableExists('nabh_destruction_requests')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `nabh_destruction_requests` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `batch_code` VARCHAR(60) NOT NULL,
                    `record_category` VARCHAR(60) NOT NULL,
                    `period_from` DATE NULL DEFAULT NULL,
                    `period_to` DATE NULL DEFAULT NULL,
                    `record_count` INT NOT NULL DEFAULT 0,
                    `mlc_excluded_verified` TINYINT(1) NOT NULL DEFAULT 1,
                    `destruction_method` VARCHAR(150) NULL DEFAULT NULL,
                    `status` VARCHAR(30) NOT NULL DEFAULT 'proposed',
                    `proposed_by` VARCHAR(120) NULL DEFAULT NULL,
                    `proposed_at` DATETIME NULL DEFAULT NULL,
                    `approved_by` VARCHAR(120) NULL DEFAULT NULL,
                    `approved_at` DATETIME NULL DEFAULT NULL,
                    `destroyed_by` VARCHAR(120) NULL DEFAULT NULL,
                    `witness_name` VARCHAR(120) NULL DEFAULT NULL,
                    `destroyed_at` DATETIME NULL DEFAULT NULL,
                    `remarks` TEXT NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_ndr_status` (`status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // 7. IMS.6a-d — Periodic Statistical Medical Record Audits
        if (! $this->db->tableExists('nabh_mr_audits')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `nabh_mr_audits` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `audit_code` VARCHAR(60) NOT NULL,
                    `audit_month` VARCHAR(20) NOT NULL,
                    `sampling_method` VARCHAR(30) NOT NULL DEFAULT 'simple_random',
                    `sample_scope` VARCHAR(40) NOT NULL DEFAULT 'all_ipd',
                    `sample_size` INT NOT NULL DEFAULT 10,
                    `reviewer_name` VARCHAR(120) NULL DEFAULT NULL,
                    `status` VARCHAR(30) NOT NULL DEFAULT 'in_progress',
                    `avg_score_pct` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                    `created_by` INT UNSIGNED NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    `completed_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_nma_month` (`audit_month`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        if (! $this->db->tableExists('nabh_mr_audit_items')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `nabh_mr_audit_items` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `audit_id` INT UNSIGNED NOT NULL,
                    `encounter_type` VARCHAR(20) NOT NULL DEFAULT 'IPD',
                    `encounter_id` INT UNSIGNED NOT NULL,
                    `patient_id` INT UNSIGNED NULL DEFAULT NULL,
                    `uhid` VARCHAR(60) NULL DEFAULT NULL,
                    `patient_name` VARCHAR(150) NULL DEFAULT NULL,
                    `record_status` VARCHAR(30) NULL DEFAULT NULL,
                    `chk_timeliness` TINYINT(1) NULL DEFAULT NULL,
                    `chk_legibility` TINYINT(1) NULL DEFAULT NULL,
                    `chk_completeness` TINYINT(1) NULL DEFAULT NULL,
                    `chk_consents` TINYINT(1) NULL DEFAULT NULL,
                    `chk_final_diagnosis` TINYINT(1) NULL DEFAULT NULL,
                    `chk_op_notes` TINYINT(1) NULL DEFAULT NULL,
                    `score_pct` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                    `deficiencies` TEXT NULL DEFAULT NULL,
                    `reviewed_by` VARCHAR(120) NULL DEFAULT NULL,
                    `reviewed_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_nmai_audit` (`audit_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // 8. IMS.6e — Corrective & Preventive Actions (CAPA)
        if (! $this->db->tableExists('nabh_capa_actions')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `nabh_capa_actions` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `audit_id` INT UNSIGNED NULL DEFAULT NULL,
                    `audit_item_id` INT UNSIGNED NULL DEFAULT NULL,
                    `department` VARCHAR(100) NULL DEFAULT NULL,
                    `deficiency_summary` TEXT NOT NULL,
                    `corrective_action` TEXT NOT NULL,
                    `preventive_action` TEXT NULL DEFAULT NULL,
                    `owner_name` VARCHAR(120) NOT NULL,
                    `due_date` DATE NOT NULL,
                    `status` VARCHAR(30) NOT NULL DEFAULT 'open',
                    `closure_notes` TEXT NULL DEFAULT NULL,
                    `closed_by` VARCHAR(120) NULL DEFAULT NULL,
                    `closed_at` DATETIME NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_nca_status_due` (`status`, `due_date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // 9. IMS.4c & IMS.1b — Backup/Restore Log & IT Maintenance/Downtime Register
        if (! $this->db->tableExists('nabh_it_backup_logs')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `nabh_it_backup_logs` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `log_type` VARCHAR(30) NOT NULL DEFAULT 'backup',
                    `event_date` DATETIME NOT NULL,
                    `status` VARCHAR(30) NOT NULL DEFAULT 'success',
                    `location_or_file` VARCHAR(255) NULL DEFAULT NULL,
                    `verified_by` VARCHAR(120) NULL DEFAULT NULL,
                    `remarks` TEXT NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_nibl_type_date` (`log_type`, `event_date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        if (! $this->db->tableExists('nabh_it_assets_maintenance')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `nabh_it_assets_maintenance` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `asset_type` VARCHAR(50) NOT NULL DEFAULT 'Server',
                    `asset_name` VARCHAR(150) NOT NULL,
                    `license_or_amc_no` VARCHAR(120) NULL DEFAULT NULL,
                    `vendor_name` VARCHAR(120) NULL DEFAULT NULL,
                    `last_checked_date` DATE NULL DEFAULT NULL,
                    `expiry_or_next_due` DATE NULL DEFAULT NULL,
                    `antivirus_status` VARCHAR(60) NULL DEFAULT NULL,
                    `status` VARCHAR(30) NOT NULL DEFAULT 'active',
                    `remarks` TEXT NULL DEFAULT NULL,
                    `updated_by` VARCHAR(120) NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_niam_due` (`expiry_or_next_due`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
    }

    public function down()
    {
        // Non-destructive down for safety; tables preserve compliance audit records.
    }

    /**
     * Safely add `reason` column to `clinical_audit_trail`, automatically
     * repairing crashed MyISAM tables (and upgrading to InnoDB) when needed.
     */
    private function ensureClinicalAuditTrailReasonColumn(): void
    {
        $applyColumn = function (): void {
            $fields = $this->db->getFieldNames('clinical_audit_trail') ?? [];
            if (! in_array('reason', $fields, true)) {
                $afterSql = in_array('action_at', $fields, true) ? ' AFTER `action_at`' : '';
                $this->db->query("ALTER TABLE `clinical_audit_trail` ADD COLUMN `reason` VARCHAR(255) NULL DEFAULT NULL{$afterSql}");
            }
        };

        try {
            $applyColumn();
        } catch (\Throwable $e) {
            if (! preg_match('/crashed|repaired|145|1194/i', $e->getMessage())) {
                throw $e;
            }

            $this->repairCrashedTable('clinical_audit_trail');
            $applyColumn();
        }

        // Convert legacy MyISAM clinical_audit_trail to InnoDB so future unclean shutdowns do not crash it.
        try {
            $status = $this->db->query("SHOW TABLE STATUS LIKE 'clinical_audit_trail'")->getRowArray();
            $engine = strtolower((string) ($status['Engine'] ?? ''));
            if ($engine === 'myisam') {
                $this->db->query('ALTER TABLE `clinical_audit_trail` ENGINE=InnoDB');
            }
        } catch (\Throwable) {
            // Non-fatal: column addition already succeeded.
        }
    }

    private function repairCrashedTable(string $table): void
    {
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            return;
        }

        $rows = $this->db->query("REPAIR TABLE `{$table}`")->getResultArray();
        $needsFrm = false;
        foreach ($rows as $row) {
            $msgType = strtolower((string) ($row['Msg_type'] ?? ''));
            $msgText = strtolower((string) ($row['Msg_text'] ?? ''));
            if ($msgType === 'error' || str_contains($msgText, 'corrupt') || str_contains($msgText, 'failed')) {
                $needsFrm = true;
                break;
            }
        }

        if ($needsFrm) {
            $this->db->query("REPAIR TABLE `{$table}` USE_FRM");
        }
    }
}
