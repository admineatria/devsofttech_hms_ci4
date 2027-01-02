<?php

namespace App\Controllers;

use App\Libraries\OpdMedicineGrounder;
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

    /**
     * POST /opd-v2/normalize-history-meds
     * Normalizes external/scanned prescription medicines:
     * 1) Strips leading form prefix (TAB., CAP., SYP., INJ., etc.) into `med_type`.
     * 2) Grounds against hospital's `opd_med_master` (reusing existing med_id & defaults when found).
     * 3) Converts external dose patterns (1-0-0, 1-0-1, 0-0-1, 1-1-1, रोज़, जब ज़रूरत, Daily, etc.)
     *    into standard HMS dosage, frequency (OD/BD/TDS/QID/HS/SOS/Weekly), timing (AF/BF/WF/HS),
     *    route (Oral/IV/Topical/Inhalation), and duration.
     */
    public function normalizeHistoryMeds()
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Access denied']);
        }

        $json = $this->request->getJSON(true) ?: [];
        $items = is_array($json['medicines'] ?? null) ? $json['medicines'] : [];
        if (empty($items)) {
            return $this->response->setJSON([
                'ok'        => true,
                'medicines' => [],
                'csrfName'  => csrf_token(),
                'csrfHash'  => csrf_hash(),
            ]);
        }

        $grounder = new OpdMedicineGrounder($this->db);
        $out = [];

        foreach ($items as $raw) {
            if (! is_array($raw)) continue;

            $rawName   = trim((string) ($raw['med_name'] ?? $raw['brand'] ?? $raw['name'] ?? $raw['salt'] ?? ''));
            if ($rawName === '') continue;

            $rawDose   = trim((string) ($raw['dosage'] ?? $raw['dose'] ?? ''));
            $rawFreq   = trim((string) ($raw['dosage_freq'] ?? $raw['freq'] ?? $raw['frequency'] ?? ''));
            $rawWhen   = trim((string) ($raw['dosage_when'] ?? $raw['when'] ?? ''));
            $rawDays   = trim((string) ($raw['no_of_days'] ?? $raw['duration'] ?? $raw['days'] ?? ''));
            $rawRemark = trim((string) ($raw['remark'] ?? $raw['instructions'] ?? ''));

            // 1. Parse leading/trailing formulation prefix out of raw medicine name
            [$cleanName, $parsedForm] = $this->parseMedicineNameAndForm($rawName, trim((string) ($raw['med_type'] ?? '')));

            // 2. Ground against hospital's opd_med_master (avoid matching dirty prefixed entries)
            $gRes = $grounder->groundSingle([
                'source_type'      => 'scanned_rx',
                'brand_hint'       => $cleanName,
                'salt_hint'        => trim((string) ($raw['salt'] ?? '')),
                'formulation_hint' => $parsedForm,
            ]);

            $medId       = 0;
            $finalName   = $cleanName;
            $finalForm   = $parsedForm;
            $masterWhen  = '';
            $masterRoute = '';
            $matched     = false;

            $best = $gRes['matched_item'] ?? null;
            if (is_array($best) && (int) ($best['match_score'] ?? 0) >= 75) {
                $bestName = trim((string) ($best['med_name'] ?? ''));
                // Prefer clean master entries that don't start with dirty "TAB." / "CAP." prefix
                if ($bestName !== '' && ! preg_match('/^(TAB|CAP|SYP|SYR|INJ|OINT|CREAM|GEL)\.\s*/i', $bestName)) {
                    $medId       = (int) ($best['med_id'] ?? 0);
                    $finalName   = $bestName;
                    $mForm       = $this->normalizeFormCode((string) ($best['med_type'] ?? ''));
                    if ($mForm !== '') $finalForm = $mForm;
                    $masterWhen  = trim((string) ($best['dosage_when'] ?? ''));
                    $masterRoute = trim((string) ($best['dosage_where'] ?? ''));
                    $matched     = true;
                }
            }

            if ($finalForm === '') {
                $finalForm = 'TAB';
            }

            // 3. Normalize dose, frequency, timing, route, and duration into HMS standard format
            $norm = $this->normalizeDoseAndFrequency(
                $rawDose,
                $rawFreq,
                $rawWhen,
                $rawDays,
                $rawRemark,
                $finalForm,
                $masterWhen,
                $masterRoute
            );

            $out[] = [
                'med_id'       => $medId,
                'med_name'     => strtoupper($finalName),
                'med_type'     => $finalForm,
                'dosage'       => $norm['dosage'],
                'dosage_freq'  => $norm['dosage_freq'],
                'dosage_when'  => $norm['dosage_when'],
                'dosage_where' => $norm['dosage_where'],
                'no_of_days'   => $norm['no_of_days'],
                'remark'       => $norm['remark'],
                'matched'      => $matched,
            ];
        }

        return $this->response->setJSON([
            'ok'        => true,
            'medicines' => $out,
            'csrfName'  => csrf_token(),
            'csrfHash'  => csrf_hash(),
        ]);
    }

    /**
     * Strip leading dosage-form prefixes (TAB., CAP., SYP., INJ., etc.) and infer standard HMS med_type.
     *
     * @return array{0:string,1:string} [cleanName, formCode]
     */
    private function parseMedicineNameAndForm(string $rawName, string $hintForm = ''): array
    {
        $name = trim(preg_replace('/\s+/', ' ', $rawName) ?? $rawName);
        $form = $this->normalizeFormCode($hintForm);

        $prefixMap = [
            '/^(?:TAB(?:LET)?S?\.?|T\.)\s+/i'           => 'TAB',
            '/^(?:CAP(?:SULE)?S?\.?|C\.)\s+/i'          => 'CAP',
            '/^(?:SYP\.?|SYRUP|SYR\.?)\s+/i'            => 'SYR',
            '/^(?:SUSP(?:ENSION)?\.?)\s+/i'             => 'SUSP',
            '/^(?:SOLN\.?|SOLUTION)\s+/i'               => 'SOLN',
            '/^(?:INJ(?:ECTION)?\.?)\s+/i'              => 'INJ',
            '/^(?:EYE\s+DROPS?\.?)\s+/i'                => 'EYE DROP',
            '/^(?:EAR\s+DROPS?\.?)\s+/i'                => 'EAR DROP',
            '/^(?:NASAL\s+DROPS?\.?)\s+/i'              => 'NASAL DROP',
            '/^(?:NASAL\s+SPRAY\.?)\s+/i'               => 'NASAL SPRAY',
            '/^(?:DROPS?\.?)\s+/i'                      => 'DROPS',
            '/^(?:OINT(?:MENT)?\.?)\s+/i'               => 'OINT',
            '/^(?:CREAM\.?|CRM\.?)\s+/i'                => 'CREAM',
            '/^(?:GEL\.?)\s+/i'                         => 'GEL',
            '/^(?:LOTION\.?)\s+/i'                      => 'LOTION',
            '/^(?:SPRAY\.?)\s+/i'                       => 'SPRAY',
            '/^(?:INHALER\.?|INH\.?)\s+/i'              => 'INHALER',
            '/^(?:ROTACAP\.?|TRANSCAP\.?)\s+/i'         => 'INHALER',
            '/^(?:RESPULES?\.?)\s+/i'                   => 'RESPULES',
            '/^(?:SACHET\.?|POWDER\.?|PDR\.?)\s+/i'     => 'SACHET',
        ];

        foreach ($prefixMap as $pattern => $mappedForm) {
            if (preg_match($pattern, $name) === 1) {
                $name = trim((string) preg_replace($pattern, '', $name, 1));
                $form = $mappedForm;
                break;
            }
        }

        // Infer form from trailing words if still unset (e.g. "FANFLOW ROTACAP", "GABATEL OINT", "PANTOP INJ")
        if ($form === '') {
            if (preg_match('/\b(ROTACAP|TRANSCAP|INHALER|MDI|TURBUHALER)\b/i', $name) === 1) {
                $form = 'INHALER';
            } elseif (preg_match('/\b(RESPULES?)\b/i', $name) === 1) {
                $form = 'RESPULES';
            } elseif (preg_match('/\b(EYE\s+DROP)\b/i', $name) === 1) {
                $form = 'EYE DROP';
            } elseif (preg_match('/\b(NASAL\s+SPRAY)\b/i', $name) === 1) {
                $form = 'NASAL SPRAY';
            } elseif (preg_match('/\b(OINT|OINTMENT)\b/i', $name) === 1) {
                $form = 'OINT';
            } elseif (preg_match('/\b(CREAM)\b/i', $name) === 1) {
                $form = 'CREAM';
            } elseif (preg_match('/\b(GEL)\b/i', $name) === 1) {
                $form = 'GEL';
            } elseif (preg_match('/\b(LOTION)\b/i', $name) === 1) {
                $form = 'LOTION';
            } elseif (preg_match('/\b(SYP|SYRUP|SYR)\b/i', $name) === 1) {
                $form = 'SYR';
            } elseif (preg_match('/\b(SUSP|SUSPENSION)\b/i', $name) === 1) {
                $form = 'SUSP';
            } elseif (preg_match('/\b(INJ|INJECTION)\b/i', $name) === 1) {
                $form = 'INJ';
            } elseif (preg_match('/\b(SACHET|GRANULES)\b/i', $name) === 1) {
                $form = 'SACHET';
            } elseif (preg_match('/\b(CAP|CAPSULE)\b/i', $name) === 1) {
                $form = 'CAP';
            } elseif (preg_match('/\b(DROPS?)\b/i', $name) === 1) {
                $form = 'DROPS';
            } else {
                $form = 'TAB';
            }
        }

        return [$name !== '' ? $name : $rawName, $form];
    }

    private function normalizeFormCode(string $raw): string
    {
        $u = strtoupper(trim($raw));
        if ($u === '') return '';
        return match ($u) {
            'TABLET', 'TABLETS', 'TAB.' => 'TAB',
            'CAPSULE', 'CAPSULES', 'CAP.' => 'CAP',
            'SYRUP', 'SYP', 'SYP.', 'SYR.' => 'SYR',
            'SUSPENSION', 'SUSP.' => 'SUSP',
            'INJECTION', 'INJ.' => 'INJ',
            'OINTMENT', 'OINT.' => 'OINT',
            'ROTACAP', 'TRANSCAP', 'MDI' => 'INHALER',
            default => $u,
        };
    }

    /**
     * Convert external dose/frequency strings (1-0-0, 1-0-1, 0-0-1, 1-1-1, रोज़, जब ज़रूरत, Daily)
     * into standard HMS dosage, frequency, timing, route, and duration.
     *
     * @return array{dosage:string,dosage_freq:string,dosage_when:string,dosage_where:string,no_of_days:string,remark:string}
     */
    private function normalizeDoseAndFrequency(
        string $rawDose,
        string $rawFreq,
        string $rawWhen,
        string $rawDays,
        string $rawRemark,
        string $form,
        string $masterWhen = '',
        string $masterRoute = ''
    ): array {
        $combined = trim($rawDose . ' ' . $rawFreq . ' ' . $rawWhen . ' ' . $rawRemark);
        $lower    = mb_strtolower($combined, 'UTF-8');

        $unitLabel = match ($form) {
            'CAP'          => 'Cap',
            'SYR', 'SUSP', 'SOLN' => 'ml',
            'DROPS', 'EYE DROP', 'EAR DROP', 'NASAL DROP' => 'Drops',
            'INJ'          => 'Inj',
            'INHALER'      => 'Puff',
            'RESPULES'     => 'Respule',
            'SACHET'       => 'Sachet',
            'CREAM', 'OINT', 'GEL', 'LOTION' => 'Apply Thinly',
            default        => 'Tab',
        };

        $dosage = '';
        $freq   = '';
        $when   = '';
        $remark = $rawRemark;

        // 1. Detect SOS / PRN / जब ज़रूरत first (overrides dummy 1-0-0 / 0-0-0 patterns from external HMS!)
        $isSos = (bool) preg_match('/\b(sos|prn|as needed|when required|stat)\b|जब\s*ज़रूरत|जब\s*जरूरत|आवश्यकता/iu', $combined);

        // 2. Detect X-Y-Z or X-Y-Z-W pattern (e.g., 1-0-0, 1-0-1, 0-0-1, 1-1-1, 0-0-0, 1/2-0-0, 2-0-2)
        if (preg_match('/\b(\d+(?:\.\d+)?|½|1\/2)\s*-\s*(\d+(?:\.\d+)?|½|1\/2)\s*-\s*(\d+(?:\.\d+)?|½|1\/2)(?:\s*-\s*(\d+(?:\.\d+)?|½|1\/2))?\b/u', $combined, $m) === 1) {
            $toNum = static fn(string $v): float => ($v === '½' || $v === '1/2') ? 0.5 : (float) $v;
            $slots = [$toNum($m[1]), $toNum($m[2]), $toNum($m[3])];
            if (isset($m[4]) && $m[4] !== '') {
                $slots[] = $toNum($m[4]);
            }
            $nonZero = array_values(array_filter($slots, static fn(float $v): bool => $v > 0));
            $count   = count($nonZero);

            if ($count === 0) {
                $freq = 'SOS';
            } else {
                $qtyVal = $nonZero[0];
                $qtyStr = ($qtyVal === 0.5) ? '1/2' : ((floor($qtyVal) == $qtyVal) ? (string) ((int) $qtyVal) : (string) $qtyVal);
                $dosage = ($unitLabel === 'Apply Thinly') ? 'Apply Thinly' : ($qtyStr . ' ' . $unitLabel);

                if ($count === 1) {
                    if ($slots[2] > 0 && $slots[0] == 0 && $slots[1] == 0) {
                        $freq = 'HS'; // 0-0-1 = Night / Bedtime
                    } else {
                        $freq = 'OD'; // 1-0-0 or 0-1-0
                    }
                } elseif ($count === 2) {
                    $freq = 'BD'; // 1-0-1, 1-1-0, 0-1-1
                } elseif ($count === 3) {
                    $freq = 'TDS'; // 1-1-1
                } else {
                    $freq = 'QID'; // 1-1-1-1
                }
            }
        }

        // 3. Apply explicit SOS or text-based frequency if not set by X-Y-Z
        if ($isSos) {
            $freq = 'SOS';
        } elseif ($freq === '') {
            if (preg_match('/weekly|once\s+a\s+week|हफ्ते\s+में\s+एक|सप्ताह/iu', $combined) === 1) {
                $freq = 'Weekly';
            } elseif (preg_match('/\b(qid|q\.i\.d|four\s+times?)\b|चार\s+बार/iu', $combined) === 1) {
                $freq = 'QID';
            } elseif (preg_match('/\b(tds|tid|t\.d\.s|thrice|three\s+times?)\b|तीन\s+बार/iu', $combined) === 1) {
                $freq = 'TDS';
            } elseif (preg_match('/\b(bd|bid|b\.d|twice|two\s+times?)\b|दो\s+बार/iu', $combined) === 1) {
                $freq = 'BD';
            } elseif (preg_match('/\b(hs|h\.s|bt|bed\s*time|at\s+night)\b|रात\s+को|सोते\s+समय/iu', $combined) === 1) {
                $freq = 'HS';
            } elseif (preg_match('/\b(od|qd|o\.d|daily|once\s+a\s+day|once\s+daily)\b|रोज़|रोज|प्रतिदिन/iu', $combined) === 1) {
                $freq = 'OD';
            } else {
                $freq = 'OD';
            }
        }

        // 4. Default dosage if not derived from X-Y-Z
        if ($dosage === '') {
            if ($rawDose !== '' && ! preg_match('/^\d+(?:\.\d+)?\s*-\s*\d+/', $rawDose)) {
                $dosage = $rawDose;
            } elseif ($unitLabel === 'Apply Thinly') {
                $dosage = 'Apply Thinly';
            } elseif ($unitLabel === 'ml') {
                $dosage = '5 ml';
            } elseif ($unitLabel === 'Drops') {
                $dosage = '2 Drops';
            } else {
                $dosage = '1 ' . $unitLabel;
            }
        }

        // 5. Timing (When): explicit text > hospital master default > smart default
        if (preg_match('/empty\s+stomach|खाली\s*पेट|\bes\b/iu', $combined) === 1) {
            $when = 'ES';
        } elseif (preg_match('/before\s+(?:food|meal|breakfast)|\b(bf|bbf|ac)\b|खाने\s+से\s+पहले|नाश्ते\s+से\s+पहले/iu', $combined) === 1) {
            $when = 'BF';
        } elseif (preg_match('/with\s+(?:food|meal)|\bwf\b|खाने\s+के\s+साथ/iu', $combined) === 1) {
            $when = 'WF';
        } elseif (preg_match('/after\s+(?:food|meal|dinner|breakfast)|\b(af|ad|pc)\b|खाने\s+के\s+बाद/iu', $combined) === 1) {
            $when = 'AF';
        } elseif ($masterWhen !== '' && $masterWhen !== '0') {
            $when = $masterWhen;
        } elseif ($freq === 'HS') {
            $when = 'AD';
        } else {
            $when = 'After Food (AF)';
        }

        // 6. Route (Where): hospital master default > form inference
        $route = ($masterRoute !== '' && $masterRoute !== '0') ? $masterRoute : match ($form) {
            'INJ', 'IV FLUID' => 'IV / Inj',
            'CREAM', 'OINT', 'GEL', 'LOTION', 'SPRAY', 'SHAMPOO', 'SOAP', 'OIL', 'DUSTING POWDER', 'PATCH' => 'Topical',
            'INHALER', 'RESPULES' => 'Inhalation',
            'EYE DROP', 'EYE OINT' => 'Eye',
            'EAR DROP' => 'Ear',
            'NASAL SPRAY', 'NASAL DROP' => 'Nasal',
            default => 'Oral',
        };

        // 7. Duration normalization
        $days = trim($rawDays);
        if ($days === '') {
            $days = '5 Days';
        } elseif (preg_match('/^(\d+)\s*(?:d|day|days|दिन)$/iu', $days, $dm) === 1) {
            $n = (int) $dm[1];
            $days = $n . ($n === 1 ? ' Day' : ' Days');
        } elseif (preg_match('/^(\d+)\s*(?:w|wk|week|weeks|हफ्ते|सप्ताह)$/iu', $days, $wm) === 1) {
            $n = (int) $wm[1];
            $days = $n . ($n === 1 ? ' Week' : ' Weeks');
        } elseif (preg_match('/^(\d+)\s*(?:m|mo|mon|month|months|महीने|माह)$/iu', $days, $mm) === 1) {
            $n = (int) $mm[1];
            $days = $n . ($n === 1 ? ' Month' : ' Months');
        }

        return [
            'dosage'       => $dosage,
            'dosage_freq'  => $freq,
            'dosage_when'  => $when,
            'dosage_where' => $route,
            'no_of_days'   => $days,
            'remark'       => $remark,
        ];
    }

    /**
     * GET /opd-v2/scan-file/(:num)
     * Streams original scanned image/PDF (X-Ray, ECG, Echo, Rx) from `file_upload_data`
     * for both current CI4 uploads and legacy HMIS upload paths.
     */
    public function serveScanFile(int $fileId)
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setBody('Access denied');
        }
        if ($fileId <= 0 || ! $this->db->tableExists('file_upload_data')) {
            return $this->response->setStatusCode(404)->setBody('Scan not found');
        }

        $row = $this->db->table('file_upload_data')
            ->select('id, file_name, full_path, file_ext, file_type')
            ->where('id', $fileId)
            ->get(1)
            ->getRowArray();

        if (! $row) {
            return $this->response->setStatusCode(404)->setBody('Scan not found');
        }

        $rawPath = str_replace('\\', '/', trim((string) ($row['full_path'] ?? '')));
        $candidates = [];
        if ($rawPath !== '') {
            $candidates[] = $rawPath;
            $pos = strpos($rawPath, '/uploads/');
            if ($pos !== false) {
                $rel = ltrim(substr($rawPath, $pos), '/');
                $candidates[] = rtrim(FCPATH, '\\/') . '/' . $rel;
                $candidates[] = rtrim(ROOTPATH, '\\/') . '/public/' . $rel;
            }
        }

        $resolved = '';
        foreach ($candidates as $cand) {
            $real = @realpath($cand);
            if ($real !== false && is_file($real) && is_readable($real)) {
                $resolved = $real;
                break;
            }
        }

        if ($resolved === '') {
            return $this->response->setStatusCode(404)->setBody('File missing on disk');
        }

        $ext = strtolower(pathinfo($resolved, PATHINFO_EXTENSION));
        $allowedMimes = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'gif'  => 'image/gif',
            'bmp'  => 'image/bmp',
            'pdf'  => 'application/pdf',
        ];
        if (! isset($allowedMimes[$ext])) {
            return $this->response->setStatusCode(415)->setBody('Unsupported file type');
        }

        $mime = $allowedMimes[$ext];
        $bytes = @file_get_contents($resolved);
        if ($bytes === false) {
            return $this->response->setStatusCode(500)->setBody('Unable to read file');
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($resolved) . '"')
            ->setHeader('Cache-Control', 'private, max-age=3600')
            ->setBody($bytes);
    }
}
