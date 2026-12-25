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
                            <th class="text-end fs-6">₹ <?= esc($opd_master[0]->opd_fee_amount ?? '') ?></th>
                            <th></th>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (($opd_master[0]->payment_status ?? 0) == 0 && ($refund_status ?? 0) == 0) : ?>
            <div class="payment_type">
                <div class="jsError text-danger"></div>
                <div id="payment_type" class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Payment Mode</label>
                            <div class="accordion" id="accordionPayment">
                                <?php if (($pending_amount ?? 0) > 0) : ?>
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="headingCash">
                                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCash" aria-expanded="true" aria-controls="collapseCash">
                                                Cash
                                            </button>
                                        </h2>
                                        <div id="collapseCash" class="accordion-collapse collapse show" aria-labelledby="headingCash" data-bs-parent="#accordionPayment">
                                            <div class="accordion-body">
                                                <button type="button" class="btn btn-primary" id="btn_update1">Confirm Cash Received and Print Receipt</button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="headingCard">
                                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCard" aria-expanded="false" aria-controls="collapseCard">
                                                Credit / Debit Card / UPI / Online
                                            </button>
                                        </h2>
                                        <div id="collapseCard" class="accordion-collapse collapse" aria-labelledby="headingCard" data-bs-parent="#accordionPayment">
                                            <div class="accordion-body">
                                                <div class="row g-3 align-items-end">
                                                    <div class="col-md-4">
                                                        <div class="form-group">
                                                            <label class="form-label small fw-semibold">Payment By</label>
                                                            <select class="form-select" name="cbo_pay_type" id="cbo_pay_type">
                                                                <?php foreach ($bank_data as $row) : ?>
                                                                    <option value="<?= esc($row->id ?? '') ?>"><?= esc($row->pay_type ?? '') ?> [<?= esc($row->bank_name ?? '') ?>]</option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="form-group">
                                                            <label class="form-label small fw-semibold">Tran. ID / Ref.</label>
                                                            <input class="form-control" id="input_card_tran" placeholder="Card / UPI Tran. ID" type="text" autocomplete="off">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="form-group">
                                                            <label class="form-label small fw-semibold d-block">Confirm Bank / Online Payment</label>
                                                            <button type="button" class="btn btn-primary w-100" id="btn_update2">
                                                                <i class="bi bi-check2-circle me-1"></i>Confirm Payment
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php elseif (($pending_amount ?? 0) == 0) : ?>
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="headingZero">
                                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseZero" aria-expanded="true" aria-controls="collapseZero">
                                                Zero Amount
                                            </button>
                                        </h2>
                                        <div id="collapseZero" class="accordion-collapse collapse show" aria-labelledby="headingZero" data-bs-parent="#accordionPayment">
                                            <div class="accordion-body">
                                                <button id="btn_update0" type="button" class="btn btn-primary">Confirm With Zero Amount</button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if (($opd_master[0]->insurance_id ?? 0) > 0) : ?>
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="headingOrg">
                                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOrg" aria-expanded="false" aria-controls="collapseOrg">
                                                Credit to Organization
                                            </button>
                                        </h2>
                                        <div id="collapseOrg" class="accordion-collapse collapse" aria-labelledby="headingOrg" data-bs-parent="#accordionPayment">
                                            <div class="accordion-body">
                                                <?php foreach ($case_master as $row) : ?>
                                                    <div class="row">
                                                        <div class="col-md-3">
                                                            <div class="form-group">
                                                                <label>Case ID</label>
                                                                <input class="form-control" id="input_case_id" placeholder="Claim ID" type="text"
                                                                    value="<?= esc($row->case_id_code ?? '') ?>" autocomplete="off" readonly>
                                                                <input type="hidden" id="hidden_case_id" value="<?= esc($row->id ?? '') ?>">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <div class="form-group">
                                                                <label>Credit Confirm</label>
                                                                <button type="button" class="btn btn-primary" id="btn_update4">Click here to Confirm</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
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

        $('#btn_update1').off('click.opdInvoice').on('click.opdInvoice', function() {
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
                    "mode": "1",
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

        $('#btn_update2').off('click.opdInvoice').on('click.opdInvoice', function() {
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
                    "mode": "2",
                    "oid": oid,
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
                        setTimeout(enable_btn, 5000);
                    } else {
                        reloadCurrentInvoice();
                    }
                }, 'json');
            } else {
                setTimeout(enable_btn, 5000);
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
