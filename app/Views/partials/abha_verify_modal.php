<?= view('partials/abdm_rd_service_js') ?>
<style>
    .abha-verify-modal .modal-content { border:0; border-radius:12px; overflow:hidden; }
    .abha-verify-modal .modal-header { border-bottom:1px solid #e5eaf1; padding:18px 22px; background:#f8fafc; }
    .abha-verify-modal .modal-body { padding:22px; }
    .abha-verify-steps { display:flex; justify-content:center; align-items:center; margin-bottom:24px; gap:4px; flex-wrap:wrap; }
    .abha-verify-step { display:flex; align-items:center; color:#8792a3; font-size:13px; font-weight:500; }
    .abha-verify-step:not(:last-child)::after { content:""; width:36px; height:2px; background:#dce3ec; margin:0 8px; }
    .abha-verify-step.done:not(:last-child)::after { background:#356cf4; }
    .abha-verify-step span { width:30px; height:30px; display:grid; place-items:center; border-radius:50%; background:#eef2f6; font-weight:700; }
    .abha-verify-step.active span { color:#1748ce; background:#fff; border:2px solid #356cf4; box-shadow:0 0 0 4px #edf2ff; }
    .abha-verify-step.done span { color:#fff; background:#356cf4; }
    .abha-auth-option { display:block; border:1px solid #dce3ec; border-radius:8px; padding:14px; cursor:pointer; }
    .abha-auth-option:has(input:checked) { border-color:#356cf4; background:#edf2ff; box-shadow:0 0 0 1px #356cf4; }
    .abha-profile-list { margin:0; }
    .abha-profile-list>div { display:grid; grid-template-columns:150px minmax(0,1fr); gap:14px; padding:10px 0; border-bottom:1px solid #edf0f4; }
    .abha-profile-list dt { color:#6b7688; font-weight:500; }
    .abha-profile-list dd { margin:0; text-align:right; font-weight:600; overflow-wrap:anywhere; }
    .abha-card-preview { min-height:230px; display:grid; place-items:center; border:1px solid #dce3ec; background:#f8fafc; border-radius:8px; padding:10px; }
    .abha-card-preview img { max-width:100%; max-height:360px; object-fit:contain; }
    .abha-vbio-camera-wrap { position:relative; width:100%; max-width:520px; aspect-ratio:4/3; background:#0f172a; border-radius:10px; overflow:hidden; margin:0 auto; border:2px solid #cbd5e1; }
    .abha-vbio-camera-wrap video, .abha-vbio-camera-wrap canvas { width:100%; height:100%; object-fit:cover; display:block; }
    .abha-vbio-face-guide { position:absolute; inset:0; pointer-events:none; display:flex; align-items:center; justify-content:center; }
    .abha-vbio-face-guide::after { content:""; width:44%; height:68%; border:2px dashed rgba(255,255,255,0.75); border-radius:50%; box-shadow:0 0 0 9999px rgba(15,23,42,0.25); }
    @media (max-width:575.98px) { .abha-verify-modal .modal-body{padding:16px}.abha-verify-step:not(:last-child)::after{width:22px}.abha-profile-list>div{grid-template-columns:110px minmax(0,1fr)} }
</style>

<div class="modal fade abha-verify-modal" id="abhaVerifyModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-shield-check text-primary me-2"></i>Verify or Find ABHA Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="abha-verify-steps" aria-label="Verification progress">
                    <div class="abha-verify-step active" data-step="1"><span>1</span><small class="d-none d-md-inline ms-1">Account</small></div>
                    <div class="abha-verify-step" data-step="2"><span>2</span><small class="d-none d-md-inline ms-1">Auth Method</small></div>
                    <div class="abha-verify-step" data-step="3"><span>3</span><small class="d-none d-md-inline ms-1">Verify</small></div>
                    <div class="abha-verify-step" data-step="4"><span>4</span><small class="d-none d-md-inline ms-1">Verified Profile</small></div>
                </div>
                <div id="abhaVerifyAlert"></div>

                <!-- Step 1: Enter ABHA Number/ID + inline OTP / Fingerprint / Face buttons -->
                <section id="abhaVerifyStep1">
                    <label class="form-label fw-semibold" for="abhaVerifyIdentifier" id="abhaVerifyIdentifierLabel">ABHA Number or ID</label>
                    <div class="input-group input-group-lg">
                        <span class="input-group-text"><i class="bi bi-person-vcard"></i></span>
                        <input type="text" class="form-control" id="abhaVerifyIdentifier" placeholder="91-0000-0000-0000" autocomplete="off">
                        <button type="button" class="btn btn-primary" id="abhaVerifyLookupBtn"><i class="bi bi-search me-1"></i>Find Account</button>
                        <button type="button" class="btn btn-outline-primary" id="abhaVerifyBiometricFpBtn" title="Verify via Mantra MFS110 Fingerprint"><i class="bi bi-fingerprint me-1"></i>Fingerprint</button>
                        <button type="button" class="btn btn-outline-success" id="abhaVerifyBiometricFaceBtn" title="Verify via PC Webcam Face"><i class="bi bi-camera-video me-1"></i>Face</button>
                    </div>
                    <div class="form-text mt-2" id="abhaVerifyIdentifierHelp">Enter the patient's 14-digit ABHA Number or ID, then choose <strong>Find Account</strong> (OTP), <strong>Fingerprint</strong> (MFS110), or <strong>Face</strong> (Webcam).</div>
                </section>

                <!-- Step 2: Choose OTP / Biometric Method after lookup -->
                <section id="abhaVerifyStep2" class="d-none">
                    <div class="mb-3"><strong id="abhaVerifyFoundName"></strong><div class="text-muted small" id="abhaVerifyFoundIdentity"></div></div>
                    <p class="mb-2">Choose how to verify this ABHA account.</p>
                    <div id="abhaVerifyAuthOptions" class="d-grid gap-2"></div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4">
                        <button type="button" class="btn btn-outline-secondary" id="abhaVerifyBackLookupBtn"><i class="bi bi-arrow-left me-1"></i>Back</button>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-primary" id="abhaVerifyStep2FpBtn"><i class="bi bi-fingerprint me-1"></i>Verify by Fingerprint</button>
                            <button type="button" class="btn btn-outline-success" id="abhaVerifyStep2FaceBtn"><i class="bi bi-camera-video me-1"></i>Verify by Face</button>
                            <button type="button" class="btn btn-primary" id="abhaVerifySendOtpBtn"><i class="bi bi-send me-1"></i>Send OTP</button>
                        </div>
                    </div>
                </section>

                <!-- Step 3: Verify (OTP OR Biometric Fingerprint OR Biometric Face — page-to-page!) -->
                <section id="abhaVerifyStep3" class="d-none">
                    <!-- 3A: OTP Pane -->
                    <div id="abhaVerifyStep3Otp">
                        <p class="text-muted mb-2" id="abhaVerifyOtpHint"></p>
                        <label class="form-label fw-semibold" for="abhaVerifyOtp">6-digit OTP</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="bi bi-key"></i></span>
                            <input type="text" class="form-control" id="abhaVerifyOtp" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="Enter OTP">
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-3 gap-2">
                            <div class="d-flex align-items-center gap-3">
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="abhaVerifyOtpBackBtn"><i class="bi bi-arrow-left me-1"></i>Back</button>
                                <button type="button" class="btn btn-link px-0" id="abhaVerifyResendBtn" disabled>Resend OTP in 60s</button>
                            </div>
                            <button type="button" class="btn btn-primary" id="abhaVerifyOtpBtn"><i class="bi bi-patch-check me-1"></i>Verify OTP</button>
                        </div>
                    </div>

                    <!-- 3B: Fingerprint (MFS110) Pane -->
                    <div id="abhaVerifyStep3BioFp" class="d-none">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span id="abhaVerifyRdBadge" class="badge bg-secondary rounded-pill px-3 py-2"><i class="bi bi-usb-symbol me-1"></i>Checking MFS110...</span>
                                <span id="abhaVerifyEnvBadge" class="badge bg-secondary rounded-pill px-3 py-2"><i class="bi bi-cloud-check me-1"></i>Checking Mode...</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <select id="abhaVerifyRdEnvSelect" class="form-select form-select-sm" style="width:auto;">
                                    <option value="AUTO" selected>RD Env: Auto</option>
                                    <option value="PP">PP (Sandbox)</option>
                                    <option value="P">P (Live)</option>
                                </select>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="abhaVerifyRecheckRdBtn"><i class="bi bi-arrow-clockwise me-1"></i>Check MFS110</button>
                            </div>
                        </div>
                        <div class="border rounded-3 p-4 text-center bg-light mb-3">
                            <div id="abhaVerifyFpGauge" class="mb-2"></div>
                            <h5 class="mb-1" id="abhaVerifyFpTitle">Ready to Capture Fingerprint</h5>
                            <div class="text-muted small mb-2" id="abhaVerifyFpAbhaLabel"></div>
                            <div class="text-muted small" id="abhaVerifyFpSub">Click <strong>Scan Fingerprint</strong> and place the patient's finger on the Mantra MFS110 L1 scanner.</div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <button type="button" class="btn btn-outline-secondary" id="abhaVerifyFpBackBtn"><i class="bi bi-arrow-left me-1"></i>Back</button>
                            <button type="button" class="btn btn-primary btn-lg" id="abhaVerifyFpScanBtn"><i class="bi bi-fingerprint me-1"></i>Scan Fingerprint (MFS110)</button>
                        </div>
                    </div>

                    <!-- 3C: Face (Webcam) Pane -->
                    <div id="abhaVerifyStep3BioFace" class="d-none">
                        <div class="text-center mb-2">
                            <h6 class="mb-1"><i class="bi bi-camera-video text-success me-1"></i>Live Face Verification (Webcam)</h6>
                            <div class="text-muted small" id="abhaVerifyFaceAbhaLabel"></div>
                        </div>
                        <div class="abha-vbio-camera-wrap mb-3">
                            <video id="abhaVerifyFaceVideo" autoplay playsinline muted></video>
                            <canvas id="abhaVerifyFaceCanvas" class="d-none" width="640" height="480"></canvas>
                            <div class="abha-vbio-face-guide" id="abhaVerifyFaceGuide"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-secondary" id="abhaVerifyFaceBackBtn"><i class="bi bi-arrow-left me-1"></i>Back</button>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-primary" id="abhaVerifyFaceCaptureBtn"><i class="bi bi-camera me-1"></i>Capture Photo</button>
                                <button type="button" class="btn btn-outline-secondary d-none" id="abhaVerifyFaceRetakeBtn"><i class="bi bi-arrow-counterclockwise me-1"></i>Retake</button>
                                <button type="button" class="btn btn-success d-none" id="abhaVerifyFaceSubmitBtn"><i class="bi bi-shield-check me-1"></i>Verify &amp; Continue</button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Step 4: Verified ABHA Profile & Official Card (Unified for OTP, Fingerprint, and Face!) -->
                <section id="abhaVerifyStep4" class="d-none">
                    <div id="abhaVerifyStatusAlert"></div>
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <img id="abhaVerifyPhoto" class="rounded d-none" alt="ABHA profile" style="width:76px;height:76px;object-fit:cover">
                                <div><span class="badge bg-success-subtle text-success mb-1" id="abhaVerifyMethodBadge"><i class="bi bi-patch-check-fill me-1"></i>ABHA Verified</span><h4 class="mb-0" id="abhaVerifyProfileName"></h4><div class="text-muted" id="abhaVerifyProfileAddress"></div></div>
                            </div>
                            <dl class="abha-profile-list">
                                <div><dt>ABHA Number</dt><dd id="abhaVerifyProfileNumber">-</dd></div>
                                <div><dt>ABHA Address</dt><dd id="abhaVerifyProfileId">-</dd></div>
                                <div><dt>Date of Birth</dt><dd id="abhaVerifyProfileDob">-</dd></div>
                                <div><dt>Gender</dt><dd id="abhaVerifyProfileGender">-</dd></div>
                                <div><dt>Mobile</dt><dd id="abhaVerifyProfileMobile">-</dd></div>
                                <div><dt>Address</dt><dd id="abhaVerifyProfileFullAddress">-</dd></div>
                            </dl>
                        </div>
                        <div class="col-lg-6">
                            <div class="abha-card-preview" id="abhaVerifyCardWrap"><div class="text-center text-muted"><i class="bi bi-card-image fs-1 d-block mb-2"></i><span id="abhaVerifyCardMessage">Official ABHA card was not returned by the Bridge.</span></div></div>
                            <a class="btn btn-outline-primary w-100 mt-2 d-none" id="abhaVerifyDownloadCard" download="ABHA-card"><i class="bi bi-download me-1"></i>Download ABHA Card</a>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <button type="button" class="btn btn-outline-secondary" id="abhaVerifyStartOverBtn"><i class="bi bi-arrow-left me-1"></i>Verify Another</button>
                        <button type="button" class="btn btn-success" id="abhaVerifyCompareBtn"><i class="bi bi-people me-1"></i>Compare with HMS Patients</button>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>

<script>
window.AbhaVerifyModal = (function () {
    'use strict';
    var modal;
    var lookupResponse = null;
    var verifiedProfile = null;
    var onVerified = null;
    var lookupType = 'number';
    var resendTimer = null;
    var resendRemaining = 0;
    var vBioStream = null;
    var vBioFaceDataUrl = '';
    var vBioAbhaDigits = '';
    var vBioGateway = { mode: 'live', is_test_mode: false, rd_service_env: 'P', biometric_config: { f_type: '2', wadh_ekyc_fp: 'RZ+k4w9ySTzOibQdDHPzCFqrKScZ74b3EibKYy1WyGw=' } };
    var V_BIO_VERIFY_URL = '<?= base_url('abdm/m1/biometric-verify') ?>';
    var V_BIO_STATUS_URL = '<?= base_url('abdm/m1/gateway-status') ?>';

    function stopVerifyFaceCam() {
        if (vBioStream) {
            try { vBioStream.getTracks().forEach(function (t) { t.stop(); }); } catch (e) {}
            vBioStream = null;
        }
        var v = document.getElementById('abhaVerifyFaceVideo');
        if (v) v.srcObject = null;
    }

    function getVerifyRdEnv() {
        var m = ($('#abhaVerifyRdEnvSelect').val() || 'AUTO').toUpperCase();
        if (m === 'PP' || m === 'P') return m;
        return vBioGateway.rd_service_env || (vBioGateway.mode === 'test' ? 'PP' : 'P');
    }

    function updateVerifyEnvBadge() {
        var rdEnv = getVerifyRdEnv();
        var m = ($('#abhaVerifyRdEnvSelect').val() || 'AUTO').toUpperCase();
        var isSbx = (rdEnv === 'PP' || (m === 'AUTO' && vBioGateway.mode === 'test'));
        var $b = $('#abhaVerifyEnvBadge').removeClass('bg-secondary bg-warning bg-success text-dark text-white');
        if (isSbx) {
            $b.addClass('bg-warning text-dark').html('<i class="bi bi-flask me-1"></i>SANDBOX (env=' + escapeHtml(rdEnv) + ')');
        } else {
            $b.addClass('bg-success text-white').html('<i class="bi bi-broadcast me-1"></i>LIVE (env=' + escapeHtml(rdEnv) + ')');
        }
        var opt = document.querySelector('#abhaVerifyRdEnvSelect option[value="AUTO"]');
        if (opt) opt.textContent = 'RD Env: Auto (' + (vBioGateway.rd_service_env || 'P') + ')';
    }

    function fetchVerifyGatewayStatus() {
        return fetch(V_BIO_STATUS_URL, {
            method: 'GET',
            cache: 'no-store',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (r) { return r.json().catch(function () { return {}; }); })
          .then(function (data) {
              var mode = (data && data.mode === 'test') || (data && data.is_test_mode === true) ? 'test' : 'live';
              var rdEnv = (data && data.rd_service_env) ? String(data.rd_service_env).toUpperCase() : (mode === 'test' ? 'PP' : 'P');
              if (rdEnv !== 'PP' && rdEnv !== 'P' && rdEnv !== 'S') rdEnv = mode === 'test' ? 'PP' : 'P';
              var fType = String((data && data.biometric_config && data.biometric_config.f_type) || '2').trim();
              if (fType !== '0' && fType !== '1' && fType !== '2') fType = '2';
              var wadh = (data && data.biometric_config && data.biometric_config.wadh_ekyc_fp) || 'RZ+k4w9ySTzOibQdDHPzCFqrKScZ74b3EibKYy1WyGw=';
              vBioGateway = { mode: mode, is_test_mode: mode === 'test', rd_service_env: rdEnv, biometric_config: { f_type: fType, wadh_ekyc_fp: wadh } };
              updateVerifyEnvBadge();
              return vBioGateway;
          }).catch(function () {
              updateVerifyEnvBadge();
              return vBioGateway;
          });
    }

    function checkVerifyRdDevice() {
        var $b = $('#abhaVerifyRdBadge').removeClass('bg-success bg-warning text-dark').addClass('bg-secondary text-white')
            .html('<span class="spinner-border spinner-border-sm me-1"></span>Discovering RD (11100–11120)...');
        return window.AbdmRdService.discover().then(function (res) {
            if (res && res.ready) {
                $b.removeClass('bg-secondary bg-warning text-dark').addClass('bg-success text-white')
                  .html('<i class="bi bi-check-circle-fill me-1"></i>' + escapeHtml(res.label || 'MFS110 READY'));
                return res;
            }
            $b.removeClass('bg-secondary bg-success text-white').addClass('bg-warning text-dark')
              .html('<i class="bi bi-exclamation-triangle-fill me-1"></i>' + escapeHtml((res && res.label) || 'MFS110 NOT DETECTED'));
            return res;
        }).catch(function () {
            $b.removeClass('bg-secondary bg-success text-white').addClass('bg-warning text-dark')
              .html('<i class="bi bi-exclamation-triangle-fill me-1"></i>MFS110 NOT DETECTED');
            return { ready: false };
        });
    }

    function resolveVerifyAbhaDigits() {
        var raw = $('#abhaVerifyIdentifier').val().trim();
        var d = raw.replace(/\D/g, '');
        if (d.length === 14) return d;
        if (lookupResponse) {
            var acc = lookupResponse.account || {};
            var alt = String(acc.abha_number || acc.ABHANumber || acc.abhaNumber || lookupResponse.abha_id || lookupResponse.abha_number || '').replace(/\D/g, '');
            if (alt.length === 14) return alt;
        }
        return '';
    }

    function showVerifyStep3Pane(pane) {
        stopVerifyFaceCam();
        $('#abhaVerifyStep3Otp,#abhaVerifyStep3BioFp,#abhaVerifyStep3BioFace').addClass('d-none');
        if (pane === 'fp') $('#abhaVerifyStep3BioFp').removeClass('d-none');
        else if (pane === 'face') $('#abhaVerifyStep3BioFace').removeClass('d-none');
        else $('#abhaVerifyStep3Otp').removeClass('d-none');
        showStep(3);
    }

    function postVerifyBiometric(payload) {
        return fetch(V_BIO_VERIFY_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf()
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (data) {
                if (!r.ok || !data || Number(data.ok) !== 1 || data.verified !== true) {
                    var code = (data && data.error && data.error.code) || (data && data.error_code) || '';
                    var msg  = (data && data.error && data.error.message) || (data && (data.error_text || data.message)) || ('Biometric verification failed (HTTP ' + r.status + ').');
                    throw new Error((code && String(msg).indexOf(code) === -1) ? (code + ': ' + msg) : msg);
                }
                return data;
            });
        });
    }

    function openBiometricStep(mode) {
        var digits = resolveVerifyAbhaDigits();
        if (digits.length !== 14) {
            alertBox('warning', 'Please enter a valid 14-digit ABHA Number for biometric verification.');
            $('#abhaVerifyIdentifier').trigger('focus');
            return;
        }
        vBioAbhaDigits = digits;
        var formatted = formatAbha(digits);
        if (mode === 'FINGERPRINT') {
            $('#abhaVerifyFpAbhaLabel').text('ABHA Number: ' + formatted);
            $('#abhaVerifyFpTitle').text('Place finger on scanner...');
            $('#abhaVerifyFpSub').text('Discovering Mantra MFS110 L1 RD Service (ports 11100–11120)...');
            showVerifyStep3Pane('fp');
            Promise.all([fetchVerifyGatewayStatus(), checkVerifyRdDevice()]).then(function () {
                runVerifyFingerprintCapture();
            });
        } else {
            $('#abhaVerifyFaceAbhaLabel').text('ABHA Number: ' + formatted);
            showVerifyStep3Pane('face');
            startVerifyFaceWebcam();
        }
    }

    var vBioFpGauge = null;
    function getVerifyFpGauge() {
        if (!vBioFpGauge && window.AbdmRdService && typeof window.AbdmRdService.createGauge === 'function') {
            vBioFpGauge = window.AbdmRdService.createGauge(document.getElementById('abhaVerifyFpGauge'));
        }
        return vBioFpGauge;
    }

    function runVerifyFingerprintCapture() {
        var $btn = $('#abhaVerifyFpScanBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Scanning...');
        var gauge = getVerifyFpGauge();
        if (gauge) gauge.startScanning('Place finger on scanner...');
        alertBox('', '');
        $('#abhaVerifyFpTitle').text('Place finger on scanner...');
        fetchVerifyGatewayStatus().then(function () {
            var expectedFType = (vBioGateway.biometric_config && vBioGateway.biometric_config.f_type) || '2';
            var wadh = (vBioGateway.biometric_config && vBioGateway.biometric_config.wadh_ekyc_fp) || 'RZ+k4w9ySTzOibQdDHPzCFqrKScZ74b3EibKYy1WyGw=';
            return window.AbdmRdService.capture({
                env: getVerifyRdEnv(),
                fType: expectedFType,
                wadh: wadh,
                timeout: 20000,
                onStatus: function (t) { $('#abhaVerifyFpSub').text(t); },
                onEnvFallback: function (fb) { vBioGateway.rd_service_env = fb; updateVerifyEnvBadge(); }
            }).then(function (parsed) {
                var dev = window.AbdmRdService.getActiveDevice();
                if (dev) {
                    $('#abhaVerifyRdBadge').removeClass('bg-secondary bg-warning text-dark').addClass('bg-success text-white')
                        .html('<i class="bi bi-check-circle-fill me-1"></i>' + escapeHtml((dev.mi || 'MFS110') + ' READY (:' + dev.port + ')'));
                }
                if (gauge) gauge.setScore(parsed.qScore || 85, (parsed.qScore ? ('Quality: ' + parsed.qScore + '%') : 'Captured') + ' — Verifying with ABDM...');
                $('#abhaVerifyFpTitle').text('Fingerprint captured' + (parsed.qScore ? ' (Score: ' + parsed.qScore + '%)' : '') + ' — Verifying...');
                $('#abhaVerifyFpSub').text('Verifying with ABDM Gateway and fetching full ABHA profile...');
                return postVerifyBiometric({
                    abha_number: vBioAbhaDigits,
                    auth_mode: 'FINGERPRINT',
                    pid_xml: parsed.pidXml,
                    device_info: (dev && dev.mi) ? ('Mantra ' + dev.mi + ' L1') : 'Mantra MFS110 L1'
                }).then(function (data) {
                    if (gauge) gauge.setSuccess(parsed.qScore || 100, 'Verified!');
                    if (parsed.qScore) data._qScore = parsed.qScore;
                    renderProfile(data);
                });
            });
        }).catch(function (err) {
            if (gauge) gauge.setError('Capture Failed');
            $('#abhaVerifyFpTitle').text('Fingerprint Capture Failed');
            $('#abhaVerifyFpSub').text('Click Scan Fingerprint to retry.');
            alertBox('danger', escapeHtml(err && err.message ? err.message : 'Fingerprint verification failed.'));
        }).finally(function () {
            $btn.prop('disabled', false).html('<i class="bi bi-fingerprint me-1"></i>Scan Fingerprint (MFS110)');
        });
    }

    function startVerifyFaceWebcam() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alertBox('danger', 'Webcam is not supported in this browser.');
            return;
        }
        stopVerifyFaceCam();
        vBioFaceDataUrl = '';
        alertBox('', '');
        $('#abhaVerifyFaceVideo,#abhaVerifyFaceGuide').removeClass('d-none');
        $('#abhaVerifyFaceCanvas').addClass('d-none');
        $('#abhaVerifyFaceCaptureBtn').removeClass('d-none').prop('disabled', true);
        $('#abhaVerifyFaceRetakeBtn,#abhaVerifyFaceSubmitBtn').addClass('d-none');

        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 640, height: 480 }, audio: false })
            .then(function (stream) {
                vBioStream = stream;
                var v = document.getElementById('abhaVerifyFaceVideo');
                v.srcObject = stream;
                v.play();
                $('#abhaVerifyFaceCaptureBtn').prop('disabled', false);
            }).catch(function (err) {
                alertBox('danger', 'Unable to access webcam: ' + escapeHtml(err && err.message ? err.message : 'Permission denied.'));
            });
    }

    function captureVerifyFacePhoto() {
        var v = document.getElementById('abhaVerifyFaceVideo');
        var c = document.getElementById('abhaVerifyFaceCanvas');
        if (!v || !c) return;
        c.width = v.videoWidth || 640;
        c.height = v.videoHeight || 480;
        var ctx = c.getContext('2d');
        ctx.drawImage(v, 0, 0, c.width, c.height);
        var now = new Date();
        var pad = function (n) { return n < 10 ? '0' + n : String(n); };
        var stamp = 'ABHA FACE KYC | ' + pad(now.getDate()) + '-' + pad(now.getMonth() + 1) + '-' + now.getFullYear()
            + ' ' + pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds()) + ' | ' + formatAbha(vBioAbhaDigits);
        var barH = Math.max(28, Math.round(c.height * 0.07));
        ctx.fillStyle = 'rgba(15, 23, 42, 0.72)';
        ctx.fillRect(0, c.height - barH, c.width, barH);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold ' + Math.max(12, Math.round(barH * 0.5)) + 'px sans-serif';
        ctx.textBaseline = 'middle';
        ctx.fillText(stamp, 10, c.height - Math.round(barH / 2));

        vBioFaceDataUrl = c.toDataURL('image/jpeg', 0.88);
        stopVerifyFaceCam();
        $('#abhaVerifyFaceVideo,#abhaVerifyFaceGuide').addClass('d-none');
        $('#abhaVerifyFaceCanvas').removeClass('d-none');
        $('#abhaVerifyFaceCaptureBtn').addClass('d-none');
        $('#abhaVerifyFaceRetakeBtn,#abhaVerifyFaceSubmitBtn').removeClass('d-none');
    }

    function submitVerifyFace() {
        if (!vBioFaceDataUrl) { alertBox('warning', 'Please capture a photo first.'); return; }
        var $btn = $('#abhaVerifyFaceSubmitBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Verifying...');
        alertBox('', '');
        postVerifyBiometric({
            abha_number: vBioAbhaDigits,
            auth_mode: 'FACE',
            face_image_data: vBioFaceDataUrl,
            device_info: 'PC Webcam'
        }).then(function (data) {
            renderProfile(data);
        }).catch(function (err) {
            alertBox('danger', escapeHtml(err && err.message ? err.message : 'Face verification failed.'));
        }).finally(function () {
            $btn.prop('disabled', false).html('<i class="bi bi-shield-check me-1"></i>Verify &amp; Continue');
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
        if (/30\s*seconds/i.test(raw)) {
            raw = raw.replace(/30\s*seconds/gi, '60 seconds');
        }
        if (/loginHint/i.test(raw) || /Invalid Login Hint/i.test(raw)) {
            raw = 'ABDM gateway rejected login hint: OTP verification by ABHA Address is not supported directly by ABDM. Please verify using the 14-digit ABHA Number or Find ABHA via Mobile.';
        } else if (/does not exist or was not found/i.test(raw) || /Please make a valid request/i.test(raw) || /ABDM gateway returned an error/i.test(raw) || /abdm_upstream_error/i.test(raw)) {
            raw = (lookupType === 'address' ? 'ABHA Address' : 'ABHA Number') + ' does not exist or was not found in the ABDM registry.';
        } else if (/UIDAI Error code/i.test(raw) || /ABDM-1204/i.test(raw) || /attempts.*exceeded/i.test(raw) || /invalid.*otp/i.test(raw) || /incorrect.*otp/i.test(raw) || /otp.*match/i.test(raw) || /otp.*expired/i.test(raw)) {
            if (/attempts.*exceeded/i.test(raw) || /403/.test(raw)) {
                raw = 'Incorrect OTP. Maximum number of attempts exceeded. Please generate a fresh OTP and try again.';
            } else {
                raw = 'Incorrect OTP';
            }
        }
        raw = raw.replace(/\s*\(Bridge Request ID:[^)]*\)/gi, '').replace(/^ABDM-\d+\s*:\s*/i, '');
        if (/30\s*seconds/i.test(raw)) {
            raw = raw.replace(/30\s*seconds/gi, '60 seconds');
        }
        return escapeHtml(raw);
    }
    function alertBox(type, message) { $('#abhaVerifyAlert').html(message ? '<div class="alert alert-' + type + ' py-2">' + message + '</div>' : ''); }
    function showStep(step) {
        $('#abhaVerifyStep1,#abhaVerifyStep2,#abhaVerifyStep3,#abhaVerifyStep4').addClass('d-none');
        $('#abhaVerifyStep' + step).removeClass('d-none');
        $('.abha-verify-step').each(function () {
            var itemStep = Number($(this).data('step'));
            $(this).toggleClass('active', itemStep === step).toggleClass('done', itemStep < step);
        });
        alertBox('', '');
    }
    function stopTimer() {
        if (resendTimer) window.clearInterval(resendTimer);
        resendTimer = null;
    }
    function startResendTimer(seconds) {
        stopTimer();
        resendRemaining = Math.max(60, Number(seconds) || 60);
        var button = $('#abhaVerifyResendBtn').prop('disabled', true);
        function tick() {
            if (resendRemaining <= 0) {
                stopTimer();
                button.prop('disabled', false).text('Resend OTP');
                return;
            }
            button.text('Resend OTP in ' + resendRemaining + 's');
            resendRemaining--;
        }
        tick();
        resendTimer = window.setInterval(tick, 1000);
    }
    function authLabel(method) {
        if (method === 'AADHAAR_OTP') return { title:'Aadhaar OTP', detail:'OTP to the mobile linked with Aadhaar', icon:'bi-fingerprint' };
        return { title:'ABHA Registered Mobile OTP', detail:'OTP to the mobile registered with this ABHA account', icon:'bi-phone' };
    }
    function renderAuthMethods(response) {
        var methods = (response.auth_methods || []).filter(function (method) { return method === 'MOBILE_OTP' || method === 'AADHAAR_OTP'; });
        var blocked = response.blocked_auth_methods || [];
        var availableMethods = methods.filter(function (method) { return blocked.indexOf(method) === -1; });
        var html = '';
        methods.forEach(function (method) {
            var label = authLabel(method);
            var disabled = blocked.indexOf(method) !== -1;
            var checked = availableMethods[0] === method;
            var targetMobile = '';
            if (method === 'MOBILE_OTP') {
                var m = response.masked_mobile || (response.account && response.account.masked_mobile) || '';
                if (typeof m === 'string' && /\d/.test(m)) {
                    targetMobile = m;
                }
            } else if (method === 'AADHAAR_OTP') {
                // Aadhaar mobile is registered with UIDAI and not exposed by ABDM during search.
                // Only show if the Bridge explicitly returned an Aadhaar-specific masked mobile.
                var am = response.aadhaar_masked_mobile || (response.account && response.account.aadhaar_masked_mobile) || '';
                if (typeof am === 'string' && /\d/.test(am)) {
                    targetMobile = am;
                }
            }
            var destination = targetMobile ? ' (' + escapeHtml(targetMobile) + ')' : '';
            html += '<label class="abha-auth-option' + (disabled ? ' opacity-50' : '') + '"><span class="d-flex align-items-center gap-3"><input class="form-check-input mt-0" type="radio" name="abhaVerifyAuth" value="' + method + '" ' + (checked ? 'checked' : '') + ' ' + (disabled ? 'disabled' : '') + '><i class="bi ' + label.icon + ' fs-4 text-primary"></i><span><strong>' + label.title + destination + '</strong><small class="d-block text-muted">' + label.detail + '</small></span></span></label>';
        });
        $('#abhaVerifyAuthOptions').html(html || '<div class="alert alert-warning mb-0">This ABHA account did not return a supported OTP method. The Bridge must return MOBILE_OTP or AADHAAR_OTP.</div>');
        $('#abhaVerifySendOtpBtn').prop('disabled', !availableMethods.length);
    }
    function lookup() {
        var identifier = $('#abhaVerifyIdentifier').val().trim();
        if (!identifier) { alertBox('warning', lookupType === 'address' ? 'Enter an ABHA Address.' : 'Enter an ABHA Number or ID.'); return; }
        var button = $('#abhaVerifyLookupBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Looking up');
        var request = { lookup_type: lookupType, '<?= csrf_token() ?>':csrf() };
        request[lookupType === 'address' ? 'abha_address' : 'abha_id'] = identifier;
        $.post('<?= base_url('abha/register/validate') ?>', request, function (response) {
            button.prop('disabled', false).html('<i class="bi bi-search me-1"></i>Find Account');
            if (!response || response.ok != 1 || response.status !== 'VALID') { alertBox('danger', apiMessage(response, 'ABHA account was not found.')); return; }
            if (!response.txn_id) { alertBox('warning', 'The Bridge found this ABHA but did not return the login transaction ID. Update /v3/abha/login/search before OTP verification can continue.'); return; }
            lookupResponse = response;
            var account = response.account || {};
            var hasAbhaNumber = !!(account.abha_number || account.ABHANumber || account.abhaNumber || response.abha_id || response.abha_number);
            $('#abhaVerifyFoundName').text(account.name || 'ABHA account found');
            $('#abhaVerifyFoundIdentity').text(account.abha_address || account.abha_number || identifier);
            renderAuthMethods(response);
            showStep(2);
            if (lookupType === 'address' && !hasAbhaNumber) {
                alertBox('info', '<i class="bi bi-info-circle me-1"></i>Found ABHA Address <strong>' + escapeHtml(account.abha_address || identifier) + '</strong>. If ABDM rejects profile OTP for this address, verify using the patient\'s 14-digit ABHA Number or "Find ABHA via Mobile".');
            }
        }, 'json').fail(function (xhr) {
            button.prop('disabled', false).html('<i class="bi bi-search me-1"></i>Find Account');
            alertBox('danger', apiMessage(xhr.responseJSON, 'Unable to look up the ABHA account.'));
        });
    }
    function requestOtp() {
        var method = $('input[name="abhaVerifyAuth"]:checked').val();
        if (!method || !lookupResponse) return;
        var account = lookupResponse.account || {};
        var abhaId = account.abha_number || account.ABHANumber || account.abhaNumber || lookupResponse.abha_id || lookupResponse.abha_number || '';
        var abhaAddress = account.abha_address || account.abhaAddress || lookupResponse.abha_address || '';
        var button = $('#abhaVerifySendOtpBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Sending');
        $.post('<?= base_url('abha/register/login/request-otp') ?>', { txn_id:lookupResponse.txn_id, auth_method:method, abha_id:abhaId, abha_address:abhaAddress, '<?= csrf_token() ?>':csrf() }, function (response) {
            button.prop('disabled', false).html('<i class="bi bi-send me-1"></i>Send OTP');
            if (!response || response.ok != 1) { alertBox('danger', apiMessage(response, 'Unable to send OTP.')); return; }
            lookupResponse.txn_id = response.txn_id || lookupResponse.txn_id;
            lookupResponse.auth_method = method;
            var label = authLabel(method);
            var otpDest = (response.masked_mobile && /\d/.test(response.masked_mobile))
                ? ' (' + escapeHtml(response.masked_mobile) + ')'
                : '';
            $('#abhaVerifyOtpHint').text('OTP sent using ' + label.title + otpDest + '.');
            $('#abhaVerifyOtp').val('');
            showVerifyStep3Pane('otp');
            startResendTimer(response.resend_after);
            $('#abhaVerifyOtp').trigger('focus');
        }, 'json').fail(function (xhr) {
            button.prop('disabled', false).html('<i class="bi bi-send me-1"></i>Send OTP');
            alertBox('danger', apiMessage(xhr.responseJSON, 'The ABDM Bridge does not yet support account-bound OTP request.'));
        });
    }
    function profilePhoto(value) { return !value ? '' : (String(value).indexOf('data:') === 0 ? value : 'data:image/jpeg;base64,' + value); }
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
    function renderProfile(profile) {
        var nested = (profile && (profile.abha_profile || profile.ABHAProfile)) || {};
        var merged = $.extend({}, nested, profile || {});
        if (!merged.name && nested.name) merged.name = nested.name;
        if (!merged.abha_number && (nested.abha_number || nested.ABHANumber)) merged.abha_number = nested.abha_number || nested.ABHANumber;
        if (!merged.abha_address && (nested.abha_address || nested.preferredAbhaAddress)) merged.abha_address = nested.abha_address || nested.preferredAbhaAddress;
        if (!merged.gender && nested.gender) merged.gender = nested.gender;
        if (!merged.mobile && (nested.mobile || nested.mobileNumber)) merged.mobile = nested.mobile || nested.mobileNumber;
        if (!merged.address && nested.address) merged.address = nested.address;
        if (!merged.district && (nested.district || nested.districtName)) merged.district = nested.district || nested.districtName;
        if (!merged.state && (nested.state || nested.stateName)) merged.state = nested.state || nested.stateName;
        if (!merged.zip && (nested.zip || nested.pinCode)) merged.zip = nested.zip || nested.pinCode;
        if (!merged.email && nested.email) merged.email = nested.email;
        if (!merged.photo && (nested.photo || nested.profilePhoto)) merged.photo = nested.photo || nested.profilePhoto;

        verifiedProfile = merged;
        var dob = extractDob(merged) || extractDob(nested);
        if (dob) { verifiedProfile.dob = dob; }
        $('#abhaVerifyProfileName').text(merged.name || '-');
        $('#abhaVerifyProfileAddress').text(merged.abha_address || '-');
        $('#abhaVerifyProfileNumber').text(formatAbha(merged.abha_number) || '-');
        $('#abhaVerifyProfileId').text(merged.abha_address || '-');
        $('#abhaVerifyProfileDob').text(dob || merged.dob || '-');
        var rawG = String(merged.gender || '').trim().toUpperCase();
        var dispG = (rawG === 'M' || rawG === '1' || rawG === 'MALE') ? 'Male'
            : ((rawG === 'F' || rawG === '2' || rawG === 'FEMALE') ? 'Female'
            : ((rawG === 'O' || rawG === '3' || rawG === 'OTHER') ? 'Other' : (merged.gender || '-')));
        $('#abhaVerifyProfileGender').text(dispG);
        var mBadge = merged.verified_label
            ? (merged.verified_label + (merged._qScore ? ' (Score: ' + merged._qScore + '%)' : ''))
            : 'ABHA Verified';
        $('#abhaVerifyMethodBadge').html('<i class="bi bi-patch-check-fill me-1"></i>' + escapeHtml(mBadge));
        $('#abhaVerifyProfileMobile').text(merged.mobile || '-');
        $('#abhaVerifyProfileFullAddress').text([merged.address, merged.district, merged.state, merged.zip].filter(Boolean).join(', ') || '-');
        var photo = profilePhoto(merged.photo);
        $('#abhaVerifyPhoto').toggleClass('d-none', !photo).attr('src', photo || '');
        var card = profile.card_base64 || '';
        if (card) {
            var cardSrc = String(card).indexOf('data:') === 0 ? card : 'data:' + (profile.card_content_type || 'image/png') + ';base64,' + card;
            var isOfficial = profile.card_source !== 'generated';
            var note = isOfficial
                ? ''
                : '<div class="small text-warning mt-1"><i class="bi bi-exclamation-triangle me-1"></i>Provisional card generated by the Bridge, not the official ABDM card.</div>';
            $('#abhaVerifyCardWrap').html('<img src="' + cardSrc + '" alt="ABHA card">' + note);
            $('#abhaVerifyDownloadCard').attr('href', cardSrc).removeClass('d-none');
        } else {
            var reason = profile.card_message ? escapeHtml(profile.card_message) : 'ABDM did not issue an official ABHA card for this session.';
            $('#abhaVerifyCardWrap').html('<div class="text-center text-muted"><i class="bi bi-card-image fs-1 d-block mb-2"></i>' + reason + '</div>');
            $('#abhaVerifyDownloadCard').addClass('d-none');
        }

        var isRegistered = !!(profile.already_registered && profile.conflict_patient);
        if (isRegistered) {
            var cp = profile.conflict_patient;
            $('#abhaVerifyStatusAlert').html(
                '<div class="alert alert-warning py-2 mb-3">' +
                '  <i class="bi bi-shield-lock-fill me-2 fs-5 align-middle"></i>' +
                '  <strong>Already Registered:</strong> This ABHA ID is already linked to HMS patient ' +
                '  <strong>' + escapeHtml(cp.p_code || '') + ' (' + escapeHtml(cp.name || cp.p_fname || '') + ')</strong>.' +
                '</div>'
            );
            $('#abhaVerifyCompareBtn').html('<i class="bi bi-person-check me-1"></i>View Linked Patient in HMS').removeClass('btn-success').addClass('btn-primary');
        } else {
            $('#abhaVerifyStatusAlert').empty();
            var count = (profile.candidates || []).length;
            if (count === 0) {
                $('#abhaVerifyCompareBtn').html('<i class="bi bi-person-plus me-1"></i>Register as New Patient').removeClass('btn-primary').addClass('btn-success');
            } else {
                $('#abhaVerifyCompareBtn').html('<i class="bi bi-people me-1"></i>Compare with HMS Patients').removeClass('btn-primary').addClass('btn-success');
            }
        }

        showStep(4);
    }
    function verifyOtp() {
        var otp = $('#abhaVerifyOtp').val().replace(/\D/g, '');
        if (otp.length !== 6) { alertBox('warning', 'Enter the 6-digit OTP.'); return; }
        var button = $('#abhaVerifyOtpBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Verifying');
        $.post('<?= base_url('abha/register/login/verify-otp') ?>', { txn_id:lookupResponse.txn_id, auth_method:lookupResponse.auth_method, otp:otp, '<?= csrf_token() ?>':csrf() }, function (response) {
            button.prop('disabled', false).html('<i class="bi bi-patch-check me-1"></i>Verify OTP');
            if (!response || response.ok != 1) {
                alertBox('danger', apiMessage(response, 'Please enter a valid OTP. Entered OTP is either expired or incorrect.'));
                $('#abhaVerifyOtp').val('').trigger('focus');
                return;
            }
            stopTimer();
            renderProfile(response);
        }, 'json').fail(function (xhr) {
            button.prop('disabled', false).html('<i class="bi bi-patch-check me-1"></i>Verify OTP');
            alertBox('danger', apiMessage(xhr.responseJSON, 'Please enter a valid OTP. Entered OTP is either expired or incorrect.'));
            $('#abhaVerifyOtp').val('').trigger('focus');
        });
    }
    $(function () {
        modal = new bootstrap.Modal(document.getElementById('abhaVerifyModal'));
        $('#abhaVerifyLookupBtn').on('click', lookup);
        $('#abhaVerifyIdentifier').on('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); lookup(); } });
        $('#abhaVerifyBackLookupBtn').on('click', function () { showStep(1); });
        $('#abhaVerifySendOtpBtn').on('click', requestOtp);
        $('#abhaVerifyOtpBtn').on('click', verifyOtp);
        $('#abhaVerifyOtp').on('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); verifyOtp(); } });
        $('#abhaVerifyResendBtn').on('click', requestOtp);
        $('#abhaVerifyBiometricFpBtn, #abhaVerifyStep2FpBtn').on('click', function () { openBiometricStep('FINGERPRINT'); });
        $('#abhaVerifyBiometricFaceBtn, #abhaVerifyStep2FaceBtn').on('click', function () { openBiometricStep('FACE'); });
        $('#abhaVerifyRecheckRdBtn').on('click', checkVerifyRdDevice);
        $('#abhaVerifyRdEnvSelect').on('change', updateVerifyEnvBadge);
        $('#abhaVerifyFpScanBtn').on('click', runVerifyFingerprintCapture);
        $('#abhaVerifyFpBackBtn').on('click', function () { showStep(lookupResponse ? 2 : 1); });
        $('#abhaVerifyOtpBackBtn').on('click', function () { stopTimer(); showStep(2); });
        $('#abhaVerifyFaceBackBtn').on('click', function () { stopVerifyFaceCam(); showStep(lookupResponse ? 2 : 1); });
        $('#abhaVerifyFaceCaptureBtn').on('click', captureVerifyFacePhoto);
        $('#abhaVerifyFaceRetakeBtn').on('click', startVerifyFaceWebcam);
        $('#abhaVerifyFaceSubmitBtn').on('click', submitVerifyFace);
        $('#abhaVerifyStartOverBtn').on('click', function () { stopVerifyFaceCam(); stopTimer(); showStep(1); });
        $('#abhaVerifyCompareBtn').on('click', function () {
            if (!verifiedProfile) return;
            var profile = verifiedProfile;
            // Already linked: nothing else opens, so keep this window up for the operator to close.
            if (profile.need_confirmation === false && Number(profile.patient_id || 0) > 0) {
                alertBox('success', 'This ABHA is already linked to HMS patient <strong>' + escapeHtml(profile.p_code || '') + '</strong>. The page behind has been updated. Close this window when you are done.');
                if (typeof onVerified === 'function') onVerified(profile);
                return;
            }
            $('#abhaVerifyModal').one('hidden.bs.modal', function () {
                if (typeof onVerified === 'function') onVerified(profile);
            });
            modal.hide();
        });
        $('#abhaVerifyModal').on('hidden.bs.modal', function () { stopTimer(); stopVerifyFaceCam(); });
    });
    return {
        open: function (identifier, initialLookup, callback, requestedLookupType) {
            lookupResponse = initialLookup || null;
            verifiedProfile = null;
            onVerified = callback;
            lookupType = requestedLookupType === 'address' ? 'address' : 'number';
            $('#abhaVerifyIdentifierLabel').text(lookupType === 'address' ? 'ABHA Address' : 'ABHA Number or ID');
            $('#abhaVerifyIdentifier').attr('placeholder', lookupType === 'address' ? 'username@abdm' : '91-0000-0000-0000');
            $('#abhaVerifyIdentifierHelp').text(lookupType === 'address'
                ? 'Enter the patient\'s ABHA Address, for example username@abdm.'
                : 'Enter the patient\'s 14-digit ABHA Number or ID. A mobile number is not required for account lookup.');
            $('#abhaVerifyIdentifier').val(identifier || '');
            $('#abhaVerifyPhoto,#abhaVerifyDownloadCard').addClass('d-none');
            $('#abhaVerifyStatusAlert').empty();
            showStep(1);
            modal.show();
            if (initialLookup && initialLookup.ok == 1) {
                var account = initialLookup.account || {};
                $('#abhaVerifyFoundName').text(account.name || 'ABHA account found');
                $('#abhaVerifyFoundIdentity').text(account.abha_address || account.abha_number || identifier || '');
                renderAuthMethods(initialLookup);
                showStep(2);
            }
        }
    };
})();
</script>