<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class AbdmClearAbha extends BaseCommand
{
    protected $group       = 'ABDM';
    protected $name        = 'abdm:clear-abha';
    protected $description = 'Clear ABHA ID and ABHA Address fields in patient_master (without deleting any patients) when moving from Sandbox to Live.';
    protected $usage       = 'abdm:clear-abha [--sandbox-only] [--dry-run]';
    protected $options     = [
        '--sandbox-only' => 'Only clear patients whose abha_address ends with @sbx.',
        '--dry-run'      => 'Show how many patient records would be updated without modifying the database.',
    ];

    public function run(array $params)
    {
        $db = \Config\Database::connect();
        if (! $db->tableExists('patient_master')) {
            CLI::error('Table patient_master does not exist.');
            return;
        }

        $sandboxOnly = CLI::getOption('sandbox-only') !== null || in_array('--sandbox-only', $params, true);
        $dryRun      = CLI::getOption('dry-run') !== null || in_array('--dry-run', $params, true);

        $fields = $db->getFieldNames('patient_master') ?? [];

        $updateData = [];
        foreach (['abha_id', 'abha_address', 'abha_no', 'abha', 'abha_verified_status', 'abha_verification_type', 'abha_profile_photo_base64', 'abha_card_base64'] as $col) {
            if (in_array($col, $fields, true)) {
                $updateData[$col] = '';
            }
        }
        foreach (['abha_kyc_verified', 'abha_mobile_verified'] as $intCol) {
            if (in_array($intCol, $fields, true)) {
                $updateData[$intCol] = 0;
            }
        }

        if (empty($updateData)) {
            CLI::write('No ABHA columns found on patient_master.', 'yellow');
            return;
        }

        $builder = $db->table('patient_master');
        if ($sandboxOnly && in_array('abha_address', $fields, true)) {
            $builder->groupStart()
                ->like('abha_address', '@sbx', 'before')
                ->orLike('abha_id', '@sbx', 'before')
                ->groupEnd();
        } else {
            $builder->groupStart();
            $hasCond = false;
            foreach (['abha_id', 'abha_address', 'abha_no', 'abha'] as $col) {
                if (in_array($col, $fields, true)) {
                    if (! $hasCond) {
                        $builder->where("$col IS NOT NULL AND $col != ''", null, false);
                        $hasCond = true;
                    } else {
                        $builder->orWhere("$col IS NOT NULL AND $col != ''", null, false);
                    }
                }
            }
            $builder->groupEnd();
        }

        $count = $builder->countAllResults(false);
        CLI::write('Patients matching criteria: ' . $count, 'yellow');

        if ($dryRun || $count === 0) {
            if ($dryRun) {
                CLI::write('Dry-run complete. No records were modified.', 'green');
            }
            return;
        }

        $builder->update($updateData);
        $affected = $db->affectedRows();

        // Also clear sandbox @sbx addresses from abdm_link_transactions so old @sbx addresses do not reappear in Find ABHA via Mobile
        if ($db->tableExists('abdm_link_transactions')) {
            $ltFields = $db->getFieldNames('abdm_link_transactions') ?? [];
            if (in_array('abha_address', $ltFields, true)) {
                $ltBuilder = $db->table('abdm_link_transactions');
                if ($sandboxOnly) {
                    $ltBuilder->like('abha_address', '@sbx', 'before');
                } else {
                    $ltBuilder->where("abha_address IS NOT NULL AND abha_address != ''", null, false);
                }
                $ltBuilder->update(['abha_address' => '']);
            }
        }

        CLI::write("Successfully cleared ABHA ID and ABHA Address for {$affected} patient(s). No patient records were deleted.", 'green');
    }
}

