<div class="row g-3">
    <!-- 1. NABH 5-Minute Batch Recall & Patient Traceback -->
    <div class="col-lg-7">
        <div class="hsm-card">
            <div class="hsm-card-header">
                <h6><i class="bi bi-shield-exclamation text-danger me-1"></i> NABH 5-Minute Batch Recall &amp; Patient Traceback</h6>
            </div>
            <div class="hsm-card-body">
                <div class="input-group input-group-sm mb-3">
                    <input type="text" class="form-control" id="nabhTraceBatchInput" placeholder="Enter Batch No to trace stock, departments & patients...">
                    <button class="btn btn-primary" type="button" onclick="hsmTraceBatch()"><i class="bi bi-search"></i> Trace Batch</button>
                </div>
                <div id="nabhTraceResult" class="mb-3"></div>

                <hr>
                <h6 class="small fw-bold text-danger mb-2">Execute Formal Batch Recall &amp; Quarantine Remaining Stock</h6>
                <form id="hsmRecallForm" class="row g-2">
                    <div class="col-md-4"><input class="form-control form-control-sm" name="batch_no" id="recall_batch_no" placeholder="Exact Batch No *" required></div>
                    <div class="col-md-3">
                        <select class="form-select form-select-sm" name="authority">
                            <option value="Manufacturer">Manufacturer Recall</option>
                            <option value="CDSCO / Statutory">CDSCO / Statutory Alert</option>
                            <option value="Internal Hospital QC">Internal Hospital QC</option>
                        </select>
                    </div>
                    <div class="col-md-5"><input class="form-control form-control-sm" name="reason" placeholder="Recall reason / circular ref *" required></div>
                    <div class="col-12 text-end"><button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-lock"></i> Quarantine Stock &amp; Log Recall</button></div>
                </form>

                <?php if (! empty($recalls)): ?>
                <hr>
                <h6 class="small fw-bold mb-2">Recall Register</h6>
                <table class="table table-sm table-bordered mb-0" style="font-size:.82rem;">
                    <thead class="table-light"><tr><th>Code</th><th>Item / Batch</th><th>Authority</th><th>Quarantined</th><th>Affected (Dept/Pt)</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recalls as $rc): ?>
                        <tr>
                            <td class="fw-bold"><?= esc($rc['recall_code']) ?></td>
                            <td><?= esc($rc['item_name'] ?? '-') ?> <br><span class="text-muted">Batch: <?= esc($rc['batch_no']) ?></span></td>
                            <td><?= esc($rc['authority']) ?></td>
                            <td><?= number_format((float) $rc['quarantined_qty'], 2) ?></td>
                            <td><?= (int) $rc['affected_departments_count'] ?> Dept / <?= (int) $rc['affected_patients_count'] ?> Pt</td>
                            <td><span class="badge bg-danger"><?= esc(strtoupper($rc['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 2. NABH Cold-Chain & Store Temperature Log -->
    <div class="col-lg-5">
        <div class="hsm-card">
            <div class="hsm-card-header">
                <h6><i class="bi bi-thermometer-half text-info me-1"></i> Cold-Chain &amp; Store Temperature Log (MOM/FMS)</h6>
            </div>
            <div class="hsm-card-body">
                <form id="hsmTempForm" class="row g-2 mb-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold mb-1">Location *</label>
                        <select class="form-select form-select-sm" name="location_id" required>
                            <?php foreach (($tempLocations ?? []) as $tl): ?>
                                <option value="<?= (int) $tl['id'] ?>"><?= esc($tl['name']) ?> (<?= esc($tl['temp_min_c']) ?>–<?= esc($tl['temp_max_c']) ?>°C)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold mb-1">Shift</label>
                        <select class="form-select form-select-sm" name="shift">
                            <option value="AM">Morning (AM)</option>
                            <option value="PM">Evening (PM)</option>
                            <option value="Night">Night</option>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold mb-1">Date</label><input type="date" class="form-control form-control-sm" name="log_date" value="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold mb-1">Temp (°C) *</label><input type="number" step="0.1" class="form-control form-control-sm" name="temp_c" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold mb-1">Humidity %</label><input type="number" step="0.1" class="form-control form-control-sm" name="humidity_pct"></div>
                    <div class="col-12"><input class="form-control form-control-sm" name="corrective_action" placeholder="Corrective action (mandatory if out of range)"></div>
                    <div class="col-12"><button type="submit" class="btn btn-sm btn-info text-white w-100">Record Temperature Reading</button></div>
                </form>

                <div class="table-responsive" style="max-height:260px; overflow-y:auto;">
                    <table class="table table-sm table-hover mb-0" style="font-size:.8rem;">
                        <thead class="table-light"><tr><th>Date/Shift</th><th>Location</th><th>Temp</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if (empty($tempLogs)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">No temperature logs yet.</td></tr>
                        <?php else: foreach ($tempLogs as $t): ?>
                            <tr>
                                <td><?= esc($t['log_date']) ?> <span class="badge bg-light text-dark"><?= esc($t['shift']) ?></span></td>
                                <td><?= esc($t['location_name']) ?></td>
                                <td class="fw-bold"><?= number_format((float) $t['temp_c'], 1) ?>°C</td>
                                <td>
                                    <?php if ((int) $t['is_out_of_range'] === 1): ?>
                                        <span class="badge bg-danger">OUT OF RANGE</span>
                                        <div class="small text-danger"><?= esc($t['corrective_action']) ?></div>
                                    <?php else: ?>
                                        <span class="badge bg-success">OK</span>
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

<!-- 3. NABH High-Alert Double-Check Issue Register -->
<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-exclamation-octagon text-danger me-1"></i> High-Alert Medication / Item Double-Check Issue Register</h6>
    </div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light">
                    <tr><th>Voucher</th><th>Item</th><th>Batch</th><th class="text-end">Qty</th><th>Department / Patient</th><th>Verified By (Double-Check)</th><th>Date</th></tr>
                </thead>
                <tbody>
                <?php if (empty($highAlertIssues)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-3">No High-Alert issues recorded yet.</td></tr>
                <?php else: foreach ($highAlertIssues as $ha): ?>
                    <tr>
                        <td class="fw-bold"><?= esc($ha['issue_code']) ?></td>
                        <td><span class="hsm-badge-ha me-1">HA</span><?= esc($ha['item_name']) ?></td>
                        <td class="small"><?= esc($ha['batch_no'] ?? '-') ?></td>
                        <td class="text-end fw-semibold"><?= number_format((float) $ha['qty'], 2) ?></td>
                        <td class="small"><?= ! empty($ha['patient_name']) ? esc($ha['patient_name']) . ' (' . esc($ha['patient_uhid']) . ')' : esc($ha['department_name']) ?></td>
                        <td class="fw-semibold text-success"><?= esc($ha['verified_by_name'] ?: 'N/A') ?></td>
                        <td class="small text-muted"><?= ! empty($ha['created_at']) ? date('d-m-Y H:i', strtotime($ha['created_at'])) : '-' ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
window.hsmTraceBatch = function () {
    var b = ($('#nabhTraceBatchInput').val() || '').trim();
    if (!b) return;
    $('#recall_batch_no').val(b);
    $.getJSON('<?= base_url('Storestock/nabh/trace-batch') ?>?batch_no=' + encodeURIComponent(b), function (res) {
        if (!res.ok) { hsmNotify('error', res.error); return; }
        var html = '<div class="p-2 bg-light rounded border small">';
        html += '<strong>Remaining Stock Batches (' + res.stock.length + '):</strong><ul class="mb-2">';
        res.stock.forEach(function (s) {
            html += '<li>' + $('<div>').text(s.item_name + ' | Batch: ' + s.batch_no + ' | Loc: ' + (s.location_name || 'Central') + ' | Avl: ' + s.qty_available + ' (' + s.status + ')').html() + '</li>';
        });
        if (!res.stock.length) html += '<li class="text-muted">None in store</li>';
        html += '</ul><strong>Issued to Departments &amp; Patients (' + res.issues.length + '):</strong><ul class="mb-0">';
        res.issues.forEach(function (is) {
            var target = is.patient_name ? ('PATIENT: ' + is.patient_name + ' (UHID: ' + (is.patient_uhid || '-') + (is.ipd_code ? ', IPD: ' + is.ipd_code : '') + ')') : ('DEPT: ' + is.department_name);
            html += '<li>' + $('<div>').text(is.issue_code + ' — ' + target + ' | Qty: ' + is.qty + ' | ' + is.created_at).html() + '</li>';
        });
        if (!res.issues.length) html += '<li class="text-muted">Not issued to any department or patient</li>';
        html += '</ul></div>';
        $('#nabhTraceResult').html(html);
    });
};

$('#hsmRecallForm').off('submit').on('submit', function (e) {
    e.preventDefault();
    if (!confirm('Quarantine all active stock for this batch and log NABH Recall?')) return;
    hsmPost('<?= base_url('Storestock/nabh/recall') ?>', $(this).serialize(), function (res) {
        hsmNotify('success', res.message);
        hsmLoad('<?= base_url('Storestock/nabh') ?>', 'nabh');
    });
});

$('#hsmTempForm').off('submit').on('submit', function (e) {
    e.preventDefault();
    hsmPost('<?= base_url('Storestock/nabh/temp-log') ?>', $(this).serialize(), function (res) {
        hsmNotify('success', res.message);
        hsmLoad('<?= base_url('Storestock/nabh') ?>', 'nabh');
    });
});
</script>
