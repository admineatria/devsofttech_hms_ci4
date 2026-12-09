<?php
$ipd = $ipd_info ?? null;
$person = $person_info ?? null;
$insurance = $insurance ?? [];
$age = '';
if ($person) {
    $age = get_age_1($person->dob ?? null, $person->age ?? '', $person->age_in_month ?? '', $person->estimate_dob ?? '');
}
$discountTotal = 0.0;
$extraCharge = 0.0;
if ($ipd) {
    $discountTotal = (float) ($ipd->Discount ?? 0) + (float) ($ipd->Discount2 ?? 0) + (float) ($ipd->Discount3 ?? 0);
    $extraCharge = (float) ($ipd->chargeamount1 ?? 0) + (float) ($ipd->chargeamount2 ?? 0);
}
$billTotals = is_array($bill_totals ?? null) ? $bill_totals : [];
$hasGrossTotal = array_key_exists('gross', $billTotals);
$hasNetTotal = array_key_exists('net', $billTotals);
$hasPaidTotal = array_key_exists('paid', $billTotals);
$hasBalanceTotal = array_key_exists('balance', $billTotals);
$paidTotal = $hasPaidTotal ? (float) ($billTotals['paid'] ?? 0) : (float) ($ipd->total_paid_amount ?? 0);
$balanceTotal = $hasBalanceTotal ? (float) ($billTotals['balance'] ?? 0) : (float) ($ipd->balance_amount ?? 0);
$showPrintActions = (bool) ($show_print_actions ?? true);
$canPrintBill = (bool) ($can_print_bill ?? false);
$showPaymentDetails = (bool) ($show_payment_details ?? true);
$grossAmount = $hasGrossTotal ? (float) ($billTotals['gross'] ?? 0) : (float) ($ipd->gross_amount ?? 0);
$netAmount = $hasNetTotal ? (float) ($billTotals['net'] ?? 0) : (float) ($ipd->net_amount ?? 0);
$balanceAmount = $balanceTotal;

if (! $hasGrossTotal && $grossAmount <= 0 && $ipd) {
    $grossAmount = (float) ($ipd->gross_amount ?? 0);
}
if (! $hasNetTotal && $netAmount <= 0 && $ipd) {
    $netAmount = (float) ($ipd->net_amount ?? 0);
}
if (! $hasBalanceTotal && $balanceAmount === 0.0 && $ipd) {
    $balanceAmount = (float) ($ipd->balance_amount ?? 0);
}
$payableByTpa = (float) ($ipd->payable_by_tpa ?? 0);
$discountForTpa = (float) ($ipd->discount_for_tpa ?? 0);
$discountByHospital = (float) ($ipd->discount_by_hospital ?? 0);
$discountByHospital2 = (float) ($ipd->discount_by_hospital_2 ?? 0);
$hasFinalAdjustments = $payableByTpa > 0 || $discountForTpa > 0 || $discountByHospital > 0 || $discountByHospital2 > 0;
$finalBalanceAmount = $hasFinalAdjustments ? (float) ($ipd->balance_discount_after ?? $balanceAmount) : $balanceAmount;
$isDischargeFinal = (int) ($ipd->discarge_patient_status ?? 0) > 0;
$billHeaderTitle = $isDischargeFinal ? 'Bill No. : ' . (string) ($ipd->ipd_code ?? '') : 'IPD Invoice';

$cleanNursingMarker = static function (string $text): string {
    return trim((string) preg_replace('/\s*\[NURSING_CHARGE_ID:\d+\]\s*/', ' ', $text));
};
?>

