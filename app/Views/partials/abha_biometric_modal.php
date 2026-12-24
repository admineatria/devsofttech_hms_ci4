<?php
/**
 * Partial: ABHA Biometric Verification Modal
 *
 * Supports:
 *  1. Mantra MFS110 L1 Fingerprint RD Service (XMLHttpRequest DEVICEINFO / CAPTURE)
 *  2. PC Web Camera Live Face Capture (getUserMedia + Canvas watermark + JPEG 0.88)
 *
 * Proxies verification to HIMS endpoint: POST /abdm/m1/biometric-verify
 */
?>
<?= view('partials/abdm_rd_service_js') ?>
<style>
    .abha-bio-modal .modal-content { border: 0; border-radius: 12px; overflow: hidden; }
    .abha-bio-modal .modal-header { border-bottom: 1px solid #e5eaf1; padding: 16px 22px; background: #f8fafc; }
    .abha-bio-modal .modal-body { padding: 20px 22px; }
    .abha-bio-badge { font-size: 0.78rem; padding: 0.42em 0.75em; border-radius: 999px; font-weight: 600; }
    .abha-bio-camera-wrap {
        position: relative;
        width: 100%;
        max-width: 640px;
        aspect-ratio: 4 / 3;
        background: #0f172a;
        border-radius: 10px;
        overflow: hidden;
        margin: 0 auto;
        border: 2px solid #cbd5e1;
    }
    .abha-bio-camera-wrap video,
    .abha-bio-camera-wrap canvas {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .abha-bio-face-guide {
        position: absolute;
        inset: 0;
        pointer-events: none;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .abha-bio-face-guide::after {
        content: "";
        width: 44%;
        height: 68%;
        border: 2px dashed rgba(255, 255, 255, 0.75);
        border-radius: 50%;
        box-shadow: 0 0 0 9999px rgba(15, 23, 42, 0.25);
    }
    .abha-bio-scanner-box {
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        padding: 20px;
        background: #f8fafc;
        text-align: center;
    }
    .abha-bio-profile-dl { margin: 0; }
    .abha-bio-profile-dl > div {
        display: grid;
        grid-template-columns: 140px minmax(0, 1fr);
        gap: 10px;
        padding: 7px 0;
        border-bottom: 1px solid #edf0f4;
        font-size: 0.9rem;
    }
    .abha-bio-profile-dl dt { color: #64748b; font-weight: 500; }
    .abha-bio-profile-dl dd { margin: 0; text-align: right; font-weight: 600; overflow-wrap: anywhere; }
    .abha-bio-steps { display: flex; justify-content: center; align-items: center; margin-bottom: 18px; gap: 4px; flex-wrap: wrap; }
    .abha-bio-step { display: flex; align-items: center; color: #8792a3; font-size: 13px; font-weight: 500; }
    .abha-bio-step:not(:last-child)::after { content: ""; width: 34px; height: 2px; background: #dce3ec; margin: 0 8px; }
    .abha-bio-step.done:not(:last-child)::after { background: #356cf4; }
    .abha-bio-step span { width: 28px; height: 28px; display: grid; place-items: center; border-radius: 50%; background: #eef2f6; font-weight: 700; }
    .abha-bio-step.active span { color: #1748ce; background: #fff; border: 2px solid #356cf4; box-shadow: 0 0 0 4px #edf2ff; }
    .abha-bio-step.done span { color: #fff; background: #356cf4; }
    .abha-bio-card-preview { min-height: 210px; display: grid; place-items: center; border: 1px solid #dce3ec; background: #f8fafc; border-radius: 8px; padding: 10px; }
    .abha-bio-card-preview img { max-width: 100%; max-height: 300px; object-fit: contain; }
</style>

<div class="modal fade abha-bio-modal" id="abhaBiometricModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0">
                        <i class="bi bi-fingerprint text-primary me-2"></i>ABHA Biometric Verification
                    </h5>
                    <div class="small text-muted">Mantra MFS110 L1 Fingerprint Scanner or PC Webcam Live Face Capture</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- 3-Step Page Progress -->
                <div class="abha-bio-steps" aria-label="Biometric verification progress">
                    <div class="abha-bio-step active" data-step="1"><span>1</span><small class="d-none d-sm-inline ms-1">ABHA Number</small></div>
                    <div class="abha-bio-step" data-step="2"><span>2</span><small class="d-none d-sm-inline ms-1">Biometric Capture</small></div>
                    <div class="abha-bio-step" data-step="3"><span>3</span><small class="d-none d-sm-inline ms-1">Verified Profile</small></div>
                </div>

                <!-- Status Header Bar -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3" id="abhaBioHeaderBar">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span id="abhaBioDeviceBadge" class="badge bg-secondary abha-bio-badge">
                            <i class="bi bi-usb-symbol me-1"></i>Checking MFS110...
                        </span>
                        <span id="abhaBioEnvBadge" class="badge bg-secondary abha-bio-badge" title="ABDM Bridge Gateway Mode & RD Service Environment">
                            <i class="bi bi-cloud-check me-1"></i>Checking Mode...
                        </span>
                        <span id="abhaBioStatusBadge" class="badge bg-light text-dark border abha-bio-badge d-none"></span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <select id="abhaBioEnvSelect" class="form-select form-select-sm" style="width:auto;" title="Override Mantra RD Service env (optional troubleshooting)">
                            <option value="AUTO" selected>RD Env: Auto</option>
                            <option value="PP">PP (Sandbox)</option>
                            <option value="P">P (Live)</option>
                        </select>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="abhaBioRecheckDeviceBtn">
                            <i class="bi bi-arrow-clockwise me-1"></i>Check MFS110
                        </button>
                    </div>
                </div>

                <div id="abhaBioAlert"></div>

                <!-- PAGE 1: ABHA Number + Choose Method -->
                <section id="abhaBioStep1">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="abhaBioNumberInput">
                            14-Digit ABHA Number <span class="text-danger">*</span>
                        </label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="bi bi-person-vcard"></i></span>
                            <input type="text" class="form-control" id="abhaBioNumberInput"
                                   placeholder="91-0000-0000-0000" maxlength="17" autocomplete="off">
                            <button type="button" class="btn btn-primary" id="abhaBioFingerprintBtn">
                                <i class="bi bi-fingerprint me-1"></i>Fingerprint (MFS110)
                            </button>
                            <button type="button" class="btn btn-outline-success" id="abhaBioFaceBtn">
                                <i class="bi bi-camera-video me-1"></i>Face (Webcam)
                            </button>
                        </div>
                        <div class="form-text mt-2">Enter the patient's 14-digit ABHA Number and choose Fingerprint or Face to proceed to capture.</div>
                    </div>
                </section>

                <!-- PAGE 2: Biometric Capture (Fingerprint OR Webcam — clean dedicated page!) -->
                <section id="abhaBioStep2" class="d-none">
                    <!-- Fingerprint Capture Panel -->
                    <div id="abhaBioFpPanel" class="abha-bio-scanner-box d-none mb-3">
                        <div id="abhaBioFpGauge" class="mb-2"></div>
                        <h5 class="mb-1" id="abhaBioFpTitle">Place finger on scanner...</h5>
                        <p class="text-muted small mb-3" id="abhaBioFpSubtitle">
                            Discovering Mantra MFS110 L1 RD Service (ports 11100–11120)...
                        </p>
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-outline-secondary" id="abhaBioFpBackBtn">
                                <i class="bi bi-arrow-left me-1"></i>Back
                            </button>
                            <button type="button" class="btn btn-primary" id="abhaBioFpRetryBtn">
                                <i class="bi bi-fingerprint me-1"></i>Scan Again
                            </button>
                        </div>
                    </div>

                    <!-- Webcam Live Face Capture Panel -->
                    <div id="abhaBioFacePanel" class="d-none mb-3">
                        <div class="abha-bio-camera-wrap mb-3">
                            <video id="abhaBioVideo" autoplay playsinline muted></video>
                            <canvas id="abhaBioCanvas" class="d-none" width="640" height="480"></canvas>
                            <div class="abha-bio-face-guide" id="abhaBioFaceGuide"></div>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <button type="button" class="btn btn-outline-secondary" id="abhaBioCancelFaceBtn">
                                <i class="bi bi-arrow-left me-1"></i>Back
                            </button>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-primary" id="abhaBioCapturePhotoBtn">
                                    <i class="bi bi-camera me-1"></i>Capture Photo
                                </button>
                                <button type="button" class="btn btn-outline-secondary d-none" id="abhaBioRetakeBtn">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Retake
                                </button>
                                <button type="button" class="btn btn-success d-none" id="abhaBioVerifyFaceBtn">
                                    <i class="bi bi-shield-check me-1"></i>Verify &amp; Save
                                </button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- PAGE 3: Verified ABHA Profile & Official Card (clean dedicated page!) -->
                <section id="abhaBioResultPanel" class="d-none">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="d-flex align-items-center gap-3 mb-3 pb-2 border-bottom">
                                <img id="abhaBioProfilePhoto" src="" alt="ABHA Photo"
                                     class="rounded border d-none"
                                     style="width: 76px; height: 76px; object-fit: cover;">
                                <div id="abhaBioProfilePhotoPh"
                                     class="rounded border bg-light d-flex align-items-center justify-content-center"
                                     style="width: 76px; height: 76px;">
                                    <i class="bi bi-person-check-fill text-success fs-2"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <span id="abhaBioVerifiedBadge" class="badge bg-success abha-bio-badge mb-1">
                                        <i class="bi bi-patch-check-fill me-1"></i>Verified via Mantra MFS110 L1
                                    </span>
                                    <h4 class="mb-0" id="abhaBioProfileName">-</h4>
                                    <div class="text-muted small" id="abhaBioProfileAddress">-</div>
                                </div>
                            </div>

                            <dl class="abha-bio-profile-dl">
                                <div><dt>ABHA Number</dt><dd id="abhaBioProfileNumber">-</dd></div>
                                <div><dt>ABHA Address</dt><dd id="abhaBioProfileAbhaAddr">-</dd></div>
                                <div><dt>Gender</dt><dd id="abhaBioProfileGender">-</dd></div>
                                <div><dt>Date of Birth</dt><dd id="abhaBioProfileDob">-</dd></div>
                                <div><dt>Mobile</dt><dd id="abhaBioProfileMobile">-</dd></div>
                                <div><dt>Address</dt><dd id="abhaBioProfileFullAddr">-</dd></div>
                                <div id="abhaBioPatientRow" class="d-none">
                                    <dt>HMS Patient</dt>
                                    <dd id="abhaBioProfileHmsPatient" class="text-success">-</dd>
                                </div>
                            </dl>
                        </div>
                        <div class="col-lg-6">
                            <div class="abha-bio-card-preview" id="abhaBioCardWrap">
                                <div class="text-center text-muted">
                                    <i class="bi bi-card-image fs-1 d-block mb-2"></i>
                                    <span id="abhaBioCardMessage">Official ABHA card preview.</span>
                                </div>
                            </div>
                            <a class="btn btn-outline-primary w-100 mt-2 d-none" id="abhaBioDownloadCard" download="ABHA-card">
                                <i class="bi bi-download me-1"></i>Download ABHA Card
                            </a>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center gap-2 mt-4">
                        <button type="button" class="btn btn-outline-secondary" id="abhaBioVerifyAnotherBtn">
                            <i class="bi bi-arrow-left me-1"></i>Verify Another
                        </button>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-success" id="abhaBioApplyProfileBtn">
                                <i class="bi bi-check2-circle me-1"></i>Use Verified Profile
                            </button>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>

<script>
window.AbhaBiometricModal = (function () {
    'use strict';

    var modal = null;
    var rdBaseUrl = 'http://127.0.0.1:11100';
    var rdReady = false;
    var lastCspViolation = '';
    var activeStream = null;

    document.addEventListener('securitypolicyviolation', function (e) {
        if (e && e.blockedURI && /127\.0\.0\.1|localhost/.test(String(e.blockedURI))) {
            lastCspViolation = 'Blocked by Content-Security-Policy (' + (e.violatedDirective || 'connect-src') + '): ' + e.blockedURI;
        }
    });
    var capturedFaceDataUrl = '';
    var verifiedProfile = null;
    var onVerifiedCallback = null;
    var currentPatientId = 0;
    var DEFAULT_WADH_EKYC_FP = 'RZ+k4w9ySTzOibQdDHPzCFqrKScZ74b3EibKYy1WyGw=';
    var DEFAULT_F_TYPE = '2';
    var gatewayStatus = {
        mode: 'live',
        is_test_mode: false,
        rd_service_env: 'P',
        biometric_config: { f_type: DEFAULT_F_TYPE, wadh_ekyc_fp: DEFAULT_WADH_EKYC_FP },
        loaded: false
    };

    var VERIFY_ENDPOINT = '<?= base_url('abdm/m1/biometric-verify') ?>';
    var GATEWAY_STATUS_ENDPOINT = '<?= base_url('abdm/m1/gateway-status') ?>';

    function getActiveRdEnv() {
        var manual = ($('#abhaBioEnvSelect').val() || 'AUTO').toUpperCase();
        if (manual === 'PP' || manual === 'P') {
            return manual;
        }
        return gatewayStatus.rd_service_env || (gatewayStatus.mode === 'test' ? 'PP' : 'P');
    }

    function getActiveFType() {
        var ft = String((gatewayStatus && gatewayStatus.biometric_config && gatewayStatus.biometric_config.f_type) || DEFAULT_F_TYPE).trim();
        return (ft === '0' || ft === '1' || ft === '2') ? ft : DEFAULT_F_TYPE;
    }

    function buildPidOptionsXml(rdEnv) {
        var envAttr = (rdEnv === 'PP' || rdEnv === 'S') ? rdEnv : 'P';
        var fType = getActiveFType();
        var wadh = (gatewayStatus && gatewayStatus.biometric_config && gatewayStatus.biometric_config.wadh_ekyc_fp) || DEFAULT_WADH_EKYC_FP;
        return '<PidOptions ver="1.0">' +
            '<Opts fCount="1" fType="' + fType + '" iCount="0" pCount="0" format="0" pidVer="2.0" timeout="20000" posh="UNKNOWN" env="' + envAttr + '" wadh="' + wadh + '" />' +
            '</PidOptions>';
    }

    function updateEnvBadge() {
        var rdEnv = getActiveRdEnv();
        var manual = ($('#abhaBioEnvSelect').val() || 'AUTO').toUpperCase();
        var isSandbox = (rdEnv === 'PP' || (manual === 'AUTO' && gatewayStatus.mode === 'test'));
        var $el = $('#abhaBioEnvBadge');
        $el.removeClass('bg-secondary bg-warning bg-success text-dark text-white');
        if (isSandbox) {
            $el.addClass('bg-warning text-dark')
               .html('<i class="bi bi-flask me-1"></i>SANDBOX (env=' + escapeHtml(rdEnv) + ')');
        } else {
            $el.addClass('bg-success text-white')
               .html('<i class="bi bi-broadcast me-1"></i>LIVE (env=' + escapeHtml(rdEnv) + ')');
        }
        var autoOpt = document.querySelector('#abhaBioEnvSelect option[value="AUTO"]');
        if (autoOpt) {
            autoOpt.textContent = 'RD Env: Auto (' + (gatewayStatus.rd_service_env || 'P') + ')';
        }
    }

    function fetchGatewayStatus(force) {
        if (gatewayStatus.loaded && !force) {
            updateEnvBadge();
            return Promise.resolve(gatewayStatus);
        }
        return fetch(GATEWAY_STATUS_ENDPOINT, {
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
            var fType = String((data && data.biometric_config && data.biometric_config.f_type) || DEFAULT_F_TYPE).trim();
            if (fType !== '0' && fType !== '1' && fType !== '2') fType = DEFAULT_F_TYPE;
            var wadh = (data && data.biometric_config && data.biometric_config.wadh_ekyc_fp) || DEFAULT_WADH_EKYC_FP;
            gatewayStatus = { mode: mode, is_test_mode: mode === 'test', rd_service_env: rdEnv, biometric_config: { f_type: fType, wadh_ekyc_fp: wadh }, loaded: true };
            updateEnvBadge();
            return gatewayStatus;
        }).catch(function () {
            gatewayStatus = { mode: 'live', is_test_mode: false, rd_service_env: 'P', biometric_config: { f_type: DEFAULT_F_TYPE, wadh_ekyc_fp: DEFAULT_WADH_EKYC_FP }, loaded: true };
            updateEnvBadge();
            return gatewayStatus;
        });
    }

    function csrfTokenValue() {
        var inp = document.querySelector('input[name="<?= csrf_token() ?>"]');
        return inp ? inp.value : '<?= csrf_hash() ?>';
    }

    function escapeHtml(val) {
        return $('<div>').text(val == null ? '' : String(val)).html();
    }

    function formatAbha(val) {
        var digits = String(val || '').replace(/\D/g, '');
        if (digits.length === 14) {
            return digits.replace(/(\d{2})(\d{4})(\d{4})(\d{4})/, '$1-$2-$3-$4');
        }
        return String(val || '');
    }

    function showBioStep(step) {
        $('#abhaBioStep1,#abhaBioStep2,#abhaBioResultPanel').addClass('d-none');
        if (step === 1) {
            $('#abhaBioStep1').removeClass('d-none');
            $('#abhaBioHeaderBar').removeClass('d-none');
        } else if (step === 2) {
            $('#abhaBioStep2').removeClass('d-none');
            $('#abhaBioHeaderBar').removeClass('d-none');
        } else {
            $('#abhaBioResultPanel').removeClass('d-none');
            $('#abhaBioHeaderBar').addClass('d-none');
        }
        $('.abha-bio-step').each(function () {
            var s = Number($(this).data('step'));
            $(this).toggleClass('active', s === step).toggleClass('done', s < step);
        });
    }

    function showAlert(type, message) {
        if (!message) {
            $('#abhaBioAlert').empty();
            return;
        }
        $('#abhaBioAlert').html('<div class="alert alert-' + type + ' py-2 mb-3">' + message + '</div>');
    }

    function setStatusBadge(type, text) {
        var $el = $('#abhaBioStatusBadge');
        if (!text) {
            $el.addClass('d-none').text('');
            return;
        }
        $el.removeClass('d-none bg-light bg-success bg-warning bg-danger bg-info text-dark text-white border')
           .addClass('bg-' + type + (type === 'warning' || type === 'info' ? ' text-dark' : ' text-white'))
           .html(text);
    }

    function setDeviceBadge(ready, label) {
        rdReady = !!ready;
        var $el = $('#abhaBioDeviceBadge');
        $el.removeClass('bg-secondary bg-success bg-warning text-dark text-white');
        if (ready) {
            $el.addClass('bg-success text-white')
               .html('<i class="bi bi-check-circle-fill me-1"></i>' + escapeHtml(label || 'MFS110 READY'));
        } else {
            $el.addClass('bg-warning text-dark')
               .html('<i class="bi bi-exclamation-triangle-fill me-1"></i>' + escapeHtml(label || 'MFS110 NOT DETECTED'));
        }
    }

    // -------------------------------------------------------------------------
    // 1. Mantra MFS110 L1 RD Service — XMLHttpRequest (NOT fetch)
    // -------------------------------------------------------------------------
    function xhrRdRequest(method, url, body, timeoutMs) {
        return new Promise(function (resolve, reject) {
            var xhr = new XMLHttpRequest();
            xhr.open(method, url, true);
            xhr.timeout = timeoutMs || 15000;
            // Do NOT set custom Content-Type header (e.g. text/xml) because it
            // triggers a CORS preflight OPTIONS call that Mantra RD Service rejects.
            xhr.onload = function () {
                if ((xhr.status >= 200 && xhr.status < 300) || (xhr.status === 0 && xhr.responseText)) {
                    resolve(xhr.responseText || '');
                } else {
                    reject(new Error('RD Service HTTP ' + (xhr.status || 0)));
                }
            };
            xhr.onerror = function () {
                reject(new Error('Unable to reach Mantra RD Service at ' + url));
            };
            xhr.ontimeout = function () {
                reject(new Error('Mantra RD Service request timed out.'));
            };
            try {
                if (body !== null && body !== undefined) {
                    xhr.send(body);
                } else {
                    xhr.send();
                }
            } catch (err) {
                reject(err);
            }
        });
    }

    function checkMantraDeviceInfo() {
        $('#abhaBioDeviceBadge')
            .removeClass('bg-success bg-warning text-dark')
            .addClass('bg-secondary text-white')
            .html('<span class="spinner-border spinner-border-sm me-1"></span>Discovering RD (11100–11120)...');

        return window.AbdmRdService.discover().then(function (res) {
            if (res && res.ready) {
                if (res.device && res.device.baseUrl) rdBaseUrl = res.device.baseUrl;
                setDeviceBadge(true, res.label || 'MFS110 READY');
                return res;
            }
            if (res && res.notReady) {
                setDeviceBadge(false, res.label || 'RD NOT READY — Connect USB');
                return res;
            }
            setDeviceBadge(false, 'MFS110 NOT DETECTED');
            return { ready: false };
        }).catch(function () {
            setDeviceBadge(false, 'MFS110 NOT DETECTED');
            return { ready: false };
        });
    }

    var abhaBioGauge = null;
    function getAbhaBioGauge() {
        if (!abhaBioGauge && window.AbdmRdService && typeof window.AbdmRdService.createGauge === 'function') {
            abhaBioGauge = window.AbdmRdService.createGauge(document.getElementById('abhaBioFpGauge'));
        }
        return abhaBioGauge;
    }

    function captureFingerprintAndVerify() {
        var abhaDigits = $('#abhaBioNumberInput').val().replace(/\D/g, '');
        if (abhaDigits.length !== 14) {
            showAlert('warning', 'Please enter a valid 14-digit ABHA Number first.');
            $('#abhaBioNumberInput').trigger('focus');
            return;
        }

        stopCameraTracks();
        $('#abhaBioFacePanel').addClass('d-none');
        showAlert('', '');
        showBioStep(2);

        $('#abhaBioFpPanel').removeClass('d-none');
        var gauge = getAbhaBioGauge();
        if (gauge) gauge.startScanning('Place finger on scanner...');
        $('#abhaBioFpTitle').text('Place finger on scanner...');
        $('#abhaBioFpSubtitle').text('Discovering Mantra MFS110 L1 RD Service (ports 11100–11120)...');
        setStatusBadge('info', '<span class="spinner-border spinner-border-sm me-1"></span>Place finger on scanner...');
        $('#abhaBioFingerprintBtn, #abhaBioFaceBtn').prop('disabled', true);

        fetchGatewayStatus(true).then(function () {
            var expectedFType = getActiveFType();
            var wadh = (gatewayStatus && gatewayStatus.biometric_config && gatewayStatus.biometric_config.wadh_ekyc_fp) || DEFAULT_WADH_EKYC_FP;
            return window.AbdmRdService.capture({
                env: getActiveRdEnv(),
                fType: expectedFType,
                wadh: wadh,
                timeout: 20000,
                onStatus: function (text) { $('#abhaBioFpSubtitle').text(text); },
                onEnvFallback: function (fallbackEnv) {
                    gatewayStatus.rd_service_env = fallbackEnv;
                    updateEnvBadge();
                }
            }).then(function (parsed) {
                if (parsed.fType !== '' && parsed.fType !== expectedFType) {
                    var ftErr = new Error('Scanner returned fType="' + parsed.fType + '" instead of fType="' + expectedFType + '" (FMR+FIR required by ABDM v3). Please update Mantra L1 RD Service.');
                    ftErr.isScannerError = true;
                    throw ftErr;
                }
                var dev = window.AbdmRdService.getActiveDevice();
                if (dev) {
                    setDeviceBadge(true, (dev.mi || 'MFS110') + ' READY (:' + dev.port + ')');
                }
                var qScore = parsed.qScore;
                if (gauge) gauge.setScore(qScore || 85, (qScore ? ('Quality: ' + qScore + '%') : 'Captured') + ' — Verifying with ABDM...');
                $('#abhaBioFpTitle').text('Fingerprint captured' + (qScore ? ' (Quality: ' + qScore + '%)' : '') + ' — Verifying with ABDM...');
                $('#abhaBioFpSubtitle').text('Sending encrypted biometric PID XML to HIMS ABDM Bridge Gateway...');
                setStatusBadge('info', '<span class="spinner-border spinner-border-sm me-1"></span>Verifying fingerprint with ABDM...');

                return postBiometricVerify({
                    abha_number: abhaDigits,
                    auth_mode: 'FINGERPRINT',
                    pid_xml: parsed.pidXml,
                    device_info: (dev && dev.mi) ? ('Mantra ' + dev.mi + ' L1') : 'Mantra MFS110 L1',
                    patient_id: currentPatientId || 0
                }, qScore).then(function (res) {
                    if (gauge) gauge.setSuccess(qScore || 100, 'Verified!');
                    return res;
                });
            });
        })
            .catch(function (err) {
                if (gauge) gauge.setError('Capture Failed');
                $('#abhaBioFpTitle').text('Fingerprint Capture Failed');
                $('#abhaBioFpSubtitle').text('Click Scan Again to retry, or click Back to change ABHA number.');
                setStatusBadge('danger', '<i class="bi bi-x-circle me-1"></i>Fingerprint Capture Failed');
                var msg = err && err.message ? err.message : 'Fingerprint capture failed.';
                var cspMsg = window.AbdmRdService.getLastCspViolation() || lastCspViolation;
                var hint = '';
                if (err && err.isNetworkError) {
                    if (cspMsg) {
                        hint = '<div class="small mt-1"><strong>' + escapeHtml(cspMsg) + '</strong> — Press <strong>Ctrl+F5</strong> to reload the full browser tab.</div>';
                    } else if (window.location.protocol === 'https:') {
                        hint = '<div class="small mt-1">Ensure <strong>Mantra L1 RD Service</strong> is running in Windows Services, and allow <strong>Local network access</strong> in Chrome Site Settings (icon left of URL), then press <strong>Ctrl+F5</strong>.</div>';
                    }
                }
                showAlert('danger', escapeHtml(msg) + hint);
            })
            .finally(function () {
                $('#abhaBioFingerprintBtn, #abhaBioFaceBtn').prop('disabled', false);
            });
    }

    // -------------------------------------------------------------------------
    // 2. PC Web Camera Live Face Capture (getUserMedia + Canvas Watermark)
    // -------------------------------------------------------------------------
    function stopCameraTracks() {
        if (activeStream) {
            try {
                activeStream.getTracks().forEach(function (track) {
                    track.stop();
                });
            } catch (e) {}
            activeStream = null;
        }
        var videoEl = document.getElementById('abhaBioVideo');
        if (videoEl) {
            videoEl.srcObject = null;
        }
    }

    function openWebcamPreview() {
        var abhaDigits = $('#abhaBioNumberInput').val().replace(/\D/g, '');
        if (abhaDigits.length !== 14) {
            showAlert('warning', 'Please enter a valid 14-digit ABHA Number first.');
            $('#abhaBioNumberInput').trigger('focus');
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showAlert('danger', 'Web camera access is not supported in this browser or requires HTTPS / localhost.');
            return;
        }

        stopCameraTracks();
        capturedFaceDataUrl = '';
        $('#abhaBioFpPanel').addClass('d-none');
        showAlert('', '');
        showBioStep(2);

        $('#abhaBioFacePanel').removeClass('d-none');
        $('#abhaBioVideo').removeClass('d-none');
        $('#abhaBioFaceGuide').removeClass('d-none');
        $('#abhaBioCanvas').addClass('d-none');
        $('#abhaBioCapturePhotoBtn').removeClass('d-none').prop('disabled', true);
        $('#abhaBioRetakeBtn, #abhaBioVerifyFaceBtn').addClass('d-none');
        setStatusBadge('info', '<span class="spinner-border spinner-border-sm me-1"></span>Starting webcam...');

        navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: 640, height: 480 },
            audio: false
        }).then(function (stream) {
            activeStream = stream;
            var videoEl = document.getElementById('abhaBioVideo');
            videoEl.srcObject = stream;
            videoEl.play();
            $('#abhaBioCapturePhotoBtn').prop('disabled', false);
            setStatusBadge('info', '<i class="bi bi-camera-video me-1"></i>Webcam Ready — Position face inside oval');
        }).catch(function (err) {
            $('#abhaBioFacePanel').addClass('d-none');
            setStatusBadge('danger', '<i class="bi bi-camera-video-off me-1"></i>Camera Error');
            showAlert('danger', 'Unable to access webcam: ' + escapeHtml(err && err.message ? err.message : 'Permission denied or no camera found.'));
        });
    }

    function captureWebcamPhoto() {
        var videoEl = document.getElementById('abhaBioVideo');
        var canvasEl = document.getElementById('abhaBioCanvas');
        if (!videoEl || !canvasEl) return;

        var width = videoEl.videoWidth || 640;
        var height = videoEl.videoHeight || 480;
        canvasEl.width = width;
        canvasEl.height = height;

        var ctx = canvasEl.getContext('2d');
        ctx.drawImage(videoEl, 0, 0, width, height);

        // Draw date/time watermark bar at bottom
        var now = new Date();
        var pad = function (n) { return n < 10 ? '0' + n : String(n); };
        var stamp = pad(now.getDate()) + '-' + pad(now.getMonth() + 1) + '-' + now.getFullYear()
            + ' ' + pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
        var abhaFormatted = formatAbha($('#abhaBioNumberInput').val());
        var watermarkText = 'ABHA FACE KYC | ' + stamp + (abhaFormatted ? ' | ' + abhaFormatted : '');

        var barH = Math.max(28, Math.round(height * 0.07));
        ctx.fillStyle = 'rgba(15, 23, 42, 0.72)';
        ctx.fillRect(0, height - barH, width, barH);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold ' + Math.max(13, Math.round(barH * 0.52)) + 'px sans-serif';
        ctx.textBaseline = 'middle';
        ctx.fillText(watermarkText, 12, height - Math.round(barH / 2));

        capturedFaceDataUrl = canvasEl.toDataURL('image/jpeg', 0.88);
        stopCameraTracks();

        $('#abhaBioVideo').addClass('d-none');
        $('#abhaBioFaceGuide').addClass('d-none');
        $('#abhaBioCanvas').removeClass('d-none');
        $('#abhaBioCapturePhotoBtn').addClass('d-none');
        $('#abhaBioRetakeBtn, #abhaBioVerifyFaceBtn').removeClass('d-none');
        setStatusBadge('warning', '<i class="bi bi-image me-1"></i>Photo Captured — Review &amp; click Verify &amp; Save');
    }

    function submitFaceVerification() {
        var abhaDigits = $('#abhaBioNumberInput').val().replace(/\D/g, '');
        if (abhaDigits.length !== 14) {
            showAlert('warning', 'Please enter a valid 14-digit ABHA Number.');
            return;
        }
        if (!capturedFaceDataUrl) {
            showAlert('warning', 'Please capture a photo first.');
            return;
        }

        showAlert('', '');
        $('#abhaBioVerifyFaceBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Verifying...');
        $('#abhaBioRetakeBtn, #abhaBioFingerprintBtn, #abhaBioFaceBtn').prop('disabled', true);
        setStatusBadge('info', '<span class="spinner-border spinner-border-sm me-1"></span>Verifying face capture with ABDM...');

        postBiometricVerify({
            abha_number: abhaDigits,
            auth_mode: 'FACE',
            face_image_data: capturedFaceDataUrl,
            device_info: 'PC Webcam',
            patient_id: currentPatientId || 0
        }, '').catch(function (err) {
            setStatusBadge('danger', '<i class="bi bi-x-circle me-1"></i>Face Verification Failed');
            showAlert('danger', escapeHtml(err && err.message ? err.message : 'Face verification failed.'));
        }).finally(function () {
            $('#abhaBioVerifyFaceBtn').prop('disabled', false).html('<i class="bi bi-shield-check me-1"></i>Verify &amp; Save');
            $('#abhaBioRetakeBtn, #abhaBioFingerprintBtn, #abhaBioFaceBtn').prop('disabled', false);
        });
    }

    // -------------------------------------------------------------------------
    // 3. Server-to-Server HIMS Proxy Call: POST /abdm/m1/biometric-verify
    // -------------------------------------------------------------------------
    function postBiometricVerify(payload, qScore) {
        return fetch(VERIFY_ENDPOINT, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfTokenValue()
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                if (!response.ok || !data || Number(data.ok) !== 1 || data.verified !== true) {
                    var errCode = (data && data.error && data.error.code) || (data && data.error_code) || '';
                    var errMsg  = (data && data.error && data.error.message) || (data && (data.error_text || data.message)) || ('Biometric verification failed (HTTP ' + response.status + ').');
                    var fullMsg = (errCode && String(errMsg).indexOf(errCode) === -1) ? (errCode + ': ' + errMsg) : errMsg;
                    throw new Error(fullMsg);
                }
                renderVerifiedProfile(data, qScore);
                return data;
            });
        });
    }

    function renderVerifiedProfile(data, qScore) {
        verifiedProfile = data;
        var p = data.abha_profile || data.ABHAProfile || data;
        var mode = String(data.auth_mode || '').toUpperCase();
        var badgeLabel = mode === 'FACE'
            ? 'Verified via Live Face Capture'
            : ('Verified via Mantra MFS110 L1' + (qScore ? ' (Score: ' + qScore + '%)' : ''));

        $('#abhaBioFpPanel').addClass('d-none');
        $('#abhaBioFacePanel').addClass('d-none');
        stopCameraTracks();

        setStatusBadge('success', '<i class="bi bi-patch-check-fill me-1"></i>' + escapeHtml(badgeLabel));
        $('#abhaBioVerifiedBadge').html('<i class="bi bi-patch-check-fill me-1"></i>' + escapeHtml(badgeLabel));

        $('#abhaBioProfileName').text(p.name || data.name || '-');
        $('#abhaBioProfileAddress').text(p.abha_address || p.preferredAbhaAddress || data.abha_address || '-');
        $('#abhaBioProfileNumber').text(formatAbha(p.abha_number || p.ABHANumber || data.abha_number) || '-');
        $('#abhaBioProfileAbhaAddr').text(p.abha_address || p.preferredAbhaAddress || data.abha_address || '-');
        var rawGender = String(p.gender || data.gender || '').trim().toUpperCase();
        var displayGender = (rawGender === 'M' || rawGender === '1' || rawGender === 'MALE') ? 'Male'
            : ((rawGender === 'F' || rawGender === '2' || rawGender === 'FEMALE') ? 'Female'
            : ((rawGender === 'O' || rawGender === '3' || rawGender === 'OTHER') ? 'Other' : (p.gender || data.gender || '-')));
        $('#abhaBioProfileGender').text(displayGender);
        var dobDisp = p.dob || data.dob || '';
        if (!dobDisp && (p.yearOfBirth || data.yearOfBirth)) {
            dobDisp = ('0' + (p.dayOfBirth || data.dayOfBirth || '01')).slice(-2) + '-' + ('0' + (p.monthOfBirth || data.monthOfBirth || '01')).slice(-2) + '-' + (p.yearOfBirth || data.yearOfBirth);
        }
        $('#abhaBioProfileDob').text(dobDisp || '-');
        $('#abhaBioProfileMobile').text(p.mobile || p.mobileNumber || data.mobile || '-');

        var fullAddr = [
            p.address || data.address,
            p.district || p.districtName || data.district,
            p.state || p.stateName || data.state,
            p.zip || p.pinCode || data.zip
        ].filter(Boolean).join(', ');
        $('#abhaBioProfileFullAddr').text(fullAddr || '-');

        var photo = p.photo || p.profilePhoto || data.photo || '';
        if (photo) {
            var photoSrc = String(photo).indexOf('data:') === 0 ? photo : ('data:image/jpeg;base64,' + photo);
            $('#abhaBioProfilePhoto').attr('src', photoSrc).removeClass('d-none');
            $('#abhaBioProfilePhotoPh').addClass('d-none');
        } else {
            $('#abhaBioProfilePhoto').addClass('d-none').attr('src', '');
            $('#abhaBioProfilePhotoPh').removeClass('d-none');
        }

        if (data.patient_updated && data.p_code) {
            $('#abhaBioPatientRow').removeClass('d-none');
            $('#abhaBioProfileHmsPatient').text('Updated ' + data.p_code + ' (Verified)');
        } else {
            $('#abhaBioPatientRow').addClass('d-none');
        }

        var card = data.card_base64 || '';
        if (card) {
            var cardSrc = String(card).indexOf('data:') === 0 ? card : 'data:' + (data.card_content_type || 'image/png') + ';base64,' + card;
            $('#abhaBioCardWrap').html('<img src="' + cardSrc + '" alt="ABHA card">');
            $('#abhaBioDownloadCard').attr('href', cardSrc).removeClass('d-none');
        } else {
            var reason = data.card_message ? escapeHtml(data.card_message) : 'Official ABHA card was not returned for this session.';
            $('#abhaBioCardWrap').html('<div class="text-center text-muted"><i class="bi bi-card-image fs-1 d-block mb-2"></i>' + reason + '</div>');
            $('#abhaBioDownloadCard').addClass('d-none');
        }

        showBioStep(3);
        showAlert('success', '<i class="bi bi-check-circle-fill me-1"></i>' + escapeHtml(badgeLabel) + (data.patient_updated ? ' — Patient record updated in HMS.' : ''));
    }

    function resetUi() {
        stopCameraTracks();
        capturedFaceDataUrl = '';
        verifiedProfile = null;
        showAlert('', '');
        setStatusBadge('', '');
        $('#abhaBioFpPanel, #abhaBioFacePanel').addClass('d-none');
        $('#abhaBioDownloadCard').addClass('d-none');
        $('#abhaBioFingerprintBtn, #abhaBioFaceBtn').prop('disabled', false);
        showBioStep(1);
    }

    $(function () {
        var el = document.getElementById('abhaBiometricModal');
        if (!el) return;
        modal = new bootstrap.Modal(el);

        $('#abhaBioRecheckDeviceBtn').on('click', checkMantraDeviceInfo);
        $('#abhaBioEnvSelect').on('change', updateEnvBadge);
        $('#abhaBioFingerprintBtn').on('click', captureFingerprintAndVerify);
        $('#abhaBioFaceBtn').on('click', openWebcamPreview);
        $('#abhaBioCapturePhotoBtn').on('click', captureWebcamPhoto);
        $('#abhaBioRetakeBtn').on('click', openWebcamPreview);
        $('#abhaBioVerifyFaceBtn').on('click', submitFaceVerification);
        $('#abhaBioCancelFaceBtn').on('click', function () {
            stopCameraTracks();
            $('#abhaBioFacePanel').addClass('d-none');
            setStatusBadge('', '');
            showBioStep(1);
        });
        $('#abhaBioFpBackBtn').on('click', function () {
            $('#abhaBioFpPanel').addClass('d-none');
            setStatusBadge('', '');
            showBioStep(1);
        });
        $('#abhaBioFpRetryBtn').on('click', captureFingerprintAndVerify);
        $('#abhaBioVerifyAnotherBtn').on('click', resetUi);
        $('#abhaBioApplyProfileBtn').on('click', function () {
            if (!verifiedProfile) return;
            var profileToPass = verifiedProfile;
            $('#abhaBiometricModal').one('hidden.bs.modal', function () {
                if (typeof onVerifiedCallback === 'function') {
                    onVerifiedCallback(profileToPass);
                }
            });
            modal.hide();
        });
        $('#abhaBiometricModal').on('hidden.bs.modal', function () {
            stopCameraTracks();
        });
    });

    return {
        open: function (options) {
            var opts = options || {};
            resetUi();
            currentPatientId = Number(opts.patientId || 0);
            onVerifiedCallback = typeof opts.onVerified === 'function' ? opts.onVerified : null;
            $('#abhaBioNumberInput').val(opts.abhaNumber ? formatAbha(opts.abhaNumber) : '');
            if (modal) {
                modal.show();
            }
            Promise.all([fetchGatewayStatus(true), checkMantraDeviceInfo()]).then(function () {
                if (opts.autoMode === 'FACE' && $('#abhaBioNumberInput').val().replace(/\D/g, '').length === 14) {
                    openWebcamPreview();
                } else if (opts.autoMode === 'FINGERPRINT' && $('#abhaBioNumberInput').val().replace(/\D/g, '').length === 14) {
                    captureFingerprintAndVerify();
                }
            });
        },
        checkDevice: checkMantraDeviceInfo
    };
})();
</script>
