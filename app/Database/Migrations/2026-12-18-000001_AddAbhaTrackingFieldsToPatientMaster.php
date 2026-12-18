<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAbhaTrackingFieldsToPatientMaster extends Migration
{
    public function up(): void
    {
        if (! $this->tableExists('patient_master')) {
            return;
        }

        $fields = $this->getColumns('patient_master');
        $add    = [];

        if (! in_array('abha_created_in_hms', $fields, true)) {
            $add['abha_created_in_hms'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 0,
                'null'       => false,
            ];
        }

        if (! in_array('abha_created_at', $fields, true)) {
            $add['abha_created_at'] = [
                'type' => 'DATETIME',
                'null' => true,
            ];
        }

        if (! in_array('abha_verified_at', $fields, true)) {
            $add['abha_verified_at'] = [
                'type' => 'DATETIME',
                'null' => true,
            ];
        }

        if ($add !== []) {
            $this->forge->addColumn('patient_master', $add);
            $fields = $this->getColumns('patient_master');
        }

        if (in_array('abha_verified_at', $fields, true) && in_array('abdm_linked_at', $fields, true)) {
            $this->db->query(
                "UPDATE `patient_master` SET `abha_verified_at` = `abdm_linked_at` WHERE `abha_verified_at` IS NULL AND `abdm_linked_at` IS NOT NULL"
            );
        }

        $this->addIndexIfMissing('patient_master', 'idx_pm_abha_created_at', 'abha_created_at');
        $this->addIndexIfMissing('patient_master', 'idx_pm_abha_verified_at', 'abha_verified_at');
    }

    public function down(): void
    {
        if (! $this->tableExists('patient_master')) {
            return;
        }

        $fields = $this->getColumns('patient_master');
        foreach (['abha_created_in_hms', 'abha_created_at', 'abha_verified_at'] as $column) {
            if (in_array($column, $fields, true)) {
                $this->forge->dropColumn('patient_master', $column);
            }
        }
    }

    /**
     * @return string[]
     */
    private function getColumns(string $table): array
    {
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            return [];
        }

        $result = $this->db->query('SHOW COLUMNS FROM `' . $table . '`')->getResultArray();

        return array_map(static fn (array $row): string => (string) ($row['Field'] ?? ''), $result);
    }

    private function tableExists(string $table): bool
    {
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            return false;
        }

        $row = $this->db->query("SHOW TABLES LIKE '" . $table . "'")->getRowArray();

        return ! empty($row);
    }

    private function addIndexIfMissing(string $table, string $indexName, string $column): void
    {
        $indexes = $this->db->query('SHOW INDEX FROM `' . $table . '` WHERE Key_name = ' . $this->db->escape($indexName))->getResultArray();
        if ($indexes === []) {
            try {
                $this->db->query('CREATE INDEX `' . $indexName . '` ON `' . $table . '` (`' . $column . '`)');
            } catch (\Throwable) {
                // Ignore if index creation is skipped on restricted engines
            }
        }
    }
}
