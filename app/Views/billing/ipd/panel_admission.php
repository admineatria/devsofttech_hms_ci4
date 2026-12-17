<?php
$ipd = $ipd_info ?? null;
$person = $person_info ?? null;
$admissionDoctors = $admission_doctors ?? [];
$availableDoctors = $available_doctors ?? [];
$selectedDoctorIds = $selected_doctor_ids ?? [];
$departments = $departments ?? [];
$referMaster = $refer_master ?? [];
$registerDateInput = $register_date_input ?? date('Y-m-d');
$regTimeInput = $reg_time_input ?? date('H:i');
$age = '';
if ($person) {
    $age = get_age_1($person->dob ?? null, $person->age ?? '', $person->age_in_month ?? '', $person->estimate_dob ?? '');
}

$departmentName = 'Not set';
foreach ($departments as $department) {
    if ((int) ($department->iId ?? 0) === (int) ($ipd->dept_id ?? 0)) {
        $departmentName = (string) ($department->vName ?? 'Not set');
        break;
    }
}

$referByName = 'Not set';
foreach ($referMaster as $refer) {
    if ((int) ($refer->id ?? 0) === (int) ($ipd->refer_by ?? 0)) {
        $referByName = trim((string) (($refer->title ?? '') . ' ' . ($refer->f_name ?? '')));
        if ($referByName === '') {
            $referByName = 'Not set';
        }
        break;
    }
}

$doctorSummary = [];
foreach ($admissionDoctors as $doctor) {
    $doctorName = trim((string) ($doctor->doctor_name ?? ''));
    if ($doctorName !== '') {
        $doctorSummary[] = $doctorName;
    }
}

