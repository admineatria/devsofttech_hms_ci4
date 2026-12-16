<?php

namespace App\Controllers;

use App\Libraries\ClinicalAuditTrail;

class NabhIms extends BaseController
{
    private function ensureNabhAccess()
    {
        if (! function_exists('auth') || ! auth()->loggedIn()) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(401)->setBody('Unauthorized');
            }

            return redirect()->to(base_url('login'));
        }

        $user = auth()->user();
        $allowed = false;

        if ($user && method_exists($user, 'inGroup') && $user->inGroup('superadmin', 'admin', 'developer')) {
            $allowed = true;
        }

        if (! $allowed && $user && method_exists($user, 'can')) {
            $allowed = $user->can('reports.nabh_audit.view')
                || $user->can('reports.access')
                || $user->can('reports.*')
                || $user->can('admin.access')
                || $user->can('admin.settings');
        }

        if (! $allowed) {
            return $this->response->setStatusCode(403)->setBody('Access denied: NABH / MRD governance permission required.');
        }

        return null;
    }

    /**
     * IMS.4a & IMS.4b — Clinical Audit Trail (SHA-256 Tamper Check) & Record Access Log Viewer.
     */
    public function audit_trail()
    {
        return $this->auditTrail();
    }

    public function audit_trail_data()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        if (! $this->db->tableExists('clinical_audit_trail')) {
            return $this->response->setJSON(['ok' => 1, 'rows' => [], 'summary' => ['total' => 0, 'valid' => 0, 'tampered' => 0]]);
        }

        $module = trim((string) $this->request->getGet('module'));
        $recordId = trim((string) $this->request->getGet('record_id'));
        $fromDate = trim((string) $this->request->getGet('from_date'));
        $toDate = trim((string) $this->request->getGet('to_date'));
        $limit = min(500, max(20, (int) ($this->request->getGet('limit') ?? 150)));

        $builder = $this->db->table('clinical_audit_trail');
        if ($module !== '' && $module !== 'all') {
            $builder->where('module', $module);
        }
        if ($recordId !== '') {
            $builder->where('record_id', $recordId);
        }
        if ($fromDate !== '') {
            $builder->where('action_at >=', $fromDate . ' 00:00:00');
        }
        if ($toDate !== '') {
            $builder->where('action_at <=', $toDate . ' 23:59:59');
        }

        $rows = $builder->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
        $auditLib = new ClinicalAuditTrail();

        $valid = 0;
        $tampered = 0;
        foreach ($rows as &$r) {
            $ok = $auditLib->verifyRowHash($r);
            $r['hash_valid'] = $ok ? 1 : 0;
            if ($ok) {
                $valid++;
            } else {
                $tampered++;
            }
        }
        unset($r);

        return $this->response->setJSON([
            'ok' => 1,
            'rows' => $rows,
            'summary' => [
                'total' => count($rows),
                'valid' => $valid,
                'tampered' => $tampered,
            ],
        ]);
    }

    public function access_log_data()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        if (! $this->db->tableExists('clinical_record_access_log')) {
            return $this->response->setJSON(['ok' => 1, 'rows' => []]);
        }

        $uhid = trim((string) $this->request->getGet('uhid'));
        $action = trim((string) $this->request->getGet('action'));
        $fromDate = trim((string) $this->request->getGet('from_date'));
        $toDate = trim((string) $this->request->getGet('to_date'));
        $limit = min(500, max(20, (int) ($this->request->getGet('limit') ?? 150)));

        $builder = $this->db->table('clinical_record_access_log');
        if ($uhid !== '') {
            $builder->like('uhid', $uhid);
        }
        if ($action !== '' && $action !== 'all') {
            $builder->where('action', $action);
        }
        if ($fromDate !== '') {
            $builder->where('accessed_at >=', $fromDate . ' 00:00:00');
        }
        if ($toDate !== '') {
            $builder->where('accessed_at <=', $toDate . ' 23:59:59');
        }

        $rows = $builder->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();

        return $this->response->setJSON([
            'ok' => 1,
            'rows' => $rows,
        ]);
    }

    public function auditTrail()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }

        if (! $this->request->isAJAX()) {
            return view('welcome_message', [
                'initial_route' => base_url('nabh-ims/audit-trail'),
                'initial_title' => 'NABH Audit Trail & Access Log',
            ]);
        }

        $activeTab = trim((string) ($this->request->getGet('tab') ?? 'audit'));
        if (! in_array($activeTab, ['audit', 'access'], true)) {
            $activeTab = 'audit';
        }

        $module = trim((string) ($this->request->getGet('module') ?? ''));
        $recordId = trim((string) ($this->request->getGet('record_id') ?? ''));
        $userId = trim((string) ($this->request->getGet('user_id') ?? ''));
        $uhid = trim((string) ($this->request->getGet('uhid') ?? ''));
        $actionFilter = trim((string) ($this->request->getGet('action') ?? ''));
        $dateFrom = trim((string) ($this->request->getGet('date_from') ?? date('Y-m-d', strtotime('-7 days'))));
        $dateTo = trim((string) ($this->request->getGet('date_to') ?? date('Y-m-d')));
        $limit = (int) ($this->request->getGet('limit') ?? 100);
        if (! in_array($limit, [50, 100, 250, 500], true)) {
            $limit = 100;
        }

        $auditTableExists = $this->db->tableExists('clinical_audit_trail');
        $accessTableExists = $this->db->tableExists('clinical_record_access_log');

        $auditRows = [];
        $auditModules = [];
        $validHashCount = 0;
        $tamperedHashCount = 0;

        if ($auditTableExists) {
            $modRows = $this->db->table('clinical_audit_trail')
                ->select('DISTINCT module', false)
                ->orderBy('module', 'ASC')
                ->get()
                ->getResultArray();
            $auditModules = array_values(array_filter(array_column($modRows, 'module')));

            $builder = $this->db->table('clinical_audit_trail');
            if ($module !== '') {
                $builder->where('module', $module);
            }
            if ($recordId !== '') {
                $builder->like('record_id', $recordId);
            }
            if ($userId !== '') {
                $builder->where('user_id', $userId);
            }
            if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
                $builder->where('action_at >=', $dateFrom . ' 00:00:00');
            }
            if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                $builder->where('action_at <=', $dateTo . ' 23:59:59');
            }

            $rawAuditRows = $builder->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();

            $userMap = $this->resolveUserMap(array_column($rawAuditRows, 'user_id'));
            foreach ($rawAuditRows as $row) {
                $hashValid = $this->clinicalAuditTrail->verifyRowHash($row);
                if ($hashValid) {
                    $validHashCount++;
                } else {
                    $tamperedHashCount++;
                }
                $row['hash_valid'] = $hashValid;
                $uidKey = (string) ($row['user_id'] ?? '');
                $row['user_label'] = $userMap[$uidKey] ?? $uidKey;
                $auditRows[] = $row;
            }
        }

        $accessRows = [];
        $accessModules = [];
        if ($accessTableExists) {
            $accModRows = $this->db->table('clinical_record_access_log')
                ->select('DISTINCT module', false)
                ->orderBy('module', 'ASC')
                ->get()
                ->getResultArray();
            $accessModules = array_values(array_filter(array_column($accModRows, 'module')));

            $accBuilder = $this->db->table('clinical_record_access_log');
            if ($module !== '' && $activeTab === 'access') {
                $accBuilder->where('module', $module);
            }
            if ($uhid !== '') {
                $accBuilder->like('uhid', $uhid);
            }
            if ($actionFilter !== '') {
                $accBuilder->where('action', $actionFilter);
            }
            if ($userId !== '') {
                $accBuilder->groupStart()
                    ->where('user_id', $userId)
                    ->orLike('username', $userId)
                    ->groupEnd();
            }
            if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
                $accBuilder->where('accessed_at >=', $dateFrom . ' 00:00:00');
            }
            if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                $accBuilder->where('accessed_at <=', $dateTo . ' 23:59:59');
            }

            $accessRows = $accBuilder->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
        }

        return view('nabh/audit_trail', [
            'active_tab' => $activeTab,
            'audit_table_exists' => $auditTableExists,
            'access_table_exists' => $accessTableExists,
            'audit_rows' => $auditRows,
            'audit_modules' => $auditModules,
            'valid_hash_count' => $validHashCount,
            'tampered_hash_count' => $tamperedHashCount,
            'access_rows' => $accessRows,
            'access_modules' => $accessModules,
            'filters' => [
                'module' => $module,
                'record_id' => $recordId,
                'user_id' => $userId,
                'uhid' => $uhid,
                'action' => $actionFilter,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'limit' => $limit,
            ],
            'idle_logoff_minutes' => (int) hospital_setting_value('HMS_IDLE_LOGOFF_MINUTES', '20'),
        ]);
    }

    /**
     * Full SHA-256 integrity scan across clinical_audit_trail (up to 5,000 latest entries).
     */
    public function verifyAuditIntegrity()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }

        if (! $this->db->tableExists('clinical_audit_trail')) {
            return $this->response->setJSON([
                'ok' => false,
                'message' => 'clinical_audit_trail table not found.',
            ]);
        }

        $rows = $this->db->table('clinical_audit_trail')
            ->orderBy('id', 'DESC')
            ->limit(5000)
            ->get()
            ->getResultArray();

        $total = count($rows);
        $valid = 0;
        $tamperedIds = [];

        foreach ($rows as $row) {
            if ($this->clinicalAuditTrail->verifyRowHash($row)) {
                $valid++;
            } else {
                $tamperedIds[] = (int) ($row['id'] ?? 0);
            }
        }

        return $this->response->setJSON([
            'ok' => true,
            'scanned' => $total,
            'valid' => $valid,
            'tampered' => count($tamperedIds),
            'tampered_ids' => array_slice($tamperedIds, 0, 25),
            'checked_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Map numeric user IDs to display usernames from users table.
     *
     * @param array<int, mixed> $userIds
     * @return array<string, string>
     */
    private function resolveUserMap(array $userIds): array
    {
        $numericIds = [];
        foreach ($userIds as $id) {
            if (is_numeric($id) && (int) $id > 0) {
                $numericIds[] = (int) $id;
            }
        }
        $numericIds = array_values(array_unique($numericIds));

        if (empty($numericIds) || ! $this->db->tableExists('users')) {
            return [];
        }

        $map = [];
        try {
            $users = $this->db->table('users')
                ->select('id, username')
                ->whereIn('id', $numericIds)
                ->get()
                ->getResultArray();
            foreach ($users as $u) {
                $uid = (string) ($u['id'] ?? '');
                $uname = trim((string) ($u['username'] ?? ''));
                $map[$uid] = $uname !== '' ? ($uname . ' (#' . $uid . ')') : ('#' . $uid);
            }
        } catch (\Throwable $e) {
            return [];
        }

        return $map;
    }

    private function currentActorName(): string
    {
        $user = function_exists('auth') ? auth()->user() : null;
        if (! $user) {
            return 'System';
        }
        return trim((string) ($user->username ?? $user->email ?? ('User#' . ($user->id ?? 0))));
    }

    private function currentActorId(): ?int
    {
        $user = function_exists('auth') ? auth()->user() : null;
        return $user ? (int) ($user->id ?? 0) : null;
    }

    private function nowIst(): string
    {
        return \CodeIgniter\I18n\Time::now('Asia/Kolkata')->toDateTimeString();
    }

    private function ensureImsTables(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        try {
            $migration = new \App\Database\Migrations\CreateNabhImsCoreTables();
            $migration->up();
        } catch (\Throwable $e) {
            log_message('warning', 'NabhIms::ensureImsTables skipped: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // STEP 2: IMS.2a / IMS.2b — Consolidated UHID Longitudinal Medical Record
    // =========================================================================

    public function patient_record($patientId = 0)
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        if (! $this->request->isAJAX()) {
            return view('welcome_message', [
                'initial_route' => current_url(),
                'initial_title' => 'Complete Medical Record (UHID)',
            ]);
        }

        $this->ensureImsTables();
        $patientId = (int) $patientId;

        $patient = null;
        $opdVisits = [];
        $ipdAdmissions = [];
        $labReports = [];
        $nabhScans = [];
        $missingSheets = [];
        $timeline = [];
        $missingSheetTableExists = $this->db->tableExists('nabh_missing_sheet_notes');

        if ($patientId > 0 && $this->db->tableExists('patient_master')) {
            $patient = $this->db->table('patient_master')
                ->where('id', $patientId)
                ->get(1)
                ->getRowArray();

            if ($patient) {
                $uhid = (string) ($patient['p_code'] ?? '');
                ClinicalAuditTrail::logRecordAccess('uhid_complete_record', $patientId, $uhid, (string) $patientId, 'view');

                // 1. OPD Visits
                if ($this->db->tableExists('opd_master')) {
                    $opdVisits = $this->db->table('opd_master')
                        ->select('opd_id, opd_code, apointment_date, doc_name, doc_spec, opd_status')
                        ->where('p_id', $patientId)
                        ->orderBy('opd_id', 'DESC')
                        ->limit(150)
                        ->get()
                        ->getResultArray();

                    foreach ($opdVisits as $o) {
                        $statusInt = (int) ($o['opd_status'] ?? 0);
                        $timeline[] = [
                            'date' => (string) ($o['apointment_date'] ?? ''),
                            'type' => 'OPD',
                            'badge' => 'primary',
                            'title' => 'OPD Visit ' . ($o['opd_code'] ?: ('#' . $o['opd_id'])),
                            'subtitle' => trim(($o['doc_name'] ?? '') . (! empty($o['doc_spec']) ? ' (' . $o['doc_spec'] . ')' : '')),
                            'status' => $statusInt === 2 ? 'Completed' : ($statusInt === 3 ? 'Cancelled' : 'Active'),
                            'url' => base_url('opd_print/opd_PDF_print/' . (int) $o['opd_id']),
                            'url_label' => 'Rx PDF',
                        ];
                    }
                }

                // 2. IPD Admissions
                if ($this->db->tableExists('ipd_master')) {
                    $ipdAdmissions = $this->db->table('ipd_master')
                        ->where('p_id', $patientId)
                        ->orderBy('id', 'DESC')
                        ->limit(100)
                        ->get()
                        ->getResultArray();

                    foreach ($ipdAdmissions as $i) {
                        $isDischarged = (int) ($i['ipd_status'] ?? 0) === 1;
                        $timeline[] = [
                            'date' => (string) ($i['register_date'] ?? ''),
                            'type' => 'IPD',
                            'badge' => 'success',
                            'title' => 'IPD Admission ' . ($i['ipd_code'] ?: ('#' . $i['id'])),
                            'subtitle' => 'Consultant: ' . ($i['r_doc_name'] ?: 'N/A') . ($isDischarged && ! empty($i['discharge_date']) ? ' | Discharged: ' . $i['discharge_date'] : ' | In-house'),
                            'status' => $isDischarged ? 'Discharged' : 'Admitted',
                            'url' => $isDischarged ? base_url('Ipd_discharge/show_file3/' . (int) $i['id']) : '',
                            'url_label' => $isDischarged ? 'Discharge PDF' : '',
                        ];
                    }
                }

                // 3. Pathology & Radiology Reports (lab_request)
                $modalityNames = [
                    1 => 'Ultrasound',
                    2 => 'MRI',
                    3 => 'X-Ray',
                    4 => 'CT Scan',
                    5 => 'Pathology',
                    6 => 'Echo',
                    30 => 'Biopsy',
                ];
                if ($this->db->tableExists('lab_request')) {
                    $labReports = $this->db->table('lab_request')
                        ->select('id, lab_type, report_name, Request_Date, status, invoice_code')
                        ->where('patient_id', $patientId)
                        ->orderBy('id', 'DESC')
                        ->limit(200)
                        ->get()
                        ->getResultArray();

                    foreach ($labReports as &$lr) {
                        $modId = (int) ($lr['lab_type'] ?? 0);
                        $lr['modality_name'] = $modalityNames[$modId] ?? ('Type ' . $modId);
                        $done = (int) ($lr['status'] ?? 0) === 2;
                        $timeline[] = [
                            'date' => (string) ($lr['Request_Date'] ?? ''),
                            'type' => $modId === 5 ? 'LAB' : 'RAD',
                            'badge' => $modId === 5 ? 'info' : 'warning',
                            'title' => ($lr['report_name'] ?: 'Diagnostic Report') . ' (' . $lr['modality_name'] . ')',
                            'subtitle' => 'Invoice: ' . ($lr['invoice_code'] ?: '—') . ' | Req #' . $lr['id'],
                            'status' => $done ? 'Completed' : 'Pending',
                            'url' => $done ? base_url('diagnosis/print-single-report/' . (int) $lr['id']) : '',
                            'url_label' => $done ? 'Report PDF' : '',
                        ];
                    }
                    unset($lr);
                }

                // 4. NABH Consents & Scanned Documents
                if ($this->db->tableExists('nabh_ipd_scans')) {
                    $nabhScans = $this->db->table('nabh_ipd_scans')
                        ->where('patient_id', $patientId)
                        ->orderBy('id', 'DESC')
                        ->limit(150)
                        ->get()
                        ->getResultArray();

                    foreach ($nabhScans as &$sc) {
                        $scDate = (string) ($sc['uploaded_at'] ?? $sc['created_at'] ?? '');
                        $sc['display_date'] = $scDate;
                        $filePath = trim((string) ($sc['file_path'] ?? ''));
                        $timeline[] = [
                            'date' => $scDate,
                            'type' => 'SCAN',
                            'badge' => 'secondary',
                            'title' => ($sc['nabh_category'] ?? 'DOC') . ' — ' . ($sc['category_title'] ?? $sc['file_name'] ?? 'Scanned Document'),
                            'subtitle' => 'IPD #' . ($sc['ipd_id'] ?? '—') . ' | File: ' . ($sc['file_name'] ?? ''),
                            'status' => 'Archived',
                            'url' => $filePath !== '' ? base_url(ltrim($filePath, '/')) : '',
                            'url_label' => $filePath !== '' ? 'Open File' : '',
                        ];
                    }
                    unset($sc);
                }

                // 5. Missing Sheet Notes (IMS.2b)
                if ($missingSheetTableExists) {
                    $missingSheets = $this->db->table('nabh_missing_sheet_notes')
                        ->where('patient_id', $patientId)
                        ->orderBy('id', 'DESC')
                        ->get()
                        ->getResultArray();

                    foreach ($missingSheets as $ms) {
                        $timeline[] = [
                            'date' => (string) ($ms['created_at'] ?? ''),
                            'type' => 'MISSING SHEET',
                            'badge' => 'danger',
                            'title' => 'Missing Sheet: ' . ($ms['sheet_name'] ?? ''),
                            'subtitle' => ($ms['encounter_type'] ?? 'IPD') . (! empty($ms['encounter_id']) ? ' #' . $ms['encounter_id'] : '') . ' — ' . ($ms['note'] ?? '') . ' (By: ' . ($ms['recorded_by'] ?? 'User') . ')',
                            'status' => 'Logged',
                            'url' => '',
                            'url_label' => '',
                        ];
                    }
                }

                // 6. Active MLC / Legal Hold records for this patient (IMS.2b / IMS.4d)
                $mlcRecords = [];
                if ($this->db->tableExists('mlc_records')) {
                    $mlcRecords = $this->db->table('mlc_records')
                        ->where('patient_id', $pid)
                        ->orderBy('id', 'DESC')
                        ->get()
                        ->getResultArray();
                }

                usort($timeline, static fn (array $a, array $b): int => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));
            }
        }

        $recentPatients = [];
        if ($patient === null && $this->db->tableExists('patient_master')) {
            $recentPatients = $this->db->table('patient_master')
                ->select('id, p_code, p_fname, mphone1')
                ->orderBy('id', 'DESC')
                ->limit(10)
                ->get()
                ->getResultArray();
        }

        return view('nabh/patient_record', [
            'patient' => $patient,
            'opd_visits' => $opdVisits,
            'ipd_admissions' => $ipdAdmissions,
            'lab_reports' => $labReports,
            'nabh_scans' => $nabhScans,
            'missing_sheets' => $missingSheets,
            'mlc_records' => $mlcRecords ?? [],
            'timeline' => $timeline,
            'recent_patients' => $recentPatients,
            'missing_sheet_table_exists' => $missingSheetTableExists,
        ]);
    }

    public function patient_record_search()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }

        $q = trim((string) $this->request->getGet('q'));
        if ($q === '' || ! $this->db->tableExists('patient_master')) {
            return $this->response->setJSON(['ok' => 1, 'items' => [], 'rows' => []]);
        }

        $rows = $this->db->table('patient_master')
            ->select('id, p_code, p_fname, mphone1, gender, age')
            ->groupStart()
                ->like('p_code', $q)
                ->orLike('p_fname', $q)
                ->orLike('mphone1', $q)
            ->groupEnd()
            ->orderBy('id', 'DESC')
            ->limit(25)
            ->get()
            ->getResultArray();

        return $this->response->setJSON(['ok' => 1, 'items' => $rows, 'rows' => $rows]);
    }

    public function missing_sheet_save()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $patientId = (int) $this->request->getPost('patient_id');
        $uhid = trim((string) $this->request->getPost('uhid'));
        $encounterType = strtoupper(trim((string) ($this->request->getPost('encounter_type') ?: 'IPD')));
        $encounterId = (int) $this->request->getPost('encounter_id');
        $sheetName = trim((string) $this->request->getPost('sheet_name'));
        $note = trim((string) $this->request->getPost('note'));

        if ($patientId <= 0 || $sheetName === '' || $note === '') {
            return $this->response->setJSON([
                'ok' => 0,
                'message' => 'Patient, sheet name, and explanation note are required.',
                'error' => 'Patient, sheet name, and explanation note are required.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $payload = [
            'patient_id' => $patientId,
            'uhid' => $uhid !== '' ? $uhid : null,
            'encounter_type' => in_array($encounterType, ['OPD', 'IPD', 'OT', 'LAB', 'ER', 'DIAG', 'OTHER'], true) ? $encounterType : 'IPD',
            'encounter_id' => $encounterId > 0 ? $encounterId : null,
            'sheet_name' => mb_substr($sheetName, 0, 150),
            'note' => $note,
            'recorded_by' => $this->currentActorName(),
            'recorded_user_id' => $this->currentActorId(),
            'created_at' => $this->nowIst(),
        ];

        $this->db->table('nabh_missing_sheet_notes')->insert($payload);
        $insertId = (int) $this->db->insertID();

        $this->auditClinicalUpdate(
            'nabh_missing_sheet',
            'create',
            $patientId . ':' . $insertId,
            null,
            $payload,
            $this->currentActorId(),
            'IMS.2b Missing Sheet Note logged'
        );

        return $this->response->setJSON([
            'ok' => 1,
            'message' => 'Missing sheet note recorded (NABH IMS.2b).',
            'id' => $insertId,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    // =========================================================================
    // STEP 3: IMS.5a — Document Control Register (Policies, SOPs, Forms)
    // =========================================================================

    public function document_control()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        if (! $this->request->isAJAX()) {
            return view('welcome_message', [
                'initial_route' => current_url(),
                'initial_title' => 'Document Control Register',
            ]);
        }
        $this->ensureImsTables();

        $docs = $this->db->table('nabh_controlled_documents')
            ->orderBy('status', 'ASC')
            ->orderBy('next_review_date', 'ASC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $today = date('Y-m-d');
        $stats = ['total' => count($docs), 'active' => 0, 'overdue' => 0, 'obsolete' => 0];
        foreach ($docs as &$d) {
            $status = strtolower((string) ($d['status'] ?? 'active'));
            $nextReview = (string) ($d['next_review_date'] ?? '');
            $isOverdue = ($status === 'active' && $nextReview !== '' && $nextReview < $today);
            $d['is_overdue'] = $isOverdue;
            if ($status === 'active') {
                $stats['active']++;
                if ($isOverdue) {
                    $stats['overdue']++;
                }
            } elseif (in_array($status, ['obsolete', 'archived'], true)) {
                $stats['obsolete']++;
            }
        }
        unset($d);

        return view('nabh/document_control', [
            'docs' => $docs,
            'stats' => $stats,
        ]);
    }

    public function document_save()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $id = (int) $this->request->getPost('id');
        $docCode = strtoupper(trim((string) $this->request->getPost('doc_code')));
        $title = trim((string) $this->request->getPost('title'));
        $docType = trim((string) ($this->request->getPost('doc_type') ?: 'SOP'));
        $department = trim((string) $this->request->getPost('department'));
        $version = trim((string) ($this->request->getPost('version') ?: '1.0'));
        $ownerName = trim((string) $this->request->getPost('owner_name'));
        $approverName = trim((string) $this->request->getPost('approver_name'));
        $effectiveDate = trim((string) $this->request->getPost('effective_date')) ?: null;
        $lastReviewDate = trim((string) $this->request->getPost('last_review_date')) ?: null;
        $nextReviewDate = trim((string) $this->request->getPost('next_review_date')) ?: null;
        $remarks = trim((string) $this->request->getPost('remarks'));
        $status = strtolower(trim((string) ($this->request->getPost('status') ?: 'active')));

        if ($docCode === '' || $title === '') {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'Document Code and Title are required.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        if (! in_array($status, ['active', 'under_review', 'obsolete', 'archived'], true)) {
            $status = 'active';
        }

        $now = $this->nowIst();
        $payload = [
            'doc_code' => mb_substr($docCode, 0, 60),
            'title' => mb_substr($title, 0, 200),
            'doc_type' => mb_substr($docType, 0, 40),
            'department' => $department !== '' ? mb_substr($department, 0, 100) : null,
            'version' => mb_substr($version, 0, 20),
            'owner_name' => $ownerName !== '' ? mb_substr($ownerName, 0, 120) : null,
            'approver_name' => $approverName !== '' ? mb_substr($approverName, 0, 120) : null,
            'effective_date' => $effectiveDate,
            'last_review_date' => $lastReviewDate,
            'next_review_date' => $nextReviewDate,
            'status' => $status,
            'remarks' => $remarks !== '' ? $remarks : null,
            'updated_by' => $this->currentActorId(),
            'updated_at' => $now,
        ];

        if ($id > 0) {
            $oldDoc = $this->db->table('nabh_controlled_documents')->where('id', $id)->get(1)->getRowArray();
            $this->db->table('nabh_controlled_documents')->where('id', $id)->update($payload);
            $this->auditClinicalUpdate('nabh_document_control', 'update', $docCode . '#' . $id, $oldDoc, $payload, $this->currentActorId(), 'IMS.5a Document updated');
            $msg = 'Controlled document updated.';
        } else {
            $payload['created_by'] = $this->currentActorId();
            $payload['created_at'] = $now;
            $this->db->table('nabh_controlled_documents')->insert($payload);
            $newId = (int) $this->db->insertID();
            $this->auditClinicalUpdate('nabh_document_control', 'create', $docCode . '#' . $newId, null, $payload, $this->currentActorId(), 'IMS.5a Document registered');
            $msg = 'Controlled document added to register.';
        }

        return $this->response->setJSON([
            'ok' => 1,
            'message' => $msg,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function document_status()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $id = (int) $this->request->getPost('id');
        $status = strtolower(trim((string) $this->request->getPost('status')));
        if ($id <= 0 || ! in_array($status, ['active', 'under_review', 'obsolete', 'archived'], true)) {
            return $this->response->setJSON(['ok' => 0, 'error' => 'Invalid document or status', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
        }

        $oldDoc = $this->db->table('nabh_controlled_documents')->where('id', $id)->get(1)->getRowArray();
        $oldStatus = (string) ($oldDoc['status'] ?? '');
        $docCode = (string) ($oldDoc['doc_code'] ?? ('DOC#' . $id));

        $this->db->table('nabh_controlled_documents')->where('id', $id)->update([
            'status' => $status,
            'updated_by' => $this->currentActorId(),
            'updated_at' => $this->nowIst(),
        ]);

        $this->auditClinicalUpdate('nabh_document_control', 'status', $docCode . '#' . $id, $oldStatus, $status, $this->currentActorId(), 'IMS.5a Status changed');

        return $this->response->setJSON(['ok' => 1, 'message' => 'Updated.', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    // =========================================================================
    // STEP 4: IMS.5b-d — Record Retention & Destruction Register
    // =========================================================================

    private function seedDefaultRetentionPolicies(): void
    {
        if (! $this->db->tableExists('nabh_retention_policies')) {
            return;
        }
        if ($this->db->table('nabh_retention_policies')->countAllResults() > 0) {
            return;
        }
        $now = $this->nowIst();
        $defaults = [
            ['record_category' => 'OPD Records', 'retention_years' => 3, 'is_permanent' => 0, 'legal_basis' => 'NMC / MCI Code of Medical Ethics', 'destruction_method' => 'Cross-cut Shredding / Secure Purge'],
            ['record_category' => 'IPD Records (Adult)', 'retention_years' => 3, 'is_permanent' => 0, 'legal_basis' => 'NMC / State Clinical Establishments Rules (3-5 yrs)', 'destruction_method' => 'Cross-cut Shredding / Secure Purge'],
            ['record_category' => 'Pediatric IPD Records', 'retention_years' => 18, 'is_permanent' => 0, 'legal_basis' => 'Until patient attains age 18 / majority', 'destruction_method' => 'Cross-cut Shredding / Secure Purge'],
            ['record_category' => 'MLC / Medico-Legal Records', 'retention_years' => 0, 'is_permanent' => 1, 'legal_basis' => 'Permanent / Legal Hold (Court clearance required)', 'destruction_method' => 'DO NOT DESTROY (Legal Hold)'],
            ['record_category' => 'Birth & Death Registers', 'retention_years' => 0, 'is_permanent' => 1, 'legal_basis' => 'Registration of Births & Deaths Act (Permanent)', 'destruction_method' => 'Permanent Archive'],
            ['record_category' => 'Statutory Registers & Forms', 'retention_years' => 5, 'is_permanent' => 0, 'legal_basis' => 'Hospital Policy / NABH IMS.5b', 'destruction_method' => 'Cross-cut Shredding'],
        ];
        foreach ($defaults as $row) {
            $row['updated_by'] = 'System Default';
            $row['updated_at'] = $now;
            $this->db->table('nabh_retention_policies')->insert($row);
        }
    }

    public function retention_register()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        if (! $this->request->isAJAX()) {
            return view('welcome_message', [
                'initial_route' => current_url(),
                'initial_title' => 'Retention & Destruction',
            ]);
        }
        $this->ensureImsTables();
        $this->seedDefaultRetentionPolicies();

        $policies = $this->db->table('nabh_retention_policies')->orderBy('id', 'ASC')->get()->getResultArray();
        $requests = $this->db->table('nabh_destruction_requests')->orderBy('id', 'DESC')->get()->getResultArray();

        // Compute live due-for-destruction counts based on configured OP / Adult IP retention years
        $opdYears = 3;
        $ipdYears = 3;
        foreach ($policies as $pol) {
            $cat = strtolower((string) ($pol['record_category'] ?? ''));
            if (str_contains($cat, 'opd') && (int) ($pol['is_permanent'] ?? 0) === 0) {
                $opdYears = max(1, (int) ($pol['retention_years'] ?? 3));
            } elseif (str_contains($cat, 'ipd') && str_contains($cat, 'adult') && (int) ($pol['is_permanent'] ?? 0) === 0) {
                $ipdYears = max(1, (int) ($pol['retention_years'] ?? 3));
            }
        }

        $opdCutoff = date('Y-m-d', strtotime('-' . $opdYears . ' years'));
        $ipdCutoff = date('Y-m-d', strtotime('-' . $ipdYears . ' years'));
        $dueSummary = [
            'opd_years' => $opdYears,
            'opd_cutoff' => $opdCutoff,
            'opd_due' => 0,
            'ipd_years' => $ipdYears,
            'ipd_cutoff' => $ipdCutoff,
            'ipd_due' => 0,
        ];
        try {
            if ($this->db->tableExists('opd_master')) {
                $dueSummary['opd_due'] = (int) $this->db->table('opd_master')
                    ->where('apointment_date <', $opdCutoff . ' 00:00:00')
                    ->countAllResults();
            }
            if ($this->db->tableExists('ipd_master')) {
                $dueSummary['ipd_due'] = (int) $this->db->table('ipd_master')
                    ->where('ipd_status', 1)
                    ->where('discharge_date IS NOT NULL', null, false)
                    ->where('discharge_date <', $ipdCutoff)
                    ->countAllResults();
            }
        } catch (\Throwable $e) {
        }

        return view('nabh/retention_register', [
            'policies' => $policies,
            'requests' => $requests,
            'due_summary' => $dueSummary,
        ]);
    }

    public function retention_policy_save()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $id = (int) $this->request->getPost('id');
        $years = max(0, (int) $this->request->getPost('retention_years'));
        $isPerm = ((int) $this->request->getPost('is_permanent')) === 1 ? 1 : 0;
        $legalBasis = trim((string) $this->request->getPost('legal_basis'));
        $method = trim((string) $this->request->getPost('destruction_method'));

        if ($id <= 0) {
            return $this->response->setJSON(['ok' => 0, 'error' => 'Invalid policy ID', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
        }

        $oldPolicy = $this->db->table('nabh_retention_policies')->where('id', $id)->get(1)->getRowArray();
        $payload = [
            'retention_years' => $isPerm ? 0 : $years,
            'is_permanent' => $isPerm,
            'legal_basis' => $legalBasis !== '' ? mb_substr($legalBasis, 0, 200) : null,
            'destruction_method' => $method !== '' ? mb_substr($method, 0, 120) : null,
            'updated_by' => $this->currentActorName(),
            'updated_at' => $this->nowIst(),
        ];
        $this->db->table('nabh_retention_policies')->where('id', $id)->update($payload);
        $this->auditClinicalUpdate('nabh_retention', 'policy_update', 'POLICY#' . $id, $oldPolicy, $payload, $this->currentActorId(), 'IMS.5b Retention policy updated');

        return $this->response->setJSON(['ok' => 1, 'message' => 'Retention policy updated.', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    public function destruction_propose()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $category = trim((string) $this->request->getPost('record_category'));
        if ($category === '' || stripos($category, 'MLC') !== false) {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'MLC / Medico-Legal records are permanently protected and cannot be proposed for destruction.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        // Also block any category marked permanent in retention policies (e.g. Birth & Death Registers)
        $policy = $this->db->table('nabh_retention_policies')
            ->where('record_category', $category)
            ->get(1)
            ->getRowArray();
        if ($policy && (int) ($policy['is_permanent'] ?? 0) === 1) {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'This record category is marked Permanent / Legal Hold and cannot be destroyed.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $batchCode = 'DEST-' . date('Ymd-His');
        $payload = [
            'batch_code' => $batchCode,
            'record_category' => mb_substr($category, 0, 60),
            'period_from' => trim((string) $this->request->getPost('period_from')) ?: null,
            'period_to' => trim((string) $this->request->getPost('period_to')) ?: null,
            'record_count' => max(1, (int) $this->request->getPost('record_count')),
            'mlc_excluded_verified' => 1,
            'destruction_method' => mb_substr(trim((string) ($this->request->getPost('destruction_method') ?: 'Cross-cut Shredding')), 0, 150),
            'status' => 'proposed',
            'proposed_by' => $this->currentActorName(),
            'proposed_at' => $this->nowIst(),
        ];
        $this->db->table('nabh_destruction_requests')->insert($payload);
        $this->auditClinicalUpdate('nabh_retention', 'destruction_propose', $batchCode, null, $payload, $this->currentActorId(), 'IMS.5d Destruction batch proposed');

        return $this->response->setJSON(['ok' => 1, 'message' => 'Proposal ' . $batchCode . ' logged.', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    public function destruction_approve()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $id = (int) $this->request->getPost('id');
        $existing = $this->db->table('nabh_destruction_requests')->where('id', $id)->get(1)->getRowArray();
        $batchCode = (string) ($existing['batch_code'] ?? ('DEST#' . $id));

        $this->db->table('nabh_destruction_requests')->where('id', $id)->where('status', 'proposed')->update([
            'status' => 'approved',
            'approved_by' => $this->currentActorName(),
            'approved_at' => $this->nowIst(),
        ]);
        $this->auditClinicalUpdate('nabh_retention', 'destruction_approve', $batchCode, 'proposed', 'approved', $this->currentActorId(), 'IMS.5d Destruction authority approved');

        return $this->response->setJSON(['ok' => 1, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    public function destruction_complete()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $id = (int) $this->request->getPost('id');
        $witness = trim((string) $this->request->getPost('witness_name'));
        if ($id <= 0 || $witness === '') {
            return $this->response->setJSON(['ok' => 0, 'error' => 'Witness name is required.', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
        }

        $existing = $this->db->table('nabh_destruction_requests')->where('id', $id)->get(1)->getRowArray();
        $batchCode = (string) ($existing['batch_code'] ?? ('DEST#' . $id));

        $this->db->table('nabh_destruction_requests')->where('id', $id)->where('status', 'approved')->update([
            'status' => 'destroyed',
            'destroyed_by' => $this->currentActorName(),
            'witness_name' => mb_substr($witness, 0, 120),
            'destroyed_at' => $this->nowIst(),
        ]);
        $this->auditClinicalUpdate('nabh_retention', 'destruction_complete', $batchCode, 'approved', 'destroyed (Witness: ' . $witness . ')', $this->currentActorId(), 'IMS.5d Immutable destruction executed');

        return $this->response->setJSON(['ok' => 1, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    // =========================================================================
    // STEP 5: IMS.6a-e — Statistical Medical Record Audit & CAPA
    // =========================================================================

    public function mr_audit()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        if (! $this->request->isAJAX()) {
            return view('welcome_message', [
                'initial_route' => current_url(),
                'initial_title' => 'Medical Record Audit & CAPA',
            ]);
        }
        $this->ensureImsTables();

        $audits = $this->db->table('nabh_mr_audits')->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        $capas = $this->db->table('nabh_capa_actions')->orderBy('status', 'ASC')->orderBy('due_date', 'ASC')->get()->getResultArray();
        $openCapa = 0;
        foreach ($capas as $c) {
            if (($c['status'] ?? 'open') !== 'closed') {
                $openCapa++;
            }
        }

        return view('nabh/mr_audit', [
            'audits' => $audits,
            'capas' => $capas,
            'open_capa_count' => $openCapa,
            'default_reviewer' => $this->currentActorName(),
        ]);
    }

    public function mr_audit_create_sample()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $month = trim((string) ($this->request->getPost('audit_month') ?: date('Y-m')));
        $method = trim((string) ($this->request->getPost('sampling_method') ?: 'simple_random'));
        $scope = trim((string) ($this->request->getPost('sample_scope') ?: 'all_ipd'));
        $sampleSize = min(50, max(1, (int) ($this->request->getPost('sample_size') ?? 10)));
        $reviewer = trim((string) ($this->request->getPost('reviewer_name') ?: $this->currentActorName()));

        $candidates = [];
        if ($this->db->tableExists('ipd_master') && $this->db->tableExists('patient_master')) {
            $b = $this->db->table('ipd_master i')
                ->select('i.id as encounter_id, i.p_id as patient_id, i.ipd_status, p.p_code as uhid, p.p_fname as patient_name')
                ->join('patient_master p', 'p.id = i.p_id', 'left');
            if ($scope === 'active_ipd') {
                $b->where('i.ipd_status', 0);
            } elseif ($scope === 'discharged_ipd') {
                $b->where('i.ipd_status', 1);
            }
            $candidates = $b->orderBy('i.id', 'DESC')->limit(300)->get()->getResultArray();
        }

        if (empty($candidates)) {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'No IPD records found in the selected scope to draw a sample.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        // Statistical sampling: Simple Random or Systematic Random
        $total = count($candidates);
        $selected = [];
        if ($total <= $sampleSize) {
            $selected = $candidates;
        } elseif ($method === 'systematic_random') {
            $step = max(1, (int) floor($total / $sampleSize));
            $start = random_int(0, $step - 1);
            for ($i = $start; $i < $total && count($selected) < $sampleSize; $i += $step) {
                $selected[] = $candidates[$i];
            }
        } else {
            shuffle($candidates);
            $selected = array_slice($candidates, 0, $sampleSize);
        }

        $auditCode = 'MRA-' . str_replace('-', '', $month) . '-' . date('His');
        $this->db->table('nabh_mr_audits')->insert([
            'audit_code' => $auditCode,
            'audit_month' => mb_substr($month, 0, 20),
            'sampling_method' => mb_substr($method, 0, 30),
            'sample_scope' => mb_substr($scope, 0, 40),
            'sample_size' => count($selected),
            'reviewer_name' => mb_substr($reviewer, 0, 120),
            'status' => 'in_progress',
            'avg_score_pct' => 0,
            'created_by' => $this->currentActorId(),
            'created_at' => $this->nowIst(),
        ]);
        $auditId = (int) $this->db->insertID();

        foreach ($selected as $row) {
            $this->db->table('nabh_mr_audit_items')->insert([
                'audit_id' => $auditId,
                'encounter_type' => 'IPD',
                'encounter_id' => (int) ($row['encounter_id'] ?? 0),
                'patient_id' => (int) ($row['patient_id'] ?? 0) ?: null,
                'uhid' => (string) ($row['uhid'] ?? ''),
                'patient_name' => (string) ($row['patient_name'] ?? ''),
                'record_status' => ((int) ($row['ipd_status'] ?? 0) === 1) ? 'Discharged' : 'Active',
                'score_pct' => 0,
            ]);
        }

        $this->auditClinicalUpdate(
            'nabh_mr_audit',
            'create_sample',
            $auditCode,
            null,
            ['month' => $month, 'method' => $method, 'scope' => $scope, 'sample_size' => count($selected), 'reviewer' => $reviewer],
            $this->currentActorId(),
            'IMS.6a Random medical record audit sample generated'
        );

        return $this->response->setJSON([
            'ok' => 1,
            'audit_id' => $auditId,
            'message' => 'Generated sample ' . $auditCode . ' (' . count($selected) . ' charts).',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function mr_audit_items(int $auditId)
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $audit = $this->db->table('nabh_mr_audits')->where('id', $auditId)->get(1)->getRowArray();
        $items = $this->db->table('nabh_mr_audit_items')->where('audit_id', $auditId)->orderBy('id', 'ASC')->get()->getResultArray();

        return $this->response->setJSON(['ok' => 1, 'audit' => $audit, 'items' => $items]);
    }

    public function mr_audit_item_save()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $id = (int) $this->request->getPost('id');
        $auditId = (int) $this->request->getPost('audit_id');
        if ($id <= 0 || $auditId <= 0) {
            return $this->response->setJSON(['ok' => 0, 'error' => 'Invalid audit item', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
        }

        $checks = [
            'chk_timeliness' => ((int) $this->request->getPost('chk_timeliness')) === 1 ? 1 : 0,
            'chk_legibility' => ((int) $this->request->getPost('chk_legibility')) === 1 ? 1 : 0,
            'chk_completeness' => ((int) $this->request->getPost('chk_completeness')) === 1 ? 1 : 0,
            'chk_consents' => ((int) $this->request->getPost('chk_consents')) === 1 ? 1 : 0,
            'chk_final_diagnosis' => ((int) $this->request->getPost('chk_final_diagnosis')) === 1 ? 1 : 0,
            'chk_op_notes' => ((int) $this->request->getPost('chk_op_notes')) === 1 ? 1 : 0,
        ];
        $passed = array_sum($checks);
        $scorePct = round(($passed / 6) * 100, 2);

        $checks['score_pct'] = $scorePct;
        $checks['deficiencies'] = trim((string) $this->request->getPost('deficiencies')) ?: null;
        $checks['reviewed_by'] = $this->currentActorName();
        $checks['reviewed_at'] = $this->nowIst();

        $this->db->table('nabh_mr_audit_items')->where('id', $id)->update($checks);

        // Recalculate parent audit average score & auto-complete when all items are reviewed
        $avgRow = $this->db->table('nabh_mr_audit_items')
            ->selectAvg('score_pct', 'avg_score')
            ->where('audit_id', $auditId)
            ->get(1)
            ->getRowArray();
        $unreviewed = (int) $this->db->table('nabh_mr_audit_items')
            ->where('audit_id', $auditId)
            ->where('reviewed_at IS NULL', null, false)
            ->countAllResults();
        $avg = round((float) ($avgRow['avg_score'] ?? 0), 2);
        $auditUpdate = ['avg_score_pct' => $avg];
        if ($unreviewed === 0) {
            $auditUpdate['status'] = 'completed';
            $auditUpdate['completed_at'] = $this->nowIst();
        }
        $this->db->table('nabh_mr_audits')->where('id', $auditId)->update($auditUpdate);

        $this->auditClinicalUpdate(
            'nabh_mr_audit',
            'score_item',
            $auditId . ':' . $id,
            null,
            $checks,
            $this->currentActorId(),
            'IMS.6c Checklist scored (' . $scorePct . '%)'
        );

        return $this->response->setJSON([
            'ok' => 1,
            'score_pct' => $scorePct,
            'avg_score_pct' => $avg,
            'audit_completed' => $unreviewed === 0 ? 1 : 0,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function capa_save()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $dept = trim((string) $this->request->getPost('department'));
        $owner = trim((string) $this->request->getPost('owner_name'));
        $due = trim((string) $this->request->getPost('due_date'));
        $def = trim((string) $this->request->getPost('deficiency_summary'));
        $ca = trim((string) $this->request->getPost('corrective_action'));
        $pa = trim((string) $this->request->getPost('preventive_action'));

        if ($owner === '' || $due === '' || $def === '' || $ca === '') {
            return $this->response->setJSON(['ok' => 0, 'error' => 'Owner, Due Date, Deficiency, and Corrective Action are required.', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
        }

        $payload = [
            'department' => $dept !== '' ? mb_substr($dept, 0, 100) : null,
            'deficiency_summary' => $def,
            'corrective_action' => $ca,
            'preventive_action' => $pa !== '' ? $pa : null,
            'owner_name' => mb_substr($owner, 0, 120),
            'due_date' => $due,
            'status' => 'open',
            'created_at' => $this->nowIst(),
        ];
        $this->db->table('nabh_capa_actions')->insert($payload);
        $capaId = (int) $this->db->insertID();

        $this->auditClinicalUpdate('nabh_capa', 'create', 'CAPA#' . $capaId, null, $payload, $this->currentActorId(), 'IMS.6e CAPA logged');

        return $this->response->setJSON(['ok' => 1, 'id' => $capaId, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    public function capa_update()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $id = (int) $this->request->getPost('id');
        $status = strtolower(trim((string) ($this->request->getPost('status') ?: 'closed')));
        $notes = trim((string) $this->request->getPost('closure_notes'));
        $cleanStatus = in_array($status, ['open', 'in_progress', 'closed'], true) ? $status : 'closed';

        $this->db->table('nabh_capa_actions')->where('id', $id)->update([
            'status' => $cleanStatus,
            'closure_notes' => $notes !== '' ? $notes : null,
            'closed_by' => $cleanStatus === 'closed' ? $this->currentActorName() : null,
            'closed_at' => $cleanStatus === 'closed' ? $this->nowIst() : null,
        ]);

        $this->auditClinicalUpdate('nabh_capa', 'status_update', 'CAPA#' . $id, 'open', $cleanStatus . ($notes !== '' ? ' (' . $notes . ')' : ''), $this->currentActorId(), 'IMS.6e CAPA updated');

        return $this->response->setJSON(['ok' => 1, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    // =========================================================================
    // STEP 6: IMS.4c / IMS.1b — Backup, Restore Test, IT Maintenance & Downtime
    // =========================================================================

    public function it_readiness()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        if (! $this->request->isAJAX()) {
            return view('welcome_message', [
                'initial_route' => current_url(),
                'initial_title' => 'IT Backup & Downtime Log',
            ]);
        }
        $this->ensureImsTables();

        $backupLogs = $this->db->table('nabh_it_backup_logs')->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        $assets = $this->db->table('nabh_it_assets_maintenance')->orderBy('expiry_or_next_due', 'ASC')->get()->getResultArray();

        $lastBackup = null;
        $lastRestore = null;
        foreach ($backupLogs as $b) {
            if ($lastBackup === null && ($b['log_type'] ?? '') === 'backup' && ($b['status'] ?? '') === 'success') {
                $lastBackup = (string) ($b['event_date'] ?? '');
            }
            if ($lastRestore === null && ($b['log_type'] ?? '') === 'restore_test' && ($b['status'] ?? '') === 'success') {
                $lastRestore = (string) ($b['event_date'] ?? '');
            }
        }

        $today = date('Y-m-d');
        $soon = date('Y-m-d', strtotime('+30 days'));
        $dueOrSoon = 0;
        foreach ($assets as $a) {
            $d = (string) ($a['expiry_or_next_due'] ?? '');
            if ($d !== '' && $d <= $soon) {
                $dueOrSoon++;
            }
        }

        return view('nabh/it_readiness', [
            'backup_logs' => $backupLogs,
            'assets' => $assets,
            'summary' => [
                'last_backup' => $lastBackup,
                'last_restore' => $lastRestore,
                'total_assets' => count($assets),
                'due_or_soon' => $dueOrSoon,
            ],
        ]);
    }

    public function backup_log_save()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $now = $this->nowIst();
        $payload = [
            'log_type' => mb_substr(trim((string) ($this->request->getPost('log_type') ?: 'backup')), 0, 30),
            'event_date' => $now,
            'status' => mb_substr(trim((string) ($this->request->getPost('status') ?: 'success')), 0, 30),
            'location_or_file' => mb_substr(trim((string) $this->request->getPost('location_or_file')), 0, 255) ?: null,
            'verified_by' => $this->currentActorName(),
            'remarks' => trim((string) $this->request->getPost('remarks')) ?: null,
            'created_at' => $now,
        ];
        $this->db->table('nabh_it_backup_logs')->insert($payload);
        $logId = (int) $this->db->insertID();

        $this->auditClinicalUpdate('nabh_it_readiness', $payload['log_type'], 'BK#' . $logId, null, $payload, $this->currentActorId(), 'IMS.4c IT Backup / Continuity log');

        return $this->response->setJSON(['ok' => 1, 'id' => $logId, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    public function it_asset_save()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $name = trim((string) $this->request->getPost('asset_name'));
        if ($name === '') {
            return $this->response->setJSON(['ok' => 0, 'error' => 'Asset / Software name is required.', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
        }

        $payload = [
            'asset_type' => mb_substr(trim((string) ($this->request->getPost('asset_type') ?: 'Server')), 0, 50),
            'asset_name' => mb_substr($name, 0, 150),
            'license_or_amc_no' => mb_substr(trim((string) $this->request->getPost('license_or_amc_no')), 0, 120) ?: null,
            'vendor_name' => mb_substr(trim((string) $this->request->getPost('vendor_name')), 0, 120) ?: null,
            'last_checked_date' => date('Y-m-d'),
            'expiry_or_next_due' => trim((string) $this->request->getPost('expiry_or_next_due')) ?: null,
            'antivirus_status' => mb_substr(trim((string) $this->request->getPost('antivirus_status')), 0, 60) ?: null,
            'status' => 'active',
            'updated_by' => $this->currentActorName(),
            'updated_at' => $this->nowIst(),
        ];
        $this->db->table('nabh_it_assets_maintenance')->insert($payload);
        $assetId = (int) $this->db->insertID();

        $this->auditClinicalUpdate('nabh_it_readiness', 'asset_register', 'ASSET#' . $assetId, null, $payload, $this->currentActorId(), 'IMS.1b IT Asset / Licence registered');

        return $this->response->setJSON(['ok' => 1, 'id' => $assetId, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    public function downtime_form(string $type = 'opd')
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }

        $hospitalName = 'Hospital';
        if ($this->db->tableExists('hospital_setting')) {
            $r = $this->db->table('hospital_setting')->select('s_value')->where('s_name', 'H_Name')->get(1)->getRowArray();
            if (! empty($r['s_value'])) {
                $hospitalName = (string) $r['s_value'];
            }
        }

        return view('nabh/downtime_form', [
            'form_type' => in_array(strtolower($type), ['opd', 'ipd'], true) ? strtolower($type) : 'opd',
            'hospital_name' => $hospitalName,
        ]);
    }

    // =========================================================================
    // PHASE 2 — STEP 1: IMS.2b / IMS.4d — Medico-Legal Case (MLC) Management
    // =========================================================================

    private function ensurePhase2Tables(): void
    {
        if (! $this->db->tableExists('mlc_records')) {
            try {
                (new \App\Database\Migrations\CreateNabhImsPhase2Tables())->up();
            } catch (\Throwable $e) {
                log_message('warning', 'Auto-ensure NABH IMS Phase 2 tables failed: ' . $e->getMessage());
            }
        }
    }

    public function mlc_register()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        if (! $this->request->isAJAX()) {
            return view('welcome_message', [
                'initial_route' => current_url(),
                'initial_title' => 'MLC Register (IMS.4d)',
            ]);
        }
        $this->ensurePhase2Tables();

        ClinicalAuditTrail::logRecordAccess('mlc_register', null, '', '', 'view', 'MLC Register accessed');

        $records = $this->db->tableExists('mlc_records')
            ? $this->db->table('mlc_records')->orderBy('id', 'DESC')->limit(200)->get()->getResultArray()
            : [];

        $stats = ['total' => count($records), 'legal_hold' => 0, 'intimation_pending' => 0, 'closed' => 0];
        foreach ($records as $r) {
            if ((int) ($r['legal_hold'] ?? 0) === 1) {
                $stats['legal_hold']++;
            }
            if ((int) ($r['police_intimation_sent'] ?? 0) === 0 && ($r['status'] ?? 'active') !== 'closed') {
                $stats['intimation_pending']++;
            }
            if (($r['status'] ?? '') === 'closed') {
                $stats['closed']++;
            }
        }

        return view('nabh/mlc_register', [
            'records' => $records,
            'stats' => $stats,
            'default_doctor' => $this->currentActorName(),
        ]);
    }

    public function mlc_save()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $id = (int) $this->request->getPost('id');
        $patientId = (int) $this->request->getPost('patient_id');
        $uhid = trim((string) $this->request->getPost('uhid'));
        $patientName = trim((string) $this->request->getPost('patient_name'));
        $mlcNo = strtoupper(trim((string) $this->request->getPost('mlc_no')));
        $encounterType = strtoupper(trim((string) ($this->request->getPost('encounter_type') ?: 'ER')));
        $encounterId = (int) $this->request->getPost('encounter_id');
        $incidentDt = trim((string) $this->request->getPost('incident_datetime'));
        $broughtBy = trim((string) $this->request->getPost('brought_by'));
        $policeStation = trim((string) $this->request->getPost('police_station'));
        $firNo = trim((string) $this->request->getPost('fir_dd_no'));
        $injurySummary = trim((string) $this->request->getPost('injury_summary'));
        $intimationSent = ((int) $this->request->getPost('police_intimation_sent')) === 1 ? 1 : 0;
        $legalHold = ((int) $this->request->getPost('legal_hold')) === 0 ? 0 : 1;
        $status = strtolower(trim((string) ($this->request->getPost('status') ?: 'active')));
        $doctor = trim((string) $this->request->getPost('attending_doctor'));

        if ($patientId <= 0 || $patientName === '' || $policeStation === '') {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'Patient selection and Police Station are required for MLC registration.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        if ($mlcNo === '') {
            $seq = $this->db->table('mlc_records')->countAllResults() + 1;
            $mlcNo = 'MLC-' . date('Ymd') . '-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        }

        if (! in_array($encounterType, ['ER', 'IPD', 'OPD', 'BROUGHT_DEAD'], true)) {
            $encounterType = 'ER';
        }
        if (! in_array($status, ['active', 'under_investigation', 'closed'], true)) {
            $status = 'active';
        }

        $incidentSql = null;
        if ($incidentDt !== '') {
            $incidentSql = str_replace('T', ' ', $incidentDt);
            if (strlen($incidentSql) === 16) {
                $incidentSql .= ':00';
            }
        }

        $now = $this->nowIst();
        $payload = [
            'mlc_no' => mb_substr($mlcNo, 0, 60),
            'patient_id' => $patientId,
            'uhid' => $uhid !== '' ? mb_substr($uhid, 0, 60) : null,
            'patient_name' => mb_substr($patientName, 0, 150),
            'encounter_type' => $encounterType,
            'encounter_id' => $encounterId > 0 ? $encounterId : null,
            'incident_datetime' => $incidentSql,
            'brought_by' => $broughtBy !== '' ? mb_substr($broughtBy, 0, 150) : null,
            'police_station' => mb_substr($policeStation, 0, 150),
            'fir_dd_no' => $firNo !== '' ? mb_substr($firNo, 0, 80) : null,
            'injury_summary' => $injurySummary !== '' ? $injurySummary : null,
            'police_intimation_sent' => $intimationSent,
            'legal_hold' => $legalHold,
            'status' => $status,
            'attending_doctor' => $doctor !== '' ? mb_substr($doctor, 0, 120) : $this->currentActorName(),
            'updated_at' => $now,
        ];

        if ($id > 0) {
            $oldRow = $this->db->table('mlc_records')->where('id', $id)->get(1)->getRowArray();
            if ($intimationSent === 1 && empty($oldRow['police_intimation_at'])) {
                $payload['police_intimation_at'] = $now;
            }
            $this->db->table('mlc_records')->where('id', $id)->update($payload);
            $this->auditClinicalUpdate('nabh_mlc', 'update', $mlcNo, $oldRow, $payload, $this->currentActorId(), 'IMS.4d MLC record updated');
            $msg = 'MLC record ' . $mlcNo . ' updated.';
        } else {
            if ($intimationSent === 1) {
                $payload['police_intimation_at'] = $now;
            }
            $payload['recorded_by'] = $this->currentActorName();
            $payload['recorded_user_id'] = $this->currentActorId();
            $payload['created_at'] = $now;
            $this->db->table('mlc_records')->insert($payload);
            $this->auditClinicalUpdate('nabh_mlc', 'create', $mlcNo, null, $payload, $this->currentActorId(), 'IMS.4d MLC case registered');
            $msg = 'MLC case ' . $mlcNo . ' registered with Legal Hold.';

            // Phase 2: High-priority NABH MLC registration alert
            try {
                (new \App\Libraries\BridgeNotifyService())->sendRuleAdminAlert(
                    'NOTIFY_RULE_NABH_INCIDENT',
                    'NABH MLC Case Registered',
                    sprintf('Medico-Legal Case %s registered by %s.', $mlcNo, $this->currentActorName()),
                    ['module' => 'nabh_ims', 'event' => 'mlc_registered', 'mlc_no' => $mlcNo],
                    'high'
                );
            } catch (\Throwable $e) {
            }
        }

        return $this->response->setJSON([
            'ok' => 1,
            'message' => $msg,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function mlc_print(int $id)
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $record = $this->db->table('mlc_records')->where('id', $id)->get(1)->getRowArray();
        if (! $record) {
            return $this->response->setStatusCode(404)->setBody('MLC Record not found.');
        }

        ClinicalAuditTrail::logRecordAccess(
            'mlc_record',
            (int) ($record['patient_id'] ?? 0) ?: null,
            (string) ($record['uhid'] ?? ''),
            (string) ($record['mlc_no'] ?? $id),
            'print',
            'MLC Police Intimation / Report printed'
        );

        $hospitalName = 'Hospital';
        if ($this->db->tableExists('hospital_setting')) {
            $r = $this->db->table('hospital_setting')->select('s_value')->where('s_name', 'H_Name')->get(1)->getRowArray();
            if (! empty($r['s_value'])) {
                $hospitalName = (string) $r['s_value'];
            }
        }

        return view('nabh/mlc_print', [
            'record' => $record,
            'hospital_name' => $hospitalName,
        ]);
    }

    // =========================================================================
    // PHASE 2 — STEP 2: IMS.3c / IMS.3e — Inter-Hospital Transfer & WHO MCCD
    // =========================================================================

    public function transfer_death()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        if (! $this->request->isAJAX()) {
            return view('welcome_message', [
                'initial_route' => current_url(),
                'initial_title' => 'Transfers & WHO Death Cert (IMS.3c/3e)',
            ]);
        }
        $this->ensurePhase2Tables();

        $transfers = $this->db->tableExists('ipd_transfers')
            ? $this->db->table('ipd_transfers')->orderBy('id', 'DESC')->limit(100)->get()->getResultArray()
            : [];
        $deaths = $this->db->tableExists('ipd_death_certificates')
            ? $this->db->table('ipd_death_certificates')->orderBy('id', 'DESC')->limit(100)->get()->getResultArray()
            : [];

        return view('nabh/transfer_death', [
            'transfers' => $transfers,
            'deaths' => $deaths,
            'default_doctor' => $this->currentActorName(),
        ]);
    }

    public function transfer_save()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $patientId = (int) $this->request->getPost('patient_id');
        $uhid = trim((string) $this->request->getPost('uhid'));
        $patientName = trim((string) $this->request->getPost('patient_name'));
        $ipdId = (int) $this->request->getPost('ipd_id');
        $transferDt = trim((string) $this->request->getPost('transfer_datetime'));
        $receivingHospital = trim((string) $this->request->getPost('receiving_hospital'));
        $reason = trim((string) $this->request->getPost('reason_for_transfer'));
        $condition = trim((string) $this->request->getPost('clinical_condition'));
        $vitals = trim((string) $this->request->getPost('vitals_summary'));
        $treatment = trim((string) $this->request->getPost('treatment_given'));
        $isPatientReq = ((int) $this->request->getPost('is_patient_request')) === 1 ? 1 : 0;
        $doctor = trim((string) ($this->request->getPost('transferring_doctor') ?: $this->currentActorName()));
        $escort = trim((string) $this->request->getPost('escort_details'));

        if ($patientId <= 0 || $patientName === '' || $receivingHospital === '' || $reason === '' || $condition === '') {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'Patient, Receiving Hospital, Reason for Transfer, and Pre-Transfer Clinical Condition are required.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $dtSql = $transferDt !== '' ? str_replace('T', ' ', $transferDt) : $this->nowIst();
        if (strlen($dtSql) === 16) {
            $dtSql .= ':00';
        }

        $seq = $this->db->table('ipd_transfers')->countAllResults() + 1;
        $code = 'TRF-' . date('Ymd') . '-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        $payload = [
            'transfer_code' => $code,
            'patient_id' => $patientId,
            'uhid' => $uhid !== '' ? mb_substr($uhid, 0, 60) : null,
            'patient_name' => mb_substr($patientName, 0, 150),
            'ipd_id' => $ipdId > 0 ? $ipdId : null,
            'transfer_datetime' => $dtSql,
            'receiving_hospital' => mb_substr($receivingHospital, 0, 200),
            'reason_for_transfer' => $reason,
            'clinical_condition' => $condition,
            'vitals_summary' => $vitals !== '' ? mb_substr($vitals, 0, 255) : null,
            'treatment_given' => $treatment !== '' ? $treatment : null,
            'is_patient_request' => $isPatientReq,
            'transferring_doctor' => mb_substr($doctor, 0, 120),
            'escort_details' => $escort !== '' ? mb_substr($escort, 0, 150) : null,
            'created_by' => $this->currentActorId(),
            'created_at' => $this->nowIst(),
        ];

        $this->db->table('ipd_transfers')->insert($payload);
        $this->auditClinicalUpdate('nabh_transfer', 'create', $code, null, $payload, $this->currentActorId(), 'IMS.3c Inter-Hospital Transfer recorded');

        return $this->response->setJSON([
            'ok' => 1,
            'message' => 'Transfer Summary ' . $code . ' saved.',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function transfer_print(int $id)
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $record = $this->db->table('ipd_transfers')->where('id', $id)->get(1)->getRowArray();
        if (! $record) {
            return $this->response->setStatusCode(404)->setBody('Transfer record not found.');
        }

        ClinicalAuditTrail::logRecordAccess(
            'ipd_transfer',
            (int) ($record['patient_id'] ?? 0) ?: null,
            (string) ($record['uhid'] ?? ''),
            (string) ($record['transfer_code'] ?? $id),
            'print',
            'Inter-Hospital Transfer Summary printed'
        );

        return view('nabh/transfer_print', [
            'record' => $record,
            'hospital_name' => $this->readHospitalName(),
        ]);
    }

    public function death_cert_save()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $patientId = (int) $this->request->getPost('patient_id');
        $uhid = trim((string) $this->request->getPost('uhid'));
        $patientName = trim((string) $this->request->getPost('patient_name'));
        $ipdId = (int) $this->request->getPost('ipd_id');
        $formType = trim((string) ($this->request->getPost('form_type') ?: 'Form 4'));
        $deathDt = trim((string) $this->request->getPost('death_datetime'));
        $immediateCause = trim((string) $this->request->getPost('immediate_cause'));
        $immediateInt = trim((string) $this->request->getPost('immediate_interval'));
        $antecedentCause = trim((string) $this->request->getPost('antecedent_cause'));
        $antecedentInt = trim((string) $this->request->getPost('antecedent_interval'));
        $underlyingCause = trim((string) $this->request->getPost('underlying_cause'));
        $underlyingInt = trim((string) $this->request->getPost('underlying_interval'));
        $otherCond = trim((string) $this->request->getPost('other_conditions'));
        $manner = trim((string) ($this->request->getPost('manner_of_death') ?: 'Natural'));
        $pregRelated = ((int) $this->request->getPost('is_pregnancy_related')) === 1 ? 1 : 0;
        $doctor = trim((string) ($this->request->getPost('certifying_doctor') ?: $this->currentActorName()));
        $regNo = trim((string) $this->request->getPost('doctor_reg_no'));

        if ($patientId <= 0 || $patientName === '' || $immediateCause === '' || $underlyingCause === '') {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'Patient, Immediate Cause (Part Ia), and Underlying Cause (Part Ic) are required.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        // NABH IMS.3e / WHO MCCD Rule: Block non-specific modes of dying as cause of death
        $blockedPattern = '/\b(cardiac\s+arrest|respiratory\s+arrest|cardio[\s-]?pulmonary\s+arrest|cardio[\s-]?respiratory\s+arrest|heart\s+stopped|asystole|natural\s+death|old\s+age)\b/i';
        if (preg_match($blockedPattern, $immediateCause) === 1 || preg_match($blockedPattern, $underlyingCause) === 1) {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'WHO MCCD / NABH IMS.3e Violation: "Cardiac arrest", "Respiratory arrest", "Cardiopulmonary arrest", or "Natural death" are modes of dying and CANNOT be certified as the cause of death. Specify the actual underlying disease or injury (e.g., Acute Myocardial Infarction, Septic Shock, Community-Acquired Pneumonia).',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $dtSql = $deathDt !== '' ? str_replace('T', ' ', $deathDt) : $this->nowIst();
        if (strlen($dtSql) === 16) {
            $dtSql .= ':00';
        }

        $seq = $this->db->table('ipd_death_certificates')->countAllResults() + 1;
        $certNo = 'MCCD-' . date('Ymd') . '-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        $payload = [
            'certificate_no' => $certNo,
            'form_type' => in_array($formType, ['Form 4', 'Form 4A'], true) ? $formType : 'Form 4',
            'patient_id' => $patientId,
            'uhid' => $uhid !== '' ? mb_substr($uhid, 0, 60) : null,
            'patient_name' => mb_substr($patientName, 0, 150),
            'ipd_id' => $ipdId > 0 ? $ipdId : null,
            'death_datetime' => $dtSql,
            'immediate_cause' => mb_substr($immediateCause, 0, 255),
            'immediate_interval' => $immediateInt !== '' ? mb_substr($immediateInt, 0, 80) : null,
            'antecedent_cause' => $antecedentCause !== '' ? mb_substr($antecedentCause, 0, 255) : null,
            'antecedent_interval' => $antecedentInt !== '' ? mb_substr($antecedentInt, 0, 80) : null,
            'underlying_cause' => mb_substr($underlyingCause, 0, 255),
            'underlying_interval' => $underlyingInt !== '' ? mb_substr($underlyingInt, 0, 80) : null,
            'other_conditions' => $otherCond !== '' ? $otherCond : null,
            'manner_of_death' => mb_substr($manner, 0, 50),
            'is_pregnancy_related' => $pregRelated,
            'certifying_doctor' => mb_substr($doctor, 0, 120),
            'doctor_reg_no' => $regNo !== '' ? mb_substr($regNo, 0, 80) : null,
            'created_by' => $this->currentActorId(),
            'created_at' => $this->nowIst(),
        ];

        $this->db->table('ipd_death_certificates')->insert($payload);
        $this->auditClinicalUpdate('nabh_death_mccd', 'create', $certNo, null, $payload, $this->currentActorId(), 'IMS.3e WHO MCCD Death Certificate issued');

        // Phase 2: High-priority NABH Death Certificate (MCCD) alert
        try {
            (new \App\Libraries\BridgeNotifyService())->sendRuleAdminAlert(
                'NOTIFY_RULE_NABH_INCIDENT',
                'Death Certificate (MCCD) Issued',
                sprintf('WHO MCCD Certificate %s issued for %s (Cause: %s).', $certNo, $patientName, mb_substr($immediateCause, 0, 100)),
                ['module' => 'nabh_ims', 'event' => 'death_cert_issued', 'cert_no' => $certNo, 'ipd_id' => $ipdId],
                'high'
            );
        } catch (\Throwable $e) {
        }

        return $this->response->setJSON([
            'ok' => 1,
            'message' => 'WHO MCCD Certificate ' . $certNo . ' issued.',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function death_cert_print(int $id)
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $record = $this->db->table('ipd_death_certificates')->where('id', $id)->get(1)->getRowArray();
        if (! $record) {
            return $this->response->setStatusCode(404)->setBody('Death Certificate not found.');
        }

        ClinicalAuditTrail::logRecordAccess(
            'death_certificate_mccd',
            (int) ($record['patient_id'] ?? 0) ?: null,
            (string) ($record['uhid'] ?? ''),
            (string) ($record['certificate_no'] ?? $id),
            'print',
            'WHO/RGI MCCD Form 4/4A printed'
        );

        return view('nabh/death_cert_print', [
            'record' => $record,
            'hospital_name' => $this->readHospitalName(),
        ]);
    }

    private function readHospitalName(): string
    {
        if ($this->db->tableExists('hospital_setting')) {
            $r = $this->db->table('hospital_setting')->select('s_value')->where('s_name', 'H_Name')->get(1)->getRowArray();
            if (! empty($r['s_value'])) {
                return (string) $r['s_value'];
            }
        }

        return 'Hospital';
    }

    // =========================================================================
    // PHASE 2 — STEP 3: IMS.2e — Approved Abbreviation Master & Error-Prone Guard
    // =========================================================================

    private function seedDefaultAbbreviations(): void
    {
        if (! $this->db->tableExists('nabh_abbreviations')) {
            return;
        }
        if ($this->db->table('nabh_abbreviations')->countAllResults() > 0) {
            return;
        }
        $now = $this->nowIst();
        $defaults = [
            // ISMP / NABH Do-Not-Use (Error-Prone) List
            ['abbr' => 'U', 'full_form' => 'Unit (often misread as 0, 4, or cc)', 'category' => 'do_not_use', 'department' => 'Pharmacy / Clinical', 'safe_alternative' => 'Write "unit" in full'],
            ['abbr' => 'IU', 'full_form' => 'International Unit (misread as IV or 10)', 'category' => 'do_not_use', 'department' => 'Pharmacy / Clinical', 'safe_alternative' => 'Write "International Unit"'],
            ['abbr' => 'QD', 'full_form' => 'Once daily (misread as QID)', 'category' => 'do_not_use', 'department' => 'Pharmacy / Clinical', 'safe_alternative' => 'Write "once daily" or "OD"'],
            ['abbr' => 'QOD', 'full_form' => 'Every other day (misread as QD or QID)', 'category' => 'do_not_use', 'department' => 'Pharmacy / Clinical', 'safe_alternative' => 'Write "every other day"'],
            ['abbr' => 'MS / MSO4', 'full_form' => 'Morphine sulfate (confused with MgSO4)', 'category' => 'do_not_use', 'department' => 'Pharmacy / Clinical', 'safe_alternative' => 'Write "morphine sulfate" in full'],
            ['abbr' => 'MgSO4', 'full_form' => 'Magnesium sulfate (confused with MSO4)', 'category' => 'do_not_use', 'department' => 'Pharmacy / Clinical', 'safe_alternative' => 'Write "magnesium sulfate" in full'],
            ['abbr' => 'Trailing Zero (5.0)', 'full_form' => 'Trailing zero after decimal (5.0 misread as 50)', 'category' => 'do_not_use', 'department' => 'Pharmacy / Clinical', 'safe_alternative' => 'Write "5" (never 5.0)'],
            ['abbr' => 'Naked Decimal (.5)', 'full_form' => 'Missing leading zero (.5 misread as 5)', 'category' => 'do_not_use', 'department' => 'Pharmacy / Clinical', 'safe_alternative' => 'Write "0.5" (always leading zero)'],
            ['abbr' => 'μg', 'full_form' => 'Microgram (misread as mg)', 'category' => 'do_not_use', 'department' => 'Pharmacy / Clinical', 'safe_alternative' => 'Write "mcg"'],
            // Hospital-Approved Standard Abbreviations
            ['abbr' => 'OD', 'full_form' => 'Once a day', 'category' => 'approved', 'department' => 'Clinical', 'safe_alternative' => 'Approved'],
            ['abbr' => 'BD', 'full_form' => 'Twice a day', 'category' => 'approved', 'department' => 'Clinical', 'safe_alternative' => 'Approved'],
            ['abbr' => 'TDS', 'full_form' => 'Three times a day', 'category' => 'approved', 'department' => 'Clinical', 'safe_alternative' => 'Approved'],
            ['abbr' => 'QID', 'full_form' => 'Four times a day', 'category' => 'approved', 'department' => 'Clinical', 'safe_alternative' => 'Approved'],
            ['abbr' => 'HS', 'full_form' => 'At bedtime', 'category' => 'approved', 'department' => 'Clinical', 'safe_alternative' => 'Approved'],
            ['abbr' => 'SOS', 'full_form' => 'If required / As needed', 'category' => 'approved', 'department' => 'Clinical', 'safe_alternative' => 'Approved'],
            ['abbr' => 'STAT', 'full_form' => 'Immediately', 'category' => 'approved', 'department' => 'Clinical', 'safe_alternative' => 'Approved'],
            ['abbr' => 'PO', 'full_form' => 'By mouth (Per Oral)', 'category' => 'approved', 'department' => 'Clinical', 'safe_alternative' => 'Approved'],
            ['abbr' => 'IV', 'full_form' => 'Intravenous', 'category' => 'approved', 'department' => 'Clinical', 'safe_alternative' => 'Approved'],
            ['abbr' => 'IM', 'full_form' => 'Intramuscular', 'category' => 'approved', 'department' => 'Clinical', 'safe_alternative' => 'Approved'],
            ['abbr' => 'SC', 'full_form' => 'Subcutaneous', 'category' => 'approved', 'department' => 'Clinical', 'safe_alternative' => 'Approved'],
            ['abbr' => 'BP', 'full_form' => 'Blood Pressure', 'category' => 'approved', 'department' => 'Nursing / Clinical', 'safe_alternative' => 'Approved'],
            ['abbr' => 'SpO2', 'full_form' => 'Peripheral Capillary Oxygen Saturation', 'category' => 'approved', 'department' => 'Nursing / Clinical', 'safe_alternative' => 'Approved'],
            ['abbr' => 'NPO', 'full_form' => 'Nil Per Oral (Nothing by mouth)', 'category' => 'approved', 'department' => 'Nursing / OT', 'safe_alternative' => 'Approved'],
            ['abbr' => 'CBC', 'full_form' => 'Complete Blood Count', 'category' => 'approved', 'department' => 'Pathology', 'safe_alternative' => 'Approved'],
            ['abbr' => 'LFT', 'full_form' => 'Liver Function Test', 'category' => 'approved', 'department' => 'Pathology', 'safe_alternative' => 'Approved'],
            ['abbr' => 'RFT', 'full_form' => 'Renal Function Test', 'category' => 'approved', 'department' => 'Pathology', 'safe_alternative' => 'Approved'],
            ['abbr' => 'ECG', 'full_form' => 'Electrocardiogram', 'category' => 'approved', 'department' => 'Diagnostics', 'safe_alternative' => 'Approved'],
            ['abbr' => 'USG', 'full_form' => 'Ultrasonography', 'category' => 'approved', 'department' => 'Radiology', 'safe_alternative' => 'Approved'],
        ];
        foreach ($defaults as $row) {
            $row['is_active'] = 1;
            $row['updated_by'] = 'System Default';
            $row['updated_at'] = $now;
            $this->db->table('nabh_abbreviations')->insert($row);
        }
    }

    public function abbreviations()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        if (! $this->request->isAJAX()) {
            return view('welcome_message', [
                'initial_route' => current_url(),
                'initial_title' => 'Approved Abbreviations & Do-Not-Use (IMS.2e)',
            ]);
        }
        $this->ensurePhase2Tables();
        $this->seedDefaultAbbreviations();

        $rows = $this->db->table('nabh_abbreviations')
            ->orderBy('category', 'DESC')
            ->orderBy('abbr', 'ASC')
            ->get()
            ->getResultArray();

        $approvedCount = 0;
        $doNotUseCount = 0;
        foreach ($rows as $r) {
            if (($r['category'] ?? '') === 'do_not_use') {
                $doNotUseCount++;
            } else {
                $approvedCount++;
            }
        }

        return view('nabh/abbreviations', [
            'rows' => $rows,
            'approved_count' => $approvedCount,
            'do_not_use_count' => $doNotUseCount,
        ]);
    }

    public function abbreviation_save()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $id = (int) $this->request->getPost('id');
        $abbr = trim((string) $this->request->getPost('abbr'));
        $fullForm = trim((string) $this->request->getPost('full_form'));
        $category = strtolower(trim((string) ($this->request->getPost('category') ?: 'approved')));
        $dept = trim((string) ($this->request->getPost('department') ?: 'All'));
        $safeAlt = trim((string) $this->request->getPost('safe_alternative'));

        if ($abbr === '' || $fullForm === '') {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'Abbreviation and Full Form / Explanation are required.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }
        if (! in_array($category, ['approved', 'do_not_use'], true)) {
            $category = 'approved';
        }

        $payload = [
            'abbr' => mb_substr($abbr, 0, 40),
            'full_form' => mb_substr($fullForm, 0, 200),
            'category' => $category,
            'department' => mb_substr($dept, 0, 80),
            'safe_alternative' => $safeAlt !== '' ? mb_substr($safeAlt, 0, 150) : ($category === 'approved' ? 'Approved' : null),
            'is_active' => 1,
            'updated_by' => $this->currentActorName(),
            'updated_at' => $this->nowIst(),
        ];

        if ($id > 0) {
            $oldRow = $this->db->table('nabh_abbreviations')->where('id', $id)->get(1)->getRowArray();
            $this->db->table('nabh_abbreviations')->where('id', $id)->update($payload);
            $this->auditClinicalUpdate('nabh_abbreviations', 'update', $abbr . '#' . $id, $oldRow, $payload, $this->currentActorId(), 'IMS.2e Abbreviation updated');
        } else {
            $this->db->table('nabh_abbreviations')->insert($payload);
            $newId = (int) $this->db->insertID();
            $this->auditClinicalUpdate('nabh_abbreviations', 'create', $abbr . '#' . $newId, null, $payload, $this->currentActorId(), 'IMS.2e Abbreviation added');
        }

        return $this->response->setJSON(['ok' => 1, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    public function abbreviation_toggle()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $id = (int) $this->request->getPost('id');
        $active = ((int) $this->request->getPost('is_active')) === 1 ? 1 : 0;
        if ($id > 0) {
            $this->db->table('nabh_abbreviations')->where('id', $id)->update([
                'is_active' => $active,
                'updated_by' => $this->currentActorName(),
                'updated_at' => $this->nowIst(),
            ]);
            $this->auditClinicalUpdate('nabh_abbreviations', 'toggle_active', 'ABBR#' . $id, $active ? 0 : 1, $active, $this->currentActorId(), 'IMS.2e Abbreviation status toggled');
        }

        return $this->response->setJSON(['ok' => 1, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    // =========================================================================
    // PHASE 2 — STEP 4: IMS.4a / IMS.4e — ROI / RTI Register & File Tracer Card
    // =========================================================================

    public function mrd_desk()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        if (! $this->request->isAJAX()) {
            return view('welcome_message', [
                'initial_route' => current_url(),
                'initial_title' => 'ROI / RTI & File Tracer (IMS.4a/4e)',
            ]);
        }
        $this->ensurePhase2Tables();

        $roiRows = $this->db->tableExists('mrd_roi_requests')
            ? $this->db->table('mrd_roi_requests')->orderBy('id', 'DESC')->limit(150)->get()->getResultArray()
            : [];
        $tracerRows = $this->db->tableExists('mrd_file_tracer')
            ? $this->db->table('mrd_file_tracer')->orderBy('status', 'ASC')->orderBy('expected_return_date', 'ASC')->orderBy('id', 'DESC')->limit(150)->get()->getResultArray()
            : [];

        $today = date('Y-m-d');
        $roiPending = 0;
        foreach ($roiRows as $r) {
            if (($r['status'] ?? 'pending') === 'pending') {
                $roiPending++;
            }
        }
        $issuedCount = 0;
        $overdueCount = 0;
        foreach ($tracerRows as &$tr) {
            $isIssued = ($tr['status'] ?? 'issued') === 'issued';
            $due = (string) ($tr['expected_return_date'] ?? '');
            $isOverdue = ($isIssued && $due !== '' && $due < $today);
            $tr['is_overdue'] = $isOverdue;
            if ($isIssued) {
                $issuedCount++;
                if ($isOverdue) {
                    $overdueCount++;
                }
            }
        }
        unset($tr);

        return view('nabh/mrd_desk', [
            'roi_rows' => $roiRows,
            'tracer_rows' => $tracerRows,
            'roi_pending' => $roiPending,
            'tracer_issued' => $issuedCount,
            'tracer_overdue' => $overdueCount,
        ]);
    }

    public function roi_save()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $patientId = (int) $this->request->getPost('patient_id');
        $uhid = trim((string) $this->request->getPost('uhid'));
        $patientName = trim((string) $this->request->getPost('patient_name'));
        $reqType = trim((string) ($this->request->getPost('requester_type') ?: 'Patient'));
        $reqName = trim((string) $this->request->getPost('requester_name'));
        $reqContact = trim((string) $this->request->getPost('requester_contact'));
        $purpose = trim((string) $this->request->getPost('purpose'));
        $consentVerified = ((int) $this->request->getPost('consent_verified')) === 1 ? 1 : 0;
        $idVerified = ((int) $this->request->getPost('id_verified')) === 1 ? 1 : 0;

        if ($patientName === '' || $reqName === '' || $purpose === '') {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'Patient, Requester Name, and Purpose of Release are required.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        // Auto-detect active MLC flag for this patient
        $isMlc = 0;
        if ($patientId > 0 && $this->db->tableExists('mlc_records')) {
            $isMlc = $this->db->table('mlc_records')->where('patient_id', $patientId)->countAllResults() > 0 ? 1 : 0;
        }

        $seq = $this->db->table('mrd_roi_requests')->countAllResults() + 1;
        $reqNo = 'ROI-' . date('Ymd') . '-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        $payload = [
            'request_no' => $reqNo,
            'patient_id' => $patientId > 0 ? $patientId : null,
            'uhid' => $uhid !== '' ? mb_substr($uhid, 0, 60) : null,
            'patient_name' => mb_substr($patientName, 0, 150),
            'requester_type' => mb_substr($reqType, 0, 40),
            'requester_name' => mb_substr($reqName, 0, 150),
            'requester_contact' => $reqContact !== '' ? mb_substr($reqContact, 0, 80) : null,
            'purpose' => $purpose,
            'consent_verified' => $consentVerified,
            'id_verified' => $idVerified,
            'is_mlc' => $isMlc,
            'status' => 'pending',
            'created_at' => $this->nowIst(),
        ];

        $this->db->table('mrd_roi_requests')->insert($payload);
        $this->auditClinicalUpdate('nabh_roi', 'create', $reqNo, null, $payload, $this->currentActorId(), 'IMS.4e ROI/RTI request logged');

        return $this->response->setJSON([
            'ok' => 1,
            'message' => 'ROI Request ' . $reqNo . ' logged.',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function roi_decide()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $id = (int) $this->request->getPost('id');
        $decision = strtolower(trim((string) $this->request->getPost('decision')));
        $denialReason = trim((string) $this->request->getPost('denial_reason'));

        $row = $this->db->table('mrd_roi_requests')->where('id', $id)->get(1)->getRowArray();
        if (! $row || ! in_array($decision, ['released', 'denied'], true)) {
            return $this->response->setJSON(['ok' => 0, 'error' => 'Invalid ROI request or decision.', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
        }

        if ($decision === 'released') {
            $isCourtOrPolice = stripos((string) ($row['requester_type'] ?? ''), 'Police') !== false
                || stripos((string) ($row['requester_type'] ?? ''), 'Court') !== false;
            if (! $isCourtOrPolice && ((int) ($row['consent_verified'] ?? 0) !== 1 || (int) ($row['id_verified'] ?? 0) !== 1)) {
                return $this->response->setJSON([
                    'ok' => 0,
                    'error' => 'IMS.4e Gate: Both Written Consent (NABH-IPD-13) and Requester Identity must be verified before releasing records (except Court/Police orders).',
                    'csrfName' => csrf_token(),
                    'csrfHash' => csrf_hash(),
                ]);
            }
        }

        if ($decision === 'denied' && $denialReason === '') {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'IMS.4e Requirement: Denying access requires a documented licensed-clinician / legal rationale.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $now = $this->nowIst();
        $update = [
            'status' => $decision,
            'decision_by' => $this->currentActorName(),
            'denial_reason' => $decision === 'denied' ? $denialReason : null,
            'released_at' => $decision === 'released' ? $now : null,
        ];
        $this->db->table('mrd_roi_requests')->where('id', $id)->update($update);

        $reqNo = (string) ($row['request_no'] ?? ('ROI#' . $id));
        $this->auditClinicalUpdate('nabh_roi', 'decision', $reqNo, (string) ($row['status'] ?? 'pending'), $decision, $this->currentActorId(), $denialReason ?: 'IMS.4e Records released');

        if ($decision === 'released') {
            ClinicalAuditTrail::logRecordAccess(
                'mrd_roi_release',
                (int) ($row['patient_id'] ?? 0) ?: null,
                (string) ($row['uhid'] ?? ''),
                $reqNo,
                'export',
                'Released to ' . ($row['requester_type'] ?? '') . ': ' . ($row['requester_name'] ?? '')
            );
        }

        return $this->response->setJSON(['ok' => 1, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    public function tracer_issue()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $patientId = (int) $this->request->getPost('patient_id');
        $uhid = trim((string) $this->request->getPost('uhid'));
        $patientName = trim((string) $this->request->getPost('patient_name'));
        $fileType = strtoupper(trim((string) ($this->request->getPost('file_type') ?: 'IPD')));
        $fileRef = trim((string) $this->request->getPost('file_ref_no'));
        $issuedTo = trim((string) $this->request->getPost('issued_to'));
        $dept = trim((string) $this->request->getPost('department'));
        $purpose = trim((string) $this->request->getPost('purpose'));
        $expectedReturn = trim((string) $this->request->getPost('expected_return_date')) ?: date('Y-m-d', strtotime('+3 days'));

        if ($uhid === '' || $patientName === '' || $issuedTo === '' || $purpose === '') {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'Patient (UHID & Name), Borrower (Issued To), and Purpose are required.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $payload = [
            'patient_id' => $patientId > 0 ? $patientId : null,
            'uhid' => mb_substr($uhid, 0, 60),
            'patient_name' => mb_substr($patientName, 0, 150),
            'file_type' => in_array($fileType, ['IPD', 'OPD', 'MLC', 'DIAG'], true) ? $fileType : 'IPD',
            'file_ref_no' => $fileRef !== '' ? mb_substr($fileRef, 0, 60) : null,
            'issued_to' => mb_substr($issuedTo, 0, 120),
            'department' => $dept !== '' ? mb_substr($dept, 0, 100) : null,
            'purpose' => mb_substr($purpose, 0, 200),
            'issued_at' => $this->nowIst(),
            'expected_return_date' => $expectedReturn,
            'status' => 'issued',
            'issued_by' => $this->currentActorName(),
        ];
        $this->db->table('mrd_file_tracer')->insert($payload);
        $newId = (int) $this->db->insertID();

        $this->auditClinicalUpdate('nabh_file_tracer', 'issue', $uhid . '#' . $newId, null, $payload, $this->currentActorId(), 'IMS.4a Physical file checked out');

        return $this->response->setJSON(['ok' => 1, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    public function tracer_return()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $id = (int) $this->request->getPost('id');
        if ($id <= 0) {
            return $this->response->setJSON(['ok' => 0, 'error' => 'Invalid tracer ID.', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
        }

        $row = $this->db->table('mrd_file_tracer')->where('id', $id)->get(1)->getRowArray();
        $this->db->table('mrd_file_tracer')->where('id', $id)->where('status', 'issued')->update([
            'status' => 'returned',
            'returned_at' => $this->nowIst(),
            'returned_by' => $this->currentActorName(),
        ]);

        $this->auditClinicalUpdate('nabh_file_tracer', 'return', ((string) ($row['uhid'] ?? '')) . '#' . $id, 'issued', 'returned', $this->currentActorId(), 'IMS.4a Physical file returned to MRD');

        return $this->response->setJSON(['ok' => 1, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    // =========================================================================
    // PHASE 2 — STEP 5: IMS.1a / IMS.1d / IMS.1e — Management MIS & Statutory
    // =========================================================================

    public function mis_statutory()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        if (! $this->request->isAJAX()) {
            return view('welcome_message', [
                'initial_route' => current_url(),
                'initial_title' => 'Management MIS & Statutory Registers',
            ]);
        }
        $this->ensureImsTables();
        $this->ensurePhase2Tables();

        $fromDate = trim((string) ($this->request->getGet('from_date') ?: date('Y-m-01')));
        $toDate = trim((string) ($this->request->getGet('to_date') ?: date('Y-m-d')));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $fromDate = date('Y-m-01');
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $toDate = date('Y-m-d');
        }
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $mis = [
            'opd_visits' => 0,
            'ipd_admissions' => 0,
            'ipd_discharges' => 0,
            'current_census' => 0,
            'total_beds' => 0,
            'bed_occupancy_pct' => 0.0,
            'alos_days' => 0.0,
            'deaths_mccd' => 0,
            'mlc_cases' => 0,
            'avg_mr_audit_score' => 0.0,
            'open_capas' => 0,
        ];

        try {
            if ($this->db->tableExists('opd_master')) {
                $mis['opd_visits'] = (int) $this->db->table('opd_master')
                    ->where('apointment_date >=', $fromDate . ' 00:00:00')
                    ->where('apointment_date <=', $toDate . ' 23:59:59')
                    ->countAllResults();
            }
            if ($this->db->tableExists('ipd_master')) {
                $mis['ipd_admissions'] = (int) $this->db->table('ipd_master')
                    ->where('register_date >=', $fromDate)
                    ->where('register_date <=', $toDate)
                    ->countAllResults();
                $mis['ipd_discharges'] = (int) $this->db->table('ipd_master')
                    ->where('ipd_status', 1)
                    ->where('discharge_date >=', $fromDate)
                    ->where('discharge_date <=', $toDate)
                    ->countAllResults();
                $mis['current_census'] = (int) $this->db->table('ipd_master')
                    ->where('ipd_status', 0)
                    ->countAllResults();

                $alosRow = $this->db->table('ipd_master')
                    ->select('AVG(GREATEST(1, DATEDIFF(discharge_date, register_date))) AS avg_los', false)
                    ->where('ipd_status', 1)
                    ->where('discharge_date >=', $fromDate)
                    ->where('discharge_date <=', $toDate)
                    ->where('discharge_date IS NOT NULL', null, false)
                    ->get(1)
                    ->getRowArray();
                $mis['alos_days'] = round((float) ($alosRow['avg_los'] ?? 0), 2);
            }
            if ($this->db->tableExists('bed_master')) {
                $mis['total_beds'] = (int) $this->db->table('bed_master')
                    ->where('status', 'active')
                    ->countAllResults();
                if ($mis['total_beds'] > 0) {
                    $mis['bed_occupancy_pct'] = round(($mis['current_census'] / $mis['total_beds']) * 100, 1);
                }
            }
            if ($this->db->tableExists('ipd_death_certificates')) {
                $mis['deaths_mccd'] = (int) $this->db->table('ipd_death_certificates')
                    ->where('death_datetime >=', $fromDate . ' 00:00:00')
                    ->where('death_datetime <=', $toDate . ' 23:59:59')
                    ->countAllResults();
            }
            if ($this->db->tableExists('mlc_records')) {
                $mis['mlc_cases'] = (int) $this->db->table('mlc_records')
                    ->where('created_at >=', $fromDate . ' 00:00:00')
                    ->where('created_at <=', $toDate . ' 23:59:59')
                    ->countAllResults();
            }
            if ($this->db->tableExists('nabh_mr_audits')) {
                $mrRow = $this->db->table('nabh_mr_audits')
                    ->selectAvg('avg_score_pct', 'avg_score')
                    ->get(1)
                    ->getRowArray();
                $mis['avg_mr_audit_score'] = round((float) ($mrRow['avg_score'] ?? 0), 1);
            }
            if ($this->db->tableExists('nabh_capa_actions')) {
                $mis['open_capas'] = (int) $this->db->table('nabh_capa_actions')
                    ->where('status !=', 'closed')
                    ->countAllResults();
            }
        } catch (\Throwable $e) {
            log_message('warning', 'MIS dashboard aggregation warning: ' . $e->getMessage());
        }

        $statutoryRows = $this->db->tableExists('statutory_reports_log')
            ? $this->db->table('statutory_reports_log')->orderBy('status', 'ASC')->orderBy('due_date', 'ASC')->limit(150)->get()->getResultArray()
            : [];

        $today = date('Y-m-d');
        $overdueStatutory = 0;
        foreach ($statutoryRows as &$sr) {
            $isOverdue = (($sr['status'] ?? 'pending') === 'pending' && ! empty($sr['due_date']) && (string) $sr['due_date'] < $today);
            $sr['is_overdue'] = $isOverdue;
            if ($isOverdue) {
                $overdueStatutory++;
            }
        }
        unset($sr);

        return view('nabh/mis_statutory', [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'mis' => $mis,
            'statutory_rows' => $statutoryRows,
            'overdue_statutory' => $overdueStatutory,
            'default_person' => $this->currentActorName(),
        ]);
    }

    public function statutory_save()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $type = trim((string) ($this->request->getPost('register_type') ?: 'IDSP'));
        $period = trim((string) $this->request->getPost('reporting_period'));
        $count = max(0, (int) $this->request->getPost('case_count'));
        $authority = trim((string) $this->request->getPost('authority_name'));
        $dueDate = trim((string) $this->request->getPost('due_date'));
        $person = trim((string) ($this->request->getPost('responsible_person') ?: $this->currentActorName()));
        $remarks = trim((string) $this->request->getPost('remarks'));

        if ($period === '' || $dueDate === '') {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'Reporting Period and Due Date are required.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $payload = [
            'register_type' => mb_substr($type, 0, 40),
            'reporting_period' => mb_substr($period, 0, 40),
            'case_count' => $count,
            'authority_name' => $authority !== '' ? mb_substr($authority, 0, 150) : null,
            'due_date' => $dueDate,
            'responsible_person' => mb_substr($person, 0, 120),
            'status' => 'pending',
            'remarks' => $remarks !== '' ? $remarks : null,
            'created_at' => $this->nowIst(),
        ];
        $this->db->table('statutory_reports_log')->insert($payload);
        $newId = (int) $this->db->insertID();

        $this->auditClinicalUpdate('nabh_statutory', 'create', $type . '#' . $newId, null, $payload, $this->currentActorId(), 'IMS.1d Statutory report scheduled/logged');

        return $this->response->setJSON(['ok' => 1, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    public function statutory_submit()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensurePhase2Tables();

        $id = (int) $this->request->getPost('id');
        $ack = trim((string) $this->request->getPost('ack_reference'));
        $status = strtolower(trim((string) ($this->request->getPost('status') ?: 'submitted')));
        if (! in_array($status, ['submitted', 'nil_report'], true)) {
            $status = 'submitted';
        }
        if ($id <= 0) {
            return $this->response->setJSON(['ok' => 0, 'error' => 'Invalid report ID.', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
        }

        $this->db->table('statutory_reports_log')->where('id', $id)->update([
            'status' => $status,
            'submitted_date' => date('Y-m-d'),
            'ack_reference' => $ack !== '' ? mb_substr($ack, 0, 120) : null,
        ]);

        $this->auditClinicalUpdate('nabh_statutory', 'submit', 'STAT#' . $id, 'pending', $status . ($ack !== '' ? ' (Ack: ' . $ack . ')' : ''), $this->currentActorId(), 'IMS.1d Statutory report submitted');

        return $this->response->setJSON(['ok' => 1, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    // =========================================================================
    // PHASE 2 — STEP 6: IMS.2d (>1 Hr Late Entries) & IMS.3f (Emergency Break-Glass)
    // =========================================================================

    private function ensureLoggedInOnly()
    {
        if (! function_exists('auth') || ! auth()->loggedIn()) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(401)->setBody('Unauthorized');
            }

            return redirect()->to(base_url('login'));
        }

        return null;
    }

    public function break_glass()
    {
        if (($guard = $this->ensureLoggedInOnly()) !== null) {
            return $guard;
        }
        if (! $this->request->isAJAX()) {
            return view('welcome_message', [
                'initial_route' => current_url(),
                'initial_title' => 'Emergency Break-Glass & Timeliness (IMS.3f/2d)',
            ]);
        }
        $this->ensureImsTables();

        $recentBreakGlass = $this->db->tableExists('clinical_record_access_log')
            ? $this->db->table('clinical_record_access_log')
                ->where('action', 'break_glass')
                ->orderBy('id', 'DESC')
                ->limit(30)
                ->get()
                ->getResultArray()
            : [];

        $lateEntries = [];
        try {
            if ($this->db->tableExists('ipd_nursing_entries')) {
                $fields = $this->db->getFieldNames('ipd_nursing_entries') ?? [];
                if (in_array('recorded_at', $fields, true) && in_array('created_at', $fields, true)) {
                    $lateEntries = $this->db->table('ipd_nursing_entries n')
                        ->select('n.id, n.ipd_id, n.entry_type, n.recorded_at, n.created_at, n.recorded_by, TIMESTAMPDIFF(MINUTE, n.recorded_at, n.created_at) AS delay_minutes', false)
                        ->where('n.recorded_at IS NOT NULL', null, false)
                        ->where('n.created_at IS NOT NULL', null, false)
                        ->where('TIMESTAMPDIFF(MINUTE, n.recorded_at, n.created_at) > 60', null, false)
                        ->orderBy('n.id', 'DESC')
                        ->limit(50)
                        ->get()
                        ->getResultArray();
                }
            }
        } catch (\Throwable $e) {
        }

        return view('nabh/break_glass', [
            'recent_break_glass' => $recentBreakGlass,
            'late_entries' => $lateEntries,
        ]);
    }

    public function break_glass_search()
    {
        if (($guard = $this->ensureLoggedInOnly()) !== null) {
            return $guard;
        }
        $q = trim((string) $this->request->getGet('q'));
        if (mb_strlen($q) < 2 || ! $this->db->tableExists('patient_master')) {
            return $this->response->setJSON(['items' => []]);
        }

        $rows = $this->db->table('patient_master')
            ->select('id, p_code, p_fname, mphone1, gender, age')
            ->groupStart()
                ->like('p_code', $q)
                ->orLike('p_fname', $q)
                ->orLike('mphone1', $q)
            ->groupEnd()
            ->orderBy('id', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();

        return $this->response->setJSON(['items' => $rows]);
    }

    public function break_glass_access()
    {
        if (($guard = $this->ensureLoggedInOnly()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();

        $patientId = (int) $this->request->getPost('patient_id');
        $reason = trim((string) $this->request->getPost('reason'));
        if ($patientId <= 0 || mb_strlen($reason) < 8) {
            return $this->response->setJSON([
                'ok' => 0,
                'error' => 'Select a patient and enter a specific emergency clinical reason (at least 8 characters).',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $patient = $this->db->table('patient_master')->where('id', $patientId)->get(1)->getRowArray();
        if (! $patient) {
            return $this->response->setJSON(['ok' => 0, 'error' => 'Patient not found.', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
        }

        $uhid = (string) ($patient['p_code'] ?? '');

        // Mandatory high-priority Break-Glass audit alert (IMS.3f / IMS.4a / IMS.4b)
        ClinicalAuditTrail::logRecordAccess(
            'emergency_break_glass',
            $patientId,
            $uhid,
            (string) $patientId,
            'break_glass',
            $reason
        );
        $this->auditClinicalUpdate(
            'nabh_break_glass',
            'emergency_access',
            $uhid ?: ('PID#' . $patientId),
            null,
            ['patient_id' => $patientId, 'uhid' => $uhid, 'patient_name' => (string) ($patient['p_fname'] ?? ''), 'reason' => $reason],
            $this->currentActorId(),
            'IMS.3f Emergency Break-Glass: ' . $reason
        );

        // Phase 2: High-priority NABH Break-Glass Emergency Access alert
        try {
            (new \App\Libraries\BridgeNotifyService())->sendRuleAdminAlert(
                'NOTIFY_RULE_NABH_INCIDENT',
                'NABH Break-Glass Emergency Access',
                sprintf(
                    'User %s accessed patient %s (%s) via Emergency Break-Glass. Reason: %s',
                    $this->currentActorName(),
                    (string) ($patient['p_fname'] ?? 'Patient'),
                    $uhid ?: ('PID#' . $patientId),
                    mb_substr($reason, 0, 120)
                ),
                ['module' => 'nabh_ims', 'event' => 'break_glass_access', 'patient_id' => $patientId, 'uhid' => $uhid],
                'high'
            );
        } catch (\Throwable $e) {
        }

        $opdRecent = $this->db->tableExists('opd_master')
            ? $this->db->table('opd_master')->select('opd_id, opd_code, apointment_date, doc_name, doc_spec')->where('p_id', $patientId)->orderBy('opd_id', 'DESC')->limit(5)->get()->getResultArray()
            : [];
        $ipdRecent = $this->db->tableExists('ipd_master')
            ? $this->db->table('ipd_master')->select('id, ipd_code, register_date, discharge_date, ipd_status, r_doc_name')->where('p_id', $patientId)->orderBy('id', 'DESC')->limit(5)->get()->getResultArray()
            : [];
        $labRecent = $this->db->tableExists('lab_request')
            ? $this->db->table('lab_request')->select('id, report_name, Request_Date, status')->where('patient_id', $patientId)->where('status', 2)->orderBy('id', 'DESC')->limit(5)->get()->getResultArray()
            : [];
        $mlcRecent = $this->db->tableExists('mlc_records')
            ? $this->db->table('mlc_records')->select('mlc_no, police_station, status')->where('patient_id', $patientId)->orderBy('id', 'DESC')->limit(3)->get()->getResultArray()
            : [];

        $riskFlags = [];
        $flagLabels = [
            'is_hypertesion' => 'Hypertension',
            'is_niddm' => 'Diabetes (DM)',
            'is_hbsag' => 'HBsAg+',
            'is_hcv' => 'HCV+',
            'is_hiv_I_II' => 'HIV+',
            'is_smoking' => 'Smoker',
            'is_alcohol' => 'Alcohol',
        ];
        foreach ($flagLabels as $col => $lbl) {
            if (! empty($patient[$col]) && (int) $patient[$col] === 1) {
                $riskFlags[] = $lbl;
            }
        }

        return $this->response->setJSON([
            'ok' => 1,
            'patient' => [
                'id' => (int) $patient['id'],
                'uhid' => $uhid,
                'name' => (string) ($patient['p_fname'] ?? ''),
                'gender' => (string) ($patient['gender'] ?? ''),
                'age' => (string) ($patient['age'] ?? ''),
                'phone' => (string) ($patient['mphone1'] ?? ''),
                'risk_flags' => $riskFlags,
            ],
            'mlc' => $mlcRecent,
            'opd' => $opdRecent,
            'ipd' => $ipdRecent,
            'labs' => $labRecent,
            'logged_at' => $this->nowIst(),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    // =========================================================================
    // PHASE 3: AI NABH Compliance Assistants & Section C Guardrail Layer
    // =========================================================================

    private function ensurePhase3Tables(): void
    {
        if (! $this->db->tableExists('ai_audit_logs')) {
            try {
                (new \App\Database\Migrations\CreateNabhAiAuditLogsTable())->up();
            } catch (\Throwable $e) {
                log_message('warning', 'Auto-ensure ai_audit_logs table failed: ' . $e->getMessage());
            }
        }
    }

    public function ai_assistants()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        if (! $this->request->isAJAX()) {
            return view('welcome_message', [
                'initial_route' => current_url(),
                'initial_title' => 'AI NABH Compliance Assistants',
            ]);
        }
        $this->ensureImsTables();
        $this->ensurePhase2Tables();
        $this->ensurePhase3Tables();

        $logs = $this->db->tableExists('ai_audit_logs')
            ? $this->db->table('ai_audit_logs')->orderBy('id', 'DESC')->limit(50)->get()->getResultArray()
            : [];

        return view('nabh/ai_assistants', [
            'ai_logs' => $logs,
        ]);
    }

    public function ai_assistants_run()
    {
        if (($guard = $this->ensureNabhAccess()) !== null) {
            return $guard;
        }
        $this->ensureImsTables();
        $this->ensurePhase2Tables();
        $this->ensurePhase3Tables();

        $assistantType = trim((string) $this->request->getPost('assistant_type'));
        $patientId = (int) $this->request->getPost('patient_id');
        $inputText = trim((string) $this->request->getPost('input_text'));
        $subMode = trim((string) ($this->request->getPost('sub_mode') ?: 'discharge'));
        $maskPii = ((int) ($this->request->getPost('mask_pii') ?? 1)) === 1;

        $service = new \App\Libraries\NabhAiGuardrailService($this->db);
        $result = $service->runAssistant($assistantType, $patientId, $inputText, $subMode, $maskPii);
        $result['csrfName'] = csrf_token();
        $result['csrfHash'] = csrf_hash();

        return $this->response->setJSON($result);
    }
}
