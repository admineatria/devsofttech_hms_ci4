<!-- ABHA Management Dedicated View -->
<style>
    /* ABHA wizard progress track */
    .abha-progress-wrap { display:flex; align-items:flex-start; margin-bottom:24px; }
    .abha-progress-wrap .abha-node {
        display:flex; flex-direction:column; align-items:center; flex:1; position:relative;
    }
    .abha-progress-wrap .abha-node:not(:last-child)::after {
        content:''; position:absolute; top:16px; left:calc(50% + 20px);
        right:calc(-50% + 20px); height:2px; background:#dee2e6; z-index:0;
    }
    .abha-progress-wrap .abha-node.done:not(:last-child)::after { background:#28a745; }
    .abha-badge {
        width:32px; height:32px; border-radius:50%;
        display:flex; align-items:center; justify-content:center;
        font-weight:700; font-size:13px; z-index:1;
        background:#dee2e6; color:#6c757d; border:2px solid #dee2e6;
        transition: all 0.25s;
    }
    .abha-node.active .abha-badge { background:#fff; color:#007bff; border-color:#007bff; }
    .abha-node.done   .abha-badge { background:#28a745; color:#fff; border-color:#28a745; }
    .abha-node-label {
        font-size:0.72rem; text-align:center; margin-top:5px;
        color:#aaa; max-width:80px; line-height:1.2;
    }
    .abha-node.active .abha-node-label { color:#007bff; font-weight:600; }
    .abha-node.done   .abha-node-label { color:#28a745; }
    .abha-panel { border-left:3px solid #007bff; padding-left:16px; }
</style>
<section class="content">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 pb-2 mb-2 border-bottom">
                        <h5 class="card-title mb-0 p-0">
                            <i class="bi bi-person-vcard text-primary me-2"></i>ABHA Management
                        </h5>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="load_form('<?= base_url('billing/patient') ?>', 'Patient List');">
                                <i class="bi bi-person-lines-fill me-1"></i>Patient List
                            </button>
                            <button type="button" class="btn btn-outline-success btn-sm" onclick="load_form('<?= base_url('AbdmOpdQueue') ?>', 'ABDM OPD Queue');">
                                <i class="bi bi-ticket-perforated me-1"></i>ABDM OPD Queue
                            </button>
                        </div>
                    </div>
                    <input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1 px-2">
                                <div>
                                    <h6 class="card-title mb-0">ABHA Management</h6>
                                    <p class="text-muted small mb-0">Create, verify and scan Ayushman Bharat Health Accounts</p>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="abhareg_facility_print_launch_btn">
                                    <i class="bi bi-printer me-1"></i>Print Facility QR
                                </button>
                            </div>

                            <div class="row g-3 py-3 px-2">
                                <div class="col-xl-3 col-md-6">
                                    <div class="card h-100 border-primary">
                                        <div class="card-body d-flex flex-column">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <i class="bi bi-person-plus-fill fs-3 text-primary"></i>
                                                <h6 class="mb-0">Create / Find ABHA Record</h6>
                                            </div>
                                            <p class="text-muted small mb-2">Create a new ABHA or find existing ABHA profile using Aadhaar. Supports Aadhaar & communication mobile verification.</p>
                                            <ul class="list-unstyled small text-muted mb-3">
                                                <li><i class="bi bi-check-circle-fill text-success me-1"></i>Aadhaar OTP verification</li>
                                                <li><i class="bi bi-check-circle-fill text-success me-1"></i>Aadhaar & Communication mobile matching</li>
                                                <li><i class="bi bi-check-circle-fill text-success me-1"></i>Choose custom ABHA address or fetch profile</li>
                                            </ul>
                                            <button type="button" class="btn btn-primary w-100 mt-auto" id="abha_open_create_modal_btn"><i class="bi bi-person-vcard me-1"></i>Create / Find ABHA Record</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-xl-3 col-md-6">
                                    <div class="card h-100 border-success">
                                        <div class="card-body d-flex flex-column">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <i class="bi bi-shield-check fs-3 text-success"></i>
                                                <h6 class="mb-0">Verify or Find ABHA Account</h6>
                                            </div>
                                            <p class="text-muted small mb-2">Verify an existing ABHA account and link it to a patient record. An OTP is sent to the linked mobile.</p>
                                            <ul class="list-unstyled small text-muted mb-3">
                                                <li><i class="bi bi-check-circle-fill text-success me-1"></i>Link ABHA to a patient record</li>
                                                <li><i class="bi bi-check-circle-fill text-success me-1"></i>View and download the ABHA card</li>
                                            </ul>
                                            <div class="d-grid gap-2 mt-auto">
                                                <button type="button" class="btn btn-success" onclick="abhaRegSelectMethod('number')"><i class="bi bi-person-vcard me-1"></i>By ABHA Number or ID</button>
                                                <button type="button" class="btn btn-outline-primary" onclick="abhaRegSelectMethod('address')"><i class="bi bi-at me-1"></i>By ABHA Address</button>
                                                <button type="button" class="btn btn-outline-secondary" onclick="abhaRegSelectMethod('mobile')"><i class="bi bi-phone me-1"></i>Find ABHA via Mobile</button>
                                                <button type="button" class="btn btn-outline-info" onclick="abhaRegSelectMethod('aadhaar')"><i class="bi bi-fingerprint me-1"></i>Find ABHA via Aadhaar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-xl-3 col-md-6">
                                    <div class="card h-100 border-info">
                                        <div class="card-body d-flex flex-column">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <i class="bi bi-qr-code-scan fs-3 text-info"></i>
                                                <h6 class="mb-0">Scan ABHA QR</h6>
                                            </div>
                                            <p class="text-muted small mb-2">Scan the QR on the patient's ABHA card or PHR app to capture their details instantly.</p>
                                            <ul class="list-unstyled small text-muted mb-3">
                                                <li><i class="bi bi-check-circle-fill text-success me-1"></i>Works with a handheld QR scanner</li>
                                                <li><i class="bi bi-check-circle-fill text-success me-1"></i>No OTP needed for demographics</li>
                                            </ul>
                                            <button type="button" class="btn btn-info text-white w-100 mt-auto" onclick="abhaRegSelectMethod('qr')"><i class="bi bi-upc-scan me-1"></i>Scan ABHA QR</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-xl-3 col-md-6">
                                    <div class="card h-100 border-warning">
                                        <div class="card-body d-flex flex-column">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <i class="bi bi-link-45deg fs-3 text-warning"></i>
                                                <h6 class="mb-0">Link Records to ABHA (HIP)</h6>
                                            </div>
                                            <p class="text-muted small mb-2">Link hospital visits & diagnostic records to patient's ABHA address using ABDM M2 HIP workflows.</p>
                                            <ul class="list-unstyled small text-muted mb-3">
                                                <li><i class="bi bi-check-circle-fill text-success me-1"></i>Demographic Auth (Method 4)</li>
                                                <li><i class="bi bi-check-circle-fill text-success me-1"></i>Link OPD & Diagnostics</li>
                                                <li><i class="bi bi-check-circle-fill text-success me-1"></i>Deep Link SMS to ABHA App</li>
                                            </ul>
                                            <div class="d-grid gap-2 mt-auto">
                                                <button type="button" class="btn btn-warning text-dark fw-semibold" onclick="openAbdmHipLinkModal()">
                                                    <i class="bi bi-link-45deg me-1"></i>Link Records to ABHA (HIP)
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="openAbdmHipSmsModal()">
                                                    <i class="bi bi-chat-dots me-1"></i>Send Deep Link SMS
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Legacy inline flows kept hidden; their element IDs are still used by the wizard scripts. -->
                            <div class="d-none">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="card">
                                        <div class="card-body">
                                            <div class="tab-content pt-3" id="abhaSubTabsContent">
                                                <div class="tab-pane fade show active" id="abha-create" role="tabpanel">

                                                    <div class="row g-3 py-2 d-none" id="abha_launcher_cards">
                                                        <div class="col-md-6">
                                                            <div class="card h-100 border-primary">
                                                                <div class="card-body">
                                                                    <button type="button" class="btn btn-success w-100" id="abha_open_verify_modal_btn"><i class="bi bi-shield-check me-1"></i>Verify ABHA Account</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Legacy inline wizard, superseded by AbhaCreateModal. -->
                                                    <div class="d-none">
                                                    <!-- Step progress indicator -->
                                                    <div class="abha-progress-wrap mt-3 mb-4">
                                                        <div class="abha-node active" id="abha_node_1">
                                                            <div class="abha-badge" id="abha_badge_1">1</div>
                                                            <div class="abha-node-label">Aadhaar &amp; Consent</div>
                                                        </div>
                                                        <div class="abha-node" id="abha_node_2">
                                                            <div class="abha-badge" id="abha_badge_2">2</div>
                                                            <div class="abha-node-label">OTP Verify</div>
                                                        </div>
                                                        <div class="abha-node" id="abha_node_3">
                                                            <div class="abha-badge" id="abha_badge_3">3</div>
                                                            <div class="abha-node-label">Mobile Confirm</div>
                                                        </div>
                                                        <div class="abha-node" id="abha_node_4">
                                                            <div class="abha-badge" id="abha_badge_4">4</div>
                                                            <div class="abha-node-label">ABHA Ready</div>
                                                        </div>
                                                    </div>

                                                    <!-- Step 1: Aadhaar entry + consent -->
                                                    <div id="abha_step_1" class="abha-panel">
                                                        <p class="text-muted small mb-3">Enter the patient's Aadhaar number. An OTP will be sent to the mobile linked with it.</p>
                                                        <div class="row g-3 align-items-end">
                                                            <div class="col-md-4">
                                                                <label class="form-label">Aadhaar Number <span class="text-danger">*</span></label>
                                                                <input type="text" class="form-control" id="abha_aadhaar_masked"
                                                                    placeholder="0000-0000-0000" autocomplete="off"
                                                                    data-inputmask='"mask": "9999-9999-9999"' data-mask>
                                                                <small class="text-muted">Mobile must be linked with Aadhaar for OTP.</small>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <label class="form-label">Mobile for ABHA <span class="text-danger">*</span></label>
                                                                <input type="text" class="form-control" id="abha_reg_mobile"
                                                                    placeholder="10-digit mobile" maxlength="10"
                                                                    inputmode="numeric" autocomplete="tel">
                                                                <small class="text-muted">Will be linked to the new ABHA.</small>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <label class="form-label">Authentication Via</label>
                                                                <select class="form-select" id="abha_auth_type">
                                                                    <option value="aadhaar_otp">OTP</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="mt-3">
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox" id="abha_consent_chk">
                                                                <label class="form-check-label" for="abha_consent_chk">
                                                                    I confirm the patient has given consent to share their Aadhaar details with NHA/ABDM for ABHA number creation.
                                                                    <a href="#" data-bs-toggle="collapse" data-bs-target="#abha_full_consent" class="ms-1 small">(read full consent)</a>
                                                                </label>
                                                            </div>
                                                            <div class="collapse mt-2" id="abha_full_consent">
                                                                <div class="card card-body bg-light py-2 small text-muted" style="max-height:100px;overflow-y:auto;">
                                                                    I hereby declare that I am voluntarily sharing my Aadhaar number and demographic information issued by UIDAI with the National Health Authority (NHA) for the sole purpose of creating an ABHA number. I understand this number may be used for healthcare service purposes as notified by ABDM. My personal identifiable information (Name, Address, Age, DOB, Gender, Photo) may be made available to entities in the National Digital Health Ecosystem. I consent to use and disclosure of my health information to NDHE entities as permitted by law.
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div id="abha_step1_alert" class="mt-2"></div>
                                                        <div class="mt-3">
                                                            <button type="button" class="btn btn-primary" id="abha_get_otp_btn">
                                                                <span id="abha_get_otp_spinner" class="spinner-border spinner-border-sm me-1 d-none"></span>
                                                                Send OTP
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <!-- Step 2: OTP verification -->
                                                    <div id="abha_step_2" class="abha-panel" style="display:none;">
                                                        <p class="text-muted small mb-3">Enter the OTP sent to the mobile number linked with Aadhaar.</p>
                                                        <div class="row g-3 align-items-end">
                                                            <div class="col-md-3">
                                                                <label class="form-label">One-Time Password <span class="text-danger">*</span></label>
                                                                <input type="text" class="form-control form-control-lg text-center letter-spacing-2"
                                                                    id="abha_otp_input" placeholder="— — — — — —"
                                                                    maxlength="6" autocomplete="one-time-code" inputmode="numeric">
                                                            </div>
                                                        </div>
                                                        <div id="abha_step2_alert" class="mt-2"></div>
                                                        <div class="mt-3 d-flex gap-2 flex-wrap">
                                                            <button type="button" class="btn btn-success" id="abha_verify_otp_btn">
                                                                <span id="abha_verify_otp_spinner" class="spinner-border spinner-border-sm me-1 d-none"></span>
                                                                Confirm OTP
                                                            </button>
                                                            <button type="button" class="btn btn-outline-secondary" id="abha_resend_otp_btn">Resend OTP</button>
                                                            <button type="button" class="btn btn-link text-secondary px-0" id="abha_back_step1_btn">&larr; Back</button>
                                                        </div>
                                                    </div>

                                                    <!-- Step 3: (unused — Aadhaar verify-otp returns ABHA directly) -->
                                                    <div id="abha_step_3" style="display:none;"></div>

                                                    <!-- Step 4: ABHA Ready -->
                                                    <div id="abha_step_4" class="abha-panel" style="display:none;">
                                                        <div id="abha_created_result"></div>
                                                        <div id="abha_step4_alert" class="mt-2"></div>
                                                    </div>
                                                    </div>

                                                </div>
                                                
                                                <div class="tab-pane fade" id="abha-verify" role="tabpanel" aria-labelledby="abha-verify-tab">
                                                    <p class="text-muted small mb-3">Enter the patient's mobile number registered with ABDM to retrieve their ABHA profile.</p>
                                                    <!-- Phase 1: Mobile input -->
                                                    <div id="link_step_1">
                                                        <div class="row g-3 align-items-end">
                                                            <div class="col-md-3">
                                                                <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                                                                <input type="text" class="form-control" id="abha_link_mobile"
                                                                    placeholder="10-digit mobile" maxlength="10" inputmode="numeric" autocomplete="off">
                                                            </div>
                                                        </div>
                                                        <div id="link_step1_alert" class="mt-2"></div>
                                                        <div class="mt-3">
                                                            <button type="button" class="btn btn-primary" id="abha_link_send_otp_btn">
                                                                <span id="abha_link_send_spinner" class="spinner-border spinner-border-sm me-1 d-none"></span>
                                                                Send OTP
                                                            </button>
                                                        </div>
                                                    </div>
                                                    <!-- Phase 2: OTP verify -->
                                                    <div id="link_step_2" style="display:none;" class="mt-3">
                                                        <div class="row g-3 align-items-end">
                                                            <div class="col-md-3">
                                                                <label class="form-label">Enter OTP <span class="text-danger">*</span></label>
                                                                <input type="text" class="form-control form-control-lg text-center fw-bold"
                                                                    id="abha_link_otp_input" maxlength="6" placeholder="6-digit OTP"
                                                                    inputmode="numeric" autocomplete="one-time-code">
                                                            </div>
                                                        </div>
                                                        <div id="link_step2_alert" class="mt-2"></div>
                                                        <div class="mt-3 d-flex gap-2">
                                                            <button type="button" class="btn btn-success" id="abha_link_verify_otp_btn">
                                                                <span id="abha_link_verify_spinner" class="spinner-border spinner-border-sm me-1 d-none"></span>
                                                                Verify OTP
                                                            </button>
                                                            <button type="button" class="btn btn-outline-secondary" id="abha_link_resend_btn">Resend OTP</button>
                                                        </div>
                                                    </div>
                                                    <!-- Result -->
                                                    <div id="link_result" class="mt-3"></div>
                                                    <!-- Bridge test (keep) -->
                                                    <div class="mt-4 border-top pt-3">
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="abha_bridge_test_btn">
                                                            <span id="abha_bridge_test_spinner" class="spinner-border spinner-border-sm me-1 d-none"></span>
                                                            Test Middle Server
                                                        </button>
                                                        <div id="abha_bridge_test_result" class="mt-2"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                <!-- ============================================================ -->
                <!-- ABHA REGISTRATION METHODS (inside ABHA Management)           -->
                <!-- ============================================================ -->
                <div id="abha-register">
                  <div class="row">
                    <div class="col-12">
                      <!-- Active method banner -->
                      <div id="abhareg_active_banner" class="alert alert-primary d-flex align-items-center py-2 d-none mb-3">
                        <span id="abhareg_banner_icon" class="me-2 fs-5"></span>
                        <div>
                          <strong id="abhareg_banner_title"></strong>
                          <span id="abhareg_banner_sub" class="ms-2 small text-primary-emphasis"></span>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary ms-auto" onclick="abhaRegReset()">↩ Change Method</button>
                      </div>

                      <!-- Panel: Method 1 - By ABHA Number (also populated after QR scan) -->
                      <div id="abhareg_panel_number" class="abhareg-panel d-none">
                        <div id="abhareg_num_stepA">
                          <p class="text-muted small mb-2">Enter patient's 14-digit ABHA number or ABHA address (e.g., john@abdm).</p>
                          <div class="row g-2 align-items-end">
                            <div class="col-md-5">
                              <label class="form-label">ABHA Number / Address <span class="text-danger">*</span></label>
                              <div class="input-group">
                                <input type="text" id="abhareg_abha_input" class="form-control" placeholder="14-digit number or user@abdm" autocomplete="off">
                                <button type="button" id="abhareg_validate_btn" class="btn btn-outline-secondary">
                                  <span id="abhareg_validate_spinner" class="spinner-border spinner-border-sm me-1 d-none"></span>Validate
                                </button>
                              </div>
                              <div id="abhareg_abha_status" class="mt-1"></div>
                            </div>
                          </div>
                          <div id="abhareg_num_stepA_alert" class="mt-2"></div>
                          <div class="mt-3">
                            <button type="button" id="abhareg_goto_stepB" class="btn btn-primary d-none">
                              Continue — Enter Mobile <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                          </div>
                        </div>
                        <div id="abhareg_num_stepB" class="d-none mt-3">
                          <p class="text-muted small mb-2">Enter the mobile number registered with this ABHA. OTP will be sent to it.</p>
                          <div class="row g-2 align-items-end">
                            <div class="col-md-4">
                              <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                              <input type="text" id="abhareg_num_mobile" class="form-control" placeholder="10-digit mobile" maxlength="10" inputmode="numeric" autocomplete="off">
                            </div>
                          </div>
                          <div id="abhareg_num_stepB_alert" class="mt-2"></div>
                          <div class="mt-3 d-flex gap-2">
                            <button type="button" id="abhareg_num_send_otp_btn" class="btn btn-primary">
                              <span id="abhareg_num_send_spinner" class="spinner-border spinner-border-sm me-1 d-none"></span>Send OTP
                            </button>
                            <button type="button" id="abhareg_back_to_stepA" class="btn btn-link text-secondary">← Back</button>
                          </div>
                        </div>
                        <div id="abhareg_num_stepC" class="d-none mt-3">
                          <p class="text-muted small mb-2">Enter the 6-digit OTP received on the patient's mobile.</p>
                          <div class="row g-2">
                            <div class="col-md-3">
                              <label class="form-label">One-Time Password <span class="text-danger">*</span></label>
                              <input type="text" id="abhareg_num_otp_input" class="form-control form-control-lg text-center fw-bold" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="— — — — — —">
                            </div>
                          </div>
                          <div id="abhareg_num_stepC_alert" class="mt-2"></div>
                          <div class="mt-3 d-flex gap-2 flex-wrap">
                            <button type="button" id="abhareg_num_verify_otp_btn" class="btn btn-success">
                              <span id="abhareg_num_verify_spinner" class="spinner-border spinner-border-sm me-1 d-none"></span>Verify OTP
                            </button>
                            <button type="button" id="abhareg_num_resend_btn" class="btn btn-outline-secondary">Resend OTP</button>
                            <button type="button" id="abhareg_back_to_stepB" class="btn btn-link text-secondary">← Back</button>
                          </div>
                        </div>
                      </div>

                      <!-- Panel: Method 2 - Scan QR -->
                      <div id="abhareg_panel_qr" class="abhareg-panel d-none">
                        <button type="button" id="abhareg_qr_open_modal_btn" class="btn btn-primary btn-sm">
                          <i class="bi bi-upc-scan me-1"></i>Open QR Scanner
                        </button>
                        <div id="abhareg_qr_result" class="mt-2"></div>
                      </div>

                                            <!-- Panel: Method 3 - Facility QR -->
                      <div id="abhareg_panel_facility" class="abhareg-panel d-none">
                                                <div id="abhareg_facility_alert"></div>
                                                <div class="row g-3 align-items-start">
                                                    <div class="col-md-4 text-center">
                                                        <div class="border rounded bg-white p-3 d-inline-block shadow-sm" style="min-width:260px;min-height:260px">
                                                            <div id="abhareg_facility_loading" class="text-muted small py-5">
                                                                <span class="spinner-border spinner-border-sm me-1"></span>Loading facility QR...
                                                            </div>
                                                            <img id="abhareg_facility_qr_img" src="" alt="Health Facility QR" class="img-fluid d-none" style="max-width:230px">
                                                        </div>
                                                        <div class="mt-2 d-flex justify-content-center gap-2 flex-wrap">
                                                            <button type="button" id="abhareg_facility_refresh_btn" class="btn btn-outline-primary btn-sm">
                                                                <i class="bi bi-arrow-clockwise me-1"></i>Refresh QR
                                                            </button>
                                                            <button type="button" id="abhareg_facility_print_btn" class="btn btn-primary btn-sm d-none">
                                                                <i class="bi bi-printer me-1"></i>Print QR
                                                            </button>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-8">
                                                        <div class="alert alert-info mb-2">
                                                            <h6 class="fw-bold"><i class="bi bi-qr-code me-2"></i>Scan &amp; Share — Health Facility QR</h6>
                                                            <p class="mb-2">Display or print this QR at the OPD counter. The patient scans it using their ABHA / PHR app.</p>
                                                            <ol class="mb-2">
                                                                <li>Patient opens their <strong>ABHA app</strong> (or PHR app)</li>
                                                                <li>Selects "Scan Facility QR"</li>
                                                                <li>Scans this hospital QR code</li>
                                                                <li>Grants consent — profile appears in the ABDM OPD Queue automatically</li>
                                                            </ol>
                                                            <div class="small mb-1"><strong>Facility:</strong> <span id="abhareg_facility_name">—</span></div>
                                                            <div class="small"><strong>HFR ID:</strong> <span id="abhareg_facility_hfr">—</span></div>
                                                        </div>
                                                            <div class="d-flex align-items-center gap-2 flex-wrap mt-3">
                                                                <button type="button" class="btn btn-primary btn-sm" onclick="load_form('<?= base_url('AbdmOpdQueue') ?>', 'ABDM OPD Queue');">
                                                                    <i class="bi bi-ticket-perforated me-1"></i>Open ABDM OPD Queue
                                                                </button>
                                                                <span class="small text-muted">After the patient scans, confirm the incoming token here.</span>
                                                            </div>
                                                    </div>
                        </div>
                      </div>

                      <!-- Panel: Method 4 - Find ABHA by mobile (handled by AbhaMobileModal) -->
                      <div id="abhareg_panel_mobile" class="abhareg-panel d-none"></div>

                      <!-- Common result card (all methods) -->
                      <div id="abhareg_result" class="d-none mt-3">
                        <div class="card border-success shadow-sm">
                          <div class="card-header bg-success text-white d-flex align-items-center gap-2 py-2">
                            <i class="bi bi-check-circle-fill"></i>
                            <span id="abhareg_result_status_badge" class="fw-semibold"></span>
                          </div>
                          <div class="card-body">
                            <div class="d-flex align-items-start gap-3">
                              <img id="abhareg_result_photo" src="" alt="" class="rounded-circle d-none" style="width:64px;height:64px;object-fit:cover;border:3px solid #198754;flex-shrink:0">
                              <div id="abhareg_result_photo_ph" class="rounded-circle d-flex align-items-center justify-content-center bg-success-subtle" style="width:64px;height:64px;font-size:30px;flex-shrink:0">👤</div>
                              <div class="flex-grow-1">
                                <div class="fw-bold fs-5 mb-1" id="abhareg_result_name">—</div>
                                <div class="font-monospace fw-semibold text-primary mb-1" id="abhareg_result_abha"></div>
                                <div class="text-muted small mb-1" id="abhareg_result_details"></div>
                                <div id="abhareg_result_hms"></div>
                              </div>
                            </div>
                            <div class="mt-3 d-flex gap-2 flex-wrap">
                                                            <button type="button" id="abhareg_result_profile_btn" class="btn btn-success btn-sm d-none" data-url="">
                                <i class="bi bi-person-lines-fill me-1"></i>View Patient Profile
                                                            </button>
                              <a id="abhareg_result_card_btn" href="#" target="_blank" class="btn btn-outline-primary btn-sm d-none">
                                <i class="bi bi-card-image me-1"></i>Print ABHA Card
                              </a>
                              <button type="button" class="btn btn-outline-secondary btn-sm" onclick="abhaRegReset()">
                                <i class="bi bi-arrow-repeat me-1"></i>Register Another
                              </button>
                            </div>
                          </div>
                        </div>
                      </div>

                    </div>
                  </div>
                </div>
                <!-- /.ABHA REGISTRATION METHODS -->
                
                </div>
            </div>
        </div>
    </div>
</section>
<script>
    $(document).ready(function() {
        var csrfToken = function() {
            return $('input[name="<?= csrf_token() ?>"]').first().val() || '<?= csrf_hash() ?>';
        };

        /* ===== ON-DEMAND LAZY LOADER FOR ABHA MODALS ===== */
        window._abhaModalPromises = window._abhaModalPromises || {};
        var abhaModalMeta = {
            match:     { domId: 'abhaMatchModal',     globalName: 'AbhaPatientMatchModal' },
            verify:    { domId: 'abhaVerifyModal',    globalName: 'AbhaVerifyModal' },
            biometric: { domId: 'abhaBiometricModal', globalName: 'AbhaBiometricModal' },
            create:    { domId: 'abhaCreateModal',    globalName: 'AbhaCreateModal' },
            qr:        { domId: 'abhaQrModal',        globalName: 'AbhaQrModal' },
            mobile:    { domId: 'abhaMobileModal',    globalName: 'AbhaMobileModal' },
            aadhaar:   { domId: 'abhaAadhaarModal',   globalName: 'AbhaAadhaarModal' }
        };

        window.ensureAbhaModal = function(key) {
            var meta = abhaModalMeta[key];
            if (!meta) {
                return Promise.resolve(null);
            }
            if (window[meta.globalName] && document.getElementById(meta.domId)) {
                return Promise.resolve(window[meta.globalName]);
            }
            if (window._abhaModalPromises[key]) {
                return window._abhaModalPromises[key];
            }
            window._abhaModalPromises[key] = $.get('<?= base_url('billing/patient/abha_modal') ?>/' + encodeURIComponent(key))
                .then(function(html) {
                    if (!document.getElementById(meta.domId)) {
                        $('body').append(html);
                    }
                    return window[meta.globalName] || null;
                })
                .catch(function() {
                    delete window._abhaModalPromises[key];
                    return null;
                });
            return window._abhaModalPromises[key];
        };

        function openAbhaMatchModal(profile, candidates, onResolved) {
            window.ensureAbhaModal('match').then(function(matchApi) {
                if (matchApi) {
                    matchApi.open(profile, candidates || [], onResolved);
                } else if (typeof onResolved === 'function') {
                    onResolved(profile);
                }
            });
        }
        /* ===== END ON-DEMAND LAZY LOADER ===== */
        function pickApiMessage(resp, fallbackText) {
            var r = resp || {};
            var candidates = [
                r.error_text,
                r.message,
                r.description,
                r.error && r.error.message,
                r.error && r.error.description,
                r.error && r.error.code,
                r.data && r.data.message,
                r.data && r.data.description,
                r.data && r.data.error && r.data.error.message,
                r.data && r.data.error && r.data.error.description,
                r.data && r.data.error && r.data.error.code
            ];

            for (var i = 0; i < candidates.length; i++) {
                if (typeof candidates[i] === 'string' && candidates[i].trim() !== '') {
                    var val = candidates[i].trim();
                    if (/30\s*seconds/i.test(val)) {
                        val = val.replace(/30\s*seconds/gi, '60 seconds');
                    }
                    if (/UIDAI Error code/i.test(val) || /ABDM-1204/i.test(val) || /attempts.*exceeded/i.test(val) || /invalid.*otp/i.test(val) || /incorrect.*otp/i.test(val) || /otp.*match/i.test(val) || /otp.*expired/i.test(val)) {
                        if (/attempts.*exceeded/i.test(val) || /403/.test(val)) {
                            return 'Incorrect OTP. Maximum number of attempts exceeded. Please generate a fresh OTP and try again.';
                        }
                        return 'Incorrect OTP';
                    }
                    val = val.replace(/\s*\(Bridge Request ID:[^)]*\)/gi, '').replace(/^ABDM-\d+\s*:\s*/i, '');
                    if (/30\s*seconds/i.test(val)) {
                        val = val.replace(/30\s*seconds/gi, '60 seconds');
                    }
                    return val;
                }
            }

            if (/invalid.*otp|incorrect.*otp/i.test(fallbackText)) {
                return 'Incorrect OTP';
            }

            if (/30\s*seconds/i.test(fallbackText)) {
                return fallbackText.replace(/30\s*seconds/gi, '60 seconds');
            }

            return fallbackText;
        }
        /* ===================== ABHA CREATION WIZARD ===================== */
        (function () {
            var txnId  = null;   // transaction id from ABDM API
            var mobile = '';     // mobile to register with the new ABHA

            function abhaStep(step) {
                $('#abha_step_1,#abha_step_2,#abha_step_3,#abha_step_4').hide();
                $('#abha_step_' + step).show();
                // update progress nodes
                for (var i = 1; i <= 4; i++) {
                    var $n = $('#abha_node_' + i);
                    var $b = $('#abha_badge_' + i);
                    $n.removeClass('active done');
                    if (i < step) {
                        $n.addClass('done');
                        $b.html('<i class="fas fa-check fa-xs"></i>');
                    } else if (i === step) {
                        $n.addClass('active');
                        $b.text(i);
                    } else {
                        $b.text(i);
                    }
                }
            }

            function showAlert(containerId, type, msg) {
                $('#' + containerId).html('<div class="alert alert-' + type + ' py-2 mt-2">' + msg + '</div>');
            }

            // Apply inputmask to Aadhaar field
            $('#abha_aadhaar_masked').inputmask('9999-9999-9999');

            // Step 1 → Get OTP
            $('#abha_get_otp_btn').on('click', function() {
                var aadhaar = $('#abha_aadhaar_masked').val().replace(/\D/g, '');
                if (aadhaar.length !== 12) {
                    showAlert('abha_step1_alert', 'danger', 'Please enter a valid 12-digit Aadhaar number.');
                    return;
                }
                var mobileVal = $('#abha_reg_mobile').val().trim();
                if (!/^\d{10}$/.test(mobileVal)) {
                    showAlert('abha_step1_alert', 'danger', 'Please enter a valid 10-digit mobile number for ABHA.');
                    return;
                }
                if (!$('#abha_consent_chk').is(':checked')) {
                    showAlert('abha_step1_alert', 'warning', 'You must agree to the Terms and Conditions to proceed.');
                    return;
                }
                mobile = mobileVal;
                $('#abha_step1_alert').html('');
                $('#abha_get_otp_spinner').removeClass('d-none');
                $('#abha_get_otp_btn').prop('disabled', true);

                $.post('<?= base_url('abha/create/initiate') ?>', {
                    aadhaar: aadhaar,
                    auth_type: $('#abha_auth_type').val(),
                    '<?= csrf_token() ?>': csrfToken()
                }, function(resp) {
                    $('#abha_get_otp_spinner').addClass('d-none');
                    $('#abha_get_otp_btn').prop('disabled', false);
                    if (resp && resp.ok == 1) {
                        txnId = resp.txn_id || null;
                        abhaStep(2);
                    } else {
                        showAlert('abha_step1_alert', 'danger', pickApiMessage(resp, 'Failed to send OTP. Please try again.'));
                    }
                }, 'json').fail(function() {
                    $('#abha_get_otp_spinner').addClass('d-none');
                    $('#abha_get_otp_btn').prop('disabled', false);
                    showAlert('abha_step1_alert', 'danger', 'Server error. Please try again.');
                });
            });

            // Back to step 1
            $('#abha_back_step1_btn').on('click', function() { abhaStep(1); });

            // Resend OTP
            $('#abha_resend_otp_btn').on('click', function() {
                $('#abha_get_otp_btn').trigger('click');
            });

            function renderWizardStep4Result(resp) {
                var abhaNum  = resp.abha_number || '';
                var abhaDisp = abhaNum.replace(/(\d{2})(\d{4})(\d{4})(\d{4})/, '$1-$2-$3-$4');
                var abhaRaw  = abhaNum.replace(/\D/g, '');
                var patMsg   = '';
                if (resp.patient_id > 0) {
                    patMsg = resp.is_new_patient
                        ? '<span class="badge bg-success ms-1">New Patient Registered</span>'
                        : '<span class="badge bg-info ms-1">Patient Found</span>';
                    patMsg += ' <small class="text-muted">HMS ID: <strong>' + (resp.p_code || '') + '</strong></small>';
                }
                var cardBtn = abhaRaw.length === 14
                    ? ' <a href="<?= base_url('abha/card/') ?>' + abhaRaw + '" target="_blank" class="btn btn-sm btn-outline-primary mt-1"><i class="bi bi-card-image me-1"></i>View/Print ABHA Card</a>'
                    : '';
                $('#abha_created_result').html(
                    '<div class="alert alert-success">' +
                    '<i class="bi bi-check-circle-fill me-2"></i>' +
                    '<strong>ABHA Number Created!</strong><br>' +
                    (abhaDisp ? 'ABHA: <strong>' + abhaDisp + '</strong><br>' : '') +
                    (resp.name ? 'Name: ' + resp.name + '<br>' : '') +
                    patMsg +
                    cardBtn +
                    '</div>'
                );
                abhaStep(4);
            }

            // Step 2 → Verify OTP
            $('#abha_verify_otp_btn').on('click', function() {
                var otp = $('#abha_otp_input').val().trim();
                if (!/^\d{6}$/.test(otp)) {
                    showAlert('abha_step2_alert', 'danger', 'Please enter the 6-digit OTP.');
                    return;
                }
                $('#abha_step2_alert').html('');
                $('#abha_verify_otp_spinner').removeClass('d-none');
                $('#abha_verify_otp_btn').prop('disabled', true);

                $.post('<?= base_url('abha/create/verify_otp') ?>', {
                    otp: otp,
                    txn_id: txnId,
                    mobile: mobile,
                    '<?= csrf_token() ?>': csrfToken()
                }, function(resp) {
                    $('#abha_verify_otp_spinner').addClass('d-none');
                    $('#abha_verify_otp_btn').prop('disabled', false);
                    if (resp && resp.ok == 1) {
                        txnId = resp.txn_id || txnId;
                        if (resp.need_confirmation) {
                            openAbhaMatchModal(resp, resp.candidates || [], function(finalResp) {
                                renderWizardStep4Result(finalResp);
                            });
                        } else {
                            renderWizardStep4Result(resp);
                        }
                    } else {
                        showAlert('abha_step2_alert', 'danger', pickApiMessage(resp, 'Invalid OTP. Please try again.'));
                    }
                }, 'json').fail(function() {
                    $('#abha_verify_otp_spinner').addClass('d-none');
                    $('#abha_verify_otp_btn').prop('disabled', false);
                    showAlert('abha_step2_alert', 'danger', 'Server error. Please try again.');
                });
            });

        })();
        /* =============================================================== */

        /* ===== LINK ABHA (Verify tab) — Mobile OTP flow ===== */
        (function() {
            var linkTxnId = null;

            function linkAlert(id, type, msg) {
                $('#' + id).html(msg ? '<div class="alert alert-' + type + ' py-2 mt-2">' + msg + '</div>' : '');
            }

            $('#abha_link_send_otp_btn').on('click', function() {
                var mobile = $('#abha_link_mobile').val().trim();
                if (!/^\d{10}$/.test(mobile)) {
                    linkAlert('link_step1_alert', 'danger', 'Please enter a valid 10-digit mobile number.');
                    return;
                }
                linkAlert('link_step1_alert', '', '');
                $('#abha_link_send_spinner').removeClass('d-none');
                $('#abha_link_send_otp_btn').prop('disabled', true);

                $.post('<?= base_url('abha/create/communication') ?>', {
                    mobile: mobile,
                    '<?= csrf_token() ?>': csrfToken()
                }, function(resp) {
                    $('#abha_link_send_spinner').addClass('d-none');
                    $('#abha_link_send_otp_btn').prop('disabled', false);
                    if (resp && resp.ok == 1) {
                        linkTxnId = resp.txn_id || null;
                        $('#link_step_2').show();
                        linkAlert('link_step1_alert', 'success', 'OTP sent to mobile ending ' + mobile.slice(-4) + '.');
                    } else {
                        linkAlert('link_step1_alert', 'danger', pickApiMessage(resp, 'Failed to send OTP.'));
                    }
                }, 'json').fail(function() {
                    $('#abha_link_send_spinner').addClass('d-none');
                    $('#abha_link_send_otp_btn').prop('disabled', false);
                    linkAlert('link_step1_alert', 'danger', 'Server error. Please try again.');
                });
            });

            $('#abha_link_resend_btn').on('click', function() {
                $('#abha_link_otp_input').val('');
                $('#link_step_2').hide();
                linkAlert('link_step2_alert', '', '');
                $('#abha_link_send_otp_btn').trigger('click');
            });

            function renderLinkResult(resp) {
                var abhaNum  = resp.abha_number || '';
                var abhaDisp = abhaNum.replace(/(\d{2})(\d{4})(\d{4})(\d{4})/, '$1-$2-$3-$4');
                var abhaRaw  = abhaNum.replace(/\D/g, '');
                var patMsg   = '';
                if (resp.patient_id > 0) {
                    patMsg = resp.is_new_patient
                        ? '<span class="badge bg-success ms-1">New Patient Registered</span>'
                        : '<span class="badge bg-info ms-1">Patient Found</span>';
                    patMsg += ' <small class="text-muted">HMS ID: <strong>' + (resp.p_code || '') + '</strong></small>';
                }
                var cardBtn = abhaRaw.length === 14
                    ? '<br><a href="<?= base_url('abha/card/') ?>' + abhaRaw + '" target="_blank" class="btn btn-sm btn-outline-primary mt-2"><i class="bi bi-card-image me-1"></i>View/Print ABHA Card</a>'
                    : '';
                $('#link_result').html(
                    '<div class="alert alert-success">' +
                    '<i class="bi bi-check-circle-fill me-2"></i>' +
                    '<strong>ABHA Found!</strong><br>' +
                    (abhaDisp ? 'ABHA: <strong>' + abhaDisp + '</strong><br>' : '') +
                    (resp.name   ? 'Name: '   + resp.name   + '<br>' : '') +
                    (resp.gender ? 'Gender: ' + resp.gender + '<br>' : '') +
                    (resp.dob    ? 'DOB: '    + resp.dob    + '<br>' : '') +
                    patMsg + cardBtn +
                    '</div>'
                );
            }

            $('#abha_link_verify_otp_btn').on('click', function() {
                var otp = $('#abha_link_otp_input').val().trim();
                if (!/^\d{6}$/.test(otp)) {
                    linkAlert('link_step2_alert', 'danger', 'Please enter the 6-digit OTP.');
                    return;
                }
                linkAlert('link_step2_alert', '', '');
                $('#abha_link_verify_spinner').removeClass('d-none');
                $('#abha_link_verify_otp_btn').prop('disabled', true);

                $.post('<?= base_url('abha/create/verify_comm_otp') ?>', {
                    otp: otp,
                    txn_id: linkTxnId,
                    mobile: $('#abha_link_mobile').val().trim(),
                    '<?= csrf_token() ?>': csrfToken()
                }, function(resp) {
                    $('#abha_link_verify_spinner').addClass('d-none');
                    $('#abha_link_verify_otp_btn').prop('disabled', false);
                    if (resp && resp.ok == 1) {
                        if (resp.need_confirmation) {
                            openAbhaMatchModal(resp, resp.candidates || [], function(finalResp) {
                                renderLinkResult(finalResp);
                            });
                        } else {
                            renderLinkResult(resp);
                        }
                    } else {
                        linkAlert('link_step2_alert', 'danger', pickApiMessage(resp, 'OTP verification failed.'));
                    }
                }, 'json').fail(function() {
                    $('#abha_link_verify_spinner').addClass('d-none');
                    $('#abha_link_verify_otp_btn').prop('disabled', false);
                    linkAlert('link_step2_alert', 'danger', 'Server error. Please try again.');
                });
            });
        })();
        /* =============================================================== */

        $('#abha_bridge_test_btn').on('click', function() {
            var abhaId = '12345678901234';

            $('#abha_bridge_test_result').html('');
            $('#abha_bridge_test_spinner').removeClass('d-none');
            $('#abha_bridge_test_btn').prop('disabled', true);

            $.post('<?= base_url('AbdmGateway/bridge_test_event') ?>', {
                abha_id: abhaId,
                '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').first().val()
            }, function(resp) {
                $('#abha_bridge_test_spinner').addClass('d-none');
                $('#abha_bridge_test_btn').prop('disabled', false);

                if (resp && resp.ok == 1) {
                    var html = '<div class="alert alert-success py-2">'
                        + '<strong>' + (resp.message || 'Bridge test success') + '</strong><br>'
                        + 'Connector: <code>' + (resp.connector || '-') + '</code><br>'
                        + 'Bridge URL: <code>' + (resp.bridge_url || '-') + '</code><br>'
                        + 'Queue ID: <code>' + (resp.queue_id || '-') + '</code>'
                        + '</div>';
                    $('#abha_bridge_test_result').html(html);
                } else {
                    $('#abha_bridge_test_result').html('<div class="alert alert-danger py-2">' + pickApiMessage(resp, 'Bridge test failed') + '</div>');
                }
            }, 'json').fail(function(xhr) {
                $('#abha_bridge_test_spinner').addClass('d-none');
                $('#abha_bridge_test_btn').prop('disabled', false);
                var msg = 'Bridge test failed due to server error.';
                if (xhr && xhr.responseJSON && xhr.responseJSON.error_text) {
                    msg = xhr.responseJSON.error_text;
                }
                $('#abha_bridge_test_result').html('<div class="alert alert-danger py-2">' + msg + '</div>');
            });
        });

        /* ===================== ABHA REGISTRATION WIZARD ===================== */
        (function() {
            var regTxnId     = null;
            var facilityQrLoaded = false;
            var csrf         = function() { return $('input[name="<?= csrf_token() ?>"]').first().val(); };

            var methodMeta = {
                number:   { icon: '🆔', title: 'By ABHA Number or ID', sub: 'Secure modal verification' },
                address:  { icon: '@',   title: 'By ABHA Address',      sub: 'Secure modal verification' },
                qr:       { icon: '📷', title: 'Scan Patient ABHA QR',   sub: 'Scan QR → patient details' },
                facility: { icon: '🏥', title: 'Scan Facility QR',       sub: 'Patient scans via ABHA app' },
                mobile:   { icon: '📱', title: 'Find ABHA via Mobile',   sub: 'Find an ABHA linked to this mobile number' },
                aadhaar:  { icon: '🪪', title: 'Find ABHA via Aadhaar',  sub: 'Retrieve ABHA using 12-digit Aadhaar number' }
            };

            window.abhaRegSelectMethod = function(method) {
                regTxnId = null;
                $('.abhareg-method-card').removeClass('border-primary bg-primary-subtle shadow-sm');
                $('[data-method="' + method + '"]').addClass('border-primary bg-primary-subtle shadow-sm');
                var m = methodMeta[method];
                $('#abhareg_banner_icon').text(m.icon);
                $('#abhareg_banner_title').text(m.title);
                $('#abhareg_banner_sub').text(m.sub);
                $('#abhareg_active_banner').removeClass('d-none');
                $('.abhareg-panel').addClass('d-none');
                $('#abhareg_panel_' + method).removeClass('d-none');
                $('#abhareg_result').addClass('d-none');
                if (method === 'number') {
                    $('#abhareg_panel_number').addClass('d-none');
                    openAbhaAccountVerification('', null, 'number');
                } else if (method === 'address') {
                    $('#abhareg_panel_number').addClass('d-none');
                    openAbhaAccountVerification('', null, 'address');
                } else if (method === 'mobile') {
                    $('#abhareg_panel_mobile').addClass('d-none');
                    openAbhaMobileVerification();
                } else if (method === 'aadhaar') {
                    $('#abhareg_panel_mobile').addClass('d-none');
                    openAbhaAadhaarVerification();
                } else if (method === 'qr') { openAbhaQrScan(); }
                if (method === 'facility') { loadFacilityQr(false); }
            };

            function openAbhaAadhaarVerification() {
                window.ensureAbhaModal('aadhaar').then(function(modalApi) {
                    if (!modalApi) {
                        alert('Unable to load ABHA Aadhaar verification modal. Please try again.');
                        return;
                    }
                    modalApi.open('', function(profile) {
                        if (profile && profile.need_confirmation === false && Number(profile.patient_id || 0) > 0) {
                            showRegResult(profile);
                            return;
                        }
                        openAbhaMatchModal(profile, profile.candidates || [], function(finalResponse) {
                            showRegResult(finalResponse);
                        });
                    });
                });
            }

            function openAbhaMobileVerification() {
                window.ensureAbhaModal('mobile').then(function(modalApi) {
                    if (!modalApi) {
                        alert('Unable to load ABHA mobile verification modal. Please try again.');
                        return;
                    }
                    modalApi.open('', function(profile) {
                        if (profile && profile.need_confirmation === false && Number(profile.patient_id || 0) > 0) {
                            showRegResult(profile);
                            return;
                        }
                        openAbhaMatchModal(profile, profile.candidates || [], function(finalResponse) {
                            showRegResult(finalResponse);
                        });
                    });
                });
            }

            function openAbhaQrScan() {
                window.ensureAbhaModal('qr').then(function(modalApi) {
                    if (!modalApi) {
                        regAlert('abhareg_qr_result', 'danger', 'Unable to load ABHA QR modal. Please try again.');
                        return;
                    }
                    modalApi.open(function(profile) {
                        openAbhaMatchModal(profile, profile.candidates || [], function(finalResponse) {
                            showRegResult(finalResponse);
                        });
                    });
                });
            }

            function openAbhaAccountVerification(identifier, lookupResponse, lookupType) {
                window.ensureAbhaModal('verify').then(function(modalApi) {
                    if (!modalApi) {
                        regAlert('abhareg_num_stepA_alert', 'danger', 'Unable to load ABHA verification modal. Please try again.');
                        return;
                    }
                    modalApi.open(identifier || '', lookupResponse || null, function(profile) {
                        if (profile && profile.need_confirmation === false && Number(profile.patient_id || 0) > 0) {
                            showRegResult(profile);
                            return;
                        }
                        openAbhaMatchModal(profile, profile.candidates || [], function(finalResponse) {
                            showRegResult(finalResponse);
                        });
                    }, lookupType || 'number');
                });
            }

            window.openAbhaBiometricVerification = function(autoMode, abhaNumber, customCallback) {
                window.ensureAbhaModal('biometric').then(function(modalApi) {
                    if (!modalApi) {
                        alert('Unable to load ABHA biometric verification modal. Please try again.');
                        return;
                    }
                    modalApi.open({
                        autoMode: autoMode || '',
                        abhaNumber: abhaNumber || '',
                        onVerified: function(profile) {
                            if (typeof customCallback === 'function') {
                                customCallback(profile);
                                return;
                            }
                            if (profile && profile.need_confirmation === false && Number(profile.patient_id || 0) > 0) {
                                showRegResult(profile);
                                return;
                            }
                            openAbhaMatchModal(profile, profile.candidates || [], function(finalResponse) {
                                showRegResult(finalResponse);
                            });
                        }
                    });
                });
            };

            $(document).off('click.abhaLauncher').on('click.abhaLauncher', '#abha_open_create_modal_btn', function() {
                var $btn = $(this);
                var origHtml = $btn.html();
                $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading...');
                window.ensureAbhaModal('create').then(function(modalApi) {
                    $btn.prop('disabled', false).html(origHtml);
                    if (!modalApi) {
                        alert('Unable to load ABHA create modal. Please try again.');
                        return;
                    }
                    modalApi.open(function(profile) {
                        if (profile && profile.need_confirmation === false && Number(profile.patient_id || 0) > 0) {
                            if (typeof showRegResult === 'function') showRegResult(profile);
                            return;
                        }
                        openAbhaMatchModal(profile, profile.candidates || [], function(finalResponse) {
                            if (typeof showRegResult === 'function') showRegResult(finalResponse);
                        });
                    }, $('#input_mphone1').val(), $('#input_name').val());
                });
            }).on('click.abhaLauncher', '#abha_open_verify_modal_btn', function() {
                openAbhaAccountVerification('', null);
            });

            window.abhaRegReset = function() {
                regTxnId = null;
                $('.abhareg-method-card').removeClass('border-primary bg-primary-subtle shadow-sm');
                $('#abhareg_active_banner').addClass('d-none');
                $('.abhareg-panel').addClass('d-none');
                $('#abhareg_result').addClass('d-none');
                $('#abhareg_abha_input').val('');
                $('#abhareg_abha_status,#abhareg_num_stepA_alert,#abhareg_num_stepB_alert,#abhareg_num_stepC_alert').html('');
                $('#abhareg_num_mobile,#abhareg_num_otp_input').val('');
                $('#abhareg_num_stepB,#abhareg_num_stepC').addClass('d-none');
                $('#abhareg_num_stepA').removeClass('d-none');
                $('#abhareg_goto_stepB').addClass('d-none');
            };

            function loadFacilityQr(force, onReady) {
                if (facilityQrLoaded && !force) {
                    if (typeof onReady === 'function') { onReady(true); }
                    return;
                }

                $('#abhareg_facility_alert').html('');
                $('#abhareg_facility_loading').removeClass('d-none').html('<span class="spinner-border spinner-border-sm me-1"></span>Loading facility QR...');
                $('#abhareg_facility_qr_img,#abhareg_facility_print_btn').addClass('d-none');
                $('#abhareg_facility_refresh_btn').prop('disabled', true);

                $.getJSON('<?= base_url('abha/register/facility_qr') ?>', function(resp) {
                    if (!resp || resp.ok != 1 || !resp.qr_data) {
                        var msg = pickApiMessage(resp, 'Unable to load Health Facility QR.');
                        $('#abhareg_facility_loading').html('');
                        $('#abhareg_facility_alert').html('<div class="alert alert-danger py-2">' + msg + '</div>');
                        if (typeof onReady === 'function') { onReady(false, msg); }
                        return;
                    }

                    var qrData = String(resp.qr_data || '');
                    if (qrData && qrData.indexOf('data:image') !== 0) {
                        qrData = 'data:image/png;base64,' + qrData;
                    }

                    facilityQrLoaded = true;
                    $('#abhareg_facility_qr_img').attr('src', qrData).removeClass('d-none');
                    $('#abhareg_facility_loading').addClass('d-none');
                    $('#abhareg_facility_print_btn').removeClass('d-none');
                    $('#abhareg_facility_name').text(resp.hospital_name || '—');
                    $('#abhareg_facility_hfr').text(resp.hfr_id || '—');
                    $('#abhareg_facility_qr_img').data('hospitalName', resp.hospital_name || 'Health Facility');
                    $('#abhareg_facility_qr_img').data('hfrId', resp.hfr_id || '');
                    if (typeof onReady === 'function') { onReady(true); }
                }).fail(function(xhr) {
                    var msg = 'Unable to load Health Facility QR.';
                    if (xhr && xhr.responseJSON && xhr.responseJSON.error_text) {
                        msg = xhr.responseJSON.error_text;
                    }
                    $('#abhareg_facility_loading').html('');
                    $('#abhareg_facility_alert').html('<div class="alert alert-danger py-2">' + msg + '</div>');
                    if (typeof onReady === 'function') { onReady(false, msg); }
                }).always(function() {
                    $('#abhareg_facility_refresh_btn').prop('disabled', false);
                });
            }

            function printFacilityQr() {
                var qrSrc = $('#abhareg_facility_qr_img').attr('src') || '';
                if (!qrSrc) {
                    return;
                }

                var hospitalName = $('#abhareg_facility_qr_img').data('hospitalName') || 'Health Facility';
                var hfrId = $('#abhareg_facility_qr_img').data('hfrId') || '';
                var safeHospitalName = $('<div>').text(hospitalName).html();
                var safeHfrId = $('<div>').text(hfrId).html();
                var printWindow = window.open('', '_blank', 'width=520,height=680');
                if (!printWindow) {
                    alert('Please allow pop-ups to print the facility QR.');
                    return;
                }

                var htmlContent = '<!doctype html><html><' + 'head><title>Health Facility QR<' + '/title>'
                    + '<style>body{font-family:Arial,sans-serif;text-align:center;padding:28px;color:#111}h2{margin:0 0 8px;font-size:22px}.muted{color:#555;margin-bottom:18px}.qr{width:320px;max-width:90%;border:1px solid #ddd;padding:14px}.hint{margin-top:18px;font-size:14px;line-height:1.5}@media print{button{display:none}}</style>'
                    + '<' + '/head><body><h2>' + safeHospitalName + '</h2>'
                    + '<div class="muted">Health Facility QR' + (safeHfrId ? ' | HFR ID: ' + safeHfrId : '') + '</div>'
                    + '<img class="qr" src="' + qrSrc + '" alt="Health Facility QR">'
                    + '<div class="hint">Scan this QR using ABHA / PHR app for Scan &amp; Share OPD registration.</div>'
                    + '<p><button onclick="window.print()">Print</button></p></body></html>';
                printWindow.document.write(htmlContent);
                printWindow.document.close();
                printWindow.focus();
            }

            function regAlert(id, type, msg) {
                $('#' + id).html(msg ? '<div class="alert alert-' + type + ' py-2">' + msg + '</div>' : '');
            }

            function showRegResult(resp) {
                var abhaNum  = resp.abha_number || '';
                var abhaDisp = abhaNum.replace(/(\d{2})(\d{4})(\d{4})(\d{4})/, '$1-$2-$3-$4');
                var abhaRaw  = abhaNum.replace(/\D/g, '');
                var isNew    = resp.is_new_patient;
                var patId    = resp.patient_id || 0;
                var pCode    = resp.p_code || '';
                var badge    = isNew
                    ? '<span class="badge bg-success me-2">New Patient Registered</span>'
                    : '<span class="badge bg-info text-dark me-2">Returning Patient Found</span>';
                $('#abhareg_result_status_badge').html(badge + 'Identity Verified via ABHA');
                $('#abhareg_result_name').text(resp.name || '—');
                $('#abhareg_result_abha').text(abhaDisp || '');
                var details = [];
                if (resp.gender) details.push(resp.gender==='M'||resp.gender==='1'?'Male':(resp.gender==='F'||resp.gender==='2'?'Female':resp.gender));
                if (resp.dob)    details.push('DOB: ' + resp.dob);
                if (resp.mobile) details.push('Mobile: ' + String(resp.mobile).replace(/(\d{6})(\d{4})/, '******$2'));
                $('#abhareg_result_details').text(details.join(' | '));
                $('#abhareg_result_hms').html(pCode ? '<small class="text-muted">HMS ID: <strong>' + pCode + '</strong></small>' : '');
                if (resp.photo) {
                    var src = String(resp.photo).startsWith('data:') ? resp.photo : 'data:image/jpeg;base64,' + resp.photo;
                    $('#abhareg_result_photo').attr('src', src).removeClass('d-none');
                    $('#abhareg_result_photo_ph').addClass('d-none');
                } else {
                    $('#abhareg_result_photo').addClass('d-none');
                    $('#abhareg_result_photo_ph').removeClass('d-none');
                }
                if (patId > 0) {
                    $('#abhareg_result_profile_btn').attr('data-url', '<?= base_url('billing/patient/person_record') ?>/' + patId).removeClass('d-none');
                }
                if (abhaRaw.length === 14) {
                    $('#abhareg_result_card_btn').attr('href', '<?= base_url('abha/card/') ?>' + abhaRaw).removeClass('d-none');
                }
                $('#abhareg_result').removeClass('d-none');
                $('html,body').animate({ scrollTop: $('#abhareg_result').offset().top - 80 }, 400);
            }

            // --- Method 1: Validate ABHA ---
            $('#abhareg_validate_btn').on('click', function() {
                var abha = $('#abhareg_abha_input').val().trim();
                if (!abha) { regAlert('abhareg_num_stepA_alert', 'warning', 'Please enter ABHA number or address.'); return; }
                regAlert('abhareg_num_stepA_alert', '', '');
                $('#abhareg_abha_status').html('');
                $('#abhareg_goto_stepB').addClass('d-none');
                $('#abhareg_validate_spinner').removeClass('d-none');
                $('#abhareg_validate_btn').prop('disabled', true);
                $.post('<?= base_url('abha/register/validate') ?>', {
                    abha_id: abha,
                    '<?= csrf_token() ?>': csrf()
                }, function(resp) {
                    $('#abhareg_validate_spinner').addClass('d-none');
                    $('#abhareg_validate_btn').prop('disabled', false);
                    if (resp && resp.ok == 1 && resp.status === 'VALID') {
                        $('#abhareg_abha_status').html('<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>VALID</span>');
                        openAbhaAccountVerification(abha, resp);
                    } else {
                        var msg = pickApiMessage(resp, (resp && resp.status ? 'Status: ' + resp.status : 'ABHA not found or invalid.'));
                        regAlert('abhareg_num_stepA_alert', 'danger', msg);
                        $('#abhareg_abha_status').html('<span class="badge bg-danger">INVALID</span>');
                    }
                }, 'json').fail(function() {
                    $('#abhareg_validate_spinner').addClass('d-none');
                    $('#abhareg_validate_btn').prop('disabled', false);
                    regAlert('abhareg_num_stepA_alert', 'danger', 'Server error during validation.');
                });
            });

            $('#abhareg_goto_stepB').on('click', function() {
                $('#abhareg_num_stepA').addClass('d-none');
                $('#abhareg_num_stepB').removeClass('d-none');
                $('#abhareg_num_mobile').focus();
            });
            $('#abhareg_back_to_stepA').on('click', function() {
                $('#abhareg_num_stepB').addClass('d-none');
                $('#abhareg_num_stepA').removeClass('d-none');
            });
            $('#abhareg_back_to_stepB').on('click', function() {
                $('#abhareg_num_stepC').addClass('d-none');
                $('#abhareg_num_stepB').removeClass('d-none');
            });

            // --- Shared OTP functions ---
            function sendOtpToMobile(mobile, alertId, spinId, btnId, onSuccess) {
                if (!/^\d{10}$/.test(mobile)) { regAlert(alertId, 'warning', 'Please enter a valid 10-digit mobile number.'); return; }
                regAlert(alertId, '', '');
                $('#' + spinId).removeClass('d-none');
                $('#' + btnId).prop('disabled', true);
                $.post('<?= base_url('abha/create/communication') ?>', {
                    mobile: mobile, '<?= csrf_token() ?>': csrf()
                }, function(resp) {
                    $('#' + spinId).addClass('d-none');
                    $('#' + btnId).prop('disabled', false);
                    if (resp && resp.ok == 1) {
                        regTxnId = resp.txn_id || null;
                        onSuccess(mobile);
                    } else {
                        regAlert(alertId, 'danger', pickApiMessage(resp, 'Failed to send OTP.'));
                    }
                }, 'json').fail(function() {
                    $('#' + spinId).addClass('d-none');
                    $('#' + btnId).prop('disabled', false);
                    regAlert(alertId, 'danger', 'Server error. Please try again.');
                });
            }

            function verifyOtpFromMobile(otp, alertId, spinId, btnId, mobile) {
                if (!/^\d{6}$/.test(otp)) { regAlert(alertId, 'warning', 'Please enter the 6-digit OTP.'); return; }
                regAlert(alertId, '', '');
                $('#' + spinId).removeClass('d-none');
                $('#' + btnId).prop('disabled', true);
                $.post('<?= base_url('abha/create/verify_comm_otp') ?>', {
                    otp: otp, txn_id: regTxnId, mobile: mobile || '', '<?= csrf_token() ?>': csrf()
                }, function(resp) {
                    $('#' + spinId).addClass('d-none');
                    $('#' + btnId).prop('disabled', false);
                    if (resp && resp.ok == 1) {
                        if (resp.need_confirmation) {
                            openAbhaMatchModal(resp, resp.candidates || [], function(finalResp) {
                                showRegResult(finalResp);
                            });
                        } else {
                            showRegResult(resp);
                        }
                    } else {
                        regAlert(alertId, 'danger', pickApiMessage(resp, 'OTP verification failed.'));
                    }
                }, 'json').fail(function() {
                    $('#' + spinId).addClass('d-none');
                    $('#' + btnId).prop('disabled', false);
                    regAlert(alertId, 'danger', 'Server error. Please try again.');
                });
            }

            // Method 1 Send/Verify
            $('#abhareg_num_send_otp_btn').on('click', function() {
                sendOtpToMobile($('#abhareg_num_mobile').val().trim(), 'abhareg_num_stepB_alert', 'abhareg_num_send_spinner', 'abhareg_num_send_otp_btn', function() {
                    $('#abhareg_num_stepB').addClass('d-none');
                    $('#abhareg_num_stepC').removeClass('d-none');
                    $('#abhareg_num_otp_input').focus();
                });
            });
            $('#abhareg_num_verify_otp_btn').on('click', function() {
                verifyOtpFromMobile($('#abhareg_num_otp_input').val().trim(), 'abhareg_num_stepC_alert', 'abhareg_num_verify_spinner', 'abhareg_num_verify_otp_btn', $('#abhareg_num_mobile').val().trim());
            });
            $('#abhareg_num_resend_btn').on('click', function() {
                $('#abhareg_num_stepC').addClass('d-none');
                $('#abhareg_num_stepB').removeClass('d-none');
                $('#abhareg_num_otp_input').val('');
            });

            // --- Method 2: QR Scanner ---
            $('#abhareg_qr_open_modal_btn').on('click', function() { openAbhaQrScan(); });
            $('#abhareg_facility_print_launch_btn').on('click', function() {
                var $btn = $(this);
                var original = $btn.html();
                $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading QR');
                loadFacilityQr(false, function(ok, msg) {
                    $btn.prop('disabled', false).html(original);
                    if (ok) { printFacilityQr(); return; }
                    alert(msg || 'Unable to load the Health Facility QR.');
                });
            });
            $('#abhareg_facility_refresh_btn').on('click', function() { loadFacilityQr(true); });
            $('#abhareg_facility_print_btn').on('click', function() { printFacilityQr(); });

            // Enter key on OTP fields
            $('#abhareg_num_otp_input').on('keypress', function(e) {
                if (e.which === 13) { $('#abhareg_num_verify_otp_btn').trigger('click'); }
            });

            $('#abhareg_result_profile_btn').on('click', function() {
                var url = ($(this).attr('data-url') || '').toString().trim();
                if (url === '') {
                    return;
                }
                load_form(url, 'Patient Profile');
            });
        })();
        /* ===== END ABHA REGISTRATION WIZARD ===== */

    });
</script>
