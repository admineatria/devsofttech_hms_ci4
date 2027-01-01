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

        return view('opd_consult_v2/workspace', [
            'opd_id'               => $opdId,
            'opd_session_id'       => $sessionId,
            'patient_context'      => $context,
            'prescription'         => $prescRow,
            'latest_ai_session'    => $latestAiSession,
            'rx_groups'            => $rxGroups,
            'morbidity_options'    => $morbidityOptions,
            'selected_morbidities' => $selectedMorbidities,
            'recent_complaints'    => $recentComplaints,
        ]);
    }
}
