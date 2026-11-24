<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2">
        <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-clipboard2-pulse me-2"></i>Statistical Medical Record Audit &amp; CAPA (NABH IMS.6a &ndash; IMS.6e)</h5>
        <div class="small text-muted">Simple / systematic random sampling of Active IPD, Discharged IPD &amp; Deaths, 6-parameter checklist scoring &amp; CAPA tracking</div>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item">
                <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tab_mr_audits" type="button">
                    <i class="bi bi-list-check me-1"></i>Audit Samples &amp; Scoring (IMS.6a&ndash;d)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab_mr_capa" type="button">
                    <i class="bi bi-tools me-1"></i>CAPA Tracker (IMS.6e) <span class="badge bg-danger ms-1"><?= (int) ($open_capa_count ?? 0) ?></span>
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- Tab 1: Random Sample Generator & Audit Checklist -->
            <div class="tab-pane fade show active" id="tab_mr_audits">
                <div class="border rounded p-3 bg-light mb-3">
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">Generate New Random Audit Sample</h6>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Audit Month</label>
                            <input type="month" class="form-control form-control-sm" id="mra_month" value="<?= date('Y-m') ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Sampling Method</label>
                            <select class="form-select form-select-sm" id="mra_method">
                                <option value="simple_random">Simple Random</option>
                                <option value="systematic_random">Systematic Random</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Record Scope</label>
                            <select class="form-select form-select-sm" id="mra_scope">
                                <option value="all_ipd">All IPD (Active + Discharged)</option>
                                <option value="active_ipd">Active / Admitted IPD Only</option>
                                <option value="discharged_ipd">Discharged IPD Only</option>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <label class="form-label small mb-1">Sample N</label>
                            <input type="number" class="form-control form-control-sm" id="mra_size" min="1" max="50" value="10">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Reviewer</label>
                            <input type="text" class="form-control form-control-sm" id="mra_reviewer" value="<?= esc((string) ($default_reviewer ?? '')) ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-primary btn-sm w-100" id="btn_mra_generate">Draw Sample</button>
                        </div>
                    </div>
                    <div id="mra_msg" class="small mt-2"></div>
                </div>

                <div class="row g-3">
                    <div class="col-lg-4">
                        <h6 class="fw-bold small text-uppercase text-muted">Audit Batches</h6>
                        <div class="list-group small">
                            <?php if (empty($audits)): ?>
                                <div class="list-group-item text-muted">No audit batches yet. Draw a random sample above.</div>
                            <?php else: foreach ($audits as $a): ?>
                                <a href="javascript:void(0)" class="list-group-item list-group-item-action btn-open-audit-batch" data-audit-id="<?= (int) $a['id'] ?>">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <strong><?= esc((string) $a['audit_code']) ?></strong>
                                        <span class="badge bg-primary"><?= number_format((float) $a['avg_score_pct'], 1) ?>%</span>
                                    </div>
                                    <div class="text-muted" style="font-size:11px;">
                                        <?= esc((string) $a['audit_month']) ?> &bull; <?= esc((string) $a['sampling_method']) ?> &bull; N=<?= (int) $a['sample_size'] ?>
                                    </div>
                                </a>
                            <?php endforeach; endif; ?>
                        </div>
                    </div>
                    <div class="col-lg-8">
                        <h6 class="fw-bold small text-uppercase text-muted">IMS.6 Checklist Scoring <span id="active_audit_label" class="text-primary"></span></h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle small">
                                <thead class="table-light text-center">
                                    <tr>
                                        <th class="text-start">Patient / UHID</th>
                                        <th title="Timeliness (<1h)">Time</th>
                                        <th title="Legibility">Legib</th>
                                        <th title="Completeness">Comp</th>
                                        <th title="Consent Forms">Cons</th>
                                        <th title="Final Diagnosis">Diag</th>
                                        <th title="Op/Procedure Notes">OpNote</th>
                                        <th>Score</th>
                                        <th>Deficiencies / Save</th>
                                    </tr>
                                </thead>
                                <tbody id="mra_items_tbody">
                                    <tr><td colspan="9" class="text-center text-muted py-3">Select an audit batch on the left to score sampled records.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 2: CAPA Tracker -->
            <div class="tab-pane fade" id="tab_mr_capa">
                <div class="border rounded p-3 bg-light mb-3">
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">Log New Corrective &amp; Preventive Action (CAPA)</h6>
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Department *</label>
                            <input type="text" class="form-control form-control-sm" id="capa_dept" placeholder="e.g. Surgery / Nursing / MRD">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Responsible Owner *</label>
                            <input type="text" class="form-control form-control-sm" id="capa_owner" placeholder="Name / Role">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Target Due Date *</label>
                            <input type="date" class="form-control form-control-sm" id="capa_due" value="<?= date('Y-m-d', strtotime('+14 days')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Deficiency Observed *</label>
                            <input type="text" class="form-control form-control-sm" id="capa_deficiency" placeholder="e.g. Missing surgical consent on 2/10 charts">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small mb-1">Corrective Action *</label>
                            <input type="text" class="form-control form-control-sm" id="capa_corrective" placeholder="Immediate remediation step">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small mb-1">Preventive Action</label>
                            <input type="text" class="form-control form-control-sm" id="capa_preventive" placeholder="Systemic fix / staff training">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-danger btn-sm w-100" id="btn_capa_save">Add CAPA</button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-hover align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>Dept</th>
                                <th>Deficiency</th>
                                <th>Corrective / Preventive Action</th>
                                <th>Owner</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($capas)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">No CAPA items logged yet.</td></tr>
                        <?php else: foreach ($capas as $c): ?>
                            <?php
                                $cst = (string) ($c['status'] ?? 'open');
                                $isCapaOverdue = ($cst !== 'closed' && ! empty($c['due_date']) && (string) $c['due_date'] < date('Y-m-d'));
                            ?>
                            <tr class="<?= $isCapaOverdue ? 'table-danger' : '' ?>">
                                <td><strong><?= esc((string) ($c['department'] ?? '-')) ?></strong></td>
                                <td><?= esc((string) $c['deficiency_summary']) ?></td>
                                <td>
                                    <div><strong>CA:</strong> <?= esc((string) $c['corrective_action']) ?></div>
                                    <?php if (! empty($c['preventive_action'])): ?>
                                        <div class="text-muted"><strong>PA:</strong> <?= esc((string) $c['preventive_action']) ?></div>
                                    <?php endif; ?>
                                    <?php if (! empty($c['closure_notes'])): ?>
                                        <div class="text-success small mt-1"><strong>Closure:</strong> <?= esc((string) $c['closure_notes']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc((string) $c['owner_name']) ?></td>
                                <td class="text-nowrap">
                                    <?= esc((string) $c['due_date']) ?>
                                    <?php if ($isCapaOverdue): ?><span class="badge bg-danger ms-1">OVERDUE</span><?php endif; ?>
                                </td>
                                <td><span class="badge <?= $cst === 'closed' ? 'bg-success' : ($cst === 'in_progress' ? 'bg-warning text-dark' : 'bg-danger') ?>"><?= esc(strtoupper($cst)) ?></span></td>
                                <td>
                                    <?php if ($cst !== 'closed'): ?>
                                        <button type="button" class="btn btn-xs btn-success py-0 px-2 btn-capa-close" data-id="<?= (int) $c['id'] ?>">Close</button>
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size:11px;">Closed by <?= esc((string) ($c['closed_by'] ?? '')) ?></span>
                                    <?php endif; ?>
                                </td>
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

    $('#btn_mra_generate').off('click.nabhMraGen').on('click.nabhMraGen', function () {
        var csrf = getCsrf();
        var payload = {
            audit_month: $('#mra_month').val(),
            sampling_method: $('#mra_method').val(),
            sample_scope: $('#mra_scope').val(),
            sample_size: $('#mra_size').val(),
            reviewer_name: $('#mra_reviewer').val()
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/mr-audit/create-sample') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                load_form('<?= base_url('nabh-ims/mr-audit') ?>', 'Medical Record Audit & CAPA');
            } else {
                $('#mra_msg').addClass('text-danger').text((res && res.error) || 'Failed to generate sample.');
            }
        }, 'json');
    });

    function loadAuditItems(auditId) {
        $('#mra_items_tbody').html('<tr><td colspan="9" class="text-center text-muted py-3">Loading sampled charts...</td></tr>');
        $.getJSON('<?= base_url('nabh-ims/mr-audit/items') ?>/' + auditId).done(function (res) {
            var items = (res && res.items) ? res.items : [];
            $('#active_audit_label').text(res && res.audit ? ('(' + res.audit.audit_code + ')') : '');
            if (!items.length) {
                $('#mra_items_tbody').html('<tr><td colspan="9" class="text-center text-muted py-3">No items in this batch.</td></tr>');
                return;
            }
            var recordBase = '<?= base_url('nabh-ims/patient-record') ?>';
            var html = '';
            items.forEach(function (it) {
                function chk(cls, val) {
                    return '<td class="text-center"><input type="checkbox" class="form-check-input ' + cls + '" ' + (Number(val) === 1 ? 'checked' : '') + '></td>';
                }
                var patLink = Number(it.patient_id || 0) > 0
                    ? '<a href="javascript:load_form(\'' + recordBase + '/' + Number(it.patient_id) + '\',\'Complete Medical Record (UHID)\')" class="text-decoration-none fw-bold">' + esc(it.patient_name || ('IPD#' + it.encounter_id)) + ' <i class="bi bi-box-arrow-up-right small"></i></a>'
                    : '<strong>' + esc(it.patient_name || ('IPD#' + it.encounter_id)) + '</strong>';
                html += '<tr data-item-id="' + Number(it.id) + '" data-audit-id="' + Number(it.audit_id) + '">'
                    + '<td>' + patLink + '<div class="text-muted" style="font-size:11px;">' + esc(it.uhid || '') + ' &bull; ' + esc(it.record_status || '') + '</div></td>'
                    + chk('chk-time', it.chk_timeliness)
                    + chk('chk-legib', it.chk_legibility)
                    + chk('chk-comp', it.chk_completeness)
                    + chk('chk-cons', it.chk_consents)
                    + chk('chk-diag', it.chk_final_diagnosis)
                    + chk('chk-op', it.chk_op_notes)
                    + '<td class="text-center fw-bold item-score">' + Number(it.score_pct || 0).toFixed(0) + '%</td>'
                    + '<td><div class="input-group input-group-sm"><input type="text" class="form-control item-def" value="' + esc(it.deficiencies || '') + '" placeholder="Deficiencies..."><button type="button" class="btn btn-outline-success btn-save-audit-item">Save</button></div></td>'
                    + '</tr>';
            });
            $('#mra_items_tbody').html(html);
        });
    }

    $(document).off('click.nabhMraOpen', '.btn-open-audit-batch').on('click.nabhMraOpen', '.btn-open-audit-batch', function () {
        $('.btn-open-audit-batch').removeClass('active');
        $(this).addClass('active');
        loadAuditItems($(this).data('audit-id'));
    });

    $(document).off('click.nabhMraSaveItem', '.btn-save-audit-item').on('click.nabhMraSaveItem', '.btn-save-audit-item', function () {
        var $btn = $(this);
        var $tr = $btn.closest('tr');
        var auditId = $tr.data('audit-id');
        var csrf = getCsrf();
        var payload = {
            id: $tr.data('item-id'),
            audit_id: auditId,
            chk_timeliness: $tr.find('.chk-time').is(':checked') ? 1 : 0,
            chk_legibility: $tr.find('.chk-legib').is(':checked') ? 1 : 0,
            chk_completeness: $tr.find('.chk-comp').is(':checked') ? 1 : 0,
            chk_consents: $tr.find('.chk-cons').is(':checked') ? 1 : 0,
            chk_final_diagnosis: $tr.find('.chk-diag').is(':checked') ? 1 : 0,
            chk_op_notes: $tr.find('.chk-op').is(':checked') ? 1 : 0,
            deficiencies: $tr.find('.item-def').val()
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $btn.prop('disabled', true);
        $.post('<?= base_url('nabh-ims/mr-audit/item-save') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                $tr.find('.item-score').text(Number(res.score_pct || 0).toFixed(0) + '%');
                $('.btn-open-audit-batch[data-audit-id="' + auditId + '"] .badge').text(Number(res.avg_score_pct || 0).toFixed(1) + '%');
                if (typeof window.notify === 'function') {
                    window.notify('success', 'MR Audit', 'Chart scored (' + Number(res.score_pct || 0).toFixed(0) + '%). Batch avg: ' + Number(res.avg_score_pct || 0).toFixed(1) + '%');
                }
            }
        }, 'json').always(function () {
            $btn.prop('disabled', false);
        });
    });

    $('#btn_capa_save').off('click.nabhCapaSave').on('click.nabhCapaSave', function () {
        var csrf = getCsrf();
        var payload = {
            department: $('#capa_dept').val(),
            owner_name: $('#capa_owner').val(),
            due_date: $('#capa_due').val(),
            deficiency_summary: $('#capa_deficiency').val(),
            corrective_action: $('#capa_corrective').val(),
            preventive_action: $('#capa_preventive').val()
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/mr-audit/capa-save') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                load_form('<?= base_url('nabh-ims/mr-audit') ?>', 'Medical Record Audit & CAPA');
            } else if (typeof window.notify === 'function') {
                window.notify('error', 'CAPA', (res && res.error) || 'Failed to save CAPA');
            }
        }, 'json');
    });

    $(document).off('click.nabhCapaClose', '.btn-capa-close').on('click.nabhCapaClose', '.btn-capa-close', function () {
        var notes = window.prompt('Closure verification notes (NABH IMS.6e):') || 'Verified closed';
        var csrf = getCsrf();
        var payload = { id: $(this).data('id'), status: 'closed', closure_notes: notes };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/mr-audit/capa-update') ?>', payload, function () {
            load_form('<?= base_url('nabh-ims/mr-audit') ?>', 'Medical Record Audit & CAPA');
        }, 'json');
    });
})();
</script>
