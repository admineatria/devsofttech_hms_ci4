<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNabhImsPhase2Tables extends Migration
{
    public function up()
    {
        // 1. IMS.2b / IMS.4d — Medico-Legal Case (MLC) Register
        if (! $this->db->tableExists('mlc_records')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `mlc_records` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `mlc_no` VARCHAR(60) NOT NULL,
                    `patient_id` INT UNSIGNED NOT NULL,
                    `uhid` VARCHAR(60) NULL DEFAULT NULL,
                    `patient_name` VARCHAR(150) NOT NULL,
                    `encounter_type` VARCHAR(20) NOT NULL DEFAULT 'ER',
                    `encounter_id` INT UNSIGNED NULL DEFAULT NULL,
                    `incident_datetime` DATETIME NULL DEFAULT NULL,
                    `brought_by` VARCHAR(150) NULL DEFAULT NULL,
                    `police_station` VARCHAR(150) NULL DEFAULT NULL,
                    `fir_dd_no` VARCHAR(80) NULL DEFAULT NULL,
                    `injury_summary` TEXT NULL DEFAULT NULL,
                    `police_intimation_sent` TINYINT(1) NOT NULL DEFAULT 0,
                    `police_intimation_at` DATETIME NULL DEFAULT NULL,
                    `legal_hold` TINYINT(1) NOT NULL DEFAULT 1,
                    `status` VARCHAR(30) NOT NULL DEFAULT 'active',
                    `attending_doctor` VARCHAR(120) NULL DEFAULT NULL,
                    `recorded_by` VARCHAR(120) NULL DEFAULT NULL,
                    `recorded_user_id` INT UNSIGNED NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_mlc_no` (`mlc_no`),
                    INDEX `idx_mlc_patient` (`patient_id`),
                    INDEX `idx_mlc_status` (`status`, `legal_hold`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // 2. IMS.3c — Inter-Hospital Transfer Summary
        if (! $this->db->tableExists('ipd_transfers')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `ipd_transfers` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `transfer_code` VARCHAR(60) NOT NULL,
                    `patient_id` INT UNSIGNED NOT NULL,
                    `uhid` VARCHAR(60) NULL DEFAULT NULL,
                    `patient_name` VARCHAR(150) NOT NULL,
                    `ipd_id` INT UNSIGNED NULL DEFAULT NULL,
                    `transfer_datetime` DATETIME NOT NULL,
                    `receiving_hospital` VARCHAR(200) NOT NULL,
                    `reason_for_transfer` TEXT NOT NULL,
                    `clinical_condition` TEXT NOT NULL,
                    `vitals_summary` VARCHAR(255) NULL DEFAULT NULL,
                    `treatment_given` TEXT NULL DEFAULT NULL,
                    `is_patient_request` TINYINT(1) NOT NULL DEFAULT 0,
                    `transferring_doctor` VARCHAR(120) NOT NULL,
                    `escort_details` VARCHAR(150) NULL DEFAULT NULL,
                    `created_by` INT UNSIGNED NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_it_patient` (`patient_id`),
                    INDEX `idx_it_date` (`transfer_datetime`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // 3. IMS.3e — WHO / RGI MCCD Cause of Death Certificate (Form 4 / 4A)
        if (! $this->db->tableExists('ipd_death_certificates')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `ipd_death_certificates` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `certificate_no` VARCHAR(60) NOT NULL,
                    `form_type` VARCHAR(20) NOT NULL DEFAULT 'Form 4',
                    `patient_id` INT UNSIGNED NOT NULL,
                    `uhid` VARCHAR(60) NULL DEFAULT NULL,
                    `patient_name` VARCHAR(150) NOT NULL,
                    `ipd_id` INT UNSIGNED NULL DEFAULT NULL,
                    `death_datetime` DATETIME NOT NULL,
                    `immediate_cause` VARCHAR(255) NOT NULL,
                    `immediate_interval` VARCHAR(80) NULL DEFAULT NULL,
                    `antecedent_cause` VARCHAR(255) NULL DEFAULT NULL,
                    `antecedent_interval` VARCHAR(80) NULL DEFAULT NULL,
                    `underlying_cause` VARCHAR(255) NOT NULL,
                    `underlying_interval` VARCHAR(80) NULL DEFAULT NULL,
                    `other_conditions` TEXT NULL DEFAULT NULL,
                    `manner_of_death` VARCHAR(50) NOT NULL DEFAULT 'Natural',
                    `is_pregnancy_related` TINYINT(1) NOT NULL DEFAULT 0,
                    `certifying_doctor` VARCHAR(120) NOT NULL,
                    `doctor_reg_no` VARCHAR(80) NULL DEFAULT NULL,
                    `created_by` INT UNSIGNED NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_idc_no` (`certificate_no`),
                    INDEX `idx_idc_patient` (`patient_id`),
                    INDEX `idx_idc_date` (`death_datetime`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // 4. IMS.2e — Approved Abbreviation Master & Do-Not-Use Guard
        if (! $this->db->tableExists('nabh_abbreviations')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `nabh_abbreviations` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `abbr` VARCHAR(40) NOT NULL,
                    `full_form` VARCHAR(200) NOT NULL,
                    `category` VARCHAR(30) NOT NULL DEFAULT 'approved',
                    `department` VARCHAR(80) NULL DEFAULT 'All',
                    `safe_alternative` VARCHAR(150) NULL DEFAULT NULL,
                    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                    `updated_by` VARCHAR(120) NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_na_cat_abbr` (`category`, `abbr`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // 5. IMS.4e — Release of Information (ROI / RTI) Register
        if (! $this->db->tableExists('mrd_roi_requests')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `mrd_roi_requests` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `request_no` VARCHAR(60) NOT NULL,
                    `patient_id` INT UNSIGNED NULL DEFAULT NULL,
                    `uhid` VARCHAR(60) NULL DEFAULT NULL,
                    `patient_name` VARCHAR(150) NOT NULL,
                    `requester_type` VARCHAR(40) NOT NULL DEFAULT 'Patient',
                    `requester_name` VARCHAR(150) NOT NULL,
                    `requester_contact` VARCHAR(80) NULL DEFAULT NULL,
                    `purpose` TEXT NOT NULL,
                    `consent_verified` TINYINT(1) NOT NULL DEFAULT 0,
                    `id_verified` TINYINT(1) NOT NULL DEFAULT 0,
                    `is_mlc` TINYINT(1) NOT NULL DEFAULT 0,
                    `status` VARCHAR(30) NOT NULL DEFAULT 'pending',
                    `decision_by` VARCHAR(120) NULL DEFAULT NULL,
                    `denial_reason` TEXT NULL DEFAULT NULL,
                    `released_at` DATETIME NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_roi_status` (`status`),
                    INDEX `idx_roi_uhid` (`uhid`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // 6. IMS.4a — MRD Physical File Tracer Card / Movement Log
        if (! $this->db->tableExists('mrd_file_tracer')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `mrd_file_tracer` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `patient_id` INT UNSIGNED NULL DEFAULT NULL,
                    `uhid` VARCHAR(60) NOT NULL,
                    `patient_name` VARCHAR(150) NOT NULL,
                    `file_type` VARCHAR(30) NOT NULL DEFAULT 'IPD',
                    `file_ref_no` VARCHAR(60) NULL DEFAULT NULL,
                    `issued_to` VARCHAR(120) NOT NULL,
                    `department` VARCHAR(100) NULL DEFAULT NULL,
                    `purpose` VARCHAR(200) NOT NULL,
                    `issued_at` DATETIME NOT NULL,
                    `expected_return_date` DATE NULL DEFAULT NULL,
                    `returned_at` DATETIME NULL DEFAULT NULL,
                    `returned_by` VARCHAR(120) NULL DEFAULT NULL,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'issued',
                    `issued_by` VARCHAR(120) NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_mft_status_due` (`status`, `expected_return_date`),
                    INDEX `idx_mft_uhid` (`uhid`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // 7. IMS.1d — Statutory Reporting Register (Birth / Death / IDSP / HvPI / PvPI)
        if (! $this->db->tableExists('statutory_reports_log')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `statutory_reports_log` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `register_type` VARCHAR(40) NOT NULL,
                    `reporting_period` VARCHAR(40) NOT NULL,
                    `case_count` INT NOT NULL DEFAULT 0,
                    `authority_name` VARCHAR(150) NULL DEFAULT NULL,
                    `due_date` DATE NOT NULL,
                    `submitted_date` DATE NULL DEFAULT NULL,
                    `ack_reference` VARCHAR(120) NULL DEFAULT NULL,
                    `responsible_person` VARCHAR(120) NULL DEFAULT NULL,
                    `status` VARCHAR(30) NOT NULL DEFAULT 'pending',
                    `remarks` TEXT NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_srl_type_status` (`register_type`, `status`, `due_date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
    }

    public function down()
    {
        // Non-destructive down to preserve medico-legal and statutory compliance records.
    }
}
