<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Read-Only 360° Patient Clinical Context Aggregator for Live Ambient AI OPD Scribe.
 *
 * Strictly read-only: queries existing HMIS tables (patient_master, opd_master,
 * opd_prescription, opd_prescrption_prescribed, patient_morbidities, file_upload_data,
 * patient_remark, ipd_master) without mutating any live clinical records.
 */
class OpdPatientContextBuilder
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Build the complete read-only clinical context pack for an OPD visit.
     *
     * @return array<string, mixed>
     */
    public function buildForOpd(int $opdId): array
    {
        if ($opdId <= 0 || ! $this->db->tableExists('opd_master')) {
            return [];
        }

        $opdRow = $this->db->table('opd_master o')
            ->select('o.*, p.p_code, p.p_fname, p.gender, p.age, p.mphone1, d.p_fname as doc_name')
            ->join('patient_master p', 'p.id = o.p_id', 'left')
            ->join('doctor_master d', 'd.id = o.doc_id', 'left')
            ->where('o.opd_id', $opdId)
            ->get(1)
            ->getRowArray();

        if (empty($opdRow)) {
            return [];
        }

        $patientId = (int) ($opdRow['p_id'] ?? 0);
        $doctorId  = (int) ($opdRow['doc_id'] ?? 0);

        $genderRaw = $opdRow['gender'] ?? '';
        $gender = ((int) $genderRaw === 1 || strtoupper((string) $genderRaw) === 'M')
            ? 'Male'
            : (((int) $genderRaw === 2 || strtoupper((string) $genderRaw) === 'F') ? 'Female' : (string) $genderRaw);

        $todayVitals = $this->fetchTodayVitals($opdId);
        $allergiesAndHistory = $this->fetchAllergiesAndHistory($patientId, $opdId);
        $pastVisits = $this->fetchPastVisits($patientId, $opdId, 5);
        $scannedDocs = $this->fetchScannedDocuments($patientId, $opdId, 8);
        $remarks = $this->fetchPatientRemarks($patientId, 5);
        $recentIpd = $this->fetchRecentIpdAdmissions($patientId, 3);
        $aiMemory = $this->fetchPreWarmedMemory($patientId);

        return [
            'opd_id' => $opdId,
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'demographics' => [
                'name' => trim((string) ($opdRow['p_fname'] ?? '')),
                'uhid' => trim((string) ($opdRow['p_code'] ?? '')),
                'opd_code' => trim((string) ($opdRow['opd_code'] ?? '')),
                'age' => trim((string) ($opdRow['age'] ?? '')),
                'gender' => $gender,
                'phone' => trim((string) ($opdRow['mphone1'] ?? '')),
                'doctor_name' => trim((string) ($opdRow['doc_name'] ?? '')),
                'appointment_date' => trim((string) ($opdRow['apointment_date'] ?? '')),
            ],
            'today_vitals' => $todayVitals,
            'allergies_and_history' => $allergiesAndHistory,
            'past_visits' => $pastVisits,
            'scanned_documents' => $scannedDocs,
            'patient_remarks' => $remarks,
            'recent_ipd' => $recentIpd,
            'ai_memory' => $aiMemory,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function fetchTodayVitals(int $opdId): array
    {
        if (! $this->db->tableExists('opd_prescription')) {
            return [];
        }

        $row = $this->db->table('opd_prescription')
            ->where('opd_id', $opdId)
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        if (empty($row)) {
            return [];
        }

        return [
            'bp_systolic' => trim((string) ($row['bp'] ?? '')),
            'bp_diastolic' => trim((string) ($row['diastolic'] ?? '')),
            'pulse' => trim((string) ($row['pulse'] ?? '')),
            'temp' => trim((string) ($row['temp'] ?? '')),
            'spo2' => trim((string) ($row['spo2'] ?? '')),
            'rr_min' => trim((string) ($row['rr_min'] ?? '')),
            'weight' => trim((string) ($row['weight'] ?? '')),
            'height' => trim((string) ($row['height'] ?? '')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchAllergiesAndHistory(int $patientId, int $currentOpdId): array
    {
        $out = [
            'drug_allergy_status' => '',
            'drug_allergy_details' => '',
            'adr_history' => '',
            'medical_surgical_history' => '',
            'family_history' => '',
            'allergic_history' => '',
            'obstetric_history' => '',
            'current_medications' => '',
            'co_morbidities' => [],
        ];

        if ($patientId <= 0) {
            return $out;
        }

        // Co-morbidities
        if ($this->db->tableExists('patient_morbidities') && $this->db->tableExists('morbidities_master')) {
            try {
                $mFields = $this->db->getFieldNames('morbidities_master');
                $labelCol = in_array('morbidity_name', $mFields, true)
                    ? 'morbidity_name'
                    : (in_array('name', $mFields, true) ? 'name' : 'title');
                $pmFields = $this->db->getFieldNames('patient_morbidities');
                $fkCol = in_array('morbidity_id', $pmFields, true) ? 'morbidity_id' : 'morbidities_id';

                if (in_array($labelCol, $mFields, true) && in_array($fkCol, $pmFields, true)) {
                    $rows = $this->db->table('patient_morbidities pm')
                        ->select('m.' . $labelCol . ' as label')
                        ->join('morbidities_master m', 'm.id = pm.' . $fkCol, 'inner')
                        ->where('pm.p_id', $patientId)
                        ->get()
                        ->getResultArray();
                    foreach ($rows as $r) {
                        $lbl = trim((string) ($r['label'] ?? ''));
                        if ($lbl !== '') {
                            $out['co_morbidities'][] = $lbl;
                        }
                    }
                    $out['co_morbidities'] = array_values(array_unique($out['co_morbidities']));
                }
            } catch (\Throwable $e) {
                // Fail-safe read
            }
        }

        if ($this->db->tableExists('opd_prescription')) {
            $rows = $this->db->table('opd_prescription')
                ->where('p_id', $patientId)
                ->orderBy('id', 'DESC')
                ->limit(5)
                ->get()
                ->getResultArray();

            $fields = [
                'drug_allergy_status',
                'drug_allergy_details',
                'adr_history',
                'medical_surgical_history',
                'family_history',
                'allergic_history',
                'obstetric_history',
                'current_medications',
            ];

            foreach ($rows as $r) {
                foreach ($fields as $f) {
                    if ($out[$f] === '' && ! empty($r[$f]) && trim((string) $r[$f]) !== '') {
                        $out[$f] = trim((string) $r[$f]);
                    }
                }
            }
        }

        return $out;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchPastVisits(int $patientId, int $currentOpdId, int $limit = 5): array
    {
        if ($patientId <= 0 || ! $this->db->tableExists('opd_master') || ! $this->db->tableExists('opd_prescription')) {
            return [];
        }

        $opdRows = $this->db->table('opd_master o')
            ->select('o.opd_id, o.opd_code, o.apointment_date, p.id as session_id, p.complaints, p.diagnosis, p.Provisional_diagnosis, p.investigation, p.advice')
            ->join('opd_prescription p', 'p.opd_id = o.opd_id', 'left')
            ->where('o.p_id', $patientId)
            ->where('o.opd_id !=', $currentOpdId)
            ->orderBy('o.opd_id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        if (empty($opdRows)) {
            return [];
        }

        $medTable = $this->db->tableExists('opd_prescrption_prescribed')
            ? 'opd_prescrption_prescribed'
            : ($this->db->tableExists('opd_prescription_prescribed') ? 'opd_prescription_prescribed' : null);

        $medMap = [];
        if ($medTable !== null) {
            $sessionIds = array_values(array_filter(array_map(static fn($r) => (int) ($r['session_id'] ?? 0), $opdRows)));
            if (! empty($sessionIds)) {
                $medRows = $this->db->table($medTable)
                    ->whereIn('opd_pre_id', $sessionIds)
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();

                foreach ($medRows as $mr) {
                    $sid = (int) ($mr['opd_pre_id'] ?? 0);
                    if ($sid <= 0) {
                        continue;
                    }
                    $medMap[$sid][] = [
                        'med_id' => (int) ($mr['med_id'] ?? 0),
                        'med_name' => trim((string) ($mr['med_name'] ?? '')),
                        'med_type' => trim((string) ($mr['med_type'] ?? '')),
                        'dosage' => trim((string) ($mr['dosage'] ?? '')),
                        'frequency' => trim((string) ($mr['dosage_freq_str'] ?? $mr['dosage_freq'] ?? '')),
                        'duration' => trim((string) ($mr['no_of_days'] ?? '')),
                        'remark' => trim((string) ($mr['remark'] ?? '')),
                    ];
                }
            }
        }

        $out = [];
        foreach ($opdRows as $row) {
            $sid = (int) ($row['session_id'] ?? 0);
            $out[] = [
                'opd_id' => (int) ($row['opd_id'] ?? 0),
                'opd_code' => (string) ($row['opd_code'] ?? ''),
                'opd_date' => ! empty($row['apointment_date']) ? date('d-m-Y', strtotime((string) $row['apointment_date'])) : '',
                'complaints' => trim((string) ($row['complaints'] ?? '')),
                'diagnosis' => trim((string) (($row['diagnosis'] ?? '') !== '' ? $row['diagnosis'] : ($row['Provisional_diagnosis'] ?? ''))),
                'investigation' => trim((string) ($row['investigation'] ?? '')),
                'medicines' => $medMap[$sid] ?? [],
            ];
        }

        return $out;
    }

    /**
     * Read scanned documents & OCR/AI-extracted clinical text from file_upload_data.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchScannedDocuments(int $patientId, int $currentOpdId, int $limit = 8): array
    {
        if ($patientId <= 0 || ! $this->db->tableExists('file_upload_data') || ! $this->db->tableExists('opd_master')) {
            return [];
        }

        $fields = $this->db->getFieldNames('file_upload_data');
        $safeSelect = ['f.id', 'f.opd_id', 'f.full_path', 'f.file_ext', 'f.insert_date', 'o.opd_code', 'o.apointment_date'];
        foreach (['show_type', 'scan_type', 'document_type', 'content_description', 'ai_status', 'ai_alert_flag', 'ai_alert_text', 'extract_text', 'extracted_text'] as $opt) {
            if (in_array($opt, $fields, true)) {
                $safeSelect[] = 'f.' . $opt;
            }
        }

        $builder = $this->db->table('file_upload_data f')
            ->select(implode(',', $safeSelect))
            ->join('opd_master o', 'o.opd_id = f.opd_id', 'left')
            ->where('o.p_id', $patientId)
            ->orderBy('f.id', 'DESC')
            ->limit($limit);

        if (in_array('show_type', $fields, true)) {
            $builder->groupStart()
                ->where('f.show_type', 0)
                ->orWhere('f.show_type IS NULL', null, false)
                ->groupEnd();
        }

        $rows = $builder->get()->getResultArray();

        // Overlay pre-processed structured document extractions from `patient_document_structured`
        $structMap = [];
        if (! empty($rows) && $this->db->tableExists('patient_document_structured')) {
            $fileIds = array_values(array_filter(array_map(static fn($r) => (int) ($r['id'] ?? 0), $rows)));
            if (! empty($fileIds)) {
                $sRows = $this->db->table('patient_document_structured')
                    ->whereIn('file_id', $fileIds)
                    ->where('status', 'done')
                    ->get()
                    ->getResultArray();
                foreach ($sRows as $sr) {
                    $structMap[(int) ($sr['file_id'] ?? 0)] = $sr;
                }
            }
        }

        $out = [];
        foreach ($rows as $row) {
            $fid = (int) ($row['id'] ?? 0);
            $rawPath = str_replace('\\', '/', (string) ($row['full_path'] ?? ''));
            $publicPath = $rawPath;
            $pos = strpos($rawPath, '/uploads/');
            if ($pos !== false) {
                $publicPath = substr($rawPath, $pos);
            }

            $sr = $structMap[$fid] ?? null;
            $reportText = trim((string) ($row['content_description'] ?? ''));
            if ($sr !== null && trim((string) ($sr['summary_one_line'] ?? '')) !== '') {
                $reportText = trim((string) $sr['summary_one_line']);
            } elseif ($reportText === '') {
                $reportText = trim((string) ($row['extracted_text'] ?? $row['extract_text'] ?? ''));
            }

            $structuredData = $sr !== null ? (json_decode((string) ($sr['structured_json'] ?? '{}'), true) ?: []) : [];
            $redFlags = $sr !== null ? (json_decode((string) ($sr['red_flags_json'] ?? '[]'), true) ?: []) : [];
            $alertText = trim((string) ($row['ai_alert_text'] ?? ''));
            if ($alertText === '' && ! empty($redFlags)) {
                $alertText = implode('; ', array_slice($redFlags, 0, 3));
            }

            $out[] = [
                'id' => $fid,
                'opd_id' => (int) ($row['opd_id'] ?? 0),
                'is_current_opd' => ((int) ($row['opd_id'] ?? 0)) === $currentOpdId,
                'opd_date' => ! empty($row['apointment_date']) ? date('d-m-Y', strtotime((string) $row['apointment_date'])) : '',
                'path' => $publicPath,
                'scan_type' => trim((string) ($row['scan_type'] ?? '')),
                'document_type' => $sr !== null && ! empty($sr['doc_type']) ? (string) $sr['doc_type'] : trim((string) ($row['document_type'] ?? '')),
                'extraction_engine' => $sr !== null ? (string) ($sr['extraction_engine'] ?? '') : '',
                'ai_alert_flag' => (int) ($row['ai_alert_flag'] ?? 0) ?: (! empty($redFlags) ? 1 : 0),
                'ai_alert_text' => $alertText,
                'report_text' => $reportText,
                'structured' => $structuredData,
            ];
        }

        return $out;
    }

    /**
     * Read pre-warmed rolling clinical memory & instant Pre-Consult Brief (<50ms, 0 Gemini wait).
     *
     * @return array<string, mixed>|null
     */
    private function fetchPreWarmedMemory(int $patientId): ?array
    {
        if ($patientId <= 0 || ! $this->db->tableExists('patient_ai_clinical_memory')) {
            return null;
        }
        try {
            $row = $this->db->table('patient_ai_clinical_memory')
                ->where('p_id', $patientId)
                ->get(1)
                ->getRowArray();
            if (empty($row)) {
                return null;
            }
            return [
                'docs_count'        => (int) ($row['docs_count'] ?? 0),
                'updated_at'        => (string) ($row['updated_at'] ?? ''),
                'memory'            => json_decode((string) ($row['memory_json'] ?? '{}'), true) ?: [],
                'pre_consult_brief' => json_decode((string) ($row['pre_consult_brief_json'] ?? 'null'), true),
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function fetchPatientRemarks(int $patientId, int $limit = 5): array
    {
        if ($patientId <= 0 || ! $this->db->tableExists('patient_remark')) {
            return [];
        }

        $rows = $this->db->table('patient_remark')
            ->select('remark, insert_datetime')
            ->where('p_id', $patientId)
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $txt = trim((string) ($r['remark'] ?? ''));
            if ($txt !== '') {
                $out[] = [
                    'remark' => $txt,
                    'date' => ! empty($r['insert_datetime']) ? date('d-m-Y', strtotime((string) $r['insert_datetime'])) : '',
                ];
            }
        }
        return $out;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function fetchRecentIpdAdmissions(int $patientId, int $limit = 3): array
    {
        if ($patientId <= 0 || ! $this->db->tableExists('ipd_master')) {
            return [];
        }

        try {
            $fields = $this->db->getFieldNames('ipd_master');
            $sel = ['id'];
            foreach (['ipd_code', 'register_date', 'discharge_date', 'case_type', 'remark'] as $c) {
                if (in_array($c, $fields, true)) {
                    $sel[] = $c;
                }
            }
            $rows = $this->db->table('ipd_master')
                ->select(implode(',', $sel))
                ->where('p_id', $patientId)
                ->orderBy('id', 'DESC')
                ->limit($limit)
                ->get()
                ->getResultArray();

            $out = [];
            foreach ($rows as $r) {
                $out[] = [
                    'ipd_code' => (string) ($r['ipd_code'] ?? $r['id'] ?? ''),
                    'admit_date' => ! empty($r['register_date']) ? date('d-m-Y', strtotime((string) $r['register_date'])) : '',
                    'discharge_date' => ! empty($r['discharge_date']) ? date('d-m-Y', strtotime((string) $r['discharge_date'])) : '',
                ];
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }
}
