<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;

/**
 * Phase 3 — NABH AI Compliance Assistants & Section C Guardrail Layer.
 *
 * Enforces:
 * 1. Draft-only watermark (never auto-saves or mutates clinical records).
 * 2. PII masking for analytics & external prompts.
 * 3. Mandatory audit logging to `ai_audit_logs` + SHA-256 `clinical_audit_trail`.
 */
class NabhAiGuardrailService
{
    private BaseConnection $db;

    public const DRAFT_BANNER = "=== [AI DRAFT ONLY — REQUIRES LICENSED CLINICIAN / MRD VERIFICATION — NOT AUTO-SAVED] ===";

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function maskPii(string $text): string
    {
        // Mask 14-digit ABHA numbers
        $text = (string) preg_replace('/\b\d{2}[-\s]?\d{4}[-\s]?\d{4}[-\s]?\d{4}\b/', '[MASKED_ABHA]', $text);
        // Mask 12-digit Aadhaar numbers
        $text = (string) preg_replace('/\b\d{4}[-\s]?\d{4}[-\s]?\d{4}\b/', '[MASKED_AADHAAR]', $text);
        // Mask 10-digit Indian mobile numbers
        $text = (string) preg_replace('/\b[6-9]\d{9}\b/', '[MASKED_PHONE]', $text);
        // Mask email addresses
        $text = (string) preg_replace('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', '[MASKED_EMAIL]', $text);

        return $text;
    }

    /**
     * Execute one of the 5 NABH AI Compliance Assistants with full guardrails & audit logging.
     *
     * @return array<string, mixed>
     */
    public function runAssistant(
        string $assistantType,
        int $patientId = 0,
        string $inputText = '',
        string $subMode = 'discharge',
        bool $maskPii = true
    ): array {
        $allowed = [
            'completeness_checker',
            'abbreviation_checker',
            'coding_assistant',
            'draft_assistant',
            'audit_anomaly_summary',
        ];
        if (! in_array($assistantType, $allowed, true)) {
            return ['ok' => 0, 'error' => 'Unsupported NABH AI assistant type.'];
        }

        $safeInput = $maskPii ? $this->maskPii($inputText) : $inputText;
        $uhid = '';
        $patient = null;
        if ($patientId > 0 && $this->db->tableExists('patient_master')) {
            $patient = $this->db->table('patient_master')->where('id', $patientId)->get(1)->getRowArray();
            $uhid = (string) ($patient['p_code'] ?? '');
        }

        $engineMode = 'rule_engine';
        switch ($assistantType) {
            case 'completeness_checker':
                $body = $this->runCompletenessChecker($patient, $patientId);
                break;
            case 'abbreviation_checker':
                $body = $this->runAbbreviationChecker($safeInput);
                break;
            case 'coding_assistant':
                $body = $this->runCodingAssistant($safeInput);
                break;
            case 'draft_assistant':
                $body = $this->runDraftAssistant($patient, $safeInput, $subMode);
                break;
            case 'audit_anomaly_summary':
            default:
                $body = $this->runAuditAnomalySummary();
                break;
        }

        $watermarked = self::DRAFT_BANNER . "\n\n" . trim($body) . "\n\n" . self::DRAFT_BANNER;

        $logId = $this->logAiInvocation(
            $assistantType,
            $patientId > 0 ? $patientId : null,
            $uhid,
            $maskPii,
            $engineMode,
            mb_substr(trim($safeInput) !== '' ? $safeInput : ('mode=' . $subMode . ' pid=' . $patientId), 0, 500),
            $watermarked
        );

        return [
            'ok' => 1,
            'log_id' => $logId,
            'assistant_type' => $assistantType,
            'engine_mode' => $engineMode,
            'pii_masked' => $maskPii ? 1 : 0,
            'is_draft_only' => 1,
            'output' => $watermarked,
            'generated_at' => Time::now('Asia/Kolkata')->toDateTimeString(),
        ];
    }

