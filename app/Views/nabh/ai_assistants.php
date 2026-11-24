<?php
$aiLogs = $ai_logs ?? [];
?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-stars me-2"></i>AI NABH Compliance Assistants &amp; Guardrails (Phase 3)</h5>
            <div class="small text-muted">Draft-only clinical &amp; MRD compliance helpers with PII masking, role guardrails &amp; immutable AI audit logging</div>
        </div>
        <span class="badge bg-warning text-dark border"><i class="bi bi-shield-lock me-1"></i>DRAFT-ONLY &bull; NEVER AUTO-SAVES CLINICAL RECORDS</span>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item">
                <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tab_ai_workbench" type="button">
                    <i class="bi bi-cpu me-1"></i>NABH AI Workbench (5 Helpers)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab_ai_logs" type="button">
                    <i class="bi bi-journal-code me-1"></i>AI Audit Log (<code>ai_audit_logs</code>) <span class="badge bg-secondary ms-1"><?= count($aiLogs) ?></span>
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: Workbench -->
            <div class="tab-pane fade show active" id="tab_ai_workbench">
                <div class="row g-3">
                    <div class="col-lg-5">
                        <div class="border rounded p-3 bg-light">
                            <input type="hidden" id="ai_patient_id" value="0">
                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1">1. Choose NABH Compliance Assistant</label>
                                <select class="form-select form-select-sm" id="ai_assistant_type">
                                    <option value="completeness_checker">1. Record Completeness Checker (per UHID / IPD)</option>
                                    <option value="abbreviation_checker">2. Abbreviation &amp; Legibility Checker (IMS.2e)</option>
                                    <option value="coding_assistant">3. ICD-10 / SNOMED CT MRD Coding Assistant (IMS.3a)</option>
                                    <option value="draft_assistant">4. Discharge / Transfer / WHO MCCD Draft Assistant</option>
                                    <option value="audit_anomaly_summary">5. Audit Log Anomaly &amp; Monthly MR Audit Summary</option>
                                </select>
                            </div>

                            <div class="mb-2 position-relative" id="ai_patient_wrap">
                                <label class="form-label small fw-semibold mb-1">Select Patient (UHID / Name / Mobile)</label>
                                <input type="text" class="form-control form-control-sm" id="ai_patient_search" placeholder="Type 2+ chars to select patient..." autocomplete="off">
                                <div id="ai_patient_dd" class="list-group position-absolute w-100 shadow" style="z-index:1060;max-height:190px;overflow-y:auto;display:none;"></div>
                            </div>

                            <div class="mb-2" id="ai_submode_wrap" style="display:none;">
                                <label class="form-label small fw-semibold mb-1">Draft Template Type</label>
                                <select class="form-select form-select-sm" id="ai_sub_mode">
                                    <option value="discharge">NABH 11-Point Discharge Summary Draft</option>
                                    <option value="transfer">Inter-Hospital Transfer Summary Draft (IMS.3c)</option>
                                    <option value="mccd">WHO / RGI MCCD Death Certificate Draft (IMS.3e)</option>
                                </select>
                            </div>

                            <div class="mb-2" id="ai_text_wrap">
                                <label class="form-label small fw-semibold mb-1">Clinical Notes / Diagnosis / Prescription Text</label>
                                <textarea class="form-control form-control-sm" id="ai_input_text" rows="5" placeholder="Paste clinical notes, diagnosis text, or prescription orders here..."></textarea>
                            </div>

                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="ai_mask_pii" checked>
                                <label class="form-check-label small" for="ai_mask_pii">Mask PII (Mobile, Email, Aadhaar, ABHA) before processing</label>
                            </div>

                            <button type="button" class="btn btn-primary btn-sm w-100 fw-semibold" id="btn_ai_run">
                                <i class="bi bi-play-fill me-1"></i>Generate Audited Draft
                            </button>
                            <div id="ai_err" class="small text-danger mt-2"></div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="border rounded p-3 h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="fw-bold small text-uppercase text-muted mb-0">Watermarked Draft Output</h6>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" id="btn_ai_copy" disabled>
                                    <i class="bi bi-clipboard me-1"></i>Copy Draft
                                </button>
                            </div>
                            <pre id="ai_output_box" class="bg-dark text-light p-3 rounded small flex-grow-1 mb-0" style="min-height:300px;white-space:pre-wrap;font-family:Consolas,monospace;">Select an assistant on the left and click "Generate Audited Draft".

