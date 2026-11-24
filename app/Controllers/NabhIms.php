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
}
