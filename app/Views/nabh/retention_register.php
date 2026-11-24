<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2">
        <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-archive me-2"></i>Record Retention &amp; Destruction Register (NABH IMS.5b &ndash; IMS.5d)</h5>
        <div class="small text-muted">Category-wise retention periods (OP / IP / Pediatric / MLC), authority approval workflow &amp; immutable destruction log</div>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <?php $due = $due_summary ?? []; ?>
        <?php if (! empty($due)): ?>
            <div class="alert alert-info py-2 px-3 small d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <i class="bi bi-calendar-check me-1"></i>
                    <strong>Due-for-Destruction Queue (IMS.5c):</strong>
                    OPD records older than <strong><?= (int) ($due['opd_years'] ?? 3) ?> yrs</strong> (before <?= esc((string) ($due['opd_cutoff'] ?? '')) ?>):
                    <span class="badge bg-primary"><?= (int) ($due['opd_due'] ?? 0) ?></span>
                    &nbsp;|&nbsp;
                    Adult IPD discharged older than <strong><?= (int) ($due['ipd_years'] ?? 3) ?> yrs</strong> (before <?= esc((string) ($due['ipd_cutoff'] ?? '')) ?>):
                    <span class="badge bg-success"><?= (int) ($due['ipd_due'] ?? 0) ?></span>
                </div>
                <span class="text-muted"><i class="bi bi-shield-lock me-1"></i>MLC &amp; Permanent categories auto-excluded</span>
            </div>
        <?php endif; ?>
        <h6 class="fw-bold small text-uppercase text-muted mb-2">1. Hospital Retention Policy Schedule (IMS.5b)</h6>
        <div class="table-responsive mb-4">
            <table class="table table-sm table-bordered align-middle small">
                <thead class="table-light">
                    <tr>
                        <th>Record Category</th>
                        <th style="width:110px">Retention (Yrs)</th>
                        <th style="width:110px">Permanent?</th>
                        <th>Legal / Regulatory Basis</th>
                        <th>Destruction Method</th>
                        <th style="width:80px">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (($policies ?? []) as $p): ?>
                    <tr data-pid="<?= (int) $p['id'] ?>">
                        <td><strong><?= esc((string) $p['record_category']) ?></strong></td>
                        <td><input type="number" class="form-control form-control-sm rp-years" min="0" max="99" value="<?= (int) $p['retention_years'] ?>" <?= (int) $p['is_permanent'] === 1 ? 'disabled' : '' ?>></td>
                        <td class="text-center"><input type="checkbox" class="form-check-input rp-perm" <?= (int) $p['is_permanent'] === 1 ? 'checked' : '' ?>></td>
                        <td><input type="text" class="form-control form-control-sm rp-basis" value="<?= esc((string) ($p['legal_basis'] ?? '')) ?>"></td>
                        <td><input type="text" class="form-control form-control-sm rp-method" value="<?= esc((string) ($p['destruction_method'] ?? '')) ?>"></td>
                        <td><button type="button" class="btn btn-xs btn-outline-primary btn-rp-save w-100">Save</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h6 class="fw-bold small text-uppercase text-muted mb-2">2. Propose Record Destruction Batch (IMS.5d &mdash; MLC Auto-Excluded)</h6>
        <div class="border rounded p-3 bg-light mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Record Category</label>
                    <select class="form-select form-select-sm" id="dest_category">
                        <option value="OPD Records">OPD Records</option>
                        <option value="IPD Records (Adult)">IPD Records (Adult)</option>
                        <option value="Statutory Registers & Forms">Statutory Registers &amp; Forms</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Period From</label>
                    <input type="date" class="form-control form-control-sm" id="dest_from">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Period To</label>
                    <input type="date" class="form-control form-control-sm" id="dest_to">
                </div>
                <div class="col-md-1">
                    <label class="form-label small mb-1">Files</label>
                    <input type="number" class="form-control form-control-sm" id="dest_count" min="1" value="10">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Method</label>
                    <input type="text" class="form-control form-control-sm" id="dest_method" value="Cross-cut Shredding">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-warning btn-sm w-100 fw-semibold" id="btn_dest_propose">Propose Batch</button>
                </div>
            </div>
            <div class="small text-muted mt-1"><i class="bi bi-shield-lock me-1"></i>MLC and legal-hold files are automatically blocked from destruction proposals.</div>
            <div id="dest_msg" class="small mt-1"></div>
        </div>

        <h6 class="fw-bold small text-uppercase text-muted mb-2">3. Destruction Approval &amp; Execution Log</h6>
        <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover align-middle small">
                <thead class="table-light">
                    <tr>
                        <th>Batch Code</th>
                        <th>Category</th>
                        <th>Period</th>
                        <th>Count</th>
                        <th>Method</th>
                        <th>Proposed By</th>
                        <th>Approved By</th>
                        <th>Destroyed / Witness</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($requests)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-3">No destruction batches logged yet.</td></tr>
                <?php else: foreach ($requests as $r): ?>
                    <tr>
                        <td><code><?= esc((string) $r['batch_code']) ?></code></td>
                        <td><strong><?= esc((string) $r['record_category']) ?></strong></td>
                        <td><?= esc((string) ($r['period_from'] ?? '-')) ?> &rarr; <?= esc((string) ($r['period_to'] ?? '-')) ?></td>
                        <td><?= (int) $r['record_count'] ?></td>
                        <td><?= esc((string) ($r['destruction_method'] ?? '')) ?></td>
                        <td><?= esc((string) ($r['proposed_by'] ?? '')) ?><div class="text-muted" style="font-size:11px;"><?= esc((string) ($r['proposed_at'] ?? '')) ?></div></td>
                        <td><?= esc((string) ($r['approved_by'] ?? '-')) ?><div class="text-muted" style="font-size:11px;"><?= esc((string) ($r['approved_at'] ?? '')) ?></div></td>
                        <td><?= esc((string) ($r['destroyed_by'] ?? '-')) ?><?= ! empty($r['witness_name']) ? (' / Wit: ' . esc((string) $r['witness_name'])) : '' ?></td>
                        <td>
                            <?php $st = (string) ($r['status'] ?? 'proposed'); ?>
                            <span class="badge <?= $st === 'destroyed' ? 'bg-dark' : ($st === 'approved' ? 'bg-success' : 'bg-warning text-dark') ?>"><?= esc(strtoupper($st)) ?></span>
                        </td>
                        <td class="text-nowrap">
                            <?php if ($st === 'proposed'): ?>
                                <button type="button" class="btn btn-xs btn-success py-0 px-2 btn-dest-approve" data-id="<?= (int) $r['id'] ?>">Approve</button>
                            <?php elseif ($st === 'approved'): ?>
                                <button type="button" class="btn btn-xs btn-danger py-0 px-2 btn-dest-complete" data-id="<?= (int) $r['id'] ?>">Log Destruction</button>
                            <?php else: ?>
                                <span class="text-muted">Completed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    function getCsrf() {
        var inp = document.querySelector('input[name="<?= csrf_token() ?>"]');
        return inp ? { name: inp.name, val: inp.value, el: inp } : null;
    }

    $(document).off('change.nabhRetPerm', '.rp-perm').on('change.nabhRetPerm', '.rp-perm', function () {
        $(this).closest('tr').find('.rp-years').prop('disabled', this.checked);
    });

    $(document).off('click.nabhRetSave', '.btn-rp-save').on('click.nabhRetSave', '.btn-rp-save', function () {
        var $btn = $(this);
        var $tr = $btn.closest('tr');
        var csrf = getCsrf();
        var payload = {
            id: $tr.data('pid'),
            retention_years: $tr.find('.rp-years').val(),
            is_permanent: $tr.find('.rp-perm').is(':checked') ? 1 : 0,
            legal_basis: $tr.find('.rp-basis').val(),
            destruction_method: $tr.find('.rp-method').val()
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $btn.prop('disabled', true);
        $.post('<?= base_url('nabh-ims/retention/policy-save') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (typeof window.notify === 'function') {
                window.notify((res && res.ok == 1) ? 'success' : 'error', 'Retention Policy', (res && (res.message || res.error)) || 'Saved');
            }
        }, 'json').always(function () {
            $btn.prop('disabled', false);
        });
    });

    $('#btn_dest_propose').off('click.nabhRetPropose').on('click.nabhRetPropose', function () {
        var csrf = getCsrf();
        var payload = {
            record_category: $('#dest_category').val(),
            period_from: $('#dest_from').val(),
            period_to: $('#dest_to').val(),
            record_count: $('#dest_count').val(),
            destruction_method: $('#dest_method').val()
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/retention/propose') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                load_form('<?= base_url('nabh-ims/retention') ?>', 'Retention & Destruction');
            } else {
                $('#dest_msg').addClass('text-danger').text((res && res.error) || 'Failed');
            }
        }, 'json');
    });

    $(document).off('click.nabhRetApprove', '.btn-dest-approve').on('click.nabhRetApprove', '.btn-dest-approve', function () {
        var csrf = getCsrf();
        var payload = { id: $(this).data('id') };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/retention/approve') ?>', payload, function () {
            load_form('<?= base_url('nabh-ims/retention') ?>', 'Retention & Destruction');
        }, 'json');
    });

    $(document).off('click.nabhRetComplete', '.btn-dest-complete').on('click.nabhRetComplete', '.btn-dest-complete', function () {
        var witness = window.prompt('Enter Witness Name (required for NABH IMS.5d destruction log):');
        if (!witness || !witness.trim()) return;
        var csrf = getCsrf();
        var payload = { id: $(this).data('id'), witness_name: witness.trim() };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/retention/complete') ?>', payload, function () {
            load_form('<?= base_url('nabh-ims/retention') ?>', 'Retention & Destruction');
        }, 'json');
    });
})();
</script>
