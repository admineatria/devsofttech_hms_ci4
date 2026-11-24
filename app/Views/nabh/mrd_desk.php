<?php
$roiRows = $roi_rows ?? [];
$tracerRows = $tracer_rows ?? [];
$roiPending = (int) ($roi_pending ?? 0);
$tracerIssued = (int) ($tracer_issued ?? 0);
$tracerOverdue = (int) ($tracer_overdue ?? 0);
?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2">
        <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-folder-symlink me-2"></i>MRD Release of Information (ROI/RTI) &amp; Physical File Tracer (NABH IMS.4a &amp; IMS.4e)</h5>
        <div class="small text-muted">Track patient/physician/agency/RTI record disclosure requests with consent verification and physical MRD file check-out/check-in</div>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item">
                <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tab_mrd_roi" type="button">
                    <i class="bi bi-file-earmark-arrow-up me-1"></i>ROI / RTI Register (IMS.4e) <span class="badge bg-warning text-dark ms-1"><?= $roiPending ?> Pending</span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab_mrd_tracer" type="button">
                    <i class="bi bi-card-checklist me-1"></i>Physical File Tracer Card (IMS.4a)
                    <span class="badge bg-primary ms-1"><?= $tracerIssued ?> Out</span>
                    <?php if ($tracerOverdue > 0): ?><span class="badge bg-danger ms-1"><?= $tracerOverdue ?> Overdue</span><?php endif; ?>
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: ROI / RTI Register -->
            <div class="tab-pane fade show active" id="tab_mrd_roi">
                <div class="border rounded p-3 bg-light mb-3">
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">Log Release of Information (ROI / RTI) Request</h6>
                    <input type="hidden" id="roi_patient_id" value="0">
                    <input type="hidden" id="roi_uhid" value="">
                    <div class="row g-2">
                        <div class="col-md-4 position-relative">
                            <label class="form-label small mb-1">Search &amp; Select Patient *</label>
                            <input type="text" class="form-control form-control-sm" id="roi_patient_search" placeholder="UHID / Name / Mobile..." autocomplete="off">
                            <div id="roi_patient_dd" class="list-group position-absolute w-100 shadow" style="z-index:1060;max-height:200px;overflow-y:auto;display:none;"></div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Requester Type</label>
                            <select class="form-select form-select-sm" id="roi_req_type">
                                <option value="Patient">Patient (Self)</option>
                                <option value="Authorized Relative">Authorized Relative</option>
                                <option value="Treating Physician">Treating Physician</option>
                                <option value="Insurance / TPA">Insurance / TPA</option>
                                <option value="Police / Court">Police / Court Order</option>
                                <option value="RTI Applicant">RTI Applicant</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Requester Name *</label>
                            <input type="text" class="form-control form-control-sm" id="roi_req_name" placeholder="Full name of applicant">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Contact / Authority Ref</label>
                            <input type="text" class="form-control form-control-sm" id="roi_req_contact" placeholder="Phone / Letter / RTI No.">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small mb-1">Purpose &amp; Requested Records *</label>
                            <input type="text" class="form-control form-control-sm" id="roi_purpose" placeholder="e.g. Second opinion / TPA claim — Discharge summary &amp; lab reports">
                        </div>
                        <div class="col-md-4 d-flex align-items-end gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="roi_consent">
                                <label class="form-check-label small" for="roi_consent">Written Consent (NABH-IPD-13)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="roi_id_ver">
                                <label class="form-check-label small" for="roi_id_ver">ID Verified</label>
                            </div>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-primary btn-sm w-100" id="btn_roi_save">Log Request</button>
                        </div>
                    </div>
                    <div id="roi_msg" class="small mt-2"></div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-hover align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>Req No.</th>
                                <th>Patient / UHID</th>
                                <th>Requester</th>
                                <th>Purpose</th>
                                <th>Checks</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($roiRows)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">No ROI / RTI requests logged yet.</td></tr>
                        <?php else: foreach ($roiRows as $r): ?>
                            <?php $st = (string) ($r['status'] ?? 'pending'); ?>
                            <tr>
                                <td>
                                    <code><?= esc((string) $r['request_no']) ?></code>
                                    <?php if ((int) ($r['is_mlc'] ?? 0) === 1): ?><span class="badge bg-danger ms-1">MLC</span><?php endif; ?>
                                </td>
                                <td><strong><?= esc((string) $r['patient_name']) ?></strong><div class="text-muted" style="font-size:11px;"><?= esc((string) ($r['uhid'] ?? '')) ?></div></td>
                                <td><span class="badge bg-light text-dark border"><?= esc((string) $r['requester_type']) ?></span><div><?= esc((string) $r['requester_name']) ?></div></td>
                                <td>
                                    <?= esc((string) $r['purpose']) ?>
                                    <?php if (! empty($r['denial_reason'])): ?>
                                        <div class="text-danger small mt-1"><strong>Denial Rationale:</strong> <?= esc((string) $r['denial_reason']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge <?= (int) ($r['consent_verified'] ?? 0) === 1 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">Consent</span>
                                    <span class="badge <?= (int) ($r['id_verified'] ?? 0) === 1 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">ID</span>
                                </td>
                                <td>
                                    <span class="badge <?= $st === 'released' ? 'bg-success' : ($st === 'denied' ? 'bg-danger' : 'bg-warning text-dark') ?>"><?= esc(strtoupper($st)) ?></span>
                                    <?php if (! empty($r['decision_by'])): ?><div class="text-muted" style="font-size:10px;"><?= esc((string) $r['decision_by']) ?></div><?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <?php if ($st === 'pending'): ?>
                                        <button type="button" class="btn btn-xs btn-success py-0 px-2 btn-roi-decide" data-id="<?= (int) $r['id'] ?>" data-decision="released">Release</button>
                                        <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 btn-roi-decide" data-id="<?= (int) $r['id'] ?>" data-decision="denied">Deny</button>
                                    <?php else: ?>
                                        <span class="text-muted"><?= esc((string) ($r['released_at'] ?? 'Closed')) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: Physical File Tracer Card (IMS.4a) -->
            <div class="tab-pane fade" id="tab_mrd_tracer">
                <div class="border rounded p-3 bg-light mb-3">
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">Check-Out Physical File (MRD Tracer Card)</h6>
                    <input type="hidden" id="tr_patient_id" value="0">
                    <input type="hidden" id="tr_uhid" value="">
                    <div class="row g-2">
                        <div class="col-md-3 position-relative">
                            <label class="form-label small mb-1">Search &amp; Select Patient *</label>
                            <input type="text" class="form-control form-control-sm" id="tr_patient_search" placeholder="UHID / Name / Mobile..." autocomplete="off">
                            <div id="tr_patient_dd" class="list-group position-absolute w-100 shadow" style="z-index:1060;max-height:200px;overflow-y:auto;display:none;"></div>
                        </div>
                        <div class="col-md-1">
                            <label class="form-label small mb-1">Type</label>
                            <select class="form-select form-select-sm" id="tr_file_type">
                                <option value="IPD">IPD</option>
                                <option value="OPD">OPD</option>
                                <option value="MLC">MLC</option>
                                <option value="DIAG">DIAG</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">File / IPD Ref No.</label>
                            <input type="text" class="form-control form-control-sm" id="tr_ref" placeholder="Optional IPD No.">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Issued To (Borrower) *</label>
                            <input type="text" class="form-control form-control-sm" id="tr_issued_to" placeholder="Dr. / Staff Name">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Department</label>
                            <input type="text" class="form-control form-control-sm" id="tr_dept" placeholder="Billing / OPD / Audit">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Expected Return</label>
                            <input type="date" class="form-control form-control-sm" id="tr_due" value="<?= date('Y-m-d', strtotime('+3 days')) ?>">
                        </div>
                        <div class="col-md-10">
                            <input type="text" class="form-control form-control-sm" id="tr_purpose" placeholder="Purpose of check-out (e.g. Follow-up consult, TPA query, Medical audit, Court summon) *">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-primary btn-sm w-100" id="btn_tr_issue">Check Out File</button>
                        </div>
                    </div>
                    <div id="tr_msg" class="small mt-2"></div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-hover align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>UHID / Patient</th>
                                <th>File Type / Ref</th>
                                <th>Issued To / Dept</th>
                                <th>Purpose</th>
                                <th>Issued At</th>
                                <th>Expected Return</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($tracerRows)): ?>
                            <tr><td colspan="8" class="text-center text-muted py-3">No physical file movements logged yet.</td></tr>
                        <?php else: foreach ($tracerRows as $tr): ?>
                            <?php $st = (string) ($tr['status'] ?? 'issued'); $ov = ! empty($tr['is_overdue']); ?>
                            <tr class="<?= $ov ? 'table-danger' : '' ?>">
                                <td><strong><?= esc((string) $tr['patient_name']) ?></strong><div class="text-muted" style="font-size:11px;"><?= esc((string) $tr['uhid']) ?></div></td>
                                <td><span class="badge bg-light text-dark border"><?= esc((string) $tr['file_type']) ?></span> <?= esc((string) ($tr['file_ref_no'] ?? '')) ?></td>
                                <td><strong><?= esc((string) $tr['issued_to']) ?></strong><div class="text-muted" style="font-size:11px;"><?= esc((string) ($tr['department'] ?? '')) ?></div></td>
                                <td><?= esc((string) $tr['purpose']) ?></td>
                                <td class="text-nowrap"><?= esc((string) $tr['issued_at']) ?></td>
                                <td class="text-nowrap"><?= esc((string) ($tr['expected_return_date'] ?? '-')) ?><?php if ($ov): ?> <span class="badge bg-danger">OVERDUE</span><?php endif; ?></td>
                                <td><span class="badge <?= $st === 'returned' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= esc(strtoupper($st)) ?></span></td>
                                <td class="text-nowrap">
                                    <?php if ($st === 'issued'): ?>
                                        <button type="button" class="btn btn-xs btn-success py-0 px-2 btn-tr-return" data-id="<?= (int) $tr['id'] ?>">Mark Returned</button>
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size:11px;"><?= esc((string) ($tr['returned_at'] ?? '')) ?></span>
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

    function bindLookup(inputSel, ddSel, pidSel, uhidSel, ns) {
        var t = null;
        $(inputSel).off('input.' + ns).on('input.' + ns, function () {
            clearTimeout(t);
            var q = ($(this).val() || '').trim();
            var $dd = $(ddSel);
            if (q.length < 2) { $dd.hide().empty(); return; }
            t = setTimeout(function () {
                $.getJSON('<?= base_url('nabh-ims/patient-record/search') ?>', { q: q }).done(function (res) {
                    var items = (res && (res.items || res.rows)) ? (res.items || res.rows) : [];
                    if (!items.length) { $dd.html('<div class="list-group-item small text-muted">No patients found</div>').show(); return; }
                    $dd.html(items.map(function (p) {
                        return '<button type="button" class="list-group-item list-group-item-action py-1 small pick-' + ns + '" data-id="' + p.id + '" data-uhid="' + esc(p.p_code || '') + '" data-name="' + esc(p.p_fname || '') + '">'
                            + '<strong>' + esc(p.p_fname || '') + '</strong> <span class="badge bg-primary-subtle text-primary ms-1">' + esc(p.p_code || '') + '</span></button>';
                    }).join('')).show();
                });
            }, 250);
        });
        $(document).off('click.' + ns, '.pick-' + ns).on('click.' + ns, '.pick-' + ns, function () {
            $(pidSel).val($(this).data('id'));
            $(uhidSel).val($(this).data('uhid'));
            $(inputSel).val($(this).data('name'));
            $(ddSel).hide().empty();
        });
    }

    bindLookup('#roi_patient_search', '#roi_patient_dd', '#roi_patient_id', '#roi_uhid', 'nabhRoi');
    bindLookup('#tr_patient_search', '#tr_patient_dd', '#tr_patient_id', '#tr_uhid', 'nabhTr');

    $('#btn_roi_save').off('click.nabhRoiSave').on('click.nabhRoiSave', function () {
        var csrf = getCsrf();
        var payload = {
            patient_id: $('#roi_patient_id').val(),
            uhid: $('#roi_uhid').val(),
            patient_name: $('#roi_patient_search').val(),
            requester_type: $('#roi_req_type').val(),
            requester_name: $('#roi_req_name').val(),
            requester_contact: $('#roi_req_contact').val(),
            purpose: $('#roi_purpose').val(),
            consent_verified: $('#roi_consent').is(':checked') ? 1 : 0,
            id_verified: $('#roi_id_ver').is(':checked') ? 1 : 0
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/mrd-desk/roi-save') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                load_form('<?= base_url('nabh-ims/mrd-desk') ?>', 'ROI / RTI & File Tracer (IMS.4a/4e)');
            } else {
                $('#roi_msg').addClass('text-danger').text((res && res.error) || 'Failed to log request.');
            }
        }, 'json');
    });

    $(document).off('click.nabhRoiDecide', '.btn-roi-decide').on('click.nabhRoiDecide', '.btn-roi-decide', function () {
        var decision = $(this).data('decision');
        var denialReason = '';
        if (decision === 'denied') {
            denialReason = window.prompt('Enter licensed-clinician / legal rationale for denying access (NABH IMS.4e):') || '';
            if (!denialReason.trim()) return;
        }
        var csrf = getCsrf();
        var payload = { id: $(this).data('id'), decision: decision, denial_reason: denialReason.trim() };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/mrd-desk/roi-decide') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                load_form('<?= base_url('nabh-ims/mrd-desk') ?>', 'ROI / RTI & File Tracer (IMS.4a/4e)');
            } else if (typeof window.notify === 'function') {
                window.notify('error', 'ROI / RTI Gate', (res && res.error) || 'Action blocked.');
            }
        }, 'json');
    });

    $('#btn_tr_issue').off('click.nabhTrIssue').on('click.nabhTrIssue', function () {
        var csrf = getCsrf();
        var payload = {
            patient_id: $('#tr_patient_id').val(),
            uhid: $('#tr_uhid').val(),
            patient_name: $('#tr_patient_search').val(),
            file_type: $('#tr_file_type').val(),
            file_ref_no: $('#tr_ref').val(),
            issued_to: $('#tr_issued_to').val(),
            department: $('#tr_dept').val(),
            expected_return_date: $('#tr_due').val(),
            purpose: $('#tr_purpose').val()
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/mrd-desk/tracer-issue') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                load_form('<?= base_url('nabh-ims/mrd-desk') ?>', 'ROI / RTI & File Tracer (IMS.4a/4e)');
            } else {
                $('#tr_msg').addClass('text-danger').text((res && res.error) || 'Failed to check out file.');
            }
        }, 'json');
    });

    $(document).off('click.nabhTrReturn', '.btn-tr-return').on('click.nabhTrReturn', '.btn-tr-return', function () {
        var csrf = getCsrf();
        var payload = { id: $(this).data('id') };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/mrd-desk/tracer-return') ?>', payload, function () {
            load_form('<?= base_url('nabh-ims/mrd-desk') ?>', 'ROI / RTI & File Tracer (IMS.4a/4e)');
        }, 'json');
    });
})();
</script>
