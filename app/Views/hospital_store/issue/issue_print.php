<?php
$typeLabel = strtoupper(str_replace('_', ' ', (string) ($issue['issue_type'] ?? 'department')));

// Split "Department / Receiving Unit" cleanly onto separate labeled lines
$rawDept = trim((string) ($issue['department_name'] ?? ''));
$deptPart = $rawDept !== '' ? $rawDept : '-';
$unitPart = trim((string) ($issue['to_loc_name'] ?? ''));
if ($unitPart === '' && str_contains($rawDept, '/')) {
    $parts = array_map('trim', explode('/', $rawDept, 2));
    $deptPart = $parts[0] !== '' ? $parts[0] : '-';
    $unitPart = $parts[1] ?? '';
}
if ($unitPart === '' && ! empty($issue['patient_name'])) {
    $unitPart = ! empty($issue['ipd_code']) ? 'IPD' : 'OPD';
}

$col1Html = '<div class="doc-meta-line"><strong>Department:</strong> ' . esc($deptPart) . '</div>';
if ($unitPart !== '') {
    $col1Html .= '<div class="doc-meta-line"><strong>Receiving Unit:</strong> ' . esc($unitPart) . '</div>';
}

if (! empty($issue['patient_name'])) {
    $docName = trim((string) ($issue['doctor_name'] ?? ''));
    if ($docName !== '' && ! preg_match('/^dr\.?\s/i', $docName)) {
        $docName = 'Dr. ' . $docName;
    }
    $ptHtml = '<div class="doc-meta-line"><strong>Patient Name:</strong> ' . esc((string) $issue['patient_name']) . '</div>'
        . '<div class="doc-meta-line"><strong>UHID:</strong> ' . esc((string) ($issue['patient_uhid'] ?? '-')) . '</div>';
    if (! empty($issue['ipd_code'])) {
        $ptHtml .= '<div class="doc-meta-line"><strong>IPD:</strong> ' . esc((string) $issue['ipd_code']) . '</div>';
    }
    if ($docName !== '') {
        $ptHtml .= '<div class="doc-meta-line"><strong>Doctor Name:</strong> ' . esc($docName) . '</div>';
    }
    $col2 = [
        'width'    => '36%',
        'label'    => 'Patient Details',
        'sub_html' => $ptHtml,
    ];
} else {
    $col2 = [
        'width'    => '36%',
        'label'    => 'Billing Mode & Receiver',
        'sub_html' => '<div class="doc-meta-line"><strong>Billing Mode:</strong> ' . esc(strtoupper(str_replace('_', ' ', (string) ($issue['billing_mode'] ?? 'non_billable')))) . '</div>'
            . '<div class="doc-meta-line"><strong>Received By:</strong> ' . esc((string) ($issue['received_by_name'] ?: '-')) . '</div>',
    ];
}

echo view('hospital_store/_pdf_header', [
    'hospital'    => $hospital ?? [],
    'docTitle'    => 'STORE ISSUE / CONSUMPTION SLIP',
    'docSubTitle' => 'Central Hospital Store — Batch & Expiry Traceability',
    'docBadge'    => $typeLabel,
    'accentColor' => '#012970',
    'docMeta'     => [
        ['label' => 'Voucher No', 'value' => (string) ($issue['issue_code'] ?? '-')],
        ['label' => 'Date', 'value' => ! empty($issue['created_at']) ? date('d-m-Y H:i', strtotime($issue['created_at'])) : '-'],
        ['label' => 'From Store', 'value' => (string) ($issue['from_loc_name'] ?? 'Central Hospital Store')],
    ],
    'infoCols'    => [
        [
            'width'    => '32%',
            'label'    => 'Department & Unit',
            'sub_html' => $col1Html,
        ],
        $col2,
    ],
]);
?>

<table class="data-table">
    <thead>
        <tr>
            <th class="center" style="width:28px;">#</th>
            <th>Item Description &amp; Safety Flags</th>
            <th style="width:92px;">Batch No</th>
            <th style="width:74px;">Expiry</th>
            <th class="right" style="width:82px;">Issued Qty</th>
            <th style="width:86px;">Billing Mode</th>
            <th class="right" style="width:72px;">Cost (₹)</th>
            <th class="right" style="width:76px;">Billable (₹)</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($items)): ?>
        <tr><td colspan="8" class="center muted">No items recorded on this voucher.</td></tr>
    <?php else: foreach ($items as $i => $it): ?>
        <tr>
            <td class="center"><?= $i + 1 ?></td>
            <td>
                <strong><?= esc($it['item_name'] ?? '') ?></strong>
                <?php if (! empty($it['item_code'])): ?><div class="muted"><?= esc($it['item_code']) ?></div><?php endif; ?>
                <?php if (! empty($it['is_high_alert'])): ?><span class="pill pill-red">HIGH ALERT</span> <?php endif; ?>
                <?php if (! empty($it['is_implant'])): ?><span class="pill">IMPLANT</span><?php endif; ?>
            </td>
            <td><strong><?= esc($it['batch_no'] ?? '-') ?></strong></td>
            <td><?= ! empty($it['expiry_date']) ? date('d-m-Y', strtotime($it['expiry_date'])) : '-' ?></td>
            <td class="right"><strong><?= number_format((float) $it['qty'], 2) ?></strong> <span class="muted"><?= esc($it['issue_uom'] ?? '') ?></span></td>
            <td><?= esc(strtoupper(str_replace('_', ' ', (string) ($it['billing_mode'] ?? 'non_billable')))) ?></td>
            <td class="right"><?= number_format((float) ($it['line_cost'] ?? 0), 2) ?></td>
            <td class="right"><?= number_format((float) ($it['line_billable'] ?? 0), 2) ?></td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
    <tfoot>
        <tr>
            <th colspan="6" class="right">Total Voucher Value</th>
            <th class="right">₹<?= number_format((float) ($issue['total_cost'] ?? 0), 2) ?></th>
            <th class="right">₹<?= number_format((float) ($issue['total_billable'] ?? 0), 2) ?></th>
        </tr>
    </tfoot>
</table>

<div class="remarks-box">
    <strong>Remarks:</strong> <?= esc($issue['remarks'] ?: 'N/A') ?>
</div>

<table class="sig-table">
    <tr>
        <td style="width:33%;">
            <div class="sig-line">Issued By (Central Store)</div>
        </td>
        <td style="width:33%;">
            <div class="sig-line">Received By</div>
            <div class="muted"><?= esc($issue['received_by_name'] ?: '(Name, Signature & Date)') ?></div>
        </td>
        <td style="width:34%;">
            <div class="sig-line">High-Alert Double-Check By</div>
            <div class="muted"><?= esc($issue['verified_by_name'] ?: '(2nd Staff Signature)') ?></div>
        </td>
    </tr>
</table>