All outputs carry a mandatory DRAFT-ONLY watermark and are logged to ai_audit_logs for NABH compliance.</pre>
                            <div id="ai_meta_bar" class="small text-muted mt-2"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: AI Audit Logs -->
            <div class="tab-pane fade" id="tab_ai_logs">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-hover align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>Timestamp</th>
                                <th>Assistant</th>
                                <th>User / Role</th>
                                <th>UHID</th>
                                <th>PII Masked</th>
                                <th>Engine</th>
                                <th>Prompt / Input Summary</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($aiLogs)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">No AI assistant invocations logged yet.</td></tr>
                        <?php else: foreach ($aiLogs as $lg): ?>
                            <tr>
                                <td class="text-nowrap"><?= esc((string) ($lg['created_at'] ?? '')) ?></td>
                                <td><span class="badge bg-primary-subtle text-primary"><?= esc((string) ($lg['assistant_type'] ?? '')) ?></span></td>
                                <td><strong><?= esc((string) ($lg['username'] ?? '')) ?></strong> <span class="text-muted">(<?= esc((string) ($lg['user_role'] ?? '')) ?>)</span></td>
                                <td><?= esc((string) ($lg['uhid'] ?? '—')) ?></td>
                                <td class="text-center"><span class="badge <?= (int) ($lg['pii_masked'] ?? 1) === 1 ? 'bg-success-subtle text-success' : 'bg-warning text-dark' ?>"><?= (int) ($lg['pii_masked'] ?? 1) === 1 ? 'YES' : 'NO' ?></span></td>
                                <td><code><?= esc((string) ($lg['engine_mode'] ?? 'rule_engine')) ?></code></td>
                                <td style="max-width:260px;word-break:break-word;"><?= esc(mb_strimwidth((string) ($lg['prompt_summary'] ?? ''), 0, 120, '...')) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    function getCsrf() {
        var inp = document.querySelector('input[name="<?= csrf_token() ?>"]');
        return inp ? { name: inp.name, val: inp.value, el: inp } : null;
    }
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }

    function updateFieldVisibility() {
        var type = $('#ai_assistant_type').val();
        $('#ai_patient_wrap').toggle(type === 'completeness_checker' || type === 'draft_assistant');
        $('#ai_submode_wrap').toggle(type === 'draft_assistant');
        $('#ai_text_wrap').toggle(type === 'abbreviation_checker' || type === 'coding_assistant' || type === 'draft_assistant');
    }
    $('#ai_assistant_type').off('change.nabhAi').on('change.nabhAi', updateFieldVisibility);
    updateFieldVisibility();

    var t = null;
    $('#ai_patient_search').off('input.nabhAiPat').on('input.nabhAiPat', function () {
        clearTimeout(t);
        var q = ($(this).val() || '').trim();
        var $dd = $('#ai_patient_dd');
        if (q.length < 2) { $dd.hide().empty(); return; }
        t = setTimeout(function () {
            $.getJSON('<?= base_url('nabh-ims/patient-record/search') ?>', { q: q }).done(function (res) {
                var items = (res && (res.items || res.rows)) ? (res.items || res.rows) : [];
                if (!items.length) { $dd.html('<div class="list-group-item small text-muted">No patients found</div>').show(); return; }
                $dd.html(items.map(function (p) {
                    return '<button type="button" class="list-group-item list-group-item-action py-1 small pick-ai-pat" data-id="' + p.id + '" data-label="' + esc((p.p_code || '') + ' - ' + (p.p_fname || '')) + '">'
                        + '<strong>' + esc(p.p_fname || '') + '</strong> <span class="badge bg-primary-subtle text-primary ms-1">' + esc(p.p_code || '') + '</span></button>';
                }).join('')).show();
            });
        }, 250);
    });

    $(document).off('click.nabhAiPick', '.pick-ai-pat').on('click.nabhAiPick', '.pick-ai-pat', function () {
        $('#ai_patient_id').val($(this).data('id'));
        $('#ai_patient_search').val($(this).data('label'));
        $('#ai_patient_dd').hide().empty();
    });

    $('#btn_ai_run').off('click.nabhAiRun').on('click.nabhAiRun', function () {
        var $btn = $(this);
        var csrf = getCsrf();
        var payload = {
            assistant_type: $('#ai_assistant_type').val(),
            patient_id: $('#ai_patient_id').val(),
            sub_mode: $('#ai_sub_mode').val(),
            input_text: $('#ai_input_text').val(),
            mask_pii: $('#ai_mask_pii').is(':checked') ? 1 : 0
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $('#ai_err').text('');
        $btn.prop('disabled', true).text('Generating Draft...');
        $.post('<?= base_url('nabh-ims/ai-assistants/run') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (!res || res.ok != 1) {
                $('#ai_err').text((res && res.error) || 'Failed to run assistant.');
                return;
            }
            $('#ai_output_box').text(res.output || '');
            $('#btn_ai_copy').prop('disabled', false);
            $('#ai_meta_bar').text('Audit Log #' + (res.log_id || 0) + ' | Engine: ' + (res.engine_mode || 'rule_engine') + ' | PII Masked: ' + (res.pii_masked ? 'Yes' : 'No') + ' | ' + (res.generated_at || ''));
        }, 'json').always(function () {
            $btn.prop('disabled', false).html('<i class="bi bi-play-fill me-1"></i>Generate Audited Draft');
        });
    });

    $('#btn_ai_copy').off('click.nabhAiCopy').on('click.nabhAiCopy', function () {
        var txt = $('#ai_output_box').text() || '';
        if (navigator.clipboard && txt) {
            navigator.clipboard.writeText(txt);
            if (typeof window.notify === 'function') {
                window.notify('success', 'AI Draft', 'Watermarked draft copied to clipboard.');
            }
        }
    });
})();
</script>
