<?php
$csrfName = csrf_token();
$csrfHash = csrf_hash();
$discharge = $discharge_info[0] ?? null;
$ipd = $ipd_info ?? null;
$canEditDischarge = (bool) ($can_edit_discharge ?? false);
$ipdId = (int) ($ipd->id ?? 0);
$statusValue = (int) ($discharge->discarge_patient_status ?? 0);
$statusMap = [
    0 => 'Status Pending',
    1 => 'Improved/ Recovered',
    2 => 'LAMA',
    3 => 'Referred',
    4 => 'Satisfactory',
    5 => 'Expired',
    6 => 'Admission Cancelled',
    7 => 'Discharge on Request',
];

$dischargeDate = (string) ($discharge->discharge_date ?? date('Y-m-d'));
$dischargeTime = (string) ($discharge->discharge_time ?? date('H:i'));
if (strlen($dischargeTime) > 5) {
    $dischargeTime = substr($dischargeTime, 0, 5);
}
?>

<?php 
$currentIpdStatus = (int) ($ipd->ipd_status ?? 0);
$canManageIpdStatus = auth()->user()?->can('billing.ipd.status.manage') ?? false;
?>

<?php if ($canManageIpdStatus) : ?>
<div class="alert alert-warning border-warning d-flex align-items-center gap-3 mb-3">
    <div class="flex-grow-1">
        <strong>IPD Status Control:</strong> 
        Current status is <strong><?= $currentIpdStatus === 0 ? 'Active (Bills can be edited)' : 'Discharged (Bills are locked)' ?></strong>
    </div>
    <div>
        <button type="button" class="btn btn-sm <?= $currentIpdStatus === 0 ? 'btn-danger' : 'btn-success' ?> js-toggle-ipd-status" data-current="<?= $currentIpdStatus ?>">
            <?= $currentIpdStatus === 0 ? 'Lock Bills (Set Discharged)' : 'Unlock Bills (Set Active)' ?>
        </button>
    </div>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title">Current Discharge Snapshot</h5>
                <p class="mb-1"><strong>Status :</strong> <?= esc($discharge->status_desc ?? ($statusMap[$statusValue] ?? 'Status Pending')) ?></p>
                <p class="mb-1"><strong>Discharge Date :</strong> <?= esc((string) ($discharge->discharge_date ?? '')) ?></p>
                <p class="mb-1"><strong>Discharge Time :</strong> <?= esc((string) ($discharge->discharge_time ?? '')) ?></p>
                <p class="mb-1"><strong>Discharge By :</strong> <?= esc((string) ($discharge->discharge_by ?? '')) ?></p>
                <p class="mb-1"><strong>Balance Approved By :</strong> <?= esc((string) ($discharge->discharge_balance_user ?? '')) ?></p>
                <p class="mb-0"><strong>Balance Remark :</strong> <?= esc((string) ($discharge->discharge_balance_remark ?? '')) ?></p>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100 border-primary-subtle">
            <div class="card-body">
                <h5 class="card-title">Current Financial Adjustments</h5>
                <p class="mb-1"><strong>Deduction 1 :</strong> <?= esc(number_format((float) ($ipd->Discount ?? 0), 2)) ?> | <?= esc((string) ($ipd->Discount_Remark ?? '')) ?></p>
                <p class="mb-1"><strong>Deduction 2 :</strong> <?= esc(number_format((float) ($ipd->Discount2 ?? 0), 2)) ?> | <?= esc((string) ($ipd->Discount_Remark2 ?? '')) ?></p>
                <p class="mb-1"><strong>Deduction 3 :</strong> <?= esc(number_format((float) ($ipd->Discount3 ?? 0), 2)) ?> | <?= esc((string) ($ipd->Discount_Remark3 ?? '')) ?></p>
                <hr>
                <p class="mb-1"><strong>Additional Charge 1 :</strong> <?= esc(number_format((float) ($ipd->chargeamount1 ?? 0), 2)) ?> | <?= esc((string) ($ipd->charge1 ?? '')) ?></p>
                <p class="mb-0"><strong>Additional Charge 2 :</strong> <?= esc(number_format((float) ($ipd->chargeamount2 ?? 0), 2)) ?> | <?= esc((string) ($ipd->charge2 ?? '')) ?></p>
            </div>
        </div>
    </div>
