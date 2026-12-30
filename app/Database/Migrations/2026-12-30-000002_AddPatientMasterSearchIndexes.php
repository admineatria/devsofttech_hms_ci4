<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPatientMasterSearchIndexes extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('patient_master')) {
            return;
        }

        $indexes = [
            'idx_pm_last_visit'   => 'last_visit',
            'idx_pm_mphone1'      => 'mphone1',
            'idx_pm_abha_id'      => 'abha_id',
            'idx_pm_abha_address' => 'abha_address',
        ];

        $existingIndexes = [];
        $rows = $this->db->query('SHOW INDEX FROM patient_master')->getResultArray();
        foreach ($rows as $row) {
            $keyName = strtolower((string) ($row['Key_name'] ?? ''));
            if ($keyName !== '') {
                $existingIndexes[$keyName] = true;
            }
        }

        foreach ($indexes as $indexName => $columnName) {
            if (isset($existingIndexes[strtolower($indexName)])) {
                continue;
            }
            if (! $this->db->fieldExists($columnName, 'patient_master')) {
                continue;
            }

            try {
                $this->db->query("CREATE INDEX `{$indexName}` ON `patient_master` (`{$columnName}`)");
            } catch (\Throwable $e) {
                // Fail-safe if index or column type cannot be indexed directly
            }
        }
    }

    public function down()
    {
        // Keep performance indexes on rollback.
    }
}