    private function runCompletenessChecker(?array $patient, int $patientId): string
    {
        if ($patient === null || $patientId <= 0) {
            return "Please select a patient (UHID) to run the NABH Record Completeness Check.";
        }

        $uhid = (string) ($patient['p_code'] ?? '');
        $opdCount = $this->db->tableExists('opd_master') ? (int) $this->db->table('opd_master')->where('p_id', $patientId)->countAllResults() : 0;
        $ipdRows = $this->db->tableExists('ipd_master') ? $this->db->table('ipd_master')->where('p_id', $patientId)->orderBy('id', 'DESC')->get()->getResultArray() : [];
        $labCount = $this->db->tableExists('lab_request') ? (int) $this->db->table('lab_request')->where('patient_id', $patientId)->countAllResults() : 0;
        $scanRows = $this->db->tableExists('nabh_ipd_scans') ? $this->db->table('nabh_ipd_scans')->where('patient_id', $patientId)->get()->getResultArray() : [];
        $missingRows = $this->db->tableExists('nabh_missing_sheet_notes') ? $this->db->table('nabh_missing_sheet_notes')->where('patient_id', $patientId)->get()->getResultArray() : [];
        $mlcCount = $this->db->tableExists('mlc_records') ? (int) $this->db->table('mlc_records')->where('patient_id', $patientId)->countAllResults() : 0;

        $scanCodes = array_unique(array_map(static fn (array $r): string => strtoupper((string) ($r['nabh_category'] ?? '')), $scanRows));
        $checks = [
            ['UHID & Patient Full Name (IMS.2a)', trim($uhid) !== '' && trim((string) ($patient['p_fname'] ?? '')) !== ''],
            ['Contact Mobile Recorded', trim((string) ($patient['mphone1'] ?? '')) !== ''],
            ['Encounter History Present (OPD/IPD)', ($opdCount + count($ipdRows)) > 0],
            ['Initial Assessment Scan (NABH-IPD-01)', count($ipdRows) === 0 || in_array('NABH-IPD-01', $scanCodes, true)],
            ['General Consent Scan (NABH-IPD-02)', count($ipdRows) === 0 || in_array('NABH-IPD-02', $scanCodes, true)],
            ['No Unresolved Missing Sheet Notes (IMS.2b)', count($missingRows) === 0],
        ];

        $passed = 0;
        $lines = [
            "NABH RECORD COMPLETENESS AUDIT DRAFT",
            "UHID: {$uhid} | Encounters: {$opdCount} OPD, " . count($ipdRows) . " IPD, {$labCount} Lab/Rad, " . count($scanRows) . " Scans" . ($mlcCount > 0 ? " | MLC ACTIVE ({$mlcCount})" : ""),
            "",
            "Checklist Results:",
        ];
        foreach ($checks as [$label, $ok]) {
            if ($ok) {
                $passed++;
            }
            $lines[] = ($ok ? "  [PASS] " : "  [GAP ] ") . $label;
        }
        $pct = round(($passed / count($checks)) * 100, 1);
        $lines[] = "";
        $lines[] = "Estimated Completeness Score: {$pct}% ({$passed}/" . count($checks) . ")";
        if ($pct < 100) {
            $lines[] = "Recommended Action: Upload missing NABH consent scans via MRD & Patient Documents or log a Missing Sheet Note (IMS.2b).";
        }

        return implode("\n", $lines);
    }

    private function runAbbreviationChecker(string $text): string
    {
        if (trim($text) === '') {
            return "Paste a prescription, progress note, or discharge text to scan for NABH IMS.2e error-prone abbreviations.";
        }

        $rules = [
            ['/\b(\d+)\s*u\b/i', 'U (Unit)', '$1 unit'],
            ['/\b(\d*)\s*iu\b/i', 'IU (International Unit)', '$1 International Unit'],
            ['/\bqd\b/i', 'QD (Once daily)', 'once daily'],
            ['/\bqod\b/i', 'QOD (Every other day)', 'every other day'],
            ['/\b(ms|mso4)\b/i', 'MS / MSO4', 'morphine sulfate'],
            ['/\bmgso4\b/i', 'MgSO4', 'magnesium sulfate'],
            ['/\b(\d+)\.0+\b/', 'Trailing zero (X.0)', '$1'],
            ['/(^|[\s(,])\.(\d+)/', 'Naked decimal (.X)', '$10.$2'],
        ];

        $findings = [];
        $corrected = $text;
        foreach ($rules as [$pattern, $label, $replacement]) {
            if (preg_match_all($pattern, $text, $m)) {
                $findings[] = "  - Found error-prone {$label}: " . implode(', ', array_unique($m[0]));
                $corrected = (string) preg_replace($pattern, $replacement, $corrected);
            }
        }

        if (empty($findings)) {
            return "NABH IMS.2e ABBREVIATION & LEGIBILITY CHECK\n\nStatus: PASS — No ISMP/NABH Do-Not-Use error-prone abbreviations detected in the submitted text.";
        }

        return "NABH IMS.2e ABBREVIATION & LEGIBILITY CHECK\n\nFindings (" . count($findings) . " issue(s)):\n"
            . implode("\n", $findings)
            . "\n\nSuggested Safe Rewrite (Draft):\n" . $corrected;
    }

