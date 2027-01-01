<?php
$ctx = $patient_context ?? [];
$demo = $ctx['demographics'] ?? [];
$vitals = $ctx['today_vitals'] ?? [];
$ah = $ctx['allergies_and_history'] ?? [];
$pastVisits = $ctx['past_visits'] ?? [];
$scans = $ctx['scanned_documents'] ?? [];
$remarks = $ctx['patient_remarks'] ?? [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AI Consult (Beta) — <?= esc($demo['name'] ?? 'OPD #' . $opd_id) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fb; font-size: 0.92rem; }
        .beta-banner { background: linear-gradient(90deg, #1e293b, #0f172a); color: #fff; }
        .card-header { font-weight: 600; background: #fff; }
        .context-scroll { max-height: 76vh; overflow-y: auto; }
        .scan-snippet { font-size: 0.8rem; background: #f8fafc; border-left: 3px solid #0ea5e9; padding: 6px 8px; }
    </style>
</head>
<body>

<div class="beta-banner py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-warning text-dark">BETA SHADOW / TRIAL MODE</span>
        <strong>Live Ambient AI OPD Scribe</strong>
        <span class="small text-light opacity-75">• Read-Only on Live Rx (Never overwrites Doctor's Consult Form)</span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="<?= esc(base_url('opd-ai/trials')) ?>" target="_blank" class="btn btn-outline-light btn-sm">View Trial Logs &amp; Comparison</a>
        <span id="scribeLatencyBadge" class="badge bg-dark border border-secondary">Latency: —</span>
        <span id="scribeStatusBadge" class="badge bg-secondary">Idle</span>
    </div>
</div>

<div class="container-fluid py-3">
    <!-- Patient Header -->
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h5 class="mb-0">
                    <?= esc($demo['name'] ?? 'Unknown Patient') ?>
                    <small class="text-muted fs-6">
                        (<?= esc($demo['age'] ?? '?') ?> / <?= esc($demo['gender'] ?? '?') ?>) • UHID: <?= esc($demo['uhid'] ?? '—') ?> • OPD: <?= esc($demo['opd_code'] ?? $opd_id) ?>
                    </small>
                </h5>
                <div class="small text-muted">
                    Doctor: <strong><?= esc($demo['doctor_name'] ?? '—') ?></strong>
                    <?php if (! empty($ah['drug_allergy_status']) || ! empty($ah['drug_allergy_details'])) : ?>
                        • <span class="text-danger fw-semibold">Allergy: <?= esc(trim(($ah['drug_allergy_status'] ?? '') . ' ' . ($ah['drug_allergy_details'] ?? ''))) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <select id="scribeLanguage" class="form-select form-select-sm" style="width: auto;">
                    <option value="hi-en" selected>Hinglish (Hindi + English)</option>
                    <option value="hi">Hindi</option>
                    <option value="en-IN">English (India)</option>
                </select>
                <button type="button" id="btnStartListen" class="btn btn-success btn-sm">🎙 Start Listening</button>
                <button type="button" id="btnStopListen" class="btn btn-outline-danger btn-sm" disabled>⏹ Pause</button>
                <button type="button" id="btnFinalize" class="btn btn-primary btn-sm">✨ Finalize &amp; Synthesize Rx</button>
            </div>
        </div>
        <div class="px-3 pb-2">
            <div class="progress" style="height: 5px;">
                <div id="vadLevelBar" class="progress-bar bg-secondary" style="width: 0%;"></div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- LEFT COLUMN: 360° Patient History & Scanned Documents (Read-Only AI Context) -->
        <div class="col-lg-4">
            <div class="context-scroll pe-1">
                <!-- Pre-Consult AI Brief -->
                <div class="card shadow-sm mb-3 border-info">
                    <div class="card-header d-flex justify-content-between align-items-center py-2">
                        <span>🧠 AI Pre-Consult Brief (History + Scans)</span>
                        <button type="button" id="btnLoadBrief" class="btn btn-outline-info btn-sm py-0">Generate</button>
                    </div>
                    <div class="card-body py-2" id="preConsultBriefBox">
                        <span class="text-muted small">Click <strong>Generate</strong> (or Start Listening) to synthesize a 3-bullet clinical summary from past visits &amp; scanned reports.</span>
                    </div>
                </div>

                <!-- Co-morbidities & Allergies -->
                <div class="card shadow-sm mb-3">
                    <div class="card-header py-2">Patient History &amp; Flags (HMIS Read-Only)</div>
                    <div class="card-body py-2 small">
                        <div class="mb-1"><strong>Co-Morbidities:</strong>
                            <?= ! empty($ah['co_morbidities']) ? esc(implode(', ', $ah['co_morbidities'])) : '<span class="text-muted">None recorded</span>' ?>
                        </div>
                        <div class="mb-1"><strong>Medical/Surgical:</strong> <?= esc($ah['medical_surgical_history'] ?? '—') ?></div>
                        <div class="mb-1"><strong>Current Meds:</strong> <?= esc($ah['current_medications'] ?? '—') ?></div>
                        <?php if (! empty($remarks)) : ?>
                            <div class="mt-2"><strong>Staff Remarks:</strong>
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($remarks as $rm) : ?>
                                        <li><?= esc($rm['date'] . ': ' . $rm['remark']) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Scanned Documents (OCR/AI Extracted) -->
                <div class="card shadow-sm mb-3">
                    <div class="card-header py-2">📄 Scanned Documents (<?= count($scans) ?>)</div>
                    <div class="card-body py-2">
                        <?php if (empty($scans)) : ?>
                            <span class="text-muted small">No scanned documents found for this patient.</span>
                        <?php else : ?>
                            <?php foreach ($scans as $sc) : ?>
                                <div class="mb-2">
                                    <div class="small fw-semibold">
                                        <?= esc($sc['opd_date'] ?: 'Scan') ?> — <?= esc($sc['document_type'] ?: $sc['scan_type'] ?: 'Document') ?>
                                        <?php if (! empty($sc['is_current_opd'])) : ?><span class="badge bg-info text-dark">Today</span><?php endif; ?>
                                    </div>
                                    <?php if (! empty($sc['ai_alert_text'])) : ?>
                                        <div class="text-danger small fw-semibold">⚠ <?= esc($sc['ai_alert_text']) ?></div>
                                    <?php endif; ?>
                                    <?php if (! empty($sc['report_text'])) : ?>
                                        <div class="scan-snippet mt-1"><?= esc(mb_strimwidth($sc['report_text'], 0, 260, '...')) ?></div>
                                    <?php else : ?>
                                        <div class="text-muted small">Scanned file uploaded (no OCR text extracted yet).</div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Past OPD Visits -->
                <div class="card shadow-sm mb-3">
                    <div class="card-header py-2">🕒 Past OPD Visits (<?= count($pastVisits) ?>)</div>
                    <div class="card-body py-2 small">
                        <?php if (empty($pastVisits)) : ?>
                            <span class="text-muted">First visit / no prior OPD records.</span>
                        <?php else : ?>
                            <?php foreach ($pastVisits as $pv) : ?>
                                <div class="border-bottom pb-2 mb-2">
                                    <div class="fw-semibold"><?= esc($pv['opd_date']) ?> (<?= esc($pv['opd_code']) ?>)</div>
                                    <?php if ($pv['diagnosis'] !== '') : ?><div><strong>Dx:</strong> <?= esc($pv['diagnosis']) ?></div><?php endif; ?>
                                    <?php if ($pv['complaints'] !== '') : ?><div><strong>C/O:</strong> <?= esc($pv['complaints']) ?></div><?php endif; ?>
                                    <?php if (! empty($pv['medicines'])) : ?>
                                        <div class="text-muted mt-1">
                                            <strong>Rx:</strong>
                                            <?= esc(implode(', ', array_map(static fn($m) => trim($m['med_name'] . ' ' . $m['frequency']), $pv['medicines']))) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Live Ambient Scribe Workspace -->
        <div class="col-lg-8">
            <!-- Live Transcript -->
            <div class="card shadow-sm mb-3">
                <div class="card-header py-2 d-flex justify-content-between align-items-center">
                    <span>💬 Live Doctor–Patient Transcript (Hinglish / Hindi / English)</span>
                    <small class="text-muted">You can also type/paste sample text to test Finalize without mic</small>
                </div>
                <div class="card-body py-2">
                    <textarea id="scribeTranscript" class="form-control form-control-sm" rows="3" placeholder="Live conversation transcript will stream here..."></textarea>
                </div>
            </div>

            <!-- Stage 1 Live Auto-Fill Fields -->
            <div class="card shadow-sm mb-3">
                <div class="card-header py-2">⚡ Stage 1: Live Auto-Fill Notes (Manual Doctor Edits Are Never Overwritten)</div>
                <div class="card-body py-2">
                    <div class="row g-2 mb-2">
                        <div class="col-md-2">
                            <label class="form-label small mb-0">BP Sys <span data-ai-badge="vital_bp_systolic"></span></label>
                            <input type="text" class="form-control form-control-sm" data-ai-field="vital_bp_systolic" value="<?= esc($vitals['bp_systolic'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-0">BP Dia <span data-ai-badge="vital_bp_diastolic"></span></label>
                            <input type="text" class="form-control form-control-sm" data-ai-field="vital_bp_diastolic" value="<?= esc($vitals['bp_diastolic'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-0">Pulse <span data-ai-badge="vital_pulse"></span></label>
                            <input type="text" class="form-control form-control-sm" data-ai-field="vital_pulse" value="<?= esc($vitals['pulse'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-0">Temp <span data-ai-badge="vital_temp"></span></label>
                            <input type="text" class="form-control form-control-sm" data-ai-field="vital_temp" value="<?= esc($vitals['temp'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-0">SpO2 <span data-ai-badge="vital_spo2"></span></label>
                            <input type="text" class="form-control form-control-sm" data-ai-field="vital_spo2" value="<?= esc($vitals['spo2'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-0">Weight <span data-ai-badge="vital_weight"></span></label>
                            <input type="text" class="form-control form-control-sm" data-ai-field="vital_weight" value="<?= esc($vitals['weight'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small mb-0">Chief Complaints <span data-ai-badge="chief_complaints"></span></label>
                            <textarea class="form-control form-control-sm" rows="2" data-ai-field="chief_complaints"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small mb-0">History / Co-Morbidities <span data-ai-badge="past_medical_history"></span></label>
                            <textarea class="form-control form-control-sm" rows="2" data-ai-field="past_medical_history"><?= esc($ah['medical_surgical_history'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-0">Drug Allergy Status (NABH) <span data-ai-badge="drug_allergy_status"></span></label>
                            <input type="text" class="form-control form-control-sm" data-ai-field="drug_allergy_status" value="<?= esc($ah['drug_allergy_status'] ?? 'Allergies Not Known') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-0">Drug Allergy Details <span data-ai-badge="drug_allergy_details"></span></label>
                            <input type="text" class="form-control form-control-sm" data-ai-field="drug_allergy_details" value="<?= esc($ah['drug_allergy_details'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-0">Examination Findings <span data-ai-badge="finding_examinations"></span></label>
                            <input type="text" class="form-control form-control-sm" data-ai-field="finding_examinations">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stage 2 Final Clinical Conclusion & Grounded Rx -->
            <div class="card shadow-sm mb-3">
                <div class="card-header py-2">🩺 Stage 2: Clinical Conclusion &amp; Medicine-Master Grounded Rx (Zero Fabricated Drugs)</div>
                <div class="card-body py-2">
                    <div id="aiSafetyAlerts" class="alert alert-danger py-2 px-3 small d-none"></div>

                    <div class="mb-2 small">
                        <strong>Clinical Summary:</strong> <span id="aiClinicalSummary" class="text-dark">Click "Finalize &amp; Synthesize Rx" after consultation.</span>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <div class="small fw-semibold mb-1">Provisional Diagnosis (ICD-10)</div>
                            <div id="aiDiagnosisList"><span class="text-muted small">—</span></div>
                        </div>
                        <div class="col-md-4">
                            <div class="small fw-semibold mb-1">Suggested Investigations</div>
                            <div id="aiInvestigationsList"><span class="text-muted small">—</span></div>
                        </div>
                        <div class="col-md-4">
                            <div class="small fw-semibold mb-1">Advice &amp; Follow-up</div>
                            <div id="aiAdviceList"><span class="text-muted small">—</span></div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:105px;">Status</th>
                                    <th>AI Extracted Drug</th>
                                    <th>HMIS Medicine Master Match</th>
                                    <th>Dose</th>
                                    <th>Frequency / When</th>
                                    <th>Duration / Remark</th>
                                </tr>
                            </thead>
                            <tbody id="groundedRxBody">
                                <tr><td colspan="6" class="text-muted text-center small">Draft prescription will appear here after Finalize.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Save Beta Shadow Trial Log -->
            <div class="card shadow-sm border-success">
                <div class="card-body py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <select id="trialDoctorRating" class="form-select form-select-sm" style="width: auto;">
                            <option value="0">Rate AI Accuracy (Optional)</option>
                            <option value="5">★★★★★ Excellent (5/5)</option>
                            <option value="4">★★★★ Good (4/5)</option>
                            <option value="3">★★★ Average (3/5)</option>
                            <option value="2">★★ Needs Work (2/5)</option>
                            <option value="1">★ Poor (1/5)</option>
                        </select>
                        <input type="text" id="trialDoctorFeedback" class="form-control form-control-sm" style="width: 260px;" placeholder="Optional feedback for prompt tuning...">
                    </div>
                    <button type="button" id="btnSaveTrial" class="btn btn-success btn-sm">💾 Save Beta Trial Log (Does NOT Touch Live Rx)</button>
                </div>
                <div id="trialSaveResult" class="px-3 pb-2"></div>
            </div>
        </div>
    </div>
</div>

<script>
window.OPD_AI_SCRIBE_CONFIG = {
    opdId: <?= (int) $opd_id ?>,
    baseUrl: <?= json_encode(rtrim(base_url(), '/')) ?>,
    workletUrl: <?= json_encode(base_url('assets/js/opd_ai_scribe_audio_worklet.js')) ?>,
    patientContext: <?= json_encode($ctx, JSON_UNESCAPED_UNICODE) ?>,
    savedTrial: <?= json_encode(! empty($latest_trial) ? [
        'trial_id'           => (int) ($latest_trial['id'] ?? 0),
        'session_id'         => (string) ($latest_trial['session_id'] ?? ''),
        'transcript_text'    => (string) ($latest_trial['transcript_text'] ?? ''),
        'pre_consult_brief'  => json_decode((string) ($latest_trial['pre_consult_brief_json'] ?? 'null'), true),
        'ai_live_notes'      => json_decode((string) ($latest_trial['ai_live_notes_json'] ?? '{}'), true) ?: [],
        'ai_final_synthesis' => json_decode((string) ($latest_trial['ai_final_synthesis_json'] ?? '{}'), true) ?: [],
        'grounded_rx'        => json_decode((string) ($latest_trial['grounded_rx_json'] ?? '[]'), true) ?: [],
        'model_used'         => (string) ($latest_trial['model_used'] ?? ''),
        'latency_ms'         => (int) ($latest_trial['latency_ms'] ?? 0),
    ] : null, JSON_UNESCAPED_UNICODE) ?>,
    csrfName: <?= json_encode(csrf_token()) ?>,
    csrfHash: <?= json_encode(csrf_hash()) ?>
};
</script>
<script src="<?= esc(base_url('assets/js/opd_ai_scribe_client.js?v=4')) ?>"></script>
</body>
</html>
