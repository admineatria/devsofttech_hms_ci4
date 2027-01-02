<?php
$ctx       = $patient_context ?? [];
$demo      = $ctx['demographics'] ?? [];
$ah        = $ctx['allergies_and_history'] ?? [];
$pastVisits = $ctx['past_visits'] ?? [];
$scans     = $ctx['scanned_documents'] ?? [];
$rx        = $prescription ?? [];
$aiSess    = $latest_ai_session ?? null;
$rxGroups  = $rx_groups ?? [];
$morbOpts  = $morbidity_options ?? [];
$selMorbs  = $selected_morbidities ?? [];
$recentComplaints = $recent_complaints ?? [];
$patientId = (int) ($ctx['patient_id'] ?? 0);
$patientPhotoUrl = trim((string) ($patient_photo_url ?? ''));
$sessionVideos = is_array($session_videos ?? null) ? $session_videos : [];

$patientName = trim((string) ($demo['name'] ?? 'Patient'));
$initials = '';
foreach (preg_split('/\s+/', $patientName) ?: [] as $part) {
    if ($part !== '' && strlen($initials) < 2) {
        $initials .= strtoupper($part[0]);
    }
}
if ($initials === '') $initials = 'PT';

$allergyStatus = trim((string) ($rx['drug_allergy_status'] ?? $ah['drug_allergy_status'] ?? 'No Known Drug Allergy'));
if ($allergyStatus === '') $allergyStatus = 'No Known Drug Allergy';
$allergyDetails = trim((string) ($rx['drug_allergy_details'] ?? $ah['drug_allergy_details'] ?? ''));
$painValue = trim((string) ($rx['pain_value'] ?? ''));

$savedAiPayload = null;
if (is_array($aiSess)) {
    $savedAiPayload = [
        'trial_id'           => (int) ($aiSess['id'] ?? 0),
        'session_id'         => (string) ($aiSess['session_id'] ?? ''),
        'transcript_text'    => (string) ($aiSess['transcript_text'] ?? ''),
        'pre_consult_brief'  => json_decode((string) ($aiSess['pre_consult_brief_json'] ?? 'null'), true),
        'ai_live_notes'      => json_decode((string) ($aiSess['ai_live_notes_json'] ?? '{}'), true) ?: [],
        'ai_final_synthesis' => json_decode((string) ($aiSess['ai_final_synthesis_json'] ?? '{}'), true) ?: [],
        'grounded_rx'        => json_decode((string) ($aiSess['grounded_rx_json'] ?? '[]'), true) ?: [],
        'model_used'         => (string) ($aiSess['model_used'] ?? ''),
        'latency_ms'         => (int) ($aiSess['latency_ms'] ?? 0),
        'updated_at'         => (string) ($aiSess['updated_at'] ?? $aiSess['created_at'] ?? ''),
    ];
}

