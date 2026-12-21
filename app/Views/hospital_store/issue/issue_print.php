<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Store Issue Voucher <?= esc($issue['issue_code']) ?></title>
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
    <div class="no-print" style="margin-bottom:10px;"><button onclick="window.print()">Print Issue Voucher</button></div>
    <div class="head">
        <div>
            <h2>HOSPITAL STORE ISSUE / CONSUMPTION SLIP</h2>
            <div>Type: <?= esc(strtoupper(str_replace('_', ' ', $issue['issue_type'] ?? 'department'))) ?></div>
        </div>
        <div class="right">
            <div><strong>Voucher No:</strong> <?= esc($issue['issue_code']) ?></div>
            <div><strong>Date:</strong> <?= ! empty($issue['created_at']) ? date('d-m-Y H:i', strtotime($issue['created_at'])) : '-' ?></div>
            <div><strong>From:</strong> <?= esc($issue['from_loc_name'] ?? 'Central Store') ?></div>
        </div>
    </div>

    <div style="margin-bottom:10px;">
        <strong>Department / Unit:</strong> <?= esc($issue['department_name'] ?? '-') ?>
        <?php if (! empty($issue['to_loc_name'])): ?> | <strong>To Sub-Store:</strong> <?= esc($issue['to_loc_name']) ?><?php endif; ?>
        <?php if (! empty($issue['patient_name'])): ?>
            <br><strong>Patient:</strong> <?= esc($issue['patient_name']) ?> (UHID: <?= esc($issue['patient_uhid'] ?? '-') ?>)
            <?php if (! empty($issue['ipd_code'])): ?> | <strong>IPD No:</strong> <?= esc($issue['ipd_code']) ?><?php endif; ?>
            <?php if (! empty($issue['doctor_name'])): ?> | <strong>Doctor:</strong> <?= esc($issue['doctor_name']) ?><?php endif; ?>
            <br><strong>Billing Mode:</strong> <?= esc(strtoupper(str_replace('_', ' ', $issue['billing_mode'] ?? 'non_billable'))) ?>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr><th>#</th><th>Item</th><th>Batch No</th><th>Expiry</th><th class="right">Qty</th><th>Billing Mode</th><th class="right">Cost (₹)</th><th class="right">Billable (₹)</th></tr>
        </thead>
        <tbody>
        <?php foreach (($items ?? []) as $i => $it): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= esc($it['item_name'] ?? '') ?> <?= ! empty($it['is_high_alert']) ? '[HIGH ALERT]' : '' ?> <?= ! empty($it['is_implant']) ? '[IMPLANT]' : '' ?></td>
                <td><strong><?= esc($it['batch_no'] ?? '-') ?></strong></td>
                <td><?= esc($it['expiry_date'] ?: '-') ?></td>
                <td class="right"><?= number_format((float) $it['qty'], 2) ?> <?= esc($it['issue_uom'] ?? '') ?></td>
                <td><?= esc(strtoupper(str_replace('_', ' ', $it['billing_mode'] ?? 'non_billable'))) ?></td>
                <td class="right"><?= number_format((float) ($it['line_cost'] ?? 0), 2) ?></td>
                <td class="right"><?= number_format((float) ($it['line_billable'] ?? 0), 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="6" class="right">Totals</th>
                <th class="right">₹<?= number_format((float) ($issue['total_cost'] ?? 0), 2) ?></th>
                <th class="right">₹<?= number_format((float) ($issue['total_billable'] ?? 0), 2) ?></th>
            </tr>
        </tfoot>
    </table>

    <p style="margin-top:10px;"><strong>Remarks:</strong> <?= esc($issue['remarks'] ?? '-') ?></p>
    <div style="display:flex; justify-content:space-between; margin-top:42px;">
        <div>Issued By: ___________________</div>
        <div>Received By: <?= esc($issue['received_by_name'] ?: '___________________') ?></div>
        <div>NABH High-Alert Verified By: <?= esc($issue['verified_by_name'] ?: '___________________') ?></div>
    </div>
</body>
</html>
