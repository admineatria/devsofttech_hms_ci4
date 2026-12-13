<?php
$doctorRegNo = '';
$doctorHprId = '';
$hospitalDefaultOpdDays = (int) ($hospital_default_opd_valid_no_days ?? 5);
if ($hospitalDefaultOpdDays < 1) {
    $hospitalDefaultOpdDays = 5;
}
$existingDoctorOpdDays = (! empty($data) && ! empty($data[0])) ? (int) ($data[0]->opd_valid_no_days ?? 0) : 0;
$doctorOpdValidNoDays = (int) ($doctor_opd_valid_no_days ?? ($existingDoctorOpdDays > 0 ? $existingDoctorOpdDays : $hospitalDefaultOpdDays));
if ($doctorOpdValidNoDays < 1) {
    $doctorOpdValidNoDays = $hospitalDefaultOpdDays;
}
if (! empty($data) && ! empty($data[0])) {
    foreach (['nmc_reg_no', 'mci_reg_no', 'registration_no', 'reg_no', 'doctor_reg_no', 'doc_reg_no', 'council_reg_no'] as $regField) {
        if (isset($data[0]->{$regField}) && trim((string) $data[0]->{$regField}) !== '') {
            $doctorRegNo = trim((string) $data[0]->{$regField});
            break;
        }
    }

    if ($doctorRegNo === '') {
        $shortDescription = trim((string) ($data[0]->doc_sign ?? ''));
        if ($shortDescription !== '') {
            $normalizedShortDescription = preg_replace('/\s+/', ' ', $shortDescription);
            if ($normalizedShortDescription !== null) {
                if (preg_match('/(?:reg(?:istration)?\s*(?:no|number)?\s*[:\-]?\s*)([A-Z0-9\/-]{4,})/i', $normalizedShortDescription, $matches) === 1 && ! empty($matches[1])) {
                    $doctorRegNo = trim((string) $matches[1]);
                }
            }
        }
    }

    foreach (['hpr_id', 'hpr_no', 'hpr_number'] as $hprField) {
        if (isset($data[0]->{$hprField}) && trim((string) $data[0]->{$hprField}) !== '') {
            $doctorHprId = trim((string) $data[0]->{$hprField});
            break;
        }
    }
}

