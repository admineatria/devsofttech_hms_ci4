<?php
/**
 * Partial: "Create / Find ABHA Record" (ABDM M1 Aadhaar enrolment & retrieval) modal.
 *
 * Implements the unified 5-step wizard compliant with ABDM M1 Functional Specifications:
 *   Step 1: Aadhaar + Communication Mobile + Consent (CRT_ABHA_101, 102, 104 / VRFY_ABHA_401)
 *   Step 2: Aadhaar OTP verification (CRT_ABHA_105, 106, 107 / VRFY_ABHA_402, 403, 404, 405)
 *   Step 3: Communication Mobile OTP (only when communication mobile differs from Aadhaar mobile - CRT_ABHA_109)
 *   Step 4: ABHA Address selection/custom creation (CRT_ABHA_112)
 *   Step 5: ABHA Profile, Official Card & HIMS linking (CRT_ABHA_113, 114, 115 / TAGGING_UNIQUEPATIENTID_UNIQUEABHANUMBER)
 *
 * Include once per page:  <?= view('partials/abha_create_modal') ?>
 * Then call: window.AbhaCreateModal.open(function (profile) { ... }, prefillMobile, prefillName);
 */
$healthcareWorkerName = 'Healthcare Worker';
if (function_exists('auth') && auth()->loggedIn()) {
    $u = auth()->user();
    $healthcareWorkerName = $u->username ?? 'Healthcare Worker';
    if ($u && !empty($u->id)) {
        try {
            $db = \Config\Database::connect();
            $tables = config('Auth')->tables ?? [];
            $identitiesTable = $tables['identities'] ?? 'auth_identities';
            if ($db && $db->tableExists($identitiesTable)) {
                $row = $db->table($identitiesTable)
                    ->where('user_id', $u->id)
                    ->where('type', 'email_password')
                    ->get()
                    ->getRowArray();
                if (!empty($row['extra'])) {
                    $extra = json_decode($row['extra'], true);
                    if (!empty($extra['full_name'])) {
                        $healthcareWorkerName = trim($extra['full_name']);
                    }
                }
            }
        } catch (\Throwable $e) {}
    }
}
?>
<style>
    .abha-create-modal .modal-content { border:0; border-radius:12px; overflow:hidden; }
    .abha-create-modal .modal-header { border-bottom:1px solid #e5eaf1; padding:18px 22px; }
    .abha-create-modal .modal-body { padding:22px; }
    .abha-create-steps { display:flex; justify-content:center; align-items:center; margin-bottom:24px; gap:4px; flex-wrap:wrap; }
    .abha-create-step { display:flex; align-items:center; color:#8792a3; font-size:13px; font-weight:500; }
    .abha-create-step:not(:last-child)::after { content:""; width:34px; height:2px; background:#dce3ec; margin:0 8px; }
    .abha-create-step.done:not(:last-child)::after { background:#356cf4; }
    .abha-create-step span { width:30px; height:30px; display:grid; place-items:center; border-radius:50%; background:#eef2f6; font-weight:700; font-size:14px; }
    .abha-create-step.active span { color:#1748ce; background:#fff; border:2px solid #356cf4; box-shadow:0 0 0 4px #edf2ff; }
    .abha-create-step.done span { color:#fff; background:#356cf4; }
    .abha-create-consent { max-height:210px; overflow-y:auto; border:1px dashed #d4dbe6; border-radius:8px; padding:12px; background:#fbfcfe; transition: border-color .15s ease-in-out; }
    .abha-create-consent.border-danger { border-color:#dc3545 !important; border-style:solid !important; }
    #abhaCreateConsentAgreeWrap { transition: all .15s ease-in-out; }
    #abhaCreateConsentAgreeWrap.border-danger { border-color:#dc3545 !important; background-color:#fff5f5 !important; }
    .abha-declaration-card { background:#fbfcfe; border:1px solid #dce3ec; border-radius:8px; padding:10px 14px; margin-top:10px; transition:border-color .15s ease-in-out, background-color .15s ease-in-out; }
    .abha-declaration-card.border-danger { border-color:#dc3545 !important; background-color:#fff5f5 !important; }
    .abha-create-address { display:block; border:1px solid #dce3ec; border-radius:8px; padding:11px 14px; cursor:pointer; font-family:ui-monospace,SFMono-Regular,Menlo,monospace; }
    .abha-create-address:has(input:checked) { border-color:#356cf4; background:#edf2ff; box-shadow:0 0 0 1px #356cf4; }
    .abha-profile-list { margin:0; }
    .abha-profile-list>div { display:grid; grid-template-columns:150px minmax(0,1fr); gap:14px; padding:10px 0; border-bottom:1px solid #edf0f4; }
    .abha-profile-list dt { color:#6b7688; font-weight:500; }
    .abha-profile-list dd { margin:0; text-align:right; font-weight:600; overflow-wrap:anywhere; }
    .abha-card-preview { min-height:230px; display:grid; place-items:center; border:1px solid #dce3ec; background:#f8fafc; border-radius:8px; padding:10px; }
    .abha-card-preview img { max-width:100%; max-height:360px; object-fit:contain; }
    .abha-policy-card { background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; }
    @media (max-width:575.98px) {
        .abha-create-modal .modal-body{padding:16px}
        .abha-create-step:not(:last-child)::after{width:16px}
        .abha-profile-list>div{grid-template-columns:110px minmax(0,1fr)}
    }
</style>

<div class="modal fade abha-create-modal" id="abhaCreateModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-vcard text-primary me-2"></i>Create / Find ABHA Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="abha-create-steps" aria-label="ABHA creation progress">
                    <div class="abha-create-step active" data-step="1"><span>1</span><small class="d-none d-md-inline ms-1">Aadhaar Details</small></div>
                    <div class="abha-create-step" data-step="2"><span>2</span><small class="d-none d-md-inline ms-1">Aadhaar OTP</small></div>
                    <div class="abha-create-step" data-step="3"><span>3</span><small class="d-none d-md-inline ms-1">Mobile OTP</small></div>
                    <div class="abha-create-step" data-step="4"><span>4</span><small class="d-none d-md-inline ms-1">ABHA Address</small></div>
                    <div class="abha-create-step" data-step="5"><span>5</span><small class="d-none d-md-inline ms-1">ABHA Profile</small></div>
                </div>
                <div id="abhaCreateAlert"></div>

                <!-- Step 1: Aadhaar + communication mobile + consent -->
                <section id="abhaCreateStep1">
                    <div class="text-center mb-3">
                        <i class="bi bi-fingerprint text-primary" style="font-size:2.2rem"></i>
                        <h6 class="mt-2 mb-1">Enter Aadhaar &amp; Communication Details</h6>
                        <div class="text-muted small">Enter the 12-digit Aadhaar number and the mobile number for ABHA communication.</div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="abhaCreateAadhaar">Aadhaar Number <span class="text-danger">*</span></label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text"><i class="bi bi-person-vcard"></i></span>
                                <input type="password" class="form-control" id="abhaCreateAadhaar" maxlength="14" inputmode="numeric" autocomplete="off" placeholder="0000 0000 0000">
                                <button class="btn btn-outline-secondary" type="button" id="abhaCreateAadhaarToggle" aria-label="Show Aadhaar"><i class="bi bi-eye"></i></button>
                            </div>
                            <div class="form-text"><i class="bi bi-lock-fill me-1"></i>Aadhaar is encrypted before transmission and never stored in HMS.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="abhaCreateMobile">Mobile Number (For ABHA Communication) <span class="text-danger">*</span></label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text"><i class="bi bi-phone"></i></span>
                                <input type="text" class="form-control" id="abhaCreateMobile" maxlength="10" inputmode="numeric" autocomplete="tel" placeholder="10-digit mobile">
                            </div>
                            <div class="form-text">Required by ABDM enrolment. Used for all health record notifications.</div>
                        </div>
                    </div>

                    <div id="abhaCreateConsentSection" class="mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div class="fw-semibold text-decoration-underline small">Consent Language (ABDM / UIDAI)</div>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="abhaCreateSelectAllConsent">Select All</button>
                        </div>
                        <div class="abha-create-consent" id="abhaCreateConsentWrap">
                            <div class="small text-muted mb-2">I hereby declare that:</div>
                            <div class="form-check mt-2">
                                <input class="form-check-input abha-consent-chk" type="checkbox" id="abhaCreateConsent1">
                                <label class="form-check-label small" for="abhaCreateConsent1">
                                    I am voluntarily sharing my Aadhaar Number / Virtual ID issued by the Unique Identification Authority of India (&quot;UIDAI&quot;), and my demographic information for the purpose of creating an Ayushman Bharat Health Account number (&quot;ABHA number&quot;) and Ayushman Bharat Health Account address (&quot;ABHA Address&quot;). I authorize NHA to use my Aadhaar number / Virtual ID for performing Aadhaar based authentication with UIDAI as per the provisions of the Aadhaar (Targeted Delivery of Financial and other Subsidies, Benefits and Services) Act, 2016 for the aforesaid purpose.
                                </label>
                            </div>
                            <div class="form-check mt-2">
                                <input class="form-check-input abha-consent-chk" type="checkbox" id="abhaCreateConsent2">
                                <label class="form-check-label small" for="abhaCreateConsent2">
                                    I consent to usage of my ABHA address and ABHA number for linking of my legacy (past) government health records and those which will be generated during this encounter.
                                </label>
                            </div>
                            <div class="form-check mt-2">
                                <input class="form-check-input abha-consent-chk" type="checkbox" id="abhaCreateConsent3">
                                <label class="form-check-label small" for="abhaCreateConsent3">
                                    I authorize the sharing of all my health records with healthcare provider(s) for the purpose of providing healthcare services to me during this encounter.
                                </label>
                            </div>
                            <div class="form-check mt-2">
                                <input class="form-check-input abha-consent-chk" type="checkbox" id="abhaCreateConsent4">
                                <label class="form-check-label small" for="abhaCreateConsent4">
                                    I confirm that I have duly informed and explained to the beneficiary the contents of the consent for the aforementioned purposes.
                                </label>
                            </div>
                        </div>

                        <!-- Primary 'I Agree' master checkbox as per ABDM M1 CRT_ABHA_102 -->
                        <div class="p-2 px-3 border rounded bg-white mt-2 shadow-sm d-flex align-items-center" id="abhaCreateConsentAgreeWrap">
                            <input class="form-check-input me-2 mt-0" type="checkbox" id="abhaCreateConsentAgree" style="width:1.25rem; height:1.25rem; cursor:pointer;">
                            <label class="form-check-label fw-bold text-dark mb-0" for="abhaCreateConsentAgree" style="cursor:pointer;">
                                I Agree &mdash; I have read and agree to all consent declarations for Aadhaar authentication and ABHA creation <span class="text-danger">*</span>
                            </label>
                        </div>

                        <!-- ABDM M1 Declarations: Healthcare Worker & Beneficiary Name (Image 3) -->
                        <div class="abha-declaration-card" id="abhaCreateDeclarationWrap">
                            <div class="form-check d-flex align-items-start" id="abhaCreateHcwConsentWrap">
                                <input class="form-check-input me-2 mt-1 flex-shrink-0" type="checkbox" id="abhaCreateHcwConsent" style="cursor:pointer;">
                                <label class="form-check-label small text-dark mb-0" for="abhaCreateHcwConsent" style="cursor:pointer;">
                                    I, the healthcare worker, <strong id="abhaCreateHcwName"><?= esc($healthcareWorkerName) ?></strong>, confirm that I have duly informed and explained the beneficiary the contents of consent for the aforementioned purposes.
                                </label>
                            </div>
                            <div class="form-check mt-2 d-flex align-items-center flex-wrap" id="abhaCreateBeneficiaryConsentWrap">
                                <input class="form-check-input me-2 flex-shrink-0" type="checkbox" id="abhaCreateBeneficiaryConsent" style="cursor:pointer;">
                                <label class="form-check-label small text-dark mb-0" for="abhaCreateBeneficiaryConsent" style="cursor:pointer;">
                                    I, <input type="text" class="form-control form-control-sm d-inline-block mx-1 fw-bold" id="abhaCreateBeneficiaryName" placeholder="Enter beneficiary name" autocomplete="name" style="width:170px; display:inline-block; vertical-align:middle; height:30px;" required> have been explained about the consent as stated above and hereby provide my consent for the aforementioned purposes. <span class="text-danger">*</span>
                                </label>
                            </div>
                        </div>

                        <div class="text-danger small mt-1 d-none" id="abhaCreateConsentError">
                            <i class="bi bi-exclamation-circle-fill me-1"></i><span id="abhaCreateConsentErrorText">Consent is mandatory. Please enter beneficiary name and agree to all consent declarations.</span>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    </div>

                    <!-- ABDM M1 Authentication Method Selector (OTP / Fingerprint MFS110 / Face Webcam) -->
                    <div class="mt-3 p-3 border rounded bg-light" id="abhaCreateAuthMethodBox">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <span class="fw-semibold small text-dark"><i class="bi bi-shield-lock text-primary me-1"></i>Authenticate Aadhaar Via (ABDM M1)</span>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span id="abhaCreateEnvBadge" class="badge bg-secondary d-none" style="font-size:0.75rem;">Checking Mode...</span>
                                <span id="abhaCreateMfsBadge" class="badge bg-secondary d-none" style="font-size:0.75rem;">Checking MFS110...</span>
                            </div>
                        </div>
                        <div class="btn-group w-100 mb-3" role="group" aria-label="ABHA Creation Auth Method">
                            <input type="radio" class="btn-check" name="abhaCreateAuthMode" id="abhaCreateModeOtp" value="OTP" checked autocomplete="off">
                            <label class="btn btn-outline-primary" for="abhaCreateModeOtp"><i class="bi bi-chat-dots me-1"></i>Aadhaar OTP</label>

                            <input type="radio" class="btn-check" name="abhaCreateAuthMode" id="abhaCreateModeFp" value="FINGERPRINT" autocomplete="off">
                            <label class="btn btn-outline-primary" for="abhaCreateModeFp"><i class="bi bi-fingerprint me-1"></i>Fingerprint (MFS110)</label>

                            <input type="radio" class="btn-check" name="abhaCreateAuthMode" id="abhaCreateModeFace" value="FACE" autocomplete="off">
                            <label class="btn btn-outline-primary" for="abhaCreateModeFace"><i class="bi bi-camera-video me-1"></i>Face (Webcam)</label>
                        </div>

                        <!-- Mode 1: OTP Action -->
                        <div id="abhaCreateOtpActionWrap" class="d-flex justify-content-end">
                            <button type="button" class="btn btn-primary" id="abhaCreateSendOtpBtn"><i class="bi bi-send me-1"></i>Send OTP</button>
                        </div>

                        <!-- Mode 2: Fingerprint (MFS110 L1) Action -->
                        <div id="abhaCreateFpActionWrap" class="d-none">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="small text-muted" id="abhaCreateFpHint">
                                    <i class="bi bi-info-circle me-1"></i>Capture Aadhaar fingerprint using Mantra MFS110 L1 RD Service (<code>127.0.0.1:11100</code>).
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <select id="abhaCreateRdEnvSelect" class="form-select form-select-sm" style="width:auto;" title="Override Mantra RD Service env (optional troubleshooting)">
                                        <option value="AUTO" selected>RD Env: Auto</option>
                                        <option value="PP">PP (Sandbox)</option>
                                        <option value="P">P (Live)</option>
                                    </select>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="abhaCreateRecheckMfsBtn"><i class="bi bi-arrow-clockwise me-1"></i>Check MFS110</button>
                                    <button type="button" class="btn btn-primary" id="abhaCreateScanFpBtn"><i class="bi bi-fingerprint me-1"></i>Scan Finger &amp; Create ABHA</button>
                                </div>
                            </div>
                        </div>

                        <!-- Mode 3: Face (PC Webcam) Action -->
                        <div id="abhaCreateFaceActionWrap" class="d-none">
                            <div id="abhaCreateFacePreviewWrap" class="d-none mb-2 text-center">
                                <div style="position:relative;max-width:420px;aspect-ratio:4/3;background:#0f172a;border-radius:8px;overflow:hidden;margin:0 auto;border:2px solid #cbd5e1;">
                                    <video id="abhaCreateFaceVideo" autoplay playsinline muted style="width:100%;height:100%;object-fit:cover;display:block;"></video>
                                    <canvas id="abhaCreateFaceCanvas" class="d-none" width="640" height="480" style="width:100%;height:100%;object-fit:cover;display:block;"></canvas>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap justify-content-end gap-2">
                                <button type="button" class="btn btn-outline-primary" id="abhaCreateStartCamBtn"><i class="bi bi-camera-video me-1"></i>Start Webcam</button>
                                <button type="button" class="btn btn-primary d-none" id="abhaCreateCaptureFaceBtn"><i class="bi bi-camera me-1"></i>Capture Photo</button>
                                <button type="button" class="btn btn-outline-secondary d-none" id="abhaCreateRetakeFaceBtn"><i class="bi bi-arrow-counterclockwise me-1"></i>Retake</button>
                                <button type="button" class="btn btn-success d-none" id="abhaCreateSubmitFaceBtn"><i class="bi bi-shield-check me-1"></i>Verify Face &amp; Create ABHA</button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Step 2: Aadhaar Authentication & Communication Mobile (ABDM Image 3) -->
                <section id="abhaCreateStep2" class="d-none">
                    <div class="text-center mb-3">
                        <i class="bi bi-chat-dots-fill text-success" style="font-size:2.2rem"></i>
                        <h6 class="mt-2 mb-1">Confirm OTP (Aadhaar Authentication)</h6>
                        <div class="text-muted small" id="abhaCreateOtpHint">OTP sent to mobile number linked with Aadhaar.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="abhaCreateOtp">Aadhaar OTP <span class="text-danger">*</span></label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="bi bi-key"></i></span>
                            <input type="text" class="form-control text-center fw-bold fs-4" id="abhaCreateOtp" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="&bull; &bull; &bull; &bull; &bull; &bull;" style="letter-spacing: 0.3em;">
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2">
                            <button type="button" class="btn btn-link px-0 text-decoration-none small" id="abhaCreateResendBtn" disabled>Didn't receive OTP? Resend OTP</button>
                            <button type="button" class="btn btn-link px-0 text-secondary text-decoration-none small" id="abhaCreateChangeAadhaarBtn">&larr; Change Aadhaar</button>
                        </div>
                    </div>

                    <!-- Communication Mobile as per ABDM Process Image 3 -->
                    <div class="p-3 bg-light rounded border mb-3">
                        <label class="form-label fw-semibold mb-1" for="abhaCreateStep2Mobile">Mobile number <span class="text-danger">*</span></label>
                        <div class="input-group input-group-lg bg-white">
                            <span class="input-group-text bg-white fw-bold text-muted border-end-0">+91</span>
                            <input type="text" class="form-control border-start-0 border-end-0 fw-semibold" id="abhaCreateStep2Mobile" maxlength="10" inputmode="numeric" placeholder="10-digit mobile number">
                            <span class="input-group-text bg-white border-start-0 text-success" title="Verified format"><i class="bi bi-check-circle-fill"></i></span>
                        </div>
                        <div class="form-text text-muted mt-2 small lh-sm">
                            <i class="bi bi-info-circle text-primary me-1"></i>It is preferable to use your Aadhaar-linked mobile number. If you choose to use a different mobile number, it will need to be validated again and will be used for all communication related to ABHA.
                        </div>
                    </div>

                    <div class="d-flex justify-content-end align-items-center mt-3">
                        <button type="button" class="btn btn-primary btn-lg px-4" id="abhaCreateVerifyOtpBtn"><i class="bi bi-arrow-right-circle me-1"></i>Next</button>
                    </div>
                </section>

                <!-- Step 3: Communication Mobile OTP Authentication (ABDM Image 4) -->
                <section id="abhaCreateStep3" class="d-none">
                    <div class="text-center mb-3">
                        <div class="d-inline-flex align-items-center justify-content-center rounded bg-primary-subtle text-primary p-3 mb-2" style="width: 58px; height: 58px;">
                            <i class="bi bi-phone-fill fs-2 text-primary"></i>
                        </div>
                        <h5 class="fw-bold mb-1">OTP Authentication</h5>
                        <div class="text-muted small" id="abhaCreateMobileHint">OTP sent to mobile number ending with ******8717</div>
                    </div>

                    <div class="card p-3 border-0 bg-light mb-3">
                        <div class="small text-muted mb-2 text-center">
                            Aadhaar verified. Since your communication mobile is different, please validate it to receive all ABHA communications.
                        </div>
                        <label class="form-label fw-semibold text-center d-block mb-2" for="abhaCreateMobileOtp">Please enter OTP</label>
                        <div class="input-group input-group-lg mx-auto" style="max-width: 320px;">
                            <span class="input-group-text bg-white"><i class="bi bi-key-fill text-warning"></i></span>
                            <input type="text" class="form-control text-center fw-bold fs-4 bg-white" id="abhaCreateMobileOtp" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="&bull; &bull; &bull; &bull; &bull; &bull;" style="letter-spacing: 0.3em;">
                        </div>
                        <div class="text-center mt-2">
                            <button type="button" class="btn btn-link px-0 text-decoration-none small" id="abhaCreateMobileResendBtn" disabled>Didn't receive OTP? Resend OTP</button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end align-items-center mt-3">
                        <button type="button" class="btn btn-warning text-white fw-bold px-4" id="abhaCreateVerifyMobileBtn" style="background-color: #f05a28; border-color: #f05a28;"><i class="bi bi-check2-circle me-1"></i>Validate</button>
                    </div>
                </section>

                <!-- Step 4: Choose / Create ABHA Address -->
                <section id="abhaCreateStep4" class="d-none">
                    <div class="text-center mb-3">
                        <i class="bi bi-at text-warning" style="font-size:2.2rem"></i>
                        <h6 class="mt-2 mb-1">Choose Your ABHA Address</h6>
                        <div class="text-muted small">Select a suggested ABHA address or enter a custom one. This is your digital health identifier.</div>
                    </div>
                    <div id="abhaCreateAddressAlert"></div>

                    <!-- Suggested Addresses -->
                    <label class="form-label fw-semibold mb-2"><i class="bi bi-stars text-warning me-1"></i>Suggested ABHA Addresses</label>
                    <div id="abhaCreateAddressList" class="d-grid gap-2 mb-3"></div>

                    <div class="text-center my-2">
                        <button type="button" class="btn btn-link text-decoration-none" id="abhaCreateCustomToggle">
                            <i class="bi bi-pencil-square me-1"></i>Use a custom address instead &rarr;
                        </button>
                    </div>

                    <!-- Custom Address Wrap -->
                    <div id="abhaCreateCustomWrap" class="d-none mb-3">
                        <label class="form-label fw-semibold" for="abhaCreateCustomAddress">Custom ABHA Address</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="bi bi-at"></i></span>
                            <input type="text" class="form-control" id="abhaCreateCustomAddress" placeholder="username" autocomplete="off">
                            <span class="input-group-text text-muted">@sbx</span>
                        </div>
                        <div class="abha-policy-card p-3 mt-2">
                            <div class="fw-semibold small text-dark mb-1"><i class="bi bi-shield-check text-primary me-1"></i>ABDM ABHA Address Policy &amp; Rules:</div>
                            <ul class="small text-muted mb-0 ps-3">
                                <li>Length must be between <strong>8 and 18 characters</strong></li>
                                <li>Special characters allowed: at most <strong>1 dot (.)</strong> and/or <strong>1 underscore (_)</strong></li>
                                <li>Dot and underscore must be in between (not at the beginning or at the end)</li>
                                <li>Alphanumeric: letters and numbers only</li>
                            </ul>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn btn-outline-secondary" id="abhaCreateAddressBackBtn"><i class="bi bi-arrow-left me-1"></i>Back</button>
                        <button type="button" class="btn btn-primary" id="abhaCreateConfirmAddressBtn"><i class="bi bi-check2-circle me-1"></i>Confirm Address &amp; Create ABHA</button>
                    </div>
                </section>

                <!-- Step 5: ABHA Profile & Official Card -->
                <section id="abhaCreateStep5" class="d-none">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <img id="abhaCreatePhoto" class="rounded d-none" alt="ABHA profile" style="width:76px;height:76px;object-fit:cover">
                                <div>
                                    <span class="badge bg-success-subtle text-success mb-1" id="abhaCreateBadgeWrap">
                                        <i class="bi bi-patch-check-fill me-1"></i><span id="abhaCreateStatusText">ABHA Ready</span>
                                    </span>
                                    <h4 class="mb-0" id="abhaCreateProfileName"></h4>
                                    <div class="text-muted" id="abhaCreateProfileAddress"></div>
                                </div>
                            </div>
                            <dl class="abha-profile-list">
                                <div><dt>ABHA Number</dt><dd id="abhaCreateProfileNumber">-</dd></div>
                                <div><dt>ABHA Address</dt><dd id="abhaCreateProfileId">-</dd></div>
                                <div><dt>Full Name</dt><dd id="abhaCreateProfileFullName">-</dd></div>
                                <div><dt>Date of Birth</dt><dd id="abhaCreateProfileDob">-</dd></div>
                                <div><dt>Gender</dt><dd id="abhaCreateProfileGender">-</dd></div>
                                <div><dt>Mobile</dt><dd id="abhaCreateProfileMobile">-</dd></div>
                                <div><dt>Address</dt><dd id="abhaCreateProfileFullAddress">-</dd></div>
                            </dl>
                        </div>
                        <div class="col-lg-6">
                            <div class="abha-card-preview" id="abhaCreateCardWrap">
                                <div class="text-center text-muted"><i class="bi bi-card-image fs-1 d-block mb-2"></i><span>Official ABHA card preview.</span></div>
                            </div>
                            <a class="btn btn-outline-primary w-100 mt-2 d-none" id="abhaCreateDownloadCard" download="ABHA-card"><i class="bi bi-download me-1"></i>Download ABHA Card</a>
                            <button type="button" class="btn btn-success w-100 mt-2" id="abhaCreateRegisterBtn"><i class="bi bi-person-check me-1"></i>Register / Link Patient in HMS</button>
                            <button type="button" class="btn btn-outline-primary w-100 mt-2" id="abhaCreateChooseAddressBtn"><i class="bi bi-at me-1"></i>Change / Create Custom ABHA Address</button>
                            <div class="form-text mt-2"><i class="bi bi-info-circle me-1"></i>Click <strong>Register / Link Patient</strong> to connect this ABHA to a patient record in HMS.</div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>

<!-- Modal: ABHA Account Exist Dialog (ABDM Image 5) -->
<div class="modal fade" id="abhaAccountExistModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" style="z-index: 1070;">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content text-center p-4 border-0 shadow-lg" style="border-radius: 16px;">
            <div class="mb-3">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 68px; height: 68px; background-color: #fef0ea; color: #f05a28; font-size: 36px; font-weight: bold; border: 2px solid #fed7c7;">
                    !
                </div>
            </div>
            <h4 class="fw-bold mb-2" style="color: #f05a28;">ABHA Account Exist</h4>
            <p class="text-secondary mb-4 px-2" id="abhaAccountExistMessage" style="font-size: 15px; line-height: 1.5;">
                We have found an ABHA <span class="fw-bold text-dark" id="abhaAccountExistNumber">xx-xxxx-xxxx-XXXX</span> against the Aadhaar number provided by you.
            </p>
            <div>
                <button type="button" class="btn btn-lg w-100 text-white fw-semibold" id="abhaAccountExistViewBtn" style="background-color: #d45113; border-color: #d45113; border-radius: 8px;">
                    View Profile
                </button>
            </div>
        </div>
    </div>
</div>

<script>
window.AbhaCreateModal = (function () {
    'use strict';

    var modal;
    var existModal = null;
    var onCompleted = null;
    var createTxnId = '';
    var mobileTxnId = '';
    var communicationMobile = '';
    var createdProfile = null;
    var resendTimer = null;
    var resendRemaining = 0;
    var mobileResendTimer = null;
    var mobileResendRemaining = 0;
    var aadhaarResendCount = 0;
    var mobileResendCount = 0;
    var createRdBaseUrl = 'http://127.0.0.1:11100';
    var createFaceStream = null;
    var createFaceDataUrl = '';
    var DEFAULT_CREATE_WADH_EKYC_FP = 'RZ+k4w9ySTzOibQdDHPzCFqrKScZ74b3EibKYy1WyGw=';
    var DEFAULT_CREATE_F_TYPE = '2';
    var createGatewayStatus = {
        mode: 'live',
        is_test_mode: false,
        rd_service_env: 'P',
        biometric_config: { f_type: DEFAULT_CREATE_F_TYPE, wadh_ekyc_fp: DEFAULT_CREATE_WADH_EKYC_FP },
        loaded: false
    };
    var CREATE_GATEWAY_STATUS_URL = '<?= base_url('abdm/m1/gateway-status') ?>';

    function getCreateRdEnv() {
        var manual = ($('#abhaCreateRdEnvSelect').val() || 'AUTO').toUpperCase();
        if (manual === 'PP' || manual === 'P') {
            return manual;
        }
        return createGatewayStatus.rd_service_env || (createGatewayStatus.mode === 'test' ? 'PP' : 'P');
    }

    function getCreateFType() {
        var ft = String((createGatewayStatus && createGatewayStatus.biometric_config && createGatewayStatus.biometric_config.f_type) || DEFAULT_CREATE_F_TYPE).trim();
        return (ft === '0' || ft === '1' || ft === '2') ? ft : DEFAULT_CREATE_F_TYPE;
    }

    function buildCreatePidOptions(rdEnv) {
        var envAttr = (rdEnv === 'PP' || rdEnv === 'S') ? rdEnv : 'P';
        var fType = getCreateFType();
        var wadh = (createGatewayStatus && createGatewayStatus.biometric_config && createGatewayStatus.biometric_config.wadh_ekyc_fp) || DEFAULT_CREATE_WADH_EKYC_FP;
        return '<PidOptions ver="1.0">' +
            '<Opts fCount="1" fType="' + fType + '" iCount="0" pCount="0" format="0" pidVer="2.0" timeout="20000" posh="UNKNOWN" env="' + envAttr + '" wadh="' + wadh + '" />' +
            '</PidOptions>';
    }

    function updateCreateEnvBadge() {
        var rdEnv = getCreateRdEnv();
        var manual = ($('#abhaCreateRdEnvSelect').val() || 'AUTO').toUpperCase();
        var isSandbox = (rdEnv === 'PP' || (manual === 'AUTO' && createGatewayStatus.mode === 'test'));
        var $b = $('#abhaCreateEnvBadge').removeClass('d-none bg-secondary bg-warning bg-success text-dark text-white');
        if (isSandbox) {
            $b.addClass('bg-warning text-dark').html('<i class="bi bi-flask me-1"></i>SANDBOX (env=' + escapeHtml(rdEnv) + ')');
        } else {
            $b.addClass('bg-success text-white').html('<i class="bi bi-broadcast me-1"></i>LIVE (env=' + escapeHtml(rdEnv) + ')');
        }
        var autoOpt = document.querySelector('#abhaCreateRdEnvSelect option[value="AUTO"]');
        if (autoOpt) {
            autoOpt.textContent = 'RD Env: Auto (' + (createGatewayStatus.rd_service_env || 'P') + ')';
        }
    }

    function fetchCreateGatewayStatus(force) {
        if (createGatewayStatus.loaded && !force) {
            updateCreateEnvBadge();
            return Promise.resolve(createGatewayStatus);
        }
        return fetch(CREATE_GATEWAY_STATUS_URL, {
            method: 'GET',
            cache: 'no-store',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (r) {
            return r.json().catch(function () { return {}; });
        }).then(function (data) {
            var mode = (data && data.mode === 'test') || (data && data.is_test_mode === true) ? 'test' : 'live';
            var rdEnv = (data && data.rd_service_env) ? String(data.rd_service_env).toUpperCase() : (mode === 'test' ? 'PP' : 'P');
            if (rdEnv !== 'PP' && rdEnv !== 'P' && rdEnv !== 'S') {
                rdEnv = mode === 'test' ? 'PP' : 'P';
            }
            var fType = String((data && data.biometric_config && data.biometric_config.f_type) || DEFAULT_CREATE_F_TYPE).trim();
            if (fType !== '0' && fType !== '1' && fType !== '2') fType = DEFAULT_CREATE_F_TYPE;
            var wadh = (data && data.biometric_config && data.biometric_config.wadh_ekyc_fp) || DEFAULT_CREATE_WADH_EKYC_FP;
            createGatewayStatus = { mode: mode, is_test_mode: mode === 'test', rd_service_env: rdEnv, biometric_config: { f_type: fType, wadh_ekyc_fp: wadh }, loaded: true };
            updateCreateEnvBadge();
            return createGatewayStatus;
        }).catch(function () {
            createGatewayStatus = { mode: 'live', is_test_mode: false, rd_service_env: 'P', biometric_config: { f_type: DEFAULT_CREATE_F_TYPE, wadh_ekyc_fp: DEFAULT_CREATE_WADH_EKYC_FP }, loaded: true };
            updateCreateEnvBadge();
            return createGatewayStatus;
        });
    }

    function csrf() {
        var input = document.querySelector('input[name="<?= csrf_token() ?>"]');
        return input ? input.value : '<?= csrf_hash() ?>';
    }
    function escapeHtml(value) { return $('<div>').text(value == null ? '' : String(value)).html(); }
    function apiMessage(response, fallback) {
        var raw = response && (response.error_text || response.message)
            ? String(response.error_text || response.message)
            : fallback;
        if (/Internal Server Error/i.test(raw)) {
            raw = 'ABDM server is temporarily unavailable';
        }
        if (/loginId/i.test(raw) && /invalid/i.test(raw)) {
            raw = 'Aadhaar Number is not valid. Valid 12-digit Aadhaar number is required.';
        }
        // Normalize 30 seconds OTP cooldown message to 60 seconds (ABDM M1)
        if (/30\s*seconds/i.test(raw)) {
            raw = raw.replace(/30\s*seconds/gi, '60 seconds');
        }
        // ABDM M1: Map incorrect OTP errors to clear message without raw error codes
        if (/UIDAI Error code/i.test(raw) || /ABDM-1204/i.test(raw) || /attempts.*exceeded/i.test(raw) || /invalid.*otp/i.test(raw) || /incorrect.*otp/i.test(raw) || /otp.*match/i.test(raw) || /otp.*expired/i.test(raw)) {
            if (/attempts.*exceeded/i.test(raw) || /403/.test(raw)) {
                raw = 'Incorrect OTP. Maximum number of attempts exceeded. Please generate a fresh OTP and try again.';
            } else {
                raw = 'Incorrect OTP';
            }
        }
        // Strip any residual (Bridge Request ID: ...) or error code traces
        raw = raw.replace(/\s*\(Bridge Request ID:[^)]*\)/gi, '').replace(/^ABDM-\d+\s*:\s*/i, '');
        if (/30\s*seconds/i.test(raw)) {
            raw = raw.replace(/30\s*seconds/gi, '60 seconds');
        }
        return escapeHtml(raw);
    }
    function validateVerhoeff(num) {
        num = digits(num);
        if (num.length !== 12 || num.charAt(0) === '0' || num.charAt(0) === '1') {
            return false;
        }
        var d = [
            [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
            [1, 2, 3, 4, 0, 6, 7, 8, 9, 5],
            [2, 3, 4, 0, 1, 7, 8, 9, 5, 6],
            [3, 4, 0, 1, 2, 8, 9, 5, 6, 7],
            [4, 0, 1, 2, 3, 9, 5, 6, 7, 8],
            [5, 9, 8, 7, 6, 0, 4, 3, 2, 1],
            [6, 5, 9, 8, 7, 1, 0, 4, 3, 2],
            [7, 6, 5, 9, 8, 2, 1, 0, 4, 3],
            [8, 7, 6, 5, 9, 3, 2, 1, 0, 4],
            [9, 8, 7, 6, 5, 4, 3, 2, 1, 0]
        ];
        var p = [
            [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
            [1, 5, 7, 6, 2, 8, 3, 0, 9, 4],
            [5, 8, 0, 3, 7, 9, 6, 1, 4, 2],
            [8, 9, 1, 6, 0, 4, 3, 5, 2, 7],
            [9, 4, 5, 3, 1, 2, 6, 8, 7, 0],
            [4, 2, 8, 6, 5, 7, 3, 9, 0, 1],
            [2, 7, 9, 3, 8, 0, 6, 4, 1, 5],
            [7, 0, 4, 6, 9, 1, 3, 2, 5, 8]
        ];
        var c = 0;
        var inverted = num.split('').reverse();
        for (var i = 0; i < inverted.length; i++) {
            c = d[c][p[i % 8][parseInt(inverted[i], 10)]];
        }
        return (c === 0);
    }
    function alertBox(type, message) {
        $('#abhaCreateAlert').html(message ? '<div class="alert alert-' + type + ' py-2">' + message + '</div>' : '');
    }
    function showStep(step) {
        $('#abhaCreateStep1,#abhaCreateStep2,#abhaCreateStep3,#abhaCreateStep4,#abhaCreateStep5').addClass('d-none');
        $('#abhaCreateStep' + step).removeClass('d-none');
        $('.abha-create-step').each(function () {
            var itemStep = Number($(this).data('step'));
            $(this).toggleClass('active', itemStep === step).toggleClass('done', itemStep < step);
        });
        alertBox('', '');
    }
    function stopTimers() {
        if (resendTimer) window.clearInterval(resendTimer);
        if (mobileResendTimer) window.clearInterval(mobileResendTimer);
        resendTimer = null;
        mobileResendTimer = null;
    }
    function startResendTimer(button, seconds) {
        resendRemaining = Math.max(60, Number(seconds) || 60);
        button.prop('disabled', true);
        function tick() {
            if (resendRemaining <= 0) {
                window.clearInterval(resendTimer);
                resendTimer = null;
                if (aadhaarResendCount < 2) {
                    var remaining = 2 - aadhaarResendCount;
                    button.prop('disabled', false).text('Resend OTP (' + remaining + ' left)');
                } else {
                    button.prop('disabled', true).text('Resend limit reached (max 2)');
                }
                return;
            }
            button.text('Resend OTP in ' + resendRemaining + 's');
            resendRemaining--;
        }
        if (resendTimer) window.clearInterval(resendTimer);
        tick();
        resendTimer = window.setInterval(tick, 1000);
    }
    function startMobileResendTimer(button) {
        mobileResendRemaining = 60;
        button.prop('disabled', true);
        function tick() {
            if (mobileResendRemaining <= 0) {
                window.clearInterval(mobileResendTimer);
                mobileResendTimer = null;
                if (mobileResendCount < 2) {
                    var remaining = 2 - mobileResendCount;
                    button.prop('disabled', false).text('Resend OTP (' + remaining + ' left)');
                } else {
                    button.prop('disabled', true).text('Resend limit reached (max 2)');
                }
                return;
            }
            button.text('Resend OTP in ' + mobileResendRemaining + 's');
            mobileResendRemaining--;
        }
        if (mobileResendTimer) window.clearInterval(mobileResendTimer);
        tick();
        mobileResendTimer = window.setInterval(tick, 1000);
    }
    function digits(value) { return String(value || '').replace(/\D/g, ''); }
    function maskMobile(value) {
        var mobile = digits(value);
        return mobile.length === 10 ? '******' + mobile.slice(-4) : mobile;
    }
    function genderText(value) {
        var gender = String(value || '').toUpperCase();
        if (gender === 'M' || gender === '1' || gender === 'MALE') return 'Male';
        if (gender === 'F' || gender === '2' || gender === 'FEMALE') return 'Female';
        if (gender === 'O' || gender === '3' || gender === 'OTHER') return 'Other';
        return gender || '-';
    }
    function formatAbha(value) { return String(value || '').replace(/(\d{2})(\d{4})(\d{4})(\d{4})/, '$1-$2-$3-$4'); }
    function extractDob(profile) {
        if (!profile) return '';
        var raw = profile.dob || profile.date_of_birth || profile.dateOfBirth || profile.birthDate || profile.birthdate || '';
        if (raw && raw !== '-') {
            raw = String(raw).trim();
            var m = raw.match(/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/);
            if (m) {
                return ('0' + m[3]).slice(-2) + '-' + ('0' + m[2]).slice(-2) + '-' + m[1];
            }
            var m2 = raw.match(/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/);
            if (m2) {
                return ('0' + m2[1]).slice(-2) + '-' + ('0' + m2[2]).slice(-2) + '-' + m2[3];
            }
            return raw;
        }
        var y = profile.yearOfBirth || profile.birthYear || profile.year_of_birth || '';
        var m = profile.monthOfBirth || profile.birthMonth || profile.month_of_birth || '';
        var d = profile.dayOfBirth || profile.birthDay || profile.day_of_birth || '';
        if (y && m && d) {
            return ('0' + d).slice(-2) + '-' + ('0' + m).slice(-2) + '-' + y;
        }
        if (y && m) {
            return ('0' + m).slice(-2) + '-' + y;
        }
        if (y) {
            return String(y);
        }
        return '';
    }
    function photoSrc(value) {
        if (!value) return '';
        return String(value).indexOf('data:') === 0 ? value : 'data:image/jpeg;base64,' + value;
    }
    function mergeProfile(baseProfile, response) {
        var merged = $.extend({}, baseProfile || {});
        $.each(response || {}, function(key, value) {
            if (value !== null && value !== undefined && value !== '') {
                merged[key] = value;
            }
        });
        return merged;
    }

    function sendAadhaarOtp(isResend) {
        var aadhaar = digits($('#abhaCreateAadhaar').val());
        var mobile = digits($('#abhaCreateMobile').val());
        var beneficiaryName = $.trim($('#abhaCreateBeneficiaryName').val());
        var totalConsent = $('.abha-consent-chk').length;
        var checkedConsent = $('.abha-consent-chk:checked').length;
        var isAllConsentChecked = (totalConsent > 0 && checkedConsent === totalConsent) || $('#abhaCreateConsentAgree').is(':checked');
        var isHcwConsentChecked = $('#abhaCreateHcwConsent').is(':checked');
        var isBeneficiaryConsentChecked = $('#abhaCreateBeneficiaryConsent').is(':checked');

        // Reset visual validation states
        $('#abhaCreateAadhaar').removeClass('is-invalid');
        $('#abhaCreateMobile').removeClass('is-invalid');
        $('#abhaCreateBeneficiaryName').removeClass('is-invalid');
        $('#abhaCreateConsentWrap').removeClass('border-danger');
        $('#abhaCreateConsentAgreeWrap').removeClass('border-danger');
        $('#abhaCreateDeclarationWrap').removeClass('border-danger');
        $('#abhaCreateHcwConsentWrap').removeClass('border-danger');
        $('#abhaCreateBeneficiaryConsentWrap').removeClass('border-danger');
        $('#abhaCreateConsentError').addClass('d-none');

        if (aadhaar.length !== 12 || !validateVerhoeff(aadhaar)) {
            $('#abhaCreateAadhaar').addClass('is-invalid').trigger('focus');
            alertBox('warning', 'Aadhaar Number is not valid. Valid 12-digit Aadhaar number is required.');
            return;
        }
        if (mobile.length !== 10 || !/^[6-9]\d{9}$/.test(mobile)) {
            $('#abhaCreateMobile').addClass('is-invalid').trigger('focus');
            alertBox('warning', 'Please enter a valid 10-digit mobile number for ABHA communication.');
            return;
        }
        if (beneficiaryName === '') {
            $('#abhaCreateBeneficiaryName').addClass('is-invalid').trigger('focus');
            $('#abhaCreateBeneficiaryConsentWrap').addClass('border-danger');
            $('#abhaCreateDeclarationWrap').addClass('border-danger');
            alertBox('warning', 'While creating an ABHA, the user is required to enter their name during the consent collection process.');
            return;
        }
        if (!isHcwConsentChecked) {
            $('#abhaCreateHcwConsentWrap').addClass('border-danger');
            $('#abhaCreateDeclarationWrap').addClass('border-danger');
            alertBox('warning', 'Please accept the healthcare worker consent declaration.');
            $('#abhaCreateHcwConsent').trigger('focus');
            return;
        }
        if (!isBeneficiaryConsentChecked) {
            $('#abhaCreateBeneficiaryConsentWrap').addClass('border-danger');
            $('#abhaCreateDeclarationWrap').addClass('border-danger');
            alertBox('warning', 'Please accept the beneficiary consent declaration.');
            $('#abhaCreateBeneficiaryConsent').trigger('focus');
            return;
        }
        if (!isAllConsentChecked) {
            $('#abhaCreateConsentWrap').addClass('border-danger');
            $('#abhaCreateConsentAgreeWrap').addClass('border-danger');
            $('#abhaCreateConsentError').removeClass('d-none');
            alertBox('warning', 'Consent is mandatory. Please review and check "I Agree" to all consent declarations before proceeding to the next step.');
            $('#abhaCreateConsentAgree').trigger('focus');
            return;
        }

        if (isResend === true) {
            if (aadhaarResendCount >= 2) {
                alertBox('warning', 'Maximum 2 resend attempts reached for Aadhaar OTP.');
                return;
            }
            aadhaarResendCount++;
        } else {
            aadhaarResendCount = 0;
        }

        communicationMobile = mobile;
        var button = $('#abhaCreateSendOtpBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Sending');
        $.post('<?= base_url('abha/create/initiate') ?>', {
            aadhaar: aadhaar,
            auth_type: 'aadhaar_otp',
            consent: 1,
            beneficiary_name: beneficiaryName,
            '<?= csrf_token() ?>': csrf()
        }, function (response) {
            button.prop('disabled', false).html('<i class="bi bi-send me-1"></i>Send OTP');
            if (!response || response.ok != 1) {
                alertBox('danger', apiMessage(response, 'Unable to send Aadhaar OTP.'));
                return;
            }
            createTxnId = response.txn_id || '';
            $('#abhaCreateOtp').val('');
            $('#abhaCreateStep2Mobile').val(communicationMobile);
            var destination = response.masked_mobile || ((response.message || '').match(/\*{2,}\d{4}/) || [''])[0] || '******XXXX';
            var promptMessage = 'OTP sent to mobile number ending with ' + destination;
            $('#abhaCreateOtpHint').text(promptMessage);
            showStep(2);
            startResendTimer($('#abhaCreateResendBtn'), 60);
            $('#abhaCreateOtp').trigger('focus');
        }, 'json').fail(function (xhr) {
            button.prop('disabled', false).html('<i class="bi bi-send me-1"></i>Send OTP');
            alertBox('danger', apiMessage(xhr.responseJSON, 'Unable to send Aadhaar OTP.'));
        });
    }

    function verifyAadhaarOtp() {
        var otp = digits($('#abhaCreateOtp').val());
        if (otp.length !== 6) {
            alertBox('warning', 'Enter the 6-digit Aadhaar OTP.');
            return;
        }

        var step2Mobile = digits($('#abhaCreateStep2Mobile').val());
        if (step2Mobile.length === 10) {
            communicationMobile = step2Mobile;
            $('#abhaCreateMobile').val(step2Mobile);
        } else if (step2Mobile.length > 0 && step2Mobile.length !== 10) {
            alertBox('warning', 'Please enter a valid 10-digit mobile number for ABHA communication.');
            $('#abhaCreateStep2Mobile').trigger('focus');
            return;
        }

        var button = $('#abhaCreateVerifyOtpBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Verifying');
        $.post('<?= base_url('abha/create/verify_otp') ?>', {
            txn_id: createTxnId,
            otp: otp,
            mobile: communicationMobile,
            '<?= csrf_token() ?>': csrf()
        }, function (response) {
            button.prop('disabled', false).html('<i class="bi bi-arrow-right-circle me-1"></i>Next');
            if (!response || response.ok != 1) {
                alertBox('danger', apiMessage(response, 'Invalid OTP - Please enter a valid OTP. Entered OTP is either expired or incorrect.'));
                return;
            }
            stopTimers();
            createdProfile = response;
            createTxnId = response.txn_id || createTxnId;

            // Check if communication mobile is different from Aadhaar-linked mobile (CRT_ABHA_109 & Image 3)
            var commMobileClean = digits(communicationMobile);
            var isCommMobileSame = response.is_comm_mobile_same;

            if (!isCommMobileSame && commMobileClean.length === 10) {
                // Must verify OTP on communication mobile before anything else (Image 4)
                requestMobileOtp(false);
                return;
            }

            // Communication mobile is same as Aadhaar-linked mobile:
            if (response.already_exists) {
                // Show Image 5 "ABHA Account Exist" popup dialog
                showAbhaAccountExistDialog(response);
                return;
            }

            // New ABHA with matching mobile -> proceed to Step 4 (ABHA Address)
            loadAddressSuggestions();
            alertBox('info', '<i class="bi bi-check-circle-fill me-1"></i>Aadhaar authentication successful. Please choose your ABHA address.');
        }, 'json').fail(function (xhr) {
            button.prop('disabled', false).html('<i class="bi bi-arrow-right-circle me-1"></i>Next');
            alertBox('danger', apiMessage(xhr.responseJSON, 'OTP verification failed.'));
        });
    }

    // -------------------------------------------------------------------------
    // ABDM M1 Biometric Enrolment (Fingerprint MFS110 L1 + PC Webcam Face)
    // -------------------------------------------------------------------------
    function validateCreateStep1Inputs() {
        var aadhaar = digits($('#abhaCreateAadhaar').val());
        var mobile = digits($('#abhaCreateMobile').val());
        var beneficiaryName = $.trim($('#abhaCreateBeneficiaryName').val());
        var totalConsent = $('.abha-consent-chk').length;
        var checkedConsent = $('.abha-consent-chk:checked').length;
        var isAllConsentChecked = (totalConsent > 0 && checkedConsent === totalConsent) || $('#abhaCreateConsentAgree').is(':checked');
        var isHcwConsentChecked = $('#abhaCreateHcwConsent').is(':checked');
        var isBeneficiaryConsentChecked = $('#abhaCreateBeneficiaryConsent').is(':checked');

        $('#abhaCreateAadhaar,#abhaCreateMobile,#abhaCreateBeneficiaryName').removeClass('is-invalid');
        $('#abhaCreateConsentWrap,#abhaCreateConsentAgreeWrap,#abhaCreateDeclarationWrap,#abhaCreateHcwConsentWrap,#abhaCreateBeneficiaryConsentWrap').removeClass('border-danger');
        $('#abhaCreateConsentError').addClass('d-none');

        if (aadhaar.length !== 12 || !validateVerhoeff(aadhaar)) {
            $('#abhaCreateAadhaar').addClass('is-invalid').trigger('focus');
            alertBox('warning', 'Aadhaar Number is not valid. Valid 12-digit Aadhaar number is required.');
            return null;
        }
        if (mobile.length !== 10 || !/^[6-9]\d{9}$/.test(mobile)) {
            $('#abhaCreateMobile').addClass('is-invalid').trigger('focus');
            alertBox('warning', 'Please enter a valid 10-digit mobile number for ABHA communication.');
            return null;
        }
        if (beneficiaryName === '') {
            $('#abhaCreateBeneficiaryName').addClass('is-invalid').trigger('focus');
            $('#abhaCreateBeneficiaryConsentWrap,#abhaCreateDeclarationWrap').addClass('border-danger');
            alertBox('warning', 'While creating an ABHA, the user is required to enter their name during the consent collection process.');
            return null;
        }
        if (!isHcwConsentChecked) {
            $('#abhaCreateHcwConsentWrap,#abhaCreateDeclarationWrap').addClass('border-danger');
            alertBox('warning', 'Please accept the healthcare worker consent declaration.');
            return null;
        }
        if (!isBeneficiaryConsentChecked) {
            $('#abhaCreateBeneficiaryConsentWrap,#abhaCreateDeclarationWrap').addClass('border-danger');
            alertBox('warning', 'Please accept the beneficiary consent declaration.');
            return null;
        }
        if (!isAllConsentChecked) {
            $('#abhaCreateConsentWrap,#abhaCreateConsentAgreeWrap').addClass('border-danger');
            $('#abhaCreateConsentError').removeClass('d-none');
            alertBox('warning', 'Consent is mandatory. Please review and check "I Agree" to all consent declarations before proceeding.');
            return null;
        }

        communicationMobile = mobile;
        return { aadhaar: aadhaar, mobile: mobile, beneficiaryName: beneficiaryName };
    }

    function createXhrRd(method, url, body, timeoutMs) {
        return new Promise(function (resolve, reject) {
            var xhr = new XMLHttpRequest();
            xhr.open(method, url, true);
            xhr.timeout = timeoutMs || 15000;
            xhr.onload = function () {
                if ((xhr.status >= 200 && xhr.status < 300) || (xhr.status === 0 && xhr.responseText)) {
                    resolve(xhr.responseText || '');
                } else {
                    reject(new Error('RD Service HTTP ' + (xhr.status || 0)));
                }
            };
            xhr.onerror = function () { reject(new Error('Unable to reach Mantra RD Service at ' + url)); };
            xhr.ontimeout = function () { reject(new Error('Mantra RD Service request timed out.')); };
            try {
                if (body !== null && body !== undefined) xhr.send(body);
                else xhr.send();
            } catch (e) { reject(e); }
        });
    }

    function checkCreateMfsDevice() {
        var $b = $('#abhaCreateMfsBadge').removeClass('d-none bg-success bg-warning text-dark').addClass('bg-secondary text-white')
            .html('<span class="spinner-border spinner-border-sm me-1"></span>Checking MFS110...');
        return createXhrRd('DEVICEINFO', 'http://127.0.0.1:11100/rd/info', null, 5000)
            .then(function (xml) {
                createRdBaseUrl = 'http://127.0.0.1:11100';
                var doc = new DOMParser().parseFromString(xml, 'text/xml');
                var dev = doc.querySelector('DeviceInfo');
                var mi = dev ? (dev.getAttribute('mi') || '') : '';
                $b.removeClass('bg-secondary bg-warning text-dark').addClass('bg-success text-white')
                  .html('<i class="bi bi-check-circle-fill me-1"></i>MFS110 READY' + (mi ? ' (' + escapeHtml(mi) + ')' : ''));
                return true;
            })
            .catch(function () {
                $b.removeClass('bg-secondary bg-success text-white').addClass('bg-warning text-dark')
                  .html('<i class="bi bi-exclamation-triangle-fill me-1"></i>MFS110 NOT DETECTED');
                return false;
            });
    }

    function stopCreateFaceCamera() {
        if (createFaceStream) {
            try { createFaceStream.getTracks().forEach(function (t) { t.stop(); }); } catch (e) {}
            createFaceStream = null;
        }
        var v = document.getElementById('abhaCreateFaceVideo');
        if (v) v.srcObject = null;
    }

    function handleBiometricEnrolResponse(response) {
        stopTimers();
        stopCreateFaceCamera();
        createdProfile = response;
        createTxnId = response.txn_id || createTxnId;

        var commMobileClean = digits(communicationMobile);
        var isCommMobileSame = response.is_comm_mobile_same;
        if (!isCommMobileSame && commMobileClean.length === 10 && createTxnId) {
            requestMobileOtp(false);
            return;
        }
        if (response.already_exists) {
            showAbhaAccountExistDialog(response);
            return;
        }
        if (createTxnId) {
            loadAddressSuggestions();
            alertBox('success', '<i class="bi bi-check-circle-fill me-1"></i>' + escapeHtml(response.verified_label || 'Aadhaar biometric authentication successful.') + ' Please choose your ABHA address.');
        } else {
            renderProfile(response);
        }
    }

    function submitCreateBiometric(payload, $btn, origHtml) {
        fetch('<?= base_url('abha/create/biometric') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf()
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                $btn.prop('disabled', false).html(origHtml);
                if (!res.ok || !data || Number(data.ok) !== 1) {
                    var errCode = (data && data.error && data.error.code) || (data && data.error_code) || '';
                    var errMsg  = (data && data.error && data.error.message) || (data && (data.error_text || data.message)) || ('Biometric ABHA creation failed (HTTP ' + res.status + ').');
                    var display = (errCode && String(errMsg).indexOf(errCode) === -1) ? (errCode + ': ' + errMsg) : errMsg;
                    alertBox('danger', escapeHtml(display));
                    return;
                }
                handleBiometricEnrolResponse(data);
            });
        }).catch(function (err) {
            if (window.console && console.error) {
                console.error('[ABHA Create Biometric] Error:', err);
            }
            $btn.prop('disabled', false).html(origHtml);
            alertBox('danger', 'Biometric ABHA creation error: ' + escapeHtml(err && err.message ? err.message : 'Network error.'));
        });
    }

    function runCreateFingerprintEnrol() {
        var valid = validateCreateStep1Inputs();
        if (!valid) return;

        var $btn = $('#abhaCreateScanFpBtn');
        var origHtml = '<i class="bi bi-fingerprint me-1"></i>Scan Finger &amp; Create ABHA';
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Place finger on scanner...');
        alertBox('info', '<span class="spinner-border spinner-border-sm me-2"></span>Place finger on Mantra MFS110 L1 scanner...');

        function parseCreatePid(pidXml) {
            var doc = new DOMParser().parseFromString(pidXml, 'text/xml');
            var resp = doc.querySelector('Resp');
            return {
                pidXml: pidXml,
                errCode: resp ? String(resp.getAttribute('errCode') || '') : '',
                errInfo: resp ? String(resp.getAttribute('errInfo') || '') : '',
                qScore: resp ? String(resp.getAttribute('qScore') || '') : '',
                fType: resp ? String(resp.getAttribute('fType') || '') : ''
            };
        }

        function captureCreateWithEnvFallback(rdEnv, allowFallback) {
            var pidOptions = buildCreatePidOptions(rdEnv);
            if (window.console && console.info) {
                console.info('[ABHA MFS110] Create PidOptions:', pidOptions);
            }
            alertBox('info', '<span class="spinner-border spinner-border-sm me-2"></span>Place finger on Mantra MFS110 L1 scanner (env=' + escapeHtml(rdEnv) + ', fType=2)...');
            return createXhrRd('CAPTURE', createRdBaseUrl + '/rd/capture', pidOptions, 28000).then(function (pidXml) {
                var parsed = parseCreatePid(pidXml);
                // Mantra L1 Production-registered RD Service rejects env="PP" with errCode -1524 ("Invalid value for Env")
                if (allowFallback && (parsed.errCode === '-1524' || /invalid value for env/i.test(parsed.errInfo))) {
                    var fallbackEnv = (rdEnv === 'P') ? 'PP' : 'P';
                    createGatewayStatus.rd_service_env = fallbackEnv;
                    updateCreateEnvBadge();
                    alertBox('info', '<span class="spinner-border spinner-border-sm me-2"></span>MFS110 RD Service rejected env=' + escapeHtml(rdEnv) + ' (-1524). Retrying with env=' + escapeHtml(fallbackEnv) + '...');
                    return captureCreateWithEnvFallback(fallbackEnv, false);
                }
                return parsed;
            });
        }

        fetchCreateGatewayStatus(true).then(function () {
            return captureCreateWithEnvFallback(getCreateRdEnv(), true);
        })
            .then(function (parsed) {
                if (parsed.errCode !== '0') {
                    throw new Error('Scanner error (' + (parsed.errCode || 'unknown') + '): ' + (parsed.errInfo || 'Fingerprint capture failed.'));
                }
                if (parsed.fType !== '' && parsed.fType !== '2') {
                    throw new Error('Scanner returned fType="' + parsed.fType + '" instead of fType="2" (FMR+FIR required by ABDM v3). Please update Mantra L1 RD Service.');
                }
                var qScore = parsed.qScore;
                alertBox('info', '<span class="spinner-border spinner-border-sm me-2"></span>Fingerprint captured' + (qScore ? ' (Score: ' + qScore + '%)' : '') + ' — Creating ABHA via ABDM...');
                submitCreateBiometric({
                    aadhaar: valid.aadhaar,
                    mobile: valid.mobile,
                    auth_mode: 'FINGERPRINT',
                    pid_xml: parsed.pidXml,
                    device_info: 'Mantra MFS110 L1',
                    consent: 1,
                    beneficiary_name: valid.beneficiaryName
                }, $btn, origHtml);
            })
            .catch(function (err) {
                $btn.prop('disabled', false).html(origHtml);
                alertBox('danger', escapeHtml(err && err.message ? err.message : 'Unable to capture fingerprint from Mantra MFS110 L1.'));
            });
    }

    function startCreateFaceWebcam() {
        var valid = validateCreateStep1Inputs();
        if (!valid) return;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alertBox('danger', 'Webcam is not supported in this browser.');
            return;
        }
        stopCreateFaceCamera();
        createFaceDataUrl = '';
        alertBox('', '');
        $('#abhaCreateFacePreviewWrap').removeClass('d-none');
        $('#abhaCreateFaceVideo').removeClass('d-none');
        $('#abhaCreateFaceCanvas').addClass('d-none');
        $('#abhaCreateStartCamBtn,#abhaCreateRetakeFaceBtn,#abhaCreateSubmitFaceBtn').addClass('d-none');
        $('#abhaCreateCaptureFaceBtn').removeClass('d-none').prop('disabled', true);

        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 640, height: 480 }, audio: false })
            .then(function (stream) {
                createFaceStream = stream;
                var v = document.getElementById('abhaCreateFaceVideo');
                v.srcObject = stream;
                v.play();
                $('#abhaCreateCaptureFaceBtn').prop('disabled', false);
            })
            .catch(function (err) {
                $('#abhaCreateFacePreviewWrap').addClass('d-none');
                $('#abhaCreateCaptureFaceBtn').addClass('d-none');
                $('#abhaCreateStartCamBtn').removeClass('d-none');
                alertBox('danger', 'Unable to access webcam: ' + escapeHtml(err && err.message ? err.message : 'Permission denied.'));
            });
    }

    function captureCreateFacePhoto() {
        var v = document.getElementById('abhaCreateFaceVideo');
        var c = document.getElementById('abhaCreateFaceCanvas');
        if (!v || !c) return;
        c.width = v.videoWidth || 640;
        c.height = v.videoHeight || 480;
        var ctx = c.getContext('2d');
        ctx.drawImage(v, 0, 0, c.width, c.height);

        var now = new Date();
        var pad = function (n) { return n < 10 ? '0' + n : String(n); };
        var stamp = 'ABHA ENROL FACE | ' + pad(now.getDate()) + '-' + pad(now.getMonth() + 1) + '-' + now.getFullYear()
            + ' ' + pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
        var barH = Math.max(26, Math.round(c.height * 0.07));
        ctx.fillStyle = 'rgba(15, 23, 42, 0.72)';
        ctx.fillRect(0, c.height - barH, c.width, barH);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold ' + Math.max(12, Math.round(barH * 0.5)) + 'px sans-serif';
        ctx.textBaseline = 'middle';
        ctx.fillText(stamp, 10, c.height - Math.round(barH / 2));

        createFaceDataUrl = c.toDataURL('image/jpeg', 0.88);
        stopCreateFaceCamera();
        $('#abhaCreateFaceVideo').addClass('d-none');
        $('#abhaCreateFaceCanvas').removeClass('d-none');
        $('#abhaCreateCaptureFaceBtn').addClass('d-none');
        $('#abhaCreateRetakeFaceBtn,#abhaCreateSubmitFaceBtn').removeClass('d-none');
    }

    function runCreateFaceEnrol() {
        var valid = validateCreateStep1Inputs();
        if (!valid) return;
        if (!createFaceDataUrl) {
            alertBox('warning', 'Please capture a face photo first.');
            return;
        }
        var $btn = $('#abhaCreateSubmitFaceBtn');
        var origHtml = '<i class="bi bi-shield-check me-1"></i>Verify Face &amp; Create ABHA';
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Verifying Face...');
        alertBox('info', '<span class="spinner-border spinner-border-sm me-2"></span>Submitting face capture for ABHA creation...');
        submitCreateBiometric({
            aadhaar: valid.aadhaar,
            mobile: valid.mobile,
            auth_mode: 'FACE',
            face_image_data: createFaceDataUrl,
            device_info: 'PC Webcam',
            consent: 1,
            beneficiary_name: valid.beneficiaryName
        }, $btn, origHtml);
    }

    function requestMobileOtp(isResend) {
        if (isResend === true) {
            if (mobileResendCount >= 2) {
                alertBox('warning', 'Maximum 2 resend attempts reached for Mobile OTP.');
                return;
            }
            mobileResendCount++;
        } else {
            mobileResendCount = 0;
        }

        alertBox('info', 'Aadhaar verified. Requesting OTP for communication mobile number ' + maskMobile(communicationMobile) + '...');
        $.post('<?= base_url('abha/create/communication') ?>', {
            mobile: communicationMobile,
            txn_id: createTxnId,
            '<?= csrf_token() ?>': csrf()
        }, function (response) {
            if (!response || response.ok != 1) {
                if (createdProfile && createdProfile.already_exists) {
                    showAbhaAccountExistDialog(createdProfile);
                } else {
                    loadAddressSuggestions();
                }
                alertBox('warning', 'Aadhaar verified, but communication mobile OTP could not be sent: ' + apiMessage(response, 'Unable to send mobile OTP.') + ' Proceeding with Aadhaar mobile.');
                return;
            }
            mobileTxnId = response.txn_id || createTxnId;
            var masked = response.masked_mobile || maskMobile(communicationMobile);
            $('#abhaCreateMobileHint').html('OTP sent to mobile number ending with <strong>' + escapeHtml(masked) + '</strong>');
            $('#abhaCreateMobileOtp').val('');
            showStep(3);
            startMobileResendTimer($('#abhaCreateMobileResendBtn'));
            $('#abhaCreateMobileOtp').trigger('focus');
        }, 'json').fail(function (xhr) {
            if (createdProfile && createdProfile.already_exists) {
                showAbhaAccountExistDialog(createdProfile);
            } else {
                loadAddressSuggestions();
            }
            alertBox('warning', 'Aadhaar verified, but communication mobile OTP could not be sent: ' + apiMessage(xhr.responseJSON, 'Unable to send mobile OTP.') + ' Proceeding with Aadhaar mobile.');
        });
    }

    function verifyMobileOtp() {
        var otp = digits($('#abhaCreateMobileOtp').val());
        if (otp.length !== 6) {
            alertBox('warning', 'Enter the 6-digit mobile OTP.');
            return;
        }
        var button = $('#abhaCreateVerifyMobileBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Validating');
        $.post('<?= base_url('abha/create/verify_comm_otp') ?>', {
            txn_id: mobileTxnId,
            otp: otp,
            mobile: communicationMobile,
            '<?= csrf_token() ?>': csrf()
        }, function (response) {
            button.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i>Validate');
            if (!response || response.ok != 1) {
                alertBox('danger', apiMessage(response, 'Mobile OTP verification failed. Entered OTP is either expired or incorrect.'));
                return;
            }
            stopTimers();
            createdProfile = mergeProfile(createdProfile, response);
            createdProfile.mobile = communicationMobile;
            createdProfile.mobile_source = 'communication_verified';
            createdProfile.mobile_verified = true;

            // If ABHA already exists, show Image 5 popup dialog!
            if (createdProfile.already_exists) {
                showAbhaAccountExistDialog(createdProfile);
                return;
            }

            // If new ABHA, proceed to Step 4 (ABHA address selection)
            loadAddressSuggestions();
            alertBox('success', '<i class="bi bi-check-circle-fill me-1"></i>Communication mobile verified and linked to ABHA profile! Now choose your ABHA address.');
        }, 'json').fail(function (xhr) {
            button.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i>Validate');
            alertBox('danger', apiMessage(xhr.responseJSON, 'Mobile OTP verification failed.'));
        });
    }

    function showAbhaAccountExistDialog(profile) {
        var prof = profile || createdProfile || {};
        var abhaNum = formatAbha(prof.abha_number || '');
        if (abhaNum) {
            $('#abhaAccountExistNumber').text(abhaNum);
        } else {
            $('#abhaAccountExistNumber').text('associated');
        }
        if (existModal) {
            existModal.show();
        } else {
            $('#abhaAccountExistModal').modal('show');
        }
    }

    function loadAddressSuggestions() {
        showStep(4);
        $('#abhaCreateAddressAlert').empty();
        $('#abhaCreateAddressList').html('<div class="text-center text-muted py-3"><span class="spinner-border spinner-border-sm me-2"></span>Loading address suggestions…</div>');
        $('#abhaCreateCustomWrap').addClass('d-none');
        $('#abhaCreateCustomAddress').val('');

        $.post('<?= base_url('abha/create/address_suggestions') ?>', { txn_id: createTxnId, '<?= csrf_token() ?>': csrf() }, function (response) {
            if (!response || response.ok != 1 || !(response.suggestions || []).length) {
                var msg = apiMessage(response, 'Suggested ABHA addresses are temporarily unavailable from ABDM.');
                if (/Internal Server Error/i.test(msg) || /500/.test(msg)) {
                    msg = 'Suggested ABHA addresses are temporarily unavailable from ABDM.';
                }
                msg = msg.replace(/\.+$/, '');
                $('#abhaCreateAddressList').html('<div class="alert alert-info py-2 mb-0"><i class="bi bi-info-circle me-1"></i>' + msg + '. Please enter your preferred custom address below.</div>');
                $('#abhaCreateCustomWrap').removeClass('d-none');
                return;
            }
            var html = '';
            (response.suggestions || []).forEach(function (address, index) {
                html += '<label class="abha-create-address">'
                    + '<input class="form-check-input me-2" type="radio" name="abhaCreateAddressPick" value="' + escapeHtml(address) + '"' + (index === 0 ? ' checked' : '') + '>'
                    + escapeHtml(address)
                    + '</label>';
            });
            $('#abhaCreateAddressList').html(html);
        }, 'json').fail(function (xhr) {
            var msg = apiMessage(xhr.responseJSON, 'Suggested ABHA addresses are temporarily unavailable from ABDM.');
            if (/Internal Server Error/i.test(msg) || /500/.test(msg)) {
                msg = 'Suggested ABHA addresses are temporarily unavailable from ABDM.';
            }
            msg = msg.replace(/\.+$/, '');
            $('#abhaCreateAddressList').html('<div class="alert alert-info py-2 mb-0"><i class="bi bi-info-circle me-1"></i>' + msg + '. Please enter your preferred custom address below.</div>');
            $('#abhaCreateCustomWrap').removeClass('d-none');
        });
    }

    function confirmAddress() {
        var custom = $.trim($('#abhaCreateCustomAddress').val());
        var selected = $('input[name="abhaCreateAddressPick"]:checked').val() || '';
        var address = $('#abhaCreateCustomWrap').hasClass('d-none') ? selected : (custom || selected);
        if (!address) {
            $('#abhaCreateAddressAlert').html('<div class="alert alert-warning py-2">Select a suggested address or enter a custom one.</div>');
            return;
        }

        var handle = address.split('@')[0];
        // Enforce CRT_ABHA_112 validation rules
        if (handle.length < 8 || handle.length > 18) {
            $('#abhaCreateAddressAlert').html('<div class="alert alert-warning py-2">ABHA address must be between 8 and 18 characters.</div>');
            return;
        }
        if (/^[._]|[._]$/.test(handle)) {
            $('#abhaCreateAddressAlert').html('<div class="alert alert-warning py-2">Special character dot (.) and underscore (_) can only be in between, not at the beginning or end.</div>');
            return;
        }
        var dots = (handle.match(/\./g) || []).length;
        var underscores = (handle.match(/_/g) || []).length;
        if (dots > 1 || underscores > 1 || !/^[a-zA-Z0-9._]+$/.test(handle)) {
            $('#abhaCreateAddressAlert').html('<div class="alert alert-warning py-2">Only letters, numbers, at most 1 dot (.) and/or 1 underscore (_) are allowed.</div>');
            return;
        }

        var button = $('#abhaCreateConfirmAddressBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Creating ABHA…');
        $.post('<?= base_url('abha/create/address') ?>', { txn_id: createTxnId, abha_address: address, '<?= csrf_token() ?>': csrf() }, function (response) {
            button.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i>Confirm Address &amp; Create ABHA');
            if (!response || response.ok != 1) {
                var err = apiMessage(response, 'Unable to set the ABHA address.');
                if (/already exist|already in use|taken/i.test(err)) {
                    err = 'ABHA Address is already exist';
                }
                $('#abhaCreateAddressAlert').html('<div class="alert alert-danger py-2">' + err + '</div>');
                return;
            }
            if (createdProfile) {
                createdProfile.abha_address = response.abha_address || address;
            }
            renderProfile(createdProfile || {});
            alertBox('success', '<i class="bi bi-check-circle-fill me-1"></i><strong>ABHA Created Successfully!</strong> ABHA address set to <strong>' + escapeHtml(response.abha_address || address) + '</strong>.');
        }, 'json').fail(function (xhr) {
            button.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i>Confirm Address &amp; Create ABHA');
            var err = apiMessage(xhr.responseJSON, 'Unable to set the ABHA address.');
            if (/already exist|already in use|taken/i.test(err)) {
                err = 'ABHA Address is already exist';
            }
            $('#abhaCreateAddressAlert').html('<div class="alert alert-danger py-2">' + err + '</div>');
        });
    }

    function renderProfile(profile) {
        createdProfile = profile;
        var dob = extractDob(profile);
        if (dob) {
            createdProfile.dob = dob;
        }
        $('#abhaCreateProfileName').text(profile.name || '-');
        $('#abhaCreateProfileFullName').text(profile.name || '-');
        $('#abhaCreateProfileAddress').text(profile.abha_address || '-');
        $('#abhaCreateProfileNumber').text(formatAbha(profile.abha_number) || '-');
        $('#abhaCreateProfileId').text(profile.abha_address || '-');
        $('#abhaCreateProfileDob').text(dob || profile.dob || '-');
        $('#abhaCreateProfileGender').text(genderText(profile.gender));
        var mobileVal = profile.mobile || communicationMobile || '';
        var mobileHtml = mobileVal ? maskMobile(mobileVal) : '-';
        if (mobileVal) {
            if (profile.mobile_source === 'communication_verified' || profile.mobile_verified) {
                mobileHtml += ' <span class="badge bg-success-subtle text-success ms-1"><i class="bi bi-patch-check-fill me-1"></i>Communication Mobile (Verified)</span>';
            } else if (profile.mobile_source === 'enrolment') {
                mobileHtml += ' <span class="badge bg-info-subtle text-info ms-1">Submitted at enrolment</span>';
            }
        }
        $('#abhaCreateProfileMobile').html(mobileHtml);
        $('#abhaCreateProfileFullAddress').text([profile.address, profile.district, profile.state, profile.zip].filter(Boolean).join(', ') || '-');
        $('#abhaCreateStatusText').text(profile.abha_number ? (profile.already_exists ? 'ABHA Active' : 'ABHA Ready') : 'ABHA Verified');

        var photo = photoSrc(profile.photo);
        $('#abhaCreatePhoto').toggleClass('d-none', !photo).attr('src', photo || '');

        var card = profile.card_base64 || '';
        if (card) {
            var cardSrc = String(card).indexOf('data:') === 0 ? card : 'data:' + (profile.card_content_type || 'image/png') + ';base64,' + card;
            var isOfficial = profile.card_source !== 'generated';
            var note = isOfficial
                ? ''
                : '<div class="small text-warning mt-1"><i class="bi bi-exclamation-triangle me-1"></i>Provisional card generated by Bridge.</div>';
            $('#abhaCreateCardWrap').html('<img src="' + cardSrc + '" alt="ABHA card">' + note);
            $('#abhaCreateDownloadCard').attr('href', cardSrc).removeClass('d-none');
        } else {
            var reason = profile.card_message ? escapeHtml(profile.card_message) : 'Official ABHA card was not returned by the Bridge.';
            $('#abhaCreateCardWrap').html('<div class="text-center text-muted"><i class="bi bi-card-image fs-1 d-block mb-2"></i><span>' + reason + '</span></div>');
            $('#abhaCreateDownloadCard').addClass('d-none');
        }
        showStep(5);
        // Mark previous steps as done
        $('.abha-create-step').each(function () {
            var itemStep = Number($(this).data('step'));
            $(this).toggleClass('active', itemStep === 5).toggleClass('done', itemStep < 5);
        });
    }

    $(function () {
        modal = new bootstrap.Modal(document.getElementById('abhaCreateModal'));
        existModal = new bootstrap.Modal(document.getElementById('abhaAccountExistModal'));

        $('#abhaAccountExistViewBtn').on('click', function () {
            if (existModal) existModal.hide();
            if (createdProfile) {
                renderProfile(createdProfile);
            }
        });

        $('#abhaCreateAadhaarToggle').on('click', function () {
            var field = $('#abhaCreateAadhaar');
            var isHidden = field.attr('type') === 'password';
            field.attr('type', isHidden ? 'text' : 'password');
            $(this).find('i').attr('class', isHidden ? 'bi bi-eye-slash' : 'bi bi-eye');
        });

        function clearConsentValidation() {
            $('#abhaCreateConsentWrap').removeClass('border-danger');
            $('#abhaCreateConsentAgreeWrap').removeClass('border-danger');
            $('#abhaCreateDeclarationWrap').removeClass('border-danger');
            $('#abhaCreateHcwConsentWrap').removeClass('border-danger');
            $('#abhaCreateBeneficiaryConsentWrap').removeClass('border-danger');
            $('#abhaCreateBeneficiaryName').removeClass('is-invalid');
            $('#abhaCreateConsentError').addClass('d-none');
            if ($('#abhaCreateAlert').text().indexOf('Consent') !== -1 || $('#abhaCreateAlert').text().indexOf('beneficiary name') !== -1) {
                alertBox('', '');
            }
        }

        $('#abhaCreateConsentAgree').on('change', function () {
            var checked = $(this).is(':checked');
            $('.abha-consent-chk').prop('checked', checked);
            $('#abhaCreateHcwConsent').prop('checked', checked);
            if (checked && $.trim($('#abhaCreateBeneficiaryName').val()) !== '') {
                $('#abhaCreateBeneficiaryConsent').prop('checked', true);
            } else if (!checked) {
                $('#abhaCreateBeneficiaryConsent').prop('checked', false);
            }
            $('#abhaCreateSelectAllConsent').text(checked ? 'Deselect All' : 'Select All');
            if (checked) {
                clearConsentValidation();
            }
        });

        $('.abha-consent-chk').on('change', function () {
            var total = $('.abha-consent-chk').length;
            var checked = $('.abha-consent-chk:checked').length;
            var allChecked = (total > 0 && checked === total);
            $('#abhaCreateConsentAgree').prop('checked', allChecked);
            $('#abhaCreateSelectAllConsent').text(allChecked ? 'Deselect All' : 'Select All');
            if (allChecked) {
                clearConsentValidation();
            }
        });

        $('#abhaCreateSelectAllConsent').on('click', function () {
            var total = $('.abha-consent-chk').length + 2;
            var checked = $('.abha-consent-chk:checked').length + ($('#abhaCreateHcwConsent').is(':checked') ? 1 : 0) + ($('#abhaCreateBeneficiaryConsent').is(':checked') ? 1 : 0);
            var shouldCheck = (checked < total);
            $('.abha-consent-chk').prop('checked', shouldCheck);
            $('#abhaCreateConsentAgree').prop('checked', shouldCheck);
            $('#abhaCreateHcwConsent').prop('checked', shouldCheck);
            $('#abhaCreateBeneficiaryConsent').prop('checked', shouldCheck);
            $(this).text(shouldCheck ? 'Deselect All' : 'Select All');
            if (shouldCheck) {
                clearConsentValidation();
            }
        });

        $('#abhaCreateBeneficiaryName').on('click', function (e) {
            e.stopPropagation();
        }).on('input', function () {
            $(this).removeClass('is-invalid');
            if ($.trim($(this).val()) !== '') {
                $('#abhaCreateBeneficiaryConsent').prop('checked', true);
                $('#abhaCreateBeneficiaryConsentWrap').removeClass('border-danger');
            }
            clearConsentValidation();
        });

        $('#abhaCreateHcwConsent, #abhaCreateBeneficiaryConsent').on('change', function () {
            clearConsentValidation();
        });

        $('#abhaCreateAadhaar').on('input', function () {
            $(this).removeClass('is-invalid');
            if ($('#abhaCreateAlert').text().indexOf('Aadhaar Number is not valid') !== -1) {
                alertBox('', '');
            }
        });

        $('#abhaCreateMobile').on('input', function () {
            var val = digits($(this).val());
            communicationMobile = val;
            $('#abhaCreateStep2Mobile').val(val);
            $(this).removeClass('is-invalid');
            if ($('#abhaCreateAlert').text().indexOf('mobile number') !== -1) {
                alertBox('', '');
            }
        });

        $('#abhaCreateStep2Mobile').on('input', function () {
            var val = digits($(this).val());
            communicationMobile = val;
            $('#abhaCreateMobile').val(val);
            $(this).removeClass('is-invalid');
            if ($('#abhaCreateAlert').text().indexOf('mobile number') !== -1) {
                alertBox('', '');
            }
        });

        $('#abhaCreateSendOtpBtn').on('click', function () { sendAadhaarOtp(false); });
        $('input[name="abhaCreateAuthMode"]').on('change', function () {
            var mode = $(this).val();
            stopCreateFaceCamera();
            createFaceDataUrl = '';
            $('#abhaCreateOtpActionWrap,#abhaCreateFpActionWrap,#abhaCreateFaceActionWrap').addClass('d-none');
            $('#abhaCreateMfsBadge,#abhaCreateEnvBadge').addClass('d-none');
            if (mode === 'FINGERPRINT') {
                $('#abhaCreateFpActionWrap').removeClass('d-none');
                fetchCreateGatewayStatus(true);
                checkCreateMfsDevice();
            } else if (mode === 'FACE') {
                $('#abhaCreateFaceActionWrap').removeClass('d-none');
                $('#abhaCreateFacePreviewWrap,#abhaCreateCaptureFaceBtn,#abhaCreateRetakeFaceBtn,#abhaCreateSubmitFaceBtn').addClass('d-none');
                $('#abhaCreateStartCamBtn').removeClass('d-none');
            } else {
                $('#abhaCreateOtpActionWrap').removeClass('d-none');
            }
        });
        $('#abhaCreateRecheckMfsBtn').on('click', checkCreateMfsDevice);
        $('#abhaCreateRdEnvSelect').on('change', updateCreateEnvBadge);
        $('#abhaCreateScanFpBtn').on('click', runCreateFingerprintEnrol);
        $('#abhaCreateStartCamBtn,#abhaCreateRetakeFaceBtn').on('click', startCreateFaceWebcam);
        $('#abhaCreateCaptureFaceBtn').on('click', captureCreateFacePhoto);
        $('#abhaCreateSubmitFaceBtn').on('click', runCreateFaceEnrol);
        $('#abhaCreateResendBtn').on('click', function () { sendAadhaarOtp(true); });
        $('#abhaCreateChangeAadhaarBtn').on('click', function () { stopTimers(); showStep(1); });
        $('#abhaCreateVerifyOtpBtn').on('click', verifyAadhaarOtp);
        $('#abhaCreateOtp').on('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); verifyAadhaarOtp(); } });

        $('#abhaCreateVerifyMobileBtn').on('click', verifyMobileOtp);
        $('#abhaCreateMobileResendBtn').on('click', function () { requestMobileOtp(true); });
        $('#abhaCreateMobileOtp').on('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); verifyMobileOtp(); } });

        $('#abhaCreateChooseAddressBtn').on('click', loadAddressSuggestions);
        $('#abhaCreateAddressBackBtn').on('click', function () {
            if (createdProfile && createdProfile.already_exists) {
                showStep(5);
            } else {
                showStep(2);
            }
        });
        $('#abhaCreateCustomToggle').on('click', function () {
            $('#abhaCreateCustomWrap').toggleClass('d-none');
            if (!$('#abhaCreateCustomWrap').hasClass('d-none')) {
                $('#abhaCreateCustomAddress').trigger('focus');
            }
        });
        $('#abhaCreateConfirmAddressBtn').on('click', confirmAddress);
        $('#abhaCreateCustomAddress').on('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); confirmAddress(); } });

        $('#abhaCreateRegisterBtn').on('click', function () {
            if (!createdProfile) return;
            var profile = createdProfile;
            $('#abhaCreateModal').one('hidden.bs.modal', function () {
                if (typeof onCompleted === 'function') onCompleted(profile);
            });
            modal.hide();
        });

        $('#abhaCreateModal').on('hidden.bs.modal', function () {
            stopTimers();
            stopCreateFaceCamera();
            if (existModal) {
                try { existModal.hide(); } catch (e) {}
            }
        });
    });

    return {
        open: function (callback, prefillMobile, prefillName, prefillHcwName) {
            onCompleted = callback;
            createTxnId = '';
            mobileTxnId = '';
            communicationMobile = '';
            createdProfile = null;
            aadhaarResendCount = 0;
            mobileResendCount = 0;
            stopTimers();
            if (existModal) {
                try { existModal.hide(); } catch (e) {}
            }
            $('#abhaCreateAadhaar,#abhaCreateMobile,#abhaCreateStep2Mobile,#abhaCreateOtp,#abhaCreateMobileOtp,#abhaCreateCustomAddress').val('').removeClass('is-invalid');
            var prefMob = digits(prefillMobile);
            communicationMobile = prefMob;
            $('#abhaCreateMobile,#abhaCreateStep2Mobile').val(prefMob);
            $('#abhaCreateBeneficiaryName').val(prefillName ? String(prefillName).trim() : '').removeClass('is-invalid');
            if (prefillHcwName) {
                $('#abhaCreateHcwName').text(prefillHcwName);
            }
            $('#abhaCreateConsent1,#abhaCreateConsent2,#abhaCreateConsent3,#abhaCreateConsent4,#abhaCreateConsentAgree,#abhaCreateHcwConsent,#abhaCreateBeneficiaryConsent').prop('checked', false);
            $('#abhaCreateConsentWrap,#abhaCreateConsentAgreeWrap,#abhaCreateDeclarationWrap,#abhaCreateHcwConsentWrap,#abhaCreateBeneficiaryConsentWrap').removeClass('border-danger');
            $('#abhaCreateConsentError').addClass('d-none');
            $('#abhaCreateSelectAllConsent').text('Select All');
            $('#abhaCreatePhoto,#abhaCreateDownloadCard').addClass('d-none');
            stopCreateFaceCamera();
            createFaceDataUrl = '';
            $('#abhaCreateModeOtp').prop('checked', true).trigger('change');
            showStep(1);
            modal.show();
        }
    };
})();
</script>
