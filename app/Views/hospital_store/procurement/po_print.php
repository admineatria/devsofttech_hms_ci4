<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Purchase Order <?= esc($po['po_code']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #222; margin: 20px; }
        .head { display: flex; justify-content: space-between; border-bottom: 2px solid #012970; padding-bottom: 8px; margin-bottom: 12px; }
        h2 { margin: 0; color: #012970; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        th { background: #f2f5fb; }
        .right { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:10px;">
        <button onclick="window.print()">Print PO</button>
    </div>
    <div class="head">
        <div>
            <h2>PURCHASE ORDER</h2>
            <div>Hospital Central Store</div>
        </div>
        <div class="right">
            <div><strong>PO No:</strong> <?= esc($po['po_code']) ?></div>
            <div><strong>Date:</strong> <?= esc($po['order_date'] ?? '-') ?></div>
            <div><strong>Status:</strong> <?= esc(strtoupper($po['status'] ?? '')) ?></div>
        </div>
    </div>
    <div style="margin-bottom:10px;">
        <strong>Supplier:</strong> <?= esc($po['supplier_name'] ?? '-') ?><br>
        <strong>GSTIN:</strong> <?= esc($po['supplier_gst'] ?? '-') ?> | <strong>Phone:</strong> <?= esc($po['supplier_phone'] ?? '-') ?><br>
        <strong>Address:</strong> <?= esc($po['supplier_address'] ?? '-') ?><br>
        <strong>Payment Terms:</strong> <?= esc($po['payment_terms'] ?? '-') ?> | <strong>Expected Delivery:</strong> <?= esc($po['expected_date'] ?? '-') ?>
    </div>
    <table>
        <thead>
            <tr><th>#</th><th>Code</th><th>Item</th><th>HSN</th><th>UOM</th><th class="right">Qty</th><th class="right">Rate (₹)</th><th class="right">GST %</th><th class="right">Total (₹)</th></tr>
        </thead>
        <tbody>
        <?php foreach (($items ?? []) as $i => $it): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= esc($it['item_code'] ?? '') ?></td>
                <td><?= esc($it['item_name'] ?? '') ?></td>
                <td><?= esc($it['hsn_code'] ?? '-') ?></td>
                <td><?= esc($it['purchase_uom'] ?? 'Unit') ?></td>
                <td class="right"><?= number_format((float) $it['ordered_qty'], 2) ?></td>
                <td class="right"><?= number_format((float) $it['unit_cost'], 2) ?></td>
                <td class="right"><?= number_format((float) ($it['gst_percent'] ?? 0), 2) ?></td>
                <td class="right"><?= number_format((float) ($it['line_total'] ?? 0), 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><th colspan="8" class="right">Subtotal</th><th class="right">₹<?= number_format((float) ($po['subtotal_amount'] ?? 0), 2) ?></th></tr>
            <tr><th colspan="8" class="right">Tax (GST)</th><th class="right">₹<?= number_format((float) ($po['tax_amount'] ?? 0), 2) ?></th></tr>
            <tr><th colspan="8" class="right">Grand Total</th><th class="right">₹<?= number_format((float) ($po['grand_total'] ?? 0), 2) ?></th></tr>
        </tfoot>
    </table>
    <p style="margin-top:12px;"><strong>Remarks:</strong> <?= esc($po['remarks'] ?? '-') ?></p>
    <div style="display:flex; justify-content:space-between; margin-top:45px;">
        <div>Prepared By: _____________________</div>
        <div>Authorized Signatory: _____________________</div>
    </div>
</body>
</html>