// Auto-calculated Next Visit date chips
$nextVisitChips = [
    ['label' => '3 Days',   'days' => 3],
    ['label' => '5 Days',   'days' => 5],
    ['label' => '1 Week',   'days' => 7],
    ['label' => '15 Days',  'days' => 15],
    ['label' => '1 Month',  'days' => 30],
    ['label' => '2 Months', 'days' => 60],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>OPD Consult v2 (AI) — <?= esc($patientName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-app: #f1f5f9;
            --card-border: #e2e8f0;
        }
        body {
            background: var(--bg-app);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            color: #0f172a;
            margin: 0;
        }
        .v2-topbar {
            position: sticky;
            top: 0;
            z-index: 1040;
            background: #0f172a;
            color: #fff;
            border-bottom: 1px solid #1e293b;
            padding: 10px 16px;
        }
        .v2-avatar {
            width: 38px; height: 38px; border-radius: 11px;
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            display: inline-flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 0.92rem; color: #fff; flex-shrink: 0;
        }
        /* 3-Column Desktop Cockpit: Left History (collapsible) | Center Fast Doctor Form | Right AI Co-Pilot */
        .v2-shell {
            display: grid;
            grid-template-columns: 1fr 370px;
            gap: 14px;
            padding: 14px 16px;
            max-width: 1760px;
            margin: 0 auto;
        }
        @media (max-width: 1150px) {
            .v2-shell { grid-template-columns: 1fr; padding: 10px; }
            .v2-ai-rail-desktop { order: 2; }
        }
        .v2-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            margin-bottom: 12px;
        }
        .v2-card-header {
            padding: 9px 14px;
            border-bottom: 1px solid #f1f5f9;
            font-weight: 600;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .v2-card-body { padding: 12px 14px; }
        .v2-ai-sticky {
            position: sticky;
            top: 74px;
            max-height: calc(100vh - 88px);
            overflow-y: auto;
            padding-right: 2px;
        }
        .form-control, .form-select, .btn { border-radius: 9px; }
        .btn-touch { min-height: 36px; font-weight: 500; }
        .v2-vital-input { font-weight: 600; text-align: center; }
        /* Keyboard-Navigable Autocomplete */
        .v2-ac-wrap { position: relative; }
        .v2-ac-menu {
            position: absolute; left: 0; right: 0; top: 100%; z-index: 1060;
            background: #fff; border: 1px solid #94a3b8; border-radius: 10px;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16);
            max-height: 260px; overflow-y: auto; display: none;
        }
        .v2-ac-item {
            padding: 8px 12px; cursor: pointer; border-bottom: 1px solid #f1f5f9; font-size: 0.87rem;
        }
        .v2-ac-item:hover, .v2-ac-item.active {
            background: #2563eb; color: #fff;
        }
        .v2-ac-item.active .text-muted, .v2-ac-item:hover .text-muted { color: #dbeafe !important; }
        /* Quick Chips */
        .v2-qchip {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 9px; border-radius: 999px; font-size: 0.78rem; font-weight: 500;
            background: #f8fafc; border: 1px solid #cbd5e1; color: #334155;
            cursor: pointer; margin: 0 4px 5px 0; transition: all 0.12s;
            user-select: none;
        }
        .v2-qchip:hover { background: #eff6ff; border-color: #3b82f6; color: #1d4ed8; }
        .v2-qchip.active { background: #2563eb; border-color: #2563eb; color: #fff; }
        .v2-qchip-recent { background: #fefce8; border-color: #fde047; color: #854d0e; }
        .v2-qchip-ai { background: #ede9fe; border-color: #c4b5fd; color: #5b21b6; }
        .v2-qchip-ai:hover { background: #7c3aed; border-color: #7c3aed; color: #fff; }
        /* Compact Emoji Pain Scale Pills */
        .pain-pill {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 4px 9px; border-radius: 999px; font-size: 0.8rem; font-weight: 600; cursor: pointer;
            border: 1.5px solid #cbd5e1; background: #fff; transition: all 0.15s; white-space: nowrap;
        }
        .pain-pill[data-pain="No Pain"].active { background: #16a34a; border-color: #16a34a; color: #fff; }
        .pain-pill[data-pain="Mild Pain"].active { background: #0284c7; border-color: #0284c7; color: #fff; }
        .pain-pill[data-pain="Moderate"].active { background: #d97706; border-color: #d97706; color: #fff; }
        .pain-pill[data-pain="Intense"].active { background: #ea580c; border-color: #ea580c; color: #fff; }
        .pain-pill[data-pain="Worst Pain Possible"].active { background: #dc2626; border-color: #dc2626; color: #fff; }
        .vad-pulse {
            width: 10px; height: 10px; border-radius: 50%; display: inline-block;
            background: #64748b;
        }
        .vad-pulse.live { background: #22c55e; box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.25); }
        .ai-panel-card { border: 1.5px solid #c4b5fd; background: linear-gradient(180deg, #faf5ff 0%, #ffffff 35%); }
        .scan-snippet { font-size: 0.8rem; background: #f8fafc; border-left: 3px solid #0ea5e9; padding: 6px 8px; border-radius: 4px; }
        .v2-avatar-wrap { position: relative; display: inline-flex; }
        .v2-avatar-btn {
            position: relative; cursor: pointer; padding: 0; border: 2px solid rgba(255,255,255,0.28);
            overflow: visible; transition: transform 0.15s, border-color 0.15s;
        }
        .v2-avatar-btn:hover { transform: scale(1.05); border-color: #38bdf8; }
        .v2-avatar-hover-preview {
            position: absolute; top: calc(100% + 10px); left: 0; z-index: 1200;
            width: 220px; background: #0f172a; border: 2px solid #38bdf8; border-radius: 12px;
            box-shadow: 0 14px 36px rgba(0,0,0,0.55); padding: 6px;
            opacity: 0; visibility: hidden; transform: translateY(-6px) scale(0.95);
            transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s;
            pointer-events: none;
        }
        .v2-avatar-wrap.has-photo:hover .v2-avatar-hover-preview {
            opacity: 1; visibility: visible; transform: translateY(0) scale(1);
        }
        .v2-avatar-hover-preview img {
            width: 100%; height: 204px; object-fit: cover; border-radius: 8px; display: block; background: #1e293b;
        }
        .v2-crop-stage {
            position: relative; width: 280px; height: 280px; margin: 0 auto;
            overflow: hidden; border-radius: 12px; border: 2px solid #38bdf8;
            background: #0f172a; cursor: grab; touch-action: none; user-select: none;
        }
        .v2-crop-stage:active { cursor: grabbing; }
        .v2-crop-guide {
            position: absolute; inset: 12px; border: 1.5px dashed rgba(255,255,255,0.55);
            border-radius: 50%; pointer-events: none;
            box-shadow: 0 0 0 9999px rgba(15, 23, 42, 0.35);
        }
        .v2-avatar-cam-badge {
            position: absolute; right: -4px; bottom: -4px; width: 18px; height: 18px; border-radius: 50%;
            background: #0ea5e9; color: #fff; font-size: 10px; display: flex; align-items: center; justify-content: center;
            border: 1.5px solid #0f172a; line-height: 1;
        }
        .v2-hist-med-chip {
            display: inline-flex; align-items: center; gap: 4px; margin: 2px 3px 2px 0;
            padding: 2px 7px; border-radius: 999px; font-size: 0.72rem; font-weight: 600;
            background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; cursor: pointer;
            transition: all 0.15s; text-align: left;
        }
        .v2-hist-med-chip:hover { background: #2563eb; color: #fff; border-color: #2563eb; }
        .v2-hist-med-chip.added { background: #dcfce7; color: #15803d; border-color: #86efac; }
        #v2VideoRecBox {
            position: fixed; right: 16px; bottom: 16px; width: 220px; z-index: 1080;
            background: #0f172a; color: #fff; border-radius: 12px; border: 2px solid #ef4444;
            box-shadow: 0 10px 28px rgba(0,0,0,0.45); overflow: hidden;
        }
        .rec-dot-blink {
            width: 9px; height: 9px; border-radius: 50%; background: #ef4444; display: inline-block;
            animation: v2RecBlink 1s infinite;
        }
        @keyframes v2RecBlink { 0%, 100% { opacity: 1; } 50% { opacity: 0.25; } }
    </style>
</head>
<body>

<!-- STICKY FULL-SCREEN CLINICAL TOPBAR -->
<header class="v2-topbar">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <div id="v2PatientAvatarWrap" class="v2-avatar-wrap <?= $patientPhotoUrl !== '' ? 'has-photo' : '' ?>">
                <button type="button" id="v2PatientAvatarBtn" class="v2-avatar v2-avatar-btn" title="Click to capture or update patient photo">
                    <?php if ($patientPhotoUrl !== '') : ?>
                        <img id="v2PatientAvatarImg" src="<?= esc($patientPhotoUrl) ?>" alt="<?= esc($patientName) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:10px;">
                        <span id="v2PatientAvatarInitials" class="d-none"><?= esc($initials) ?></span>
                    <?php else : ?>
                        <img id="v2PatientAvatarImg" src="" alt="<?= esc($patientName) ?>" class="d-none" style="width:100%;height:100%;object-fit:cover;border-radius:10px;">
                        <span id="v2PatientAvatarInitials"><?= esc($initials) ?></span>
                    <?php endif; ?>
                    <span class="v2-avatar-cam-badge" title="Capture Photo">📷</span>
                </button>
                <div class="v2-avatar-hover-preview">
                    <img id="v2PatientAvatarHoverImg" src="<?= esc($patientPhotoUrl) ?>" alt="<?= esc($patientName) ?>">
                    <div class="text-center text-light small fw-semibold mt-1 text-truncate"><?= esc($patientName) ?></div>
                </div>
            </div>
            <div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="fw-bold fs-6"><?= esc($patientName) ?></span>
                    <span class="badge bg-secondary"><?= esc(($demo['age'] ?? '?') . ' / ' . ($demo['gender'] ?? '?')) ?></span>
                    <span class="small text-light opacity-75">UHID: <?= esc($demo['uhid'] ?? '—') ?> • OPD: <?= esc($demo['opd_code'] ?? $opd_id) ?></span>
                </div>
                <div class="small text-light opacity-75">
                    Dr. <?= esc($demo['doctor_name'] ?? '—') ?> • Consult v2 (AI Co-Pilot)
                    <span id="v2SaveIndicator" class="ms-2 badge bg-dark border border-secondary">Ready</span>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- Patient 360° History Drawer Toggle -->
            <button type="button" class="btn btn-outline-info btn-sm btn-touch" data-bs-toggle="offcanvas" data-bs-target="#v2HistoryDrawer">
                📋 History &amp; Scans (<?= count($pastVisits) + count($scans) ?>)
            </button>

            <!-- Ambient AI Controls -->
            <div class="d-flex align-items-center gap-2 bg-dark border border-secondary rounded-pill px-3 py-1">
                <span id="v2VadDot" class="vad-pulse"></span>
                <select id="v2Language" class="form-select form-select-sm bg-dark text-white border-0 py-0" style="width:auto;">
                    <option value="hi-en" selected>Hinglish</option>
                    <option value="hi">Hindi</option>
                    <option value="en-IN">English</option>
                </select>
                <button type="button" id="v2BtnListen" class="btn btn-success btn-sm rounded-pill px-3" title="Voice-only Ambient Scribe (Low disk usage)">🎙 Listen</button>
                <button type="button" id="v2BtnListenVideo" class="btn btn-outline-warning btn-sm rounded-pill px-3" title="Ambient Scribe + Continuous Video Recording saved to OPD Session">🎥 Listen + Video</button>
                <button type="button" id="v2BtnPause" class="btn btn-outline-danger btn-sm rounded-pill px-2 d-none">⏹ Stop</button>
                <button type="button" id="v2BtnSynthesize" class="btn btn-primary btn-sm rounded-pill px-3">✨ Draft Rx</button>
                <span id="v2AiStatus" class="small text-info fw-semibold">Idle</span>
            </div>

            <button type="button" id="v2BtnSaveAll" class="btn btn-primary btn-sm btn-touch">💾 Save Consult</button>
            <div class="btn-group">
                <button type="button" class="btn btn-outline-light btn-sm btn-touch dropdown-toggle" data-bs-toggle="dropdown">🖨 Print</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= esc(base_url('Opd_prescription/opd_prescription_print/' . $opd_id . '/' . $opd_session_id . '/0')) ?>" target="_blank">Print Rx (Plain Paper)</a></li>
                    <li><a class="dropdown-item" href="<?= esc(base_url('Opd_prescription/opd_prescription_print/' . $opd_id . '/' . $opd_session_id . '/1')) ?>" target="_blank">Print Rx (Blank LetterHead)</a></li>
                    <li><a class="dropdown-item" href="<?= esc(base_url('Opd_prescription/opd_prescription_print/' . $opd_id . '/' . $opd_session_id . '/2')) ?>" target="_blank">Print Rx (With OPD Head)</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= esc(base_url('opd_print/opd_PDF_print/' . $opd_id)) ?>" target="_blank">OPD Head PDF</a></li>
                    <li><a class="dropdown-item" href="<?= esc(base_url('opd-ai/trials')) ?>" target="_blank">AI Trial Comparison Logs</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="progress mt-2" style="height: 3px; background: #1e293b;">
        <div id="v2VadBar" class="progress-bar bg-success" style="width: 0%;"></div>
    </div>
</header>

<!-- 2-COLUMN CLINICAL COCKPIT: LEFT/CENTER FAST DOCTOR WORKSPACE + RIGHT DEDICATED AI CO-PILOT -->
<div class="v2-shell">
    <!-- MAIN DOCTOR WORKSPACE -->
    <main>
        <div id="v2AlertBanner" class="alert alert-danger py-2 px-3 small d-none"></div>

        <!-- 1. VITALS + GENERAL EXAM -->
        <section class="v2-card">
            <div class="v2-card-header">
                <span>❤️ Vitals &amp; General Examination</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0" data-bs-toggle="collapse" data-bs-target="#v2GenExamRow">+ Pallor / Edema / Waist</button>
                    <button type="button" id="v2BtnSaveVitals" class="btn btn-outline-success btn-sm py-0">Save Vitals</button>
                </div>
            </div>
            <div class="v2-card-body py-2">
                <div class="row g-2">
                    <div class="col-4 col-md">
                        <label class="form-label small text-muted mb-0">BP Sys <small>(mmHg)</small> <span data-ai-badge="vital_bp_systolic"></span></label>
                        <input type="text" id="v2_bp" class="form-control form-control-sm v2-vital-input" data-ai-field="vital_bp_systolic" value="<?= esc($rx['bp'] ?? '') ?>">
                    </div>
                    <div class="col-4 col-md">
                        <label class="form-label small text-muted mb-0">BP Dia <small>(mmHg)</small> <span data-ai-badge="vital_bp_diastolic"></span></label>
                        <input type="text" id="v2_diastolic" class="form-control form-control-sm v2-vital-input" data-ai-field="vital_bp_diastolic" value="<?= esc($rx['diastolic'] ?? '') ?>">
                    </div>
                    <div class="col-4 col-md">
                        <label class="form-label small text-muted mb-0">Pulse <small>(/min)</small> <span data-ai-badge="vital_pulse"></span></label>
                        <input type="text" id="v2_pulse" class="form-control form-control-sm v2-vital-input" data-ai-field="vital_pulse" value="<?= esc($rx['pulse'] ?? '') ?>">
                    </div>
                    <div class="col-4 col-md">
                        <label class="form-label small text-muted mb-0">Temp <small>(°F)</small> <span data-ai-badge="vital_temp"></span></label>
                        <input type="text" id="v2_temp" class="form-control form-control-sm v2-vital-input" data-ai-field="vital_temp" value="<?= esc($rx['temp'] ?? '') ?>">
                    </div>
                    <div class="col-4 col-md">
                        <label class="form-label small text-muted mb-0">SpO2 <small>(%)</small> <span data-ai-badge="vital_spo2"></span></label>
                        <input type="text" id="v2_spo2" class="form-control form-control-sm v2-vital-input" data-ai-field="vital_spo2" value="<?= esc($rx['spo2'] ?? '') ?>">
                    </div>
                    <div class="col-4 col-md">
                        <label class="form-label small text-muted mb-0">RR <small>(/min)</small> <span data-ai-badge="vital_rr_min"></span></label>
                        <input type="text" id="v2_rr_min" class="form-control form-control-sm v2-vital-input" data-ai-field="vital_rr_min" value="<?= esc($rx['rr_min'] ?? '') ?>">
                    </div>
                    <div class="col-6 col-md">
                        <label class="form-label small text-muted mb-0">Weight <small>(kg)</small> <span data-ai-badge="vital_weight"></span></label>
                        <input type="text" id="v2_weight" class="form-control form-control-sm v2-vital-input" data-ai-field="vital_weight" value="<?= esc($rx['weight'] ?? '') ?>">
                    </div>
                    <div class="col-6 col-md">
                        <label class="form-label small text-muted mb-0">Height <small>(cm)</small> <span data-ai-badge="vital_height"></span></label>
                        <input type="text" id="v2_height" class="form-control form-control-sm v2-vital-input" data-ai-field="vital_height" value="<?= esc($rx['height'] ?? '') ?>">
                    </div>
                </div>
                <div class="collapse mt-2 pt-2 border-top" id="v2GenExamRow">
                    <div class="row g-2">
                        <div class="col-4 col-md-2"><input type="text" id="v2_waist" class="form-control form-control-sm" placeholder="Waist (cm)" value="<?= esc($rx['waist'] ?? '') ?>"></div>
                        <div class="col-4 col-md-2"><input type="text" id="v2_pallor" class="form-control form-control-sm" placeholder="Pallor" value="<?= esc($rx['pallor'] ?? '') ?>"></div>
                        <div class="col-4 col-md-2"><input type="text" id="v2_icterus" class="form-control form-control-sm" placeholder="Icterus" value="<?= esc($rx['Icterus'] ?? '') ?>"></div>
                        <div class="col-4 col-md-2"><input type="text" id="v2_cyanosis" class="form-control form-control-sm" placeholder="Cyanosis" value="<?= esc($rx['cyanosis'] ?? '') ?>"></div>
                        <div class="col-4 col-md-2"><input type="text" id="v2_clubbing" class="form-control form-control-sm" placeholder="Clubbing" value="<?= esc($rx['clubbing'] ?? '') ?>"></div>
                        <div class="col-4 col-md-2"><input type="text" id="v2_edema" class="form-control form-control-sm" placeholder="Edema" value="<?= esc($rx['edema'] ?? '') ?>"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. PAIN SCALE + DRUG ALLERGY + CO-MORBIDITIES -->
        <section class="v2-card">
            <div class="v2-card-header">
                <span>Pain Scale • Drug Allergy • Co-Morbidities</span>
            </div>
            <div class="v2-card-body py-2">
                <!-- Compact Side-by-Side Row: Emoji Pain Scale + Drug Allergy -->
                <div class="row g-2 align-items-center mb-2">
                    <div class="col-lg-6">
                        <div class="d-flex flex-wrap align-items-center gap-1" id="v2PainScaleGroup">
                            <span class="small fw-semibold me-1">Pain:</span>
                            <input type="hidden" id="v2_pain_value" value="<?= esc($painValue) ?>">
                            <?php
                            $painItems = [
                                ['val' => 'No Pain',             'emoji' => '😊', 'short' => '0'],
                                ['val' => 'Mild Pain',           'emoji' => '🙂', 'short' => '2'],
                                ['val' => 'Moderate',            'emoji' => '😐', 'short' => '5'],
                                ['val' => 'Intense',             'emoji' => '😣', 'short' => '7'],
                                ['val' => 'Worst Pain Possible', 'emoji' => '😫', 'short' => '10'],
                            ];
                            foreach ($painItems as $pi) : ?>
                                <button type="button" class="pain-pill <?= strcasecmp($painValue, $pi['val']) === 0 ? 'active' : '' ?>" data-pain="<?= esc($pi['val']) ?>" title="<?= esc($pi['val']) ?>">
                                    <span><?= $pi['emoji'] ?></span><span><?= $pi['short'] ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="row g-1 align-items-center">
                            <div class="col-auto small fw-semibold text-danger">Allergy:</div>
                            <div class="col-sm-5">
                                <select id="v2_drug_allergy_status" class="form-select form-select-sm" data-ai-field="drug_allergy_status">
                                    <option value="No Known Drug Allergy" <?= strcasecmp($allergyStatus, 'No Known Drug Allergy') === 0 ? 'selected' : '' ?>>No Known Drug Allergy</option>
                                    <option value="Known" <?= strcasecmp($allergyStatus, 'Known') === 0 ? 'selected' : '' ?>>Known Drug Allergy</option>
                                    <option value="Allergies Not Known" <?= strcasecmp($allergyStatus, 'Allergies Not Known') === 0 ? 'selected' : '' ?>>Allergies Not Known</option>
                                </select>
                            </div>
                            <div class="col-sm">
                                <input type="text" id="v2_drug_allergy_details" class="form-control form-control-sm" data-ai-field="drug_allergy_details" placeholder="Allergy details (if Known)..." value="<?= esc($allergyDetails) ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Co-Morbidities + Complication & Addiction Flags -->
                <div class="pt-2 border-top">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold">Co-Morbidities:</span>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0" data-bs-toggle="collapse" data-bs-target="#v2CompAddictRow">
                            + Complication &amp; Addiction <?php
                            $activeFlags = 0;
                            foreach (['pregnancy','lactation','liver_insufficiency','renal_insufficiency','pulmonary_insufficiency','corona_suspected','dengue','is_smoking','is_alcohol','is_drug_abuse'] as $fk) {
                                if (! empty($rx[$fk])) $activeFlags++;
                            }
                            if ($activeFlags > 0) echo '<span class="badge bg-danger ms-1">' . $activeFlags . '</span>';
                            ?>
                        </button>
                    </div>
                    <div class="d-flex flex-wrap gap-3 small" id="v2CoMorbList">
                        <?php
                        $fallbackMorbs = [
                            ['id' => 0, 'label' => 'Diabetes Mellitus (DM)'],
                            ['id' => 0, 'label' => 'Hypertension (HTN)'],
                            ['id' => 0, 'label' => 'Coronary Artery Disease (CAD)'],
                            ['id' => 0, 'label' => 'COPD / Asthma'],
                            ['id' => 0, 'label' => 'CVA / Stroke'],
                        ];
                        $displayMorbs = ! empty($morbOpts) ? $morbOpts : $fallbackMorbs;
                        foreach ($displayMorbs as $mo) :
                            $mId = (int) ($mo['id'] ?? 0);
                            $mLbl = (string) ($mo['label'] ?? '');
                            $checked = ($mId > 0 && in_array($mId, $selMorbs, true)) || in_array($mLbl, (array) ($ah['co_morbidities'] ?? []), true);
                        ?>
                            <label class="form-check-label d-inline-flex align-items-center gap-1" style="cursor:pointer;">
                                <input type="checkbox" class="form-check-input v2-comorb-chk" value="<?= esc($mLbl) ?>" data-morb-id="<?= $mId ?>" <?= $checked ? 'checked' : '' ?>>
                                <span><?= esc($mLbl) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <!-- Collapsible Complication & Addiction (Smoking / Alcohol / Drug Abuse / Pregnancy / Renal / Liver) -->
                    <div class="collapse <?= $activeFlags > 0 ? 'show' : '' ?> mt-2 pt-2 border-top" id="v2CompAddictRow">
                        <div class="row g-2 small">
                            <div class="col-lg-8">
                                <div class="fw-semibold text-muted mb-1">Complication / Clinical Flags:</div>
                                <div class="d-flex flex-wrap gap-3">
                                    <?php
                                    $compFlags = [
                                        'pregnancy' => 'Pregnancy',
                                        'lactation' => 'Lactation',
                                        'liver_insufficiency' => 'Liver Insufficiency',
                                        'renal_insufficiency' => 'Renal Insufficiency',
                                        'pulmonary_insufficiency' => 'Pulmonary Insufficiency',
                                        'corona_suspected' => 'Corona Suspected',
                                        'dengue' => 'Dengue',
                                    ];
                                    foreach ($compFlags as $cKey => $cLbl) : ?>
                                        <label class="form-check-label d-inline-flex align-items-center gap-1" style="cursor:pointer;">
                                            <input type="checkbox" class="form-check-input v2-flag-chk" id="v2_flag_<?= $cKey ?>" data-flag-key="<?= $cKey ?>" <?= ! empty($rx[$cKey]) ? 'checked' : '' ?>>
                                            <span><?= esc($cLbl) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="col-lg-4 border-start">
                                <div class="fw-semibold text-muted mb-1">Addiction (if any):</div>
                                <div class="d-flex flex-wrap gap-3">
                                    <?php
                                    $addictFlags = [
                                        'is_smoking' => 'Smoking',
                                        'is_alcohol' => 'Alcohol',
                                        'is_drug_abuse' => 'Drug Abuse',
                                    ];
                                    foreach ($addictFlags as $aKey => $aLbl) : ?>
                                        <label class="form-check-label d-inline-flex align-items-center gap-1" style="cursor:pointer;">
                                            <input type="checkbox" class="form-check-input v2-flag-chk" id="v2_flag_<?= $aKey ?>" data-flag-key="<?= $aKey ?>" <?= ! empty($rx[$aKey]) ? 'checked' : '' ?>>
                                            <span><?= esc($aLbl) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. CLINICAL ASSESSMENT (Keyboard-First Autocomplete + Quick Chips) -->
        <section class="v2-card">
            <div class="v2-card-header">
                <span>🩺 Chief Complaints, Examination &amp; Diagnosis</span>
                <span class="small text-muted">Use <strong>↑ ↓ Enter</strong> in dropdowns • Click quick chips</span>
            </div>
            <div class="v2-card-body">
                <!-- Structured ABDM-FHIR Compatible Chief Complaints (Fast Add + Optional Freq/Severity/Duration/Date) -->
                <div class="mb-3">
                    <label class="form-label small fw-semibold mb-1">Chief Complaints <span class="text-muted fw-normal">(ABDM FHIR Ready — Frequency/Severity/Duration optional)</span> <span data-ai-badge="chief_complaints"></span></label>
                    <input type="hidden" id="v2_complaints" data-ai-field="chief_complaints" value="<?= esc($rx['complaints'] ?? '') ?>">
                    <div class="table-responsive mb-2">
                        <table class="table table-sm table-bordered align-middle mb-0" id="v2ComplaintsTable">
                            <thead class="table-light small">
                                <tr>
                                    <th style="width:32px;">#</th>
                                    <th>Complaint</th>
                                    <th style="width:110px;">Frequency</th>
                                    <th style="width:100px;">Severity</th>
                                    <th style="width:105px;">Duration</th>
                                    <th style="width:130px;">Date</th>
                                    <th style="width:42px;"></th>
                                </tr>
                            </thead>
                            <tbody id="v2ComplaintsBody"></tbody>
                        </table>
                    </div>
                    <div class="d-flex gap-2 v2-ac-wrap">
                        <input type="text" id="v2ComplaintSearch" class="form-control form-control-sm" autocomplete="off" placeholder="Type complaint to search autotext (e.g. Fever, Cough, Chest pain) and press Enter...">
                        <button type="button" id="v2BtnAddComplaint" class="btn btn-outline-primary btn-sm text-nowrap">+ Add</button>
                        <div class="v2-ac-menu" id="v2ComplaintMenu"></div>
                    </div>
                    <div class="mt-2">
                        <?php foreach (['Fever', 'Cough', 'Abdominal Pain', 'Chest Pain', 'Breathlessness', 'Headache', 'Vomiting', 'Loose Stools', 'Giddiness', 'Weakness'] as $qc) : ?>
                            <span class="v2-qchip v2-quick-complaint" data-val="<?= esc($qc) ?>">+ <?= esc($qc) ?></span>
                        <?php endforeach; ?>
                        <?php if (! empty($recentComplaints)) : ?>
                            <span class="small text-muted ms-1 me-1">Recent:</span>
                            <?php foreach ($recentComplaints as $rc) : ?>
                                <span class="v2-qchip v2-qchip-recent v2-quick-complaint" data-val="<?= esc($rc) ?>"><?= esc($rc) ?></span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6 v2-ac-wrap">
                        <label class="form-label small fw-semibold mb-1">Examination Findings <span data-ai-badge="finding_examinations"></span></label>
                        <textarea id="v2_examination" class="form-control" rows="2" data-ai-field="finding_examinations" data-ac-endpoint="Opd_prescription/finding_exam_search" placeholder="Type to search exam findings (↑ ↓ Enter)..."><?= esc($rx['Finding_Examinations'] ?? '') ?></textarea>
                        <div class="v2-ac-menu" data-ac-menu="v2_examination"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">History / Ongoing Meds <span data-ai-badge="past_medical_history"></span></label>
                        <textarea id="v2_history" class="form-control" rows="2" data-ai-field="past_medical_history" placeholder="Medical/surgical history, ongoing medications..."><?= esc($rx['medical_surgical_history'] ?? $ah['medical_surgical_history'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-12 v2-ac-wrap">
                        <label class="form-label small fw-semibold mb-1">Diagnosis / Provisional Diagnosis <span data-ai-badge="diagnosis"></span></label>
                        <textarea id="v2_diagnosis" class="form-control" rows="2" data-ai-field="diagnosis" data-ac-endpoint="Opd_prescription/diagnosis_search" placeholder="Type to search diagnosis (↑ ↓ Enter)..."><?= esc(($rx['diagnosis'] ?? '') !== '' ? $rx['diagnosis'] : ($rx['Provisional_diagnosis'] ?? '')) ?></textarea>
                        <div class="v2-ac-menu" data-ac-menu="v2_diagnosis"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. PRESCRIBED MEDICINES (Rx) WITH FULL QUICK-SELECT CHIPS -->
        <section class="v2-card">
            <div class="v2-card-header">
                <span>💊 Prescribed Medicines (Rx)</span>
                <?php if (! empty($rxGroups)) : ?>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="v2-ac-wrap" style="min-width: 260px;">
                            <input type="text" id="v2RxGroupSearch" class="form-control form-control-sm" autocomplete="off" placeholder="🔍 Search Rx Group Template (↑ ↓ Enter)...">
                            <input type="hidden" id="v2RxGroupSelectedId" value="0">
                            <div class="v2-ac-menu" id="v2RxGroupMenu" style="min-width: 310px; right: 0; left: auto;"></div>
                        </div>
                        <button type="button" id="v2BtnApplyRxGroup" class="btn btn-outline-primary btn-sm py-1">Apply Group</button>
                    </div>
                <?php endif; ?>
            </div>
            <div class="v2-card-body">
                <?php if (! empty($rxGroups)) : ?>
                    <div id="v2TopRxGroupChips" class="mb-2 small"></div>
                <?php endif; ?>
                <!-- Fast Manual Medicine Entry -->
                <div class="p-3 bg-light rounded-3 border mb-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-5 v2-ac-wrap">
                            <label class="form-label small fw-semibold mb-1">Medicine Name * <span class="text-muted fw-normal">(Type brand or salt, use ↑ ↓ Enter)</span></label>
                            <input type="text" id="v2MedSearch" class="form-control form-control-sm" placeholder="e.g. Dolo 650, Paracetamol, Aciloc..." autocomplete="off">
                            <input type="hidden" id="v2MedId" value="0">
                            <div class="v2-ac-menu" id="v2MedMenu"></div>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold mb-1">Form / Type</label>
                            <select id="v2MedType" class="form-select form-select-sm">
                                <option value="">Select Type</option>
                                <optgroup label="Oral Solid">
                                    <option value="TAB">TAB (Tablet)</option>
                                    <option value="CAP">CAP (Capsule)</option>
                                    <option value="SACHET">SACHET (Granules / Powder)</option>
                                    <option value="POWDER">POWDER (Oral Powder)</option>
                                    <option value="LOZENGE">LOZENGE (Chewable / Troche)</option>
                                </optgroup>
                                <optgroup label="Oral Liquid">
                                    <option value="SYR">SYR (Syrup)</option>
                                    <option value="SUSP">SUSP (Suspension)</option>
                                    <option value="SOLN">SOLN (Oral Solution)</option>
                                    <option value="DROPS">DROPS (Oral Drops)</option>
                                </optgroup>
                                <optgroup label="Dermatology &amp; Topical">
                                    <option value="CREAM">CREAM (Cream)</option>
                                    <option value="OINT">OINT (Ointment)</option>
                                    <option value="GEL">GEL (Gel)</option>
                                    <option value="LOTION">LOTION (Lotion)</option>
                                    <option value="SHAMPOO">SHAMPOO (Medicated Shampoo)</option>
                                    <option value="SOAP">SOAP (Medicated Soap / Bar)</option>
                                    <option value="OIL">OIL (Medicated Oil)</option>
                                    <option value="SPRAY">SPRAY (Topical Spray)</option>
                                    <option value="DUSTING POWDER">DUSTING POWDER</option>
                                    <option value="PAINT">PAINT (Gum / Throat Paint)</option>
                                    <option value="PATCH">PATCH (Transdermal Patch)</option>
                                </optgroup>
                                <optgroup label="Respiratory &amp; ENT">
                                    <option value="RESPULES">RESPULES (Nebulizer)</option>
                                    <option value="INHALER">INHALER (MDI / Rotacaps)</option>
                                    <option value="NASAL SPRAY">NASAL SPRAY</option>
                                    <option value="NASAL DROP">NASAL DROP</option>
                                    <option value="EAR DROP">EAR DROP</option>
                                    <option value="GARGLE">GARGLE / MOUTHWASH</option>
                                </optgroup>
                                <optgroup label="Ophthalmic (Eye)">
                                    <option value="EYE DROP">EYE DROP</option>
                                    <option value="EYE OINT">EYE OINT (Eye Ointment)</option>
                                </optgroup>
                                <optgroup label="Parenteral (Injections &amp; Infusions)">
                                    <option value="INJ">INJ (Injection)</option>
                                    <option value="IV FLUID">IV FLUID (Infusion)</option>
                                </optgroup>
                                <optgroup label="Rectal &amp; Vaginal">
                                    <option value="SUPPOSITORY">SUPPOSITORY (Rectal)</option>
                                    <option value="PESSARY">PESSARY (Vaginal Tablet)</option>
                                </optgroup>
                            </select>
                        </div>
                        <div class="col-6 col-md-2 v2-ac-wrap">
                            <label class="form-label small fw-semibold mb-1">Dose / Strength</label>
                            <input type="text" id="v2MedDose" class="form-control form-control-sm" autocomplete="off" placeholder="e.g. 1 Tab / 5ml / 500mg">
                            <div class="v2-ac-menu" id="v2MedDoseMenu"></div>
                        </div>
                        <div class="col-6 col-md-3 v2-ac-wrap">
                            <label class="form-label small fw-semibold mb-1">Frequency (Times/Day) <span class="text-danger">*</span></label>
                            <input type="text" id="v2MedFreq" class="form-control form-control-sm" autocomplete="off" placeholder="OD, BD, TDS, QID, HS, SOS...">
                            <div class="v2-ac-menu" id="v2MedFreqMenu"></div>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold mb-1">Relation to Food (When)</label>
                            <select id="v2MedWhen" class="form-select form-select-sm">
                                <option value="">When</option>
                                <option value="BF">BF - Before Food</option>
                                <option value="AF">AF - After Food</option>
                                <option value="BB">BB - Before Breakfast</option>
                                <option value="AB">AB - After Breakfast</option>
                                <option value="BL">BL - Before Lunch</option>
                                <option value="AL">AL - After Lunch</option>
                                <option value="BD">BD - Before Dinner</option>
                                <option value="AD">AD - After Dinner</option>
                                <option value="EMPTY STOMACH">EMPTY STOMACH</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold mb-1">Route <span class="text-danger">*</span></label>
                            <select id="v2MedRoute" class="form-select form-select-sm">
                                <option value="">Select Route</option>
                                <option value="Oral (PO)">Oral (PO)</option>
                                <option value="IV / Inj">IV / Inj</option>
                                <option value="IM">IM</option>
                                <option value="Topical">Topical</option>
                                <option value="Inhalation">Inhalation</option>
                                <option value="Ophthalmic">Ophthalmic</option>
                                <option value="Otic (Ear)">Otic (Ear)</option>
                                <option value="Nasal">Nasal</option>
                                <option value="Sublingual">Sublingual</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2 v2-ac-wrap">
                            <label class="form-label small fw-semibold mb-1">Duration</label>
                            <input type="text" id="v2MedDays" class="form-control form-control-sm" autocomplete="off" placeholder="e.g. 5 Days / 1 Month">
                            <div class="v2-ac-menu" id="v2MedDaysMenu"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Advice / Remarks</label>
                            <input type="text" id="v2MedRemark" class="form-control form-control-sm" placeholder="e.g. With warm water">
                        </div>
                        <div class="col-md-2">
                            <input type="hidden" id="v2MedEditId" value="0">
                            <button type="button" id="v2BtnAddMed" class="btn btn-primary btn-sm w-100 btn-touch">+ ADD Rx</button>
                            <button type="button" id="v2BtnCancelEditMed" class="btn btn-outline-secondary btn-sm w-100 mt-1 d-none">Cancel Edit</button>
                        </div>
                    </div>

                    <!-- Quick Select Chips (Exact Fast Workflow from Legacy Form) -->
                    <div class="mt-2 pt-2 border-top small">
                        <span class="fw-semibold text-muted me-1">Freq:</span>
                        <?php foreach (['OD', 'BD', 'TDS', 'QID', 'HS', 'SOS'] as $fq) : ?>
                            <span class="v2-qchip v2-quick-set" data-target="v2MedFreq" data-val="<?= $fq ?>"><?= $fq ?></span>
                        <?php endforeach; ?>
                        <span class="fw-semibold text-muted ms-2 me-1">Timing:</span>
                        <?php foreach (['After Food (AF)', 'Before Food (BF)', 'With Food (WF)', 'Empty Stomach (ES)'] as $tm) : ?>
                            <span class="v2-qchip v2-quick-set" data-target="v2MedWhen" data-val="<?= $tm ?>"><?= $tm ?></span>
                        <?php endforeach; ?>
                        <span class="fw-semibold text-muted ms-2 me-1">Route:</span>
                        <?php foreach (['Oral', 'IV / Inj', 'Topical'] as $rt) : ?>
                            <span class="v2-qchip v2-quick-set" data-target="v2MedRoute" data-val="<?= $rt ?>"><?= $rt ?></span>
                        <?php endforeach; ?>
                        <span class="fw-semibold text-muted ms-2 me-1">Duration:</span>
                        <?php foreach (['3 Days', '5 Days', '7 Days', '14 Days', '1 Month'] as $du) : ?>
                            <span class="v2-qchip v2-quick-set" data-target="v2MedDays" data-val="<?= $du ?>"><?= $du ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Live Prescribed Medicines Table -->
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Medicine Name</th>
                                <th>Dose</th>
                                <th>Frequency / When</th>
                                <th>Duration</th>
                                <th>Remark</th>
                                <th style="width:92px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="v2LiveRxBody">
                            <tr><td colspan="7" class="text-muted text-center small py-3">Loading prescribed medicines...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 5. INVESTIGATIONS, ADVICE & FOLLOW-UP -->
        <section class="v2-card">
            <div class="v2-card-header">🧪 Advise Investigations, Advice &amp; Next Visit</div>
            <div class="v2-card-body">
                <!-- Investigation Shortcut Panels (loaded from Opd_prescription/investigation_shortcuts) -->
                <div class="mb-2">
                    <div class="small fw-semibold text-muted mb-1">Quick Investigation Panels:</div>
                    <div id="v2InvShortcutPanels" class="small text-muted">Loading hospital panels...</div>
                </div>

                <div class="row g-3 mt-1">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Search Lab / Radiology / Cardiac Test (↑ ↓ Enter)</label>
                        <div class="v2-ac-wrap mb-2">
                            <input type="text" id="v2InvSearch" class="form-control form-control-sm" placeholder="Type test name (e.g. CBC, LFT, X-Ray Chest, ECG)..." autocomplete="off">
                            <div class="v2-ac-menu" id="v2InvMenu"></div>
                        </div>
                        <div id="v2LiveInvList" class="small"></div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Advice &amp; Patient Instructions (↑ ↓ Enter)</label>
                        <div class="v2-ac-wrap mb-2">
                            <input type="text" id="v2AdviceSearch" class="form-control form-control-sm" placeholder="Search predefined advice..." autocomplete="off">
                            <div class="v2-ac-menu" id="v2AdviceMenu"></div>
                        </div>
                        <textarea id="v2_advice" class="form-control form-control-sm mb-2" rows="2" placeholder="Advice printed on prescription..."><?= esc($rx['advice'] ?? '') ?></textarea>

                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Next Visit</label>
                                <input type="text" id="v2_next_visit" class="form-control form-control-sm" placeholder="e.g. 5 Days" value="<?= esc($rx['next_visit'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Refer To</label>
                                <input type="text" id="v2_refer_to" class="form-control form-control-sm" placeholder="Doctor / Department" value="<?= esc($rx['refer_to'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="mt-2">
                            <?php foreach ($nextVisitChips as $nvc) :
                                $dt = date('d-m-Y', strtotime('+' . $nvc['days'] . ' days'));
                                $fullVal = $nvc['label'] . ' (' . $dt . ')';
                            ?>
                                <span class="v2-qchip v2-quick-set" data-target="v2_next_visit" data-val="<?= esc($fullVal) ?>"><?= esc($fullVal) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- RIGHT-HAND DEDICATED AI CO-PILOT PANEL (Doctor Stays 100% in Control!) -->
    <aside class="v2-ai-rail-desktop">
        <div class="v2-ai-sticky">
            <!-- AI Pre-Consult Brief (Instant from Pre-Warmed Patient Memory!) -->
            <?php $preBrief = $ctx['ai_memory']['pre_consult_brief'] ?? null; ?>
            <div class="v2-card ai-panel-card">
                <div class="v2-card-header">
                    <span>🧠 AI Co-Pilot Brief <?php if (! empty($preBrief)) : ?><span class="badge bg-success-subtle text-success-emphasis ms-1">⚡ Pre-Warmed</span><?php endif; ?></span>
                    <button type="button" id="v2BtnBrief" class="btn btn-outline-primary btn-sm py-0"><?= ! empty($preBrief) ? 'Refresh' : 'Generate' ?></button>
                </div>
                <div class="v2-card-body py-2 small" id="v2BriefBox">
                    <?php if (! empty($preBrief) && is_array($preBrief)) : ?>
                        <?php if (! empty($preBrief['headline'])) : ?>
                            <div class="fw-semibold text-primary mb-1"><?= esc($preBrief['headline']) ?></div>
                        <?php endif; ?>
                        <?php if (! empty($preBrief['bullets'])) : ?>
                            <ul class="mb-1 ps-3">
                                <?php foreach ($preBrief['bullets'] as $blt) : ?>
                                    <li><?= esc($blt) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php if (! empty($preBrief['alerts'])) : ?>
                            <div class="alert alert-danger py-1 px-2 mb-0 mt-1"><strong>Alerts:</strong> <?= esc(implode(' | ', $preBrief['alerts'])) ?></div>
                        <?php endif; ?>
                    <?php else : ?>
                        <span class="text-muted">Click <strong>Generate</strong> or <strong>🎙 Listen</strong> for a quick summary from past visits &amp; scanned docs.</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Live Transcript -->
            <div class="v2-card">
                <div class="v2-card-header">
                    <span>💬 Live Voice Transcript</span>
                    <div class="d-flex align-items-center gap-1">
                        <span id="v2SessionBadge" class="badge bg-info-subtle text-info-emphasis d-none">Restored</span>
                        <button type="button" id="v2BtnFreshAi" class="btn btn-link btn-sm p-0 text-decoration-none small">Reset</button>
                    </div>
                </div>
                <div class="v2-card-body py-2">
                    <textarea id="v2Transcript" class="form-control form-control-sm" rows="3" placeholder="Ambient Hinglish/Hindi/English speech streams here while you consult..."></textarea>
                </div>
            </div>

            <!-- AI Clinical Conclusion & Apply Controls (Voice + Doctor Typed Combined!) -->
            <div class="v2-card ai-panel-card">
                <div class="v2-card-header">
                    <span>✨ AI Suggestions (1-Click Apply)</span>
                    <button type="button" id="v2BtnAddAllAiRx" class="btn btn-primary btn-sm py-0 d-none">✓ Add All Rx</button>
                </div>
                <div class="v2-card-body py-2 small">
                    <div id="v2AiSummaryInline" class="text-dark mb-2">
                        <span class="text-muted">Speak or type your consult notes, then click <strong>✨ Draft Rx</strong> — AI will combine both and suggest Diagnosis, Investigations &amp; Hospital-Matched Medicines here.</span>
                    </div>

                    <div id="v2AiDxSection" class="mb-2 d-none">
                        <div class="fw-semibold text-muted mb-1">Suggested Diagnosis (Click to Apply):</div>
                        <div id="v2AiDiagnosisChips"></div>
                    </div>

                    <div id="v2AiInvSection" class="mb-2 d-none">
                        <div class="fw-semibold text-muted mb-1">Suggested Investigations (Click to Add):</div>
                        <div id="v2AiInvChips"></div>
                    </div>

                    <div id="v2AiAdvSection" class="mb-2 d-none">
                        <div class="fw-semibold text-muted mb-1">Suggested Advice (Click to Add):</div>
                        <div id="v2AiAdviceChips"></div>
                    </div>

                    <div id="v2AiRxTray" class="d-none mt-2 pt-2 border-top">
                        <div class="fw-semibold text-primary mb-2">💊 Suggested Medicines (HMIS Master Grounded):</div>
                        <div id="v2AiRxCards"></div>
                    </div>
                </div>
            </div>
        </div>
    </aside>
</div>

<!-- SLIDE-OVER PATIENT 360° HISTORY & SCANS DRAWER (RIGHT SIDE, ~28-30% WIDTH) -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="v2HistoryDrawer" style="width: min(30vw, 480px); min-width: 360px; max-width: 92vw;">
    <div class="offcanvas-header bg-dark text-white py-2">
        <h6 class="offcanvas-title">📋 Patient 360° History &amp; Scanned Docs</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-3 small">
        <div id="v2SessionVideosWrap" class="<?= empty($sessionVideos) ? 'd-none' : '' ?> mb-3 pb-2 border-bottom">
            <h6 class="fw-bold mb-2">🎥 Session Video Recordings (<span id="v2SessionVideosCount"><?= count($sessionVideos) ?></span>)</h6>
            <div id="v2SessionVideoList">
                <?php foreach ($sessionVideos as $sv) : ?>
                    <div class="mb-2">
                        <div class="text-muted" style="font-size:0.72rem;"><?= esc($sv['insert_date']) ?> • <?= esc($sv['file_name']) ?></div>
                        <video controls preload="metadata" style="width:100%;max-height:170px;border-radius:6px;background:#000;" src="<?= esc($sv['url']) ?>"></video>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <h6 class="fw-bold mb-2">📄 Scanned Documents (<?= count($scans) ?>)</h6>
        <?php if (empty($scans)) : ?>
            <div class="text-muted mb-3">No scanned documents found.</div>
        <?php else : ?>
            <?php foreach ($scans as $scIdx => $sc) :
                $scId = (int) ($sc['id'] ?? 0);
                $scTitle = trim(($sc['opd_date'] ?: 'Scan') . ' — ' . ($sc['document_type'] ?: $sc['scan_type'] ?: 'Document'));
                $scUrl = $scId > 0 ? base_url('opd-v2/scan-file/' . $scId) : (! empty($sc['path']) ? base_url(ltrim((string) $sc['path'], '/')) : '');
                $scIsPdf = str_ends_with(strtolower((string) ($sc['path'] ?? '')), '.pdf');
            ?>
                <div class="mb-2 pb-2 border-bottom">
                    <div class="d-flex justify-content-between align-items-center gap-1 flex-wrap">
                        <span class="fw-semibold"><?= esc($scTitle) ?></span>
                        <div class="d-flex align-items-center gap-1">
                            <?php if ($scUrl !== '') : ?>
                                <button type="button"
                                        class="btn btn-outline-dark btn-sm py-0 px-2 v2-btn-view-scan"
                                        data-scan-idx="<?= (int) $scIdx ?>"
                                        data-scan-url="<?= esc($scUrl) ?>"
                                        data-scan-title="<?= esc($scTitle) ?>"
                                        data-scan-pdf="<?= $scIsPdf ? '1' : '0' ?>"
                                        style="font-size:0.72rem;"
                                        title="View original scanned image (Zoom / Rotate)">
                                    👁 View <?= $scIsPdf ? 'PDF' : 'Image' ?>
                                </button>
                            <?php endif; ?>
                            <?php if (! empty($sc['extraction_engine'])) : ?>
                                <span class="badge bg-info-subtle text-info-emphasis"><?= esc($sc['extraction_engine']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($scUrl !== '' && ! $scIsPdf) : ?>
                        <div class="mt-1">
                            <img src="<?= esc($scUrl) ?>"
                                 alt="<?= esc($scTitle) ?>"
                                 loading="lazy"
                                 class="v2-btn-view-scan border rounded"
                                 data-scan-idx="<?= (int) $scIdx ?>"
                                 data-scan-url="<?= esc($scUrl) ?>"
                                 data-scan-title="<?= esc($scTitle) ?>"
                                 data-scan-pdf="0"
                                 style="max-height:78px;max-width:100%;object-fit:cover;cursor:zoom-in;background:#0f172a;"
                                 onerror="this.style.display='none'">
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($sc['ai_alert_text'])) : ?><div class="text-danger fw-semibold">⚠ <?= esc($sc['ai_alert_text']) ?></div><?php endif; ?>
                    <?php if (! empty($sc['report_text'])) : ?><div class="scan-snippet mt-1"><?= esc(mb_strimwidth($sc['report_text'], 0, 260, '...')) ?></div><?php endif; ?>
                    <?php
                    $sMeds = $sc['structured']['medications'] ?? [];
                    if (! empty($sMeds) && is_array($sMeds)) :
                    ?>
                        <div class="mt-1">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-primary fw-semibold" style="font-size:0.74rem;">💊 Extracted Rx (Click to Add):</span>
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 v2-btn-add-scan-all-meds" data-scan-idx="<?= (int) $scIdx ?>" style="font-size:0.7rem;">+ Add All</button>
                            </div>
                            <div class="d-flex flex-wrap">
                                <?php foreach ($sMeds as $m) :
                                    $mBrand = trim((string) ($m['brand'] ?? $m['name'] ?? $m['salt'] ?? ''));
                                    if ($mBrand === '') continue;
                                    $mFreq = trim((string) ($m['freq'] ?? $m['frequency'] ?? ''));
                                    $mDose = trim((string) ($m['dose'] ?? $m['dosage'] ?? ''));
                                    $mDays = trim((string) ($m['duration'] ?? $m['days'] ?? ''));
                                    $mLabel = trim($mBrand . ($mFreq !== '' ? ' · ' . $mFreq : ''));
                                ?>
                                    <button type="button" class="v2-hist-med-chip v2-btn-add-hist-med"
                                            data-med-source="scan"
                                            data-med-name="<?= esc($mBrand) ?>"
                                            data-med-salt="<?= esc(trim((string) ($m['salt'] ?? ''))) ?>"
                                            data-med-dose="<?= esc($mDose) ?>"
                                            data-med-freq="<?= esc($mFreq) ?>"
                                            data-med-days="<?= esc($mDays) ?>"
                                            data-med-remark="<?= esc(trim((string) ($m['instructions'] ?? $m['remark'] ?? ''))) ?>"
                                            title="Click to normalize &amp; add <?= esc($mBrand) ?> to current Rx">
                                        + <?= esc(mb_strimwidth($mLabel, 0, 42, '…')) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <h6 class="fw-bold mt-3 mb-2">🕒 Past OPD Visits (<?= count($pastVisits) ?>)</h6>
        <?php if (empty($pastVisits)) : ?>
            <div class="text-muted">First visit / no prior OPD visits.</div>
        <?php else : ?>
            <?php foreach ($pastVisits as $pvIdx => $pv) : ?>
                <div class="mb-2 pb-2 border-bottom">
                    <div class="d-flex justify-content-between align-items-center">
                        <strong><?= esc($pv['opd_date']) ?> (<?= esc($pv['opd_code']) ?>)</strong>
                        <?php if (! empty($pv['medicines'])) : ?>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 v2-btn-repeat-visit" data-visit-idx="<?= (int) $pvIdx ?>">↻ Repeat Rx</button>
                        <?php endif; ?>
                    </div>
                    <?php if ($pv['diagnosis'] !== '') : ?><div><strong>Dx:</strong> <?= esc($pv['diagnosis']) ?></div><?php endif; ?>
                    <?php if ($pv['complaints'] !== '') : ?><div><strong>C/O:</strong> <?= esc($pv['complaints']) ?></div><?php endif; ?>
                    <?php if (! empty($pv['medicines'])) : ?>
                        <div class="d-flex flex-wrap mt-1">
                            <?php foreach ($pv['medicines'] as $pm) :
                                $pmName = trim((string) ($pm['med_name'] ?? ''));
                                if ($pmName === '') continue;
                                $pmFreq = trim((string) ($pm['frequency'] ?? ''));
                            ?>
                                <button type="button" class="v2-hist-med-chip v2-btn-add-hist-med"
                                        data-med-id="<?= (int) ($pm['med_id'] ?? 0) ?>"
                                        data-med-name="<?= esc($pmName) ?>"
                                        data-med-type="<?= esc((string) ($pm['med_type'] ?? 'TAB')) ?>"
                                        data-med-dose="<?= esc((string) ($pm['dosage'] ?? '')) ?>"
                                        data-med-freq="<?= esc($pmFreq) ?>"
                                        data-med-days="<?= esc((string) ($pm['duration'] ?? '')) ?>"
                                        data-med-remark="<?= esc((string) ($pm['remark'] ?? '')) ?>"
                                        title="Click to add <?= esc($pmName) ?> to current Rx">
                                    + <?= esc(mb_strimwidth(trim($pmName . ($pmFreq !== '' ? ' · ' . $pmFreq : '')), 0, 42, '…')) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- FLOATING LIVE VIDEO RECORDING PREVIEW WIDGET -->
<div id="v2VideoRecBox" class="d-none">
    <div class="d-flex align-items-center justify-content-between px-2 py-1" style="background:#1e293b;font-size:0.75rem;">
        <span><span class="rec-dot-blink me-1"></span><strong>REC</strong> <span id="v2VideoTimer">00:00</span></span>
        <span id="v2VideoChunkBadge" class="badge bg-secondary" style="font-size:0.65rem;">0 chunks</span>
    </div>
    <video id="v2VideoLivePreview" autoplay muted playsinline style="width:100%;height:125px;object-fit:cover;display:block;background:#000;"></video>
</div>

<!-- ORIGINAL SCANNED IMAGE / X-RAY / ECG ZOOM VIEWER MODAL -->
<div class="modal fade" id="v2ScanViewerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header py-2 border-secondary d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h6 class="modal-title mb-0" id="v2ScanViewerTitle">📄 Scanned Document</h6>
                <div class="d-flex align-items-center gap-1 flex-wrap">
                    <button type="button" id="v2ScanPrevBtn" class="btn btn-outline-light btn-sm py-0 px-2" title="Previous scan">◀ Prev</button>
                    <button type="button" id="v2ScanNextBtn" class="btn btn-outline-light btn-sm py-0 px-2" title="Next scan">Next ▶</button>
                    <button type="button" id="v2ScanZoomOutBtn" class="btn btn-outline-info btn-sm py-0 px-2" title="Zoom Out">−</button>
                    <button type="button" id="v2ScanZoomResetBtn" class="btn btn-outline-info btn-sm py-0 px-2" title="Reset Zoom">100%</button>
                    <button type="button" id="v2ScanZoomInBtn" class="btn btn-outline-info btn-sm py-0 px-2" title="Zoom In">+</button>
                    <button type="button" id="v2ScanRotateBtn" class="btn btn-outline-warning btn-sm py-0 px-2" title="Rotate 90°">↻ Rotate</button>
                    <a id="v2ScanOpenNewTab" href="#" target="_blank" rel="noopener" class="btn btn-outline-light btn-sm py-0 px-2" title="Open in new tab">↗ Open</a>
                    <button type="button" class="btn-close btn-close-white ms-1" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-2 text-center" style="background:#0b1120;min-height:65vh;max-height:82vh;overflow:auto;">
                <img id="v2ScanViewerImg" src="" alt="Scanned Document" style="max-width:100%;max-height:78vh;transition:transform 0.15s ease;transform-origin:center center;">
                <iframe id="v2ScanViewerPdf" src="" class="d-none w-100 border-0" style="height:78vh;background:#fff;"></iframe>
            </div>
        </div>
    </div>
</div>

<!-- PATIENT PROFILE PHOTO WEBCAM CAPTURE MODAL -->
<div class="modal fade" id="v2PhotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2 bg-dark text-white">
                <h6 class="modal-title">📷 Patient Profile Photo — <?= esc($patientName) ?></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div id="v2PhotoErr" class="alert alert-warning py-1 px-2 small d-none"></div>
                <video id="v2PhotoVideo" autoplay playsinline style="width:100%;max-height:300px;border-radius:10px;background:#0f172a;"></video>
                <div id="v2PhotoCropWrap" class="d-none">
                    <div id="v2PhotoCropStage" class="v2-crop-stage">
                        <canvas id="v2PhotoCanvas" width="280" height="280" style="display:block;width:280px;height:280px;"></canvas>
                        <div class="v2-crop-guide"></div>
                    </div>
                    <div class="d-flex align-items-center justify-content-center gap-2 mt-2 px-3">
                        <span class="small text-muted">Zoom:</span>
                        <input type="range" id="v2PhotoZoomSlider" class="form-range" min="1" max="4" step="0.05" value="1" style="max-width:190px;">
                        <span id="v2PhotoZoomLabel" class="badge bg-light text-dark border">1.0x</span>
                    </div>
                    <div class="text-muted" style="font-size:0.74rem;">Drag photo to center the face • Scroll or slide to zoom &amp; crop</div>
                </div>
                <div class="mt-2 d-flex justify-content-center gap-2 flex-wrap">
                    <button type="button" id="v2PhotoCaptureBtn" class="btn btn-primary btn-sm">📸 Capture Photo</button>
                    <button type="button" id="v2PhotoRetakeBtn" class="btn btn-outline-secondary btn-sm d-none">🔄 Retake</button>
                    <button type="button" id="v2PhotoSaveBtn" class="btn btn-success btn-sm d-none">✂️ Crop &amp; Save to Profile</button>
                    <label class="btn btn-outline-dark btn-sm mb-0" style="cursor:pointer;">
                        📁 Upload / Mobile Cam
                        <input type="file" id="v2PhotoFileInput" accept="image/*" capture="user" class="d-none">
                    </label>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
window.OPD_CONSULT_V2_CONFIG = {
    opdId: <?= (int) $opd_id ?>,
    sessionId: <?= (int) $opd_session_id ?>,
    patientId: <?= (int) $patientId ?>,
    baseUrl: <?= json_encode(rtrim(base_url(), '/')) ?>,
    workletUrl: <?= json_encode(base_url('assets/js/opd_ai_scribe_audio_worklet.js')) ?>,
    patientContext: <?= json_encode($ctx, JSON_UNESCAPED_UNICODE) ?>,
    savedAiSession: <?= json_encode($savedAiPayload, JSON_UNESCAPED_UNICODE) ?>,
    savedComplaintsJson: <?= json_encode((string) ($rx['complaint_snomed_json'] ?? ''), JSON_UNESCAPED_UNICODE) ?>,
    rxGroups: <?= json_encode($rxGroups, JSON_UNESCAPED_UNICODE) ?>,
    doctorId: <?= (int) ($ctx['doctor_id'] ?? 0) ?>,
    csrfName: <?= json_encode(csrf_token()) ?>,
    csrfHash: <?= json_encode(csrf_hash()) ?>
};
</script>
<script src="<?= esc(base_url('assets/js/opd_consult_v2.js?v=13')) ?>"></script>
</body>
</html>