$doctorDobValue = '';
if (! empty($data) && ! empty($data[0]) && ! empty($data[0]->dob)) {
    $doctorDobValue = trim((string) $data[0]->dob);
}
?>
<?php if (! empty($data)) : ?>
    <?php
    $doc = $data[0];
    $docFullName = trim(($doc->p_title ?? '') . ' ' . ($doc->p_fname ?? ''));
    $docInitial = strtoupper(substr(trim((string) ($doc->p_fname ?? 'D')), 0, 1));
    $templateFieldSet = array_flip($template_fields ?? []);
    $templateOptions = $template_options ?? [];
    $opdPrintTemplateOptions = $opd_print_template_options ?? [];
    ?>
    <div id="doctorProfileContainer">
        <!-- Main Doctor Profile Card -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center fw-bold bg-primary text-white rounded-circle flex-shrink-0" style="width: 42px; height: 42px; font-size: 16px;">
                        <?= esc($docInitial) ?>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h4 class="card-title mb-0 fw-bold text-dark"><?= esc($docFullName) ?></h4>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace">DOC-<?= (int) ($doc->id ?? 0) ?></span>
                        </div>
                        <div class="text-muted small">Update profile details, print templates, mobile app security, specialities, and fees</div>
                    </div>
                </div>
                <div class="card-tools ms-auto">
                    <button class="btn btn-outline-secondary btn-sm" type="button" onclick="load_form_div('<?= base_url('setting/admin/doctor') ?>','maindiv','Doctor Master');">
                        <i class="bi bi-arrow-left me-1"></i> Back to Doctor List
                    </button>
                </div>
            </div>

            <div class="card-body p-4">
                <div class="jsError"></div>
                <form action="<?= base_url('setting/admin/doctor/update') ?>" method="post" role="form" class="form1" id="frm_doctor_profile">
                    <?= csrf_field() ?>
                    <input type="hidden" name="doc_id" id="doc_id" value="<?= esc($doc->id ?? '') ?>" />

                    <!-- Section 1: Basic Profile & Contact -->
                    <div class="mb-4">
                        <h6 class="fw-bold text-primary text-uppercase border-bottom pb-2 mb-3">
                            <i class="bi bi-person-badge me-1"></i> Basic Profile &amp; Contact
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-2">
                                <label class="form-label fw-semibold small" for="select_title">Title</label>
                                <select class="form-select" name="select_title" id="select_title">
                                    <option value="Dr." <?= combo_checked('Dr.', $doc->p_title ?? '') ?>>Dr.</option>
                                    <option value="Mr" <?= combo_checked('Mr', $doc->p_title ?? '') ?>>Mr.</option>
                                    <option value="Ms" <?= combo_checked('Ms', $doc->p_title ?? '') ?>>Ms.</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold small" for="input_name">Full Name <span class="text-danger">*</span></label>
                                <input class="form-control" id="input_name" name="input_name" placeholder="Full Name" type="text" value="<?= esc($doc->p_fname ?? '') ?>" required />
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold small" for="input_email">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                                    <input class="form-control" id="input_email" name="input_email" placeholder="doctor@hospital.com" type="email" value="<?= esc($doc->email1 ?? '') ?>" />
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold small d-block">Gender</label>
                                <div class="d-flex align-items-center gap-3 pt-1">
                                    <div class="form-check">
                                        <input class="form-check-input" name="optionsRadios_gender" id="options_gender1" value="1" <?= radio_checked(1, $doc->gender ?? '') ?> type="radio">
                                        <label class="form-check-label" for="options_gender1">Male</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" name="optionsRadios_gender" id="options_gender2" value="2" <?= radio_checked(2, $doc->gender ?? '') ?> type="radio">
                                        <label class="form-check-label" for="options_gender2">Female</label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small" for="input_mphone1">Phone Number</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-telephone text-muted"></i></span>
                                    <input class="form-control" id="input_mphone1" name="input_mphone1" placeholder="Phone Number" type="text" value="<?= esc($doc->mphone1 ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small" for="datepicker_dob">Date of Birth</label>
                                <input class="form-control" id="datepicker_dob" name="datepicker_dob" value="<?= esc($doctorDobValue) ?>" type="date" />
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small" for="input_opd_valid_no_days">OPD Validity (Days)</label>
                                <input class="form-control" id="input_opd_valid_no_days" name="input_opd_valid_no_days" placeholder="5" type="number" min="1" max="365" value="<?= esc((string) $doctorOpdValidNoDays) ?>" />
                                <div class="form-text">Hospital default: <?= esc((string) $hospitalDefaultOpdDays) ?> day(s)</div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold small" for="input_doc_reg_no">Doctor Registration No. (NMC / MCI)</label>
                                <input class="form-control" id="input_doc_reg_no" name="input_doc_reg_no" placeholder="NMC/MCI Registration No." type="text" value="<?= esc($doctorRegNo) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small" for="input_hpr_id">ABDM HPR ID</label>
                                <input class="form-control" id="input_hpr_id" name="input_hpr_id" placeholder="ABDM HPR ID" type="text" value="<?= esc($doctorHprId) ?>">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold small" for="txt_doc_sign">Short Description / Qualifications</label>
                                <textarea class="form-control" id="txt_doc_sign" name="txt_doc_sign" rows="2" placeholder="e.g., MBBS, MS (General Surgery)"><?= esc($doc->doc_sign ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Print & Prescription Templates -->
                    <?php if (! empty($templateFieldSet)) : ?>
                        <div class="mb-4">
                            <h6 class="fw-bold text-primary text-uppercase border-bottom pb-2 mb-3">
                                <i class="bi bi-printer me-1"></i> Print &amp; Prescription Templates
                            </h6>
                            <div class="row g-3">
                                <?php if (isset($templateFieldSet['opd_print_format'])) : ?>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small">OPD Print Template</label>
                                        <select class="form-select" name="tmpl_opd_print_format">
                                            <option value="">-- Select Template --</option>
                                            <?php foreach ($opdPrintTemplateOptions as $tmpl) : ?>
                                                <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($doc->opd_print_format ?? '')))) ?>><?= esc($tmpl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <?php if (isset($templateFieldSet['opd_blank_print'])) : ?>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small">OPD Blank Head Template</label>
                                        <select class="form-select" name="tmpl_opd_blank_print">
                                            <option value="">-- Select Template --</option>
                                            <?php foreach ($templateOptions as $tmpl) : ?>
                                                <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($doc->opd_blank_print ?? '')))) ?>><?= esc($tmpl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <?php if (isset($templateFieldSet['opd_cont_paper_print'])) : ?>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small">OPD Continuation Paper Template</label>
                                        <select class="form-select" name="tmpl_opd_cont_paper_print">
                                            <option value="">-- Select Template --</option>
                                            <?php foreach ($templateOptions as $tmpl) : ?>
                                                <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($doc->opd_cont_paper_print ?? '')))) ?>><?= esc($tmpl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <?php if (isset($templateFieldSet['opd_day_care_template'])) : ?>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small">Daycare Template</label>
                                        <select class="form-select" name="tmpl_opd_day_care_template">
                                            <option value="">-- Select Template --</option>
                                            <?php foreach ($templateOptions as $tmpl) : ?>
                                                <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($doc->opd_day_care_template ?? '')))) ?>><?= esc($tmpl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <?php if (isset($templateFieldSet['rx_pre_print_letter_head_format'])) : ?>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small">Rx Pre-Print Letterhead</label>
                                        <select class="form-select" name="tmpl_rx_pre_print_letter_head_format">
                                            <option value="">-- Select Template --</option>
                                            <?php foreach ($templateOptions as $tmpl) : ?>
                                                <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($doc->rx_pre_print_letter_head_format ?? '')))) ?>><?= esc($tmpl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <?php if (isset($templateFieldSet['rx_blank_letter_head'])) : ?>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small">Rx Blank Letterhead</label>
                                        <select class="form-select" name="tmpl_rx_blank_letter_head">
                                            <option value="">-- Select Template --</option>
                                            <?php foreach ($templateOptions as $tmpl) : ?>
                                                <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($doc->rx_blank_letter_head ?? '')))) ?>><?= esc($tmpl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <?php if (isset($templateFieldSet['rx_plain_paper'])) : ?>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small">Rx Plain Paper</label>
                                        <select class="form-select" name="tmpl_rx_plain_paper">
                                            <option value="">-- Select Template --</option>
                                            <?php foreach ($templateOptions as $tmpl) : ?>
                                                <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($doc->rx_plain_paper ?? '')))) ?>><?= esc($tmpl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Section 3: Mobile App Security -->
                    <div class="mb-4">
                        <h6 class="fw-bold text-primary text-uppercase border-bottom pb-2 mb-3">
                            <i class="bi bi-phone me-1"></i> DoctorCare Mobile App Security
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="p-3 bg-warning-subtle border border-warning rounded h-100">
                                    <label class="form-label fw-bold small text-dark mb-1" for="doctor_app_pin">
                                        <i class="bi bi-key me-1"></i> Doctor Mobile App Security PIN
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <input type="password" maxlength="6" class="form-control" id="doctor_app_pin" name="app_pin" placeholder="Set or update 4-6 digit PIN" autocomplete="new-password">
                                        <button type="button" class="btn btn-outline-secondary" id="btn_toggle_doc_pin" title="Show/Hide PIN">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                    <div class="form-text text-dark opacity-75 mb-0">Used by the doctor to login/unlock the DoctorCare PWA App. Leave blank to keep existing PIN.</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light border rounded h-100">
                                    <label class="form-label fw-bold small text-dark mb-1" for="doctor_device_code">
                                        <i class="bi bi-shield-lock me-1"></i> Device Security Code
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" maxlength="10" class="form-control font-monospace fw-bold" id="doctor_device_code" name="device_code" value="<?= esc($doc->device_code ?? '') ?>" placeholder="6-digit security code">
                                        <button type="button" class="btn btn-outline-secondary" id="btn_copy_doc_code" title="Copy Device Code">
                                            <i class="bi bi-clipboard"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-primary" id="btn_regen_doc_code" title="Generate New Code">
                                            <i class="bi bi-arrow-repeat me-1"></i>New
                                        </button>
                                    </div>
                                    <div class="form-text mb-0">Provided by HMS Admin for the doctor's first-time mobile device pairing.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end align-items-center gap-2 pt-3 border-top">
                        <button type="button" class="btn btn-outline-secondary" onclick="load_form_div('<?= base_url('setting/admin/doctor') ?>','maindiv','Doctor Master');">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary px-4" id="btn_save_doctor_profile">
                            <i class="bi bi-check-lg me-1"></i> Save Profile Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Secondary Configuration: Specialities & Fees (Saved immediately via AJAX) -->
        <div class="row g-3">
            <!-- Specialities Card -->
            <div class="col-lg-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bi bi-journal-medical text-primary me-1"></i> Specialities
                        </h6>
                        <span class="badge bg-light text-secondary border">Instant Save</span>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <div id="sho_specility" class="mb-3 flex-grow-1">
                            <?php if (! empty($doc_spec_a)) : ?>
                                <div class="list-group list-group-flush border rounded">
                                    <?php foreach ($doc_spec_a as $row) : ?>
                                        <div class="list-group-item d-flex align-items-center justify-content-between py-2 px-3">
                                            <span class="fw-medium text-dark small">
                                                <i class="bi bi-dot text-primary fs-5 align-middle"></i><?= esc($row->SpecName ?? '') ?>
                                            </span>
                                            <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="remove_doc_spec(<?= (int) ($row->doc_spec_id ?? 0) ?>)" title="Remove Speciality">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </div>
                                    <?php endforeach ?>
                                </div>
                            <?php else : ?>
                                <div class="text-center text-muted small py-3 border rounded bg-light">
                                    No specialities assigned yet.
                                </div>
                            <?php endif ?>
                        </div>

                        <div class="p-2 bg-light rounded border">
                            <label class="form-label small fw-semibold text-secondary mb-1" for="doc_spec">Assign Speciality</label>
                            <div class="input-group input-group-sm">
                                <select class="form-select" name="doc_spec" id="doc_spec">
                                    <option value="0">-- Select Speciality --</option>
                                    <?php foreach ($doc_spec_l as $row) : ?>
                                        <option value="<?= esc($row->id ?? '') ?>"><?= esc($row->SpecName ?? '') ?></option>
                                    <?php endforeach ?>
                                </select>
                                <button type="button" class="btn btn-primary" onclick="add_doc_spec()">
                                    <i class="bi bi-plus-lg me-1"></i>Add
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- OPD & IPD Fees Column -->
            <div class="col-lg-8">
                <!-- OPD Fees Card -->
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bi bi-currency-rupee text-success me-1"></i> OPD Consultation Fees
                        </h6>
                        <span class="badge bg-light text-secondary border">Instant Save</span>
                    </div>
                    <div class="card-body">
                        <div class="show_fee_list table-responsive mb-3">
                            <table class="table table-hover table-sm align-middle mb-0 border">
                                <thead class="table-light">
                                    <tr>
                                        <th>Fee Type</th>
                                        <th>Description</th>
                                        <th class="text-end" style="width: 120px;">Amount (₹)</th>
                                        <th class="text-end" style="width: 100px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($doc_fee_list as $row) : ?>
                                        <tr>
                                            <td class="fw-medium"><?= esc($row->fee_type ?? '') ?></td>
                                            <td class="text-muted small"><?= esc($row->doc_fee_desc ?? '-') ?></td>
                                            <td class="text-end font-monospace fw-semibold">
                                                <?= ($row->amount !== null && $row->amount !== '') ? esc(number_format((float) $row->amount, 2)) : '<span class="text-muted">-</span>' ?>
                                            </td>
                                            <td class="text-end">
                                                <?php if (! empty($row->id)) : ?>
                                                    <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="remove_fees(<?= (int) $row->id ?>)">
                                                        <i class="bi bi-trash3"></i> Remove
                                                    </button>
                                                <?php else : ?>
                                                    <span class="badge bg-secondary-subtle text-secondary">Not Set</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="p-2 bg-light rounded border">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold text-secondary mb-1" for="fee_type">Fee Type</label>
                                    <select class="form-select form-select-sm" name="fee_type" id="fee_type">
                                        <?php foreach ($doc_fee_type as $row) : ?>
                                            <option value="<?= esc($row->id ?? '') ?>"><?= esc($row->fee_type ?? '') ?></option>
                                        <?php endforeach ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold text-secondary mb-1" for="input_fee_desc">Description</label>
                                    <input class="form-control form-control-sm" id="input_fee_desc" name="input_fee_desc" placeholder="e.g., New Patient" type="text" />
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold text-secondary mb-1" for="input_fee_amount">Amount</label>
                                    <input class="form-control form-control-sm" id="input_fee_amount" name="input_fee_amount" placeholder="0.00" type="number" step="0.01" min="0" />
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-primary btn-sm w-100" id="btn_add_fee" onclick="add_fees()">
                                        <i class="bi bi-plus-lg"></i> Add
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- IPD Fees Card -->
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bi bi-hospital text-info me-1"></i> IPD Visit / Consultation Fees
                        </h6>
                        <span class="badge bg-light text-secondary border">Instant Save</span>
                    </div>
                    <div class="card-body">
                        <div class="show_ipd_fee_list table-responsive mb-3">
                            <table class="table table-hover table-sm align-middle mb-0 border">
                                <thead class="table-light">
                                    <tr>
                                        <th>Fee Type</th>
                                        <th>Description</th>
                                        <th class="text-end" style="width: 120px;">Amount (₹)</th>
                                        <th class="text-end" style="width: 100px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($doc_ipd_fee_list as $row) : ?>
                                        <tr>
                                            <td class="fw-medium"><?= esc($row->fee_type ?? '') ?></td>
                                            <td class="text-muted small"><?= esc($row->doc_fee_desc ?? '-') ?></td>
                                            <td class="text-end font-monospace fw-semibold">
                                                <?= ($row->amount !== null && $row->amount !== '') ? esc(number_format((float) $row->amount, 2)) : '<span class="text-muted">-</span>' ?>
                                            </td>
                                            <td class="text-end">
                                                <?php if (! empty($row->id)) : ?>
                                                    <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="remove_ipd_fees(<?= (int) $row->id ?>)">
                                                        <i class="bi bi-trash3"></i> Remove
                                                    </button>
                                                <?php else : ?>
                                                    <span class="badge bg-secondary-subtle text-secondary">Not Set</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="p-2 bg-light rounded border">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold text-secondary mb-1" for="ipd_fee_type">Fee Type</label>
                                    <select class="form-select form-select-sm" name="ipd_fee_type" id="ipd_fee_type">
                                        <?php foreach ($doc_ipd_fee_type as $row) : ?>
                                            <option value="<?= esc($row->id ?? '') ?>"><?= esc($row->fee_type ?? '') ?></option>
                                        <?php endforeach ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold text-secondary mb-1" for="ipd_input_fee_desc">Description</label>
                                    <input class="form-control form-control-sm" id="ipd_input_fee_desc" name="ipd_input_fee_desc" placeholder="e.g., Daily ICU Visit" type="text" />
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold text-secondary mb-1" for="ipd_input_fee_amount">Amount</label>
                                    <input class="form-control form-control-sm" id="ipd_input_fee_amount" name="ipd_input_fee_amount" placeholder="0.00" type="number" step="0.01" min="0" />
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-primary btn-sm w-100" id="btn_add_ipd_fee" onclick="add_ipd_fees()">
                                        <i class="bi bi-plus-lg"></i> Add
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            var form = document.getElementById('frm_doctor_profile');
            if (!form || !window.jQuery) {
                return;
            }

            $(form).on('submit', function(event) {
                event.preventDefault();
                var $btn = $('#btn_save_doctor_profile');
                var originalHtml = $btn.html();
                $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

                $.post('<?= base_url('setting/admin/doctor/update') ?>', $(form).serialize(), function(data) {
                    if (typeof notify === 'function') {
                        if (data.update == 0) {
                            notify('error', 'Please Attention', data.error_text || 'Unable to save doctor profile.');
                        } else {
                            notify('success', 'Saved', data.showcontent || 'Data Saved successfully');
                        }
                    }
                    updateCsrf(data);
                }, 'json').fail(function() {
                    if (typeof notify === 'function') {
                        notify('error', 'Error', 'Failed to save doctor profile. Please try again.');
                    }
                }).always(function() {
                    $btn.prop('disabled', false).html(originalHtml);
                });
            });

            $('#btn_toggle_doc_pin').on('click', function() {
                var $pin = $('#doctor_app_pin');
                var isPassword = $pin.attr('type') === 'password';
                $pin.attr('type', isPassword ? 'text' : 'password');
                $(this).find('i').toggleClass('bi-eye bi-eye-slash');
            });

            $('#btn_copy_doc_code').on('click', function() {
                var code = $('#doctor_device_code').val() || '';
                if (!code) return;
                var $icon = $(this).find('i');
                var onCopied = function() {
                    $icon.attr('class', 'bi bi-check-lg text-success');
                    setTimeout(function() { $icon.attr('class', 'bi bi-clipboard'); }, 1500);
                    if (typeof notify === 'function') {
                        notify('success', 'Copied', 'Device Security Code copied: ' + code);
                    }
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(code).then(onCopied).catch(function() {
                        prompt('Copy Device Security Code:', code);
                    });
                } else {
                    prompt('Copy Device Security Code:', code);
                }
            });

            $('#btn_regen_doc_code').on('click', function() {
                var docId = parseInt($('#doc_id').val(), 10) || 0;
                var csrf = getCsrfPair();
                if (docId > 0) {
                    var payload = { id: docId };
                    payload[csrf.name] = csrf.value;
                    $.post('<?= base_url('setting/admin/doctor/regenerate-device-code') ?>', payload, function(resp) {
                        if (resp && resp.ok && resp.device_code) {
                            $('#doctor_device_code').val(resp.device_code);
                            if (typeof notify === 'function') {
                                notify('success', 'Updated', 'New Device Security Code generated.');
                            }
                        } else {
                            $('#doctor_device_code').val(Math.floor(100000 + Math.random() * 900000).toString());
                        }
                        updateCsrf(resp);
                    }, 'json').fail(function() {
                        $('#doctor_device_code').val(Math.floor(100000 + Math.random() * 900000).toString());
                    });
                } else {
                    $('#doctor_device_code').val(Math.floor(100000 + Math.random() * 900000).toString());
                }
            });
        })();

        function getCsrfPair() {
            var input = document.querySelector('#frm_doctor_profile input[name="<?= csrf_token() ?>"]') || document.querySelector('input[name="<?= csrf_token() ?>"]');
            if (!input) {
                return { name: '<?= csrf_token() ?>', value: '<?= csrf_hash() ?>' };
            }
            return { name: input.getAttribute('name'), value: input.value };
        }

        function updateCsrf(data) {
            if (!data || !data.csrfName || !data.csrfHash) {
                return;
            }
            document.querySelectorAll('input[name="' + data.csrfName + '"]').forEach(function(input) {
                input.value = data.csrfHash;
            });
        }

        function add_fees() {
            var csrf = getCsrfPair();

            $.post('<?= base_url('setting/admin/doctor/fee/add') ?>',
                {
                    "fee_type": $('#fee_type').val(),
                    "doc_id": $('#doc_id').val(),
                    "input_fee_desc": $('#input_fee_desc').val(),
                    "input_fee_amount": $('#input_fee_amount').val(),
                    [csrf.name]: csrf.value
                }, function(data) {
                    if (data.inser_id == 0) {
                        if (typeof notify === 'function') {
                            notify('error', 'Please Attention', data.error_text);
                        }
                    } else {
                        $('div.show_fee_list').html(data.show_fee_list);
                        $('#input_fee_desc').val('');
                        $('#input_fee_amount').val('');
                        if (typeof notify === 'function') {
                            notify('success', 'OPD Fee', data.showcontent);
                        }
                    }
                    updateCsrf(data);
                }, 'json');
        }

        function remove_fees(rid) {
            var csrf = getCsrfPair();

            $.post('<?= base_url('setting/admin/doctor/fee/remove') ?>',
                {
                    "rid": rid,
                    "doc_id": $('#doc_id').val(),
                    [csrf.name]: csrf.value
                }, function(data) {
                    if (data.update == 0) {
                        if (typeof notify === 'function') {
                            notify('error', 'Please Attention', data.error_text);
                        }
                    } else {
                        $('div.show_fee_list').html(data.show_fee_list);
                        if (typeof notify === 'function') {
                            notify('success', 'OPD Fee', data.showcontent);
                        }
                    }
                    updateCsrf(data);
                }, 'json');
        }

        function add_ipd_fees() {
            var csrf = getCsrfPair();

            $.post('<?= base_url('setting/admin/doctor/ipd-fee/add') ?>',
                {
                    "fee_type": $('#ipd_fee_type').val(),
                    "doc_id": $('#doc_id').val(),
                    "input_fee_desc": $('#ipd_input_fee_desc').val(),
                    "input_fee_amount": $('#ipd_input_fee_amount').val(),
                    [csrf.name]: csrf.value
                }, function(data) {
                    if (data.inser_id == 0) {
                        if (typeof notify === 'function') {
                            notify('error', 'Please Attention', data.error_text);
                        }
                    } else {
                        $('div.show_ipd_fee_list').html(data.show_fee_list);
                        $('#ipd_input_fee_desc').val('');
                        $('#ipd_input_fee_amount').val('');
                        if (typeof notify === 'function') {
                            notify('success', 'IPD Fee', data.showcontent);
                        }
                    }
                    updateCsrf(data);
                }, 'json');
        }

        function remove_ipd_fees(rid) {
            var csrf = getCsrfPair();

            $.post('<?= base_url('setting/admin/doctor/ipd-fee/remove') ?>',
                {
                    "rid": rid,
                    "doc_id": $('#doc_id').val(),
                    [csrf.name]: csrf.value
                }, function(data) {
                    if (data.update == 0) {
                        if (typeof notify === 'function') {
                            notify('error', 'Please Attention', data.error_text);
                        }
                    } else {
                        $('div.show_ipd_fee_list').html(data.show_fee_list);
                        if (typeof notify === 'function') {
                            notify('success', 'IPD Fee', data.showcontent);
                        }
                    }
                    updateCsrf(data);
                }, 'json');
        }

        function add_doc_spec() {
            var specVal = $('#doc_spec').val();
            if (!specVal || specVal === '0') {
                if (typeof notify === 'function') {
                    notify('warning', 'Speciality', 'Please select a speciality to add.');
                }
                return;
            }
            var csrf = getCsrfPair();

            $.post('<?= base_url('setting/admin/doctor/spec') ?>',
                {
                    "doc_spec": specVal,
                    "doc_id": $('#doc_id').val(),
                    "isadd": 1,
                    [csrf.name]: csrf.value
                }, function(data) {
                    $('#sho_specility').html(data.show_Specility_list);
                    $('#doc_spec').val('0');
                    updateCsrf(data);
                }, 'json');
        }

        function remove_doc_spec(doc_spec) {
            var csrf = getCsrfPair();

            $.post('<?= base_url('setting/admin/doctor/spec') ?>',
                {
                    "doc_spec_id": doc_spec,
                    "doc_id": $('#doc_id').val(),
                    "isadd": 0,
                    [csrf.name]: csrf.value
                }, function(data) {
                    $('#sho_specility').html(data.show_Specility_list);
                    updateCsrf(data);
                }, 'json');
        }
    </script>
<?php endif ?>
