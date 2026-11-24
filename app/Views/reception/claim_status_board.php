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
                <div class="card nhcx-kpi-card h-100" data-bucket="queries" style="background:#fef2f2;">
                    <div class="card-body py-2 px-3">
                        <div class="small text-danger fw-semibold">Queries Pending</div>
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

<script>
(function () {
    'use strict';

    // Clear any prior auto-refresh timer when view is reloaded via load_form()
    if (window.__nhcxReceptionTimer) {
        clearInterval(window.__nhcxReceptionTimer);
        window.__nhcxReceptionTimer = null;
    }

    var endpoint = '<?= esc($statusJsonUrl, 'js') ?>';
    var state = {
        scheme: 'ALL',
        bucket: 'all',
        q: ''
    };
    var searchDebounce = null;
    var activeRequest = null;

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

    function bucketBadge(bucket, status) {
        var b = String(bucket || '').toLowerCase();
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

    function renderSummary(summary) {
        summary = summary || {};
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
    }

    function renderCases(cases) {
        var tbody = document.getElementById('nhcxCasesBody');
        var countEl = document.getElementById('nhcxMatchCount');
        if (!tbody) return;

        cases = Array.isArray(cases) ? cases : [];
        if (countEl) countEl.textContent = cases.length + (cases.length === 1 ? ' case' : ' cases');

        if (cases.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No matching claims found for the current filters.</td></tr>';
            return;
        }

        var html = cases.map(function (c) {
            var b = String(c.bucket || 'processing').toLowerCase();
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

            var guidanceHtml =
                '<div class="nhcx-guidance-box bucket-' + esc(b) + '">' +
                    '<div class="fw-semibold text-dark">' + esc(c.patient_facing_status || 'Status update in progress.') + '</div>' +
                    (c.action_for_reception
                        ? '<div class="text-muted mt-1"><i class="bi bi-chat-left-text me-1"></i>' + esc(c.action_for_reception) + '</div>'
                        : '') +
                '</div>';

            var amountsHtml =
                '<div class="small">' +
                    '<div>Claimed: <strong>' + fmtMoney(c.claimed_amount) + '</strong></div>' +
                    '<div class="text-success">Approved: <strong>' + fmtMoney(c.approved_amount) + '</strong></div>' +
                    '<div class="text-info-emphasis">Paid: <strong>' + fmtMoney(c.paid_amount) + '</strong></div>' +
                    (Number(c.balance_amount || 0) > 0
                        ? '<div class="text-danger">Bal: <strong>' + fmtMoney(c.balance_amount) + '</strong></div>'
                        : '') +
                '</div>';

            return '<tr>' +
                '<td>' + patientHtml + '</td>' +
                '<td>' + schemeHtml + '</td>' +
                '<td>' + bucketBadge(c.bucket, c.status) + '</td>' +
                '<td>' + guidanceHtml + '</td>' +
                '<td class="text-end text-nowrap">' + amountsHtml + '</td>' +
                '<td class="small text-muted text-nowrap">' + esc(c.updated_at || '—') + '</td>' +
            '</tr>';
        }).join('');

        tbody.innerHTML = html;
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
            renderSummary(result.data.summary || {});
            renderCases(result.data.cases || []);

            var updatedEl = document.getElementById('nhcxLastUpdated');
            if (updatedEl) {
                var ts = result.data.generated_at || new Date().toLocaleTimeString();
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
