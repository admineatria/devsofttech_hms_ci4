<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h3 class="card-title mb-0">AI Settings</h3>
            <small class="text-muted">E-Atria Central Gemini AI Gateway &mdash; Auto-authenticated via ABDM Bridge</small>
        </div>
        <span class="badge bg-primary">Google Gemini Gateway</span>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>

        <div class="alert alert-info d-flex flex-column gap-1 mb-3">
            <div>
                <strong>Active AI Gateway:</strong>
                <code id="effective_gateway_url_label"><?= esc($effective_gateway_url ?? 'https://ai.e-atria.net') ?></code>
                <?php if (! empty($is_using_default_url)) : ?>
                    <span class="badge bg-success ms-1">Auto-Configured Default</span>
                <?php else : ?>
                    <span class="badge bg-warning text-dark ms-1">Custom Server Override</span>
                <?php endif; ?>
            </div>
            <div>
                <strong>Authentication:</strong>
                <?php if (($auth_source ?? '') === 'abdm_bridge') : ?>
                    <span class="badge bg-success">ABDM Bridge Token Active</span>
                    <small class="text-muted ms-1">(<?= esc($auth_token_masked ?? '') ?>)</small>
                <?php elseif (($auth_source ?? '') === 'custom_token') : ?>
                    <span class="badge bg-info text-dark">Custom Override Token</span>
                    <small class="text-muted ms-1">(<?= esc($auth_token_masked ?? '') ?>)</small>
                <?php else : ?>
                    <span class="badge bg-danger">ABDM Bridge Token Not Found</span>
                    <small class="text-muted ms-1">Configure ABDM Bridge in HMS to automatically enable AI.</small>
                <?php endif; ?>
            </div>
            <div class="small text-muted">
                Covers Radiology AI Reports, DICOM Preview, Pathology OCR &amp; Lab Extraction, OPD Voice STT, Advice Translation, and Clinical Drafts automatically.
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">AI Gateway Server URL <span class="badge bg-secondary">Optional Override</span></label>
            <input type="text" class="form-control" id="diagnosis_ai_server_url" placeholder="<?= esc($default_gateway_url ?? 'https://ai.e-atria.net') ?> (Leave blank for default)" value="<?= esc($diagnosis_ai_server_url ?? '') ?>">
            <div class="form-text">
                Leave empty to automatically use <code><?= esc($default_gateway_url ?? 'https://ai.e-atria.net') ?></code>. Fill only if moving AI Gateway to a different server/IP in the future.
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Imaging Report Prompt Template <span class="badge bg-secondary">Optional Override</span></label>
            <textarea class="form-control" id="diagnosis_ai_imaging_prompt" rows="4" placeholder="Leave empty to use auto-detected prompts per study type (Chest X-ray, CT, MRI, USG, Echo, Spine, etc.). Use {study_name} as placeholder."><?= esc($diagnosis_ai_imaging_prompt ?? '') ?></textarea>
            <div class="form-text">
                <strong>Auto-detection is active:</strong> the gateway selects modality-specific clinical prompts automatically. Leave blank to keep auto-detection.
            </div>
        </div>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label">Timeout (seconds)</label>
                <input type="number" min="5" max="180" class="form-control" id="diagnosis_ai_timeout_seconds" value="<?= esc($diagnosis_ai_timeout_seconds ?? '60') ?>">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Retry Attempts</label>
                <input type="number" min="1" max="5" class="form-control" id="diagnosis_ai_retry_attempts" value="<?= esc($diagnosis_ai_retry_attempts ?? '2') ?>">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Daily Usage Guardrail</label>
                <input type="number" min="1" max="50000" class="form-control" id="diagnosis_ai_daily_limit" value="<?= esc($diagnosis_ai_daily_limit ?? '100') ?>">
            </div>
        </div>

        <div class="row border-top pt-3 mb-2">
            <div class="col-md-7 mb-3">
                <label class="form-label">Centralized Online Docs URL</label>
                <input type="text" class="form-control" id="help_portal_base_url" value="<?= esc($help_portal_base_url ?? 'https://www.e-atria.net/docs') ?>" placeholder="https://www.e-atria.net/docs">
                <div class="form-text">All HMS <strong>Help</strong> links open this centralized documentation portal in a new tab (e.g., <code>/store-stock</code>).</div>
            </div>
            <div class="col-md-5 mb-3">
                <label class="form-label">Default Help Language</label>
                <select class="form-select" id="help_default_language">
                    <?php
                    $langs = [
                        'en' => 'English', 'hi' => 'हिन्दी (Hindi)', 'mr' => 'मराठी (Marathi)',
                        'gu' => 'ગુજરાતી (Gujarati)', 'ta' => 'தமிழ் (Tamil)', 'te' => 'తెలుగు (Telugu)',
                        'kn' => 'ಕನ್ನಡ (Kannada)', 'ml' => 'മലയാളം (Malayalam)', 'bn' => 'বাংলা (Bengali)',
                        'pa' => 'ਪੰਜਾਬੀ (Punjabi)', 'or' => 'ଓଡ଼ିଆ (Odia)', 'ur' => 'اردو (Urdu)',
                    ];
                    foreach ($langs as $code => $label): ?>
                        <option value="<?= esc($code) ?>" <?= ($help_default_language ?? 'en') === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Passed as <code>?lang=</code> when opening online docs.</div>
            </div>
        </div>

        <div class="border rounded p-3 mb-3 bg-light" id="ai_usage_card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong>AI Usage (Last 24 Hours)</strong>
                <div>
                    <span class="badge bg-secondary me-2" id="ai_usage_level">Loading...</span>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btn_refresh_ai_usage">Refresh</button>
                </div>
            </div>
            <div class="row g-2">
                <div class="col-md-3"><div class="small text-muted">Successful AI Calls</div><div id="ai_usage_ai" class="fw-bold">-</div></div>
                <div class="col-md-3"><div class="small text-muted">Failed / Fallback</div><div id="ai_usage_fallback" class="fw-bold">-</div></div>
                <div class="col-md-3"><div class="small text-muted">Total Calls</div><div id="ai_usage_total" class="fw-bold">-</div></div>
                <div class="col-md-3"><div class="small text-muted">Last Hour</div><div id="ai_usage_hour" class="fw-bold">-</div></div>
            </div>
            <div class="small mt-2 text-muted" id="ai_usage_hint">Checking gateway usage...</div>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-primary" id="btn_save_ai_key">Save Settings</button>
            <button type="button" class="btn btn-outline-dark" id="btn_test_ai_server">Test Gateway &amp; ABDM Auth</button>
        </div>

        <div id="ai_settings_msg" class="mt-3"></div>
    </div>
