<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class IpdDischargeSurgeryProcedureMedTest extends CIUnitTestCase
{
    public function testNormalizeMedFormTypeAndRegex(): void
    {
        $patterns = [
            'CAP PANTOP DSR' => 'CAP',
            'TAB PARACETAMOL 650' => 'TAB',
            'SYR AMBROXOL' => 'SYR',
            'INJ CEFTRIAXONE 1GM' => 'INJ',
            'OINT MUPIROCIN' => 'OINT',
            'CREAM BETNOVATE' => 'CREAM',
            'GEL VOLINI' => 'GEL',
            'DROPS NASIVION' => 'DROPS',
            'RESPULES BUDECORT' => 'RESPULES',
            'Pantoprazole (TAB)' => 'TAB',
            'Amoxicillin (CAP)' => 'CAP',
        ];

        $map = [
            'TABLETS' => 'TAB', 'TABLET' => 'TAB', 'TABS' => 'TAB', 'TAB' => 'TAB',
            'CAPSULES' => 'CAP', 'CAPSULE' => 'CAP', 'CAPS' => 'CAP', 'CAP' => 'CAP',
            'SYRUP' => 'SYR', 'SYRUPS' => 'SYR', 'SYP' => 'SYR', 'SYR' => 'SYR',
            'INJECTIONS' => 'INJ', 'INJECTION' => 'INJ', 'INJ' => 'INJ',
            'OINTMENT' => 'OINT', 'OINTMENTS' => 'OINT', 'OINT' => 'OINT',
            'CREAMS' => 'CREAM', 'CREAM' => 'CREAM',
            'GELS' => 'GEL', 'GEL' => 'GEL',
            'DROPS' => 'DROPS', 'DROP' => 'DROPS',
            'RESPULES' => 'RESPULES', 'RESPULE' => 'RESPULES',
        ];

        foreach ($patterns as $medName => $expected) {
            $str = strtoupper(trim($medName));
            $found = null;
            if (preg_match('/^(CAP|TAB|SYR|SYP|INJ|OINT|CREAM|GEL|DROPS?|LOTION|POWDER|SACHET|INHALER|RESPULES?|SUSP|SOLN)\b/i', $str, $p)) {
                $pKey = strtoupper($p[1]);
                $found = $map[$pKey] ?? $pKey;
            } elseif (preg_match('/\((SYRUPS?|SYR|SYP|TABLETS?|TABS?|CAPSULES?|CAPS?|INJECTIONS?|INJ|DROPS?|OINTMENTS?|OINT|CREAMS?|GELS?|SUSPENSIONS?|SUSP|SOLUTIONS?|SOLN|LOTIONS?|POWDERS?|SACHETS?|INHALERS?|RESPULES?)\)/i', $str, $m)) {
                $ext = strtoupper($m[1]);
                $found = $map[$ext] ?? $ext;
            }

            $this->assertSame($expected, $found, "Failed for medicine name: {$medName}");
        }
    }

    public function testDischargeCreateContainsSurgeryProcedureEditButtons(): void
    {
        $filePath = APPPATH . 'Views/billing/ipd/discharge_create.php';
        $content = file_get_contents($filePath);

        $this->assertStringContainsString('btn-edit-surgery-row', $content);
        $this->assertStringContainsString('btn-edit-procedure-row', $content);
        $this->assertStringContainsString('surgery_edit_id', $content);
        $this->assertStringContainsString('procedure_edit_id', $content);
        $this->assertStringContainsString('btn_cancel_surgery_edit', $content);
        $this->assertStringContainsString('btn_cancel_procedure_edit', $content);
        $this->assertStringContainsString('action: isEdit ? \'update_surgery\' : \'add_surgery\'', $content);
        $this->assertStringContainsString('action: isEdit ? \'update_procedure\' : \'add_procedure\'', $content);
    }

    public function testDischargeCreateContainsPrescribedMedicineAutoSelectLogic(): void
    {
        $filePath = APPPATH . 'Views/billing/ipd/discharge_create.php';
        $content = file_get_contents($filePath);

        $this->assertStringContainsString('setDischargeWhereValue', $content);
        $this->assertStringContainsString('normalizeMedFormType', $content);
        $this->assertStringContainsString('data-dose-where-id', $content);
        $this->assertStringContainsString('data-dose-where-label', $content);
        $this->assertStringContainsString('new_drug_where', $content);
    }

    public function testIpdDischargeControllerHandlesUpdateSurgeryAndProcedure(): void
    {
        $filePath = APPPATH . 'Controllers/Ipd_discharge.php';
        $content = file_get_contents($filePath);

        $this->assertStringContainsString('update_surgery', $content);
        $this->assertStringContainsString('update_procedure', $content);
        $this->assertStringContainsString('dosage_where', $content);
    }

    public function testAutotextDoesNotAutoSelectFirstItemOnTabOrJump(): void
    {
        $filePath = APPPATH . 'Views/billing/ipd/discharge_create.php';
        $content = file_get_contents($filePath);

        // Dose: requires highlightIdx >= 0
        $this->assertStringContainsString('isVisible && highlightIdx >= 0 && items[highlightIdx]', $content);
        // Frequency: requires highlightIdx >= 0
        $this->assertStringContainsString('highlightIdx >= 0 && sugs[highlightIdx]', $content);
        // Duration: requires selectedIdx >= 0
        $this->assertStringContainsString('isVisible && selectedIdx >= 0 && items[selectedIdx]', $content);
        // Remark: requires medRemarkHighlightIdx >= 0
        $this->assertStringContainsString('isVisible && medRemarkHighlightIdx >= 0', $content);
    }
}

