<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SeedStandardIpdFeeTypes extends Migration
{
    /**
     * Industry-standard IPD doctor visit & consultation fee categories.
     *
     * @var list<string>
     */
    private const STANDARD_FEE_TYPES = [
        'General Ward Visit',
        'Semi-Private Room Visit',
        'Private / Deluxe Room Visit',
        'Suite Room Visit',
        'ICU Visit',
        'NICU / PICU Visit',
        'HDU / Step-Down Visit',
        'Emergency / Night Visit',
        'Specialist / Cross Consultation',
        'Super-Specialist Consultation',
        'Pre-Anaesthetic Checkup (PAC)',
        'Anaesthetist Visit',
        'Surgeon Visit / Post-Op Round',
        'Bedside Procedure Fee',
        'Discharge Consultation',
    ];

    public function up()
    {
        if (! $this->db->tableExists('doc_ipd_fee_type')) {
            return;
        }

        $fields = $this->db->getFieldNames('doc_ipd_fee_type') ?? [];
        $hasCreatedAt = in_array('created_at', $fields, true);
        $hasUpdatedAt = in_array('updated_at', $fields, true);

        $existingRows = $this->db->table('doc_ipd_fee_type')
            ->select('fee_type')
            ->get()
            ->getResultArray();

        $existingNormalized = [];
        foreach ($existingRows as $row) {
            $name = strtolower(trim((string) ($row['fee_type'] ?? '')));
            if ($name !== '') {
                $existingNormalized[$name] = true;
            }
        }

        $now = date('Y-m-d H:i:s');
        $toInsert = [];

        foreach (self::STANDARD_FEE_TYPES as $feeType) {
            $key = strtolower(trim($feeType));
            if (isset($existingNormalized[$key])) {
                continue;
            }

            $entry = ['fee_type' => $feeType];
            if ($hasCreatedAt) {
                $entry['created_at'] = $now;
            }
            if ($hasUpdatedAt) {
                $entry['updated_at'] = $now;
            }
            $toInsert[] = $entry;
        }

        if (! empty($toInsert)) {
            $this->db->table('doc_ipd_fee_type')->insertBatch($toInsert);
        }
    }

    public function down()
    {
        // Keep seeded master data intact on rollback to avoid breaking existing doctor fee mappings.
    }
}
