<?php
$nhcxCaseApiBase         = rtrim(base_url('nhcx/api/case'), '/');
$nhcxDoctorsApiUrl       = base_url('nhcx/api/doctors');
$nhcxComplaintsMasterUrl = base_url('nhcx/api/complaints-master');
$nhcxOpdComplaintsUrl    = base_url('nhcx/api/patient-opd-complaints');
$nhcxDiagnosisMasterUrl  = base_url('nhcx/api/diagnosis-master');
$nhcxCsrfName            = csrf_token();
$nhcxCsrfHash            = csrf_hash();
?>

<style>
    #nhcxWizardModal .modal-dialog {
        max-width: min(1180px, 96vw);
    }
    #nhcxWizardModal .modal-body {
        scroll-behavior: smooth;
    }
    #nhcxWizardModal .form-label {
        font-size: 13px;
    }
    #nhcxWizardModal .form-control-sm,
    #nhcxWizardModal .form-select-sm {
        font-size: 13px;
    }
    #nhcxWizardModal .nhcx-stepper {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.75rem 1.25rem;
    }
    #nhcxWizardModal .nhcx-step-btn {
        flex: 1 1 0;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.55rem 0.85rem;
        border: 1px solid #dee2e6;
        border-radius: 0.5rem;
        background: #ffffff;
        color: #495057;
        font-size: 0.85rem;
        font-weight: 600;
        text-align: left;
        transition: all 0.15s ease;
    }
    #nhcxWizardModal .nhcx-step-btn:hover {
        border-color: #0d6efd;
        background: #f0f6ff;
    }
    #nhcxWizardModal .nhcx-step-btn.active {
        border-color: #0d6efd;
        background: #0d6efd;
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(13, 110, 253, 0.22);
    }
    #nhcxWizardModal .nhcx-step-btn.completed {
        border-color: #198754;
        background: #f0fdf4;
        color: #146c43;
    }
    #nhcxWizardModal .nhcx-step-num {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        font-weight: 700;
        background: #e9ecef;
        color: #495057;
        flex-shrink: 0;
    }
    #nhcxWizardModal .nhcx-step-btn.active .nhcx-step-num {
        background: rgba(255, 255, 255, 0.25);
        color: #ffffff;
    }
    #nhcxWizardModal .nhcx-step-btn.completed .nhcx-step-num {
        background: #198754;
        color: #ffffff;
    }
    #nhcxWizardModal .nhcx-section-card {
        border: 1px solid #e2e8f0;
        border-radius: 0.5rem;
        margin-bottom: 1rem;
        background: #ffffff;
    }
    #nhcxWizardModal .nhcx-section-card > .card-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.65rem 1rem;
        font-weight: 600;
        font-size: 0.92rem;
    }
    #nhcxWizardModal .nhcx-kyc-panel {
        background: #f8fbff;
        border: 1px solid #cfe2ff;
        border-radius: 0.5rem;
        padding: 0.9rem 1rem;
    }
    #nhcxWizardModal .nhcx-policy-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 0.75rem;
    }
    #nhcxWizardModal .nhcx-policy-item {
        background: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 0.375rem;
        padding: 0.5rem 0.75rem;
    }
    #nhcxWizardModal .nhcx-policy-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #6c757d;
        margin-bottom: 0.15rem;
    }
    #nhcxWizardModal .nhcx-policy-val {
        font-size: 0.88rem;
        font-weight: 600;
        color: #1e293b;
        word-break: break-word;
    }
    #nhcxWizardModal .nhcx-clinical-row {
        padding: 0.75rem 0;
        border-bottom: 1px dashed #e2e8f0;
    }
    #nhcxWizardModal .nhcx-clinical-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    #nhcxWizardModal .nhcx-clinical-row:first-child {
        padding-top: 0;
    }
    #nhcxWizardModal .nhcx-ac-wrap {
        position: relative;
    }
    #nhcxWizardModal .nhcx-ac-list {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        z-index: 1065;
        max-height: 210px;
        overflow-y: auto;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 0.375rem;
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.14);
        margin-top: 2px;
    }
    #nhcxWizardModal .nhcx-ac-item {
        padding: 0.4rem 0.65rem;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        font-size: 12.5px;
    }
    #nhcxWizardModal .nhcx-ac-item:last-child {
        border-bottom: none;
    }
    #nhcxWizardModal .nhcx-ac-item:hover,
    #nhcxWizardModal .nhcx-ac-item.active {
        background: #dbeafe;
        color: #0d6efd;
        font-weight: 600;
    }
    #nhcxWizardModal .nhcx-comorb-chip {
        font-size: 11.5px;
        padding: 0.15rem 0.5rem;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        cursor: pointer;
        transition: all 0.12s ease;
    }
    #nhcxWizardModal .nhcx-comorb-chip:hover {
        border-color: #0d6efd;
        background: #eff6ff;
        color: #0d6efd;
    }
    #nhcxWizardModal .nhcx-comorb-chip.active {
        border-color: #0d6efd;
        background: #0d6efd;
        color: #ffffff;
    }
    #nhcxWizardToastStack {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 1095;
        display: flex;
        flex-direction: column;
        gap: 8px;
        max-width: 390px;
        width: calc(100vw - 40px);
        pointer-events: none;
    }
    .nhcx-wiz-toast {
        pointer-events: auto;
        background: #ffffff;
        border: 1px solid #dee2e6;
        border-left: 4px solid #198754;
        border-radius: 8px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.16);
        padding: 10px 14px;
        font-size: 0.875rem;
    }
    .nhcx-wiz-toast.toast-danger  { border-left-color: #dc3545; }
    .nhcx-wiz-toast.toast-warning { border-left-color: #fd7e14; }
    .nhcx-wiz-toast.toast-info    { border-left-color: #0d6efd; }
</style>

<input type="hidden" name="<?= esc($nhcxCsrfName) ?>" value="<?= esc($nhcxCsrfHash) ?>" id="nhcxWizardCsrfFallback">

<div class="modal fade" id="nhcxWizardModal" tabindex="-1" aria-labelledby="nhcxWizardModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <!-- Modal Header -->
            <div class="modal-header bg-primary text-white py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i class="bi bi-hospital fs-5 flex-shrink-0"></i>
                    <div class="min-w-0">
                        <h5 class="modal-title mb-0 fs-6 fw-bold text-truncate" id="nhcxWizardModalLabel">NHCX Pre-Authorization Wizard</h5>
                        <div class="small opacity-75 text-truncate" id="nhcxWizardSubtitle">Loading case details...</div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 ms-auto flex-shrink-0">
                    <span class="badge bg-light text-primary fw-semibold text-uppercase" id="nhcxWizardModeBadge">PREAUTH</span>
                    <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <!-- 3-Step Stepper Header -->
            <div class="nhcx-stepper" id="nhcxWizardStepper">
                <button type="button" class="nhcx-step-btn active" data-step="1" id="nhcxStepBtn1">
                    <span class="nhcx-step-num">1</span>
                    <span>Step 1: General &amp; KYC</span>
                </button>
                <button type="button" class="nhcx-step-btn" data-step="2" id="nhcxStepBtn2">
                    <span class="nhcx-step-num">2</span>
                    <span>Step 2: Procedures, Questionnaire &amp; Docs</span>
                </button>
                <button type="button" class="nhcx-step-btn" data-step="3" id="nhcxStepBtn3">
                    <span class="nhcx-step-num">3</span>
                    <span>Step 3: Declarations &amp; Submit</span>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body p-3">
                <!-- Loading State -->
                <div id="nhcxWizardLoader" class="text-center py-5 d-none">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="text-muted small">Fetching case snapshot from ABDM / NHCX Bridge...</div>
                </div>

                <!-- Global Alert Banner inside Modal -->
                <div id="nhcxWizardAlert" class="alert d-none py-2 px-3 mb-3 small" role="alert"></div>

                <!-- Compact Next-Step Guidance Strip (Item #5) -->
                <div id="nhcxWizardNextStrip" class="d-none d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 mb-3 rounded-3 border bg-light small">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle" id="nhcxNextStageBadge">PREAUTH</span>
                        <span class="text-muted" id="nhcxNextOpenedAt"></span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted fw-semibold">Next:</span>
                        <span class="badge bg-dark text-white" id="nhcxNextActionText">Complete dossier &amp; submit</span>
                    </div>
                </div>

                <!-- Dynamic NHCX Readiness Checklist Bar -->
                <div id="nhcxReadinessBar" class="border rounded-3 px-3 py-2 mb-3 small d-none">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div id="nhcxReadinessTitle" class="fw-semibold"></div>
                        <span id="nhcxReadinessBadge" class="badge"></span>
                    </div>
                    <div id="nhcxReadinessChips" class="d-flex flex-wrap gap-1 mt-2 d-none"></div>
                </div>

                <!-- Payer Query Details & Hospital Reply Panel (visible when open_query exists or mode === 'query_reply') -->
                <div id="nhcxQueryBannerCard" class="card border-warning mb-3 d-none" style="border-left: 4px solid #f59e0b !important; background:#fffbeb;">
                    <div class="card-header bg-warning-subtle py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="fw-bold text-warning-emphasis small">
                            <i class="bi bi-question-circle-fill me-1"></i>Payer Query Raised — Action Required
                        </div>
                        <div class="small text-muted" id="nhcxQueryMeta"></div>
                    </div>
                    <div class="card-body py-2 px-3">
                        <div class="small text-muted mb-1 fw-semibold">What the Payer / Adjudicator Asked:</div>
                        <div id="nhcxQueryQuestionBox" class="p-2 bg-white border border-warning-subtle rounded fw-bold text-dark mb-2" style="font-size:13.5px;"></div>
                        <div id="nhcxQueryReplyWrap" class="d-none">
                            <label class="form-label small fw-semibold text-dark mb-1" for="nhcxQueryAnswerText">
                                Hospital Query Response / Clarification Remarks <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control form-control-sm" id="nhcxQueryAnswerText" rows="2" placeholder="Enter your response to the payer query (e.g. Pathlab Report of Malaria attached)..."></textarea>
                            <div class="small text-muted mt-1">
                                <i class="bi bi-paperclip me-1"></i>Upload any requested document(s) in <strong>Step 2 → Procedure Related Documents</strong> below, then proceed to <strong>Step 3 → Submit</strong>.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Wizard Form Body -->
                <div id="nhcxWizardContent" class="d-none">
                    <!-- Pre-Auth Read-Only Protection Banner (shown in Final Claim mode) -->
                    <div id="nhcxPreauthLockBar" class="d-none alert alert-warning border-warning-subtle py-2 px-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                        <div>
                            <i class="bi bi-lock-fill text-warning-emphasis me-1"></i>
                            <strong>Pre-Auth Approved Data is Read-Only</strong>
                            <span class="text-muted ms-1">to prevent accidental changes. Discharge, Final Bill, new Procedures, additional Doctors, and Claim Documents remain editable.</span>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-warning text-dark py-0 px-2" id="nhcxBtnTogglePreauthLock">
                            <i class="bi bi-unlock me-1"></i>Unlock Pre-Auth Fields
                        </button>
                    </div>

                    <!-- ===================== STEP 1 ===================== -->
                    <div class="nhcx-step-pane" id="nhcxStepPane1">
                        <!-- S18. PMJAY Beneficiary Verification / Proof of Presence Card (shown when PMJAY / gov payer) -->
                        <div class="card nhcx-section-card border-primary-subtle d-none" id="nhcxPmjayBiometricCard">
                            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 bg-primary-subtle bg-opacity-25">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span><i class="bi bi-fingerprint text-primary me-1"></i><strong id="nhcxBioCardTitle">Beneficiary Verification (PMJAY)</strong></span>
                                    <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle" id="nhcxBioStageBadge">Preauth Stage</span>
                                    <span class="badge bg-warning text-dark" id="nhcxBioStatusChip">Not verified: Consent Questionnaire stands in</span>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 d-none" id="nhcxBtnBioRefreshToken" style="font-size:11.5px;"><i class="bi bi-arrow-clockwise me-1"></i>Refresh Token</button>
                                </div>
                            </div>
                            <div class="card-body py-2 px-3 small">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <div class="btn-group btn-group-sm" role="group" id="nhcxBioMethodGroup">
                                        <button type="button" class="btn btn-primary nhcx-bio-method active" data-bio-method="fingerprint"><i class="bi bi-fingerprint me-1"></i>Fingerprint</button>
                                        <button type="button" class="btn btn-outline-primary nhcx-bio-method" data-bio-method="iris"><i class="bi bi-eye me-1"></i>Iris</button>
                                        <button type="button" class="btn btn-outline-primary nhcx-bio-method" data-bio-method="face"><i class="bi bi-person-bounding-box me-1"></i>Face</button>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="btn btn-sm btn-primary" id="nhcxBtnBioStart"><i class="bi bi-shield-check me-1"></i>Authenticate Beneficiary</button>
                                        <button type="button" class="btn btn-sm btn-outline-info" id="nhcxBtnPushCareVerify" title="Send bedside biometric / photo task to E-Atria CareVerify Mobile"><i class="bi bi-phone-vibrate me-1"></i>Send to CareVerify Mobile</button>
                                        <button type="button" class="btn btn-sm btn-outline-warning text-dark" id="nhcxBtnPushDoctorQuery" title="Push payer clinical query to Doctor Mobile/Tablet"><i class="bi bi-chat-dots me-1"></i>Send Query to Doctor</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="nhcxBtnBioConsentToggle"><i class="bi bi-file-earmark-check me-1"></i>Upload Consent Fallback (<span id="nhcxBioConsentCodeLbl">100024</span>)</button>
                                    </div>
                                </div>

                                <!-- Biometric Capture / Face Panel -->
                                <?= view('partials/abdm_rd_service_js') ?>
                                <div id="nhcxBioCapturePanel" class="d-none border rounded p-3 mb-2 bg-light">
                                    <div id="nhcxBioRdPane">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span class="fw-semibold text-dark" id="nhcxBioPromptTxt">Fingerprint: place finger on RD device</span>
                                                <span class="badge bg-secondary rounded-pill" id="nhcxBioRdBadge">Checking RD...</span>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-primary" id="nhcxBtnBioCaptureRd"><i class="bi bi-fingerprint me-1"></i>Scan &amp; Verify (MFS110)</button>
                                        </div>
                                        <div class="text-center py-2 bg-white border rounded mb-2">
                                            <div id="nhcxBioGaugeWrap" class="mb-1"></div>
                                            <div class="small text-muted" id="nhcxBioScanHint">Keep the patient's finger ready on the scanner, then click <strong>Scan &amp; Verify</strong>.</div>
                                        </div>
                                        <details class="small text-muted mb-2">
                                            <summary style="cursor:pointer;">Manual PID XML (advanced — only if scanner is on another desk)</summary>
                                            <textarea class="form-control form-control-sm font-monospace mt-2" id="nhcxBioPidXml" rows="2" placeholder="Paste PID block XML here only if using another machine..."></textarea>
                                        </details>
                                    </div>
                                    <div id="nhcxBioFacePane" class="d-none">
                                        <div class="row g-2 align-items-center mb-2">
                                            <div class="col-md-7">
                                                <div class="fw-semibold text-dark mb-1">Face Auth via ABHA App</div>
                                                <div class="text-muted mb-2" id="nhcxBioFaceHint">Scan QR code in ABHA app, then enter 12-digit Aadhaar &amp; linked mobile to verify.</div>
                                                <div class="row g-2">
                                                    <div class="col-6"><input type="text" maxlength="12" class="form-control form-control-sm" id="nhcxBioFaceAadhaar" placeholder="12-digit Aadhaar"></div>
                                                    <div class="col-6"><input type="text" maxlength="10" class="form-control form-control-sm" id="nhcxBioFaceMobile" placeholder="Aadhaar-linked Mobile"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-5 text-center" id="nhcxBioFaceQrBox">
                                                <div class="border rounded bg-white p-2 text-muted small">QR appears on Authenticate</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="nhcxBtnBioCancel">Cancel</button>
                                        <button type="button" class="btn btn-sm btn-success" id="nhcxBtnBioVerify"><i class="bi bi-check2-circle me-1"></i>Verify &amp; Save User Token</button>
                                    </div>
                                </div>

                                <!-- Consent Fallback Upload Panel (100024 for Preauth, 100466 for Discharge) -->
                                <div id="nhcxBioConsentPanel" class="d-none border border-warning-subtle rounded p-2 mb-2 bg-warning-subtle bg-opacity-10">
                                    <div class="fw-semibold text-dark mb-1" id="nhcxBioConsentTitle">Aadhaar Exemption / Authentication Consent (Questionnaire 100024)</div>
                                    <div class="text-muted mb-2">When biometric capture is not possible, upload the signed consent declaration (PDF/JPG/PNG, max 2 MB) to satisfy PMJAY PAYR-1256 / PAYR-1363.</div>
                                    <div class="row g-2 align-items-center">
                                        <div class="col-md-8"><input type="file" class="form-control form-control-sm" id="nhcxBioConsentFile" accept=".pdf,.jpg,.jpeg,.png"></div>
                                        <div class="col-md-4"><button type="button" class="btn btn-sm btn-warning text-dark w-100 fw-semibold" id="nhcxBtnBioConsentUpload"><i class="bi bi-upload me-1"></i>Upload Signed Consent</button></div>
                                    </div>
                                </div>

                                <div id="nhcxBioFeedback" class="alert d-none py-1 px-2 small mb-0"></div>
                            </div>
                        </div>

                        <!-- 1. Policy Information Card (Full Width) -->
                        <div class="card nhcx-section-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-shield-check text-primary me-2"></i>Policy Information</span>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis border" id="nhcxPolicyStatusBadge">-</span>
                            </div>
                            <div class="card-body py-2 px-3">
                                <div class="nhcx-policy-grid" id="nhcxPolicySummaryGrid">
                                    <div class="nhcx-policy-item">
                                        <div class="nhcx-policy-label">Scheme</div>
                                        <div class="nhcx-policy-val" id="nhcxPolScheme">-</div>
                                    </div>
                                    <div class="nhcx-policy-item">
                                        <div class="nhcx-policy-label">Payer / TPA</div>
                                        <div class="nhcx-policy-val" id="nhcxPolPayer">-</div>
                                    </div>
                                    <div class="nhcx-policy-item">
                                        <div class="nhcx-policy-label">Policy / Member ID</div>
                                        <div class="nhcx-policy-val" id="nhcxPolMemberId">-</div>
                                    </div>
                                    <div class="nhcx-policy-item">
                                        <div class="nhcx-policy-label">Claim No.</div>
                                        <div class="nhcx-policy-val" id="nhcxPolClaimNo">-</div>
                                    </div>
                                    <div class="nhcx-policy-item">
                                        <div class="nhcx-policy-label">Entitlement Details</div>
                                        <div class="nhcx-policy-val" id="nhcxPolEntitlement">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Patient Details Card (Full Width) with ABDM M1 KYC Gate -->
                        <div class="card nhcx-section-card">
                            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span><i class="bi bi-person-vcard text-primary me-1"></i>Patient Details &amp; ABDM M1 KYC</span>
                                    <span id="nhcxKycStatusBadge" class="badge bg-warning text-dark">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>KYC Pending — Required for Pre-Auth
                                    </span>
                                </div>
                                <div class="d-flex gap-2 flex-wrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="nhcxBtnOpenVerifyAbha">
                                        <i class="bi bi-search me-1"></i>Find / Verify ABHA
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-success" id="nhcxBtnOpenCreateAbha">
                                        <i class="bi bi-person-plus me-1"></i>Create ABHA
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <!-- Guardrail Alert when trying to advance without KYC -->
                                <div id="nhcxKycGuardAlert" class="alert alert-warning py-2 px-3 small d-none mb-3">
                                    <i class="bi bi-shield-exclamation me-1"></i>
                                    <strong>ABDM M1 KYC is mandatory for Pre-Authorization.</strong>
                                    Complete OTP Verification, ABHA Enrolment, or Direct Biometric/Consent KYC below before advancing to Step 2. You can still click <strong>Save Draft</strong> at any time.
                                </div>

                                <!-- Inline ABDM M1 KYC Panel -->
                                <div id="nhcxKycPanel" class="nhcx-kyc-panel mb-3 d-none">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <ul class="nav nav-pills nav-sm gap-1" id="nhcxKycTabs" role="tablist">
                                            <li class="nav-item" role="presentation">
                                                <button type="button" class="nav-link py-1 px-2 small active" data-kyc-tab="search" id="nhcxKycTabSearch">
                                                    <i class="bi bi-search me-1"></i>Search ABHA
                                                </button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button type="button" class="nav-link py-1 px-2 small" data-kyc-tab="otp" id="nhcxKycTabOtp">
                                                    <i class="bi bi-key me-1"></i>OTP Verify / Enrol
                                                </button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button type="button" class="nav-link py-1 px-2 small" data-kyc-tab="direct" id="nhcxKycTabDirect">
                                                    <i class="bi bi-fingerprint me-1"></i>Biometric / Face / Consent
                                                </button>
                                            </li>
                                        </ul>
                                        <button type="button" class="btn-close btn-sm" id="nhcxBtnCloseKycPanel" aria-label="Close KYC panel"></button>
                                    </div>

                                    <div id="nhcxKycFeedback" class="alert d-none py-2 px-3 small mb-2"></div>

                                    <!-- Tab A: Search ABHA -->
                                    <div class="nhcx-kyc-tab-pane" id="nhcxKycPaneSearch">
                                        <div class="row g-2 align-items-end">
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold mb-1">Search By</label>
                                                <select class="form-select form-select-sm" id="nhcxKycSearchType">
                                                    <option value="ABHA_NUMBER">ABHA Number (14-digit)</option>
                                                    <option value="ABHA_ADDRESS">ABHA Address (@abdm / @sbx)</option>
                                                    <option value="MOBILE">Mobile Number</option>
                                                </select>
                                            </div>
                                            <div class="col-md-5">
                                                <label class="form-label small fw-semibold mb-1">Identifier Value</label>
                                                <input type="text" class="form-control form-control-sm" id="nhcxKycSearchValue" placeholder="Enter ABHA number, address, or mobile">
                                            </div>
                                            <div class="col-md-3">
                                                <button type="button" class="btn btn-sm btn-primary w-100" id="nhcxBtnKycSearch">
                                                    <i class="bi bi-search me-1"></i>Search ABHA
                                                </button>
                                            </div>
                                        </div>
                                        <div id="nhcxKycSearchResults" class="mt-2 d-none"></div>
                                    </div>

                                    <!-- Tab B: Generate & Verify OTP -->
                                    <div class="nhcx-kyc-tab-pane d-none" id="nhcxKycPaneOtp">
                                        <div class="row g-2 align-items-end">
                                            <div class="col-md-3">
                                                <label class="form-label small fw-semibold mb-1">Action</label>
                                                <select class="form-select form-select-sm" id="nhcxKycAuthAction">
                                                    <option value="verify">Verify Existing ABHA</option>
                                                    <option value="enrol">Enrol / Create ABHA</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small fw-semibold mb-1">Auth Mode</label>
                                                <select class="form-select form-select-sm" id="nhcxKycAuthMode">
                                                    <option value="ABHA_OTP">ABHA OTP</option>
                                                    <option value="AADHAAR_OTP">Aadhaar OTP</option>
                                                    <option value="MOBILE_OTP">Mobile OTP</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold mb-1">Identifier (ABHA / Aadhaar / Mobile)</label>
                                                <input type="text" class="form-control form-control-sm" id="nhcxKycIdentifier" placeholder="Enter identifier">
                                            </div>
                                            <div class="col-md-2">
                                                <button type="button" class="btn btn-sm btn-primary w-100" id="nhcxBtnGenerateOtp">
                                                    Send OTP
                                                </button>
                                            </div>
                                        </div>

                                        <div id="nhcxKycOtpVerifyBox" class="row g-2 align-items-end mt-2 pt-2 border-top d-none">
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold mb-1">Enter OTP <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control form-control-sm" id="nhcxKycOtpInput" maxlength="8" placeholder="6-digit OTP">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold mb-1">Mobile (optional / for Aadhaar Enrol)</label>
                                                <input type="text" class="form-control form-control-sm" id="nhcxKycOtpMobile" maxlength="15" placeholder="10-digit mobile">
                                            </div>
                                            <div class="col-md-4">
                                                <button type="button" class="btn btn-sm btn-success w-100" id="nhcxBtnVerifyOtp">
                                                    <i class="bi bi-check2-circle me-1"></i>Verify OTP &amp; Auto-Fill
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Tab C: Direct Biometric / Face / Consent Form -->
                                    <div class="nhcx-kyc-tab-pane d-none" id="nhcxKycPaneDirect">
                                        <div class="row g-2 align-items-end">
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold mb-1">Direct KYC Mode</label>
                                                <select class="form-select form-select-sm" id="nhcxKycDirectMode">
                                                    <option value="BIOMETRIC_FP">Biometric Fingerprint (BIOMETRIC_FP)</option>
                                                    <option value="BIOMETRIC_IRIS">Biometric Iris (BIOMETRIC_IRIS)</option>
                                                    <option value="FACE_AUTH">Face Authentication (FACE_AUTH)</option>
                                                    <option value="CONSENT_FORM">Signed Consent Form (CONSENT_FORM)</option>
                                                </select>
                                            </div>
                                            <div class="col-md-5">
                                                <label class="form-label small fw-semibold mb-1">Signed Consent File <span class="text-muted">(optional PDF/Image)</span></label>
                                                <input type="file" class="form-control form-control-sm" id="nhcxKycConsentFile" accept=".pdf,.jpg,.jpeg,.png">
                                            </div>
                                            <div class="col-md-3">
                                                <button type="button" class="btn btn-sm btn-success w-100" id="nhcxBtnKycDirect">
                                                    <i class="bi bi-shield-check me-1"></i>Complete Direct KYC
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Patient Form Fields -->
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxBeneficiaryName">Beneficiary Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" id="nhcxBeneficiaryName" placeholder="Full beneficiary name">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxPatientGender">Gender</label>
                                        <select class="form-select form-select-sm" id="nhcxPatientGender">
                                            <option value="">-- Select --</option>
                                            <option value="M">Male</option>
                                            <option value="F">Female</option>
                                            <option value="O">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxPatientDob">Date of Birth</label>
                                        <input type="date" class="form-control form-control-sm" id="nhcxPatientDob">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxAbhaNumber">ABHA Number</label>
                                        <input type="text" class="form-control form-control-sm" id="nhcxAbhaNumber" placeholder="XX-XXXX-XXXX-XXXX">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxPatientMobile">Mobile Number</label>
                                        <input type="text" class="form-control form-control-sm" id="nhcxPatientMobile" placeholder="10-digit mobile">
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxPatientAddress">Address</label>
                                        <input type="text" class="form-control form-control-sm" id="nhcxPatientAddress" placeholder="Complete residential address">
                                    </div>
                                    <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                                        <span id="nhcxWizardPatientSyncMsg" class="small text-muted"></span>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" id="nhcxBtnSyncPatientMaster" title="Save Gender, DOB, Mobile & ABHA back to HMIS Patient Master">
                                            <i class="bi bi-save me-1"></i>Save Patient Details to HMIS Master
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Planned Admission Card (Full Width, Single Row below Patient Details) -->
                        <div class="card nhcx-section-card">
                            <div class="card-header">
                                <i class="bi bi-calendar-event text-primary me-2"></i><span id="nhcxAdmissionCardTitle">Planned Admission</span>
                            </div>
                            <div class="card-body">
                                <div class="row g-2">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxAdmissionType">Admission Type</label>
                                        <select class="form-select form-select-sm" id="nhcxAdmissionType">
                                            <option value="">-- Select --</option>
                                            <option value="Planned">Planned</option>
                                            <option value="Elective">Elective / Planned</option>
                                            <option value="Emergency">Emergency</option>
                                            <option value="Day Care">Day Care</option>
                                            <option value="Maternity">Maternity</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxRoomType">Room Type</label>
                                        <select class="form-select form-select-sm" id="nhcxRoomType">
                                            <option value="">-- Select Room --</option>
                                            <option value="General Ward">General Ward</option>
                                            <option value="Semi-Private">Semi-Private</option>
                                            <option value="Private Room">Private Room</option>
                                            <option value="Deluxe">Deluxe / Suite</option>
                                            <option value="ICU">ICU</option>
                                            <option value="PICU">PICU</option>
                                            <option value="NICU">NICU</option>
                                            <option value="HDU">HDU</option>
                                            <option value="Day Care">Day Care</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxAdmissionDate">Admission Date</label>
                                        <input type="date" class="form-control form-control-sm" id="nhcxAdmissionDate">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxExpectedTime">Expected Time / Stay</label>
                                        <div class="nhcx-ac-wrap">
                                            <input type="text" class="form-control form-control-sm" id="nhcxExpectedTime" placeholder="e.g. 3 Days or 10:00" autocomplete="off">
                                            <div id="nhcxExpectedTimeMenu" class="nhcx-ac-list d-none"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Claim-ONLY Discharge & Billing Fields (hidden completely unless mode === 'claim') -->
                                <div class="row g-2 mt-2 pt-2 border-top d-none" id="nhcxClaimDischargeRow">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxIpdAdmissionNumber">IPD Admission Number <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm font-monospace" id="nhcxIpdAdmissionNumber" placeholder="e.g. A26120003249">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxDischargeDate">Discharge Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control form-control-sm" id="nhcxDischargeDate">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxDischargeTime">Discharge Time</label>
                                        <input type="text" class="form-control form-control-sm" id="nhcxDischargeTime" placeholder="e.g. 14:30">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxDischargeType">Discharge Mode <span class="text-danger">*</span></label>
                                        <select class="form-select form-select-sm" id="nhcxDischargeType">
                                            <option value="">-- Select --</option>
                                            <option value="normal">Normal</option>
                                            <option value="lama">LAMA</option>
                                            <option value="dama">DAMA</option>
                                            <option value="death">Death</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxTreatmentStageAtDischarge">Discharge Stage <span class="text-danger">*</span></label>
                                        <select class="form-select form-select-sm" id="nhcxTreatmentStageAtDischarge">
                                            <option value="">-- Select --</option>
                                            <option value="Before Surgery">Before Surgery</option>
                                            <option value="During Surgery">During Surgery</option>
                                            <option value="After Surgery">After Surgery</option>
                                            <option value="Recovered">Recovered / Improved</option>
                                            <option value="Stable">Stable</option>
                                            <option value="Referred">Referred to Higher Center</option>
                                            <option value="LAMA">LAMA</option>
                                            <option value="Expired">Expired</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 d-none" id="nhcxDeathDateWrap">
                                        <label class="form-label small fw-semibold mb-1 text-danger" for="nhcxDeathDate">Date &amp; Time of Death <span class="text-danger">*</span></label>
                                        <input type="datetime-local" class="form-control form-control-sm" id="nhcxDeathDate">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxBillNumber">Final Bill Number <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" id="nhcxBillNumber" placeholder="e.g. INV-2026-001">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxBillAmount">Final Bill Amount (₹) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="nhcxBillAmount" placeholder="0.00">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. Clinical Information Card (Full Width, One Full-Width Row per Heading) -->
                        <div class="card nhcx-section-card mb-0">
                            <div class="card-header">
                                <i class="bi bi-heart-pulse text-primary me-2"></i>Clinical Information
                            </div>
                            <div class="card-body">
                                <!-- Treating Doctor & Care Team Row -->
                                <div class="nhcx-clinical-row">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <div class="small fw-bold text-primary text-uppercase">
                                            <i class="bi bi-person-badge me-1"></i>Treating Doctors (Care Team)
                                        </div>
                                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle" style="font-size:11px;">
                                            1 Primary Doctor mandatory · Additional Assist / Supervisor / Consulting doctors supported
                                        </span>
                                    </div>
                                    <div class="p-2 border rounded-3 bg-light-subtle mb-2">
                                        <div class="small fw-semibold text-dark mb-1">
                                            <span class="badge bg-primary me-1">PRIMARY</span>Lead Treating Physician / Operating Surgeon <span class="text-danger">*</span>
                                        </div>
                                        <div class="mb-2">
                                            <select class="form-select form-select-sm" id="nhcxDoctorMasterSelect">
                                                <option value="">-- Select Primary Doctor from HMIS Doctor Master (or type manually below) --</option>
                                            </select>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-md-3">
                                                <label class="form-label small fw-semibold mb-1" for="nhcxDoctorName">Doctor Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control form-control-sm" id="nhcxDoctorName" list="nhcxDoctorsMasterList" placeholder="Dr. Full Name" autocomplete="off">
                                                <datalist id="nhcxDoctorsMasterList"></datalist>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small fw-semibold mb-1" for="nhcxDoctorHprId">Doctor HPR ID <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control form-control-sm" id="nhcxDoctorHprId" placeholder="HPR ID">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small fw-semibold mb-1" for="nhcxDoctorRegNo">Registration No. <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control form-control-sm" id="nhcxDoctorRegNo" placeholder="SMC / MCI Reg No.">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small fw-semibold mb-1" for="nhcxDoctorQual">Qualification <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control form-control-sm" id="nhcxDoctorQual" placeholder="e.g. MBBS, MS">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Additional Care Team Doctors (assist / supervisor / other) -->
                                    <div class="border rounded-3 p-2 bg-white">
                                        <div class="small fw-semibold text-muted mb-2">
                                            <i class="bi bi-people me-1 text-primary"></i>Additional Care Team Doctors <span class="fw-normal">(Anaesthetist, Co-Surgeon, Consulting Specialist — optional)</span>
                                        </div>
                                        <div class="row g-2 align-items-end mb-2">
                                            <div class="col-md-6">
                                                <select class="form-select form-select-sm" id="nhcxExtraDoctorSelect">
                                                    <option value="">-- Pick additional doctor from HMIS Doctor Master --</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <select class="form-select form-select-sm" id="nhcxExtraDoctorRole">
                                                    <option value="assist">Assist (Co-Surgeon / Anaesthetist)</option>
                                                    <option value="supervisor">Supervisor (Senior Consultant)</option>
                                                    <option value="other">Other (Consulting Specialist)</option>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <button type="button" class="btn btn-sm btn-outline-primary w-100" id="nhcxBtnAddCareTeamDoc">
                                                    <i class="bi bi-plus-circle me-1"></i>Add
                                                </button>
                                            </div>
                                        </div>
                                        <div id="nhcxAdditionalDoctorsList" class="d-flex flex-column gap-2"></div>
                                    </div>
                                </div>

                                <!-- Chief Complaint(s) Row -->
                                <div class="nhcx-clinical-row">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <div class="small fw-bold text-primary text-uppercase">
                                            <i class="bi bi-clipboard2-pulse me-1"></i>Chief Complaint(s)
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" id="nhcxBtnImportOpdComplaints">
                                            <i class="bi bi-download me-1"></i>Import from Last OPD Consult
                                        </button>
                                    </div>
                                    <div class="row g-2 align-items-end mb-2">
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxComplaintInput">Complaint (HMIS Master / SNOMED)</label>
                                            <div class="nhcx-ac-wrap">
                                                <input type="text" class="form-control form-control-sm" id="nhcxComplaintInput" placeholder="Search or type chief complaint..." autocomplete="off">
                                                <div id="nhcxComplaintAcResults" class="nhcx-ac-list d-none"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxComplaintDurInput">Duration</label>
                                            <div class="nhcx-ac-wrap">
                                                <input type="text" class="form-control form-control-sm" id="nhcxComplaintDurInput" placeholder="Type number e.g. 3" autocomplete="off">
                                                <div id="nhcxDurationSuggestMenu" class="nhcx-ac-list d-none"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxComplaintOnsetInput">Onset</label>
                                            <input type="text" class="form-control form-control-sm" id="nhcxComplaintOnsetInput" list="nhcxOnsetSuggestions" placeholder="Acute / Gradual">
                                            <datalist id="nhcxOnsetSuggestions">
                                                <option value="Acute"></option>
                                                <option value="Gradual"></option>
                                                <option value="Chronic"></option>
                                                <option value="Sudden"></option>
                                            </datalist>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxComplaintNotesInput">Notes <span class="text-muted fw-normal">(optional)</span></label>
                                            <input type="text" class="form-control form-control-sm" id="nhcxComplaintNotesInput" placeholder="Severity, site, radiation...">
                                        </div>
                                        <div class="col-md-1">
                                            <button type="button" class="btn btn-sm btn-primary w-100" id="nhcxBtnAddComplaint" title="Add complaint">
                                                <i class="bi bi-plus-lg"></i> Add
                                            </button>
                                        </div>
                                    </div>
                                    <div class="table-responsive" style="overflow: visible;">
                                        <table class="table table-sm table-bordered align-middle mb-0">
                                            <thead class="table-light small">
                                                <tr>
                                                    <th style="width: 33%;">Complaint</th>
                                                    <th style="width: 16%;">Duration</th>
                                                    <th style="width: 15%;">Onset</th>
                                                    <th style="width: 26%;">Notes</th>
                                                    <th style="width: 10%;" class="text-center">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody id="nhcxComplaintsTbody">
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted small py-2">No complaints added yet. Type above and click + Add or import from Last OPD Consult.</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Clinical Flags Row -->
                                <div class="nhcx-clinical-row">
                                    <div class="small fw-bold text-primary text-uppercase mb-2">
                                        <i class="bi bi-flag me-1"></i>Clinical Flags
                                    </div>
                                    <div class="d-flex flex-wrap gap-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="nhcxFlagAccident">
                                            <label class="form-check-label small fw-semibold" for="nhcxFlagAccident">RTA / Accident</label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="nhcxFlagSubstance">
                                            <label class="form-check-label small fw-semibold" for="nhcxFlagSubstance">Alcohol / Substance Abuse</label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="nhcxFlagMlc">
                                            <label class="form-check-label small fw-semibold" for="nhcxFlagMlc">Medico-Legal Case (MLC)</label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="nhcxFlagMaternity">
                                            <label class="form-check-label small fw-semibold" for="nhcxFlagMaternity">Maternity</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ===================== STEP 2 ===================== -->
                    <div class="nhcx-step-pane d-none" id="nhcxStepPane2">
                        <!-- 1. Procedures / Packages -->
                        <div class="card nhcx-section-card">
                            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span><i class="bi bi-bandaid text-primary me-2"></i>Procedures / Packages</span>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-info py-0 px-2" id="nhcxBtnCheckAuthReq" title="Send CoverageEligibilityRequest with purpose=auth-requirements for the selected packages">
                                        <i class="bi bi-shield-check me-1"></i>Check Auth-Requirements
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" id="nhcxBtnCheckPredet" title="Send NHCX Pre-Determination to check package coverage & room limits with the payer">
                                        <i class="bi bi-check2-circle me-1"></i>Check procedure set with payer
                                    </button>
                                    <span class="badge bg-primary-subtle text-primary-emphasis border fs-6" id="nhcxProcTotalBadge">Total: ₹0.00</span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row g-2 align-items-end mb-3">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxPkgSpecFilter">Speciality Filter</label>
                                        <select class="form-select form-select-sm" id="nhcxPkgSpecFilter">
                                            <option value="">All Specialities</option>
                                        </select>
                                    </div>
                                    <div class="col-md-7">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxPkgComboInput">Search Procedure / Package <span class="text-muted fw-normal" id="nhcxPkgCountHint"></span></label>
                                        <div class="nhcx-ac-wrap">
                                            <input type="text" class="form-control form-control-sm" id="nhcxPkgComboInput" placeholder="Search by ICHI code, procedure name, or speciality (click or press Enter to add)..." autocomplete="off">
                                            <div id="nhcxPkgComboMenu" class="nhcx-ac-list d-none" style="max-height: 260px;"></div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary w-100" id="nhcxBtnAddCustomProc" title="Add blank custom procedure row">
                                            <i class="bi bi-plus-lg me-1"></i>Custom
                                        </button>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered align-middle mb-0">
                                        <thead class="table-light small">
                                            <tr>
                                                <th style="width: 14%;">ICHI / Code</th>
                                                <th style="width: 34%;">Procedure / Package Name</th>
                                                <th style="width: 22%;">Speciality</th>
                                                <th style="width: 10%;">Days/Qty</th>
                                                <th style="width: 14%;">Amount (₹)</th>
                                                <th style="width: 6%;" class="text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="nhcxProceduresTbody">
                                            <tr class="nhcx-proc-empty">
                                                <td colspan="6" class="text-center text-muted small py-3">No procedures added yet. Select from catalog or click Custom.</td>
                                            </tr>
                                        </tbody>
                                        <tfoot>
                                            <tr class="table-light fw-bold">
                                                <td colspan="4" class="text-end small">Total Estimated / Claimed Amount (₹):</td>
                                                <td class="text-end text-primary" id="nhcxProcTotalCell">₹0.00</td>
                                                <td></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                                <div id="nhcxPredetResultBox" class="d-none mt-2"></div>
                            </div>
                        </div>

                        <!-- 2. Clinical Questionnaire -->
                        <div class="card nhcx-section-card">
                            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span><i class="bi bi-clipboard2-check text-primary me-2"></i>Clinical Questionnaire</span>
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" id="nhcxBtnImportOpdStep2">
                                    <i class="bi bi-download me-1"></i>Import from Last OPD Consult
                                </button>
                            </div>
                            <div class="card-body">
                                <!-- General Findings [100008] -->
                                <div class="mb-3 pb-3 border-bottom">
                                    <h6 class="fw-bold text-primary small text-uppercase mb-2">
                                        <i class="bi bi-thermometer-half me-1"></i>General Findings [100008]
                                    </h6>
                                    <div class="row g-2">
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQTemp">Temperature (°F)</label>
                                            <input type="text" class="form-control form-control-sm" id="nhcxQTemp">
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQPulse">Pulse Rate (/min)</label>
                                            <input type="text" class="form-control form-control-sm" id="nhcxQPulse">
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQBp">BP (mmHg)</label>
                                            <input type="text" class="form-control form-control-sm" id="nhcxQBp">
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQSpo2">SpO2 (%)</label>
                                            <input type="text" class="form-control form-control-sm" id="nhcxQSpo2">
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQResp">Resp. Rate (/min)</label>
                                            <input type="text" class="form-control form-control-sm" id="nhcxQResp">
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQPallor">Pallor / Cyanosis</label>
                                            <select class="form-select form-select-sm" id="nhcxQPallor">
                                                <option value="">-- Select --</option>
                                                <option value="None">None</option>
                                                <option value="Pallor">Pallor</option>
                                                <option value="Cyanosis">Cyanosis</option>
                                                <option value="Both">Both</option>
                                            </select>
                                        </div>
                                        <div class="col-4 col-md-2">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQHeight">Height (cm)</label>
                                            <input type="number" step="0.1" min="0" class="form-control form-control-sm" id="nhcxQHeight">
                                        </div>
                                        <div class="col-4 col-md-2">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQWeight">Weight (kg)</label>
                                            <input type="number" step="0.1" min="0" class="form-control form-control-sm" id="nhcxQWeight">
                                        </div>
                                        <div class="col-4 col-md-2">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQBmi">BMI (kg/m²)</label>
                                            <input type="text" class="form-control form-control-sm bg-light" id="nhcxQBmi" readonly>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQGeneralExam">General Exam Findings</label>
                                            <input type="text" class="form-control form-control-sm" id="nhcxQGeneralExam">
                                        </div>
                                    </div>
                                </div>

                                <!-- Admission Details [100020] -->
                                <div class="mb-2">
                                    <h6 class="fw-bold text-primary small text-uppercase mb-2">
                                        <i class="bi bi-journal-medical me-1"></i>Admission Details [100020]
                                    </h6>
                                    <div class="row g-2">
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQProvDiag">Diagnosis (ICD-10)</label>
                                            <div class="nhcx-ac-wrap">
                                                <input type="text" class="form-control form-control-sm" id="nhcxQProvDiag" autocomplete="off" placeholder="Search ICD-10 / disease name...">
                                                <div id="nhcxDiagAcResults" class="nhcx-ac-list d-none"></div>
                                            </div>
                                            <div id="nhcxDiagCodeSubtitle" class="small text-muted mt-1 d-none" style="font-size:11.5px;"></div>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxDiagType">Diagnosis Type</label>
                                            <select class="form-select form-select-sm" id="nhcxDiagType" title="SNOMED CT: Provisional (148006) or Final (89100005)">
                                                <option value="provisional">Provisional (148006)</option>
                                                <option value="final">Final (89100005)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQProposedLine">Proposed Line of Treatment</label>
                                            <select class="form-select form-select-sm" id="nhcxQProposedLine">
                                                <option value="">-- Select --</option>
                                                <option value="Medical Management">Medical Management</option>
                                                <option value="Surgical Management">Surgical Management</option>
                                                <option value="Intensive Care">Intensive Care</option>
                                                <option value="Investigation">Investigation</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQExpectedLos">Expected LOS (Days)</label>
                                            <input type="number" min="0" class="form-control form-control-sm" id="nhcxQExpectedLos">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQPastHistory">Past Medical / Surgical History</label>
                                            <input type="text" class="form-control form-control-sm" id="nhcxQPastHistory">
                                            <div class="d-flex flex-wrap gap-1 mt-1" id="nhcxComorbChips">
                                                <button type="button" class="nhcx-comorb-chip" data-chip="DM">DM</button>
                                                <button type="button" class="nhcx-comorb-chip" data-chip="HTN">HTN</button>
                                                <button type="button" class="nhcx-comorb-chip" data-chip="Asthma">Asthma</button>
                                                <button type="button" class="nhcx-comorb-chip" data-chip="CAD">CAD</button>
                                                <button type="button" class="nhcx-comorb-chip" data-chip="CKD">CKD</button>
                                                <button type="button" class="nhcx-comorb-chip" data-chip="Hypothyroid">Hypothyroid</button>
                                                <button type="button" class="nhcx-comorb-chip" data-chip="TB">TB</button>
                                                <button type="button" class="nhcx-comorb-chip" data-chip="No significant history">No significant history</button>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold mb-1" for="nhcxQClinicalNotes">Relevant Clinical Findings / Justification</label>
                                            <input type="text" class="form-control form-control-sm" id="nhcxQClinicalNotes">
                                        </div>
                                    </div>
                                </div>

                                <!-- Dynamic Procedure-Specific Forms -->
                                <div id="nhcxDynamicFormsContainer" class="mt-3 pt-3 border-top d-none"></div>
                            </div>
                        </div>

                        <!-- 3. Procedure Related Documents -->
                        <div class="card nhcx-section-card mb-0">
                            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span><i class="bi bi-paperclip text-primary me-2"></i>Procedure Related Documents</span>
                                <button type="button" class="btn btn-sm btn-outline-info" id="nhcxBtnShareFhir">
                                    <i class="bi bi-cloud-upload me-1"></i>Share HMIS FHIR R4 Records <i class="bi bi-chevron-down ms-1 small"></i>
                                </button>
                            </div>
                            <div class="card-body">
                                <!-- Selectable HMIS FHIR R4 & Clinical Records Picker -->
                                <div id="nhcxFhirPickerPanel" class="d-none border border-info-subtle rounded p-3 mb-3 bg-info-subtle bg-opacity-10">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                        <div class="fw-bold small text-info-emphasis">
                                            <i class="bi bi-collection-fill me-1"></i>Select HMIS Records to Share with ABDM &amp; NHCX
                                        </div>
                                        <button type="button" class="btn-close btn-sm" id="nhcxBtnCloseFhirPicker" aria-label="Close"></button>
                                    </div>
                                    <div id="nhcxFhirPickerList" class="row g-2 mb-2"></div>
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top border-info-subtle">
                                        <span class="small text-muted">Selected records will be packaged and attached automatically (FHIR R4 Discharge Summary + IPD Final Bill PDF, etc.).</span>
                                        <button type="button" class="btn btn-sm btn-info text-white fw-semibold" id="nhcxBtnConfirmShareFhir">
                                            <i class="bi bi-send-check me-1"></i>Share Selected Records
                                        </button>
                                    </div>
                                </div>
                                <div id="nhcxDocFeedback" class="alert d-none py-2 px-3 small mb-2"></div>

                                <div class="row g-2 align-items-end mb-3">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxDocCode">Document Type</label>
                                        <select class="form-select form-select-sm" id="nhcxDocCode">
                                            <option value="CLINICAL_NOTES">Clinical Notes</option>
                                            <option value="LAB_REPORT">Lab / Pathology Report</option>
                                            <option value="RADIOLOGY_REPORT">Radiology / Imaging Report</option>
                                            <option value="PRESCRIPTION">Prescription / Advice</option>
                                            <option value="ESTIMATE">Treatment Estimate</option>
                                            <option value="DISCHARGE_SUMMARY">Discharge Summary</option>
                                            <option value="FINAL_BILL">Final Bill / Breakup</option>
                                            <option value="CONSENT_FORM">Signed Consent Form</option>
                                            <option value="ID_PROOF">Beneficiary ID Proof</option>
                                            <option value="OTHER">Other Supporting Document</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxDocTitle">Document Title</label>
                                        <input type="text" class="form-control form-control-sm" id="nhcxDocTitle" placeholder="e.g. CBC Report / USG Abdomen">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold mb-1" for="nhcxDocFile">Select File (PDF / JPG / PNG, max 2 MB)</label>
                                        <input type="file" class="form-control form-control-sm" id="nhcxDocFile" accept=".pdf,.jpg,.jpeg,.png">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-sm btn-primary w-100" id="nhcxBtnUploadDoc">
                                            <i class="bi bi-upload me-1"></i>Upload
                                        </button>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle mb-0">
                                        <thead class="table-light small">
                                            <tr>
                                                <th>Document Title</th>
                                                <th>Code</th>
                                                <th>Stage</th>
                                                <th>Uploaded / Source</th>
                                                <th style="width: 115px;" class="text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="nhcxDocumentsTbody">
                                            <tr>
                                                <td colspan="5" class="text-center text-muted small py-3">No documents uploaded yet.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <!-- Inline Document / FHIR R4 JSON Preview Box -->
                                <div id="nhcxDocPreviewBox" class="d-none mt-3 border rounded bg-light p-2">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                        <span class="small fw-bold text-dark" id="nhcxDocPreviewTitle"><i class="bi bi-eye me-1 text-primary"></i>Document Preview</span>
                                        <div class="d-flex align-items-center gap-2">
                                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 d-none" id="nhcxDocPreviewCopy" style="font-size:11px;"><i class="bi bi-clipboard me-1"></i>Copy JSON</button>
                                            <button type="button" class="btn-close btn-sm" id="nhcxDocPreviewClose" aria-label="Close"></button>
                                        </div>
                                    </div>
                                    <div id="nhcxDocPreviewBody"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ===================== STEP 3 ===================== -->
                    <div class="nhcx-step-pane d-none" id="nhcxStepPane3">
                        <!-- Review Summary -->
                        <div class="card nhcx-section-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-card-checklist text-primary me-2"></i>Submission Review Summary</span>
                                <span id="nhcxReviewKycBadge" class="badge bg-warning text-dark">KYC Pending</span>
                            </div>
                            <div class="card-body">
                                <div class="row g-3 small" id="nhcxReviewSummaryBody">
                                    <div class="col-md-6">
                                        <div class="border rounded p-2 bg-light h-100">
                                            <div class="fw-bold text-primary mb-1"><i class="bi bi-person me-1"></i>Patient &amp; Policy</div>
                                            <div><strong>Beneficiary:</strong> <span id="nhcxRevBeneficiary">-</span></div>
                                            <div><strong>Gender / DOB:</strong> <span id="nhcxRevGenderDob">-</span></div>
                                            <div><strong>ABHA:</strong> <span id="nhcxRevAbha">-</span></div>
                                            <div><strong>Mobile:</strong> <span id="nhcxRevMobile">-</span></div>
                                            <div><strong>Scheme / Payer:</strong> <span id="nhcxRevSchemePayer">-</span></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="border rounded p-2 bg-light h-100">
                                            <div class="fw-bold text-primary mb-1"><i class="bi bi-hospital me-1"></i>Admission &amp; Clinical</div>
                                            <div><strong>Admission:</strong> <span id="nhcxRevAdmission">-</span></div>
                                            <div id="nhcxRevDischargeWrap" class="d-none"><strong>Discharge:</strong> <span id="nhcxRevDischarge">-</span></div>
                                            <div><strong>Treating Doctor:</strong> <span id="nhcxRevDoctor">-</span></div>
                                            <div><strong>Chief Complaint:</strong> <span id="nhcxRevComplaint">-</span></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="border rounded p-2 bg-light h-100">
                                            <div class="fw-bold text-primary mb-1"><i class="bi bi-currency-rupee me-1"></i>Procedures &amp; Cost</div>
                                            <div><strong>Selected Procedures:</strong> <span id="nhcxRevProcCount">0</span></div>
                                            <div class="fs-6 fw-bold text-success mt-1">Total Amount: <span id="nhcxRevProcTotal">₹0.00</span></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="border rounded p-2 bg-light h-100">
                                            <div class="fw-bold text-primary mb-1"><i class="bi bi-files me-1"></i>Documents Attached</div>
                                            <div><strong>Uploaded Documents:</strong> <span id="nhcxRevDocCount">0</span></div>
                                            <div class="text-muted mt-1" id="nhcxRevModeNote">Ready for submission to NHCX / Payer Gateway.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Declarations -->
                        <div class="card nhcx-section-card mb-0">
                            <div class="card-header">
                                <i class="bi bi-pen text-primary me-2"></i>Mandatory Declarations
                            </div>
                            <div class="card-body">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="nhcxPatientDeclaration">
                                    <label class="form-check-label small fw-semibold" for="nhcxPatientDeclaration">
                                        Patient / Beneficiary Declaration Signed — I confirm that the patient/attendant has been informed and signed the consent &amp; declaration for sharing health records and claim processing under NHCX/PMJAY.
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="nhcxDoctorDeclaration">
                                    <label class="form-check-label small fw-semibold" for="nhcxDoctorDeclaration">
                                        Treating Doctor Declaration Signed — I confirm that the clinical findings, diagnosis, proposed procedures, and supporting documents are accurate and verified by the treating doctor.
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer bg-light d-flex justify-content-between align-items-center py-2 px-3">
                <div>
                    <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="nhcxBtnPrevStep">
                        <i class="bi bi-arrow-left me-1"></i>Previous
                    </button>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="nhcxBtnSaveDraft">
                        <i class="bi bi-save me-1"></i>Save Draft
                    </button>
                    <button type="button" class="btn btn-sm btn-primary" id="nhcxBtnNextStep">
                        Next<i class="bi bi-arrow-right ms-1"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-success d-none" id="nhcxBtnSubmitWizard">
                        <i class="bi bi-send-check me-1"></i>Submit
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="nhcxWizardToastStack" aria-live="polite" aria-atomic="true"></div>

<script>
(function () {
    'use strict';

    var CASE_API_BASE         = <?= json_encode($nhcxCaseApiBase) ?>;
    var DOCTORS_API_URL       = <?= json_encode($nhcxDoctorsApiUrl) ?>;
    var COMPLAINTS_MASTER_URL = <?= json_encode($nhcxComplaintsMasterUrl) ?>;
    var OPD_COMPLAINTS_URL    = <?= json_encode($nhcxOpdComplaintsUrl) ?>;
    var DIAGNOSIS_MASTER_URL  = <?= json_encode($nhcxDiagnosisMasterUrl) ?>;
    var CSRF_TOKEN_NAME       = <?= json_encode($nhcxCsrfName) ?>;

    var state = {
        caseId: null,
        mode: 'preauth',
        step: 1,
        preauthVerified: false,
        kycTxnId: '',
        snapshot: null,
        packageCatalog: [],
        hmisDoctorsCache: null,
        doctorsMaster: [],
        complaints: [],
        editingComplaintIdx: null,
        activeSuggestIdx: -1,
        pendingComplaintSnomed: '',
        complaintAcTimer: null,
        diagAcTimer: null,
        procedures: [],
        documents: [],
        dynamicForms: [],
        allStageForms: [],
        showAllStageForms: false,
        dynamicFormValues: {},
        busy: false
    };

    var modalEl = document.getElementById('nhcxWizardModal');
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
            if (token) {
                headers['X-CSRF-TOKEN'] = token;
            }
        }

        var fetchOpts = {
            method: method,
            headers: headers,
            credentials: 'same-origin'
        };

        if (options.formData) {
            fetchOpts.body = options.formData;
        } else if (options.json !== undefined) {
            headers['Content-Type'] = 'application/json';
            fetchOpts.body = JSON.stringify(options.json);
        } else if (options.body !== undefined) {
            fetchOpts.body = options.body;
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

        if (!resp.ok || data.ok === false || data.success === false) {
            var msg = data.message || data.error || data.detail || ('Request failed (HTTP ' + resp.status + ')');
            var err = new Error(msg);
            err.status = resp.status;
            err.payload = data;
            throw err;
        }

        return data;
    }

    function showToast(message, type) {
        var stack = document.getElementById('nhcxWizardToastStack');
        if (!stack) return;
        var el = document.createElement('div');
        el.className = 'nhcx-wiz-toast toast-' + (type || 'success');
        el.innerHTML = '<div class="d-flex justify-content-between align-items-start gap-2">'
            + '<div>' + esc(message) + '</div>'
            + '<button type="button" class="btn-close btn-sm" aria-label="Close"></button>'
            + '</div>';
        el.querySelector('.btn-close').addEventListener('click', function () { el.remove(); });
        stack.appendChild(el);
        setTimeout(function () {
            if (el.parentNode) el.remove();
        }, 5000);
    }

    function setModalAlert(message, type) {
        var el = document.getElementById('nhcxWizardAlert');
        if (!el) return;
        if (!message) {
            el.className = 'alert d-none py-2 px-3 mb-3 small';
            el.textContent = '';
            return;
        }
        el.className = 'alert alert-' + (type || 'danger') + ' py-2 px-3 mb-3 small';
        el.textContent = message;
    }

    function setKycFeedback(message, type) {
        var el = document.getElementById('nhcxKycFeedback');
        if (!el) return;
        if (!message) {
            el.className = 'alert d-none py-2 px-3 small mb-2';
            el.textContent = '';
            return;
        }
        el.className = 'alert alert-' + (type || 'info') + ' py-2 px-3 small mb-2';
        el.textContent = message;
    }

    function setDocFeedback(message, type) {
        var el = document.getElementById('nhcxDocFeedback');
        if (!el) return;
        if (!message) {
            el.className = 'alert d-none py-2 px-3 small mb-2';
            el.textContent = '';
            return;
        }
        el.className = 'alert alert-' + (type || 'info') + ' py-2 px-3 small mb-2';
        el.textContent = message;
    }

    function pick(obj, keys, fallback) {
        if (!obj || typeof obj !== 'object') return fallback !== undefined ? fallback : '';
        for (var i = 0; i < keys.length; i++) {
            var path = keys[i].split('.');
            var cur = obj;
            var ok = true;
            for (var j = 0; j < path.length; j++) {
                if (cur && typeof cur === 'object' && cur[path[j]] !== undefined && cur[path[j]] !== null && cur[path[j]] !== '') {
                    cur = cur[path[j]];
                } else {
                    ok = false;
                    break;
                }
            }
            if (ok) return cur;
        }
        return fallback !== undefined ? fallback : '';
    }

    function normalizeGender(val) {
        var g = String(val || '').trim().toUpperCase();
        if (g === 'M' || g === 'MALE' || g === '1') return 'M';
        if (g === 'F' || g === 'FEMALE' || g === '2') return 'F';
        if (g === 'O' || g === 'OTHER' || g === '3') return 'O';
        return '';
    }

    function normalizeDate(val) {
        if (!val) return '';
        var s = String(val).trim();
        if (/^\d{4}-\d{2}-\d{2}/.test(s)) return s.substring(0, 10);
        var m = s.match(/^(\d{2})[-/](\d{2})[-/](\d{4})$/);
        if (m) return m[3] + '-' + m[2] + '-' + m[1];
        return '';
    }

    function formatCurrency(num) {
        var n = parseFloat(num);
        if (isNaN(n)) n = 0;
        return '₹' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function modeLabel(mode) {
        switch (mode) {
            case 'enhancement': return 'Enhancement Request Wizard';
            case 'query_reply': return 'Query Reply Wizard';
            case 'claim': return 'Final Claim Submission Wizard';
            default: return 'NHCX Pre-Authorization Wizard';
        }
    }

    function updateKycBadges() {
        var badge = document.getElementById('nhcxKycStatusBadge');
        var revBadge = document.getElementById('nhcxReviewKycBadge');
        var guardAlert = document.getElementById('nhcxKycGuardAlert');

        if (state.preauthVerified === true) {
            if (badge) {
                badge.className = 'badge bg-success text-white';
                badge.innerHTML = '<i class="bi bi-patch-check-fill me-1"></i>ABDM KYC VERIFIED';
            }
            if (revBadge) {
                revBadge.className = 'badge bg-success text-white';
                revBadge.innerHTML = '<i class="bi bi-patch-check-fill me-1"></i>ABDM KYC VERIFIED';
            }
            if (guardAlert) guardAlert.classList.add('d-none');
        } else {
            if (badge) {
                badge.className = 'badge bg-warning text-dark';
                badge.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i>KYC Pending — Required for Pre-Auth';
            }
            if (revBadge) {
                revBadge.className = 'badge bg-warning text-dark';
                revBadge.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i>KYC Pending';
            }
        }
    }

    function applyModeVisibility() {
        var isClaim = state.mode === 'claim';
        var dischargeRow = document.getElementById('nhcxClaimDischargeRow');
        var admTitle = document.getElementById('nhcxAdmissionCardTitle');
        var revDischargeWrap = document.getElementById('nhcxRevDischargeWrap');

        if (dischargeRow) {
            dischargeRow.classList.toggle('d-none', !isClaim);
        }
        if (revDischargeWrap) {
            revDischargeWrap.classList.toggle('d-none', !isClaim);
        }
        if (admTitle) {
            admTitle.textContent = isClaim ? 'Admission & Discharge Details' : 'Planned Admission';
        }

        document.getElementById('nhcxWizardModalLabel').textContent = modeLabel(state.mode);
        document.getElementById('nhcxWizardModeBadge').textContent = state.mode.replace('_', ' ').toUpperCase();
    }

    function canAdvanceFromStep1() {
        if (state.mode === 'preauth' && state.preauthVerified !== true) {
            var guardAlert = document.getElementById('nhcxKycGuardAlert');
            if (guardAlert) {
                guardAlert.classList.remove('d-none');
                guardAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            setModalAlert('ABDM M1 KYC verification is mandatory before advancing to Step 2 for Pre-Authorization. You may still Save Draft.', 'warning');
            return false;
        }
        return true;
    }

    function goToStep(targetStep) {
        if (targetStep < 1 || targetStep > 3) return;
        if (targetStep > 1 && !canAdvanceFromStep1()) {
            return;
        }
        setModalAlert('');
        state.step = targetStep;

        for (var i = 1; i <= 3; i++) {
            var pane = document.getElementById('nhcxStepPane' + i);
            var btn = document.getElementById('nhcxStepBtn' + i);
            if (pane) pane.classList.toggle('d-none', i !== targetStep);
            if (btn) {
                btn.classList.remove('active', 'completed');
                if (i === targetStep) btn.classList.add('active');
                else if (i < targetStep) btn.classList.add('completed');
            }
        }

        document.getElementById('nhcxBtnPrevStep').classList.toggle('d-none', targetStep === 1);
        document.getElementById('nhcxBtnNextStep').classList.toggle('d-none', targetStep === 3);
        document.getElementById('nhcxBtnSubmitWizard').classList.toggle('d-none', targetStep !== 3);

        if (targetStep === 3) {
            renderReviewSummary();
        }
    }

    function recalcBmi() {
        var h = parseFloat(document.getElementById('nhcxQHeight').value);
        var w = parseFloat(document.getElementById('nhcxQWeight').value);
        var bmiEl = document.getElementById('nhcxQBmi');
        if (h > 0 && w > 0) {
            var hm = h / 100;
            bmiEl.value = (w / (hm * hm)).toFixed(1);
        } else {
            bmiEl.value = '';
        }
    }

    function flattenPackageCatalog(rawCatalog) {
        var flat = [];
        if (!rawCatalog) return flat;

        function pushNorm(item, groupName) {
            if (!item || typeof item !== 'object') return;
            var code = String(item.code || item.ichi_code || item.package_code || '').trim();
            var name = String(item.name || item.procedure || item.package_name || '').trim();
            if (!code && !name) return;
            var spec = String(groupName || item.speciality || item.specialty || item.category || 'General').trim();
            var amtRaw = item.rate !== undefined ? item.rate : (item.amount !== undefined ? item.amount : (item.price !== undefined ? item.price : 0));
            flat.push({
                ichi_code: code,
                procedure: name,
                speciality: spec,
                amount: Number(amtRaw) || 0,
                stratification: String(item.stratification || '').trim()
            });
        }

        if (Array.isArray(rawCatalog)) {
            for (var i = 0; i < rawCatalog.length; i++) {
                pushNorm(rawCatalog[i], '');
            }
        } else if (typeof rawCatalog === 'object') {
            var groups = Object.keys(rawCatalog);
            for (var g = 0; g < groups.length; g++) {
                var groupName = groups[g];
                var arr = rawCatalog[groupName];
                if (Array.isArray(arr)) {
                    for (var j = 0; j < arr.length; j++) {
                        pushNorm(arr[j], groupName);
                    }
                }
            }
        }
        return flat;
    }

    function renderPackageSpecialityFilter() {
        var sel = document.getElementById('nhcxPkgSpecFilter');
        var hint = document.getElementById('nhcxPkgCountHint');
        if (hint) {
            hint.textContent = state.packageCatalog.length ? ('(' + state.packageCatalog.length + ' packages)') : '';
        }
        if (!sel) return;
        var seen = {};
        var specs = [];
        for (var i = 0; i < state.packageCatalog.length; i++) {
            var sp = String((state.packageCatalog[i] && state.packageCatalog[i].speciality) || '').trim();
            if (sp && !seen[sp]) {
                seen[sp] = true;
                specs.push(sp);
            }
        }
        var html = '<option value="">All Specialities</option>';
        for (var j = 0; j < specs.length; j++) {
            html += '<option value="' + esc(specs[j]) + '">' + esc(specs[j]) + '</option>';
        }
        sel.innerHTML = html;
    }

    function renderPackageCatalog(filterText) {
        var menu = document.getElementById('nhcxPkgComboMenu');
        var specSel = document.getElementById('nhcxPkgSpecFilter');
        if (!menu) return;
        var q = String(filterText || '').trim().toLowerCase();
        var specFilter = specSel ? String(specSel.value || '').trim().toLowerCase() : '';

        var matches = [];
        for (var i = 0; i < state.packageCatalog.length; i++) {
            var item = state.packageCatalog[i] || {};
            var code = item.ichi_code || '';
            var name = item.procedure || '';
            var spec = item.speciality || 'General';
            if (specFilter && spec.toLowerCase() !== specFilter) continue;
            var hay = (code + ' ' + name + ' ' + spec + ' ' + (item.stratification || '')).toLowerCase();
            if (q && hay.indexOf(q) === -1) continue;
            matches.push({ idx: i, item: item });
            if (matches.length >= 60) break;
        }

        if (!matches.length) {
            menu.innerHTML = '<div class="p-2 small text-muted text-center">No matching procedures found.</div>';
            menu._activeIdx = -1;
            menu.classList.remove('d-none');
            return;
        }

        var html = '';
        for (var m = 0; m < matches.length; m++) {
            var it = matches[m].item;
            html += '<div class="nhcx-ac-item d-flex justify-content-between align-items-center gap-2' + (m === 0 ? ' active' : '') + '" data-pkg-idx="' + matches[m].idx + '">'
                + '<div class="min-w-0">'
                + (it.ichi_code ? '<span class="badge bg-primary-subtle text-primary-emphasis border me-1">' + esc(it.ichi_code) + '</span>' : '')
                + '<span class="fw-semibold">' + esc(it.procedure || '-') + '</span>'
                + (it.speciality ? ' <span class="badge bg-light text-secondary border ms-1" style="font-size:10.5px;">' + esc(it.speciality) + '</span>' : '')
                + '</div>'
                + '<span class="fw-bold text-success text-nowrap">' + esc(formatCurrency(it.amount || 0)) + '</span>'
                + '</div>';
        }
        menu.innerHTML = html;
        menu._activeIdx = 0;
        menu.classList.remove('d-none');
    }

    function addProcedureFromCatalogIdx(idx) {
        if (isNaN(idx) || !state.packageCatalog[idx]) return;
        var item = state.packageCatalog[idx];
        state.procedures.push({
            ichi_code: item.ichi_code || '',
            procedure: item.procedure || '',
            speciality: item.speciality || '',
            days: 1,
            amount: item.amount !== undefined ? item.amount : 0
        });
        renderProceduresTable();
        renderDynamicForms();
        var comboInput = document.getElementById('nhcxPkgComboInput');
        var comboMenu = document.getElementById('nhcxPkgComboMenu');
        if (comboInput) {
            comboInput.value = '';
            comboInput.focus();
        }
        if (comboMenu) {
            comboMenu.classList.add('d-none');
            comboMenu._activeIdx = -1;
        }
    }

    function recalcProceduresTotal() {
        var total = 0;
        for (var i = 0; i < state.procedures.length; i++) {
            var amt = parseFloat(state.procedures[i].amount);
            if (!isNaN(amt)) total += amt;
        }
        document.getElementById('nhcxProcTotalCell').textContent = formatCurrency(total);
        document.getElementById('nhcxProcTotalBadge').textContent = 'Total: ' + formatCurrency(total);
        return total;
    }

    function renderProceduresTable() {
        var tbody = document.getElementById('nhcxProceduresTbody');
        if (!tbody) return;

        if (!state.procedures.length) {
            tbody.innerHTML = '<tr class="nhcx-proc-empty"><td colspan="6" class="text-center text-muted small py-3">No procedures added yet. Select from catalog or click Custom.</td></tr>';
            recalcProceduresTotal();
            if (typeof refreshNhcxReadinessBar === 'function') refreshNhcxReadinessBar();
            return;
        }

        // PMJAY Multi-Procedure Factor (1.0 costliest, 0.5 second, 0.25 remaining)
        var isPmjayMulti = (state.schemeCode === 'PMJAY' && state.procedures.length > 1);
        var factorByIdx = {};
        if (isPmjayMulti) {
            var ranked = state.procedures.map(function (item, idx) {
                return { idx: idx, amt: parseFloat(item.amount) || 0 };
            }).sort(function (a, b) { return b.amt - a.amt; });
            for (var r = 0; r < ranked.length; r++) {
                factorByIdx[ranked[r].idx] = (r === 0) ? 1.0 : (r === 1 ? 0.5 : 0.25);
            }
        }

        var html = '';
        for (var i = 0; i < state.procedures.length; i++) {
            var p = state.procedures[i];
            var fac = isPmjayMulti ? (factorByIdx[i] || 0.25) : 1.0;
            p.factor = fac;
            var isLockedProc = (state.mode === 'claim' && state.preauthLocked && Boolean(p._fromPreauth));
            var roAttr = isLockedProc ? ' readonly style="background-color:#f8fafc;color:#475569;"' : '';
            var facPill = isPmjayMulti
                ? '<div class="text-end mt-1"><span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size:10px;" title="PMJAY Multi-Procedure Factor">' + Math.round(fac * 100) + '% (×' + fac + ') = ₹' + ((parseFloat(p.amount) || 0) * fac).toLocaleString('en-IN', { maximumFractionDigits: 2 }) + '</span></div>'
                : '';
            var actCell = isLockedProc
                ? '<span class="badge bg-secondary-subtle text-secondary-emphasis border" title="Submitted in Pre-Auth (click Unlock above to edit)"><i class="bi bi-lock-fill me-1"></i>Pre-Auth</span>'
                : '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 nhcx-btn-rm-proc" title="Remove"><i class="bi bi-trash"></i></button>';
            html += '<tr data-proc-idx="' + i + '">'
                + '<td><input type="text" class="form-control form-control-sm nhcx-proc-field" data-field="ichi_code" value="' + esc(p.ichi_code || '') + '" placeholder="Code"' + roAttr + '></td>'
                + '<td><input type="text" class="form-control form-control-sm nhcx-proc-field" data-field="procedure" value="' + esc(p.procedure || '') + '" placeholder="Procedure name"' + roAttr + '></td>'
                + '<td><input type="text" class="form-control form-control-sm nhcx-proc-field" data-field="speciality" value="' + esc(p.speciality || '') + '" placeholder="Speciality"' + roAttr + '></td>'
                + '<td><input type="number" min="1" step="1" class="form-control form-control-sm nhcx-proc-field" data-field="days" value="' + esc(p.days !== undefined && p.days !== '' ? p.days : 1) + '"' + roAttr + '></td>'
                + '<td><input type="number" min="0" step="0.01" class="form-control form-control-sm text-end nhcx-proc-field" data-field="amount" value="' + esc(p.amount !== undefined && p.amount !== '' ? p.amount : 0) + '"' + roAttr + '>' + facPill + '</td>'
                + '<td class="text-center text-nowrap">' + actCell + '</td>'
                + '</tr>';
        }
        tbody.innerHTML = html;
        recalcProceduresTotal();
        if (typeof refreshNhcxReadinessBar === 'function') refreshNhcxReadinessBar();
    }

    function setSelectValueCaseInsensitive(selectEl, val) {
        if (!selectEl) return;
        var clean = String(val === null || val === undefined ? '' : val).trim();
        if (!clean) {
            selectEl.value = '';
            return;
        }
        var lower = clean.toLowerCase();
        for (var i = 0; i < selectEl.options.length; i++) {
            var opt = selectEl.options[i];
            if (String(opt.value || '').trim().toLowerCase() === lower || String(opt.textContent || '').trim().toLowerCase() === lower) {
                selectEl.value = opt.value;
                return;
            }
        }
        var customOpt = document.createElement('option');
        customOpt.value = clean;
        customOpt.textContent = clean;
        selectEl.appendChild(customOpt);
        selectEl.value = clean;
    }

    async function ensureHmisDoctorsLoaded() {
        if (Array.isArray(state.hmisDoctorsCache)) {
            return state.hmisDoctorsCache;
        }
        try {
            var res = await apiRequest(DOCTORS_API_URL, { method: 'GET' });
            state.hmisDoctorsCache = Array.isArray(res.doctors) ? res.doctors : [];
        } catch (err) {
            state.hmisDoctorsCache = [];
        }
        return state.hmisDoctorsCache;
    }

    function normalizeHmisDoctorsList(hmisList) {
        var list = [];
        var seen = {};
        var arr = Array.isArray(hmisList) ? hmisList : [];
        for (var i = 0; i < arr.length; i++) {
            var d = arr[i];
            if (!d || typeof d !== 'object') continue;
            var name = String(d.name || d.doctor_name || '').trim();
            if (!name) continue;
            var key = name.toLowerCase();
            if (seen[key]) continue;
            seen[key] = true;
            list.push({
                id: d.id || '',
                name: name,
                hpr_id: String(d.hpr_id || d.doctor_hpr_id || '').trim(),
                reg_no: String(d.reg_no || d.registration_number || d.doctor_reg_no || '').trim(),
                qualification: String(d.qualification || d.doctor_qual || '').trim(),
                contact: String(d.contact || '').trim()
            });
        }
        return list;
    }

    function renderDoctorsMaster() {
        state.doctorsMaster = normalizeHmisDoctorsList(state.hmisDoctorsCache);
        var dl = document.getElementById('nhcxDoctorsMasterList');
        var sel = document.getElementById('nhcxDoctorMasterSelect');

        var dlHtml = '';
        var selHtml = '<option value="">-- Select from HMIS Doctor Master (or type manually below) --</option>';

        for (var i = 0; i < state.doctorsMaster.length; i++) {
            var d = state.doctorsMaster[i];
            var metaParts = [];
            if (d.hpr_id) metaParts.push('HPR: ' + d.hpr_id);
            if (d.reg_no) metaParts.push('Reg: ' + d.reg_no);
            var label = d.name
                + (d.qualification ? ' — ' + d.qualification : '')
                + (metaParts.length ? ' (' + metaParts.join(' / ') + ')' : '');

            dlHtml += '<option value="' + esc(d.name) + '">' + esc(label) + '</option>';
            selHtml += '<option value="' + i + '">' + esc(label) + '</option>';
        }

        if (dl) dl.innerHTML = dlHtml;
        if (sel) sel.innerHTML = selHtml;
        var extraSel = document.getElementById('nhcxExtraDoctorSelect');
        if (extraSel) {
            extraSel.innerHTML = '<option value="">-- Pick additional doctor from HMIS Doctor Master --</option>' + selHtml.replace(/^<option value="">[^<]*<\/option>/, '');
        }
    }

    function renderAdditionalDoctorsList() {
        var wrap = document.getElementById('nhcxAdditionalDoctorsList');
        if (!wrap) return;
        var list = Array.isArray(state.additionalDoctors) ? state.additionalDoctors : [];
        if (!list.length) {
            wrap.innerHTML = '<div class="small text-muted fst-italic">No additional doctors added. Only the primary doctor will be included in FHIR Claim.careTeam[].</div>';
            return;
        }
        var roleLabelMap = { assist: 'ASSIST', supervisor: 'SUPERVISOR', other: 'OTHER' };
        wrap.innerHTML = list.map(function (doc, idx) {
            var rKey = String(doc.role || 'assist').toLowerCase();
            if (['assist', 'supervisor', 'other'].indexOf(rKey) === -1) rKey = 'assist';
            return '<div class="border rounded p-2 bg-light-subtle" data-extra-doc-idx="' + idx + '">'
                + '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">'
                + '<div class="d-flex align-items-center gap-2">'
                + '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">' + esc(roleLabelMap[rKey]) + '</span>'
                + '<strong class="small text-dark">' + esc(doc.doctor_name || 'Doctor') + '</strong>'
                + '</div>'
                + '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 nhcx-remove-extra-doc" data-idx="' + idx + '" title="Remove doctor"><i class="bi bi-x-lg"></i></button>'
                + '</div>'
                + '<div class="row g-1">'
                + '<div class="col-md-3"><select class="form-select form-select-sm nhcx-extra-doc-field" data-idx="' + idx + '" data-field="role">'
                + '<option value="assist"' + (rKey === 'assist' ? ' selected' : '') + '>Assist</option>'
                + '<option value="supervisor"' + (rKey === 'supervisor' ? ' selected' : '') + '>Supervisor</option>'
                + '<option value="other"' + (rKey === 'other' ? ' selected' : '') + '>Other</option>'
                + '</select></div>'
                + '<div class="col-md-3"><input type="text" class="form-control form-control-sm nhcx-extra-doc-field" data-idx="' + idx + '" data-field="doctor_hpr_id" value="' + esc(doc.doctor_hpr_id || '') + '" placeholder="HPR ID"></div>'
                + '<div class="col-md-3"><input type="text" class="form-control form-control-sm nhcx-extra-doc-field" data-idx="' + idx + '" data-field="registration_number" value="' + esc(doc.registration_number || '') + '" placeholder="Reg. No."></div>'
                + '<div class="col-md-3"><input type="text" class="form-control form-control-sm nhcx-extra-doc-field" data-idx="' + idx + '" data-field="qualification" value="' + esc(doc.qualification || '') + '" placeholder="Qualification"></div>'
                + '</div></div>';
        }).join('');
    }

    function buildCareTeamPayload() {
        var team = [];
        var pName = document.getElementById('nhcxDoctorName').value.trim();
        var pHpr  = document.getElementById('nhcxDoctorHprId').value.trim();
        var pReg  = document.getElementById('nhcxDoctorRegNo').value.trim();
        var pQual = document.getElementById('nhcxDoctorQual').value.trim();
        if (pName) {
            team.push({
                doctor_name: pName,
                role: 'primary',
                doctor_hpr_id: pHpr,
                registration_number: pReg,
                qualification: pQual
            });
        }
        (state.additionalDoctors || []).forEach(function (d) {
            var nm = String(d.doctor_name || '').trim();
            if (!nm) return;
            var role = String(d.role || 'assist').toLowerCase();
            if (['assist', 'supervisor', 'other'].indexOf(role) === -1) role = 'assist';
            team.push({
                doctor_name: nm,
                role: role,
                doctor_hpr_id: String(d.doctor_hpr_id || '').trim(),
                registration_number: String(d.registration_number || '').trim(),
                qualification: String(d.qualification || '').trim()
            });
        });
        return team;
    }

    function syncDoctorMasterSelection() {
        var sel = document.getElementById('nhcxDoctorMasterSelect');
        if (!sel) return;
        var curName = document.getElementById('nhcxDoctorName').value.trim().toLowerCase();
        var curHpr = document.getElementById('nhcxDoctorHprId').value.trim().toLowerCase();
        var matchIdx = -1;

        if (curHpr) {
            for (var i = 0; i < state.doctorsMaster.length; i++) {
                if (state.doctorsMaster[i].hpr_id && state.doctorsMaster[i].hpr_id.toLowerCase() === curHpr) {
                    matchIdx = i;
                    break;
                }
            }
        }
        if (matchIdx === -1 && curName) {
            for (var j = 0; j < state.doctorsMaster.length; j++) {
                if (state.doctorsMaster[j].name.toLowerCase() === curName) {
                    matchIdx = j;
                    break;
                }
            }
        }
        sel.value = matchIdx >= 0 ? String(matchIdx) : '';
    }

    var DEFAULT_DOC_OPTIONS = [
        { code: 'CLINICAL_NOTES', title: 'Clinical Notes', stage: '' },
        { code: 'LAB_REPORT', title: 'Lab / Pathology Report', stage: '' },
        { code: 'RADIOLOGY_REPORT', title: 'Radiology / Imaging Report', stage: '' },
        { code: 'PRESCRIPTION', title: 'Prescription / Advice', stage: 'preauth' },
        { code: 'ESTIMATE', title: 'Treatment Estimate', stage: 'preauth' },
        { code: 'CONSENT_FORM', title: 'Signed Consent Form', stage: 'preauth' },
        { code: 'ID_PROOF', title: 'Beneficiary ID Proof', stage: 'preauth' },
        { code: 'DISCHARGE_SUMMARY', title: 'Discharge Summary', stage: 'claim' },
        { code: 'FINAL_BILL', title: 'Final Bill / Breakup', stage: 'claim' },
        { code: 'OTHER', title: 'Other Supporting Document', stage: '' }
    ];

    function renderDocRequirements(reqs) {
        var sel = document.getElementById('nhcxDocCode');
        if (!sel) return;
        var isClaim = state.mode === 'claim';
        var hasBridgeReqs = Array.isArray(reqs) && reqs.length > 0;
        var sourceList = hasBridgeReqs ? reqs : DEFAULT_DOC_OPTIONS;

        var primary = [];
        var general = [];
        var seenCodes = {};

        for (var i = 0; i < sourceList.length; i++) {
            var r = sourceList[i] || {};
            var code = String(r.code || r.doc_code || ('DOC_' + i)).trim();
            var title = String(r.title || r.name || code).trim();
            var stg = String(r.stage || '').trim().toLowerCase();
            if (seenCodes[code]) continue;

            if (isClaim) {
                if (stg === 'claim' || stg === 'post') {
                    seenCodes[code] = true;
                    primary.push({ code: code, title: title, mandatory: Boolean(r.mandatory) });
                } else if (stg === '' || stg === 'all' || stg === 'both') {
                    seenCodes[code] = true;
                    general.push({ code: code, title: title, mandatory: Boolean(r.mandatory) });
                }
            } else {
                // Pre-Auth / Enhancement / Query Reply: NEVER show claim-only documents
                if (stg === 'claim' || stg === 'post') continue;
                if (stg === 'preauth' || stg === 'pre' || stg === '' || stg === 'all' || stg === 'both') {
                    seenCodes[code] = true;
                    primary.push({ code: code, title: title, mandatory: Boolean(r.mandatory) });
                }
            }
        }

        var finalList = primary.concat(general);
        if (!seenCodes['OTHER']) {
            finalList.push({ code: 'OTHER', title: 'Other Supporting Document', mandatory: false });
        }

        var html = '';
        for (var k = 0; k < finalList.length; k++) {
            var item = finalList[k];
            var mand = item.mandatory ? ' *' : '';
            var label = hasBridgeReqs
                ? (item.code + ' — ' + item.title + mand)
                : (item.title + mand);
            html += '<option value="' + esc(item.code) + '">' + esc(label) + '</option>';
        }
        sel.innerHTML = html;
    }

    function renderDocumentsTable() {
        var tbody = document.getElementById('nhcxDocumentsTbody');
        if (!tbody) return;
        if (!state.documents.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted small py-3">No documents uploaded yet.</td></tr>';
            return;
        }
        var html = '';
        for (var i = 0; i < state.documents.length; i++) {
            var d = state.documents[i] || {};
            var docId = d.id || d.document_id || '';
            var docType = d.document_type || '';
            var fileName = d.file_name || d.filename || '';
            var title = d.doc_title || d.title || fileName || docType || ('Document #' + (i + 1));
            var code = d.doc_code || d.code || docType || d.type || '-';
            var stage = d.stage || '-';
            var meta = d.uploaded_at || d.created_at || d.source || 'Attached';
            var subFile = (fileName && fileName !== title) ? ('<div class="text-muted" style="font-size:11.5px;">' + esc(fileName) + '</div>') : '';
            var isFhirDoc = /fhir/i.test(String(title + ' ' + code + ' ' + (d.source || '') + ' ' + (d.mime_type || '')));
            var fhirPill = isFhirDoc ? ' <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle ms-1" style="font-size:10px;">FHIR R4</span>' : '';
            var docStageLower = String(stage || '').trim().toLowerCase();
            var isPreauthDocLocked = (state.mode === 'claim' && state.preauthLocked && (docStageLower === 'preauth' || docStageLower === 'enhancement'));
            var viewBtn = '<button type="button" class="btn btn-sm btn-outline-primary py-0 px-1 me-1 nhcx-btn-view-doc" data-doc-id="' + esc(docId) + '" data-doc-idx="' + i + '" title="View ' + (isFhirDoc ? 'FHIR R4 Data' : 'Document') + '"><i class="bi bi-eye"></i></button>';
            var rmBtn = isPreauthDocLocked
                ? '<span class="badge bg-secondary-subtle text-secondary-emphasis border" title="Attached in Pre-Auth (Read-Only)"><i class="bi bi-lock-fill"></i></span>'
                : (docId
                    ? '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 nhcx-btn-rm-doc" data-doc-id="' + esc(docId) + '" data-doc-idx="' + i + '" title="Remove document"><i class="bi bi-trash"></i></button>'
                    : '');
            html += '<tr>'
                + '<td class="small fw-semibold"><i class="bi ' + (isFhirDoc ? 'bi-cloud-check text-info' : 'bi-file-earmark-medical text-primary') + ' me-1"></i>' + esc(title) + fhirPill + subFile + '</td>'
                + '<td><span class="badge bg-light text-dark border text-wrap text-start">' + esc(code) + '</span></td>'
                + '<td class="small text-uppercase">' + esc(stage) + '</td>'
                + '<td class="small text-muted">' + esc(meta) + '</td>'
                + '<td class="text-center text-nowrap">' + viewBtn + rmBtn + '</td>'
                + '</tr>';
        }
        tbody.innerHTML = html;

        tbody.querySelectorAll('.nhcx-btn-view-doc').forEach(function (btn) {
            btn.addEventListener('click', function () {
                handleViewDocument(btn.getAttribute('data-doc-id'), Number(btn.getAttribute('data-doc-idx')), btn);
            });
        });
        tbody.querySelectorAll('.nhcx-btn-rm-doc').forEach(function (btn) {
            btn.addEventListener('click', function () {
                handleDeleteDocument(btn.getAttribute('data-doc-id'), Number(btn.getAttribute('data-doc-idx')), btn);
            });
        });
    }

    var STG_STOPWORDS = {
        standard: 1, treatment: 1, guideline: 1, procedure: 1, surgery: 1, general: 1,
        package: 1, with: 1, without: 1, from: 1, into: 1, under: 1, over: 1,
        management: 1, medical: 1, surgical: 1, open: 1, closed: 1, acute: 1, chronic: 1,
        left: 1, right: 1, bilateral: 1, unilateral: 1, stage: 1, type: 1, grade: 1,
        hospital: 1, care: 1, day: 1, days: 1, test: 1, form: 1, details: 1, findings: 1
    };

    function prepareStageForms(rawForms) {
        var list = Array.isArray(rawForms) ? rawForms : [];
        var isClaim = state.mode === 'claim';
        var byKey = {};
        var order = [];

        for (var i = 0; i < list.length; i++) {
            var form = list[i];
            if (!form || typeof form !== 'object') continue;
            var stg = String(form.stage || '').trim().toLowerCase();
            if (isClaim) {
                if (stg && stg !== 'post' && stg !== 'claim') continue;
            } else {
                if (stg && stg !== 'pre' && stg !== 'preauth') continue;
            }

            var fid = String(form.form_id || form.code || form.id || form.form_title || form.title || form.name || ('f_' + i)).trim();
            var dedupKey = fid + '|' + stg;
            var items = form.fields || form.questions || form.items || [];
            if (!byKey[dedupKey]) {
                byKey[dedupKey] = form;
                order.push(dedupKey);
            } else {
                var existingItems = byKey[dedupKey].fields || byKey[dedupKey].questions || byKey[dedupKey].items || [];
                if (!existingItems.length && items.length) {
                    byKey[dedupKey] = form;
                }
            }
        }

        var result = [];
        for (var k = 0; k < order.length; k++) {
            result.push(byKey[order[k]]);
        }
        return result;
    }

    function formMatchesProcedures(form, procedures) {
        if (!form || !Array.isArray(procedures) || !procedures.length) return false;
        var formTitle = String(form.form_title || form.title || form.name || '').toLowerCase();
        var formPkg = String(form.package_code || form.ichi_code || form.procedure_code || '').trim().toLowerCase();

        for (var i = 0; i < procedures.length; i++) {
            var p = procedures[i] || {};
            var pCode = String(p.ichi_code || '').trim().toLowerCase();
            var pName = String(p.procedure || '').trim().toLowerCase();

            if (formPkg && pCode && (formPkg === pCode || formPkg.indexOf(pCode) !== -1 || pCode.indexOf(formPkg) !== -1)) {
                return true;
            }
            if (!pName || !formTitle) continue;
            if (formTitle.indexOf(pName) !== -1) return true;

            var words = pName.replace(/[^a-z0-9\s]/g, ' ').split(/\s+/);
            for (var w = 0; w < words.length; w++) {
                var word = words[w];
                if (word.length < 4 || STG_STOPWORDS[word]) continue;
                if (formTitle.indexOf(word) !== -1) {
                    return true;
                }
            }
        }
        return false;
    }

    function snapshotLiveDynamicAnswers() {
        var dynInputs = document.querySelectorAll('#nhcxDynamicFormsContainer .nhcx-dyn-q');
        if (!dynInputs.length) return;
        if (!state.dynamicFormValues || typeof state.dynamicFormValues !== 'object') {
            state.dynamicFormValues = {};
        }
        for (var i = 0; i < dynInputs.length; i++) {
            var el = dynInputs[i];
            var fc = el.getAttribute('data-form-code') || 'custom';
            var fk = el.getAttribute('data-field-key') || ('field_' + i);
            if (!state.dynamicFormValues[fc] || typeof state.dynamicFormValues[fc] !== 'object') {
                state.dynamicFormValues[fc] = {};
            }
            state.dynamicFormValues[fc][fk] = (el.type === 'checkbox') ? el.checked : el.value;
        }
    }

    function renderDynamicForms(rawForms, existingValues) {
        var container = document.getElementById('nhcxDynamicFormsContainer');
        if (!container) return;

        if (rawForms !== undefined) {
            state.allStageForms = prepareStageForms(rawForms);
            state.showAllStageForms = false;
        }
        if (existingValues !== undefined) {
            state.dynamicFormValues = Object.assign({}, existingValues || {});
        } else {
            snapshotLiveDynamicAnswers();
        }

        if (!state.allStageForms.length) {
            state.dynamicForms = [];
            container.innerHTML = '';
            container.classList.add('d-none');
            return;
        }

        var matchedForms = [];
        for (var m = 0; m < state.allStageForms.length; m++) {
            if (formMatchesProcedures(state.allStageForms[m], state.procedures)) {
                matchedForms.push(state.allStageForms[m]);
            }
        }

        var formsToRender = state.showAllStageForms ? state.allStageForms : matchedForms;
        state.dynamicForms = formsToRender;

        var vals = state.dynamicFormValues || {};
        var stgAnswers = (vals.stg_answers && typeof vals.stg_answers === 'object') ? vals.stg_answers : {};
        var html = '';

        // Header bar with toggle button
        html += '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">'
            + '<div class="small fw-bold text-secondary text-uppercase">'
            + '<i class="bi bi-ui-checks-grid me-1"></i>Procedure-Specific STG Questionnaires'
            + (matchedForms.length ? ' <span class="badge bg-primary-subtle text-primary-emphasis border ms-1">' + matchedForms.length + ' matched</span>' : '')
            + '</div>';
        if (state.allStageForms.length > matchedForms.length || state.showAllStageForms) {
            var toggleText = state.showAllStageForms
                ? ('Show matched only (' + matchedForms.length + ')')
                : ('Show all stage STG forms (' + state.allStageForms.length + ')');
            html += '<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="nhcxBtnToggleAllStg">' + esc(toggleText) + '</button>';
        }
        html += '</div>';

        if (!formsToRender.length) {
            html += '<div class="alert alert-light border py-2 px-3 small text-muted mb-0">'
                + '<i class="bi bi-info-circle me-1"></i>Add a procedure/package above to load matching Standard Treatment Guideline (STG) questionnaires.'
                + '</div>';
            container.innerHTML = html;
            container.classList.remove('d-none');
            return;
        }

        for (var i = 0; i < formsToRender.length; i++) {
            var form = formsToRender[i] || {};
            var formTitle = form.form_title || form.title || form.name || ('Procedure Questionnaire #' + (i + 1));
            var formCode = String(form.form_id || form.code || form.id || ('form_' + i));
            var fields = form.fields || form.questions || form.items || [];
            var collapseId = 'nhcxStgCollapse_' + i;
            var expandDefault = (formsToRender.length === 1);

            var answeredCnt = 0;
            var reqMissingCnt = 0;
            var fieldsHtml = '';

            for (var j = 0; j < fields.length; j++) {
                var f = fields[j] || {};
                var fKey = String(f.key || f.name || f.code || f.id || f.linkId || (j + 1));
                var fLabel = f.label || f.text || f.question || fKey;
                var fType = String(f.type || 'text').toLowerCase();
                var fReq = Boolean(f.required === true || f.required === 1 || f.required === '1' || f.mandatory === true);
                var savedVal = '';
                if (vals[formCode] && vals[formCode][fKey] !== undefined) {
                    savedVal = vals[formCode][fKey];
                } else if (stgAnswers[fKey] !== undefined) {
                    savedVal = stgAnswers[fKey];
                } else if (f.id !== undefined && stgAnswers[String(f.id)] !== undefined) {
                    savedVal = stgAnswers[String(f.id)];
                } else if (stgAnswers[String(j + 1)] !== undefined) {
                    savedVal = stgAnswers[String(j + 1)];
                } else if (vals[fKey] !== undefined) {
                    savedVal = vals[fKey];
                } else if (f.value !== undefined) {
                    savedVal = f.value;
                }

                var hasVal = (fType === 'checkbox' || fType === 'boolean')
                    ? (savedVal === true || savedVal === 'true' || savedVal === 1 || savedVal === '1' || savedVal === 'yes')
                    : (String(savedVal || '').trim() !== '');
                if (hasVal) answeredCnt++;
                else if (fReq) reqMissingCnt++;

                fieldsHtml += '<div class="col-md-4">'
                    + '<label class="form-label small fw-semibold mb-1">' + esc(fLabel) + (fReq ? ' <span class="text-danger">*</span>' : '') + '</label>';

                if (fType === 'select' && Array.isArray(f.options)) {
                    fieldsHtml += '<select class="form-select form-select-sm nhcx-dyn-q" data-form-code="' + esc(formCode) + '" data-field-key="' + esc(fKey) + '" data-req="' + (fReq ? '1' : '0') + '">'
                        + '<option value="">-- Select --</option>';
                    for (var o = 0; o < f.options.length; o++) {
                        var opt = f.options[o];
                        var ov = typeof opt === 'object' ? (opt.value !== undefined ? opt.value : opt.label) : opt;
                        var ol = typeof opt === 'object' ? (opt.label !== undefined ? opt.label : opt.value) : opt;
                        fieldsHtml += '<option value="' + esc(ov) + '"' + (String(savedVal) === String(ov) ? ' selected' : '') + '>' + esc(ol) + '</option>';
                    }
                    fieldsHtml += '</select>';
                } else if (fType === 'textarea') {
                    fieldsHtml += '<textarea rows="2" class="form-control form-control-sm nhcx-dyn-q" data-form-code="' + esc(formCode) + '" data-field-key="' + esc(fKey) + '" data-req="' + (fReq ? '1' : '0') + '">' + esc(savedVal) + '</textarea>';
                } else if (fType === 'checkbox' || fType === 'boolean') {
                    fieldsHtml += '<div class="form-check form-switch mt-1">'
                        + '<input type="checkbox" class="form-check-input nhcx-dyn-q" data-form-code="' + esc(formCode) + '" data-field-key="' + esc(fKey) + '" data-req="' + (fReq ? '1' : '0') + '"' + (hasVal ? ' checked' : '') + '>'
                        + '</div>';
                } else {
                    var inputType = (fType === 'number' || fType === 'date') ? fType : 'text';
                    fieldsHtml += '<input type="' + inputType + '" class="form-control form-control-sm nhcx-dyn-q" data-form-code="' + esc(formCode) + '" data-field-key="' + esc(fKey) + '" data-req="' + (fReq ? '1' : '0') + '" value="' + esc(savedVal) + '">';
                }

                fieldsHtml += '</div>';
            }

            var progressText = answeredCnt + '/' + fields.length + ' answered' + (reqMissingCnt > 0 ? (', ' + reqMissingCnt + ' required missing') : (fields.length > 0 && answeredCnt === fields.length ? ' ✓' : ''));
            var progressCls = (fields.length > 0 && answeredCnt === fields.length && reqMissingCnt === 0)
                ? 'text-success fw-semibold'
                : (reqMissingCnt > 0 ? 'text-warning-emphasis fw-semibold' : 'text-muted');

            html += '<div class="card border mb-2 nhcx-stg-card" data-stg-card="' + esc(formCode) + '">'
                + '<div class="card-header bg-white py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2" role="button" data-bs-toggle="collapse" data-bs-target="#' + collapseId + '" aria-expanded="' + (expandDefault ? 'true' : 'false') + '">'
                    + '<div class="d-flex align-items-center gap-2">'
                        + '<i class="bi bi-ui-checks text-primary"></i>'
                        + '<span class="fw-bold small text-dark">' + esc(formTitle) + '</span>'
                        + '<span class="badge bg-light text-muted border fw-normal" style="font-size:10.5px;">if it applies</span>'
                    + '</div>'
                    + '<div class="d-flex align-items-center gap-2">'
                        + '<span class="small nhcx-stg-counter ' + progressCls + '" style="font-size:11.5px;">' + esc(progressText) + '</span>'
                        + '<i class="bi bi-chevron-down small text-muted"></i>'
                    + '</div>'
                + '</div>'
                + '<div id="' + collapseId + '" class="collapse' + (expandDefault ? ' show' : '') + '">'
                    + '<div class="card-body bg-light-subtle p-2"><div class="row g-2">' + fieldsHtml + '</div></div>'
                + '</div>'
            + '</div>';
        }

        container.innerHTML = html;
        container.classList.remove('d-none');
    }

    function collectQuestionnaire() {
        var q = {
            general_findings_100008: {
                temperature: document.getElementById('nhcxQTemp').value.trim(),
                pulse_rate: document.getElementById('nhcxQPulse').value.trim(),
                bp: document.getElementById('nhcxQBp').value.trim(),
                pallor_cyanosis: document.getElementById('nhcxQPallor').value,
                spo2: document.getElementById('nhcxQSpo2').value.trim(),
                resp_rate: document.getElementById('nhcxQResp').value.trim(),
                height: document.getElementById('nhcxQHeight').value.trim(),
                weight: document.getElementById('nhcxQWeight').value.trim(),
                bmi: document.getElementById('nhcxQBmi').value.trim(),
                general_exam: document.getElementById('nhcxQGeneralExam').value.trim()
            },
            admission_details_100020: {
                provisional_diagnosis: document.getElementById('nhcxQProvDiag').value.trim(),
                proposed_treatment: document.getElementById('nhcxQProposedLine').value,
                expected_los: document.getElementById('nhcxQExpectedLos').value.trim(),
                past_medical_history: document.getElementById('nhcxQPastHistory').value.trim(),
                clinical_findings: document.getElementById('nhcxQClinicalNotes').value.trim()
            }
        };

        var dynInputs = document.querySelectorAll('#nhcxDynamicFormsContainer .nhcx-dyn-q');
        if (dynInputs.length) {
            q.procedure_forms = {};
            for (var i = 0; i < dynInputs.length; i++) {
                var el = dynInputs[i];
                var fc = el.getAttribute('data-form-code') || 'custom';
                var fk = el.getAttribute('data-field-key') || ('field_' + i);
                if (!q.procedure_forms[fc]) q.procedure_forms[fc] = {};
                q.procedure_forms[fc][fk] = (el.type === 'checkbox') ? el.checked : el.value;
            }
        }

        return q;
    }

    function normalizeComplaintItem(c) {
        if (!c || typeof c !== 'object') {
            var s = String(c || '').trim();
            return s ? { complaint: s, duration: '', onset: '', snomed_code: '', notes: '' } : null;
        }
        var text = String(c.complaint || c.text || c.name || '').trim();
        if (!text) return null;
        return {
            complaint: text,
            duration: String(c.duration || c.complaint_dur || '').trim(),
            onset: String(c.onset || c.complaint_onset || '').trim(),
            snomed_code: String(c.snomed_code || c.snomed || c.code || '').trim(),
            notes: String(c.notes || c.remarks || '').trim()
        };
    }

    function getEffectiveComplaints() {
        var list = [];
        for (var i = 0; i < state.complaints.length; i++) {
            var norm = normalizeComplaintItem(state.complaints[i]);
            if (norm) list.push(norm);
        }
        var pendingText = document.getElementById('nhcxComplaintInput') ? document.getElementById('nhcxComplaintInput').value.trim() : '';
        if (pendingText) {
            var exists = false;
            var lower = pendingText.toLowerCase();
            for (var j = 0; j < list.length; j++) {
                if (list[j].complaint.toLowerCase() === lower) {
                    exists = true;
                    break;
                }
            }
            if (!exists) {
                list.push({
                    complaint: pendingText,
                    duration: document.getElementById('nhcxComplaintDurInput') ? document.getElementById('nhcxComplaintDurInput').value.trim() : '',
                    onset: document.getElementById('nhcxComplaintOnsetInput') ? document.getElementById('nhcxComplaintOnsetInput').value.trim() : '',
                    snomed_code: state.pendingComplaintSnomed || '',
                    notes: document.getElementById('nhcxComplaintNotesInput') ? document.getElementById('nhcxComplaintNotesInput').value.trim() : ''
                });
            }
        }
        return list;
    }

    function formatComplaintsSummary(list) {
        if (!Array.isArray(list) || !list.length) return '';
        return list.map(function (c) {
            var parts = [];
            if (c.duration) parts.push(c.duration);
            if (c.onset) parts.push(c.onset);
            return c.complaint + (parts.length ? ' (' + parts.join(', ') + ')' : '');
        }).join('; ');
    }

    function buildDurationOptions(rawVal) {
        var m = String(rawVal || '').trim().match(/^(\d+(?:\.\d+)?)$/);
        if (!m) return [];
        var nStr = m[1];
        var n = parseFloat(nStr);
        if (!(n > 0)) return [];
        var isOne = (n === 1);
        return [
            nStr + (isOne ? ' Day' : ' Days'),
            nStr + (isOne ? ' Week' : ' Weeks'),
            nStr + (isOne ? ' Month' : ' Months'),
            nStr + (isOne ? ' Year' : ' Years'),
            nStr + (isOne ? ' Hour' : ' Hours')
        ];
    }

    function buildExpectedStayOptions(rawVal) {
        var m = String(rawVal || '').trim().match(/^(\d+)$/);
        if (!m) return [];
        var n = parseInt(m[1], 10);
        if (!(n > 0)) return [];
        var opts = [n + (n === 1 ? ' Day' : ' Days')];
        if (n === 1) {
            opts.push('1 Night / 2 Days');
        } else {
            opts.push(n + ' Nights / ' + (n + 1) + ' Days');
        }
        opts.push(n + (n === 1 ? ' Hour' : ' Hours'));
        return opts;
    }

    function renderSimpleMenu(menuEl, options) {
        if (!menuEl) return;
        if (!options || !options.length) {
            menuEl.innerHTML = '';
            menuEl.classList.add('d-none');
            menuEl._activeIdx = -1;
            return;
        }
        var html = '';
        for (var i = 0; i < options.length; i++) {
            html += '<div class="nhcx-ac-item' + (i === 0 ? ' active' : '') + '" data-opt-val="' + esc(options[i]) + '">' + esc(options[i]) + '</div>';
        }
        menuEl.innerHTML = html;
        menuEl._activeIdx = 0;
        menuEl.classList.remove('d-none');
    }

    function moveMenuActive(menuEl, delta) {
        if (!menuEl || menuEl.classList.contains('d-none')) return false;
        var items = menuEl.querySelectorAll('.nhcx-ac-item');
        if (!items.length) return false;
        var cur = typeof menuEl._activeIdx === 'number' ? menuEl._activeIdx : -1;
        var next = cur + delta;
        if (next < 0) next = items.length - 1;
        if (next >= items.length) next = 0;
        for (var i = 0; i < items.length; i++) {
            items[i].classList.toggle('active', i === next);
        }
        menuEl._activeIdx = next;
        if (items[next] && typeof items[next].scrollIntoView === 'function') {
            items[next].scrollIntoView({ block: 'nearest' });
        }
        return true;
    }

    function getMenuActiveItem(menuEl) {
        if (!menuEl || menuEl.classList.contains('d-none')) return null;
        var items = menuEl.querySelectorAll('.nhcx-ac-item');
        var idx = typeof menuEl._activeIdx === 'number' ? menuEl._activeIdx : -1;
        return (idx >= 0 && items[idx]) ? items[idx] : null;
    }

    function resetComplaintEditorMode() {
        state.editingComplaintIdx = null;
        var addBtn = document.getElementById('nhcxBtnAddComplaint');
        if (addBtn) {
            addBtn.innerHTML = '<i class="bi bi-plus-lg"></i> Add';
            addBtn.classList.remove('btn-success');
            addBtn.classList.add('btn-primary');
        }
    }

    function renderComplaintsTable() {
        var tbody = document.getElementById('nhcxComplaintsTbody');
        if (!tbody) return;
        if (!state.complaints.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted small py-2">No complaints added yet. Type above and click + Add or import from Last OPD Consult.</td></tr>';
            return;
        }
        var html = '';
        for (var i = 0; i < state.complaints.length; i++) {
            var c = state.complaints[i];
            var isEditing = (state.editingComplaintIdx === i);
            var isLockedComp = (state.mode === 'claim' && state.preauthLocked && Boolean(c._fromPreauth));
            var cRo = isLockedComp ? ' readonly style="background-color:#f8fafc;color:#475569;"' : '';
            var snomedBadge = c.snomed_code
                ? '<div class="mt-1"><span class="badge bg-info-subtle text-info-emphasis border" style="font-size:10.5px;">SNOMED: ' + esc(c.snomed_code) + '</span></div>'
                : '';
            var cAct = isLockedComp
                ? '<span class="badge bg-secondary-subtle text-secondary-emphasis border" title="Submitted in Pre-Auth"><i class="bi bi-lock-fill"></i></span>'
                : '<button type="button" class="btn btn-sm btn-outline-primary py-0 px-1 me-1 nhcx-btn-edit-comp" title="Edit in top bar"><i class="bi bi-pencil"></i></button>'
                    + '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 nhcx-btn-rm-comp" title="Remove">&times;</button>';
            html += '<tr data-comp-idx="' + i + '"' + (isEditing ? ' class="table-primary"' : '') + '>'
                + '<td><input type="text" class="form-control form-control-sm nhcx-comp-field" data-field="complaint" value="' + esc(c.complaint || '') + '" placeholder="Complaint"' + cRo + '>' + snomedBadge + '</td>'
                + '<td><div class="nhcx-ac-wrap"><input type="text" class="form-control form-control-sm nhcx-comp-field nhcx-row-dur-input" data-field="duration" value="' + esc(c.duration || '') + '" placeholder="e.g. 3 Days" autocomplete="off"' + cRo + '><div class="nhcx-ac-list nhcx-row-dur-menu d-none"></div></div></td>'
                + '<td><input type="text" class="form-control form-control-sm nhcx-comp-field nhcx-row-onset-input" data-field="onset" list="nhcxOnsetSuggestions" value="' + esc(c.onset || '') + '" placeholder="Onset"' + cRo + '></td>'
                + '<td><input type="text" class="form-control form-control-sm nhcx-comp-field" data-field="notes" value="' + esc(c.notes || '') + '" placeholder="Notes"' + cRo + '></td>'
                + '<td class="text-center text-nowrap">' + cAct + '</td>'
                + '</tr>';
        }
        tbody.innerHTML = html;
    }

    function addComplaintFromInputs() {
        var cEl = document.getElementById('nhcxComplaintInput');
        var dEl = document.getElementById('nhcxComplaintDurInput');
        var oEl = document.getElementById('nhcxComplaintOnsetInput');
        var nEl = document.getElementById('nhcxComplaintNotesInput');
        var text = cEl ? cEl.value.trim() : '';
        if (!text) {
            if (cEl) cEl.focus();
            return;
        }
        var item = {
            complaint: text,
            duration: dEl ? dEl.value.trim() : '',
            onset: oEl ? oEl.value.trim() : '',
            snomed_code: state.pendingComplaintSnomed || '',
            notes: nEl ? nEl.value.trim() : ''
        };
        if (state.editingComplaintIdx !== null && state.complaints[state.editingComplaintIdx]) {
            state.complaints[state.editingComplaintIdx] = item;
            resetComplaintEditorMode();
        } else {
            state.complaints.push(item);
        }
        if (cEl) cEl.value = '';
        if (dEl) dEl.value = '';
        if (oEl) oEl.value = '';
        if (nEl) nEl.value = '';
        state.pendingComplaintSnomed = '';
        state.activeSuggestIdx = -1;
        document.getElementById('nhcxComplaintAcResults').classList.add('d-none');
        document.getElementById('nhcxDurationSuggestMenu').classList.add('d-none');
        renderComplaintsTable();
        if (cEl) cEl.focus();
    }

    function selectComplaintSuggestion(itemEl) {
        if (!itemEl) return;
        document.getElementById('nhcxComplaintInput').value = itemEl.getAttribute('data-comp-text') || '';
        state.pendingComplaintSnomed = itemEl.getAttribute('data-comp-snomed') || '';
        var box = document.getElementById('nhcxComplaintAcResults');
        if (box) {
            box.classList.add('d-none');
            box._activeIdx = -1;
        }
        state.activeSuggestIdx = -1;
        document.getElementById('nhcxComplaintDurInput').focus();
    }

    async function searchComplaintsMaster(q) {
        var box = document.getElementById('nhcxComplaintAcResults');
        if (!box) return;
        if (!q || q.length < 1) {
            box.classList.add('d-none');
            box._activeIdx = -1;
            state.activeSuggestIdx = -1;
            return;
        }
        try {
            var res = await apiRequest(COMPLAINTS_MASTER_URL + '?q=' + encodeURIComponent(q), { method: 'GET' });
            var items = Array.isArray(res.items) ? res.items : [];
            if (!items.length) {
                box.classList.add('d-none');
                box._activeIdx = -1;
                state.activeSuggestIdx = -1;
                return;
            }
            var html = '';
            for (var i = 0; i < items.length; i++) {
                var it = items[i] || {};
                var label = it.complaint || it.name || '';
                if (!label) continue;
                var code = it.snomed_code || it.code || '';
                html += '<div class="nhcx-ac-item d-flex justify-content-between align-items-center gap-2" data-comp-text="' + esc(label) + '" data-comp-snomed="' + esc(code) + '">'
                    + '<span>' + esc(label) + '</span>'
                    + (code ? '<span class="badge bg-info-subtle text-info-emphasis border" style="font-size:10.5px;">' + esc(code) + '</span>' : '')
                    + '</div>';
            }
            if (!html) {
                box.classList.add('d-none');
                box._activeIdx = -1;
                state.activeSuggestIdx = -1;
                return;
            }
            box.innerHTML = html;
            box._activeIdx = -1;
            state.activeSuggestIdx = -1;
            box.classList.remove('d-none');
        } catch (err) {
            box.classList.add('d-none');
            box._activeIdx = -1;
            state.activeSuggestIdx = -1;
        }
    }

    function syncComorbChips() {
        var input = document.getElementById('nhcxQPastHistory');
        var container = document.getElementById('nhcxComorbChips');
        if (!input || !container) return;
        var parts = input.value.split(',').map(function (s) { return s.trim().toLowerCase(); }).filter(Boolean);
        var chips = container.querySelectorAll('.nhcx-comorb-chip');
        for (var i = 0; i < chips.length; i++) {
            var val = String(chips[i].getAttribute('data-chip') || '').trim().toLowerCase();
            chips[i].classList.toggle('active', parts.indexOf(val) !== -1);
        }
    }

    function toggleComorbChip(chipText) {
        var input = document.getElementById('nhcxQPastHistory');
        if (!input || !chipText) return;
        var lowerTarget = chipText.toLowerCase();
        var parts = input.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
        var idx = -1;
        for (var i = 0; i < parts.length; i++) {
            if (parts[i].toLowerCase() === lowerTarget) {
                idx = i;
                break;
            }
        }
        if (lowerTarget === 'no significant history') {
            parts = (idx !== -1) ? [] : ['No significant history'];
        } else {
            parts = parts.filter(function (p) { return p.toLowerCase() !== 'no significant history'; });
            if (idx !== -1) {
                parts = parts.filter(function (p) { return p.toLowerCase() !== lowerTarget; });
            } else {
                parts.push(chipText);
            }
        }
        input.value = parts.join(', ');
        syncComorbChips();
    }

    function selectDiagnosisSuggestion(itemEl) {
        var input = document.getElementById('nhcxQProvDiag');
        var box = document.getElementById('nhcxDiagAcResults');
        if (!input || !itemEl) return;
        var chosen = itemEl.getAttribute('data-diag-label') || '';
        if (!chosen) return;
        var cur = input.value;
        var lastComma = cur.lastIndexOf(',');
        if (lastComma !== -1) {
            var prefix = cur.substring(0, lastComma + 1).trim();
            input.value = prefix + ' ' + chosen;
        } else {
            input.value = chosen;
        }
        if (box) {
            box.classList.add('d-none');
            box._activeIdx = -1;
        }
        input.focus();
    }

    async function searchDiagnosisMaster(rawVal) {
        var box = document.getElementById('nhcxDiagAcResults');
        if (!box) return;
        var parts = String(rawVal || '').split(',');
        var q = parts[parts.length - 1].trim();
        if (!q || q.length < 1) {
            box.classList.add('d-none');
            box._activeIdx = -1;
            return;
        }
        try {
            var res = await apiRequest(DIAGNOSIS_MASTER_URL + '?q=' + encodeURIComponent(q), { method: 'GET' });
            var items = Array.isArray(res.items) ? res.items : [];
            if (!items.length) {
                box.classList.add('d-none');
                box._activeIdx = -1;
                return;
            }
            var html = '';
            for (var i = 0; i < items.length; i++) {
                var it = items[i] || {};
                var name = String(it.name || '').trim();
                if (!name) continue;
                var icd = String(it.icd10_code || '').trim();
                var fullLabel = icd ? (name + ' (' + icd + ')') : name;
                html += '<div class="nhcx-ac-item d-flex justify-content-between align-items-center gap-2' + (i === 0 ? ' active' : '') + '" data-diag-label="' + esc(fullLabel) + '">'
                    + '<span>' + esc(name) + '</span>'
                    + (icd ? '<span class="badge bg-info-subtle text-info-emphasis border" style="font-size:10.5px;">' + esc(icd) + '</span>' : '')
                    + '</div>';
            }
            if (!html) {
                box.classList.add('d-none');
                box._activeIdx = -1;
                return;
            }
            box.innerHTML = html;
            box._activeIdx = 0;
            box.classList.remove('d-none');
        } catch (err) {
            box.classList.add('d-none');
            box._activeIdx = -1;
        }
    }

    async function handleImportOpdComplaints(triggerBtn) {
        var snap = state.snapshot || {};
        var hp = (snap.hmis_patient && typeof snap.hmis_patient === 'object') ? snap.hmis_patient : {};
        var cl = (snap.claim && typeof snap.claim === 'object') ? snap.claim : {};
        var patientId = hp.id || snap.patient_id || '';
        var uhid = hp.uhid || cl.hmis_patient_uhid || snap.hmis_patient_uhid || snap.uhid || '';

        if (!patientId && !uhid) {
            showToast('No linked HMIS patient UHID/ID found on this case to import OPD consult data.', 'warning');
            return;
        }

        var btn = (triggerBtn && triggerBtn.nodeType === 1) ? triggerBtn : document.getElementById('nhcxBtnImportOpdComplaints');
        var origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Importing...';
        }

        try {
            var qs = [];
            if (patientId) qs.push('patient_id=' + encodeURIComponent(patientId));
            if (uhid) qs.push('uhid=' + encodeURIComponent(uhid));
            var res = await apiRequest(OPD_COMPLAINTS_URL + '?' + qs.join('&'), { method: 'GET' });
            if (!res.found) {
                showToast('No previous OPD consultation found for this patient.', 'info');
                return;
            }

            var incoming = Array.isArray(res.complaints) ? res.complaints : [];
            var existingMap = {};
            for (var i = 0; i < state.complaints.length; i++) {
                existingMap[String(state.complaints[i].complaint || '').trim().toLowerCase()] = true;
            }
            var addedCount = 0;
            for (var j = 0; j < incoming.length; j++) {
                var norm = normalizeComplaintItem(incoming[j]);
                if (!norm) continue;
                var key = norm.complaint.toLowerCase();
                if (!existingMap[key]) {
                    state.complaints.push(norm);
                    existingMap[key] = true;
                    addedCount++;
                }
            }
            renderComplaintsTable();

            // Fill empty General Findings [100008] vitals if returned
            var vitals = (res.vitals && typeof res.vitals === 'object') ? res.vitals : {};
            var vitalsFilled = 0;
            var vitalMap = [
                ['nhcxQTemp', vitals.temp || vitals.temperature],
                ['nhcxQPulse', vitals.pulse || vitals.pulse_rate],
                ['nhcxQBp', vitals.bp || vitals.blood_pressure],
                ['nhcxQSpo2', vitals.spo2],
                ['nhcxQResp', vitals.resp_rate || vitals.respiratory_rate],
                ['nhcxQHeight', vitals.height],
                ['nhcxQWeight', vitals.weight]
            ];
            for (var v = 0; v < vitalMap.length; v++) {
                var vEl = document.getElementById(vitalMap[v][0]);
                var vVal = vitalMap[v][1];
                if (vEl && !vEl.value.trim() && vVal !== undefined && vVal !== null && String(vVal).trim() !== '') {
                    vEl.value = String(vVal).trim();
                    vitalsFilled++;
                }
            }
            if (vitalsFilled > 0) recalcBmi();

            // Fill empty Admission Details [100020] if returned
            var admDet = (res.admission_details && typeof res.admission_details === 'object') ? res.admission_details : {};
            var admFilled = 0;
            var admMap = [
                ['nhcxQProvDiag', admDet.provisional_diagnosis],
                ['nhcxQPastHistory', admDet.past_history || admDet.past_medical_history],
                ['nhcxQClinicalNotes', admDet.clinical_findings]
            ];
            for (var a = 0; a < admMap.length; a++) {
                var aEl = document.getElementById(admMap[a][0]);
                var aVal = admMap[a][1];
                if (aEl && !aEl.value.trim() && aVal !== undefined && aVal !== null && String(aVal).trim() !== '') {
                    aEl.value = String(aVal).trim();
                    admFilled++;
                }
            }
            syncComorbChips();

            var visitNote = res.visit_date ? (' from OPD visit (' + res.visit_date + ')') : '';
            var summaryParts = [addedCount + ' complaint(s)'];
            if (vitalsFilled > 0) summaryParts.push(vitalsFilled + ' vital(s)');
            if (admFilled > 0) summaryParts.push(admFilled + ' admission detail(s)');
            showToast('Imported ' + summaryParts.join(', ') + visitNote + '.', 'success');
        } catch (err) {
            showToast(err.message || 'Failed to import OPD consult data.', 'danger');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml || '<i class="bi bi-download me-1"></i>Import from Last OPD Consult';
            }
        }
    }

    function renderReviewSummary() {
        var name = document.getElementById('nhcxBeneficiaryName').value.trim() || '-';
        var gender = document.getElementById('nhcxPatientGender').value || '-';
        var dob = document.getElementById('nhcxPatientDob').value || '-';
        var abha = document.getElementById('nhcxAbhaNumber').value.trim() || '-';
        var mobile = document.getElementById('nhcxPatientMobile').value.trim() || '-';
        var scheme = document.getElementById('nhcxPolScheme').textContent || '-';
        var payer = document.getElementById('nhcxPolPayer').textContent || '-';
        var admType = document.getElementById('nhcxAdmissionType').value || '-';
        var admDate = document.getElementById('nhcxAdmissionDate').value || '-';
        var expTime = document.getElementById('nhcxExpectedTime').value.trim();
        var docName = document.getElementById('nhcxDoctorName').value.trim() || '-';
        var complaint = formatComplaintsSummary(getEffectiveComplaints()) || '-';

        document.getElementById('nhcxRevBeneficiary').textContent = name;
        document.getElementById('nhcxRevGenderDob').textContent = gender + ' / ' + dob;
        document.getElementById('nhcxRevAbha').textContent = abha;
        document.getElementById('nhcxRevMobile').textContent = mobile;
        document.getElementById('nhcxRevSchemePayer').textContent = scheme + ' / ' + payer;
        document.getElementById('nhcxRevAdmission').textContent = admType + ' on ' + admDate + (expTime ? (' (' + expTime + ')') : '');

        if (state.mode === 'claim') {
            var dDate = document.getElementById('nhcxDischargeDate').value || '-';
            var dStage = document.getElementById('nhcxTreatmentStageAtDischarge').value || '-';
            document.getElementById('nhcxRevDischarge').textContent = dDate + ' (' + dStage + ')';
        }

        document.getElementById('nhcxRevDoctor').textContent = docName;
        document.getElementById('nhcxRevComplaint').textContent = complaint;
        document.getElementById('nhcxRevProcCount').textContent = String(state.procedures.length);
        document.getElementById('nhcxRevProcTotal').textContent = formatCurrency(recalcProceduresTotal());
        document.getElementById('nhcxRevDocCount').textContent = String(state.documents.length);
        updateKycBadges();
    }

    function pickFrom(sources, keys, fallback) {
        for (var s = 0; s < sources.length; s++) {
            var val = pick(sources[s], keys, '');
            if (val !== '' && val !== null && val !== undefined) {
                return val;
            }
        }
        return fallback !== undefined ? fallback : '';
    }

    function pickBool(sources, keys) {
        for (var s = 0; s < sources.length; s++) {
            var src = sources[s];
            if (!src || typeof src !== 'object') continue;
            for (var i = 0; i < keys.length; i++) {
                var path = keys[i].split('.');
                var cur = src;
                var found = true;
                for (var j = 0; j < path.length; j++) {
                    if (cur && typeof cur === 'object' && cur[path[j]] !== undefined && cur[path[j]] !== null) {
                        cur = cur[path[j]];
                    } else {
                        found = false;
                        break;
                    }
                }
                if (found) {
                    if (cur === true || cur === 1 || cur === '1' || cur === 'true' || cur === 'yes') return true;
                    if (cur === false || cur === 0 || cur === '0' || cur === 'false' || cur === 'no') return false;
                }
            }
        }
        return false;
    }

    function pickArray(sources, keys) {
        for (var s = 0; s < sources.length; s++) {
            var val = pick(sources[s], keys, null);
            if (Array.isArray(val) && val.length > 0) return val;
        }
        for (var s2 = 0; s2 < sources.length; s2++) {
            var val2 = pick(sources[s2], keys, null);
            if (Array.isArray(val2)) return val2;
        }
        return [];
    }

    function pickObject(sources, keys) {
        for (var s = 0; s < sources.length; s++) {
            var val = pick(sources[s], keys, null);
            if (val && typeof val === 'object' && !Array.isArray(val)) return val;
        }
        return {};
    }

    function populateFromSnapshot(raw, rowFallback) {
        var snap = (raw && typeof raw === 'object') ? (raw.snapshot || raw.data || raw) : {};
        state.snapshot = snap;

        var careTeam = Array.isArray(snap.care_team) ? snap.care_team : [];
        var primaryDoc = null;
        for (var ci = 0; ci < careTeam.length; ci++) {
            if (careTeam[ci] && String(careTeam[ci].role || '').toLowerCase() === 'primary') {
                primaryDoc = careTeam[ci];
                break;
            }
        }
        if (!primaryDoc && careTeam.length > 0) {
            primaryDoc = careTeam[0];
        }

        var sources = [
            snap,
            snap.wizard_draft,
            snap.draft,
            snap.wizard,
            snap.form,
            snap.form_data,
            snap.preauth,
            snap.case,
            snap.claim,
            snap.claim_data,
            snap.policy,
            snap.coverage,
            snap.insurance,
            snap.patient,
            snap.beneficiary,
            snap.kyc,
            snap.admission,
            snap.clinical_flags,
            snap.clinical,
            primaryDoc,
            snap.doctor,
            rowFallback
        ].filter(function (s) { return s && typeof s === 'object'; });

        var doctorSources = (primaryDoc ? [primaryDoc] : []).concat(sources);

        state.preauthVerified = (
            snap.preauth_verified === true ||
            snap.preauth_verified === 1 ||
            snap.preauth_verified === '1' ||
            (snap.kyc && (snap.kyc.verified === true || snap.kyc.preauth_verified === true)) ||
            pickBool(sources, ['preauth_verified', 'kyc_verified', 'kyc.verified', 'kyc.preauth_verified'])
        );
        updateKycBadges();

        // Header subtitle (never duplicate "Case #X • Case #X")
        var claimNo = pickFrom(sources, ['claim_no', 'ref_no', 'policy.claim_no', 'case.claim_no', 'claim.claim_no'], '');
        var caseTag = 'Case #' + state.caseId;
        var cleanClaimNo = String(claimNo || '').trim();
        document.getElementById('nhcxWizardSubtitle').textContent = (cleanClaimNo && cleanClaimNo !== caseTag && cleanClaimNo !== String(state.caseId))
            ? (caseTag + ' • ' + cleanClaimNo)
            : caseTag;

        // Policy summary
        document.getElementById('nhcxPolScheme').textContent = pickFrom(sources, ['scheme_code', 'scheme', 'scheme_name', 'policy.scheme_code', 'policy.scheme'], '-');
        document.getElementById('nhcxPolPayer').textContent = pickFrom(sources, ['payer_name', 'payer', 'tpa_name', 'insurer_name', 'policy.payer_name', 'policy.payer'], '-');
        document.getElementById('nhcxPolMemberId').textContent = pickFrom(sources, ['policy_number', 'policy_no', 'member_id', 'policy_id', 'card_no', 'policy.policy_number', 'policy.member_id'], '-');
        document.getElementById('nhcxPolClaimNo').textContent = cleanClaimNo || '-';

        var planName = pickFrom(sources, ['plan_name', 'claim.plan_name', 'policy.plan_name'], '');
        var allowedAmt = pickFrom(sources, ['allowed_amount', 'claim.allowed_amount', 'sum_insured', 'policy.sum_insured'], '');
        var entitlementText = pickFrom(sources, ['entitlement_details', 'entitlement', 'policy.entitlement_details', 'policy.entitlement'], '');
        if (!entitlementText) {
            if (planName && allowedAmt !== '' && !isNaN(parseFloat(allowedAmt))) {
                entitlementText = planName + ' (' + formatCurrency(allowedAmt) + ')';
            } else if (planName) {
                entitlementText = planName;
            } else {
                var numEntitlement = (allowedAmt !== '' && !isNaN(parseFloat(allowedAmt)))
                    ? allowedAmt
                    : pickFrom(sources, ['approved_amount', 'claimed_amount'], '');
                if (numEntitlement !== '' && !isNaN(parseFloat(numEntitlement))) {
                    entitlementText = formatCurrency(numEntitlement);
                }
            }
        }
        document.getElementById('nhcxPolEntitlement').textContent = entitlementText || '-';

        var statusBadgeEl = document.getElementById('nhcxPolicyStatusBadge');
        var badgeObj = (snap.status_badge && typeof snap.status_badge === 'object')
            ? snap.status_badge
            : ((rowFallback && rowFallback.status_badge && typeof rowFallback.status_badge === 'object') ? rowFallback.status_badge : null);
        var statusLabel = (badgeObj && badgeObj.label)
            ? badgeObj.label
            : pickFrom(sources, ['status_badge.label', 'status_label', 'status'], 'Active');
        if (typeof snap.status_badge === 'string' && snap.status_badge) {
            statusLabel = snap.status_badge;
        }
        statusBadgeEl.textContent = String(statusLabel);
        if (badgeObj) {
            statusBadgeEl.style.backgroundColor = badgeObj.bg || '';
            statusBadgeEl.style.color = badgeObj.fg || '';
        } else {
            statusBadgeEl.style.backgroundColor = '';
            statusBadgeEl.style.color = '';
        }

        // Patient details
        document.getElementById('nhcxBeneficiaryName').value = pickFrom(sources, ['beneficiary_name', 'patient_name', 'name', 'full_name', 'patient.beneficiary_name', 'patient.name'], '');
        var pickedGender = normalizeGender(pickFrom(sources, ['patient_gender', 'gender', 'sex', 'patient.gender', 'hmis_patient.gender'], ''));
        if (!pickedGender && snap.hmis_patient && snap.hmis_patient.gender) {
            pickedGender = normalizeGender(snap.hmis_patient.gender);
        }
        document.getElementById('nhcxPatientGender').value = pickedGender;
        document.getElementById('nhcxPatientDob').value = normalizeDate(pickFrom(sources, ['patient_dob', 'dob', 'date_of_birth', 'patient.dob'], ''));
        document.getElementById('nhcxAbhaNumber').value = pickFrom(sources, ['abha_number', 'abha_no', 'abha_id', 'healthIdNumber', 'patient.abha_number'], '');
        document.getElementById('nhcxPatientMobile').value = pickFrom(sources, ['patient_mobile', 'mobile', 'phone', 'contact_no', 'patient.mobile'], '');
        document.getElementById('nhcxPatientAddress').value = pickFrom(sources, ['patient_address', 'address', 'patient.address'], '');

        // Pre-fill KYC identifier convenience
        var abhaPrefill = document.getElementById('nhcxAbhaNumber').value;
        var mobilePrefill = document.getElementById('nhcxPatientMobile').value;
        document.getElementById('nhcxKycSearchValue').value = abhaPrefill || mobilePrefill || '';
        document.getElementById('nhcxKycIdentifier').value = abhaPrefill || mobilePrefill || '';
        document.getElementById('nhcxKycOtpMobile').value = mobilePrefill || '';

        // Admission (clinical_flags + claim + admission + hmis_ipd)
        setSelectValueCaseInsensitive(
            document.getElementById('nhcxAdmissionType'),
            pickFrom(sources, ['clinical_flags.admission_type', 'admission_type', 'admission.admission_type'], '')
        );
        setSelectValueCaseInsensitive(
            document.getElementById('nhcxRoomType'),
            pickFrom(sources, ['clinical_flags.room_type', 'room_type', 'claim.room_type', 'admission.room_type', 'hmis_ipd.room_type'], '')
        );
        document.getElementById('nhcxAdmissionDate').value = normalizeDate(pickFrom(sources, ['claim.admission_date', 'admission_date', 'hmis_ipd.admission_date', 'expected_admission_date', 'admission_state_date', 'admission.admission_date'], ''));
        document.getElementById('nhcxExpectedTime').value = pickFrom(sources, ['clinical_flags.expected_time', 'expected_time', 'hmis_ipd.expected_stay', 'expected_los', 'admission.expected_time'], '');

        // Discharge & Billing (only populated if claim mode, always cleared otherwise)
        if (state.mode === 'claim') {
            var ipdAdmEl = document.getElementById('nhcxIpdAdmissionNumber');
            if (ipdAdmEl) {
                ipdAdmEl.value = pickFrom(sources, ['claim.ipd_admission_number', 'ipd_admission_number', 'hmis_ipd.ipd_code', 'ipd_no', 'claim.ipd_no'], '');
            }
            document.getElementById('nhcxDischargeDate').value = normalizeDate(pickFrom(sources, ['claim.discharge_date', 'discharge_date', 'hmis_ipd.discharge_date', 'admission.discharge_date'], ''));
            document.getElementById('nhcxDischargeTime').value = pickFrom(sources, ['clinical_flags.discharge_time', 'discharge_time', 'claim.discharge_time', 'hmis_ipd.discharge_time', 'admission.discharge_time'], '');
            var rawDisMode = String(pickFrom(sources, ['clinical_flags.discharge_mode', 'discharge_mode', 'claim.discharge_mode', 'hmis_ipd.discharge_mode', 'clinical_flags.discharge_type', 'discharge_type', 'admission.discharge_type'], '')).trim();
            var normDisMode = rawDisMode;
            if (rawDisMode) {
                var dmLow = rawDisMode.toLowerCase();
                if (dmLow.indexOf('death') !== -1 || dmLow.indexOf('expir') !== -1 || dmLow.indexOf('died') !== -1) normDisMode = 'death';
                else if (dmLow.indexOf('dama') !== -1) normDisMode = 'dama';
                else if (dmLow.indexOf('lama') !== -1 || dmLow.indexOf('against medical') !== -1 || dmLow.indexOf('abscond') !== -1) normDisMode = 'lama';
                else if (dmLow.indexOf('home') !== -1 || dmLow.indexOf('normal') !== -1 || dmLow.indexOf('improv') !== -1 || dmLow.indexOf('cure') !== -1 || dmLow.indexOf('recover') !== -1) normDisMode = 'normal';
            }
            setSelectValueCaseInsensitive(
                document.getElementById('nhcxDischargeType'),
                normDisMode
            );
            setSelectValueCaseInsensitive(
                document.getElementById('nhcxTreatmentStageAtDischarge'),
                pickFrom(sources, ['claim.discharge_stage', 'discharge_stage', 'hmis_ipd.discharge_stage', 'claim.treatment_stage_at_discharge', 'treatment_stage_at_discharge', 'admission.treatment_stage_at_discharge'], '')
            );
            var deathEl = document.getElementById('nhcxDeathDate');
            if (deathEl) {
                deathEl.value = pickFrom(sources, ['clinical_flags.death_date', 'death_date', 'claim.death_date'], '');
            }
            var billNoEl = document.getElementById('nhcxBillNumber');
            if (billNoEl) {
                billNoEl.value = pickFrom(sources, ['claim.bill_number', 'bill_number', 'hmis_ipd.bill_number', 'ipd_no', 'claim.ipd_admission_number'], '');
            }
            var billAmtEl = document.getElementById('nhcxBillAmount');
            if (billAmtEl) {
                var bAmt = pickFrom(sources, ['claim.bill_amount', 'bill_amount', 'hmis_ipd.bill_amount', 'claimed_amount', 'approved_amount'], '');
                billAmtEl.value = bAmt !== '' ? bAmt : '';
            }
            toggleDeathDateVisibility();
        } else {
            if (document.getElementById('nhcxIpdAdmissionNumber')) document.getElementById('nhcxIpdAdmissionNumber').value = '';
            document.getElementById('nhcxDischargeDate').value = '';
            document.getElementById('nhcxDischargeTime').value = '';
            document.getElementById('nhcxDischargeType').value = '';
            document.getElementById('nhcxTreatmentStageAtDischarge').value = '';
            if (document.getElementById('nhcxDeathDate')) document.getElementById('nhcxDeathDate').value = '';
            if (document.getElementById('nhcxBillNumber')) document.getElementById('nhcxBillNumber').value = '';
            if (document.getElementById('nhcxBillAmount')) document.getElementById('nhcxBillAmount').value = '';
            toggleDeathDateVisibility();
        }

        // Capture dynamic validation metadata from Bridge snapshot
        state.validation = (snap.validation && typeof snap.validation === 'object') ? snap.validation : null;
        state.fileRules = (state.validation && state.validation.file_rules && typeof state.validation.file_rules === 'object')
            ? state.validation.file_rules
            : { max_bytes: 2097152, allowed_mimes: ['application/pdf', 'image/jpeg', 'image/png', 'image/tiff', 'application/dicom'] };
        state.schemeCode = String(pickFrom(sources, ['scheme_code', 'scheme', 'policy.scheme_code'], '')).toUpperCase();
        state.hmisPatientId = pickFrom(sources, ['hmis_patient_id', 'patient_id', 'patient.id'], '');
        state.hmisPatientUhid = pickFrom(sources, ['hmis_patient_uhid', 'uhid', 'p_code', 'patient.uhid'], '');
        state.ipdNo = pickFrom(sources, ['ipd_admission_number', 'hmis_ipd.ipd_code', 'ipd_no', 'claim.ipd_no'], '');
        state.preauthRef = pickFrom(sources, ['preauth_ref', 'payer_ref', 'claim.preauth_ref', 'claim.payer_ref'], '');

        // Render Payer Query Banner (open_query / queries[])
        var openQ = (snap.open_query && typeof snap.open_query === 'object') ? snap.open_query : null;
        if (!openQ && Array.isArray(snap.queries)) {
            openQ = snap.queries.find(function (q) { return q && String(q.status || '').toLowerCase() === 'open'; }) || snap.queries[0] || null;
        }
        state.openQuery = openQ;
        var qCard = document.getElementById('nhcxQueryBannerCard');
        var qBox = document.getElementById('nhcxQueryQuestionBox');
        var qMeta = document.getElementById('nhcxQueryMeta');
        var qReplyWrap = document.getElementById('nhcxQueryReplyWrap');
        var qAnsEl = document.getElementById('nhcxQueryAnswerText');
        if (qCard && qBox) {
            if (openQ || state.mode === 'query_reply') {
                var qList = [];
                if (openQ && openQ.questions_json) {
                    try {
                        var parsedQ = typeof openQ.questions_json === 'string' ? JSON.parse(openQ.questions_json) : openQ.questions_json;
                        if (Array.isArray(parsedQ)) {
                            parsedQ.forEach(function (item) {
                                var t = typeof item === 'string' ? item : (item && (item.question || item.text || item.remarks) || '');
                                if (t && qList.indexOf(t) === -1) qList.push(t);
                            });
                        }
                    } catch (_qe) {}
                }
                if (!qList.length && openQ) {
                    var fallbackQ = openQ.question_text || openQ.remarks || openQ.query_text || '';
                    if (fallbackQ) qList.push(fallbackQ);
                }
                qBox.innerHTML = qList.length
                    ? qList.map(function (qt) { return '<div><i class="bi bi-chat-right-quote text-warning me-2"></i>' + esc(qt) + '</div>'; }).join('')
                    : '<span class="text-muted fw-normal">Payer requested additional clinical documents or clarification.</span>';

                if (qMeta) {
                    var metaParts = [];
                    if (openQ && openQ.stage) metaParts.push('Stage: ' + String(openQ.stage).toUpperCase());
                    if (openQ && openQ.received_at) metaParts.push('Received: ' + openQ.received_at);
                    if (openQ && openQ.sender_code) metaParts.push('From: ' + openQ.sender_code);
                    qMeta.textContent = metaParts.join(' · ');
                }
                if (qReplyWrap) {
                    qReplyWrap.classList.toggle('d-none', state.mode !== 'query_reply');
                }
                if (qAnsEl) {
                    var draftAns = (snap.clinical_flags && snap.clinical_flags.questionnaire && snap.clinical_flags.questionnaire._query_reply_draft)
                        ? String(snap.clinical_flags.questionnaire._query_reply_draft)
                        : '';
                    qAnsEl.value = (openQ && openQ.answer_text) ? String(openQ.answer_text) : draftAns;
                }
                qCard.classList.remove('d-none');
            } else {
                qCard.classList.add('d-none');
            }
        }

        if (state.mode === 'query_reply') {
            setTimeout(function () { goToStep(2); }, 60);
        }
        setTimeout(refreshNhcxReadinessBar, 50);

        // Clinical — Treating Doctor & Additional Care Team (strictly HMIS Doctor Master dropdown + care_team[])
        renderDoctorsMaster();
        document.getElementById('nhcxDoctorName').value = pickFrom(doctorSources, ['doctor_name', 'treating_doctor', 'doctor.name', 'clinical.doctor_name'], '');
        document.getElementById('nhcxDoctorHprId').value = pickFrom(doctorSources, ['doctor_hpr_id', 'hpr_id', 'doctor.hpr_id', 'clinical.doctor_hpr_id'], '');
        document.getElementById('nhcxDoctorRegNo').value = pickFrom(doctorSources, ['registration_number', 'doctor_reg_no', 'reg_no', 'doctor.reg_no', 'clinical.doctor_reg_no'], '');
        document.getElementById('nhcxDoctorQual').value = pickFrom(doctorSources, ['qualification', 'doctor_qual', 'doctor.qualification', 'clinical.doctor_qual'], '');
        syncDoctorMasterSelection();

        // Populate additional care_team[] doctors (non-primary entries)
        state.additionalDoctors = [];
        var rawCareTeam = Array.isArray(snap.care_team) ? snap.care_team : (Array.isArray(snap.claim && snap.claim.care_team) ? snap.claim.care_team : []);
        var primaryDocLower = document.getElementById('nhcxDoctorName').value.trim().toLowerCase();
        var skippedPrimary = false;
        rawCareTeam.forEach(function (ct) {
            if (!ct || typeof ct !== 'object') return;
            var nm = String(ct.doctor_name || ct.name || '').trim();
            if (!nm) return;
            var role = String(ct.role || '').toLowerCase();
            if (!skippedPrimary && (role === 'primary' || nm.toLowerCase() === primaryDocLower)) {
                skippedPrimary = true;
                return;
            }
            state.additionalDoctors.push({
                doctor_name: nm,
                role: (['assist', 'supervisor', 'other'].indexOf(role) !== -1) ? role : 'assist',
                doctor_hpr_id: String(ct.doctor_hpr_id || ct.hpr_id || '').trim(),
                registration_number: String(ct.registration_number || ct.reg_no || ct.doctor_reg_no || '').trim(),
                qualification: String(ct.qualification || ct.doctor_qual || '').trim()
            });
        });
        renderAdditionalDoctorsList();

        // Clinical — Chief Complaint(s) & Clinical Flags
        var rawComplaints = pickArray(sources, ['clinical_flags.complaints', 'complaints']);
        var parsedComplaints = [];
        for (var ci2 = 0; ci2 < rawComplaints.length; ci2++) {
            var normC = normalizeComplaintItem(rawComplaints[ci2]);
            if (normC) {
                normC._fromPreauth = (state.mode === 'claim');
                parsedComplaints.push(normC);
            }
        }
        if (!parsedComplaints.length) {
            var legComp = pickFrom(sources, ['clinical_flags.complaint', 'complaint', 'chief_complaint', 'clinical.complaint'], '');
            if (legComp) {
                parsedComplaints.push({
                    complaint: String(legComp).trim(),
                    duration: String(pickFrom(sources, ['clinical_flags.complaint_dur', 'complaint_dur', 'duration', 'clinical.complaint_dur'], '')).trim(),
                    onset: String(pickFrom(sources, ['clinical_flags.complaint_onset', 'complaint_onset', 'onset', 'clinical.complaint_onset'], '')).trim(),
                    snomed_code: '',
                    notes: ''
                });
            }
        }
        state.complaints = parsedComplaints;
        state.pendingComplaintSnomed = '';
        document.getElementById('nhcxComplaintInput').value = '';
        document.getElementById('nhcxComplaintDurInput').value = '';
        document.getElementById('nhcxComplaintOnsetInput').value = '';
        document.getElementById('nhcxComplaintNotesInput').value = '';
        document.getElementById('nhcxComplaintAcResults').classList.add('d-none');
        renderComplaintsTable();

        document.getElementById('nhcxFlagAccident').checked = pickBool(sources, ['clinical_flags.accident', 'flag_accident', 'accident', 'clinical.flag_accident']);
        document.getElementById('nhcxFlagSubstance').checked = pickBool(sources, ['clinical_flags.substance', 'flag_substance', 'substance', 'clinical.flag_substance']);
        document.getElementById('nhcxFlagMlc').checked = pickBool(sources, ['clinical_flags.mlc', 'flag_mlc', 'mlc', 'clinical.flag_mlc']);
        document.getElementById('nhcxFlagMaternity').checked = pickBool(sources, ['clinical_flags.maternity', 'flag_maternity', 'maternity', 'clinical.flag_maternity']);

        // Package Catalog (supports grouped object { "General Surgery": [...] } AND flat array)
        var rawPkgCatalog = snap.package_catalog;
        if (!rawPkgCatalog) {
            rawPkgCatalog = pickObject(sources, ['package_catalog', 'catalog', 'packages_catalog']);
            if (!rawPkgCatalog || !Object.keys(rawPkgCatalog).length) {
                rawPkgCatalog = pickArray(sources, ['package_catalog', 'catalog', 'packages_catalog']);
            }
        }
        state.packageCatalog = flattenPackageCatalog(rawPkgCatalog);
        renderPackageSpecialityFilter();
        document.getElementById('nhcxPkgComboInput').value = '';
        document.getElementById('nhcxPkgComboMenu').classList.add('d-none');

        var rawProcs = pickArray(sources, ['lines', 'procedures', 'packages', 'items']);
        state.procedures = rawProcs.map(function (p) {
            return {
                ichi_code: p.ichi_code || p.item_code || p.code || p.package_code || '',
                procedure: p.procedure || p.item_name || p.name || p.package_name || '',
                speciality: p.speciality || p.category || p.specialty || '',
                days: p.days !== undefined ? p.days : (p.quantity !== undefined ? p.quantity : 1),
                amount: p.amount !== undefined ? p.amount : (p.total_price !== undefined ? p.total_price : (p.unit_price !== undefined ? p.unit_price : (p.rate || p.price || 0))),
                _fromPreauth: (state.mode === 'claim')
            };
        });
        state.availableFhirRecords = (snap.hmis_ipd && Array.isArray(snap.hmis_ipd.available_records)) ? snap.hmis_ipd.available_records : [];
        state.preauthLocked = (state.mode === 'claim');
        renderProceduresTable();
        applyPreauthLockState();
        renderFhirRecordsPicker();

        // Questionnaire pre-fill (snap.clinical_flags.questionnaire + snap.questionnaire)
        var q = (snap.clinical_flags && snap.clinical_flags.questionnaire && typeof snap.clinical_flags.questionnaire === 'object')
            ? snap.clinical_flags.questionnaire
            : pickObject(sources, ['questionnaire', 'questionnaires']);
        var gf = q.general_findings_100008 || q['100008'] || q;
        var ad = q.admission_details_100020 || q['100020'] || q;

        document.getElementById('nhcxQTemp').value = pick(gf, ['temperature', 'temp'], '');
        document.getElementById('nhcxQPulse').value = pick(gf, ['pulse_rate', 'pulse'], '');
        document.getElementById('nhcxQBp').value = pick(gf, ['bp', 'blood_pressure'], '');
        setSelectValueCaseInsensitive(document.getElementById('nhcxQPallor'), pick(gf, ['pallor_cyanosis', 'pallor'], ''));
        document.getElementById('nhcxQSpo2').value = pick(gf, ['spo2'], '');
        document.getElementById('nhcxQResp').value = pick(gf, ['resp_rate', 'respiratory_rate'], '');
        document.getElementById('nhcxQHeight').value = pick(gf, ['height'], '');
        document.getElementById('nhcxQWeight').value = pick(gf, ['weight'], '');
        document.getElementById('nhcxQBmi').value = pick(gf, ['bmi'], '');
        document.getElementById('nhcxQGeneralExam').value = pick(gf, ['general_exam'], '');
        if (!document.getElementById('nhcxQBmi').value) recalcBmi();

        document.getElementById('nhcxQProvDiag').value = pick(ad, ['provisional_diagnosis'], '');
        var diagTypeEl = document.getElementById('nhcxDiagType');
        if (diagTypeEl) {
            var savedDiagType = String(pickFrom(sources, ['diagnosis_type', 'clinical_flags.diagnosis_type', 'claim.diagnosis_type'], '')).toLowerCase();
            diagTypeEl.value = (savedDiagType === 'final' || savedDiagType === 'provisional') ? savedDiagType : (state.mode === 'claim' ? 'final' : 'provisional');
        }
        // v1.9.2 No Back-Dated New Pre-Auth: set min=today when starting a fresh pre-auth
        var admDateEl = document.getElementById('nhcxAdmissionDate');
        if (admDateEl) {
            var nowL = new Date();
            var todayL = nowL.getFullYear() + '-' + String(nowL.getMonth() + 1).padStart(2, '0') + '-' + String(nowL.getDate()).padStart(2, '0');
            var hasExistingPreRef = String(pickFrom(sources, ['payer_ref', 'preauth_ref', 'claim.preauth_ref'], '')).trim() !== '';
            if (state.mode === 'preauth' && !hasExistingPreRef) {
                admDateEl.setAttribute('min', todayL);
            } else {
                admDateEl.removeAttribute('min');
            }
        }
        initPmjayBiometricCard();
        updateDiagCodeSubtitle();
        updateWizardNextStrip(snap);
        setSelectValueCaseInsensitive(document.getElementById('nhcxQProposedLine'), pick(ad, ['proposed_treatment'], ''));
        document.getElementById('nhcxQExpectedLos').value = pick(ad, ['expected_los'], '');
        document.getElementById('nhcxQPastHistory').value = pick(ad, ['past_medical_history'], '');
        document.getElementById('nhcxQClinicalNotes').value = pick(ad, ['clinical_findings'], '');
        syncComorbChips();

        var dynExisting = Object.assign({}, q, q.procedure_forms || {});
        if (q.stg_answers && typeof q.stg_answers === 'object') {
            dynExisting.stg_answers = q.stg_answers;
        }
        renderDynamicForms(pickArray(sources, ['questionnaire_forms', 'dynamic_forms']), dynExisting);

        // Documents & Doc Requirements
        renderDocRequirements(pickArray(sources, ['doc_requirements']));
        state.documents = pickArray(sources, ['documents', 'attachments']).slice();
        renderDocumentsTable();

        // Declarations
        document.getElementById('nhcxPatientDeclaration').checked = pickBool(sources, ['patient_declaration_signed']);
        document.getElementById('nhcxDoctorDeclaration').checked = pickBool(sources, ['doctor_declaration_signed']);
    }

    function openKycPanel(tabName, actionMode) {
        var panel = document.getElementById('nhcxKycPanel');
        panel.classList.remove('d-none');
        setKycFeedback('');
        switchKycTab(tabName || 'search');
        if (actionMode) {
            document.getElementById('nhcxKycAuthAction').value = actionMode;
            if (actionMode === 'enrol') {
                document.getElementById('nhcxKycAuthMode').value = 'AADHAAR_OTP';
            }
        }
    }

    function switchKycTab(tabName) {
        var tabs = document.querySelectorAll('#nhcxKycTabs [data-kyc-tab]');
        for (var i = 0; i < tabs.length; i++) {
            tabs[i].classList.toggle('active', tabs[i].getAttribute('data-kyc-tab') === tabName);
        }
        document.getElementById('nhcxKycPaneSearch').classList.toggle('d-none', tabName !== 'search');
        document.getElementById('nhcxKycPaneOtp').classList.toggle('d-none', tabName !== 'otp');
        document.getElementById('nhcxKycPaneDirect').classList.toggle('d-none', tabName !== 'direct');
    }

    function autoFillFromKycResponse(data) {
        var profile = (data && (data.patient || data.profile || data.kyc || data.data)) || data || {};
        var name = pick(profile, ['beneficiary_name', 'name', 'full_name', 'patient_name'], '');
        var gender = normalizeGender(pick(profile, ['patient_gender', 'gender'], ''));
        var dob = normalizeDate(pick(profile, ['patient_dob', 'dob', 'date_of_birth'], ''));
        var abha = pick(profile, ['abha_number', 'healthIdNumber', 'abha_no'], '');
        var mobile = pick(profile, ['patient_mobile', 'mobile', 'phone'], '');
        var address = pick(profile, ['patient_address', 'address'], '');

        if (name) document.getElementById('nhcxBeneficiaryName').value = name;
        if (gender) document.getElementById('nhcxPatientGender').value = gender;
        if (dob) document.getElementById('nhcxPatientDob').value = dob;
        if (abha) document.getElementById('nhcxAbhaNumber').value = abha;
        if (mobile) document.getElementById('nhcxPatientMobile').value = mobile;
        if (address) document.getElementById('nhcxPatientAddress').value = address;

        state.preauthVerified = true;
        updateKycBadges();
    }

    async function handleKycSearch() {
        var searchType = document.getElementById('nhcxKycSearchType').value;
        var val = document.getElementById('nhcxKycSearchValue').value.trim();
        if (!val) {
            setKycFeedback('Please enter an ABHA Number, ABHA Address, or Mobile number to search.', 'warning');
            return;
        }
        var btn = document.getElementById('nhcxBtnKycSearch');
        btn.disabled = true;
        setKycFeedback('Searching ABDM registry...', 'info');
        try {
            var res = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/kyc/search', {
                method: 'POST',
                json: { search_type: searchType, value: val }
            });
            var matches = res.results || res.matches || res.data || (res.abha_number ? [res] : []);
            if (!Array.isArray(matches)) matches = matches ? [matches] : [];

            var box = document.getElementById('nhcxKycSearchResults');
            if (!matches.length) {
                box.innerHTML = '<div class="small text-muted">No matching ABHA records found. You can create a new ABHA via the OTP Verify / Enrol tab.</div>';
                box.classList.remove('d-none');
                setKycFeedback('No ABHA profile found for that identifier.', 'warning');
                return;
            }

            var html = '<div class="list-group list-group-flush border rounded">';
            for (var i = 0; i < matches.length; i++) {
                var m = matches[i] || {};
                var mAbha = m.abha_number || m.healthIdNumber || m.abha_address || val;
                var mName = m.name || m.beneficiary_name || 'ABHA Profile';
                html += '<div class="list-group-item py-2 px-3 d-flex justify-content-between align-items-center gap-2">'
                    + '<div class="small"><strong>' + esc(mName) + '</strong> <span class="text-muted">(' + esc(mAbha) + ')</span></div>'
                    + '<button type="button" class="btn btn-xs btn-sm btn-outline-primary nhcx-use-abha-btn" data-abha="' + esc(mAbha) + '">Verify via OTP</button>'
                    + '</div>';
            }
            html += '</div>';
            box.innerHTML = html;
            box.classList.remove('d-none');
            setKycFeedback('Found ' + matches.length + ' ABHA record(s). Select one to verify via OTP.', 'success');
        } catch (err) {
            setKycFeedback(err.message || 'ABHA search failed.', 'danger');
        } finally {
            btn.disabled = false;
        }
    }

    async function handleGenerateOtp() {
        var authMode = document.getElementById('nhcxKycAuthMode').value;
        var authAction = document.getElementById('nhcxKycAuthAction').value;
        var identifier = document.getElementById('nhcxKycIdentifier').value.trim();

        if (!identifier) {
            setKycFeedback('Please enter the ABHA, Aadhaar, or Mobile identifier first.', 'warning');
            return;
        }
        var btn = document.getElementById('nhcxBtnGenerateOtp');
        btn.disabled = true;
        setKycFeedback('Sending OTP via ABDM M1...', 'info');
        try {
            var res = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/kyc/otp/generate', {
                method: 'POST',
                json: {
                    auth_mode: authMode,
                    auth_action: authAction,
                    identifier: identifier
                }
            });
            state.kycTxnId = res.txn_id || res.txnId || (res.data && (res.data.txn_id || res.data.txnId)) || '';
            document.getElementById('nhcxKycOtpVerifyBox').classList.remove('d-none');
            document.getElementById('nhcxKycOtpInput').value = '';
            document.getElementById('nhcxKycOtpInput').focus();
            setKycFeedback(res.message || 'OTP sent successfully. Enter the OTP below to verify and auto-fill patient details.', 'success');
        } catch (err) {
            setKycFeedback(err.message || 'Failed to generate OTP.', 'danger');
        } finally {
            btn.disabled = false;
        }
    }

    async function handleVerifyOtp() {
        var authMode = document.getElementById('nhcxKycAuthMode').value;
        var authAction = document.getElementById('nhcxKycAuthAction').value;
        var otp = document.getElementById('nhcxKycOtpInput').value.trim();
        var mobile = document.getElementById('nhcxKycOtpMobile').value.trim();

        if (!state.kycTxnId) {
            setKycFeedback('Missing OTP transaction ID. Please click Send OTP first.', 'warning');
            return;
        }
        if (!otp) {
            setKycFeedback('Please enter the OTP received by the patient.', 'warning');
            return;
        }

        var payload = {
            auth_mode: authMode,
            auth_action: authAction,
            txn_id: state.kycTxnId,
            otp: otp
        };
        if (mobile) {
            payload.mobile = mobile;
        }

        var btn = document.getElementById('nhcxBtnVerifyOtp');
        btn.disabled = true;
        setKycFeedback('Verifying OTP with ABDM M1...', 'info');
        try {
            var res = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/kyc/otp/verify', {
                method: 'POST',
                json: payload
            });
            autoFillFromKycResponse(res);
            setKycFeedback('ABDM M1 KYC Verified! Patient details have been auto-filled.', 'success');
            showToast('ABDM M1 KYC verified successfully.', 'success');
        } catch (err) {
            setKycFeedback(err.message || 'OTP verification failed.', 'danger');
        } finally {
            btn.disabled = false;
        }
    }

    async function handleDirectKyc() {
        var authMode = document.getElementById('nhcxKycDirectMode').value;
        var fileInput = document.getElementById('nhcxKycConsentFile');
        var file = fileInput && fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
        var stage = state.mode || 'preauth';

        var btn = document.getElementById('nhcxBtnKycDirect');
        btn.disabled = true;
        setKycFeedback('Submitting direct KYC verification...', 'info');
        try {
            var reqOpts = { method: 'POST' };
            if (file) {
                var fd = new FormData();
                fd.append('auth_mode', authMode);
                fd.append('stage', stage);
                fd.append('consent_file', file);
                reqOpts.formData = fd;
            } else {
                reqOpts.json = {
                    auth_mode: authMode,
                    stage: stage
                };
            }

            var res = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/kyc/direct', reqOpts);
            autoFillFromKycResponse(res);
            if (fileInput) fileInput.value = '';
            setKycFeedback(res.message || 'Direct KYC verified successfully!', 'success');
            showToast('Direct KYC completed.', 'success');
        } catch (err) {
            setKycFeedback(err.message || 'Direct KYC verification failed.', 'danger');
        } finally {
            btn.disabled = false;
        }
    }

    async function handleUploadDocument() {
        var fileInput = document.getElementById('nhcxDocFile');
        var file = fileInput && fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
        var docCode = document.getElementById('nhcxDocCode').value;
        var docTitle = document.getElementById('nhcxDocTitle').value.trim();

        if (!file) {
            setDocFeedback('Please choose a PDF or image file to upload.', 'warning');
            return;
        }
        var maxBytes = (state.fileRules && Number(state.fileRules.max_bytes)) ? Number(state.fileRules.max_bytes) : 2097152;
        if (file.size > maxBytes) {
            setDocFeedback('File exceeds the NHCX ' + (maxBytes / 1048576).toFixed(1) + ' MB limit (PAYR-1008). Selected: ' + (file.size / 1048576).toFixed(2) + ' MB.', 'danger');
            return;
        }
        var allowedMimes = (state.fileRules && Array.isArray(state.fileRules.allowed_mimes))
            ? state.fileRules.allowed_mimes
            : ['application/pdf', 'image/jpeg', 'image/png', 'image/tiff', 'application/dicom'];
        var ext = String(file.name || '').split('.').pop().toLowerCase();
        var allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'tif', 'tiff', 'dcm'];
        if (file.type && allowedMimes.indexOf(file.type.toLowerCase()) === -1 && allowedExts.indexOf(ext) === -1) {
            setDocFeedback('Unsupported file type (' + file.type + '). Allowed: PDF, JPEG, PNG, TIFF, DICOM.', 'danger');
            return;
        }
        if (!docTitle) {
            docTitle = file.name;
        }

        var fd = new FormData();
        fd.append('file', file);
        fd.append('doc_code', docCode);
        fd.append('doc_title', docTitle);
        fd.append('stage', state.mode || 'preauth');

        var btn = document.getElementById('nhcxBtnUploadDoc');
        btn.disabled = true;
        setDocFeedback('Uploading document...', 'info');
        try {
            var res = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/documents/upload', {
                method: 'POST',
                formData: fd
            });
            var uploaded = res.document || res.data || {
                doc_code: docCode,
                doc_title: docTitle,
                stage: state.mode,
                uploaded_at: 'Just now'
            };
            state.documents.push(uploaded);
            renderDocumentsTable();
            refreshNhcxReadinessBar();
            fileInput.value = '';
            document.getElementById('nhcxDocTitle').value = '';
            setDocFeedback(res.message || 'Document uploaded successfully.', 'success');
        } catch (err) {
            setDocFeedback(err.message || 'Document upload failed.', 'danger');
        } finally {
            btn.disabled = false;
        }
    }

    function applyPreauthLockState() {
        var lockBar = document.getElementById('nhcxPreauthLockBar');
        var toggleBtn = document.getElementById('nhcxBtnTogglePreauthLock');
        var isClaim = (state.mode === 'claim');
        var snapClaimSt = String((state.snapshot && (state.snapshot.status || (state.snapshot.claim && state.snapshot.claim.status))) || '').toLowerCase();
        var isFinalApproved = isClaim && /approved|settled|paid|cleared/.test(snapClaimSt);
        if (isFinalApproved) {
            state.preauthLocked = true;
        }
        if (lockBar) {
            lockBar.classList.toggle('d-none', !isClaim);
        }
        var shouldLock = isClaim && Boolean(state.preauthLocked);
        if (toggleBtn) {
            toggleBtn.classList.toggle('d-none', isFinalApproved);
            toggleBtn.innerHTML = shouldLock
                ? '<i class="bi bi-unlock me-1"></i>Unlock Pre-Auth Fields'
                : '<i class="bi bi-lock me-1"></i>Re-Lock Pre-Auth Fields';
        }

        // Lock only non-empty pre-auth fields so blank required fields can still be filled
        var textIds = [
            'nhcxBeneficiaryName', 'nhcxPatientDob', 'nhcxAbhaNumber', 'nhcxPatientMobile', 'nhcxPatientAddress',
            'nhcxAdmissionDate', 'nhcxDoctorName', 'nhcxDoctorHprId', 'nhcxDoctorRegNo', 'nhcxDoctorQual'
        ];
        textIds.forEach(function (id) {
            var el = document.getElementById(id);
            if (!el) return;
            var hasVal = String(el.value || '').trim() !== '';
            var lockThis = shouldLock && hasVal;
            el.readOnly = lockThis;
            el.style.backgroundColor = lockThis ? '#f8fafc' : '';
            el.style.color = lockThis ? '#475569' : '';
        });

        var selectIds = ['nhcxPatientGender', 'nhcxAdmissionType', 'nhcxRoomType', 'nhcxPrimaryDocSelect'];
        selectIds.forEach(function (id) {
            var el = document.getElementById(id);
            if (!el) return;
            var hasVal = String(el.value || '').trim() !== '';
            el.disabled = shouldLock && hasVal;
        });

        var flagIds = ['nhcxFlagAccident', 'nhcxFlagSubstance', 'nhcxFlagMlc', 'nhcxFlagMaternity'];
        flagIds.forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.disabled = shouldLock;
        });

        renderProceduresTable();
        renderComplaintsTable();
        renderDocumentsTable();
    }

    function renderFhirRecordsPicker() {
        var listEl = document.getElementById('nhcxFhirPickerList');
        if (!listEl) return;

        var records = Array.isArray(state.availableFhirRecords) && state.availableFhirRecords.length
            ? state.availableFhirRecords
            : [
                { key: 'discharge_summary', label: 'FHIR R4 Discharge Summary (Complete)', doc_code: 'MAND0006', detail: 'Complete HMIS FHIR R4 Discharge Summary', available: true, default_checked: false },
                { key: 'discharge_summary_pdf', label: 'Official Discharge Summary (Print PDF)', doc_code: 'MAND0006', detail: 'Official HMIS Printed Discharge Summary PDF', available: true, default_checked: false },
                { key: 'ipd_final_bill', label: 'Official IPD Final Bill (Print PDF)', doc_code: 'MAND0005', detail: 'Official HMIS IPD Bill Print Template PDF', available: true, default_checked: false },
                { key: 'ipd_final_bill_fhir', label: 'FHIR R4 IPD Final Bill / Invoice (JSON)', doc_code: 'MAND0005', detail: 'Complete HMIS FHIR R4 Invoice JSON', available: true, default_checked: false },
                { key: 'lab_reports', label: 'Lab / Pathology Reports Summary', doc_code: 'MAND0015', detail: 'HMIS Lab Investigations', available: true, default_checked: false },
                { key: 'opd_consult', label: 'OPD Clinical Consultation Summary', doc_code: 'MAND0003', detail: 'HMIS OPD Clinical Note', available: true, default_checked: false }
            ];

        var docList = Array.isArray(state.documents) ? state.documents : [];
        var hasMatchingDoc = function (predicate) {
            for (var di = 0; di < docList.length; di++) {
                var d = docList[di] || {};
                var blob = String((d.doc_code || '') + ' ' + (d.document_type || '') + ' ' + (d.doc_title || '') + ' ' + (d.file_name || '') + ' ' + (d.mime_type || '')).toLowerCase();
                if (predicate(blob)) return true;
            }
            return false;
        };

        listEl.innerHTML = records.map(function (r) {
            var k = String(r.key || '');
            var isAttached = (k === 'discharge_summary' && hasMatchingDoc(function (b) { return /discharge|mand0006/.test(b) && /fhir|\.json/.test(b); }))
                || (k === 'discharge_summary_pdf' && hasMatchingDoc(function (b) { return /discharge|mand0006/.test(b) && /\.pdf/.test(b); }))
                || (k === 'ipd_final_bill' && hasMatchingDoc(function (b) { return /final.?bill|invoice|mand0005/.test(b) && /\.pdf/.test(b); }))
                || (k === 'ipd_final_bill_fhir' && hasMatchingDoc(function (b) { return /final.?bill|invoice|mand0005/.test(b) && /fhir|\.json/.test(b); }))
                || (k === 'lab_reports' && hasMatchingDoc(function (b) { return /lab|path|mand0015/.test(b); }))
                || (k === 'opd_consult' && hasMatchingDoc(function (b) { return /opd|consult|mand0003/.test(b); }));
            var avail = r.available !== false;
            var canCheck = avail && !isAttached;
            return '<div class="col-md-6">' +
                '<label class="d-flex align-items-start gap-2 p-2 rounded border bg-white h-100 ' + (canCheck ? '' : 'opacity-75') + '" style="cursor:' + (canCheck ? 'pointer' : 'not-allowed') + ';"' + (isAttached ? ' title="Already attached — remove existing document below to re-attach"' : '') + '>' +
                    '<input class="form-check-input mt-1 nhcx-fhir-rec-chk" type="checkbox" value="' + esc(k) + '"' + (canCheck ? '' : ' disabled') + '>' +
                    '<div class="flex-grow-1 small">' +
                        '<div class="d-flex flex-wrap align-items-center gap-1">' +
                            '<span class="fw-semibold text-dark">' + esc(r.label || k) + '</span>' +
                            (r.doc_code ? '<span class="badge bg-light text-dark border" style="font-size:10px;">' + esc(r.doc_code) + '</span>' : '') +
                            (isAttached ? '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle" style="font-size:10px;"><i class="bi bi-check2 me-1"></i>Attached</span>' : '') +
                        '</div>' +
                        (r.detail ? '<div class="text-muted" style="font-size:11.5px;">' + esc(r.detail) + '</div>' : '') +
                    '</div>' +
                '</label>' +
            '</div>';
        }).join('');
    }

    async function handleViewDocument(docId, idx, btnEl) {
        var d = (Array.isArray(state.documents) && state.documents[idx]) ? state.documents[idx] : {};
        var title = d.doc_title || d.title || d.file_name || d.filename || ('Document #' + (docId || (idx + 1)));
        var isFhir = /fhir|\.json$/i.test(String(title + ' ' + (d.doc_code || '') + ' ' + (d.mime_type || '') + ' ' + (d.file_name || '')));
        var directUrl = d.url || d.download_url || d.file_url || '';

        var box = document.getElementById('nhcxDocPreviewBox');
        var titleEl = document.getElementById('nhcxDocPreviewTitle');
        var bodyEl = document.getElementById('nhcxDocPreviewBody');
        var copyBtn = document.getElementById('nhcxDocPreviewCopy');

        if (!isFhir) {
            var targetUrl = directUrl || (docId ? (CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/documents/' + encodeURIComponent(docId) + '/view') : '');
            if (targetUrl) {
                window.open(targetUrl, '_blank', 'noopener');
                return;
            }
        }

        if (!box || !bodyEl) return;
        box.classList.remove('d-none');
        if (titleEl) titleEl.innerHTML = '<i class="bi bi-eye me-1 text-primary"></i>' + esc(title);
        if (copyBtn) copyBtn.classList.add('d-none');
        bodyEl.innerHTML = '<div class="small text-muted py-2"><span class="spinner-border spinner-border-sm me-1"></span>Loading document data...</div>';

        var origBtn = btnEl ? btnEl.innerHTML : '';
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        }

        try {
            var inlineJson = d.fhir_json || d.bundle_json || d.content_json || null;
            var jsonText = '';
            if (inlineJson) {
                jsonText = typeof inlineJson === 'string' ? JSON.stringify(JSON.parse(inlineJson), null, 2) : JSON.stringify(inlineJson, null, 2);
            } else if (docId) {
                var viewUrl = CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/documents/' + encodeURIComponent(docId) + '/view';
                var resp = await fetch(viewUrl, { credentials: 'same-origin' });
                if (resp.ok) {
                    var ct = (resp.headers.get('Content-Type') || '').toLowerCase();
                    if (ct.indexOf('json') !== -1 || isFhir) {
                        var rawTxt = await resp.text();
                        try { jsonText = JSON.stringify(JSON.parse(rawTxt), null, 2); } catch (_e) { jsonText = rawTxt; }
                    } else {
                        box.classList.add('d-none');
                        window.open(viewUrl, '_blank', 'noopener');
                        return;
                    }
                } else {
                    // Fallback: try fetching case FHIR bundles if FHIR doc download endpoint is not yet live
                    if (isFhir) {
                        try {
                            var fbRes = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/fhir-bundles', { method: 'GET' });
                            var bundles = Array.isArray(fbRes.bundles) ? fbRes.bundles : (Array.isArray(fbRes.data) ? fbRes.data : []);
                            if (bundles.length) {
                                jsonText = JSON.stringify(bundles[0].bundle_json || bundles[0], null, 2);
                            }
                        } catch (_fe) {}
                    }
                    if (!jsonText) {
                        throw new Error('Document preview endpoint returned HTTP ' + resp.status + '.');
                    }
                }
            }

            bodyEl.innerHTML = '<pre style="max-height:320px;overflow:auto;background:#0f172a;color:#e2e8f0;font-size:11.5px;border-radius:6px;padding:10px;margin:0;" id="nhcxDocPreviewPre">' + esc(jsonText) + '</pre>';
            if (copyBtn) {
                copyBtn.classList.remove('d-none');
                copyBtn.onclick = function () {
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(jsonText);
                        copyBtn.innerHTML = '<i class="bi bi-check2 text-success me-1"></i>Copied';
                        setTimeout(function () { copyBtn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copy JSON'; }, 1200);
                    }
                };
            }
        } catch (err) {
            bodyEl.innerHTML = '<div class="alert alert-warning py-2 px-3 small mb-0">' + esc((err && err.message) ? err.message : 'Unable to preview document.') + '</div>';
        } finally {
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.innerHTML = origBtn;
            }
        }
    }

    async function handleDeleteDocument(docId, idx, btnEl) {
        if (!state.caseId || !docId) return;
        if (!window.confirm('Remove this document from the NHCX case?')) return;
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        }
        try {
            var res = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/documents/' + encodeURIComponent(docId) + '/delete', {
                method: 'POST',
                json: {}
            });
            if (Array.isArray(res.documents)) {
                state.documents = res.documents;
            } else if (idx >= 0 && idx < state.documents.length) {
                state.documents.splice(idx, 1);
            }
            renderDocumentsTable();
            renderFhirRecordsPicker();
            refreshNhcxReadinessBar();
            setDocFeedback(res.message || 'Document removed from case.', 'success');
        } catch (err) {
            setDocFeedback((err && err.message) ? err.message : 'Unable to remove document.', 'danger');
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.innerHTML = '<i class="bi bi-trash"></i>';
            }
        }
    }

    function toggleFhirRecordsPicker() {
        var panel = document.getElementById('nhcxFhirPickerPanel');
        if (!panel) return;
        renderFhirRecordsPicker();
        panel.classList.toggle('d-none');
    }

    async function handleShareFhirRecords() {
        var btn = document.getElementById('nhcxBtnConfirmShareFhir') || document.getElementById('nhcxBtnShareFhir');
        var checked = [];
        document.querySelectorAll('.nhcx-fhir-rec-chk:checked').forEach(function (chk) {
            if (chk.value) checked.push(chk.value);
        });
        if (!checked.length) {
            setDocFeedback('Please select at least one HMIS record to share.', 'warning');
            return;
        }
        if (btn) btn.disabled = true;
        setDocFeedback('Packaging and sharing selected HMIS records (' + checked.length + ')...', 'info');
        try {
            var res = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/share-fhir-record', {
                method: 'POST',
                json: { stage: state.mode || 'claim', record_types: checked, include_bill: checked.indexOf('ipd_final_bill') !== -1 }
            });
            if (Array.isArray(res.documents)) {
                state.documents = res.documents;
                renderDocumentsTable();
            } else if (res.document) {
                state.documents.push(res.document);
                renderDocumentsTable();
            } else {
                // Re-fetch case snapshot so newly linked FHIR R4 documents appear immediately in the table
                try {
                    var snapRes = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/snapshot');
                    var snap = snapRes.snapshot || snapRes.data || snapRes;
                    if (snap && Array.isArray(snap.documents)) {
                        state.documents = snap.documents;
                        renderDocumentsTable();
                    }
                } catch (_e) {}
            }
            var msg = res.message || 'HMIS FHIR R4 & billing records shared successfully.';
            setDocFeedback(msg, 'success');
            showToast('Selected HMIS records shared with NHCX.', 'success');
            renderFhirRecordsPicker();
            refreshNhcxReadinessBar();
        } catch (err) {
            setDocFeedback(err.message || 'Failed to share HMIS FHIR R4 records.', 'danger');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function buildSavePayload(action) {
        var payload = {
            mode: state.mode,
            action: action,
            scheme_code: state.schemeCode || '',
            hmis_patient_uhid: state.hmisPatientUhid || '',
            beneficiary_name: document.getElementById('nhcxBeneficiaryName').value.trim(),
            patient_gender: document.getElementById('nhcxPatientGender').value,
            patient_dob: document.getElementById('nhcxPatientDob').value,
            abha_number: document.getElementById('nhcxAbhaNumber').value.trim(),
            patient_mobile: document.getElementById('nhcxPatientMobile').value.trim(),
            patient_address: document.getElementById('nhcxPatientAddress').value.trim(),
            admission_type: document.getElementById('nhcxAdmissionType').value,
            room_type: document.getElementById('nhcxRoomType') ? document.getElementById('nhcxRoomType').value : '',
            admission_date: document.getElementById('nhcxAdmissionDate').value,
            expected_time: document.getElementById('nhcxExpectedTime').value.trim(),
            doctor_name: document.getElementById('nhcxDoctorName').value.trim(),
            doctor_hpr_id: document.getElementById('nhcxDoctorHprId').value.trim(),
            doctor_reg_no: document.getElementById('nhcxDoctorRegNo').value.trim(),
            doctor_qual: document.getElementById('nhcxDoctorQual').value.trim(),
            care_team: buildCareTeamPayload(),
            complaints: (function () { return getEffectiveComplaints(); })(),
            complaint: formatComplaintsSummary(getEffectiveComplaints()),
            complaint_dur: (function () { var list = getEffectiveComplaints(); return list.length ? (list[0].duration || '') : ''; })(),
            complaint_onset: (function () { var list = getEffectiveComplaints(); return list.length ? (list[0].onset || '') : ''; })(),
            flag_accident: document.getElementById('nhcxFlagAccident').checked,
            flag_substance: document.getElementById('nhcxFlagSubstance').checked,
            flag_mlc: document.getElementById('nhcxFlagMlc').checked,
            flag_maternity: document.getElementById('nhcxFlagMaternity').checked,
            procedures: state.procedures.map(function (p) {
                return {
                    ichi_code: String(p.ichi_code || '').trim(),
                    procedure: String(p.procedure || '').trim(),
                    speciality: String(p.speciality || '').trim(),
                    days: parseInt(p.days, 10) || 1,
                    amount: parseFloat(p.amount) || 0,
                    factor: (p.factor !== undefined && p.factor !== null) ? Number(p.factor) : 1.0
                };
            }),
            questionnaire: collectQuestionnaire(),
            provisional_diagnosis: (document.getElementById('nhcxQProvDiag') ? document.getElementById('nhcxQProvDiag').value.trim() : ''),
            diagnosis_type: (document.getElementById('nhcxDiagType') ? document.getElementById('nhcxDiagType').value : 'provisional'),
            diagnosis_type_code: (document.getElementById('nhcxDiagType') && document.getElementById('nhcxDiagType').value === 'final') ? '89100005' : '148006',
            preauth_ref: String((state.snapshot && (state.snapshot.payer_ref || state.snapshot.preauth_ref || (state.snapshot.claim && state.snapshot.claim.preauth_ref))) || '').trim(),
            icd10_code: (function () {
                var v = document.getElementById('nhcxQProvDiag') ? document.getElementById('nhcxQProvDiag').value.trim() : '';
                var m = v.match(/\[([A-Z][0-9A-Z\.]{1,8})\]/i);
                return m ? m[1].toUpperCase() : '';
            })(),
            patient_declaration_signed: document.getElementById('nhcxPatientDeclaration').checked,
            doctor_declaration_signed: document.getElementById('nhcxDoctorDeclaration').checked
        };

        // STRICT GUARDRAIL: ONLY include discharge & final bill fields when mode === 'claim'
        if (state.mode === 'claim') {
            var ipdAdmVal = document.getElementById('nhcxIpdAdmissionNumber') ? document.getElementById('nhcxIpdAdmissionNumber').value.trim() : '';
            if (ipdAdmVal || state.ipdNo) {
                payload.ipd_admission_number = ipdAdmVal || state.ipdNo;
            }
            payload.discharge_date = document.getElementById('nhcxDischargeDate').value;
            payload.discharge_stage = document.getElementById('nhcxTreatmentStageAtDischarge').value;
            payload.treatment_stage_at_discharge = payload.discharge_stage;
            var dTime = document.getElementById('nhcxDischargeTime').value.trim();
            var dMode = document.getElementById('nhcxDischargeType').value.trim();
            var deathDt = document.getElementById('nhcxDeathDate') ? document.getElementById('nhcxDeathDate').value : '';
            var billNo = document.getElementById('nhcxBillNumber') ? document.getElementById('nhcxBillNumber').value.trim() : '';
            var billAmt = document.getElementById('nhcxBillAmount') ? parseFloat(document.getElementById('nhcxBillAmount').value || '0') : 0;
            if (dTime) payload.discharge_time = dTime;
            if (dMode) {
                payload.discharge_mode = dMode;
                payload.discharge_type = dMode;
            }
            if (deathDt) payload.death_date = deathDt;
            payload.bill_number = billNo;
            payload.bill_amount = isNaN(billAmt) ? 0 : billAmt;
        }

        // Include query reply fields when answering a payer query
        if (state.mode === 'query_reply') {
            var qAns = document.getElementById('nhcxQueryAnswerText') ? document.getElementById('nhcxQueryAnswerText').value.trim() : '';
            payload.answer_text = qAns;
            payload.query_reply = qAns;
            payload.remarks = qAns;
            if (payload.questionnaire && typeof payload.questionnaire === 'object') {
                payload.questionnaire._query_reply_draft = qAns;
            }
            if (state.openQuery) {
                if (state.openQuery.id) payload.open_query_id = state.openQuery.id;
                if (state.openQuery.query_id) payload.query_id = state.openQuery.query_id;
                if (state.openQuery.correlation_id) payload.correlation_id = state.openQuery.correlation_id;
            }
        }

        return payload;
    }

    function toggleDeathDateVisibility() {
        var modeEl = document.getElementById('nhcxDischargeType');
        var wrapEl = document.getElementById('nhcxDeathDateWrap');
        if (!modeEl || !wrapEl) return;
        var v = String(modeEl.value || '').toLowerCase();
        wrapEl.classList.toggle('d-none', v !== 'death' && v !== 'expired');
    }

    var NHCX_FIELD_TARGETS = {
        beneficiary_name: { step: 1, elId: 'nhcxBeneficiaryName' },
        patient_gender: { step: 1, elId: 'nhcxPatientGender' },
        patient_dob: { step: 1, elId: 'nhcxPatientDob' },
        patient_mobile: { step: 1, elId: 'nhcxPatientMobile' },
        abha_number: { step: 1, elId: 'nhcxAbhaNumber' },
        ipd_admission_number: { step: 1, elId: 'nhcxIpdAdmissionNumber' },
        admission_date: { step: 1, elId: 'nhcxAdmissionDate' },
        admission_type: { step: 1, elId: 'nhcxAdmissionType' },
        discharge_date: { step: 1, elId: 'nhcxDischargeDate' },
        discharge_mode: { step: 1, elId: 'nhcxDischargeType' },
        discharge_stage: { step: 1, elId: 'nhcxTreatmentStageAtDischarge' },
        death_date: { step: 1, elId: 'nhcxDeathDate' },
        bill_number: { step: 1, elId: 'nhcxBillNumber' },
        bill_amount: { step: 1, elId: 'nhcxBillAmount' },
        doctor_name: { step: 1, elId: 'nhcxDoctorName' },
        doctor_hpr_id: { step: 1, elId: 'nhcxDoctorHprId' },
        doctor_reg_no: { step: 1, elId: 'nhcxDoctorRegNo' },
        doctor_qual: { step: 1, elId: 'nhcxDoctorQual' },
        complaints: { step: 1, elId: 'nhcxComplaintSearchInput' },
        icd10_code: { step: 2, elId: 'nhcxQProvDiag' },
        procedures: { step: 2, elId: 'nhcxPkgComboInput' },
        documents: { step: 2, elId: 'nhcxDocFile' }
    };

    function focusNhcxField(key) {
        var meta = NHCX_FIELD_TARGETS[key] || { step: 1, elId: '' };
        if (meta.step) goToStep(meta.step);
        setTimeout(function () {
            var el = meta.elId ? document.getElementById(meta.elId) : null;
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                el.focus();
                el.classList.add('is-invalid');
                setTimeout(function () { el.classList.remove('is-invalid'); }, 3000);
            }
        }, 80);
    }

    function hasDocMatching(codePattern, titlePattern) {
        return (state.documents || []).some(function (d) {
            var blob = String((d.doc_code || d.code || '') + ' ' + (d.doc_title || d.title || '') + ' ' + (d.document_type || '') + ' ' + (d.file_name || '')).toUpperCase();
            if (codePattern && blob.indexOf(codePattern.toUpperCase()) !== -1) return true;
            if (titlePattern && titlePattern.test(blob)) return true;
            return false;
        });
    }

    function evaluateNhcxReadiness() {
        var missing = [];
        if (['preauth', 'enhancement', 'claim'].indexOf(state.mode) === -1) return missing;

        var add = function (key, label, reason) {
            missing.push({ key: key, label: label, reason: reason });
        };

        var benName = (document.getElementById('nhcxBeneficiaryName').value || '').trim();
        var gender = (document.getElementById('nhcxPatientGender').value || '').trim();
        var dob = (document.getElementById('nhcxPatientDob').value || '').trim();
        var mobileDigits = (document.getElementById('nhcxPatientMobile').value || '').replace(/\D+/g, '');
        var abhaDigits = (document.getElementById('nhcxAbhaNumber').value || '').replace(/\D+/g, '');

        if (!benName) add('beneficiary_name', 'Beneficiary Name', 'Required');
        if (!gender) add('patient_gender', 'Patient Gender', 'Select Male, Female, or Other');
        if (!/^\d{4}-\d{2}-\d{2}$/.test(dob)) add('patient_dob', 'Date of Birth', 'YYYY-MM-DD required');
        if (mobileDigits.length < 10) add('patient_mobile', 'Mobile (10 digits)', '10-digit mobile required');
        if (state.schemeCode === 'PMJAY' && abhaDigits.length !== 14) {
            add('abha_number', 'ABHA (14 digits)', 'Mandatory for PMJAY');
        }

        var admDate = (document.getElementById('nhcxAdmissionDate').value || '').trim();
        var admType = (document.getElementById('nhcxAdmissionType').value || '').trim();
        var nowLAdm = new Date();
        var todayLAdm = nowLAdm.getFullYear() + '-' + String(nowLAdm.getMonth() + 1).padStart(2, '0') + '-' + String(nowLAdm.getDate()).padStart(2, '0');
        var hasExistingPre = Boolean(state.snapshot && (state.snapshot.payer_ref || state.snapshot.preauth_ref || (state.snapshot.claim && state.snapshot.claim.preauth_ref)));
        if (!/^\d{4}-\d{2}-\d{2}$/.test(admDate)) {
            add('admission_date', 'Admission Date', 'Required');
        } else if (state.mode === 'preauth' && !hasExistingPre && admDate < todayLAdm) {
            add('admission_date', 'Admission Date', 'Cannot be before today (no back-dated Pre-Auth)');
        }
        if (!admType) add('admission_type', 'Admission Type', 'Required');

        // Care Team (PAYR-1083)
        if (!(document.getElementById('nhcxDoctorName').value || '').trim()) add('doctor_name', 'Doctor Name', 'PAYR-1083');
        if (!(document.getElementById('nhcxDoctorHprId').value || '').trim()) add('doctor_hpr_id', 'Doctor HPR ID', 'PAYR-1083');
        if (!(document.getElementById('nhcxDoctorRegNo').value || '').trim()) add('doctor_reg_no', 'Doctor Reg. No.', 'PAYR-1083');
        if (!(document.getElementById('nhcxDoctorQual').value || '').trim()) add('doctor_qual', 'Doctor Qualification', 'PAYR-1083');

        // Complaints
        var effComplaints = getEffectiveComplaints();
        if (!effComplaints.length) add('complaints', 'Chief Complaint', 'At least 1 structured complaint required');

        // Provisional / ICD-10 Diagnosis
        var provDiag = document.getElementById('nhcxQProvDiag') ? document.getElementById('nhcxQProvDiag').value.trim() : '';
        if (!provDiag) add('icd10_code', 'Provisional / ICD-10 Diagnosis', 'Enter diagnosis in Step 2 → Admission Details');

        // Procedures
        var validProcs = (state.procedures || []).filter(function (p) {
            return String(p.procedure || '').trim() !== '' && (parseFloat(p.amount) || 0) > 0;
        });
        if (!validProcs.length) add('procedures', 'Procedure / Package (> ₹0)', 'At least 1 procedure required');

        // Stage 2 Pre-Auth clinical doc (MAND0003)
        if (state.mode === 'preauth') {
            if (!hasDocMatching('MAND0003', /PRESCRIPTION|OPD|CLINICAL|CONSULT|NOTE/)) {
                add('documents', 'Clinical / Prescription Doc (MAND0003)', 'Attach at least 1 clinical/OPD doc');
            }
        }

        // Stage 3 Final Claim checks
        if (state.mode === 'claim') {
            var disDate = (document.getElementById('nhcxDischargeDate').value || '').trim();
            var disMode = (document.getElementById('nhcxDischargeType').value || '').trim().toLowerCase();
            var disStage = (document.getElementById('nhcxTreatmentStageAtDischarge').value || '').trim();
            var nowLocal = new Date();
            var todayIso = nowLocal.getFullYear() + '-' + String(nowLocal.getMonth() + 1).padStart(2, '0') + '-' + String(nowLocal.getDate()).padStart(2, '0');

            if (!/^\d{4}-\d{2}-\d{2}$/.test(disDate)) {
                add('discharge_date', 'Discharge Date', 'Required');
            } else if (admDate && disDate < admDate) {
                add('discharge_date', 'Discharge Date', 'Must be >= Admission Date');
            } else if (disDate > todayIso) {
                add('discharge_date', 'Discharge Date', 'Cannot be in future');
            }
            if (!disMode) add('discharge_mode', 'Discharge Mode', 'Select Normal / LAMA / DAMA / Death');
            if ((disMode === 'death' || disMode === 'expired') && !(document.getElementById('nhcxDeathDate').value || '').trim()) {
                add('death_date', 'Date & Time of Death', 'Required when Discharge Mode is Death');
            }
            if (!disStage) add('discharge_stage', 'Discharge Stage', 'Required');

            var billNo = (document.getElementById('nhcxBillNumber').value || '').trim();
            var billAmt = parseFloat(document.getElementById('nhcxBillAmount').value || '0') || 0;
            if (!billNo) add('bill_number', 'Final Bill Number', 'Required');
            if (billAmt <= 0) add('bill_amount', 'Final Bill Amount (> ₹0)', 'Required');

            if (!hasDocMatching('MAND0006', /DISCHARGE/)) {
                add('documents', 'Discharge Summary (MAND0006)', 'Upload PDF or share FHIR R4 Discharge Summary');
            }
            if (!hasDocMatching('MAND0005', /BILL|INVOICE/)) {
                add('documents', 'IPD Final Bill (MAND0005)', 'Upload PDF or share FHIR R4 Final Bill');
            }
        }

        // Dynamic Bridge validation required_documents (if returned)
        // Guardrail: NEVER require claim-only docs (Discharge Summary MAND0006 / IPD Final Bill MAND0005) during Pre-Auth or Enhancement!
        if (state.validation && Array.isArray(state.validation.required_documents)) {
            state.validation.required_documents.forEach(function (rd) {
                if (!rd || rd.uploaded !== false || !rd.doc_code) return;
                var rdCode = String(rd.doc_code || '').toUpperCase().trim();
                var rdLabel = String(rd.label || '');
                var rdStage = String(rd.stage || '').toLowerCase().trim();
                if (state.mode !== 'claim') {
                    if (rdCode === 'MAND0006' || rdCode === 'MAND0005' || rdStage === 'claim' || /discharge|final\s*bill/i.test(rdLabel)) {
                        return;
                    }
                }
                if (!hasDocMatching(rd.doc_code, null)) {
                    var already = missing.some(function (m) { return m.label.indexOf(rd.doc_code) !== -1; });
                    if (!already) {
                        add('documents', (rd.label || 'Document') + ' (' + rd.doc_code + ')', 'Required by payer');
                    }
                }
            });
        }

        return missing;
    }

    function renderReadinessChecklist(items, isServerError) {
        var bar = document.getElementById('nhcxReadinessBar');
        var titleEl = document.getElementById('nhcxReadinessTitle');
        var badgeEl = document.getElementById('nhcxReadinessBadge');
        var chipsEl = document.getElementById('nhcxReadinessChips');
        if (!bar || !titleEl || !badgeEl || !chipsEl) return;

        if (['preauth', 'enhancement', 'claim'].indexOf(state.mode) === -1) {
            bar.classList.add('d-none');
            return;
        }
        bar.classList.remove('d-none');

        if (!items || !items.length) {
            bar.className = 'border border-success-subtle bg-success-subtle text-success-emphasis rounded-3 px-3 py-2 mb-3 small';
            titleEl.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>All required NHCX fields complete — Ready to Submit';
            badgeEl.className = 'badge bg-success';
            badgeEl.textContent = 'Ready';
            chipsEl.classList.add('d-none');
            chipsEl.innerHTML = '';
            return;
        }

        bar.className = 'border ' + (isServerError ? 'border-danger-subtle bg-danger-subtle text-danger-emphasis' : 'border-warning-subtle bg-warning-subtle text-warning-emphasis') + ' rounded-3 px-3 py-2 mb-3 small';
        titleEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i>NHCX Readiness Checklist: ' + items.length + ' required item' + (items.length === 1 ? '' : 's') + ' pending (click to jump)';
        badgeEl.className = 'badge ' + (isServerError ? 'bg-danger' : 'bg-warning text-dark');
        badgeEl.textContent = items.length + ' Missing';
        chipsEl.innerHTML = items.map(function (it) {
            return '<button type="button" class="btn btn-sm py-0 px-2 ' + (isServerError ? 'btn-outline-danger' : 'btn-outline-dark') + ' nhcx-readiness-chip" data-field-key="' + esc(it.key || '') + '" title="' + esc(it.reason || '') + '" style="font-size:11.5px;">'
                + esc(it.label || it.key) + '</button>';
        }).join('');
        chipsEl.classList.remove('d-none');
    }

    function refreshNhcxReadinessBar() {
        var missing = evaluateNhcxReadiness();
        renderReadinessChecklist(missing, false);
    }

    async function handleSyncWizardPatientMaster() {
        var msgEl = document.getElementById('nhcxWizardPatientSyncMsg');
        var btn = document.getElementById('nhcxBtnSyncPatientMaster');
        if (!state.hmisPatientId && !state.hmisPatientUhid) {
            if (msgEl) {
                msgEl.className = 'small text-warning-emphasis';
                msgEl.textContent = 'No linked HMIS patient UHID found on this case.';
            }
            return;
        }
        if (btn) btn.disabled = true;
        try {
            var res = await apiRequest('<?= esc(base_url('nhcx/api/patient/sync-master'), 'js') ?>', {
                method: 'POST',
                json: {
                    patient_id: state.hmisPatientId || 0,
                    hmis_patient_uhid: state.hmisPatientUhid || '',
                    patient_gender: document.getElementById('nhcxPatientGender').value,
                    patient_dob: document.getElementById('nhcxPatientDob').value,
                    patient_mobile: document.getElementById('nhcxPatientMobile').value.trim(),
                    abha_number: document.getElementById('nhcxAbhaNumber').value.trim()
                }
            });
            if (msgEl) {
                msgEl.className = 'small text-success fw-semibold';
                msgEl.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>' + esc(res.message || 'Saved to HMIS Patient Master.');
            }
        } catch (err) {
            if (msgEl) {
                msgEl.className = 'small text-danger';
                msgEl.textContent = err.message || 'Unable to save to HMIS Patient Master.';
            }
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function handleSaveOrSubmit(action) {
        if (state.busy) return;

        if (action === 'submit') {
            if (state.mode === 'preauth' && state.preauthVerified !== true) {
                setModalAlert('Cannot submit Pre-Authorization before completing ABDM M1 KYC verification.', 'danger');
                return;
            }
            if (state.mode === 'enhancement') {
                var snapRef = state.snapshot || {};
                var claimRef = (snapRef && snapRef.claim && typeof snapRef.claim === 'object') ? snapRef.claim : snapRef;
                var preauthRef = (snapRef && snapRef.preauth && typeof snapRef.preauth === 'object') ? snapRef.preauth : {};
                var approvedCap = Number(
                    claimRef.preauth_approved_total ||
                    preauthRef.approved_amount ||
                    snapRef.preauth_approved_total ||
                    snapRef.approved_amount ||
                    0
                );
                var currentProcTotal = (state.procedures || []).reduce(function (acc, p) {
                    return acc + (Number(p && p.amount) || 0);
                }, 0);
                if (approvedCap > 0 && currentProcTotal <= approvedCap + 0.001) {
                    setModalAlert(
                        'Pre-Auth Enhancement requires adding at least one new procedure/line item or increasing the total above the currently approved ₹' +
                        approvedCap.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) +
                        '. To submit a Final Claim for this amount instead, close this dialog and click "Raise Claim →".',
                        'warning'
                    );
                    goToStep(2);
                    return;
                }
            }
            if (state.mode === 'query_reply') {
                var qAnsCheck = document.getElementById('nhcxQueryAnswerText') ? document.getElementById('nhcxQueryAnswerText').value.trim() : '';
                if (!qAnsCheck) {
                    setModalAlert('Please enter your Hospital Query Response / Clarification Remarks in the yellow Payer Query box above before submitting.', 'warning');
                    var qEl = document.getElementById('nhcxQueryAnswerText');
                    if (qEl) { qEl.scrollIntoView({ behavior: 'smooth', block: 'center' }); qEl.focus(); }
                    return;
                }
            }
            var preMissing = evaluateNhcxReadiness();
            if (preMissing.length) {
                renderReadinessChecklist(preMissing, true);
                setModalAlert('Cannot submit yet — please complete the ' + preMissing.length + ' required NHCX item(s) highlighted in the Readiness Checklist above.', 'danger');
                return;
            }
            if (!document.getElementById('nhcxPatientDeclaration').checked || !document.getElementById('nhcxDoctorDeclaration').checked) {
                setModalAlert('Please check both Patient Declaration and Treating Doctor Declaration before submitting.', 'warning');
                return;
            }
        }

        state.busy = true;
        var draftBtn = document.getElementById('nhcxBtnSaveDraft');
        var submitBtn = document.getElementById('nhcxBtnSubmitWizard');
        draftBtn.disabled = true;
        submitBtn.disabled = true;
        setModalAlert(action === 'submit' ? 'Submitting to NHCX Gateway...' : 'Saving draft...', 'info');

        try {
            var payload = buildSavePayload(action);
            var res = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/wizard/save', {
                method: 'POST',
                json: payload
            });

            if (action === 'submit') {
                setModalAlert('');
                if (modalInstance) modalInstance.hide();
                showToast(res.message || ('Case #' + state.caseId + ' submitted successfully.'), 'success');
                if (typeof window.NhcxWorkspaceReload === 'function') {
                    window.NhcxWorkspaceReload();
                    [3500, 9000, 16000].forEach(function (ms) {
                        setTimeout(function () {
                            if (typeof window.NhcxWorkspaceReload === 'function') {
                                window.NhcxWorkspaceReload();
                            }
                        }, ms);
                    });
                }
            } else {
                var draftNote = (res.message || 'Draft saved locally.') + ' (Local draft only — NOT sent to NHCX yet. Go to Step 3 and click Submit to send to Payer.)';
                setModalAlert(draftNote, 'info');
                showToast('Saved locally as Draft (not yet sent to NHCX).', 'info');
                if (typeof window.NhcxWorkspaceReload === 'function') {
                    window.NhcxWorkspaceReload();
                }
            }
        } catch (err) {
            var serverMissing = err && err.payload && Array.isArray(err.payload.missing_fields) ? err.payload.missing_fields : null;
            if (serverMissing && serverMissing.length) {
                renderReadinessChecklist(serverMissing, true);
                setModalAlert((err.message || 'Validation failed') + ' — click any red item above to jump to the field.', 'danger');
            } else {
                setModalAlert(err.message || ('Failed to ' + action + ' wizard data.'), 'danger');
            }
        } finally {
            state.busy = false;
            draftBtn.disabled = false;
            submitBtn.disabled = false;
        }
    }

    // ---- Event Bindings ----
    document.getElementById('nhcxWizardStepper').addEventListener('click', function (e) {
        var btn = e.target.closest('[data-step]');
        if (!btn) return;
        goToStep(parseInt(btn.getAttribute('data-step'), 10));
    });

    document.getElementById('nhcxBtnPrevStep').addEventListener('click', function () {
        goToStep(state.step - 1);
    });

    document.getElementById('nhcxBtnNextStep').addEventListener('click', function () {
        goToStep(state.step + 1);
    });

    document.getElementById('nhcxBtnSaveDraft').addEventListener('click', function () {
        handleSaveOrSubmit('draft');
    });

    document.getElementById('nhcxBtnSubmitWizard').addEventListener('click', function () {
        handleSaveOrSubmit('submit');
    });

    var addCareTeamBtn = document.getElementById('nhcxBtnAddCareTeamDoc');
    if (addCareTeamBtn) {
        addCareTeamBtn.addEventListener('click', function () {
            var sel = document.getElementById('nhcxExtraDoctorSelect');
            var roleSel = document.getElementById('nhcxExtraDoctorRole');
            if (!sel || sel.value === '') return;
            var idx = parseInt(sel.value, 10);
            var doc = (state.doctorsMaster && state.doctorsMaster[idx]) ? state.doctorsMaster[idx] : null;
            if (!doc) return;
            var role = roleSel ? roleSel.value : 'assist';
            var primaryName = document.getElementById('nhcxDoctorName').value.trim().toLowerCase();
            if (doc.name.trim().toLowerCase() === primaryName) {
                showToast(doc.name + ' is already selected as the Primary Treating Doctor.', 'warning');
                return;
            }
            if (!Array.isArray(state.additionalDoctors)) state.additionalDoctors = [];
            var exists = state.additionalDoctors.some(function (d) {
                return String(d.doctor_name || '').trim().toLowerCase() === doc.name.trim().toLowerCase();
            });
            if (exists) {
                showToast(doc.name + ' is already in the Care Team.', 'info');
                return;
            }
            state.additionalDoctors.push({
                doctor_name: doc.name,
                role: role,
                doctor_hpr_id: doc.hpr_id || '',
                registration_number: doc.reg_no || '',
                qualification: doc.qualification || ''
            });
            sel.value = '';
            renderAdditionalDoctorsList();
        });
    }

    var extraDocsListEl = document.getElementById('nhcxAdditionalDoctorsList');
    if (extraDocsListEl) {
        extraDocsListEl.addEventListener('click', function (e) {
            var rm = e.target.closest('.nhcx-remove-extra-doc');
            if (!rm) return;
            var idx = parseInt(rm.getAttribute('data-idx'), 10);
            if (!isNaN(idx) && Array.isArray(state.additionalDoctors)) {
                state.additionalDoctors.splice(idx, 1);
                renderAdditionalDoctorsList();
            }
        });
        extraDocsListEl.addEventListener('input', function (e) {
            var inp = e.target.closest('.nhcx-extra-doc-field');
            if (!inp) return;
            var idx = parseInt(inp.getAttribute('data-idx'), 10);
            var field = inp.getAttribute('data-field');
            if (!isNaN(idx) && field && state.additionalDoctors && state.additionalDoctors[idx]) {
                state.additionalDoctors[idx][field] = inp.value;
            }
        });
        extraDocsListEl.addEventListener('change', function (e) {
            var inp = e.target.closest('.nhcx-extra-doc-field');
            if (!inp) return;
            var idx = parseInt(inp.getAttribute('data-idx'), 10);
            var field = inp.getAttribute('data-field');
            if (!isNaN(idx) && field && state.additionalDoctors && state.additionalDoctors[idx]) {
                state.additionalDoctors[idx][field] = inp.value;
            }
        });
    }

    var readinessChipsEl = document.getElementById('nhcxReadinessChips');
    if (readinessChipsEl) {
        readinessChipsEl.addEventListener('click', function (e) {
            var chip = e.target.closest('.nhcx-readiness-chip');
            if (!chip) return;
            focusNhcxField(chip.getAttribute('data-field-key') || '');
        });
    }

    var syncMasterBtn = document.getElementById('nhcxBtnSyncPatientMaster');
    if (syncMasterBtn) {
        syncMasterBtn.addEventListener('click', handleSyncWizardPatientMaster);
    }

    var disModeSel = document.getElementById('nhcxDischargeType');
    if (disModeSel) {
        disModeSel.addEventListener('change', function () {
            toggleDeathDateVisibility();
            refreshNhcxReadinessBar();
        });
    }

    var wizContentEl = document.getElementById('nhcxWizardContent');
    if (wizContentEl) {
        wizContentEl.addEventListener('change', refreshNhcxReadinessBar);
        wizContentEl.addEventListener('input', function () {
            if (window.__nhcxReadyDebounce) clearTimeout(window.__nhcxReadyDebounce);
            window.__nhcxReadyDebounce = setTimeout(refreshNhcxReadinessBar, 250);
        });
    }

    document.getElementById('nhcxBtnOpenVerifyAbha').addEventListener('click', function () {
        openKycPanel('search', 'verify');
    });

    document.getElementById('nhcxBtnOpenCreateAbha').addEventListener('click', function () {
        openKycPanel('otp', 'enrol');
    });

    document.getElementById('nhcxBtnCloseKycPanel').addEventListener('click', function () {
        document.getElementById('nhcxKycPanel').classList.add('d-none');
    });

    document.getElementById('nhcxKycTabs').addEventListener('click', function (e) {
        var btn = e.target.closest('[data-kyc-tab]');
        if (!btn) return;
        switchKycTab(btn.getAttribute('data-kyc-tab'));
    });

    document.getElementById('nhcxBtnKycSearch').addEventListener('click', handleKycSearch);
    document.getElementById('nhcxBtnGenerateOtp').addEventListener('click', handleGenerateOtp);
    document.getElementById('nhcxBtnVerifyOtp').addEventListener('click', handleVerifyOtp);
    document.getElementById('nhcxBtnKycDirect').addEventListener('click', handleDirectKyc);

    document.getElementById('nhcxKycSearchResults').addEventListener('click', function (e) {
        var btn = e.target.closest('.nhcx-use-abha-btn');
        if (!btn) return;
        var abha = btn.getAttribute('data-abha') || '';
        document.getElementById('nhcxKycIdentifier').value = abha;
        document.getElementById('nhcxKycAuthAction').value = 'verify';
        document.getElementById('nhcxKycAuthMode').value = 'ABHA_OTP';
        switchKycTab('otp');
    });

    // Searchable Combobox for Procedures / Packages
    (function () {
        var comboInput = document.getElementById('nhcxPkgComboInput');
        var comboMenu = document.getElementById('nhcxPkgComboMenu');
        var specFilter = document.getElementById('nhcxPkgSpecFilter');
        if (!comboInput || !comboMenu) return;

        comboInput.addEventListener('focus', function () {
            renderPackageCatalog(this.value);
        });
        comboInput.addEventListener('input', function () {
            renderPackageCatalog(this.value);
        });
        if (specFilter) {
            specFilter.addEventListener('change', function () {
                renderPackageCatalog(comboInput.value);
                comboInput.focus();
            });
        }
        comboInput.addEventListener('keydown', function (e) {
            var isOpen = !comboMenu.classList.contains('d-none');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen) renderPackageCatalog(this.value);
                else moveMenuActive(comboMenu, 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (isOpen) moveMenuActive(comboMenu, -1);
            } else if (e.key === 'Escape') {
                e.preventDefault();
                comboMenu.classList.add('d-none');
            } else if (e.key === 'Enter') {
                if (isOpen) {
                    var active = getMenuActiveItem(comboMenu);
                    if (active) {
                        e.preventDefault();
                        addProcedureFromCatalogIdx(parseInt(active.getAttribute('data-pkg-idx'), 10));
                    }
                }
            }
        });
        comboMenu.addEventListener('mousedown', function (e) {
            var item = e.target.closest('.nhcx-ac-item[data-pkg-idx]');
            if (!item) return;
            e.preventDefault();
            addProcedureFromCatalogIdx(parseInt(item.getAttribute('data-pkg-idx'), 10));
        });
        comboInput.addEventListener('blur', function () {
            setTimeout(function () { comboMenu.classList.add('d-none'); }, 150);
        });
    })();

    // Step 2 OPD Import + Provisional Diagnosis Autocomplete + Comorbidity Chips
    document.getElementById('nhcxBtnImportOpdStep2').addEventListener('click', function () {
        handleImportOpdComplaints(this);
    });

    (function () {
        var diagInput = document.getElementById('nhcxQProvDiag');
        var diagMenu = document.getElementById('nhcxDiagAcResults');
        if (!diagInput || !diagMenu) return;

        diagInput.addEventListener('input', function () {
            var val = this.value;
            clearTimeout(state.diagAcTimer);
            state.diagAcTimer = setTimeout(function () {
                searchDiagnosisMaster(val);
            }, 250);
        });
        diagInput.addEventListener('keydown', function (e) {
            var isOpen = !diagMenu.classList.contains('d-none');
            if (!isOpen) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                moveMenuActive(diagMenu, 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                moveMenuActive(diagMenu, -1);
            } else if (e.key === 'Escape') {
                e.preventDefault();
                diagMenu.classList.add('d-none');
            } else if (e.key === 'Enter') {
                var active = getMenuActiveItem(diagMenu);
                if (active) {
                    e.preventDefault();
                    selectDiagnosisSuggestion(active);
                }
            }
        });
        diagMenu.addEventListener('mousedown', function (e) {
            var item = e.target.closest('.nhcx-ac-item');
            if (!item) return;
            e.preventDefault();
            selectDiagnosisSuggestion(item);
        });
        diagInput.addEventListener('blur', function () {
            setTimeout(function () { diagMenu.classList.add('d-none'); }, 150);
        });
    })();

    document.getElementById('nhcxComorbChips').addEventListener('click', function (e) {
        var chip = e.target.closest('.nhcx-comorb-chip');
        if (!chip) return;
        toggleComorbChip(chip.getAttribute('data-chip') || '');
    });
    document.getElementById('nhcxQPastHistory').addEventListener('input', syncComorbChips);

    document.getElementById('nhcxBtnAddCustomProc').addEventListener('click', function () {
        state.procedures.push({ ichi_code: '', procedure: '', speciality: '', days: 1, amount: 0 });
        renderProceduresTable();
    });

    document.getElementById('nhcxProceduresTbody').addEventListener('input', function (e) {
        var input = e.target.closest('.nhcx-proc-field');
        if (!input) return;
        var tr = input.closest('tr[data-proc-idx]');
        if (!tr) return;
        var idx = parseInt(tr.getAttribute('data-proc-idx'), 10);
        var field = input.getAttribute('data-field');
        if (!state.procedures[idx] || !field) return;
        state.procedures[idx][field] = input.value;
        if (field === 'amount') {
            recalcProceduresTotal();
        }
    });

    document.getElementById('nhcxProceduresTbody').addEventListener('change', function (e) {
        var input = e.target.closest('.nhcx-proc-field');
        if (!input) return;
        var field = input.getAttribute('data-field');
        if (field === 'ichi_code' || field === 'procedure') {
            renderDynamicForms();
        }
    });

    document.getElementById('nhcxProceduresTbody').addEventListener('click', function (e) {
        var btn = e.target.closest('.nhcx-btn-rm-proc');
        if (!btn) return;
        var tr = btn.closest('tr[data-proc-idx]');
        if (!tr) return;
        var idx = parseInt(tr.getAttribute('data-proc-idx'), 10);
        if (!isNaN(idx)) {
            state.procedures.splice(idx, 1);
            renderProceduresTable();
            renderDynamicForms();
        }
    });

    function updateDiagCodeSubtitle() {
        var inp = document.getElementById('nhcxQProvDiag');
        var sub = document.getElementById('nhcxDiagCodeSubtitle');
        if (!inp || !sub) return;
        var val = (inp.value || '').trim();
        if (!val) {
            sub.classList.add('d-none');
            sub.innerHTML = '';
            return;
        }
        var icdMatch = val.match(/\[([A-Z][0-9A-Z\.]{1,8})\]/i);
        var snomedMatch = val.match(/SNOMED[:\s#]*(\d{5,18})/i);
        var cleanDesc = val.replace(/\[[^\]]+\]/g, '').trim();
        var parts = [];
        if (icdMatch) parts.push('<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle font-monospace">ICD-10 ' + esc(icdMatch[1].toUpperCase()) + '</span>');
        if (snomedMatch) parts.push('<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle font-monospace">SNOMED ' + esc(snomedMatch[1]) + '</span>');
        if (parts.length) {
            sub.innerHTML = parts.join(' &middot; ') + (cleanDesc ? (' <span class="text-muted">(' + esc(cleanDesc) + ')</span>') : '');
            sub.classList.remove('d-none');
        } else {
            sub.classList.add('d-none');
        }
    }

    function updateWizardNextStrip(snap) {
        var strip = document.getElementById('nhcxWizardNextStrip');
        var stBadge = document.getElementById('nhcxNextStageBadge');
        var openedEl = document.getElementById('nhcxNextOpenedAt');
        var nextEl = document.getElementById('nhcxNextActionText');
        if (!strip || !stBadge || !nextEl) return;
        var modeLabel = state.mode === 'claim' ? 'Final Claim' : (state.mode === 'enhancement' ? 'Enhancement' : (state.mode === 'query_reply' ? 'Query Reply' : 'Pre-Authorisation'));
        var statusLbl = (snap && snap.status_badge && snap.status_badge.label) ? snap.status_badge.label : 'Drafted';
        stBadge.textContent = modeLabel + ': ' + statusLbl;
        var opened = (snap && snap.claim && snap.claim.created_at) ? ('Opened ' + snap.claim.created_at) : '';
        if (openedEl) openedEl.textContent = opened;
        var nextText = 'Complete required fields & Send over NHCX';
        if (state.mode === 'query_reply') nextText = 'Attach requested documents & send query response';
        else if (state.mode === 'claim') nextText = 'Verify Discharge Summary + Final Bill & Submit Claim';
        else if (state.mode === 'enhancement') nextText = 'Add additional procedures/days & Submit Enhancement';
        else if (state.preauthVerified !== true) nextText = 'Complete ABDM M1 KYC, then send Pre-Authorisation';
        nextEl.textContent = nextText;
        strip.classList.remove('d-none');
    }

    function updateStgCardCounters() {
        document.querySelectorAll('#nhcxDynamicFormsContainer .nhcx-stg-card').forEach(function (card) {
            var inputs = card.querySelectorAll('.nhcx-dyn-q');
            var total = inputs.length;
            var answered = 0;
            var reqMissing = 0;
            inputs.forEach(function (inp) {
                var isReq = inp.getAttribute('data-req') === '1';
                var hasVal = inp.type === 'checkbox' ? inp.checked : (String(inp.value || '').trim() !== '');
                if (hasVal) answered++;
                else if (isReq) reqMissing++;
            });
            var cntEl = card.querySelector('.nhcx-stg-counter');
            if (cntEl) {
                cntEl.textContent = answered + '/' + total + ' answered' + (reqMissing > 0 ? (', ' + reqMissing + ' required missing') : (total > 0 && answered === total ? ' ✓' : ''));
                cntEl.className = 'small nhcx-stg-counter ' + ((total > 0 && answered === total && reqMissing === 0) ? 'text-success fw-semibold' : (reqMissing > 0 ? 'text-warning-emphasis fw-semibold' : 'text-muted'));
            }
        });
    }

    document.getElementById('nhcxDynamicFormsContainer').addEventListener('input', updateStgCardCounters);
    document.getElementById('nhcxDynamicFormsContainer').addEventListener('change', updateStgCardCounters);
    var provDiagInpEl = document.getElementById('nhcxQProvDiag');
    if (provDiagInpEl) {
        provDiagInpEl.addEventListener('input', updateDiagCodeSubtitle);
        provDiagInpEl.addEventListener('change', updateDiagCodeSubtitle);
    }

    document.getElementById('nhcxDynamicFormsContainer').addEventListener('click', function (e) {
        var toggleBtn = e.target.closest('#nhcxBtnToggleAllStg');
        if (!toggleBtn) return;
        state.showAllStageForms = !state.showAllStageForms;
        renderDynamicForms();
    });

    document.getElementById('nhcxDoctorMasterSelect').addEventListener('change', function () {
        var idx = parseInt(this.value, 10);
        if (isNaN(idx) || !state.doctorsMaster[idx]) return;
        var d = state.doctorsMaster[idx];
        document.getElementById('nhcxDoctorName').value = d.name || '';
        document.getElementById('nhcxDoctorHprId').value = d.hpr_id || '';
        document.getElementById('nhcxDoctorRegNo').value = d.reg_no || '';
        document.getElementById('nhcxDoctorQual').value = d.qualification || '';
    });

    document.getElementById('nhcxDoctorName').addEventListener('change', function () {
        var typed = this.value.trim().toLowerCase();
        if (!typed || !state.doctorsMaster.length) return;
        for (var i = 0; i < state.doctorsMaster.length; i++) {
            var d = state.doctorsMaster[i] || {};
            var dName = String(d.name || '').trim().toLowerCase();
            if (dName && dName === typed) {
                if (d.hpr_id) document.getElementById('nhcxDoctorHprId').value = d.hpr_id;
                if (d.reg_no) document.getElementById('nhcxDoctorRegNo').value = d.reg_no;
                if (d.qualification) document.getElementById('nhcxDoctorQual').value = d.qualification;
                document.getElementById('nhcxDoctorMasterSelect').value = String(i);
                break;
            }
        }
    });

    document.getElementById('nhcxBtnImportOpdComplaints').addEventListener('click', handleImportOpdComplaints);
    document.getElementById('nhcxBtnAddComplaint').addEventListener('click', addComplaintFromInputs);

    // 1. Complaint Autocomplete Keyboard Navigation (ArrowDown / ArrowUp / Enter / Escape)
    document.getElementById('nhcxComplaintInput').addEventListener('keydown', function (e) {
        var box = document.getElementById('nhcxComplaintAcResults');
        var isOpen = box && !box.classList.contains('d-none');
        if (isOpen && e.key === 'ArrowDown') {
            e.preventDefault();
            moveMenuActive(box, 1);
            state.activeSuggestIdx = box._activeIdx;
            return;
        }
        if (isOpen && e.key === 'ArrowUp') {
            e.preventDefault();
            moveMenuActive(box, -1);
            state.activeSuggestIdx = box._activeIdx;
            return;
        }
        if (isOpen && e.key === 'Escape') {
            e.preventDefault();
            box.classList.add('d-none');
            box._activeIdx = -1;
            state.activeSuggestIdx = -1;
            return;
        }
        if (e.key === 'Enter') {
            e.preventDefault();
            if (isOpen) {
                var activeItem = getMenuActiveItem(box);
                if (activeItem) {
                    selectComplaintSuggestion(activeItem);
                    return;
                }
            }
            addComplaintFromInputs();
        }
    });

    document.getElementById('nhcxComplaintInput').addEventListener('input', function () {
        state.pendingComplaintSnomed = '';
        var q = this.value.trim();
        clearTimeout(state.complaintAcTimer);
        if (!q) {
            var box = document.getElementById('nhcxComplaintAcResults');
            box.classList.add('d-none');
            box._activeIdx = -1;
            state.activeSuggestIdx = -1;
            return;
        }
        state.complaintAcTimer = setTimeout(function () {
            searchComplaintsMaster(q);
        }, 250);
    });

    document.getElementById('nhcxComplaintAcResults').addEventListener('mousedown', function (e) {
        var item = e.target.closest('.nhcx-ac-item');
        if (!item) return;
        e.preventDefault();
        selectComplaintSuggestion(item);
    });

    // 2. OPD-Consult-Style Duration Auto-Options for Top Duration Input
    (function () {
        var durInput = document.getElementById('nhcxComplaintDurInput');
        var durMenu = document.getElementById('nhcxDurationSuggestMenu');
        if (!durInput || !durMenu) return;

        durInput.addEventListener('input', function () {
            renderSimpleMenu(durMenu, buildDurationOptions(this.value));
        });
        durInput.addEventListener('keydown', function (e) {
            var isOpen = !durMenu.classList.contains('d-none');
            if (isOpen && e.key === 'ArrowDown') {
                e.preventDefault();
                moveMenuActive(durMenu, 1);
                return;
            }
            if (isOpen && e.key === 'ArrowUp') {
                e.preventDefault();
                moveMenuActive(durMenu, -1);
                return;
            }
            if (isOpen && e.key === 'Escape') {
                e.preventDefault();
                durMenu.classList.add('d-none');
                return;
            }
            if (e.key === 'Enter') {
                e.preventDefault();
                var active = isOpen ? getMenuActiveItem(durMenu) : null;
                if (active) {
                    durInput.value = active.getAttribute('data-opt-val') || '';
                    durMenu.classList.add('d-none');
                    document.getElementById('nhcxComplaintOnsetInput').focus();
                    return;
                }
                addComplaintFromInputs();
            }
        });
        durMenu.addEventListener('mousedown', function (e) {
            var item = e.target.closest('.nhcx-ac-item');
            if (!item) return;
            e.preventDefault();
            durInput.value = item.getAttribute('data-opt-val') || '';
            durMenu.classList.add('d-none');
            document.getElementById('nhcxComplaintOnsetInput').focus();
        });
        durInput.addEventListener('blur', function () {
            setTimeout(function () { durMenu.classList.add('d-none'); }, 150);
        });
    })();

    ['nhcxComplaintOnsetInput', 'nhcxComplaintNotesInput'].forEach(function (id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                addComplaintFromInputs();
            }
        });
    });

    // 3. Added Complaint Rows: Inline Edit (input + change), Row Duration Auto-Options, Edit & Delete Buttons
    function syncRowComplaintField(target) {
        var input = target.closest('.nhcx-comp-field');
        if (!input) return;
        var tr = input.closest('tr[data-comp-idx]');
        if (!tr) return;
        var idx = parseInt(tr.getAttribute('data-comp-idx'), 10);
        var field = input.getAttribute('data-field');
        if (!state.complaints[idx] || !field) return;
        state.complaints[idx][field] = input.value;
    }

    var complaintsTbody = document.getElementById('nhcxComplaintsTbody');
    complaintsTbody.addEventListener('input', function (e) {
        syncRowComplaintField(e.target);
        if (e.target.classList && e.target.classList.contains('nhcx-row-dur-input')) {
            var wrap = e.target.closest('.nhcx-ac-wrap');
            var menu = wrap ? wrap.querySelector('.nhcx-row-dur-menu') : null;
            renderSimpleMenu(menu, buildDurationOptions(e.target.value));
        }
    });
    complaintsTbody.addEventListener('change', function (e) {
        syncRowComplaintField(e.target);
    });
    complaintsTbody.addEventListener('keydown', function (e) {
        if (!e.target.classList || !e.target.classList.contains('nhcx-row-dur-input')) return;
        var wrap = e.target.closest('.nhcx-ac-wrap');
        var menu = wrap ? wrap.querySelector('.nhcx-row-dur-menu') : null;
        var isOpen = menu && !menu.classList.contains('d-none');
        if (!isOpen) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            moveMenuActive(menu, 1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            moveMenuActive(menu, -1);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            menu.classList.add('d-none');
        } else if (e.key === 'Enter') {
            var active = getMenuActiveItem(menu);
            if (active) {
                e.preventDefault();
                e.target.value = active.getAttribute('data-opt-val') || '';
                syncRowComplaintField(e.target);
                menu.classList.add('d-none');
                var tr = e.target.closest('tr[data-comp-idx]');
                var onsetEl = tr ? tr.querySelector('.nhcx-row-onset-input') : null;
                if (onsetEl) onsetEl.focus();
            }
        }
    });
    complaintsTbody.addEventListener('mousedown', function (e) {
        var item = e.target.closest('.nhcx-row-dur-menu .nhcx-ac-item');
        if (!item) return;
        e.preventDefault();
        var wrap = item.closest('.nhcx-ac-wrap');
        var input = wrap ? wrap.querySelector('.nhcx-row-dur-input') : null;
        var menu = wrap ? wrap.querySelector('.nhcx-row-dur-menu') : null;
        if (input) {
            input.value = item.getAttribute('data-opt-val') || '';
            syncRowComplaintField(input);
        }
        if (menu) menu.classList.add('d-none');
        var tr = item.closest('tr[data-comp-idx]');
        var onsetEl = tr ? tr.querySelector('.nhcx-row-onset-input') : null;
        if (onsetEl) onsetEl.focus();
    });
    complaintsTbody.addEventListener('focusout', function (e) {
        if (!e.target.classList || !e.target.classList.contains('nhcx-row-dur-input')) return;
        var wrap = e.target.closest('.nhcx-ac-wrap');
        var menu = wrap ? wrap.querySelector('.nhcx-row-dur-menu') : null;
        if (menu) setTimeout(function () { menu.classList.add('d-none'); }, 150);
    });
    complaintsTbody.addEventListener('click', function (e) {
        var editBtn = e.target.closest('.nhcx-btn-edit-comp');
        if (editBtn) {
            var trEdit = editBtn.closest('tr[data-comp-idx]');
            var idxEdit = trEdit ? parseInt(trEdit.getAttribute('data-comp-idx'), 10) : -1;
            if (!isNaN(idxEdit) && state.complaints[idxEdit]) {
                var c = state.complaints[idxEdit];
                state.editingComplaintIdx = idxEdit;
                state.pendingComplaintSnomed = c.snomed_code || '';
                document.getElementById('nhcxComplaintInput').value = c.complaint || '';
                document.getElementById('nhcxComplaintDurInput').value = c.duration || '';
                document.getElementById('nhcxComplaintOnsetInput').value = c.onset || '';
                document.getElementById('nhcxComplaintNotesInput').value = c.notes || '';
                var addBtn = document.getElementById('nhcxBtnAddComplaint');
                if (addBtn) {
                    addBtn.innerHTML = '<i class="bi bi-check-lg"></i> Update';
                    addBtn.classList.remove('btn-primary');
                    addBtn.classList.add('btn-success');
                }
                renderComplaintsTable();
                document.getElementById('nhcxComplaintInput').focus();
            }
            return;
        }
        var btn = e.target.closest('.nhcx-btn-rm-comp');
        if (!btn) return;
        var tr = btn.closest('tr[data-comp-idx]');
        if (!tr) return;
        var idx = parseInt(tr.getAttribute('data-comp-idx'), 10);
        if (!isNaN(idx)) {
            state.complaints.splice(idx, 1);
            if (state.editingComplaintIdx === idx) {
                resetComplaintEditorMode();
            } else if (state.editingComplaintIdx !== null && state.editingComplaintIdx > idx) {
                state.editingComplaintIdx -= 1;
            }
            renderComplaintsTable();
        }
    });

    // 4. Planned Admission — Expected Time / Stay Auto "Day" / "Days"
    (function () {
        var expInput = document.getElementById('nhcxExpectedTime');
        var expMenu = document.getElementById('nhcxExpectedTimeMenu');
        if (!expInput || !expMenu) return;

        expInput.addEventListener('input', function () {
            renderSimpleMenu(expMenu, buildExpectedStayOptions(this.value));
        });
        expInput.addEventListener('keydown', function (e) {
            var isOpen = !expMenu.classList.contains('d-none');
            if (!isOpen) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                moveMenuActive(expMenu, 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                moveMenuActive(expMenu, -1);
            } else if (e.key === 'Escape') {
                e.preventDefault();
                expMenu.classList.add('d-none');
            } else if (e.key === 'Enter') {
                var active = getMenuActiveItem(expMenu);
                if (active) {
                    e.preventDefault();
                    expInput.value = active.getAttribute('data-opt-val') || '';
                    expMenu.classList.add('d-none');
                }
            }
        });
        expMenu.addEventListener('mousedown', function (e) {
            var item = e.target.closest('.nhcx-ac-item');
            if (!item) return;
            e.preventDefault();
            expInput.value = item.getAttribute('data-opt-val') || '';
            expMenu.classList.add('d-none');
        });
        expInput.addEventListener('blur', function () {
            var v = this.value.trim();
            if (/^\d+$/.test(v)) {
                var n = parseInt(v, 10);
                if (n > 0) {
                    this.value = n + (n === 1 ? ' Day' : ' Days');
                }
            }
            setTimeout(function () { expMenu.classList.add('d-none'); }, 150);
        });
    })();

    // Close open autocomplete menus on click outside
    document.addEventListener('mousedown', function (e) {
        if (!e.target.closest('.nhcx-ac-wrap')) {
            var menus = modalEl ? modalEl.querySelectorAll('.nhcx-ac-list') : [];
            for (var i = 0; i < menus.length; i++) {
                menus[i].classList.add('d-none');
            }
        }
    });

    document.getElementById('nhcxQHeight').addEventListener('input', recalcBmi);
    document.getElementById('nhcxQWeight').addEventListener('input', recalcBmi);

    document.getElementById('nhcxBtnUploadDoc').addEventListener('click', handleUploadDocument);
    document.getElementById('nhcxBtnShareFhir').addEventListener('click', toggleFhirRecordsPicker);
    var btnConfirmShareFhir = document.getElementById('nhcxBtnConfirmShareFhir');
    if (btnConfirmShareFhir) {
        btnConfirmShareFhir.addEventListener('click', handleShareFhirRecords);
    }
    var btnCloseFhirPicker = document.getElementById('nhcxBtnCloseFhirPicker');
    if (btnCloseFhirPicker) {
        btnCloseFhirPicker.addEventListener('click', function () {
            var p = document.getElementById('nhcxFhirPickerPanel');
            if (p) p.classList.add('d-none');
        });
    }
    var btnCloseDocPreview = document.getElementById('nhcxDocPreviewClose');
    if (btnCloseDocPreview) {
        btnCloseDocPreview.addEventListener('click', function () {
            var b = document.getElementById('nhcxDocPreviewBox');
            if (b) b.classList.add('d-none');
        });
    }
    var btnTogglePreauthLock = document.getElementById('nhcxBtnTogglePreauthLock');
    if (btnTogglePreauthLock) {
        btnTogglePreauthLock.addEventListener('click', function () {
            state.preauthLocked = !state.preauthLocked;
            applyPreauthLockState();
        });
    }

    // Item #6: Check Procedure Set with Payer (NHCX Pre-Determination)
    async function handleCheckPredetermination() {
        if (!state.caseId) return;
        var resBox = document.getElementById('nhcxPredetResultBox');
        var btn = document.getElementById('nhcxBtnCheckPredet');
        var procs = Array.isArray(state.procedures) ? state.procedures.filter(function (p) {
            return p && (String(p.procedure || p.name || p.ichi_code || p.code || '').trim() !== '') && Number(p.amount || 0) > 0;
        }) : [];
        if (procs.length === 0) {
            if (resBox) {
                resBox.className = 'alert alert-warning py-2 px-3 small mt-2 mb-0';
                resBox.textContent = 'Add at least one procedure / package with Amount > ₹0 before checking with the payer.';
            }
            return;
        }

        var totalAmt = procs.reduce(function (sum, p) { return sum + (Number(p.amount || 0) || 0); }, 0);
        var provDiag = String((document.getElementById('nhcxQProvDiag') || {}).value || '').trim();
        var icdCode = '';
        var icdDesc = provDiag;
        var mIcd = provDiag.match(/^([A-Z]\d{2}(?:\.[A-Z0-9]{1,4})?)\s*[-–·:]\s*(.+)$/i);
        if (mIcd) {
            icdCode = mIcd[1].toUpperCase();
            icdDesc = mIcd[2].trim();
        }
        var roomType = String((document.getElementById('nhcxRoomType') || {}).value || '').trim();

        var origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Checking with payer...';
        }
        if (resBox) {
            resBox.className = 'alert alert-info py-2 px-3 small mt-2 mb-0';
            resBox.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Sending procedure set (Pre-Determination) to payer over NHCX...';
        }

        try {
            var data = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/predetermination', {
                method: 'POST',
                json: {
                    room_type: roomType,
                    icd10_code: icdCode,
                    icd10_description: icdDesc,
                    procedures: procs.map(function (p) {
                        return {
                            code: String(p.ichi_code || p.code || '').trim(),
                            name: String(p.procedure || p.name || '').trim(),
                            qty: Number(p.days || p.qty || 1) || 1,
                            amount: Number(p.amount || 0) || 0
                        };
                    }),
                    total_amount: totalAmt
                }
            });

            var st = String(data.predetermination_status || data.status || 'submitted');
            var corr = String(data.correlation_id || '');
            var msg = String(data.message || 'Procedure set check sent to payer.');
            var items = Array.isArray(data.line_items) ? data.line_items : [];

            var out = '<div class="border border-success-subtle bg-success-subtle bg-opacity-10 rounded p-2 small">' +
                '<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">' +
                    '<div class="fw-semibold text-success-emphasis"><i class="bi bi-check2-circle me-1"></i>' + esc(msg) + '</div>' +
                    '<div class="d-flex align-items-center gap-2">' +
                        '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">' + esc(st.toUpperCase()) + '</span>' +
                        (corr ? '<code class="text-muted" style="font-size:11px;">' + esc(corr) + '</code>' : '') +
                    '</div>' +
                '</div>';

            if (items.length > 0) {
                out += '<div class="table-responsive mt-2"><table class="table table-sm table-bordered bg-white mb-0" style="font-size:12px;">' +
                    '<thead class="table-light"><tr><th>Code</th><th>Procedure</th><th class="text-end">Requested</th><th class="text-end">Adjudicated</th><th>Status</th><th>Remarks</th></tr></thead><tbody>' +
                    items.map(function (li) {
                        var liSt = String(li.status || 'checked');
                        var bCls = /cover|approv|ok|elig/i.test(liSt)
                            ? 'bg-success-subtle text-success-emphasis border border-success-subtle'
                            : (/excl|reject|not/i.test(liSt)
                                ? 'bg-danger-subtle text-danger-emphasis border border-danger-subtle'
                                : 'bg-info-subtle text-info-emphasis border border-info-subtle');
                        return '<tr>' +
                            '<td><code>' + esc(li.code || '—') + '</code></td>' +
                            '<td class="fw-semibold">' + esc(li.name || '—') + '</td>' +
                            '<td class="text-end">₹' + Number(li.requested_amount || 0).toLocaleString('en-IN') + '</td>' +
                            '<td class="text-end fw-semibold text-success">₹' + Number(li.adjudicated_amount || 0).toLocaleString('en-IN') + '</td>' +
                            '<td><span class="badge ' + bCls + '">' + esc(liSt) + '</span></td>' +
                            '<td class="text-muted">' + esc(li.remarks || '—') + '</td>' +
                        '</tr>';
                    }).join('') +
                    '</tbody></table></div>';
            }
            out += '</div>';

            if (resBox) {
                resBox.className = 'mt-2';
                resBox.innerHTML = out;
            }
        } catch (err) {
            var errMsg = (err && err.message) ? String(err.message) : 'Unable to run procedure set pre-determination.';
            if (resBox) {
                resBox.className = 'alert alert-warning py-2 px-3 small mt-2 mb-0';
                var isSandbox1002 = errMsg.indexOf('NHCX-1002') !== -1;
                resBox.innerHTML =
                    '<div class="fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i>' +
                    (isSandbox1002
                        ? 'Pre-Determination is optional and currently unavailable for this participant on NHCX Sandbox (NHCX-1002).'
                        : esc(errMsg)) +
                    '</div>' +
                    '<div class="text-muted mt-1">This check is <strong>non-blocking</strong> — you can proceed directly to Pre-Auth, Enhancement, or Final Claim submission.</div>';
            }
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    }

    var btnCheckPredet = document.getElementById('nhcxBtnCheckPredet');
    if (btnCheckPredet) {
        btnCheckPredet.addEventListener('click', handleCheckPredetermination);
    }

    // Coverage Eligibility: purpose = "auth-requirements" for selected packages
    async function handleCheckAuthRequirements() {
        if (!state.caseId) return;
        var resBox = document.getElementById('nhcxPredetResultBox');
        var btn = document.getElementById('nhcxBtnCheckAuthReq');
        var procs = Array.isArray(state.procedures) ? state.procedures.filter(function (p) {
            return p && (String(p.procedure || p.name || p.ichi_code || p.code || '').trim() !== '');
        }) : [];
        if (procs.length === 0) {
            if (resBox) {
                resBox.className = 'alert alert-warning py-2 px-3 small mt-2 mb-0';
                resBox.textContent = 'Add at least one procedure / package before checking Auth-Requirements with the payer.';
            }
            return;
        }

        var snap = state.snapshot || {};
        var clm = (snap.claim && typeof snap.claim === 'object') ? snap.claim : {};
        var pol = (snap.policy && typeof snap.policy === 'object') ? snap.policy : {};
        var origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Checking...';
        }
        if (resBox) {
            resBox.className = 'alert alert-info py-2 px-3 small mt-2 mb-0';
            resBox.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Sending CoverageEligibilityRequest (purpose=auth-requirements) for selected packages...';
        }

        try {
            var eligUrl = <?= json_encode(base_url('nhcx/api/eligibility/check')) ?>;
            var pkgList = procs.map(function (p) {
                return {
                    code: String(p.ichi_code || p.code || '').trim(),
                    name: String(p.procedure || p.name || '').trim(),
                    qty: Number(p.days || p.qty || 1) || 1,
                    amount: Number(p.amount || 0) || 0
                };
            });
            var payload = {
                purpose: 'auth-requirements',
                claim_id: state.caseId,
                preauth_id: state.caseId,
                payer_id: String(clm.payer_id || snap.payer_id || pol.payer_id || '').trim(),
                scheme_code: String(state.schemeCode || clm.scheme_code || snap.scheme_code || 'PRIVATE').toUpperCase(),
                member_id: String(clm.member_id || snap.member_id || pol.member_id || '').trim(),
                policy_number: String(clm.policy_number || snap.policy_number || pol.policy_number || '').trim(),
                beneficiary_name: String((document.getElementById('nhcxBeneficiaryName') || {}).value || '').trim(),
                patient_gender: String((document.getElementById('nhcxPatientGender') || {}).value || '').trim(),
                patient_dob: String((document.getElementById('nhcxPatientDob') || {}).value || '').trim(),
                patient_mobile: String((document.getElementById('nhcxPatientMobile') || {}).value || '').trim(),
                abha_number: String((document.getElementById('nhcxAbhaNumber') || {}).value || '').trim(),
                packages: pkgList,
                procedures: pkgList
            };
            var data = await apiRequest(eligUrl, {
                method: 'POST',
                json: payload
            });
            var corr = String(data.correlation_id || (data.data && data.data.correlation_id) || '');
            var msg = String(data.message || 'Auth-requirements eligibility check sent to payer over NHCX.');
            if (resBox) {
                resBox.className = 'alert alert-success py-2 px-3 small mt-2 mb-0';
                resBox.innerHTML = '<i class="bi bi-shield-check me-1"></i><strong>Auth-Requirements Sent:</strong> ' + esc(msg) +
                    (corr ? ' &middot; Correlation ID: <code>' + esc(corr) + '</code>' : '');
            }
        } catch (err) {
            if (resBox) {
                resBox.className = 'alert alert-danger py-2 px-3 small mt-2 mb-0';
                resBox.textContent = (err && err.message) ? err.message : 'Unable to send Auth-Requirements check.';
            }
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    }

    var btnCheckAuthReq = document.getElementById('nhcxBtnCheckAuthReq');
    if (btnCheckAuthReq) {
        btnCheckAuthReq.addEventListener('click', handleCheckAuthRequirements);
    }

    // S18: PMJAY Beneficiary Verification / Proof of Presence + Consent Fallback (100024 / 100466)
    var bioState = { method: 'fingerprint', attemptId: null };

    function setBioFeedback(msg, tone) {
        var el = document.getElementById('nhcxBioFeedback');
        if (!el) return;
        if (!msg) { el.className = 'alert d-none py-1 px-2 small mb-0'; el.textContent = ''; return; }
        el.className = 'alert alert-' + (tone || 'info') + ' py-1 px-2 small mb-0';
        el.textContent = msg;
    }

    function initPmjayBiometricCard() {
        var card = document.getElementById('nhcxPmjayBiometricCard');
        if (!card) return;
        var isPmjay = (state.schemeCode === 'PMJAY');
        card.classList.toggle('d-none', !isPmjay);
        if (!isPmjay) return;

        var stage = (state.mode === 'claim') ? 'discharge' : 'preauth';
        var consentCode = (stage === 'discharge') ? '100466' : '100024';
        var stageBadge = document.getElementById('nhcxBioStageBadge');
        var titleEl = document.getElementById('nhcxBioCardTitle');
        var consentLbl = document.getElementById('nhcxBioConsentCodeLbl');
        var consentTitle = document.getElementById('nhcxBioConsentTitle');
        if (stageBadge) stageBadge.textContent = (stage === 'discharge') ? 'Discharge Stage' : 'Preauth Stage';
        if (titleEl) titleEl.textContent = (stage === 'discharge') ? 'Discharge Verification (PMJAY)' : 'Beneficiary Verification (PMJAY)';
        if (consentLbl) consentLbl.textContent = consentCode;
        if (consentTitle) consentTitle.textContent = (stage === 'discharge')
            ? 'Discharge Authentication Consent (Questionnaire 100466)'
            : 'Pre-Auth Authentication Consent (Questionnaire 100024)';

        document.getElementById('nhcxBioCapturePanel').classList.add('d-none');
        document.getElementById('nhcxBioConsentPanel').classList.add('d-none');
        setBioFeedback('');

        // Check live biometric token status from Bridge (non-fatal if Bridge A18 not yet deployed)
        if (!state.caseId) return;
        fetch(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/biometric/status?stage=' + stage, {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
            if (!data || data.status === 'error') return;
            var chip = document.getElementById('nhcxBioStatusChip');
            var refBtn = document.getElementById('nhcxBtnBioRefreshToken');
            var cur = data.current || data.data || data;
            if (cur && (cur.token_live || cur.verified)) {
                if (chip) {
                    chip.className = 'badge bg-success';
                    chip.textContent = 'Verified, token live' + (cur.method ? (' (' + cur.method + ')') : '');
                }
                if (refBtn) refBtn.classList.toggle('d-none', !cur.refreshable);
            } else if (cur && cur.lapsed) {
                if (chip) {
                    chip.className = 'badge bg-warning text-dark';
                    chip.textContent = 'Verified, token lapsed — re-authenticate';
                }
                if (refBtn) refBtn.classList.add('d-none');
            }
        }).catch(function () {});
    }

    (function bindPmjayBiometricUi() {
        var pushCareVerifyBtn = document.getElementById('nhcxBtnPushCareVerify');
        if (pushCareVerifyBtn) {
            pushCareVerifyBtn.addEventListener('click', function () {
                if (!state.caseId) {
                    setBioFeedback('Save draft case first before sending to CareVerify Mobile.', 'warning');
                    return;
                }
                var stage = bioState.stage || 'preauth';
                var taskType = (stage === 'discharge') ? 'nhcx_discharge_kyc' : 'nhcx_preauth_kyc';
                var pName = (document.getElementById('nhcxWizPatientName') && document.getElementById('nhcxWizPatientName').textContent) || '';
                var abhaVal = (document.getElementById('nhcx_abha_number') && document.getElementById('nhcx_abha_number').value) || '';
                pushCareVerifyBtn.disabled = true;
                setBioFeedback('Sending bedside KYC task to E-Atria CareVerify Mobile...', 'info');
                fetch('<?= base_url('api/v1/care-verify/tasks/create') ?>', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        task_type: taskType,
                        nhcx_case_id: String(state.caseId),
                        patient_id: state.patientId || 0,
                        patient_name: pName.trim(),
                        abha_number: abhaVal.trim(),
                        stage: stage,
                        target_role: 'careverify',
                        priority: 'urgent',
                        instructions: 'Complete bedside PMJAY ' + stage + ' biometric authentication via Mantra MFS110/MIS100V2 OTG.'
                    })
                }).then(function (r) { return r.json(); }).then(function (res) {
                    if (res && res.status == 1) {
                        setBioFeedback('Sent to E-Atria CareVerify Mobile (Task #' + res.task_id + '). Bedside staff can now scan and verify.', 'success');
                    } else {
                        setBioFeedback((res && res.message) ? res.message : 'Unable to send task to CareVerify Mobile.', 'danger');
                    }
                }).catch(function (err) {
                    setBioFeedback((err && err.message) ? err.message : 'Network error sending task.', 'danger');
                }).finally(function () {
                    pushCareVerifyBtn.disabled = false;
                });
            });
        }

        var pushDocQueryBtn = document.getElementById('nhcxBtnPushDoctorQuery');
        if (pushDocQueryBtn) {
            pushDocQueryBtn.addEventListener('click', function () {
                if (!state.caseId) {
                    setBioFeedback('Save draft case first before sending a query to Doctor Mobile.', 'warning');
                    return;
                }
                var queryText = window.prompt('Enter NHCX / Payer query details for the Doctor to answer on Mobile/Tablet:');
                if (!queryText || !queryText.trim()) return;
                var pName = (document.getElementById('nhcxWizPatientName') && document.getElementById('nhcxWizPatientName').textContent) || '';
                pushDocQueryBtn.disabled = true;
                setBioFeedback('Pushing NHCX query to Doctor Mobile / Tablet...', 'info');
                fetch('<?= base_url('api/v1/care-verify/tasks/create') ?>', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        task_type: 'nhcx_query_reply',
                        nhcx_case_id: String(state.caseId),
                        patient_id: state.patientId || 0,
                        patient_name: pName.trim(),
                        target_role: 'doctor',
                        priority: 'urgent',
                        title: 'NHCX Payer Query — Case #' + state.caseId,
                        instructions: queryText.trim()
                    })
                }).then(function (r) { return r.json(); }).then(function (res) {
                    if (res && res.status == 1) {
                        setBioFeedback('Query pushed to Doctor Mobile/Tablet (Task #' + res.task_id + ').', 'success');
                    } else {
                        setBioFeedback((res && res.message) ? res.message : 'Unable to send query.', 'danger');
                    }
                }).catch(function (err) {
                    setBioFeedback((err && err.message) ? err.message : 'Network error.', 'danger');
                }).finally(function () {
                    pushDocQueryBtn.disabled = false;
                });
            });
        }

        var methodGroup = document.getElementById('nhcxBioMethodGroup');
        if (methodGroup) {
            methodGroup.addEventListener('click', function (e) {
                var b = e.target.closest('.nhcx-bio-method');
                if (!b) return;
                bioState.method = b.getAttribute('data-bio-method') || 'fingerprint';
                methodGroup.querySelectorAll('.nhcx-bio-method').forEach(function (btn) {
                    var act = btn === b;
                    btn.classList.toggle('btn-primary', act);
                    btn.classList.toggle('btn-outline-primary', !act);
                    btn.classList.toggle('active', act);
                });
                var isFace = (bioState.method === 'face');
                document.getElementById('nhcxBioRdPane').classList.toggle('d-none', isFace);
                document.getElementById('nhcxBioFacePane').classList.toggle('d-none', !isFace);
                var pt = document.getElementById('nhcxBioPromptTxt');
                if (pt) pt.textContent = bioState.method === 'iris' ? 'Iris: hold eye to RD device' : 'Fingerprint: place finger on RD device';
            });
        }

        var bioFacePollTimer = null;
        function stopBioFacePolling() {
            if (bioFacePollTimer) {
                window.clearInterval(bioFacePollTimer);
                bioFacePollTimer = null;
            }
        }
        function applyBioStatusPayload(data) {
            if (!data || data.status === 'error') return;
            var chip = document.getElementById('nhcxBioStatusChip');
            var refBtn = document.getElementById('nhcxBtnBioRefreshToken');
            var cur = data.current || data.data || data;
            var isLive = !!(data.token_live || data.verified || (cur && (cur.token_live || cur.verified)));
            var methodLbl = (cur && cur.method) || data.method || bioState.method || '';
            var expLbl = (cur && cur.expires_at) ? (' · exp ' + cur.expires_at) : '';
            if (isLive) {
                if (chip) {
                    chip.className = 'badge bg-success';
                    chip.textContent = 'Verified, token live' + (methodLbl ? (' (' + methodLbl + ')') : '') + expLbl;
                }
                if (refBtn) refBtn.classList.toggle('d-none', !(cur && cur.refreshable));
            } else if (cur && cur.lapsed) {
                if (chip) {
                    chip.className = 'badge bg-warning text-dark';
                    chip.textContent = 'Verified, token lapsed — re-authenticate';
                }
                if (refBtn) refBtn.classList.add('d-none');
            }
        }
        function startBioFacePolling(attemptId) {
            stopBioFacePolling();
            if (!attemptId || !state.caseId) return;
            var polls = 0;
            bioFacePollTimer = window.setInterval(async function () {
                polls++;
                if (polls > 40) {
                    stopBioFacePolling();
                    setBioFeedback('Face QR capture timed out. Click Authenticate Beneficiary to generate a new QR.', 'warning');
                    return;
                }
                try {
                    var res = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/biometric/capture', {
                        method: 'POST',
                        json: { attempt_id: attemptId }
                    });
                    var st = String(res.capture_status || (res.data && res.data.capture_status) || '').toUpperCase();
                    var isComplete = (res.complete === true || (res.data && res.data.complete === true) || st === 'COMPLETE');
                    if (isComplete) {
                        stopBioFacePolling();
                        setBioFeedback('Face PID captured in ABHA App! Submitting verification...', 'success');
                        var aad = (document.getElementById('nhcxBioFaceAadhaar').value || '').replace(/\D+/g, '');
                        var verifyBtn = document.getElementById('nhcxBtnBioVerify');
                        if (aad.length === 12 && verifyBtn) {
                            verifyBtn.click();
                        } else {
                            setBioFeedback('Face PID captured! Enter 12-digit Aadhaar & mobile above, then click Verify & Save User Token.', 'success');
                        }
                    }
                } catch (_pollErr) {}
            }, 3000);
        }

        var btnStart = document.getElementById('nhcxBtnBioStart');
        if (btnStart) {
            btnStart.addEventListener('click', async function () {
                if (!state.caseId) return;
                stopBioFacePolling();
                var panel = document.getElementById('nhcxBioCapturePanel');
                if (panel) panel.classList.remove('d-none');
                var isFace = (bioState.method === 'face');
                document.getElementById('nhcxBioRdPane').classList.toggle('d-none', isFace);
                document.getElementById('nhcxBioFacePane').classList.toggle('d-none', !isFace);
                setBioFeedback('Initiating ' + bioState.method + ' authentication...', 'info');
                try {
                    var res = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/biometric/init', {
                        method: 'POST',
                        json: {
                            stage: (state.mode === 'claim') ? 'discharge' : 'preauth',
                            method: bioState.method,
                            abha_number: (document.getElementById('nhcxAbhaNumber').value || '').trim()
                        }
                    });
                    bioState.attemptId = res.attempt_id || res.txn_id || (res.data && res.data.attempt_id) || null;
                    bioState.wadh = res.wadh || (res.data && res.data.wadh) || 'RZ+k4w9ySTzOibQdDHPzCFqrKScZ74b3EibKYy1WyGw=';
                    if (isFace && (res.qr_url || res.qr_data)) {
                        var qrBox = document.getElementById('nhcxBioFaceQrBox');
                        if (qrBox) {
                            qrBox.innerHTML = res.qr_url
                                ? '<img src="' + esc(res.qr_url) + '" alt="ABHA Face QR" style="max-width:140px;" class="border rounded p-1 bg-white">'
                                : '<code class="small">' + esc(res.qr_data) + '</code>';
                        }
                        if (bioState.attemptId) {
                            startBioFacePolling(bioState.attemptId);
                            setBioFeedback('Scan QR in ABHA App — polling capture status every 3s...', 'info');
                            return;
                        }
                    }
                    setBioFeedback(res.message || 'Ready for capture. Click Scan & Verify (MFS110).', 'success');
                } catch (err) {
                    setBioFeedback((err && err.message) ? err.message : 'Biometric init endpoint not ready on Bridge yet — you can use Consent Fallback below.', 'warning');
                }
            });
        }

        var nhcxBioGauge = null;
        function ensureNhcxBioGauge() {
            if (!nhcxBioGauge && window.AbdmRdService && typeof window.AbdmRdService.createGauge === 'function') {
                nhcxBioGauge = window.AbdmRdService.createGauge(document.getElementById('nhcxBioGaugeWrap'));
            }
            return nhcxBioGauge;
        }
        function updateNhcxRdBadge() {
            var badge = document.getElementById('nhcxBioRdBadge');
            if (!badge || !window.AbdmRdService) return;
            badge.className = 'badge bg-secondary';
            badge.textContent = 'Discovering RD...';
            window.AbdmRdService.discover().then(function (res) {
                if (res && res.ready) {
                    badge.className = 'badge bg-success';
                    badge.textContent = res.label || 'MFS110 READY';
                } else {
                    badge.className = 'badge bg-warning text-dark';
                    badge.textContent = (res && res.label) ? res.label : 'RD NOT DETECTED';
                }
            }).catch(function () {
                badge.className = 'badge bg-warning text-dark';
                badge.textContent = 'RD NOT DETECTED';
            });
        }

        var btnCaptureRd = document.getElementById('nhcxBtnBioCaptureRd');
        if (btnCaptureRd) {
            btnCaptureRd.addEventListener('click', async function () {
                var pidBox = document.getElementById('nhcxBioPidXml');
                var gauge = ensureNhcxBioGauge();
                btnCaptureRd.disabled = true;
                if (gauge) gauge.startScanning('Place finger on scanner...');
                setBioFeedback('Discovering local RD Service (ports 11100–11120)...', 'info');

                try {
                    var gw = { rd_service_env: 'P', biometric_config: { f_type: '2', wadh_ekyc_fp: 'RZ+k4w9ySTzOibQdDHPzCFqrKScZ74b3EibKYy1WyGw=' } };
                    try {
                        var stResp = await fetch('<?= base_url('abdm/m1/gateway-status') ?>', {
                            method: 'GET',
                            cache: 'no-store',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin'
                        });
                        if (stResp && stResp.ok) {
                            var stData = await stResp.json();
                            if (stData && stData.ok == 1) gw = stData;
                        }
                    } catch (_gwErr) {}

                    var isIris = (bioState.method === 'iris');
                    var wadhVal = bioState.wadh || (gw.biometric_config && gw.biometric_config.wadh_ekyc_fp) || 'RZ+k4w9ySTzOibQdDHPzCFqrKScZ74b3EibKYy1WyGw=';
                    var parsed = await window.AbdmRdService.capture({
                        env: gw.rd_service_env || 'P',
                        fCount: isIris ? '0' : '1',
                        iCount: isIris ? '1' : '0',
                        fType: (gw.biometric_config && gw.biometric_config.f_type) || '2',
                        wadh: wadhVal,
                        timeout: 20000,
                        onStatus: function (msg) { setBioFeedback(msg, 'info'); }
                    });

                    var dev = window.AbdmRdService.getActiveDevice();
                    var badge = document.getElementById('nhcxBioRdBadge');
                    if (badge && dev) {
                        badge.className = 'badge bg-success';
                        badge.textContent = (dev.mi || 'MFS110') + ' READY (:' + dev.port + ')';
                    }
                    if (pidBox) pidBox.value = parsed.pidXml || '';
                    var scoreText = parsed.qScore ? ('Quality: ' + parsed.qScore + '%') : 'Captured';
                    if (gauge) gauge.setScore(parsed.qScore || 85, scoreText + ' — Verifying with PMJAY...');
                    setBioFeedback('Fingerprint captured (' + scoreText + '). Verifying beneficiary & saving user token...', 'info');
                    var verifyBtn = document.getElementById('nhcxBtnBioVerify');
                    if (verifyBtn) verifyBtn.click();
                } catch (err) {
                    if (gauge) gauge.setError(err && err.errCode === '700' ? 'No finger placed — Retry' : 'Capture Failed');
                    setBioFeedback((err && err.message) ? err.message : 'No RD service answered on this machine (ports 11100 to 11120); paste the PID block from the device or use Consent Fallback.', 'warning');
                } finally {
                    btnCaptureRd.disabled = false;
                }
            });
        }

        if (btnStart) {
            btnStart.addEventListener('click', function () {
                ensureNhcxBioGauge();
                if (nhcxBioGauge) nhcxBioGauge.reset('Ready');
                updateNhcxRdBadge();
            });
        }

        var btnVerify = document.getElementById('nhcxBtnBioVerify');
        if (btnVerify) {
            btnVerify.addEventListener('click', async function () {
                if (!state.caseId) return;
                var stage = (state.mode === 'claim') ? 'discharge' : 'preauth';
                var body = { stage: stage, method: bioState.method, attempt_id: bioState.attemptId };
                if (bioState.method === 'face') {
                    var aad = (document.getElementById('nhcxBioFaceAadhaar').value || '').replace(/\D+/g, '');
                    var mob = (document.getElementById('nhcxBioFaceMobile').value || '').replace(/\D+/g, '');
                    if (aad.length !== 12) { setBioFeedback('An Aadhaar number has 12 digits.', 'danger'); return; }
                    body.aadhaar_number = aad;
                    body.mobile = mob;
                } else {
                    var pid = (document.getElementById('nhcxBioPidXml').value || '').trim();
                    if (!pid) { setBioFeedback('Capture the ' + bioState.method + ' on the device and send its PID block.', 'warning'); return; }
                    body.pid_block = pid;
                }
                btnVerify.disabled = true;
                try {
                    var res = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/biometric/verify', {
                        method: 'POST',
                        json: body
                    });
                    stopBioFacePolling();
                    if (nhcxBioGauge) nhcxBioGauge.setSuccess(100, 'Verified!');
                    applyBioStatusPayload(res);
                    setBioFeedback(res.message || 'Beneficiary verified! 30-minute user token saved.', 'success');
                    initPmjayBiometricCard();
                } catch (err) {
                    if (nhcxBioGauge) nhcxBioGauge.setError('Verification Failed');
                    setBioFeedback((err && err.message) ? err.message : 'Biometric verification failed.', 'danger');
                } finally {
                    btnVerify.disabled = false;
                }
            });
        }

        var btnCancel = document.getElementById('nhcxBtnBioCancel');
        if (btnCancel) {
            btnCancel.addEventListener('click', function () {
                stopBioFacePolling();
                document.getElementById('nhcxBioCapturePanel').classList.add('d-none');
                setBioFeedback('');
            });
        }

        var btnConsentToggle = document.getElementById('nhcxBtnBioConsentToggle');
        if (btnConsentToggle) {
            btnConsentToggle.addEventListener('click', function () {
                document.getElementById('nhcxBioConsentPanel').classList.toggle('d-none');
            });
        }

        var btnConsentUp = document.getElementById('nhcxBtnBioConsentUpload');
        if (btnConsentUp) {
            btnConsentUp.addEventListener('click', async function () {
                var fileEl = document.getElementById('nhcxBioConsentFile');
                if (!fileEl || !fileEl.files || !fileEl.files[0]) {
                    setBioFeedback('Please select the signed consent file (PDF/JPG/PNG, max 2 MB).', 'warning');
                    return;
                }
                var f = fileEl.files[0];
                if (f.size > 2097152) { setBioFeedback('Consent file exceeds 2 MB limit.', 'danger'); return; }
                var stage = (state.mode === 'claim') ? 'claim' : 'preauth';
                var qCode = (stage === 'claim') ? '100466' : '100024';
                var fd = new FormData();
                fd.append('file', f);
                fd.append('doc_code', 'CONSENT_FORM');
                fd.append('doc_title', 'PMJAY Authentication Consent (' + qCode + ')');
                fd.append('doc_label', 'PMJAY Authentication Consent (' + qCode + ')');
                fd.append('stage', stage);
                btnConsentUp.disabled = true;
                try {
                    var res = await apiRequest(CASE_API_BASE + '/' + encodeURIComponent(state.caseId) + '/documents/upload', {
                        method: 'POST',
                        body: fd
                    });
                    if (Array.isArray(res.documents)) { state.documents = res.documents; renderDocumentsTable(); }
                    else if (res.document) { state.documents.push(res.document); renderDocumentsTable(); }
                    var chip = document.getElementById('nhcxBioStatusChip');
                    if (chip) { chip.className = 'badge bg-success'; chip.textContent = 'Signed Consent (' + qCode + ') Attached'; }
                    setBioFeedback('Signed PMJAY Consent (' + qCode + ') uploaded and attached to case.', 'success');
                    fileEl.value = '';
                } catch (err) {
                    setBioFeedback((err && err.message) ? err.message : 'Unable to upload consent file.', 'danger');
                } finally {
                    btnConsentUp.disabled = false;
                }
            });
        }
    })();

    // ---- Public Entrypoint ----
    window.openNhcxWizard = async function (caseId, mode, rowFallback) {
        if (!caseId) return;
        state.caseId = caseId;
        state.mode = (['preauth', 'enhancement', 'query_reply', 'claim'].indexOf(mode) !== -1) ? mode : 'preauth';
        state.step = 1;
        state.preauthVerified = false;
        state.kycTxnId = '';
        state.snapshot = null;
        state.packageCatalog = [];
        state.doctorsMaster = [];
        state.complaints = [];
        resetComplaintEditorMode();
        state.activeSuggestIdx = -1;
        state.pendingComplaintSnomed = '';
        state.procedures = [];
        state.documents = [];
        state.dynamicForms = [];
        state.allStageForms = [];
        state.showAllStageForms = false;
        state.dynamicFormValues = {};

        applyModeVisibility();
        setModalAlert('');
        setKycFeedback('');
        setDocFeedback('');
        document.getElementById('nhcxKycPanel').classList.add('d-none');
        document.getElementById('nhcxKycGuardAlert').classList.add('d-none');
        document.getElementById('nhcxKycOtpVerifyBox').classList.add('d-none');
        document.getElementById('nhcxKycSearchResults').classList.add('d-none');
        var predetBox = document.getElementById('nhcxPredetResultBox');
        if (predetBox) {
            predetBox.className = 'd-none mt-2';
            predetBox.innerHTML = '';
        }
        var fhirPickerPanel = document.getElementById('nhcxFhirPickerPanel');
        if (fhirPickerPanel) {
            fhirPickerPanel.classList.add('d-none');
        }
        state.preauthLocked = (state.mode === 'claim');
        state.availableFhirRecords = [];

        document.getElementById('nhcxWizardLoader').classList.remove('d-none');
        document.getElementById('nhcxWizardContent').classList.add('d-none');

        if (!modalInstance && window.bootstrap && window.bootstrap.Modal) {
            modalInstance = new window.bootstrap.Modal(modalEl);
        }
        if (modalInstance) {
            modalInstance.show();
        }

        try {
            var results = await Promise.all([
                apiRequest(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/snapshot', { method: 'GET' }),
                ensureHmisDoctorsLoaded()
            ]);
            var data = results[0];
            populateFromSnapshot(data, rowFallback || null);
            document.getElementById('nhcxWizardLoader').classList.add('d-none');
            document.getElementById('nhcxWizardContent').classList.remove('d-none');
            goToStep(1);
            var snapObj = state.snapshot || {};
            var lastPayerErr = String(
                snapObj.latest_error ||
                (snapObj.claim && snapObj.claim.error_message) ||
                (snapObj.preauth && snapObj.preauth.error_message) ||
                snapObj.error_message ||
                ''
            ).trim();
            if (lastPayerErr) {
                setModalAlert('Last Payer Response / Error: ' + lastPayerErr, 'warning');
            }
        } catch (err) {
            document.getElementById('nhcxWizardLoader').classList.add('d-none');
            setModalAlert(err.message || 'Unable to load case snapshot.', 'danger');
        }
    };
})();
</script>
