<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>GRN <?= esc($grn['grn_no']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #222; margin: 20px; }
        .head { display: flex; justify-content: space-between; border-bottom: 2px solid #198754; padding-bottom: 8px; margin-bottom: 12px; }
        h2 { margin: 0; color: #198754; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; }
        th { background: #eef7f1; }
        .right { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:10px;"><button onclick="window.print()">Print GRN</button></div>
    <div class="head">
        <div>
            <h2>GOODS RECEIPT NOTE (GRN)</h2>
            <div>Store: <?= esc($grn['location_name'] ?? 'Central Store') ?></div>
        </div>
        <div class="right">
            <div><strong>GRN No:</strong> <?= esc($grn['grn_no']) ?></div>
            <div><strong>PO Ref:</strong> <?= esc($grn['po_code'] ?? 'Direct') ?></div>
            <div><strong>Date:</strong> <?= esc($grn['grn_date'] ?? '-') ?></div>
            <div><strong>Status:</strong> <?= esc(strtoupper($grn['status'] ?? '')) ?></div>
        </div>
    </div>
    <div style="margin-bottom:10px;">
        <strong>Supplier:</strong> <?= esc($grn['supplier_name'] ?? '-') ?> (GST: <?= esc($grn['supplier_gst'] ?? '-') ?>)<br>
        <strong>Invoice No:</strong> <?= esc($grn['supplier_invoice_no'] ?: '-') ?> | <strong>Challan No:</strong> <?= esc($grn['challan_no'] ?: '-') ?> | <strong>QC Status:</strong> <?= esc(strtoupper($grn['qc_status'] ?? 'passed')) ?>
    </div>
    <table>
        <thead>
            <tr><th>#</th><th>Item</th><th>Batch</th><th>Expiry</th><th class="right">Rec</th><th class="right">Free</th><th class="right">Rej</th><th class="right">Stock Units</th><th class="right">Rate</th><th class="right">Total (₹)</th><th>QC</th></tr>
        </thead>
        <tbody>
        <?php foreach (($items ?? []) as $i => $it): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= esc($it['item_name'] ?? '') ?> <small>(<?= esc($it['item_code'] ?? '') ?>)</small></td>
                <td><?= esc($it['batch_no'] ?? '-') ?></td>
                <td><?= esc($it['expiry_date'] ?: '-') ?></td>
                <td class="right"><?= number_format((float) $it['received_qty'], 2) ?></td>
                <td class="right"><?= number_format((float) $it['free_qty'], 2) ?></td>
                <td class="right"><?= number_format((float) $it['rejected_qty'], 2) ?></td>
                <td class="right"><strong><?= number_format((float) $it['stock_units_added'], 2) ?></strong> <?= esc($it['issue_uom'] ?? '') ?></td>
                <td class="right"><?= number_format((float) $it['unit_cost'], 2) ?></td>
                <td class="right"><?= number_format((float) $it['line_total'], 2) ?></td>
                <td><?= ((int) ($it['qc_pass'] ?? 1) === 1) ? 'PASS' : 'HOLD' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><th colspan="9" class="right">Net GRN Amount</th><th colspan="2" class="right">₹<?= number_format((float) ($grn['net_amount'] ?? 0), 2) ?></th></tr>
        </tfoot>
    </table>
    <div style="display:flex; justify-content:space-between; margin-top:45px;">
        <div>Received By: _____________________</div>
        <div>QC Verified By: _____________________</div>
        <div>Store Incharge: _____________________</div>
    </div>
</body>
</html>
