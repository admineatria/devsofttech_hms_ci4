<!-- Reusable Mobile Permission Approval Modal (E-Atria HMS Notify via abdm-bridge.e-atria.in) -->
<div class="modal fade" id="hmisMobileApprovalModal" tabindex="-1" aria-labelledby="hmisMobileApprovalTitle" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="hmisMobileApprovalTitle">
                    <i class="bi bi-shield-lock-fill"></i>
                    <span>Approval Required</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-light border mb-3">
                    <div class="small text-muted text-uppercase fw-semibold mb-1">Action Summary</div>
                    <div class="fw-semibold text-dark" id="hma_summary_text">Requesting approval...</div>
                    <div class="small text-muted mt-1" id="hma_meta_text"></div>
                </div>

                <!-- Live Status Area -->
                <div class="text-center py-2 mb-3" id="hma_status_box">
                    <div class="spinner-border text-primary mb-2" role="status" id="hma_spinner">
                        <span class="visually-hidden">Waiting...</span>
                    </div>
                    <div class="fw-semibold text-dark" id="hma_status_title">Sending push notification to approver...</div>
                    <div class="small text-muted mt-1" id="hma_approver_line"></div>
                    <div class="mt-2">
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 fs-6" id="hma_countdown_badge">
                            <i class="bi bi-clock"></i> <span id="hma_countdown_text">05:00</span>
                        </span>
                    </div>
                </div>

                <div class="alert d-none py-2 px-3 small mb-3" id="hma_feedback_alert"></div>

                <!-- 6-Digit OTP Fallback -->
                <div class="border-top pt-3" id="hma_otp_section">
                    <label class="form-label small fw-semibold text-secondary mb-1" for="hma_otp_input">
                        <i class="bi bi-key-fill text-warning"></i> Instant Fallback: Enter 6-Digit Approval OTP
                    </label>
                    <div class="input-group">
                        <input type="text"
                               id="hma_otp_input"
                               class="form-control text-center fw-bold letter-spacing-2"
                               maxlength="6"
                               inputmode="numeric"
                               autocomplete="one-time-code"
                               placeholder="Enter 6-digit OTP"
                               style="letter-spacing: 0.25em; font-size: 1.05rem;">
                        <button class="btn btn-success fw-semibold" type="button" id="hma_btn_verify_otp" disabled>
                            <i class="bi bi-check-circle"></i> Verify OTP
                        </button>
                    </div>
                    <div class="form-text small">Approver can tap <strong>Approve</strong> in the E-Atria HMS Notify app OR read out the 6-digit OTP.</div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="hma_btn_cancel" data-bs-dismiss="modal">Cancel</button>
                <span class="small text-muted" id="hma_uuid_hint"></span>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    if (window.requestMobileApproval) {
        return;
    }

    var modalEl = document.getElementById('hmisMobileApprovalModal');
    if (!modalEl) {
        return;
    }

    var state = {
        requestUuid: null,
        pollTimer: null,
        countdownTimer: null,
        expiresAtMs: 0,
        resolved: false,
        options: null,
        bsModal: null
    };

    function getModal() {
        if (!state.bsModal && window.bootstrap && window.bootstrap.Modal) {
            state.bsModal = new window.bootstrap.Modal(modalEl);
        }
        return state.bsModal;
    }

    function clearTimers() {
        if (state.pollTimer) {
            clearInterval(state.pollTimer);
            state.pollTimer = null;
        }
        if (state.countdownTimer) {
            clearInterval(state.countdownTimer);
            state.countdownTimer = null;
        }
    }

    function showFeedback(type, msg) {
        var el = document.getElementById('hma_feedback_alert');
        if (!el) return;
        if (!msg) {
            el.className = 'alert d-none py-2 px-3 small mb-3';
            el.textContent = '';
            return;
        }
        var cls = type === 'success' ? 'alert-success' : (type === 'warning' ? 'alert-warning' : 'alert-danger');
        el.className = 'alert ' + cls + ' py-2 px-3 small mb-3';
        el.textContent = msg;
    }

    function updateCsrf(res) {
        if (res && res.csrfHash && window.CsrfGuard && typeof window.CsrfGuard.updateToken === 'function') {
            window.CsrfGuard.updateToken(res.csrfHash);
        }
    }

    function formatRemaining(ms) {
        var secs = Math.max(0, Math.ceil(ms / 1000));
        var m = Math.floor(secs / 60);
        var s = secs % 60;
        return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    }

    function finishApproved(uuid, note) {
        if (state.resolved) return;
        state.resolved = true;
        clearTimers();

        var spinner = document.getElementById('hma_spinner');
        if (spinner) spinner.classList.add('d-none');
        document.getElementById('hma_status_title').textContent = 'Approved!';
        showFeedback('success', note || 'Permission approved. Proceeding...');

        var cb = state.options && typeof state.options.onApproved === 'function' ? state.options.onApproved : null;
        setTimeout(function() {
            var m = getModal();
            if (m) m.hide();
            if (cb) cb(uuid);
        }, 450);
    }

    function finishFailed(statusLabel, msg) {
        if (state.resolved) return;
        state.resolved = true;
        clearTimers();

        var spinner = document.getElementById('hma_spinner');
        if (spinner) spinner.classList.add('d-none');
        document.getElementById('hma_status_title').textContent = statusLabel;
        document.getElementById('hma_btn_verify_otp').disabled = true;
        showFeedback('danger', msg);

        if (state.options && typeof state.options.onRejected === 'function') {
            state.options.onRejected(statusLabel, msg);
        }
    }

    function startPolling() {
        clearTimers();

        state.countdownTimer = setInterval(function() {
            var rem = state.expiresAtMs - Date.now();
            document.getElementById('hma_countdown_text').textContent = formatRemaining(rem);
            if (rem <= 0) {
                finishFailed('Expired', 'Approval request timed out. Please try again.');
            }
        }, 1000);

        state.pollTimer = setInterval(function() {
            if (!state.requestUuid || state.resolved) return;
            $.ajax({
                url: '<?= base_url('notify-approval/status') ?>/' + encodeURIComponent(state.requestUuid),
                method: 'GET',
                dataType: 'json'
            }).done(function(res) {
                if (!res || !res.ok || state.resolved) return;
                var st = String(res.status || 'pending').toLowerCase();
                if (st === 'approved') {
                    var by = res.decided_by_email ? ('Approved by ' + res.decided_by_email) : 'Approved via mobile app.';
                    finishApproved(state.requestUuid, by);
                } else if (st === 'rejected') {
                    var note = res.decision_note ? ('Reason: ' + res.decision_note) : 'Request was rejected by approver.';
                    finishFailed('Rejected', note);
                } else if (st === 'expired') {
                    finishFailed('Expired', 'Approval request expired on server.');
                }
            });
        }, 3000);
    }

    modalEl.addEventListener('hidden.bs.modal', function() {
        clearTimers();
        if (!state.resolved && state.options && typeof state.options.onCancelled === 'function') {
            state.options.onCancelled();
        }
    });

    document.getElementById('hma_btn_verify_otp').addEventListener('click', function() {
        if (!state.requestUuid || state.resolved) return;
        var otpInput = document.getElementById('hma_otp_input');
        var otp = String(otpInput.value || '').replace(/\D+/g, '');
        if (otp.length !== 6) {
            showFeedback('warning', 'Please enter a valid 6-digit OTP.');
            otpInput.focus();
            return;
        }

        var btn = this;
        var origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        showFeedback('', '');

        $.ajax({
            url: '<?= base_url('notify-approval/verify-otp') ?>/' + encodeURIComponent(state.requestUuid),
            method: 'POST',
            dataType: 'json',
            data: {
                otp: otp,
                note: 'Verified at HMIS counter'
            }
        }).done(function(res) {
            updateCsrf(res);
            if (res && res.ok && res.verified) {
                finishApproved(state.requestUuid, '6-digit OTP verified.');
            } else {
                showFeedback('danger', (res && res.message) || 'Invalid OTP. Please try again.');
            }
        }).fail(function(xhr) {
            var res = xhr.responseJSON || {};
            updateCsrf(res);
            showFeedback('danger', res.message || 'OTP verification failed.');
        }).always(function() {
            if (!state.resolved) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        });
    });

    /**
     * Global entry point:
     * window.requestMobileApproval({
     *   action_type: 'bill_discount',
     *   reference_id: 'INV-9021',
     *   approver_role: 'admin',
     *   summary: 'Discount requested on Bill #INV-9021',
     *   details: { ... },
     *   expires_in_seconds: 300,
     *   onApproved: function(requestUuid) { ... }
     * })
     */
    window.requestMobileApproval = function(opts) {
        opts = opts || {};
        clearTimers();
        state.requestUuid = null;
        state.resolved = false;
        state.options = opts;

        var expiresSec = Math.max(60, Math.min(3600, parseInt(opts.expires_in_seconds || 300, 10) || 300));
        state.expiresAtMs = Date.now() + (expiresSec * 1000);

        document.getElementById('hma_summary_text').textContent = opts.summary || 'Approval required for this action.';
        document.getElementById('hma_meta_text').textContent = [
            opts.action_type ? ('Action: ' + opts.action_type) : '',
            opts.reference_id ? ('Ref: ' + opts.reference_id) : ''
        ].filter(Boolean).join('  |  ');
        document.getElementById('hma_spinner').classList.remove('d-none');
        document.getElementById('hma_status_title').textContent = 'Sending push notification to approver...';
        document.getElementById('hma_approver_line').textContent = '';
        document.getElementById('hma_countdown_text').textContent = formatRemaining(expiresSec * 1000);
        document.getElementById('hma_otp_input').value = '';
        document.getElementById('hma_btn_verify_otp').disabled = true;
        document.getElementById('hma_uuid_hint').textContent = '';
        showFeedback('', '');

        var m = getModal();
        if (m) m.show();

        $.ajax({
            url: '<?= base_url('notify-approval/request') ?>',
            method: 'POST',
            dataType: 'json',
            data: {
                action_type: opts.action_type || 'general_approval',
                reference_id: opts.reference_id || '',
                approver_role: opts.approver_role || 'admin',
                approver_email: opts.approver_email || '',
                module_scope: opts.module_scope || 'all',
                required_permission: opts.required_permission || '',
                strict_approver: opts.strict_approver ? 1 : 0,
                summary: opts.summary || 'Approval required',
                details: JSON.stringify(opts.details || {}),
                expires_in_seconds: expiresSec,
                generate_otp: 1
            }
        }).done(function(res) {
            updateCsrf(res);
            if (!res || !res.ok || !res.request_uuid) {
                finishFailed('Request Failed', (res && res.message) || 'Unable to send approval request.');
                return;
            }

            state.requestUuid = res.request_uuid;
            if (res.expires_at) {
                var parsedExp = Date.parse(res.expires_at);
                if (!isNaN(parsedExp) && parsedExp > Date.now()) {
                    state.expiresAtMs = parsedExp;
                }
            }

            document.getElementById('hma_status_title').textContent = 'Waiting for approval on E-Atria HMS Notify app...';
            document.getElementById('hma_approver_line').textContent = res.approver_email
                ? ('Sent to: ' + res.approver_email)
                : ('Sent to linked ' + (opts.approver_role || 'admin') + ' approver(s)');
            document.getElementById('hma_btn_verify_otp').disabled = false;
            document.getElementById('hma_uuid_hint').textContent = 'ID: ' + String(res.request_uuid).slice(0, 12);

            startPolling();
        }).fail(function(xhr) {
            var res = xhr.responseJSON || {};
            updateCsrf(res);
            finishFailed('Relay Error', res.message || 'Could not reach notification relay.');
        });
    };
})();
</script>
