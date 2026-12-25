<?php
$canEdit = false;
$user = auth()->user();
if ($user) {
    if (method_exists($user, 'can') && $user->can('billing.opd.edit')) {
        $canEdit = true;
    }

    if (! $canEdit && method_exists($user, 'inGroup')) {
        $canEdit = $user->inGroup('OPDEdit');
    }
}
$paymentHistoryRows = $payment_history_rows ?? [];
?>
<?php
$opdStatusCode = (int) ($opd_master[0]->opd_status ?? 0);
$paymentStatusCode = (int) ($opd_master[0]->payment_status ?? 0);
$paidAmountVal = round((float) ($paid_amount ?? 0), 2);
$netPayableVal = round((float) ($opd_master[0]->opd_fee_amount ?? 0), 2);
$pendingAmountVal = max(0.0, round((float) ($pending_amount ?? ($netPayableVal - $paidAmountVal)), 2));
$isPartialPaid = ($paymentStatusCode === 0 && $paidAmountVal > 0 && $pendingAmountVal > 0.009);

$opdStatusBadgeClass = 'bg-warning-subtle text-warning border-warning-subtle';
$opdStatusLabel = 'Payment Pending';
if ($opdStatusCode === 3) {
    $opdStatusBadgeClass = 'bg-danger-subtle text-danger border-danger-subtle';
    $opdStatusLabel = 'Cancelled';
} elseif (($refund_status ?? 0) == 1) {
    $opdStatusBadgeClass = 'bg-info-subtle text-info border-info-subtle';
    $opdStatusLabel = 'Refund Pending';
} elseif ($paymentStatusCode !== 0) {
    $opdStatusBadgeClass = 'bg-success-subtle text-success border-success-subtle';
    $opdStatusLabel = 'Paid';
} elseif ($isPartialPaid) {
    $opdStatusBadgeClass = 'bg-info-subtle text-info border-info-subtle';
    $opdStatusLabel = 'Partially Paid';
}

$rawOpdBookDate = trim((string) ($opd_master[0]->opd_book_date ?? ''));
$formattedOpdBookDate = $rawOpdBookDate;
if ($rawOpdBookDate !== '' && ($bookTs = strtotime($rawOpdBookDate)) !== false) {
    $formattedOpdBookDate = date('d-m-Y h:i A', $bookTs);
}
?>
<section class="content-header mb-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <h1 class="mb-0 fs-4 fw-bold text-primary-emphasis">OPD Invoice</h1>
            <span class="badge border <?= esc($opdStatusBadgeClass) ?> px-2 py-1"><?= esc($opdStatusLabel) ?></span>
        </div>
        <button type="button"
                class="btn btn-outline-primary btn-sm"
                onclick="load_form('<?= base_url('billing/patient/person_record') ?>/<?= esc($opd_master[0]->p_id ?? 0) ?>/0','Patient Record');">
            <i class="bi bi-person-circle me-1"></i>Person Home
        </button>
    </div>
</section>

