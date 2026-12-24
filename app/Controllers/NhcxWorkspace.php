<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * NhcxWorkspace
 *
 * Server-to-server proxy & controller for the NHCX / PMJAY Insurance Workspace
 * and Pre-Authorization / Enhancement / Claim Wizard.
 *
 * Keeps the ABDM Bridge Bearer token strictly on the server while proxying
 * workspace listing, case snapshots/history, KYC verification, document uploads,
 * FHIR record sharing, and wizard save/submit operations to:
 *   <BRIDGE_ORIGIN>/api/v3/nhcx/*
 */
class NhcxWorkspace extends BaseController
{
    private const ALLOWED_WORKSPACE_PARAMS = [
        'scheme',
        'filter',
        'q',
        'status',
        'smart',
        'age_op',
        'age_days',
        'date_from',
        'date_to',
    ];

    /**
     * Renders the NHCX / PMJAY Insurance Workspace SPA view
     * (loaded inside HIMS SPA via load_form()).
     *
     * Route: GET nhcx/workspace
     */
    public function index()
    {
        $denied = $this->authorizeAccess(false);
        if ($denied !== null) {
            return $denied;
        }

        if (hospital_setting_value('HMS_NHCX_ENABLED', '0') !== '1') {
            return '<div class="card border-0 shadow-sm"><div class="card-body py-5 text-center">'
                . '<i class="bi bi-shield-slash fs-1 text-secondary mb-3 d-block"></i>'
                . '<h5 class="fw-bold mb-2">NHCX / PMJAY Workspace is Disabled</h5>'
                . '<p class="text-muted mb-0">NHCX integration is currently disabled in Hospital Profile. Enable <strong>NHCX / PMJAY Integration</strong> under <em>Admin &rarr; Hospital Profile</em> when NHCX goes live.</p>'
                . '</div></div>';
        }

        $cfg = $this->resolveBridgeConfig();

        return view('nhcx/workspace', [
            'isConfigured' => $cfg['token'] !== '',
            'bridgeOrigin' => $cfg['origin'],
        ]);
    }

    /**
     * Route: GET nhcx/api/workspace
     * Proxies: GET /api/v3/nhcx/workspace
     */
    public function workspaceJson(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $params = [];
        foreach (self::ALLOWED_WORKSPACE_PARAMS as $key) {
            $val = trim((string) ($this->request->getGet($key) ?? ''));
            if ($val !== '') {
                $params[$key] = $val;
            }
        }

        // Optional reversible display cutoff date (e.g. for fresh demos without deleting historical records)
        $visibleFrom = function_exists('hospital_setting_value')
            ? trim((string) hospital_setting_value('NHCX_VISIBLE_FROM_DATE', ''))
            : '';
        if ($visibleFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $visibleFrom) && empty($params['date_from'])) {
            $params['date_from'] = $visibleFrom;
        }

        $path = '/api/v3/nhcx/workspace';
        if ($params !== []) {
            $path .= '?' . http_build_query($params);
        }

        $response = $this->proxyJsonRequest('GET', $path);

