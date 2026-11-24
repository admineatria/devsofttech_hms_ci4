<?php
$fromDate = $from_date ?? date('Y-m-01');
$toDate = $to_date ?? date('Y-m-d');
$mis = $mis ?? [];
$statutoryRows = $statutory_rows ?? [];
$overdueStatutory = (int) ($overdue_statutory ?? 0);
$defaultPerson = $default_person ?? '';
?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
        <div>
            <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-graph-up-arrow me-2"></i>Management MIS Dashboard &amp; Statutory Registers (NABH IMS.1a, 1d, 1e)</h5>
            <div class="small text-muted">Hospital census, bed occupancy %, ALOS, deaths, quality scores &amp; statutory reporting tracker (Birth / Death / IDSP / HvPI / PvPI)</div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <input type="date" class="form-control form-control-sm" id="mis_from" value="<?= esc($fromDate) ?>">
            <span class="small text-muted">to</span>
            <input type="date" class="form-control form-control-sm" id="mis_to" value="<?= esc($toDate) ?>">
            <button type="button" class="btn btn-primary btn-sm" id="btn_mis_apply">Apply</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i></button>
        </div>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>

        <!-- Management MIS KPI Cards -->
        <h6 class="fw-bold small text-uppercase text-muted mb-2">1. Management Information System (MIS) Summary (<?= esc($fromDate) ?> &rarr; <?= esc($toDate) ?>)</h6>
        <div class="row g-2 mb-4">
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 bg-light">
                    <div class="small text-muted">OPD Consultations</div>
                    <div class="fs-4 fw-bold text-primary"><?= (int) ($mis['opd_visits'] ?? 0) ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 bg-light">
                    <div class="small text-muted">IPD Admissions / Discharges</div>
                    <div class="fs-4 fw-bold text-success"><?= (int) ($mis['ipd_admissions'] ?? 0) ?> <span class="fs-6 text-muted">/ <?= (int) ($mis['ipd_discharges'] ?? 0) ?></span></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 bg-light">
                    <div class="small text-muted">Bed Occupancy % (Census)</div>
                    <div class="fs-4 fw-bold text-info"><?= number_format((float) ($mis['bed_occupancy_pct'] ?? 0), 1) ?>%</div>
                    <div class="text-muted" style="font-size:11px;"><?= (int) ($mis['current_census'] ?? 0) ?> in-house / <?= (int) ($mis['total_beds'] ?? 0) ?> active beds</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 bg-light">
                    <div class="small text-muted">Avg. Length of Stay (ALOS)</div>
                    <div class="fs-4 fw-bold text-dark"><?= number_format((float) ($mis['alos_days'] ?? 0), 2) ?> <span class="fs-6 fw-normal">days</span></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 bg-light">
                    <div class="small text-muted">Deaths Certified (MCCD)</div>
                    <div class="fs-5 fw-bold text-danger"><?= (int) ($mis['deaths_mccd'] ?? 0) ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 bg-light">
                    <div class="small text-muted">MLC Cases Registered</div>
                    <div class="fs-5 fw-bold text-warning-emphasis"><?= (int) ($mis['mlc_cases'] ?? 0) ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 bg-light">
                    <div class="small text-muted">MR Audit Avg. Score (IMS.6)</div>
                    <div class="fs-5 fw-bold text-success"><?= number_format((float) ($mis['avg_mr_audit_score'] ?? 0), 1) ?>%</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 bg-light">
                    <div class="small text-muted">Open Quality CAPAs</div>
                    <div class="fs-5 fw-bold <?= ((int) ($mis['open_capas'] ?? 0)) > 0 ? 'text-danger' : 'text-secondary' ?>"><?= (int) ($mis['open_capas'] ?? 0) ?></div>
                </div>
            </div>
        </div>

        <!-- Statutory Reporting Register (IMS.1d) -->
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="fw-bold small text-uppercase text-muted mb-0">2. Statutory Reporting Tracker &mdash; Birth / Death / IDSP / HvPI / PvPI (IMS.1d)</h6>
            <?php if ($overdueStatutory > 0): ?>
                <span class="badge bg-danger"><?= $overdueStatutory ?> Overdue Submission(s)</span>
            <?php endif; ?>
        </div>

        <div class="border rounded p-3 bg-light mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Statutory Register</label>
                    <select class="form-select form-select-sm" id="st_type">
                        <option value="Birth Register">Birth Register (Civil Registrar)</option>
                        <option value="Death Register (MCCD)">Death Register / MCCD (RGI)</option>
                        <option value="IDSP (Notifiable Diseases)">IDSP — Notifiable Diseases (Weekly)</option>
                        <option value="HvPI (Haemovigilance)">HvPI — Haemovigilance (Transfusion)</option>
                        <option value="PvPI (Pharmacovigilance)">PvPI — Pharmacovigilance (ADR)</option>
                        <option value="PCPNDT / MTP">PCPNDT / MTP Statutory Return</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Reporting Period *</label>
                    <input type="text" class="form-control form-control-sm" id="st_period" value="<?= date('M Y') ?>" placeholder="e.g. Week 47 / Nov 2026">
                </div>
                <div class="col-md-1">
                    <label class="form-label small mb-1">Cases</label>
                    <input type="number" class="form-control form-control-sm" id="st_count" min="0" value="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Authority / Portal</label>
                    <input type="text" class="form-control form-control-sm" id="st_authority" placeholder="CMO / IDSP / CRS Portal">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Due Date *</label>
                    <input type="date" class="form-control form-control-sm" id="st_due" value="<?= date('Y-m-d', strtotime('+7 days')) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Responsible Person</label>
                    <input type="text" class="form-control form-control-sm" id="st_person" value="<?= esc($defaultPerson) ?>">
                </div>
                <div class="col-md-10">
                    <input type="text" class="form-control form-control-sm" id="st_remarks" placeholder="Optional notes / summary of notifiable cases or nil-report confirmation...">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-primary btn-sm w-100" id="btn_st_save">Add Return</button>
                </div>
            </div>
            <div id="st_msg" class="small mt-2"></div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover align-middle small">
                <thead class="table-light">
                    <tr>
                        <th>Register Type</th>
                        <th>Period</th>
                        <th>Cases</th>
                        <th>Authority</th>
                        <th>Due Date</th>
                        <th>Submitted / Ack Ref</th>
                        <th>Responsible</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($statutoryRows)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-3">No statutory returns logged yet.</td></tr>
                <?php else: foreach ($statutoryRows as $sr): ?>
                    <?php $st = (string) ($sr['status'] ?? 'pending'); $ov = ! empty($sr['is_overdue']); ?>
                    <tr class="<?= $ov ? 'table-danger' : '' ?>">
                        <td><strong><?= esc((string) $sr['register_type']) ?></strong></td>
                        <td><?= esc((string) $sr['reporting_period']) ?></td>
                        <td class="text-center fw-bold"><?= (int) $sr['case_count'] ?></td>
                        <td><?= esc((string) ($sr['authority_name'] ?? '—')) ?></td>
                        <td class="text-nowrap"><?= esc((string) $sr['due_date']) ?><?php if ($ov): ?> <span class="badge bg-danger">OVERDUE</span><?php endif; ?></td>
                        <td>
                            <?= esc((string) ($sr['submitted_date'] ?? '—')) ?>
                            <?php if (! empty($sr['ack_reference'])): ?><div class="text-muted" style="font-size:11px;">Ack: <?= esc((string) $sr['ack_reference']) ?></div><?php endif; ?>
                        </td>
                        <td><?= esc((string) ($sr['responsible_person'] ?? '')) ?></td>
                        <td><span class="badge <?= $st === 'pending' ? 'bg-warning text-dark' : 'bg-success' ?>"><?= esc(strtoupper(str_replace('_', ' ', $st))) ?></span></td>
                        <td class="text-nowrap">
                            <?php if ($st === 'pending'): ?>
                                <button type="button" class="btn btn-xs btn-success py-0 px-2 btn-st-submit" data-id="<?= (int) $sr['id'] ?>" data-status="submitted">Submit</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1 btn-st-submit" data-id="<?= (int) $sr['id'] ?>" data-status="nil_report">Nil</button>
                            <?php else: ?>
                                <span class="text-muted">Filed</span>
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

    $('#btn_mis_apply').off('click.nabhMis').on('click.nabhMis', function () {
        var url = '<?= base_url('nabh-ims/mis-statutory') ?>?from_date=' + encodeURIComponent($('#mis_from').val()) + '&to_date=' + encodeURIComponent($('#mis_to').val());
        load_form(url, 'Management MIS & Statutory Registers');
    });

    $('#btn_st_save').off('click.nabhStSave').on('click.nabhStSave', function () {
        var csrf = getCsrf();
        var payload = {
            register_type: $('#st_type').val(),
            reporting_period: $('#st_period').val(),
            case_count: $('#st_count').val(),
            authority_name: $('#st_authority').val(),
            due_date: $('#st_due').val(),
            responsible_person: $('#st_person').val(),
            remarks: $('#st_remarks').val()
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/mis-statutory/save') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                load_form('<?= base_url('nabh-ims/mis-statutory') ?>', 'Management MIS & Statutory Registers');
            } else {
                $('#st_msg').addClass('text-danger').text((res && res.error) || 'Failed to add return.');
            }
        }, 'json');
    });

    $(document).off('click.nabhStSub', '.btn-st-submit').on('click.nabhStSub', '.btn-st-submit', function () {
        var st = $(this).data('status');
        var ack = window.prompt('Enter Acknowledgement / Portal Reference No. (optional):') || '';
        var csrf = getCsrf();
        var payload = { id: $(this).data('id'), status: st, ack_reference: ack.trim() };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/mis-statutory/submit') ?>', payload, function () {
            load_form('<?= base_url('nabh-ims/mis-statutory') ?>', 'Management MIS & Statutory Registers');
        }, 'json');
    });
})();
</script>
