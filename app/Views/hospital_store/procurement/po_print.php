<?php
echo view('hospital_store/_pdf_header', [
    'hospital'    => $hospital ?? [],
    'docTitle'    => 'PURCHASE ORDER (PO)',
    'docSubTitle' => 'Central Hospital Store Procurement',
    'docBadge'    => strtoupper((string) ($po['status'] ?? 'DRAFT')),
    'accentColor' => '#012970',
    'docMeta'     => [
        ['label' => 'PO No', 'value' => (string) ($po['po_code'] ?? '-')],
        ['label' => 'Order Date', 'value' => ! empty($po['order_date']) ? date('d-m-Y', strtotime($po['order_date'])) : '-'],
        ['label' => 'Expected Delivery', 'value' => ! empty($po['expected_date']) ? date('d-m-Y', strtotime($po['expected_date'])) : '-'],
    ],
    'infoCols'    => [
        [
            'width'    => '40%',
            'label'    => 'Supplier / Vendor',
            'value'    => (string) ($po['supplier_name'] ?? '-'),
            'sub_html' => 'GSTIN: <strong>' . esc($po['supplier_gst'] ?: 'N/A') . '</strong> | Ph: ' . esc($po['supplier_phone'] ?: '-')
                . (! empty($po['supplier_address']) ? '<br>' . esc($po['supplier_address']) : ''),
        ],
        [
            'width' => '28%',
            'label' => 'Payment & Delivery Terms',
            'value' => (string) ($po['payment_terms'] ?: 'Standard Hospital Terms'),
            'sub'   => 'Quote PO No on Invoice & Challan',
        ],
    ],
]);
?>

<table class="data-table">
    <thead>
        <tr>
            <th class="center" style="width:28px;">#</th>
            <th>Item Description</th>
            <th style="width:64px;">HSN</th>
            <th style="width:58px;">UOM</th>
            <th class="right" style="width:65px;">Qty</th>
            <th class="right" style="width:74px;">Rate (₹)</th>
            <th class="right" style="width:55px;">GST %</th>
            <th class="right" style="width:86px;">Total (₹)</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach (($items ?? []) as $i => $it): ?>
        <tr>
            <td class="center"><?= $i + 1 ?></td>
            <td><strong><?= esc($it['item_name'] ?? '') ?></strong><div class="muted"><?= esc($it['item_code'] ?? '') ?></div></td>
            <td><?= esc($it['hsn_code'] ?: '-') ?></td>
            <td><?= esc($it['purchase_uom'] ?? 'Unit') ?></td>
            <td class="right"><?= number_format((float) $it['ordered_qty'], 2) ?></td>
            <td class="right"><?= number_format((float) $it['unit_cost'], 2) ?></td>
            <td class="right"><?= number_format((float) ($it['gst_percent'] ?? 0), 2) ?>%</td>
            <td class="right"><strong><?= number_format((float) ($it['line_total'] ?? 0), 2) ?></strong></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr><th colspan="7" class="right">Subtotal</th><th class="right">₹<?= number_format((float) ($po['subtotal_amount'] ?? 0), 2) ?></th></tr>
        <tr><th colspan="7" class="right">Tax (GST)</th><th class="right">₹<?= number_format((float) ($po['tax_amount'] ?? 0), 2) ?></th></tr>
        <tr><th colspan="7" class="right">Grand Total Payable</th><th class="right">₹<?= number_format((float) ($po['grand_total'] ?? 0), 2) ?></th></tr>
    </tfoot>
</table>

<div class="remarks-box"><strong>Remarks / Instructions:</strong> <?= esc($po['remarks'] ?: 'Deliver with valid batch & minimum 12 months shelf life.') ?></div>

<table class="sig-table">
    <tr>
        <td style="width:50%;"><div class="sig-line">Prepared By (Store Manager)</div></td>
        <td style="width:50%;"><div class="sig-line">Authorized Signatory (Medical Superintendent / Admin)</div></td>
    </tr>
</table>
