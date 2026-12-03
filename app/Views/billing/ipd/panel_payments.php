<?php
$paymentsList = is_array($payments ?? null) ? $payments : [];
$totalPayments = 0.0;
foreach ($paymentsList as $pRow) {
    $totalPayments += (float) ($pRow->amount ?? 0);
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">
            <?= count($paymentsList) ?> Transaction<?= count($paymentsList) === 1 ? '' : 's' ?>
        </span>
        <span class="small text-muted">IPD: <strong><?= esc($ipd_info->ipd_code ?? '') ?></strong></span>
    </div>
    <div class="fw-bold text-success">
        Total Paid: ₹<?= number_format($totalPayments, 2) ?>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-hover table-sm align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th style="width: 44px">#</th>
                <th style="width: 90px">Receipt ID</th>
                <th>Date &amp; Time</th>
                <th>Mode</th>
                <th class="text-end">Amount (₹)</th>
                <th class="text-end" style="width: 110px">Receipt</th>
            </tr>
        </thead>
        <tbody>
            <?php if (! empty($paymentsList)) : ?>
                <?php $srNo = 1; ?>
                <?php foreach ($paymentsList as $row) : ?>
                    <?php
                    $amt = (float) ($row->amount ?? 0);
                    $isRefund = $amt < 0;
                    ?>
                    <tr>
                        <td class="text-muted"><?= $srNo++ ?></td>
                        <td><span class="font-monospace fw-semibold">#<?= esc($row->id ?? '') ?></span></td>
                        <td><?= esc($row->pay_date_str ?? '') ?></td>
                        <td>
                            <span class="badge <?= $isRefund ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-light text-dark border' ?>">
                                <?= esc($row->pay_mode ?? 'Cash') ?>
                            </span>
                        </td>
                        <td class="text-end fw-semibold <?= $isRefund ? 'text-danger' : 'text-success' ?>">
                            ₹<?= number_format($amt, 2) ?>
                        </td>
                        <td class="text-end">
                            <a href="<?= site_url('billing/ipd/payment/pdf-receipt/' . (int)($ipd_info->id ?? 0) . '/' . (int)($row->id ?? 0)) ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" title="Print Receipt">
                                <i class="bi bi-printer me-1"></i>Print
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                        <i class="bi bi-receipt d-block fs-4 mb-1 opacity-50"></i>
                        No payments recorded yet for this IPD admission.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
