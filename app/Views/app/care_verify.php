<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>E-Atria CareVerify — Bedside ABHA, NHCX &amp; Clinical Hub</title>
    <link rel="manifest" href="<?= base_url('App/CareVerify/manifest.json') ?>">
    <meta name="theme-color" content="#0f172a">
    <meta name="csrf-token-name" content="<?= esc(csrf_token()) ?>">
    <meta name="csrf-token-value" content="<?= esc(csrf_hash()) ?>">
    <link rel="icon" href="<?= base_url('assets/img/logo.png') ?>" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root {
            --cv-bg: #f1f5f9;
            --cv-navy: #0f172a;
            --cv-accent: #2563eb;
            --cv-teal: #0891b2;
        }
        * { box-sizing: border-box; }
        body {
            background: var(--cv-bg);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif;
            color: #0f172a;
            margin: 0;
            padding-bottom: 76px;
        }
        .cv-topbar {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #fff;
            padding: 12px 16px;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.25);
        }
        .cv-app-switcher {
            display: flex;
            gap: 6px;
            overflow-x: auto;
            padding: 6px 12px;
            background: #1e293b;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .cv-app-pill {
            color: #cbd5e1;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 999px;
            white-space: nowrap;
            border: 1px solid rgba(255,255,255,0.12);
            transition: all .15s;
        }
        .cv-app-pill:hover { color: #fff; background: rgba(255,255,255,0.1); }
        .cv-app-pill.active { background: #2563eb; color: #fff; border-color: #3b82f6; }

        /* Tablet 2-Pane Split Layout (>= 992px) */
        .cv-shell {
            max-width: 1440px;
            margin: 0 auto;
            padding: 14px;
        }
        @media (min-width: 992px) {
            body { padding-bottom: 16px; }
            .cv-split {
                display: grid;
                grid-template-columns: 440px 1fr;
                gap: 16px;
                align-items: start;
            }
            .cv-right-pane {
                position: sticky;
                top: 112px;
                min-height: calc(100vh - 135px);
            }
            .cv-bottom-nav { display: none !important; }
        }
        @media (max-width: 991.98px) {
            .cv-right-pane { display: none; }
            .cv-right-pane.mobile-open {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 1050;
                background: #f8fafc;
                overflow-y: auto;
                padding: 14px;
            }
        }
        .cv-stat-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 12px;
        }
        .cv-stat-card {
            background: #fff;
            border-radius: 12px;
            padding: 10px 8px;
            text-align: center;
            border: 1px solid #e2e8f0;
            cursor: pointer;
            transition: all .15s;
        }
        .cv-stat-card:hover, .cv-stat-card.active {
            border-color: #2563eb;
            background: #eff6ff;
        }
        .cv-stat-val { font-size: 18px; font-weight: 800; line-height: 1.1; }
        .cv-stat-lbl { font-size: 10.5px; color: #64748b; font-weight: 600; margin-top: 2px; }

        .cv-task-card {
            background: #fff;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 12px 14px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all .15s;
        }
        .cv-task-card:hover, .cv-task-card.selected {
            border-color: #2563eb;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.12);
            background: #f8fbff;
        }
        .cv-task-card.urgent { border-left: 4px solid #dc2626; }

        .cv-workspace-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        }
        .cv-bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #fff;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-around;
            padding: 6px 4px;
            z-index: 1030;
            box-shadow: 0 -4px 14px rgba(0,0,0,0.06);
        }
        .cv-bnav-btn {
            border: none;
            background: transparent;
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
            padding: 4px 10px;
            border-radius: 10px;
        }
        .cv-bnav-btn i { font-size: 18px; }
        .cv-bnav-btn.active { color: #2563eb; background: #eff6ff; }
    </style>
</head>
<body>

    <!-- Top Header -->
    <div class="cv-topbar">
        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:36px;height:36px;background:rgba(255,255,255,0.14);">
                    <i class="bi bi-fingerprint fs-5 text-info"></i>
                </div>
                <div>
                    <div class="fw-bold lh-1" style="font-size:15px;">E-Atria CareVerify</div>
                    <div class="text-white-50" style="font-size:11px;"><?= esc($hospital_name) ?> &middot; <?= esc($staff_name) ?></div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle" id="cvNetBadge" style="font-size:11px;">
                    <i class="bi bi-wifi me-1"></i>Connected
                </span>
                <span class="badge rounded-pill bg-secondary" id="cvRdBadge" style="font-size:11px;">
                    <i class="bi bi-usb-symbol me-1"></i>Checking RD...
                </span>
                <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" id="cvRefreshBtn" title="Refresh Queue">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
                <?php if (! empty($is_logged_in)): ?>
                <button type="button" class="btn btn-sm btn-outline-warning py-0 px-2" id="cvLogoutBtn" title="Switch Shift / Logout">
                    <i class="bi bi-box-arrow-right"></i>
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Unified Hospital Mobile App Switcher (Tablet & Phone) -->
    <div class="cv-app-switcher">
        <a href="<?= base_url('app/care-verify') ?>" class="cv-app-pill active"><i class="bi bi-fingerprint me-1"></i>CareVerify</a>
        <a href="<?= base_url('app/nursing') ?>" class="cv-app-pill"><i class="bi bi-heart-pulse me-1"></i>Nursing Care</a>
        <a href="<?= base_url('app/doctor') ?>" class="cv-app-pill"><i class="bi bi-person-badge me-1"></i>Doctor App</a>
        <a href="<?= base_url('app/medical-store') ?>" class="cv-app-pill"><i class="bi bi-capsule me-1"></i>Pharmacy</a>
        <a href="<?= base_url('App/index.html') ?>" class="cv-app-pill"><i class="bi bi-grid me-1"></i>All Apps Hub</a>
    </div>

    <div class="cv-shell">
        <?php if (empty($is_logged_in)): ?>
        <!-- Dedicated Mobile-Only Staff Login (Never redirects to Desktop HMS) -->
        <div class="mx-auto mt-3" style="max-width:420px;">
            <div class="cv-workspace-card">
                <div class="text-center mb-3">
                    <div class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mb-2" style="width:54px;height:54px;">
                        <i class="bi bi-shield-lock-fill fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-1">CareVerify Staff Sign In</h5>
                    <p class="small text-muted mb-0">Login with your HMS staff credentials to access bedside ABHA &amp; NHCX verification.</p>
                </div>
                <div id="cvLoginAlert" class="d-none mb-3"></div>
                <form id="cvMobileLoginForm">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Username or Email</label>
                        <input type="text" class="form-control" id="cvLoginIdentity" required autocomplete="username" placeholder="Enter HMS username or email">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Password</label>
                        <input type="password" class="form-control" id="cvLoginPassword" required autocomplete="current-password" placeholder="Enter password">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold py-2" id="cvLoginSubmitBtn">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Sign In to CareVerify
                    </button>
                </form>
                <div class="text-center mt-3">
                    <a href="<?= base_url('App/index.html') ?>" class="small text-decoration-none text-muted">
                        <i class="bi bi-arrow-left me-1"></i>Back to All Mobile Apps Hub
                    </a>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="cv-split">
            <!-- LEFT PANE: Queue / Ward Directory / Queries -->
            <div>
                <!-- Summary Counters -->
                <div class="cv-stat-grid">
                    <div class="cv-stat-card active" data-cv-tab="queue">
                        <div class="cv-stat-val text-primary" id="cvCountOpen">0</div>
                        <div class="cv-stat-lbl">Pending Queue</div>
                    </div>
                    <div class="cv-stat-card" data-cv-tab="patients">
                        <div class="cv-stat-val text-info" id="cvCountPatients">-</div>
                        <div class="cv-stat-lbl">Ward / IPD</div>
                    </div>
                    <div class="cv-stat-card" data-cv-tab="queries">
                        <div class="cv-stat-val text-warning" id="cvCountQueries">0</div>
                        <div class="cv-stat-lbl">NHCX Queries</div>
                    </div>
                    <div class="cv-stat-card" data-cv-tab="completed">
                        <div class="cv-stat-val text-success" id="cvCountDone">0</div>
                        <div class="cv-stat-lbl">Done Today</div>
                    </div>
                </div>

                <!-- Search & Quick Filter -->
                <div class="input-group input-group-sm mb-3 shadow-sm">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" class="form-control border-start-0" id="cvSearchInput" placeholder="Search patient name, UHID, bed, ward, ABHA or NHCX case...">
                    <button class="btn btn-primary" type="button" id="cvSearchBtn">Search</button>
                </div>

                <!-- Dynamic List Container -->
                <div id="cvListContainer">
                    <div class="text-center py-5 text-muted small">
                        <div class="spinner-border spinner-border-sm text-primary mb-2"></div>
                        <div>Loading bedside tasks...</div>
                    </div>
                </div>
            </div>

            <!-- RIGHT PANE: Bedside Action Workspace (Sticky on Tablet, Full-Screen Modal on Phone) -->
            <div class="cv-right-pane" id="cvRightPane">
                <div class="cv-workspace-card" id="cvWorkspaceBody">
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-fingerprint display-4 text-primary opacity-25"></i>
                        <h6 class="fw-bold text-dark mt-3">Select a Bedside Task or Patient</h6>
                        <p class="small mb-0">Choose any pending KYC task, NHCX query, or ward patient on the left to run Fingerprint / Iris / Face verification, capture a Geo-Tagged Bedside Photo, or reply to an NHCX clinical query.</p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Mobile Bottom Navigation -->
    <div class="cv-bottom-nav">
        <button class="cv-bnav-btn active" data-cv-tab="queue"><i class="bi bi-list-check"></i><span>Queue</span></button>
        <button class="cv-bnav-btn" data-cv-tab="patients"><i class="bi bi-hospital"></i><span>Wards</span></button>
        <button class="cv-bnav-btn" data-cv-tab="queries"><i class="bi bi-chat-left-text"></i><span>Queries</span></button>
        <button class="cv-bnav-btn" data-cv-tab="completed"><i class="bi bi-check2-circle"></i><span>Done</span></button>
    </div>

    <!-- Shared UIDAI RD Service Discovery Helper (PC fallback) -->
    <?= view('partials/abdm_rd_service_js') ?>

    <script>
    (function () {
        const BASE_URL = <?= json_encode(rtrim(base_url(), '/')) ?>;
        const HOSPITAL_NAME = <?= json_encode($hospital_name) ?>;
        const CSRF_NAME = document.querySelector('meta[name="csrf-token-name"]')?.content || '';
        let csrfValue = document.querySelector('meta[name="csrf-token-value"]')?.content || '';

        let activeTab = 'queue';
        let tasksCache = [];
        let patientsCache = [];
        let selectedItem = null;
        let activeStream = null;
        let capturedPhotoDataUrl = '';
        let currentGeo = { lat: '', lng: '' };
        let gatewayConfig = { rd_service_env: 'P', f_type: '2', wadh: 'RZ+k4w9ySTzOibQdDHPzCFqrKScZ74b3EibKYy1WyGw=' };

        function escHtml(s) {
            return String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
        }

        function apiHeaders() {
            const h = { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
            if (csrfValue) h['X-CSRF-TOKEN'] = csrfValue;
            return h;
        }

        async function apiJson(path, opts = {}) {
            const res = await fetch(BASE_URL + path, Object.assign({ credentials: 'same-origin' }, opts));
            const newCsrf = res.headers.get('X-CSRF-TOKEN');
            if (newCsrf) csrfValue = newCsrf;
            const data = await res.json().catch(() => ({}));
            if (!res.ok && !data.message && !data.error) {
                throw new Error('Server error (HTTP ' + res.status + ')');
            }
            return data;
        }

        // Detect Network Mode (LAN IP vs HTTPS Cloud) & Native Android APK Bridge
        function updateEnvironmentBadges() {
            const host = window.location.hostname || '';
            const isLan = /^(192\.168\.|10\.|172\.(1[6-9]|2\d|3[01])\.|127\.|localhost$)/.test(host);
            const netEl = document.getElementById('cvNetBadge');
            if (netEl) {
                netEl.className = isLan
                    ? 'badge rounded-pill bg-success text-white'
                    : 'badge rounded-pill bg-info text-dark';
                netEl.innerHTML = isLan
                    ? '<i class="bi bi-hdd-network me-1"></i>Hospital LAN'
                    : '<i class="bi bi-cloud-check me-1"></i>Live Cloud';
            }

            const rdEl = document.getElementById('cvRdBadge');
            if (window.EAtriaNative) {
                rdEl.className = 'badge rounded-pill bg-success text-white';
                rdEl.innerHTML = '<i class="bi bi-phone-vibrate me-1"></i>Android OTG Ready';
            } else if (window.AbdmRdService) {
                window.AbdmRdService.discover().then(info => {
                    rdEl.className = 'badge rounded-pill bg-success text-white';
                    rdEl.innerHTML = '<i class="bi bi-usb-symbol me-1"></i>RD READY (:' + info.port + ')';
                }).catch(() => {
                    rdEl.className = 'badge rounded-pill bg-warning text-dark';
                    rdEl.innerHTML = '<i class="bi bi-usb-symbol me-1"></i>RD Standby';
                });
            }
        }

        async function loadGatewayStatus() {
            try {
                const st = await apiJson('/abdm/m1/gateway-status');
                if (st && st.rd_service_env) {
                    gatewayConfig.rd_service_env = st.rd_service_env;
                    if (st.biometric_config) {
                        if (st.biometric_config.f_type) gatewayConfig.f_type = String(st.biometric_config.f_type);
                        if (st.biometric_config.wadh_ekyc_fp) gatewayConfig.wadh = String(st.biometric_config.wadh_ekyc_fp);
                    }
                }
            } catch (e) {}
        }

        // Unified Biometric Capture: Works on Phase 2 Android APK (Intent Bridge) AND Desktop PC (AbdmRdService)
        async function captureBiometricUnified(modality, wadhOverride) {
            const wadh = wadhOverride || gatewayConfig.wadh || 'RZ+k4w9ySTzOibQdDHPzCFqrKScZ74b3EibKYy1WyGw=';
            const env = gatewayConfig.rd_service_env || 'P';
            const fType = gatewayConfig.f_type || '2';

            let pidOpts = '';
            if (modality === 'iris') {
                pidOpts = `<PidOptions ver="1.0"><Opts env="${env}" fCount="0" fType="0" iCount="1" iType="0" pCount="0" pType="0" format="0" pidVer="2.0" timeout="20000" posh="UNKNOWN" wadh="${wadh}" /></PidOptions>`;
            } else {
                pidOpts = `<PidOptions ver="1.0"><Opts env="${env}" fCount="1" fType="${fType}" iCount="0" iType="0" pCount="0" pType="0" format="0" pidVer="2.0" timeout="20000" posh="UNKNOWN" wadh="${wadh}" /></PidOptions>`;
            }

            // 1. Android APK Native Intent Bridge (Mantra MFS110 L1 OTG / MIS100V2 L1 OTG / AadhaarFaceRD)
            if (window.EAtriaNative) {
                return new Promise((resolve, reject) => {
                    window.__cvNativeBioResolve = resolve;
                    window.__cvNativeBioReject = reject;
                    try {
                        if (modality === 'iris' && typeof window.EAtriaNative.captureIris === 'function') {
                            window.EAtriaNative.captureIris(pidOpts);
                        } else if (modality === 'face' && typeof window.EAtriaNative.captureFace === 'function') {
                            window.EAtriaNative.captureFace(pidOpts);
                        } else if (typeof window.EAtriaNative.captureFingerprint === 'function') {
                            window.EAtriaNative.captureFingerprint(pidOpts);
                        } else {
                            reject(new Error('Android native biometric method not available in this APK version.'));
                        }
                    } catch (err) {
                        reject(err);
                    }
                });
            }

            // 2. Desktop / Localhost RD Service fallback
            if (window.AbdmRdService) {
                const cap = await window.AbdmRdService.capture({
                    pidOptionsXml: pidOpts,
                    timeoutMs: 25000,
                });
                return { pidXml: cap.pidXml, qScore: cap.qScore || '' };
            }

            throw new Error('No biometric RD service detected. Connect Mantra MFS110 L1 via USB or open inside E-Atria Android APK.');
        }

        // Global callback invoked by Android Kotlin WebView after Intent returns
        window.onEAtriaNativeBiometricResult = function (pidXml, errMsg) {
            if (errMsg && window.__cvNativeBioReject) {
                window.__cvNativeBioReject(new Error(errMsg));
            } else if (window.__cvNativeBioResolve) {
                window.__cvNativeBioResolve({ pidXml: pidXml, qScore: '' });
            }
            window.__cvNativeBioResolve = null;
            window.__cvNativeBioReject = null;
        };

        async function loadData() {
            const q = document.getElementById('cvSearchInput').value.trim();
            const listEl = document.getElementById('cvListContainer');
            listEl.innerHTML = '<div class="text-center py-4 text-muted small"><div class="spinner-border spinner-border-sm text-primary me-1"></div>Loading...</div>';

            try {
                if (activeTab === 'patients') {
                    const mode = q.length >= 2 ? 'search' : 'ipd';
                    const res = await apiJson('/api/v1/care-verify/patients?mode=' + encodeURIComponent(mode) + '&q=' + encodeURIComponent(q));
                    patientsCache = res.patients || [];
                    document.getElementById('cvCountPatients').textContent = patientsCache.length;
                    renderPatientsList();
                    return;
                }

                let statusParam = activeTab === 'completed' ? 'completed' : 'open';
                const res = await apiJson('/api/v1/care-verify/tasks?status=' + statusParam + '&q=' + encodeURIComponent(q));
                let rows = res.tasks || [];
                if (activeTab === 'queries') {
                    rows = rows.filter(t => t.task_type === 'nhcx_query_reply');
                }
                tasksCache = rows;

                if (res.counts) {
                    document.getElementById('cvCountOpen').textContent = res.counts.open_total || 0;
                    document.getElementById('cvCountQueries').textContent = res.counts.query_open || 0;
                    document.getElementById('cvCountDone').textContent = res.counts.completed_today || 0;
                }
                renderTasksList();
            } catch (err) {
                listEl.innerHTML = '<div class="alert alert-danger small">' + escHtml(err.message) + '</div>';
            }
        }

        function taskTypeBadge(type) {
            const map = {
                abha_verify:        ['bg-primary-subtle text-primary', 'ABHA KYC'],
                nhcx_preauth_kyc:   ['bg-info-subtle text-info-emphasis', 'PMJAY Pre-Auth'],
                nhcx_discharge_kyc: ['bg-warning-subtle text-warning-emphasis', 'PMJAY Discharge'],
                bedside_photo:      ['bg-secondary-subtle text-dark', 'Bedside Photo'],
                nhcx_query_reply:   ['bg-danger-subtle text-danger', 'NHCX Query'],
            };
            const [cls, lbl] = map[type] || ['bg-light text-dark', type];
            return `<span class="badge ${cls} border">${lbl}</span>`;
        }

        function renderTasksList() {
            const listEl = document.getElementById('cvListContainer');
            if (!tasksCache.length) {
                listEl.innerHTML = `
                    <div class="text-center py-5 bg-white rounded-4 border text-muted small">
                        <i class="bi bi-check-circle fs-2 text-success opacity-50 d-block mb-2"></i>
                        No tasks in this queue right now.<br>
                        Switch to <strong>Ward / IPD</strong> tab to verify any admitted patient directly.
                    </div>`;
                return;
            }

            listEl.innerHTML = tasksCache.map(t => `
                <div class="cv-task-card ${t.priority === 'urgent' ? 'urgent' : ''} ${selectedItem && selectedItem.kind === 'task' && selectedItem.data.id == t.id ? 'selected' : ''}" data-task-id="${t.id}">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="fw-bold text-dark">${escHtml(t.patient_name || 'Patient')}</div>
                        ${taskTypeBadge(t.task_type)}
                    </div>
                    <div class="small text-muted mb-1">
                        ${t.ward_name ? `<span class="badge bg-light text-dark border me-1"><i class="bi bi-hospital me-1"></i>${escHtml(t.ward_name)} ${t.bed_number ? '· Bed ' + escHtml(t.bed_number) : ''}</span>` : ''}
                        ${t.uhid ? `<span class="me-2">UHID: <strong>${escHtml(t.uhid)}</strong></span>` : ''}
                        ${t.nhcx_case_id ? `<span>Case: <strong>#${escHtml(t.nhcx_case_id)}</strong></span>` : ''}
                    </div>
                    <div class="small text-dark">${escHtml(t.title)}</div>
                    ${t.instructions ? `<div class="small text-muted mt-1 text-truncate">${escHtml(t.instructions)}</div>` : ''}
                    <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top" style="font-size:11px;">
                        <span class="text-muted">By ${escHtml(t.created_by_name || 'Desk')} &middot; ${escHtml((t.created_at || '').slice(0, 16))}</span>
                        ${t.status === 'completed'
                            ? `<span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Done (${escHtml(t.verification_method || 'ok')})</span>`
                            : `<span class="text-primary fw-semibold">Open <i class="bi bi-arrow-right"></i></span>`}
                    </div>
                </div>
            `).join('');

            listEl.querySelectorAll('[data-task-id]').forEach(el => {
                el.addEventListener('click', () => {
                    const id = el.getAttribute('data-task-id');
                    const task = tasksCache.find(x => String(x.id) === String(id));
                    if (task) openWorkspace({ kind: 'task', data: task });
                });
            });
        }

        function renderPatientsList() {
            const listEl = document.getElementById('cvListContainer');
            if (!patientsCache.length) {
                listEl.innerHTML = '<div class="text-center py-5 bg-white rounded-4 border text-muted small">No admitted patients matched your search.</div>';
                return;
            }

            listEl.innerHTML = patientsCache.map(p => `
                <div class="cv-task-card ${selectedItem && selectedItem.kind === 'patient' && selectedItem.data.patient_id == p.patient_id ? 'selected' : ''}" data-patient-id="${p.patient_id}">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="fw-bold text-dark">${escHtml(p.patient_name)}</div>
                        ${Number(p.abha_verified) === 1
                            ? '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-patch-check-fill me-1"></i>ABHA Verified</span>'
                            : '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">ABHA Pending</span>'}
                    </div>
                    <div class="small text-muted">
                        ${p.ward_name ? `<span class="badge bg-light text-dark border me-1">${escHtml(p.ward_name)} ${p.bed_number ? '· Bed ' + escHtml(p.bed_number) : ''}</span>` : ''}
                        <span>UHID: <strong>${escHtml(p.uhid)}</strong></span>
                        ${p.mobile ? ` &middot; ${escHtml(p.mobile)}` : ''}
                    </div>
                    <div class="small text-muted mt-1">
                        ABHA: <strong>${escHtml(p.abha_number || 'Not linked')}</strong>
                        ${p.abha_address ? ` (${escHtml(p.abha_address)})` : ''}
                    </div>
                </div>
            `).join('');

            listEl.querySelectorAll('[data-patient-id]').forEach(el => {
                el.addEventListener('click', () => {
                    const pid = el.getAttribute('data-patient-id');
                    const p = patientsCache.find(x => String(x.patient_id) === String(pid));
                    if (p) openWorkspace({ kind: 'patient', data: p });
                });
            });
        }

        function stopCamera() {
            if (activeStream) {
                activeStream.getTracks().forEach(t => t.stop());
                activeStream = null;
            }
        }

        function closeMobilePane() {
            stopCamera();
            document.getElementById('cvRightPane').classList.remove('mobile-open');
        }

        function openWorkspace(item) {
            stopCamera();
            capturedPhotoDataUrl = '';
            selectedItem = item;
            const d = item.data;
            const isTask = item.kind === 'task';
            const taskId = isTask ? d.id : 0;
            const taskType = isTask ? d.task_type : 'abha_verify';
            const nhcxCaseId = isTask ? (d.nhcx_case_id || '') : '';
            const stage = isTask ? (d.stage || (taskType === 'nhcx_discharge_kyc' ? 'discharge' : 'preauth')) : 'preauth';
            const abhaNum = d.abha_number || '';
            const patientName = d.patient_name || 'Patient';
            const uhid = d.uhid || '';
            const wardBed = [d.ward_name, d.bed_number ? ('Bed ' + d.bed_number) : ''].filter(Boolean).join(' · ');

            const pane = document.getElementById('cvRightPane');
            pane.classList.add('mobile-open');

            const body = document.getElementById('cvWorkspaceBody');
            body.innerHTML = `
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3 pb-2 border-bottom">
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none mb-2" id="cvMobileBackBtn">
                            <i class="bi bi-arrow-left me-1"></i>Back to List
                        </button>
                        <h5 class="fw-bold mb-1">${escHtml(patientName)}</h5>
                        <div class="small text-muted">
                            ${uhid ? `UHID: <strong>${escHtml(uhid)}</strong>` : ''}
                            ${wardBed ? ` &middot; <span class="text-primary fw-semibold">${escHtml(wardBed)}</span>` : ''}
                            ${nhcxCaseId ? ` &middot; NHCX Case <strong>#${escHtml(nhcxCaseId)}</strong>` : ''}
                        </div>
                    </div>
                    <div>${isTask ? taskTypeBadge(taskType) : '<span class="badge bg-primary-subtle text-primary">Direct Bedside</span>'}</div>
                </div>

                ${isTask && d.instructions ? `
                    <div class="alert alert-warning py-2 px-3 small mb-3">
                        <div class="fw-bold mb-1"><i class="bi bi-info-circle me-1"></i>Desk / Payer Instructions</div>
                        <div>${escHtml(d.instructions)}</div>
                    </div>` : ''}

                <div id="cvActionAlert" class="d-none mb-3"></div>

                <!-- Action Mode Tabs inside Workspace -->
                <ul class="nav nav-pills nav-fill gap-1 mb-3 small bg-light p-1 rounded-3" id="cvWsTabs">
                    <li class="nav-item">
                        <button class="nav-link py-1 ${taskType === 'abha_verify' ? 'active' : ''}" data-ws-pane="abha"><i class="bi bi-fingerprint me-1"></i>ABHA KYC</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-1 ${(taskType === 'nhcx_preauth_kyc' || taskType === 'nhcx_discharge_kyc') ? 'active' : ''}" data-ws-pane="nhcx"><i class="bi bi-shield-check me-1"></i>PMJAY / NHCX</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-1 ${taskType === 'bedside_photo' ? 'active' : ''}" data-ws-pane="photo"><i class="bi bi-camera me-1"></i>Geo-Photo</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-1 ${taskType === 'nhcx_query_reply' ? 'active' : ''}" data-ws-pane="query"><i class="bi bi-chat-dots me-1"></i>Query Reply</button>
                    </li>
                </ul>

                <!-- PANE 1: ABHA Biometric Verify -->
                <div class="cv-ws-section ${taskType === 'abha_verify' ? '' : 'd-none'}" data-ws-section="abha">
                    <label class="form-label small fw-bold">14-Digit ABHA Number</label>
                    <input type="text" class="form-control mb-3" id="cvAbhaInput" value="${escHtml(abhaNum)}" placeholder="XX-XXXX-XXXX-XXXX">
                    <div class="d-grid gap-2 d-sm-flex">
                        <button type="button" class="btn btn-primary flex-fill" id="cvBtnAbhaFp"><i class="bi bi-fingerprint me-1"></i>Fingerprint (MFS110)</button>
                        <button type="button" class="btn btn-outline-primary flex-fill" id="cvBtnAbhaIris"><i class="bi bi-eye me-1"></i>Iris (MIS100V2)</button>
                    </div>
                    <div id="cvAbhaProfileBox" class="mt-3"></div>
                </div>

                <!-- PANE 2: PMJAY / NHCX Biometric Verify -->
                <div class="cv-ws-section ${(taskType === 'nhcx_preauth_kyc' || taskType === 'nhcx_discharge_kyc') ? '' : 'd-none'}" data-ws-section="nhcx">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">NHCX Case ID</label>
                            <input type="text" class="form-control form-control-sm" id="cvNhcxCaseInput" value="${escHtml(nhcxCaseId)}" placeholder="e.g. 661">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Stage</label>
                            <select class="form-select form-select-sm" id="cvNhcxStageInput">
                                <option value="preauth" ${stage === 'preauth' ? 'selected' : ''}>Pre-Authorization</option>
                                <option value="discharge" ${stage === 'discharge' ? 'selected' : ''}>Discharge / Claim</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-grid gap-2 d-sm-flex">
                        <button type="button" class="btn btn-primary flex-fill" id="cvBtnNhcxFp"><i class="bi bi-fingerprint me-1"></i>Authenticate Fingerprint</button>
                        <button type="button" class="btn btn-outline-primary flex-fill" id="cvBtnNhcxIris"><i class="bi bi-eye me-1"></i>Authenticate Iris</button>
                    </div>
                    <div class="small text-muted mt-2">
                        Once verified, the 30-min PMJAY user token is saved automatically and the Desktop NHCX Wizard flips to <strong>Verified</strong>.
                    </div>
                </div>

                <!-- PANE 3: Geo-Tagged Bedside Photo -->
                <div class="cv-ws-section ${taskType === 'bedside_photo' ? '' : 'd-none'}" data-ws-section="photo">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold">Live Camera with Hospital + GPS Watermark</span>
                        <span class="badge bg-light text-dark border" id="cvGeoBadge"><i class="bi bi-geo-alt me-1"></i>Locating GPS...</span>
                    </div>
                    <div class="bg-dark rounded-3 overflow-hidden text-center mb-2 position-relative" style="min-height:220px;">
                        <video id="cvCamVideo" autoplay playsinline class="w-100 d-none" style="max-height:320px;object-fit:cover;"></video>
                        <canvas id="cvCamCanvas" class="w-100 d-none" style="max-height:320px;object-fit:contain;"></canvas>
                        <div id="cvCamPlaceholder" class="text-white-50 py-5 small">
                            <i class="bi bi-camera-video fs-1 d-block mb-2"></i>
                            Tap <strong>Start Camera</strong> to capture a geo-tagged bedside photo
                        </div>
                    </div>
                    <input type="text" class="form-control form-control-sm mb-2" id="cvPhotoCaption" placeholder="Caption (e.g. Pre-Auth Bedside Photo / Signed Consent 100024)" value="Bedside Geo-Tagged Photo">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm" id="cvBtnStartCam"><i class="bi bi-camera me-1"></i>Start Camera</button>
                        <button type="button" class="btn btn-primary btn-sm d-none" id="cvBtnSnapPhoto"><i class="bi bi-record-circle me-1"></i>Capture Photo</button>
                        <button type="button" class="btn btn-success btn-sm d-none" id="cvBtnUploadPhoto"><i class="bi bi-cloud-upload me-1"></i>Save &amp; Upload</button>
                    </div>
                </div>

                <!-- PANE 4: NHCX Doctor / Nurse Query Reply -->
                <div class="cv-ws-section ${taskType === 'nhcx_query_reply' ? '' : 'd-none'}" data-ws-section="query">
                    <label class="form-label small fw-bold">Clinical Justification / Query Reply</label>
                    <textarea class="form-control mb-2" id="cvQueryReplyText" rows="5" placeholder="Enter clinical justification, diagnosis notes, or response for TPA / NHCX payer...">${escHtml(d.reply_text || '')}</textarea>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-success" id="cvBtnSubmitReply"><i class="bi bi-send-check me-1"></i>Submit Query Reply</button>
                    </div>
                </div>

                ${d.attachment_path ? `
                    <div class="mt-3 pt-3 border-top">
                        <div class="small fw-bold mb-1">Attached Bedside Photo</div>
                        <a href="${BASE_URL}/${escHtml(d.attachment_path)}" target="_blank">
                            <img src="${BASE_URL}/${escHtml(d.attachment_path)}" class="img-thumbnail" style="max-height:160px;">
                        </a>
                    </div>` : ''}
            `;

            // Wire Back button (mobile)
            const backBtn = document.getElementById('cvMobileBackBtn');
            if (backBtn) backBtn.addEventListener('click', closeMobilePane);

            // Wire Workspace sub-tabs
            body.querySelectorAll('[data-ws-pane]').forEach(btn => {
                btn.addEventListener('click', () => {
                    stopCamera();
                    const target = btn.getAttribute('data-ws-pane');
                    body.querySelectorAll('[data-ws-pane]').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    body.querySelectorAll('[data-ws-section]').forEach(s => {
                        s.classList.toggle('d-none', s.getAttribute('data-ws-section') !== target);
                    });
                });
            });

            // Grab GPS silently for watermark
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(pos => {
                    currentGeo.lat = pos.coords.latitude.toFixed(6);
                    currentGeo.lng = pos.coords.longitude.toFixed(6);
                    const gEl = document.getElementById('cvGeoBadge');
                    if (gEl) gEl.innerHTML = `<i class="bi bi-geo-alt-fill text-success me-1"></i>${currentGeo.lat}, ${currentGeo.lng}`;
                }, () => {
                    const gEl = document.getElementById('cvGeoBadge');
                    if (gEl) gEl.innerHTML = '<i class="bi bi-geo-alt text-muted me-1"></i>GPS unavailable';
                }, { enableHighAccuracy: true, timeout: 6000 });
            }

            function showWsAlert(msg, type = 'info') {
                const el = document.getElementById('cvActionAlert');
                el.className = 'alert alert-' + type + ' py-2 px-3 small mb-3';
                el.innerHTML = msg;
            }

            // ABHA Fingerprint / Iris
            async function runAbhaBio(modality) {
                const abha = document.getElementById('cvAbhaInput').value.trim();
                if (!abha) return showWsAlert('Please enter the 14-digit ABHA Number first.', 'warning');
                showWsAlert('<span class="spinner-border spinner-border-sm me-1"></span>Place patient ' + modality + ' on Mantra L1 scanner...', 'info');
                try {
                    const cap = await captureBiometricUnified(modality);
                    showWsAlert('<span class="spinner-border spinner-border-sm me-1"></span>Verifying with ABDM Bridge...', 'info');
                    const res = await apiJson('/abdm/m1/biometric-verify', {
                        method: 'POST',
                        headers: apiHeaders(),
                        body: JSON.stringify({
                            abha_number: abha,
                            auth_mode: modality === 'iris' ? 'IRIS' : 'FINGERPRINT',
                            pid_xml: cap.pidXml,
                            device_info: window.EAtriaNative ? 'Android OTG L1' : 'Mantra MFS110 L1',
                            patient_id: d.patient_id || 0,
                        }),
                    });
                    if (res.ok == 1 && res.verified) {
                        const prof = res.abha_profile || res.ABHAProfile || {};
                        showWsAlert('<i class="bi bi-check-circle-fill me-1"></i><strong>ABHA Verified!</strong> Patient profile updated in HMIS.', 'success');
                        document.getElementById('cvAbhaProfileBox').innerHTML = `
                            <div class="border rounded-3 p-2 bg-success-subtle small">
                                <div class="fw-bold">${escHtml(prof.name || patientName)}</div>
                                <div>ABHA: ${escHtml(prof.abha_number || prof.ABHANumber || abha)} &middot; ${escHtml(prof.abha_address || prof.preferredAbhaAddress || '')}</div>
                                <div>${escHtml(prof.gender || '')} ${prof.dob ? '· DOB ' + escHtml(prof.dob) : ''} ${prof.mobile ? '· ' + escHtml(prof.mobile) : ''}</div>
                            </div>`;
                        if (taskId > 0) {
                            await apiJson('/api/v1/care-verify/tasks/' + taskId + '/complete', {
                                method: 'POST', headers: apiHeaders(),
                                body: JSON.stringify({ verification_method: modality }),
                            });
                            loadData();
                        }
                    } else {
                        showWsAlert(escHtml(res.message || res.error || 'ABHA biometric verification failed.'), 'danger');
                    }
                } catch (err) {
                    showWsAlert(escHtml(err.message), 'danger');
                }
            }

            document.getElementById('cvBtnAbhaFp').addEventListener('click', () => runAbhaBio('fingerprint'));
            document.getElementById('cvBtnAbhaIris').addEventListener('click', () => runAbhaBio('iris'));

            // NHCX PMJAY Preauth / Discharge Biometric Verify
            async function runNhcxBio(modality) {
                const cId = document.getElementById('cvNhcxCaseInput').value.trim();
                const stg = document.getElementById('cvNhcxStageInput').value;
                const abha = document.getElementById('cvAbhaInput').value.trim();
                if (!cId) return showWsAlert('Enter NHCX Case ID first.', 'warning');

                showWsAlert('<span class="spinner-border spinner-border-sm me-1"></span>Initializing NHCX ' + stg + ' biometric session...', 'info');
                try {
                    const initRes = await apiJson('/nhcx/api/case/' + encodeURIComponent(cId) + '/biometric/init', {
                        method: 'POST', headers: apiHeaders(),
                        body: JSON.stringify({ stage: stg, method: modality, abha_number: abha }),
                    });
                    const attemptId = initRes.attempt_id || initRes.data?.attempt_id || '';
                    const wadh = initRes.wadh || initRes.data?.wadh || gatewayConfig.wadh;

                    showWsAlert('<span class="spinner-border spinner-border-sm me-1"></span>Place patient ' + modality + ' on Mantra L1 scanner...', 'info');
                    const cap = await captureBiometricUnified(modality, wadh);

                    showWsAlert('<span class="spinner-border spinner-border-sm me-1"></span>Verifying PMJAY biometric token...', 'info');
                    const verRes = await apiJson('/nhcx/api/case/' + encodeURIComponent(cId) + '/biometric/verify', {
                        method: 'POST', headers: apiHeaders(),
                        body: JSON.stringify({
                            stage: stg,
                            method: modality,
                            attempt_id: attemptId,
                            pid_block: cap.pidXml,
                            abha_number: abha,
                        }),
                    });

                    if (verRes.ok == 1 || verRes.verified || verRes.status === 'success') {
                        showWsAlert('<i class="bi bi-shield-fill-check me-1"></i><strong>PMJAY Beneficiary Verified!</strong> User token is now LIVE on Desktop NHCX Wizard.', 'success');
                        if (taskId > 0) {
                            await apiJson('/api/v1/care-verify/tasks/' + taskId + '/complete', {
                                method: 'POST', headers: apiHeaders(),
                                body: JSON.stringify({ verification_method: 'nhcx_' + modality }),
                            });
                            loadData();
                        }
                    } else {
                        showWsAlert(escHtml(verRes.message || verRes.error || 'NHCX biometric verification failed.'), 'danger');
                    }
                } catch (err) {
                    showWsAlert(escHtml(err.message), 'danger');
                }
            }

            document.getElementById('cvBtnNhcxFp').addEventListener('click', () => runNhcxBio('fingerprint'));
            document.getElementById('cvBtnNhcxIris').addEventListener('click', () => runNhcxBio('iris'));

            // Geo-Tagged Bedside Camera
            const videoEl = document.getElementById('cvCamVideo');
            const canvasEl = document.getElementById('cvCamCanvas');
            const phEl = document.getElementById('cvCamPlaceholder');
            const btnStart = document.getElementById('cvBtnStartCam');
            const btnSnap = document.getElementById('cvBtnSnapPhoto');
            const btnUpload = document.getElementById('cvBtnUploadPhoto');

            btnStart.addEventListener('click', async () => {
                // If running inside Phase 2 Android APK, use Native Geo-Camera (works on plain HTTP LAN!)
                if (window.EAtriaNative && typeof window.EAtriaNative.captureGeoPhoto === 'function') {
                    window.onEAtriaNativePhotoResult = function (dataUrl, lat, lng) {
                        capturedPhotoDataUrl = dataUrl;
                        if (lat) currentGeo.lat = lat;
                        if (lng) currentGeo.lng = lng;
                        const img = new Image();
                        img.onload = () => {
                            canvasEl.width = img.width;
                            canvasEl.height = img.height;
                            canvasEl.getContext('2d').drawImage(img, 0, 0);
                            phEl.classList.add('d-none');
                            canvasEl.classList.remove('d-none');
                            btnUpload.classList.remove('d-none');
                        };
                        img.src = dataUrl;
                    };
                    window.EAtriaNative.captureGeoPhoto(JSON.stringify({ hospital: HOSPITAL_NAME, uhid, patient: patientName, ward: wardBed }));
                    return;
                }

                try {
                    stopCamera();
                    activeStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment', width: 960, height: 720 }, audio: false });
                    videoEl.srcObject = activeStream;
                    phEl.classList.add('d-none');
                    canvasEl.classList.add('d-none');
                    videoEl.classList.remove('d-none');
                    btnSnap.classList.remove('d-none');
                    btnUpload.classList.add('d-none');
                } catch (err) {
                    showWsAlert('Camera unavailable in browser (' + escHtml(err.message) + '). On local HTTP LAN IPs, use the E-Atria Android APK.', 'warning');
                }
            });

            btnSnap.addEventListener('click', () => {
                const w = videoEl.videoWidth || 800;
                const h = videoEl.videoHeight || 600;
                canvasEl.width = w;
                canvasEl.height = h;
                const ctx = canvasEl.getContext('2d');
                ctx.drawImage(videoEl, 0, 0, w, h);

                // Burn tamper-evident Hospital + UHID + Date/Time + GPS watermark
                const barH = 54;
                ctx.fillStyle = 'rgba(15, 23, 42, 0.78)';
                ctx.fillRect(0, h - barH, w, barH);
                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 15px sans-serif';
                ctx.fillText(`${HOSPITAL_NAME}  |  ${patientName} (${uhid})  ${wardBed ? '| ' + wardBed : ''}`, 12, h - 30);
                ctx.font = '13px monospace';
                const gpsTxt = currentGeo.lat ? `GPS: ${currentGeo.lat}, ${currentGeo.lng}` : 'GPS: LAN Mode';
                ctx.fillText(`${new Date().toLocaleString()}   |   ${gpsTxt}`, 12, h - 10);

                capturedPhotoDataUrl = canvasEl.toDataURL('image/jpeg', 0.88);
                stopCamera();
                videoEl.classList.add('d-none');
                canvasEl.classList.remove('d-none');
                btnSnap.classList.add('d-none');
                btnUpload.classList.remove('d-none');
            });

            btnUpload.addEventListener('click', async () => {
                if (!capturedPhotoDataUrl) return;
                showWsAlert('<span class="spinner-border spinner-border-sm me-1"></span>Uploading geo-tagged bedside photo...', 'info');
                try {
                    const res = await apiJson('/api/v1/care-verify/photo/upload', {
                        method: 'POST', headers: apiHeaders(),
                        body: JSON.stringify({
                            photo_data: capturedPhotoDataUrl,
                            patient_id: d.patient_id || 0,
                            task_id: taskId,
                            geo_lat: currentGeo.lat,
                            geo_lng: currentGeo.lng,
                            caption: document.getElementById('cvPhotoCaption').value.trim(),
                        }),
                    });
                    if (res.status == 1) {
                        showWsAlert('<i class="bi bi-check-circle-fill me-1"></i>Bedside photo uploaded and linked!', 'success');
                        loadData();
                    } else {
                        showWsAlert(escHtml(res.message || 'Upload failed'), 'danger');
                    }
                } catch (err) {
                    showWsAlert(escHtml(err.message), 'danger');
                }
            });

            // NHCX Doctor / Nurse Query Reply
            document.getElementById('cvBtnSubmitReply').addEventListener('click', async () => {
                const replyTxt = document.getElementById('cvQueryReplyText').value.trim();
                if (!replyTxt) return showWsAlert('Please enter your clinical reply first.', 'warning');
                if (taskId <= 0) {
                    showWsAlert('Reply noted. Select an NHCX Query task from the queue to submit directly to TPA.', 'info');
                    return;
                }
                showWsAlert('<span class="spinner-border spinner-border-sm me-1"></span>Submitting reply to TPA / NHCX desk...', 'info');
                try {
                    const res = await apiJson('/api/v1/care-verify/tasks/' + taskId + '/complete', {
                        method: 'POST', headers: apiHeaders(),
                        body: JSON.stringify({ verification_method: 'query_reply', reply_text: replyTxt }),
                    });
                    if (res.status == 1) {
                        showWsAlert('<i class="bi bi-check-circle-fill me-1"></i>Query reply submitted! TPA desk can now send it to the payer.', 'success');
                        loadData();
                    } else {
                        showWsAlert(escHtml(res.message || 'Failed to submit reply'), 'danger');
                    }
                } catch (err) {
                    showWsAlert(escHtml(err.message), 'danger');
                }
            });
        }

        // Tab Switching (Top Stat Cards + Mobile Bottom Nav)
        document.querySelectorAll('[data-cv-tab]').forEach(el => {
            el.addEventListener('click', () => {
                activeTab = el.getAttribute('data-cv-tab');
                document.querySelectorAll('[data-cv-tab]').forEach(x => {
                    x.classList.toggle('active', x.getAttribute('data-cv-tab') === activeTab);
                });
                loadData();
            });
        });

        const IS_LOGGED_IN = <?= ! empty($is_logged_in) ? 'true' : 'false' ?>;

        if (!IS_LOGGED_IN) {
            const loginForm = document.getElementById('cvMobileLoginForm');
            if (loginForm) {
                loginForm.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const btn = document.getElementById('cvLoginSubmitBtn');
                    const alertEl = document.getElementById('cvLoginAlert');
                    btn.disabled = true;
                    alertEl.className = 'alert alert-info py-2 px-3 small';
                    alertEl.textContent = 'Signing in...';
                    try {
                        const res = await apiJson('/api/v1/care-verify/login', {
                            method: 'POST',
                            headers: apiHeaders(),
                            body: JSON.stringify({
                                identity: document.getElementById('cvLoginIdentity').value.trim(),
                                password: document.getElementById('cvLoginPassword').value,
                            }),
                        });
                        if (res && res.status == 1) {
                            window.location.reload();
                        } else {
                            alertEl.className = 'alert alert-danger py-2 px-3 small';
                            alertEl.textContent = (res && res.message) ? res.message : 'Invalid credentials.';
                        }
                    } catch (err) {
                        alertEl.className = 'alert alert-danger py-2 px-3 small';
                        alertEl.textContent = err.message || 'Login failed.';
                    } finally {
                        btn.disabled = false;
                    }
                });
            }
            updateEnvironmentBadges();
            return;
        }

        const logoutBtn = document.getElementById('cvLogoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', async () => {
                await apiJson('/api/v1/care-verify/logout', { method: 'POST', headers: apiHeaders() }).catch(() => {});
                window.location.reload();
            });
        }

        document.getElementById('cvRefreshBtn').addEventListener('click', loadData);
        document.getElementById('cvSearchBtn').addEventListener('click', loadData);
        document.getElementById('cvSearchInput').addEventListener('keydown', e => {
            if (e.key === 'Enter') loadData();
        });

        updateEnvironmentBadges();
        loadGatewayStatus();
        loadData();
    })();
    </script>
</body>
</html>