    private function runCodingAssistant(string $text): string
    {
        if (trim($text) === '') {
            return "Enter a clinical diagnosis or discharge summary excerpt to receive suggested ICD-10 / SNOMED CT codes for MRD verification.";
        }

        $dictionary = [
            'diabetes' => ['E11.9', 'Type 2 diabetes mellitus without complications', '44054006'],
            'hypertension' => ['I10', 'Essential (primary) hypertension', '38341003'],
            'pneumonia' => ['J18.9', 'Pneumonia, unspecified organism', '233604007'],
            'dengue' => ['A97.9', 'Dengue, unspecified', '38362002'],
            'typhoid' => ['A01.0', 'Typhoid fever', '4834000'],
            'appendicitis' => ['K35.80', 'Unspecified acute appendicitis', '85189001'],
            'myocardial infarction' => ['I21.9', 'Acute myocardial infarction, unspecified', '22298006'],
            'heart failure' => ['I50.9', 'Heart failure, unspecified', '84114007'],
            'sepsis' => ['A41.9', 'Sepsis, unspecified organism', '91302008'],
            'septic shock' => ['R65.21', 'Severe sepsis with septic shock', '76571007'],
            'ckd' => ['N18.9', 'Chronic kidney disease, unspecified', '709044004'],
            'chronic kidney' => ['N18.9', 'Chronic kidney disease, unspecified', '709044004'],
            'copd' => ['J44.9', 'Chronic obstructive pulmonary disease, unspecified', '13645005'],
            'asthma' => ['J45.909', 'Unspecified asthma, uncomplicated', '195967001'],
            'cataract' => ['H25.9', 'Unspecified age-related cataract', '193570009'],
            'cholelithiasis' => ['K80.20', 'Calculus of gallbladder without cholecystitis', '235919008'],
            'gallstone' => ['K80.20', 'Calculus of gallbladder without cholecystitis', '235919008'],
            'uti' => ['N39.0', 'Urinary tract infection, site not specified', '68566005'],
            'urinary tract' => ['N39.0', 'Urinary tract infection, site not specified', '68566005'],
            'gastroenteritis' => ['A09', 'Infectious gastroenteritis and colitis, unspecified', '25374005'],
            'fracture' => ['T14.8', 'Other injury of unspecified body region (specify anatomical site)', '125605004'],
            'anemia' => ['D64.9', 'Anemia, unspecified', '271737000'],
            'stroke' => ['I63.9', 'Cerebral infarction, unspecified', '230690007'],
        ];

        $lower = strtolower($text);
        $matches = [];
        foreach ($dictionary as $kw => [$icd, $desc, $snomed]) {
            if (str_contains($lower, $kw)) {
                $matches[$icd] = "  - ICD-10: {$icd} | SNOMED CT: {$snomed} — {$desc}";
            }
        }

        $lines = [
            "MRD ICD-10 / SNOMED CT CODING ASSISTANT (IMS.3a)",
            "Input Summary: " . mb_substr($text, 0, 220),
            "",
        ];
        if (empty($matches)) {
            $lines[] = "No direct keyword matches in the quick-index. Use the ABDM Coding Panel / ICD-10 Lookup for full terminology search.";
        } else {
            $lines[] = "Suggested Candidate Codes (Verify Specificity Against Final Clinical Chart):";
            foreach ($matches as $m) {
                $lines[] = $m;
            }
        }
        $lines[] = "";
        $lines[] = "MRD Reminder: Confirm primary vs secondary diagnosis sequencing and check for laterality / severity / complication codes.";

        return implode("\n", $lines);
    }

