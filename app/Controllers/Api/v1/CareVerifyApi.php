<?php

namespace App\Controllers\Api\v1;

use App\Controllers\BaseController;

class CareVerifyApi extends BaseController
{
    /**
     * Mobile-first + Tablet-responsive E-Atria CareVerify workspace at /app/care-verify
     */
    public function index()
    {
        $this->ensureBedsideTasksTable();

        $loggedIn = $this->isAuthenticatedStaff();
        $userInfo = $loggedIn ? $this->currentStaffIdentity() : ['id' => 0, 'name' => 'Guest'];
        $hospitalName = $this->getHospitalSetting('H_Name', 'E-Atria Hospital');
        $lanUrl = $this->getHospitalSetting('MOBILE_APP_LAN_URL', '');
        $liveUrl = $this->getHospitalSetting('MOBILE_APP_LIVE_URL', rtrim(base_url(), '/'));

        return view('app/care_verify', [
            'is_logged_in'  => $loggedIn,
            'hospital_name' => $hospitalName,
            'staff_name'    => $userInfo['name'],
            'staff_id'      => $userInfo['id'],
            'lan_url'       => $lanUrl,
            'live_url'      => $liveUrl,
        ]);
    }

    /**
     * POST /api/v1/care-verify/login
     * Dedicated mobile-only login (never redirects to Desktop HMS dashboard).
     */
    public function mobileLogin()
    {
        $input = $this->request->getJSON(true) ?: $this->request->getPost();
        $identity = trim((string) ($input['identity'] ?? $input['username'] ?? $input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if ($identity === '' || $password === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 0,
                'message' => 'Please enter username/email and password.',
            ]);
        }

        try {
            if (function_exists('auth')) {
                $creds = str_contains($identity, '@')
                    ? ['email' => $identity, 'password' => $password]
                    : ['username' => $identity, 'password' => $password];

                $result = auth('session')->attempt($creds);
                if (! $result->isOK() && ! str_contains($identity, '@')) {
                    // Fallback: try email field in case login uses email
                    $result = auth('session')->attempt(['email' => $identity, 'password' => $password]);
                }

                if ($result->isOK()) {
                    $staff = $this->currentStaffIdentity();
                    return $this->response->setJSON([
                        'status'     => 1,
                        'message'    => 'Logged in successfully.',
                        'staff_name' => $staff['name'],
                    ]);
                }

                return $this->response->setStatusCode(401)->setJSON([
                    'status'  => 0,
                    'message' => $result->reason() ?: 'Invalid username or password.',
                ]);
            }
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 0,
                'message' => 'Login error: ' . $e->getMessage(),
            ]);
        }

        return $this->response->setStatusCode(401)->setJSON([
            'status'  => 0,
            'message' => 'Authentication service unavailable.',
        ]);
    }

    /**
     * POST /api/v1/care-verify/logout
     */
    public function mobileLogout()
    {
        try {
            if (function_exists('auth') && auth()->loggedIn()) {
                auth()->logout();
            }
            session()->remove(['user_id', 'username', 'pwa_auth_nurse_id', 'pwa_auth_doctor_id']);
        } catch (\Throwable $e) {}

        return $this->response->setJSON(['status' => 1, 'message' => 'Logged out.']);
    }

    /**
     * GET /api/v1/care-verify/health
     * Lightweight ping endpoint used by Android APK for 1.5s LAN reachability check.
     */
    public function health()
    {
        return $this->response->setJSON([
            'ok'            => 1,
            'app'           => 'E-Atria CareVerify',
            'hospital_name' => $this->getHospitalSetting('H_Name', 'E-Atria Hospital'),
            'server_time'   => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * GET /api/v1/care-verify/tasks
     */
    public function tasks()
    {
        if (! $this->isAuthenticatedStaff()) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $this->ensureBedsideTasksTable();
        $db = db_connect();

        $status = trim((string) ($this->request->getGet('status') ?? 'pending'));
        $role   = trim((string) ($this->request->getGet('role') ?? ''));
        $search = trim((string) ($this->request->getGet('q') ?? ''));
        $limit  = min(100, max(10, (int) ($this->request->getGet('limit') ?? 50)));

        $builder = $db->table('hmis_bedside_tasks');

        if ($status !== '' && $status !== 'all') {
            if ($status === 'open') {
                $builder->whereIn('status', ['pending', 'in_progress']);
            } else {
                $builder->where('status', $status);
            }
        }

        if ($role !== '' && $role !== 'all') {
            $builder->where('target_role', $role);
        }

        if ($search !== '') {
            $builder->groupStart()
                ->like('patient_name', $search)
                ->orLike('uhid', $search)
                ->orLike('abha_number', $search)
                ->orLike('ward_name', $search)
                ->orLike('bed_number', $search)
                ->orLike('nhcx_case_id', $search)
                ->orLike('title', $search)
                ->groupEnd();
        }

        $rows = $builder
            ->orderBy("CASE WHEN priority = 'urgent' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        // Quick counts for dashboard pills
        $countsRow = $db->query("
            SELECT
                SUM(CASE WHEN status IN ('pending','in_progress') THEN 1 ELSE 0 END) AS open_total,
                SUM(CASE WHEN status IN ('pending','in_progress') AND task_type IN ('abha_verify','nhcx_preauth_kyc','nhcx_discharge_kyc') THEN 1 ELSE 0 END) AS kyc_open,
                SUM(CASE WHEN status IN ('pending','in_progress') AND task_type = 'nhcx_query_reply' THEN 1 ELSE 0 END) AS query_open,
                SUM(CASE WHEN status IN ('pending','in_progress') AND task_type = 'bedside_photo' THEN 1 ELSE 0 END) AS photo_open,
                SUM(CASE WHEN status = 'completed' AND DATE(completed_at) = CURDATE() THEN 1 ELSE 0 END) AS completed_today
            FROM hmis_bedside_tasks
        ")->getRowArray() ?: [];

        return $this->response->setJSON([
            'status' => 1,
            'tasks'  => $rows,
            'counts' => [
                'open_total'      => (int) ($countsRow['open_total'] ?? 0),
                'kyc_open'        => (int) ($countsRow['kyc_open'] ?? 0),
                'query_open'      => (int) ($countsRow['query_open'] ?? 0),
                'photo_open'      => (int) ($countsRow['photo_open'] ?? 0),
                'completed_today' => (int) ($countsRow['completed_today'] ?? 0),
            ],
        ]);
    }

    /**
     * POST /api/v1/care-verify/tasks/create
     * Desk-to-Bedside push from NHCX Wizard, Patient Profile, or TPA Query Desk.
     */
    public function createTask()
    {
        if (! $this->isAuthenticatedStaff()) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $this->ensureBedsideTasksTable();
        $db = db_connect();
        $input = $this->request->getJSON(true) ?: $this->request->getPost();

        $taskType = trim((string) ($input['task_type'] ?? 'abha_verify'));
        $allowedTypes = ['abha_verify', 'nhcx_preauth_kyc', 'nhcx_discharge_kyc', 'bedside_photo', 'nhcx_query_reply'];
        if (! in_array($taskType, $allowedTypes, true)) {
            $taskType = 'abha_verify';
        }

        $patientId   = (int) ($input['patient_id'] ?? 0);
        $ipdId       = (int) ($input['ipd_id'] ?? 0);
        $nhcxCaseId  = trim((string) ($input['nhcx_case_id'] ?? ''));
        $abhaNumber  = trim((string) ($input['abha_number'] ?? ''));
        $patientName = trim((string) ($input['patient_name'] ?? ''));
        $uhid        = trim((string) ($input['uhid'] ?? ''));
        $wardName    = trim((string) ($input['ward_name'] ?? ''));
        $bedNumber   = trim((string) ($input['bed_number'] ?? ''));
        $stage       = trim((string) ($input['stage'] ?? ''));
        $targetRole  = trim((string) ($input['target_role'] ?? ($taskType === 'nhcx_query_reply' ? 'doctor' : 'careverify')));
        $priority    = trim((string) ($input['priority'] ?? 'normal')) === 'urgent' ? 'urgent' : 'normal';
        $title       = trim((string) ($input['title'] ?? ''));
        $instructions = trim((string) ($input['instructions'] ?? ''));

        // Auto-enrich from patient_master (strictly p_fname; p_lname does not exist)
        if ($patientId > 0) {
            $pRow = $db->table('patient_master')
                ->select('id, p_code, p_fname, abha_id')
                ->where('id', $patientId)
                ->get(1)
                ->getRowArray();
            if ($pRow) {
                if ($patientName === '') $patientName = (string) ($pRow['p_fname'] ?? '');
                if ($uhid === '') $uhid = (string) ($pRow['p_code'] ?? '');
                if ($abhaNumber === '') $abhaNumber = (string) ($pRow['abha_id'] ?? '');
            }
        }

        // Auto-enrich Ward / Bed from active IPD if available
        if (($ipdId > 0 || $patientId > 0) && ($wardName === '' || $bedNumber === '')) {
            $ipdSql = "SELECT i.id AS ipd_id, i.bed_no, w.ward_name
                       FROM ipd_master i
                       LEFT JOIN bed_master b ON (b.current_ipd_id = i.id OR (b.bed_number = i.bed_no AND i.bed_no != ''))
                       LEFT JOIN ward_master w ON b.ward_id = w.id
                       WHERE " . ($ipdId > 0 ? "i.id = ?" : "i.p_id = ? AND i.ipd_status = 0") . "
                       ORDER BY i.id DESC LIMIT 1";
            $ipdRow = $db->query($ipdSql, [$ipdId > 0 ? $ipdId : $patientId])->getRowArray();
            if ($ipdRow) {
                if ($ipdId <= 0) $ipdId = (int) ($ipdRow['ipd_id'] ?? 0);
                if ($wardName === '') $wardName = (string) ($ipdRow['ward_name'] ?? '');
                if ($bedNumber === '') $bedNumber = (string) ($ipdRow['bed_no'] ?? '');
            }
        }

        if ($title === '') {
            $titleMap = [
                'abha_verify'        => 'Bedside ABHA Biometric Verification',
                'nhcx_preauth_kyc'   => 'PMJAY / NHCX Pre-Auth Bedside Biometric KYC',
                'nhcx_discharge_kyc' => 'PMJAY / NHCX Discharge Bedside Biometric KYC',
                'bedside_photo'      => 'Bedside Geo-Tagged Photo / Consent Capture',
                'nhcx_query_reply'   => 'NHCX Payer Clinical Query Reply Needed',
            ];
            $title = $titleMap[$taskType] ?? 'Bedside Verification Task';
        }

        $staff = $this->currentStaffIdentity();
        $now = date('Y-m-d H:i:s');

        $data = [
            'task_type'        => $taskType,
            'patient_id'       => $patientId > 0 ? $patientId : null,
            'ipd_id'           => $ipdId > 0 ? $ipdId : null,
            'nhcx_case_id'     => $nhcxCaseId !== '' ? $nhcxCaseId : null,
            'abha_number'      => $abhaNumber !== '' ? $abhaNumber : null,
            'patient_name'     => $patientName !== '' ? $patientName : 'Patient',
            'uhid'             => $uhid,
            'ward_name'        => $wardName,
            'bed_number'       => $bedNumber,
            'stage'            => $stage !== '' ? $stage : null,
            'target_role'      => $targetRole,
            'assigned_user_id' => ! empty($input['assigned_user_id']) ? (int) $input['assigned_user_id'] : null,
            'priority'         => $priority,
            'title'            => $title,
            'instructions'     => $instructions !== '' ? $instructions : null,
            'status'           => 'pending',
            'created_by'       => $staff['id'],
            'created_by_name'  => $staff['name'],
            'created_at'       => $now,
            'updated_at'       => $now,
        ];

        $db->table('hmis_bedside_tasks')->insert($data);
        $taskId = (int) $db->insertID();

        return $this->response->setJSON([
            'status'  => 1,
            'task_id' => $taskId,
            'message' => 'Task pushed to E-Atria CareVerify mobile queue.',
            'task'    => array_merge(['id' => $taskId], $data),
        ]);
    }

    /**
     * POST /api/v1/care-verify/tasks/(:num)/complete
     */
    public function completeTask(int $taskId)
    {
        if (! $this->isAuthenticatedStaff()) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $this->ensureBedsideTasksTable();
        $db = db_connect();
        $input = $this->request->getJSON(true) ?: $this->request->getPost();

        $existing = $db->table('hmis_bedside_tasks')->where('id', $taskId)->get(1)->getRowArray();
        if (! $existing) {
            return $this->response->setStatusCode(404)->setJSON(['status' => 0, 'message' => 'Task not found']);
        }

        $staff = $this->currentStaffIdentity();
        $now = date('Y-m-d H:i:s');

        $update = [
            'status'              => 'completed',
            'verification_method' => trim((string) ($input['verification_method'] ?? ($existing['verification_method'] ?? 'completed'))),
            'reply_text'          => isset($input['reply_text']) ? trim((string) $input['reply_text']) : ($existing['reply_text'] ?? null),
            'attachment_path'     => isset($input['attachment_path']) && trim((string) $input['attachment_path']) !== ''
                                        ? trim((string) $input['attachment_path'])
                                        : ($existing['attachment_path'] ?? null),
            'geo_lat'             => isset($input['geo_lat']) ? trim((string) $input['geo_lat']) : ($existing['geo_lat'] ?? null),
            'geo_lng'             => isset($input['geo_lng']) ? trim((string) $input['geo_lng']) : ($existing['geo_lng'] ?? null),
            'completed_by'        => $staff['id'],
            'completed_by_name'   => $staff['name'],
            'completed_at'        => $now,
            'updated_at'          => $now,
        ];

        $db->table('hmis_bedside_tasks')->where('id', $taskId)->update($update);

        return $this->response->setJSON([
            'status'  => 1,
            'message' => 'Task marked completed.',
            'task_id' => $taskId,
        ]);
    }

    /**
     * POST /api/v1/care-verify/tasks/(:num)/cancel
     */
    public function cancelTask(int $taskId)
    {
        if (! $this->isAuthenticatedStaff()) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $this->ensureBedsideTasksTable();
        $db = db_connect();
        $db->table('hmis_bedside_tasks')->where('id', $taskId)->update([
            'status'     => 'cancelled',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON(['status' => 1, 'message' => 'Task cancelled.']);
    }

    /**
     * GET /api/v1/care-verify/patients
     * Returns admitted IPD ward patients (default) or searches patient_master by UHID/name/mobile/ABHA.
     */
    public function patients()
    {
        if (! $this->isAuthenticatedStaff()) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $db = db_connect();
        $q = trim((string) ($this->request->getGet('q') ?? ''));
        $mode = trim((string) ($this->request->getGet('mode') ?? 'ipd'));

        if ($mode === 'search' && $q !== '') {
            $sql = "SELECT p.id AS patient_id, p.p_code AS uhid, p.p_fname AS patient_name,
                           p.gender, p.age, p.mphone1 AS mobile,
                           p.abha_id AS abha_number, p.abha_address,
                           COALESCE(p.abha_verified, 0) AS abha_verified,
                           i.id AS ipd_id, i.ipd_code, i.bed_no AS bed_number, w.ward_name
                    FROM patient_master p
                    LEFT JOIN ipd_master i ON i.p_id = p.id AND i.ipd_status = 0
                    LEFT JOIN bed_master b ON (b.current_ipd_id = i.id OR (b.bed_number = i.bed_no AND i.bed_no != ''))
                    LEFT JOIN ward_master w ON b.ward_id = w.id
                    WHERE p.p_fname LIKE ? OR p.p_code LIKE ? OR p.mphone1 LIKE ? OR p.abha_id LIKE ?
                    ORDER BY p.id DESC
                    LIMIT 40";
            $like = '%' . $q . '%';
            $rows = $db->query($sql, [$like, $like, $like, $like])->getResultArray();
        } else {
            $sql = "SELECT i.id AS ipd_id, i.ipd_code, i.p_id AS patient_id, i.bed_no AS bed_number,
                           COALESCE(w.ward_name, 'General Ward') AS ward_name,
                           p.p_code AS uhid, p.p_fname AS patient_name, p.gender, p.age,
                           p.mphone1 AS mobile, p.abha_id AS abha_number, p.abha_address,
                           COALESCE(p.abha_verified, 0) AS abha_verified
                    FROM ipd_master i
                    INNER JOIN patient_master p ON p.id = i.p_id
                    LEFT JOIN bed_master b ON (b.current_ipd_id = i.id OR (b.bed_number = i.bed_no AND i.bed_no != ''))
                    LEFT JOIN ward_master w ON b.ward_id = w.id
                    WHERE i.ipd_status = 0
                    " . ($q !== '' ? "AND (p.p_fname LIKE ? OR p.p_code LIKE ? OR i.bed_no LIKE ? OR w.ward_name LIKE ? OR p.abha_id LIKE ?)" : "") . "
                    GROUP BY i.id
                    ORDER BY w.ward_name ASC, i.bed_no ASC
                    LIMIT 80";
            if ($q !== '') {
                $like = '%' . $q . '%';
                $rows = $db->query($sql, [$like, $like, $like, $like, $like])->getResultArray();
            } else {
                $rows = $db->query($sql)->getResultArray();
            }
        }

        return $this->response->setJSON([
            'status'   => 1,
            'patients' => $rows,
        ]);
    }

    /**
     * POST /api/v1/care-verify/photo/upload
     * Saves a geo-tagged bedside photo (JPEG base64 from webcam/native camera) and optionally marks task completed.
     */
    public function uploadBedsidePhoto()
    {
        if (! $this->isAuthenticatedStaff()) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $input = $this->request->getJSON(true) ?: $this->request->getPost();
        $photoData = trim((string) ($input['photo_data'] ?? ''));
        $patientId = (int) ($input['patient_id'] ?? 0);
        $taskId    = (int) ($input['task_id'] ?? 0);
        $geoLat    = trim((string) ($input['geo_lat'] ?? ''));
        $geoLng    = trim((string) ($input['geo_lng'] ?? ''));
        $caption   = trim((string) ($input['caption'] ?? 'Bedside Geo-Tagged Photo'));

        if ($photoData === '') {
            return $this->response->setStatusCode(400)->setJSON(['status' => 0, 'message' => 'Photo image data is required.']);
        }

        if (preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $photoData, $m)) {
            $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
            $binary = base64_decode($m[2], true);
        } else {
            $ext = 'jpg';
            $binary = base64_decode($photoData, true);
        }

        if ($binary === false || strlen($binary) < 200) {
            return $this->response->setStatusCode(400)->setJSON(['status' => 0, 'message' => 'Invalid image payload.']);
        }

        $subDir = 'uploads/bedside_photos/' . date('Ym');
        $targetDir = FCPATH . $subDir;
        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $fileName = 'bedside_p' . ($patientId > 0 ? $patientId : '0') . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $fullPath = $targetDir . DIRECTORY_SEPARATOR . $fileName;
        if (@file_put_contents($fullPath, $binary) === false) {
            return $this->response->setStatusCode(500)->setJSON(['status' => 0, 'message' => 'Unable to save photo on server.']);
        }

        $relativePath = $subDir . '/' . $fileName;

        if ($taskId > 0) {
            $this->ensureBedsideTasksTable();
            $staff = $this->currentStaffIdentity();
            $now = date('Y-m-d H:i:s');
            db_connect()->table('hmis_bedside_tasks')->where('id', $taskId)->update([
                'status'              => 'completed',
                'verification_method' => 'geo_photo',
                'attachment_path'     => $relativePath,
                'geo_lat'             => $geoLat !== '' ? $geoLat : null,
                'geo_lng'             => $geoLng !== '' ? $geoLng : null,
                'reply_text'          => $caption,
                'completed_by'        => $staff['id'],
                'completed_by_name'   => $staff['name'],
                'completed_at'        => $now,
                'updated_at'          => $now,
            ]);
        }

        return $this->response->setJSON([
            'status'    => 1,
            'message'   => 'Bedside geo-tagged photo saved successfully.',
            'file_path' => $relativePath,
            'url'       => base_url($relativePath),
        ]);
    }

    protected function isAuthenticatedStaff(): bool
    {
        if (function_exists('auth') && auth()->loggedIn()) {
            return true;
        }
        $session = session();
        if ((int) ($session->get('user_id') ?? 0) > 0) return true;
        if ((int) ($session->get('pwa_auth_nurse_id') ?? 0) > 0) return true;
        if ((int) ($session->get('pwa_auth_doctor_id') ?? 0) > 0) return true;

        $token = trim((string) $this->request->getHeaderLine('X-Device-Token'));
        if ($token === '') {
            $authHeader = trim((string) $this->request->getHeaderLine('Authorization'));
            if (preg_match('/Bearer\s+([a-f0-9]{64})/i', $authHeader, $m)) {
                $token = $m[1];
            }
        }
        if ($token !== '' && strlen($token) === 64) {
            if (service('cache')->get('api_device_token_' . $token)) {
                return true;
            }
            $nurses = db_connect()->table('nurse_master')
                ->select('id, nurse_code, device_code')
                ->where('is_active', 1)
                ->where('device_code IS NOT NULL')
                ->where('device_code !=', '')
                ->get()->getResultArray();
            foreach ($nurses as $nurse) {
                $expected = hash_hmac('sha256', $nurse['id'] . '_' . ($nurse['nurse_code'] ?? ''), (string) $nurse['device_code']);
                if (hash_equals($expected, $token)) {
                    service('cache')->save('api_device_token_' . $token, ['role' => 'nurse', 'id' => (int) $nurse['id']], 86400 * 30);
                    return true;
                }
            }
        }
        return false;
    }

    protected function currentStaffIdentity(): array
    {
        if (function_exists('auth') && auth()->loggedIn()) {
            $u = auth()->user();
            return [
                'id'   => (int) ($u->id ?? 0),
                'name' => trim((string) ($u->username ?? $u->name ?? 'HMS Staff')),
            ];
        }
        $session = session();
        return [
            'id'   => (int) ($session->get('user_id') ?? $session->get('pwa_auth_nurse_id') ?? $session->get('pwa_auth_doctor_id') ?? 0),
            'name' => trim((string) ($session->get('username') ?? $session->get('pwa_auth_nurse_name') ?? $session->get('pwa_auth_doctor_name') ?? 'Hospital Staff')),
        ];
    }

    protected function getHospitalSetting(string $name, string $default = ''): string
    {
        try {
            $row = db_connect()->table('hospital_setting')
                ->select('s_value')
                ->where('s_name', $name)
                ->get(1)
                ->getRowArray();
            $val = trim((string) ($row['s_value'] ?? ''));
            return $val !== '' ? $val : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    protected function ensureBedsideTasksTable(): void
    {
        $db = db_connect();
        if ($db->tableExists('hmis_bedside_tasks')) {
            return;
        }

        $db->query("
            CREATE TABLE IF NOT EXISTS `hmis_bedside_tasks` (
                `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `task_type` VARCHAR(40) NOT NULL DEFAULT 'abha_verify',
                `patient_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                `ipd_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                `nhcx_case_id` VARCHAR(64) NULL DEFAULT NULL,
                `abha_number` VARCHAR(32) NULL DEFAULT NULL,
                `patient_name` VARCHAR(150) NOT NULL DEFAULT '',
                `uhid` VARCHAR(64) NOT NULL DEFAULT '',
                `ward_name` VARCHAR(100) NOT NULL DEFAULT '',
                `bed_number` VARCHAR(40) NOT NULL DEFAULT '',
                `stage` VARCHAR(30) NULL DEFAULT NULL,
                `target_role` VARCHAR(40) NOT NULL DEFAULT 'careverify',
                `assigned_user_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                `priority` VARCHAR(20) NOT NULL DEFAULT 'normal',
                `title` VARCHAR(255) NOT NULL DEFAULT '',
                `instructions` TEXT NULL DEFAULT NULL,
                `reply_text` TEXT NULL DEFAULT NULL,
                `attachment_path` VARCHAR(500) NULL DEFAULT NULL,
                `geo_lat` VARCHAR(32) NULL DEFAULT NULL,
                `geo_lng` VARCHAR(32) NULL DEFAULT NULL,
                `verification_method` VARCHAR(40) NULL DEFAULT NULL,
                `status` VARCHAR(24) NOT NULL DEFAULT 'pending',
                `created_by` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_by_name` VARCHAR(120) NULL DEFAULT NULL,
                `completed_by` INT(11) UNSIGNED NULL DEFAULT NULL,
                `completed_by_name` VARCHAR(120) NULL DEFAULT NULL,
                `completed_at` DATETIME NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_bedside_tasks_queue` (`status`, `target_role`, `created_at`),
                KEY `idx_bedside_tasks_patient` (`patient_id`),
                KEY `idx_bedside_tasks_nhcx_case` (`nhcx_case_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }
}
