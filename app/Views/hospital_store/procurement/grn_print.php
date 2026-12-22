<?php
echo view('hospital_store/_pdf_header', [
    'hospital'      => $hospital ?? [],
    'docTitle'      => 'GOODS RECEIPT NOTE (GRN)',
    'docSubTitle'   => 'Receiving Store: ' . (string) ($grn['location_name'] ?? 'Central Hospital Store'),
    'docBadge'      => strtoupper((string) ($grn['status'] ?? 'POSTED')),
    'docBadgeClass' => 'pill-green',
    'accentColor'   => '#146c43',
    'docMeta'       => [
        ['label' => 'GRN No', 'value' => (string) ($grn['grn_no'] ?? '-')],
        ['label' => 'PO Ref', 'value' => (string) ($grn['po_code'] ?: 'Direct Purchase')],
        ['label' => 'GRN Date', 'value' => ! empty($grn['grn_date']) ? date('d-m-Y', strtotime($grn['grn_date'])) : '-'],
    ],
    'infoCols'      => [
        [
            'width' => '36%',
            'label' => 'Supplier / Vendor',
            'value' => (string) ($grn['supplier_name'] ?? '-'),
            'sub'   => 'GSTIN: ' . ($grn['supplier_gst'] ?: 'N/A'),
        ],
        [
            'width' => '32%',
            'label' => 'Invoice & QC Verification',
            'value' => 'Inv: ' . ($grn['supplier_invoice_no'] ?: '-') . ' | Challan: ' . ($grn['challan_no'] ?: '-'),
            'sub'   => 'QC Status: ' . strtoupper((string) ($grn['qc_status'] ?? 'passed')),
        ],
    ],
]);
?>

<table class="data-table">
    <thead>
        <tr>
            <th class="center" style="width:24px;">#</th>
            <th>Item</th>
            <th style="width:76px;">Batch</th>
            <th style="width:66px;">Expiry</th>
            <th class="right" style="width:44px;">Rec</th>
            <th class="right" style="width:40px;">Free</th>
            <th class="right" style="width:40px;">Rej</th>
            <th class="right" style="width:72px;">Stock Units</th>
            <th class="right" style="width:64px;">Rate (₹)</th>
            <th class="right" style="width:76px;">Total (₹)</th>
            <th class="center" style="width:42px;">QC</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach (($items ?? []) as $i => $it): ?>
        <tr>
            <td class="center"><?= $i + 1 ?></td>
            <td><strong><?= esc($it['item_name'] ?? '') ?></strong><div class="muted"><?= esc($it['item_code'] ?? '') ?></div></td>
            <td><strong><?= esc($it['batch_no'] ?? '-') ?></strong></td>
            <td><?= ! empty($it['expiry_date']) ? date('d-m-Y', strtotime($it['expiry_date'])) : '-' ?></td>
            <td class="right"><?= number_format((float) $it['received_qty'], 2) ?></td>
            <td class="right"><?= number_format((float) $it['free_qty'], 2) ?></td>
            <td class="right"><?= number_format((float) $it['rejected_qty'], 2) ?></td>
            <td class="right"><strong><?= number_format((float) $it['stock_units_added'], 2) ?></strong> <span class="muted"><?= esc($it['issue_uom'] ?? '') ?></span></td>
            <td class="right"><?= number_format((float) $it['unit_cost'], 2) ?></td>
            <td class="right"><strong><?= number_format((float) $it['line_total'], 2) ?></strong></td>
            <td class="center"><?= ((int) ($it['qc_pass'] ?? 1) === 1) ? '<span class="pill pill-green">PASS</span>' : '<span class="pill pill-red">HOLD</span>' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <th colspan="9" class="right">Net GRN Invoice Amount</th>
            <th colspan="2" class="right">₹<?= number_format((float) ($grn['net_amount'] ?? 0), 2) ?></th>
        </tr>
    </tfoot>
</table>

<table class="sig-table">
    <tr>
        <td style="width:33%;"><div class="sig-line">Received By (Store Clerk)</div></td>
        <td style="width:33%;"><div class="sig-line">QC Verified By</div></td>
        <td style="width:34%;"><div class="sig-line">Store Incharge Sign</div></td>
    </tr>
</table>
