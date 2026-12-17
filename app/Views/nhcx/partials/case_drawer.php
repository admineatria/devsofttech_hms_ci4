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
    .nhcx-md-card {
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        padding: 10px 12px;
        cursor: pointer;
        transition: border-color 0.15s, background-color 0.15s, box-shadow 0.15s;
        background: #ffffff;
    }
    .nhcx-md-card:hover { border-color: #94a3b8; background: #f8fafc; }
    .nhcx-md-card.active {
        border-color: #0d6efd;
        background: #eff6ff;
        box-shadow: 0 0 0 2px rgba(13, 110, 253, 0.12);
    }
    .nhcx-fhir-pre {
        max-height: 300px;
        overflow: auto;
        background: #0f172a;
        color: #e2e8f0;
        font-size: 11.5px;
        border-radius: 6px;
        padding: 10px;
        margin: 0;
    }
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
        loadedHistoryFor: null,
        rowFallback: null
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

    function collectSources(snap, rowFallback) {
        var list = [];
        var add = function (obj) {
            if (obj && typeof obj === 'object' && !Array.isArray(obj) && list.indexOf(obj) === -1) {
                list.push(obj);
            }
        };
        if (snap && typeof snap === 'object') {
            add(snap);
            var subKeys = [
                'clinical_flags', 'wizard_draft', 'draft', 'wizard', 'form', 'form_data', 'preauth',
                'case', 'claim', 'claim_data', 'policy', 'coverage', 'insurance',
                'patient', 'beneficiary', 'kyc', 'admission', 'clinical', 'doctor'
            ];
            subKeys.forEach(function (k) { add(snap[k]); });
            if (Array.isArray(snap.care_team) && snap.care_team.length > 0) {
                var primaryDoc = null;
                for (var i = 0; i < snap.care_team.length; i++) {
                    if (snap.care_team[i] && String(snap.care_team[i].role || '').toLowerCase() === 'primary') {
                        primaryDoc = snap.care_team[i];
                        break;
                    }
                }
                add(primaryDoc || snap.care_team[0]);
            }
            var nestedParents = [snap.case, snap.claim, snap.wizard_draft, snap.draft, snap.wizard, snap.form];
            nestedParents.forEach(function (parent) {
                if (parent && typeof parent === 'object' && !Array.isArray(parent)) {
                    ['clinical_flags', 'policy', 'coverage', 'insurance', 'patient', 'beneficiary', 'kyc', 'admission', 'clinical', 'doctor'].forEach(function (k) {
                        add(parent[k]);
                    });
                }
            });
        }
        add(rowFallback);
        return list;
    }

    function pickVal(sources, keys) {
        for (var i = 0; i < sources.length; i++) {
            var src = sources[i];
            for (var j = 0; j < keys.length; j++) {
                var val = src[keys[j]];
                if (val !== undefined && val !== null && val !== '' && typeof val !== 'object') {
                    return val;
                }
            }
        }
        return '';
    }

    function pickObj(sources, keys) {
        for (var i = 0; i < sources.length; i++) {
            var src = sources[i];
            for (var j = 0; j < keys.length; j++) {
                var val = src[keys[j]];
                if (val && typeof val === 'object' && !Array.isArray(val)) {
                    return val;
                }
            }
        }
        return null;
    }

    function pickArr(sources, keys) {
        for (var i = 0; i < sources.length; i++) {
            var src = sources[i];
            for (var j = 0; j < keys.length; j++) {
                var val = src[keys[j]];
                if (Array.isArray(val) && val.length > 0) {
                    return val;
                }
            }
        }
        return [];
    }

    function pickFlag(sources, keys) {
        for (var i = 0; i < sources.length; i++) {
            var src = sources[i];
            for (var j = 0; j < keys.length; j++) {
                var val = src[keys[j]];
                if (val === true || val === 1 || val === '1' || val === 'true' || val === 'yes' || val === 'Y') {
                    return true;
                }
            }
        }
        return false;
    }

    function renderSnapshot(snap) {
        var pane = document.getElementById('nhcxDrawerPaneDetails');
        var titleEl = document.getElementById('nhcxCaseDrawerTitle');
        var subEl = document.getElementById('nhcxCaseDrawerSubtitle');
        if (!pane) return;

        snap = snap || {};
        var sources = collectSources(snap, drawerState.rowFallback);
        var procedures = pickArr(sources, ['lines', 'procedures', 'packages', 'items']);
        var documents = pickArr(sources, ['documents', 'attachments']);
        var payments = pickArr(sources, ['payments', 'payment_notices']);
        var queries = pickArr(sources, ['queries']);
        var openQuery = pickObj(sources, ['open_query']);
        var hmisOrgCase = pickObj(sources, ['hmis_org_case']);
        var questionnaire = (snap.clinical_flags && snap.clinical_flags.questionnaire && typeof snap.clinical_flags.questionnaire === 'object')
            ? snap.clinical_flags.questionnaire
            : pickObj(sources, ['questionnaire', 'questionnaires']);
        var statusBadge = pickObj(sources, ['status_badge']);
        var hdrClaimed = Number(pickVal(sources, ['claimed_amount', 'amount', 'total_amount']) || 0);
        var hdrApproved = Number(pickVal(sources, ['approved_amount']) || 0);
        var hdrPaid = Number(pickVal(sources, ['paid_amount']) || 0);
        if (statusBadge && hdrClaimed > 0 && hdrApproved > 0 && (hdrClaimed - hdrApproved) > 0.01 && hdrPaid <= 0 && /approv/i.test(String(statusBadge.label || ''))) {
            statusBadge = {
                label: /pre-?auth/i.test(String(statusBadge.label || '')) ? 'Pre-Auth Partially Approved' : 'Partially Approved',
                bg: '#fef3c7',
                fg: '#92400e'
            };
        }

        var patientName = pickVal(sources, ['beneficiary_name', 'patient_name', 'name']) || ('Case #' + drawerState.caseId);
        var claimNo = pickVal(sources, ['claim_no', 'ref_no']);
        var scheme = pickVal(sources, ['scheme_code', 'scheme', 'scheme_name']);
        var payerRef = pickVal(sources, ['payer_ref', 'payer_reference']);

        if (titleEl) {
            titleEl.innerHTML = '<i class="bi bi-file-earmark-medical me-1"></i>' + esc(patientName);
        }
        if (subEl) {
            var subParts = [];
            if (scheme) subParts.push('<span class="badge bg-primary-subtle text-primary border border-primary-subtle">' + esc(scheme) + '</span>');
            if (claimNo) subParts.push('<code>' + esc(claimNo) + '</code>');
            if (statusBadge) subParts.push(renderBadge(statusBadge));
            if (subParts.length === 0) subParts.push('Case #' + esc(drawerState.caseId));
            subEl.innerHTML = subParts.join(' &middot; ');
        }

        // 1. Patient & KYC Section
        var kycVerified = pickFlag(sources, ['preauth_verified', 'kyc_verified', 'verified']);
        var kycBadge = kycVerified
            ? '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-patch-check-fill me-1"></i>KYC Verified</span>'
            : '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="bi bi-exclamation-circle me-1"></i>KYC Pending</span>';

        var html = '';

        // Next-Step Guidance Strip (Item #5)
        var stLbl = (statusBadge && statusBadge.label) ? String(statusBadge.label) : String(pickVal(sources, ['status', 'stage']) || 'Active');
        var openedAt = pickVal(sources, ['created_at', 'claim.created_at']);
        var stLower = stLbl.toLowerCase();
        var nextHint = 'Monitor payer response or click Refresh';
        if (stLower.indexOf('draft') !== -1 || stLower.indexOf('eligible') !== -1) nextHint = 'Complete Pre-Authorisation dossier & send over NHCX';
        else if (stLower.indexOf('quer') !== -1) nextHint = 'Open Answer Query to upload requested documents & reply';
        else if (stLower.indexOf('pre-auth approved') !== -1) nextHint = 'Admit patient (Org Case) or raise Enhancement; after discharge, submit Final Claim';
        else if (stLower.indexOf('submit') !== -1 || stLower.indexOf('review') !== -1) nextHint = 'With the payer — awaiting adjudication';
        else if (stLower.indexOf('initiat') !== -1) nextHint = 'Payment initiated by insurer — awaiting bank UTR confirmation';
        else if (stLower.indexOf('settl') !== -1 || stLower.indexOf('paid') !== -1) nextHint = 'UTR received — post insurer settlement & close Org Case';

        html += '<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 mb-2 rounded-3 border bg-light small">' +
            '<div class="d-flex flex-wrap align-items-center gap-2">' +
                (statusBadge ? renderBadge(statusBadge) : '<span class="badge bg-primary">' + esc(stLbl) + '</span>') +
                (openedAt ? '<span class="text-muted">Opened ' + esc(openedAt) + '</span>' : '') +
            '</div>' +
            '<div class="text-end"><span class="text-muted fw-semibold me-1">Next:</span><span class="fw-semibold text-dark">' + esc(nextHint) + '</span></div>' +
        '</div>';

        // UAT Traceability & Protocol / Delivery Error Visibility Strip
        var activeCorrId = String(pickVal(sources, ['correlation_id', 'last_correlation_id', 'x_hcx_correlation_id', 'api_call_id']) || '').trim();
        var activeWfId = String(pickVal(sources, ['workflow_id', 'last_workflow_id']) || '').trim();
        var delivErrFlag = pickFlag(sources, ['delivery_error_flag', 'has_delivery_error', 'protocol_error_flag']);
        var errDetailsRaw = pickVal(sources, ['error_details', 'x_hcx_error_details', 'protocol_error', 'delivery_error', 'last_error', 'rejection_reason']);
        var errDetailsObj = pickObj(sources, ['error_details', 'x_hcx_error_details', 'protocol_error']);
        var errText = errDetailsRaw || (errDetailsObj ? (errDetailsObj.message || errDetailsObj.code || JSON.stringify(errDetailsObj)) : '');

        if (activeCorrId || activeWfId) {
            html += '<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-1 mb-2 rounded border bg-white small">' +
                '<div class="d-flex flex-wrap align-items-center gap-2">' +
                    '<span class="text-muted fw-semibold"><i class="bi bi-fingerprint me-1 text-primary"></i>Correlation ID:</span>' +
                    (activeCorrId ? '<code id="nhcxDrawerActiveCorr">' + esc(activeCorrId) + '</code> ' +
                        '<button type="button" class="btn btn-link btn-sm p-0 text-secondary nhcx-copy-corr" data-copy="' + esc(activeCorrId) + '" title="Copy Correlation ID"><i class="bi bi-clipboard"></i></button>' : '<span class="text-muted">—</span>') +
                '</div>' +
                (activeWfId ? '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Workflow ' + esc(activeWfId) + '</span>' : '') +
            '</div>';
        }
        if (delivErrFlag || errText) {
            html += '<div class="alert alert-danger py-2 px-3 mb-3 small d-flex align-items-start gap-2">' +
                '<i class="bi bi-exclamation-octagon-fill fs-6 mt-1"></i>' +
                '<div>' +
                    '<div class="fw-bold">NHCX Delivery / ProtocolResponse Error' + (delivErrFlag ? ' (delivery_error_flag)' : '') + '</div>' +
                    '<div>' + esc(errText || 'Undeliverable or protocol error reported by NHCX gateway.') + '</div>' +
                '</div>' +
            '</div>';
        }
        html += '<div class="nhcx-drawer-section">' +
            '<div class="nhcx-drawer-section-hdr">' +
                '<span><i class="bi bi-person-vcard me-1 text-primary"></i>Patient &amp; KYC Details</span>' +
                kycBadge +
            '</div>' +
            '<div class="nhcx-drawer-section-body">' +
                '<div class="row">' +
                    kvCol('Beneficiary / Patient Name', patientName, 'col-6 col-md-4') +
                    kvCol('UHID / Patient Code', pickVal(sources, ['uhid', 'p_code', 'patient_code'])) +
                    kvCol('ABHA Number', pickVal(sources, ['abha_number', 'abha_no', 'abha_id'])) +
                    kvCol('Gender', pickVal(sources, ['patient_gender', 'gender', 'sex'])) +
                    kvCol('DOB / Age', pickVal(sources, ['patient_dob', 'dob', 'date_of_birth', 'age'])) +
                    kvCol('Mobile', pickVal(sources, ['patient_mobile', 'mobile', 'phone'])) +
                    kvCol('Address', pickVal(sources, ['patient_address', 'address']), 'col-12') +
                '</div>' +
            '</div>' +
        '</div>';

        // 2. Policy, Admission & Financial Summary
        var admType = pickVal(sources, ['admission_type']);
        var admStateLabel = pickVal(sources, ['admission_state_label', 'admission_state']);
        var admDisplay = [admStateLabel, admType].filter(function (v, idx, arr) {
            return v && (idx === 0 || String(v).toLowerCase() !== String(arr[0]).toLowerCase());
        }).join(' · ');

        var admDate = pickVal(sources, ['admission_date', 'expected_admission_date', 'exp_admission', 'admission_state_date']);
        var expTime = pickVal(sources, ['expected_time']);
        var admDateTime = [admDate, expTime].filter(Boolean).join(' ');

        var disDate = pickVal(sources, ['discharge_date']);
        var disTime = pickVal(sources, ['discharge_time']);
        var disType = pickVal(sources, ['discharge_type']);
        var disDisplay = [[disDate, disTime].filter(Boolean).join(' '), disType].filter(Boolean).join(' · ');

        var planName = pickVal(sources, ['plan_name', 'entitlement_details', 'entitlement']);
        var allowedAmt = pickVal(sources, ['allowed_amount', 'sum_insured']);
        var entitlementParts = [];
        if (planName) entitlementParts.push(String(planName));
        if (allowedAmt !== '' && !isNaN(Number(allowedAmt)) && Number(allowedAmt) > 0) {
            entitlementParts.push(fmtMoney(allowedAmt));
        }
        var entitlementDisplay = entitlementParts.join(' · ');

        var claimedAmt = pickVal(sources, ['claimed_amount', 'amount', 'total_amount']);
        var approvedAmt = pickVal(sources, ['approved_amount']);
        var paidAmt = pickVal(sources, ['paid_amount']);
        var balanceAmt = pickVal(sources, ['balance_amount']);

        html += '<div class="nhcx-drawer-section">' +
            '<div class="nhcx-drawer-section-hdr">' +
                '<span><i class="bi bi-shield-check me-1 text-success"></i>Policy, Admission &amp; Financials</span>' +
                '<div class="d-flex align-items-center gap-2">' +
                    (payerRef ? '<span class="small text-muted">Payer Ref: <code>' + esc(payerRef) + '</code></span>' : '') +
                    '<button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" id="nhcxBtnFetchPlan" style="font-size:11.5px;" title="UC-6: Fetch Insurance Plan from Payer over NHCX"><i class="bi bi-cloud-download me-1"></i>Fetch Plan</button>' +
                '</div>' +
            '</div>' +
            '<div id="nhcxDrawerPlanBox" class="d-none px-3 py-2 bg-light border-bottom small"></div>' +
            '<div class="nhcx-drawer-section-body">' +
                '<div class="row">' +
                    kvCol('Scheme', scheme) +
                    kvCol('Payer / Insurer', pickVal(sources, ['payer_name', 'payer', 'tpa_name', 'insurer_name'])) +
                    kvCol('Policy / Member ID', pickVal(sources, ['policy_number', 'policy_no', 'member_id', 'pmjay_id', 'policy_id', 'card_no', 'beneficiary_id'])) +
                    (entitlementDisplay ? kvCol('Plan / Entitlement', entitlementDisplay, 'col-12') : '') +
                    kvCol('Admission Status / Type', admDisplay) +
                    kvCol('Admission Date / Time', admDateTime) +
                    kvCol('Discharge Date / Type', disDisplay) +
                '</div>' +
                '<div class="row g-2 mt-1 pt-2 border-top">' +
                    '<div class="col-6 col-md-3"><div class="p-2 rounded bg-light border text-center">' +
                        '<div class="nhcx-kv-label">Claimed</div><div class="fw-bold text-dark">' + fmtMoney(claimedAmt) + '</div>' +
                    '</div></div>' +
                    '<div class="col-6 col-md-3"><div class="p-2 rounded bg-success-subtle border border-success-subtle text-center">' +
                        '<div class="nhcx-kv-label text-success">Approved</div><div class="fw-bold text-success">' + fmtMoney(approvedAmt) + '</div>' +
                    '</div></div>' +
                    '<div class="col-6 col-md-3"><div class="p-2 rounded bg-info-subtle border border-info-subtle text-center">' +
                        '<div class="nhcx-kv-label text-info-emphasis">Paid</div><div class="fw-bold text-info-emphasis">' + fmtMoney(paidAmt) + '</div>' +
                    '</div></div>' +
                    '<div class="col-6 col-md-3"><div class="p-2 rounded bg-light border text-center">' +
                        '<div class="nhcx-kv-label">Balance</div><div class="fw-bold text-danger">' + fmtMoney(balanceAmt) + '</div>' +
                    '</div></div>' +
                '</div>' +
                ((Number(claimedAmt || 0) > 0 && Number(approvedAmt || 0) > 0 && (Number(claimedAmt) - Number(approvedAmt)) > 0.01)
                    ? '<div class="alert alert-warning py-2 px-3 small mt-2 mb-0 d-flex align-items-center justify-content-between gap-2">' +
                        '<span><i class="bi bi-exclamation-triangle-fill me-1"></i><strong>Partially Approved:</strong> Collect <strong>' + fmtMoney(Number(claimedAmt) - Number(approvedAmt)) + '</strong> patient co-pay / shortfall before clearance.</span>' +
                        '<span class="badge bg-warning text-dark">Partial</span>' +
                      '</div>'
                    : '') +
            '</div>' +
        '</div>';

        // 3. Clinical Information
        var flags = [];
        if (pickFlag(sources, ['accident', 'flag_accident', 'is_accident'])) flags.push('Accident / RTA');
        if (pickFlag(sources, ['substance', 'flag_substance', 'is_substance'])) flags.push('Substance Abuse');
        if (pickFlag(sources, ['mlc', 'flag_mlc', 'is_mlc'])) flags.push('MLC');
        if (pickFlag(sources, ['maternity', 'flag_maternity', 'is_maternity'])) flags.push('Maternity');

        var regQual = [
            pickVal(sources, ['registration_number', 'doctor_reg_no', 'reg_no']),
            pickVal(sources, ['qualification', 'doctor_qual'])
        ].filter(Boolean).join(' · ');
        var durOnset = [
            pickVal(sources, ['complaint_dur', 'duration']),
            pickVal(sources, ['complaint_onset', 'onset'])
        ].filter(Boolean).join(' · ');

        var rawComplaints = (snap.clinical_flags && Array.isArray(snap.clinical_flags.complaints) && snap.clinical_flags.complaints.length > 0)
            ? snap.clinical_flags.complaints
            : pickArr(sources, ['complaints']);
        var structuredComplaints = Array.isArray(rawComplaints) ? rawComplaints.filter(function (item) {
            if (!item) return false;
            if (typeof item === 'string') return item.trim() !== '';
            return Boolean(item.complaint || item.text || item.name);
        }) : [];

        var complaintsHtml = '';
        if (structuredComplaints.length > 0) {
            var compItems = structuredComplaints.map(function (item) {
                var cText = (typeof item === 'string') ? item : (item.complaint || item.text || item.name || '');
                var cDur = (typeof item === 'object' && item) ? (item.duration || item.complaint_dur || '') : '';
                var cOnset = (typeof item === 'object' && item) ? (item.onset || item.complaint_onset || '') : '';
                var cSnomed = (typeof item === 'object' && item) ? (item.snomed_code || item.snomed || '') : '';
                var cNotes = (typeof item === 'object' && item) ? (item.notes || item.note || '') : '';
                var metaStr = [cDur, cOnset].filter(Boolean).join(' · ');
                return '<div class="border rounded px-2 py-1 mb-1 bg-light">' +
                    '<div class="d-flex flex-wrap align-items-center justify-content-between gap-1">' +
                        '<span class="fw-semibold text-dark">' + esc(cText) +
                            (cSnomed ? ' <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle ms-1" style="font-size:10.5px;">SNOMED: ' + esc(cSnomed) + '</span>' : '') +
                        '</span>' +
                        (metaStr ? '<span class="small text-muted">' + esc(metaStr) + '</span>' : '') +
                    '</div>' +
                    (cNotes ? '<div class="small text-muted mt-1"><i class="bi bi-chat-left-text me-1"></i>' + esc(cNotes) + '</div>' : '') +
                '</div>';
            }).join('');

            complaintsHtml = '<div class="col-12 mb-2">' +
                '<div class="nhcx-kv-label mb-1">Chief Complaint(s) (' + structuredComplaints.length + ')</div>' +
                compItems +
            '</div>';
        } else {
            complaintsHtml =
                kvCol('Chief Complaint', pickVal(sources, ['complaint', 'chief_complaint']), 'col-12 col-md-6') +
                kvCol('Duration / Onset', durOnset, 'col-12 col-md-6');
        }

        var careTeamArr = Array.isArray(snap.care_team) ? snap.care_team : (Array.isArray(snap.claim && snap.claim.care_team) ? snap.claim.care_team : []);
        var careTeamHtml = '';
        if (careTeamArr.length > 1) {
            careTeamHtml = '<div class="col-12 mb-2">' +
                '<div class="nhcx-kv-label mb-1">Care Team (' + careTeamArr.length + ' Doctors)</div>' +
                '<div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:12px;">' +
                '<thead class="table-light"><tr><th>Role</th><th>Doctor</th><th>HPR ID</th><th>Reg. No / Qual.</th></tr></thead><tbody>' +
                careTeamArr.map(function (ct) {
                    var r = String(ct.role || 'assist').toUpperCase();
                    var badgeCls = r === 'PRIMARY' ? 'bg-primary' : 'bg-info-subtle text-info-emphasis border border-info-subtle';
                    var rq = [ct.registration_number || ct.reg_no || '', ct.qualification || ''].filter(Boolean).join(' · ') || '—';
                    return '<tr>' +
                        '<td><span class="badge ' + badgeCls + '" style="font-size:10px;">' + esc(r) + '</span></td>' +
                        '<td class="fw-semibold">' + esc(ct.doctor_name || ct.name || '—') + '</td>' +
                        '<td><code>' + esc(ct.doctor_hpr_id || ct.hpr_id || '—') + '</code></td>' +
                        '<td class="small">' + esc(rq) + '</td>' +
                    '</tr>';
                }).join('') +
                '</tbody></table></div></div>';
        } else {
            careTeamHtml = kvCol('Treating Doctor', pickVal(sources, ['doctor_name', 'treating_doctor'])) +
                kvCol('Doctor HPR ID', pickVal(sources, ['doctor_hpr_id', 'hpr_id'])) +
                kvCol('Reg. No / Qual.', regQual);
        }

        html += '<div class="nhcx-drawer-section">' +
            '<div class="nhcx-drawer-section-hdr">' +
                '<span><i class="bi bi-heart-pulse me-1 text-danger"></i>Clinical Information</span>' +
            '</div>' +
            '<div class="nhcx-drawer-section-body">' +
                '<div class="row">' +
                    careTeamHtml +
                    complaintsHtml +
                    kvCol('Clinical Flags', flags.length ? flags.join(', ') : 'None', 'col-12') +
                '</div>' +
            '</div>' +
        '</div>';

        // 4. Procedures / Packages
        var procRowsHtml = '';
        var totalProcAmt = 0;
        if (Array.isArray(procedures) && procedures.length > 0) {
            procRowsHtml = procedures.map(function (p, i) {
                var amtRaw = (p.amount !== undefined && p.amount !== null && p.amount !== '')
                    ? p.amount
                    : ((p.total_price !== undefined && p.total_price !== null && p.total_price !== '')
                        ? p.total_price
                        : ((p.total_amount !== undefined && p.total_amount !== null && p.total_amount !== '')
                            ? p.total_amount
                            : (p.unit_price || 0)));
                var amt = Number(amtRaw || 0);
                if (!isNaN(amt)) totalProcAmt += amt;
                var qty = (p.days !== undefined && p.days !== null && p.days !== '')
                    ? p.days
                    : ((p.quantity !== undefined && p.quantity !== null && p.quantity !== '') ? p.quantity : (p.qty || 1));
                return '<tr>' +
                    '<td class="text-muted">' + (i + 1) + '</td>' +
                    '<td><code>' + esc(p.ichi_code || p.item_code || p.code || '—') + '</code></td>' +
                    '<td class="fw-semibold">' + esc(p.procedure || p.item_name || p.name || p.package_name || '—') + '</td>' +
                    '<td class="small text-muted">' + esc(p.speciality || p.category || p.specialty || '—') + '</td>' +
                    '<td class="text-center">' + esc(qty) + '</td>' +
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
                if (v === null || v === undefined) return false;
                if (typeof v === 'object') return Object.keys(v).length > 0;
                return String(v).trim() !== '';
            });
            if (qKeys.length > 0) {
                html += '<div class="nhcx-drawer-section">' +
                    '<div class="nhcx-drawer-section-hdr">' +
                        '<span><i class="bi bi-clipboard2-pulse me-1 text-info"></i>Clinical Questionnaire</span>' +
                    '</div>' +
                    '<div class="nhcx-drawer-section-body"><div class="row">' +
                    qKeys.map(function (k) {
                        var val = questionnaire[k];
                        var displayVal = '';
                        if (val && typeof val === 'object' && !Array.isArray(val)) {
                            displayVal = Object.keys(val).map(function (subK) {
                                return 'Q' + subK + ': ' + val[subK];
                            }).join(' · ');
                        } else if (typeof val === 'object') {
                            displayVal = JSON.stringify(val);
                        } else {
                            displayVal = String(val);
                        }
                        return kvCol(k.replace(/_/g, ' '), displayVal, k === 'stg_answers' ? 'col-12' : 'col-6 col-md-4');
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
                    var docType = d.document_type || '';
                    var fileName = d.file_name || d.filename || '';
                    var title = d.doc_title || d.title || docType || fileName || 'Document';
                    var code = d.doc_code || d.type || '';
                    var stage = d.stage || '';
                    var dt = d.uploaded_at || d.created_at || '';
                    var url = d.url || d.download_url || d.file_url || '';
                    var showFileSub = fileName && fileName !== title;
                    var showTypeSub = docType && docType !== title;
                    return '<li class="list-group-item px-3 py-2 d-flex justify-content-between align-items-center gap-2">' +
                        '<div>' +
                            '<div class="fw-semibold text-dark"><i class="bi bi-file-earmark-pdf text-danger me-1"></i>' + esc(title) + '</div>' +
                            (showFileSub ? '<div class="small text-body-secondary"><i class="bi bi-paperclip me-1"></i>' + esc(fileName) + '</div>' : '') +
                            (showTypeSub ? '<div class="small text-body-secondary">' + esc(docType) + '</div>' : '') +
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

        // 7. Payer Queries Card (if any open or historical queries exist)
        var allQueries = queries.length ? queries : (openQuery ? [openQuery] : []);
        if (allQueries.length > 0) {
            html += '<div class="nhcx-drawer-section" style="border-color:#fcd34d;">' +
                '<div class="nhcx-drawer-section-hdr" style="background:#fffbeb;color:#92400e;">' +
                    '<span><i class="bi bi-question-circle-fill me-1 text-warning"></i>Payer Queries (' + allQueries.length + ')</span>' +
                '</div>' +
                '<ul class="list-group list-group-flush">' +
                allQueries.map(function (q) {
                    var qStatus = String(q.status || 'open').toLowerCase();
                    var stBadge = qStatus === 'open'
                        ? '<span class="badge bg-warning text-dark">OPEN</span>'
                        : '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">' + esc(qStatus.toUpperCase()) + '</span>';
                    var qText = q.question_text || q.remarks || q.query_text || 'Additional information requested';
                    return '<li class="list-group-item px-3 py-2">' +
                        '<div class="d-flex justify-content-between align-items-center gap-2 mb-1">' +
                            '<div>' + stBadge + (q.stage ? ' <span class="badge bg-light text-dark border ms-1">' + esc(String(q.stage).toUpperCase()) + '</span>' : '') + '</div>' +
                            '<span class="small text-muted">' + esc(q.received_at || '') + '</span>' +
                        '</div>' +
                        '<div class="fw-bold text-dark"><i class="bi bi-chat-right-quote text-warning me-1"></i>' + esc(qText) + '</div>' +
                        (q.answer_text ? '<div class="small text-success mt-1"><i class="bi bi-reply-fill me-1"></i><strong>Reply:</strong> ' + esc(q.answer_text) + '</div>' : '') +
                    '</li>';
                }).join('') +
                '</ul>' +
            '</div>';
        }

        // 8. Payment & UTR Settlement Card
        var payApproved = Number(pickVal(sources, ['approved_amount']) || 0) || 0;
        var payInitiated = Number(pickVal(sources, ['initiated_amount']) || 0) || 0;
        var payPaid = Number(pickVal(sources, ['paid_amount']) || 0) || 0;
        var payTds = Number(pickVal(sources, ['tds_amount']) || 0) || 0;
        var payDed = Number(pickVal(sources, ['deduction_amount']) || 0) || 0;
        var payUtr = String(pickVal(sources, ['utr_number']) || '').trim();
        var payDate = String(pickVal(sources, ['payment_date']) || '').trim();
        var payStatus = String(pickVal(sources, ['payment_status']) || '').toLowerCase();
        var payDisp = String(pickVal(sources, ['payment_disposition']) || '').trim();
        var payBal = payApproved > 0 ? Math.max(0, payApproved - payPaid - payTds - payDed) : 0;

        var hasAnyPaymentInfo = payments.length > 0 || payInitiated > 0 || payPaid > 0 || payTds > 0 || payUtr !== '';
        var isDrawerSettled = payPaid > 0 && (payUtr !== '' || payStatus === 'cleared' || payStatus === 'settled' || payStatus === 'paid');
        var isDrawerOrgClosed = Boolean(hmisOrgCase && hmisOrgCase.is_settled);
        var hasDrawerOrgCase = Boolean(hmisOrgCase && (hmisOrgCase.id || hmisOrgCase.case_id_code));

        var payActionHtml = '';
        if (isDrawerOrgClosed) {
            payActionHtml = '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">' +
                '<i class="bi bi-check2-all me-1"></i>Org Case Settled &amp; Closed</span>';
        } else if (isDrawerSettled && hasDrawerOrgCase) {
            payActionHtml = '<button type="button" class="btn btn-sm btn-success py-0 px-2" id="nhcxDrawerBtnPostSettle">' +
                '<i class="bi bi-bank2 me-1"></i>Post Insurer Settlement &amp; Close Org Case</button>';
        } else if (payInitiated > 0 && payPaid <= 0) {
            payActionHtml = '<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Initiated — Awaiting UTR</span>';
        }

        var payRowsHtml = '';
        if (payments.length > 0) {
            payRowsHtml = '<div class="table-responsive">' +
                '<table class="table table-sm table-bordered align-middle mb-0" style="font-size:12px;">' +
                    '<thead class="table-light"><tr>' +
                        '<th>Notice ID</th>' +
                        '<th class="text-end">Amount</th>' +
                        '<th class="text-end">TDS</th>' +
                        '<th class="text-end">Ded. / Shortfall</th>' +
                        '<th>UTR Number</th>' +
                        '<th>Pay Date</th>' +
                        '<th>Ack / Status</th>' +
                        '<th class="text-center">UC-11 Actions</th>' +
                    '</tr></thead>' +
                    '<tbody>' +
                    payments.map(function (pm) {
                        var payRowId = pm.id || pm.payment_id || pm.payment_notice_id || '';
                        var noticeId = pm.payment_notice_id || pm.notice_id || pm.id || '—';
                        var amt = Number(pm.amount !== undefined ? pm.amount : (pm.paid_amount || pm.net_amount || 0)) || 0;
                        var tds = Number(pm.tds_amount !== undefined ? pm.tds_amount : (pm.tds || 0)) || 0;
                        var ded = Number(pm.deduction_amount !== undefined ? pm.deduction_amount : (pm.deductions || 0)) || 0;
                        var shortfall = Number(pm.shortfall_amount !== undefined ? pm.shortfall_amount : (pm.shortfall || 0)) || 0;
                        var dedDisplay = (ded > 0 ? fmtMoney(ded) : '₹0') + (shortfall > 0 ? ' / SF: ' + fmtMoney(shortfall) : '');
                        var utr = String(pm.utr_number || pm.utr || '').trim();
                        var pDt = pm.payment_date || pm.paid_at || pm.created_at || '—';
                        var ack = pm.ack_status || pm.payment_status || pm.status || (utr ? 'Cleared' : 'Initiated');
                        var isAcked = Boolean(pm.acknowledged || pm.acknowledged_at || /ack/i.test(String(pm.ack_status || '')));
                        var isPosted = Boolean(pm.posted || pm.posted_at || /post/i.test(String(pm.post_status || '')));
                        var disp = String(pm.disposition || pm.payment_disposition || pm.remarks || '').trim();
                        var ackBadge = /clear|settle|paid|ack/i.test(String(ack))
                            ? '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">' + esc(ack) + '</span>'
                            : '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">' + esc(ack) + '</span>';
                        var rowActs = payRowId
                            ? '<div class="d-flex justify-content-center gap-1">' +
                                '<button type="button" class="btn btn-xs btn-outline-primary py-0 px-1 nhcx-btn-pay-ack" data-pay-id="' + esc(payRowId) + '" style="font-size:10.5px;"' + (isAcked ? ' disabled title="Already acknowledged"' : ' title="Acknowledge Payment Notice on NHCX"') + '>' + (isAcked ? 'Acked' : 'Ack') + '</button>' +
                                '<button type="button" class="btn btn-xs btn-outline-success py-0 px-1 nhcx-btn-pay-post" data-pay-id="' + esc(payRowId) + '" style="font-size:10.5px;"' + (isPosted ? ' disabled title="Already posted"' : ' title="Post Payment to Gateway Ledger"') + '>' + (isPosted ? 'Posted' : 'Post') + '</button>' +
                              '</div>'
                            : '<span class="text-muted">—</span>';
                        return '<tr>' +
                            '<td><code>' + esc(noticeId) + '</code></td>' +
                            '<td class="text-end fw-semibold">' + fmtMoney(amt) + '</td>' +
                            '<td class="text-end">' + (tds > 0 ? fmtMoney(tds) : '—') + '</td>' +
                            '<td class="text-end">' + esc(dedDisplay) + '</td>' +
                            '<td>' + (utr ? '<code class="fw-bold text-success">' + esc(utr) + '</code>' : '<span class="badge bg-warning-subtle text-warning-emphasis">Awaiting UTR</span>') + '</td>' +
                            '<td class="text-nowrap">' + esc(pDt) + '</td>' +
                            '<td>' + ackBadge + '</td>' +
                            '<td class="text-center text-nowrap">' + rowActs + '</td>' +
                        '</tr>' +
                        (disp ? '<tr class="table-light"><td colspan="8" class="small text-muted py-1"><i class="bi bi-chat-left-text me-1"></i>' + esc(disp) + '</td></tr>' : '');
                    }).join('') +
                    '</tbody>' +
                '</table>' +
                '<div id="nhcxPayActionFeedback" class="d-none m-2"></div>' +
            '</div>';
        } else if (hasAnyPaymentInfo) {
            payRowsHtml = '<div class="nhcx-drawer-section-body">' +
                '<div class="row">' +
                    kvCol('Approved', fmtMoney(payApproved)) +
                    kvCol('Initiated', payInitiated > 0 ? fmtMoney(payInitiated) : '—') +
                    kvCol('Paid (Net)', payPaid > 0 ? fmtMoney(payPaid) : '—') +
                    kvCol('TDS', payTds > 0 ? fmtMoney(payTds) : '—') +
                    kvCol('Deductions', payDed > 0 ? fmtMoney(payDed) : '—') +
                    kvCol('UTR Number', payUtr || (payInitiated > 0 ? 'Awaiting UTR' : '—')) +
                    kvCol('Payment Date', payDate || '—') +
                    kvCol('Balance', fmtMoney(payBal)) +
                    (payDisp ? kvCol('Disposition', payDisp, 'col-12') : '') +
                '</div>' +
            '</div>';
        } else {
            payRowsHtml = '<div class="p-3 text-center text-muted small">No insurer payment notices received yet.</div>';
        }

        html += '<div class="nhcx-drawer-section">' +
            '<div class="nhcx-drawer-section-hdr">' +
                '<span><i class="bi bi-bank2 me-1 text-success"></i>Payment &amp; UTR Settlement' + (payments.length ? ' (' + payments.length + ')' : '') + '</span>' +
                payActionHtml +
            '</div>' +
            payRowsHtml +
        '</div>';

        // 9. NHCX Exchange Actions & FHIR Bundles (Item #1)
        var exchangeLog = pickArr(sources, ['exchange_log', 'exchange_events', 'nhcx_messages']);
        var currentStage = String(pickVal(sources, ['stage', 'current_stage']) || 'preauth').toLowerCase();
        var currentStatus = String(pickVal(sources, ['status', 'claim_status']) || '').toLowerCase();
        var isWaitingPayer = /submit|ack|review|pending|queued|sent|progress/.test(currentStatus) || /submit|review/.test(stLower);
        var isClaimStage = (currentStage === 'claim' || currentStage === 'settlement' || currentStage === 'payment' || Boolean(snap.has_final_claim) || Boolean(snap.submission && snap.submission.id));
        var canWithdraw = !/settl|paid|withdraw|cancel|reject|discard/.test(currentStatus) && !/settl|paid|withdraw|cancel/.test(stLower);
        var canCancelPreauth = !isClaimStage && canWithdraw;
        var canReprocess = isClaimStage && /reject|approv|partial|decid/.test(currentStatus + ' ' + stLower);
        var canReleaseBalance = isClaimStage && /approv|partial|settl|paid/.test(currentStatus + ' ' + stLower);

        html += '<div class="nhcx-drawer-section" id="nhcxDrawerExchangeSection">' +
            '<div class="nhcx-drawer-section-hdr">' +
                '<span><i class="bi bi-arrow-left-right me-1 text-primary"></i>NHCX Exchange</span>' +
                (isWaitingPayer ? '<span class="small text-primary fw-semibold"><i class="bi bi-arrow-repeat me-1"></i>Waiting for the payer...</span>' : '<span class="small text-muted">Exchange log &amp; FHIR bundles</span>') +
            '</div>' +
            '<div class="nhcx-drawer-section-body">' +
                '<div class="d-flex flex-wrap align-items-center gap-2 mb-2">' +
                    '<button type="button" class="btn btn-sm btn-outline-primary" id="nhcxBtnPollExchange"><i class="bi bi-globe2 me-1"></i>Check on the exchange</button>' +
                    '<button type="button" class="btn btn-sm btn-outline-secondary" id="nhcxBtnCheckStatus"><i class="bi bi-question-circle me-1"></i>Ask where it stands</button>' +
                    '<button type="button" class="btn btn-sm btn-outline-info" id="nhcxBtnClaimStatus" title="UC-13: Claim Status Check"><i class="bi bi-activity me-1"></i>Claim Status</button>' +
                    '<button type="button" class="btn btn-sm btn-outline-success" id="nhcxBtnToggleClaimSearch" title="UC-10: Search Claim on NHCX"><i class="bi bi-search me-1"></i>Search Claim on NHCX</button>' +
                    '<button type="button" class="btn btn-sm btn-outline-dark ms-auto" id="nhcxBtnViewFhirBundles"><i class="bi bi-braces me-1"></i>View FHIR bundles</button>' +
                '</div>' +
                // UC-12 Task Actions Bar (stage-aware, live NHCX-confirmed actions only)
                '<div class="d-flex flex-wrap align-items-center gap-2 mb-2 pt-2 border-top">' +
                    '<span class="small fw-semibold text-muted me-1">Task Actions (UC-12):</span>' +
                    '<button type="button" class="btn btn-xs btn-outline-danger py-0 px-2" id="nhcxBtnCancelPreauth" style="font-size:11.5px;"' + (canCancelPreauth ? '' : ' disabled title="Only available for active Pre-Authorisations before Final Claim is submitted"') + '><i class="bi bi-x-circle me-1"></i>Cancel Pre-Auth</button>' +
                    '<button type="button" class="btn btn-xs btn-outline-warning text-dark py-0 px-2" id="nhcxBtnReprocessClaim" style="font-size:11.5px;"' + (canReprocess ? '' : ' disabled title="Available only after a Final Claim is rejected or decided by the payer"') + '><i class="bi bi-arrow-counterclockwise me-1"></i>Reprocess / Appeal Claim</button>' +
                    '<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" id="nhcxBtnReleaseBalance" style="font-size:11.5px;"' + (canReleaseBalance ? '' : ' disabled title="Available only after a Final Claim is approved / partially approved"') + '><i class="bi bi-unlock me-1"></i>Release Balance</button>' +
                '</div>' +
                // UC-12 Collapsible Reprocess / Appeal Claim Panel
                '<div id="nhcxReprocessPanel" class="d-none border border-warning-subtle rounded p-2 mb-2 bg-warning-subtle bg-opacity-25 small">' +
                    '<div class="fw-bold text-warning-emphasis mb-2"><i class="bi bi-arrow-counterclockwise me-1"></i>Reprocess / Appeal Decided Claim (UC-12)</div>' +
                    '<div class="row g-2 align-items-end">' +
                        '<div class="col-md-10">' +
                            '<label class="form-label small fw-semibold mb-1" for="nhcxReprocessNote">Appeal / Reprocess Justification <span class="text-danger">*</span></label>' +
                            '<input type="text" class="form-control form-control-sm" id="nhcxReprocessNote" value="Additional clinical justification submitted for review" placeholder="Enter reason for appealing / reprocessing this claim...">' +
                        '</div>' +
                        '<div class="col-md-2 d-flex gap-1">' +
                            '<button type="button" class="btn btn-sm btn-warning text-dark flex-grow-1" id="nhcxBtnConfirmReprocess"><i class="bi bi-send me-1"></i>Send</button>' +
                            '<button type="button" class="btn btn-sm btn-outline-secondary" id="nhcxBtnCloseReprocess" title="Close">&times;</button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                // UC-12 Collapsible Cancel Pre-Auth Panel (coded reason dropdown + note)
                '<div id="nhcxCancelPreauthPanel" class="d-none border border-danger-subtle rounded p-2 mb-2 bg-danger-subtle bg-opacity-10 small">' +
                    '<div class="fw-bold text-danger mb-2"><i class="bi bi-x-circle me-1"></i>Cancel Pre-Authorisation (UC-12)</div>' +
                    '<div class="row g-2 align-items-end">' +
                        '<div class="col-md-5">' +
                            '<label class="form-label small fw-semibold mb-1" for="nhcxCancelPaReason">Cancel Reason <span class="text-danger">*</span></label>' +
                            '<select class="form-select form-select-sm" id="nhcxCancelPaReason">' +
                                '<option value="patientrequest">Patient Request / Cancelled Admission</option>' +
                                '<option value="treatmentplanchanged">Treatment Plan Changed</option>' +
                                '<option value="financialconstraints">Financial Constraints</option>' +
                                '<option value="alternativetreatment">Alternative Treatment Chosen</option>' +
                                '<option value="duplicateclaim">Duplicate Claim</option>' +
                                '<option value="administrativeerror">Administrative Error</option>' +
                                '<option value="other">Other Reason (Note Required)</option>' +
                            '</select>' +
                        '</div>' +
                        '<div class="col-md-5">' +
                            '<label class="form-label small fw-semibold mb-1" for="nhcxCancelPaNote">Note / Remarks</label>' +
                            '<input type="text" class="form-control form-control-sm" id="nhcxCancelPaNote" value="Patient cancelled planned admission" placeholder="Describe cancellation reason...">' +
                        '</div>' +
                        '<div class="col-md-2 d-flex gap-1">' +
                            '<button type="button" class="btn btn-sm btn-danger flex-grow-1" id="nhcxBtnConfirmCancelPa"><i class="bi bi-send me-1"></i>Cancel</button>' +
                            '<button type="button" class="btn btn-sm btn-outline-secondary" id="nhcxBtnCloseCancelPa" title="Close">&times;</button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                // UC-12 Collapsible Balance Release Panel (amount + note)
                '<div id="nhcxReleaseBalancePanel" class="d-none border border-secondary-subtle rounded p-2 mb-2 bg-light small">' +
                    '<div class="fw-bold text-dark mb-2"><i class="bi bi-unlock me-1"></i>Request Balance Release (UC-12)</div>' +
                    '<div class="row g-2 align-items-end">' +
                        '<div class="col-md-3">' +
                            '<label class="form-label small fw-semibold mb-1" for="nhcxReleaseAmt">Balance Amount (₹) <span class="text-danger">*</span></label>' +
                            '<input type="number" step="0.01" min="1" class="form-control form-control-sm" id="nhcxReleaseAmt" value="' + esc(Math.max(0, (Number(claimedAmt || 0) - Number(approvedAmt || 0))) > 0 ? Math.max(0, (Number(claimedAmt || 0) - Number(approvedAmt || 0))) : '1000') + '">' +
                        '</div>' +
                        '<div class="col-md-7">' +
                            '<label class="form-label small fw-semibold mb-1" for="nhcxReleaseNote">Note / Justification</label>' +
                            '<input type="text" class="form-control form-control-sm" id="nhcxReleaseNote" value="Requesting release of withheld balance amount" placeholder="Enter reason for balance release...">' +
                        '</div>' +
                        '<div class="col-md-2 d-flex gap-1">' +
                            '<button type="button" class="btn btn-sm btn-primary flex-grow-1" id="nhcxBtnConfirmReleaseBal"><i class="bi bi-send me-1"></i>Send</button>' +
                            '<button type="button" class="btn btn-sm btn-outline-secondary" id="nhcxBtnCloseReleaseBal" title="Close">&times;</button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                // UC-10 Collapsible Claim Search Form & Async Callback Box
                '<div id="nhcxClaimSearchPanel" class="d-none border rounded p-2 mb-2 bg-light small">' +
                    '<div class="fw-bold text-success-emphasis mb-2"><i class="bi bi-search me-1"></i>Search Claim on NHCX (UC-10)</div>' +
                    '<div class="row g-2 mb-2">' +
                        '<div class="col-md-4"><input type="text" class="form-control form-control-sm" id="nhcxCsClaimNo" placeholder="Claim No (optional)" value="' + esc(claimNo || '') + '"></div>' +
                        '<div class="col-md-4"><input type="text" class="form-control form-control-sm" id="nhcxCsPolicyNo" placeholder="Policy No (optional)" value="' + esc(pickVal(sources, ['policy_number', 'policy_no', 'member_id']) || '') + '"></div>' +
                        '<div class="col-md-4"><input type="text" class="form-control form-control-sm" id="nhcxCsProductNo" placeholder="Product No (optional)"></div>' +
                        '<div class="col-md-4"><input type="date" class="form-control form-control-sm" id="nhcxCsFromDate" title="From Date"></div>' +
                        '<div class="col-md-4"><input type="date" class="form-control form-control-sm" id="nhcxCsToDate" title="To Date"></div>' +
                        '<div class="col-md-4 d-flex gap-1">' +
                            '<button type="button" class="btn btn-sm btn-success flex-grow-1" id="nhcxBtnRunClaimSearch"><i class="bi bi-send me-1"></i>Run Search</button>' +
                            '<button type="button" class="btn btn-sm btn-outline-secondary" id="nhcxBtnPollSearchState" title="Poll /state for async search callback"><i class="bi bi-arrow-clockwise"></i></button>' +
                        '</div>' +
                    '</div>' +
                    '<div id="nhcxClaimSearchResult" class="d-none"></div>' +
                '</div>' +
                '<div id="nhcxExchangeFeedback" class="d-none mb-2"></div>' +
                '<div id="nhcxExchangeLogList">' + renderExchangeLogHtml(exchangeLog) + '</div>' +
                '<div id="nhcxFhirBundlesWrap" class="d-none mt-2 pt-2 border-top"></div>' +
            '</div>' +
        '</div>';

        // 10. Offline / Phone Fallback — Record Payer Decision by Hand (Item #2)
        var showManualCard = !/settl|paid|withdraw|cancel|discard/.test(currentStatus);
        if (showManualCard) {
            var defaultAmt = Number(claimedAmt || 0) || 0;
            html += '<div class="nhcx-drawer-section" id="nhcxDrawerManualDecisionSection">' +
                '<div class="nhcx-drawer-section-hdr">' +
                    '<span><i class="bi bi-shield-check me-1 text-dark"></i>Payer Decision <span class="fw-normal text-muted ms-1">(Record by hand)</span></span>' +
                    '<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" id="nhcxBtnToggleManualDecision" style="font-size:11.5px;">Open Form</button>' +
                '</div>' +
                '<div class="nhcx-drawer-section-body d-none" id="nhcxManualDecisionBody">' +
                    '<div class="small text-muted mb-2">Recorded by hand when the answer came by phone rather than over the exchange.</div>' +
                    '<div class="row g-2 mb-3" id="nhcxMdChoiceGrid">' +
                        '<div class="col-md-4"><div class="nhcx-md-card active" data-md-choice="approved">' +
                            '<div class="fw-bold text-dark">Approved</div>' +
                            '<div class="small text-muted">The payer authorised an amount</div>' +
                        '</div></div>' +
                        '<div class="col-md-4"><div class="nhcx-md-card" data-md-choice="queried">' +
                            '<div class="fw-bold text-dark">Queried</div>' +
                            '<div class="small text-muted">The payer wants more before deciding</div>' +
                        '</div></div>' +
                        '<div class="col-md-4"><div class="nhcx-md-card" data-md-choice="rejected">' +
                            '<div class="fw-bold text-dark">Rejected</div>' +
                            '<div class="small text-muted">The payer refused the request</div>' +
                        '</div></div>' +
                    '</div>' +
                    '<div class="row g-2 mb-2" id="nhcxMdApprovedFields">' +
                        '<div class="col-md-6">' +
                            '<label class="form-label small fw-semibold mb-1" for="nhcxMdAmount">Amount authorised (₹)</label>' +
                            '<input type="number" min="0" step="0.01" class="form-control form-control-sm" id="nhcxMdAmount" value="' + esc(defaultAmt) + '">' +
                        '</div>' +
                        '<div class="col-md-6">' +
                            '<label class="form-label small fw-semibold mb-1" for="nhcxMdAuthNo">Authorisation number</label>' +
                            '<input type="text" class="form-control form-control-sm" id="nhcxMdAuthNo" placeholder="e.g. AUTH-2026-99120">' +
                        '</div>' +
                    '</div>' +
                    '<div class="mb-2">' +
                        '<label class="form-label small fw-semibold mb-1" for="nhcxMdRemarks">What the payer said</label>' +
                        '<textarea class="form-control form-control-sm" id="nhcxMdRemarks" rows="2" placeholder="Enter payer remarks, phone reference, or query details..."></textarea>' +
                    '</div>' +
                    '<div id="nhcxMdFeedback" class="d-none mb-2"></div>' +
                    '<div class="d-flex justify-content-end">' +
                        '<button type="button" class="btn btn-sm btn-outline-dark" id="nhcxBtnRecordManualDecision">' +
                            '<i class="bi bi-shield-check me-1"></i>Record decision by hand' +
                        '</button>' +
                    '</div>' +
                '</div>' +
            '</div>';
        }

        pane.innerHTML = html;

        bindDrawerExchangeAndManualActions(drawerState.caseId, currentStage);

        var drawerSettleBtn = document.getElementById('nhcxDrawerBtnPostSettle');
        if (drawerSettleBtn && typeof window.nhcxPostInsurerSettlement === 'function') {
            drawerSettleBtn.addEventListener('click', function () {
                window.nhcxPostInsurerSettlement(drawerState.caseId, {
                    id: drawerState.caseId,
                    claim_no: claimNo,
                    patient_name: patientName,
                    paid_amount: payPaid,
                    tds_amount: payTds,
                    deduction_amount: payDed,
                    approved_amount: payApproved,
                    claimed_amount: Number(pickVal(sources, ['claimed_amount', 'amount']) || 0) || 0,
                    utr_number: payUtr,
                    payment_date: payDate,
                    payment_disposition: payDisp,
                    hmis_org_case: hmisOrgCase
                });
            });
        }
    }

    function renderExchangeLogHtml(entries) {
        if (!Array.isArray(entries) || entries.length === 0) {
            return '<div class="small text-muted py-1">No exchange log entries cached yet. Click <strong>Check on the exchange</strong> to sync.</div>';
        }
        return '<div class="list-group list-group-flush border rounded">' +
            entries.map(function (ev) {
                var dir = String(ev.direction || '').toLowerCase();
                var isIn = dir === 'in' || dir === 'inbound' || dir === 'received';
                var dirIcon = isIn
                    ? '<i class="bi bi-arrow-down-left text-success fw-bold me-1" title="Received from payer"></i>'
                    : '<i class="bi bi-arrow-up-right text-primary fw-bold me-1" title="Sent to payer"></i>';
                var evType = ev.type || ev.event_type || ev.action || 'NHCX Message';
                var evStatus = String(ev.status || '').trim();
                var ts = ev.timestamp || ev.created_at || '';
                var msgId = ev.message_id || ev.api_call_id || '';
                var corrId = ev.correlation_id || '';
                var wfId = ev.workflow_id || '';
                var summary = ev.summary || ev.message || '';
                var stBadgeCls = /ack|approv|settl|clear|complete/i.test(evStatus)
                    ? 'bg-success-subtle text-success-emphasis border border-success-subtle'
                    : (/error|reject|fail/i.test(evStatus)
                        ? 'bg-danger-subtle text-danger-emphasis border border-danger-subtle'
                        : 'bg-primary-subtle text-primary-emphasis border border-primary-subtle');
                return '<div class="list-group-item px-2 py-2 small">' +
                    '<div class="d-flex flex-wrap align-items-center gap-2">' +
                        '<span class="fw-semibold text-dark">' + dirIcon + esc(evType) + '</span>' +
                        (evStatus ? '<span class="badge rounded-pill ' + stBadgeCls + '">' + esc(evStatus) + '</span>' : '') +
                        (ts ? '<span class="text-muted">' + esc(ts) + '</span>' : '') +
                        (msgId ? '<code class="text-muted" style="font-size:11px;">' + esc(msgId) + '</code>' : '') +
                        (corrId ? '<span class="text-muted" style="font-size:11px;">Correlation: <code>' + esc(corrId) + '</code> ' +
                            '<button type="button" class="btn btn-link btn-sm p-0 text-secondary nhcx-copy-corr" data-copy="' + esc(corrId) + '" title="Copy Correlation ID"><i class="bi bi-clipboard"></i></button></span>' : '') +
                    '</div>' +
                    ((wfId || summary) ? '<div class="mt-1 d-flex flex-wrap align-items-center gap-2">' +
                        (wfId ? '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">workflow ' + esc(wfId) + '</span>' : '') +
                        (summary ? '<span class="text-body-secondary">' + esc(summary) + '</span>' : '') +
                    '</div>' : '') +
                '</div>';
            }).join('') +
        '</div>';
    }

    function showDrawerBoxFeedback(elId, type, msg) {
        var el = document.getElementById(elId);
        if (!el) return;
        el.className = 'alert alert-' + type + ' py-1 px-2 small mb-2';
        el.textContent = msg;
        el.classList.remove('d-none');
    }

    function bindDrawerExchangeAndManualActions(caseId, currentStage) {
        var pane = document.getElementById('nhcxDrawerPaneDetails');
        if (!pane || !caseId) return;

        // Copy Correlation ID buttons
        pane.querySelectorAll('.nhcx-copy-corr').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var val = btn.getAttribute('data-copy') || '';
                if (val && navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(val);
                    btn.innerHTML = '<i class="bi bi-check2 text-success"></i>';
                    setTimeout(function () { btn.innerHTML = '<i class="bi bi-clipboard"></i>'; }, 1200);
                }
            });
        });

        // 0A. UC-6 Fetch Insurance Plan
        var btnFetchPlan = document.getElementById('nhcxBtnFetchPlan');
        var planBox = document.getElementById('nhcxDrawerPlanBox');
        if (btnFetchPlan && planBox) {
            btnFetchPlan.addEventListener('click', function () {
                var orig = btnFetchPlan.innerHTML;
                btnFetchPlan.disabled = true;
                btnFetchPlan.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Fetching...';
                planBox.classList.remove('d-none');
                planBox.innerHTML = '<span class="text-muted"><span class="spinner-border spinner-border-sm me-1"></span>Requesting Insurance Plan over NHCX...</span>';
                fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/plan/fetch', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({})
                })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }); })
                .then(function (res) {
                    var p = res.data || {};
                    if (!res.ok || p.status === 'error') {
                        planBox.innerHTML = '<div class="text-danger">' + esc(p.message || ('Insurance Plan fetch failed (HTTP ' + res.status + ')')) + '</div>';
                        return;
                    }
                    var corr = p.correlation_id ? (' · Correlation: <code>' + esc(p.correlation_id) + '</code>') : '';
                    planBox.innerHTML = '<div class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>' + esc(p.message || 'Insurance Plan requested from payer.') + corr + '</div>';
                    // Also fetch cached /plan summary
                    fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/plan', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then(function (r2) { return r2.json(); })
                        .then(function (p2) {
                            if (p2 && p2.status !== 'error') {
                                var planData = p2.plan || p2.data || p2;
                                var pkgCount = Array.isArray(planData.packages) ? planData.packages.length : (Array.isArray(planData.plans) ? planData.plans.length : 0);
                                var pName = planData.plan_name || planData.name || '';
                                if (pName || pkgCount > 0) {
                                    planBox.innerHTML += '<div class="mt-1 text-dark">Plan: <strong>' + esc(pName || 'Active Plan') + '</strong>' + (pkgCount ? (' · ' + pkgCount + ' package(s) loaded') : '') + '</div>';
                                }
                            }
                        }).catch(function () {});
                })
                .catch(function () {
                    planBox.innerHTML = '<div class="text-danger">Network error while fetching Insurance Plan.</div>';
                })
                .finally(function () {
                    btnFetchPlan.disabled = false;
                    btnFetchPlan.innerHTML = orig;
                });
            });
        }

        // 0B. UC-11 Payment Notice Ack & Post buttons
        pane.querySelectorAll('.nhcx-btn-pay-ack, .nhcx-btn-pay-post').forEach(function (pBtn) {
            pBtn.addEventListener('click', function () {
                var pid = pBtn.getAttribute('data-pay-id');
                if (!pid) return;
                var isAck = pBtn.classList.contains('nhcx-btn-pay-ack');
                var ep = isAck ? 'ack' : 'post';
                var orig = pBtn.innerHTML;
                pBtn.disabled = true;
                pBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
                fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/payments/' + encodeURIComponent(pid) + '/' + ep, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({})
                })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }); })
                .then(function (res) {
                    var p = res.data || {};
                    if (!res.ok || p.status === 'error') {
                        showDrawerBoxFeedback('nhcxPayActionFeedback', 'danger', p.message || ('Payment ' + ep + ' failed (HTTP ' + res.status + ')'));
                        pBtn.disabled = false;
                        pBtn.innerHTML = orig;
                        return;
                    }
                    showDrawerBoxFeedback('nhcxPayActionFeedback', 'success', p.message || ('Payment notice ' + (isAck ? 'acknowledged' : 'posted') + ' successfully.'));
                    pBtn.innerHTML = isAck ? 'Acked' : 'Posted';
                    setTimeout(function () {
                        loadCaseSnapshot(caseId);
                        if (typeof window.refreshNhcxWorkspace === 'function') window.refreshNhcxWorkspace();
                    }, 500);
                })
                .catch(function () {
                    showDrawerBoxFeedback('nhcxPayActionFeedback', 'danger', 'Network error while updating payment notice.');
                    pBtn.disabled = false;
                    pBtn.innerHTML = orig;
                });
            });
        });

        // 0C. UC-10 Claim Search Panel + /state Async Callback Poller
        var btnToggleCs = document.getElementById('nhcxBtnToggleClaimSearch');
        var csPanel = document.getElementById('nhcxClaimSearchPanel');
        var btnRunCs = document.getElementById('nhcxBtnRunClaimSearch');
        var btnPollCs = document.getElementById('nhcxBtnPollSearchState');
        var csResBox = document.getElementById('nhcxClaimSearchResult');

        function pollClaimSearchState(expectedCorrId, attempt) {
            if (!csResBox) return;
            fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/state', {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (st) {
                var root = (st && st.data && typeof st.data === 'object') ? st.data : (st || {});
                var callbacks = Array.isArray(root.callbacks) ? root.callbacks : (Array.isArray(root.events) ? root.events : (Array.isArray(root.exchange_log) ? root.exchange_log : []));
                var searchCb = null;
                for (var i = 0; i < callbacks.length; i++) {
                    var cb = callbacks[i] || {};
                    var k = String(cb.kind || cb.type || cb.event_type || '').toLowerCase();
                    if (k === 'search' || k.indexOf('search') !== -1) {
                        searchCb = cb;
                        break;
                    }
                }
                if (!searchCb && root.search_result) {
                    searchCb = { kind: 'search', payload: root.search_result, status: 'received' };
                }
                if (searchCb) {
                    csResBox.className = 'mt-2 p-2 rounded border border-success-subtle bg-white small';
                    csResBox.innerHTML = '<div class="fw-semibold text-success mb-1"><i class="bi bi-check-circle-fill me-1"></i>Async Search Callback Received (kind=search)</div>' +
                        (expectedCorrId ? '<div class="text-muted mb-1">Correlation ID: <code>' + esc(expectedCorrId) + '</code></div>' : '') +
                        '<pre class="nhcx-fhir-pre" style="max-height:200px;">' + esc(JSON.stringify(searchCb, null, 2)) + '</pre>';
                } else if (attempt < 3) {
                    setTimeout(function () { pollClaimSearchState(expectedCorrId, attempt + 1); }, 2500);
                }
            })
            .catch(function () {});
        }

        if (btnToggleCs && csPanel) {
            btnToggleCs.addEventListener('click', function () {
                csPanel.classList.toggle('d-none');
            });
        }
        if (btnPollCs) {
            btnPollCs.addEventListener('click', function () {
                pollClaimSearchState('', 3);
            });
        }
        if (btnRunCs && csResBox) {
            btnRunCs.addEventListener('click', function () {
                var body = {};
                var cNo = (document.getElementById('nhcxCsClaimNo') || {}).value || '';
                var pNo = (document.getElementById('nhcxCsPolicyNo') || {}).value || '';
                var prNo = (document.getElementById('nhcxCsProductNo') || {}).value || '';
                var fDt = (document.getElementById('nhcxCsFromDate') || {}).value || '';
                var tDt = (document.getElementById('nhcxCsToDate') || {}).value || '';
                if (cNo.trim()) body.claim_number = cNo.trim();
                if (pNo.trim()) body.policy_number = pNo.trim();
                if (prNo.trim()) body.product_number = prNo.trim();
                if (fDt.trim()) body.from_date = fDt.trim();
                if (tDt.trim()) body.to_date = tDt.trim();

                var orig = btnRunCs.innerHTML;
                btnRunCs.disabled = true;
                btnRunCs.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Searching...';
                csResBox.className = 'alert alert-info py-1 px-2 small mt-2 mb-0';
                csResBox.textContent = 'Sending Claim Search request to NHCX...';

                fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/claim/search', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify(body)
                })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }); })
                .then(function (res) {
                    var p = res.data || {};
                    if (!res.ok || p.status === 'error') {
                        csResBox.className = 'alert alert-danger py-1 px-2 small mt-2 mb-0';
                        csResBox.textContent = p.message || ('Claim Search failed (HTTP ' + res.status + ')');
                        return;
                    }
                    var corr = p.correlation_id || '';
                    csResBox.className = 'alert alert-success py-1 px-2 small mt-2 mb-0';
                    csResBox.innerHTML = '<strong>Claim Search sent!</strong> ' +
                        (corr ? 'Correlation ID: <code>' + esc(corr) + '</code> ' : '') +
                        '<span class="text-muted">Polling case state for async callback...</span>';
                    setTimeout(function () { pollClaimSearchState(corr, 1); }, 2000);
                })
                .catch(function () {
                    csResBox.className = 'alert alert-danger py-1 px-2 small mt-2 mb-0';
                    csResBox.textContent = 'Network error while running Claim Search.';
                })
                .finally(function () {
                    btnRunCs.disabled = false;
                    btnRunCs.innerHTML = orig;
                });
            });
        }

        // 0D. UC-13 Claim Status Check & UC-12 Task Actions (Cancel Pre-Auth, Reprocess, Release Balance)
        function bindSimplePostAction(btnId, endpoint, promptLabel, defaultReason, successLabel) {
            var bEl = document.getElementById(btnId);
            if (!bEl) return;
            bEl.addEventListener('click', function () {
                var payload = {};
                if (promptLabel) {
                    var r = window.prompt(promptLabel, defaultReason || '');
                    if (r === null) return;
                    payload.reason = String(r).trim() || defaultReason || 'Requested by hospital desk';
                    payload.remarks = payload.reason;
                }
                var orig = bEl.innerHTML;
                bEl.disabled = true;
                bEl.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Sending...';
                fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/' + endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }); })
                .then(function (res) {
                    var p = res.data || {};
                    if (!res.ok || p.status === 'error') {
                        showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', p.message || ('Action failed (HTTP ' + res.status + ')'));
                        return;
                    }
                    var corr = p.correlation_id ? (' (Correlation ID: ' + p.correlation_id + ')') : '';
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'success', (p.message || successLabel) + corr);
                    setTimeout(function () {
                        loadCaseSnapshot(caseId);
                        if (typeof window.refreshNhcxWorkspace === 'function') window.refreshNhcxWorkspace();
                    }, 700);
                })
                .catch(function () {
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', 'Network error while sending NHCX request.');
                })
                .finally(function () {
                    bEl.disabled = false;
                    bEl.innerHTML = orig;
                });
            });
        }

        bindSimplePostAction('nhcxBtnClaimStatus', 'claim/status', null, '', 'Claim status inquiry sent over NHCX.');

        // UC-12 Cancel Pre-Auth: Toggle inline panel with coded reason dropdown + note
        var btnCancelPa = document.getElementById('nhcxBtnCancelPreauth');
        var cancelPanel = document.getElementById('nhcxCancelPreauthPanel');
        var btnConfirmCancelPa = document.getElementById('nhcxBtnConfirmCancelPa');
        var btnCloseCancelPa = document.getElementById('nhcxBtnCloseCancelPa');
        if (btnCancelPa && cancelPanel) {
            btnCancelPa.addEventListener('click', function () {
                cancelPanel.classList.toggle('d-none');
                var relP = document.getElementById('nhcxReleaseBalancePanel');
                if (relP) relP.classList.add('d-none');
            });
        }
        if (btnCloseCancelPa && cancelPanel) {
            btnCloseCancelPa.addEventListener('click', function () {
                cancelPanel.classList.add('d-none');
            });
        }
        if (btnConfirmCancelPa) {
            btnConfirmCancelPa.addEventListener('click', function () {
                var reasonCode = String((document.getElementById('nhcxCancelPaReason') || {}).value || 'patientrequest').trim();
                var noteText = String((document.getElementById('nhcxCancelPaNote') || {}).value || '').trim();
                if (reasonCode === 'other' && !noteText) {
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'warning', 'Please enter a note when "Other Reason" is selected.');
                    return;
                }
                var orig = btnConfirmCancelPa.innerHTML;
                btnConfirmCancelPa.disabled = true;
                btnConfirmCancelPa.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Sending...';
                fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/preauth/cancel', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ reason: reasonCode, note: noteText })
                })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }); })
                .then(function (res) {
                    var p = res.data || {};
                    if (!res.ok || p.status === 'error') {
                        showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', p.message || ('Cancel failed (HTTP ' + res.status + ')'));
                        return;
                    }
                    if (cancelPanel) cancelPanel.classList.add('d-none');
                    var corr = (p.data && p.data.correlation_id) ? (' (Correlation ID: ' + p.data.correlation_id + ')') : (p.correlation_id ? (' (Correlation ID: ' + p.correlation_id + ')') : '');
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'success', (p.message || 'Pre-Auth cancellation task sent over NHCX.') + corr);
                    setTimeout(function () {
                        loadCaseSnapshot(caseId);
                        if (typeof window.refreshNhcxWorkspace === 'function') window.refreshNhcxWorkspace();
                    }, 700);
                })
                .catch(function () {
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', 'Network error while cancelling Pre-Auth.');
                })
                .finally(function () {
                    btnConfirmCancelPa.disabled = false;
                    btnConfirmCancelPa.innerHTML = orig;
                });
            });
        }

        // UC-12 Reprocess / Appeal Claim: Toggle inline panel with justification
        var btnReprocess = document.getElementById('nhcxBtnReprocessClaim');
        var reprocessPanel = document.getElementById('nhcxReprocessPanel');
        var btnConfirmReprocess = document.getElementById('nhcxBtnConfirmReprocess');
        var btnCloseReprocess = document.getElementById('nhcxBtnCloseReprocess');
        if (btnReprocess && reprocessPanel) {
            btnReprocess.addEventListener('click', function () {
                reprocessPanel.classList.toggle('d-none');
                if (cancelPanel) cancelPanel.classList.add('d-none');
                var relP = document.getElementById('nhcxReleaseBalancePanel');
                if (relP) relP.classList.add('d-none');
            });
        }
        if (btnCloseReprocess && reprocessPanel) {
            btnCloseReprocess.addEventListener('click', function () {
                reprocessPanel.classList.add('d-none');
            });
        }
        if (btnConfirmReprocess) {
            btnConfirmReprocess.addEventListener('click', function () {
                var reasonText = String((document.getElementById('nhcxReprocessNote') || {}).value || '').trim();
                if (!reasonText) {
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'warning', 'Please enter appeal / reprocess justification before sending.');
                    return;
                }
                var orig = btnConfirmReprocess.innerHTML;
                btnConfirmReprocess.disabled = true;
                btnConfirmReprocess.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Sending...';
                fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/claim/reprocess', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ reason: reasonText, remarks: reasonText })
                })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }); })
                .then(function (res) {
                    var p = res.data || {};
                    if (!res.ok || p.status === 'error') {
                        showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', p.message || ('Reprocess failed (HTTP ' + res.status + ')'));
                        return;
                    }
                    if (reprocessPanel) reprocessPanel.classList.add('d-none');
                    var corr = (p.data && p.data.correlation_id) ? (' (Correlation ID: ' + p.data.correlation_id + ')') : (p.correlation_id ? (' (Correlation ID: ' + p.correlation_id + ')') : '');
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'success', (p.message || 'Claim reprocess task sent over NHCX.') + corr);
                    [1000, 4500, 10000].forEach(function (ms) {
                        setTimeout(function () {
                            loadCaseSnapshot(caseId);
                            if (typeof window.refreshNhcxWorkspace === 'function') window.refreshNhcxWorkspace();
                            else if (typeof window.NhcxWorkspaceReload === 'function') window.NhcxWorkspaceReload();
                        }, ms);
                    });
                })
                .catch(function () {
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', 'Network error while sending reprocess task.');
                })
                .finally(function () {
                    btnConfirmReprocess.disabled = false;
                    btnConfirmReprocess.innerHTML = orig;
                });
            });
        }

        // UC-12 Balance Release: Toggle inline panel with numeric amount + note
        var btnReleaseBal = document.getElementById('nhcxBtnReleaseBalance');
        var releasePanel = document.getElementById('nhcxReleaseBalancePanel');
        var btnConfirmReleaseBal = document.getElementById('nhcxBtnConfirmReleaseBal');
        var btnCloseReleaseBal = document.getElementById('nhcxBtnCloseReleaseBal');
        if (btnReleaseBal && releasePanel) {
            btnReleaseBal.addEventListener('click', function () {
                releasePanel.classList.toggle('d-none');
                if (cancelPanel) cancelPanel.classList.add('d-none');
            });
        }
        if (btnCloseReleaseBal && releasePanel) {
            btnCloseReleaseBal.addEventListener('click', function () {
                releasePanel.classList.add('d-none');
            });
        }
        if (btnConfirmReleaseBal) {
            btnConfirmReleaseBal.addEventListener('click', function () {
                var amtVal = parseFloat(String((document.getElementById('nhcxReleaseAmt') || {}).value || '0')) || 0;
                if (amtVal <= 0) {
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'warning', 'Please enter a valid balance amount (> ₹0).');
                    return;
                }
                var noteText = String((document.getElementById('nhcxReleaseNote') || {}).value || '').trim() || 'Requesting release of withheld balance amount';
                var orig = btnConfirmReleaseBal.innerHTML;
                btnConfirmReleaseBal.disabled = true;
                btnConfirmReleaseBal.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Sending...';
                fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/claim/release', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ amount: amtVal, note: noteText })
                })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }); })
                .then(function (res) {
                    var p = res.data || {};
                    if (!res.ok || p.status === 'error') {
                        showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', p.message || ('Balance release failed (HTTP ' + res.status + ')'));
                        return;
                    }
                    if (releasePanel) releasePanel.classList.add('d-none');
                    var corr = (p.data && p.data.correlation_id) ? (' (Correlation ID: ' + p.data.correlation_id + ')') : (p.correlation_id ? (' (Correlation ID: ' + p.correlation_id + ')') : '');
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'success', (p.message || 'Balance release task sent over NHCX.') + corr);
                    setTimeout(function () {
                        loadCaseSnapshot(caseId);
                        if (typeof window.refreshNhcxWorkspace === 'function') window.refreshNhcxWorkspace();
                    }, 700);
                })
                .catch(function () {
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', 'Network error while requesting balance release.');
                })
                .finally(function () {
                    btnConfirmReleaseBal.disabled = false;
                    btnConfirmReleaseBal.innerHTML = orig;
                });
            });
        }

        // 1. Poll Exchange
        var btnPoll = document.getElementById('nhcxBtnPollExchange');
        if (btnPoll) {
            btnPoll.addEventListener('click', function () {
                var orig = btnPoll.innerHTML;
                btnPoll.disabled = true;
                btnPoll.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Checking...';
                fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/poll-exchange', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({})
                })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }); })
                .then(function (res) {
                    var p = res.data || {};
                    if (!res.ok || p.status === 'error') {
                        showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', p.message || ('Exchange check failed (HTTP ' + res.status + ')'));
                        return;
                    }
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'info', p.message || ('Exchange checked. New events: ' + (p.new_events || 0)));
                    if (Array.isArray(p.exchange_log)) {
                        var logWrap = document.getElementById('nhcxExchangeLogList');
                        if (logWrap) logWrap.innerHTML = renderExchangeLogHtml(p.exchange_log);
                    }
                    if (Number(p.new_events || 0) > 0) {
                        loadCaseSnapshot(caseId);
                        if (typeof window.refreshNhcxWorkspace === 'function') window.refreshNhcxWorkspace();
                    }
                })
                .catch(function () {
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', 'Network error while polling exchange.');
                })
                .finally(function () {
                    btnPoll.disabled = false;
                    btnPoll.innerHTML = orig;
                });
            });
        }

        // 2. Ask Where It Stands (check-status)
        var btnStatus = document.getElementById('nhcxBtnCheckStatus');
        if (btnStatus) {
            btnStatus.addEventListener('click', function () {
                var orig = btnStatus.innerHTML;
                btnStatus.disabled = true;
                btnStatus.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Asking...';
                fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/check-status', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({})
                })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }); })
                .then(function (res) {
                    var p = res.data || {};
                    if (!res.ok || p.status === 'error') {
                        showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', p.message || ('Status inquiry failed (HTTP ' + res.status + ')'));
                        return;
                    }
                    var statusMsg = p.message || 'Status inquiry sent to payer over NHCX.';
                    if (p.payer_status) statusMsg += ' (Payer status: ' + p.payer_status + ')';
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'info', statusMsg);
                    if (typeof window.refreshNhcxWorkspace === 'function') window.refreshNhcxWorkspace();
                })
                .catch(function () {
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', 'Network error while checking status.');
                })
                .finally(function () {
                    btnStatus.disabled = false;
                    btnStatus.innerHTML = orig;
                });
            });
        }

        // 3. Withdraw Case
        var btnWithdraw = document.getElementById('nhcxBtnWithdrawCase');
        if (btnWithdraw) {
            btnWithdraw.addEventListener('click', function () {
                var reason = window.prompt('Enter reason for withdrawing this NHCX request:', 'Patient cancelled admission / revised package');
                if (reason === null) return;
                reason = String(reason).trim() || 'Withdrawn by hospital desk';
                var orig = btnWithdraw.innerHTML;
                btnWithdraw.disabled = true;
                btnWithdraw.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Withdrawing...';
                fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/withdraw', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ reason: reason })
                })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }); })
                .then(function (res) {
                    var p = res.data || {};
                    if (!res.ok || p.status === 'error') {
                        showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', p.message || ('Withdraw failed (HTTP ' + res.status + ')'));
                        return;
                    }
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'warning', p.message || 'Request withdrawn.');
                    loadCaseSnapshot(caseId);
                    if (typeof window.refreshNhcxWorkspace === 'function') window.refreshNhcxWorkspace();
                })
                .catch(function () {
                    showDrawerBoxFeedback('nhcxExchangeFeedback', 'danger', 'Network error while withdrawing case.');
                })
                .finally(function () {
                    btnWithdraw.disabled = false;
                    btnWithdraw.innerHTML = orig;
                });
            });
        }

        // 4. View FHIR Bundles
        var btnFhir = document.getElementById('nhcxBtnViewFhirBundles');
        var fhirWrap = document.getElementById('nhcxFhirBundlesWrap');
        if (btnFhir && fhirWrap) {
            btnFhir.addEventListener('click', function () {
                if (!fhirWrap.classList.contains('d-none') && fhirWrap.getAttribute('data-loaded') === '1') {
                    fhirWrap.classList.add('d-none');
                    return;
                }
                fhirWrap.classList.remove('d-none');
                fhirWrap.innerHTML = '<div class="small text-muted py-2"><span class="spinner-border spinner-border-sm me-1"></span>Loading FHIR R4 bundles...</div>';
                fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/fhir-bundles', {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }); })
                .then(function (res) {
                    var p = res.data || {};
                    if (!res.ok || p.status === 'error') {
                        fhirWrap.innerHTML = '<div class="alert alert-danger py-1 px-2 small mb-0">' + esc(p.message || ('Failed to load FHIR bundles (HTTP ' + res.status + ')')) + '</div>';
                        return;
                    }
                    var bundles = Array.isArray(p.bundles) ? p.bundles : (Array.isArray(p.data) ? p.data : []);
                    fhirWrap.setAttribute('data-loaded', '1');
                    if (bundles.length === 0) {
                        fhirWrap.innerHTML = '<div class="small text-muted py-1">No FHIR R4 bundles recorded for this case yet.</div>';
                        return;
                    }
                    fhirWrap.innerHTML = '<div class="small fw-bold text-dark mb-2"><i class="bi bi-braces me-1"></i>FHIR R4 Bundles (' + bundles.length + ')</div>' +
                        bundles.map(function (b, idx) {
                            var dir = String(b.direction || '').toLowerCase();
                            var dirBadge = (dir === 'in' || dir === 'inbound')
                                ? '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">IN</span>'
                                : '<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">OUT</span>';
                            var jsonStr = '';
                            try {
                                jsonStr = typeof b.bundle_json === 'string'
                                    ? JSON.stringify(JSON.parse(b.bundle_json), null, 2)
                                    : JSON.stringify(b.bundle_json || b.payload || b, null, 2);
                            } catch (e) {
                                jsonStr = String(b.bundle_json || '');
                            }
                            return '<details class="border rounded mb-2 bg-light">' +
                                '<summary class="px-2 py-1 small d-flex flex-wrap align-items-center gap-2" style="cursor:pointer;">' +
                                    dirBadge +
                                    '<span class="fw-semibold text-dark">' + esc(b.event_type || b.resource_type || ('Bundle #' + (idx + 1))) + '</span>' +
                                    (b.status ? '<span class="badge bg-light text-dark border">' + esc(b.status) + '</span>' : '') +
                                    (b.created_at ? '<span class="text-muted">' + esc(b.created_at) + '</span>' : '') +
                                    (b.correlation_id ? '<code class="ms-auto text-muted" style="font-size:10.5px;">' + esc(b.correlation_id) + '</code>' : '') +
                                '</summary>' +
                                '<div class="p-2 border-top bg-white">' +
                                    '<div class="d-flex justify-content-end mb-1">' +
                                        '<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 nhcx-copy-fhir" data-fhir-idx="' + idx + '" style="font-size:11px;"><i class="bi bi-clipboard me-1"></i>Copy JSON</button>' +
                                    '</div>' +
                                    '<pre class="nhcx-fhir-pre" id="nhcxFhirPre_' + idx + '">' + esc(jsonStr) + '</pre>' +
                                '</div>' +
                            '</details>';
                        }).join('');

                    fhirWrap.querySelectorAll('.nhcx-copy-fhir').forEach(function (cBtn) {
                        cBtn.addEventListener('click', function () {
                            var pre = document.getElementById('nhcxFhirPre_' + cBtn.getAttribute('data-fhir-idx'));
                            if (pre && navigator.clipboard && navigator.clipboard.writeText) {
                                navigator.clipboard.writeText(pre.textContent || '');
                                cBtn.innerHTML = '<i class="bi bi-check2 text-success me-1"></i>Copied';
                                setTimeout(function () { cBtn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copy JSON'; }, 1200);
                            }
                        });
                    });
                })
                .catch(function () {
                    fhirWrap.innerHTML = '<div class="alert alert-danger py-1 px-2 small mb-0">Network error while loading FHIR bundles.</div>';
                });
            });
        }

        // 5. Manual Payer Decision Toggle & Submit
        var mdToggleBtn = document.getElementById('nhcxBtnToggleManualDecision');
        var mdBody = document.getElementById('nhcxManualDecisionBody');
        if (mdToggleBtn && mdBody) {
            mdToggleBtn.addEventListener('click', function () {
                var hidden = mdBody.classList.toggle('d-none');
                mdToggleBtn.textContent = hidden ? 'Open Form' : 'Hide Form';
            });
        }

        var selectedChoice = 'approved';
        var mdChoiceGrid = document.getElementById('nhcxMdChoiceGrid');
        var mdApprovedFields = document.getElementById('nhcxMdApprovedFields');
        if (mdChoiceGrid) {
            mdChoiceGrid.querySelectorAll('.nhcx-md-card').forEach(function (card) {
                card.addEventListener('click', function () {
                    selectedChoice = card.getAttribute('data-md-choice') || 'approved';
                    mdChoiceGrid.querySelectorAll('.nhcx-md-card').forEach(function (c) {
                        c.classList.toggle('active', c === card);
                    });
                    if (mdApprovedFields) {
                        mdApprovedFields.classList.toggle('d-none', selectedChoice !== 'approved');
                    }
                });
            });
        }

        var btnRecordMd = document.getElementById('nhcxBtnRecordManualDecision');
        if (btnRecordMd) {
            btnRecordMd.addEventListener('click', function () {
                var amtEl = document.getElementById('nhcxMdAmount');
                var authEl = document.getElementById('nhcxMdAuthNo');
                var remEl = document.getElementById('nhcxMdRemarks');
                var amtVal = amtEl ? Number(amtEl.value || 0) : 0;
                var authVal = authEl ? String(authEl.value || '').trim() : '';
                var remVal = remEl ? String(remEl.value || '').trim() : '';

                if (selectedChoice === 'approved' && (isNaN(amtVal) || amtVal <= 0)) {
                    showDrawerBoxFeedback('nhcxMdFeedback', 'warning', 'Please enter a valid authorised amount (> 0).');
                    return;
                }
                if ((selectedChoice === 'queried' || selectedChoice === 'rejected') && !remVal) {
                    showDrawerBoxFeedback('nhcxMdFeedback', 'warning', 'Please enter what the payer said / reason in remarks.');
                    return;
                }

                var orig = btnRecordMd.innerHTML;
                btnRecordMd.disabled = true;
                btnRecordMd.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Recording...';

                fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/manual-decision', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        stage: currentStage || 'preauth',
                        decision: selectedChoice,
                        approved_amount: selectedChoice === 'approved' ? amtVal : 0,
                        authorization_number: selectedChoice === 'approved' ? authVal : '',
                        remarks: remVal
                    })
                })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }); })
                .then(function (res) {
                    var p = res.data || {};
                    if (!res.ok || p.status === 'error') {
                        showDrawerBoxFeedback('nhcxMdFeedback', 'danger', p.message || ('Failed to record decision (HTTP ' + res.status + ')'));
                        return;
                    }
                    showDrawerBoxFeedback('nhcxMdFeedback', 'success', p.message || 'Manual payer decision recorded.');
                    setTimeout(function () {
                        loadCaseSnapshot(caseId);
                        if (typeof window.refreshNhcxWorkspace === 'function') window.refreshNhcxWorkspace();
                    }, 500);
                })
                .catch(function () {
                    showDrawerBoxFeedback('nhcxMdFeedback', 'danger', 'Network error while recording manual decision.');
                })
                .finally(function () {
                    btnRecordMd.disabled = false;
                    btnRecordMd.innerHTML = orig;
                });
            });
        }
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
            events = payload.entries || payload.events || payload.history || payload.timeline || (payload.data && (payload.data.entries || payload.data.events || payload.data.history || payload.data.timeline)) || [];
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
                var actor = ev.by || ev.actor || ev.user_name || ev.created_by || ev.source || '';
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
    window.openNhcxCaseDrawer = function (caseId, tab, rowFallback) {
        if (caseId === null || caseId === undefined || String(caseId).trim() === '') return;

        var isNewCase = String(drawerState.caseId) !== String(caseId);
        drawerState.caseId = caseId;
        drawerState.rowFallback = (rowFallback && typeof rowFallback === 'object') ? rowFallback : (isNewCase ? null : drawerState.rowFallback);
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

    window.refreshNhcxCaseDrawerIfOpen = function (caseId) {
        if (!drawerState.caseId) return;
        if (caseId && String(drawerState.caseId) !== String(caseId)) return;
        var offcanvasEl = document.getElementById('nhcxCaseDrawerOffcanvas');
        if (offcanvasEl && offcanvasEl.classList.contains('show')) {
            switchDrawerTab(drawerState.activeTab, true);
        }
    };
})();
</script>