    private function runDraftAssistant(?array $patient, string $notes, string $subMode): string
    {
        $uhid = (string) ($patient['p_code'] ?? '[UHID]');
        $ageGender = trim((string) ($patient['gender'] ?? '') . ' ' . (string) ($patient['age'] ?? ''));

        if ($subMode === 'transfer') {
            return "INTER-HOSPITAL TRANSFER SUMMARY DRAFT (NABH IMS.3c)\n"
                . "UHID: {$uhid} | Age/Gender: " . ($ageGender ?: '[Age/Gender]') . "\n"
                . "1. Reason for Transfer: [Specify clinical indication or patient request]\n"
                . "2. Receiving Facility: [Confirm bed & specialist acceptance]\n"
                . "3. Pre-Transfer Condition & Vitals: [BP / PR / RR / SpO2 / GCS]\n"
                . "4. Clinical Notes & Stabilization Provided:\n   " . ($notes !== '' ? $notes : '[Summarize stabilization, IV access, medications given]') . "\n"
                . "5. Accompanied By & Documents Enclosed: [Copies of labs, imaging, medication chart]";
        }

        if ($subMode === 'mccd') {
            $blocked = preg_match('/\b(cardiac\s+arrest|respiratory\s+arrest|cardiopulmonary\s+arrest)\b/i', $notes) === 1;
            $warn = $blocked ? "\n[WARNING] Your notes mention cardiac/respiratory arrest — do NOT list arrest as the cause of death on WHO Form 4/4A.\n" : "";

            return "WHO / RGI MCCD CAUSE OF DEATH DRAFT (FORM 4 / 4A — NABH IMS.3e)\n"
                . "UHID: {$uhid}" . $warn . "\n"
                . "Part I (a) Immediate Cause: [Direct final complication, e.g. Septic Shock / ARDS]\n"
                . "Part I (b) Antecedent Cause: [Condition leading to (a), e.g. Bilateral Pneumonia]\n"
                . "Part I (c) Underlying Cause: [Disease/injury that initiated the fatal chain]\n"
                . "Part II Other Significant Conditions: [Comorbidities contributing to death]\n"
                . "Clinical Context Provided: " . ($notes !== '' ? $notes : '[None]');
        }

        return "NABH 11-POINT DISCHARGE SUMMARY DRAFT (AAC / IMS.3a)\n"
            . "UHID: {$uhid} | Age/Gender: " . ($ageGender ?: '[Age/Gender]') . "\n"
            . "1. Final Diagnosis (with ICD-10): [Primary & Secondary]\n"
            . "2. Reason for Admission & Brief History: " . ($notes !== '' ? $notes : '[Enter chief complaints & duration]') . "\n"
            . "3. Key Physical Findings on Admission: [Vitals & systemic exam]\n"
            . "4. Pertinent Lab & Imaging Results: [Attach/summarize key abnormal & normal results]\n"
            . "5. Hospital Course & Procedures Performed: [Summary of treatment & response]\n"
            . "6. Condition at Discharge: [Stable / Afebrile / Ambulatory / Vitals]\n"
            . "7. Discharge Medications (Generic, Dose, Route, Frequency, Duration — NO Do-Not-Use abbreviations)\n"
            . "8. Diet & Activity Advice: [Specific instructions]\n"
            . "9. Emergency Red Flags (Return Immediately If): Severe chest pain, breathlessness, high fever, bleeding, altered sensorium\n"
            . "10. Follow-up Schedule: [Date, Time, OPD Room & Consultant]\n"
            . "11. Treating Consultant Name, Reg. No. & Signature";
    }