<section class="invoice card shadow-sm border-0">
    <div class="card-body p-4">
    <form role="form" class="form1">
        <?= csrf_field() ?>
        <div class="row g-3 invoice-info mb-4">
            <div class="col-md-6 invoice-col">
                <div class="p-3 rounded-3 bg-light border h-100">
                    <div class="text-uppercase small fw-bold text-muted mb-2"><i class="bi bi-person-badge me-1 text-primary"></i>Patient Information</div>
                    <address class="mb-0 small lh-lg">
                        <strong class="fs-6 text-dark"><?= esc(strtoupper($opd_master[0]->P_name ?? '')) ?></strong><br>
                        <span class="text-muted"><?= esc($patient_master[0]->p_relative ?? '') ?>:</span> <?= esc($patient_master[0]->p_rname ?? '') ?><br>
                        <span class="text-muted">Gender / Age:</span> <?= esc($patient_master[0]->xgender ?? '') ?> / <?= esc($patient_master[0]->age ?? '') ?><br>
                        <span class="text-muted">Phone:</span> <?= esc($patient_master[0]->mphone1 ?? '') ?>
                    </address>
                </div>
            </div>
            <div class="col-md-6 invoice-col">
                <div class="p-3 rounded-3 bg-light border h-100 small lh-lg">
                    <div class="text-uppercase small fw-bold text-muted mb-2"><i class="bi bi-receipt me-1 text-primary"></i>Invoice &amp; Appointment Details</div>
                    <div><span class="text-muted">OPD ID:</span> <strong class="font-monospace"><?= esc($opd_master[0]->opd_code ?? '') ?></strong></div>
                    <div><span class="text-muted">Patient ID (UHID):</span> <strong class="font-monospace"><?= esc($patient_master[0]->p_code ?? '') ?></strong></div>
                    <div><span class="text-muted">Appointment Date:</span> <strong><?= esc($opd_master[0]->str_apointment_date ?? '') ?></strong></div>
                    <div><span class="text-muted">OPD Book Date:</span> <?= esc($formattedOpdBookDate) ?></div>
                    <?php if (($opd_master[0]->insurance_id ?? 0) > 1 && !empty($insurance)) : ?>
                        <div><span class="text-muted">Insurance Company:</span> <strong><?= esc($insurance[0]->ins_company_name ?? '') ?></strong></div>
                    <?php endif; ?>
                    <input type="hidden" id="oid" name="oid" value="<?= esc($opd_master[0]->opd_id ?? 0) ?>" />
                    <?php if (!empty($opd_master[0]->payment_id)) : ?>
                        <div><span class="text-muted">Payment No.:</span> <strong><?= esc($opd_master[0]->payment_id ?? '') ?></strong></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12 table-responsive">
                <table class="table table-bordered align-middle mb-3">
                    <thead class="table-light">
                        <tr>
                            <th>Appointment Date</th>
                            <th>Doctor</th>
                            <th>Department</th>
                            <th class="text-end">OPD Fee (₹)</th>
                            <th>Fee Type / Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?= esc(MysqlDate_to_str($opd_master[0]->apointment_date ?? '')) ?></td>
                            <td class="fw-semibold">Dr. <?= esc($opd_master[0]->doc_name ?? '') ?></td>
                            <td><?= esc($opd_master[0]->doc_spec ?? '') ?></td>
                            <td class="text-end fw-semibold"><?= esc($opd_master[0]->opd_fee_gross_amount ?? '') ?></td>
                            <td><span class="badge bg-secondary-subtle text-secondary border"><?= esc($opd_master[0]->opd_fee_desc ?? '') ?></span></td>
                        </tr>
                        <?php if (($opd_master[0]->payment_status ?? 0) == 0) : ?>
                            <tr>
                                <td class="text-muted">Any Deduction</td>
                                <td colspan="2">
                                    <input class="form-control form-control-sm" name="input_dis_desc" id="input_dis_desc"
                                        placeholder="Deduction remark" value="<?= esc($opd_master[0]->opd_disc_remark ?? '') ?>" type="text" />
                                </td>
                                <td>
                                    <input style="width: 110px" class="form-control form-control-sm ms-auto text-end" name="input_dis_amt" id="input_dis_amt"
                                        placeholder="Amount" value="<?= esc($opd_master[0]->opd_discount ?? '') ?>" type="text" />
                                </td>
                                <td><button type="button" class="btn btn-primary btn-sm" id="btn_update_ded">Update</button></td>
                            </tr>
                        <?php else : ?>
                            <?php if (!empty($opd_master[0]->opd_discount)) : ?>
                                <tr>
                                    <td class="text-muted">Deduction</td>
                                    <td colspan="2"><?= esc($opd_master[0]->opd_disc_remark ?? '') ?></td>
                                    <td class="text-end text-danger">-<?= esc($opd_master[0]->opd_discount ?? '') ?></td>
                                    <td></td>
                                </tr>
                            <?php endif; ?>
                        <?php endif; ?>
                        <tr class="table-primary">
                            <th colspan="3" class="text-end">Net Payable Amount</th>
                            <th class="text-end fs-6">₹ <?= esc(number_format($netPayableVal, 2, '.', '')) ?></th>
                            <th></th>
                        </tr>
                        <?php if ($paidAmountVal > 0) : ?>
                            <tr>
                                <th colspan="3" class="text-end text-success">Paid So Far</th>
                                <th class="text-end text-success">₹ <?= esc(number_format($paidAmountVal, 2, '.', '')) ?></th>
                                <th></th>
                            </tr>
                            <?php if ($pendingAmountVal > 0.009) : ?>
                                <tr class="table-warning">
                                    <th colspan="3" class="text-end">Balance Due</th>
                                    <th class="text-end fs-6">₹ <?= esc(number_format($pendingAmountVal, 2, '.', '')) ?></th>
                                    <th></th>
                                </tr>
                            <?php endif; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (($opd_master[0]->payment_status ?? 0) == 0 && ($refund_status ?? 0) == 0) : ?>
            <?php $pendingFormatted = number_format($pendingAmountVal, 2, '.', ''); ?>
            <div class="payment_type">
                <div class="jsError text-danger mb-2"></div>
                <div id="payment_type" class="card border shadow-none bg-light-subtle">
                    <div class="card-header bg-white border-bottom py-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <h6 class="mb-0 fw-bold text-primary-emphasis">
                                    <i class="bi bi-wallet2 me-1 text-primary"></i>Collect Payment
                                </h6>
                                <div class="small text-muted">Enter full or partial amount to support split payments (e.g. Cash + UPI/Card).</div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge bg-light text-dark border px-3 py-2">
                                    Net: <strong>₹ <?= esc(number_format($netPayableVal, 2, '.', '')) ?></strong>
                                </span>
                                <?php if ($paidAmountVal > 0) : ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                                        Paid: <strong>₹ <?= esc(number_format($paidAmountVal, 2, '.', '')) ?></strong>
                                    </span>
                                <?php endif; ?>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                                    Balance Due: <strong id="opd_balance_due_display">₹ <?= esc($pendingFormatted) ?></strong>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="card-body pt-3">
                        <input type="hidden" id="opd_pending_amount" value="<?= esc($pendingFormatted) ?>" />
                        <?php if ($pendingAmountVal > 0) : ?>
                            <ul class="nav nav-pills mb-3 gap-2" id="opdPaymentTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active fw-semibold" id="tab-pay-cash" data-bs-toggle="pill" data-bs-target="#pane-pay-cash" type="button" role="tab" aria-controls="pane-pay-cash" aria-selected="true">
                                        <i class="bi bi-cash-stack me-1"></i>Cash
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold" id="tab-pay-bank" data-bs-toggle="pill" data-bs-target="#pane-pay-bank" type="button" role="tab" aria-controls="pane-pay-bank" aria-selected="false">
                                        <i class="bi bi-credit-card-2-front me-1"></i>Credit / Debit Card / UPI / Online
                                    </button>
                                </li>
                                <?php if (($opd_master[0]->insurance_id ?? 0) > 0) : ?>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link fw-semibold" id="tab-pay-org" data-bs-toggle="pill" data-bs-target="#pane-pay-org" type="button" role="tab" aria-controls="pane-pay-org" aria-selected="false">
                                            <i class="bi bi-building-check me-1"></i>Credit to Organization
                                        </button>
                                    </li>
                                <?php endif; ?>
                            </ul>

                            <div class="tab-content" id="opdPaymentTabContent">
                                <div class="tab-pane fade show active" id="pane-pay-cash" role="tabpanel" aria-labelledby="tab-pay-cash">
                                    <div class="p-3 bg-white border rounded-3">
                                        <div class="row g-3 align-items-end">
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold" for="input_cash_amount">Cash Amount to Receive (₹)</label>
                                                <div class="input-group">
                                                    <span class="input-group-text fw-bold">₹</span>
                                                    <input type="number" step="0.01" min="0.01" max="<?= esc($pendingFormatted) ?>"
                                                           class="form-control fw-bold" id="input_cash_amount" name="input_cash_amount"
                                                           value="<?= esc($pendingFormatted) ?>" autocomplete="off" />
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small fw-semibold d-block">After This Payment</label>
                                                <div id="cash_remaining_badge" class="form-control bg-success-subtle text-success border-success-subtle fw-semibold text-center">
                                                    Full Settlement (₹ 0.00 left)
                                                </div>
                                            </div>
                                            <div class="col-md-5">
                                                <button type="button" class="btn btn-success w-100 fw-semibold" id="btn_update1">
                                                    <i class="bi bi-cash-coin me-1"></i>Receive ₹ <span id="btn_cash_amt_label"><?= esc($pendingFormatted) ?></span> Cash
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="pane-pay-bank" role="tabpanel" aria-labelledby="tab-pay-bank">
                                    <div class="p-3 bg-white border rounded-3">
                                        <div class="row g-3 align-items-end">
                                            <div class="col-md-3">
                                                <label class="form-label small fw-semibold" for="input_bank_amount">Amount to Receive (₹)</label>
                                                <div class="input-group">
                                                    <span class="input-group-text fw-bold">₹</span>
                                                    <input type="number" step="0.01" min="0.01" max="<?= esc($pendingFormatted) ?>"
                                                           class="form-control fw-bold" id="input_bank_amount" name="input_bank_amount"
                                                           value="<?= esc($pendingFormatted) ?>" autocomplete="off" />
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small fw-semibold" for="cbo_pay_type">Payment By</label>
                                                <select class="form-select" name="cbo_pay_type" id="cbo_pay_type">
                                                    <?php foreach ($bank_data as $row) : ?>
                                                        <option value="<?= esc($row->id ?? '') ?>"><?= esc($row->pay_type ?? '') ?> [<?= esc($row->bank_name ?? '') ?>]</option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small fw-semibold" for="input_card_tran">Tran. ID / Ref.</label>
                                                <input class="form-control" id="input_card_tran" placeholder="Card / UPI Ref (3-15 chars)" type="text" autocomplete="off">
                                            </div>
                                            <div class="col-md-3">
                                                <button type="button" class="btn btn-primary w-100 fw-semibold" id="btn_update2">
                                                    <i class="bi bi-check2-circle me-1"></i>Receive ₹ <span id="btn_bank_amt_label"><?= esc($pendingFormatted) ?></span>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="mt-2 small" id="bank_remaining_hint">
                                            <span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>Full settlement (₹ 0.00 remaining)</span>
                                        </div>
                                    </div>
                                </div>

                                <?php if (($opd_master[0]->insurance_id ?? 0) > 0) : ?>
                                    <div class="tab-pane fade" id="pane-pay-org" role="tabpanel" aria-labelledby="tab-pay-org">
                                        <div class="p-3 bg-white border rounded-3">
                                            <?php foreach ($case_master as $row) : ?>
                                                <div class="row g-3 align-items-end">
                                                    <div class="col-md-4">
                                                        <label class="form-label small fw-semibold">Case ID</label>
                                                        <input class="form-control" id="input_case_id" placeholder="Claim ID" type="text"
                                                            value="<?= esc($row->case_id_code ?? '') ?>" autocomplete="off" readonly>
                                                        <input type="hidden" id="hidden_case_id" value="<?= esc($row->id ?? '') ?>">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <button type="button" class="btn btn-primary w-100 fw-semibold" id="btn_update4">
                                                            <i class="bi bi-building-check me-1"></i>Confirm Credit to Organization
                                                        </button>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else : ?>
                            <div class="p-3 bg-white border rounded-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <span class="fw-semibold text-muted">Zero Payable Amount (₹ 0.00)</span>
                                <button id="btn_update0" type="button" class="btn btn-primary fw-semibold">
                                    <i class="bi bi-check2-circle me-1"></i>Confirm With Zero Amount
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php else : ?>
            <div class="row no-print align-items-center g-2">
                <div class="col-lg-8 d-flex flex-wrap gap-2">
                    <a href="<?= base_url('opd_print/invoice_print_pdf') ?>/<?= esc($opd_master[0]->opd_id ?? 0) ?>" target="_blank" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i>Print Invoice</a>
                    <a href="<?= base_url('opd_print/opd_PDF_print') ?>/<?= esc($opd_master[0]->opd_id ?? 0) ?>" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-medical me-1"></i>Print OPD Head (Letterhead)</a>
                    <a href="<?= base_url('opd_print/opd_blank_print') ?>/<?= esc($opd_master[0]->opd_id ?? 0) ?>" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-text me-1"></i>Print OPD Head (Blank)</a>
                    <a href="<?= base_url('opd_print/opd_Cont_print') ?>/<?= esc($opd_master[0]->opd_id ?? 0) ?>" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-files me-1"></i>Print Cont. Paper</a>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <?php if (($refund_status ?? 0) == 1) : ?>
                        <span class="badge bg-info-subtle text-info border border-info-subtle px-3 py-2">Payment Refund Status: Pending</span>
                    <?php elseif (($opd_master[0]->opd_status ?? 0) == 3) : ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 fs-6">Status: Cancelled</span>
                    <?php else : ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                            <i class="bi bi-check-circle-fill me-1"></i>Payment Method: <?= esc($opd_master[0]->payment_mode_desc ?? '') ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <hr />
        <div class="row g-3">
            <div class="col-12">
                <h5 class="mb-2">Payment History</h5>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Mode</th>
                                <th class="text-end">Amount</th>
                                <th>Remark</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($paymentHistoryRows)) : ?>
                                <?php foreach ($paymentHistoryRows as $historyRow) : ?>
                                    <?php
                                    $isRefund = (int) ($historyRow->credit_debit ?? 0) === 1;
                                    $historyDate = trim((string) ($historyRow->payment_date ?? ''));
                                    if ($historyDate === '') {
                                        $historyDate = trim((string) ($historyRow->insert_time ?? ''));
                                    }
                                    ?>
                                    <tr>
                                        <td><?= esc($historyDate) ?></td>
                                        <td><?= $isRefund ? '<span class="text-danger">Refund</span>' : '<span class="text-success">Received</span>' ?></td>
                                        <td><?= esc($historyRow->payment_mode_str ?? '') ?></td>
                                        <td class="text-end"><?= esc(number_format((float) ($historyRow->amount ?? 0), 2, '.', '')) ?></td>
                                        <td><?= esc($historyRow->remark ?? '') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No payment history entries.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php if ($canEdit && ((int) ($opd_master[0]->opd_status ?? 0) === 1 || (int) ($opd_master[0]->opd_status ?? 0) === 2)) : ?>
            <hr />
            <div class="row g-3">
                <?php if ((int) ($opd_master[0]->opd_status ?? 0) === 1) : ?>
                    <div class="col-md-6">
                        <input class="form-control" name="input_remark" id="input_remark" placeholder="Remark" type="text" />
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-primary" id="btn_cancel_opd">Cancel OPD</button>
                    </div>
                <?php endif; ?>
                <div class="col-md-4">
                    <?php if (count($case_master ?? []) > 0 && (int) ($opd_master[0]->payment_mode ?? 0) !== 4) : ?>
                        <input type="hidden" id="hid_org_id" name="hid_org_id" value="<?= esc($case_master[0]->id ?? '') ?>">
                        <button type="button" class="btn btn-success" id="btn_cr_org">
                            <i class="bi bi-building-check me-1"></i>Credit To Org. [<?= esc($case_master[0]->case_id_code ?? '') ?>]
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php
                $appointmentDateRaw = (string) ($opd_master[0]->apointment_date ?? '');
                $appointmentTimestamp = $appointmentDateRaw !== '' ? strtotime($appointmentDateRaw) : false;
                $appointmentDateValue = $appointmentTimestamp !== false ? date('Y-m-d', $appointmentTimestamp) : '';
                $appointmentDateDisplay = $appointmentTimestamp !== false ? date('d/m/Y', $appointmentTimestamp) : '';
            ?>
            <div class="row g-3 mt-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Change Doctor</label>
                    <select class="form-select" id="doc_name_id" name="doc_name_id">
                        <?php foreach ($doc_spec_l as $row) : ?>
                            <option value="<?= esc($row->id ?? '') ?>" <?= combo_checked($row->id ?? '', $opd_master[0]->doc_id ?? '') ?>><?= esc($row->p_fname ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Appointment Date <span class="text-muted fw-normal">(<?= esc($appointmentDateDisplay) ?>)</span></label>
                    <input class="form-control" id="datepicker_opddate" name="datepicker_opddate" type="date" value="<?= esc($appointmentDateValue) ?>" />
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">OPD Fee <span class="text-muted fw-normal">(<?= esc($opd_master[0]->opd_fee_gross_amount ?? '') ?> / <?= esc($opd_master[0]->opd_fee_amount ?? '') ?>)</span></label>
                    <input class="form-control" name="input_opd_fee_amt" id="input_opd_fee_amt" placeholder="Amount" value="<?= esc($opd_master[0]->opd_fee_gross_amount ?? '') ?>" type="text" />
                </div>
                <div class="col-md-3">
                    <button type="button" class="btn btn-primary text-nowrap w-100" id="update_doc_date">
                        <i class="bi bi-check2-circle me-1"></i>Update Doctor &amp; Date
                    </button>
                </div>
            </div>
            <div class="row g-3 mt-2">
                <div class="col-md-3">
                    <?php if (((int) ($opd_master[0]->payment_mode ?? 0) === 4)) : ?>
                        <button type="button" class="btn btn-primary" id="update_opd_payment_mode_change">Reverse to Cash</button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </form>
    </div>
</section>

<div class="clearfix"></div>
<input type="hidden" id="spid" value="<?= date('dmyHis') . rand(10000, 99999) ?>" />

<script>
    (function() {
        function enable_btn() {
            $('#btn_update1').prop('disabled', false);
            $('#btn_update2').prop('disabled', false);
        }

        function getCsrfPair() {
            var input = document.querySelector('input[name="<?= csrf_token() ?>"]');
            if (!input) {
                return { name: '<?= csrf_token() ?>', value: '<?= csrf_hash() ?>' };
            }
            return { name: input.getAttribute('name'), value: input.value };
        }

        function updateCsrf(data) {
            if (!data || !data.csrfName || !data.csrfHash) {
                return;
            }
            var input = document.querySelector('input[name="' + data.csrfName + '"]');
            if (input) {
                input.value = data.csrfHash;
            }
        }

        function getInvoiceIdOrWarn() {
            var raw = $('#oid').val();
            var invoiceId = parseInt(raw, 10);
            if (!Number.isFinite(invoiceId) || invoiceId <= 0) {
                console.error('Invalid OPD invoice id', { raw: raw });
                if (typeof notify === 'function') {
                    notify('error', 'Please Attention', 'Invalid invoice id. Please reload and try again.');
                } else {
                    $('div.jsError').html('Invalid invoice id. Please reload and try again.');
                }
                return null;
            }
            return invoiceId;
        }

        function reloadCurrentInvoice() {
            var oid = getInvoiceIdOrWarn();
            if (oid === null) {
                return;
            }
            load_form('<?= base_url('Opd/invoice') ?>/' + oid);
        }

        $('#btn_update0').off('click.opdInvoice').on('click.opdInvoice', function() {
            $('#btn_update1').prop('disabled', true);
            $('#btn_update2').prop('disabled', true);
            var csrf = getCsrfPair();
            var spid = $('#spid').val();
            var oid = getInvoiceIdOrWarn();
            if (oid === null) {
                setTimeout(enable_btn, 500);
                return;
            }

            if (confirm('Are you sure process this invoice')) {
                $.post('<?= base_url('Opd/confirm_payment') ?>', {
                    "mode": "0",
                    "oid": oid,
                    "spid": spid,
                    [csrf.name]: csrf.value
                }, function(data) {
                    updateCsrf(data);
                    if (data.update == 0) {
                        $('div.jsError').html(data.error_text);
                    } else {
                        reloadCurrentInvoice();
                    }
                }, 'json');
            } else {
                setTimeout(enable_btn, 5000);
            }
        });

        function parsePendingAmount() {
            var val = parseFloat($('#opd_pending_amount').val());
            return Number.isFinite(val) && val > 0 ? val : 0;
        }

        function syncCashAmountPreview() {
            var pending = parsePendingAmount();
            var entered = parseFloat($('#input_cash_amount').val());
            var $label = $('#btn_cash_amt_label');
            var $badge = $('#cash_remaining_badge');

            if (!Number.isFinite(entered) || entered <= 0) {
                $label.text('0.00');
                $badge.attr('class', 'form-control bg-danger-subtle text-danger border-danger-subtle fw-semibold text-center')
                    .text('Enter valid amount');
                return;
            }

            $label.text(entered.toFixed(2));
            var rem = Math.round((pending - entered) * 100) / 100;
            if (rem < -0.009) {
                $badge.attr('class', 'form-control bg-danger-subtle text-danger border-danger-subtle fw-semibold text-center')
                    .text('Exceeds due (₹ ' + pending.toFixed(2) + ')');
            } else if (rem <= 0.009) {
                $badge.attr('class', 'form-control bg-success-subtle text-success border-success-subtle fw-semibold text-center')
                    .text('Full Settlement (₹ 0.00 left)');
            } else {
                $badge.attr('class', 'form-control bg-warning-subtle text-warning-emphasis border-warning-subtle fw-semibold text-center')
                    .text('Partial · ₹ ' + rem.toFixed(2) + ' left');
            }
        }

        function syncBankAmountPreview() {
            var pending = parsePendingAmount();
            var entered = parseFloat($('#input_bank_amount').val());
            var $label = $('#btn_bank_amt_label');
            var $hint = $('#bank_remaining_hint');

            if (!Number.isFinite(entered) || entered <= 0) {
                $label.text('0.00');
                $hint.html('<span class="text-danger fw-semibold"><i class="bi bi-exclamation-circle me-1"></i>Enter a valid amount greater than ₹ 0.00</span>');
                return;
            }

            $label.text(entered.toFixed(2));
            var rem = Math.round((pending - entered) * 100) / 100;
            if (rem < -0.009) {
                $hint.html('<span class="text-danger fw-semibold"><i class="bi bi-exclamation-circle me-1"></i>Amount exceeds pending balance (₹ ' + pending.toFixed(2) + ')</span>');
            } else if (rem <= 0.009) {
                $hint.html('<span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>Full settlement (₹ 0.00 remaining)</span>');
            } else {
                $hint.html('<span class="text-warning-emphasis fw-semibold"><i class="bi bi-info-circle me-1"></i>Partial payment — ₹ ' + rem.toFixed(2) + ' will remain due after this payment</span>');
            }
        }

        $('#input_cash_amount').off('input.opdInvoice change.opdInvoice').on('input.opdInvoice change.opdInvoice', syncCashAmountPreview);
        $('#input_bank_amount').off('input.opdInvoice change.opdInvoice').on('input.opdInvoice change.opdInvoice', syncBankAmountPreview);
        syncCashAmountPreview();
        syncBankAmountPreview();

        $('#btn_update1').off('click.opdInvoice').on('click.opdInvoice', function() {
            var csrf = getCsrfPair();
            var spid = $('#spid').val();
            var oid = getInvoiceIdOrWarn();
            if (oid === null) {
                return;
            }

            var pending = parsePendingAmount();
            var payAmount = parseFloat($('#input_cash_amount').val());
            if (!Number.isFinite(payAmount) || payAmount <= 0) {
                if (typeof notify === 'function') {
                    notify('warning', 'Please Attention', 'Please enter a valid Cash amount greater than 0.');
                }
                $('#input_cash_amount').focus();
                return;
            }
            if (payAmount > pending + 0.009) {
                if (typeof notify === 'function') {
                    notify('warning', 'Please Attention', 'Cash amount (₹ ' + payAmount.toFixed(2) + ') cannot exceed pending balance (₹ ' + pending.toFixed(2) + ').');
                }
                $('#input_cash_amount').focus();
                return;
            }

            var rem = Math.max(0, Math.round((pending - payAmount) * 100) / 100);
            var confirmMsg = rem > 0.009
                ? ('Confirm receiving PARTIAL Cash of ₹ ' + payAmount.toFixed(2) + '? (Remaining balance: ₹ ' + rem.toFixed(2) + ')')
                : ('Confirm receiving FULL Cash of ₹ ' + payAmount.toFixed(2) + '?');

            if (confirm(confirmMsg)) {
                $('#btn_update1').prop('disabled', true);
                $('#btn_update2').prop('disabled', true);
                $.post('<?= base_url('Opd/confirm_payment') ?>', {
                    "mode": "1",
                    "oid": oid,
                    "pay_amount": payAmount.toFixed(2),
                    "spid": spid,
                    [csrf.name]: csrf.value
                }, function(data) {
                    updateCsrf(data);
                    if (data.update == 0) {
                        if (typeof notify === 'function') {
                            notify('error', 'Please Attention', data.error_text || 'Unable to process cash payment.');
                        } else {
                            $('div.jsError').html(data.error_text);
                        }
                        enable_btn();
                    } else {
                        if (typeof notify === 'function' && data.showcontent) {
                            notify('success', 'Payment Recorded', data.showcontent);
                        }
                        reloadCurrentInvoice();
                    }
                }, 'json').fail(function() {
                    enable_btn();
                });
            }
        });

        $('#btn_update2').off('click.opdInvoice').on('click.opdInvoice', function() {
            var csrf = getCsrfPair();
            var spid = $('#spid').val();
            var oid = getInvoiceIdOrWarn();
            if (oid === null) {
                return;
            }

            var pending = parsePendingAmount();
            var payAmount = parseFloat($('#input_bank_amount').val());
            if (!Number.isFinite(payAmount) || payAmount <= 0) {
                if (typeof notify === 'function') {
                    notify('warning', 'Please Attention', 'Please enter a valid Bank/Online amount greater than 0.');
                }
                $('#input_bank_amount').focus();
                return;
            }
            if (payAmount > pending + 0.009) {
                if (typeof notify === 'function') {
                    notify('warning', 'Please Attention', 'Amount (₹ ' + payAmount.toFixed(2) + ') cannot exceed pending balance (₹ ' + pending.toFixed(2) + ').');
                }
                $('#input_bank_amount').focus();
                return;
            }

            var rem = Math.max(0, Math.round((pending - payAmount) * 100) / 100);
            var confirmMsg = rem > 0.009
                ? ('Confirm receiving PARTIAL Bank/Online payment of ₹ ' + payAmount.toFixed(2) + '? (Remaining balance: ₹ ' + rem.toFixed(2) + ')')
                : ('Confirm receiving FULL Bank/Online payment of ₹ ' + payAmount.toFixed(2) + '?');

            if (confirm(confirmMsg)) {
                $('#btn_update1').prop('disabled', true);
                $('#btn_update2').prop('disabled', true);
                $.post('<?= base_url('Opd/confirm_payment') ?>', {
                    "mode": "2",
                    "oid": oid,
                    "pay_amount": payAmount.toFixed(2),
                    "cbo_pay_type": $('#cbo_pay_type').val(),
                    "input_card_tran": $('#input_card_tran').val(),
                    "spid": spid,
                    [csrf.name]: csrf.value
                }, function(data) {
                    updateCsrf(data);
                    if (data.update == 0) {
                        if (typeof notify === 'function') {
                            notify('error', 'Please Attention', data.error_text);
                        }
                        enable_btn();
                    } else {
                        if (typeof notify === 'function' && data.showcontent) {
                            notify('success', 'Payment Recorded', data.showcontent);
                        }
                        reloadCurrentInvoice();
                    }
                }, 'json').fail(function() {
                    enable_btn();
                });
            }
        });

        $('#btn_update4').off('click.opdInvoice').on('click.opdInvoice', function() {
            var csrf = getCsrfPair();
            var oid = getInvoiceIdOrWarn();
            if (oid === null) {
                return;
            }
            $.post('<?= base_url('Opd/confirm_payment') ?>', {
                "mode": "4",
                "oid": oid,
                "case_id": $('#hidden_case_id').val(),
                [csrf.name]: csrf.value
            }, function(data) {
                updateCsrf(data);
                if (data.update == 0) {
                    $('div.jsError').html(data.error_text);
                } else {
                    reloadCurrentInvoice();
                }
            }, 'json');
        });

        $('#btn_update_ded').off('click.opdInvoice').on('click.opdInvoice', function() {
            var csrf = getCsrfPair();
            var oid = getInvoiceIdOrWarn();
            if (oid === null) {
                return;
            }
            if (confirm('Are you sure process this invoice')) {
                $.post('<?= base_url('Opd/opd_discount_update') ?>/' + oid, {
                    "oid": oid,
                    "input_dis_desc": $('#input_dis_desc').val(),
                    "input_dis_amt": $('#input_dis_amt').val(),
                    [csrf.name]: csrf.value
                }, function() {
                    reloadCurrentInvoice();
                });
            }
        });

        $('#btn_cancel_opd').off('click.opdInvoice').on('click.opdInvoice', function() {
            var csrf = getCsrfPair();
            var oid = getInvoiceIdOrWarn();
            if (oid === null) {
                return;
            }
            if (confirm('Are you sure process this invoice')) {
                $.post('<?= base_url('Opd/opd_cancel') ?>/' + oid, {
                    "oid": oid,
                    "input_remark": $('#input_remark').val(),
                    [csrf.name]: csrf.value
                }, function(data) {
                    updateCsrf(data);
                    reloadCurrentInvoice();
                });
            }
        });

        $('#btn_cr_org').off('click.opdInvoice').on('click.opdInvoice', function() {
            var $btn = $(this);
            var csrf = getCsrfPair();
            var oid = getInvoiceIdOrWarn();
            var orgId = ($('#hid_org_id').val() || '').trim();
            if (oid === null || !orgId) {
                return;
            }
            if (confirm('Convert this OPD invoice to Organization Credit? If cash/bank amount was received, a Return Payment entry will be posted automatically.')) {
                $btn.prop('disabled', true);
                $.post('<?= base_url('Opd/opd_crorg') ?>/' + oid + '/' + orgId, {
                    "oid": oid,
                    "org_code_id": orgId,
                    "input_remark": $('#input_remark').val() || '',
                    [csrf.name]: csrf.value
                }, function(data) {
                    updateCsrf(data);
                    $btn.prop('disabled', false);
                    if (data && Number(data.update) === 1) {
                        if (typeof notify === 'function') {
                            notify('success', 'Credit To Org.', data.showcontent || 'Converted to Org. Credit.');
                        }
                        reloadCurrentInvoice();
                    } else {
                        var err = (data && data.error_text) ? data.error_text : 'Unable to convert OPD to Org. Credit.';
                        if (typeof notify === 'function') {
                            notify('error', 'Please Attention', err);
                        } else {
                            $('div.jsError').html(err);
                            alert(err);
                        }
                    }
                }, 'json').fail(function(xhr) {
                    $btn.prop('disabled', false);
                    var err = 'Request failed (' + (xhr.status || 'error') + '). Please retry.';
                    if (typeof notify === 'function') {
                        notify('error', 'Please Attention', err);
                    } else {
                        alert(err);
                    }
                });
            }
        });

        $('#update_doc_date').off('click.opdInvoice').on('click.opdInvoice', function() {
            var csrf = getCsrfPair();
            var oid = getInvoiceIdOrWarn();
            if (oid === null) {
                return;
            }
            if (confirm('Are you sure process this invoice')) {
                $.post('<?= base_url('Opd/update_doc_date') ?>/' + oid, {
                    "oid": oid,
                    "doc_name_id": $('#doc_name_id').val(),
                    "opd_fee_amt": $('#input_opd_fee_amt').val(),
                    "datepicker_opddate": $('#datepicker_opddate').val(),
                    [csrf.name]: csrf.value
                }, function(data) {
                    updateCsrf(data);
                    if (data && data.update == 0) {
                        if (typeof notify === 'function') {
                            notify('error', 'Please Attention', data.error_text || 'Unable to update OPD invoice details.');
                        } else {
                            $('div.jsError').html(data.error_text || 'Unable to update OPD invoice details.');
                        }
                        return;
                    }
                    reloadCurrentInvoice();
                }, 'json');
            }
        });
    })();
</script>
