<?php
$errors = $errors ?? session('errors');
$formData = $formData ?? [];
$doctorDobValue = trim((string) ($formData['datepicker_dob'] ?? ''));
if ($doctorDobValue !== '' && preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $doctorDobValue) === 1) {
    [$dobDay, $dobMonth, $dobYear] = explode('/', $doctorDobValue);
    $doctorDobValue = $dobYear . '-' . $dobMonth . '-' . $dobDay;
}
$hospitalDefaultOpdDays = (int) ($hospital_default_opd_valid_no_days ?? 5);
if ($hospitalDefaultOpdDays < 1) {
    $hospitalDefaultOpdDays = 5;
}
$opdValidNoDaysInput = trim((string) ($formData['input_opd_valid_no_days'] ?? (string) $hospitalDefaultOpdDays));
$templateFieldSet = array_flip($template_fields ?? []);
$templateOptions = $template_options ?? [];
$opdPrintTemplateOptions = $opd_print_template_options ?? [];
$selectedGender = (string) ($formData['optionsRadios_gender'] ?? '1');
?>
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2 border-bottom">
        <div>
            <h4 class="card-title mb-0 fw-bold text-dark">
                <i class="bi bi-person-plus-fill text-primary me-1"></i> Add New Doctor
            </h4>
            <div class="text-muted small">Register a doctor profile; specialities and consultation fees can be configured right after saving</div>
        </div>
        <div class="card-tools ms-auto">
            <button class="btn btn-outline-secondary btn-sm" type="button" onclick="load_form_div('<?= base_url('setting/admin/doctor') ?>','maindiv','Doctor Master');">
                <i class="bi bi-arrow-left me-1"></i> Back to Doctor List
            </button>
        </div>
    </div>
    <div class="card-body p-4">
        <?php if (! empty($errors)) : ?>
            <div class="alert alert-danger">
                <?php foreach ((array) $errors as $error) : ?>
                    <div><i class="bi bi-exclamation-circle me-1"></i><?= esc($error) ?></div>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <div class="jsError"></div>
        <form action="<?= base_url('setting/admin/doctor/new') ?>" method="post" role="form" class="form1" id="frm_doctor_create">
            <?= csrf_field() ?>

            <!-- Section 1: Basic Profile & Contact -->
            <div class="mb-4">
                <h6 class="fw-bold text-primary text-uppercase border-bottom pb-2 mb-3">
                    <i class="bi bi-person-badge me-1"></i> Basic Profile &amp; Contact
                </h6>
                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small" for="select_title">Title</label>
                        <select class="form-select" name="select_title" id="select_title">
                            <option value="Dr." <?= in_array(($formData['select_title'] ?? 'Dr.'), ['Dr', 'Dr.'], true) ? 'selected' : '' ?>>Dr.</option>
                            <option value="Mr" <?= ($formData['select_title'] ?? '') === 'Mr' ? 'selected' : '' ?>>Mr.</option>
                            <option value="Ms" <?= ($formData['select_title'] ?? '') === 'Ms' ? 'selected' : '' ?>>Ms.</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold small" for="input_name">Full Name <span class="text-danger">*</span></label>
                        <input class="form-control" id="input_name" name="input_name" placeholder="Full Name" type="text" value="<?= esc($formData['input_name'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold small" for="input_email">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                            <input class="form-control" id="input_email" name="input_email" placeholder="doctor@hospital.com" type="email" value="<?= esc($formData['input_email'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small d-block">Gender</label>
                        <div class="d-flex align-items-center gap-3 pt-1">
                            <div class="form-check">
                                <input class="form-check-input" name="optionsRadios_gender" id="options_gender1" value="1" type="radio" <?= $selectedGender === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="options_gender1">Male</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" name="optionsRadios_gender" id="options_gender2" value="2" type="radio" <?= $selectedGender === '2' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="options_gender2">Female</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small" for="input_mphone1">Phone Number</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-telephone text-muted"></i></span>
                            <input class="form-control" id="input_mphone1" name="input_mphone1" placeholder="Phone Number" type="text" value="<?= esc($formData['input_mphone1'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small" for="datepicker_dob">Date of Birth</label>
                        <input class="form-control" id="datepicker_dob" name="datepicker_dob" type="date" value="<?= esc($doctorDobValue) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small" for="input_opd_valid_no_days">OPD Validity (Days)</label>
                        <input class="form-control" id="input_opd_valid_no_days" name="input_opd_valid_no_days" placeholder="5" type="number" min="1" max="365" value="<?= esc($opdValidNoDaysInput) ?>">
                        <div class="form-text">Hospital default: <?= esc((string) $hospitalDefaultOpdDays) ?> day(s)</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small" for="input_doc_reg_no">Doctor Registration No. (NMC / MCI)</label>
                        <input class="form-control" id="input_doc_reg_no" name="input_doc_reg_no" placeholder="NMC/MCI Registration No." type="text" value="<?= esc($formData['input_doc_reg_no'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small" for="input_hpr_id">ABDM HPR ID</label>
                        <input class="form-control" id="input_hpr_id" name="input_hpr_id" placeholder="ABDM HPR ID" type="text" value="<?= esc($formData['input_hpr_id'] ?? '') ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small" for="txt_doc_sign">Short Description / Qualifications</label>
                        <textarea class="form-control" id="txt_doc_sign" name="txt_doc_sign" rows="2" placeholder="e.g., MBBS, MD (General Medicine)"><?= esc($formData['txt_doc_sign'] ?? '') ?></textarea>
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
                                        <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($formData['tmpl_opd_print_format'] ?? '')))) ?>><?= esc($tmpl) ?></option>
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
                                        <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($formData['tmpl_opd_blank_print'] ?? '')))) ?>><?= esc($tmpl) ?></option>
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
                                        <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($formData['tmpl_opd_cont_paper_print'] ?? '')))) ?>><?= esc($tmpl) ?></option>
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
                                        <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($formData['tmpl_opd_day_care_template'] ?? '')))) ?>><?= esc($tmpl) ?></option>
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
                                        <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($formData['tmpl_rx_pre_print_letter_head_format'] ?? '')))) ?>><?= esc($tmpl) ?></option>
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
                                        <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($formData['tmpl_rx_blank_letter_head'] ?? '')))) ?>><?= esc($tmpl) ?></option>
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
                                        <option value="<?= esc($tmpl) ?>" <?= combo_checked($tmpl, strtolower(trim((string) ($formData['tmpl_rx_plain_paper'] ?? '')))) ?>><?= esc($tmpl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-end align-items-center gap-2 pt-3 border-top">
                <button type="button" class="btn btn-outline-secondary" onclick="load_form_div('<?= base_url('setting/admin/doctor') ?>','maindiv','Doctor Master');">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-lg me-1"></i> Create Doctor
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (function() {
        var form = document.getElementById('frm_doctor_create');
        if (!form || !window.jQuery) {
            return;
        }

        $(form).on('submit', function(event) {
            event.preventDefault();
            $('#maindiv').html('<div class="p-4 text-center text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Saving doctor profile...</div>');
            $.post($(form).attr('action'), $(form).serialize())
                .done(function(html) {
                    $('#maindiv').html(html);
                })
                .fail(function() {
                    alert('Request failed. Please try again.');
                });
        });
    })();
</script>
