<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-bar-chart-line me-1"></i> Hospital Store Reports &amp; Billing Accountability</h6>
        <form class="d-flex flex-wrap gap-2 align-items-center" onsubmit="event.preventDefault(); hsmFilterReports();">
            <input type="date" id="rep_from" class="form-control form-control-sm" style="width:140px;" value="<?= esc($fromDate ?? date('Y-m-01')) ?>">
            <input type="date" id="rep_to" class="form-control form-control-sm" style="width:140px;" value="<?= esc($toDate ?? date('Y-m-d')) ?>">
            <select id="rep_bill" class="form-select form-select-sm" style="width:170px;">
                <option value="">All Patient Billing Modes</option>
                <option value="billable" <?= ($billFilter ?? '') === 'billable' ? 'selected' : '' ?>>Billable (IPD Pending)</option>
                <option value="package_included" <?= ($billFilter ?? '') === 'package_included' ? 'selected' : '' ?>>Package Included</option>
                <option value="non_billable" <?= ($billFilter ?? '') === 'non_billable' ? 'selected' : '' ?>>Non-Billable Consumption</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary">Apply Filter</button>
            <a href="javascript:void(0)" onclick="hsmOpenReportPdf()" class="btn btn-sm btn-danger">
                <i class="bi bi-file-earmark-pdf me-1"></i> Print / Download PDF
            </a>
        </form>
    </div>
    <div class="hsm-card-body">
        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <h6 class="fw-bold text-primary mb-2">Department-Wise Consumption Summary</h6>
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light"><tr><th>Department / Unit</th><th class="text-end">Vouchers</th><th class="text-end">Total Qty</th><th class="text-end">Total Cost (₹)</th></tr></thead>
                    <tbody>
                    <?php if (empty($deptConsumption)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No consumption in selected period.</td></tr>
                    <?php else: foreach ($deptConsumption as $dc): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($dc['department_name'] ?? '-') ?></td>
                            <td class="text-end"><?= (int) $dc['vouchers'] ?></td>
                            <td class="text-end"><?= number_format((float) $dc['total_qty'], 2) ?></td>
                            <td class="text-end fw-bold">₹<?= number_format((float) $dc['total_cost'], 2) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="col-lg-6">
                <h6 class="fw-bold text-success mb-2">Category-Wise Live Stock Valuation</h6>
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light"><tr><th>Category</th><th class="text-end">Items</th><th class="text-end">Units</th><th class="text-end">Valuation (₹)</th></tr></thead>
                    <tbody>
                    <?php if (empty($valuation)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No active stock batches.</td></tr>
                    <?php else: $grandVal = 0; foreach ($valuation as $v): $grandVal += (float) $v['total_value']; ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($v['category_name'] ?? 'Uncategorized') ?></td>
                            <td class="text-end"><?= (int) $v['item_count'] ?></td>
                            <td class="text-end"><?= number_format((float) $v['total_units'], 2) ?></td>
                            <td class="text-end fw-bold">₹<?= number_format((float) $v['total_value'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                        <tr class="table-light"><th colspan="3" class="text-end">Total Store Valuation</th><th class="text-end text-primary">₹<?= number_format($grandVal, 2) ?></th></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <h6 class="fw-bold text-info mb-2">Patient-Wise Issue, Implant Traceability &amp; IPD Billing Queue</h6>
        <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover mb-0" style="font-size:.82rem;">
                <thead class="table-light">
                    <tr><th>Voucher</th><th>Date</th><th>Patient (UHID / IPD)</th><th>Item &amp; Batch</th><th class="text-end">Qty</th><th>Billing Mode</th><th class="text-end">Cost (₹)</th><th class="text-end">Billable (₹)</th></tr>
                </thead>
                <tbody>
                <?php if (empty($patientIssues)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-3">No patient-linked issues in selected period.</td></tr>
                <?php else: foreach ($patientIssues as $pi): ?>
                    <tr>
                        <td class="fw-bold"><?= esc($pi['issue_code']) ?></td>
                        <td><?= ! empty($pi['created_at']) ? date('d-m-Y', strtotime($pi['created_at'])) : '-' ?></td>
                        <td><strong><?= esc($pi['patient_name']) ?></strong> <span class="text-muted">(<?= esc($pi['patient_uhid']) ?><?= ! empty($pi['ipd_code']) ? ' / ' . esc($pi['ipd_code']) : '' ?>)</span></td>
                        <td><?= esc($pi['item_name']) ?> <?= ! empty($pi['is_implant']) ? '<span class="hsm-badge-imp">IMPLANT</span>' : '' ?><div class="text-muted">Batch: <?= esc($pi['batch_no']) ?> | Exp: <?= esc($pi['expiry_date'] ?: 'N/A') ?></div></td>
                        <td class="text-end"><?= number_format((float) $pi['qty'], 2) ?></td>
                        <td><span class="badge <?= $pi['billing_mode'] === 'billable' ? 'bg-info text-dark' : 'bg-light text-dark border' ?>"><?= esc(strtoupper(str_replace('_', ' ', $pi['billing_mode']))) ?></span></td>
                        <td class="text-end">₹<?= number_format((float) $pi['line_cost'], 2) ?></td>
                        <td class="text-end fw-bold">₹<?= number_format((float) $pi['line_billable'], 2) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
window.hsmFilterReports = function () {
    var url = '<?= base_url('Storestock/reports') ?>?from_date=' + encodeURIComponent($('#rep_from').val()) +
        '&to_date=' + encodeURIComponent($('#rep_to').val()) +
        '&billing_mode=' + encodeURIComponent($('#rep_bill').val());
    hsmLoad(url, 'reports');
};
window.hsmOpenReportPdf = function () {
    var url = '<?= base_url('Storestock/reports/pdf') ?>?from_date=' + encodeURIComponent($('#rep_from').val()) +
        '&to_date=' + encodeURIComponent($('#rep_to').val()) +
        '&billing_mode=' + encodeURIComponent($('#rep_bill').val());
    window.open(url, '_blank');
};
</script>