<div class="card border-top border-3 border-danger">
    <div class="card-header">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <strong><?= esc($billHeaderTitle) ?></strong>
                <span class="text-muted">/ IPD ID: <?= esc($ipd->ipd_code ?? '') ?></span>
            </div>
            <?php if ($showPrintActions && $canPrintBill && ! empty($ipd->id)) : ?>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="printHeaderCheckbox" checked>
                        <label class="form-check-label" for="printHeaderCheckbox" style="font-size: 0.9rem;">
                            Print Header
                        </label>
                    </div>
                    <a class="btn btn-sm btn-outline-primary ipd-bill-print-btn" data-mode="1" data-ipd-id="<?= (int) $ipd->id ?>" target="_blank">Print Bill</a>
                    <a class="btn btn-sm btn-outline-secondary ipd-bill-print-btn" data-mode="2" data-ipd-id="<?= (int) $ipd->id ?>" target="_blank">Print Without Payment</a>
                    <a class="btn btn-sm btn-outline-dark ipd-bill-print-btn" data-mode="5" data-ipd-id="<?= (int) $ipd->id ?>" target="_blank">Letter Head w/o Payment</a>
                    <a class="btn btn-sm btn-outline-dark ipd-bill-print-btn" data-mode="6" data-ipd-id="<?= (int) $ipd->id ?>" target="_blank">Letter Head</a>
                    <a class="btn btn-sm btn-outline-info ipd-bill-print-btn" data-mode="3" data-ipd-id="<?= (int) $ipd->id ?>" target="_blank">Item Amt. With Discount</a>
                    <a class="btn btn-sm btn-outline-success ipd-bill-print-btn" data-mode="4" data-ipd-id="<?= (int) $ipd->id ?>" target="_blank">TPA Final Bill</a>
                    <button type="button" class="btn btn-sm btn-outline-warning text-dark" id="btnRecreateIpdBillFhir" data-ipd-id="<?= (int) $ipd->id ?>" data-patient-id="<?= (int) ($ipd->p_id ?? 0) ?>" title="Rebuild IPD Bill FHIR R4 draft & cached PDF locally without linking to ABDM">
                        <i class="bi bi-arrow-repeat me-1"></i>Recreate Bill FHIR (No Link)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="btnToggleIpdBillFhirPreview">
                        <i class="bi bi-eye me-1"></i>Preview FHIR
                    </button>
                </div>
                <script>
                (function() {
                    const printBtns = document.querySelectorAll('.ipd-bill-print-btn');
                    const checkbox = document.getElementById('printHeaderCheckbox');
                    
                    printBtns.forEach(function(btn) {
                        btn.addEventListener('click', function(e) {
                            e.preventDefault();
                            const ipdId = this.getAttribute('data-ipd-id');
                            const mode = this.getAttribute('data-mode');
                            const showHeader = checkbox.checked ? '1' : '0';
                            const url = '<?= site_url("billing/ipd/bill-print/") ?>' + ipdId + '/' + mode + '?header=' + showHeader;
                            window.open(url, '_blank');
                        });
                    });

                    var btnBillFhir = document.getElementById('btnRecreateIpdBillFhir');
                    var toggleBillFhir = document.getElementById('btnToggleIpdBillFhirPreview');
                    var msgBillEl = document.getElementById('ipdBillFhirMsg');
                    var wrapBillEl = document.getElementById('ipdBillFhirPreviewWrap');
                    var preBillEl = document.getElementById('ipdBillFhirPre');
                    var copyBillBtn = document.getElementById('btnCopyIpdBillFhir');
                    var billCsrfName = '<?= esc(csrf_token(), 'js') ?>';
                    var billCsrfHash = '<?= esc(csrf_hash(), 'js') ?>';

                    if (toggleBillFhir && wrapBillEl) {
                        toggleBillFhir.addEventListener('click', function() {
                            wrapBillEl.classList.toggle('d-none');
                        });
                    }
                    if (copyBillBtn && preBillEl) {
                        copyBillBtn.addEventListener('click', function() {
                            if (navigator.clipboard && navigator.clipboard.writeText) {
                                navigator.clipboard.writeText(preBillEl.textContent || '');
                                copyBillBtn.innerHTML = '<i class="bi bi-check2 text-success me-1"></i>Copied';
                                setTimeout(function() { copyBillBtn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copy JSON'; }, 1200);
                            }
                        });
                    }
                    if (btnBillFhir) {
                        btnBillFhir.addEventListener('click', function() {
                            var orig = btnBillFhir.innerHTML;
                            btnBillFhir.disabled = true;
                            btnBillFhir.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Recreating...';
                            if (msgBillEl) {
                                msgBillEl.className = 'alert alert-info py-1 px-2 small mb-2';
                                msgBillEl.textContent = 'Building fresh IPD Bill FHIR R4 draft & official PDF locally...';
                            }
                            var fd = new FormData();
                            fd.append('ipd_id', btnBillFhir.getAttribute('data-ipd-id') || '0');
                            fd.append('patient_id', btnBillFhir.getAttribute('data-patient-id') || '0');
                            fd.append(billCsrfName, billCsrfHash);

                            fetch('<?= base_url('AbdmGateway/recreate_ipd_bill_fhir') ?>', {
                                method: 'POST',
                                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                                credentials: 'same-origin',
                                body: fd
                            })
                            .then(function(r) { return r.json(); })
                            .then(function(data) {
                                if (data && data.csrf_hash) billCsrfHash = data.csrf_hash;
                                if (!data || Number(data.ok || 0) !== 1) {
                                    if (msgBillEl) {
                                        msgBillEl.className = 'alert alert-danger py-1 px-2 small mb-2';
                                        msgBillEl.textContent = (data && data.error_text) ? data.error_text : 'Unable to recreate IPD Bill FHIR draft.';
                                    }
                                    return;
                                }
                                if (msgBillEl) {
                                    msgBillEl.className = 'alert alert-success py-1 px-2 small mb-2';
                                    msgBillEl.textContent = data.message || 'IPD Bill FHIR R4 draft recreated locally (Not linked to ABDM).';
                                }
                                if (preBillEl && data.bundle) {
                                    preBillEl.textContent = JSON.stringify(data.bundle, null, 2);
                                    if (toggleBillFhir) toggleBillFhir.classList.remove('d-none');
                                }
                            })
                            .catch(function() {
                                if (msgBillEl) {
                                    msgBillEl.className = 'alert alert-danger py-1 px-2 small mb-2';
                                    msgBillEl.textContent = 'Network error while recreating IPD Bill FHIR draft.';
                                }
                            })
                            .finally(function() {
                                btnBillFhir.disabled = false;
                                btnBillFhir.innerHTML = orig;
                            });
                        });
                    }
                })();
                </script>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <div id="ipdBillFhirMsg" class="alert d-none py-1 px-2 small mb-2"></div>
        <div id="ipdBillFhirPreviewWrap" class="d-none mb-3">
            <div class="d-flex justify-content-end mb-1">
                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" id="btnCopyIpdBillFhir" style="font-size:11px;"><i class="bi bi-clipboard me-1"></i>Copy JSON</button>
            </div>
            <pre id="ipdBillFhirPre" style="max-height:300px;overflow:auto;background:#0f172a;color:#e2e8f0;font-size:11.5px;border-radius:6px;padding:10px;margin:0;"></pre>
        </div>
        <p class="mb-2">
            <strong>Name :</strong> <?= esc($person->p_fname ?? '') ?>
            <strong>/ Age :</strong> <?= esc($age) ?>
            <strong>/ Gender :</strong> <?= esc($person->xgender ?? '') ?>
            <strong>/ P Code :</strong> <?= esc($person->p_code ?? '') ?>
            <?php if (! empty($insurance['ins_company_name'] ?? '')) : ?>
                <strong>/ Ins. Comp. :</strong> <?= esc($insurance['ins_company_name'] ?? '') ?>
            <?php endif; ?>
        </p>

        <div class="table-responsive">
            <table class="table table-striped table-sm">
                <thead>
                    <tr>
                        <th style="width: 40px">#</th>
                        <th>Description</th>
                        <th style="width: 110px">Org.Code</th>
                        <th style="width: 80px">Unit</th>
                        <th style="width: 110px">Rate</th>
                        <th style="width: 120px">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $srNo = 1;
                    $headDesc = '';
                    $headTotal = 0.0;

                    if (! empty($ipd_packages)) {
                        echo '<tr>';
                        echo '<td colspan="2"><strong>Package</strong></td>';
                        echo '<td colspan="4"></td>';
                        echo '</tr>';
                        $headDesc = 'Package';
                        $headTotal = 0.0;

                        foreach ($ipd_packages as $row) {
                            echo '<tr>';
                            echo '<td>' . $srNo . '</td>';
                            echo '<td>' . esc($row->package_name ?? '') . '</td>';
                            echo '<td>' . esc($row->org_code ?? '') . '</td>';
                            echo '<td></td>';
                            echo '<td class="text-end"></td>';
                            echo '<td class="text-end">' . esc(number_format((float) ($row->package_Amount ?? 0), 2)) . '</td>';
                            $srNo++;
                            $headTotal += (float) ($row->package_Amount ?? 0);
                            echo '</tr>';
                        }

                        echo '<tr>';
                        echo '<td></td><td></td><td></td><td></td>';
                        echo '<td class="text-end">Sub Total</td>';
                        echo '<td class="text-end">' . esc(number_format($headTotal, 2)) . '</td>';
                        echo '</tr>';
                    }

                    $ipdItems = $ipd_invoice_items ?? [];
                    $ipdItemCount = count($ipdItems);
                    for ($i = 0; $i < $ipdItemCount; $i++) {
                        $row = $ipdItems[$i];
                        if ($headDesc !== ($row->group_desc ?? '')) {
                            echo '<tr>';
                            echo '<td colspan="2"><strong>' . esc($row->group_desc ?? '') . '</strong></td>';
                            echo '<td colspan="4"></td>';
                            echo '</tr>';
                            $headDesc = (string) ($row->group_desc ?? '');
                            $headTotal = 0.0;
                        }

                        $desc = trim((string) ($row->item_name ?? ''));
                        $cleanComment = $cleanNursingMarker((string) ($row->comment ?? ''));
                        if ($cleanComment !== '') {
                            $desc = trim($desc . ' ' . $cleanComment);
                        }
                        $docLine = trim((string) ($row->doctor_display_name ?? ''));
                        if ($docLine === '') {
                            $docLine = trim((string) ($row->doc_name ?? ''));
                        }
                        if (strcasecmp($docLine, 'Dr.') === 0) {
                            $docLine = '';
                        }
                        $docSpec = trim((string) ($row->doctor_specialization ?? ''));
                        if ($docSpec !== '' && $docLine !== '') {
                            $docLine .= ' [' . $docSpec . ']';
                        }

                        echo '<tr>';
                        echo '<td>' . $srNo . '</td>';
                        echo '<td>' . esc($desc);
                        if ($docLine !== '') {
                            echo '<br><small><em>' . esc($docLine) . '</em></small>';
                        }
                        echo '</td>';
                        echo '<td>' . esc($row->org_code ?? '') . '</td>';
                        echo '<td>' . esc($row->item_qty ?? '') . '</td>';
                        echo '<td class="text-end">' . esc(number_format((float) ($row->item_rate ?? 0), 2)) . '</td>';
                        echo '<td class="text-end">' . esc(number_format((float) ($row->item_amount ?? 0), 2)) . '</td>';
                        $srNo++;
                        $headTotal += (float) ($row->item_amount ?? 0);
                        echo '</tr>';

                        $next = $ipdItems[$i + 1] ?? null;
                        if ($next === null || ($headDesc !== ($next->group_desc ?? ''))) {
                            echo '<tr>';
                            echo '<td></td><td></td><td></td><td></td>';
                            echo '<td class="text-end">Sub Total</td>';
                            echo '<td class="text-end">' . esc(number_format($headTotal, 2)) . '</td>';
                            echo '</tr>';
                        }
                    }

                    $showItems = $showinvoice ?? [];
                    $showCount = count($showItems);
                    for ($i = 0; $i < $showCount; $i++) {
                        $row = $showItems[$i];
                        if ($headDesc !== ($row->Charge_type ?? '')) {
                            echo '<tr>';
                            echo '<td colspan="2"><strong>' . esc($row->Charge_type ?? '') . '</strong></td>';
                            echo '<td colspan="4"></td>';
                            echo '</tr>';
                            $headDesc = (string) ($row->Charge_type ?? '');
                            $headTotal = 0.0;
                        }

                        echo '<tr>';
                        echo '<td>' . $srNo . '</td>';
                        echo '<td>' . esc($row->idesc ?? '') . '</td>';
                        echo '<td>' . esc($row->orgcode ?? '') . '</td>';
                        echo '<td>' . esc($row->no_qty ?? '') . '</td>';
                        echo '<td class="text-end">' . esc(number_format((float) ($row->item_rate ?? 0), 2)) . '</td>';
                        echo '<td class="text-end">' . esc(number_format((float) ($row->amount ?? 0), 2)) . '</td>';
                        $srNo++;
                        $headTotal += (float) ($row->amount ?? 0);
                        echo '</tr>';

                        $next = $showItems[$i + 1] ?? null;
                        if ($next === null || ($headDesc !== ($next->Charge_type ?? ''))) {
                            echo '<tr>';
                            echo '<td></td><td></td><td></td><td></td>';
                            echo '<td class="text-end">Sub Total</td>';
                            echo '<td class="text-end">' . esc(number_format($headTotal, 2)) . '</td>';
                            echo '</tr>';
                        }
                    }

                    if (! empty($inv_med_list)) {
                        echo '<tr>';
                        echo '<td colspan="2">Medicine</td>';
                        echo '<td colspan="4"></td>';
                        echo '</tr>';

                        $medTotal = 0.0;
                        foreach ($inv_med_list as $row) {
                            echo '<tr>';
                            echo '<td>' . $srNo . '</td>';
                            echo '<td>' . esc($row->inv_med_code ?? '') . '</td>';
                            echo '<td></td><td></td>';
                            echo '<td class="text-end"></td>';
                            echo '<td class="text-end">' . esc(number_format((float) ($row->net_amount ?? 0), 2)) . '</td>';
                            $srNo++;
                            $medTotal += (float) ($row->net_amount ?? 0);
                            echo '</tr>';
                        }

                        echo '<tr>';
                        echo '<td></td><td></td><td></td><td></td>';
                        echo '<td class="text-end">Med. Total</td>';
                        echo '<td class="text-end">' . esc(number_format($medTotal, 2)) . '</td>';
                        echo '</tr>';
                    }
                    ?>

                    <tr>
                        <th>#</th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th>Gross Total</th>
                        <th class="text-end"><?= esc(number_format($grossAmount, 2)) ?></th>
                    </tr>
                    <?php if (($ipd->Discount ?? 0) > 0) : ?>
                        <tr>
                            <th>#</th>
                            <th colspan="2">Remark :<br><?= esc($ipd->Discount_Remark ?? '') ?></th>
                            <th></th>
                            <th>Deduction</th>
                            <th class="text-end"><?= esc(number_format((float) ($ipd->Discount ?? 0), 2)) ?></th>
                        </tr>
                    <?php endif; ?>
                    <?php if (($ipd->Discount2 ?? 0) > 0) : ?>
                        <tr>
                            <th>#</th>
                            <th colspan="2">Remark :<br><?= esc($ipd->Discount_Remark2 ?? '') ?></th>
                            <th></th>
                            <th>Deduction</th>
                            <th class="text-end"><?= esc(number_format((float) ($ipd->Discount2 ?? 0), 2)) ?></th>
                        </tr>
                    <?php endif; ?>
                    <?php if (($ipd->Discount3 ?? 0) > 0) : ?>
                        <tr>
                            <th>#</th>
                            <th colspan="2">Remark :<br><?= esc($ipd->Discount_Remark3 ?? '') ?></th>
                            <th></th>
                            <th>Deduction</th>
                            <th class="text-end"><?= esc(number_format((float) ($ipd->Discount3 ?? 0), 2)) ?></th>
                        </tr>
                    <?php endif; ?>
                    <?php if (($ipd->chargeamount1 ?? 0) > 0) : ?>
                        <tr>
                            <th>#</th>
                            <th colspan="2">Remark :<br><?= esc($ipd->charge1 ?? '') ?></th>
                            <th></th>
                            <th>Charge</th>
                            <th class="text-end"><?= esc(number_format((float) ($ipd->chargeamount1 ?? 0), 2)) ?></th>
                        </tr>
                    <?php endif; ?>
                    <?php if (($ipd->chargeamount2 ?? 0) > 0) : ?>
                        <tr>
                            <th>#</th>
                            <th colspan="2">Remark :<br><?= esc($ipd->charge2 ?? '') ?></th>
                            <th></th>
                            <th>Charge</th>
                            <th class="text-end"><?= esc(number_format((float) ($ipd->chargeamount2 ?? 0), 2)) ?></th>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th>#</th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th>Net Amount</th>
                        <th class="text-end"><?= esc(number_format($netAmount, 2)) ?></th>
                    </tr>
                    <?php if ($showPaymentDetails) : ?>
                        <tr>
                            <th>#</th>
                            <th colspan="2">
                                Payment Recd.<br>
                                <?php
                                $i = 1;
                                foreach ($ipd_payment ?? [] as $row) {
                                    $i++;
                                    echo '[' . esc($row->id ?? '') . ':' . esc($row->pay_mode ?? '') . ':' . esc($row->pay_date_str ?? '') . ':' . esc($row->amount ?? '') . '] / ';
                                    if ($i % 3 === 0) {
                                        echo '<br>';
                                    }
                                }
                                ?>
                            </th>
                            <th></th>
                            <th></th>
                            <th class="text-end"><?= esc(number_format($paidTotal > 0 ? $paidTotal : (float) ($ipd->total_paid_amount ?? 0), 2)) ?></th>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th>#</th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th>Balance</th>
                        <th class="text-end"><?= esc(number_format($balanceAmount, 2)) ?></th>
                    </tr>
                    <?php if ($payableByTpa > 0) : ?>
                        <tr>
                            <td>#</td>
                            <td colspan="2">Payable By TPA</td>
                            <td></td>
                            <td></td>
                            <td class="text-end"><?= esc(number_format($payableByTpa, 2)) ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($discountForTpa > 0) : ?>
                        <tr>
                            <td>#</td>
                            <td colspan="2">Discount For TPA</td>
                            <td></td>
                            <td></td>
                            <td class="text-end"><?= esc(number_format($discountForTpa, 2)) ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($discountByHospital > 0) : ?>
                        <tr>
                            <td>#</td>
                            <td colspan="2">Discount By Hospital</td>
                            <td><?= esc($ipd->discount_by_hospital_remark ?? '') ?></td>
                            <td></td>
                            <td class="text-end"><?= esc(number_format($discountByHospital, 2)) ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($discountByHospital2 > 0) : ?>
                        <tr>
                            <td>#</td>
                            <td colspan="2">Discount By Hospital/ Doctor</td>
                            <td><?= esc($ipd->discount_by_hospital_2_remark ?? '') ?></td>
                            <td></td>
                            <td class="text-end"><?= esc(number_format($discountByHospital2, 2)) ?></td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th>#</th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th>Final Balance</th>
                        <th class="text-end"><?= esc(number_format($finalBalanceAmount, 2)) ?></th>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
