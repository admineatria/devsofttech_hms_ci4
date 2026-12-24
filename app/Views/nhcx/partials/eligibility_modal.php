<?php
$nhcxEligPatientSearchUrl = base_url('nhcx/api/patient-search');
$nhcxEligPolicySearchUrl  = base_url('nhcx/api/policy/search');
$nhcxEligCheckUrl         = base_url('nhcx/api/eligibility/check');
$nhcxEligPatientSyncUrl   = base_url('nhcx/api/patient/sync-master');
$nhcxEligCaseApiBase      = rtrim(base_url('nhcx/api/case'), '/');
$nhcxEligCsrfName         = csrf_token();
$nhcxEligCsrfHash         = csrf_hash();
?>

<style>
    #nhcxEligibilityModal .modal-dialog {
        max-width: min(1060px, 96vw);
    }
    #nhcxEligibilityModal .modal-body {
        scroll-behavior: smooth;
    }
    #nhcxEligibilityModal .nhcx-elig-card {
        border: 1px solid #e2e8f0;
        border-radius: 0.5rem;
        margin-bottom: 1rem;
        background: #ffffff;
    }
    #nhcxEligibilityModal .nhcx-elig-card > .card-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.6rem 1rem;
        font-weight: 600;
        font-size: 0.9rem;
    }
    #nhcxEligibilityModal .nhcx-pt-dropdown {
        position: relative;
    }
    #nhcxEligibilityModal .nhcx-pt-results {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        z-index: 1060;
        max-height: 240px;
        overflow-y: auto;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 0.375rem;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.14);
        margin-top: 2px;
    }
    #nhcxEligibilityModal .nhcx-pt-item {
        padding: 0.5rem 0.75rem;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        transition: background 0.12s ease;
    }
    #nhcxEligibilityModal .nhcx-pt-item:last-child {
        border-bottom: none;
    }
    #nhcxEligibilityModal .nhcx-pt-item:hover {
        background: #f0f6ff;
    }
    #nhcxEligibilityModal .nhcx-policy-card {
        border: 2px solid #e2e8f0;
        border-radius: 0.5rem;
        padding: 0.75rem 0.9rem;
        cursor: pointer;
        transition: border-color 0.14s ease, background-color 0.14s ease, box-shadow 0.14s ease;
        background: #ffffff;
    }
    #nhcxEligibilityModal .nhcx-policy-card:hover {
        border-color: #93c5fd;
        background: #f8fbff;
    }
    #nhcxEligibilityModal .nhcx-policy-card.selected {
        border-color: #0d6efd;
        background: #eff6ff;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.12);
    }
    #nhcxEligibilityModal .nhcx-wallet-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 0.75rem;
    }
    #nhcxEligibilityModal .nhcx-wallet-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.5rem;
        padding: 0.65rem 0.85rem;
    }
    #nhcxEligibilityModal .nhcx-wallet-box.wallet-balance {
        border-color: #198754;
        background: #f0fdf4;
    }
    #nhcxEligibilityModal .nhcx-wallet-box.wallet-exhausted {
        border-color: #dc3545;
        background: #fef2f2;
    }
    #nhcxEligibilityModal .nhcx-wallet-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #64748b;
    }
    #nhcxEligibilityModal .nhcx-wallet-amount {
        font-size: 1.15rem;
        font-weight: 700;
        color: #0f172a;
    }
</style>

<input type="hidden" name="<?= esc($nhcxEligCsrfName) ?>" value="<?= esc($nhcxEligCsrfHash) ?>" id="nhcxEligCsrfFallback">