    private function runAuditAnomalySummary(): string
    {
        $auditTotal = $this->db->tableExists('clinical_audit_trail') ? (int) $this->db->table('clinical_audit_trail')->countAllResults() : 0;
        $lateCount = 0;
        if ($this->db->tableExists('clinical_audit_trail')) {
            $fields = $this->db->getFieldNames('clinical_audit_trail') ?? [];
            if (in_array('reason', $fields, true)) {
                $lateCount = (int) $this->db->table('clinical_audit_trail')->like('reason', 'LATE ENTRY')->countAllResults();
            }
        }
        $bgCount = $this->db->tableExists('clinical_record_access_log')
            ? (int) $this->db->table('clinical_record_access_log')->where('action', 'break_glass')->countAllResults()
            : 0;
        $mrCount = $this->db->tableExists('nabh_mr_audits') ? (int) $this->db->table('nabh_mr_audits')->countAllResults() : 0;
        $mrAvg = 0.0;
        if ($mrCount > 0) {
            $r = $this->db->table('nabh_mr_audits')->selectAvg('avg_score_pct', 'avg_s')->get(1)->getRowArray();
            $mrAvg = round((float) ($r['avg_s'] ?? 0), 1);
        }
        $openCapa = $this->db->tableExists('nabh_capa_actions')
            ? (int) $this->db->table('nabh_capa_actions')->where('status !=', 'closed')->countAllResults()
            : 0;
        $overdueDocs = $this->db->tableExists('nabh_controlled_documents')
            ? (int) $this->db->table('nabh_controlled_documents')->where('status', 'active')->where('next_review_date <', date('Y-m-d'))->countAllResults()
            : 0;

        $anomalies = [];
        if ($bgCount > 0) {
            $anomalies[] = "  - {$bgCount} Emergency Break-Glass event(s) logged — review clinical justification in Record Access Log.";
        }
        if ($lateCount > 0) {
            $anomalies[] = "  - {$lateCount} Late Clinical Entry (>1 hr) flag(s) detected — counsel respective nursing/clinical units (IMS.2d).";
        }
        if ($overdueDocs > 0) {
            $anomalies[] = "  - {$overdueDocs} Controlled Document(s) overdue for periodic review (IMS.5a).";
        }
        if ($openCapa > 0) {
            $anomalies[] = "  - {$openCapa} Open CAPA action(s) pending closure verification (IMS.6e).";
        }
        if (empty($anomalies)) {
            $anomalies[] = "  - No critical governance anomalies detected across audited logs.";
        }

        return "MONTHLY NABH IMS COMMITTEE & AUDIT ANOMALY SUMMARY\n"
            . "Generated On: " . Time::now('Asia/Kolkata')->toDateTimeString() . "\n\n"
            . "Key Governance Metrics:\n"
            . "  - Total SHA-256 Clinical Audit Entries: {$auditTotal}\n"
            . "  - Medical Record Audit Batches: {$mrCount} (Average Compliance Score: {$mrAvg}%)\n"
            . "  - Open Quality CAPAs: {$openCapa}\n"
            . "  - Overdue Controlled Documents: {$overdueDocs}\n"
            . "  - Emergency Break-Glass Events: {$bgCount}\n"
            . "  - >1 Hr Late Clinical Entries: {$lateCount}\n\n"
            . "Flagged Items for Quality Committee Review:\n"
            . implode("\n", $anomalies);
    }

    private function logAiInvocation(
        string $assistantType,
        ?int $patientId,
        string $uhid,
        bool $piiMasked,
        string $engineMode,
        string $promptSummary,
        string $responseText
    ): int {
        $user = function_exists('auth') ? auth()->user() : null;
        $userId = $user ? (int) ($user->id ?? 0) : null;
        $username = $user ? (string) ($user->username ?? $user->email ?? 'user') : 'system';
        $roles = ($user && method_exists($user, 'getGroups')) ? implode(',', (array) $user->getGroups()) : '';
        $request = service('request');
        $ip = method_exists($request, 'getIPAddress') ? (string) $request->getIPAddress() : '';
        $now = Time::now('Asia/Kolkata')->toDateTimeString();

        $logId = 0;
        try {
            if ($this->db->tableExists('ai_audit_logs')) {
                $this->db->table('ai_audit_logs')->insert([
                    'assistant_type' => mb_substr($assistantType, 0, 60),
                    'user_id' => $userId ?: null,
                    'username' => mb_substr($username, 0, 120),
                    'user_role' => mb_substr($roles, 0, 120),
                    'patient_id' => $patientId,
                    'uhid' => $uhid !== '' ? mb_substr($uhid, 0, 60) : null,
                    'pii_masked' => $piiMasked ? 1 : 0,
                    'engine_mode' => mb_substr($engineMode, 0, 40),
                    'prompt_summary' => $promptSummary,
                    'response_text' => $responseText,
                    'is_draft_only' => 1,
                    'ip_address' => mb_substr($ip, 0, 64),
                    'created_at' => $now,
                ]);
                $logId = (int) $this->db->insertID();
            }

            (new ClinicalAuditTrail())->logFieldUpdate(
                'nabh_ai_assistant',
                $assistantType . '#' . $logId,
                'invoke_draft',
                null,
                ['uhid' => $uhid, 'pii_masked' => $piiMasked ? 1 : 0, 'engine' => $engineMode],
                $userId,
                'Phase 3 AI Draft Assistant invoked (draft-only)'
            );
        } catch (\Throwable $e) {
            log_message('warning', 'AI audit log failed: ' . $e->getMessage());
        }

        return $logId;
    }
}