$admissionMode = (int) ($ipd->case_type ?? 0) === 1 ? 'MLC' : 'NON MLC';
$contactPersonName = (string) ($ipd->contact_person_Name ?? '');
$contactRelation   = (string) ($ipd->relation ?? '');
$contactMobile1    = (string) ($ipd->P_mobile1 ?? '');
$contactMobile2    = (string) ($ipd->P_mobile2 ?? '');
$problemText       = (string) ($ipd->problem ?? '');
$remarkText        = (string) ($ipd->remark ?? '');
$canEditAdmission = (bool) ($can_edit_admission ?? false);
$formId = 'ipd-admission-form-' . (int) ($ipd->id ?? 0);
$alertId = 'ipd-admission-alert-' . (int) ($ipd->id ?? 0);
$modalId = 'ipdEditAdmissionModal_' . (int) ($ipd->id ?? 0);
?>
<style>
    .ipd-adm-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        height: 100%;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .ipd-adm-card-hdr {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 10px 14px;
        font-weight: 700;
        font-size: 13px;
        color: #1e293b;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .ipd-adm-kv {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        padding: 6px 0;
        border-bottom: 1px dashed #f1f5f9;
        font-size: 13px;
    }
    .ipd-adm-kv:last-child { border-bottom: 0; }
    .ipd-adm-kv .k { color: #64748b; white-space: nowrap; }
    .ipd-adm-kv .v { color: #0f172a; font-weight: 600; text-align: right; }
    .ipd-adm-sec-title {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #475569;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .ipd-adm-doc-card {
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        padding: 7px 10px;
        margin: 0;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        cursor: pointer;
        transition: border-color .15s ease, background-color .15s ease;
        user-select: none;
    }
    .ipd-adm-doc-card:hover {
        border-color: #93c5fd;
        background: #f8fafc;
    }
    .ipd-adm-doc-card:has(input:checked) {
        border-color: #2563eb;
        background: #eff6ff;
    }
    .ipd-adm-doc-card .form-check-input {
        margin: 0 !important;
        float: none !important;
        flex-shrink: 0;
        cursor: pointer;
    }
    .ipd-adm-doc-name {
        font-size: 13px;
        color: #1e293b;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
</style>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-card-checklist text-primary me-1"></i>Admission Overview</h6>
        <small class="text-muted">Patient demographics, stay summary &amp; treating team</small>
    </div>
    <div>
        <?php if ($canEditAdmission) : ?>
            <button type="button" class="btn btn-sm btn-primary px-3" data-bs-toggle="modal" data-bs-target="#<?= esc($modalId) ?>">
                <i class="bi bi-pencil-square me-1"></i>Edit Admission
            </button>
        <?php else : ?>
            <span class="badge bg-light text-muted border py-2 px-2" title="Requires billing.ipd.admission.edit permission">
                <i class="bi bi-lock-fill me-1"></i>Read-Only
            </span>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3" id="ipd-admission-wrap-<?= (int) ($ipd->id ?? 0) ?>">
    <div class="col-xl-4 col-md-6">
        <div class="ipd-adm-card" style="border-top: 3px solid #2563eb;">
            <div class="ipd-adm-card-hdr">
                <span><i class="bi bi-person-vcard text-primary me-2"></i>Patient Information</span>
                <span class="badge bg-light text-dark border font-monospace"><?= esc($person->p_code ?? '') ?></span>
            </div>
            <div class="p-3">
                <div class="ipd-adm-kv"><span class="k">Full Name</span><span class="v"><?= esc($person->p_fname ?? '') ?><?= ! empty($person->p_rname) ? ' <span class="text-muted fw-normal">(' . esc($person->p_rname) . ')</span>' : '' ?></span></div>
                <div class="ipd-adm-kv"><span class="k">Gender / Age</span><span class="v"><?= esc($person->xgender ?? '-') ?> &middot; <?= esc($age ?: '-') ?></span></div>
                <div class="ipd-adm-kv"><span class="k">Phone</span><span class="v"><?= esc($person->mphone1 ?: '-') ?></span></div>
                <?php if ($contactPersonName !== '') : ?>
                    <div class="ipd-adm-kv"><span class="k">Attendant</span><span class="v"><?= esc($contactPersonName) ?><?= $contactRelation !== '' ? ' (' . esc($contactRelation) . ')' : '' ?></span></div>
                <?php endif; ?>
                <?php if ($contactMobile1 !== '') : ?>
                    <div class="ipd-adm-kv"><span class="k">Attendant Phone</span><span class="v"><?= esc($contactMobile1) ?><?= ($contactMobile2 !== '' && $contactMobile2 !== '0') ? ' / ' . esc($contactMobile2) : '' ?></span></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-md-6">
        <div class="ipd-adm-card" style="border-top: 3px solid #0ea5e9;">
            <div class="ipd-adm-card-hdr">
                <span><i class="bi bi-hospital text-info me-2"></i>Admission &amp; Stay</span>
                <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle font-monospace"><?= esc($ipd->ipd_code ?? '') ?></span>
            </div>
            <div class="p-3">
                <div class="ipd-adm-kv"><span class="k">Admit Date &amp; Time</span><span class="v"><?= esc($ipd->str_register_date ?? '') ?> &middot; <?= esc($regTimeInput) ?></span></div>
                <div class="ipd-adm-kv"><span class="k">Discharge Date</span><span class="v"><?= ! empty($ipd->str_discharge_date) ? esc($ipd->str_discharge_date) : '<span class="badge bg-success-subtle text-success">Active Inpatient</span>' ?></span></div>
                <div class="ipd-adm-kv"><span class="k">Length of Stay</span><span class="v"><?= esc($ipd->no_days ?? '1') ?> Day(s)</span></div>
                <div class="ipd-adm-kv"><span class="k">Bed / Ward</span><span class="v"><?= esc($ipd->bed_no ?: 'Unassigned') ?></span></div>
                <div class="ipd-adm-kv"><span class="k">Insurance / Payer</span><span class="v"><?= esc($ipd->ins_company_name ?: 'Direct Cash') ?></span></div>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-md-12">
        <div class="ipd-adm-card" style="border-top: 3px solid #10b981;">
            <div class="ipd-adm-card-hdr">
                <span><i class="bi bi-heart-pulse text-success me-2"></i>Clinical &amp; Treating Team</span>
                <span class="badge <?= (int) ($ipd->case_type ?? 0) === 1 ? 'bg-danger' : 'bg-light text-dark border' ?>"><?= esc($admissionMode) ?></span>
            </div>
            <div class="p-3">
                <div class="ipd-adm-kv"><span class="k">Department</span><span class="v"><?= esc($departmentName) ?></span></div>
                <div class="ipd-adm-kv"><span class="k">Referred By</span><span class="v"><?= esc($referByName) ?></span></div>
                <?php if ($problemText !== '') : ?>
                    <div class="ipd-adm-kv"><span class="k">Diagnosis / Problem</span><span class="v"><?= esc($problemText) ?></span></div>
                <?php endif; ?>
                <?php if ($remarkText !== '') : ?>
                    <div class="ipd-adm-kv"><span class="k">Remark</span><span class="v fw-normal text-muted"><?= esc($remarkText) ?></span></div>
                <?php endif; ?>
                <div class="pt-2">
                    <div class="small text-muted mb-1">Assigned Treating Doctors</div>
                    <?php if (! empty($doctorSummary)) : ?>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach ($doctorSummary as $doctorName) : ?>
                                <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle"><i class="bi bi-person-badge me-1"></i><?= esc($doctorName) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php else : ?>
                        <span class="small text-muted">No doctor assigned.</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($canEditAdmission) : ?>
<div class="modal fade" id="<?= esc($modalId) ?>" tabindex="-1" aria-labelledby="<?= esc($modalId) ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light py-2 px-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="<?= esc($modalId) ?>Label">
                        <i class="bi bi-pencil-square text-primary me-2"></i>Edit Admission Details
                    </h5>
                    <small class="text-muted">Update timing, MLC mode, department, referral, treating doctors &amp; clinical notes</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="<?= esc($formId) ?>" action="<?= site_url('billing/ipd/panel/' . (int) ($ipd->id ?? 0) . '/admission') ?>" method="post">
                <div class="modal-body p-3">
                    <div id="<?= esc($alertId) ?>"></div>

                    <div class="ipd-adm-sec-title"><i class="bi bi-1-circle-fill text-primary"></i>Timing, Mode &amp; Department</div>
                    <div class="row g-3 mb-3">
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Admission Date</label>
                            <input type="date" name="register_date" class="form-control form-control-sm" value="<?= esc($registerDateInput) ?>" required>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Admission Time</label>
                            <input type="time" name="reg_time" class="form-control form-control-sm" value="<?= esc($regTimeInput) ?>" step="60" required>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small fw-semibold d-block mb-1">Admission Mode</label>
                            <div class="btn-group btn-group-sm w-100" role="group">
                                <input class="btn-check" type="radio" name="case_type" id="case_type_non_mlc_<?= (int) ($ipd->id ?? 0) ?>" value="0" <?= (int) ($ipd->case_type ?? 0) !== 1 ? 'checked' : '' ?>>
                                <label class="btn btn-outline-secondary" for="case_type_non_mlc_<?= (int) ($ipd->id ?? 0) ?>">NON MLC</label>
                                <input class="btn-check" type="radio" name="case_type" id="case_type_mlc_<?= (int) ($ipd->id ?? 0) ?>" value="1" <?= (int) ($ipd->case_type ?? 0) === 1 ? 'checked' : '' ?>>
                                <label class="btn btn-outline-danger" for="case_type_mlc_<?= (int) ($ipd->id ?? 0) ?>">MLC</label>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Department</label>
                            <select name="dept_id" class="form-select form-select-sm">
                                <option value="0">Select Department</option>
                                <?php foreach ($departments as $department) : ?>
                                    <option value="<?= (int) ($department->iId ?? 0) ?>" <?= (int) ($department->iId ?? 0) === (int) ($ipd->dept_id ?? 0) ? 'selected' : '' ?>><?= esc($department->vName ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-12">
                            <label class="form-label small fw-semibold mb-1">Referred By</label>
                            <input type="hidden" name="refer_by" id="refer_by" value="<?= (int) ($ipd->refer_by ?? 0) ?>">
                            <input class="form-control form-control-sm" id="refer_by_search" list="refer_by_options" placeholder="Type to search referral" autocomplete="off"
                                value="<?= esc($referByName !== 'Not set' ? $referByName : '') ?>">
                            <datalist id="refer_by_options">
                                <?php foreach ($referMaster as $refer) : ?>
                                    <option value="<?= esc(trim((string) (($refer->title ?? '') . ' ' . ($refer->f_name ?? '')))) ?>" data-id="<?= (int) ($refer->id ?? 0) ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div class="ipd-adm-sec-title mb-0"><i class="bi bi-2-circle-fill text-primary"></i>Assigned Treating Doctors</div>
                        <input type="text" class="form-control form-control-sm" style="max-width: 240px;" id="ipdAdmDocFilter_<?= (int) ($ipd->id ?? 0) ?>" placeholder="Filter doctors...">
                    </div>
                    <div class="border rounded-3 p-2 bg-light-subtle mb-3" style="max-height: 210px; overflow-y: auto;">
                        <div class="row g-2" id="ipdAdmDocGrid_<?= (int) ($ipd->id ?? 0) ?>">
                            <?php foreach ($availableDoctors as $doctor) : ?>
                                <?php $docLabel = (string) ($doctor->DocSpecName ?? $doctor->p_fname ?? ''); ?>
                                <div class="col-lg-4 col-md-6 col-12 ipd-adm-doc-item">
                                    <label class="ipd-adm-doc-card" title="<?= esc($docLabel) ?>">
                                        <input class="form-check-input" type="checkbox" name="doc_id[]" value="<?= (int) ($doctor->id ?? 0) ?>" <?= in_array((int) ($doctor->id ?? 0), $selectedDoctorIds, true) ? 'checked' : '' ?>>
                                        <span class="ipd-adm-doc-name"><?= esc($docLabel) ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($availableDoctors)) : ?>
                                <div class="col-12 text-muted small">No active doctors available.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="ipd-adm-sec-title"><i class="bi bi-3-circle-fill text-primary"></i>Next of Kin / Attendant Contact</div>
                    <div class="row g-2 mb-3">
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Contact Name</label>
                            <input type="text" name="contact_person_Name" class="form-control form-control-sm" maxlength="50" value="<?= esc($contactPersonName) ?>" placeholder="Name of contact person">
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Relation</label>
                            <input type="text" name="relation" class="form-control form-control-sm" maxlength="50" value="<?= esc($contactRelation) ?>" placeholder="e.g. Father, Spouse">
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Primary Phone</label>
                            <input type="text" name="P_mobile1" class="form-control form-control-sm" maxlength="50" value="<?= esc($contactMobile1) ?>" placeholder="Primary mobile">
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Alternate Phone</label>
                            <input type="text" name="P_mobile2" class="form-control form-control-sm" maxlength="50" value="<?= esc($contactMobile2) ?>" placeholder="Secondary mobile">
                        </div>
                    </div>

                    <div class="ipd-adm-sec-title"><i class="bi bi-4-circle-fill text-primary"></i>Clinical Diagnosis &amp; Remarks</div>
                    <div class="row g-2">
                        <div class="col-lg-6 col-md-12">
                            <label class="form-label small fw-semibold mb-1">Problem / Provisional Diagnosis</label>
                            <input type="text" name="problem" class="form-control form-control-sm" maxlength="200" value="<?= esc($problemText) ?>" placeholder="Presenting problem or ICD-10 diagnosis">
                        </div>
                        <div class="col-lg-6 col-md-12">
                            <label class="form-label small fw-semibold mb-1">Clinical / Billing Remark</label>
                            <textarea name="remark" class="form-control form-control-sm" rows="2" placeholder="Additional remarks"><?= esc($remarkText) ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary px-3">
                        <i class="bi bi-check2-circle me-1"></i>Save Admission Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function() {
        var docFilter = document.getElementById('ipdAdmDocFilter_<?= (int) ($ipd->id ?? 0) ?>');
        var docGrid = document.getElementById('ipdAdmDocGrid_<?= (int) ($ipd->id ?? 0) ?>');
        if (docFilter && docGrid) {
            docFilter.addEventListener('input', function() {
                var q = (this.value || '').trim().toLowerCase();
                docGrid.querySelectorAll('.ipd-adm-doc-item').forEach(function(item) {
                    var txt = (item.textContent || '').toLowerCase();
                    item.style.display = (!q || txt.indexOf(q) >= 0) ? '' : 'none';
                });
            });
        }

        var form = document.getElementById('<?= esc($formId) ?>');
        var alertBox = document.getElementById('<?= esc($alertId) ?>');
        var modalEl = document.getElementById('<?= esc($modalId) ?>');
        if (!form || !window.jQuery) {
            return;
        }

        function renderAlert(type, message) {
            if (!alertBox) {
                return;
            }
            alertBox.innerHTML = '<div class="alert alert-' + type + ' py-2 mb-3">' + message + '</div>';
        }

        function setSavingState(isSaving) {
            var submitButton = form.querySelector('button[type="submit"]');
            if (!submitButton) {
                return;
            }
            submitButton.disabled = isSaving;
            submitButton.innerHTML = isSaving
                ? '<span class="spinner-border spinner-border-sm me-1"></span>Saving...'
                : '<i class="bi bi-check2-circle me-1"></i>Save Admission Changes';
        }

        function syncReferByValue() {
            var hiddenInput = document.getElementById('refer_by');
            var searchInput = document.getElementById('refer_by_search');
            var optionsList = document.getElementById('refer_by_options');
            if (!hiddenInput || !searchInput || !optionsList) {
                return;
            }
            var typedValue = (searchInput.value || '').trim().toUpperCase();
            var matchedId = '0';
            optionsList.querySelectorAll('option').forEach(function(option) {
                if (matchedId !== '0') {
                    return;
                }
                if (((option.value || '').trim().toUpperCase()) === typedValue) {
                    matchedId = option.getAttribute('data-id') || '0';
                }
            });
            hiddenInput.value = matchedId;
        }

        $('#refer_by_search').on('input change blur', syncReferByValue);

        form.addEventListener('submit', function(event) {
            event.preventDefault();
            syncReferByValue();
            setSavingState(true);
            if (alertBox) {
                alertBox.innerHTML = '';
            }

            $.ajax({
                url: form.getAttribute('action'),
                type: 'POST',
                dataType: 'json',
                data: $(form).serialize()
            }).done(function(response) {
                if (!response || Number(response.update || 0) !== 1) {
                    renderAlert('danger', response && response.message ? response.message : 'Unable to update admission details.');
                    return;
                }

                // Cleanly close modal & backdrop before replacing tab HTML
                if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                    var inst = window.bootstrap.Modal.getInstance(modalEl);
                    if (inst) {
                        inst.hide();
                    }
                }
                document.querySelectorAll('.modal-backdrop').forEach(function(b) { b.remove(); });
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('padding-right');
                document.body.style.removeProperty('overflow');

                if (response.html) {
                    $('#tab_admission_content').html(response.html);
                }

                if (response.header) {
                    $(document).trigger('ipd:admission-updated', [response.header]);
                }

                if (typeof window.notify === 'function') {
                    window.notify('success', 'Admission Updated', response.message || 'Admission details updated.');
                }
            }).fail(function(xhr) {
                var message = 'Unable to update admission details.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                renderAlert('danger', message);
            }).always(function() {
                setSavingState(false);
            });
        });
    })();
</script>
<?php endif; ?>