<div class="modal fade" id="nhcxEligibilityModal" tabindex="-1" aria-labelledby="nhcxEligibilityModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <!-- Header -->
            <div class="modal-header bg-success text-white py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i class="bi bi-shield-check fs-5 flex-shrink-0"></i>
                    <div class="min-w-0">
                        <h5 class="modal-title mb-0 fs-6 fw-bold text-truncate" id="nhcxEligibilityModalLabel">Find Policy &amp; Check Coverage Eligibility</h5>
                        <div class="small opacity-75 text-truncate">Search registered HMIS patient, look up NHCX policies, and verify live in-force wallet balance</div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 ms-auto flex-shrink-0">
                    <span class="badge bg-light text-success fw-semibold">NHCX / PMJAY</span>
                    <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <!-- Body -->
            <div class="modal-body p-3">
                <div id="nhcxEligGlobalAlert" class="alert d-none py-2 px-3 small mb-3" role="alert"></div>

                <!-- SECTION 1: Registered HMIS Patient (with ABHA) -->
                <div class="card nhcx-elig-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-person-search text-success me-2"></i>1. Registered HMIS Patient (with ABHA)</span>
                        <span class="small text-muted fw-normal">Optional — or enter policy identifier manually below</span>
                    </div>
                    <div class="card-body">
                        <div class="nhcx-pt-dropdown mb-2">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" class="form-control" id="nhcxEligPtSearch" placeholder="Search HMIS patient by Name, UHID, ABHA Number, or Mobile..." autocomplete="off">
                                <button type="button" class="btn btn-outline-secondary d-none" id="nhcxEligPtClearBtn" title="Clear selected patient">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                            <div id="nhcxEligPtResults" class="nhcx-pt-results d-none"></div>
                        </div>

                        <!-- Selected Patient Summary Banner -->
                        <div id="nhcxEligPtBanner" class="border rounded p-2 bg-light d-none">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex flex-wrap align-items-center gap-2 small">
                                    <span class="fw-bold text-dark fs-6" id="nhcxEligPtName">-</span>
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis border" id="nhcxEligPtUhid">UHID: -</span>
                                    <span class="badge" id="nhcxEligPtAbhaBadge">ABHA: -</span>
                                    <span class="text-muted"><i class="bi bi-telephone me-1"></i><span id="nhcxEligPtMobile">-</span></span>
                                    <span class="text-muted"><i class="bi bi-person me-1"></i><span id="nhcxEligPtGenderDob">-</span></span>
                                </div>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-xs btn-sm btn-outline-primary py-0 px-2" id="nhcxEligBtnSaveMaster" title="Save updated gender, DOB, mobile, ABHA back to HMIS Patient Master">
                                        <i class="bi bi-save me-1"></i>Save to HMIS Master
                                    </button>
                                    <button type="button" class="btn btn-xs btn-sm btn-outline-secondary py-0 px-2" id="nhcxEligPtChangeBtn">Change</button>
                                </div>
                            </div>
                        </div>

                        <!-- Inline Editable NHCX Required Patient Fields (auto-prefilled from HMIS Master) -->
                        <div class="row g-2 mt-2" id="nhcxEligPtFieldsRow">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold mb-1" for="nhcxEligBeneficiaryName">Beneficiary Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="nhcxEligBeneficiaryName" placeholder="Full patient name">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold mb-1" for="nhcxEligPatientGender">Gender <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" id="nhcxEligPatientGender">
                                    <option value="">-- Select --</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold mb-1" for="nhcxEligPatientDob">DOB <span class="text-danger">*</span></label>
                                <input type="date" class="form-control form-control-sm" id="nhcxEligPatientDob">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold mb-1" for="nhcxEligPatientMobile">Mobile (10d) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="nhcxEligPatientMobile" placeholder="10-digit mobile" maxlength="15">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold mb-1" for="nhcxEligPatientAbha">ABHA (14d for PMJAY)</label>
                                <input type="text" class="form-control form-control-sm" id="nhcxEligPatientAbha" placeholder="14-digit ABHA" maxlength="17">
                            </div>
                        </div>
                        <div id="nhcxEligMasterSyncMsg" class="small mt-1 d-none"></div>
                    </div>
                </div>

                <!-- SECTION 2: Find Policies (participant/get/policies) -->
                <div class="card nhcx-elig-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-card-list text-primary me-2"></i>2. Find Policies (NHCX Registry Lookup)</span>
                        <span class="small text-muted fw-normal" id="nhcxEligPolicyCountLabel"></span>
                    </div>
                    <div class="card-body">
                        <div class="row g-2 align-items-end mb-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold mb-1" for="nhcxEligIdType">Identifier Type</label>
                                <select class="form-select form-select-sm" id="nhcxEligIdType">
                                    <option value="AbhaNumber">ABHA Number</option>
                                    <option value="MemberId">Member / Policy ID</option>
                                    <option value="MobileNo">Mobile Number</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold mb-1" for="nhcxEligIdValue">Identifier Value</label>
                                <input type="text" class="form-control form-control-sm" id="nhcxEligIdValue" placeholder="Enter ABHA, Member ID, or Mobile">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold mb-1" for="nhcxEligScheme">Scheme</label>
                                <select class="form-select form-select-sm" id="nhcxEligScheme">
                                    <option value="PRIVATE">PRIVATE / TPA</option>
                                    <option value="PMJAY">PMJAY</option>
                                    <option value="CGHS">CGHS</option>
                                    <option value="ECHS">ECHS</option>
                                    <option value="STATE">STATE</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="button" class="btn btn-sm btn-primary w-100" id="nhcxEligBtnFindPolicies">
                                    <i class="bi bi-search me-1"></i>Find Policies
                                </button>
                            </div>
                        </div>

                        <div id="nhcxEligPolicyFeedback" class="alert d-none py-2 px-3 small mb-2"></div>

                        <!-- Matching Policies Cards -->
                        <div id="nhcxEligPolicyList" class="row g-2 d-none"></div>

                        <!-- 0 Policies Fallback: Eligibility Discovery -->
                        <div id="nhcxEligDiscoveryBox" class="alert alert-info py-2 px-3 small mb-0 d-none">
                            <div class="fw-semibold mb-2">
                                <i class="bi bi-info-circle me-1"></i>No policies were returned from the NHCX policy lookup. You can run a direct <strong>Eligibility Discovery</strong> check using manual Member ID / Payer ID details:
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1" for="nhcxEligManualMemberId">Member ID</label>
                                    <input type="text" class="form-control form-control-sm" id="nhcxEligManualMemberId" placeholder="Member / Beneficiary ID">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1" for="nhcxEligManualPolicyCode">Policy Code / Number</label>
                                    <input type="text" class="form-control form-control-sm" id="nhcxEligManualPolicyCode" placeholder="Optional policy no.">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1" for="nhcxEligManualPayerId">Payer ID</label>
                                    <input type="text" class="form-control form-control-sm" id="nhcxEligManualPayerId" placeholder="e.g. payer@hcx">
                                    <div id="nhcxEligManualPayerNetwork" class="text-success fw-semibold mt-1 d-none" style="font-size:11.5px;"></div>
                                </div>
                                <div class="col-md-3">
                                    <button type="button" class="btn btn-sm btn-outline-primary w-100" id="nhcxEligBtnDiscovery">
                                        <i class="bi bi-compass me-1"></i>Run Eligibility Discovery
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: Coverage Eligibility Result (validation / discovery) -->
                <div class="card nhcx-elig-card mb-0">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span><i class="bi bi-patch-check text-success me-2"></i>3. Coverage Eligibility Verification</span>
                        <div class="d-flex gap-2 align-items-center">
                            <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="nhcxEligBtnRecheck">
                                <i class="bi bi-arrow-clockwise me-1"></i>Re-check Now
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="nhcxEligBtnCheckDiscovery" disabled title="Send CoverageEligibilityRequest (purpose=discovery) over NHCX">
                                <i class="bi bi-compass me-1"></i>Check Discovery
                            </button>
                            <button type="button" class="btn btn-sm btn-success" id="nhcxEligBtnCheckValidation" disabled>
                                <i class="bi bi-shield-check me-1"></i>Check Eligibility (Validation)
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Idle Prompt -->
                        <div id="nhcxEligIdleState" class="text-center text-muted small py-3">
                            Select a policy above (or use Eligibility Discovery fallback) and click <strong>Check Eligibility (Validation)</strong> to verify live coverage with the payer.
                        </div>

                        <!-- Polling Spinner -->
                        <div id="nhcxEligPollingState" class="text-center py-4 d-none">
                            <div class="spinner-border text-success mb-2" role="status"></div>
                            <div class="fw-semibold text-dark small" id="nhcxEligPollingText">Checking coverage eligibility with payer via NHCX...</div>
                            <div class="text-muted small mt-1" id="nhcxEligPollingSub">Waiting for asynchronous payer response (auto-polling every 2s)...</div>
                        </div>

                        <!-- Resolved Result Container -->
                        <div id="nhcxEligResultState" class="d-none">
                            <!-- Status Banner -->
                            <div id="nhcxEligResultBanner" class="alert py-2 px-3 mb-3"></div>

                            <!-- Desk-readable Error Hint (PAYR-1401 / 10xx / 11xx) -->
                            <div id="nhcxEligErrorHint" class="alert alert-warning py-2 px-3 small mb-3 d-none"></div>

                            <!-- Wallet Balance & Plan Summary -->
                            <div id="nhcxEligWalletSection" class="mb-3 d-none">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small">
                                    <div><strong>Plan:</strong> <span id="nhcxEligPlanName">-</span></div>
                                    <div class="text-muted"><strong>Policy Period:</strong> <span id="nhcxEligPlanPeriod">-</span></div>
                                    <div class="text-muted"><strong>Claim / Inquiry Ref:</strong> <span id="nhcxEligClaimRef">-</span></div>
                                </div>
                                <div class="nhcx-wallet-grid">
                                    <div class="nhcx-wallet-box">
                                        <div class="nhcx-wallet-label">Allowed Amount</div>
                                        <div class="nhcx-wallet-amount" id="nhcxEligAmtAllowed">₹0.00</div>
                                    </div>
                                    <div class="nhcx-wallet-box">
                                        <div class="nhcx-wallet-label">Used Amount</div>
                                        <div class="nhcx-wallet-amount text-secondary" id="nhcxEligAmtUsed">₹0.00</div>
                                    </div>
                                    <div class="nhcx-wallet-box wallet-balance" id="nhcxEligBalanceBox">
                                        <div class="nhcx-wallet-label">Balance Remaining</div>
                                        <div class="nhcx-wallet-amount text-success" id="nhcxEligAmtBalance">₹0.00</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Bar (Start Pre-Auth OR Stop + Discard) -->
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                                <div class="small text-muted" id="nhcxEligResultMeta"></div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-danger d-none" id="nhcxEligBtnDiscard">
                                        <i class="bi bi-trash me-1"></i>Discard Inquiry
                                    </button>
                                    <button type="button" class="btn btn-sm btn-success fw-semibold d-none" id="nhcxEligBtnStartPreauth">
                                        Start Pre-Auth <i class="bi bi-arrow-right ms-1"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                <div class="small text-muted">
                    <i class="bi bi-info-circle me-1"></i>Verified inquiries are cached for 24 hours by the ABDM / NHCX Bridge.
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var PATIENT_SEARCH_URL = <?= json_encode($nhcxEligPatientSearchUrl) ?>;
    var POLICY_SEARCH_URL  = <?= json_encode($nhcxEligPolicySearchUrl) ?>;
    var ELIG_CHECK_URL     = <?= json_encode($nhcxEligCheckUrl) ?>;
    var PATIENT_SYNC_URL   = <?= json_encode($nhcxEligPatientSyncUrl) ?>;
    var CASE_API_BASE      = <?= json_encode($nhcxEligCaseApiBase) ?>;
    var CSRF_TOKEN_NAME    = <?= json_encode($nhcxEligCsrfName) ?>;

    var MAX_POLL_ATTEMPTS = 8; // 8 * 2s = 16s
    var POLL_INTERVAL_MS  = 2000;

    var state = {
        selectedPatient: null,
        policies: [],
        selectedPolicyIdx: -1,
        claimId: null,
        claimNo: '',
        latestSnapshot: null,
        pollTimer: null,
        pollAttempts: 0,
        searchDebounce: null,
        payersById: {},
        payersLoaded: false
    };

    var PAYERS_URL = '<?= esc(base_url('nhcx/api/payers'), 'js') ?>';

    async function loadNhcxPayersForNetworkBadge() {
        if (state.payersLoaded) return;
        try {
            var res = await apiRequest(PAYERS_URL, { method: 'GET' });
            var list = Array.isArray(res.payers) ? res.payers : (Array.isArray(res.data) ? res.data : (Array.isArray(res) ? res : []));
            var map = {};
            for (var i = 0; i < list.length; i++) {
                var item = list[i] || {};
                var pid = String(item.payer_id || item.participant_code || '').trim().toLowerCase();
                if (pid) map[pid] = item;
            }
            state.payersById = map;
            state.payersLoaded = true;
            updateManualPayerNetworkLine();
            if (state.policies && state.policies.length) renderPolicies();
        } catch (_e) {}
    }

    function updateManualPayerNetworkLine() {
        var inp = document.getElementById('nhcxEligManualPayerId');
        var box = document.getElementById('nhcxEligManualPayerNetwork');
        if (!inp || !box) return;
        var key = String(inp.value || '').trim().toLowerCase();
        var payer = key ? state.payersById[key] : null;
        if (payer && payer.on_network === true) {
            var pName = payer.payer_name || payer.short_name || payer.payer_id || key;
            box.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>In network: this hospital has fetched an insurance plan from ' + esc(pName) + '.';
            box.classList.remove('d-none');
        } else {
            box.innerHTML = '';
            box.classList.add('d-none');
        }
    }

    var modalEl = document.getElementById('nhcxEligibilityModal');
    var modalInstance = null;

    function esc(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatInr(val) {
        var n = parseFloat(val);
        if (isNaN(n)) n = 0;
        return '₹' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function getCsrfToken() {
        var input = document.querySelector('input[name="' + CSRF_TOKEN_NAME + '"]');
        if (input && input.value) return input.value;
        if (window.CSRF_GUARD && typeof window.CSRF_GUARD.getToken === 'function') {
            var t = window.CSRF_GUARD.getToken();
            if (t) return t;
        }
        var meta = document.querySelector('meta[name="csrf-token"]') || document.querySelector('meta[name="X-CSRF-TOKEN"]');
        return meta ? (meta.getAttribute('content') || '') : '';
    }

    function syncCsrfToken(newHash) {
        if (!newHash || typeof newHash !== 'string') return;
        var inputs = document.querySelectorAll('input[name="' + CSRF_TOKEN_NAME + '"]');
        for (var i = 0; i < inputs.length; i++) {
            inputs[i].value = newHash;
        }
        if (typeof window.updateCsrfToken === 'function') {
            window.updateCsrfToken(newHash);
        } else if (window.CSRF_GUARD && typeof window.CSRF_GUARD.updateToken === 'function') {
            window.CSRF_GUARD.updateToken(newHash);
        }
    }

    async function apiRequest(url, options) {
        options = options || {};
        var method = (options.method || 'GET').toUpperCase();
        var headers = Object.assign({ 'Accept': 'application/json' }, options.headers || {});

        if (method !== 'GET' && method !== 'HEAD') {
            var token = getCsrfToken();
            if (token) headers['X-CSRF-TOKEN'] = token;
        }

        var fetchOpts = {
            method: method,
            headers: headers,
            credentials: 'same-origin'
        };

        if (options.json !== undefined) {
            headers['Content-Type'] = 'application/json';
            fetchOpts.body = JSON.stringify(options.json);
        }

        var resp = await fetch(url, fetchOpts);
        var headerCsrf = resp.headers.get('X-CSRF-TOKEN') || resp.headers.get('x-csrf-token');
        if (headerCsrf) syncCsrfToken(headerCsrf);

        var text = await resp.text();
        var data = {};
        try {
            data = text ? JSON.parse(text) : {};
        } catch (e) {
            data = { error: text || ('HTTP ' + resp.status) };
        }

        if (data && typeof data === 'object') {
            if (data.csrfHash) syncCsrfToken(data.csrfHash);
            if (data.csrf_hash) syncCsrfToken(data.csrf_hash);
        }

        if (!resp.ok || data.status === 'error' || data.ok === false || data.success === false) {
            var msg = data.message || data.error || data.detail || ('Request failed (HTTP ' + resp.status + ')');
            var err = new Error(msg);
            err.status = resp.status;
            err.payload = data;
            throw err;
        }

        return data;
    }

    function setGlobalAlert(msg, type) {
        var el = document.getElementById('nhcxEligGlobalAlert');
        if (!el) return;
        if (!msg) {
            el.className = 'alert d-none py-2 px-3 small mb-3';
            el.textContent = '';
            return;
        }
        el.className = 'alert alert-' + (type || 'danger') + ' py-2 px-3 small mb-3';
        el.textContent = msg;
    }

    function setPolicyFeedback(msg, type) {
        var el = document.getElementById('nhcxEligPolicyFeedback');
        if (!el) return;
        if (!msg) {
            el.className = 'alert d-none py-2 px-3 small mb-2';
            el.textContent = '';
            return;
        }
        el.className = 'alert alert-' + (type || 'info') + ' py-2 px-3 small mb-2';
        el.textContent = msg;
    }

    function stopPolling() {
        if (state.pollTimer) {
            clearTimeout(state.pollTimer);
            state.pollTimer = null;
        }
    }

    function updateValidationButtonState() {
        var btn = document.getElementById('nhcxEligBtnCheckValidation');
        if (!btn) return;
        var hasSelectedPolicy = state.selectedPolicyIdx >= 0 && !!state.policies[state.selectedPolicyIdx];
        var manualMember = document.getElementById('nhcxEligManualMemberId').value.trim();
        var idType = document.getElementById('nhcxEligIdType').value;
        var idVal = document.getElementById('nhcxEligIdValue').value.trim();
        btn.disabled = !(hasSelectedPolicy || manualMember || (idType === 'MemberId' && idVal));
        var discBtn = document.getElementById('nhcxEligBtnCheckDiscovery');
        if (discBtn) {
            discBtn.disabled = !(hasSelectedPolicy || manualMember || idVal || state.selectedPatient);
        }
    }

    function normEligGender(raw) {
        var g = String(raw || '').trim().toLowerCase();
        if (g === 'm' || g === 'male' || g === '1') return 'male';
        if (g === 'f' || g === 'female' || g === '2') return 'female';
        if (g === 'o' || g === 'other' || g === '3') return 'other';
        return '';
    }

    function renderEligMissingFieldsAlert(message, missingList) {
        var el = document.getElementById('nhcxEligGlobalAlert');
        if (!el) return;
        var itemsHtml = '';
        if (Array.isArray(missingList) && missingList.length) {
            itemsHtml = '<ul class="mb-0 mt-1 ps-3">' + missingList.map(function (m) {
                return '<li><strong>' + esc(m.label || m.key) + ':</strong> ' + esc(m.reason || 'Required') + '</li>';
            }).join('') + '</ul>';
        }
        el.className = 'alert alert-danger py-2 px-3 small mb-3';
        el.innerHTML = '<div class="fw-semibold"><i class="bi bi-exclamation-octagon-fill me-1"></i>' + esc(message || 'Please complete required NHCX fields:') + '</div>' + itemsHtml;
        el.classList.remove('d-none');
    }

    function validateEligPayloadClient(p) {
        var missing = [];
        var add = function (key, label, reason) { missing.push({ key: key, label: label, reason: reason }); };
        if (!p.payer_id || String(p.payer_id).toLowerCase().indexOf('@hcx') === -1) {
            add('payer_id', 'Payer ID (@hcx)', 'Select a policy or enter a valid Payer ID ending with @hcx');
        }
        if (['PMJAY', 'PRIVATE', 'CGHS', 'ECHS', 'STATE'].indexOf(String(p.scheme_code || '').toUpperCase()) === -1) {
            add('scheme_code', 'Scheme Code', 'Select PMJAY, PRIVATE, CGHS, ECHS, or STATE');
        }
        var isDiscovery = String(p.purpose || '').toLowerCase() === 'discovery';
        if (!p.member_id && !p.policy_number && !(isDiscovery && (p.abha_number || p.patient_mobile))) {
            add('member_id', 'Member ID / Policy Number', 'Select a policy or enter Member ID / Policy Number');
        }
        if (!String(p.beneficiary_name || '').trim()) {
            add('beneficiary_name', 'Beneficiary Name', 'Enter patient full name');
        }
        if (!normEligGender(p.patient_gender)) {
            add('patient_gender', 'Patient Gender', 'Select Male, Female, or Other');
        }
        if (!/^\d{4}-\d{2}-\d{2}$/.test(String(p.patient_dob || '').trim())) {
            add('patient_dob', 'Date of Birth', 'Enter valid YYYY-MM-DD date of birth');
        }
        var mobDigits = String(p.patient_mobile || '').replace(/\D+/g, '');
        if (mobDigits.length < 10) {
            add('patient_mobile', 'Patient Mobile', 'Enter a valid 10-digit mobile number');
        }
        if (String(p.scheme_code || '').toUpperCase() === 'PMJAY') {
            var abhaDigits = String(p.abha_number || '').replace(/\D+/g, '');
            if (abhaDigits.length !== 14) {
                add('abha_number', 'ABHA Number (14 digits)', '14-digit ABHA number is mandatory for PMJAY');
            }
        }
        return missing;
    }

    async function handleSaveEligPatientMaster() {
        var pt = state.selectedPatient || {};
        var msgEl = document.getElementById('nhcxEligMasterSyncMsg');
        if (!pt.id && !pt.uhid) {
            if (msgEl) {
                msgEl.className = 'small mt-1 text-warning-emphasis';
                msgEl.textContent = 'Select a registered HMIS patient first to save back to Patient Master.';
                msgEl.classList.remove('d-none');
            }
            return;
        }
        var btn = document.getElementById('nhcxEligBtnSaveMaster');
        if (btn) btn.disabled = true;
        try {
            var res = await apiRequest(PATIENT_SYNC_URL, {
                method: 'POST',
                json: {
                    patient_id: pt.id || 0,
                    hmis_patient_uhid: pt.uhid || '',
                    patient_gender: document.getElementById('nhcxEligPatientGender').value,
                    patient_dob: document.getElementById('nhcxEligPatientDob').value,
                    patient_mobile: document.getElementById('nhcxEligPatientMobile').value.trim(),
                    abha_number: document.getElementById('nhcxEligPatientAbha').value.trim()
                }
            });
            pt.gender = document.getElementById('nhcxEligPatientGender').value;
            pt.dob = document.getElementById('nhcxEligPatientDob').value;
            pt.mobile = document.getElementById('nhcxEligPatientMobile').value.trim();
            pt.abha_number = document.getElementById('nhcxEligPatientAbha').value.trim();
            if (msgEl) {
                msgEl.className = 'small mt-1 text-success fw-semibold';
                msgEl.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>' + esc(res.message || 'Saved to HMIS Patient Master.');
                msgEl.classList.remove('d-none');
            }
        } catch (err) {
            if (msgEl) {
                msgEl.className = 'small mt-1 text-danger';
                msgEl.textContent = err.message || 'Unable to update HMIS Patient Master.';
                msgEl.classList.remove('d-none');
            }
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    // ---- Section 1: HMIS Patient Search ----
    function selectPatient(pt) {
        state.selectedPatient = pt || null;
        var resultsEl = document.getElementById('nhcxEligPtResults');
        var bannerEl = document.getElementById('nhcxEligPtBanner');
        var clearBtn = document.getElementById('nhcxEligPtClearBtn');

        resultsEl.classList.add('d-none');

        if (!pt) {
            bannerEl.classList.add('d-none');
            clearBtn.classList.add('d-none');
            document.getElementById('nhcxEligPtSearch').value = '';
            return;
        }

        document.getElementById('nhcxEligPtSearch').value = pt.name || '';
        clearBtn.classList.remove('d-none');
        bannerEl.classList.remove('d-none');

        document.getElementById('nhcxEligPtName').textContent = pt.name || 'Unnamed Patient';
        document.getElementById('nhcxEligPtUhid').textContent = 'UHID: ' + (pt.uhid || pt.id || '-');
        document.getElementById('nhcxEligPtMobile').textContent = pt.mobile || '-';
        document.getElementById('nhcxEligPtGenderDob').textContent = (pt.gender || '-') + (pt.dob ? (' / ' + pt.dob) : '');

        // Auto-prefill inline editable patient fields from HMIS Patient Master
        document.getElementById('nhcxEligBeneficiaryName').value = pt.name || '';
        document.getElementById('nhcxEligPatientGender').value = normEligGender(pt.gender);
        document.getElementById('nhcxEligPatientDob').value = (pt.dob && /^\d{4}-\d{2}-\d{2}/.test(String(pt.dob))) ? String(pt.dob).slice(0, 10) : '';
        document.getElementById('nhcxEligPatientMobile').value = pt.mobile || '';
        document.getElementById('nhcxEligPatientAbha').value = pt.abha_number || '';
        var syncMsg = document.getElementById('nhcxEligMasterSyncMsg');
        if (syncMsg) syncMsg.classList.add('d-none');

        var abhaBadge = document.getElementById('nhcxEligPtAbhaBadge');
        if (pt.abha_number) {
            abhaBadge.className = 'badge bg-success text-white';
            abhaBadge.innerHTML = '<i class="bi bi-patch-check-fill me-1"></i>ABHA: ' + esc(pt.abha_number);
        } else {
            abhaBadge.className = 'badge bg-warning text-dark';
            abhaBadge.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i>ABHA Missing';
        }

        // Auto-fill Policy Search identifier in order of strength: AbhaNumber -> MobileNo
        if (pt.abha_number) {
            document.getElementById('nhcxEligIdType').value = 'AbhaNumber';
            document.getElementById('nhcxEligIdValue').value = pt.abha_number;
        } else if (pt.mobile) {
            document.getElementById('nhcxEligIdType').value = 'MobileNo';
            document.getElementById('nhcxEligIdValue').value = pt.mobile;
        }
        updateValidationButtonState();
    }

    async function searchPatients(query) {
        var resultsEl = document.getElementById('nhcxEligPtResults');
        if (!query || query.length < 2) {
            resultsEl.classList.add('d-none');
            return;
        }
        try {
            var res = await apiRequest(PATIENT_SEARCH_URL + '?q=' + encodeURIComponent(query), { method: 'GET' });
            var list = Array.isArray(res.patients) ? res.patients : [];
            if (!list.length) {
                resultsEl.innerHTML = '<div class="p-2 small text-muted text-center">No matching HMIS patients found. You can still search policies manually below.</div>';
                resultsEl.classList.remove('d-none');
                return;
            }
            var html = '';
            for (var i = 0; i < list.length; i++) {
                var p = list[i] || {};
                var abhaHtml = p.abha_number
                    ? '<span class="badge bg-success-subtle text-success-emphasis border">ABHA: ' + esc(p.abha_number) + '</span>'
                    : '<span class="badge bg-warning-subtle text-warning-emphasis border">No ABHA</span>';
                html += '<div class="nhcx-pt-item" data-pt-idx="' + i + '">'
                    + '<div class="d-flex justify-content-between align-items-center gap-2">'
                    + '<div class="small fw-semibold text-dark">' + esc(p.name || '-') + ' <span class="text-muted fw-normal">(' + esc(p.uhid || ('#' + p.id)) + ')</span></div>'
                    + abhaHtml
                    + '</div>'
                    + '<div class="text-muted" style="font-size:11.5px;">'
                    + '<i class="bi bi-telephone me-1"></i>' + esc(p.mobile || '-')
                    + ' &bull; ' + esc(p.gender || '-') + (p.dob ? (' / ' + esc(p.dob)) : '')
                    + '</div>'
                    + '</div>';
            }
            resultsEl.innerHTML = html;
            resultsEl._patients = list;
            resultsEl.classList.remove('d-none');
        } catch (err) {
            resultsEl.innerHTML = '<div class="p-2 small text-danger">' + esc(err.message || 'Patient search failed.') + '</div>';
            resultsEl.classList.remove('d-none');
        }
    }

    if (modalEl) {
        modalEl.addEventListener('shown.bs.modal', function () {
            loadNhcxPayersForNetworkBadge();
        });
    }
    var manualPayerInp = document.getElementById('nhcxEligManualPayerId');
    if (manualPayerInp) {
        manualPayerInp.addEventListener('input', updateManualPayerNetworkLine);
        manualPayerInp.addEventListener('change', updateManualPayerNetworkLine);
    }

    // ---- Section 2: Find Policies ----
    function renderPolicies() {
        var listEl = document.getElementById('nhcxEligPolicyList');
        var discBox = document.getElementById('nhcxEligDiscoveryBox');
        var countLbl = document.getElementById('nhcxEligPolicyCountLabel');

        if (!state.policies.length) {
            listEl.innerHTML = '';
            listEl.classList.add('d-none');
            discBox.classList.remove('d-none');
            countLbl.textContent = '0 policies found';
            updateValidationButtonState();
            return;
        }

        discBox.classList.add('d-none');
        countLbl.textContent = state.policies.length + ' policy' + (state.policies.length === 1 ? '' : 's') + ' found';

        var html = '';
        for (var i = 0; i < state.policies.length; i++) {
            var pol = state.policies[i] || {};
            var isSel = i === state.selectedPolicyIdx;
            var payerKey = String(pol.payer_id || '').trim().toLowerCase();
            var payerInfo = payerKey ? state.payersById[payerKey] : null;
            var isOnNetwork = (pol.on_network === true) || !!(payerInfo && payerInfo.on_network === true);
            var resolvedPayerName = pol.payer_name || (payerInfo && (payerInfo.payer_name || payerInfo.short_name)) || pol.payer_id || 'Unknown Payer';
            var inNetworkHtml = isOnNetwork
                ? '<div class="text-success fw-semibold mt-1" style="font-size:11.5px;"><i class="bi bi-check-circle-fill me-1"></i>In network: this hospital has fetched an insurance plan from ' + esc(resolvedPayerName) + '.</div>'
                : '';
            html += '<div class="col-md-6">'
                + '<div class="nhcx-policy-card' + (isSel ? ' selected' : '') + '" data-pol-idx="' + i + '">'
                + '<div class="d-flex justify-content-between align-items-start gap-2 mb-1">'
                + '<div class="form-check mb-0">'
                + '<input class="form-check-input" type="radio" name="nhcxEligPolRadio" ' + (isSel ? 'checked' : '') + '>'
                + '<label class="form-check-label fw-bold text-dark small">' + esc(resolvedPayerName) + '</label>'
                + '</div>'
                + '<span class="badge bg-primary-subtle text-primary-emphasis border">' + esc(pol.policy_code || '-') + '</span>'
                + '</div>'
                + '<div class="small text-primary fw-semibold mb-1">' + esc(pol.product_name || pol.product_id || 'Standard Health Plan') + '</div>'
                + '<div class="text-muted" style="font-size:12px;">'
                + '<div><strong>Member ID:</strong> ' + esc(pol.member_id || '-') + ' &bull; <strong>Beneficiary:</strong> ' + esc(pol.name || '-') + '</div>'
                + '<div><strong>Processor ID:</strong> ' + esc(pol.processing_id || '-') + ' &bull; <strong>Payer ID:</strong> ' + esc(pol.payer_id || '-') + '</div>'
                + '<div><strong>ABHA:</strong> ' + esc(pol.abha_number || '-') + ' &bull; <strong>Mobile:</strong> ' + esc(pol.mobile_number || '-') + '</div>'
                + inNetworkHtml
                + '</div>'
                + '</div>'
                + '</div>';
        }
        listEl.innerHTML = html;
        listEl.classList.remove('d-none');
        updateValidationButtonState();
    }

    async function handleFindPolicies() {
        var idType = document.getElementById('nhcxEligIdType').value;
        var idVal = document.getElementById('nhcxEligIdValue').value.trim();

        if (!idVal) {
            setPolicyFeedback('Please enter an ABHA Number, Member ID, or Mobile Number to search policies.', 'warning');
            return;
        }

        var btn = document.getElementById('nhcxEligBtnFindPolicies');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Searching...';
        setPolicyFeedback('');
        setGlobalAlert('');

        try {
            var res = await apiRequest(POLICY_SEARCH_URL, {
                method: 'POST',
                json: {
                    identifiertype: idType,
                    identifiervalue: idVal
                }
            });
            state.policies = Array.isArray(res.policies) ? res.policies : [];
            state.selectedPolicyIdx = state.policies.length > 0 ? 0 : -1;

            if (state.policies.length === 0 && idType === 'MemberId') {
                document.getElementById('nhcxEligManualMemberId').value = idVal;
            }
            renderPolicies();
            if (state.policies.length > 0) {
                setPolicyFeedback('Found ' + state.policies.length + ' matching policy record(s). Select one and click Check Eligibility.', 'success');
            }
        } catch (err) {
            state.policies = [];
            state.selectedPolicyIdx = -1;
            renderPolicies();
            setPolicyFeedback(err.message || 'Policy lookup failed. You may still run Eligibility Discovery below.', 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-search me-1"></i>Find Policies';
        }
    }

    // ---- Section 3: Coverage Eligibility Check & Polling ----
    function buildErrorHint(errorCode, errorMessage, disposition) {
        var combined = (String(errorCode || '') + ' ' + String(errorMessage || '') + ' ' + String(disposition || '')).toUpperCase();
        if (combined.indexOf('PAYR-1401') !== -1) {
            return 'PAYR-1401: Hospital is not empanelled under this policy — select another policy from lookup.';
        }
        if (/PAYR-10\d{2}/.test(combined)) {
            return 'PAYR-10xx: Policy is not covered, not found, or expired. Do not proceed with cashless admission on a promise.';
        }
        if (/PAYR-11\d{2}/.test(combined)) {
            return 'PAYR-11xx: Eligibility validation error — verify Member ID, Policy Code, and beneficiary details before retrying.';
        }
        return '';
    }

    function showEligibilityState(mode) {
        document.getElementById('nhcxEligIdleState').classList.toggle('d-none', mode !== 'idle');
        document.getElementById('nhcxEligPollingState').classList.toggle('d-none', mode !== 'polling');
        document.getElementById('nhcxEligResultState').classList.toggle('d-none', mode !== 'result');
        document.getElementById('nhcxEligBtnRecheck').classList.toggle('d-none', !state.claimId);
    }

    function renderResolvedSnapshot(raw) {
        var snap = (raw && typeof raw === 'object') ? (raw.snapshot || raw.data || raw) : {};
        var claim = (snap.claim && typeof snap.claim === 'object') ? snap.claim : snap;
        state.latestSnapshot = snap;

        var inforceRaw = claim.inforce !== undefined ? claim.inforce : snap.inforce;
        var errorMsg = claim.error_message || snap.error_message || '';
        var errorCode = claim.error_code || snap.error_code || '';
        var disposition = claim.disposition || snap.disposition || '';
        var checkedAt = claim.checked_at || snap.checked_at || '';

        var isPositive = (inforceRaw === true || inforceRaw === 1 || inforceRaw === '1' || String(inforceRaw).toLowerCase() === 'true');
        var isExplicitNegative = (inforceRaw === false || inforceRaw === 0 || inforceRaw === '0' || String(inforceRaw).toLowerCase() === 'false');

        var allowed = parseFloat(claim.allowed_amount !== undefined ? claim.allowed_amount : (snap.allowed_amount || 0));
        var used = parseFloat(claim.used_amount !== undefined ? claim.used_amount : (snap.used_amount || 0));
        if (isNaN(allowed)) allowed = 0;
        if (isNaN(used)) used = 0;
        var balance = Math.max(0, allowed - used);
        var isExhausted = isPositive && allowed > 0 && balance <= 0;

        var banner = document.getElementById('nhcxEligResultBanner');
        var hintEl = document.getElementById('nhcxEligErrorHint');
        var walletSec = document.getElementById('nhcxEligWalletSection');
        var balanceBox = document.getElementById('nhcxEligBalanceBox');
        var balAmtEl = document.getElementById('nhcxEligAmtBalance');
        var startBtn = document.getElementById('nhcxEligBtnStartPreauth');
        var discardBtn = document.getElementById('nhcxEligBtnDiscard');
        var metaEl = document.getElementById('nhcxEligResultMeta');

        var hintText = buildErrorHint(errorCode, errorMsg, disposition);
        if (hintText) {
            hintEl.innerHTML = '<i class="bi bi-exclamation-octagon-fill me-1"></i><strong>Desk Guidance:</strong> ' + esc(hintText);
            hintEl.classList.remove('d-none');
        } else {
            hintEl.classList.add('d-none');
        }

        if (isPositive && !isExhausted) {
            banner.className = 'alert alert-success py-2 px-3 mb-3';
            banner.innerHTML = '<div class="d-flex align-items-center gap-2">'
                + '<i class="bi bi-check-circle-fill fs-5"></i>'
                + '<div><div class="fw-bold">Policy In-Force — Coverage Verified</div>'
                + '<div class="small">' + esc(disposition || 'Payer confirmed active coverage for this beneficiary.') + '</div>'
                + '</div></div>';
            startBtn.classList.remove('d-none');
            discardBtn.classList.add('d-none');
        } else {
            var reasonText = isExhausted
                ? 'Wallet balance is exhausted (₹0.00 remaining). Do not proceed with cashless admission on a promise.'
                : (errorMsg || disposition || 'Coverage is not in-force or was refused by the payer. Do not proceed with cashless admission on a promise.');
            banner.className = 'alert alert-danger py-2 px-3 mb-3';
            banner.innerHTML = '<div class="d-flex align-items-center gap-2">'
                + '<i class="bi bi-x-octagon-fill fs-5"></i>'
                + '<div><div class="fw-bold">' + (isExhausted ? 'Coverage Exhausted — Stop' : 'Not In-Force / Eligibility Refused — Stop') + '</div>'
                + '<div class="small">' + esc(reasonText) + '</div>'
                + '<div class="small fw-semibold mt-1">Do not proceed with cashless admission on a promise.</div>'
                + '</div></div>';
            startBtn.classList.add('d-none');
            discardBtn.classList.remove('d-none');
        }

        // Wallet & Plan details
        var planName = claim.plan_name || snap.plan_name || '-';
        var pStart = claim.plan_period_start || snap.plan_period_start || '';
        var pEnd = claim.plan_period_end || snap.plan_period_end || '';
        var periodStr = (pStart || pEnd) ? ((pStart || '?') + ' to ' + (pEnd || '?')) : '-';

        document.getElementById('nhcxEligPlanName').textContent = planName;
        document.getElementById('nhcxEligPlanPeriod').textContent = periodStr;
        document.getElementById('nhcxEligClaimRef').textContent = claim.claim_no || state.claimNo || ('Case #' + state.claimId);
        document.getElementById('nhcxEligAmtAllowed').textContent = formatInr(allowed);
        document.getElementById('nhcxEligAmtUsed').textContent = formatInr(used);
        balAmtEl.textContent = formatInr(balance);

        if (isExhausted || !isPositive) {
            balanceBox.className = 'nhcx-wallet-box wallet-exhausted';
            balAmtEl.className = 'nhcx-wallet-amount text-danger';
        } else {
            balanceBox.className = 'nhcx-wallet-box wallet-balance';
            balAmtEl.className = 'nhcx-wallet-amount text-success';
        }
        walletSec.classList.toggle('d-none', !(isPositive || allowed > 0 || planName !== '-'));

        metaEl.textContent = checkedAt ? ('Checked at: ' + checkedAt) : ('Inquiry #' + state.claimId);
        showEligibilityState('result');

        if (isPositive && !isExhausted && typeof window.NhcxWorkspaceReload === 'function') {
            window.NhcxWorkspaceReload();
        }
    }

    function isSnapshotResolved(raw) {
        var snap = (raw && typeof raw === 'object') ? (raw.snapshot || raw.data || raw) : {};
        var claim = (snap.claim && typeof snap.claim === 'object') ? snap.claim : snap;
        if (claim.inforce !== undefined && claim.inforce !== null && claim.inforce !== '') return true;
        if (claim.error_message || snap.error_message) return true;
        if (claim.checked_at && claim.disposition) return true;
        return false;
    }

    async function pollEligibilityOnce(manualTrigger) {
        if (!state.claimId) return;
        stopPolling();

        if (manualTrigger) {
            showEligibilityState('polling');
            document.getElementById('nhcxEligPollingText').textContent = 'Re-checking eligibility snapshot...';
        }

        try {
            var data = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.claimId) + '/snapshot', { method: 'GET' });
            if (isSnapshotResolved(data)) {
                renderResolvedSnapshot(data);
                return;
            }
            state.pollAttempts += 1;
            if (!manualTrigger && state.pollAttempts < MAX_POLL_ATTEMPTS) {
                document.getElementById('nhcxEligPollingSub').textContent =
                    'Waiting for payer callback... (check ' + state.pollAttempts + ' of ' + MAX_POLL_ATTEMPTS + ')';
                state.pollTimer = setTimeout(function () {
                    pollEligibilityOnce(false);
                }, POLL_INTERVAL_MS);
            } else {
                // Still pending after ~16s — show helpful pending banner + Re-check Now button
                showEligibilityState('result');
                var banner = document.getElementById('nhcxEligResultBanner');
                banner.className = 'alert alert-info py-2 px-3 mb-3';
                banner.innerHTML = '<div class="fw-bold"><i class="bi bi-hourglass-split me-1"></i>Payer Response Still Pending</div>'
                    + '<div class="small">Inquiry <strong>' + esc(state.claimNo || ('#' + state.claimId)) + '</strong> has been sent to NHCX. Click <strong>Re-check Now</strong> in a few seconds or monitor it from the Eligible tab.</div>';
                document.getElementById('nhcxEligErrorHint').classList.add('d-none');
                document.getElementById('nhcxEligWalletSection').classList.add('d-none');
                document.getElementById('nhcxEligBtnStartPreauth').classList.add('d-none');
                document.getElementById('nhcxEligBtnDiscard').classList.remove('d-none');
                document.getElementById('nhcxEligResultMeta').textContent = 'Inquiry #' + state.claimId + ' (awaiting payer)';
                if (typeof window.NhcxWorkspaceReload === 'function') {
                    window.NhcxWorkspaceReload();
                }
            }
        } catch (err) {
            setGlobalAlert(err.message || 'Unable to fetch eligibility snapshot.', 'danger');
            showEligibilityState('idle');
        }
    }

    async function handleEligibilityCheck(purpose) {
        stopPolling();
        setGlobalAlert('');

        var pol = (state.selectedPolicyIdx >= 0 && state.policies[state.selectedPolicyIdx]) ? state.policies[state.selectedPolicyIdx] : {};
        var pt = state.selectedPatient || {};

        var idType = document.getElementById('nhcxEligIdType').value;
        var idVal = document.getElementById('nhcxEligIdValue').value.trim();

        var memberId = pol.member_id || document.getElementById('nhcxEligManualMemberId').value.trim() || (idType === 'MemberId' ? idVal : '');
        var policyCode = pol.policy_code || document.getElementById('nhcxEligManualPolicyCode').value.trim() || '';
        var payerId = pol.payer_id || document.getElementById('nhcxEligManualPayerId').value.trim() || '';

        if (purpose === 'discovery') {
            if (!payerId) {
                var discBox = document.getElementById('nhcxEligDiscoveryBox');
                if (discBox) discBox.classList.remove('d-none');
                var manPayer = document.getElementById('nhcxEligManualPayerId');
                if (manPayer && !manPayer.value.trim()) {
                    manPayer.value = '1000004957@hcx';
                }
                payerId = manPayer ? manPayer.value.trim() : '1000004957@hcx';
            }
            if (!memberId) {
                memberId = document.getElementById('nhcxEligPatientAbha').value.trim()
                    || pt.abha_number
                    || document.getElementById('nhcxEligPatientMobile').value.trim()
                    || pt.mobile
                    || idVal
                    || '';
            }
        }

        if (!memberId && purpose === 'validation') {
            setGlobalAlert('Please select a policy or enter a Member ID before running eligibility validation.', 'warning');
            return;
        }

        var payload = {
            member_id: memberId,
            policy_code: policyCode,
            policy_number: policyCode || memberId,
            payer_id: payerId,
            processing_id: pol.processing_id || '',
            payer_name: pol.payer_name || '',
            product_id: pol.product_id || '',
            scheme_code: document.getElementById('nhcxEligScheme').value || 'PRIVATE',
            purpose: purpose || 'validation',
            beneficiary_name: document.getElementById('nhcxEligBeneficiaryName').value.trim() || pt.name || pol.name || '',
            patient_gender: document.getElementById('nhcxEligPatientGender').value || normEligGender(pt.gender),
            patient_dob: document.getElementById('nhcxEligPatientDob').value || pt.dob || '',
            abha_number: document.getElementById('nhcxEligPatientAbha').value.trim() || pt.abha_number || pol.abha_number || (idType === 'AbhaNumber' ? idVal : ''),
            patient_mobile: document.getElementById('nhcxEligPatientMobile').value.trim() || pt.mobile || pol.mobile_number || (idType === 'MobileNo' ? idVal : ''),
            patient_address: pt.address || '',
            hmis_patient_uhid: pt.uhid || '',
            patient_id: pt.id || ''
        };

        var clientMissing = validateEligPayloadClient(payload);
        if (clientMissing.length) {
            renderEligMissingFieldsAlert('Complete all mandatory Stage 1 NHCX fields before checking eligibility:', clientMissing);
            return;
        }

        showEligibilityState('polling');
        document.getElementById('nhcxEligPollingText').textContent = 'Checking coverage eligibility with payer via NHCX...';
        document.getElementById('nhcxEligPollingSub').textContent = 'Submitting ' + payload.purpose + ' request...';

        try {
            var res = await apiRequest(ELIG_CHECK_URL, {
                method: 'POST',
                json: payload
            });
            state.claimId = res.claim_id || res.id || null;
            state.claimNo = res.claim_no || '';
            state.pollAttempts = 0;

            if (!state.claimId) {
                throw new Error(res.message || 'Eligibility check did not return a claim_id.');
            }

            if (res.reused_24h) {
                document.getElementById('nhcxEligPollingSub').textContent = 'Loading cached 24h eligibility result...';
                await pollEligibilityOnce(true);
            } else {
                document.getElementById('nhcxEligPollingSub').textContent = 'Waiting for payer callback (polling every 2s)...';
                state.pollTimer = setTimeout(function () {
                    pollEligibilityOnce(false);
                }, POLL_INTERVAL_MS);
            }
        } catch (err) {
            var serverMissing = err && err.payload && Array.isArray(err.payload.missing_fields) ? err.payload.missing_fields : null;
            if (serverMissing && serverMissing.length) {
                renderEligMissingFieldsAlert(err.message || 'NHCX validation failed:', serverMissing);
            } else {
                setGlobalAlert(err.message || 'Coverage eligibility check failed.', 'danger');
            }
            showEligibilityState('idle');
        }
    }

    async function handleDiscardInquiry() {
        if (!state.claimId) return;
        var btn = document.getElementById('nhcxEligBtnDiscard');
        btn.disabled = true;
        try {
            await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.claimId) + '/discard', {
                method: 'POST',
                json: {}
            });
            state.claimId = null;
            state.claimNo = '';
            showEligibilityState('idle');
            setGlobalAlert('Eligibility inquiry discarded.', 'info');
            if (typeof window.NhcxWorkspaceReload === 'function') {
                window.NhcxWorkspaceReload();
            }
        } catch (err) {
            setGlobalAlert(err.message || 'Failed to discard inquiry.', 'danger');
        } finally {
            btn.disabled = false;
        }
    }

    // ---- Event Bindings ----
    document.getElementById('nhcxEligPtSearch').addEventListener('input', function () {
        var q = this.value.trim();
        clearTimeout(state.searchDebounce);
        if (q.length < 2) {
            document.getElementById('nhcxEligPtResults').classList.add('d-none');
            return;
        }
        state.searchDebounce = setTimeout(function () {
            searchPatients(q);
        }, 280);
    });

    document.getElementById('nhcxEligPtResults').addEventListener('click', function (e) {
        var item = e.target.closest('.nhcx-pt-item');
        if (!item) return;
        var idx = parseInt(item.getAttribute('data-pt-idx'), 10);
        var list = this._patients || [];
        if (list[idx]) selectPatient(list[idx]);
    });

    document.getElementById('nhcxEligPtClearBtn').addEventListener('click', function () {
        selectPatient(null);
    });
    document.getElementById('nhcxEligPtChangeBtn').addEventListener('click', function () {
        selectPatient(null);
        document.getElementById('nhcxEligPtSearch').focus();
    });

    document.getElementById('nhcxEligBtnFindPolicies').addEventListener('click', handleFindPolicies);
    document.getElementById('nhcxEligIdValue').addEventListener('input', updateValidationButtonState);
    document.getElementById('nhcxEligIdType').addEventListener('change', updateValidationButtonState);
    document.getElementById('nhcxEligManualMemberId').addEventListener('input', updateValidationButtonState);

    document.getElementById('nhcxEligPolicyList').addEventListener('click', function (e) {
        var card = e.target.closest('.nhcx-policy-card');
        if (!card) return;
        var idx = parseInt(card.getAttribute('data-pol-idx'), 10);
        if (!isNaN(idx)) {
            state.selectedPolicyIdx = idx;
            renderPolicies();
        }
    });

    var saveMasterBtn = document.getElementById('nhcxEligBtnSaveMaster');
    if (saveMasterBtn) {
        saveMasterBtn.addEventListener('click', handleSaveEligPatientMaster);
    }

    document.getElementById('nhcxEligBtnCheckValidation').addEventListener('click', function () {
        handleEligibilityCheck('validation');
    });

    var btnCheckDisc = document.getElementById('nhcxEligBtnCheckDiscovery');
    if (btnCheckDisc) {
        btnCheckDisc.addEventListener('click', function () {
            handleEligibilityCheck('discovery');
        });
    }

    document.getElementById('nhcxEligBtnDiscovery').addEventListener('click', function () {
        handleEligibilityCheck('discovery');
    });

    document.getElementById('nhcxEligBtnRecheck').addEventListener('click', function () {
        pollEligibilityOnce(true);
    });

    document.getElementById('nhcxEligBtnDiscard').addEventListener('click', handleDiscardInquiry);

    document.getElementById('nhcxEligBtnStartPreauth').addEventListener('click', function () {
        if (!state.claimId) return;
        var cid = state.claimId;
        var pol = (state.selectedPolicyIdx >= 0 && state.policies[state.selectedPolicyIdx]) ? state.policies[state.selectedPolicyIdx] : {};
        var pt = state.selectedPatient || {};
        var rowFallback = {
            id: cid,
            claim_no: state.claimNo || '',
            scheme_code: document.getElementById('nhcxEligScheme').value || 'PRIVATE',
            payer_name: pol.payer_name || '',
            policy_number: pol.policy_code || pol.member_id || '',
            beneficiary_name: pt.name || pol.name || '',
            patient_gender: pt.gender || '',
            patient_dob: pt.dob || '',
            abha_number: pt.abha_number || pol.abha_number || '',
            patient_mobile: pt.mobile || pol.mobile_number || '',
            patient_address: pt.address || ''
        };
        if (modalInstance) modalInstance.hide();
        if (typeof window.openNhcxWizard === 'function') {
            window.openNhcxWizard(cid, 'preauth', rowFallback);
        }
    });

    if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', function () {
            stopPolling();
        });
    }

    // ---- Public Entrypoint ----
    window.openNhcxEligibilityModal = function (prefillPatient) {
        stopPolling();
        state.selectedPatient = null;
        state.policies = [];
        state.selectedPolicyIdx = -1;
        state.claimId = null;
        state.claimNo = '';
        state.latestSnapshot = null;
        state.pollAttempts = 0;

        setGlobalAlert('');
        setPolicyFeedback('');
        document.getElementById('nhcxEligPtSearch').value = '';
        document.getElementById('nhcxEligPtResults').classList.add('d-none');
        document.getElementById('nhcxEligPtBanner').classList.add('d-none');
        document.getElementById('nhcxEligPtClearBtn').classList.add('d-none');
        document.getElementById('nhcxEligIdType').value = 'AbhaNumber';
        document.getElementById('nhcxEligIdValue').value = '';
        document.getElementById('nhcxEligScheme').value = 'PRIVATE';
        document.getElementById('nhcxEligManualMemberId').value = '';
        document.getElementById('nhcxEligManualPolicyCode').value = '';
        document.getElementById('nhcxEligManualPayerId').value = '';
        document.getElementById('nhcxEligPolicyList').classList.add('d-none');
        document.getElementById('nhcxEligPolicyList').innerHTML = '';
        document.getElementById('nhcxEligDiscoveryBox').classList.add('d-none');
        document.getElementById('nhcxEligPolicyCountLabel').textContent = '';

        showEligibilityState('idle');
        updateValidationButtonState();

        if (prefillPatient && typeof prefillPatient === 'object') {
            selectPatient(prefillPatient);
        }

        if (!modalInstance && window.bootstrap && window.bootstrap.Modal) {
            modalInstance = new window.bootstrap.Modal(modalEl);
        }
        if (modalInstance) {
            modalInstance.show();
        }
    };
})();
</script>