</div>

<?php if ($ipdId > 0) : ?>
<div class="card mt-3 border-info-subtle">
    <div class="card-body py-2 px-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <strong class="text-info-emphasis"><i class="bi bi-file-earmark-code me-1"></i>IPD Discharge FHIR R4 Draft</strong>
                <span class="small text-muted ms-1">Regenerate locally after updating Discharge Summary content — does <strong>not</strong> link to ABDM.</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-info" id="btnRecreateIpdDischargeFhir" data-ipd-id="<?= $ipdId ?>" data-patient-id="<?= (int) ($ipd->p_id ?? 0) ?>">
                    <i class="bi bi-arrow-repeat me-1"></i>Recreate Discharge FHIR (No Link)
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="btnToggleIpdDischargeFhirPreview">
                    <i class="bi bi-eye me-1"></i>Preview JSON
                </button>
            </div>
        </div>
        <div id="ipdDischargeFhirMsg" class="alert d-none py-1 px-2 small mt-2 mb-0"></div>
        <div id="ipdDischargeFhirPreviewWrap" class="d-none mt-2">
            <div class="d-flex justify-content-end mb-1">
                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" id="btnCopyIpdDischargeFhir" style="font-size:11px;"><i class="bi bi-clipboard me-1"></i>Copy JSON</button>
            </div>
            <pre id="ipdDischargeFhirPre" style="max-height:300px;overflow:auto;background:#0f172a;color:#e2e8f0;font-size:11.5px;border-radius:6px;padding:10px;margin:0;"></pre>
        </div>
    </div>
</div>
<script>
(function() {
    var btn = document.getElementById('btnRecreateIpdDischargeFhir');
    var toggleBtn = document.getElementById('btnToggleIpdDischargeFhirPreview');
    var msgEl = document.getElementById('ipdDischargeFhirMsg');
    var wrapEl = document.getElementById('ipdDischargeFhirPreviewWrap');
    var preEl = document.getElementById('ipdDischargeFhirPre');
    var copyBtn = document.getElementById('btnCopyIpdDischargeFhir');
    if (!btn) return;
    var csrfName = '<?= esc($csrfName, 'js') ?>';
    var csrfHash = '<?= esc($csrfHash, 'js') ?>';

    if (toggleBtn && wrapEl) {
        toggleBtn.addEventListener('click', function() {
            wrapEl.classList.toggle('d-none');
        });
    }
    if (copyBtn && preEl) {
        copyBtn.addEventListener('click', function() {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(preEl.textContent || '');
                copyBtn.innerHTML = '<i class="bi bi-check2 text-success me-1"></i>Copied';
                setTimeout(function() { copyBtn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copy JSON'; }, 1200);
            }
        });
    }
    btn.addEventListener('click', function() {
        var orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Recreating...';
        if (msgEl) {
            msgEl.className = 'alert alert-info py-1 px-2 small mt-2 mb-0';
            msgEl.textContent = 'Building fresh IPD Discharge FHIR R4 draft from latest HMIS content...';
        }
        var fd = new FormData();
        fd.append('ipd_id', btn.getAttribute('data-ipd-id') || '0');
        fd.append('patient_id', btn.getAttribute('data-patient-id') || '0');
        fd.append(csrfName, csrfHash);

        fetch('<?= base_url('AbdmGateway/recreate_ipd_discharge_fhir') ?>', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin',
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data && data.csrf_hash) csrfHash = data.csrf_hash;
            if (!data || Number(data.ok || 0) !== 1) {
                if (msgEl) {
                    msgEl.className = 'alert alert-danger py-1 px-2 small mt-2 mb-0';
                    msgEl.textContent = (data && data.error_text) ? data.error_text : 'Unable to recreate Discharge FHIR draft.';
                }
                return;
            }
            if (msgEl) {
                msgEl.className = 'alert alert-success py-1 px-2 small mt-2 mb-0';
                msgEl.textContent = data.message || 'IPD Discharge FHIR R4 draft recreated locally (Not linked to ABDM).';
            }
            if (preEl && data.bundle) {
                preEl.textContent = JSON.stringify(data.bundle, null, 2);
                if (toggleBtn) toggleBtn.classList.remove('d-none');
            }
        })
        .catch(function() {
            if (msgEl) {
                msgEl.className = 'alert alert-danger py-1 px-2 small mt-2 mb-0';
                msgEl.textContent = 'Network error while recreating IPD Discharge FHIR draft.';
            }
        })
        .finally(function() {
            btn.disabled = false;
            btn.innerHTML = orig;
        });
    });
})();
</script>
<?php endif; ?>

