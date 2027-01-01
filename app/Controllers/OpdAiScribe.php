<?php

namespace App\Controllers;

use App\Libraries\AiGatewayService;
use App\Libraries\OpdMedicineGrounder;
use App\Libraries\OpdPatientContextBuilder;

/**
 * Isolated Parallel Controller for Live Ambient AI OPD Scribe (Beta Shadow/Trial Mode).
 *
 * CRITICAL GUARANTEE:
 * - Zero edits to existing Opd_prescription controller or live prescription workflow.
 * - In Beta Shadow Mode, this controller NEVER writes to `opd_prescription` or
 *   `opd_prescrption_prescribed`. All AI outputs are saved strictly to `opd_ai_scribe_trials`
 *   for side-by-side accuracy review against the doctor's real prescription.
 */
class OpdAiScribe extends BaseController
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
     * GET /opd-ai/consult/(:num)
     * Renders the parallel Beta Shadow/Trial Live Ambient AI OPD Scribe screen.
     */
    public function consult(int $opdId)
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setBody('Access denied for OPD AI Scribe.');
        }

        $ctxBuilder = new OpdPatientContextBuilder($this->db);
        $context = $ctxBuilder->buildForOpd($opdId);
        if (empty($context)) {
            return $this->response->setStatusCode(404)->setBody('OPD visit #' . $opdId . ' not found.');
        }

        $existingTrials = [];
        $latestTrial = null;
        if ($this->db->tableExists('opd_ai_scribe_trials')) {
            $existingTrials = $this->db->table('opd_ai_scribe_trials')
                ->select('id, created_at, updated_at, model_used, latency_ms, doctor_rating')
                ->where('opd_id', $opdId)
                ->orderBy('id', 'DESC')
                ->limit(5)
                ->get()
                ->getResultArray();

            $latestTrial = $this->db->table('opd_ai_scribe_trials')
                ->where('opd_id', $opdId)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray() ?: null;
        }

        return view('opd_ai_scribe/consult', [
            'opd_id'          => $opdId,
            'patient_context' => $context,
            'existing_trials' => $existingTrials,
            'latest_trial'    => $latestTrial,
            'beta_mode'       => true,
        ]);
    }

    /**
     * POST /opd-ai/api/session/(:num)
     * Server-to-server call to EAtria_AI_Gateway to issue a short-lived ephemeral WSS token.
     */
    public function createSession(int $opdId)
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Access denied']);
        }

        $ctxBuilder = new OpdPatientContextBuilder($this->db);
        $context = $ctxBuilder->buildForOpd($opdId);
        if (empty($context)) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'OPD visit not found']);
        }

        $json = $this->request->getJSON(true) ?: [];
        $langHint = trim((string) ($json['language_hint'] ?? $this->request->getPost('language_hint') ?? 'hi-en'));
        $includeBrief = (bool) ($json['include_pre_consult_brief'] ?? false);

        $payload = [
            'opd_id'                    => $opdId,
            'doctor_id'                 => (int) ($context['doctor_id'] ?? 0),
            'patient_id'                => (int) ($context['patient_id'] ?? 0),
            'doctor_name'               => (string) ($context['demographics']['doctor_name'] ?? ''),
            'language_hint'             => $langHint !== '' ? $langHint : 'hi-en',
            'patient_context'           => $context,
            'include_pre_consult_brief' => $includeBrief,
        ];

        $res = $this->callAiGatewayJson('/v1/opd-scribe/session', $payload, 25);
        if (! ($res['ok'] ?? false)) {
            return $this->response->setStatusCode(502)->setJSON([
                'ok'    => false,
                'error' => (string) ($res['error'] ?? 'Unable to initialize AI Scribe session'),
            ]);
        }

        $data = is_array($res['data'] ?? null) ? $res['data'] : [];
        return $this->response->setJSON([
            'ok'                => true,
            'session_id'        => (string) ($data['session_id'] ?? ''),
            'scribe_token'      => (string) ($data['scribe_token'] ?? ''),
            'ws_url'            => (string) ($data['ws_url'] ?? ''),
            'expires_at'        => (int) ($data['expires_at'] ?? 0),
            'audio_format'      => $data['audio_format'] ?? ['encoding' => 'pcm_s16le', 'sample_rate' => 16000, 'channels' => 1],
            'pre_consult_brief' => $data['pre_consult_brief'] ?? null,
            'csrfName'          => csrf_token(),
            'csrfHash'          => csrf_hash(),
        ]);
    }

    /**
     * POST /opd-ai/api/pre-consult-brief/(:num)
     */
    public function preConsultBrief(int $opdId)
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Access denied']);
        }

        $ctxBuilder = new OpdPatientContextBuilder($this->db);
        $context = $ctxBuilder->buildForOpd($opdId);
        if (empty($context)) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'OPD visit not found']);
        }

        $res = $this->callAiGatewayJson('/v1/opd-scribe/pre-consult-brief', [
            'opd_id'          => $opdId,
            'patient_context' => $context,
        ], 25);

        if (! ($res['ok'] ?? false)) {
            return $this->response->setStatusCode(502)->setJSON([
                'ok'    => false,
                'error' => (string) ($res['error'] ?? 'Pre-consult brief failed'),
            ]);
        }

        $data = is_array($res['data'] ?? null) ? $res['data'] : [];
        return $this->response->setJSON([
            'ok'       => true,
            'model'    => (string) ($data['model'] ?? ''),
            'brief'    => $data['brief'] ?? ['headline' => '', 'bullets' => [], 'alerts' => []],
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /**
     * POST /opd-ai/api/ground-medicines
     * Strictly grounds AI rx_candidates against HMS `opd_med_master` & `med_product_master`.
     */
    public function groundMedicines()
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Access denied']);
        }

        $json = $this->request->getJSON(true) ?: [];
        $candidates = is_array($json['rx_candidates'] ?? null) ? $json['rx_candidates'] : [];

        $grounder = new OpdMedicineGrounder($this->db);
        $grounded = $grounder->groundList($candidates);

        return $this->response->setJSON([
            'ok'       => true,
            'grounded' => $grounded,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /**
     * POST /opd-ai/api/finalize/(:num)
     * REST fallback for Stage 2 Final Clinical Synthesis + Medicine Grounding.
     */
    public function finalizeRest(int $opdId)
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Access denied']);
        }

        $ctxBuilder = new OpdPatientContextBuilder($this->db);
        $context = $ctxBuilder->buildForOpd($opdId);
        if (empty($context)) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'OPD visit not found']);
        }

        $json = $this->request->getJSON(true) ?: [];
        $transcript = trim((string) ($json['transcript'] ?? ''));
        $currentForm = is_array($json['current_form_state'] ?? null) ? $json['current_form_state'] : [];

        $res = $this->callAiGatewayJson('/v1/opd-scribe/finalize', [
            'opd_id'             => $opdId,
            'transcript'         => $transcript,
            'current_form_state' => $currentForm,
            'patient_context'    => $context,
        ], 45);

        if (! ($res['ok'] ?? false)) {
            return $this->response->setStatusCode(502)->setJSON([
                'ok'    => false,
                'error' => (string) ($res['error'] ?? 'Final synthesis failed'),
            ]);
        }

        $data = is_array($res['data'] ?? null) ? $res['data'] : [];
        $synthesis = is_array($data['synthesis'] ?? null) ? $data['synthesis'] : [];
        $rxCandidates = is_array($synthesis['rx_candidates'] ?? null) ? $synthesis['rx_candidates'] : [];

        $grounder = new OpdMedicineGrounder($this->db);
        $grounded = $grounder->groundList($rxCandidates);

        return $this->response->setJSON([
            'ok'          => true,
            'model'       => (string) ($data['model'] ?? ''),
            'latency_ms'  => (int) ($data['latency_ms'] ?? 0),
            'synthesis'   => $synthesis,
            'grounded_rx' => $grounded,
            'csrfName'    => csrf_token(),
            'csrfHash'    => csrf_hash(),
        ]);
    }

    /**
     * POST /opd-ai/api/save-trial/(:num)
     * Beta Shadow Mode ONLY: writes strictly to `opd_ai_scribe_trials`, NEVER to live `opd_prescription`.
     */
    public function saveTrial(int $opdId)
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Access denied']);
        }

        if (! $this->db->tableExists('opd_ai_scribe_trials')) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'    => false,
                'error' => 'Table opd_ai_scribe_trials not migrated yet. Run: php spark migrate',
            ]);
        }

        $ctxBuilder = new OpdPatientContextBuilder($this->db);
        $context = $ctxBuilder->buildForOpd($opdId);
        if (empty($context)) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'OPD visit not found']);
        }

        $json = $this->request->getJSON(true) ?: [];
        $user = function_exists('auth') ? auth()->user() : null;
        $now  = date('Y-m-d H:i:s');

        $row = [
            'opd_id'                  => $opdId,
            'p_id'                    => (int) ($context['patient_id'] ?? 0),
            'doc_id'                  => (int) ($context['doctor_id'] ?? 0),
            'user_id'                 => (int) ($user->id ?? 0),
            'session_id'              => substr(trim((string) ($json['session_id'] ?? '')), 0, 64),
            'mode'                    => 'beta_shadow',
            'language_hint'           => substr(trim((string) ($json['language_hint'] ?? 'hi-en')), 0, 24),
            'patient_context_json'    => json_encode($context, JSON_UNESCAPED_UNICODE),
            'pre_consult_brief_json'  => json_encode($json['pre_consult_brief'] ?? null, JSON_UNESCAPED_UNICODE),
            'transcript_text'         => trim((string) ($json['transcript_text'] ?? '')),
            'ai_live_notes_json'      => json_encode($json['ai_live_notes'] ?? [], JSON_UNESCAPED_UNICODE),
            'ai_final_synthesis_json' => json_encode($json['ai_final_synthesis'] ?? [], JSON_UNESCAPED_UNICODE),
            'grounded_rx_json'        => json_encode($json['grounded_rx'] ?? [], JSON_UNESCAPED_UNICODE),
            'model_used'              => substr(trim((string) ($json['model_used'] ?? '')), 0, 80),
            'latency_ms'              => max(0, (int) ($json['latency_ms'] ?? 0)),
            'doctor_rating'           => isset($json['doctor_rating']) && (int) $json['doctor_rating'] > 0 ? min(5, max(1, (int) $json['doctor_rating'])) : null,
            'doctor_feedback'         => trim((string) ($json['doctor_feedback'] ?? '')) ?: null,
            'created_at'              => $now,
            'updated_at'              => $now,
        ];

        $trialId = (int) ($json['trial_id'] ?? 0);
        if ($trialId > 0) {
            unset($row['created_at']);
            $this->db->table('opd_ai_scribe_trials')
                ->where('id', $trialId)
                ->where('opd_id', $opdId)
                ->update($row);
        } else {
            $this->db->table('opd_ai_scribe_trials')->insert($row);
            $trialId = (int) $this->db->insertID();
        }

        return $this->response->setJSON([
            'ok'          => true,
            'trial_id'    => $trialId,
            'compare_url' => base_url('opd-ai/trials/' . $trialId),
            'message'     => 'Beta Trial Log #' . $trialId . ' saved safely (Live Rx untouched).',
            'csrfName'    => csrf_token(),
            'csrfHash'    => csrf_hash(),
        ]);
    }

    /**
     * POST /opd-ai/api/autosave/(:num)
     * Silently upserts the active AI session in `opd_ai_scribe_trials` so reload/re-open never loses data.
     */
    public function autosave(int $opdId)
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Access denied']);
        }

        if (! $this->db->tableExists('opd_ai_scribe_trials')) {
            return $this->response->setJSON(['ok' => false, 'error' => 'Trial table missing']);
        }

        $ctxBuilder = new OpdPatientContextBuilder($this->db);
        $context = $ctxBuilder->buildForOpd($opdId);
        if (empty($context)) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'OPD visit not found']);
        }

        $json = $this->request->getJSON(true) ?: [];
        $user = function_exists('auth') ? auth()->user() : null;
        $now  = date('Y-m-d H:i:s');
        $fields = $this->db->getFieldNames('opd_ai_scribe_trials');

        $row = [
            'opd_id'                  => $opdId,
            'p_id'                    => (int) ($context['patient_id'] ?? 0),
            'doc_id'                  => (int) ($context['doctor_id'] ?? 0),
            'user_id'                 => (int) ($user->id ?? 0),
            'session_id'              => substr(trim((string) ($json['session_id'] ?? '')), 0, 64),
            'mode'                    => substr(trim((string) ($json['mode'] ?? 'beta_shadow')), 0, 24),
            'language_hint'           => substr(trim((string) ($json['language_hint'] ?? 'hi-en')), 0, 24),
            'patient_context_json'    => json_encode($context, JSON_UNESCAPED_UNICODE),
            'pre_consult_brief_json'  => json_encode($json['pre_consult_brief'] ?? null, JSON_UNESCAPED_UNICODE),
            'transcript_text'         => trim((string) ($json['transcript_text'] ?? '')),
            'ai_live_notes_json'      => json_encode($json['ai_live_notes'] ?? [], JSON_UNESCAPED_UNICODE),
            'ai_final_synthesis_json' => json_encode($json['ai_final_synthesis'] ?? [], JSON_UNESCAPED_UNICODE),
            'grounded_rx_json'        => json_encode($json['grounded_rx'] ?? [], JSON_UNESCAPED_UNICODE),
            'model_used'              => substr(trim((string) ($json['model_used'] ?? '')), 0, 80),
            'latency_ms'              => max(0, (int) ($json['latency_ms'] ?? 0)),
            'updated_at'              => $now,
        ];

        if (in_array('status', $fields, true)) {
            $row['status'] = substr(trim((string) ($json['status'] ?? 'in_progress')), 0, 24);
        }
        if (in_array('source_screen', $fields, true)) {
            $row['source_screen'] = substr(trim((string) ($json['source_screen'] ?? 'beta_page')), 0, 32);
        }

        $trialId = (int) ($json['trial_id'] ?? 0);
        if ($trialId > 0) {
            $this->db->table('opd_ai_scribe_trials')
                ->where('id', $trialId)
                ->where('opd_id', $opdId)
                ->update($row);
        } else {
            $row['created_at'] = $now;
            $this->db->table('opd_ai_scribe_trials')->insert($row);
            $trialId = (int) $this->db->insertID();
        }

        return $this->response->setJSON([
            'ok'       => true,
            'trial_id' => $trialId,
            'saved_at' => $now,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /**
     * GET /opd-ai/trials
     * Side-by-side Beta Trial Logs list.
     */
    public function trials()
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setBody('Access denied.');
        }

        $rows = [];
        $tableReady = $this->db->tableExists('opd_ai_scribe_trials');
        if ($tableReady) {
            $rows = $this->db->table('opd_ai_scribe_trials t')
                ->select('t.id, t.opd_id, t.p_id, t.doc_id, t.mode, t.model_used, t.latency_ms, t.doctor_rating, t.doctor_feedback, t.created_at, o.opd_code, p.p_fname as patient_name, p.p_code as uhid, d.p_fname as doctor_name')
                ->join('opd_master o', 'o.opd_id = t.opd_id', 'left')
                ->join('patient_master p', 'p.id = t.p_id', 'left')
                ->join('doctor_master d', 'd.id = t.doc_id', 'left')
                ->orderBy('t.id', 'DESC')
                ->limit(100)
                ->get()
                ->getResultArray();
        }

        return view('opd_ai_scribe/trials', [
            'table_ready' => $tableReady,
            'trials'      => $rows,
            'selected'    => null,
            'actual_rx'   => null,
            'actual_meds' => [],
        ]);
    }

    /**
     * GET /opd-ai/trials/(:num)
     * Side-by-side detail: AI Scribe Draft (Left) vs Doctor's Actual Saved Prescription (Right).
     */
    public function trialDetail(int $trialId)
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setBody('Access denied.');
        }

        if (! $this->db->tableExists('opd_ai_scribe_trials')) {
            return redirect()->to(base_url('opd-ai/trials'));
        }

        $trial = $this->db->table('opd_ai_scribe_trials t')
            ->select('t.*, o.opd_code, p.p_fname as patient_name, p.p_code as uhid, p.age, p.gender, d.p_fname as doctor_name')
            ->join('opd_master o', 'o.opd_id = t.opd_id', 'left')
            ->join('patient_master p', 'p.id = t.p_id', 'left')
            ->join('doctor_master d', 'd.id = t.doc_id', 'left')
            ->where('t.id', $trialId)
            ->get(1)
            ->getRowArray();

        if (empty($trial)) {
            return $this->response->setStatusCode(404)->setBody('Trial log not found.');
        }

        $opdId = (int) ($trial['opd_id'] ?? 0);
        $actualRx = null;
        $actualMeds = [];

        if ($opdId > 0 && $this->db->tableExists('opd_prescription')) {
            $actualRx = $this->db->table('opd_prescription')
                ->where('opd_id', $opdId)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();

            $medTable = $this->db->tableExists('opd_prescrption_prescribed')
                ? 'opd_prescrption_prescribed'
                : ($this->db->tableExists('opd_prescription_prescribed') ? 'opd_prescription_prescribed' : null);

            if ($actualRx && ! empty($actualRx['id']) && $medTable !== null) {
                $actualMeds = $this->db->table($medTable)
                    ->where('opd_pre_id', (int) $actualRx['id'])
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();
            }
        }

        $rows = $this->db->table('opd_ai_scribe_trials t')
            ->select('t.id, t.opd_id, t.model_used, t.doctor_rating, t.created_at, o.opd_code, p.p_fname as patient_name, p.p_code as uhid, d.p_fname as doctor_name')
            ->join('opd_master o', 'o.opd_id = t.opd_id', 'left')
            ->join('patient_master p', 'p.id = t.p_id', 'left')
            ->join('doctor_master d', 'd.id = t.doc_id', 'left')
            ->orderBy('t.id', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();

        return view('opd_ai_scribe/trials', [
            'table_ready' => true,
            'trials'      => $rows,
            'selected'    => $trial,
            'actual_rx'   => $actualRx,
            'actual_meds' => $actualMeds,
        ]);
    }

    /**
     * POST /opd-ai/api/rate-trial/(:num)
     */
    public function rateTrial(int $trialId)
    {
        if (! $this->canAccess()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Access denied']);
        }

        if (! $this->db->tableExists('opd_ai_scribe_trials')) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'Trial table missing']);
        }

        $json = $this->request->getJSON(true) ?: [];
        $rating = (int) ($json['doctor_rating'] ?? $this->request->getPost('doctor_rating') ?? 0);
        $feedback = trim((string) ($json['doctor_feedback'] ?? $this->request->getPost('doctor_feedback') ?? ''));

        $this->db->table('opd_ai_scribe_trials')->where('id', $trialId)->update([
            'doctor_rating'   => $rating > 0 ? min(5, max(1, $rating)) : null,
            'doctor_feedback' => $feedback !== '' ? $feedback : null,
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'ok'       => true,
            'message'  => 'Rating & feedback saved.',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /**
     * Helper to call EAtria_AI_Gateway using hospital's existing ABDM Bridge Bearer Token.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function callAiGatewayJson(string $path, array $payload, int $timeoutSec = 30): array
    {
        $svc = new AiGatewayService($this->db);
        $baseUrl = rtrim($svc->getBaseUrl(), '/');
        $token = $svc->getAuthToken();

        if ($token === '') {
            return ['ok' => false, 'error' => 'ABDM Bridge / AI Gateway Bearer token is not configured in HMS.'];
        }

        $ch = curl_init($baseUrl . $path);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeoutSec,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $token,
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($body === false || $curlErr !== '') {
            return ['ok' => false, 'error' => 'AI Gateway connection error: ' . $curlErr];
        }

        $decoded = json_decode((string) $body, true);
        if ($status < 200 || $status >= 300) {
            $detail = is_array($decoded) ? (string) ($decoded['detail'] ?? $decoded['error'] ?? '') : '';
            return ['ok' => false, 'error' => 'AI Gateway HTTP ' . $status . ($detail !== '' ? ': ' . $detail : '')];
        }

        return ['ok' => true, 'data' => is_array($decoded) ? $decoded : []];
    }
}
