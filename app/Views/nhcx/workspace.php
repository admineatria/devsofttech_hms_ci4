<?php
$workspaceApiUrl     = base_url('nhcx/api/workspace');
$caseApiBaseUrl      = base_url('nhcx/api/case');
$mapInsuranceApiUrl  = base_url('nhcx/api/insurance-masters/map');
$isConfigured        = $isConfigured ?? true;
$bridgeOrigin        = $bridgeOrigin ?? '';
$csrfTokenName       = csrf_token();
?>

<style>
    #nhcxWorkspaceRoot {
        font-size: 13.5px;
    }
    .nhcx-ws-tab-nav {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 10px;
    }
    .nhcx-ws-tab-btn {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        border-radius: 8px;
        padding: 6px 12px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.14s ease;
    }
    .nhcx-ws-tab-btn:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .nhcx-ws-tab-btn.active {
        background: #0d6efd;
        border-color: #0d6efd;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(13, 110, 253, 0.22);
    }
    .nhcx-ws-tab-btn .nhcx-tab-count {
        font-size: 11px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 999px;
        background: #e2e8f0;
        color: #1e293b;
    }
    .nhcx-ws-tab-btn.active .nhcx-tab-count {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }

    .nhcx-smart-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }
    .nhcx-smart-pill {
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        border-radius: 999px;
        padding: 3px 11px;
        font-size: 12px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.12s ease;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .nhcx-smart-pill:hover {
        background: #eef2ff;
        border-color: #818cf8;
        color: #3730a3;
    }
    .nhcx-smart-pill.active {
        background: #4f46e5;
        border-color: #4f46e5;
        color: #ffffff;
    }
    .nhcx-smart-pill .badge {
        font-size: 10.5px;
        border-radius: 999px;
    }

    .nhcx-ws-filter-bar {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 12px;
    }
    .nhcx-ws-filter-bar .form-label {
        font-size: 11.5px;
        line-height: 1.2;
    }
    .nhcx-ws-f-search { flex: 1 1 200px; min-width: 180px; }
    .nhcx-ws-f-status { flex: 0 0 138px; }
    .nhcx-ws-f-age    { flex: 0 0 128px; }
    .nhcx-ws-f-date   { flex: 0 0 132px; }
    .nhcx-ws-f-actions { flex: 0 0 auto; }

    .nhcx-ws-refresh-btn {
        padding-top: 0.25rem;
        padding-bottom: 0.25rem;
    }
    .nhcx-ws-sync-sep {
        width: 1px;
        height: 14px;
        background: rgba(255, 255, 255, 0.35);
        display: inline-block;
    }
    .nhcx-ws-sync-time {
        font-size: 11.5px;
        font-weight: 500;
        opacity: 0.95;
        white-space: nowrap;
    }
    .nhcx-ws-sync-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.55);
        display: inline-block;
        flex-shrink: 0;
    }
    .nhcx-ws-sync-dot.is-synced {
        background: #4ade80;
        box-shadow: 0 0 0 2px rgba(74, 222, 128, 0.28);
    }

    .nhcx-status-pill {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
    }
    .nhcx-age-meta {
        font-size: 11px;
        color: #64748b;
        margin-top: 2px;
        white-space: nowrap;
    }

    .nhcx-adm-pill {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.02em;
        white-space: nowrap;
        border: 1px solid transparent;
    }
    .nhcx-adm-not_admitted {
        background-color: #fef3c7;
        color: #92400e;
        border-color: #fde68a;
    }
    .nhcx-adm-planned {
        background-color: #e0e7ff;
        color: #3730a3;
        border-color: #c7d2fe;
    }
    .nhcx-adm-admitted {
        background-color: #dbeafe;
        color: #1e40af;
        border-color: #bfdbfe;
    }
    .nhcx-adm-discharged {
        background-color: #f1f5f9;
        color: #334155;
        border-color: #cbd5e1;
    }
    .nhcx-org-case-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 3px;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: 10.75px;
        font-weight: 600;
        background-color: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
        white-space: nowrap;
    }
    .nhcx-ws-table .nhcx-ws-create-org-case {
        font-size: 11.5px;
        padding: 0.22rem 0.48rem;
        line-height: 1.3;
    }

    .btn-nhcx-teal {
        background-color: #0d9488;
        border-color: #0d9488;
        color: #ffffff;
    }
    .btn-nhcx-teal:hover,
    .btn-nhcx-teal:focus {
        background-color: #0f766e;
        border-color: #0f766e;
        color: #ffffff;
    }

    .nhcx-ws-table {
        width: 100%;
        table-layout: auto;
    }
    .nhcx-ws-table th {
        font-size: 11.25px;
        text-transform: uppercase;
        letter-spacing: 0.02em;
        color: #475569;
        white-space: nowrap;
        background: #f8fafc;
        padding: 0.45rem 0.5rem;
    }
    .nhcx-ws-table td {
        font-size: 12.5px;
        vertical-align: middle;
        padding: 0.45rem 0.5rem;
        word-break: break-word;
    }
    .nhcx-ws-table .nhcx-cell-meta {
        font-size: 11px;
        color: #64748b;
        line-height: 1.3;
    }
    .nhcx-ws-table .nhcx-ws-primary-act {
        font-size: 11.75px;
        padding: 0.22rem 0.5rem;
        line-height: 1.3;
    }
    .nhcx-ws-table .nhcx-ws-quick-btns .btn {
        font-size: 11.5px;
        padding: 0.22rem 0.38rem;
        line-height: 1.3;
    }

    #nhcxWsToastStack {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 1095;
        display: flex;
        flex-direction: column;
        gap: 8px;
        max-width: 380px;
        width: calc(100vw - 40px);
        pointer-events: none;
    }
    .nhcx-ws-toast {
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
    .nhcx-ws-toast.sev-success { border-left-color: #198754; }
    .nhcx-ws-toast.sev-warning { border-left-color: #fd7e14; }
    .nhcx-ws-toast.sev-danger  { border-left-color: #dc3545; }
    .nhcx-ws-toast.sev-info    { border-left-color: #0d6efd; }
</style>

<div class="card border-0 shadow-sm" id="nhcxWorkspaceRoot">
    <?= csrf_field() ?>

    <!-- Header -->
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <div>
            <h5 class="mb-0 fw-bold text-primary">
                <i class="bi bi-hospital me-2"></i>NHCX / PMJAY Insurance Workspace
            </h5>
            <div class="small text-muted">
                Manage eligibility inquiries, pre-authorizations, enhancements, query responses, and final insurance claims.
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-success" id="nhcxWsBtnEligibility">
                <i class="bi bi-search me-1"></i>Find Policy / Check Eligibility
            </button>
            <div class="btn-group btn-group-sm" role="group" aria-label="Scheme Switcher" id="nhcxWsSchemeGroup">
                <button type="button" class="btn btn-outline-primary active" data-scheme="ALL">ALL</button>
                <button type="button" class="btn btn-outline-primary" data-scheme="PMJAY">PMJAY</button>
                <button type="button" class="btn btn-outline-primary" data-scheme="PRIVATE">PRIVATE</button>
            </div>
            <button type="button" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-2 nhcx-ws-refresh-btn" id="nhcxWsBtnRefresh" title="Refresh workspace">
                <span class="d-inline-flex align-items-center gap-1" id="nhcxWsRefreshLabel">
                    <i class="bi bi-arrow-clockwise"></i><span>Refresh</span>
                </span>
                <span class="nhcx-ws-sync-sep" aria-hidden="true"></span>
                <span class="d-inline-flex align-items-center gap-1 nhcx-ws-sync-time" id="nhcxWsLastSynced">
                    <span class="nhcx-ws-sync-dot"></span><span>Not loaded</span>
                </span>
            </button>
        </div>
    </div>

    <div class="card-body">
        <?php if (! $isConfigured): ?>
            <div class="alert alert-warning py-2 mb-3">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <strong>ABDM Bridge API Token is not configured.</strong>
                Configure <code>EATRIA_BRIDGE_URL</code> and <code>EATRIA_BRIDGE_TOKEN</code> in <em>Admin &rarr; ABDM Gateway Settings</em> or <code>.env</code>.
            </div>
        <?php endif; ?>

        <div id="nhcxWsErrorAlert" class="alert alert-danger py-2 d-none mb-3"></div>

        <!-- 5 Stage Tabs -->
        <div class="nhcx-ws-tab-nav mb-3" id="nhcxWsStageTabs" role="tablist">
            <button type="button" class="nhcx-ws-tab-btn active" data-filter="all" role="tab">
                <span>All</span>
                <span class="nhcx-tab-count" id="nhcxCount_all">0</span>
            </button>
            <button type="button" class="nhcx-ws-tab-btn" data-filter="eligible" role="tab">
                <span>Eligible (Inquiry)</span>
                <span class="nhcx-tab-count" id="nhcxCount_eligible">0</span>
            </button>
            <button type="button" class="nhcx-ws-tab-btn" data-filter="preauth" role="tab">
                <span>Pre-Authorization</span>
                <span class="nhcx-tab-count" id="nhcxCount_preauth">0</span>
            </button>
            <button type="button" class="nhcx-ws-tab-btn" data-filter="ready" role="tab"
                    title="Shows cases where Pre-Authorization is approved AND the patient is discharged">
                <span>Ready to Claim</span>
                <span class="nhcx-tab-count" id="nhcxCount_ready">0</span>
            </button>
            <button type="button" class="nhcx-ws-tab-btn" data-filter="claims" role="tab">
                <span>Claims</span>
                <span class="nhcx-tab-count" id="nhcxCount_claims">0</span>
            </button>
        </div>

        <!-- Ready to Claim contextual note -->
        <div id="nhcxWsReadyNotice" class="alert alert-info py-2 px-3 small d-none mb-3">
            <i class="bi bi-info-circle-fill me-1"></i>
            <strong>Ready to Claim:</strong> Displays cases where Pre-Authorization is <strong>approved</strong> and the patient has been <strong>discharged</strong>.
        </div>

        <!-- Smart Filter Pills -->
        <div class="nhcx-smart-pills mb-3 d-none" id="nhcxWsSmartPills"></div>

        <!-- Filter Bar -->
        <div class="nhcx-ws-filter-bar mb-3">
            <div class="d-flex flex-wrap flex-xl-nowrap align-items-end gap-2">
                <div class="nhcx-ws-f-search">
                    <label for="nhcxWsSearch" class="form-label fw-semibold mb-1 text-muted">Search</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" class="form-control" id="nhcxWsSearch"
                               placeholder="Patient, UHID, ABHA, Claim/Ref No, Policy...">
                        <button type="button" class="btn btn-outline-secondary" id="nhcxWsClearSearch" title="Clear search">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>

                <div class="nhcx-ws-f-status">
                    <label for="nhcxWsStatus" class="form-label fw-semibold mb-1 text-muted">Status</label>
                    <select class="form-select form-select-sm" id="nhcxWsStatus">
                        <option value="">All Statuses</option>
                        <option value="draft">Draft</option>
                        <option value="submitted">Submitted</option>
                        <option value="under_review">Under Review</option>
                        <option value="queried">Queried</option>
                        <option value="approved">Approved</option>
                        <option value="partially_approved">Partially Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="settled">Settled / Paid</option>
                        <option value="error">Error</option>
                    </select>
                </div>

                <div class="nhcx-ws-f-age">
                    <label class="form-label fw-semibold mb-1 text-muted">Age (Days)</label>
                    <div class="input-group input-group-sm">
                        <select class="form-select" id="nhcxWsAgeOp" style="max-width: 56px;" aria-label="Age operator">
                            <option value="gt">&gt;</option>
                            <option value="lt">&lt;</option>
                        </select>
                        <input type="number" min="0" step="1" class="form-control" id="nhcxWsAgeDays" placeholder="Days">
                    </div>
                </div>

                <div class="nhcx-ws-f-date">
                    <label for="nhcxWsDateFrom" class="form-label fw-semibold mb-1 text-muted">Date From</label>
                    <input type="date" class="form-control form-control-sm" id="nhcxWsDateFrom">
                </div>

                <div class="nhcx-ws-f-date">
                    <label for="nhcxWsDateTo" class="form-label fw-semibold mb-1 text-muted">Date To</label>
                    <input type="date" class="form-control form-control-sm" id="nhcxWsDateTo">
                </div>

                <div class="nhcx-ws-f-actions d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" id="nhcxWsBtnReset">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                    </button>
                    <span class="badge bg-secondary-subtle text-dark border text-nowrap py-2 px-2" id="nhcxWsRowCount">0 cases</span>
                </div>
            </div>
        </div>

        <!-- Cases Table -->
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0 nhcx-ws-table">
                <thead>
                    <tr>
                        <th style="width: 34px;" class="text-center">#</th>
                        <th style="width: 17%;">Patient</th>
                        <th style="width: 13%;">Ref. No &amp; Date</th>
                        <th style="width: 17%;">Scheme / Payer &amp; Policy</th>
                        <th style="width: 9%;" class="text-end">Amount (&#8377;)</th>
                        <th style="width: 13%;">Status</th>
                        <th style="width: 12%;">Admission</th>
                        <th style="width: 16%;">Action</th>
                    </tr>
                </thead>
                <tbody id="nhcxWsTableBody">
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                            Loading NHCX / PMJAY Insurance Workspace...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Insurer Settlement & Org Case Closure Confirmation Modal -->
<div class="modal fade" id="nhcxSettlementModal" tabindex="-1" aria-labelledby="nhcxSettlementModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header py-2 bg-success-subtle">
                <h6 class="modal-title fw-bold text-success-emphasis" id="nhcxSettlementModalLabel">
                    <i class="bi bi-bank2 me-1"></i>Post Insurer Settlement &amp; Close Org Case
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small">
                <div id="nhcxSettleSummary" class="p-2 bg-light rounded border mb-2"></div>
                <div class="text-muted" style="font-size:11.5px;">
                    This will record the insurer receipt (Paid Amount, TDS, Deductions, UTR &amp; Payment Date) into HMIS Organization &amp; IPD billing records and mark <code>organization_case_master.status = 1</code> (Closed/Settled).
                </div>
                <div id="nhcxSettleError" class="alert alert-danger py-1 px-2 mt-2 mb-0 d-none small"></div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-success" id="nhcxSettleConfirmBtn">
                    <i class="bi bi-check2-circle me-1"></i>Confirm &amp; Close Org Case
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Discard Confirmation Modal -->
<div class="modal fade" id="nhcxDiscardModal" tabindex="-1" aria-labelledby="nhcxDiscardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2 bg-danger-subtle">
                <h6 class="modal-title fw-bold text-danger" id="nhcxDiscardModalLabel">
                    <i class="bi bi-trash3 me-1"></i>Discard Eligible Case
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small">
                <p class="mb-1">Are you sure you want to discard this unsubmitted eligible case?</p>
                <div class="fw-semibold text-dark" id="nhcxDiscardPatientLabel"></div>
                <div class="text-muted mt-1" style="font-size: 11.5px;">This removes the draft/inquiry case from the active workspace.</div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-danger" id="nhcxDiscardConfirmBtn">
                    <i class="bi bi-trash3 me-1"></i>Discard
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Map NHCX Payer to HMIS Insurance Master Modal -->
<div class="modal fade" id="nhcxMapPayerModal" tabindex="-1" aria-labelledby="nhcxMapPayerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2 bg-primary-subtle">
                <h6 class="modal-title fw-bold text-primary" id="nhcxMapPayerModalLabel">
                    <i class="bi bi-link-45deg me-1"></i>Map NHCX Payer to HMIS Insurance Master
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small">
                <div class="alert alert-info py-2 px-3 mb-3">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    This NHCX payer is not yet linked to an HMIS Insurance Master (<code>hc_insurance</code>). Select the matching HMIS insurer once to save the mapping and create the Org. IPD Case.
                </div>
                <div class="border rounded p-2 bg-light mb-3">
                    <div class="row g-1">
                        <div class="col-6">
                            <span class="text-muted">NHCX Payer Name:</span>
                            <div class="fw-semibold text-dark" id="nhcxMapPayerName">—</div>
                        </div>
                        <div class="col-6">
                            <span class="text-muted">Scheme:</span>
                            <div class="fw-semibold text-dark" id="nhcxMapPayerScheme">—</div>
                        </div>
                        <div class="col-6 mt-1">
                            <span class="text-muted">Payer ID:</span>
                            <div><code id="nhcxMapPayerId">—</code></div>
                        </div>
                        <div class="col-6 mt-1">
                            <span class="text-muted">Processing ID:</span>
                            <div><code id="nhcxMapProcessingId">—</code></div>
                        </div>
                    </div>
                </div>
                <div class="mb-2">
                    <label for="nhcxMapPayerSelect" class="form-label fw-semibold">HMIS Insurance Master (<code>hc_insurance</code>) <span class="text-danger">*</span></label>
                    <select class="form-select form-select-sm" id="nhcxMapPayerSelect">
                        <option value="">-- Select HMIS Insurance Master --</option>
                    </select>
                </div>
                <div id="nhcxMapPayerError" class="alert alert-danger py-2 px-3 d-none mb-0 mt-2"></div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-success" id="nhcxMapPayerSubmitBtn">
                    <i class="bi bi-check2-circle me-1"></i>Save Mapping &amp; Create Org. Case
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toast Stack -->
<div id="nhcxWsToastStack" aria-live="polite" aria-atomic="true"></div>

<script>
(function () {
    'use strict';

    var WORKSPACE_API = '<?= esc($workspaceApiUrl, 'js') ?>';
    var CASE_API_BASE = '<?= esc($caseApiBaseUrl, 'js') ?>';
    var MAP_INSURANCE_API = '<?= esc($mapInsuranceApiUrl, 'js') ?>';
    var CSRF_TOKEN_NAME = '<?= esc($csrfTokenName, 'js') ?>';

    var state = {
        scheme: 'ALL',
        filter: 'all',
        q: '',
        status: '',
        smart: '',
        age_op: 'gt',
        age_days: '',
        date_from: '',
        date_to: ''
    };

    var searchDebounce = null;
    var activeController = null;
    var pendingDiscardId = null;
    var pendingOrgCaseMap = null;
    var rowsByCaseId = {};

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

    function readCookie(name) {
        if (!document.cookie) return '';
        var parts = document.cookie.split(';');
        for (var i = 0; i < parts.length; i++) {
            var c = parts[i].trim();
            if (c.indexOf(name + '=') === 0) {
                return decodeURIComponent(c.substring(name.length + 1));
            }
        }
        return '';
    }

    function getCsrfToken() {
        var root = document.getElementById('nhcxWorkspaceRoot');
        if (root) {
            var inp = root.querySelector('input[name="' + CSRF_TOKEN_NAME + '"]');
            if (inp && inp.value) return inp.value;
        }
        if (window.CSRF_GUARD && typeof window.CSRF_GUARD.getToken === 'function') {
            var t = window.CSRF_GUARD.getToken();
            if (t) return t;
        }
        var meta = document.querySelector('meta[name="csrf-token"]') ||
                   document.querySelector('meta[name="X-CSRF-TOKEN"]') ||
                   document.querySelector('meta[name="csrf-hash"]');
        if (meta && meta.getAttribute('content')) return meta.getAttribute('content');
        return readCookie('csrf_cookie_name') || readCookie(CSRF_TOKEN_NAME) || '';
    }

    function syncCsrfToken(newToken) {
        if (!newToken || typeof newToken !== 'string') return;
        var inputs = document.querySelectorAll('input[name="' + CSRF_TOKEN_NAME + '"]');
        for (var i = 0; i < inputs.length; i++) {
            inputs[i].value = newToken;
        }
        if (typeof window.updateCsrfToken === 'function') {
            window.updateCsrfToken(newToken);
        }
    }

    function showToast(title, subtitle, severity) {
        var stack = document.getElementById('nhcxWsToastStack');
        if (!stack) return;

        var sev = (severity === 'success' || severity === 'warning' || severity === 'danger') ? severity : 'info';
        var iconMap = {
            success: '<i class="bi bi-check-circle-fill text-success me-1"></i>',
            warning: '<i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>',
            danger:  '<i class="bi bi-x-circle-fill text-danger me-1"></i>',
            info:    '<i class="bi bi-info-circle-fill text-primary me-1"></i>'
        };

        var toast = document.createElement('div');
        toast.className = 'nhcx-ws-toast sev-' + sev;
        toast.innerHTML =
            '<div class="d-flex justify-content-between align-items-start gap-2">' +
                '<div>' +
                    '<div class="fw-bold text-dark">' + iconMap[sev] + esc(title) + '</div>' +
                    (subtitle ? '<div class="small text-muted mt-1">' + esc(subtitle) + '</div>' : '') +
                '</div>' +
                '<button type="button" class="btn-close" style="font-size:10px;" aria-label="Close"></button>' +
            '</div>';

        var dismiss = function () {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(16px)';
            setTimeout(function () {
                if (toast.parentNode) toast.parentNode.removeChild(toast);
            }, 250);
        };
        var closeBtn = toast.querySelector('.btn-close');
        if (closeBtn) closeBtn.addEventListener('click', dismiss);

        stack.appendChild(toast);
        while (stack.children.length > 4) {
            stack.removeChild(stack.firstChild);
        }
        setTimeout(dismiss, 6500);
    }

    function renderCounts(counts) {
        counts = counts || {};
        var keys = ['all', 'eligible', 'preauth', 'ready', 'claims'];
        keys.forEach(function (k) {
            var el = document.getElementById('nhcxCount_' + k);
            if (el) {
                var val = counts[k];
                el.textContent = (val !== undefined && val !== null) ? String(val) : '0';
            }
        });
    }

    function renderSmartPresets(presets) {
        var container = document.getElementById('nhcxWsSmartPills');
        if (!container) return;

        var items = [];
        if (Array.isArray(presets)) {
            items = presets;
        } else if (presets && typeof presets === 'object') {
            Object.keys(presets).forEach(function (k) {
                var v = presets[k];
                if (v && typeof v === 'object') {
                    items.push(Object.assign({ key: k }, v));
                } else {
                    items.push({ key: k, label: String(v) });
                }
            });
        }

        if (items.length === 0) {
            container.classList.add('d-none');
            container.innerHTML = '';
            return;
        }

        container.classList.remove('d-none');
        var html = '<span class="small text-muted fw-semibold me-1"><i class="bi bi-funnel me-1"></i>Smart Filters:</span>';
        html += items.map(function (p) {
            var key = String(p.key || p.id || p.code || p.value || '');
            var label = String(p.label || p.title || key);
            var cnt = (p.count !== undefined && p.count !== null) ? p.count : null;
            var isActive = state.smart !== '' && state.smart === key;
            return '<button type="button" class="nhcx-smart-pill' + (isActive ? ' active' : '') + '" data-smart="' + esc(key) + '">' +
                '<span>' + esc(label) + '</span>' +
                (cnt !== null ? '<span class="badge ' + (isActive ? 'bg-light text-dark' : 'bg-secondary-subtle text-dark') + '">' + esc(cnt) + '</span>' : '') +
            '</button>';
        }).join('');

        container.innerHTML = html;
    }

    function renderSchemeBadge(schemeCode) {
        var s = String(schemeCode || '').toUpperCase();
        if (s === 'PMJAY') {
            return '<span class="badge bg-success-subtle text-success border border-success-subtle">PMJAY</span>';
        }
        return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">' + esc(s || 'PRIVATE') + '</span>';
    }

    function isRowPaymentInitiated(row) {
        if (!row) return false;
        var stage = String(row.stage || '').toLowerCase();
        var subStage = String(row.sub_stage || '').toLowerCase();
        var payStatus = String(row.payment_status || '').toLowerCase();
        var initAmt = Number(row.initiated_amount || 0);
        var paidAmt = Number(row.paid_amount || 0);
        if (paidAmt > 0 && row.utr_number) return false;
        return (stage === 'payment' && (subStage === 'noticed' || subStage === 'initiated'))
            || payStatus === 'initiated'
            || (initAmt > 0 && paidAmt <= 0);
    }

    function isRowPaymentSettled(row) {
        if (!row) return false;
        var payStatus = String(row.payment_status || '').toLowerCase();
        var st = String(row.status || '').toLowerCase();
        var paidAmt = Number(row.paid_amount || 0);
        return paidAmt > 0 && (Boolean(row.utr_number) || payStatus === 'cleared' || payStatus === 'settled' || payStatus === 'paid' || st === 'settled' || st === 'paid');
    }

    function renderStatusPill(row) {
        var badge = row && row.status_badge && typeof row.status_badge === 'object' ? row.status_badge : null;
        var label = (badge && badge.label) ? String(badge.label) : 'Pending';
        var bg = (badge && badge.bg) ? String(badge.bg) : '#e2e8f0';
        var fg = (badge && badge.fg) ? String(badge.fg) : '#334155';

        var payInit = isRowPaymentInitiated(row);
        var paySettled = isRowPaymentSettled(row);
        var rowClaimed = Number((row && (row.claimed_amount !== undefined && row.claimed_amount !== null ? row.claimed_amount : row.amount)) || 0);
        var rowApproved = Number((row && row.approved_amount) || 0);
        var isPartialAppr = !payInit && !paySettled && rowClaimed > 0 && rowApproved > 0 && (rowClaimed - rowApproved) > 0.01 && /approv/i.test(String(label || ''));
        if (payInit) {
            label = 'Payment Initiated';
            bg = '#fef3c7';
            fg = '#92400e';
        } else if (paySettled) {
            label = 'Settled / Paid';
            bg = '#dcfce7';
            fg = '#166534';
        } else if (isPartialAppr) {
            label = /pre-?auth/i.test(String(label)) ? 'Pre-Auth Partially Approved' : 'Partially Approved';
            bg = '#fef3c7';
            fg = '#92400e';
        }

        // Sanitize color values lightly to avoid style injection
        var safeBg = /^[#a-zA-Z0-9(),.\s%-]+$/.test(bg) ? bg : '#e2e8f0';
        var safeFg = /^[#a-zA-Z0-9(),.\s%-]+$/.test(fg) ? fg : '#334155';

        var ageLabel = (row && row.age_info && row.age_info.label) ? String(row.age_info.label) : '';
        var subMeta = '';
        if (payInit) {
            var initAmt = Number(row.initiated_amount || 0);
            var tdsAmt = Number(row.tds_amount || 0);
            subMeta = '<div class="nhcx-age-meta text-warning-emphasis" title="' + esc(row.payment_disposition || '') + '">' +
                '<i class="bi bi-hourglass-split me-1"></i>Awaiting UTR' +
                (tdsAmt > 0 ? ' · TDS ' + fmtMoney(tdsAmt) : '') +
            '</div>';
        } else if (paySettled) {
            var utr = String(row.utr_number || '').trim();
            var pDate = String(row.payment_date || '').trim();
            subMeta = (utr ? '<div class="nhcx-age-meta font-monospace text-success">UTR: ' + esc(utr) + '</div>' : '') +
                (pDate ? '<div class="nhcx-age-meta">' + esc(pDate) + '</div>' : '');
        } else if (ageLabel) {
            subMeta = '<div class="nhcx-age-meta"><i class="bi bi-clock-history me-1"></i>' + esc(ageLabel) + '</div>';
        }

        if (row && (row.delivery_error_flag || row.protocol_error || row.x_hcx_error_details)) {
            var errTitle = typeof row.error_details === 'string' ? row.error_details : (row.protocol_error || 'NHCX Delivery / Protocol Error');
            subMeta = '<div class="nhcx-age-meta text-danger fw-semibold" title="' + esc(errTitle) + '"><i class="bi bi-exclamation-octagon-fill me-1"></i>Delivery Error</div>' + subMeta;
        } else if (row && (row.error_message || row.latest_error)) {
            var rowErrMsg = String(row.error_message || row.latest_error || '').trim();
            if (rowErrMsg) {
                var shortErr = rowErrMsg.length > 52 ? (rowErrMsg.slice(0, 50) + '…') : rowErrMsg;
                subMeta = '<div class="nhcx-age-meta text-danger fw-semibold" title="' + esc(rowErrMsg) + '"><i class="bi bi-exclamation-triangle-fill me-1"></i>' + esc(shortErr) + '</div>' + subMeta;
            }
        }
        var rowCorr = row ? String(row.correlation_id || row.last_correlation_id || '').trim() : '';
        if (rowCorr) {
            subMeta += '<div class="nhcx-age-meta font-monospace text-muted" style="font-size:9.5px;" title="Correlation ID: ' + esc(rowCorr) + '">Corr: ' + esc(rowCorr.slice(0, 12)) + '…</div>';
        }

        return '<div>' +
            '<span class="nhcx-status-pill" style="background-color:' + esc(safeBg) + ';color:' + esc(safeFg) + ';">' +
                esc(label) +
            '</span>' +
            subMeta +
        '</div>';
    }

    function renderAdmissionPill(row) {
        var rawState = String((row && row.admission_state) || 'not_admitted').toLowerCase();
        var allowed = {
            not_admitted: 'NOT ADMITTED',
            planned: 'PLANNED',
            admitted: 'ADMITTED',
            discharged: 'DISCHARGED'
        };
        var stateKey = allowed[rawState] ? rawState : 'not_admitted';
        var label = (row && row.admission_state_label) ? String(row.admission_state_label) : allowed[stateKey];
        var dateStr = (row && row.admission_state_date) ? String(row.admission_state_date) : '';
        var expAdm = (row && (row.expected_admission_date || row.exp_admission || row.planned_admission_date || row.admission_date)) || '';
        var ipdNo = (row && row.ipd_no) ? String(row.ipd_no) : '';
        var orgCase = (row && row.hmis_org_case && typeof row.hmis_org_case === 'object') ? row.hmis_org_case : null;

        var subDateHtml = '';
        if (dateStr) {
            subDateHtml += '<div class="nhcx-age-meta">' + esc(dateStr) + '</div>';
        }
        if (expAdm && String(expAdm) !== String(dateStr)) {
            subDateHtml += '<div class="nhcx-age-meta" title="Expected Admission">Exp: ' + esc(expAdm) + '</div>';
        }
        if (ipdNo) {
            subDateHtml += '<div class="nhcx-age-meta text-primary fw-semibold">IPD: ' + esc(ipdNo) + '</div>';
        }
        if (orgCase && (orgCase.case_id_code || orgCase.id)) {
            var orgCode = orgCase.case_id_code || ('#' + orgCase.id);
            var orgTitle = orgCase.insurance_company_name ? ('HMIS Org Case — ' + orgCase.insurance_company_name) : 'HMIS Org Case linked';
            subDateHtml += '<div><span class="nhcx-org-case-pill" title="' + esc(orgTitle) + '">' +
                '<i class="bi bi-folder-check"></i>Org Case: ' + esc(orgCode) +
            '</span></div>';
        }

        return '<div>' +
            '<span class="nhcx-adm-pill nhcx-adm-' + esc(stateKey) + '">' + esc(label) + '</span>' +
            subDateHtml +
        '</div>';
    }

    function resolvePrimaryAction(row) {
        var pa = row ? row.primary_action : null;
        var key = '';
        var customLabel = '';
        if (typeof pa === 'string') {
            key = pa.toLowerCase();
        } else if (pa && typeof pa === 'object') {
            key = String(pa.action || pa.key || pa.type || '').toLowerCase();
            customLabel = pa.label ? String(pa.label) : '';
        }

        switch (key) {
            case 'start_preauth':
                return { key: key, label: customLabel || 'Start Pre-Auth →', cls: 'btn-success', target: 'wizard', mode: 'preauth' };
            case 'answer_query':
                return { key: key, label: customLabel || 'Answer Query', cls: 'btn-warning text-dark', target: 'wizard', mode: 'query_reply' };
            case 'raise_claim':
                return { key: key, label: customLabel || 'Raise Claim →', cls: 'btn-nhcx-teal', target: 'wizard', mode: 'claim' };
            case 'enhance_view':
                return { key: key, label: customLabel || 'Enhance / View', cls: 'btn-primary', target: 'wizard', mode: 'enhancement' };
            case 'view_claim':
                return { key: key, label: customLabel || 'View Claim', cls: 'btn-outline-secondary', target: 'drawer', mode: 'details' };
            case 'continue_preauth':
                return { key: key, label: customLabel || 'Continue Pre-Auth', cls: 'btn-primary', target: 'wizard', mode: 'preauth' };
            case 'edit_preauth':
                return { key: key, label: customLabel || 'Edit Pre-Auth', cls: 'btn-primary', target: 'wizard', mode: 'preauth' };
            case 'resubmit':
            case 'resubmit_preauth':
                return { key: key, label: customLabel || 'Resubmit Pre-Auth →', cls: 'btn-warning text-dark', target: 'wizard', mode: 'preauth' };
            case 'resubmit_claim':
                return { key: key, label: customLabel || 'Resubmit Claim →', cls: 'btn-warning text-dark', target: 'wizard', mode: 'claim' };
            default: {
                var rowSt = String((row && (row.status || (row.status_badge && row.status_badge.label))) || '').toLowerCase();
                if (rowSt.indexOf('reject') !== -1) {
                    var isClmStage = String((row && row.stage) || '').toLowerCase() === 'claim';
                    return { key: 'resubmit', label: isClmStage ? 'Resubmit Claim →' : 'Resubmit Pre-Auth →', cls: 'btn-warning text-dark', target: 'wizard', mode: isClmStage ? 'claim' : 'preauth' };
                }
                return null;
            }
        }
    }

    function canRowBeDiscarded(row) {
        if (!row) return false;
        if (row.can_discard === true) return true;
        if (row.can_discard === false) return false;

        var paKey = typeof row.primary_action === 'string'
            ? row.primary_action.toLowerCase()
            : (row.primary_action && row.primary_action.key ? String(row.primary_action.key).toLowerCase() : '');
        var stage = String(row.stage || row.bucket || '').toLowerCase();
        var isSubmitted = Boolean(row.is_submitted || row.submitted_at || row.payer_ref);
        return !isSubmitted && (stage === 'eligible' || paKey === 'start_preauth');
    }

    function renderRows(rows) {
        var tbody = document.getElementById('nhcxWsTableBody');
        var countBadge = document.getElementById('nhcxWsRowCount');
        if (!tbody) return;

        rows = Array.isArray(rows) ? rows : [];
        rowsByCaseId = {};
        if (countBadge) {
            countBadge.textContent = rows.length + (rows.length === 1 ? ' case' : ' cases');
        }

        if (rows.length === 0) {
            tbody.innerHTML =
                '<tr><td colspan="8" class="text-center text-muted py-5">' +
                    '<i class="bi bi-inbox fs-4 d-block mb-1 text-secondary"></i>' +
                    'No insurance cases match the selected stage and filters.' +
                '</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map(function (row, idx) {
            var caseId = (row.id !== undefined && row.id !== null && row.id !== '') ? row.id : (row.case_id || row.claim_id || '');
            if (caseId !== '') {
                rowsByCaseId[String(caseId)] = row;
            }
            var patientName = row.patient_name || row.beneficiary_name || 'Unknown Patient';
            var uhid = row.uhid || row.p_code || '';
            var abha = row.abha_number || row.abha_id || '';
            var ipdNo = row.ipd_no || '';

            var patientHtml =
                '<div class="fw-bold text-dark lh-sm">' + esc(patientName) + '</div>' +
                '<div class="nhcx-cell-meta mt-1">' +
                    (uhid ? 'UHID: <strong class="text-dark">' + esc(uhid) + '</strong>' : '') +
                    (ipdNo ? (uhid ? ' &middot; ' : '') + 'IPD: <strong class="text-primary">' + esc(ipdNo) + '</strong>' : '') +
                '</div>' +
                (abha ? '<div class="nhcx-cell-meta">ABHA: ' + esc(abha) + '</div>' : '');

            var claimNo = row.claim_no || '';
            var payerRef = row.payer_ref || row.payer_reference || '';
            var dateVal = row.date || row.created_at || row.updated_at || '';
            var refDateHtml =
                (claimNo ? '<div class="fw-semibold lh-sm"><code>' + esc(claimNo) + '</code></div>' : '<div class="text-muted small">—</div>') +
                (payerRef ? '<div class="nhcx-cell-meta" title="Payer Reference">Ref: ' + esc(payerRef) + '</div>' : '') +
                (dateVal ? '<div class="nhcx-cell-meta mt-1"><i class="bi bi-calendar3 me-1"></i>' + esc(dateVal) + '</div>' : '');

            var policyNo = row.policy_no || row.policy_number || '';
            var memberId = row.member_id || row.pmjay_id || row.beneficiary_id || '';
            var policyLine = [policyNo, memberId].filter(function (v) { return v !== ''; }).join(' · ');
            var schemePolicyHtml =
                '<div class="d-flex align-items-center flex-wrap gap-1 mb-1">' +
                    renderSchemeBadge(row.scheme_code || row.scheme) +
                    '<span class="fw-semibold text-dark lh-sm">' + esc(row.payer_name || row.tpa_name || '—') + '</span>' +
                '</div>' +
                (policyLine ? '<div class="nhcx-cell-meta" title="Policy / Member ID"><i class="bi bi-credit-card-2-front me-1"></i>' + esc(policyLine) + '</div>' : '');

            var claimedVal = Number(row.claimed_amount !== undefined && row.claimed_amount !== null ? row.claimed_amount : (row.amount || 0)) || 0;
            var approvedVal = Number(row.approved_amount || 0) || 0;
            var initiatedVal = Number(row.initiated_amount || 0) || 0;
            var paidVal = Number(row.paid_amount || 0) || 0;
            var tdsVal = Number(row.tds_amount || 0) || 0;
            var dedVal = Number(row.deduction_amount || 0) || 0;
            var utrVal = String(row.utr_number || '').trim();
            var balVal = approvedVal > 0 ? Math.max(0, approvedVal - paidVal - tdsVal - dedVal) : 0;

            var patientDueVal = (claimedVal > 0 && approvedVal > 0 && (claimedVal - approvedVal) > 0.01) ? (claimedVal - approvedVal) : 0;
            var amountHtml = '<div class="fw-bold text-dark">' + fmtMoney(claimedVal > 0 ? claimedVal : approvedVal) + '</div>';
            if (approvedVal > 0 && approvedVal !== claimedVal) {
                amountHtml += '<div class="text-success" style="font-size:11px;">Appr: ' + fmtMoney(approvedVal) + '</div>';
            }
            if (patientDueVal > 0) {
                amountHtml += '<div class="text-warning-emphasis fw-semibold" style="font-size:11px;" title="Collect balance from Patient / Family">Pt. Due: ' + fmtMoney(patientDueVal) + '</div>';
            }
            if (tdsVal > 0) {
                amountHtml += '<div class="text-muted" style="font-size:10.5px;">TDS: ' + fmtMoney(tdsVal) + '</div>';
            }
            if (dedVal > 0) {
                amountHtml += '<div class="text-muted" style="font-size:10.5px;">Ded: ' + fmtMoney(dedVal) + '</div>';
            }
            if (initiatedVal > 0 && paidVal <= 0) {
                amountHtml += '<div class="text-warning-emphasis fw-semibold" style="font-size:11px;">Init: ' + fmtMoney(initiatedVal) + ' (Awaiting UTR)</div>';
            }
            if (paidVal > 0) {
                amountHtml += '<div class="text-success fw-semibold" style="font-size:11px;">Paid: ' + fmtMoney(paidVal) + '</div>';
                if (utrVal) {
                    amountHtml += '<div class="text-muted font-monospace" style="font-size:10px;">UTR: ' + esc(utrVal) + '</div>';
                }
            }
            if (approvedVal > 0 && (paidVal > 0 || initiatedVal > 0) && balVal > 0) {
                amountHtml += '<div class="text-danger" style="font-size:10.5px;">Bal: ' + fmtMoney(balVal) + '</div>';
            }

            var primary = resolvePrimaryAction(row);
            var hasOrgCase = Boolean(row.hmis_org_case && (row.hmis_org_case.id || row.hmis_org_case.case_id_code));
            var isOrgSettled = Boolean(row.hmis_org_case && row.hmis_org_case.is_settled);
            var badgeLabelLower = (row.status_badge && row.status_badge.label) ? String(row.status_badge.label).toLowerCase() : '';
            var isPreauthApproved = (primary && primary.key === 'enhance_view') || (badgeLabelLower.indexOf('pre-auth approved') !== -1);
            var isRowSettled = isRowPaymentSettled(row);

            var actionBtns = '<div class="d-flex flex-wrap align-items-center gap-1">';
            if (primary && caseId !== '') {
                actionBtns +=
                    '<button type="button" class="btn btn-sm ' + primary.cls + ' text-nowrap nhcx-ws-primary-act"' +
                    ' data-case-id="' + esc(caseId) + '"' +
                    ' data-target="' + esc(primary.target) + '"' +
                    ' data-mode="' + esc(primary.mode) + '">' +
                    esc(primary.label) +
                    '</button>';
            }

            if (isPreauthApproved && (!primary || primary.mode !== 'claim') && caseId !== '') {
                actionBtns +=
                    '<button type="button" class="btn btn-sm btn-nhcx-teal text-nowrap nhcx-ws-primary-act"' +
                    ' data-case-id="' + esc(caseId) + '"' +
                    ' data-target="wizard"' +
                    ' data-mode="claim" title="Enter Discharge Details & Submit Final Claim (workflow 15)">' +
                    'Raise Claim →' +
                    '</button>';
            }

            if (isPreauthApproved && !hasOrgCase && caseId !== '') {
                actionBtns +=
                    '<button type="button" class="btn btn-sm btn-outline-success text-nowrap nhcx-ws-create-org-case"' +
                    ' data-case-id="' + esc(caseId) + '" title="Create HMIS Organization IPD Case">' +
                    '<i class="bi bi-folder-plus me-1"></i>Create Org. IPD Case' +
                    '</button>';
            }

            if (isRowSettled && hasOrgCase && !isOrgSettled && caseId !== '') {
                actionBtns +=
                    '<button type="button" class="btn btn-sm btn-success text-nowrap nhcx-ws-post-settlement"' +
                    ' data-case-id="' + esc(caseId) + '" title="Post Insurer Receipt & Close Org Case">' +
                    '<i class="bi bi-bank2 me-1"></i>Post Settlement &amp; Close' +
                    '</button>';
            } else if (isOrgSettled) {
                actionBtns +=
                    '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle" style="font-size:11px;">' +
                    '<i class="bi bi-check2-all me-1"></i>Org Settled</span>';
            }

            actionBtns += '<div class="btn-group btn-group-sm nhcx-ws-quick-btns" role="group">';
            if (caseId !== '') {
                actionBtns +=
                    '<button type="button" class="btn btn-outline-secondary nhcx-ws-open-details"' +
                    ' data-case-id="' + esc(caseId) + '" title="View Case Details">' +
                    '<i class="bi bi-eye"></i></button>' +
                    '<button type="button" class="btn btn-outline-secondary nhcx-ws-open-history"' +
                    ' data-case-id="' + esc(caseId) + '" title="History Timeline">' +
                    '<i class="bi bi-clock-history"></i></button>';
                if (canRowBeDiscarded(row)) {
                    actionBtns +=
                        '<button type="button" class="btn btn-outline-danger nhcx-ws-discard-btn"' +
                        ' data-case-id="' + esc(caseId) + '"' +
                        ' data-patient-name="' + esc(patientName) + '" title="Discard Eligible Case">' +
                        '<i class="bi bi-trash"></i></button>';
                }
            }
            actionBtns += '</div></div>';

            return '<tr data-case-id="' + esc(caseId) + '">' +
                '<td class="text-center text-muted fw-semibold">' + (idx + 1) + '</td>' +
                '<td>' + patientHtml + '</td>' +
                '<td>' + refDateHtml + '</td>' +
                '<td>' + schemePolicyHtml + '</td>' +
                '<td class="text-end text-nowrap">' + amountHtml + '</td>' +
                '<td>' + renderStatusPill(row) + '</td>' +
                '<td>' + renderAdmissionPill(row) + '</td>' +
                '<td>' + actionBtns + '</td>' +
            '</tr>';
        }).join('');
    }

    function fetchWorkspace() {
        var root = document.getElementById('nhcxWorkspaceRoot');
        if (!root) return;

        var errEl = document.getElementById('nhcxWsErrorAlert');
        var refreshBtn = document.getElementById('nhcxWsBtnRefresh');
        var refreshLabel = document.getElementById('nhcxWsRefreshLabel');
        var tbody = document.getElementById('nhcxWsTableBody');

        if (refreshBtn) {
            refreshBtn.disabled = true;
        }
        if (refreshLabel) {
            refreshLabel.innerHTML = '<span class="spinner-border spinner-border-sm"></span><span>Refreshing...</span>';
        }

        var params = new URLSearchParams();
        params.set('scheme', state.scheme || 'ALL');
        params.set('filter', state.filter || 'all');
        if (state.q) params.set('q', state.q);
        if (state.status) params.set('status', state.status);
        if (state.smart) params.set('smart', state.smart);
        if (state.age_days !== '' && state.age_days !== null) {
            params.set('age_op', state.age_op || 'gt');
            params.set('age_days', state.age_days);
        }
        if (state.date_from) params.set('date_from', state.date_from);
        if (state.date_to) params.set('date_to', state.date_to);

        if (activeController && typeof activeController.abort === 'function') {
            activeController.abort();
        }
        activeController = new AbortController();

        fetch(WORKSPACE_API + '?' + params.toString(), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin',
            signal: activeController.signal
        })
        .then(function (res) {
            var hdrToken = res.headers.get('X-CSRF-TOKEN') || res.headers.get('x-csrf-token');
            if (hdrToken) syncCsrfToken(hdrToken);
            return res.json().then(function (data) {
                return { ok: res.ok, status: res.status, data: data };
            });
        })
        .then(function (result) {
            var payload = result.data || {};
            if (payload.csrf_hash) syncCsrfToken(payload.csrf_hash);
            if (payload.csrfHash) syncCsrfToken(payload.csrfHash);

            if (!result.ok || payload.status === 'error') {
                var msg = payload.message || ('Workspace API returned HTTP ' + result.status);
                if (errEl) {
                    errEl.textContent = msg;
                    errEl.classList.remove('d-none');
                }
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">' + esc(msg) + '</td></tr>';
                }
                return;
            }

            if (errEl) errEl.classList.add('d-none');

            var dataObj = payload.data && typeof payload.data === 'object' && !Array.isArray(payload.data)
                ? payload.data
                : payload;

            renderCounts(dataObj.counts || payload.counts || {});
            renderSmartPresets(dataObj.smart_presets || payload.smart_presets || []);

            var rows = dataObj.rows || dataObj.cases || dataObj.items || payload.rows || payload.cases || [];
            renderRows(rows);

            var syncedEl = document.getElementById('nhcxWsLastSynced');
            if (syncedEl) {
                var ts = dataObj.generated_at || payload.generated_at || new Date().toLocaleTimeString();
                syncedEl.innerHTML = '<span class="nhcx-ws-sync-dot is-synced"></span><span>' + esc(ts) + '</span>';
            }
        })
        .catch(function (err) {
            if (err && err.name === 'AbortError') return;
            if (errEl) {
                errEl.textContent = 'Failed to load NHCX / PMJAY workspace data. Please check ABDM Bridge connectivity.';
                errEl.classList.remove('d-none');
            }
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">Unable to reach workspace endpoint.</td></tr>';
            }
        })
        .finally(function () {
            if (refreshBtn) {
                refreshBtn.disabled = false;
            }
            if (refreshLabel) {
                refreshLabel.innerHTML = '<i class="bi bi-arrow-clockwise"></i><span>Refresh</span>';
            }
        });
    }

    function executeDiscard(caseId) {
        var btn = document.getElementById('nhcxDiscardConfirmBtn');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Discarding...';
        }

        var token = getCsrfToken();
        var headers = {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        };
        if (token) {
            headers['X-CSRF-TOKEN'] = token;
        }

        fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/discard', {
            method: 'POST',
            headers: headers,
            credentials: 'same-origin',
            body: JSON.stringify({})
        })
        .then(function (res) {
            var hdrToken = res.headers.get('X-CSRF-TOKEN') || res.headers.get('x-csrf-token');
            if (hdrToken) syncCsrfToken(hdrToken);
            return res.json().then(function (data) {
                return { ok: res.ok, status: res.status, data: data };
            });
        })
        .then(function (result) {
            var payload = result.data || {};
            if (payload.csrf_hash) syncCsrfToken(payload.csrf_hash);
            if (payload.csrfHash) syncCsrfToken(payload.csrfHash);

            var modalEl = document.getElementById('nhcxDiscardModal');
            if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                var inst = window.bootstrap.Modal.getInstance(modalEl);
                if (inst) inst.hide();
            }

            if (!result.ok || payload.status === 'error') {
                showToast('Discard Failed', payload.message || ('HTTP ' + result.status), 'danger');
                return;
            }

            showToast('Case Discarded', payload.message || 'Eligible case was discarded from the workspace.', 'success');
            fetchWorkspace();
        })
        .catch(function () {
            showToast('Discard Failed', 'Network error while discarding case.', 'danger');
        })
        .finally(function () {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-trash3 me-1"></i>Discard';
            }
            pendingDiscardId = null;
        });
    }

    // Bind Scheme Switcher
    var schemeGroup = document.getElementById('nhcxWsSchemeGroup');
    if (schemeGroup) {
        schemeGroup.addEventListener('click', function (e) {
            var btn = e.target.closest('button[data-scheme]');
            if (!btn) return;
            state.scheme = btn.getAttribute('data-scheme') || 'ALL';
            schemeGroup.querySelectorAll('button[data-scheme]').forEach(function (b) {
                b.classList.toggle('active', b === btn);
            });
            fetchWorkspace();
        });
    }

    // Bind Stage Tabs
    var stageTabs = document.getElementById('nhcxWsStageTabs');
    if (stageTabs) {
        stageTabs.addEventListener('click', function (e) {
            var btn = e.target.closest('button[data-filter]');
            if (!btn) return;
            state.filter = btn.getAttribute('data-filter') || 'all';
            stageTabs.querySelectorAll('button[data-filter]').forEach(function (b) {
                b.classList.toggle('active', b === btn);
            });
            var readyNote = document.getElementById('nhcxWsReadyNotice');
            if (readyNote) {
                readyNote.classList.toggle('d-none', state.filter !== 'ready');
            }
            fetchWorkspace();
        });
    }

    // Bind Smart Filter Pills
    var smartPills = document.getElementById('nhcxWsSmartPills');
    if (smartPills) {
        smartPills.addEventListener('click', function (e) {
            var btn = e.target.closest('button[data-smart]');
            if (!btn) return;
            var key = btn.getAttribute('data-smart') || '';
            state.smart = (state.smart === key) ? '' : key;
            fetchWorkspace();
        });
    }

    // Bind Search & Filter Controls
    var searchInput = document.getElementById('nhcxWsSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            state.q = searchInput.value.trim();
            if (searchDebounce) clearTimeout(searchDebounce);
            searchDebounce = setTimeout(fetchWorkspace, 300);
        });
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (searchDebounce) clearTimeout(searchDebounce);
                state.q = searchInput.value.trim();
                fetchWorkspace();
            }
        });
    }

    var clearSearchBtn = document.getElementById('nhcxWsClearSearch');
    if (clearSearchBtn && searchInput) {
        clearSearchBtn.addEventListener('click', function () {
            searchInput.value = '';
            state.q = '';
            fetchWorkspace();
        });
    }

    var statusSel = document.getElementById('nhcxWsStatus');
    if (statusSel) {
        statusSel.addEventListener('change', function () {
            state.status = statusSel.value;
            fetchWorkspace();
        });
    }

    var ageOpSel = document.getElementById('nhcxWsAgeOp');
    var ageDaysInput = document.getElementById('nhcxWsAgeDays');
    if (ageOpSel) {
        ageOpSel.addEventListener('change', function () {
            state.age_op = ageOpSel.value || 'gt';
            if (state.age_days !== '') fetchWorkspace();
        });
    }
    if (ageDaysInput) {
        ageDaysInput.addEventListener('input', function () {
            state.age_days = ageDaysInput.value.trim();
            if (searchDebounce) clearTimeout(searchDebounce);
            searchDebounce = setTimeout(fetchWorkspace, 350);
        });
    }

    var dateFromInput = document.getElementById('nhcxWsDateFrom');
    var dateToInput = document.getElementById('nhcxWsDateTo');
    if (dateFromInput) {
        dateFromInput.addEventListener('change', function () {
            state.date_from = dateFromInput.value;
            fetchWorkspace();
        });
    }
    if (dateToInput) {
        dateToInput.addEventListener('change', function () {
            state.date_to = dateToInput.value;
            fetchWorkspace();
        });
    }

    var resetBtn = document.getElementById('nhcxWsBtnReset');
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            state.q = '';
            state.status = '';
            state.smart = '';
            state.age_op = 'gt';
            state.age_days = '';
            state.date_from = '';
            state.date_to = '';

            if (searchInput) searchInput.value = '';
            if (statusSel) statusSel.value = '';
            if (ageOpSel) ageOpSel.value = 'gt';
            if (ageDaysInput) ageDaysInput.value = '';
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput) dateToInput.value = '';

            fetchWorkspace();
        });
    }

    var refreshBtn = document.getElementById('nhcxWsBtnRefresh');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', fetchWorkspace);
    }

    // Delegate Table Actions
    var tableBody = document.getElementById('nhcxWsTableBody');
    if (tableBody) {
        tableBody.addEventListener('click', function (e) {
            var primaryBtn = e.target.closest('.nhcx-ws-primary-act');
            if (primaryBtn) {
                var cid = primaryBtn.getAttribute('data-case-id');
                var target = primaryBtn.getAttribute('data-target');
                var mode = primaryBtn.getAttribute('data-mode');
                var rowObj = rowsByCaseId[String(cid)] || null;
                if (target === 'drawer') {
                    if (typeof window.openNhcxCaseDrawer === 'function') {
                        window.openNhcxCaseDrawer(cid, mode || 'details', rowObj);
                    }
                } else if (mode === 'query_reply' && typeof window.openNhcxQueryModal === 'function') {
                    window.openNhcxQueryModal(cid, rowObj);
                } else {
                    if (typeof window.openNhcxWizard === 'function') {
                        window.openNhcxWizard(cid, mode || 'preauth', rowObj);
                    } else {
                        showToast('Wizard Unavailable', 'Pre-Authorization wizard module is not loaded.', 'warning');
                    }
                }
                return;
            }

            var detailsBtn = e.target.closest('.nhcx-ws-open-details');
            if (detailsBtn) {
                var dId = detailsBtn.getAttribute('data-case-id');
                if (typeof window.openNhcxCaseDrawer === 'function') {
                    window.openNhcxCaseDrawer(dId, 'details', rowsByCaseId[String(dId)] || null);
                }
                return;
            }

            var historyBtn = e.target.closest('.nhcx-ws-open-history');
            if (historyBtn) {
                var hId = historyBtn.getAttribute('data-case-id');
                if (typeof window.openNhcxCaseDrawer === 'function') {
                    window.openNhcxCaseDrawer(hId, 'history', rowsByCaseId[String(hId)] || null);
                }
                return;
            }

            var discardBtn = e.target.closest('.nhcx-ws-discard-btn');
            if (discardBtn) {
                var delId = discardBtn.getAttribute('data-case-id');
                var pName = discardBtn.getAttribute('data-patient-name') || ('Case #' + delId);
                pendingDiscardId = delId;
                var modalEl = document.getElementById('nhcxDiscardModal');
                var labelEl = document.getElementById('nhcxDiscardPatientLabel');
                if (labelEl) labelEl.textContent = pName + ' (Case #' + delId + ')';
                if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                } else if (window.confirm('Discard eligible case for ' + pName + '?')) {
                    executeDiscard(delId);
                }
                return;
            }

            var createOrgBtn = e.target.closest('.nhcx-ws-create-org-case');
            if (createOrgBtn) {
                var ocId = createOrgBtn.getAttribute('data-case-id');
                if (ocId) {
                    triggerCreateOrgCase(ocId, null, createOrgBtn);
                }
                return;
            }

            var settleBtn = e.target.closest('.nhcx-ws-post-settlement');
            if (settleBtn) {
                var sId = settleBtn.getAttribute('data-case-id');
                if (sId && typeof window.nhcxPostInsurerSettlement === 'function') {
                    window.nhcxPostInsurerSettlement(sId, rowsByCaseId[String(sId)] || null);
                }
            }
        });
    }

    var pendingSettleCaseId = null;
    var pendingSettleRow = null;

    window.nhcxPostInsurerSettlement = function (caseId, rowData) {
        if (!caseId) return;
        pendingSettleCaseId = caseId;
        pendingSettleRow = rowData || rowsByCaseId[String(caseId)] || {};

        var r = pendingSettleRow;
        var org = r.hmis_org_case || {};
        var sumEl = document.getElementById('nhcxSettleSummary');
        var errEl = document.getElementById('nhcxSettleError');
        if (errEl) {
            errEl.textContent = '';
            errEl.classList.add('d-none');
        }
        if (sumEl) {
            sumEl.innerHTML =
                '<div class="d-flex justify-content-between mb-1"><span class="text-muted">Claim / Org Case:</span><strong>' + esc(r.claim_no || ('Case #' + caseId)) + (org.case_id_code ? ' · ' + esc(org.case_id_code) : '') + '</strong></div>' +
                '<div class="d-flex justify-content-between mb-1"><span class="text-muted">Patient:</span><strong>' + esc(r.patient_name || r.beneficiary_name || '—') + '</strong></div>' +
                '<div class="d-flex justify-content-between mb-1"><span class="text-muted">Paid Amount (Net):</span><strong class="text-success">' + fmtMoney(r.paid_amount || 0) + '</strong></div>' +
                (Number(r.tds_amount || 0) > 0 ? '<div class="d-flex justify-content-between mb-1"><span class="text-muted">TDS Deducted:</span><strong>' + fmtMoney(r.tds_amount) + '</strong></div>' : '') +
                (Number(r.deduction_amount || 0) > 0 ? '<div class="d-flex justify-content-between mb-1"><span class="text-muted">Other Deductions:</span><strong>' + fmtMoney(r.deduction_amount) + '</strong></div>' : '') +
                '<div class="d-flex justify-content-between mb-1"><span class="text-muted">UTR Number:</span><code class="fw-bold">' + esc(r.utr_number || 'From Bridge Snapshot') + '</code></div>' +
                '<div class="d-flex justify-content-between"><span class="text-muted">Payment Date:</span><span>' + esc(r.payment_date || 'Today') + '</span></div>';
        }

        var modalEl = document.getElementById('nhcxSettlementModal');
        if (modalEl && window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    };

    var settleConfirmBtn = document.getElementById('nhcxSettleConfirmBtn');
    if (settleConfirmBtn) {
        settleConfirmBtn.addEventListener('click', function () {
            if (!pendingSettleCaseId) return;
            var btn = settleConfirmBtn;
            var errEl = document.getElementById('nhcxSettleError');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Posting...';
            if (errEl) {
                errEl.textContent = '';
                errEl.classList.add('d-none');
            }

            var token = getCsrfToken();
            var headers = { 'Accept': 'application/json', 'Content-Type': 'application/json' };
            if (token) headers['X-CSRF-TOKEN'] = token;

            var r = pendingSettleRow || {};
            var body = {
                paid_amount: Number(r.paid_amount || 0),
                tds_amount: Number(r.tds_amount || 0),
                deduction_amount: Number(r.deduction_amount || 0),
                approved_amount: Number(r.approved_amount || 0),
                claimed_amount: Number(r.claimed_amount || r.amount || 0),
                utr_number: String(r.utr_number || ''),
                payment_date: String(r.payment_date || ''),
                payment_disposition: String(r.payment_disposition || ''),
                org_case_id: (r.hmis_org_case && r.hmis_org_case.id) ? Number(r.hmis_org_case.id) : 0
            };

            fetch(CASE_API_BASE + '/' + encodeURIComponent(pendingSettleCaseId) + '/post-settlement', {
                method: 'POST',
                headers: headers,
                credentials: 'same-origin',
                body: JSON.stringify(body)
            })
            .then(function (res) {
                var hdrToken = res.headers.get('X-CSRF-TOKEN') || res.headers.get('x-csrf-token');
                if (hdrToken) syncCsrfToken(hdrToken);
                return res.json().then(function (data) { return { ok: res.ok, status: res.status, data: data }; });
            })
            .then(function (result) {
                var payload = result.data || {};
                if (payload.csrf_hash) syncCsrfToken(payload.csrf_hash);
                if (payload.csrfHash) syncCsrfToken(payload.csrfHash);

                if (!result.ok || payload.status === 'error') {
                    if (errEl) {
                        errEl.textContent = payload.message || ('Settlement failed (HTTP ' + result.status + ')');
                        errEl.classList.remove('d-none');
                    }
                    return;
                }

                var modalEl = document.getElementById('nhcxSettlementModal');
                if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                    var inst = window.bootstrap.Modal.getInstance(modalEl);
                    if (inst) inst.hide();
                }

                showToast('Settlement Posted', payload.message || 'Insurer payment posted and Org Case closed.', 'success');
                fetchWorkspace();
                if (typeof window.refreshNhcxCaseDrawerIfOpen === 'function') {
                    window.refreshNhcxCaseDrawerIfOpen(pendingSettleCaseId);
                }
            })
            .catch(function () {
                if (errEl) {
                    errEl.textContent = 'Network error while posting insurer settlement.';
                    errEl.classList.remove('d-none');
                }
            })
            .finally(function () {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Confirm &amp; Close Org Case';
            });
        });
    }

    function openMapPayerModal(caseId, payload) {
        pendingOrgCaseMap = {
            caseId: caseId,
            payer_id: payload.payer_id || '',
            processing_id: payload.processing_id || '',
            payer_name: payload.payer_name || '',
            scheme_code: payload.scheme_code || ''
        };

        var nameEl = document.getElementById('nhcxMapPayerName');
        var schemeEl = document.getElementById('nhcxMapPayerScheme');
        var payerIdEl = document.getElementById('nhcxMapPayerId');
        var procIdEl = document.getElementById('nhcxMapProcessingId');
        var selEl = document.getElementById('nhcxMapPayerSelect');
        var errEl = document.getElementById('nhcxMapPayerError');

        if (nameEl) nameEl.textContent = pendingOrgCaseMap.payer_name || '—';
        if (schemeEl) schemeEl.textContent = pendingOrgCaseMap.scheme_code || '—';
        if (payerIdEl) payerIdEl.textContent = pendingOrgCaseMap.payer_id || '—';
        if (procIdEl) procIdEl.textContent = pendingOrgCaseMap.processing_id || '—';
        if (errEl) {
            errEl.textContent = '';
            errEl.classList.add('d-none');
        }

        if (selEl) {
            var masters = Array.isArray(payload.insurance_masters) ? payload.insurance_masters : [];
            var opts = '<option value="">-- Select HMIS Insurance Master --</option>';
            opts += masters.map(function (m) {
                var label = (m.ins_company_name || ('Insurer #' + m.id)) +
                    (m.short_name ? ' (' + m.short_name + ')' : '') +
                    (m.nhcx_payer_id ? ' [Mapped: ' + m.nhcx_payer_id + ']' : '');
                return '<option value="' + esc(m.id) + '">' + esc(label) + '</option>';
            }).join('');
            selEl.innerHTML = opts;
        }

        var modalEl = document.getElementById('nhcxMapPayerModal');
        if (modalEl && window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }

    function triggerCreateOrgCase(caseId, insuranceId, triggerBtn) {
        var origHtml = triggerBtn ? triggerBtn.innerHTML : '';
        if (triggerBtn) {
            triggerBtn.disabled = true;
            triggerBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Creating...';
        }

        var token = getCsrfToken();
        var headers = {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        };
        if (token) headers['X-CSRF-TOKEN'] = token;

        var body = {};
        if (insuranceId !== null && insuranceId !== undefined && String(insuranceId) !== '') {
            body.insurance_id = Number(insuranceId) || insuranceId;
        }

        return fetch(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/create-org-case', {
            method: 'POST',
            headers: headers,
            credentials: 'same-origin',
            body: JSON.stringify(body)
        })
        .then(function (res) {
            var hdrToken = res.headers.get('X-CSRF-TOKEN') || res.headers.get('x-csrf-token');
            if (hdrToken) syncCsrfToken(hdrToken);
            return res.json().then(function (data) {
                return { ok: res.ok, status: res.status, data: data };
            });
        })
        .then(function (result) {
            var payload = result.data || {};
            if (payload.csrf_hash) syncCsrfToken(payload.csrf_hash);
            if (payload.csrfHash) syncCsrfToken(payload.csrfHash);

            if (payload.status === 'needs_mapping') {
                openMapPayerModal(caseId, payload);
                return;
            }

            if (!result.ok || payload.status === 'error') {
                showToast('Org. IPD Case Failed', payload.message || ('HTTP ' + result.status), 'danger');
                return;
            }

            var modalEl = document.getElementById('nhcxMapPayerModal');
            if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                var inst = window.bootstrap.Modal.getInstance(modalEl);
                if (inst) inst.hide();
            }

            var oc = payload.org_case || {};
            var code = oc.case_id_code || (oc.id ? ('#' + oc.id) : '');
            var msg = payload.already_exists
                ? ('Org. IPD Case ' + code + ' is already linked — ready for HMIS IPD Admission')
                : ('Org. IPD Case ' + code + ' created — ready for HMIS IPD Admission');
            showToast('Org. IPD Case Ready', msg, 'success');
            fetchWorkspace();
        })
        .catch(function () {
            showToast('Org. IPD Case Failed', 'Network error while creating Org. IPD Case.', 'danger');
        })
        .finally(function () {
            if (triggerBtn) {
                triggerBtn.disabled = false;
                triggerBtn.innerHTML = origHtml;
            }
        });
    }

    var mapPayerSubmitBtn = document.getElementById('nhcxMapPayerSubmitBtn');
    if (mapPayerSubmitBtn) {
        mapPayerSubmitBtn.addEventListener('click', function () {
            if (!pendingOrgCaseMap || !pendingOrgCaseMap.caseId) return;
            var selEl = document.getElementById('nhcxMapPayerSelect');
            var errEl = document.getElementById('nhcxMapPayerError');
            var insuranceId = selEl ? selEl.value : '';

            if (!insuranceId) {
                if (errEl) {
                    errEl.textContent = 'Please select an HMIS Insurance Master to link with this NHCX Payer.';
                    errEl.classList.remove('d-none');
                }
                return;
            }
            if (errEl) errEl.classList.add('d-none');

            var origHtml = mapPayerSubmitBtn.innerHTML;
            mapPayerSubmitBtn.disabled = true;
            mapPayerSubmitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

            var token = getCsrfToken();
            var headers = {
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            };
            if (token) headers['X-CSRF-TOKEN'] = token;

            fetch(MAP_INSURANCE_API, {
                method: 'POST',
                headers: headers,
                credentials: 'same-origin',
                body: JSON.stringify({
                    insurance_id: Number(insuranceId) || insuranceId,
                    nhcx_payer_id: pendingOrgCaseMap.payer_id,
                    nhcx_processing_id: pendingOrgCaseMap.processing_id,
                    nhcx_scheme_code: pendingOrgCaseMap.scheme_code,
                    nhcx_payer_name: pendingOrgCaseMap.payer_name
                })
            })
            .then(function (res) {
                var hdrToken = res.headers.get('X-CSRF-TOKEN') || res.headers.get('x-csrf-token');
                if (hdrToken) syncCsrfToken(hdrToken);
                return res.json().then(function (data) {
                    return { ok: res.ok, status: res.status, data: data };
                });
            })
            .then(function (result) {
                var payload = result.data || {};
                if (payload.csrf_hash) syncCsrfToken(payload.csrf_hash);
                if (payload.csrfHash) syncCsrfToken(payload.csrfHash);

                if (!result.ok || payload.status === 'error') {
                    if (errEl) {
                        errEl.textContent = payload.message || ('Mapping failed (HTTP ' + result.status + ')');
                        errEl.classList.remove('d-none');
                    }
                    return;
                }

                return triggerCreateOrgCase(pendingOrgCaseMap.caseId, insuranceId, null);
            })
            .catch(function () {
                if (errEl) {
                    errEl.textContent = 'Network error while saving payer mapping.';
                    errEl.classList.remove('d-none');
                }
            })
            .finally(function () {
                mapPayerSubmitBtn.disabled = false;
                mapPayerSubmitBtn.innerHTML = origHtml;
            });
        });
    }

    var discardConfirmBtn = document.getElementById('nhcxDiscardConfirmBtn');
    if (discardConfirmBtn) {
        discardConfirmBtn.addEventListener('click', function () {
            if (pendingDiscardId !== null && pendingDiscardId !== '') {
                executeDiscard(pendingDiscardId);
            }
        });
    }

    var eligibilityBtn = document.getElementById('nhcxWsBtnEligibility');
    if (eligibilityBtn) {
        eligibilityBtn.addEventListener('click', function () {
            if (typeof window.openNhcxEligibilityModal === 'function') {
                window.openNhcxEligibilityModal();
            } else {
                showToast('Eligibility Unavailable', 'Policy & Eligibility check module is not loaded.', 'warning');
            }
        });
    }

    // Expose globals for wizard_modal.php, case_drawer.php & eligibility_modal.php
    window.NhcxWorkspaceReload = function () {
        fetchWorkspace();
    };
    window.NhcxWorkspaceToast = showToast;
    window.showNhcxToast = showToast;

    // Initial load
    fetchWorkspace();
})();
</script>

<?= view('nhcx/partials/case_drawer') ?>
<?= view('nhcx/partials/wizard_modal') ?>
<?= view('nhcx/partials/eligibility_modal') ?>
<?= view('nhcx/partials/query_reply_modal') ?>