        if ($response->getStatusCode() === 200) {
            $decoded = json_decode((string) $response->getBody(), true);
            if (is_array($decoded) && isset($decoded['rows']) && is_array($decoded['rows'])) {
                if ($visibleFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $visibleFrom)) {
                    $cutoffTs = strtotime($visibleFrom . ' 00:00:00');
                    if ($cutoffTs !== false) {
                        $decoded['rows'] = array_values(array_filter($decoded['rows'], static function ($row) use ($cutoffTs): bool {
                            if (! is_array($row)) {
                                return false;
                            }
                            $rawDate = trim((string) ($row['updated_at'] ?? $row['created_at'] ?? $row['opened_at'] ?? ''));
                            if ($rawDate === '') {
                                return true;
                            }
                            $ts = strtotime($rawDate);
                            return $ts === false || $ts >= $cutoffTs;
                        }));
                        $activeFilter = strtolower(trim((string) ($params['filter'] ?? 'all')));
                        if ($activeFilter === '' || $activeFilter === 'all') {
                            $cAll = count($decoded['rows']);
                            $cElig = 0;
                            $cPre = 0;
                            $cReady = 0;
                            $cClaim = 0;
                            foreach ($decoded['rows'] as $r) {
                                $st = strtolower((string) ($r['stage'] ?? ''));
                                $hasFin = ! empty($r['has_final_claim']) || in_array($st, ['claim', 'payment', 'settlement'], true);
                                $isPaAppr = ! empty($r['is_preauth_approved']);
                                $admSt = strtolower((string) ($r['admission_state'] ?? ''));
                                if ($hasFin) {
                                    $cClaim++;
                                } elseif ($isPaAppr && $admSt === 'discharged') {
                                    $cReady++;
                                } elseif ($st === 'eligibility') {
                                    $cElig++;
                                } else {
                                    $cPre++;
                                }
                            }
                            $decoded['counts'] = [
                                'all'      => $cAll,
                                'eligible' => $cElig,
                                'preauth'  => $cPre,
                                'ready'    => $cReady,
                                'claims'   => $cClaim,
                                'enrolled' => $cElig,
                            ];
                        }
                    }
                }
                $decoded['rows'] = $this->reconcileAdmissionStatesWithHmis($decoded['rows']);
                $decoded['rows'] = $this->enrichRowsWithOrgCases($decoded['rows']);
                $encoded         = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($encoded !== false) {
                    return $this->buildProxyResponse(200, $encoded, $path);
                }
            }
        }

        return $response;
    }

    /**
     * Route: GET nhcx/api/patient-search?q=...
     * Searches HMIS patient_master by UHID (p_code), full name (p_fname), mobile, or ABHA.
     * Note: Patient full name is strictly in patient_master.p_fname.
     */
    public function patientSearch(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $q = trim((string) ($this->request->getGet('q') ?? ''));
        if (strlen($q) < 2) {
            return $this->response
                ->setStatusCode(200)
                ->setHeader(csrf_header(), csrf_hash())
                ->setJSON([
                    'status'   => 'success',
                    'patients' => [],
                ]);
        }

        try {
            if (! $this->db || ! $this->db->tableExists('patient_master')) {
                return $this->jsonError(500, 'Patient master table is not available.');
            }

            $fields    = $this->db->getFieldNames('patient_master') ?? [];
            $fieldSet  = array_flip($fields);
            $selectMap = [];

            $pickExisting = static function (array $candidates) use ($fieldSet, &$selectMap): array {
                $found = [];
                foreach ($candidates as $col) {
                    if (isset($fieldSet[$col])) {
                        $found[]         = $col;
                        $selectMap[$col] = true;
                    }
                }

                return $found;
            };

            $idCols      = $pickExisting(['id']);
            $uhidCols    = $pickExisting(['p_code']);
            $nameCols    = $pickExisting(['p_fname']);
            $abhaCols    = $pickExisting(['abha_id', 'abha_number', 'abha_no', 'health_id']);
            $mobileCols  = $pickExisting(['mphone1', 'mobile', 'phone']);
            $genderCols  = $pickExisting(['gender', 'xgender']);
            $dobCols     = $pickExisting(['dob', 'age']);
            $addressCols = $pickExisting(['add1', 'add2', 'city', 'state', 'zip']);

            if ($selectMap === []) {
                return $this->response
                    ->setStatusCode(200)
                    ->setHeader(csrf_header(), csrf_hash())
                    ->setJSON([
                        'status'   => 'success',
                        'patients' => [],
                    ]);
            }

            $searchCols = array_values(array_unique(array_merge($uhidCols, $nameCols, $mobileCols, $abhaCols)));
            if ($searchCols === []) {
                return $this->response
                    ->setStatusCode(200)
                    ->setHeader(csrf_header(), csrf_hash())
                    ->setJSON([
                        'status'   => 'success',
                        'patients' => [],
                    ]);
            }

            $builder = $this->db->table('patient_master')
                ->select(implode(', ', array_keys($selectMap)));

            $builder->groupStart();
            foreach ($searchCols as $idx => $col) {
                if ($idx === 0) {
                    $builder->like($col, $q);
                } else {
                    $builder->orLike($col, $q);
                }
            }
            $builder->groupEnd();

            if ($idCols !== []) {
                $builder->orderBy('id', 'DESC');
            }

            $rows     = $builder->limit(15)->get()->getResultArray();
            $patients = [];

            foreach ($rows as $row) {
                $abha = '';
                foreach ($abhaCols as $col) {
                    $v = trim((string) ($row[$col] ?? ''));
                    if ($v !== '') {
                        $abha = $v;
                        break;
                    }
                }

                $mobile = '';
                foreach ($mobileCols as $col) {
                    $v = trim((string) ($row[$col] ?? ''));
                    if ($v !== '') {
                        $mobile = $v;
                        break;
                    }
                }

                $genderRaw = '';
                if (in_array('xgender', $genderCols, true) && trim((string) ($row['xgender'] ?? '')) !== '') {
                    $genderRaw = trim((string) $row['xgender']);
                } elseif (in_array('gender', $genderCols, true)) {
                    $genderRaw = trim((string) ($row['gender'] ?? ''));
                }
                $gender = $this->normalizeGender($genderRaw);

                $dob = '';
                if (in_array('dob', $dobCols, true)) {
                    $rawDob = trim((string) ($row['dob'] ?? ''));
                    if ($rawDob !== '' && $rawDob !== '0000-00-00') {
                        $dob = substr($rawDob, 0, 10);
                    }
                }

                $addrParts = [];
                foreach ($addressCols as $col) {
                    $v = trim((string) ($row[$col] ?? ''));
                    if ($v !== '') {
                        $addrParts[] = $v;
                    }
                }

                $patients[] = [
                    'id'          => (int) ($row['id'] ?? 0),
                    'uhid'        => trim((string) ($row['p_code'] ?? '')),
                    'name'        => trim((string) ($row['p_fname'] ?? '')),
                    'abha_number' => $abha,
                    'mobile'      => $mobile,
                    'gender'      => $gender,
                    'dob'         => $dob,
                    'address'     => implode(', ', $addrParts),
                ];
            }

            return $this->response
                ->setStatusCode(200)
                ->setHeader(csrf_header(), csrf_hash())
                ->setJSON([
                    'status'   => 'success',
                    'patients' => $patients,
                ]);
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::patientSearch] Search failed: {msg}', [
                'msg' => $e->getMessage(),
            ]);

            return $this->jsonError(500, 'Unable to search patients right now.');
        }
    }

    /**
     * Route: GET nhcx/api/doctors
     * Returns active doctors from HMIS doctor_master for the NHCX Wizard Treating Doctor picker.
     */
    public function doctorsList(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        try {
            if (! $this->db || ! $this->db->tableExists('doctor_master')) {
                return $this->response
                    ->setStatusCode(200)
                    ->setHeader(csrf_header(), csrf_hash())
                    ->setJSON([
                        'status'  => 'success',
                        'doctors' => [],
                    ]);
            }

            $fields      = $this->db->getFieldNames('doctor_master') ?? [];
            $fieldSet    = array_flip($fields);
            $wantedCols  = ['id', 'p_title', 'p_fname', 'p_mname', 'p_lname', 'hpr_id', 'doctor_reg_no', 'doc_sign', 'mphone1', 'active'];
            $selectCols  = [];

            foreach ($wantedCols as $col) {
                if (isset($fieldSet[$col])) {
                    $selectCols[] = $col;
                }
            }

            if ($selectCols === []) {
                return $this->response
                    ->setStatusCode(200)
                    ->setHeader(csrf_header(), csrf_hash())
                    ->setJSON([
                        'status'  => 'success',
                        'doctors' => [],
                    ]);
            }

            $builder = $this->db->table('doctor_master')
                ->select(implode(', ', $selectCols));

            if (isset($fieldSet['active'])) {
                $builder->where('active', 1);
            }
            if (isset($fieldSet['p_fname'])) {
                $builder->orderBy('p_fname', 'ASC');
            }

            $rows    = $builder->get()->getResultArray();
            $doctors = [];

            foreach ($rows as $row) {
                $title = trim((string) ($row['p_title'] ?? ''));
                $parts = [];
                foreach (['p_fname', 'p_mname', 'p_lname'] as $nameCol) {
                    $v = trim((string) ($row[$nameCol] ?? ''));
                    if ($v !== '') {
                        $parts[] = $v;
                    }
                }
                $bodyName = trim((string) preg_replace('/\s+/', ' ', implode(' ', $parts)));

                if ($title !== '' && $bodyName !== '') {
                    $startsWithDr = (bool) preg_match('/^dr\.?\s+/i', $bodyName);
                    $titleIsDr    = (bool) preg_match('/^dr\.?$/i', $title);
                    if (! ($startsWithDr && $titleIsDr)) {
                        $bodyName = $title . ' ' . $bodyName;
                    }
                } elseif ($bodyName === '' && $title !== '') {
                    $bodyName = $title;
                }

                $fullName = trim((string) preg_replace('/\s+/', ' ', $bodyName));
                if ($fullName === '') {
                    continue;
                }

                $qualification = '';
                $rawSign       = (string) ($row['doc_sign'] ?? '');
                if ($rawSign !== '') {
                    $lines = preg_split('/\r\n|\r|\n/', strip_tags($rawSign)) ?: [];
                    foreach ($lines as $line) {
                        $cleanLine = trim((string) preg_replace('/\s+/', ' ', $line));
                        if ($cleanLine !== '') {
                            $qualification = function_exists('mb_substr')
                                ? mb_substr($cleanLine, 0, 160)
                                : substr($cleanLine, 0, 160);
                            break;
                        }
                    }
                }

                $doctors[] = [
                    'id'            => (int) ($row['id'] ?? 0),
                    'name'          => $fullName,
                    'hpr_id'        => trim((string) ($row['hpr_id'] ?? '')),
                    'reg_no'        => trim((string) ($row['doctor_reg_no'] ?? '')),
                    'qualification' => $qualification,
                    'contact'       => trim((string) ($row['mphone1'] ?? '')),
                ];
            }

            return $this->response
                ->setStatusCode(200)
                ->setHeader(csrf_header(), csrf_hash())
                ->setJSON([
                    'status'  => 'success',
                    'doctors' => $doctors,
                ]);
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::doctorsList] Query failed: {msg}', [
                'msg' => $e->getMessage(),
            ]);

            return $this->jsonError(500, 'Unable to load HMIS Doctor Master list right now.');
        }
    }

    /**
     * Route: GET nhcx/api/complaints-master?q=...
     * Searches HMIS complaints_master for NHCX Wizard Chief Complaint autocomplete.
     */
    public function complaintsMaster(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $q = trim((string) ($this->request->getGet('q') ?? ''));

        try {
            if (! $this->db || ! $this->db->tableExists('complaints_master')) {
                return $this->response
                    ->setStatusCode(200)
                    ->setHeader(csrf_header(), csrf_hash())
                    ->setJSON([
                        'status' => 'success',
                        'items'  => [],
                    ]);
            }

            $fields   = $this->db->getFieldNames('complaints_master') ?? [];
            $fieldSet = array_flip($fields);

            $nameCol = isset($fieldSet['Name']) ? 'Name' : (isset($fieldSet['name']) ? 'name' : null);
            if ($nameCol === null) {
                return $this->response
                    ->setStatusCode(200)
                    ->setHeader(csrf_header(), csrf_hash())
                    ->setJSON([
                        'status' => 'success',
                        'items'  => [],
                    ]);
            }

            $selectCols = [$nameCol];
            foreach (['snomed_concept_id', 'snomed_term', 'show_in_short', 'is_active'] as $col) {
                if (isset($fieldSet[$col])) {
                    $selectCols[] = $col;
                }
            }

            $builder = $this->db->table('complaints_master')
                ->select(implode(', ', $selectCols));

            if (isset($fieldSet['is_active'])) {
                $builder->where('is_active', 1);
            }

            if ($q !== '') {
                $searchCols = [$nameCol];
                foreach (['name_hinglish', 'keywords', 'snomed_term'] as $col) {
                    if (isset($fieldSet[$col])) {
                        $searchCols[] = $col;
                    }
                }

                $builder->groupStart();
                foreach ($searchCols as $idx => $col) {
                    if ($idx === 0) {
                        $builder->like($col, $q);
                    } else {
                        $builder->orLike($col, $q);
                    }
                }
                $builder->groupEnd();
            }

            if (isset($fieldSet['show_in_short'])) {
                $builder->orderBy('show_in_short', 'DESC');
            }
            $builder->orderBy($nameCol, 'ASC');

            $rows  = $builder->limit(25)->get()->getResultArray();
            $items = [];
            $seen  = [];

            foreach ($rows as $row) {
                $complaint = trim((string) ($row[$nameCol] ?? ''));
                if ($complaint === '') {
                    continue;
                }
                $key = strtolower($complaint);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $items[] = [
                    'complaint'   => $complaint,
                    'snomed_code' => trim((string) ($row['snomed_concept_id'] ?? '')),
                ];
            }

            return $this->response
                ->setStatusCode(200)
                ->setHeader(csrf_header(), csrf_hash())
                ->setJSON([
                    'status' => 'success',
                    'items'  => $items,
                ]);
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::complaintsMaster] Query failed: {msg}', [
                'msg' => $e->getMessage(),
            ]);

            return $this->jsonError(500, 'Unable to load complaints master right now.');
        }
    }

    /**
     * Route: GET nhcx/api/diagnosis-master?q=...
     * Searches HMIS diagnosis master (disease_master / diagnosis_master / icd10_master)
     * for NHCX Wizard Step 2 Provisional Diagnosis autocomplete.
     */
    public function diagnosisMaster(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $q = trim((string) ($this->request->getGet('q') ?? ''));

        try {
            if (! $this->db) {
                return $this->response->setStatusCode(200)->setHeader(csrf_header(), csrf_hash())->setJSON([
                    'status' => 'success',
                    'items'  => [],
                ]);
            }

            $table = null;
            foreach (['disease_master', 'diagnosis_master', 'opd_diagnosis_master', 'icd10_master'] as $candidate) {
                if ($this->db->tableExists($candidate)) {
                    $table = $candidate;
                    break;
                }
            }

            if ($table === null) {
                return $this->response->setStatusCode(200)->setHeader(csrf_header(), csrf_hash())->setJSON([
                    'status' => 'success',
                    'items'  => [],
                ]);
            }

            $fields   = $this->db->getFieldNames($table) ?? [];
            $fieldSet = array_flip($fields);

            $nameCol = null;
            foreach (['Name', 'name', 'diagnosis_name', 'title', 'description'] as $col) {
                if (isset($fieldSet[$col])) {
                    $nameCol = $col;
                    break;
                }
            }

            if ($nameCol === null) {
                return $this->response->setStatusCode(200)->setHeader(csrf_header(), csrf_hash())->setJSON([
                    'status' => 'success',
                    'items'  => [],
                ]);
            }

            $icdCol = null;
            foreach (['icd10_code', 'icd_code', 'icd10', 'icd_10_code', 'icd'] as $col) {
                if (isset($fieldSet[$col])) {
                    $icdCol = $col;
                    break;
                }
            }

            $snomedCol = isset($fieldSet['snomed_concept_id']) ? 'snomed_concept_id' : null;

            $selectCols = [$nameCol];
            foreach (array_filter([$icdCol, $snomedCol, 'snomed_term']) as $col) {
                if (isset($fieldSet[$col]) && ! in_array($col, $selectCols, true)) {
                    $selectCols[] = $col;
                }
            }

            $builder = $this->db->table($table)->select(implode(', ', $selectCols));

            if (isset($fieldSet['is_active'])) {
                $builder->where('is_active', 1);
            } elseif (isset($fieldSet['active'])) {
                $builder->where('active', 1);
            }

            if ($q !== '') {
                $searchCols = [$nameCol];
                foreach (array_filter([$icdCol, 'snomed_term', 'keywords', 'name_hinglish']) as $col) {
                    if (isset($fieldSet[$col]) && ! in_array($col, $searchCols, true)) {
                        $searchCols[] = $col;
                    }
                }

                $builder->groupStart();
                foreach ($searchCols as $idx => $col) {
                    if ($idx === 0) {
                        $builder->like($col, $q);
                    } else {
                        $builder->orLike($col, $q);
                    }
                }
                $builder->groupEnd();
            }

            $builder->orderBy($nameCol, 'ASC');

            $rows  = $builder->limit(25)->get()->getResultArray();
            $items = [];
            $seen  = [];

            foreach ($rows as $row) {
                $name = trim((string) ($row[$nameCol] ?? ''));
                if ($name === '') {
                    continue;
                }
                $key = strtolower($name);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $items[] = [
                    'name'        => $name,
                    'icd10_code'  => $icdCol !== null ? trim((string) ($row[$icdCol] ?? '')) : '',
                    'snomed_code' => $snomedCol !== null ? trim((string) ($row[$snomedCol] ?? '')) : '',
                ];
            }

            return $this->response
                ->setStatusCode(200)
                ->setHeader(csrf_header(), csrf_hash())
                ->setJSON([
                    'status' => 'success',
                    'items'  => $items,
                ]);
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::diagnosisMaster] Query failed: {msg}', [
                'msg' => $e->getMessage(),
            ]);

            return $this->jsonError(500, 'Unable to load diagnosis master right now.');
        }
    }

    /**
     * Route: GET nhcx/api/patient-opd-complaints?patient_id=...&uhid=...
     * Fetches the patient's latest OPD consultation complaints & vitals from opd_prescription / opd_master.
     */
    public function patientOpdComplaints(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $patientId = (int) ($this->request->getGet('patient_id') ?? 0);
        $uhid      = trim((string) ($this->request->getGet('uhid') ?? ''));

        $emptyResp = [
            'status'            => 'success',
            'found'             => false,
            'visit_date'        => '',
            'complaints'        => [],
            'vitals'            => [],
            'admission_details' => [
                'provisional_diagnosis' => '',
                'past_history'          => '',
                'clinical_findings'     => '',
            ],
        ];

        try {
            if (! $this->db) {
                return $this->response->setStatusCode(200)->setHeader(csrf_header(), csrf_hash())->setJSON($emptyResp);
            }

            // Resolve patient_id from patient_master via p_code if only uhid was provided
            if ($patientId <= 0 && $uhid !== '' && ! preg_match('/^PAT-/i', $uhid) && $this->db->tableExists('patient_master')) {
                $pmFields = $this->db->getFieldNames('patient_master') ?? [];
                if (in_array('id', $pmFields, true) && in_array('p_code', $pmFields, true)) {
                    $pRow = $this->db->table('patient_master')
                        ->select('id')
                        ->where('p_code', $uhid)
                        ->orderBy('id', 'DESC')
                        ->limit(1)
                        ->get()
                        ->getRowArray();
                    if (is_array($pRow)) {
                        $patientId = (int) ($pRow['id'] ?? 0);
                    }
                }
            }

            if ($patientId <= 0 || ! $this->db->tableExists('opd_prescription') || ! $this->db->tableExists('opd_master')) {
                return $this->response->setStatusCode(200)->setHeader(csrf_header(), csrf_hash())->setJSON($emptyResp);
            }

            $prFields   = $this->db->getFieldNames('opd_prescription') ?? [];
            $prFieldSet = array_flip($prFields);
            $omFields   = $this->db->getFieldNames('opd_master') ?? [];
            $omFieldSet = array_flip($omFields);

            if (! isset($prFieldSet['opd_id']) || ! isset($omFieldSet['opd_id']) || ! isset($omFieldSet['p_id'])) {
                return $this->response->setStatusCode(200)->setHeader(csrf_header(), csrf_hash())->setJSON($emptyResp);
            }

            $selectParts = ['pr.opd_id'];
            foreach ([
                'id',
                'complaints',
                'complaint_duration_days',
                'complaint_onset',
                'complaint_severity',
                'complaint_snomed_json',
                'Provisional_diagnosis',
                'provisional_diagnosis',
                'diagnosis',
                'Finding_Examinations',
                'finding_examinations',
                'examination',
                'clinical_findings',
                'general_exam',
                'clinical_notes',
                'medical_surgical_history',
                'past_history',
                'medical_history',
                'comorbidities',
                'Prescriber_Remarks',
                'bp',
                'diastolic',
                'pulse',
                'temp',
                'spo2',
                'rr_min',
                'resp_rate',
                'height',
                'weight',
                'created_at',
            ] as $col) {
                if (isset($prFieldSet[$col])) {
                    $selectParts[] = 'pr.' . $col . ' AS pr_' . $col;
                }
            }

            foreach (['apointment_date', 'opd_date', 'created_at'] as $col) {
                if (isset($omFieldSet[$col])) {
                    $selectParts[] = 'om.' . $col . ' AS om_' . $col;
                }
            }

            $builder = $this->db->table('opd_prescription pr')
                ->select(implode(', ', $selectParts))
                ->join('opd_master om', 'om.opd_id = pr.opd_id', 'inner')
                ->where('om.p_id', $patientId);

            if (isset($prFieldSet['id'])) {
                $builder->orderBy('pr.id', 'DESC');
            }
            $builder->orderBy('om.opd_id', 'DESC');

            $rows = $builder->limit(5)->get()->getResultArray();
            if ($rows === []) {
                return $this->response->setStatusCode(200)->setHeader(csrf_header(), csrf_hash())->setJSON($emptyResp);
            }

            // Prefer the most recent consultation that actually has complaints recorded; fall back to latest
            $selectedRow = $rows[0];
            foreach ($rows as $candidate) {
                $hasText = trim((string) ($candidate['pr_complaints'] ?? '')) !== '';
                $hasJson = trim((string) ($candidate['pr_complaint_snomed_json'] ?? '')) !== ''
                    && trim((string) ($candidate['pr_complaint_snomed_json'] ?? '')) !== '[]';
                if ($hasText || $hasJson) {
                    $selectedRow = $candidate;
                    break;
                }
            }

            $visitDate = '';
            foreach (['om_apointment_date', 'om_opd_date', 'pr_created_at', 'om_created_at'] as $dateKey) {
                $rawDate = trim((string) ($selectedRow[$dateKey] ?? ''));
                if ($rawDate !== '' && ! str_starts_with($rawDate, '0000-00-00')) {
                    if (preg_match('/^\d{4}-\d{2}-\d{2}/', $rawDate)) {
                        $visitDate = substr($rawDate, 0, 10);
                    } else {
                        $ts = strtotime($rawDate);
                        if ($ts !== false) {
                            $visitDate = date('Y-m-d', $ts);
                        }
                    }
                    if ($visitDate !== '') {
                        break;
                    }
                }
            }

            $rawDur = trim((string) ($selectedRow['pr_complaint_duration_days'] ?? ''));
            $defaultDur = '';
            if ($rawDur !== '') {
                $defaultDur = preg_match('/^\d+$/', $rawDur)
                    ? $rawDur . ((int) $rawDur === 1 ? ' day' : ' days')
                    : $rawDur;
            }
            $defaultOnset = trim((string) ($selectedRow['pr_complaint_onset'] ?? ''));
            $defaultNotes = trim((string) ($selectedRow['pr_complaint_severity'] ?? ''));

            $complaints = [];
            $seenLower  = [];

            $addComplaint = static function (string $text, string $dur, string $onset, string $snomed, string $notes) use (&$complaints, &$seenLower): void {
                $clean = trim($text);
                if ($clean === '') {
                    return;
                }
                $key = strtolower($clean);
                if (isset($seenLower[$key])) {
                    return;
                }
                $seenLower[$key] = true;
                $complaints[]    = [
                    'complaint'   => $clean,
                    'duration'    => trim($dur),
                    'onset'       => trim($onset),
                    'snomed_code' => trim($snomed),
                    'notes'       => trim($notes),
                ];
            };

            $snomedJsonRaw = trim((string) ($selectedRow['pr_complaint_snomed_json'] ?? ''));
            if ($snomedJsonRaw !== '') {
                $decodedSnomed = json_decode($snomedJsonRaw, true);
                if (is_array($decodedSnomed)) {
                    foreach ($decodedSnomed as $entry) {
                        if (is_string($entry)) {
                            $addComplaint($entry, $defaultDur, $defaultOnset, '', $defaultNotes);
                        } elseif (is_array($entry)) {
                            $cText = trim((string) (
                                $entry['complaint']
                                ?? $entry['name']
                                ?? $entry['term']
                                ?? $entry['snomed_term']
                                ?? $entry['label']
                                ?? $entry['text']
                                ?? ''
                            ));
                            $cCode = trim((string) (
                                $entry['snomed_code']
                                ?? $entry['snomed_concept_id']
                                ?? $entry['code']
                                ?? $entry['concept_id']
                                ?? ''
                            ));
                            $cDurRaw = trim((string) ($entry['duration'] ?? $entry['duration_days'] ?? ''));
                            $cDur    = $cDurRaw !== ''
                                ? (preg_match('/^\d+$/', $cDurRaw) ? $cDurRaw . ((int) $cDurRaw === 1 ? ' day' : ' days') : $cDurRaw)
                                : $defaultDur;
                            $cOnset = trim((string) ($entry['onset'] ?? '')) ?: $defaultOnset;
                            $cNotes = trim((string) ($entry['notes'] ?? $entry['severity'] ?? '')) ?: $defaultNotes;
                            $addComplaint($cText, $cDur, $cOnset, $cCode, $cNotes);
                        }
                    }
                }
            }

            if ($complaints === []) {
                $rawText = trim((string) ($selectedRow['pr_complaints'] ?? ''));
                if ($rawText !== '') {
                    $chunks = preg_split('/[\r\n;,]+/', strip_tags($rawText)) ?: [];
                    foreach ($chunks as $chunk) {
                        $addComplaint($chunk, $defaultDur, $defaultOnset, '', $defaultNotes);
                    }
                }
            }

            $vitals = [];
            $temp = trim((string) ($selectedRow['pr_temp'] ?? ''));
            if ($temp !== '') {
                $vitals['temp'] = $temp;
            }
            $pulse = trim((string) ($selectedRow['pr_pulse'] ?? ''));
            if ($pulse !== '') {
                $vitals['pulse'] = $pulse;
            }
            $bp        = trim((string) ($selectedRow['pr_bp'] ?? ''));
            $diastolic = trim((string) ($selectedRow['pr_diastolic'] ?? ''));
            if ($bp !== '') {
                $vitals['bp'] = ($diastolic !== '' && ! str_contains($bp, '/')) ? ($bp . '/' . $diastolic) : $bp;
            }
            $spo2 = trim((string) ($selectedRow['pr_spo2'] ?? ''));
            if ($spo2 !== '') {
                $vitals['spo2'] = $spo2;
            }
            $respRate = trim((string) ($selectedRow['pr_rr_min'] ?? $selectedRow['pr_resp_rate'] ?? ''));
            if ($respRate !== '') {
                $vitals['resp_rate'] = $respRate;
            }
            $height = trim((string) ($selectedRow['pr_height'] ?? ''));
            if ($height !== '') {
                $vitals['height'] = $height;
            }
            $weight = trim((string) ($selectedRow['pr_weight'] ?? ''));
            if ($weight !== '') {
                $vitals['weight'] = $weight;
            }

            $firstNonEmpty = static function (array $row, array $keys): string {
                foreach ($keys as $k) {
                    $val = trim(strip_tags((string) ($row[$k] ?? '')));
                    if ($val !== '') {
                        return $val;
                    }
                }

                return '';
            };

            $provDiag = $firstNonEmpty($selectedRow, [
                'pr_Provisional_diagnosis',
                'pr_provisional_diagnosis',
                'pr_diagnosis',
            ]);

            $pastHistory = $firstNonEmpty($selectedRow, [
                'pr_medical_surgical_history',
                'pr_past_history',
                'pr_medical_history',
                'pr_comorbidities',
            ]);
            if ($pastHistory === '') {
                $remarks = (string) ($selectedRow['pr_Prescriber_Remarks'] ?? '');
                if ($remarks !== '' && preg_match('/^\s*Co-Morbidities\s*:\s*(.+)$/im', $remarks, $m)) {
                    $pastHistory = trim($m[1]);
                }
            }

            $clinicalFindings = $firstNonEmpty($selectedRow, [
                'pr_Finding_Examinations',
                'pr_finding_examinations',
                'pr_clinical_findings',
                'pr_examination',
                'pr_general_exam',
                'pr_clinical_notes',
            ]);

            $admissionDetails = [
                'provisional_diagnosis' => $provDiag,
                'past_history'          => $pastHistory,
                'clinical_findings'     => $clinicalFindings,
            ];

            $hasAdmissionDetails = ($provDiag !== '' || $pastHistory !== '' || $clinicalFindings !== '');

            return $this->response
                ->setStatusCode(200)
                ->setHeader(csrf_header(), csrf_hash())
                ->setJSON([
                    'status'            => 'success',
                    'found'             => ($complaints !== [] || $vitals !== [] || $hasAdmissionDetails),
                    'visit_date'        => $visitDate,
                    'complaints'        => $complaints,
                    'vitals'            => $vitals,
                    'admission_details' => $admissionDetails,
                ]);
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::patientOpdComplaints] Query failed: {msg}', [
                'msg' => $e->getMessage(),
            ]);

            return $this->jsonError(500, 'Unable to load latest OPD consultation complaints right now.');
        }
    }

    /**
     * Route: POST nhcx/api/policy/search
     * Proxies: POST /api/v3/nhcx/policy/search
     *
     * Normalizes identifiertype (AbhaNumber | MemberId | MobileNo) and identifiervalue.
     */
    public function policySearch(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $payload  = $this->readRequestPayload();
        $rawType  = trim((string) ($payload['identifiertype'] ?? $payload['identifier_type'] ?? ''));
        $rawValue = trim((string) ($payload['identifiervalue'] ?? $payload['identifier_value'] ?? ''));

        $typeMap = [
            'abha'        => 'AbhaNumber',
            'abhanumber'  => 'AbhaNumber',
            'abha_number' => 'AbhaNumber',
            'abha_id'     => 'AbhaNumber',
            'member'      => 'MemberId',
            'memberid'    => 'MemberId',
            'member_id'   => 'MemberId',
            'mobile'      => 'MobileNo',
            'mobileno'    => 'MobileNo',
            'mobile_no'   => 'MobileNo',
            'phone'       => 'MobileNo',
        ];

        $normalizedType = $typeMap[strtolower($rawType)] ?? $rawType;
        if (! in_array($normalizedType, ['AbhaNumber', 'MemberId', 'MobileNo'], true)) {
            return $this->jsonError(422, 'Invalid identifiertype. Expected AbhaNumber, MemberId, or MobileNo.');
        }

        if ($rawValue === '') {
            return $this->jsonError(422, 'identifiervalue is required.');
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/policy/search', [
            'identifiertype'  => $normalizedType,
            'identifiervalue' => $rawValue,
        ]);
    }

    /**
     * Route: POST nhcx/api/eligibility/check
     * Proxies: POST /api/v3/nhcx/eligibility/check
     *
     * Server-side Stage 1 NHCX Mandatory Field Validation Guard.
     */
    public function eligibilityCheck(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $payload = $this->readRequestPayload();
        $missing = $this->validateEligibilityPayload($payload);
        if ($missing !== []) {
            return $this->jsonValidationError('Please complete all required NHCX eligibility fields before checking coverage.', $missing);
        }

        // Normalize gender to FHIR canonical value (male|female|other) before forwarding
        $normGender = $this->normalizeFhirGender((string) ($payload['patient_gender'] ?? ''));
        if ($normGender !== '') {
            $payload['patient_gender'] = $normGender;
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/eligibility/check', $payload);
    }

    /**
     * Route: GET nhcx/api/requirements
     * Proxies: GET /api/v3/nhcx/requirements?stage=...&scheme=...&claim_id=...
     */
    public function requirements(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $params = [];
        foreach (['stage', 'scheme', 'claim_id', 'payer_id'] as $k) {
            $v = trim((string) ($this->request->getGet($k) ?? ''));
            if ($v !== '') {
                $params[$k] = $v;
            }
        }

        $query = $params !== [] ? ('?' . http_build_query($params)) : '';

        return $this->proxyJsonRequest('GET', '/api/v3/nhcx/requirements' . $query);
    }

    /**
     * Route: POST nhcx/api/patient/sync-master
     * Saves inline-edited NHCX patient fields (gender, dob, mobile, abha_number)
     * back to HMIS patient_master (strictly without touching dropped p_lname).
     */
    public function syncPatientMaster(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        if (! $this->db || ! $this->db->tableExists('patient_master')) {
            return $this->jsonError(500, 'patient_master table not found.');
        }

        $payload   = $this->readRequestPayload();
        $patientId = (int) ($payload['patient_id'] ?? 0);
        $uhid      = trim((string) ($payload['hmis_patient_uhid'] ?? $payload['uhid'] ?? ''));

        if ($patientId <= 0 && $uhid === '') {
            return $this->jsonError(400, 'Patient ID or UHID is required to update HMIS Patient Master.');
        }

        $fields   = $this->db->getFieldNames('patient_master') ?? [];
        $fieldSet = array_flip($fields);

        $row = null;
        if ($patientId > 0) {
            $row = $this->db->table('patient_master')->where('id', $patientId)->get(1)->getRowArray();
        }
        if (! is_array($row) && $uhid !== '' && isset($fieldSet['p_code'])) {
            $row = $this->db->table('patient_master')->where('p_code', $uhid)->get(1)->getRowArray();
        }
        if (! is_array($row) || empty($row['id'])) {
            return $this->jsonError(404, 'Matching HMIS patient record not found.');
        }

        $targetId = (int) $row['id'];
        $update   = [];

        $genderRaw = $this->normalizeFhirGender((string) ($payload['patient_gender'] ?? ''));
        if ($genderRaw !== '' && isset($fieldSet['gender'])) {
            $update['gender'] = $genderRaw === 'male' ? 1 : ($genderRaw === 'female' ? 2 : 3);
        }

        $dobRaw = trim((string) ($payload['patient_dob'] ?? ''));
        if ($dobRaw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dobRaw) && isset($fieldSet['dob'])) {
            $update['dob'] = $dobRaw;
            if (isset($fieldSet['estimate_dob'])) {
                $update['estimate_dob'] = 0;
            }
        }

        $mobileDigits = preg_replace('/\D+/', '', (string) ($payload['patient_mobile'] ?? ''));
        if (strlen((string) $mobileDigits) >= 10) {
            $mobile10 = substr((string) $mobileDigits, -10);
            if (isset($fieldSet['mphone1'])) {
                $update['mphone1'] = $mobile10;
            }
        }

        $abhaDigits = preg_replace('/\D+/', '', (string) ($payload['abha_number'] ?? ''));
        if (strlen((string) $abhaDigits) === 14) {
            foreach (['abha_no', 'abha_id', 'health_id_no'] as $abhaCol) {
                if (isset($fieldSet[$abhaCol])) {
                    $update[$abhaCol] = $abhaDigits;
                    break;
                }
            }
        }

        if ($update === []) {
            return $this->jsonError(422, 'No valid patient fields provided to update in HMIS Patient Master.');
        }

        $this->db->table('patient_master')->where('id', $targetId)->update($update);

        return $this->response->setJSON([
            'status'         => 'ok',
            'message'        => 'Updated HMIS Patient Master (' . implode(', ', array_keys($update)) . ').',
            'updated_fields' => array_keys($update),
            'patient_id'     => $targetId,
            'csrf_hash'      => csrf_hash(),
        ]);
    }

    /**
     * Route: GET nhcx/api/insurance-masters
     * Returns active hc_insurance rows with NHCX payer mapping fields.
     */
    public function insuranceMasters(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $masters = $this->fetchActiveInsuranceMasters();

            return $this->response
                ->setStatusCode(200)
                ->setHeader(csrf_header(), csrf_hash())
                ->setJSON([
                    'status'            => 'success',
                    'insurance_masters' => $masters,
                    'items'             => $masters,
                ]);
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::insuranceMasters] Query failed: {msg}', [
                'msg' => $e->getMessage(),
            ]);

            return $this->jsonError(500, 'Unable to load HMIS Insurance Master list.');
        }
    }

    /**
     * Route: POST nhcx/api/insurance-masters/map
     * Maps an NHCX payer to an existing hc_insurance row and sets nhcx_enabled = 1.
     */
    public function mapInsuranceMaster(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $payload     = $this->readRequestPayload();
        $insuranceId = (int) ($payload['insurance_id'] ?? 0);
        if ($insuranceId <= 0) {
            return $this->jsonError(422, 'Valid insurance_id is required.');
        }

        try {
            if (! $this->db || ! $this->db->tableExists('hc_insurance')) {
                return $this->jsonError(500, 'Insurance master table (hc_insurance) is not available.');
            }

            $existing = $this->db->table('hc_insurance')->where('id', $insuranceId)->get(1)->getRowArray();
            if (! is_array($existing)) {
                return $this->jsonError(404, 'Selected HMIS Insurance Master record was not found.');
            }

            $fields   = $this->db->getFieldNames('hc_insurance') ?? [];
            $fieldSet = array_flip($fields);

            $candidateUpdate = [
                'nhcx_payer_id'      => trim((string) ($payload['nhcx_payer_id'] ?? '')),
                'nhcx_processing_id' => trim((string) ($payload['nhcx_processing_id'] ?? '')),
                'nhcx_scheme_code'   => strtoupper(trim((string) ($payload['nhcx_scheme_code'] ?? ''))),
                'nhcx_payer_name'    => trim((string) ($payload['nhcx_payer_name'] ?? '')),
                'nhcx_enabled'       => 1,
            ];

            $updateData = [];
            foreach ($candidateUpdate as $col => $val) {
                if (isset($fieldSet[$col])) {
                    $updateData[$col] = $val;
                }
            }

            if ($updateData !== []) {
                $this->db->table('hc_insurance')->where('id', $insuranceId)->update($updateData);
            }

            $updated = $this->db->table('hc_insurance')->where('id', $insuranceId)->get(1)->getRowArray() ?? $existing;

            return $this->response
                ->setStatusCode(200)
                ->setHeader(csrf_header(), csrf_hash())
                ->setJSON([
                    'status'    => 'success',
                    'insurance' => $this->formatInsuranceMasterRow($updated),
                ]);
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::mapInsuranceMaster] Update failed: {msg}', [
                'msg' => $e->getMessage(),
            ]);

            return $this->jsonError(500, 'Unable to save NHCX payer mapping.');
        }
    }

    /**
     * Route: GET nhcx/api/payers
     * Proxies GET /api/v3/nhcx/payers from ABDM Bridge and enriches with HMIS hc_insurance mapping state.
     */
    public function payersList(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $params = [
            'scheme'      => strtoupper(trim((string) ($this->request->getGet('scheme') ?? 'ALL'))),
            'active_only' => trim((string) ($this->request->getGet('active_only') ?? '1')),
        ];
        $q = trim((string) ($this->request->getGet('q') ?? ''));
        if ($q !== '') {
            $params['q'] = $q;
        }

        $path = '/api/v3/nhcx/payers?' . http_build_query($params);
        $raw  = $this->fetchBridgeJson('GET', $path);
        if ($raw['status_code'] !== 200 || ! is_array($raw['decoded'])) {
            return $this->buildProxyResponse($raw['status_code'], $raw['body'], $path);
        }

        $decoded = $raw['decoded'];
        $hmisMasters = [];
        $mappedByPayerId = [];

        try {
            if ($this->db && $this->db->tableExists('hc_insurance')) {
                $rows = $this->db->table('hc_insurance')
                    ->orderBy('ins_company_name', 'ASC')
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $fmt = $this->formatInsuranceMasterRow($row);
                    $hmisMasters[] = $fmt;
                    $pid = strtolower(trim((string) ($fmt['nhcx_payer_id'] ?? '')));
                    if ($pid !== '') {
                        $mappedByPayerId[$pid] = [
                            'id'               => $fmt['id'],
                            'ins_company_name' => $fmt['ins_company_name'],
                            'short_name'       => $fmt['short_name'],
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', '[NhcxWorkspace::payersList] Failed loading hc_insurance: {msg}', ['msg' => $e->getMessage()]);
        }

        $decoded['insurance_masters']  = $hmisMasters;
        $decoded['mapped_by_payer_id'] = $mappedByPayerId;

        return $this->response
            ->setStatusCode(200)
            ->setHeader(csrf_header(), csrf_hash())
            ->setJSON($decoded);
    }

    /**
     * Route: POST nhcx/api/insurance-masters/import
     * Imports a Bridge NHCX Payer / TPA as a new active record in HMIS hc_insurance (idempotent by nhcx_payer_id).
     */
    public function importInsuranceMaster(): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $payload      = $this->readRequestPayload();
        $payerId      = trim((string) ($payload['payer_id'] ?? $payload['nhcx_payer_id'] ?? ''));
        $processingId = trim((string) ($payload['processing_id'] ?? $payload['nhcx_processing_id'] ?? $payerId));
        $payerName    = trim((string) ($payload['payer_name'] ?? $payload['nhcx_payer_name'] ?? ''));
        $shortName    = trim((string) ($payload['short_name'] ?? ''));
        $schemeCode   = strtoupper(trim((string) ($payload['scheme_code'] ?? $payload['nhcx_scheme_code'] ?? 'PRIVATE')));

        if ($payerId === '' || $payerName === '') {
            return $this->jsonError(422, 'payer_id and payer_name are required to import.');
        }

        try {
            if (! $this->db || ! $this->db->tableExists('hc_insurance')) {
                return $this->jsonError(500, 'Insurance master table (hc_insurance) is not available.');
            }

            $fields   = $this->db->getFieldNames('hc_insurance') ?? [];
            $fieldSet = array_flip($fields);

            if (isset($fieldSet['nhcx_payer_id'])) {
                $existing = $this->db->table('hc_insurance')
                    ->where('nhcx_payer_id', $payerId)
                    ->get(1)
                    ->getRowArray();
                if (is_array($existing)) {
                    return $this->response
                        ->setStatusCode(200)
                        ->setHeader(csrf_header(), csrf_hash())
                        ->setJSON([
                            'status'         => 'success',
                            'already_exists' => true,
                            'insurance'      => $this->formatInsuranceMasterRow($existing),
                        ]);
                }
            }

            $candidate = [
                'ins_company_name'        => $payerName,
                'short_name'              => $shortName !== '' ? substr($shortName, 0, 50) : substr($payerName, 0, 24),
                'ins_contact_number'      => '',
                'ins_contact_person_name' => '',
                'ins_email'               => '',
                'opd_allowed'             => 1,
                'opd_credit'              => 1,
                'cash'                    => 0,
                'credit'                  => 1,
                'path_credit'             => 1,
                'charge_credit'           => 1,
                'med_credit'              => 1,
                'active'                  => 1,
                'nhcx_payer_id'           => $payerId,
                'nhcx_processing_id'      => $processingId !== '' ? $processingId : $payerId,
                'nhcx_scheme_code'        => $schemeCode,
                'nhcx_payer_name'         => $payerName,
                'nhcx_enabled'            => 1,
            ];

            $insertData = [];
            foreach ($candidate as $col => $val) {
                if (isset($fieldSet[$col])) {
                    $insertData[$col] = $val;
                }
            }

            $this->db->table('hc_insurance')->insert($insertData);
            $newId   = (int) $this->db->insertID();
            $created = $this->db->table('hc_insurance')->where('id', $newId)->get(1)->getRowArray() ?? $insertData;

            return $this->response
                ->setStatusCode(200)
                ->setHeader(csrf_header(), csrf_hash())
                ->setJSON([
                    'status'         => 'success',
                    'already_exists' => false,
                    'insurance'      => $this->formatInsuranceMasterRow($created),
                ]);
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::importInsuranceMaster] Import failed: {msg}', [
                'msg' => $e->getMessage(),
            ]);

            return $this->jsonError(500, 'Unable to import NHCX payer into Insurance Master.');
        }
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/create-org-case
     * Creates (or updates existing) HMIS organization_case_master row for a Pre-Auth Approved NHCX case.
     */
    public function createOrgCase(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        if (! $this->db || ! $this->db->tableExists('organization_case_master')) {
            return $this->jsonError(500, 'Table organization_case_master is not available.');
        }

        $postPayload       = $this->readRequestPayload();
        $postedInsuranceId = (int) ($postPayload['insurance_id'] ?? 0);

        // Fetch upstream snapshot and enrich with HMIS patient_master
        $snapPath = '/api/v3/nhcx/case/' . $encodedId . '/snapshot';
        $snapResp = $this->proxyJsonRequest('GET', $snapPath);
        if ($snapResp->getStatusCode() !== 200) {
            return $snapResp;
        }

        $decoded = json_decode((string) $snapResp->getBody(), true);
        if (! is_array($decoded)) {
            return $this->jsonError(502, 'Invalid snapshot response from ABDM Bridge.');
        }

        $decoded     = $this->enrichSnapshotWithHmisPatient($decoded);
        $claim       = (isset($decoded['claim']) && is_array($decoded['claim'])) ? $decoded['claim'] : $decoded;
        $hmisPatient = (isset($decoded['hmis_patient']) && is_array($decoded['hmis_patient'])) ? $decoded['hmis_patient'] : null;

        $claimIdInt   = is_numeric($id) ? (int) $id : (int) ($claim['id'] ?? $claim['claim_id'] ?? 0);
        $claimNo      = trim((string) ($claim['claim_no'] ?? $decoded['claim_no'] ?? ''));
        $payerId      = trim((string) ($claim['payer_id'] ?? $decoded['payer_id'] ?? ''));
        $processingId = trim((string) ($claim['processing_id'] ?? $decoded['processing_id'] ?? ''));
        $payerName    = trim((string) ($claim['payer_name'] ?? $decoded['payer_name'] ?? ''));
        $schemeCode   = strtoupper(trim((string) ($claim['scheme_code'] ?? $decoded['scheme_code'] ?? '')));
        $policyNo     = trim((string) ($claim['policy_number'] ?? $claim['policy_code'] ?? $decoded['policy_number'] ?? ''));
        $memberId     = trim((string) ($claim['member_id'] ?? $decoded['member_id'] ?? ''));
        $approvedAmt  = (float) ($claim['approved_amount'] ?? $claim['preauth_approved_amount'] ?? $claim['claimed_amount'] ?? 0);

        try {
            $orgFields   = $this->db->getFieldNames('organization_case_master') ?? [];
            $orgFieldSet = array_flip($orgFields);

            // 1. Check if an organization_case_master row already exists for this NHCX claim
            $existingOrg = null;
            if (($claimIdInt > 0 && isset($orgFieldSet['nhcx_claim_id'])) || ($claimNo !== '' && isset($orgFieldSet['nhcx_claim_no']))) {
                $qb = $this->db->table('organization_case_master');
                $qb->groupStart();
                $added = false;
                if ($claimIdInt > 0 && isset($orgFieldSet['nhcx_claim_id'])) {
                    $qb->where('nhcx_claim_id', $claimIdInt);
                    $added = true;
                }
                if ($claimNo !== '' && isset($orgFieldSet['nhcx_claim_no'])) {
                    if ($added) {
                        $qb->orWhere('nhcx_claim_no', $claimNo);
                    } else {
                        $qb->where('nhcx_claim_no', $claimNo);
                    }
                }
                $qb->groupEnd();
                $row = $qb->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();
                if (is_array($row)) {
                    $existingOrg = $row;
                }
            }

            if ($existingOrg !== null) {
                $upd = [];
                if ($approvedAmt > 0 && isset($orgFieldSet['org_approved_amount'])) {
                    $upd['org_approved_amount'] = $approvedAmt;
                }
                if (isset($orgFieldSet['org_approved_status'])) {
                    $upd['org_approved_status'] = 'Pre-Auth Approved';
                }
                if ($upd !== []) {
                    $this->db->table('organization_case_master')->where('id', (int) $existingOrg['id'])->update($upd);
                    $existingOrg = array_merge($existingOrg, $upd);
                }

                return $this->response
                    ->setStatusCode(200)
                    ->setHeader(csrf_header(), csrf_hash())
                    ->setJSON([
                        'status'         => 'success',
                        'already_exists' => true,
                        'org_case'       => $this->formatOrgCaseSummary($existingOrg),
                    ]);
            }

            // 2. Resolve hc_insurance mapping
            $insuranceRow = $this->resolveHcInsuranceForPayer($postedInsuranceId, $payerId, $processingId, $payerName);
            if ($insuranceRow === null) {
                return $this->response
                    ->setStatusCode(200)
                    ->setHeader(csrf_header(), csrf_hash())
                    ->setJSON([
                        'status'            => 'needs_mapping',
                        'payer_id'          => $payerId,
                        'processing_id'     => $processingId,
                        'payer_name'        => $payerName,
                        'scheme_code'       => $schemeCode,
                        'insurance_masters' => $this->fetchActiveInsuranceMasters(),
                    ]);
            }

            // 3. Require matched HMIS patient
            $patientId = (int) ($hmisPatient['id'] ?? 0);
            if ($patientId <= 0) {
                return $this->jsonError(
                    422,
                    'Matching HMIS patient was not found in patient_master. Please register the patient or verify their UHID / ABHA first.'
                );
            }

            $insId   = (int) ($insuranceRow['id'] ?? 0);
            $insName = trim((string) ($insuranceRow['ins_company_name'] ?? $payerName));

            $candidateInsert = [
                'p_id'                   => $patientId,
                'ipd_id'                 => 0,
                'case_type'              => 1,
                'insurance_id'           => $insId,
                'insurance_company_name' => $insName,
                'insurance_no'           => $policyNo,
                'insurance_no_1'         => $memberId,
                'insurance_no_2'         => $claimNo,
                'date_registration'      => date('Y-m-d'),
                'insert_datetime'        => date('Y-m-d H:i:s'),
                'p_name'                 => trim((string) ($hmisPatient['name'] ?? ($claim['beneficiary_name'] ?? ''))),
                'p_gender'               => trim((string) ($hmisPatient['gender'] ?? ($claim['patient_gender'] ?? ''))),
                'p_phone_number'         => trim((string) ($hmisPatient['mobile'] ?? ($claim['patient_mobile'] ?? ''))),
                'preauth_send'           => 1,
                'org_approved_amount'    => $approvedAmt,
                'org_approved_status'    => 'Pre-Auth Approved',
                'status'                 => 0,
                'nhcx_claim_id'          => $claimIdInt > 0 ? $claimIdInt : null,
                'nhcx_claim_no'          => $claimNo !== '' ? $claimNo : null,
            ];

            $insertData = [];
            foreach ($candidateInsert as $col => $val) {
                if (isset($orgFieldSet[$col])) {
                    $insertData[$col] = $val;
                }
            }

            $this->db->table('organization_case_master')->insert($insertData);
            $insertId = (int) $this->db->insertID();
            if ($insertId <= 0) {
                return $this->jsonError(500, 'Failed to create organization_case_master record.');
            }

            $caseCode = 'C' . date('ym') . str_pad(substr((string) $insertId, -7, 7), 7, '0', STR_PAD_LEFT);
            if (isset($orgFieldSet['case_id_code'])) {
                $this->db->table('organization_case_master')
                    ->where('id', $insertId)
                    ->update(['case_id_code' => $caseCode]);
            }

            $createdRow = $this->db->table('organization_case_master')->where('id', $insertId)->get(1)->getRowArray() ?? [
                'id'                     => $insertId,
                'case_id_code'           => $caseCode,
                'ipd_id'                 => 0,
                'insurance_id'           => $insId,
                'insurance_company_name' => $insName,
                'nhcx_claim_id'          => $claimIdInt > 0 ? $claimIdInt : null,
                'nhcx_claim_no'          => $claimNo !== '' ? $claimNo : null,
            ];

            return $this->response
                ->setStatusCode(200)
                ->setHeader(csrf_header(), csrf_hash())
                ->setJSON([
                    'status'         => 'success',
                    'already_exists' => false,
                    'org_case'       => $this->formatOrgCaseSummary($createdRow),
                ]);
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::createOrgCase] Failed for case {id}: {msg}', [
                'id'  => $id,
                'msg' => $e->getMessage(),
            ]);

            return $this->jsonError(500, 'Unable to create HMIS Org. IPD Case right now.');
        }
    }

    /**
     * Route: GET nhcx/api/case/(:segment)/snapshot
     * Proxies: GET /api/v3/nhcx/case/{id}/snapshot
     *
     * Enriches HTTP 200 JSON responses with matching HMIS patient_master fields
     * (without overwriting existing non-empty Bridge values).
     */
    public function caseSnapshot(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $path     = '/api/v3/nhcx/case/' . $encodedId . '/snapshot';
        $response = $this->proxyJsonRequest('GET', $path);

        if ($response->getStatusCode() === 200) {
            $decoded = json_decode((string) $response->getBody(), true);
            if (is_array($decoded)) {
                $enriched = $this->enrichSnapshotWithHmisPatient($decoded);
                $enriched = $this->attachHmisOrgCaseToSnapshot($enriched, $id);
                $enriched = $this->attachHmisIpdToSnapshot($enriched, $id);
                $encoded  = json_encode($enriched, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($encoded !== false) {
                    return $this->buildProxyResponse(200, $encoded, $path);
                }
            }
        }

        return $response;
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/post-settlement
     *
     * Posts insurer settlement receipt (paid_amount, tds_amount, deduction_amount,
     * utr_number, payment_date) to HMIS organization_case_master and linked ipd_master,
     * and closes the organization case (status = 1).
     */
    public function postInsurerSettlement(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        if (! $this->db || ! $this->db->tableExists('organization_case_master')) {
            return $this->jsonError(500, 'organization_case_master table not found.');
        }

        $input = $this->readRequestPayload();

        // Fetch fresh Bridge snapshot to verify payment figures & UTR when available
        $snapData = [];
        try {
            $snapResp = $this->proxyJsonRequest('GET', '/api/v3/nhcx/case/' . $encodedId . '/snapshot');
            if ($snapResp->getStatusCode() === 200) {
                $decoded = json_decode((string) $snapResp->getBody(), true);
                if (is_array($decoded)) {
                    $snapData = $decoded['snapshot'] ?? $decoded['data'] ?? $decoded;
                }
            }
        } catch (\Throwable $e) {
            // Fall back to posted values if snapshot fetch fails
        }

        $claimObj   = is_array($snapData['claim'] ?? null) ? $snapData['claim'] : [];
        $payments   = is_array($snapData['payments'] ?? null) ? $snapData['payments'] : [];
        $latestPay  = ! empty($payments) && is_array(end($payments)) ? end($payments) : [];

        $paidAmount = (float) ($claimObj['paid_amount'] ?? $snapData['paid_amount'] ?? ($input['paid_amount'] ?? 0));
        $tdsAmount  = (float) ($claimObj['tds_amount'] ?? $snapData['tds_amount'] ?? ($input['tds_amount'] ?? 0));
        $dedAmount  = (float) ($claimObj['deduction_amount'] ?? $snapData['deduction_amount'] ?? ($input['deduction_amount'] ?? 0));
        $apprAmount = (float) ($claimObj['approved_amount'] ?? $snapData['approved_amount'] ?? ($input['approved_amount'] ?? 0));
        $clmAmount  = (float) ($claimObj['claimed_amount'] ?? $snapData['claimed_amount'] ?? ($input['claimed_amount'] ?? 0));
        $utrNumber  = trim((string) ($claimObj['utr_number'] ?? $snapData['utr_number'] ?? $latestPay['utr_number'] ?? ($input['utr_number'] ?? '')));
        $payDateRaw = trim((string) ($claimObj['payment_date'] ?? $snapData['payment_date'] ?? $latestPay['payment_date'] ?? ($input['payment_date'] ?? '')));
        $payDisp    = trim((string) ($claimObj['payment_disposition'] ?? $snapData['payment_disposition'] ?? $latestPay['disposition'] ?? ($input['payment_disposition'] ?? '')));
        $claimNo    = trim((string) ($claimObj['claim_no'] ?? $snapData['claim_no'] ?? ''));

        if ($paidAmount <= 0) {
            return $this->jsonError(422, 'Cannot post settlement: paid amount is ₹0 or payment has not been settled with UTR yet.');
        }

        $payDate = date('Y-m-d');
        if ($payDateRaw !== '') {
            $ts = strtotime($payDateRaw);
            if ($ts !== false) {
                $payDate = date('Y-m-d', $ts);
            }
        }

        // Locate linked organization_case_master
        $orgCaseId = (int) ($input['org_case_id'] ?? 0);
        $fields    = $this->db->getFieldNames('organization_case_master') ?? [];
        $fieldSet  = array_flip($fields);

        $orgRow = null;
        if ($orgCaseId > 0) {
            $orgRow = $this->db->table('organization_case_master')->where('id', $orgCaseId)->get(1)->getRowArray();
        }
        if (! is_array($orgRow) && isset($fieldSet['nhcx_claim_id']) && is_numeric($id) && (int) $id > 0) {
            $orgRow = $this->db->table('organization_case_master')->where('nhcx_claim_id', (int) $id)->orderBy('id', 'DESC')->get(1)->getRowArray();
        }
        if (! is_array($orgRow) && isset($fieldSet['nhcx_claim_no']) && $claimNo !== '') {
            $orgRow = $this->db->table('organization_case_master')->where('nhcx_claim_no', $claimNo)->orderBy('id', 'DESC')->get(1)->getRowArray();
        }

        if (! is_array($orgRow) || empty($orgRow['id'])) {
            return $this->jsonError(404, 'No linked HMIS Organization Case found for this NHCX claim.');
        }

        $orgId = (int) $orgRow['id'];
        $ipdId = (int) ($orgRow['ipd_id'] ?? 0);

        $user     = function_exists('auth') ? auth()->user() : null;
        $userId   = $user->id ?? '';
        $userName = $user->username ?? $user->email ?? 'System';
        $updateBy = $userName . '[' . $userId . ']' . date('d-m-Y H:i:s');

        $payInfoParts = [];
        if ($utrNumber !== '') {
            $payInfoParts[] = 'NHCX UTR: ' . $utrNumber;
        }
        if ($claimNo !== '') {
            $payInfoParts[] = 'Claim: ' . $claimNo;
        }
        if ($payDisp !== '') {
            $payInfoParts[] = $payDisp;
        }
        $payInfo = substr(implode(' | ', $payInfoParts), 0, 250);

        $orgUpdate = [];
        $candidates = [
            'pay_date_received'    => $payDate,
            'amount_recived'       => $paidAmount,
            'amount_tds'           => $tdsAmount,
            'amount_deduction'     => $dedAmount,
            'amount_claim'         => $clmAmount > 0 ? $clmAmount : $apprAmount,
            'final_approve_amount' => $apprAmount > 0 ? $apprAmount : ($paidAmount + $tdsAmount),
            'org_approved_status'  => 'Settled',
            'amount_payment_info'  => $payInfo,
            'amount_update_by'     => $updateBy,
            'status'               => 1,
        ];
        foreach ($candidates as $col => $val) {
            if (isset($fieldSet[$col])) {
                $orgUpdate[$col] = $val;
            }
        }

        $this->db->table('organization_case_master')->where('id', $orgId)->update($orgUpdate);

        // Update linked IPD billing summary & recalculate safely
        if ($ipdId > 0 && $this->db->tableExists('ipd_master')) {
            try {
                $ipdFields = array_flip($this->db->getFieldNames('ipd_master') ?? []);
                $ipdUpdate = [];
                if (isset($ipdFields['org_amount_recived'])) {
                    $ipdUpdate['org_amount_recived'] = $paidAmount;
                }
                if (isset($ipdFields['payable_by_tpa'])) {
                    $ipdUpdate['payable_by_tpa'] = $apprAmount > 0 ? $apprAmount : ($paidAmount + $tdsAmount);
                }
                if ($dedAmount > 0 && isset($ipdFields['discount_for_tpa'])) {
                    $ipdUpdate['discount_for_tpa'] = $dedAmount;
                }
                if ($ipdUpdate !== []) {
                    $this->db->table('ipd_master')->where('id', $ipdId)->update($ipdUpdate);
                }
                $ipdEditModel = new \App\Models\IpdEditModel();
                $ipdEditModel->calculateIPD($ipdId);
            } catch (\Throwable $e) {
                log_message('warning', '[NhcxWorkspace::postInsurerSettlement] IPD recalculate warning for IPD #' . $ipdId . ': ' . $e->getMessage());
            }
        }

        $freshOrg = $this->db->table('organization_case_master')->where('id', $orgId)->get(1)->getRowArray() ?? $orgRow;

        return $this->response->setJSON([
            'status'    => 'ok',
            'message'   => 'Insurer settlement of ₹' . number_format($paidAmount, 2)
                . ($tdsAmount > 0 ? ' (TDS ₹' . number_format($tdsAmount, 2) . ')' : '')
                . ($utrNumber !== '' ? ' [UTR: ' . $utrNumber . ']' : '')
                . ' posted & Org Case ' . ($freshOrg['case_id_code'] ?? ('#' . $orgId)) . ' closed.',
            'org_case'  => $this->formatOrgCaseSummary($freshOrg),
            'csrf_hash' => csrf_hash(),
        ]);
    }

    /**
     * Route: GET nhcx/api/case/(:segment)/history
     * Proxies: GET /api/v3/nhcx/case/{id}/history
     */
    public function caseHistory(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('GET', '/api/v3/nhcx/case/' . $encodedId . '/history');
    }

    /**
     * Route: GET nhcx/api/case/(:segment)/queries
     * Proxies: GET /api/v3/nhcx/case/{id}/queries
     */
    public function caseQueries(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('GET', '/api/v3/nhcx/case/' . $encodedId . '/queries');
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/queries/(:segment)/reply
     * Proxies: POST /api/v3/nhcx/case/{id}/queries/{queryId}/reply
     */
    public function replyQuery(string $id, string $queryId): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        $encodedQid = $this->encodeCaseId($queryId);
        if ($encodedId === null || $encodedQid === null) {
            return $this->jsonError(400, 'Invalid case ID or query ID.');
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/queries/' . $encodedQid . '/reply', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/discard
     * Proxies: POST /api/v3/nhcx/case/{id}/discard
     */
    public function caseDiscard(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/discard', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/poll-exchange
     * Proxies: POST /api/v3/nhcx/case/{id}/poll-exchange
     */
    public function pollExchange(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/poll-exchange', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/check-status
     * Proxies: POST /api/v3/nhcx/case/{id}/check-status
     */
    public function checkStatus(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/check-status', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/withdraw
     * Proxies: POST /api/v3/nhcx/case/{id}/withdraw
     */
    public function withdrawCase(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/withdraw', $payload);
    }

    /**
     * Route: GET nhcx/api/case/(:segment)/fhir-bundles
     * Proxies: GET /api/v3/nhcx/case/{id}/fhir-bundles
     */
    public function fhirBundles(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('GET', '/api/v3/nhcx/case/' . $encodedId . '/fhir-bundles');
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/manual-decision
     * Proxies: POST /api/v3/nhcx/case/{id}/manual-decision
     */
    public function manualDecision(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $payload = $this->readRequestPayload();
        if (empty($payload['recorded_by'])) {
            $user = function_exists('auth') ? auth()->user() : null;
            $payload['recorded_by'] = trim((string) ($user->username ?? $user->email ?? 'HMIS Staff'));
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/manual-decision', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/predetermination
     * Proxies: POST /api/v3/nhcx/case/{id}/predetermination
     */
    public function predetermination(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/predetermination', $payload);
    }

    /**
     * UC-6: Fetch Insurance Plan from Payer over NHCX
     * Route: POST nhcx/api/case/(:segment)/plan/fetch
     */
    public function planFetch(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/plan/fetch', $this->readRequestPayload());
    }

    /**
     * UC-6: Get cached Insurance Plan details for a case
     * Route: GET nhcx/api/case/(:segment)/plan
     */
    public function planGet(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('GET', '/api/v3/nhcx/case/' . $encodedId . '/plan');
    }

    /**
     * UC-10: Search Claim on NHCX Exchange
     * Route: POST nhcx/api/case/(:segment)/claim/search
     */
    public function claimSearch(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $raw = $this->readRequestPayload();
        $allowed = ['claim_number', 'policy_number', 'product_number', 'from_date', 'to_date'];
        $clean   = [];
        foreach ($allowed as $k) {
            if (isset($raw[$k]) && trim((string) $raw[$k]) !== '') {
                $val = trim((string) $raw[$k]);
                if (in_array($k, ['from_date', 'to_date'], true) && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
                    return $this->jsonError(422, 'Invalid date format for ' . $k . '. Expected YYYY-MM-DD.');
                }
                $clean[$k] = substr($val, 0, 100);
            }
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/claim/search', $clean);
    }

    /**
     * UC-10: Poll live case state (including async search callbacks)
     * Route: GET nhcx/api/case/(:segment)/state
     */
    public function caseState(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('GET', '/api/v3/nhcx/case/' . $encodedId . '/state');
    }

    /**
     * UC-11: List Payment Notices for a case
     * Route: GET nhcx/api/case/(:segment)/payments
     */
    public function casePayments(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('GET', '/api/v3/nhcx/case/' . $encodedId . '/payments');
    }

    /**
     * UC-11: Acknowledge a Payment Notice on NHCX
     * Route: POST nhcx/api/case/(:segment)/payments/(:segment)/ack
     */
    public function paymentAck(string $id, string $paymentId): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId  = $this->encodeCaseId($id);
        $encodedPid = $this->encodeCaseId($paymentId);
        if ($encodedId === null || $encodedPid === null) {
            return $this->jsonError(400, 'Invalid case ID or payment ID.');
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/payments/' . $encodedPid . '/ack', $this->readRequestPayload());
    }

    /**
     * UC-11: Post Payment Notice to Gateway billing ledger
     * Route: POST nhcx/api/case/(:segment)/payments/(:segment)/post
     */
    public function paymentPost(string $id, string $paymentId): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId  = $this->encodeCaseId($id);
        $encodedPid = $this->encodeCaseId($paymentId);
        if ($encodedId === null || $encodedPid === null) {
            return $this->jsonError(400, 'Invalid case ID or payment ID.');
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/payments/' . $encodedPid . '/post', $this->readRequestPayload());
    }

    /**
     * UC-12: Task Action — Cancel Pre-Auth
     * Route: POST nhcx/api/case/(:segment)/preauth/cancel
     */
    public function preauthCancel(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/preauth/cancel', $this->readRequestPayload());
    }

    /**
     * UC-12: Task Action — Reprocess / Appeal Claim
     * Route: POST nhcx/api/case/(:segment)/claim/reprocess
     */
    public function claimReprocess(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/claim/reprocess', $this->readRequestPayload());
    }

    /**
     * UC-12: Task Action — Release Balance / Shortfall
     * Route: POST nhcx/api/case/(:segment)/claim/release
     */
    public function claimRelease(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/claim/release', $this->readRequestPayload());
    }

    /**
     * UC-13: Claim Status Check
     * Route: POST nhcx/api/case/(:segment)/claim/status
     */
    public function claimStatus(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/claim/status', $this->readRequestPayload());
    }

    /**
     * A18: Get current PMJAY biometric authentication status for a case & stage
     * Route: GET nhcx/api/case/(:segment)/biometric/status
     */
    public function biometricStatus(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }
        $stage = strtolower(trim((string) ($this->request->getGet('stage') ?? 'preauth')));
        $qs    = in_array($stage, ['preauth', 'discharge'], true) ? ('?stage=' . $stage) : '';

        return $this->proxyJsonRequest('GET', '/api/v3/nhcx/case/' . $encodedId . '/biometric/status' . $qs);
    }

    /**
     * A18: Initiate Fingerprint / Iris / Face biometric authentication
     * Route: POST nhcx/api/case/(:segment)/biometric/init
     */
    public function biometricInit(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/biometric/init', $this->readRequestPayload());
    }

    /**
     * A18: Poll Face Auth PID capture status (every 3s until complete === true)
     * Route: POST nhcx/api/case/(:segment)/biometric/capture
     */
    public function biometricCapture(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/biometric/capture', $this->readRequestPayload());
    }

    /**
     * A18: Verify biometric PID block / Face auth and obtain 30-min user token
     * Route: POST nhcx/api/case/(:segment)/biometric/verify
     */
    public function biometricVerify(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/biometric/verify', $this->readRequestPayload());
    }

    /**
     * A18: Refresh active biometric user token
     * Route: POST nhcx/api/case/(:segment)/biometric/refresh
     */
    public function biometricRefresh(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }
        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/biometric/refresh', $this->readRequestPayload());
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/kyc/search
     * Proxies: POST /api/v3/nhcx/case/{id}/kyc/search
     */
    public function kycSearch(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/kyc/search', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/kyc/otp/generate
     * Proxies: POST /api/v3/nhcx/case/{id}/kyc/otp/generate
     */
    public function kycOtpGenerate(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/kyc/otp/generate', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/kyc/otp/verify
     * Proxies: POST /api/v3/nhcx/case/{id}/kyc/otp/verify
     */
    public function kycOtpVerify(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/kyc/otp/verify', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/kyc/direct
     * Proxies: POST /api/v3/nhcx/case/{id}/kyc/direct
     *
     * Supports BOTH JSON and multipart/form-data (with optional uploaded consent_file).
     */
    public function kycDirect(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $contentType = strtolower($this->request->getHeaderLine('Content-Type'));
        $consentFile = $this->request->getFile('consent_file');
        $isMultipart = str_contains($contentType, 'multipart/form-data')
            || ($consentFile !== null && $consentFile->getError() !== UPLOAD_ERR_NO_FILE);

        if ($isMultipart) {
            $postFields = $this->flattenMultipartFields($this->stripCsrfFields((array) ($this->request->getPost() ?? [])));

            if ($consentFile !== null && $consentFile->getError() !== UPLOAD_ERR_NO_FILE) {
                if (! $consentFile->isValid() || $consentFile->hasMoved()) {
                    return $this->jsonError(422, 'Invalid consent_file upload: ' . $consentFile->getErrorString());
                }

                $postFields['consent_file'] = new \CURLFile(
                    $consentFile->getTempName(),
                    $consentFile->getClientMimeType() ?: 'application/octet-stream',
                    $consentFile->getClientName()
                );
            }

            return $this->proxyMultipartRequest('/api/v3/nhcx/case/' . $encodedId . '/kyc/direct', $postFields);
        }

        $payload = $this->readRequestPayload();

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/kyc/direct', $payload);
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/documents/upload
     * Proxies: POST /api/v3/nhcx/case/{id}/documents/upload
     *
     * Multipart/form-data: file, doc_code, doc_title, stage
     */
    public function uploadDocument(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $file = $this->request->getFile('file');
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return $this->jsonError(422, 'Document file is required.');
        }

        if (! $file->isValid() || $file->hasMoved()) {
            return $this->jsonError(422, 'Invalid document upload: ' . $file->getErrorString());
        }

        // WASA & PAYR-1008 Document File Size (<= 2 MB) & Server-Side Magic-Byte MIME Guard (PDF / JPG / PNG only)
        $maxBytes = 2097152; // 2 MB
        $fileSize = (int) $file->getSize();
        if ($fileSize <= 0 || $fileSize > $maxBytes) {
            return $this->jsonError(422, 'Document must be non-empty and <= 2 MB (PAYR-1008). Uploaded file size: ' . number_format($fileSize / 1048576, 2) . ' MB.');
        }

        $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
        $allowedExts  = ['pdf', 'jpg', 'jpeg', 'png'];
        $detectedMime = strtolower(trim((string) $file->getMimeType()));
        $clientExt    = strtolower(pathinfo((string) $file->getClientName(), PATHINFO_EXTENSION));
        if (! in_array($detectedMime, $allowedMimes, true) || ! in_array($clientExt, $allowedExts, true)) {
            return $this->jsonError(422, 'Unsupported file type. Only PDF, JPG, and PNG files (max 2 MB) are allowed.');
        }

        $postFields = $this->flattenMultipartFields($this->stripCsrfFields((array) ($this->request->getPost() ?? [])));
        $postFields['doc_code']  = (string) ($this->request->getPost('doc_code') ?? $postFields['doc_code'] ?? '');
        $postFields['doc_label'] = (string) ($this->request->getPost('doc_label') ?? $this->request->getPost('doc_title') ?? $postFields['doc_label'] ?? '');
        $postFields['doc_title'] = (string) ($this->request->getPost('doc_title') ?? $postFields['doc_label'] ?? '');
        $postFields['stage']     = (string) ($this->request->getPost('stage') ?? $postFields['stage'] ?? '');
        $postFields['file']      = new \CURLFile(
            $file->getTempName(),
            $file->getClientMimeType() ?: 'application/octet-stream',
            $file->getClientName()
        );

        return $this->proxyMultipartRequest('/api/v3/nhcx/case/' . $encodedId . '/documents/upload', $postFields);
    }

    /**
     * Route: GET nhcx/api/case/(:segment)/documents/(:segment)/view
     * Streams a case document (PDF, image, or FHIR R4 JSON) inline from ABDM Bridge.
     */
    public function viewDocument(string $id, string $docId): ResponseInterface
    {
        $denied = $this->authorizeAccess(false);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId    = $this->encodeCaseId($id);
        $encodedDocId = $this->encodeCaseId($docId);
        if ($encodedId === null || $encodedDocId === null) {
            return $this->jsonError(400, 'Invalid case ID or document ID.');
        }

        $cfg = $this->resolveBridgeConfig();
        if ($cfg['token'] === '') {
            return $this->jsonError(503, 'ABDM Bridge API token is not configured.');
        }

        $client = \Config\Services::curlrequest([
            'timeout' => 25,
            'verify'  => $cfg['ssl_verify'],
        ]);

        $paths = [
            '/api/v3/nhcx/case/' . $encodedId . '/documents/' . $encodedDocId . '/download',
            '/api/v3/nhcx/case/' . $encodedId . '/documents/' . $encodedDocId,
        ];

        $lastStatus = 404;
        $lastBody   = '';
        foreach ($paths as $path) {
            try {
                $res = $client->get($cfg['origin'] . $path, [
                    'headers'     => ['Authorization' => 'Bearer ' . $cfg['token']],
                    'http_errors' => false,
                ]);
                $status = $res->getStatusCode();
                $body   = (string) $res->getBody();
                if ($status >= 200 && $status < 300) {
                    $ct = trim((string) $res->getHeaderLine('Content-Type'));
                    if ($ct === '') {
                        $ct = 'application/octet-stream';
                    }
                    return $this->response
                        ->setStatusCode(200)
                        ->setHeader('Content-Type', $ct)
                        ->setHeader('Content-Disposition', 'inline')
                        ->setBody($body);
                }
                $lastStatus = $status;
                $lastBody   = $body;
                if (! in_array($status, [404, 405], true)) {
                    break;
                }
            } catch (\Throwable $e) {
                log_message('error', '[NhcxWorkspace::viewDocument] Bridge fetch failed: {msg}', ['msg' => $e->getMessage()]);
                return $this->jsonError(502, 'Unable to reach ABDM Bridge Gateway right now.');
            }
        }

        return $this->jsonError($lastStatus, 'Unable to load document from ABDM Bridge (HTTP ' . $lastStatus . ').');
    }

    /**
     * Route: DELETE nhcx/api/case/(:segment)/documents/(:segment)
     *        POST   nhcx/api/case/(:segment)/documents/(:segment)/delete
     * Proxies: DELETE /api/v3/nhcx/case/{id}/documents/{docId}
     */
    public function deleteDocument(string $id, string $docId): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId    = $this->encodeCaseId($id);
        $encodedDocId = $this->encodeCaseId($docId);
        if ($encodedId === null || $encodedDocId === null) {
            return $this->jsonError(400, 'Invalid case ID or document ID.');
        }

        $resp = $this->proxyJsonRequest('DELETE', '/api/v3/nhcx/case/' . $encodedId . '/documents/' . $encodedDocId);
        if (in_array($resp->getStatusCode(), [404, 405], true)) {
            $resp = $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/documents/' . $encodedDocId . '/delete', []);
        }

        return $resp;
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/share-fhir-record
     * Shares selected HMIS FHIR R4 / Clinical / Billing records to ABDM & NHCX:
     *   - discharge_summary -> Bridge POST /api/v3/nhcx/case/{id}/share-fhir-record (FHIR_DischargeSummary / MAND0006)
     *   - ipd_final_bill    -> Generates HMIS IPD Final Bill PDF & uploads to Bridge as FINAL_BILL (MAND0005)
     *   - lab_reports       -> Generates HMIS Lab Investigation Summary PDF & uploads as LAB_REPORT (MAND0015)
     *   - opd_consult       -> Generates HMIS OPD Clinical Summary PDF & uploads as CLINICAL_NOTES (MAND0003)
     */
    public function shareFhirRecord(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $payload = $this->readRequestPayload();
        $rawTypes = $payload['record_types'] ?? null;
        if (! is_array($rawTypes) || $rawTypes === []) {
            $recordTypes = ['discharge_summary'];
        } else {
            $recordTypes = array_values(array_unique(array_map(static fn($v) => strtolower(trim((string) $v)), $rawTypes)));
        }

        $stage = strtolower(trim((string) ($payload['stage'] ?? $payload['mode'] ?? 'claim')));
        if ($stage === '') {
            $stage = 'claim';
        }

        $sharedRecords = [];
        $errors        = [];

        // Resolve HMIS IPD + Patient context upfront
        $snapResp    = $this->proxyJsonRequest('GET', '/api/v3/nhcx/case/' . $encodedId . '/snapshot');
        $snapDecoded = $snapResp->getStatusCode() === 200 ? (json_decode((string) $snapResp->getBody(), true) ?: []) : [];
        if (is_array($snapDecoded) && $snapDecoded !== []) {
            $snapDecoded = $this->enrichSnapshotWithHmisPatient($snapDecoded);
            $snapDecoded = $this->attachHmisOrgCaseToSnapshot($snapDecoded, $id);
            $snapDecoded = $this->attachHmisIpdToSnapshot($snapDecoded, $id);
        }
        $snap = is_array($snapDecoded['snapshot'] ?? null)
            ? $snapDecoded['snapshot']
            : (is_array($snapDecoded['data'] ?? null) ? $snapDecoded['data'] : $snapDecoded);
        $hmisIpd = is_array($snap['hmis_ipd'] ?? null) ? $snap['hmis_ipd'] : [];
        $hmisPat = is_array($snap['hmis_patient'] ?? null) ? $snap['hmis_patient'] : [];

        // 1. Complete HMIS FHIR R4 Discharge Summary (MAND0006) — only after Final Discharge in IPD Billing
        if (in_array('discharge_summary', $recordTypes, true)) {
            $res = $this->shareCompleteHmisDischargeFhir($encodedId, $hmisIpd, $hmisPat, $stage, $payload);
            if ($res['ok']) {
                $sharedRecords[] = [
                    'type'    => 'discharge_summary',
                    'label'   => 'FHIR R4 Discharge Summary (MAND0006)',
                    'message' => $res['message'],
                ];
            } else {
                $errors[] = 'Discharge Summary (FHIR): ' . $res['message'];
            }
        }

        // 2. Official HMIS Discharge Summary PDF (MAND0006) — only after Final Discharge in IPD Billing
        if (in_array('discharge_summary_pdf', $recordTypes, true)) {
            $res = $this->shareOfficialHmisDischargePdf($encodedId, $hmisIpd, $hmisPat, $stage);
            if ($res['ok']) {
                $sharedRecords[] = [
                    'type'    => 'discharge_summary_pdf',
                    'label'   => 'Official Discharge Summary PDF (MAND0006)',
                    'message' => $res['message'],
                ];
            } else {
                $errors[] = 'Discharge Summary (PDF): ' . $res['message'];
            }
        }

        // 3. Official HMIS IPD Final Bill Print Template PDF (MAND0005)
        if (in_array('ipd_final_bill', $recordTypes, true)) {
            $res = $this->generateAndUploadIpdBillPdf($encodedId, $hmisIpd, $hmisPat, $stage);
            if ($res['ok']) {
                $sharedRecords[] = [
                    'type'    => 'ipd_final_bill',
                    'label'   => 'Official IPD Final Bill PDF (MAND0005)',
                    'message' => $res['message'],
                ];
            } else {
                $errors[] = 'IPD Final Bill (PDF): ' . $res['message'];
            }
        }

        // 4. Complete HMIS FHIR R4 IPD Final Bill / Invoice JSON (MAND0005)
        if (in_array('ipd_final_bill_fhir', $recordTypes, true)) {
            $res = $this->shareCompleteHmisIpdBillFhir($encodedId, $hmisIpd, $hmisPat, $stage, $payload);
            if ($res['ok']) {
                $sharedRecords[] = [
                    'type'    => 'ipd_final_bill_fhir',
                    'label'   => 'FHIR R4 IPD Final Bill / Invoice (MAND0005)',
                    'message' => $res['message'],
                ];
            } else {
                $errors[] = 'IPD Final Bill (FHIR): ' . $res['message'];
            }
        }

        // 5. Lab Reports Summary (MAND0015)
        if (in_array('lab_reports', $recordTypes, true)) {
            $res = $this->generateAndUploadLabSummaryPdf($encodedId, $hmisIpd, $hmisPat, $stage);
            if ($res['ok']) {
                $sharedRecords[] = [
                    'type'    => 'lab_reports',
                    'label'   => 'HMIS Lab / Pathology Summary (MAND0015)',
                    'message' => $res['message'],
                ];
            } else {
                $errors[] = 'Lab Reports: ' . $res['message'];
            }
        }

        // 6. OPD Clinical Consultation Summary (MAND0003)
        if (in_array('opd_consult', $recordTypes, true)) {
            $res = $this->generateAndUploadOpdSummaryPdf($encodedId, $hmisPat, $stage);
            if ($res['ok']) {
                $sharedRecords[] = [
                    'type'    => 'opd_consult',
                    'label'   => 'OPD Clinical Consultation Summary (MAND0003)',
                    'message' => $res['message'],
                ];
            } else {
                $errors[] = 'OPD Consult: ' . $res['message'];
            }
        }

        // Fetch updated documents list from Bridge snapshot
        $documents = [];
        try {
            $freshSnap = $this->proxyJsonRequest('GET', '/api/v3/nhcx/case/' . $encodedId . '/snapshot');
            if ($freshSnap->getStatusCode() === 200) {
                $freshBody = json_decode((string) $freshSnap->getBody(), true);
                $fData     = is_array($freshBody['snapshot'] ?? null) ? $freshBody['snapshot'] : (is_array($freshBody['data'] ?? null) ? $freshBody['data'] : $freshBody);
                if (is_array($fData['documents'] ?? null)) {
                    $documents = $fData['documents'];
                }
            }
        } catch (\Throwable $e) {
            // Non-fatal
        }

        if ($sharedRecords === [] && $errors !== []) {
            return $this->jsonError(422, implode(' | ', $errors));
        }

        $labels = array_map(static fn($r) => (string) ($r['label'] ?? ''), $sharedRecords);
        $summaryMsg = 'Shared ' . count($sharedRecords) . ' HMIS record(s): ' . implode(', ', $labels) . '.';
        if ($errors !== []) {
            $summaryMsg .= ' Skipped/Issues: ' . implode(' | ', $errors);
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader(csrf_header(), csrf_hash())
            ->setJSON([
                'status'         => 'success',
                'message'        => $summaryMsg,
                'shared_records' => $sharedRecords,
                'errors'         => $errors,
                'documents'      => $documents,
                'csrf_hash'      => csrf_hash(),
            ]);
    }

    /**
     * Builds the complete HMIS NRCeS FHIR R4 Discharge Summary bundle (only after Final Discharge)
     * and uploads it to Bridge NHCX documents (falling back to Bridge /share-fhir-record if needed).
     *
     * @param array<string, mixed> $hmisIpd
     * @param array<string, mixed> $hmisPat
     * @param array<string, mixed> $origPayload
     * @return array{ok: bool, message: string}
     */
    private function shareCompleteHmisDischargeFhir(string $encodedCaseId, array $hmisIpd, array $hmisPat, string $stage, array $origPayload): array
    {
        $ipdId = (int) ($hmisIpd['ipd_id'] ?? 0);
        if ($ipdId <= 0) {
            return ['ok' => false, 'message' => 'No linked HMIS IPD admission found for this case.'];
        }
        if ((int) ($hmisIpd['ipd_status'] ?? 0) !== 1) {
            return ['ok' => false, 'message' => 'Final Discharge is not completed in IPD Billing yet. Complete final discharge first to generate the complete FHIR R4 Discharge Summary.'];
        }

        $patId   = (int) ($hmisPat['id'] ?? 0);
        $abhaNo  = trim((string) ($hmisPat['abha_number'] ?? ''));
        $ipdCode = trim((string) ($hmisIpd['ipd_code'] ?? ('IPD-' . $ipdId)));

        try {
            $abdm = new \App\Controllers\AbdmGateway();
            $abdm->initController($this->request, $this->response, $this->logger);
            $dsPayload = $abdm->buildCompleteIpdDischargePayload($ipdId, $patId, $abhaNo);
            $bundle    = is_array($dsPayload['bundle'] ?? null) ? $dsPayload['bundle'] : null;

            if ($bundle !== null && ($bundle['resourceType'] ?? '') === 'Bundle') {
                $jsonStr = (string) json_encode($bundle, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                $upRes   = $this->uploadRawBinaryToBridge(
                    $encodedCaseId,
                    $jsonStr,
                    'FHIR_DischargeSummary_' . preg_replace('/[^A-Za-z0-9_-]/', '', $ipdCode) . '.json',
                    'application/json',
                    'MAND0006',
                    'FHIR R4 Discharge Summary - ' . $ipdCode,
                    $stage
                );
                if ($upRes['ok']) {
                    return ['ok' => true, 'message' => 'Complete HMIS FHIR R4 Discharge Summary attached (' . $ipdCode . ').'];
                }

                // Fallback: pass complete bundle to Bridge /share-fhir-record
                $fwd = $origPayload;
                $fwd['record_types'] = ['discharge_summary'];
                $fwd['fhir_bundle']  = $bundle;
                $dsResp = $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedCaseId . '/share-fhir-record', $fwd);
                $dsBody = json_decode((string) $dsResp->getBody(), true);
                if ($dsResp->getStatusCode() >= 200 && $dsResp->getStatusCode() < 300 && (! is_array($dsBody) || ($dsBody['status'] ?? '') !== 'error')) {
                    return ['ok' => true, 'message' => is_array($dsBody) ? (string) ($dsBody['message'] ?? 'Shared via ABDM Bridge') : 'Shared'];
                }
                return ['ok' => false, 'message' => $upRes['message']];
            }
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::shareCompleteHmisDischargeFhir] {msg}', ['msg' => $e->getMessage()]);
        }

        // Last-resort fallback to Bridge endpoint
        $fwd = $origPayload;
        $fwd['record_types'] = ['discharge_summary'];
        $dsResp = $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedCaseId . '/share-fhir-record', $fwd);
        $dsBody = json_decode((string) $dsResp->getBody(), true);
        if ($dsResp->getStatusCode() >= 200 && $dsResp->getStatusCode() < 300 && (! is_array($dsBody) || ($dsBody['status'] ?? '') !== 'error')) {
            return ['ok' => true, 'message' => is_array($dsBody) ? (string) ($dsBody['message'] ?? 'Shared') : 'Shared'];
        }
        return ['ok' => false, 'message' => is_array($dsBody) ? (string) ($dsBody['message'] ?? ('HTTP ' . $dsResp->getStatusCode())) : ('HTTP ' . $dsResp->getStatusCode())];
    }

    /**
     * Attaches the official printed HMIS Discharge Summary PDF (only after Final Discharge).
     *
     * @param array<string, mixed> $hmisIpd
     * @param array<string, mixed> $hmisPat
     * @return array{ok: bool, message: string}
     */
    private function shareOfficialHmisDischargePdf(string $encodedCaseId, array $hmisIpd, array $hmisPat, string $stage): array
    {
        $ipdId = (int) ($hmisIpd['ipd_id'] ?? 0);
        if ($ipdId <= 0) {
            return ['ok' => false, 'message' => 'No linked HMIS IPD admission found for this case.'];
        }
        if ((int) ($hmisIpd['ipd_status'] ?? 0) !== 1) {
            return ['ok' => false, 'message' => 'Final Discharge is not completed in IPD Billing yet.'];
        }

        $patId   = (int) ($hmisPat['id'] ?? 0);
        $abhaNo  = trim((string) ($hmisPat['abha_number'] ?? ''));
        $ipdCode = trim((string) ($hmisIpd['ipd_code'] ?? ('IPD-' . $ipdId)));

        try {
            $abdm = new \App\Controllers\AbdmGateway();
            $abdm->initController($this->request, $this->response, $this->logger);
            $dsPayload = $abdm->buildCompleteIpdDischargePayload($ipdId, $patId, $abhaNo);
            $attPath   = trim((string) ($dsPayload['attachment_path'] ?? ''));
            if ($attPath !== '' && is_file($attPath) && filesize($attPath) > 0) {
                $pdfBinary = (string) file_get_contents($attPath);
                if (str_starts_with($pdfBinary, '%PDF-')) {
                    return $this->uploadRawBinaryToBridge(
                        $encodedCaseId,
                        $pdfBinary,
                        'Discharge_Summary_' . preg_replace('/[^A-Za-z0-9_-]/', '', $ipdCode) . '.pdf',
                        'application/pdf',
                        'MAND0006',
                        'Discharge Summary - ' . $ipdCode,
                        $stage
                    );
                }
            }
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        return ['ok' => false, 'message' => 'Official Discharge Summary PDF has not been generated yet. Open IPD Discharge Summary and save/print once.'];
    }

    /**
     * Builds the complete HMIS NRCeS FHIR R4 IPD Final Bill / Invoice JSON bundle
     * and uploads it to Bridge NHCX documents.
     *
     * @param array<string, mixed> $hmisIpd
     * @param array<string, mixed> $hmisPat
     * @param array<string, mixed> $origPayload
     * @return array{ok: bool, message: string}
     */
    private function shareCompleteHmisIpdBillFhir(string $encodedCaseId, array $hmisIpd, array $hmisPat, string $stage, array $origPayload): array
    {
        $ipdId = (int) ($hmisIpd['ipd_id'] ?? 0);
        if ($ipdId <= 0) {
            return ['ok' => false, 'message' => 'No linked HMIS IPD admission found for this case.'];
        }

        $patId   = (int) ($hmisPat['id'] ?? 0);
        $abhaNo  = trim((string) ($hmisPat['abha_number'] ?? ''));
        $ipdCode = trim((string) ($hmisIpd['ipd_code'] ?? ('IPD-' . $ipdId)));

        try {
            $abdm = new \App\Controllers\AbdmGateway();
            $abdm->initController($this->request, $this->response, $this->logger);
            $invPayload = $abdm->buildInvoiceSourceRecordPayload('ipd_invoice', $ipdId, $patId, $abhaNo);
            $bundle     = is_array($invPayload['bundle'] ?? null)
                ? $invPayload['bundle']
                : (is_array($invPayload['fhir_bundle'] ?? null) ? $invPayload['fhir_bundle'] : null);

            if ($bundle !== null && ($bundle['resourceType'] ?? '') === 'Bundle') {
                $jsonStr = (string) json_encode($bundle, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                return $this->uploadRawBinaryToBridge(
                    $encodedCaseId,
                    $jsonStr,
                    'FHIR_IPD_Final_Bill_' . preg_replace('/[^A-Za-z0-9_-]/', '', $ipdCode) . '.json',
                    'application/json',
                    'MAND0005',
                    'FHIR R4 IPD Final Bill - ' . $ipdCode,
                    $stage
                );
            }
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        return ['ok' => false, 'message' => 'Unable to build FHIR R4 IPD Invoice bundle for ' . $ipdCode . '.'];
    }

    /**
     * Generates the official HMIS IPD Final Bill PDF (using the exact hospital IPD Bill print template)
     * and uploads it to Bridge NHCX documents as MAND0005.
     *
     * @param array<string, mixed> $hmisIpd
     * @param array<string, mixed> $hmisPat
     * @return array{ok: bool, message: string}
     */
    private function generateAndUploadIpdBillPdf(string $encodedCaseId, array $hmisIpd, array $hmisPat, string $stage): array
    {
        $ipdId = (int) ($hmisIpd['ipd_id'] ?? 0);
        if ($ipdId <= 0 || ! $this->db || ! $this->db->tableExists('ipd_master')) {
            return ['ok' => false, 'message' => 'No linked HMIS IPD admission found for this case.'];
        }

        $ipdCode = trim((string) ($hmisIpd['ipd_code'] ?? ('IPD-' . $ipdId)));
        $fileName = 'IPD_Final_Bill_' . preg_replace('/[^A-Za-z0-9_-]/', '', $ipdCode) . '.pdf';

        // Primary: Use official HMIS IPD Bill Print Template (Billing\Ipd::generateIpdBillPdfBinary)
        try {
            $ipdCtrl = new \App\Controllers\Billing\Ipd();
            $ipdCtrl->initController($this->request, $this->response, $this->logger);
            $pdfBinary = $ipdCtrl->generateIpdBillPdfBinary($ipdId, 1, true);
            if (is_string($pdfBinary) && str_starts_with($pdfBinary, '%PDF-')) {
                return $this->uploadRawBinaryToBridge(
                    $encodedCaseId,
                    $pdfBinary,
                    $fileName,
                    'application/pdf',
                    'MAND0005',
                    'IPD Final Bill - ' . $ipdCode,
                    $stage
                );
            }
        } catch (\Throwable $e) {
            log_message('warning', '[NhcxWorkspace::generateAndUploadIpdBillPdf] Template render fallback: {msg}', ['msg' => $e->getMessage()]);
        }

        $ipdRow = $this->db->table('ipd_master')->where('id', $ipdId)->get(1)->getRowArray();
        if (! is_array($ipdRow)) {
            return ['ok' => false, 'message' => 'Linked IPD record not found in HMIS.'];
        }

        $ipdCode   = trim((string) ($ipdRow['ipd_code'] ?? ('IPD-' . $ipdId)));
        $patName   = trim((string) ($hmisPat['name'] ?? 'Patient'));
        $patUhid   = trim((string) ($hmisPat['uhid'] ?? ''));
        $hospName  = function_exists('hospital_setting_value') ? trim((string) hospital_setting_value('H_Name', 'Hospital')) : 'Hospital';
        $hospAddr  = function_exists('hospital_setting_value') ? trim((string) hospital_setting_value('H_address_1', '')) : '';

        $packages = [];
        if ($this->db->tableExists('ipd_package')) {
            $packages = $this->db->table('ipd_package')->where('ipd_id', $ipdId)->get()->getResultArray() ?: [];
        }
        $items = [];
        if ($this->db->tableExists('ipd_invoice_item')) {
            $items = $this->db->table('ipd_invoice_item')->where('ipd_id', $ipdId)->get()->getResultArray() ?: [];
        }

        $rowsHtml = '';
        $sr = 1;
        foreach ($packages as $pkg) {
            $pName = trim((string) ($pkg['package_name'] ?? 'IPD Package'));
            $pAmt  = (float) ($pkg['package_Amount'] ?? $pkg['package_amount'] ?? 0);
            $rowsHtml .= '<tr><td>' . ($sr++) . '</td><td>Package</td><td>' . esc($pName) . '</td><td style="text-align:center;">1</td><td style="text-align:right;">' . number_format($pAmt, 2) . '</td></tr>';
        }
        foreach ($items as $it) {
            $iName = trim((string) ($it['item_name'] ?? $it['comment'] ?? 'IPD Charge'));
            $iQty  = (float) ($it['item_qty'] ?? 1);
            $iAmt  = (float) ($it['item_amount'] ?? 0);
            $rowsHtml .= '<tr><td>' . ($sr++) . '</td><td>Charge</td><td>' . esc($iName) . '</td><td style="text-align:center;">' . rtrim(rtrim(number_format($iQty, 2), '0'), '.') . '</td><td style="text-align:right;">' . number_format($iAmt, 2) . '</td></tr>';
        }
        if ($rowsHtml === '') {
            $netFallback = (float) ($ipdRow['net_amount'] ?? $ipdRow['gross_amount'] ?? $ipdRow['charge_amount'] ?? 0);
            $rowsHtml = '<tr><td>1</td><td>IPD Bill</td><td>Consolidated IPD Treatment Charges (' . esc($ipdCode) . ')</td><td style="text-align:center;">1</td><td style="text-align:right;">' . number_format($netFallback, 2) . '</td></tr>';
        }

        $grossAmt = (float) ($ipdRow['gross_amount'] ?? $ipdRow['charge_amount'] ?? 0);
        $discAmt  = (float) ($ipdRow['Discount'] ?? 0) + (float) ($ipdRow['Discount2'] ?? 0) + (float) ($ipdRow['Discount3'] ?? 0);
        $netAmt   = (float) ($ipdRow['net_amount'] ?? max(0, $grossAmt - $discAmt));
        $paidAmt  = (float) ($ipdRow['total_paid_amount'] ?? 0);
        $balAmt   = (float) ($ipdRow['balance_amount'] ?? max(0, $netAmt - $paidAmt));

        $html = '<style>body{font-family:sans-serif;font-size:11px;color:#1e293b;}h2{margin:0 0 2px;font-size:15px;}table{width:100%;border-collapse:collapse;margin-top:8px;}th,td{border:1px solid #cbd5e1;padding:5px 6px;}th{background:#f1f5f9;text-align:left;}</style>'
            . '<div style="border-bottom:2px solid #0f172a;padding-bottom:6px;margin-bottom:8px;">'
            . '<h2>' . esc($hospName) . '</h2>'
            . ($hospAddr !== '' ? '<div style="font-size:10px;color:#475569;">' . esc($hospAddr) . '</div>' : '')
            . '<div style="font-size:12px;font-weight:bold;margin-top:4px;">IPD FINAL BILL / INVOICE</div>'
            . '</div>'
            . '<table><tr><td><b>Bill / IPD No:</b> ' . esc($ipdCode) . '</td><td><b>Patient:</b> ' . esc($patName) . '</td><td><b>UHID:</b> ' . esc($patUhid) . '</td></tr>'
            . '<tr><td><b>Admission Date:</b> ' . esc((string) ($hmisIpd['admission_date'] ?? '')) . '</td><td><b>Discharge Date:</b> ' . esc((string) ($hmisIpd['discharge_date'] ?? '')) . '</td><td><b>Room / Ward:</b> ' . esc((string) ($hmisIpd['room_type'] ?: ($hmisIpd['ward_name'] ?? 'General Ward'))) . '</td></tr></table>'
            . '<table><thead><tr><th style="width:6%;">#</th><th style="width:14%;">Type</th><th>Particulars</th><th style="width:10%;text-align:center;">Qty</th><th style="width:18%;text-align:right;">Amount (INR)</th></tr></thead><tbody>'
            . $rowsHtml
            . '</tbody></table>'
            . '<table style="width:55%;margin-left:auto;margin-top:10px;">'
            . '<tr><td><b>Gross Amount</b></td><td style="text-align:right;">INR ' . number_format($grossAmt, 2) . '</td></tr>'
            . ($discAmt > 0 ? '<tr><td><b>Discount</b></td><td style="text-align:right;">- INR ' . number_format($discAmt, 2) . '</td></tr>' : '')
            . '<tr style="background:#f8fafc;"><td><b>Net Payable / Claimed</b></td><td style="text-align:right;"><b>INR ' . number_format($netAmt, 2) . '</b></td></tr>'
            . '<tr><td><b>Paid</b></td><td style="text-align:right;">INR ' . number_format($paidAmt, 2) . '</td></tr>'
            . '<tr><td><b>Balance</b></td><td style="text-align:right;"><b>INR ' . number_format($balAmt, 2) . '</b></td></tr>'
            . '</table>';

        return $this->renderHtmlPdfAndUploadToBridge(
            $encodedCaseId,
            $html,
            'IPD_Final_Bill_' . preg_replace('/[^A-Za-z0-9_-]/', '', $ipdCode) . '.pdf',
            'FINAL_BILL',
            'IPD Final Bill - ' . $ipdCode,
            $stage
        );
    }

    /**
     * Generates a compact HMIS Lab Investigation Summary PDF and uploads it to Bridge.
     *
     * @param array<string, mixed> $hmisIpd
     * @param array<string, mixed> $hmisPat
     * @return array{ok: bool, message: string}
     */
    private function generateAndUploadLabSummaryPdf(string $encodedCaseId, array $hmisIpd, array $hmisPat, string $stage): array
    {
        $patId = (int) ($hmisPat['id'] ?? 0);
        if ($patId <= 0 || ! $this->db || ! $this->db->tableExists('lab_request')) {
            return ['ok' => false, 'message' => 'No HMIS lab requests available for this patient.'];
        }

        $rows = $this->db->table('lab_request')
            ->where('patient_id', $patId)
            ->orderBy('id', 'DESC')
            ->limit(20)
            ->get()
            ->getResultArray() ?: [];

        if ($rows === []) {
            return ['ok' => false, 'message' => 'No lab investigation records found for this patient.'];
        }

        $patName  = trim((string) ($hmisPat['name'] ?? 'Patient'));
        $patUhid  = trim((string) ($hmisPat['uhid'] ?? ''));
        $hospName = function_exists('hospital_setting_value') ? trim((string) hospital_setting_value('H_Name', 'Hospital')) : 'Hospital';
        $trs = '';
        $sr = 1;
        foreach ($rows as $r) {
            $dt   = trim((string) ($r['Request_Date'] ?? $r['request_date'] ?? $r['created_at'] ?? ''));
            $name = trim((string) ($r['lab_test_name'] ?? $r['test_name'] ?? $r['group_name'] ?? 'Lab Investigation'));
            $res  = trim((string) ($r['lab_test_value'] ?? $r['result_value'] ?? $r['report_status'] ?? 'Completed'));
            $trs .= '<tr><td>' . ($sr++) . '</td><td>' . esc($dt) . '</td><td>' . esc($name) . '</td><td>' . esc($res) . '</td></tr>';
        }

        $html = '<style>body{font-family:sans-serif;font-size:11px;color:#1e293b;}table{width:100%;border-collapse:collapse;margin-top:8px;}th,td{border:1px solid #cbd5e1;padding:5px 6px;}th{background:#f1f5f9;text-align:left;}</style>'
            . '<h3>' . esc($hospName) . ' — Lab / Pathology Investigations Summary</h3>'
            . '<div><b>Patient:</b> ' . esc($patName) . ' &nbsp;|&nbsp; <b>UHID:</b> ' . esc($patUhid) . '</div>'
            . '<table><thead><tr><th>#</th><th>Date</th><th>Investigation</th><th>Result / Status</th></tr></thead><tbody>' . $trs . '</tbody></table>';

        return $this->renderHtmlPdfAndUploadToBridge(
            $encodedCaseId,
            $html,
            'Lab_Summary_' . ($patUhid ?: $patId) . '.pdf',
            'LAB_REPORT',
            'HMIS Lab Investigations Summary',
            $stage
        );
    }

    /**
     * Generates a compact HMIS OPD Clinical Consultation Summary PDF and uploads it to Bridge.
     *
     * @param array<string, mixed> $hmisPat
     * @return array{ok: bool, message: string}
     */
    private function generateAndUploadOpdSummaryPdf(string $encodedCaseId, array $hmisPat, string $stage): array
    {
        $patId = (int) ($hmisPat['id'] ?? 0);
        if ($patId <= 0 || ! $this->db || ! $this->db->tableExists('opd_master')) {
            return ['ok' => false, 'message' => 'No HMIS OPD records available for this patient.'];
        }

        $rows = $this->db->table('opd_master')
            ->where('p_id', $patId)
            ->orderBy('opd_id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray() ?: [];

        if ($rows === []) {
            return ['ok' => false, 'message' => 'No OPD consultation records found for this patient.'];
        }

        $patName  = trim((string) ($hmisPat['name'] ?? 'Patient'));
        $patUhid  = trim((string) ($hmisPat['uhid'] ?? ''));
        $hospName = function_exists('hospital_setting_value') ? trim((string) hospital_setting_value('H_Name', 'Hospital')) : 'Hospital';
        $trs = '';
        $sr = 1;
        foreach ($rows as $r) {
            $dt  = trim((string) ($r['apointment_date'] ?? $r['opd_date'] ?? ''));
            $doc = trim((string) ($r['doc_name'] ?? ''));
            $c   = trim((string) ($r['opd_code'] ?? ('OPD-' . ($r['opd_id'] ?? ''))));
            $trs .= '<tr><td>' . ($sr++) . '</td><td>' . esc($c) . '</td><td>' . esc($dt) . '</td><td>' . esc($doc) . '</td></tr>';
        }

        $html = '<style>body{font-family:sans-serif;font-size:11px;color:#1e293b;}table{width:100%;border-collapse:collapse;margin-top:8px;}th,td{border:1px solid #cbd5e1;padding:5px 6px;}th{background:#f1f5f9;text-align:left;}</style>'
            . '<h3>' . esc($hospName) . ' — OPD Clinical Consultation Summary</h3>'
            . '<div><b>Patient:</b> ' . esc($patName) . ' &nbsp;|&nbsp; <b>UHID:</b> ' . esc($patUhid) . '</div>'
            . '<table><thead><tr><th>#</th><th>OPD No</th><th>Date</th><th>Doctor</th></tr></thead><tbody>' . $trs . '</tbody></table>';

        return $this->renderHtmlPdfAndUploadToBridge(
            $encodedCaseId,
            $html,
            'OPD_Consult_Summary_' . ($patUhid ?: $patId) . '.pdf',
            'CLINICAL_NOTES',
            'HMIS OPD Consultation Summary',
            $stage
        );
    }

    /**
     * Uploads raw binary/JSON content to Bridge NHCX documents as a multipart file.
     *
     * @return array{ok: bool, message: string}
     */
    private function uploadRawBinaryToBridge(
        string $encodedCaseId,
        string $binaryContent,
        string $filename,
        string $mimeType,
        string $docCode,
        string $docLabel,
        string $stage
    ): array {
        $ext     = strtolower(pathinfo($filename, PATHINFO_EXTENSION)) ?: 'bin';
        $tmpPath = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'nhcx_' . uniqid('', true) . '.' . $ext;
        try {
            file_put_contents($tmpPath, $binaryContent);
            if (! is_file($tmpPath) || filesize($tmpPath) <= 0) {
                return ['ok' => false, 'message' => 'Failed to write temporary document file.'];
            }
            $postFields = [
                'doc_code'  => $docCode,
                'doc_label' => $docLabel,
                'doc_title' => $docLabel,
                'stage'     => $stage,
                'file'      => new \CURLFile($tmpPath, $mimeType, $filename),
            ];
            $resp = $this->proxyMultipartRequest('/api/v3/nhcx/case/' . $encodedCaseId . '/documents/upload', $postFields);
            $body = json_decode((string) $resp->getBody(), true);
            if ($resp->getStatusCode() >= 200 && $resp->getStatusCode() < 300 && (! is_array($body) || ($body['status'] ?? '') !== 'error')) {
                return ['ok' => true, 'message' => $docLabel . ' attached.'];
            }
            return ['ok' => false, 'message' => is_array($body) ? (string) ($body['message'] ?? ('HTTP ' . $resp->getStatusCode())) : ('HTTP ' . $resp->getStatusCode())];
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::documentUpload] {msg}', ['msg' => $e->getMessage()]);
            return ['ok' => false, 'message' => 'Unable to process or upload document right now.'];
        } finally {
            if (is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        }
    }

    /**
     * Renders HTML to a temporary PDF via mPDF and uploads it to Bridge NHCX documents.
     *
     * @return array{ok: bool, message: string}
     */
    private function renderHtmlPdfAndUploadToBridge(
        string $encodedCaseId,
        string $html,
        string $filename,
        string $docCode,
        string $docLabel,
        string $stage
    ): array {
        $tmpPath = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'nhcx_' . uniqid('', true) . '.pdf';
        try {
            $mpdf = new \Mpdf\Mpdf([
                'tempDir'       => WRITEPATH . 'cache',
                'format'        => 'A4',
                'margin_top'    => 10,
                'margin_bottom' => 10,
                'margin_left'   => 10,
                'margin_right'  => 10,
            ]);
            $mpdf->WriteHTML($html);
            $mpdf->Output($tmpPath, \Mpdf\Output\Destination::FILE);

            if (! is_file($tmpPath) || filesize($tmpPath) <= 0) {
                return ['ok' => false, 'message' => 'Failed to render PDF document.'];
            }

            $postFields = [
                'doc_code'  => $docCode,
                'doc_label' => $docLabel,
                'doc_title' => $docLabel,
                'stage'     => $stage,
                'file'      => new \CURLFile($tmpPath, 'application/pdf', $filename),
            ];

            $resp = $this->proxyMultipartRequest('/api/v3/nhcx/case/' . $encodedCaseId . '/documents/upload', $postFields);
            $body = json_decode((string) $resp->getBody(), true);
            if ($resp->getStatusCode() >= 200 && $resp->getStatusCode() < 300 && (! is_array($body) || ($body['status'] ?? '') !== 'error')) {
                return ['ok' => true, 'message' => $docLabel . ' attached.'];
            }
            return ['ok' => false, 'message' => is_array($body) ? (string) ($body['message'] ?? ('HTTP ' . $resp->getStatusCode())) : ('HTTP ' . $resp->getStatusCode())];
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::documentUpload] {msg}', ['msg' => $e->getMessage()]);
            return ['ok' => false, 'message' => 'Unable to process or upload document right now.'];
        } finally {
            if (is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        }
    }

    /**
     * Route: POST nhcx/api/case/(:segment)/wizard/save
     * Proxies: POST /api/v3/nhcx/case/{id}/wizard/save
     *
     * Server-side guardrail: if mode is 'preauth' or 'enhancement', strip
     * 'discharge_date' and 'treatment_stage_at_discharge' from the forwarded JSON payload.
     */
    public function wizardSave(string $id): ResponseInterface
    {
        $denied = $this->authorizeAccess(true);
        if ($denied !== null) {
            return $denied;
        }

        $encodedId = $this->encodeCaseId($id);
        if ($encodedId === null) {
            return $this->jsonError(400, 'Invalid case ID.');
        }

        $payload = $this->readRequestPayload();
        $mode    = strtolower(trim((string) ($payload['mode'] ?? '')));
        $action  = strtolower(trim((string) ($payload['action'] ?? 'draft')));

        if (in_array($mode, ['preauth', 'enhancement'], true)) {
            unset($payload['discharge_date'], $payload['treatment_stage_at_discharge']);
        }

        // Auto-resolve & link HMIS IPD Admission Number on Bridge before saving/submitting Final Claim
        $ipdAdmNo = trim((string) ($payload['ipd_admission_number'] ?? $payload['ipd_no'] ?? ''));
        if ($ipdAdmNo === '' && $mode === 'claim' && $this->db && $this->db->tableExists('ipd_master')) {
            $uhid = trim((string) ($payload['hmis_patient_uhid'] ?? ''));
            if ($uhid !== '' && $this->db->tableExists('patient_master')) {
                $pat = $this->db->table('patient_master')->select('id')->where('p_code', $uhid)->get(1)->getRowArray();
                if (is_array($pat) && ! empty($pat['id'])) {
                    $ipdRow = $this->db->table('ipd_master')
                        ->select('ipd_code, register_date')
                        ->where('p_id', (int) $pat['id'])
                        ->orderBy('id', 'DESC')
                        ->get(1)
                        ->getRowArray();
                    if (is_array($ipdRow) && ! empty($ipdRow['ipd_code'])) {
                        $ipdAdmNo = trim((string) $ipdRow['ipd_code']);
                    }
                }
            }
        }
        if ($ipdAdmNo !== '') {
            $payload['ipd_admission_number'] = $ipdAdmNo;
            $linkPayload = [
                'ipd_admission_number' => $ipdAdmNo,
                'encounter_id'         => $ipdAdmNo,
                'admission_date'       => trim((string) ($payload['admission_date'] ?? '')),
                'hmis_patient_uhid'    => trim((string) ($payload['hmis_patient_uhid'] ?? '')),
            ];
            $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/link-admission', $linkPayload);
        }

        if ($action === 'submit') {
            $missing = $this->validateWizardSubmitPayload($payload, $mode);
            if ($missing !== []) {
                return $this->jsonValidationError('Please complete all mandatory NHCX fields before submitting.', $missing);
            }
        }

        return $this->proxyJsonRequest('POST', '/api/v3/nhcx/case/' . $encodedId . '/wizard/save', $payload);
    }

    private function normalizeFhirGender(string $raw): string
    {
        $g = strtolower(trim($raw));
        if (in_array($g, ['m', 'male', '1'], true)) {
            return 'male';
        }
        if (in_array($g, ['f', 'female', '2'], true)) {
            return 'female';
        }
        if (in_array($g, ['o', 'other', '3'], true)) {
            return 'other';
        }

        return '';
    }

    /**
     * @param array<int, array<string, string>> $missingFields
     */
    private function jsonValidationError(string $message, array $missingFields): ResponseInterface
    {
        return $this->response
            ->setStatusCode(422)
            ->setJSON([
                'status'         => 'error',
                'message'        => $message,
                'missing_fields' => $missingFields,
                'csrf_hash'      => csrf_hash(),
            ]);
    }

    /**
     * Stage 1 — Eligibility Check mandatory fields validation.
     *
     * @param array<string, mixed> $p
     * @return array<int, array<string, string>>
     */
    private function validateEligibilityPayload(array $p): array
    {
        $missing = [];
        $add = static function (string $key, string $label, string $section, string $reason) use (&$missing): void {
            $missing[] = ['key' => $key, 'label' => $label, 'section' => $section, 'reason' => $reason];
        };

        $payerId = trim((string) ($p['payer_id'] ?? ''));
        if ($payerId === '' || stripos($payerId, '@hcx') === false) {
            $add('payer_id', 'Payer ID (@hcx)', 'policy', 'Valid NHCX Payer ID ending with @hcx is required');
        }

        $scheme = strtoupper(trim((string) ($p['scheme_code'] ?? '')));
        if (! in_array($scheme, ['PMJAY', 'PRIVATE', 'CGHS', 'ECHS', 'STATE'], true)) {
            $add('scheme_code', 'Scheme Code', 'policy', 'Must be PMJAY, PRIVATE, CGHS, ECHS, or STATE');
        }

        $purpose  = strtolower(trim((string) ($p['purpose'] ?? 'validation')));
        $memberId = trim((string) ($p['member_id'] ?? ''));
        $policyNo = trim((string) ($p['policy_number'] ?? $p['policy_code'] ?? ''));
        $abhaNo   = trim((string) ($p['abha_number'] ?? ''));
        $mobileNo = trim((string) ($p['patient_mobile'] ?? ''));
        if ($memberId === '' && $policyNo === '' && ! ($purpose === 'discovery' && ($abhaNo !== '' || $mobileNo !== ''))) {
            $add('member_id', 'Member ID / Policy Number', 'policy', 'Enter either Member ID or Policy Number');
        }

        if (trim((string) ($p['beneficiary_name'] ?? '')) === '') {
            $add('beneficiary_name', 'Beneficiary Name', 'patient', 'Patient full name is required');
        }

        if ($this->normalizeFhirGender((string) ($p['patient_gender'] ?? '')) === '') {
            $add('patient_gender', 'Patient Gender', 'patient', 'Must be male, female, or other');
        }

        $dob = trim((string) ($p['patient_dob'] ?? ''));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
            $add('patient_dob', 'Date of Birth', 'patient', 'Valid YYYY-MM-DD date of birth is required');
        }

        $mobileDigits = preg_replace('/\D+/', '', (string) ($p['patient_mobile'] ?? ''));
        if (strlen((string) $mobileDigits) < 10) {
            $add('patient_mobile', 'Patient Mobile', 'patient', 'Valid 10-digit mobile number is required');
        }

        if ($scheme === 'PMJAY') {
            $abhaDigits = preg_replace('/\D+/', '', (string) ($p['abha_number'] ?? ''));
            if (strlen((string) $abhaDigits) !== 14) {
                $add('abha_number', 'ABHA Number (14 digits)', 'patient', '14-digit ABHA number is mandatory for PMJAY');
            }
        }

        return $missing;
    }

    /**
     * Stage 2 (Pre-Auth / Enhancement) & Stage 3 (Final Claim) mandatory fields validation.
     *
     * @param array<string, mixed> $p
     * @return array<int, array<string, string>>
     */
    private function validateWizardSubmitPayload(array $p, string $mode): array
    {
        if (! in_array($mode, ['preauth', 'enhancement', 'claim'], true)) {
            return [];
        }

        $missing = [];
        $add = static function (string $key, string $label, string $section, string $reason) use (&$missing): void {
            $missing[] = ['key' => $key, 'label' => $label, 'section' => $section, 'reason' => $reason];
        };

        $scheme = strtoupper(trim((string) ($p['scheme_code'] ?? '')));

        // Patient mandatory fields
        if (trim((string) ($p['beneficiary_name'] ?? '')) === '') {
            $add('beneficiary_name', 'Beneficiary Name', 'patient', 'Beneficiary name is required');
        }
        if ($this->normalizeFhirGender((string) ($p['patient_gender'] ?? '')) === '') {
            $add('patient_gender', 'Patient Gender', 'patient', 'Must be male, female, or other');
        }
        $dob = trim((string) ($p['patient_dob'] ?? ''));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
            $add('patient_dob', 'Date of Birth', 'patient', 'Valid YYYY-MM-DD date of birth is required');
        }
        $mobileDigits = preg_replace('/\D+/', '', (string) ($p['patient_mobile'] ?? ''));
        if (strlen((string) $mobileDigits) < 10) {
            $add('patient_mobile', 'Patient Mobile', 'patient', 'Valid 10-digit mobile number is required');
        }
        if ($scheme === 'PMJAY') {
            $abhaDigits = preg_replace('/\D+/', '', (string) ($p['abha_number'] ?? ''));
            if (strlen((string) $abhaDigits) !== 14) {
                $add('abha_number', 'ABHA Number (14 digits)', 'patient', '14-digit ABHA number is mandatory for PMJAY');
            }
        }

        // Admission mandatory fields
        $admDate = trim((string) ($p['admission_date'] ?? ''));
        $todayIst = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
        $hasExistingPreauth = trim((string) ($p['preauth_ref'] ?? $p['payer_ref'] ?? '')) !== '';
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $admDate)) {
            $add('admission_date', 'Admission Date', 'admission', 'Valid admission date (YYYY-MM-DD) is required');
        } elseif ($mode === 'preauth' && ! $hasExistingPreauth && $admDate < $todayIst) {
            $add('admission_date', 'Admission Date', 'admission', 'The admission date cannot be before today; a pre-authorisation is not raised back-dated.');
        }
        if (trim((string) ($p['admission_type'] ?? '')) === '') {
            $add('admission_type', 'Admission Type', 'admission', 'Select Planned, Emergency, Day Care, or Maternity');
        }

        // Clinical: Complaints, Diagnosis, Procedures
        $complaints = is_array($p['complaints'] ?? null) ? $p['complaints'] : [];
        $hasComplaint = false;
        foreach ($complaints as $c) {
            if (is_array($c) && trim((string) ($c['complaint'] ?? $c['text'] ?? '')) !== '') {
                $hasComplaint = true;
                break;
            }
        }
        if (! $hasComplaint && trim((string) ($p['chief_complaint'] ?? '')) === '') {
            $add('complaints', 'Chief Complaint', 'clinical', 'At least 1 structured Chief Complaint is required');
        }

        $qAdmDet  = is_array($p['questionnaire']['admission_details_100020'] ?? null) ? $p['questionnaire']['admission_details_100020'] : [];
        $diagCode = trim((string) ($p['icd10_code'] ?? $p['diagnosis_code'] ?? ''));
        $diagDesc = trim((string) ($p['provisional_diagnosis'] ?? $p['diagnosis'] ?? $p['diagnosis_description'] ?? ($qAdmDet['provisional_diagnosis'] ?? '')));
        if ($diagCode === '' && $diagDesc === '') {
            $add('icd10_code', 'Provisional / ICD-10 Diagnosis', 'clinical', 'Enter Provisional Diagnosis in Step 2 → Admission Details');
        }

        $lines = is_array($p['lines'] ?? null) ? $p['lines'] : (is_array($p['procedures'] ?? null) ? $p['procedures'] : []);
        $hasValidLine = false;
        foreach ($lines as $ln) {
            if (is_array($ln)) {
                $amt = (float) ($ln['amount'] ?? $ln['total_price'] ?? $ln['unit_price'] ?? 0);
                $nm  = trim((string) ($ln['procedure'] ?? $ln['item_name'] ?? $ln['name'] ?? ''));
                if ($nm !== '' && $amt > 0) {
                    $hasValidLine = true;
                    break;
                }
            }
        }
        if (! $hasValidLine) {
            $add('procedures', 'Procedure / Package Line', 'procedures', 'At least 1 procedure/package with amount > ₹0 is required');
        }

        // Care Team (PAYR-1083): validate primary doctor from care_team[] or scalar fields
        $careTeam = is_array($p['care_team'] ?? null) ? $p['care_team'] : [];
        $primaryDoc = null;
        foreach ($careTeam as $ct) {
            if (is_array($ct) && strtolower(trim((string) ($ct['role'] ?? ''))) === 'primary') {
                $primaryDoc = $ct;
                break;
            }
        }
        if ($primaryDoc === null && ! empty($careTeam) && is_array($careTeam[0])) {
            $primaryDoc = $careTeam[0];
        }

        $docName = trim((string) ($p['doctor_name'] ?? ($primaryDoc['doctor_name'] ?? '')));
        $docHpr  = trim((string) ($p['doctor_hpr_id'] ?? ($primaryDoc['doctor_hpr_id'] ?? '')));
        $docReg  = trim((string) ($p['doctor_reg_no'] ?? ($primaryDoc['registration_number'] ?? '')));
        $docQual = trim((string) ($p['doctor_qual'] ?? $p['doctor_qualification'] ?? ($primaryDoc['qualification'] ?? '')));

        if ($docName === '') {
            $add('doctor_name', 'Primary Doctor Name', 'care_team', 'Required by NHCX PAYR-1083');
        }
        if ($docHpr === '') {
            $add('doctor_hpr_id', 'Primary Doctor HPR ID', 'care_team', 'Required by NHCX PAYR-1083');
        }
        if ($docReg === '') {
            $add('doctor_reg_no', 'Primary Doctor Registration No.', 'care_team', 'Required by NHCX PAYR-1083');
        }
        if ($docQual === '') {
            $add('doctor_qual', 'Primary Doctor Qualification', 'care_team', 'Required by NHCX PAYR-1083');
        }

        // Stage 3 — Final Claim specific checks
        if ($mode === 'claim') {
            $disDate = trim((string) ($p['discharge_date'] ?? ''));
            $today   = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $disDate)) {
                $add('discharge_date', 'Discharge Date', 'discharge', 'Valid discharge date (YYYY-MM-DD) is required');
            } else {
                if ($admDate !== '' && $disDate < $admDate) {
                    $add('discharge_date', 'Discharge Date', 'discharge', 'Discharge date must be on or after admission date');
                }
                if ($disDate > $today) {
                    $add('discharge_date', 'Discharge Date', 'discharge', 'Discharge date cannot be in the future');
                }
            }

            $disMode = strtolower(trim((string) ($p['discharge_mode'] ?? $p['discharge_type'] ?? '')));
            if ($disMode === '') {
                $add('discharge_mode', 'Discharge Mode', 'discharge', 'Select Normal, LAMA, DAMA, or Death');
            }
            if ($disMode === 'death' || $disMode === 'expired') {
                if (trim((string) ($p['death_date'] ?? '')) === '') {
                    $add('death_date', 'Date & Time of Death', 'discharge', 'Required when discharge mode is Death');
                }
            }

            $disStage = trim((string) ($p['discharge_stage'] ?? $p['treatment_stage_at_discharge'] ?? ''));
            if ($disStage === '') {
                $add('discharge_stage', 'Treatment Stage at Discharge', 'discharge', 'Select treatment stage at discharge');
            }

            $billNo  = trim((string) ($p['bill_number'] ?? ''));
            $billAmt = (float) ($p['bill_amount'] ?? 0);
            if ($billNo === '') {
                $add('bill_number', 'Final Bill Number', 'billing', 'IPD Final Bill Number is required');
            }
            if ($billAmt <= 0) {
                $add('bill_amount', 'Final Bill Amount', 'billing', 'Final Bill Amount must be greater than ₹0');
            }
        }

        return $missing;
    }

    /**
     * Checks authenticated access for TPA / Billing / ABDM / Admin staff.
     */
    private function authorizeAccess(bool $asJson): ?ResponseInterface
    {
        $user = function_exists('auth') ? auth()->user() : null;
        if (! $user) {
            if ($asJson) {
                return $this->jsonError(401, 'Authentication required.');
            }

            return redirect()->to('/login');
        }

        $isAdmin = method_exists($user, 'inGroup') && $user->inGroup('superadmin', 'admin', 'developer');
        $allowed = $isAdmin;

        if (! $allowed && method_exists($user, 'can')) {
            foreach ([
                'billing.access',
                'billing.ipd.access',
                'billing.ipd.invoice',
                'billing.*',
                'abdm.access',
                'abdm.gateway.use',
                'abdm.*',
            ] as $perm) {
                if ($user->can($perm)) {
                    $allowed = true;
                    break;
                }
            }
        }

        if (! $allowed) {
            if ($asJson) {
                return $this->jsonError(403, 'You do not have permission to access the NHCX / PMJAY Workspace.');
            }

            return $this->response->setStatusCode(403)->setBody(
                '<div class="alert alert-danger m-3">You do not have permission to access the NHCX / PMJAY Workspace.</div>'
            );
        }

        return null;
    }

    /**
     * Proxies a GET or JSON POST request to the ABDM Bridge Gateway.
     *
     * @param array<string, mixed>|null $jsonPayload
     */
    private function proxyJsonRequest(string $method, string $path, ?array $jsonPayload = null): ResponseInterface
    {
        $cfg = $this->resolveBridgeConfig();
        if ($cfg['token'] === '') {
            return $this->jsonError(
                503,
                'ABDM Bridge API token is not configured. Configure EATRIA_BRIDGE_TOKEN in Admin → ABDM Gateway Settings or ABDM_BRIDGE_TOKEN in .env.'
            );
        }

        $url = $cfg['origin'] . $path;

        try {
            $client = \Config\Services::curlrequest([
                'timeout' => 45,
                'verify'  => $cfg['ssl_verify'],
            ]);

            $options = [
                'headers' => [
                    'Authorization' => 'Bearer ' . $cfg['token'],
                    'Accept'        => 'application/json',
                ],
                'http_errors' => false,
            ];

            if (strtoupper($method) === 'POST') {
                $options['headers']['Content-Type'] = 'application/json';
                $options['body'] = json_encode(
                    $jsonPayload === null ? new \stdClass() : ($jsonPayload === [] ? new \stdClass() : $jsonPayload),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                $res = $client->post($url, $options);
            } elseif (strtoupper($method) === 'DELETE') {
                $res = $client->delete($url, $options);
            } else {
                $res = $client->get($url, $options);
            }

            $statusCode = $res->getStatusCode();
            $body       = (string) $res->getBody();

            return $this->buildProxyResponse($statusCode, $body, $path);
        } catch (\Throwable $e) {
            log_message('error', '[NhcxWorkspace::proxyJsonRequest] {method} {path} failed: {msg}', [
                'method' => $method,
                'path'   => $path,
                'msg'    => $e->getMessage(),
            ]);

            return $this->jsonError(
                502,
                'Unable to reach ABDM Bridge Gateway. Please verify connectivity and try again.'
            );
        }
    }

    /**
     * Proxies a multipart/form-data POST request (including CURLFile uploads)
     * directly via cURL to the ABDM Bridge Gateway.
     *
     * @param array<string, mixed> $postFields
     */
    private function proxyMultipartRequest(string $path, array $postFields): ResponseInterface
    {
        $cfg = $this->resolveBridgeConfig();
        if ($cfg['token'] === '') {
            return $this->jsonError(
                503,
                'ABDM Bridge API token is not configured. Configure EATRIA_BRIDGE_TOKEN in Admin → ABDM Gateway Settings or ABDM_BRIDGE_TOKEN in .env.'
            );
        }

        $url = $cfg['origin'] . $path;
        $ch  = curl_init($url);
        if ($ch === false) {
            return $this->jsonError(502, 'Failed to initialize HTTP client for ABDM Bridge Gateway.');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => $cfg['ssl_verify'],
            CURLOPT_SSL_VERIFYHOST => $cfg['ssl_verify'] ? 2 : 0,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $cfg['token'],
                'Accept: application/json',
            ],
        ]);

        $body       = curl_exec($ch);
        $curlErr    = curl_error($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $statusCode === 0) {
            log_message('error', '[NhcxWorkspace::proxyMultipartRequest] POST {path} failed: {err}', [
                'path' => $path,
                'err'  => $curlErr !== '' ? $curlErr : 'Unknown cURL error',
            ]);

            return $this->jsonError(
                502,
                'Unable to reach ABDM Bridge Gateway for file upload. Please verify connectivity and try again.'
            );
        }

        return $this->buildProxyResponse($statusCode, (string) $body, $path);
    }

    /**
     * Fetches active hc_insurance rows ordered by ins_company_name ASC.
     *
     * @return list<array<string, mixed>>
     */
    private function fetchActiveInsuranceMasters(): array
    {
        if (! $this->db || ! $this->db->tableExists('hc_insurance')) {
            return [];
        }

        $fields     = $this->db->getFieldNames('hc_insurance') ?? [];
        $fieldSet   = array_flip($fields);
        $selectCols = [];

        foreach ([
            'id',
            'ins_company_name',
            'short_name',
            'nhcx_payer_id',
            'nhcx_processing_id',
            'nhcx_scheme_code',
            'nhcx_payer_name',
            'nhcx_enabled',
        ] as $col) {
            if (isset($fieldSet[$col])) {
                $selectCols[] = $col;
            }
        }

        if ($selectCols === []) {
            return [];
        }

        $qb = $this->db->table('hc_insurance')->select(implode(', ', $selectCols));
        if (isset($fieldSet['active'])) {
            $qb->where('active', 1);
        } elseif (isset($fieldSet['is_active'])) {
            $qb->where('is_active', 1);
        }

        if (isset($fieldSet['ins_company_name'])) {
            $qb->orderBy('ins_company_name', 'ASC');
        }

        $rows = $qb->get()->getResultArray();
        $out  = [];
        foreach ($rows as $row) {
            $out[] = $this->formatInsuranceMasterRow($row);
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatInsuranceMasterRow(array $row): array
    {
        return [
            'id'                 => (int) ($row['id'] ?? 0),
            'ins_company_name'   => trim((string) ($row['ins_company_name'] ?? '')),
            'short_name'         => trim((string) ($row['short_name'] ?? '')),
            'nhcx_payer_id'      => trim((string) ($row['nhcx_payer_id'] ?? '')),
            'nhcx_processing_id' => trim((string) ($row['nhcx_processing_id'] ?? '')),
            'nhcx_scheme_code'   => trim((string) ($row['nhcx_scheme_code'] ?? '')),
            'nhcx_payer_name'    => trim((string) ($row['nhcx_payer_name'] ?? '')),
            'nhcx_enabled'       => (int) ($row['nhcx_enabled'] ?? 0),
        ];
    }

    /**
     * Resolves an hc_insurance row by:
     * (a) posted insurance_id, (b) nhcx_payer_id, (c) nhcx_processing_id,
     * (d) case-insensitive match on ins_company_name or short_name.
     *
     * @return array<string, mixed>|null
     */
    private function resolveHcInsuranceForPayer(
        int $postedInsuranceId,
        string $payerId,
        string $processingId,
        string $payerName
    ): ?array {
        if (! $this->db || ! $this->db->tableExists('hc_insurance')) {
            return null;
        }

        $fields   = $this->db->getFieldNames('hc_insurance') ?? [];
        $fieldSet = array_flip($fields);

        // (a) Explicitly posted insurance_id
        if ($postedInsuranceId > 0) {
            $row = $this->db->table('hc_insurance')->where('id', $postedInsuranceId)->get(1)->getRowArray();
            if (is_array($row)) {
                return $row;
            }
        }

        // (b) Exact nhcx_payer_id
        if ($payerId !== '' && isset($fieldSet['nhcx_payer_id'])) {
            $row = $this->db->table('hc_insurance')->where('nhcx_payer_id', $payerId)->get(1)->getRowArray();
            if (is_array($row)) {
                return $row;
            }
        }

        // (c) Exact nhcx_processing_id
        if ($processingId !== '' && isset($fieldSet['nhcx_processing_id'])) {
            $row = $this->db->table('hc_insurance')->where('nhcx_processing_id', $processingId)->get(1)->getRowArray();
            if (is_array($row)) {
                return $row;
            }
        }

        // (d) Case-insensitive match on ins_company_name or short_name
        if ($payerName !== '' && (isset($fieldSet['ins_company_name']) || isset($fieldSet['short_name']))) {
            $lowerName = function_exists('mb_strtolower') ? mb_strtolower($payerName) : strtolower($payerName);
            $qb        = $this->db->table('hc_insurance');
            $qb->groupStart();
            $added = false;
            if (isset($fieldSet['ins_company_name'])) {
                $qb->where('LOWER(TRIM(ins_company_name))', $lowerName);
                $added = true;
            }
            if (isset($fieldSet['short_name'])) {
                if ($added) {
                    $qb->orWhere('LOWER(TRIM(short_name))', $lowerName);
                } else {
                    $qb->where('LOWER(TRIM(short_name))', $lowerName);
                }
            }
            $qb->groupEnd();
            $row = $qb->limit(1)->get()->getRowArray();
            if (is_array($row)) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatOrgCaseSummary(array $row): array
    {
        $statusVal = (int) ($row['status'] ?? 0);
        $amtRec    = (float) ($row['amount_recived'] ?? 0);
        $isSettled = ($statusVal === 1 || $statusVal === 3 || $amtRec > 0);

        return [
            'id'                     => (int) ($row['id'] ?? 0),
            'case_id_code'           => trim((string) ($row['case_id_code'] ?? '')),
            'ipd_id'                 => (int) ($row['ipd_id'] ?? 0),
            'insurance_id'           => (int) ($row['insurance_id'] ?? 0),
            'insurance_company_name' => trim((string) ($row['insurance_company_name'] ?? '')),
            'nhcx_claim_id'          => isset($row['nhcx_claim_id']) ? (int) $row['nhcx_claim_id'] : null,
            'nhcx_claim_no'          => trim((string) ($row['nhcx_claim_no'] ?? '')),
            'status'                 => $statusVal,
            'amount_recived'         => $amtRec,
            'amount_tds'             => (float) ($row['amount_tds'] ?? 0),
            'amount_deduction'       => (float) ($row['amount_deduction'] ?? 0),
            'pay_date_received'      => trim((string) ($row['pay_date_received'] ?? '')),
            'amount_payment_info'    => trim((string) ($row['amount_payment_info'] ?? '')),
            'is_settled'             => $isSettled,
        ];
    }

    /**
     * Attaches linked HMIS organization_case_master summary to a case snapshot payload.
     *
     * @param array<string, mixed> $decoded
     * @return array<string, mixed>
     */
    private function attachHmisOrgCaseToSnapshot(array $decoded, string $caseId): array
    {
        try {
            if (! $this->db || ! $this->db->tableExists('organization_case_master')) {
                return $decoded;
            }
            $fields   = $this->db->getFieldNames('organization_case_master') ?? [];
            $fieldSet = array_flip($fields);
            $snap     = is_array($decoded['snapshot'] ?? null) ? $decoded['snapshot'] : (is_array($decoded['data'] ?? null) ? $decoded['data'] : $decoded);
            $claimNo  = trim((string) ($snap['claim']['claim_no'] ?? $snap['claim_no'] ?? ''));

            $orgRow = null;
            if (isset($fieldSet['nhcx_claim_id']) && is_numeric($caseId) && (int) $caseId > 0) {
                $orgRow = $this->db->table('organization_case_master')->where('nhcx_claim_id', (int) $caseId)->orderBy('id', 'DESC')->get(1)->getRowArray();
            }
            if (! is_array($orgRow) && isset($fieldSet['nhcx_claim_no']) && $claimNo !== '') {
                $orgRow = $this->db->table('organization_case_master')->where('nhcx_claim_no', $claimNo)->orderBy('id', 'DESC')->get(1)->getRowArray();
            }

            if (is_array($orgRow) && ! empty($orgRow['id'])) {
                $summary = $this->formatOrgCaseSummary($orgRow);
                if (isset($decoded['snapshot']) && is_array($decoded['snapshot'])) {
                    $decoded['snapshot']['hmis_org_case'] = $summary;
                } elseif (isset($decoded['data']) && is_array($decoded['data'])) {
                    $decoded['data']['hmis_org_case'] = $summary;
                } else {
                    $decoded['hmis_org_case'] = $summary;
                }
            }
        } catch (\Throwable $e) {
            // Non-fatal
        }

        return $decoded;
    }

    /**
     * Enriches a Bridge case snapshot with HMIS IPD Admission, Ward/Room Type,
     * Discharge Date/Time/Mode/Stage, and Final Bill details from `ipd_master`,
     * `bed_master`/`bed_assignment_history`, `ward_master`, and `ipd_discharg_status`.
     *
     * Never overwrites non-empty Bridge values except normalizing verbose discharge labels.
     *
     * @param array<string, mixed> $decoded
     * @return array<string, mixed>
     */
    private function attachHmisIpdToSnapshot(array $decoded, string $caseId): array
    {
        try {
            if (! $this->db || ! $this->db->tableExists('ipd_master')) {
                return $decoded;
            }

            $snap = is_array($decoded['snapshot'] ?? null)
                ? $decoded['snapshot']
                : (is_array($decoded['data'] ?? null) ? $decoded['data'] : $decoded);

            $claim     = is_array($snap['claim'] ?? null) ? $snap['claim'] : [];
            $orgCase   = is_array($snap['hmis_org_case'] ?? null) ? $snap['hmis_org_case'] : [];
            $hmisPat   = is_array($snap['hmis_patient'] ?? null) ? $snap['hmis_patient'] : [];

            $ipdId = (int) ($orgCase['ipd_id'] ?? 0);
            $ipdCodeCandidates = array_values(array_filter(array_unique([
                trim((string) ($claim['ipd_admission_number'] ?? '')),
                trim((string) ($snap['ipd_admission_number'] ?? '')),
                trim((string) ($snap['ipd_no'] ?? '')),
                trim((string) ($claim['bill_number'] ?? '')),
                trim((string) ($snap['bill_number'] ?? '')),
            ])));

            $ipdRow = null;
            if ($ipdId > 0) {
                $ipdRow = $this->db->table('ipd_master')->where('id', $ipdId)->get(1)->getRowArray();
            }
            if (! is_array($ipdRow) && $ipdCodeCandidates !== []) {
                foreach ($ipdCodeCandidates as $code) {
                    $found = $this->db->table('ipd_master')->where('ipd_code', $code)->orderBy('id', 'DESC')->get(1)->getRowArray();
                    if (is_array($found) && ! empty($found['id'])) {
                        $ipdRow = $found;
                        break;
                    }
                }
            }
            if (! is_array($ipdRow) && ! empty($hmisPat['id'])) {
                $ipdRow = $this->db->table('ipd_master')
                    ->where('p_id', (int) $hmisPat['id'])
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
            }

            if (! is_array($ipdRow) || empty($ipdRow['id'])) {
                return $decoded;
            }

            $resolvedIpdId = (int) $ipdRow['id'];
            $formatDate = static function ($raw): string {
                $v = trim((string) ($raw ?? ''));
                if ($v === '' || $v === '0000-00-00' || strpos($v, '0000-00-00') === 0 || $v === '1900-01-01') {
                    return '';
                }
                if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $v, $m)) {
                    return $m[1];
                }
                $ts = strtotime($v);
                return $ts !== false ? date('Y-m-d', $ts) : '';
            };

            $formatTime = static function ($raw): string {
                $v = trim((string) ($raw ?? ''));
                if ($v === '' || $v === '00:00:00' || $v === '00:00') {
                    return '';
                }
                if (preg_match('/^(\d{1,2}:\d{2})/', $v, $m)) {
                    return $m[1];
                }
                return $v;
            };

            $admitDate = $formatDate($ipdRow['register_date'] ?? '');
            $admitTime = $formatTime($ipdRow['reg_time'] ?? ($ipdRow['register_time'] ?? ''));
            $isDischarged = ((int) ($ipdRow['ipd_status'] ?? 0) === 1);
            $disDate = $isDischarged ? $formatDate($ipdRow['discharge_date'] ?? '') : '';
            $disTime = $isDischarged ? $formatTime($ipdRow['discharge_time'] ?? '') : '';

            // Compute stay duration in days if both dates exist
            $stayText = '';
            if ($admitDate !== '' && $disDate !== '') {
                $d1 = strtotime($admitDate);
                $d2 = strtotime($disDate);
                if ($d1 !== false && $d2 !== false) {
                    $days = max(1, (int) round(($d2 - $d1) / 86400));
                    $stayText = $days . ($days === 1 ? ' Day' : ' Days');
                }
            } elseif ($admitTime !== '') {
                $stayText = $admitTime;
            }

            // Resolve Ward / Bed → Room Type
            $wardName = '';
            $wardType = '';
            $bedNo    = '';
            if ($this->db->tableExists('bed_master')) {
                $b = $this->db->table('bed_master bm')->select('bm.bed_number');
                if ($this->db->tableExists('ward_master')) {
                    $b->select('wm.ward_name, wm.ward_type')->join('ward_master wm', 'wm.id = bm.ward_id', 'left');
                }
                $bRow = $b->where('bm.current_ipd_id', $resolvedIpdId)->get(1)->getRowArray();
                if (is_array($bRow)) {
                    $bedNo    = trim((string) ($bRow['bed_number'] ?? ''));
                    $wardName = trim((string) ($bRow['ward_name'] ?? ''));
                    $wardType = trim((string) ($bRow['ward_type'] ?? ''));
                }
            }
            if ($wardName === '' && $this->db->tableExists('bed_assignment_history')) {
                $b = $this->db->table('bed_assignment_history bah');
                if ($this->db->tableExists('bed_master')) {
                    $b->select('bm.bed_number')->join('bed_master bm', 'bm.id = bah.bed_id', 'left');
                }
                if ($this->db->tableExists('ward_master')) {
                    $b->select('wm.ward_name, wm.ward_type')->join('ward_master wm', 'wm.id = bah.ward_id', 'left');
                }
                $bahRow = $b->where('bah.ipd_id', $resolvedIpdId)->orderBy('bah.id', 'DESC')->get(1)->getRowArray();
                if (is_array($bahRow)) {
                    $bedNo    = trim((string) ($bahRow['bed_number'] ?? $bedNo));
                    $wardName = trim((string) ($bahRow['ward_name'] ?? ''));
                    $wardType = trim((string) ($bahRow['ward_type'] ?? ''));
                }
            }

            $roomType = '';
            $wardProbe = strtolower(trim($wardName . ' ' . $wardType));
            if ($wardProbe !== '') {
                if (strpos($wardProbe, 'nicu') !== false) {
                    $roomType = 'NICU';
                } elseif (strpos($wardProbe, 'picu') !== false) {
                    $roomType = 'PICU';
                } elseif (strpos($wardProbe, 'icu') !== false || strpos($wardProbe, 'intensive') !== false) {
                    $roomType = 'ICU';
                } elseif (strpos($wardProbe, 'hdu') !== false) {
                    $roomType = 'HDU';
                } elseif (strpos($wardProbe, 'day') !== false && strpos($wardProbe, 'care') !== false) {
                    $roomType = 'Day Care';
                } elseif (strpos($wardProbe, 'deluxe') !== false || strpos($wardProbe, 'suite') !== false || strpos($wardProbe, 'vip') !== false) {
                    $roomType = 'Deluxe';
                } elseif (strpos($wardProbe, 'semi') !== false || strpos($wardProbe, 'twin') !== false) {
                    $roomType = 'Semi-Private';
                } elseif (strpos($wardProbe, 'private') !== false || strpos($wardProbe, 'single') !== false || strpos($wardProbe, 'cabin') !== false) {
                    $roomType = 'Private Room';
                } else {
                    $roomType = 'General Ward';
                }
            }

            // Resolve Discharge Mode & Stage from discarge_patient_status
            $disStatusId    = (int) ($ipdRow['discarge_patient_status'] ?? 0);
            $disStatusLabel = '';
            if ($disStatusId > 0) {
                $stTable = $this->db->tableExists('ipd_discharg_status')
                    ? 'ipd_discharg_status'
                    : ($this->db->tableExists('ipd_discharge_status') ? 'ipd_discharge_status' : '');
                if ($stTable !== '') {
                    $stRow = $this->db->table($stTable)->select('status_desc, status_details')->where('id', $disStatusId)->get(1)->getRowArray();
                    if (is_array($stRow)) {
                        $disStatusLabel = trim((string) ($stRow['status_desc'] ?? $stRow['status_details'] ?? ''));
                    }
                }
            }

            $disMode  = '';
            $disStage = '';
            if ($isDischarged) {
                $lblLow = strtolower($disStatusLabel);
                if (strpos($lblLow, 'death') !== false || strpos($lblLow, 'expir') !== false || strpos($lblLow, 'died') !== false) {
                    $disMode  = 'death';
                    $disStage = 'Expired';
                } elseif (strpos($lblLow, 'dama') !== false) {
                    $disMode  = 'dama';
                    $disStage = 'LAMA';
                } elseif (strpos($lblLow, 'lama') !== false || strpos($lblLow, 'against medical') !== false || strpos($lblLow, 'abscond') !== false) {
                    $disMode  = 'lama';
                    $disStage = 'LAMA';
                } else {
                    $disMode = 'normal';
                    if (strpos($lblLow, 'refer') !== false) {
                        $disStage = 'Referred';
                    } elseif ((int) ($ipdRow['issurgery'] ?? 0) === 1) {
                        $disStage = 'After Surgery';
                    } else {
                        $disStage = 'Recovered';
                    }
                }
            }

            $billNo = trim((string) ($ipdRow['ipd_code'] ?? ''));
            $billAmt = (float) ($ipdRow['net_amount'] ?? 0);
            if ($billAmt <= 0) {
                $billAmt = (float) ($ipdRow['gross_amount'] ?? $ipdRow['charge_amount'] ?? 0);
            }

            // Detect available HMIS records for selectable FHIR / Document sharing
            $patIdInt = (int) ($hmisPat['id'] ?? ($ipdRow['p_id'] ?? 0));
            $labCount = 0;
            $opdCount = 0;
            if ($patIdInt > 0) {
                if ($this->db->tableExists('lab_request')) {
                    try {
                        $labCount = (int) $this->db->table('lab_request')->where('patient_id', $patIdInt)->countAllResults();
                    } catch (\Throwable $e) {}
                }
                if ($this->db->tableExists('opd_master')) {
                    try {
                        $opdCount = (int) $this->db->table('opd_master')->where('p_id', $patIdInt)->countAllResults();
                    } catch (\Throwable $e) {}
                }
            }

            $availableRecords = [
                [
                    'key'             => 'discharge_summary',
                    'label'           => 'FHIR R4 Discharge Summary (Complete)',
                    'doc_code'        => 'MAND0006',
                    'detail'          => $isDischarged ? ('Final Discharged ' . $disDate . ' · ' . $billNo) : 'Available after Final Discharge in IPD Billing',
                    'available'       => $isDischarged,
                    'default_checked' => false,
                ],
                [
                    'key'             => 'discharge_summary_pdf',
                    'label'           => 'Official Discharge Summary (Print PDF)',
                    'doc_code'        => 'MAND0006',
                    'detail'          => $isDischarged ? ('Official HMIS Print · ' . $billNo) : 'Available after Final Discharge in IPD Billing',
                    'available'       => $isDischarged,
                    'default_checked' => false,
                ],
                [
                    'key'             => 'ipd_final_bill',
                    'label'           => 'Official IPD Final Bill (Print PDF)',
                    'doc_code'        => 'MAND0005',
                    'detail'          => $billNo . ($billAmt > 0 ? (' · ₹' . number_format($billAmt, 2)) : ''),
                    'available'       => $billAmt > 0 || $billNo !== '',
                    'default_checked' => false,
                ],
                [
                    'key'             => 'ipd_final_bill_fhir',
                    'label'           => 'FHIR R4 IPD Final Bill / Invoice (JSON)',
                    'doc_code'        => 'MAND0005',
                    'detail'          => $billNo . ($billAmt > 0 ? (' · ₹' . number_format($billAmt, 2) . ' · FHIR') : ' · FHIR'),
                    'available'       => $billAmt > 0 || $billNo !== '',
                    'default_checked' => false,
                ],
                [
                    'key'             => 'lab_reports',
                    'label'           => 'Lab / Pathology Reports Summary',
                    'doc_code'        => 'MAND0015',
                    'detail'          => $labCount > 0 ? ($labCount . ' lab record(s) found') : 'No lab records',
                    'available'       => $labCount > 0,
                    'default_checked' => false,
                ],
                [
                    'key'             => 'opd_consult',
                    'label'           => 'OPD Clinical Consultation Summary',
                    'doc_code'        => 'MAND0003',
                    'detail'          => $opdCount > 0 ? ($opdCount . ' OPD visit(s) found') : 'No OPD visits',
                    'available'       => $opdCount > 0,
                    'default_checked' => false,
                ],
            ];

            $hmisIpd = [
                'ipd_id'                 => $resolvedIpdId,
                'ipd_code'               => $billNo,
                'admission_date'         => $admitDate,
                'admission_time'         => $admitTime,
                'expected_stay'          => $stayText,
                'room_type'              => $roomType,
                'ward_name'              => $wardName,
                'bed_number'             => $bedNo,
                'ipd_status'             => (int) ($ipdRow['ipd_status'] ?? 0),
                'discharge_date'         => $disDate,
                'discharge_time'         => $disTime,
                'discharge_mode'         => $disMode,
                'discharge_status_label' => $disStatusLabel,
                'discharge_stage'        => $disStage,
                'bill_number'            => $billNo,
                'bill_amount'            => $billAmt > 0 ? round($billAmt, 2) : null,
                'available_records'      => $availableRecords,
            ];

            $applyTo = static function (array &$target) use ($hmisIpd): void {
                $target['hmis_ipd'] = $hmisIpd;
                $fill = static function (array &$arr, string $k, $val): void {
                    if ($val !== '' && $val !== null && (! isset($arr[$k]) || $arr[$k] === '' || $arr[$k] === null || $arr[$k] === '0000-00-00')) {
                        $arr[$k] = $val;
                    }
                };
                $fill($target, 'ipd_admission_number', $hmisIpd['ipd_code']);
                $fill($target, 'ipd_no', $hmisIpd['ipd_code']);
                $fill($target, 'admission_date', $hmisIpd['admission_date']);
                $fill($target, 'expected_time', $hmisIpd['expected_stay']);
                $fill($target, 'room_type', $hmisIpd['room_type']);
                $fill($target, 'discharge_date', $hmisIpd['discharge_date']);
                $fill($target, 'discharge_time', $hmisIpd['discharge_time']);
                $fill($target, 'discharge_mode', $hmisIpd['discharge_mode']);
                $fill($target, 'discharge_stage', $hmisIpd['discharge_stage']);
                $fill($target, 'bill_number', $hmisIpd['bill_number']);
                if ($hmisIpd['bill_amount'] !== null && empty($target['bill_amount'])) {
                    $target['bill_amount'] = $hmisIpd['bill_amount'];
                }
                if (isset($target['claim']) && is_array($target['claim'])) {
                    $fill($target['claim'], 'ipd_admission_number', $hmisIpd['ipd_code']);
                    $fill($target['claim'], 'ipd_no', $hmisIpd['ipd_code']);
                    $fill($target['claim'], 'admission_date', $hmisIpd['admission_date']);
                    $fill($target['claim'], 'room_type', $hmisIpd['room_type']);
                    $fill($target['claim'], 'discharge_date', $hmisIpd['discharge_date']);
                    $fill($target['claim'], 'discharge_time', $hmisIpd['discharge_time']);
                    $fill($target['claim'], 'discharge_mode', $hmisIpd['discharge_mode']);
                    $fill($target['claim'], 'discharge_stage', $hmisIpd['discharge_stage']);
                    $fill($target['claim'], 'bill_number', $hmisIpd['bill_number']);
                    if ($hmisIpd['bill_amount'] !== null && empty($target['claim']['bill_amount'])) {
                        $target['claim']['bill_amount'] = $hmisIpd['bill_amount'];
                    }
                }
            };

            if (isset($decoded['snapshot']) && is_array($decoded['snapshot'])) {
                $applyTo($decoded['snapshot']);
            } elseif (isset($decoded['data']) && is_array($decoded['data'])) {
                $applyTo($decoded['data']);
            } else {
                $applyTo($decoded);
            }
        } catch (\Throwable $e) {
            // Non-fatal
        }

        return $decoded;
    }

    /**
     * Batch-enriches workspace rows with linked HMIS organization_case_master records
     * (`hmis_org_case`) matched by nhcx_claim_id or nhcx_claim_no.
     *
     * @param array<int, mixed> $rows
     * @return array<int, mixed>
     */
    private function enrichRowsWithOrgCases(array $rows): array
    {
        if ($rows === []) {
            return $rows;
        }

        try {
            if (! $this->db || ! $this->db->tableExists('organization_case_master')) {
                return $rows;
            }

            $fields   = $this->db->getFieldNames('organization_case_master') ?? [];
            $fieldSet = array_flip($fields);
            $hasCid   = isset($fieldSet['nhcx_claim_id']);
            $hasCno   = isset($fieldSet['nhcx_claim_no']);

            if (! $hasCid && ! $hasCno) {
                return $rows;
            }

            $claimIds = [];
            $claimNos = [];
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $cid = $row['id'] ?? $row['claim_id'] ?? null;
                if ($hasCid && is_numeric($cid) && (int) $cid > 0) {
                    $claimIds[(int) $cid] = (int) $cid;
                }
                $cno = trim((string) ($row['claim_no'] ?? ''));
                if ($hasCno && $cno !== '') {
                    $claimNos[$cno] = $cno;
                }
            }

            if ($claimIds === [] && $claimNos === []) {
                return $rows;
            }

            $selectCols = [];
            foreach (['id', 'case_id_code', 'ipd_id', 'insurance_id', 'insurance_company_name', 'nhcx_claim_id', 'nhcx_claim_no', 'status', 'amount_recived', 'amount_tds', 'amount_deduction', 'pay_date_received', 'amount_payment_info'] as $col) {
                if (isset($fieldSet[$col])) {
                    $selectCols[] = $col;
                }
            }

            $qb = $this->db->table('organization_case_master')->select(implode(', ', $selectCols));
            $qb->groupStart();
            $added = false;
            if ($claimIds !== []) {
                $qb->whereIn('nhcx_claim_id', array_values($claimIds));
                $added = true;
            }
            if ($claimNos !== []) {
                if ($added) {
                    $qb->orWhereIn('nhcx_claim_no', array_values($claimNos));
                } else {
                    $qb->whereIn('nhcx_claim_no', array_values($claimNos));
                }
            }
            $qb->groupEnd();
            if (isset($fieldSet['id'])) {
                $qb->orderBy('id', 'DESC');
            }

            $orgRows = $qb->get()->getResultArray();
            $byCid   = [];
            $byCno   = [];

            foreach ($orgRows as $org) {
                $summary = [
                    'id'                     => (int) ($org['id'] ?? 0),
                    'case_id_code'           => trim((string) ($org['case_id_code'] ?? '')),
                    'ipd_id'                 => (int) ($org['ipd_id'] ?? 0),
                    'insurance_id'           => (int) ($org['insurance_id'] ?? 0),
                    'insurance_company_name' => trim((string) ($org['insurance_company_name'] ?? '')),
                ];

                $oCid = (int) ($org['nhcx_claim_id'] ?? 0);
                if ($oCid > 0 && ! isset($byCid[$oCid])) {
                    $byCid[$oCid] = $summary;
                }
                $oCno = trim((string) ($org['nhcx_claim_no'] ?? ''));
                if ($oCno !== '' && ! isset($byCno[$oCno])) {
                    $byCno[$oCno] = $summary;
                }
            }

            foreach ($rows as $idx => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $matched = null;
                $cid     = $row['id'] ?? $row['claim_id'] ?? null;
                if (is_numeric($cid) && isset($byCid[(int) $cid])) {
                    $matched = $byCid[(int) $cid];
                } else {
                    $cno = trim((string) ($row['claim_no'] ?? ''));
                    if ($cno !== '' && isset($byCno[$cno])) {
                        $matched = $byCno[$cno];
                    }
                }
                $row['hmis_org_case'] = $matched;
                $rows[$idx]           = $row;
            }
        } catch (\Throwable $e) {
            log_message('debug', '[NhcxWorkspace::enrichRowsWithOrgCases] Skipped enrichment: {msg}', [
                'msg' => $e->getMessage(),
            ]);
        }

        return $rows;
    }

    /**
     * Reconciles each Bridge workspace row's admission_state against HMIS ipd_master
     * (authoritative source of truth: ipd_status = 0 is admitted, ipd_status = 1 is discharged).
     * Never leaves admission_state = 'admitted' when no IPD admission exists in HMIS.
     *
     * @param array<int, mixed> $rows
     * @return array<int, mixed>
     */
    private function reconcileAdmissionStatesWithHmis(array $rows): array
    {
        if ($rows === []) {
            return $rows;
        }

        try {
            if (! $this->db || ! $this->db->tableExists('ipd_master')) {
                return $rows;
            }

            $ipdFields   = $this->db->getFieldNames('ipd_master') ?? [];
            $ipdFieldSet = array_flip($ipdFields);
            if (! isset($ipdFieldSet['p_id']) || ! isset($ipdFieldSet['ipd_status'])) {
                return $rows;
            }

            $ipdSelectCols = [];
            foreach (['id', 'ipd_code', 'p_id', 'register_date', 'discharge_date', 'ipd_status'] as $col) {
                if (isset($ipdFieldSet[$col])) {
                    $ipdSelectCols[] = $col;
                }
            }
            $ipdSelect = implode(', ', $ipdSelectCols);
            $hasIpdId  = isset($ipdFieldSet['id']);

            // Prepare patient_master metadata once (strictly using p_fname, never p_lname)
            $hasPatientMaster = $this->db->tableExists('patient_master');
            $pmFieldSet       = $hasPatientMaster ? array_flip($this->db->getFieldNames('patient_master') ?? []) : [];
            $pmHasId          = isset($pmFieldSet['id']);
            $pmHasUhid        = isset($pmFieldSet['p_code']);
            $pmHasName        = isset($pmFieldSet['p_fname']);
            $pmAbhaCols       = array_values(array_filter(['abha_id', 'abha_number', 'abha_no', 'health_id'], static fn ($c) => isset($pmFieldSet[$c])));
            $pmMobileCols     = array_values(array_filter(['mphone1', 'mobile', 'phone'], static fn ($c) => isset($pmFieldSet[$c])));

            $formatDate = static function ($raw): string {
                $s = trim((string) ($raw ?? ''));
                if ($s === '' || str_starts_with($s, '0000-00-00')) {
                    return '';
                }
                if (preg_match('/^\d{4}-\d{2}-\d{2}/', $s)) {
                    return substr($s, 0, 10);
                }
                $ts = strtotime($s);

                return $ts !== false ? date('Y-m-d', $ts) : '';
            };

            $ipdByCodeCache  = [];
            $patientIdCache  = [];
            $patientBasicsCache = [];

            $findPatientBasicsByPid = function (int $pid) use (&$patientBasicsCache, $hasPatientMaster, $pmHasId, $pmHasUhid, $pmHasName, $pmAbhaCols): array {
                if ($pid <= 0 || ! $hasPatientMaster || ! $pmHasId) {
                    return ['uhid' => '', 'name' => '', 'abha' => ''];
                }
                if (array_key_exists($pid, $patientBasicsCache)) {
                    return $patientBasicsCache[$pid];
                }
                $cols = ['id'];
                if ($pmHasUhid) {
                    $cols[] = 'p_code';
                }
                if ($pmHasName) {
                    $cols[] = 'p_fname';
                }
                foreach ($pmAbhaCols as $ac) {
                    $cols[] = $ac;
                }
                $pRow = $this->db->table('patient_master')->select(implode(', ', array_unique($cols)))->where('id', $pid)->limit(1)->get()->getRowArray();
                $abhaVal = '';
                if (is_array($pRow)) {
                    foreach ($pmAbhaCols as $ac) {
                        $v = trim((string) ($pRow[$ac] ?? ''));
                        if ($v !== '') {
                            $abhaVal = $v;
                            break;
                        }
                    }
                }
                $patientBasicsCache[$pid] = [
                    'uhid' => trim((string) ($pRow['p_code'] ?? '')),
                    'name' => trim((string) ($pRow['p_fname'] ?? '')),
                    'abha' => $abhaVal,
                ];

                return $patientBasicsCache[$pid];
            };

            $findIpdByCode = function (string $code) use (&$ipdByCodeCache, $ipdSelect, $ipdFieldSet, $hasIpdId): ?array {
                if ($code === '' || ! isset($ipdFieldSet['ipd_code'])) {
                    return null;
                }
                if (array_key_exists($code, $ipdByCodeCache)) {
                    return $ipdByCodeCache[$code];
                }
                $qb = $this->db->table('ipd_master')->select($ipdSelect)->where('ipd_code', $code);
                if ($hasIpdId) {
                    $qb->orderBy('id', 'DESC');
                }
                $found                  = $qb->limit(1)->get()->getRowArray();
                $ipdByCodeCache[$code]  = is_array($found) ? $found : null;

                return $ipdByCodeCache[$code];
            };

            $resolvePatientId = function (array $row) use (
                &$patientIdCache,
                $hasPatientMaster,
                $pmHasId,
                $pmHasUhid,
                $pmHasName,
                $pmAbhaCols,
                $pmMobileCols
            ): int {
                if (! $hasPatientMaster || ! $pmHasId) {
                    return 0;
                }

                $uhid   = trim((string) ($row['hmis_patient_uhid'] ?? $row['uhid'] ?? $row['p_code'] ?? ''));
                $abha   = trim((string) ($row['abha_number'] ?? $row['abha_id'] ?? ''));
                $mobile = trim((string) ($row['patient_mobile'] ?? $row['mobile'] ?? ''));
                $name   = trim((string) ($row['patient_name'] ?? $row['beneficiary_name'] ?? ''));

                $cacheKey = strtolower($uhid . '|' . $abha . '|' . $mobile . '|' . $name);
                if (array_key_exists($cacheKey, $patientIdCache)) {
                    return $patientIdCache[$cacheKey];
                }

                $abhaDigits   = preg_replace('/\D+/', '', $abha) ?? '';
                $mobileDigits = preg_replace('/\D+/', '', $mobile) ?? '';

                $lookupId = function (callable $applyWhere): int {
                    $qb = $this->db->table('patient_master')->select('id');
                    $applyWhere($qb);
                    $res = $qb->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();

                    return is_array($res) ? (int) ($res['id'] ?? 0) : 0;
                };

                $pid = 0;

                // Priority 1: p_code = $uhid (excluding placeholder PAT-...)
                if ($pid <= 0 && $uhid !== '' && ! preg_match('/^PAT-/i', $uhid) && $pmHasUhid) {
                    $pid = $lookupId(static function ($qb) use ($uhid): void {
                        $qb->where('p_code', $uhid);
                    });
                }

                // Priority 2: ABHA exact or REPLACE(col, '-', '') = $abhaDigits
                if ($pid <= 0 && strlen($abhaDigits) >= 10 && $pmAbhaCols !== []) {
                    $pid = $lookupId(static function ($qb) use ($pmAbhaCols, $abha, $abhaDigits): void {
                        $qb->groupStart();
                        foreach ($pmAbhaCols as $idx => $col) {
                            if ($idx === 0) {
                                $qb->where($col, $abha);
                            } else {
                                $qb->orWhere($col, $abha);
                            }
                            $qb->orWhere("REPLACE({$col}, '-', '')", $abhaDigits);
                        }
                        $qb->groupEnd();
                    });
                }

                // Priority 3: mobile match (>= 10 digits)
                if ($pid <= 0 && strlen($mobileDigits) >= 10 && $pmMobileCols !== []) {
                    $last10 = substr($mobileDigits, -10);
                    $pid    = $lookupId(static function ($qb) use ($pmMobileCols, $mobile, $mobileDigits, $last10): void {
                        $qb->groupStart();
                        foreach ($pmMobileCols as $idx => $col) {
                            if ($idx === 0) {
                                $qb->where($col, $mobile);
                            } else {
                                $qb->orWhere($col, $mobile);
                            }
                            if ($mobileDigits !== $mobile) {
                                $qb->orWhere($col, $mobileDigits);
                            }
                            if ($last10 !== $mobile && $last10 !== $mobileDigits) {
                                $qb->orWhere($col, $last10);
                            }
                        }
                        $qb->groupEnd();
                    });
                }

                // Priority 4: LOWER(TRIM(p_fname)) = LOWER($name)
                if ($pid <= 0 && $name !== '' && $pmHasName) {
                    $lowerName = function_exists('mb_strtolower') ? mb_strtolower($name) : strtolower($name);
                    $pid       = $lookupId(static function ($qb) use ($lowerName): void {
                        $qb->where('LOWER(TRIM(p_fname))', $lowerName);
                    });
                }

                // Priority 5: match member_id / policy_no in organization_case_master to recover p_id
                if ($pid <= 0 && $this->db->tableExists('organization_case_master')) {
                    $memberId = trim((string) ($row['member_id'] ?? $row['pmjay_id'] ?? $row['beneficiary_id'] ?? ''));
                    $policyNo = trim((string) ($row['policy_no'] ?? $row['policy_number'] ?? ''));
                    if ($memberId !== '' || $policyNo !== '') {
                        try {
                            $ocQb = $this->db->table('organization_case_master')->select('p_id');
                            $ocQb->groupStart();
                            if ($memberId !== '') {
                                $ocQb->where('insurance_no_1', $memberId);
                            }
                            if ($policyNo !== '') {
                                if ($memberId !== '') {
                                    $ocQb->orWhere('insurance_no', $policyNo);
                                } else {
                                    $ocQb->where('insurance_no', $policyNo);
                                }
                            }
                            $ocQb->groupEnd();
                            $ocRow = $ocQb->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();
                            if (is_array($ocRow) && ! empty($ocRow['p_id'])) {
                                $pid = (int) $ocRow['p_id'];
                            }
                        } catch (\Throwable $e) {
                            // Non-fatal
                        }
                    }
                }

                $patientIdCache[$cacheKey] = $pid;

                return $pid;
            };

            foreach ($rows as $idx => $row) {
                if (! is_array($row)) {
                    continue;
                }

                $ipdRow      = null;
                $rowIpdCode  = trim((string) ($row['ipd_no'] ?? $row['ipd_admission_number'] ?? $row['ipd_code'] ?? ''));
                $pId         = 0;

                if ($rowIpdCode !== '') {
                    $ipdRow = $findIpdByCode($rowIpdCode);
                    if (is_array($ipdRow)) {
                        $pId = (int) ($ipdRow['p_id'] ?? 0);
                    }
                }

                if ($ipdRow === null) {
                    $pId = $resolvePatientId($row);
                    if ($pId > 0) {
                        // a) Active current admission (ipd_status = 0)
                        $qbActive = $this->db->table('ipd_master')
                            ->select($ipdSelect)
                            ->where('p_id', $pId)
                            ->where('ipd_status', 0);
                        if ($hasIpdId) {
                            $qbActive->orderBy('id', 'DESC');
                        }
                        $activeRow = $qbActive->limit(1)->get()->getRowArray();

                        if (is_array($activeRow)) {
                            $ipdRow = $activeRow;
                        } else {
                            // b) Discharged admission (ipd_status = 1) when Bridge already has discharge_date or ipd_admission_number
                            $hasBridgeDischarge = $formatDate($row['discharge_date'] ?? '') !== '';
                            $hasBridgeIpdRef    = trim((string) ($row['ipd_admission_number'] ?? $row['ipd_no'] ?? '')) !== '';

                            if ($hasBridgeDischarge || $hasBridgeIpdRef) {
                                $qbDis = $this->db->table('ipd_master')
                                    ->select($ipdSelect)
                                    ->where('p_id', $pId)
                                    ->where('ipd_status', 1);

                                $createdDate = $formatDate($row['created_at'] ?? '');
                                if ($createdDate !== '' && isset($ipdFieldSet['register_date'])) {
                                    $cutoffTs = strtotime($createdDate . ' -7 days');
                                    if ($cutoffTs !== false) {
                                        $qbDis->where('DATE(register_date) >=', date('Y-m-d', $cutoffTs));
                                    }
                                }

                                if ($hasIpdId) {
                                    $qbDis->orderBy('id', 'DESC');
                                }
                                $disRow = $qbDis->limit(1)->get()->getRowArray();
                                if (is_array($disRow)) {
                                    $ipdRow = $disRow;
                                }
                            }
                        }
                    }
                }

                // Backfill authoritative HMIS UHID, Full Name (p_fname) & ABHA into Patient column
                if ($pId <= 0 && ! empty($row['hmis_org_case']['p_id'])) {
                    $pId = (int) $row['hmis_org_case']['p_id'];
                }
                if ($pId > 0) {
                    $basics  = $findPatientBasicsByPid($pId);
                    $curUhid = trim((string) ($row['uhid'] ?? ''));
                    if ($basics['uhid'] !== '' && ($curUhid === '' || stripos($curUhid, 'PAT-') === 0)) {
                        $row['uhid']              = $basics['uhid'];
                        $row['hmis_patient_uhid'] = $basics['uhid'];
                    }
                    $curName = trim((string) ($row['patient_name'] ?? $row['beneficiary_name'] ?? ''));
                    if ($basics['name'] !== '' && ($curName === '' || stripos($curName, 'unknown') === 0)) {
                        $row['patient_name']     = $basics['name'];
                        $row['beneficiary_name'] = $basics['name'];
                    }
                    $curAbha = trim((string) ($row['abha_number'] ?? ''));
                    if ($basics['abha'] !== '' && $curAbha === '') {
                        $row['abha_number'] = $basics['abha'];
                    }
                }

                if ($ipdRow !== null) {
                    $ipdStatus = (int) ($ipdRow['ipd_status'] ?? 0);
                    $ipdCode   = trim((string) ($ipdRow['ipd_code'] ?? ''));

                    if ($ipdStatus === 0) {
                        $row['admission_state']       = 'admitted';
                        $row['admission_state_label'] = 'ADMITTED';
                        $regDate                      = $formatDate($ipdRow['register_date'] ?? '');
                        if ($regDate !== '') {
                            $row['admission_state_date'] = $regDate;
                        }
                        if ($ipdCode !== '') {
                            $row['ipd_no'] = $ipdCode;
                        }
                    } else {
                        $row['admission_state']       = 'discharged';
                        $row['admission_state_label'] = 'DISCHARGED';
                        $disDate                      = $formatDate($ipdRow['discharge_date'] ?? '');
                        if ($disDate !== '') {
                            $row['admission_state_date'] = $disDate;
                        }
                        if ($ipdCode !== '') {
                            $row['ipd_no'] = $ipdCode;
                        }
                    }
                } else {
                    // NO IPD found in HMIS: never leave admission_state = 'admitted'
                    $bridgeState = strtolower(trim((string) ($row['admission_state'] ?? '')));
                    $plannedDate = $formatDate(
                        $row['admission_date']
                        ?? $row['expected_admission_date']
                        ?? $row['admission_state_date']
                        ?? ''
                    );

                    if (in_array($bridgeState, ['admitted', 'planned'], true) && $plannedDate !== '') {
                        $row['admission_state']       = 'planned';
                        $row['admission_state_label'] = 'PLANNED';
                        $row['admission_state_date']  = $plannedDate;
                    } else {
                        $row['admission_state']       = 'not_admitted';
                        $row['admission_state_label'] = 'NOT ADMITTED';
                    }
                }

                $rows[$idx] = $row;
            }
        } catch (\Throwable $e) {
            log_message('debug', '[NhcxWorkspace::reconcileAdmissionStatesWithHmis] Skipped reconciliation: {msg}', [
                'msg' => $e->getMessage(),
            ]);
        }

        return $rows;
    }

    /**
     * Enriches a Bridge /snapshot payload with matching HMIS patient_master data
     * (strictly using patient_master.p_fname; never referencing p_lname).
     *
     * @param array<string, mixed> $decoded
     * @return array<string, mixed>
     */
    private function enrichSnapshotWithHmisPatient(array $decoded): array
    {
        try {
            if (! $this->db || ! $this->db->tableExists('patient_master')) {
                return $decoded;
            }

            $source = (isset($decoded['claim']) && is_array($decoded['claim'])) ? $decoded['claim'] : $decoded;

            $uhid   = trim((string) ($source['hmis_patient_uhid'] ?? $source['uhid'] ?? $decoded['hmis_patient_uhid'] ?? $decoded['uhid'] ?? ''));
            $abha   = trim((string) ($source['abha_number'] ?? $source['abha_id'] ?? $decoded['abha_number'] ?? ''));
            $mobile = trim((string) ($source['patient_mobile'] ?? $source['mobile'] ?? $decoded['patient_mobile'] ?? $decoded['mobile'] ?? ''));
            $name   = trim((string) ($source['beneficiary_name'] ?? $source['patient_name'] ?? $decoded['beneficiary_name'] ?? $decoded['patient_name'] ?? ''));

            $abhaDigits   = preg_replace('/\D+/', '', $abha) ?? '';
            $mobileDigits = preg_replace('/\D+/', '', $mobile) ?? '';

            $fields    = $this->db->getFieldNames('patient_master') ?? [];
            $fieldSet  = array_flip($fields);
            $selectMap = [];

            $pickExisting = static function (array $candidates) use ($fieldSet, &$selectMap): array {
                $found = [];
                foreach ($candidates as $col) {
                    if (isset($fieldSet[$col])) {
                        $found[]         = $col;
                        $selectMap[$col] = true;
                    }
                }

                return $found;
            };

            $idCols      = $pickExisting(['id']);
            $uhidCols    = $pickExisting(['p_code']);
            $nameCols    = $pickExisting(['p_fname']);
            $abhaCols    = $pickExisting(['abha_id', 'abha_number', 'abha_no', 'health_id']);
            $mobileCols  = $pickExisting(['mphone1', 'mobile', 'phone']);
            $genderCols  = $pickExisting(['gender', 'xgender']);
            $dobCols     = $pickExisting(['dob']);
            $addressCols = $pickExisting(['add1', 'add2', 'city', 'state', 'zip']);

            if ($selectMap === []) {
                return $decoded;
            }

            $selectList = implode(', ', array_keys($selectMap));
            $hasId      = $idCols !== [];
            $matchedRow = null;

            $runLookup = function (callable $applyWhere) use ($selectList, $hasId): ?array {
                $builder = $this->db->table('patient_master')->select($selectList);
                $applyWhere($builder);
                if ($hasId) {
                    $builder->orderBy('id', 'DESC');
                }
                $row = $builder->limit(1)->get()->getRowArray();

                return is_array($row) ? $row : null;
            };

            // Priority 1: p_code = $uhid (when non-empty and not PAT-...)
            if ($matchedRow === null && $uhid !== '' && ! preg_match('/^PAT-/i', $uhid) && $uhidCols !== []) {
                $matchedRow = $runLookup(static function ($builder) use ($uhid): void {
                    $builder->where('p_code', $uhid);
                });
            }

            // Priority 2: ABHA column matches $abha or REPLACE(abha_col, '-', '') = $abhaDigits (>= 10 digits)
            if ($matchedRow === null && strlen($abhaDigits) >= 10 && $abhaCols !== []) {
                $matchedRow = $runLookup(static function ($builder) use ($abhaCols, $abha, $abhaDigits): void {
                    $builder->groupStart();
                    foreach ($abhaCols as $idx => $col) {
                        if ($idx === 0) {
                            $builder->where($col, $abha);
                        } else {
                            $builder->orWhere($col, $abha);
                        }
                        $builder->orWhere("REPLACE({$col}, '-', '')", $abhaDigits);
                    }
                    $builder->groupEnd();
                });
            }

            // Priority 3: mobile column matches $mobile (>= 10 digits)
            if ($matchedRow === null && strlen($mobileDigits) >= 10 && $mobileCols !== []) {
                $last10     = substr($mobileDigits, -10);
                $matchedRow = $runLookup(static function ($builder) use ($mobileCols, $mobile, $mobileDigits, $last10): void {
                    $builder->groupStart();
                    foreach ($mobileCols as $idx => $col) {
                        if ($idx === 0) {
                            $builder->where($col, $mobile);
                        } else {
                            $builder->orWhere($col, $mobile);
                        }
                        if ($mobileDigits !== $mobile) {
                            $builder->orWhere($col, $mobileDigits);
                        }
                        if ($last10 !== $mobile && $last10 !== $mobileDigits) {
                            $builder->orWhere($col, $last10);
                        }
                    }
                    $builder->groupEnd();
                });
            }

            // Priority 4: LOWER(TRIM(p_fname)) = LOWER($name)
            if ($matchedRow === null && $name !== '' && $nameCols !== []) {
                $lowerName  = function_exists('mb_strtolower') ? mb_strtolower($name) : strtolower($name);
                $matchedRow = $runLookup(static function ($builder) use ($lowerName): void {
                    $builder->where('LOWER(TRIM(p_fname))', $lowerName);
                });
            }

            if ($matchedRow === null) {
                return $decoded;
            }

            $hmisAbha = '';
            foreach ($abhaCols as $col) {
                $v = trim((string) ($matchedRow[$col] ?? ''));
                if ($v !== '') {
                    $hmisAbha = $v;
                    break;
                }
            }

            $hmisMobile = '';
            foreach ($mobileCols as $col) {
                $v = trim((string) ($matchedRow[$col] ?? ''));
                if ($v !== '') {
                    $hmisMobile = $v;
                    break;
                }
            }

            $genderRaw = '';
            if (in_array('xgender', $genderCols, true) && trim((string) ($matchedRow['xgender'] ?? '')) !== '') {
                $genderRaw = trim((string) $matchedRow['xgender']);
            } elseif (in_array('gender', $genderCols, true)) {
                $genderRaw = trim((string) ($matchedRow['gender'] ?? ''));
            }
            $hmisGender = $this->normalizeFhirGender($genderRaw);

            $hmisDob = '';
            if (in_array('dob', $dobCols, true)) {
                $rawDob = trim((string) ($matchedRow['dob'] ?? ''));
                if ($rawDob !== '' && ! str_starts_with($rawDob, '0000-00-00')) {
                    if (preg_match('/^\d{4}-\d{2}-\d{2}/', $rawDob)) {
                        $hmisDob = substr($rawDob, 0, 10);
                    } else {
                        $ts = strtotime($rawDob);
                        if ($ts !== false) {
                            $hmisDob = date('Y-m-d', $ts);
                        }
                    }
                }
            }

            $addrParts = [];
            foreach ($addressCols as $col) {
                $v = trim((string) ($matchedRow[$col] ?? ''));
                if ($v !== '') {
                    $addrParts[] = $v;
                }
            }

            $hmisPatient = [
                'id'          => (int) ($matchedRow['id'] ?? 0),
                'uhid'        => trim((string) ($matchedRow['p_code'] ?? '')),
                'name'        => trim((string) ($matchedRow['p_fname'] ?? '')),
                'gender'      => $hmisGender,
                'dob'         => $hmisDob,
                'abha_number' => $hmisAbha,
                'mobile'      => $hmisMobile,
                'address'     => implode(', ', $addrParts),
            ];

            $decoded['hmis_patient'] = $hmisPatient;

            if (isset($decoded['claim']) && is_array($decoded['claim'])) {
                $fillMap = [
                    'beneficiary_name'  => $hmisPatient['name'],
                    'patient_gender'    => $hmisPatient['gender'],
                    'patient_dob'       => $hmisPatient['dob'],
                    'abha_number'       => $hmisPatient['abha_number'],
                    'patient_mobile'    => $hmisPatient['mobile'],
                    'patient_address'   => $hmisPatient['address'],
                    'hmis_patient_uhid' => $hmisPatient['uhid'],
                ];

                foreach ($fillMap as $claimKey => $hmisVal) {
                    if ($hmisVal === '') {
                        continue;
                    }
                    $existing = $decoded['claim'][$claimKey] ?? null;
                    $existingTrim = trim((string) $existing);
                    $isMissingOrUnknown = ($existing === null || $existingTrim === '');
                    if (! $isMissingOrUnknown && $claimKey === 'patient_gender') {
                        $isMissingOrUnknown = ($this->normalizeFhirGender($existingTrim) === '');
                    }
                    if ($isMissingOrUnknown) {
                        $decoded['claim'][$claimKey] = $hmisVal;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('debug', '[NhcxWorkspace::enrichSnapshotWithHmisPatient] Skipped enrichment: {msg}', [
                'msg' => $e->getMessage(),
            ]);
        }

        return $decoded;
    }

    /**
     * Normalizes legacy numeric or shorthand gender values from patient_master.
     */
    private function normalizeGender(string $raw): string
    {
        $v = strtolower(trim($raw));
        if ($v === '' || $v === '0') {
            return '';
        }
        if (in_array($v, ['1', 'm', 'male'], true)) {
            return 'Male';
        }
        if (in_array($v, ['2', 'f', 'female'], true)) {
            return 'Female';
        }
        if (in_array($v, ['3', 'o', 'other', 'others', 't', 'transgender'], true)) {
            return 'Other';
        }

        return ucfirst($v);
    }

    /**
     * Trims and URL-encodes a case identifier segment so both numeric and
     * non-numeric IDs (e.g. eligible case IDs, UUIDs) proxy safely.
     */
    private function encodeCaseId(string $id): ?string
    {
        $clean = trim($id);
        if ($clean === '' || ! preg_match('/^[A-Za-z0-9_-]{1,64}$/', $clean)) {
            return null;
        }

        return rawurlencode($clean);
    }

    /**
     * Formats upstream response as JSON and attaches refreshed X-CSRF-TOKEN header
     * so csrf-guard.js stays synchronized across SPA requests.
     *
     * When upstream returns 4xx/5xx with an empty or non-JSON body, returns a
     * structured JSON error object (never leaking credentials).
     */
    private function buildProxyResponse(int $statusCode, string $body, string $path = ''): ResponseInterface
    {
        $httpCode = $statusCode > 0 ? $statusCode : 502;
        $trimmed  = trim($body);
        $decoded  = $trimmed !== '' ? json_decode($trimmed, true) : null;
        $isJson   = is_array($decoded);

        if ($httpCode >= 400) {
            log_message('warning', '[NhcxWorkspace::buildProxyResponse] Upstream HTTP {code} on {path} (json={isJson})', [
                'code'   => $httpCode,
                'path'   => $path !== '' ? $path : 'unknown',
                'isJson' => $isJson ? 'yes' : 'no',
            ]);

            if (! $isJson) {
                $detail = $httpCode === 404
                    ? 'Requested NHCX case or endpoint was not found on ABDM Bridge (HTTP 404).'
                    : 'ABDM Bridge returned HTTP ' . $httpCode . '.';

                return $this->response
                    ->setStatusCode($httpCode)
                    ->setHeader(csrf_header(), csrf_hash())
                    ->setJSON([
                        'status'          => 'error',
                        'message'         => $detail,
                        'upstream_status' => $httpCode,
                        'csrf_hash'       => csrf_hash(),
                    ]);
            }

            if (! isset($decoded['status'])) {
                $decoded['status'] = 'error';
            }
            if (! isset($decoded['message']) || trim((string) $decoded['message']) === '') {
                $decoded['message'] = 'ABDM Bridge returned HTTP ' . $httpCode . '.';
            }
            $decoded['upstream_status'] = $httpCode;

            return $this->response
                ->setStatusCode($httpCode)
                ->setHeader(csrf_header(), csrf_hash())
                ->setJSON($decoded);
        }

        $freshCsrf = csrf_hash();
        $response = $this->response
            ->setStatusCode($httpCode)
            ->setHeader(csrf_header(), $freshCsrf)
            ->setContentType('application/json');

        if ($trimmed === '') {
            return $response->setBody(json_encode(['status' => 'ok', 'csrf_hash' => $freshCsrf]));
        }

        if ($isJson) {
            $decoded['csrf_hash'] = $freshCsrf;
            $reEncoded = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($reEncoded !== false) {
                return $response->setBody($reEncoded);
            }
        }

        return $response->setBody($body);
    }

    private function jsonError(int $statusCode, string $message): ResponseInterface
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setHeader(csrf_header(), csrf_hash())
            ->setJSON([
                'status'    => 'error',
                'message'   => $message,
                'csrf_hash' => csrf_hash(),
            ]);
    }

    /**
     * Reads JSON request body (falling back to POST form fields) and strips CI4 CSRF keys.
     *
     * @return array<string, mixed>
     */
    private function readRequestPayload(): array
    {
        $raw = trim((string) $this->request->getBody());
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $this->stripCsrfFields($decoded);
            }
        }

        $post = $this->request->getPost();
        if (is_array($post) && $post !== []) {
            return $this->stripCsrfFields($post);
        }

        return [];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function stripCsrfFields(array $data): array
    {
        unset($data['csrf_test_name'], $data[csrf_token()]);

        return $data;
    }

    /**
     * Flattens nested array POST fields into bracket-notation keys required by cURL multipart.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private function flattenMultipartFields(array $fields, string $prefix = ''): array
    {
        $out = [];
        foreach ($fields as $key => $value) {
            $fullKey = $prefix === '' ? (string) $key : $prefix . '[' . $key . ']';
            if (is_array($value)) {
                $out += $this->flattenMultipartFields($value, $fullKey);
            } elseif ($value !== null) {
                $out[$fullKey] = (string) $value;
            }
        }

        return $out;
    }

    /**
     * Resolves ABDM Bridge origin URL, Bearer token, and SSL verify flag from
     * hospital_setting DB (authoritative), .env, and Config\AbdmConnector.
     *
     * @return array{origin: string, token: string, ssl_verify: bool}
     */
    private function resolveBridgeConfig(): array
    {
        $dbSettings = $this->loadBridgeDbSettings([
            'EATRIA_BRIDGE_URL',
            'EATRIA_BRIDGE_TOKEN',
            'ABDM_BRIDGE_URL',
            'ABDM_BRIDGE_TOKEN',
            'ABDM_BRIDGE_SSL_VERIFY',
        ]);

        $rawUrl = trim((string) (
            ($dbSettings['EATRIA_BRIDGE_URL'] ?? '') !== '' ? $dbSettings['EATRIA_BRIDGE_URL'] : (
                ($dbSettings['ABDM_BRIDGE_URL'] ?? '') !== '' ? $dbSettings['ABDM_BRIDGE_URL'] : (
                    trim((string) env('ABDM_BRIDGE_URL', '')) !== '' ? env('ABDM_BRIDGE_URL', '') : (
                        trim((string) env('EATRIA_BRIDGE_URL', '')) !== '' ? env('EATRIA_BRIDGE_URL', '') : (
                            config('AbdmConnector')->eatriaBridgeUrl ?? 'https://abdm-bridge.e-atria.in'
                        )
                    )
                )
            )
        ));

        $origin = $this->extractOrigin($rawUrl);

        $rawToken = trim((string) (
            ($dbSettings['EATRIA_BRIDGE_TOKEN'] ?? '') !== '' ? $dbSettings['EATRIA_BRIDGE_TOKEN'] : (
                ($dbSettings['ABDM_BRIDGE_TOKEN'] ?? '') !== '' ? $dbSettings['ABDM_BRIDGE_TOKEN'] : (
                    trim((string) env('ABDM_BRIDGE_TOKEN', '')) !== '' ? env('ABDM_BRIDGE_TOKEN', '') : (
                        trim((string) env('EATRIA_BRIDGE_TOKEN', '')) !== '' ? env('EATRIA_BRIDGE_TOKEN', '') : (
                            config('AbdmConnector')->eatriaBridgeToken ?? ''
                        )
                    )
                )
            )
        ));

        $token = preg_replace('/^Bearer\s+/i', '', trim($rawToken)) ?? '';

        $sslVerify = true;
        $sslRaw    = $dbSettings['ABDM_BRIDGE_SSL_VERIFY'] ?? (string) env('ABDM_BRIDGE_SSL_VERIFY', '');
        if (trim($sslRaw) !== '') {
            $val       = strtolower(trim($sslRaw));
            $sslVerify = ! in_array($val, ['0', 'false', 'off', 'no'], true);
        }

        return [
            'origin'     => $origin,
            'token'      => trim($token),
            'ssl_verify' => $sslVerify,
        ];
    }

    /**
     * @param list<string> $keys
     * @return array<string, string>
     */
    private function loadBridgeDbSettings(array $keys): array
    {
        $result = [];
        try {
            if (! $this->db || ! $this->db->tableExists('hospital_setting')) {
                return $result;
            }

            $fields   = $this->db->getFieldNames('hospital_setting') ?? [];
            $orderCol = in_array('id', $fields, true) ? 'id' : (in_array('s_id', $fields, true) ? 's_id' : null);

            $builder = $this->db->table('hospital_setting')
                ->select('s_name, s_value')
                ->whereIn('s_name', $keys);

            if ($orderCol !== null) {
                $builder->orderBy($orderCol, 'DESC');
            }

            foreach ($builder->get()->getResultArray() as $row) {
                $k = trim((string) ($row['s_name'] ?? ''));
                if ($k !== '' && ! array_key_exists($k, $result)) {
                    $result[$k] = trim((string) ($row['s_value'] ?? ''));
                }
            }
        } catch (\Throwable $e) {
            // Fall back cleanly to .env / Config
        }

        return $result;
    }

    /**
     * Extracts scheme + host (+ optional port) so we always call
     * <origin>/api/v3/nhcx/* regardless of whether the configured URL
     * includes /api or /api/v1/bridge.
     */
    private function extractOrigin(string $rawUrl): string
    {
        $parts = parse_url($rawUrl);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return 'https://abdm-bridge.e-atria.in';
        }

        $origin = $parts['scheme'] . '://' . $parts['host'];
        if (! empty($parts['port'])) {
            $origin .= ':' . (int) $parts['port'];
        }

        return rtrim($origin, '/');
    }
}
