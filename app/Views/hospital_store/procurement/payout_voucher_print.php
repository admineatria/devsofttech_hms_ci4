<?php
$st = strtoupper((string) ($payout['status'] ?? 'REQUESTED'));
echo view('hospital_store/_pdf_header', [
    'hospital'      => $hospital ?? [],
    'docTitle'      => 'SUPPLIER PAYMENT VOUCHER',
    'docSubTitle'   => 'Accounts & Finance — Hospital Store Settlement',
    'docBadge'      => $st,
    'docBadgeClass' => $st === 'PAID' ? 'pill-green' : ($st === 'REJECTED' ? 'pill-red' : 'pill-amber'),
    'accentColor'   => '#012970',
    'docMeta'       => [
        ['label' => 'Voucher No', 'value' => (string) ($payout['payout_no'] ?? '-')],
        ['label' => 'Date', 'value' => ! empty($payout['paid_at']) ? date('d-m-Y H:i', strtotime($payout['paid_at'])) : date('d-m-Y H:i', strtotime((string) ($payout['requested_at'] ?? 'now')))],
        ['label' => 'Payment Mode', 'value' => (string) ($payout['payment_mode'] ?? 'Cash')],
    ],
    'infoCols'      => [
        [
            'width' => '38%',
            'label' => 'Payee (Supplier)',
            'value' => (string) ($payout['supplier_name'] ?? '-'),
            'sub'   => 'GSTIN: ' . ($payout['supplier_gst'] ?: 'N/A') . ' | Ph: ' . ($payout['supplier_phone'] ?: '-'),
        ],
        [
            'width' => '30%',
            'label' => 'Invoice / GRN Reference',
            'value' => (string) ($payout['supplier_invoice_no'] ?: ($payout['grn_no'] ?: 'General Settlement')),
            'sub'   => 'UTR / Cheque / Ref: ' . ($payout['payment_ref'] ?: '-'),
        ],
    ],
]);
?>

<table class="data-table">
    <thead>
        <tr>
            <th>Particulars</th>
            <th class="right" style="width:120px;">Requested (₹)</th>
            <th class="right" style="width:120px;">Paid Amount (₹)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>
                <strong>Hospital Store Supplier Settlement</strong>
                <?php if (! empty($payout['remarks'])): ?><div class="muted">Store Note: <?= esc($payout['remarks']) ?></div><?php endif; ?>
                <?php if (! empty($payout['accounts_remarks'])): ?><div class="muted">Accounts Note: <?= esc($payout['accounts_remarks']) ?></div><?php endif; ?>
            </td>
            <td class="right">₹<?= number_format((float) ($payout['requested_amount'] ?? 0), 2) ?></td>
            <td class="right"><strong>₹<?= number_format((float) (($payout['paid_amount'] ?? 0) > 0 ? $payout['paid_amount'] : ($payout['requested_amount'] ?? 0)), 2) ?></strong></td>
        </tr>
    </tbody>
</table>

<table class="sig-table">
    <tr>
        <td style="width:33%;">
            <div class="sig-line">Prepared By (Store)</div>
            <div class="muted"><?= esc($payout['requested_by_name'] ?: '-') ?></div>
        </td>
        <td style="width:33%;">
            <div class="sig-line">Authorized &amp; Paid By (Accounts)</div>
            <div class="muted"><?= esc($payout['paid_by_name'] ?: ($payout['approved_by_name'] ?: '-')) ?></div>
        </td>
        <td style="width:34%;">
            <div class="sig-line">Receiver / Supplier Signature</div>
            <div class="muted">Received Above Amount</div>
        </td>
    </tr>
</table>
