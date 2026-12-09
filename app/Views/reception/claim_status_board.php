<?php
$statusJsonUrl   = base_url('reception/claim-status/json');
$bridgePortalUrl = $bridgePortalUrl ?? 'https://abdm-bridge.e-atria.in/portal/reception-status';
$isConfigured    = $isConfigured ?? true;
?>

<style>
    .nhcx-kpi-card {
        cursor: pointer;
        transition: transform 0.12s ease, box-shadow 0.12s ease, border-color 0.12s ease;
        border: 2px solid transparent;
    }
    .nhcx-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
    }
    .nhcx-kpi-card.active-bucket {
        border-color: #0d6efd;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.14);
    }
    .nhcx-kpi-card.nhcx-query-alert {
        border-color: #dc3545;
        box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.18);
    }
    .nhcx-guidance-box {
        background: #f8fafc;
        border-left: 3px solid #0d6efd;
        padding: 6px 10px;
        border-radius: 4px;
        font-size: 12.5px;
    }
    .nhcx-guidance-box.bucket-approved,
    .nhcx-guidance-box.bucket-settled {
        border-left-color: #198754;
        background: #f0fdf4;
    }
    .nhcx-guidance-box.bucket-queries {
        border-left-color: #dc3545;
        background: #fef2f2;
    }
    .nhcx-guidance-box.bucket-under_review {
        border-left-color: #fd7e14;
        background: #fff7ed;
    }
    .nhcx-guidance-box.bucket-rejected {
        border-left-color: #6c757d;
        background: #f8f9fa;
    }
    /* Notification Bell Dropdown */
    .nhcx-notif-menu {
        width: 380px;
        max-width: 92vw;
        padding: 0;
        overflow: hidden;
    }
    .nhcx-notif-list {
        max-height: 360px;
        overflow-y: auto;
    }
    .nhcx-notif-item {
        padding: 10px 12px;
        border-bottom: 1px solid #eef2f6;
        border-left: 4px solid #0d6efd;
        background: #ffffff;
        font-size: 12.5px;
    }
    .nhcx-notif-item:last-child {
        border-bottom: none;
    }
    .nhcx-notif-item.is-new {
        background: #f8fbff;
    }
    .nhcx-notif-item.sev-warning {
        border-left-color: #fd7e14;
    }
    .nhcx-notif-item.sev-warning.is-new {
        background: #fff7ed;
    }
    .nhcx-notif-item.sev-success {
        border-left-color: #198754;
    }
    .nhcx-notif-item.sev-success.is-new {
        background: #f0fdf4;
    }
    .nhcx-notif-item.sev-danger {
        border-left-color: #dc3545;
    }
    .nhcx-notif-item.sev-danger.is-new {
        background: #fef2f2;
    }
    .nhcx-notif-item.sev-info {
        border-left-color: #0d6efd;
    }
    /* Updated Row Highlight (8 seconds) */
    @keyframes nhcxRowFlash {
        0%   { background-color: #fef08a; }
        35%  { background-color: #dcfce7; }
        85%  { background-color: #fef9c3; }
        100% { background-color: transparent; }
    }
    tr.nhcx-row-highlight > td {
        animation: nhcxRowFlash 8s ease-out forwards;
    }
    /* Live Toast Stack */
    #nhcxToastContainer {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 1090;
        display: flex;
        flex-direction: column;
        gap: 8px;
        max-width: 380px;
        width: calc(100vw - 40px);
        pointer-events: none;
    }
    .nhcx-toast {
        pointer-events: auto;
        background: #ffffff;
        border: 1px solid #dee2e6;
        border-left: 4px solid #0d6efd;
        border-radius: 8px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.16);
        padding: 10px 12px;
        font-size: 13px;
        transition: opacity 0.25s ease, transform 0.25s ease;
    }
    .nhcx-toast.sev-warning { border-left-color: #fd7e14; }
    .nhcx-toast.sev-success { border-left-color: #198754; }
    .nhcx-toast.sev-danger  { border-left-color: #dc3545; }
    .nhcx-toast.sev-info    { border-left-color: #0d6efd; }
</style>

<div class="card border-0 shadow-sm" id="nhcxReceptionBoard">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <div>
            <h5 class="mb-0 fw-bold text-primary">
                <i class="bi bi-shield-check me-2"></i>Live Claim Status Board (PMJAY &amp; Private TPA)
            </h5>
            <div class="small text-muted">
                Read-only real-time claim tracking from ABDM Bridge Gateway with plain-language guidance for patient &amp; family inquiries.
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge bg-light text-dark border" id="nhcxLastUpdated">
                <i class="bi bi-clock me-1"></i>Not synced yet
            </span>
            <div class="form-check form-switch mb-0 ms-1">
                <input class="form-check-input" type="checkbox" id="nhcxAutoRefresh" checked>
                <label class="form-check-label small fw-semibold" for="nhcxAutoRefresh">Auto (30s)</label>
            </div>
            <!-- Recent Updates Notification Bell Dropdown -->
            <div class="dropdown" id="nhcxNotifDropdown">
                <button type="button"
                        class="btn btn-sm btn-outline-secondary position-relative"
                        id="nhcxBtnNotifBell"
                        data-bs-toggle="dropdown"
                        data-bs-auto-close="outside"
                        aria-expanded="false"
                        title="Recent Claim Updates">
                    <i class="bi bi-bell-fill me-1"></i>Recent Updates
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" id="nhcxUnreadBadge">0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow nhcx-notif-menu" aria-labelledby="nhcxBtnNotifBell">
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-light border-bottom">
                        <span class="fw-bold small text-dark">
                            <i class="bi bi-activity me-1 text-primary"></i>Recent Claim Updates
                        </span>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small" id="nhcxBtnMarkRead">
                            Mark all as read
                        </button>
                    </div>
                    <div class="nhcx-notif-list" id="nhcxNotifList">
                        <div class="text-center text-muted small py-4">No recent updates yet.</div>
                    </div>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-primary" id="nhcxBtnRefresh">
                <i class="bi bi-arrow-clockwise me-1"></i>Refresh
            </button>
            <a href="<?= esc($bridgePortalUrl) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="Open directly on ABDM Bridge Portal">
                <i class="bi bi-box-arrow-up-right me-1"></i>Bridge Portal
            </a>
        </div>
    </div>

    <div class="card-body">
        <?php if (! $isConfigured): ?>
            <div class="alert alert-warning py-2 mb-3">
                <i class="bi bi-exclamation-triangle me-1"></i>
                <strong>ABDM Bridge API Token not configured.</strong>
                Ask your administrator to configure the Bridge API Key in <em>Admin &rarr; ABDM Gateway Settings</em> or set <code>ABDM_BRIDGE_TOKEN</code> in <code>.env</code>.
            </div>
        <?php endif; ?>

        <div id="nhcxErrorAlert" class="alert alert-danger py-2 d-none mb-3"></div>

        <!-- KPI Summary Cards -->
        <div class="row g-2 mb-3" id="nhcxKpiRow">
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card nhcx-kpi-card active-bucket h-100 bg-light" data-bucket="all">
                    <div class="card-body py-2 px-3">
                        <div class="small text-muted fw-semibold">All Active</div>
                        <div class="fs-4 fw-bold text-dark" id="kpi_total_cases">—</div>
                        <div class="text-muted" style="font-size:11px;">
                            PMJAY: <span id="kpi_pmjay_count">0</span> &middot; TPA: <span id="kpi_private_count">0</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card nhcx-kpi-card h-100" data-bucket="processing" style="background:#eff6ff;">
                    <div class="card-body py-2 px-3">
                        <div class="small text-primary fw-semibold">Being Processed</div>
                        <div class="fs-4 fw-bold text-primary" id="kpi_processing_submitted">—</div>
                        <div class="text-muted" style="font-size:11px;">Submitted to insurer</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card nhcx-kpi-card h-100" data-bucket="under_review" style="background:#fff7ed;">
                    <div class="card-body py-2 px-3">
                        <div class="small fw-semibold" style="color:#c2410c;">Under Review</div>
                        <div class="fs-4 fw-bold" style="color:#ea580c;" id="kpi_under_review">—</div>
                        <div class="text-muted" style="font-size:11px;">Insurer medical review</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card nhcx-kpi-card h-100" id="nhcxQueriesKpiCard" data-bucket="queries" style="background:#fef2f2;">
                    <div class="card-body py-2 px-3">
                        <div class="d-flex justify-content-between align-items-center gap-1">
                            <span class="small text-danger fw-semibold">Queries Pending</span>
                            <span class="badge bg-danger d-none" id="kpi_queries_action_badge" style="font-size:10px;">Action Needed</span>
                        </div>
                        <div class="fs-4 fw-bold text-danger" id="kpi_queries_pending">—</div>
                        <div class="text-muted" style="font-size:11px;">Docs / clarification needed</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card nhcx-kpi-card h-100" data-bucket="approved" style="background:#f0fdf4;">
                    <div class="card-body py-2 px-3">
                        <div class="small text-success fw-semibold">Approved</div>
                        <div class="fs-4 fw-bold text-success" id="kpi_approved">—</div>
                        <div class="text-muted" style="font-size:11px;">Cleared by insurer</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card nhcx-kpi-card h-100" data-bucket="settled" style="background:#ecfeff;">
                    <div class="card-body py-2 px-3">
                        <div class="small fw-semibold" style="color:#0e7490;">Settled / Paid</div>
                        <div class="fs-4 fw-bold" style="color:#0891b2;" id="kpi_settled_paid">—</div>
                        <div class="text-muted" style="font-size:11px;">Payment received</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters Toolbar -->
        <div class="row g-2 align-items-center mb-3">
            <div class="col-md-auto">
                <div class="btn-group btn-group-sm" role="group" id="nhcxSchemeGroup">
                    <button type="button" class="btn btn-outline-primary active" data-scheme="ALL">All Schemes</button>
                    <button type="button" class="btn btn-outline-primary" data-scheme="PMJAY">PMJAY</button>
                    <button type="button" class="btn btn-outline-primary" data-scheme="PRIVATE">Private TPA</button>
                </div>
            </div>
            <div class="col-md-auto">
                <div class="btn-group btn-group-sm" role="group" id="nhcxExtraBucketGroup">
                    <button type="button" class="btn btn-outline-secondary" data-bucket="ready">Ready to Claim (<span id="kpi_ready_to_claim">0</span>)</button>
                    <button type="button" class="btn btn-outline-secondary" data-bucket="rejected">Rejected</button>
                </div>
            </div>
            <div class="col-md">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" class="form-control" id="nhcxSearchInput"
                           placeholder="Search by Patient Name, UHID, IPD No., Mobile, ABHA, or Claim Ref...">
                    <button type="button" class="btn btn-outline-secondary" id="nhcxClearSearch" title="Clear search">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-auto">
                <span class="badge bg-secondary-subtle text-dark border" id="nhcxMatchCount">0 cases</span>
            </div>
        </div>

        <!-- Live Cases Table -->
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0" style="font-size:13px;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:190px;">Patient &amp; IDs</th>
                        <th style="min-width:170px;">Scheme / Payer / Claim</th>
                        <th style="min-width:120px;">Status</th>
                        <th style="min-width:300px;">What to Tell Patient / Family</th>
                        <th class="text-end" style="min-width:165px;">Amounts (&#8377;)</th>
                        <th style="min-width:125px;">Updated</th>
                    </tr>
                </thead>
                <tbody id="nhcxCasesBody">
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                            Loading live claim statuses from ABDM Bridge...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Live Toast Stack -->
<div id="nhcxToastContainer" aria-live="polite" aria-atomic="true"></div>

<script>
(function () {
    'use strict';

    // Clear any prior auto-refresh timer when view is reloaded via load_form()
    if (window.__nhcxReceptionTimer) {
        clearInterval(window.__nhcxReceptionTimer);
        window.__nhcxReceptionTimer = null;
    }

    var STORAGE_KEY = 'hmis_nhcx_last_seen_at';
    var endpoint = '<?= esc($statusJsonUrl, 'js') ?>';
    var state = {
        scheme: 'ALL',
        bucket: 'all',
        q: ''
    };
    var searchDebounce = null;
    var activeRequest = null;

    // Poll diff tracking for Live Toasts + Row Highlights
    var hasInitialPoll = false;
    var lastMaxEventId = 0;
    var prevClaimStatusMap = {};
    var lastGeneratedAt = '';
    var lastSummary = {};
    var lastRecentUpdates = [];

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
        var n = Number(val || 0);
        if (isNaN(n)) n = 0;
        return '₹' + n.toLocaleString('en-IN', { maximumFractionDigits: 2 });
    }

    function getLastSeenAt() {
        try {
            return localStorage.getItem(STORAGE_KEY) || '';
        } catch (e) {
            return '';
        }
    }

    function setLastSeenAt(ts) {
        if (!ts) return;
        try {
            localStorage.setItem(STORAGE_KEY, String(ts));
        } catch (e) {}
    }

    function normalizeSeverity(sev, eventName) {
        var s = String(sev || '').toLowerCase();
        var e = String(eventName || '').toLowerCase();
        if (e === 'nhcx.query.received') return 'warning';
        if (s === 'warning' || s === 'success' || s === 'danger' || s === 'info') return s;
        if (e.indexOf('payment') !== -1 || e.indexOf('approved') !== -1) return 'success';
        return 'info';
    }

    function severityIcon(sev) {
        if (sev === 'warning') return '<i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>';
        if (sev === 'success') return '<i class="bi bi-check-circle-fill text-success me-1"></i>';
        if (sev === 'danger')  return '<i class="bi bi-x-circle-fill text-danger me-1"></i>';
        return '<i class="bi bi-info-circle-fill text-primary me-1"></i>';
    }

    function claimRowKey(c) {
        if (c && c.claim_id !== undefined && c.claim_id !== null && String(c.claim_id) !== '') {
            return 'id:' + String(c.claim_id);
        }
        if (c && c.claim_no) {
            return 'no:' + String(c.claim_no);
        }
        return '';
    }

    function isPaymentInitiated(c) {
        if (!c) return false;
        var stage = String(c.stage || '').toLowerCase();
        var subStage = String(c.sub_stage || '').toLowerCase();
        var payStatus = String(c.payment_status || '').toLowerCase();
        var initAmt = Number(c.initiated_amount || 0);
        var paidAmt = Number(c.paid_amount || 0);
        if (paidAmt > 0 && c.utr_number) return false;
        return (stage === 'payment' && (subStage === 'noticed' || subStage === 'initiated'))
            || payStatus === 'initiated'
            || (initAmt > 0 && paidAmt <= 0);
    }

    function isPaymentSettled(c) {
        if (!c) return false;
        var payStatus = String(c.payment_status || '').toLowerCase();
        var bucket = String(c.bucket || '').toLowerCase();
        var paidAmt = Number(c.paid_amount || 0);
        return (paidAmt > 0 && (Boolean(c.utr_number) || payStatus === 'cleared' || payStatus === 'settled' || payStatus === 'paid' || bucket === 'settled'));
    }

    function bucketBadge(bucket, status, c) {
        if (isPaymentInitiated(c)) {
            return '<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Payment Initiated</span>';
        }
        if (isPaymentSettled(c)) {
            return '<span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i>Settled / Paid</span>';
        }

        var claimedAmt = Number((c && c.claimed_amount) || 0);
        var approvedAmt = Number((c && c.approved_amount) || 0);
        var b = String(bucket || '').toLowerCase();
        var stLow = String(status || '').toLowerCase();
        var isPartialApproval = (claimedAmt > 0 && approvedAmt > 0 && (claimedAmt - approvedAmt) > 0.01) && (b === 'approved' || stLow.indexOf('approv') !== -1);
        if (isPartialApproval) {
            var pLbl = stLow.indexOf('preauth') !== -1 ? 'Pre-Auth Partially Approved' : 'Partially Approved';
            return '<span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle-fill me-1"></i>' + esc(pLbl) + '</span>';
        }

        var label = String(status || bucket || 'pending').replace(/_/g, ' ');
        label = label.charAt(0).toUpperCase() + label.slice(1);

        var cls = 'bg-secondary';
        if (b === 'approved') cls = 'bg-success';
        else if (b === 'settled') cls = 'bg-info text-dark';
        else if (b === 'queries') cls = 'bg-danger';
        else if (b === 'under_review') cls = 'bg-warning text-dark';
        else if (b === 'processing') cls = 'bg-primary';
        else if (b === 'ready') cls = 'bg-dark';
        else if (b === 'rejected') cls = 'bg-secondary';

        return '<span class="badge ' + cls + '">' + esc(label) + '</span>';
    }

    function schemeBadge(schemeCode) {
        var s = String(schemeCode || '').toUpperCase();
        if (s === 'PMJAY') {
            return '<span class="badge bg-success-subtle text-success border border-success-subtle">PMJAY</span>';
        }
        return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">' + esc(s || 'PRIVATE') + '</span>';
    }

    function setBucketActive(bucket) {
        state.bucket = bucket;
        document.querySelectorAll('#nhcxKpiRow .nhcx-kpi-card').forEach(function (card) {
            card.classList.toggle('active-bucket', card.getAttribute('data-bucket') === bucket);
        });
        document.querySelectorAll('#nhcxExtraBucketGroup button').forEach(function (btn) {
            btn.classList.toggle('active', btn.getAttribute('data-bucket') === bucket);
        });
    }

    function showToast(title, subtitle, severity) {
        var container = document.getElementById('nhcxToastContainer');
        if (!container) return;

        var sev = normalizeSeverity(severity, '');
        var el = document.createElement('div');
        el.className = 'nhcx-toast sev-' + sev;
        el.innerHTML =
            '<div class="d-flex justify-content-between align-items-start gap-2">' +
                '<div>' +
                    '<div class="fw-bold text-dark">' + severityIcon(sev) + esc(title) + '</div>' +
                    (subtitle ? '<div class="small text-muted mt-1">' + esc(subtitle) + '</div>' : '') +
                '</div>' +
                '<button type="button" class="btn-close btn-close-sm" style="font-size:10px;" aria-label="Close"></button>' +
            '</div>';

        var closeBtn = el.querySelector('.btn-close');
        var removeToast = function () {
            el.style.opacity = '0';
            el.style.transform = 'translateX(16px)';
            setTimeout(function () {
                if (el.parentNode) el.parentNode.removeChild(el);
            }, 250);
        };
        if (closeBtn) closeBtn.addEventListener('click', removeToast);

        container.appendChild(el);
        // Keep max 4 toasts visible
        while (container.children.length > 4) {
            container.removeChild(container.firstChild);
        }
        setTimeout(removeToast, 8000);
    }

    function renderSummary(summary) {
        summary = summary || {};
        lastSummary = summary;
        var map = {
            kpi_total_cases: summary.total_cases,
            kpi_processing_submitted: summary.processing_submitted,
            kpi_under_review: summary.under_review,
            kpi_queries_pending: summary.queries_pending,
            kpi_approved: summary.approved,
            kpi_settled_paid: summary.settled_paid,
            kpi_pmjay_count: summary.pmjay_count,
            kpi_private_count: summary.private_count,
            kpi_ready_to_claim: summary.ready_to_claim
        };
        Object.keys(map).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.textContent = (map[id] !== undefined && map[id] !== null) ? String(map[id]) : '0';
        });

        // High-Priority Query Alert
        var qCount = Number(summary.queries_pending || 0);
        var qCard  = document.getElementById('nhcxQueriesKpiCard');
        var qBadge = document.getElementById('kpi_queries_action_badge');
        if (qCard) qCard.classList.toggle('nhcx-query-alert', qCount > 0);
        if (qBadge) qBadge.classList.toggle('d-none', qCount <= 0);
    }

    function renderNotifications(unreadCount, recentUpdates) {
        var badge = document.getElementById('nhcxUnreadBadge');
        var list  = document.getElementById('nhcxNotifList');
        var count = Number(unreadCount || 0);
        lastRecentUpdates = Array.isArray(recentUpdates) ? recentUpdates : [];

        if (badge) {
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.classList.remove('d-none');
            } else {
                badge.textContent = '0';
                badge.classList.add('d-none');
            }
        }

        if (!list) return;
        if (lastRecentUpdates.length === 0) {
            list.innerHTML = '<div class="text-center text-muted small py-4">No recent claim updates.</div>';
            return;
        }

        list.innerHTML = lastRecentUpdates.map(function (u) {
            var sev = normalizeSeverity(u.severity, u.event);
            var isNewCls = u.is_new ? ' is-new' : '';
            var metaParts = [];
            if (u.patient_name) metaParts.push('<strong>' + esc(u.patient_name) + '</strong>');
            if (u.claim_no) metaParts.push('<code>' + esc(u.claim_no) + '</code>');
            if (u.scheme_code) metaParts.push('<span class="badge bg-light text-dark border" style="font-size:10px;">' + esc(u.scheme_code) + '</span>');

            return '<div class="nhcx-notif-item sev-' + esc(sev) + isNewCls + '">' +
                '<div class="d-flex justify-content-between align-items-start gap-2">' +
                    '<div class="fw-semibold text-dark">' +
                        severityIcon(sev) + esc(u.title || u.event || 'Claim Update') +
                        (u.is_new ? ' <span class="badge bg-danger ms-1" style="font-size:9.5px;">NEW</span>' : '') +
                    '</div>' +
                    '<span class="text-muted text-nowrap" style="font-size:11px;">' + esc(u.created_at || '') + '</span>' +
                '</div>' +
                (metaParts.length ? '<div class="mt-1" style="font-size:12px;">' + metaParts.join(' &middot; ') + '</div>' : '') +
                (u.message ? '<div class="text-muted mt-1" style="font-size:12px;">' + esc(u.message) + '</div>' : '') +
            '</div>';
        }).join('');
    }

    function markAllAsRead() {
        var ts = lastGeneratedAt || new Date().toISOString().slice(0, 19).replace('T', ' ');
        setLastSeenAt(ts);

        var badge = document.getElementById('nhcxUnreadBadge');
        if (badge) {
            badge.textContent = '0';
            badge.classList.add('d-none');
        }

        if (Array.isArray(lastRecentUpdates) && lastRecentUpdates.length > 0) {
            lastRecentUpdates = lastRecentUpdates.map(function (u) {
                var copy = Object.assign({}, u);
                copy.is_new = false;
                return copy;
            });
            renderNotifications(0, lastRecentUpdates);
        }

        if (typeof window.updateNhcxSidebarBadge === 'function') {
            window.updateNhcxSidebarBadge({
                unread_count: 0,
                summary: lastSummary
            });
        }
    }

    function renderCases(cases, highlightKeys) {
        var tbody = document.getElementById('nhcxCasesBody');
        var countEl = document.getElementById('nhcxMatchCount');
        if (!tbody) return;

        cases = Array.isArray(cases) ? cases : [];
        highlightKeys = highlightKeys || {};
        if (countEl) countEl.textContent = cases.length + (cases.length === 1 ? ' case' : ' cases');

        if (cases.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No matching claims found for the current filters.</td></tr>';
            return;
        }

        var html = cases.map(function (c) {
            var b = String(c.bucket || 'processing').toLowerCase();
            var rowKey = claimRowKey(c);
            var isHighlighted = rowKey !== '' && !!highlightKeys[rowKey];

            var patientHtml =
                '<div class="fw-bold text-dark">' + esc(c.patient_name || 'Unknown Patient') + '</div>' +
                '<div class="small text-muted">' +
                    (c.uhid ? 'UHID: <strong>' + esc(c.uhid) + '</strong>' : '') +
                    (c.ipd_no ? (c.uhid ? ' &middot; ' : '') + 'IPD: <strong class="text-primary">' + esc(c.ipd_no) + '</strong>' : '') +
                '</div>' +
                (c.abha_number ? '<div class="text-muted" style="font-size:11px;">ABHA: ' + esc(c.abha_number) + '</div>' : '');

            var schemeHtml =
                '<div class="mb-1">' + schemeBadge(c.scheme_code) +
                    (c.claim_no ? ' <code class="small ms-1">' + esc(c.claim_no) + '</code>' : '') +
                '</div>' +
                '<div class="small text-muted">' + esc(c.payer_name || '—') + '</div>';

            var payInit = isPaymentInitiated(c);
            var paySettled = isPaymentSettled(c);
            var claimedAmt = Number(c.claimed_amount || 0);
            var approvedAmt = Number(c.approved_amount || 0);
            var initiatedAmt = Number(c.initiated_amount || 0);
            var paidAmt = Number(c.paid_amount || 0);
            var tdsAmt = Number(c.tds_amount || 0);
            var dedAmt = Number(c.deduction_amount || 0);
            var utrNo = String(c.utr_number || '').trim();
            var payDate = String(c.payment_date || '').trim();
            var payDisp = String(c.payment_disposition || '').trim();
            var computedBal = approvedAmt > 0
                ? Math.max(0, approvedAmt - paidAmt - tdsAmt - dedAmt)
                : Number(c.balance_amount || 0);
            var patientPayable = (claimedAmt > 0 && approvedAmt > 0 && (claimedAmt - approvedAmt) > 0.01)
                ? (claimedAmt - approvedAmt)
                : 0;
            var isPartialApproval = patientPayable > 0 && (b === 'approved' || String(c.status || '').toLowerCase().indexOf('approv') !== -1);

            var guidanceTitle = c.patient_facing_status || 'Status update in progress.';
            var guidanceSub = c.action_for_reception || '';
            if (payInit) {
                var initDispAmt = initiatedAmt > 0 ? initiatedAmt : Math.max(0, approvedAmt - tdsAmt - dedAmt);
                guidanceTitle = 'Insurer has initiated ' + fmtMoney(initDispAmt) +
                    (tdsAmt > 0 ? ' (TDS ' + fmtMoney(tdsAmt) + ')' : '') +
                    '; waiting for bank UTR confirmation.';
                if (payDisp) guidanceSub = payDisp;
                if (patientPayable > 0) {
                    guidanceSub = (guidanceSub ? guidanceSub + ' · ' : '') + 'Collect ' + fmtMoney(patientPayable) + ' patient balance before clearance.';
                }
            } else if (paySettled) {
                guidanceTitle = 'Payment of ' + fmtMoney(paidAmt) + ' settled by insurer' +
                    (utrNo ? ' (UTR: ' + utrNo + ')' : '') +
                    (payDate ? ' on ' + payDate : '') + '.';
                if (payDisp) guidanceSub = payDisp;
                if (patientPayable > 0) {
                    guidanceSub = (guidanceSub ? guidanceSub + ' · ' : '') + 'Patient share / shortfall: ' + fmtMoney(patientPayable) + '.';
                }
            } else if (isPartialApproval) {
                guidanceTitle = 'Partially approved by insurer for ' + fmtMoney(approvedAmt) + ' (out of ' + fmtMoney(claimedAmt) + ').';
                guidanceSub = 'Collect ' + fmtMoney(patientPayable) + ' from Patient / Family before discharge / clearance.';
            }

            var guidanceBucket = payInit ? 'under_review' : (paySettled ? 'settled' : (isPartialApproval ? 'under_review' : b));
            var guidanceHtml =
                '<div class="nhcx-guidance-box bucket-' + esc(guidanceBucket) + '">' +
                    '<div class="fw-semibold text-dark">' + esc(guidanceTitle) + '</div>' +
                    (guidanceSub
                        ? '<div class="' + (patientPayable > 0 ? 'text-warning-emphasis fw-semibold' : 'text-muted') + ' mt-1"><i class="bi ' + (patientPayable > 0 ? 'bi-cash-coin' : 'bi-chat-left-text') + ' me-1"></i>' + esc(guidanceSub) + '</div>'
                        : '') +
                '</div>';

            var amountsHtml =
                '<div class="small">' +
                    '<div>Claimed: <strong>' + fmtMoney(claimedAmt) + '</strong></div>' +
                    (approvedAmt > 0 ? '<div class="text-success">Approved: <strong>' + fmtMoney(approvedAmt) + '</strong></div>' : '') +
                    (patientPayable > 0 ? '<div class="text-warning-emphasis fw-bold">Patient Due: ' + fmtMoney(patientPayable) + '</div>' : '') +
                    (tdsAmt > 0 ? '<div class="text-muted">TDS: <strong>' + fmtMoney(tdsAmt) + '</strong></div>' : '') +
                    (dedAmt > 0 ? '<div class="text-muted">Deduction: <strong>' + fmtMoney(dedAmt) + '</strong></div>' : '') +
                    (initiatedAmt > 0 && paidAmt <= 0
                        ? '<div class="text-warning-emphasis fw-semibold">Initiated: ' + fmtMoney(initiatedAmt) + ' <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size:10px;">Awaiting UTR</span></div>'
                        : '') +
                    (paidAmt > 0
                        ? '<div class="text-success fw-semibold">Paid: ' + fmtMoney(paidAmt) +
                            (utrNo ? '<div class="text-muted font-monospace" style="font-size:10.5px;">UTR: ' + esc(utrNo) + '</div>' : '') +
                          '</div>'
                        : '') +
                    (computedBal > 0
                        ? '<div class="text-danger">Bal: <strong>' + fmtMoney(computedBal) + '</strong></div>'
                        : '') +
                '</div>';

            return '<tr data-claim-key="' + esc(rowKey) + '"' + (isHighlighted ? ' class="nhcx-row-highlight"' : '') + '>' +
                '<td>' + patientHtml + '</td>' +
                '<td>' + schemeHtml + '</td>' +
                '<td>' + bucketBadge(c.bucket, c.status, c) + '</td>' +
                '<td>' + guidanceHtml + '</td>' +
                '<td class="text-end text-nowrap">' + amountsHtml + '</td>' +
                '<td class="small text-muted text-nowrap">' + esc(c.updated_at || '—') + '</td>' +
            '</tr>';
        }).join('');

        tbody.innerHTML = html;
    }

    function detectLiveChanges(cases, recentUpdates) {
        var highlightKeys = {};
        var newEvents = [];
        var maxEventId = lastMaxEventId;

        if (Array.isArray(recentUpdates)) {
            recentUpdates.forEach(function (u) {
                var eid = Number(u.event_id || 0);
                if (eid > maxEventId) maxEventId = eid;
                if (hasInitialPoll && eid > lastMaxEventId) {
                    newEvents.push(u);
                    if (u.claim_id !== undefined && u.claim_id !== null && String(u.claim_id) !== '') {
                        highlightKeys['id:' + String(u.claim_id)] = true;
                    }
                    if (u.claim_no) {
                        highlightKeys['no:' + String(u.claim_no)] = true;
                    }
                }
            });
        }

        var changedClaims = [];
        var nextStatusMap = {};
        if (Array.isArray(cases)) {
            cases.forEach(function (c) {
                var key = claimRowKey(c);
                if (!key) return;
                var st = String(c.status || '').toLowerCase();
                nextStatusMap[key] = st;
                if (hasInitialPoll && prevClaimStatusMap[key] !== undefined && prevClaimStatusMap[key] !== st) {
                    highlightKeys[key] = true;
                    changedClaims.push(c);
                }
            });
        }

        // Emit toasts on subsequent polls (not on initial page load)
        if (hasInitialPoll) {
            var toastedClaims = {};
            newEvents.slice(0, 3).forEach(function (u) {
                var title = (u.title || 'Claim Update') +
                    (u.patient_name ? ' — ' + u.patient_name : '') +
                    (u.claim_no ? ' (' + u.claim_no + ')' : '');
                showToast(title, u.message || '', normalizeSeverity(u.severity, u.event));
                if (u.claim_id) toastedClaims['id:' + String(u.claim_id)] = true;
                if (u.claim_no) toastedClaims['no:' + String(u.claim_no)] = true;
            });

            changedClaims.forEach(function (c) {
                var key = claimRowKey(c);
                if (toastedClaims[key]) return;
                var label = String(c.status || '').replace(/_/g, ' ');
                label = label.charAt(0).toUpperCase() + label.slice(1);
                var title = 'Status Updated (' + label + ') — ' + (c.patient_name || 'Patient') +
                    (c.claim_no ? ' (' + c.claim_no + ')' : '');
                var sev = (c.bucket === 'approved' || c.bucket === 'settled') ? 'success'
                    : (c.bucket === 'queries' ? 'warning' : 'info');
                showToast(title, c.patient_facing_status || '', sev);
            });
        }

        lastMaxEventId = maxEventId;
        prevClaimStatusMap = nextStatusMap;
        hasInitialPoll = true;

        return highlightKeys;
    }

    function fetchStatus(silent) {
        var board = document.getElementById('nhcxReceptionBoard');
        if (!board) {
            if (window.__nhcxReceptionTimer) {
                clearInterval(window.__nhcxReceptionTimer);
                window.__nhcxReceptionTimer = null;
            }
            return;
        }

        var errEl = document.getElementById('nhcxErrorAlert');
        var btn = document.getElementById('nhcxBtnRefresh');
        if (!silent && btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Refreshing...';
        }

        var params = new URLSearchParams({
            scheme: state.scheme,
            bucket: state.bucket,
            q: state.q
        });
        var since = getLastSeenAt();
        if (since) {
            params.set('since', since);
        }

        if (activeRequest && typeof activeRequest.abort === 'function') {
            activeRequest.abort();
        }
        activeRequest = new AbortController();

        fetch(endpoint + '?' + params.toString(), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin',
            signal: activeRequest.signal
        })
        .then(function (res) {
            return res.json().then(function (data) {
                return { ok: res.ok, status: res.status, data: data };
            });
        })
        .then(function (result) {
            if (!result.ok || (result.data && result.data.status === 'error')) {
                var msg = (result.data && result.data.message) ? result.data.message : ('Bridge returned HTTP ' + result.status);
                if (errEl) {
                    errEl.textContent = msg;
                    errEl.classList.remove('d-none');
                }
                if (!silent) {
                    var tbody = document.getElementById('nhcxCasesBody');
                    if (tbody) {
                        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">' + esc(msg) + '</td></tr>';
                    }
                }
                return;
            }

            if (errEl) errEl.classList.add('d-none');

            var payload = result.data || {};
            lastGeneratedAt = payload.generated_at || '';

            var cases = payload.cases || [];
            var recentUpdates = payload.recent_updates || [];
            var unreadCount = Number(payload.unread_count || 0);

            var highlightKeys = detectLiveChanges(cases, recentUpdates);
            renderSummary(payload.summary || {});
            renderNotifications(unreadCount, recentUpdates);
            renderCases(cases, highlightKeys);

            if (typeof window.updateNhcxSidebarBadge === 'function') {
                window.updateNhcxSidebarBadge(payload);
            }

            var updatedEl = document.getElementById('nhcxLastUpdated');
            if (updatedEl) {
                var ts = payload.generated_at || new Date().toLocaleTimeString();
                updatedEl.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i>Synced: ' + esc(ts);
            }
        })
        .catch(function (err) {
            if (err && err.name === 'AbortError') return;
            if (errEl) {
                errEl.textContent = 'Could not load live claim status. Check network or ABDM Bridge connectivity.';
                errEl.classList.remove('d-none');
            }
        })
        .finally(function () {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i>Refresh';
            }
        });
    }

    // Mark as read when clicking "Mark all as read" or opening the bell dropdown
    var btnMarkRead = document.getElementById('nhcxBtnMarkRead');
    if (btnMarkRead) {
        btnMarkRead.addEventListener('click', function (e) {
            e.preventDefault();
            markAllAsRead();
        });
    }

    var notifDropdown = document.getElementById('nhcxNotifDropdown');
    if (notifDropdown) {
        notifDropdown.addEventListener('shown.bs.dropdown', function () {
            // Update last_seen_at and clear unread badge when user views recent updates
            if (lastGeneratedAt) {
                setLastSeenAt(lastGeneratedAt);
            }
            var badge = document.getElementById('nhcxUnreadBadge');
            if (badge) {
                badge.textContent = '0';
                badge.classList.add('d-none');
            }
            if (typeof window.updateNhcxSidebarBadge === 'function') {
                window.updateNhcxSidebarBadge({
                    unread_count: 0,
                    summary: lastSummary
                });
            }
        });
    }

    // KPI card clicks
    document.querySelectorAll('#nhcxKpiRow .nhcx-kpi-card').forEach(function (card) {
        card.addEventListener('click', function () {
            setBucketActive(card.getAttribute('data-bucket') || 'all');
            fetchStatus(false);
        });
    });

    // Extra bucket pills (Ready / Rejected)
    document.querySelectorAll('#nhcxExtraBucketGroup button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = btn.getAttribute('data-bucket') || 'all';
            setBucketActive(state.bucket === target ? 'all' : target);
            fetchStatus(false);
        });
    });

    // Scheme filter buttons
    document.querySelectorAll('#nhcxSchemeGroup button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#nhcxSchemeGroup button').forEach(function (b) {
                b.classList.remove('active');
            });
            btn.classList.add('active');
            state.scheme = btn.getAttribute('data-scheme') || 'ALL';
            fetchStatus(false);
        });
    });

    // Debounced search
    var searchInput = document.getElementById('nhcxSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            state.q = searchInput.value.trim();
            clearTimeout(searchDebounce);
            searchDebounce = setTimeout(function () {
                fetchStatus(false);
            }, 300);
        });
    }

    var clearBtn = document.getElementById('nhcxClearSearch');
    if (clearBtn && searchInput) {
        clearBtn.addEventListener('click', function () {
            searchInput.value = '';
            state.q = '';
            fetchStatus(false);
        });
    }

    var refreshBtn = document.getElementById('nhcxBtnRefresh');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            fetchStatus(false);
        });
    }

    // Auto-refresh every 30s when enabled
    window.__nhcxReceptionTimer = setInterval(function () {
        var toggle = document.getElementById('nhcxAutoRefresh');
        if (toggle && toggle.checked) {
            fetchStatus(true);
        }
    }, 30000);

    // Initial fetch
    fetchStatus(false);
})();
</script>