<?php if ($canEditDischarge) : ?>
    <div class="card mt-3 border-warning-subtle">
        <div class="card-body">
            <h5 class="card-title mb-3">Discharge Process Controls</h5>

            <div class="alert alert-info py-2 px-3 mb-3">Update deductions/additional charges first, then confirm discharge status/date/time.</div>

            <div class="row g-3">
                <?php for ($slot = 1; $slot <= 3; $slot++) : ?>
                    <?php $amountField = $slot === 1 ? 'Discount' : 'Discount' . $slot; ?>
                    <?php $remarkField = $slot === 1 ? 'Discount_Remark' : 'Discount_Remark' . $slot; ?>
                    <div class="col-12">
                        <div class="border rounded p-3 bg-light-subtle">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-5">
                                    <label class="form-label">Deduction Remark <?= $slot ?></label>
                                    <input type="text" class="form-control" id="dis_remark_<?= $slot ?>" value="<?= esc((string) ($ipd->{$remarkField} ?? '')) ?>" placeholder="Deduction remark">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Deduction Amount <?= $slot ?></label>
                                    <input type="number" $11" min="0" class="form-control" id="dis_amount_<?= $slot ?>" value="<?= esc((string) number_format((float) ($ipd->{$amountField} ?? 0), 2, '.', '')) ?>" placeholder="0.00">
                                </div>
                                <div class="col-md-4">
                                    <button type="button" class="btn btn-primary w-100 js-update-discount" data-slot="<?= $slot ?>">Update Deduction <?= $slot ?></button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endfor; ?>

                <?php for ($slot = 1; $slot <= 2; $slot++) : ?>
                    <?php $amountField = 'chargeamount' . $slot; ?>
                    <?php $remarkField = 'charge' . $slot; ?>
                    <div class="col-12">
                        <div class="border rounded p-3 bg-light-subtle">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-5">
                                    <label class="form-label">Additional Charge Remark <?= $slot ?></label>
                                    <input type="text" class="form-control" id="charge_remark_<?= $slot ?>" value="<?= esc((string) ($ipd->{$remarkField} ?? '')) ?>" placeholder="Charge remark">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Additional Charge Amount <?= $slot ?></label>
                                    <input type="number" $11" min="0" class="form-control" id="charge_amount_<?= $slot ?>" value="<?= esc((string) number_format((float) ($ipd->{$amountField} ?? 0), 2, '.', '')) ?>" placeholder="0.00">
                                </div>
                                <div class="col-md-4">
                                    <button type="button" class="btn btn-primary w-100 js-update-charge" data-slot="<?= $slot ?>">Update Additional Charge <?= $slot ?></button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>

            <hr class="my-4">

            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Discharge Date</label>
                    <input type="date" class="form-control" id="discharge_date" value="<?= esc($dischargeDate) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Discharge Time</label>
                    <input type="time" class="form-control" id="discharge_time" value="<?= esc($dischargeTime) ?>" step="60">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Patient Status</label>
                    <select class="form-select" id="discharge_status">
                        <?php foreach ($statusMap as $statusId => $statusLabel) : ?>
                            <option value="<?= $statusId ?>" <?= $statusId === $statusValue ? 'selected' : '' ?>><?= esc($statusLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Balance Approved By</label>
                    <input type="text" class="form-control" id="balance_user" value="<?= esc((string) ($discharge->discharge_balance_user ?? '')) ?>" placeholder="Full name">
                </div>
                <div class="col-md-9">
                    <label class="form-label">Discharge / Balance Remark</label>
                    <input type="text" class="form-control" id="discharge_remark" value="<?= esc((string) ($discharge->discharge_remark ?? '')) ?>" placeholder="Discharge remark">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Balance Remark</label>
                    <input type="text" class="form-control" id="balance_remark" value="<?= esc((string) ($discharge->discharge_balance_remark ?? '')) ?>" placeholder="Balance remark">
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="button" id="btn-update-discharge-process" class="btn btn-danger">Update Discharge Status</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            if (!window.jQuery) {
                return;
            }

            var ipdId = <?= $ipdId ?>;
            var csrfName = '<?= esc($csrfName) ?>';
            var csrfHash = '<?= esc($csrfHash) ?>';

            function refreshDischargeTab(response) {
                if (response && response.csrf_hash) {
                    csrfHash = response.csrf_hash;
                }
                if (response && Number(response.update || 0) === 1 && response.html) {
                    $('#tab_discharge_content').html(response.html);
                    if (typeof window.notify === 'function') {
                        window.notify('success', 'Discharge Process', response.message || 'Updated successfully');
                    }
                } else if (response && response.message) {
                    if (typeof window.notify === 'function') {
                        window.notify('danger', 'Discharge Process', response.message);
                    } else {
                        alert(response.message);
                    }
                }
            }

            function post(url, payload) {
                payload = payload || {};
                if (typeof payload === 'object' && !Array.isArray(payload)) {
                    payload[csrfName] = csrfHash;
                }
                return $.ajax({
                    url: url,
                    type: 'POST',
                    dataType: 'json',
                    headers: {
                        'X-CSRF-TOKEN': csrfHash
                    },
                    data: payload
                });
            }

            function submitIpdDiscount(slot, approvalUuid) {
                var data = {
                    amount: $('#dis_amount_' + slot).val(),
                    remark: $('#dis_remark_' + slot).val()
                };
                if (approvalUuid) {
                    data.approval_request_uuid = approvalUuid;
                }

                post('<?= site_url('billing/ipd/panel/' . $ipdId . '/discharge/discount') ?>/' + slot, data)
                    .done(refreshDischargeTab)
                    .fail(function(xhr) {
                        var res = xhr.responseJSON || {};
                        if (xhr.status === 409 && res.approval_required && typeof window.requestMobileApproval === 'function') {
                            window.requestMobileApproval({
                                action_type: res.action_type || 'ipd_bill_discount',
                                reference_id: res.reference_id || '',
                                module_scope: 'ipd',
                                required_permission: 'billing.ipd.discharge.edit',
                                approver_role: 'admin',
                                summary: res.summary || 'IPD discount approval required',
                                details: res.details || {},
                                onApproved: function(requestUuid) {
                                    submitIpdDiscount(slot, requestUuid);
                                }
                            });
                            return;
                        }
                        var msg = res.message ? res.message : 'Unable to update discount';
                        alert(msg);
                    });
            }

            $(document)
                .off('click', '#tab_discharge_content .js-update-discount')
                .on('click.ipdDischargeProcess', '#tab_discharge_content .js-update-discount', function() {
                var slot = Number($(this).data('slot') || 0);
                if (slot < 1 || slot > 3) {
                    return;
                }
                submitIpdDiscount(slot, '');
            });

            $(document)
                .off('click', '#tab_discharge_content .js-update-charge')
                .on('click.ipdDischargeProcess', '#tab_discharge_content .js-update-charge', function() {
                var slot = Number($(this).data('slot') || 0);
                if (slot < 1 || slot > 2) {
                    return;
                }

                post('<?= site_url('billing/ipd/panel/' . $ipdId . '/discharge/charge') ?>/' + slot, {
                    amount: $('#charge_amount_' + slot).val(),
                    remark: $('#charge_remark_' + slot).val()
                }).done(refreshDischargeTab).fail(function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to update additional charge';
                    alert(msg);
                });
            });

            $(document)
                .off('click', '#tab_discharge_content #btn-update-discharge-process')
                .on('click.ipdDischargeProcess', '#tab_discharge_content #btn-update-discharge-process', function() {
                var status = Number($('#discharge_status').val() || 0);
                var disTime = String($('#discharge_time').val() || '').trim();
                if (status === 0) {
                    alert('Please select patient status.');
                    return;
                }
                if (disTime === '') {
                    alert('Please enter discharge time.');
                    return;
                }

                post('<?= site_url('billing/ipd/panel/' . $ipdId . '/discharge/update') ?>', {
                    discharge_status: status,
                    discharge_date: $('#discharge_date').val(),
                    discharge_time: disTime,
                    discharge_remark: $('#discharge_remark').val(),
                    balance_user: $('#balance_user').val(),
                    balance_remark: $('#balance_remark').val()
                }).done(refreshDischargeTab).fail(function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to update discharge status';
                    alert(msg);
                });
            });

            function submitToggleIpdStatus(newStatus, approvalUuid) {
                var payload = { ipd_status: newStatus };
                if (approvalUuid) {
                    payload.approval_request_uuid = approvalUuid;
                }

                post('<?= site_url('billing/ipd/panel/' . $ipdId . '/discharge/toggle-status') ?>', payload)
                    .done(function(response) {
                        if (response && Number(response.update || 0) === 1) {
                            refreshDischargeTab(response);
                            if (typeof window.notify === 'function') {
                                window.notify('success', 'IPD Status', response.message || 'Status updated successfully');
                            }
                            setTimeout(function() {
                                if (typeof window.loadIpdPanel === 'function') {
                                    window.loadIpdPanel(ipdId);
                                }
                            }, 500);
                        } else {
                            alert(response.message || 'Unable to update IPD status');
                        }
                    }).fail(function(xhr) {
                        var res = xhr.responseJSON || {};
                        if (xhr.status === 409 && res.approval_required && typeof window.requestMobileApproval === 'function') {
                            window.requestMobileApproval({
                                action_type: res.action_type || 'ipd_bill_unlock',
                                reference_id: res.reference_id || '',
                                module_scope: 'ipd',
                                required_permission: 'billing.ipd.status.manage',
                                approver_role: 'admin',
                                summary: res.summary || 'Unlock IPD bill approval required',
                                details: res.details || {},
                                onApproved: function(requestUuid) {
                                    submitToggleIpdStatus(newStatus, requestUuid);
                                }
                            });
                            return;
                        }
                        var msg = res.message ? res.message : 'Unable to update IPD status';
                        alert(msg);
                    });
            }

            $(document)
                .off('click', '#tab_discharge_content .js-toggle-ipd-status')
                .on('click.ipdDischargeProcess', '#tab_discharge_content .js-toggle-ipd-status', function() {
                var currentStatus = Number($(this).data('current') || 0);
                var newStatus = currentStatus === 0 ? 1 : 0;
                var action = newStatus === 1 ? 'lock bills (set discharged)' : 'unlock bills (set active)';
                
                if (!confirm('Are you sure you want to ' + action + '?\n\nThis will ' + (newStatus === 1 ? 'PREVENT' : 'ALLOW') + ' editing of IPD charges and medical bills.')) {
                    return;
                }

                submitToggleIpdStatus(newStatus, '');
            });
        })();
    </script>
<?php else : ?>
    <div class="alert alert-secondary mt-3 mb-0">
        You do not have permission to edit discharge process details. Contact your administrator for billing.ipd.discharge.edit.
    </div>
<?php endif; ?>
