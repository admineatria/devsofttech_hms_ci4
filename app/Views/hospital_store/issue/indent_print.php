<?php
$st = strtoupper(str_replace('_', ' ', (string) ($indent['status'] ?? 'pending')));
$badgeCls = $st === 'ISSUED' ? 'pill-green' : ($st === 'APPROVED' ? '' : 'pill-amber');
$meta = [
    ['label' => 'Indent No', 'value' => (string) ($indent['indent_code'] ?? '-')],
    ['label' => 'Date', 'value' => ! empty($indent['created_at']) ? date('d-m-Y H:i', strtotime($indent['created_at'])) : '-'],
];
if (! empty($issue['issue_code'])) {
    $meta[] = ['label' => 'Issue Voucher', 'value' => (string) $issue['issue_code']];
}
echo view('hospital_store/_pdf_header', [
    'hospital'      => $hospital ?? [],
    'docTitle'      => 'DEPARTMENT INDENT & HANDOVER SLIP',
    'docSubTitle'   => 'Central Hospital Store — Material Issue & Handover Record',
    'docBadge'      => $st,
    'docBadgeClass' => $badgeCls,
    'accentColor'   => '#012970',
    'docMeta'       => $meta,
    'infoCols'      => [
        [
            'width' => '38%',
            'label' => 'Requesting Department / Ward',
            'value' => (string) ($indent['department_name'] ?? '-'),
        ],
        [
            'width' => '30%',
            'label' => 'Received By / Remarks',
            'value' => (string) ($issue['received_by_name'] ?? 'Pending Handover'),
            'sub'   => (string) ($indent['remarks'] ?: 'No remarks'),
        ],
    ],
]);
?>

<table class="data-table">
    <thead>
        <tr>
            <th class="center" style="width:30px;">#</th>
            <th>Item Name &amp; Code</th>
            <th style="width:130px;">Preferred Batch / Expiry</th>
            <th class="right" style="width:76px;">Req. Qty</th>
            <th class="right" style="width:76px;">Appr. Qty</th>
            <th class="right" style="width:76px;">Issued Qty</th>
            <th style="width:60px;">UOM</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($lines)): ?>
        <tr><td colspan="7" class="center muted">No items in this indent.</td></tr>
    <?php else: foreach ($lines as $i => $ln): ?>
        <tr>
            <td class="center"><?= $i + 1 ?></td>
            <td>
                <strong><?= esc($ln['item_name'] ?? '') ?></strong>
                <div class="muted"><?= esc($ln['item_code'] ?? '') ?></div>
            </td>
            <td>
                <?= ! empty($ln['batch_no']) ? '<strong>' . esc($ln['batch_no']) . '</strong>' : '<span class="muted">Auto FEFO</span>' ?>
                <?php if (! empty($ln['expiry_date'])): ?><div class="muted">Exp: <?= date('d-m-Y', strtotime($ln['expiry_date'])) ?></div><?php endif; ?>
            </td>
            <td class="right"><?= number_format((float) ($ln['requested_qty'] ?? 0), 2) ?></td>
            <td class="right"><?= number_format((float) ($ln['approved_qty'] ?? 0), 2) ?></td>
            <td class="right"><strong><?= number_format((float) ($ln['issued_qty'] ?? 0), 2) ?></strong></td>
            <td><?= esc($ln['issue_uom'] ?? 'Unit') ?></td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>

<table class="sig-table">
    <tr>
        <td style="width:33%;">
            <div class="sig-line">Indented By</div>
            <div class="muted">(Department / Ward Incharge)</div>
        </td>
        <td style="width:33%;">
            <div class="sig-line">Issued By</div>
            <div class="muted">(Central Store Officer)</div>
        </td>
        <td style="width:34%;">
            <div class="sig-line">Received &amp; Verified By</div>
            <div class="muted">(Name, Signature &amp; Date)</div>
        </td>
    </tr>
</table>