</div>

<script>
(function() {
    function getCsrfPair() {
        var input = document.querySelector('input[name="<?= csrf_token() ?>"]');
        if (!input) {
            return { name: '<?= csrf_token() ?>', value: '<?= csrf_hash() ?>' };
        }
        return { name: input.getAttribute('name'), value: input.value };
    }

    function updateCsrf(data) {
        if (!data || !data.csrfName || !data.csrfHash) {
            return;
        }
        var input = document.querySelector('input[name="' + data.csrfName + '"]');
        if (input) {
            input.value = data.csrfHash;
        }
    }

    function showMessage(type, text) {
        var cls = type === 'success' ? 'alert alert-success' : 'alert alert-danger';
        $('#ai_settings_msg').html('<div class="' + cls + '">' + $('<div>').text(text || '').html() + '</div>');
    }

    function postJson(url, payload, cb) {
        var csrf = getCsrfPair();
        payload = payload || {};
        payload[csrf.name] = csrf.value;

        $.post(url, payload, function(data) {
            updateCsrf(data);
            cb(data || {});
        }, 'json').fail(function(xhr) {
            var response = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
            cb(response || {});
        });
    }

    $('#btn_save_ai_key').on('click', function() {
        postJson('<?= base_url('setting/admin/ai-settings/save') ?>', {
            diagnosis_ai_server_url: ($('#diagnosis_ai_server_url').val() || '').trim(),
            diagnosis_ai_imaging_prompt: ($('#diagnosis_ai_imaging_prompt').val() || '').trim(),
            diagnosis_ai_timeout_seconds: ($('#diagnosis_ai_timeout_seconds').val() || '').trim(),
            diagnosis_ai_retry_attempts: ($('#diagnosis_ai_retry_attempts').val() || '').trim(),
            diagnosis_ai_daily_limit: ($('#diagnosis_ai_daily_limit').val() || '').trim(),
            help_portal_base_url: ($('#help_portal_base_url').val() || '').trim(),
            help_default_language: ($('#help_default_language').val() || 'en').trim()
        }, function(data) {
            if ((data.update || 0) !== 1) {
                showMessage('error', data.error_text || 'Unable to save settings');
                return;
            }
            if (data.effective_gateway_url) {
                $('#effective_gateway_url_label').text(data.effective_gateway_url);
            }
            showMessage('success', data.error_text || 'Settings saved');
            refreshUsage();
        });
    });

    $('#btn_test_ai_server').on('click', function() {
        showMessage('success', 'Testing AI Gateway & ABDM Bridge token...');
        postJson('<?= base_url('setting/admin/ai-settings/test') ?>', {
            diagnosis_ai_server_url: ($('#diagnosis_ai_server_url').val() || '').trim()
        }, function(data) {
            if ((data.update || 0) !== 1) {
                showMessage('error', data.error_text || 'AI Gateway test failed');
                return;
            }
            showMessage('success', data.error_text || 'AI Gateway connection successful');
        });
    });

    function refreshUsage() {
        postJson('<?= base_url('setting/admin/ai-settings/usage') ?>', {}, function(data) {
            var usage = data && data.usage ? data.usage : null;
            if (!usage) {
                $('#ai_usage_hint').text((data && data.error_text) ? data.error_text : 'Unable to load usage');
                return;
            }

            $('#ai_usage_ai').text((usage.ai_today || 0) + ' / ' + (usage.daily_limit || 0));
            $('#ai_usage_fallback').text(usage.fallback_today || 0);
            $('#ai_usage_total').text(usage.total_today || 0);
            $('#ai_usage_hour').text(usage.last_hour || 0);

            var level = (usage.level || 'ok').toString();
            var levelText = 'OK';
            var levelClass = 'bg-success';
            if (level === 'warn') {
                levelText = 'Warning';
                levelClass = 'bg-warning text-dark';
            } else if (level === 'danger') {
                levelText = 'High';
                levelClass = 'bg-danger';
            } else if (level === 'critical') {
                levelText = 'Exceeded';
                levelClass = 'bg-dark';
            }

            $('#ai_usage_level').removeClass().addClass('badge ' + levelClass).text(levelText);
            var extra = '';
            if (usage.input_tokens || usage.output_tokens) {
                extra = ' | Tokens (24h): ' + (usage.input_tokens || 0) + ' in / ' + (usage.output_tokens || 0) + ' out';
            }
            $('#ai_usage_hint').text('AI utilization: ' + (usage.ratio || 0) + '%' + extra);
        });
    }

    $('#btn_refresh_ai_usage').on('click', refreshUsage);
    refreshUsage();
})();
</script>
