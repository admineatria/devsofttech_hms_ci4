<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
        <div>
            <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-file-earmark-ruled me-2"></i>Document Control Register (NABH IMS.5a)</h5>
            <div class="small text-muted">Version-controlled register for Hospital Policies, SOPs, Forms &amp; Formats &mdash; Review schedules &amp; obsolete archival</div>
        </div>
        <div class="d-flex gap-2 small">
            <span class="badge bg-primary">Total: <?= (int) ($stats['total'] ?? 0) ?></span>
            <span class="badge bg-success">Active: <?= (int) ($stats['active'] ?? 0) ?></span>
            <span class="badge bg-danger">Overdue Review: <?= (int) ($stats['overdue'] ?? 0) ?></span>
            <span class="badge bg-secondary">Obsolete/Archived: <?= (int) ($stats['obsolete'] ?? 0) ?></span>
        </div>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <div class="border rounded p-3 bg-light mb-3">
            <h6 class="fw-bold small text-uppercase text-muted mb-2">Add / Update Controlled Document</h6>
            <input type="hidden" id="dc_id" value="0">
            <div class="row g-2">
                <div class="col-md-2">
                    <label class="form-label small mb-1">Doc Code *</label>
                    <input type="text" class="form-control form-control-sm" id="dc_code" placeholder="SOP-MRD-01">
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-1">Document Title *</label>
                    <input type="text" class="form-control form-control-sm" id="dc_title" placeholder="Medical Record Retention Policy">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Type</label>
                    <select class="form-select form-select-sm" id="dc_type">
                        <option value="Policy">Policy</option>
                        <option value="SOP" selected>SOP</option>
                        <option value="Form">Form</option>
                        <option value="Format">Format</option>
                        <option value="Manual">Manual</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Department</label>
                    <input type="text" class="form-control form-control-sm" id="dc_dept" placeholder="MRD / Nursing / IT">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Version</label>
                    <input type="text" class="form-control form-control-sm" id="dc_version" value="1.0">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Owner</label>
                    <input type="text" class="form-control form-control-sm" id="dc_owner" placeholder="Owner name">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Approver</label>
                    <input type="text" class="form-control form-control-sm" id="dc_approver" placeholder="Medical Supt.">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Effective Date</label>
                    <input type="date" class="form-control form-control-sm" id="dc_effective" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Last Reviewed</label>
                    <input type="date" class="form-control form-control-sm" id="dc_last_review" value="">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Next Review Due</label>
                    <input type="date" class="form-control form-control-sm" id="dc_next_review" value="<?= date('Y-m-d', strtotime('+1 year')) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Status</label>
                    <select class="form-select form-select-sm" id="dc_status">
                        <option value="active">Active</option>
                        <option value="under_review">Under Review</option>
                        <option value="obsolete">Obsolete</option>
                        <option value="archived">Archived</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-1">Remarks / Revision Summary</label>
                    <input type="text" class="form-control form-control-sm" id="dc_remarks" placeholder="Optional revision notes">
                </div>
                <div class="col-md-2 d-flex align-items-end gap-1">
                    <button type="button" class="btn btn-primary btn-sm w-100" id="btn_dc_save">Save</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_dc_reset">Clear</button>
                </div>
            </div>
            <div id="dc_msg" class="small mt-2"></div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="input-group input-group-sm" style="max-width: 300px;">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" id="dc_filter_text" placeholder="Filter by code, title, dept...">
            </div>
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-outline-secondary active dc-status-filter" data-filter="all">All</button>
                <button type="button" class="btn btn-outline-success dc-status-filter" data-filter="active">Active</button>
                <button type="button" class="btn btn-outline-danger dc-status-filter" data-filter="overdue">Overdue</button>
                <button type="button" class="btn btn-outline-dark dc-status-filter" data-filter="obsolete">Obsolete</button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover align-middle small">
                <thead class="table-light">
                    <tr>
                        <th>Doc Code</th>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Dept</th>
                        <th>Ver</th>
                        <th>Owner / Approver</th>
                        <th>Effective</th>
                        <th>Next Review</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($docs)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-3">No controlled documents registered yet. Add your hospital SOPs, Policies, and Forms above.</td></tr>
                <?php else: foreach ($docs as $d): ?>
                    <?php $st = strtolower((string) ($d['status'] ?? 'active')); ?>
                    <tr class="dc-doc-row <?= ! empty($d['is_overdue']) ? 'table-danger' : '' ?>"
                        data-status="<?= esc($st) ?>"
                        data-overdue="<?= ! empty($d['is_overdue']) ? '1' : '0' ?>"
                        data-search="<?= esc(strtolower(($d['doc_code'] ?? '') . ' ' . ($d['title'] ?? '') . ' ' . ($d['department'] ?? '') . ' ' . ($d['owner_name'] ?? ''))) ?>">
                        <td><code><?= esc((string) $d['doc_code']) ?></code></td>
                        <td>
                            <strong><?= esc((string) $d['title']) ?></strong>
                            <?php if (! empty($d['remarks'])): ?>
                                <div class="text-muted" style="font-size:11px;"><?= esc((string) $d['remarks']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= esc((string) $d['doc_type']) ?></td>
                        <td><?= esc((string) ($d['department'] ?? '-')) ?></td>
                        <td><span class="badge bg-light text-dark border">v<?= esc((string) $d['version']) ?></span></td>
                        <td><?= esc((string) ($d['owner_name'] ?? '-')) ?> / <span class="text-muted"><?= esc((string) ($d['approver_name'] ?? '-')) ?></span></td>
                        <td><?= esc((string) ($d['effective_date'] ?? '-')) ?></td>
                        <td>
                            <?= esc((string) ($d['next_review_date'] ?? '-')) ?>
                            <?php if (! empty($d['is_overdue'])): ?><span class="badge bg-danger ms-1">OVERDUE</span><?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $st === 'active' ? 'bg-success' : ($st === 'under_review' ? 'bg-warning text-dark' : 'bg-secondary') ?>"><?= esc(strtoupper($st)) ?></span>
                        </td>
                        <td class="text-nowrap">
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-1 btn-dc-edit"
                                data-row='<?= esc(json_encode($d), 'attr') ?>'>Edit</button>
                            <?php if ($st === 'active'): ?>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1 btn-dc-status" data-id="<?= (int) $d['id'] ?>" data-status="obsolete">Mark Obsolete</button>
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

    var activeFilter = 'all';
    function applyDcFilter() {
        var q = ($('#dc_filter_text').val() || '').toLowerCase().trim();
        $('.dc-doc-row').each(function () {
            var $r = $(this);
            var st = $r.data('status') || '';
            var ov = String($r.data('overdue')) === '1';
            var hay = String($r.data('search') || '');
            var matchStatus = (activeFilter === 'all')
                || (activeFilter === 'active' && st === 'active')
                || (activeFilter === 'overdue' && ov)
                || (activeFilter === 'obsolete' && (st === 'obsolete' || st === 'archived'));
            var matchText = !q || hay.indexOf(q) !== -1;
            $r.toggle(matchStatus && matchText);
        });
    }

    $('#dc_filter_text').off('input.nabhDc').on('input.nabhDc', applyDcFilter);
    $('.dc-status-filter').off('click.nabhDc').on('click.nabhDc', function () {
        $('.dc-status-filter').removeClass('active');
        $(this).addClass('active');
        activeFilter = $(this).data('filter') || 'all';
        applyDcFilter();
    });

    $('#btn_dc_reset').off('click.nabhDc').on('click.nabhDc', function () {
        $('#dc_id').val('0');
        $('#dc_code,#dc_title,#dc_dept,#dc_owner,#dc_approver,#dc_last_review,#dc_remarks').val('');
        $('#dc_version').val('1.0');
        $('#dc_type').val('SOP');
        $('#dc_status').val('active');
        $('#dc_msg').removeClass('text-danger text-success').text('');
    });

    $(document).off('click.nabhDcEdit', '.btn-dc-edit').on('click.nabhDcEdit', '.btn-dc-edit', function () {
        var d = JSON.parse($(this).attr('data-row') || '{}');
        $('#dc_id').val(d.id || 0);
        $('#dc_code').val(d.doc_code || '');
        $('#dc_title').val(d.title || '');
        $('#dc_type').val(d.doc_type || 'SOP');
        $('#dc_dept').val(d.department || '');
        $('#dc_version').val(d.version || '1.0');
        $('#dc_owner').val(d.owner_name || '');
        $('#dc_approver').val(d.approver_name || '');
        $('#dc_effective').val(d.effective_date || '');
        $('#dc_last_review').val(d.last_review_date || '');
        $('#dc_next_review').val(d.next_review_date || '');
        $('#dc_status').val(d.status || 'active');
        $('#dc_remarks').val(d.remarks || '');
    });

    $('#btn_dc_save').off('click.nabhDc').on('click.nabhDc', function () {
        var csrf = getCsrf();
        var payload = {
            id: $('#dc_id').val(),
            doc_code: $('#dc_code').val(),
            title: $('#dc_title').val(),
            doc_type: $('#dc_type').val(),
            department: $('#dc_dept').val(),
            version: $('#dc_version').val(),
            owner_name: $('#dc_owner').val(),
            approver_name: $('#dc_approver').val(),
            effective_date: $('#dc_effective').val(),
            last_review_date: $('#dc_last_review').val(),
            next_review_date: $('#dc_next_review').val(),
            status: $('#dc_status').val(),
            remarks: $('#dc_remarks').val()
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/document-control/save') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                load_form('<?= base_url('nabh-ims/document-control') ?>', 'Document Control Register');
            } else {
                $('#dc_msg').addClass('text-danger').text((res && res.error) || 'Unable to save.');
            }
        }, 'json');
    });

    $(document).off('click.nabhDcStatus', '.btn-dc-status').on('click.nabhDcStatus', '.btn-dc-status', function () {
        var csrf = getCsrf();
        var payload = { id: $(this).data('id'), status: $(this).data('status') };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/document-control/status') ?>', payload, function () {
            load_form('<?= base_url('nabh-ims/document-control') ?>', 'Document Control Register');
        }, 'json');
    });
})();
</script>
