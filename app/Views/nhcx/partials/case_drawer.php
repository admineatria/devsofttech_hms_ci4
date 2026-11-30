<?php
$caseApiBaseUrl = base_url('nhcx/api/case');
?>

<style>
    #nhcxCaseDrawerOffcanvas {
        width: 760px;
        max-width: 96vw;
    }
    .nhcx-drawer-section {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #ffffff;
        margin-bottom: 14px;
        overflow: hidden;
    }
    .nhcx-drawer-section-hdr {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 8px 12px;
        font-size: 12.5px;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .nhcx-drawer-section-body {
        padding: 10px 12px;
        font-size: 12.75px;
    }
    .nhcx-kv-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.02em;
        color: #64748b;
        font-weight: 600;
    }
    .nhcx-kv-val {
        font-size: 13px;
        color: #0f172a;
        font-weight: 500;
        word-break: break-word;
    }
    .nhcx-timeline {
        position: relative;
        padding-left: 24px;
    }
    .nhcx-timeline::before {
        content: '';
        position: absolute;
        left: 8px;
        top: 6px;
        bottom: 6px;
        width: 2px;
        background: #e2e8f0;
    }
    .nhcx-tl-item {
        position: relative;
        padding: 10px 12px;
        margin-bottom: 12px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #ffffff;
    }
    .nhcx-tl-item::before {
        content: '';
        position: absolute;
        left: -21px;
        top: 14px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #0d6efd;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 2px #bfdbfe;
    }
    .nhcx-tl-item.sev-success::before { background: #198754; box-shadow: 0 0 0 2px #bbf7d0; }
    .nhcx-tl-item.sev-warning::before { background: #f59e0b; box-shadow: 0 0 0 2px #fde68a; }
    .nhcx-tl-item.sev-danger::before  { background: #dc3545; box-shadow: 0 0 0 2px #fecaca; }
    .nhcx-tl-item.sev-info::before    { background: #0d6efd; box-shadow: 0 0 0 2px #bfdbfe; }
</style>

<div class="offcanvas offcanvas-end shadow" tabindex="-1" id="nhcxCaseDrawerOffcanvas" aria-labelledby="nhcxCaseDrawerTitle">
    <div class="offcanvas-header border-bottom bg-light py-2 px-3">
        <div class="me-2">
            <h6 class="offcanvas-title fw-bold text-primary mb-0" id="nhcxCaseDrawerTitle">
                <i class="bi bi-file-earmark-medical me-1"></i>Case Details
            </h6>
            <div class="small text-muted" id="nhcxCaseDrawerSubtitle">Loading case...</div>
        </div>
        <div class="d-flex align-items-center gap-2 ms-auto">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="nhcxDrawerBtnRefresh" title="Refresh drawer">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
    </div>

    <div class="offcanvas-body p-3 d-flex flex-column">
        <!-- Drawer Tabs -->
        <ul class="nav nav-tabs nav-tabs-sm mb-3" id="nhcxDrawerTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-semibold" id="nhcxDrawerTabBtnDetails"
                        data-drawer-tab="details" type="button" role="tab">
                    <i class="bi bi-card-checklist me-1"></i>Case Snapshot / Details
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="nhcxDrawerTabBtnHistory"
                        data-drawer-tab="history" type="button" role="tab">
                    <i class="bi bi-clock-history me-1"></i>History Timeline
                </button>
            </li>
        </ul>

        <!-- Details Pane -->
        <div id="nhcxDrawerPaneDetails" class="flex-grow-1">
            <div class="text-center text-muted py-5">
                <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                Loading case snapshot...
            </div>
        </div>

        <!-- History Pane -->
        <div id="nhcxDrawerPaneHistory" class="flex-grow-1 d-none">
            <div class="text-center text-muted py-5">
                <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                Loading history timeline...
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var CASE_API_BASE = '<?= esc($caseApiBaseUrl, 'js') ?>';

    var drawerState = {
        caseId: null,
        activeTab: 'details',
        loadedDetailsFor: null,
        loadedHistoryFor: null
    };

    function esc(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function fmtMoney(val) {
        if (val === null || val === undefined || val === '') return '—';
        var n = Number(val);
        if (isNaN(n)) return esc(val);
        return '₹' + n.toLocaleString('en-IN', { maximumFractionDigits: 2 });
    }

    function kvCol(label, value, colCls) {
        var display = (value !== null && value !== undefined && String(value).trim() !== '') ? esc(value) : '<span class="text-muted">—</span>';
        return '<div class="' + (colCls || 'col-6 col-md-4') + ' mb-2">' +
            '<div class="nhcx-kv-label">' + esc(label) + '</div>' +
            '<div class="nhcx-kv-val">' + display + '</div>' +
        '</div>';
    }

    function renderBadge(badge) {
        if (!badge || typeof badge !== 'object') return '';
        var label = badge.label ? String(badge.label) : '';
        if (!label) return '';
        var bg = badge.bg && /^[#a-zA-Z0-9(),.\s%-]+$/.test(badge.bg) ? badge.bg : '#e2e8f0';
        var fg = badge.fg && /^[#a-zA-Z0-9(),.\s%-]+$/.test(badge.fg) ? badge.fg : '#334155';
        return '<span class="badge rounded-pill" style="background-color:' + esc(bg) + ';color:' + esc(fg) + ';">' + esc(label) + '</span>';
    }

    function switchDrawerTab(tab, forceReload) {
        drawerState.activeTab = (tab === 'history') ? 'history' : 'details';

        var btnDetails = document.getElementById('nhcxDrawerTabBtnDetails');
        var btnHistory = document.getElementById('nhcxDrawerTabBtnHistory');
        var paneDetails = document.getElementById('nhcxDrawerPaneDetails');
        var paneHistory = document.getElementById('nhcxDrawerPaneHistory');

        var isDetails = drawerState.activeTab === 'details';
        if (btnDetails) btnDetails.classList.toggle('active', isDetails);
        if (btnHistory) btnHistory.classList.toggle('active', !isDetails);
        if (paneDetails) paneDetails.classList.toggle('d-none', !isDetails);
        if (paneHistory) paneHistory.classList.toggle('d-none', isDetails);

        if (!drawerState.caseId) return;

        if (isDetails) {
            if (forceReload || drawerState.loadedDetailsFor !== drawerState.caseId) {
                loadCaseSnapshot(drawerState.caseId);
            }
        } else {
            if (forceReload || drawerState.loadedHistoryFor !== drawerState.caseId) {
                loadCaseHistory(drawerState.caseId);
            }
        }
    }

    function renderSnapshot(snap) {
        var pane = document.getElementById('nhcxDrawerPaneDetails');
        var titleEl = document.getElementById('nhcxCaseDrawerTitle');
        var subEl = document.getElementById('nhcxCaseDrawerSubtitle');
        if (!pane) return;

        snap = snap || {};
        var c = snap.case || snap.claim || snap;
        var patient = snap.patient || c.patient || {};
        var policy = snap.policy || c.policy || {};
        var clinical = snap.clinical || c.clinical || {};
        var admission = snap.admission || c.admission || {};
        var kyc = snap.kyc || c.kyc || {};
        var procedures = snap.procedures || c.procedures || [];
        var documents = snap.documents || c.documents || [];
        var questionnaire = snap.questionnaire || c.questionnaire || null;

        var patientName = patient.beneficiary_name || patient.patient_name || patient.name || c.beneficiary_name || c.patient_name || ('Case #' + drawerState.caseId);
        var claimNo = c.claim_no || policy.claim_no || '';
        var scheme = c.scheme_code || c.scheme || policy.scheme_code || policy.scheme || '';

        if (titleEl) {
            titleEl.innerHTML = '<i class="bi bi-file-earmark-medical me-1"></i>' + esc(patientName);
        }
        if (subEl) {
            var subParts = [];
            if (scheme) subParts.push('<span class="badge bg-primary-subtle text-primary border border-primary-subtle">' + esc(scheme) + '</span>');
            if (claimNo) subParts.push('<code>' + esc(claimNo) + '</code>');
            if (c.status_badge) subParts.push(renderBadge(c.status_badge));
            if (subParts.length === 0) subParts.push('Case #' + esc(drawerState.caseId));
            subEl.innerHTML = subParts.join(' &middot; ');
        }

        // 1. Patient & KYC Section
        var kycVerified = Boolean(kyc.preauth_verified || kyc.verified || c.preauth_verified);
        var kycBadge = kycVerified
            ? '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-patch-check-fill me-1"></i>KYC Verified</span>'
            : '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="bi bi-exclamation-circle me-1"></i>KYC Pending</span>';

        var html = '';
        html += '<div class="nhcx-drawer-section">' +
            '<div class="nhcx-drawer-section-hdr">' +
                '<span><i class="bi bi-person-vcard me-1 text-primary"></i>Patient &amp; KYC Details</span>' +
                kycBadge +
            '</div>' +
            '<div class="nhcx-drawer-section-body">' +
                '<div class="row">' +
                    kvCol('Beneficiary / Patient Name', patientName, 'col-6 col-md-4') +
                    kvCol('UHID / Patient Code', patient.uhid || patient.p_code || c.uhid || c.p_code) +
                    kvCol('ABHA Number', patient.abha_number || patient.abha_id || c.abha_number) +
                    kvCol('Gender', patient.gender || patient.patient_gender || c.patient_gender) +
                    kvCol('DOB / Age', patient.dob || patient.patient_dob || patient.age || c.patient_dob) +
                    kvCol('Mobile', patient.mobile || patient.patient_mobile || c.patient_mobile) +
                    kvCol('Address', patient.address || patient.patient_address || c.patient_address, 'col-12') +
                '</div>' +
            '</div>' +
        '</div>';

        // 2. Policy, Admission & Financial Summary
        var admStateLabel = c.admission_state_label || admission.admission_state_label || admission.admission_type || c.admission_type || '';
        html += '<div class="nhcx-drawer-section">' +
            '<div class="nhcx-drawer-section-hdr">' +
                '<span><i class="bi bi-shield-check me-1 text-success"></i>Policy, Admission &amp; Financials</span>' +
                (c.payer_ref ? '<span class="small text-muted">Payer Ref: <code>' + esc(c.payer_ref) + '</code></span>' : '') +
            '</div>' +
            '<div class="nhcx-drawer-section-body">' +
                '<div class="row">' +
                    kvCol('Scheme', scheme) +
                    kvCol('Payer / Insurer', policy.payer_name || c.payer_name || c.tpa_name) +
                    kvCol('Policy / Member ID', policy.policy_no || policy.member_id || c.policy_no || c.member_id || c.pmjay_id) +
                    kvCol('Admission Status / Type', admStateLabel) +
                    kvCol('Admission Date', admission.admission_date || c.admission_date || c.expected_admission_date || c.admission_state_date) +
                    kvCol('Discharge Date', admission.discharge_date || c.discharge_date) +
                '</div>' +
                '<div class="row g-2 mt-1 pt-2 border-top">' +
                    '<div class="col-6 col-md-3"><div class="p-2 rounded bg-light border text-center">' +
                        '<div class="nhcx-kv-label">Claimed</div><div class="fw-bold text-dark">' + fmtMoney(c.claimed_amount !== undefined ? c.claimed_amount : c.amount) + '</div>' +
                    '</div></div>' +
                    '<div class="col-6 col-md-3"><div class="p-2 rounded bg-success-subtle border border-success-subtle text-center">' +
                        '<div class="nhcx-kv-label text-success">Approved</div><div class="fw-bold text-success">' + fmtMoney(c.approved_amount) + '</div>' +
                    '</div></div>' +
                    '<div class="col-6 col-md-3"><div class="p-2 rounded bg-info-subtle border border-info-subtle text-center">' +
                        '<div class="nhcx-kv-label text-info-emphasis">Paid</div><div class="fw-bold text-info-emphasis">' + fmtMoney(c.paid_amount) + '</div>' +
                    '</div></div>' +
                    '<div class="col-6 col-md-3"><div class="p-2 rounded bg-light border text-center">' +
                        '<div class="nhcx-kv-label">Balance</div><div class="fw-bold text-danger">' + fmtMoney(c.balance_amount) + '</div>' +
                    '</div></div>' +
                '</div>' +
            '</div>' +
        '</div>';

        // 3. Clinical Information
        var flags = [];
        if (clinical.flag_accident || c.flag_accident) flags.push('Accident / RTA');
        if (clinical.flag_substance || c.flag_substance) flags.push('Substance Abuse');
        if (clinical.flag_mlc || c.flag_mlc) flags.push('MLC');
        if (clinical.flag_maternity || c.flag_maternity) flags.push('Maternity');

        html += '<div class="nhcx-drawer-section">' +
            '<div class="nhcx-drawer-section-hdr">' +
                '<span><i class="bi bi-heart-pulse me-1 text-danger"></i>Clinical Information</span>' +
            '</div>' +
            '<div class="nhcx-drawer-section-body">' +
                '<div class="row">' +
                    kvCol('Treating Doctor', clinical.doctor_name || c.doctor_name) +
                    kvCol('Doctor HPR ID', clinical.doctor_hpr_id || c.doctor_hpr_id) +
                    kvCol('Reg. No / Qual.', [clinical.doctor_reg_no || c.doctor_reg_no, clinical.doctor_qual || c.doctor_qual].filter(Boolean).join(' · ')) +
                    kvCol('Chief Complaint', clinical.complaint || c.complaint, 'col-12 col-md-6') +
                    kvCol('Duration / Onset', [clinical.complaint_dur || c.complaint_dur, clinical.complaint_onset || c.complaint_onset].filter(Boolean).join(' · '), 'col-12 col-md-6') +
                    kvCol('Clinical Flags', flags.length ? flags.join(', ') : 'None', 'col-12') +
                '</div>' +
            '</div>' +
        '</div>';

        // 4. Procedures / Packages
        var procRowsHtml = '';
        var totalProcAmt = 0;
        if (Array.isArray(procedures) && procedures.length > 0) {
            procRowsHtml = procedures.map(function (p, i) {
                var amt = Number(p.amount || p.total_amount || 0);
                if (!isNaN(amt)) totalProcAmt += amt;
                return '<tr>' +
                    '<td class="text-muted">' + (i + 1) + '</td>' +
                    '<td><code>' + esc(p.ichi_code || p.code || '—') + '</code></td>' +
                    '<td class="fw-semibold">' + esc(p.procedure || p.name || p.package_name || '—') + '</td>' +
                    '<td class="small text-muted">' + esc(p.speciality || p.specialty || '—') + '</td>' +
                    '<td class="text-center">' + esc(p.days || p.qty || 1) + '</td>' +
                    '<td class="text-end fw-semibold">' + fmtMoney(amt) + '</td>' +
                '</tr>';
            }).join('');
            procRowsHtml += '<tr class="table-light fw-bold">' +
                '<td colspan="5" class="text-end">Total Procedures Amount</td>' +
                '<td class="text-end">' + fmtMoney(totalProcAmt) + '</td>' +
            '</tr>';
        } else {
            procRowsHtml = '<tr><td colspan="6" class="text-center text-muted py-3">No procedures or packages added yet.</td></tr>';
        }

        html += '<div class="nhcx-drawer-section">' +
            '<div class="nhcx-drawer-section-hdr">' +
                '<span><i class="bi bi-list-check me-1 text-primary"></i>Procedures &amp; Packages (' + (Array.isArray(procedures) ? procedures.length : 0) + ')</span>' +
            '</div>' +
            '<div class="table-responsive">' +
                '<table class="table table-sm table-bordered align-middle mb-0" style="font-size:12.25px;">' +
                    '<thead class="table-light"><tr>' +
                        '<th>#</th><th>Code</th><th>Procedure / Package</th><th>Speciality</th><th class="text-center">Days</th><th class="text-end">Amount</th>' +
                    '</tr></thead>' +
                    '<tbody>' + procRowsHtml + '</tbody>' +
                '</table>' +
            '</div>' +
        '</div>';

        // 5. Questionnaire summary (if present and non-empty)
        if (questionnaire && typeof questionnaire === 'object' && Object.keys(questionnaire).length > 0) {
            var qKeys = Object.keys(questionnaire).filter(function (k) {
                var v = questionnaire[k];
                return v !== null && v !== undefined && String(v).trim() !== '';
            });
            if (qKeys.length > 0) {
                html += '<div class="nhcx-drawer-section">' +
                    '<div class="nhcx-drawer-section-hdr">' +
                        '<span><i class="bi bi-clipboard2-pulse me-1 text-info"></i>Clinical Questionnaire</span>' +
                    '</div>' +
                    '<div class="nhcx-drawer-section-body"><div class="row">' +
                    qKeys.map(function (k) {
                        var val = questionnaire[k];
                        var displayVal = (typeof val === 'object') ? JSON.stringify(val) : String(val);
                        return kvCol(k.replace(/_/g, ' '), displayVal, 'col-6 col-md-4');
                    }).join('') +
                    '</div></div>' +
                '</div>';
            }
        }

        // 6. Uploaded Documents
        var docsHtml = '';
        if (Array.isArray(documents) && documents.length > 0) {
            docsHtml = '<ul class="list-group list-group-flush">' +
                documents.map(function (d) {
                    var title = d.doc_title || d.title || d.filename || d.file_name || 'Document';
                    var code = d.doc_code || d.type || '';
                    var stage = d.stage || '';
                    var dt = d.uploaded_at || d.created_at || '';
                    var url = d.url || d.download_url || d.file_url || '';
                    return '<li class="list-group-item px-3 py-2 d-flex justify-content-between align-items-center gap-2">' +
                        '<div>' +
                            '<div class="fw-semibold text-dark"><i class="bi bi-file-earmark-pdf text-danger me-1"></i>' + esc(title) + '</div>' +
                            '<div class="small text-muted">' +
                                (code ? '<code>' + esc(code) + '</code> ' : '') +
                                (stage ? '<span class="badge bg-light text-dark border">' + esc(stage) + '</span> ' : '') +
                                (dt ? '<span>' + esc(dt) + '</span>' : '') +
                            '</div>' +
                        '</div>' +
                        (url ? '<a href="' + esc(url) + '" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="bi bi-box-arrow-up-right"></i></a>' : '') +
                    '</li>';
                }).join('') +
            '</ul>';
        } else {
            docsHtml = '<div class="p-3 text-center text-muted small">No documents uploaded for this case yet.</div>';
        }

        html += '<div class="nhcx-drawer-section">' +
            '<div class="nhcx-drawer-section-hdr">' +
                '<span><i class="bi bi-paperclip me-1 text-secondary"></i>Documents (' + (Array.isArray(documents) ? documents.length : 0) + ')</span>' +
            '</div>' +
            docsHtml +
        '</div>';

        pane.innerHTML = html;
    }

    function normalizeEventSeverity(ev) {
        var sev = String((ev && (ev.severity || ev.level)) || '').toLowerCase();
        var action = String((ev && (ev.event || ev.type || ev.action || ev.title)) || '').toLowerCase();
        if (sev === 'success' || sev === 'warning' || sev === 'danger' || sev === 'info') return sev;
        if (action.indexOf('error') !== -1 || action.indexOf('reject') !== -1 || action.indexOf('fail') !== -1) return 'danger';
        if (action.indexOf('query') !== -1 || action.indexOf('warn') !== -1) return 'warning';
        if (action.indexOf('approv') !== -1 || action.indexOf('settl') !== -1 || action.indexOf('paid') !== -1 || action.indexOf('verif') !== -1) return 'success';
        return 'info';
    }

    function renderHistory(payload) {
        var pane = document.getElementById('nhcxDrawerPaneHistory');
        if (!pane) return;

        var events = [];
        if (Array.isArray(payload)) {
            events = payload;
        } else if (payload && typeof payload === 'object') {
            events = payload.events || payload.history || payload.timeline || (payload.data && (payload.data.events || payload.data.history || payload.data.timeline)) || [];
            if (!Array.isArray(events) && Array.isArray(payload.data)) {
                events = payload.data;
            }
        }

        if (!Array.isArray(events) || events.length === 0) {
            pane.innerHTML =
                '<div class="text-center text-muted py-5">' +
                    '<i class="bi bi-clock-history fs-3 d-block mb-2 text-secondary"></i>' +
                    'No history events recorded for this case yet.' +
                '</div>';
            return;
        }

        var html = '<div class="nhcx-timeline">' +
            events.map(function (ev) {
                var sev = normalizeEventSeverity(ev);
                var title = ev.title || ev.event_label || ev.action || ev.event || 'Case Event';
                var ts = ev.created_at || ev.timestamp || ev.occurred_at || ev.date || '';
                var actor = ev.actor || ev.user_name || ev.created_by || ev.source || '';
                var msg = ev.message || ev.remarks || ev.description || ev.note || '';
                var stage = ev.stage || ev.phase || '';
                var refId = ev.correlation_id || ev.request_id || ev.fhir_id || '';

                return '<div class="nhcx-tl-item sev-' + esc(sev) + '">' +
                    '<div class="d-flex justify-content-between align-items-start gap-2">' +
                        '<div class="fw-bold text-dark">' +
                            esc(title) +
                            (stage ? ' <span class="badge bg-light text-dark border ms-1" style="font-size:10.5px;">' + esc(stage) + '</span>' : '') +
                        '</div>' +
                        '<span class="small text-muted text-nowrap">' + esc(ts) + '</span>' +
                    '</div>' +
                    (msg ? '<div class="mt-1 text-body" style="font-size:12.75px;">' + esc(msg) + '</div>' : '') +
                    '<div class="mt-1 d-flex flex-wrap gap-2 small text-muted">' +
                        (actor ? '<span><i class="bi bi-person me-1"></i>' + esc(actor) + '</span>' : '') +
                        (refId ? '<span><i class="bi bi-hash me-1"></i><code>' + esc(refId) + '</code></span>' : '') +
                    '</div>' +
                '</div>';
            }).join('') +
        '</div>';

        pane.innerHTML = html;
    }

    function loadCaseSnapshot(caseId) {
        var pane = document.getElementById('nhcxDrawerPaneDetails');
        if (pane) {
            pane.innerHTML =
                '<div class="text-center text-muted py-5">' +
                    '<div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>' +
                    'Loading case snapshot...' +
                '</div>';
        }

        fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/snapshot', {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
        .then(function (res) {
            return res.json().then(function (data) {
                return { ok: res.ok, status: res.status, data: data };
            });
        })
        .then(function (result) {
            var payload = result.data || {};
            if (!result.ok || payload.status === 'error') {
                if (pane) {
                    pane.innerHTML = '<div class="alert alert-danger py-2 small">' + esc(payload.message || ('Failed to load snapshot (HTTP ' + result.status + ')')) + '</div>';
                }
                return;
            }
            drawerState.loadedDetailsFor = caseId;
            renderSnapshot(payload.data && typeof payload.data === 'object' ? payload.data : payload);
        })
        .catch(function () {
            if (pane) {
                pane.innerHTML = '<div class="alert alert-danger py-2 small">Network error while fetching case snapshot.</div>';
            }
        });
    }

    function loadCaseHistory(caseId) {
        var pane = document.getElementById('nhcxDrawerPaneHistory');
        if (pane) {
            pane.innerHTML =
                '<div class="text-center text-muted py-5">' +
                    '<div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>' +
                    'Loading history timeline...' +
                '</div>';
        }

        fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/history', {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
        .then(function (res) {
            return res.json().then(function (data) {
                return { ok: res.ok, status: res.status, data: data };
            });
        })
        .then(function (result) {
            var payload = result.data || {};
            if (!result.ok || payload.status === 'error') {
                if (pane) {
                    pane.innerHTML = '<div class="alert alert-danger py-2 small">' + esc(payload.message || ('Failed to load history (HTTP ' + result.status + ')')) + '</div>';
                }
                return;
            }
            drawerState.loadedHistoryFor = caseId;
            renderHistory(payload);
        })
        .catch(function () {
            if (pane) {
                pane.innerHTML = '<div class="alert alert-danger py-2 small">Network error while fetching case history.</div>';
            }
        });
    }

    // Bind Tab Clicks
    var tabsEl = document.getElementById('nhcxDrawerTabs');
    if (tabsEl) {
        tabsEl.addEventListener('click', function (e) {
            var btn = e.target.closest('button[data-drawer-tab]');
            if (!btn) return;
            switchDrawerTab(btn.getAttribute('data-drawer-tab'), false);
        });
    }

    // Bind Refresh Button
    var refreshBtn = document.getElementById('nhcxDrawerBtnRefresh');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            if (drawerState.caseId) {
                switchDrawerTab(drawerState.activeTab, true);
            }
        });
    }

    // Expose global opener
    window.openNhcxCaseDrawer = function (caseId, tab) {
        if (caseId === null || caseId === undefined || String(caseId).trim() === '') return;

        var isNewCase = String(drawerState.caseId) !== String(caseId);
        drawerState.caseId = caseId;
        if (isNewCase) {
            drawerState.loadedDetailsFor = null;
            drawerState.loadedHistoryFor = null;
            var titleEl = document.getElementById('nhcxCaseDrawerTitle');
            var subEl = document.getElementById('nhcxCaseDrawerSubtitle');
            if (titleEl) titleEl.innerHTML = '<i class="bi bi-file-earmark-medical me-1"></i>Case #' + esc(caseId);
            if (subEl) subEl.textContent = 'Loading...';
        }

        var offcanvasEl = document.getElementById('nhcxCaseDrawerOffcanvas');
        if (offcanvasEl && window.bootstrap && window.bootstrap.Offcanvas) {
            window.bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl).show();
        }

        switchDrawerTab(tab === 'history' ? 'history' : 'details', true);
    };
})();
</script>
