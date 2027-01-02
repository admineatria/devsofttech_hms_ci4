<?php

namespace App\Controllers;

use App\Libraries\OpdPatientContextBuilder;

/**
 * Isolated Next-Gen Parallel OPD Consult v2 (AI-Powered Full-Screen Clinical Panel).
 *
 * - Leaves legacy `Opd_prescription.php` and `billing/opd_prescription_basic.php` 100% untouched.
 * - Reuses existing HMIS database tables (`opd_prescription`, `opd_prescrption_prescribed`,
 *   `opd_med_master`, `opd_advice`, `opd_prescription_investigation`) and existing
 *   `Opd_prescription/*` AJAX CRUD / Save / Print endpoints.
 * - Compatible with Windows Desktop, iPad, and Android Tablets in a distraction-free full-screen view.
 */
class OpdConsultV2 extends BaseController
{
    public function __construct()
    {
        $this->db = db_connect();
    }

    private function canAccess(): bool
    {
        if (! function_exists('auth') || ! auth()->loggedIn()) {
            return false;
        }
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if (method_exists($user, 'can')) {
            return $user->can('opd.doctor-panel.access') || $user->can('doctor_work.access') || $user->can('admin.access');
        }
        return true;
    }

    /**
     * GET /opd-v2/consult/(:num)
     */
    public function consult(int $opdId)
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setBody('Access denied for OPD Consult v2.');
        }

        $ctxBuilder = new OpdPatientContextBuilder($this->db);
        $context = $ctxBuilder->buildForOpd($opdId);
        if (empty($context)) {
            return $this->response->setStatusCode(404)->setBody('OPD visit #' . $opdId . ' not found.');
        }

        // Non-blocking enqueue to priority pre-warm queue if patient memory isn't built yet
        $pIdForQueue = (int) ($context['patient_id'] ?? 0);
        if ($pIdForQueue > 0 && empty($context['ai_memory']) && $this->db->tableExists('opd_ai_prep_queue')) {
            try {
                $existingQ = $this->db->table('opd_ai_prep_queue')
                    ->where('p_id', $pIdForQueue)
                    ->whereIn('status', ['pending', 'processing'])
                    ->countAllResults();
                if ($existingQ === 0) {
                    $nowQ = date('Y-m-d H:i:s');
                    $this->db->table('opd_ai_prep_queue')->insert([
                        'p_id'       => $pIdForQueue,
                        'opd_id'     => $opdId,
                        'job_type'   => 'patient_prewarm',
                        'priority'   => 1,
                        'status'     => 'pending',
                        'created_at' => $nowQ,
                        'updated_at' => $nowQ,
                    ]);
                }
            } catch (\Throwable $e) {}
        }

        // Load or create live opd_prescription session (exact same schema as legacy Consult)
        $prescRow = [];
        $sessionId = 0;
        if ($this->db->tableExists('opd_prescription')) {
            $prescRow = $this->db->table('opd_prescription')
                ->where('opd_id', $opdId)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray() ?? [];

            if (empty($prescRow)) {
                $fields = $this->db->getFieldNames('opd_prescription');
                $ins = [];
                if (in_array('opd_id', $fields, true)) $ins['opd_id'] = $opdId;
                if (in_array('p_id', $fields, true)) $ins['p_id'] = (int) ($context['patient_id'] ?? 0);
                if (in_array('doc_id', $fields, true)) $ins['doc_id'] = (int) ($context['doctor_id'] ?? 0);
                if (in_array('date_opd_visit', $fields, true)) $ins['date_opd_visit'] = date('Y-m-d');
                if (! empty($ins)) {
                    $this->db->table('opd_prescription')->insert($ins);
                    $sessionId = (int) $this->db->insertID();
                    $prescRow = $this->db->table('opd_prescription')->where('id', $sessionId)->get(1)->getRowArray() ?? [];
                }
            } else {
                $sessionId = (int) ($prescRow['id'] ?? 0);
            }
        }

        // Restore latest AI session for this OPD (so reload/re-open never loses AI transcript or draft!)
        $latestAiSession = null;
        if ($this->db->tableExists('opd_ai_scribe_trials')) {
            $latestAiSession = $this->db->table('opd_ai_scribe_trials')
                ->where('opd_id', $opdId)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray() ?: null;
        }

        // Load saved Rx Group templates (all up to 300, prioritizing current doctor's templates first)
        $rxGroups = [];
        if ($this->db->tableExists('opd_prescription_template')) {
            try {
                $tFields = $this->db->getFieldNames('opd_prescription_template');
                $nameCol = in_array('rx_group_name', $tFields, true)
                    ? 'rx_group_name'
                    : (in_array('template_name', $tFields, true) ? 'template_name' : (in_array('name', $tFields, true) ? 'name' : null));
                if ($nameCol !== null && in_array('id', $tFields, true)) {
                    $sel = ['id', $nameCol . ' as name'];
                    $hasDocId = in_array('doc_id', $tFields, true);
                    if ($hasDocId) $sel[] = 'doc_id';
                    $builder = $this->db->table('opd_prescription_template')->select(implode(',', $sel));
                    if ($hasDocId && ! empty($context['doctor_id'])) {
                        $docId = (int) $context['doctor_id'];
                        $builder->orderBy("(CASE WHEN doc_id = {$docId} THEN 0 ELSE 1 END)", 'ASC', false);
                    }
                    $rxGroups = $builder->orderBy($nameCol, 'ASC')
                        ->limit(300)
                        ->get()
                        ->getResultArray();
                }
            } catch (\Throwable $e) {
                $rxGroups = [];
            }
        }

        // Load Co-Morbidities master + patient's selected co-morbidities
        $morbidityOptions = [];
        $selectedMorbidities = [];
        if ($this->db->tableExists('morbidities_master')) {
            try {
                $mFields = $this->db->getFieldNames('morbidities_master');
                $mLabel = in_array('morbidity_name', $mFields, true)
                    ? 'morbidity_name'
                    : (in_array('name', $mFields, true) ? 'name' : (in_array('title', $mFields, true) ? 'title' : null));
                if ($mLabel !== null && in_array('id', $mFields, true)) {
                    $morbidityOptions = $this->db->table('morbidities_master')
                        ->select('id, ' . $mLabel . ' as label')
                        ->orderBy($mLabel, 'ASC')
                        ->limit(25)
                        ->get()
                        ->getResultArray();
                }
            } catch (\Throwable $e) {}
        }
        $patientId = (int) ($context['patient_id'] ?? 0);
        if ($patientId > 0 && $this->db->tableExists('patient_morbidities')) {
            try {
                $pmFields = $this->db->getFieldNames('patient_morbidities');
                $fkCol = in_array('morbidity_id', $pmFields, true) ? 'morbidity_id' : 'morbidities_id';
                if (in_array($fkCol, $pmFields, true)) {
                    $pmRows = $this->db->table('patient_morbidities')
                        ->select($fkCol . ' as mid')
                        ->where('p_id', $patientId)
                        ->get()
                        ->getResultArray();
                    foreach ($pmRows as $pmr) {
                        $selectedMorbidities[] = (int) ($pmr['mid'] ?? 0);
                    }
                }
            } catch (\Throwable $e) {}
        }

        // Extract unique recent complaints from patient's past visits for 1-click quick chips
        $recentComplaints = [];
        foreach (($context['past_visits'] ?? []) as $pv) {
            $cRaw = trim((string) ($pv['complaints'] ?? ''));
            if ($cRaw === '') continue;
            foreach (preg_split('/[,;\n]+/', $cRaw) ?: [] as $part) {
                $part = trim($part);
                if ($part !== '' && ! in_array($part, $recentComplaints, true)) {
                    $recentComplaints[] = $part;
                }
            }
        }
        $recentComplaints = array_slice($recentComplaints, 0, 8);

        // Load patient profile picture URL (matching Patient::patient_record logic)
        $patientPhotoUrl = '';
        if ($patientId > 0 && $this->db->tableExists('patient_master')) {
            try {
                $pFields = $this->db->getFieldNames('patient_master');
                $selCols = ['id'];
                if (in_array('profile_picture', $pFields, true)) $selCols[] = 'profile_picture';
                if (in_array('profile_file_id', $pFields, true)) $selCols[] = 'profile_file_id';
                $pRow = $this->db->table('patient_master')->select(implode(',', $selCols))->where('id', $patientId)->get(1)->getRowArray() ?? [];
                $picPath = trim((string) ($pRow['profile_picture'] ?? ''));
                if ($picPath === '' && ! empty($pRow['profile_file_id']) && $this->db->tableExists('file_upload_data')) {
                    $fRow = $this->db->table('file_upload_data')->select('full_path')->where('id', (int) $pRow['profile_file_id'])->get(1)->getRowArray();
                    $picPath = trim((string) ($fRow['full_path'] ?? ''));
                }
                if ($picPath !== '') {
                    $pos = strpos($picPath, '/uploads/');
                    $relPath = $pos !== false ? substr($picPath, $pos) : $picPath;
                    $patientPhotoUrl = base_url(ltrim($relPath, '/'));
                }
            } catch (\Throwable $e) {}
        }

        // Load recorded consultation videos for this OPD session
        $sessionVideos = [];
        if ($this->db->tableExists('file_upload_data')) {
            try {
                $vRows = $this->db->table('file_upload_data')
                    ->select('id, file_name, full_path, insert_date')
                    ->where('opd_id', $opdId)
                    ->like('file_name', 'consult_video_', 'after')
                    ->orderBy('id', 'DESC')
                    ->limit(10)
                    ->get()
                    ->getResultArray();
                foreach ($vRows as $vr) {
                    $fp = (string) ($vr['full_path'] ?? '');
                    $pos = strpos($fp, '/uploads/');
                    $rel = $pos !== false ? substr($fp, $pos) : $fp;
                    if ($rel !== '') {
                        $sessionVideos[] = [
                            'id'          => (int) ($vr['id'] ?? 0),
                            'file_name'   => (string) ($vr['file_name'] ?? ''),
                            'url'         => base_url(ltrim($rel, '/')),
                            'insert_date' => (string) ($vr['insert_date'] ?? ''),
                        ];
                    }
                }
            } catch (\Throwable $e) {}
        }

        return view('opd_consult_v2/workspace', [
            'opd_id'               => $opdId,
            'opd_session_id'       => $sessionId,
            'patient_context'      => $context,
            'patient_photo_url'    => $patientPhotoUrl,
            'session_videos'       => $sessionVideos,
            'prescription'         => $prescRow,
            'latest_ai_session'    => $latestAiSession,
            'rx_groups'            => $rxGroups,
            'morbidity_options'    => $morbidityOptions,
            'selected_morbidities' => $selectedMorbidities,
            'recent_complaints'    => $recentComplaints,
        ]);
    }

    /**
     * POST /opd-v2/save-photo/(:num)
     * Captures a webcam snapshot from Consult v2 and stores it in patient_master.profile_picture.
     */
    public function savePatientPhoto(int $patientId)
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Access denied']);
        }
        if ($patientId <= 0) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'error' => 'Invalid patient ID']);
        }

        $dataUri = (string) ($this->request->getPost('image_data') ?? '');
        if ($dataUri === '' || ! str_contains($dataUri, 'base64,')) {
            return $this->response->setStatusCode(400)->setJSON([
                'ok'       => false,
                'error'    => 'Invalid image data.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        [$meta, $encoded] = explode('base64,', $dataUri, 2);
        $mime = 'image/jpeg';
        if (preg_match('/data:(image\/[a-zA-Z0-9.+-]+);/i', $meta, $match)) {
            $mime = strtolower($match[1]);
        }
        $binary = base64_decode($encoded, true);
        if ($binary === false || strlen($binary) < 200 || strlen($binary) > 5 * 1024 * 1024) {
            return $this->response->setStatusCode(400)->setJSON([
                'ok'       => false,
                'error'    => 'Image decode failed or file too large (max 5 MB).',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $ext = match ($mime) {
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => 'jpg',
        };

        $uploadDir = rtrim(FCPATH, '\\/') . '/uploads/patient';
        if (! is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $filename = 'profile_' . $patientId . '_' . time() . '.' . $ext;
        $fullPath = $uploadDir . '/' . $filename;
        if (@file_put_contents($fullPath, $binary) === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'       => false,
                'error'    => 'Failed to write image file.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $publicPath = '/uploads/patient/' . $filename;

        try {
            $insertId = 0;
            if ($this->db->tableExists('file_upload_data')) {
                $fCols = $this->db->getFieldNames('file_upload_data');
                $fData = [];
                if (in_array('file_name', $fCols, true)) $fData['file_name'] = $filename;
                if (in_array('file_type', $fCols, true)) $fData['file_type'] = $mime;
                if (in_array('file_path', $fCols, true)) $fData['file_path'] = $uploadDir . '/';
                if (in_array('full_path', $fCols, true)) $fData['full_path'] = $fullPath;
                if (in_array('file_ext', $fCols, true))  $fData['file_ext']  = '.' . $ext;
                if (in_array('file_size', $fCols, true)) $fData['file_size'] = round(strlen($binary) / 1024, 2);
                if (in_array('pid', $fCols, true))       $fData['pid']       = $patientId;
                if (in_array('show_type', $fCols, true)) $fData['show_type'] = 1;
                if (in_array('insert_date', $fCols, true)) $fData['insert_date'] = date('Y-m-d H:i:s');
                if (! empty($fData)) {
                    $this->db->table('file_upload_data')->insert($fData);
                    $insertId = (int) $this->db->insertID();
                }
            }

            if ($this->db->tableExists('patient_master')) {
                $pCols = $this->db->getFieldNames('patient_master');
                $upd = [];
                if (in_array('profile_picture', $pCols, true)) $upd['profile_picture'] = $publicPath;
                if ($insertId > 0 && in_array('profile_file_id', $pCols, true)) $upd['profile_file_id'] = $insertId;
                if (! empty($upd)) {
                    $this->db->table('patient_master')->where('id', $patientId)->update($upd);
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', '[OpdConsultV2::savePatientPhoto] DB update error: ' . $e->getMessage());
        }

        return $this->response->setJSON([
            'ok'        => true,
            'photo_url' => base_url(ltrim($publicPath, '/')),
            'path'      => $publicPath,
            'csrfName'  => csrf_token(),
            'csrfHash'  => csrf_hash(),
        ]);
    }

    /**
     * POST /opd-v2/video-chunk/(:num)
     * Appends continuous MediaRecorder WebM/MP4 video chunks for an OPD consultation session.
     */
    public function uploadVideoChunk(int $opdId)
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Access denied']);
        }
        if ($opdId <= 0) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'error' => 'Invalid OPD ID']);
        }

        $chunkFile = $this->request->getFile('chunk');
        if (! $chunkFile || ! $chunkFile->isValid()) {
            return $this->response->setStatusCode(400)->setJSON([
                'ok'       => false,
                'error'    => 'No valid video chunk received.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $rawKey = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($this->request->getPost('session_key') ?? ''));
        if ($rawKey === '') {
            $rawKey = 'opd' . $opdId . '_' . time();
        }
        $chunkIndex = max(0, (int) ($this->request->getPost('chunk_index') ?? 0));
        $patientId  = max(0, (int) ($this->request->getPost('patient_id') ?? 0));
        $mimeType   = trim((string) ($this->request->getPost('mime_type') ?? 'video/webm'));
        $ext        = str_contains(strtolower($mimeType), 'mp4') ? 'mp4' : 'webm';

        $dateFolder = date('Ymd');
        $uploadDir  = rtrim(FCPATH, '\\/') . '/uploads/opd_videos/' . $dateFolder;
        if (! is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $fileName = 'consult_video_' . $rawKey . '.' . $ext;
        $fullPath = $uploadDir . '/' . $fileName;
        $publicPath = '/uploads/opd_videos/' . $dateFolder . '/' . $fileName;

        $bytes = @file_get_contents($chunkFile->getTempName());
        if ($bytes === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'       => false,
                'error'    => 'Unable to read uploaded chunk.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        if (@file_put_contents($fullPath, $bytes, FILE_APPEND | LOCK_EX) === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'       => false,
                'error'    => 'Unable to append video chunk.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $totalSize = @filesize($fullPath) ?: strlen($bytes);

        // Register once in file_upload_data (show_type=1 so OCR daemon does not try to Vision-OCR video files)
        if ($chunkIndex === 0 && $this->db->tableExists('file_upload_data')) {
            try {
                $existing = $this->db->table('file_upload_data')
                    ->where('opd_id', $opdId)
                    ->where('file_name', $fileName)
                    ->countAllResults();
                if ($existing === 0) {
                    $fCols = $this->db->getFieldNames('file_upload_data');
                    $fData = [];
                    if (in_array('file_name', $fCols, true))   $fData['file_name']   = $fileName;
                    if (in_array('file_type', $fCols, true))   $fData['file_type']   = $mimeType;
                    if (in_array('file_path', $fCols, true))   $fData['file_path']   = $uploadDir . '/';
                    if (in_array('full_path', $fCols, true))   $fData['full_path']   = $fullPath;
                    if (in_array('file_ext', $fCols, true))    $fData['file_ext']    = '.' . $ext;
                    if (in_array('file_size', $fCols, true))   $fData['file_size']   = round($totalSize / 1024, 2);
                    if (in_array('opd_id', $fCols, true))      $fData['opd_id']      = $opdId;
                    if (in_array('pid', $fCols, true) && $patientId > 0) $fData['pid'] = $patientId;
                    if (in_array('show_type', $fCols, true))   $fData['show_type']   = 1;
                    if (in_array('insert_date', $fCols, true)) $fData['insert_date'] = date('Y-m-d H:i:s');
                    if (! empty($fData)) {
                        $this->db->table('file_upload_data')->insert($fData);
                    }
                }
            } catch (\Throwable $e) {
                log_message('warning', '[OpdConsultV2::uploadVideoChunk] DB register error: ' . $e->getMessage());
            }
        } elseif ($this->db->tableExists('file_upload_data')) {
            try {
                $this->db->table('file_upload_data')
                    ->where('opd_id', $opdId)
                    ->where('file_name', $fileName)
                    ->update(['file_size' => round($totalSize / 1024, 2)]);
            } catch (\Throwable $e) {}
        }

        return $this->response->setJSON([
            'ok'          => true,
            'chunk_index' => $chunkIndex,
            'bytes_total' => $totalSize,
            'video_url'   => base_url(ltrim($publicPath, '/')),
            'file_name'   => $fileName,
            'csrfName'    => csrf_token(),
            'csrfHash'    => csrf_hash(),
        ]);
    }
}
