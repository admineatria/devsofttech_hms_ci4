<?php
echo view('hospital_store/_pdf_header', [
    'hospital'    => $hospital ?? [],
    'docTitle'    => 'HOSPITAL STORE STOCK & CONSUMPTION REPORT',
    'docSubTitle' => 'Department Consumption, Category Valuation & Patient Traceability',
    'docBadge'    => 'INVENTORY AUDIT REPORT',
    'accentColor' => '#012970',
    'docMeta'     => [
        ['label' => 'Period', 'value' => date('d-m-Y', strtotime((string) ($fromDate ?? date('Y-m-01')))) . ' to ' . date('d-m-Y', strtotime((string) ($toDate ?? date('Y-m-d'))))],
        ['label' => 'Billing Filter', 'value' => ($billFilter ?? '') !== '' ? strtoupper(str_replace('_', ' ', (string) $billFilter)) : 'ALL MODES'],
    ],
    'infoCols'    => [
        [
            'width' => '56%',
            'label' => 'Report Scope',
            'value' => 'Department Consumption, Category Valuation & Patient Traceability',
            'sub'   => 'Central Hospital Store — Inventory, Consumption & Batch Traceability Audit',
        ],
    ],
]);
?>

<table style="width:100%; border-collapse:collapse; border:none;">
    <tr>
        <td style="width:50%; vertical-align:top; padding-right:8px; border:none;">
            <div class="section-title">1. Department-Wise Consumption Summary</div>
            <table class="data-table">
                <thead>
                    <tr><th>Department / Unit</th><th class="right">Vouchers</th><th class="right">Total Qty</th><th class="right">Total Cost (₹)</th></tr>
                </thead>
                <tbody>
                <?php if (empty($deptConsumption)): ?>
                    <tr><td colspan="4" class="center muted">No consumption in selected period.</td></tr>
                <?php else: $sumCost = 0; foreach ($deptConsumption as $dc): $sumCost += (float) $dc['total_cost']; ?>
                    <tr>
                        <td><strong><?= esc($dc['department_name'] ?? '-') ?></strong></td>
                        <td class="right"><?= (int) $dc['vouchers'] ?></td>
                        <td class="right"><?= number_format((float) $dc['total_qty'], 2) ?></td>
                        <td class="right"><strong>₹<?= number_format((float) $dc['total_cost'], 2) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><th colspan="3" class="right">Total Consumption Cost</th><th class="right">₹<?= number_format($sumCost, 2) ?></th></tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </td>
        <td style="width:50%; vertical-align:top; padding-left:8px; border:none;">
            <div class="section-title">2. Category-Wise Live Stock Valuation</div>
            <table class="data-table">
                <thead>
                    <tr><th>Category</th><th class="right">Items</th><th class="right">Units</th><th class="right">Valuation (₹)</th></tr>
                </thead>
                <tbody>
                <?php if (empty($valuation)): ?>
                    <tr><td colspan="4" class="center muted">No active stock batches.</td></tr>
                <?php else: $grandVal = 0; foreach ($valuation as $v): $grandVal += (float) $v['total_value']; ?>
                    <tr>
                        <td><strong><?= esc($v['category_name'] ?? 'Uncategorized') ?></strong></td>
                        <td class="right"><?= (int) $v['item_count'] ?></td>
                        <td class="right"><?= number_format((float) $v['total_units'], 2) ?></td>
                        <td class="right"><strong>₹<?= number_format((float) $v['total_value'], 2) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><th colspan="3" class="right">Total Live Store Valuation</th><th class="right">₹<?= number_format($grandVal, 2) ?></th></tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </td>
    </tr>
</table>

<div class="section-title" style="margin-top:14px;">3. Patient-Wise Issue, Implant Traceability &amp; IPD Billing Queue</div>
<table class="data-table">
    <thead>
        <tr>
            <th>Date</th>
            <th>Issue Code</th>
            <th>Patient (UHID / IPD)</th>
            <th>Department</th>
            <th>Item &amp; Batch</th>
            <th class="right">Qty</th>
            <th>Billing Mode</th>
            <th class="right">Cost (₹)</th>
            <th class="right">Billable (₹)</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($patientIssues)): ?>
        <tr><td colspan="9" class="center muted">No patient-linked issues in selected period.</td></tr>
    <?php else: $tCost = 0; $tBill = 0; foreach ($patientIssues as $pi): $tCost += (float) $pi['line_cost']; $tBill += (float) $pi['line_billable']; ?>
        <tr>
            <td><?= ! empty($pi['created_at']) ? date('d-m-Y', strtotime($pi['created_at'])) : '-' ?></td>
            <td><strong><?= esc($pi['issue_code']) ?></strong></td>
            <td><strong><?= esc($pi['patient_name']) ?></strong><div class="muted"><?= esc($pi['patient_uhid']) ?><?= ! empty($pi['ipd_code']) ? ' | ' . esc($pi['ipd_code']) : '' ?></div></td>
            <td><?= esc($pi['department_name']) ?></td>
            <td><strong><?= esc($pi['item_name']) ?></strong><div class="muted">Batch: <?= esc($pi['batch_no']) ?></div></td>
            <td class="right"><?= number_format((float) $pi['qty'], 2) ?></td>
            <td><?= esc(strtoupper(str_replace('_', ' ', (string) ($pi['billing_mode'] ?? 'non_billable')))) ?></td>
            <td class="right"><?= number_format((float) $pi['line_cost'], 2) ?></td>
            <td class="right"><strong><?= number_format((float) $pi['line_billable'], 2) ?></strong></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <th colspan="7" class="right">Totals</th>
            <th class="right">₹<?= number_format($tCost, 2) ?></th>
            <th class="right">₹<?= number_format($tBill, 2) ?></th>
        </tr>
    </tfoot>
    <?php endif; ?>
</table>
