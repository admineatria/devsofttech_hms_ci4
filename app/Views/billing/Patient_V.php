<!-- Main content -->
<style>
    /* Hide browser autocomplete suggestions */
    input:-webkit-autofill,
    input:-webkit-autofill:hover,
    input:-webkit-autofill:focus {
        -webkit-box-shadow: 0 0 0 1000px white inset !important;
        box-shadow: 0 0 0 1000px white inset !important;
    }
    
    /* Hide autocomplete dropdown suggestions */
    input:autofill {
        background-color: white !important;
    }

    /* ABHA wizard progress track */
    .abha-progress-wrap { display:flex; align-items:flex-start; margin-bottom:24px; }
    .abha-progress-wrap .abha-node {
        display:flex; flex-direction:column; align-items:center; flex:1; position:relative;
    }
    .abha-progress-wrap .abha-node:not(:last-child)::after {
        content:''; position:absolute; top:16px; left:calc(50% + 20px);
        right:calc(-50% + 20px); height:2px; background:#dee2e6; z-index:0;
    }
    .abha-progress-wrap .abha-node.done:not(:last-child)::after { background:#28a745; }
    .abha-badge {
        width:32px; height:32px; border-radius:50%;
        display:flex; align-items:center; justify-content:center;
        font-weight:700; font-size:13px; z-index:1;
        background:#dee2e6; color:#6c757d; border:2px solid #dee2e6;
        transition: all 0.25s;
    }
    .abha-node.active .abha-badge { background:#fff; color:#007bff; border-color:#007bff; }
    .abha-node.done   .abha-badge { background:#28a745; color:#fff; border-color:#28a745; }
    .abha-node-label {
        font-size:0.72rem; text-align:center; margin-top:5px;
        color:#aaa; max-width:80px; line-height:1.2;
    }
    .abha-node.active .abha-node-label { color:#007bff; font-weight:600; }
    .abha-node.done   .abha-node-label { color:#28a745; }
    .abha-panel { border-left:3px solid #007bff; padding-left:16px; }

    /* Polished Patient Registration Form UI */
    .hms-form-section {
        background: #f8fafd;
        border: 1px solid #e2e8f0;
        border-radius: 0.6rem;
        padding: 1rem 1.15rem;
        margin-bottom: 1rem;
    }
    .hms-form-section-title {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #1e3a5f;
        margin-bottom: 0.75rem;
        padding-bottom: 0.4rem;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }
    #nperson .form-label {
        font-size: 0.84rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 0.3rem;
    }
    #nperson .form-select,
    #nperson .form-control {
        min-height: 38px;
        line-height: 1.45;
        font-size: 0.9rem;
        border-radius: 0.4rem;
    }
    #nperson .form-select {
        height: 38px;
        padding-top: 0.375rem;
        padding-bottom: 0.375rem;
        padding-right: 2.1rem;
    }
    .hms-dup-check-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.6rem;
        padding: 0.9rem 1rem;
    }
</style>
<section class="content">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Patient Management</h5>
                    <ul class="nav nav-tabs align-items-center" id="patientTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="search-tab" data-bs-toggle="tab"
                                data-bs-target="#search" type="button" role="tab" aria-controls="search"
                                aria-selected="true">Search</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="nperson-tab" data-bs-toggle="tab"
                                data-bs-target="#nperson" type="button" role="tab" aria-controls="nperson"
                                aria-selected="false">New Person</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="lastopd-tab" data-bs-toggle="tab"
                                data-bs-target="#lastopd" type="button" role="tab" aria-controls="lastopd"
                                aria-selected="false" data-url="<?= base_url('billing/patient/search_opd') ?>">Last OPDs</button>
                        </li>
                        <li class="nav-item ms-auto d-flex align-items-center gap-2 pb-1">
                            <button type="button" class="btn btn-outline-primary btn-sm"
                                onclick="load_form('<?= base_url('billing/patient/abha') ?>', 'ABHA Management');">
                                <i class="bi bi-person-vcard me-1"></i>ABHA Management
                            </button>
                            <button type="button" class="btn btn-outline-success btn-sm"
                                onclick="load_form('<?= base_url('AbdmOpdQueue') ?>', 'ABDM OPD Queue');">
                                <i class="bi bi-ticket-perforated me-1"></i>ABDM OPD Queue
                            </button>
                        </li>
                    </ul>
                    <div class="tab-content pt-2" id="patientTabsContent">
                        <div class="tab-pane fade" id="nperson" role="tabpanel" aria-labelledby="nperson-tab">
                            <div class="danger" id="jsError"></div>
                            <div class="row g-3">
                                <div class="col-lg-8">
                                    <form action="<?= base_url('billing/patient/create') ?>" method="post" role="form" class="form1 needs-validation" novalidate>
                                        <?= csrf_field() ?>
                                        <div class="hms-form-section">
                                            <div class="hms-form-section-title">
                                                <i class="bi bi-person-vcard text-primary"></i>
                                                <span>Identity &amp; Contact</span>
                                                <span class="ms-auto text-muted fw-normal text-none" style="font-size:0.75rem;text-transform:none;"><span class="text-danger">*</span> Required fields</span>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                                                        <input class="form-control" name="input_mphone1" id="input_mphone1"
                                                            placeholder="10-digit mobile" type="text" autocomplete="off" required
                                                            data-inputmask='"mask": "9999999999"' data-mask
                                                            onchange="onchange_feild_number()">
                                                        <div class="invalid-feedback">Please enter a 10-digit phone number.</div>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label">Aadhaar Number</label>
                                                        <input class="form-control" name="input_udai" id="input_udai"
                                                            placeholder="12-digit Aadhaar" type="text" autocomplete="off"
                                                            data-inputmask='"mask": "999999999999"' data-mask
                                                            onchange="onchange_aadhar()">
                                                        <div id="udai_feedback" class="mt-1" style="display:none;"></div>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label">ABHA ID</label>
                                                        <input class="form-control" name="input_abha_id" id="input_abha_id"
                                                            placeholder="14-digit ABHA ID" type="text" autocomplete="off"
                                                            maxlength="14" data-inputmask='"mask": "99999999999999"' data-mask>
                                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" id="np_btn_verify_fp" title="Verify ABHA via Mantra MFS110 L1 Fingerprint">
                                                                <i class="bi bi-fingerprint me-1"></i>Fingerprint
                                                            </button>
                                                            <button type="button" class="btn btn-outline-success btn-sm py-0 px-2" id="np_btn_verify_face" title="Verify ABHA via PC Web Camera">
                                                                <i class="bi bi-camera-video me-1"></i>Face
                                                            </button>
                                                        </div>
                                                        <div id="new_person_abha_bio_badge" class="mt-1 d-none"></div>
                                                        <div id="abha_id_feedback" class="mt-1" style="display:none;"></div>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label">ABHA Address</label>
                                                        <input class="form-control" name="input_abha_address" id="input_abha_address"
                                                            placeholder="e.g. name@abdm" type="text" autocomplete="off" maxlength="100">
                                                        <div id="abha_address_feedback" class="mt-1" style="display:none;"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="hms-form-section">
                                            <div class="hms-form-section-title">
                                                <i class="bi bi-person-badge text-primary"></i>
                                                <span>Patient Demographics</span>
                                            </div>
                                            <div class="row g-3 align-items-end">
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label">Title</label>
                                                        <select class="form-select" name="cbo_title" id="cbo_title"
                                                            onchange="onchange_title()">
                                                            <option value="Mr." selected="selected">Mr.</option>
                                                            <option value="Mrs.">Mrs.</option>
                                                            <option value="Ms.">Ms.</option>
                                                            <option value="Master">Master</option>
                                                            <option value="Baby">Baby</option>
                                                            <option value="Baby Girl">Baby Girl</option>
                                                            <option value="Baby Boy">Baby Boy</option>
                                                            <option value="Mohd.">Mohd.</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-5">
                                                    <div class="form-group">
                                                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                                        <input class="form-control varchar" name="input_name" id="input_name"
                                                            placeholder="Enter patient full name" type="text" autocomplete="off" required>
                                                        <div class="invalid-feedback">Please enter full name.</div>
                                                    </div>
                                                </div>
                                                <div class="col-md-5">
                                                    <div class="form-group">
                                                        <label class="form-label d-block">Gender <span class="text-danger">*</span></label>
                                                        <div class="d-flex align-items-center gap-3 pt-1" style="min-height: 38px;">
                                                            <div class="form-check form-check-inline mb-0">
                                                                <input class="form-check-input" name="optionsRadios_gender" id="options_gender1" value="1"
                                                                    type="radio" checked>
                                                                <label class="form-check-label" for="options_gender1">Male</label>
                                                            </div>
                                                            <div class="form-check form-check-inline mb-0">
                                                                <input class="form-check-input" name="optionsRadios_gender" id="options_gender2" value="2"
                                                                    type="radio">
                                                                <label class="form-check-label" for="options_gender2">Female</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row g-3 align-items-center mt-2 pt-2 border-top">
                                                <?php
                                                $chk_age = 0;
                                                if ($chk_age == 1) {
                                                    $checkbox_checked = "checked";
                                                    $age_input_2 = 'style="display: none;"';
                                                    $age_input_1 = '';
                                                } else {
                                                    $checkbox_checked = "";
                                                    $age_input_1 = 'style="display: none;"';
                                                    $age_input_2 = '';
                                                }
                                                ?>
                                                <div class="col-md-3">
                                                    <div class="form-check form-switch mt-2">
                                                        <input class="form-check-input" type="checkbox" id="chk_age" name="chk_age" <?= $checkbox_checked ?>>
                                                        <label class="form-check-label fw-semibold" for="chk_age">Estimate Age</label>
                                                    </div>
                                                </div>

                                                <div class="col-md-6" id="age_input_1" <?= $age_input_1 ?>>
                                                    <div class="form-group">
                                                        <label class="form-label">Age (Years / Months) <span class="text-danger">*</span></label>
                                                        <div class="row g-2">
                                                            <div class="col-6">
                                                                <input class="form-control number"
                                                                    name="input_age_year" id="input_age_year"
                                                                    placeholder="Years" type="text" autocomplete="off">
                                                            </div>
                                                            <div class="col-6">
                                                                <input class="form-control number"
                                                                    name="input_age_month" id="input_age_month"
                                                                    placeholder="Months" type="text" autocomplete="off">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-md-4" id="age_input_2" <?= $age_input_2 ?>>
                                                    <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                                                    <input class="form-control" name="datepicker_dob" id="datepicker_dob"
                                                        type="date" />
                                                </div>
                                            </div>
                                        </div>

                                        <div class="hms-form-section">
                                            <div class="hms-form-section-title">
                                                <i class="bi bi-people text-primary"></i>
                                                <span>Guardian, Clinical &amp; Address</span>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label">Relation</label>
                                                        <select class="form-select" name="cbo_relation" id="cbo_relation">
                                                            <option value="S/o" selected="selected">S/o</option>
                                                            <option value="W/o">W/o</option>
                                                            <option value="D/o">D/o</option>
                                                            <option value="C/o">C/o</option>
                                                            <option value="M/o">M/o</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Relative Name <span class="text-danger">*</span></label>
                                                        <input class="form-control" name="input_relative_name"
                                                            id="input_relative_name" placeholder="Father / Husband name" type="text"
                                                            onchange="onchange_relative_name()"
                                                            autocomplete="off" required>
                                                        <div class="invalid-feedback">Please enter relative name.</div>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label">Blood Group</label>
                                                        <select class="form-select" name="input_blood_group" id="input_blood_group">
                                                            <?php foreach ($blood_group as $row) { ?>
                                                                <option value="<?= $row->blood_group ?>" <?= strcasecmp((string) $row->blood_group, 'Not Define') === 0 ? 'selected' : '' ?>><?= strcasecmp((string) $row->blood_group, 'Not Define') === 0 ? 'Not Defined' : esc($row->blood_group) ?></option>
                                                            <?php } ?>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label">Refer By</label>
                                                        <input class="form-control" name="refer_by_name" id="refer_by_name"
                                                            list="refer_by_name_list" placeholder="Search referral..."
                                                            autocomplete="off">
                                                        <datalist id="refer_by_name_list">
                                                            <?php foreach (($refer_master ?? []) as $row) : ?>
                                                                <?php $referLabel = trim((string) (($row->title ?? '') . ' ' . ($row->f_name ?? ''))); ?>
                                                                <option value="<?= esc($referLabel) ?>"></option>
                                                            <?php endforeach; ?>
                                                        </datalist>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Address</label>
                                                        <input class="form-control" name="input_address"
                                                            placeholder="House no., street, locality" type="text" autocomplete="on">
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label">City</label>
                                                        <input class="form-control" name="input_city" id="input_city"
                                                            placeholder="City" type="text" autocomplete="on">
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label">Pin/Zip Code</label>
                                                        <input class="form-control" name="input_zip" id="input_zip"
                                                            placeholder="Pin/Zip Code" type="text" autocomplete="on">
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="form-label">District</label>
                                                        <input class="form-control" name="input_district"
                                                            id="input_district" placeholder="Type to search or add new…" type="text"
                                                            autocomplete="off">
                                                        <div class="form-text text-muted small">Unlisted districts can be entered freely.</div>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="form-label">State</label>
                                                        <select class="form-select" name="input_state" id="input_state">
                                                            <option value="">— Select State —</option>
                                                            <?php foreach (($india_states ?? []) as $st): ?>
                                                            <option value="<?= esc($st['state_name']) ?>"><?= esc($st['state_name']) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center justify-content-end gap-2 mt-2">
                                            <button type="submit" id="RegisterPatient" class="btn btn-primary px-4">
                                                <i class="bi bi-person-plus-fill me-1"></i>Register Patient
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-lg-4">
                                    <div class="hms-dup-check-card">
                                        <div class="hms-form-section-title mb-2">
                                            <i class="bi bi-search text-primary"></i>
                                            <span>Existing Patient Check</span>
                                        </div>
                                        <div id="search_result_update">
                                            <div class="small text-muted">
                                                Enter a phone number, Aadhaar, or relative name to automatically check for existing patient records and prevent duplicates.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade show active" id="search" role="tabpanel" aria-labelledby="search-tab">
                            <form action="<?= base_url('billing/patient/search') ?>" method="post" role="form" class="form2 needs-validation" novalidate>
                                <?= csrf_field() ?>
                                <div class="input-group">
                                    <input class="form-control" type="text" id="txtsearch" name="txtsearch" placeholder="Search by UHID, Name, Mobile, ABHA ID or ABHA Address...">
                                    <span class="input-group-btn">
                                        <button type="submit" class="btn btn-info btn-flat">Go!</button>
                                    </span>
                                </div>
                                <div class="mt-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <small class="text-muted">Blank search shows patients from last 30 days by register date or last visit date.</small>
                                    <button type="button" id="toggle_advanced_search" class="btn btn-outline-secondary btn-sm">
                                        <i class="bi bi-funnel"></i> Advanced Search
                                    </button>
                                </div>
                                <div id="advanced_search_panel" class="card mt-2" style="display:none;">
                                    <div class="card-body py-3">
                                        <div class="row g-2 align-items-end">
                                            <div class="col-md-4">
                                                <label class="form-label">Search By</label>
                                                <select class="form-select" name="adv_search_by" id="adv_search_by">
                                                    <option value="">Select field</option>
                                                    <option value="patient_uhid">Patient / UHID</option>
                                                    <option value="patient_name">Patient Name</option>
                                                    <option value="relative_name">Relative Name</option>
                                                    <option value="phone">Phone No</option>
                                                    <option value="age">Age</option>
                                                    <option value="refer_by">Refer By</option>
                                                    <option value="old_uhid">OLD UHID</option>
                                                    <option value="abha">ABHA ID / ABHA Address</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4" id="adv_value_col">
                                                <label class="form-label">Search Value</label>
                                                <input type="text" class="form-control" name="adv_search_value" id="adv_search_value" placeholder="Enter value">
                                                <datalist id="adv_refer_by_list">
                                                    <?php foreach (($refer_master ?? []) as $row) : ?>
                                                        <?php $advReferLabel = trim((string) (($row->title ?? '') . ' ' . ($row->f_name ?? ''))); ?>
                                                        <?php if ($advReferLabel !== '') : ?>
                                                            <option value="<?= esc($advReferLabel) ?>"></option>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </datalist>
                                            </div>
                                            <div class="col-md-4 d-none" id="adv_age_mode_col">
                                                <label class="form-label">Age Mode</label>
                                                <select class="form-select" name="adv_age_mode" id="adv_age_mode">
                                                    <option value="approx">Approx</option>
                                                    <option value="between">Between</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4 d-none" id="adv_age_approx_col">
                                                <label class="form-label">Approx Age</label>
                                                <input type="number" min="0" max="150" class="form-control" name="adv_age_value" id="adv_age_value" placeholder="e.g. 35">
                                                <small class="text-muted d-block mt-1" id="adv_age_effective_hint">Approx range: -</small>
                                            </div>
                                            <div class="col-md-2 d-none" id="adv_age_tolerance_col">
                                                <label class="form-label">Tolerance (+/- Years)</label>
                                                <input type="number" min="0" max="20" class="form-control" name="adv_age_tolerance" id="adv_age_tolerance" value="2">
                                            </div>
                                            <div class="col-md-2 d-none" id="adv_age_from_col">
                                                <label class="form-label">Age From</label>
                                                <input type="number" min="0" max="150" class="form-control" name="adv_age_from" id="adv_age_from" placeholder="0">
                                            </div>
                                            <div class="col-md-2 d-none" id="adv_age_to_col">
                                                <label class="form-label">Age To</label>
                                                <input type="number" min="0" max="150" class="form-control" name="adv_age_to" id="adv_age_to" placeholder="60">
                                            </div>
                                        </div>
                                        <div class="mt-3 d-flex justify-content-end">
                                            <button type="button" id="btn_advanced_search" class="btn btn-primary btn-sm">
                                                <i class="bi bi-search"></i> Search Advanced
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                            <div id="search_loading" class="alert alert-info mt-2" style="display:none;">
                                <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                                <span id="search_loading_text">Searching...</span>
                            </div>
                            <div class="searchresult"></div>
                        </div>
                        <div class="tab-pane fade" id="lastopd" role="tabpanel" aria-labelledby="lastopd-tab">

                        </div>

            </div>
        </div>
    </div>
</section>
<!-- /.content -->

<script>
    $(document).ready(function() {
        var csrfToken = function() {
            return $('input[name="<?= csrf_token() ?>"]').first().val() || '<?= csrf_hash() ?>';
        };

        function pickApiMessage(resp, fallbackText) {
            var r = resp || {};
            var candidates = [
                r.error_text,
                r.message,
                r.description,
                r.error && r.error.message,
                r.error && r.error.description,
                r.error && r.error.code,
                r.data && r.data.message,
                r.data && r.data.description,
                r.data && r.data.error && r.data.error.message,
                r.data && r.data.error && r.data.error.description,
                r.data && r.data.error && r.data.error.code
            ];

            for (var i = 0; i < candidates.length; i++) {
                if (typeof candidates[i] === 'string' && candidates[i].trim() !== '') {
                    var val = candidates[i].trim();
                    if (/30\s*seconds/i.test(val)) {
                        val = val.replace(/30\s*seconds/gi, '60 seconds');
                    }
                    if (/UIDAI Error code/i.test(val) || /ABDM-1204/i.test(val) || /attempts.*exceeded/i.test(val) || /invalid.*otp/i.test(val) || /incorrect.*otp/i.test(val) || /otp.*match/i.test(val) || /otp.*expired/i.test(val)) {
                        if (/attempts.*exceeded/i.test(val) || /403/.test(val)) {
                            return 'Incorrect OTP. Maximum number of attempts exceeded. Please generate a fresh OTP and try again.';
                        }
                        return 'Incorrect OTP';
                    }
                    val = val.replace(/\s*\(Bridge Request ID:[^)]*\)/gi, '').replace(/^ABDM-\d+\s*:\s*/i, '');
                    if (/30\s*seconds/i.test(val)) {
                        val = val.replace(/30\s*seconds/gi, '60 seconds');
                    }
                    return val;
                }
            }

            if (/invalid.*otp|incorrect.*otp/i.test(fallbackText)) {
                return 'Incorrect OTP';
            }

            if (/30\s*seconds/i.test(fallbackText)) {
                return fallbackText.replace(/30\s*seconds/gi, '60 seconds');
            }

            return fallbackText;
        }

        function syncAdvancedSearchFields() {
            var searchBy = String($('#adv_search_by').val() || '');
            var ageMode = String($('#adv_age_mode').val() || 'approx');
            var isAge = searchBy === 'age';
            var isReferBy = searchBy === 'refer_by';

            $('#adv_value_col').toggleClass('d-none', isAge);
            $('#adv_age_mode_col').toggleClass('d-none', !isAge);

            if (!isAge) {
                $('#adv_search_value').attr('placeholder', isReferBy ? 'Type referral name' : 'Enter value');
                if (isReferBy) {
                    $('#adv_search_value').attr('list', 'adv_refer_by_list');
                } else {
                    $('#adv_search_value').removeAttr('list');
                }
            }

            if (!isAge) {
                $('#adv_age_approx_col,#adv_age_tolerance_col,#adv_age_from_col,#adv_age_to_col').addClass('d-none');
                $('#adv_age_value,#adv_age_from,#adv_age_to').val('');
                $('#adv_age_tolerance').val('2');
                $('#adv_age_effective_hint').text('Approx range: -');
                return;
            }

            if (ageMode === 'between') {
                $('#adv_age_approx_col,#adv_age_tolerance_col').addClass('d-none');
                $('#adv_age_value').val('');
                $('#adv_age_tolerance').val('2');
                $('#adv_age_effective_hint').text('Approx range: -');
                $('#adv_age_from_col,#adv_age_to_col').removeClass('d-none');
            } else {
                $('#adv_age_from_col,#adv_age_to_col').addClass('d-none');
                $('#adv_age_from,#adv_age_to').val('');
                $('#adv_age_approx_col').removeClass('d-none');
                $('#adv_age_tolerance_col').removeClass('d-none');
                syncAgeApproxHint();
            }
        }

        function syncAgeApproxHint() {
            var ageValue = parseInt($('#adv_age_value').val(), 10);
            var tolerance = parseInt($('#adv_age_tolerance').val(), 10);

            if (isNaN(tolerance) || tolerance < 0) {
                tolerance = 0;
            }
            if (tolerance > 20) {
                tolerance = 20;
            }

            if (isNaN(ageValue) || ageValue < 0) {
                $('#adv_age_effective_hint').text('Approx range: -');
                return;
            }

            var minAge = Math.max(0, ageValue - tolerance);
            var maxAge = ageValue + tolerance;
            $('#adv_age_effective_hint').text('Approx range: ' + minAge + ' to ' + maxAge + ' years');
        }

        function getDatalistValues(listId) {
            return $('#' + listId + ' option').map(function() {
                return String($(this).val() || '').trim().toUpperCase();
            }).get().filter(function(v) {
                return v !== '';
            });
        }

        function validateAdvancedReferBy() {
            var searchBy = String($('#adv_search_by').val() || '');
            if (searchBy !== 'refer_by') {
                return true;
            }

            var typedValue = String($('#adv_search_value').val() || '').trim();
            if (typedValue === '') {
                return true;
            }

            var allowedValues = getDatalistValues('adv_refer_by_list');
            var typedUpper = typedValue.toUpperCase();
            var isValid = allowedValues.indexOf(typedUpper) !== -1;

            if (!isValid) {
                if (typeof notify === 'function') {
                    notify('warning', 'Please Attention', 'Refer By must be selected from Refer Master list.');
                }
                $('#adv_search_value').focus();
                return false;
            }

            return true;
        }

        function validateReferByAgainstMaster(inputSelector, listId) {
            var typedValue = String($(inputSelector).val() || '').trim();
            if (typedValue === '') {
                return true;
            }

            var allowedValues = getDatalistValues(listId);
            var typedUpper = typedValue.toUpperCase();
            var isValid = allowedValues.indexOf(typedUpper) !== -1;

            if (!isValid) {
                if (typeof notify === 'function') {
                    notify('warning', 'Please Attention', 'Refer By must be selected from Refer Master list.');
                }
                $(inputSelector).focus();
                return false;
            }

            return true;
        }

        $('#toggle_advanced_search').on('click', function() {
            $('#advanced_search_panel').stop(true, true).slideToggle(120);
        });

        $('#adv_search_by').on('change', syncAdvancedSearchFields);
        $('#adv_age_mode').on('change', syncAdvancedSearchFields);
        $('#adv_age_value,#adv_age_tolerance').on('input change', syncAgeApproxHint);
        $('#adv_search_value').on('blur', function() {
            validateAdvancedReferBy();
        });
        $('#refer_by_name').on('blur', function() {
            validateReferByAgainstMaster('#refer_by_name', 'refer_by_name_list');
        });
        syncAdvancedSearchFields();

        $('form.form1').on('submit', function(form) {
            if (isAbhaDuplicateConflict || isAadhaarDuplicateConflict) {
                form.preventDefault();
                notify('error', 'Duplicate Identifier', 'Cannot register patient: ABHA ID or Aadhaar Number is already registered in the system.');
                return;
            }

            if (!validateReferByAgainstMaster('#refer_by_name', 'refer_by_name_list')) {
                form.preventDefault();
                return;
            }

            $("#RegisterPatient").prop("disabled", true);
            form.preventDefault();

            $.post('<?= base_url('billing/patient/create') ?>', $('form.form1').serialize(), function(data) {
                if (data.insertid == 0) {
                    notify('error', 'Please Attention', data.error_text);
                    $("#RegisterPatient").prop("disabled", false);
                } else {
                    load_form('<?= base_url('billing/patient/person_record') ?>/' + data.insertid, 'Patient Record');
                }
            }, 'json');
        });

        function runPatientSearch(payload, triggerButton, buttonText) {
            var loadingDiv = $('#search_loading');
            var originalText = buttonText || triggerButton.text();

            loadingDiv.show();
            triggerButton.prop('disabled', true);
            triggerButton.text('Searching...');

            $.post('<?= base_url('billing/patient/search') ?>', payload, function(data) {
                $('div.searchresult').html(data);
                loadingDiv.hide();
                triggerButton.prop('disabled', false);
                triggerButton.text(originalText);
            }).fail(function() {
                loadingDiv.hide();
                triggerButton.prop('disabled', false);
                triggerButton.text(originalText);
            });
        }

        $('form.form2').on('submit', function(form) {
            form.preventDefault();

            // Classic Go search should keep old behavior: only txtsearch + csrf.
            var basicFields = $('form.form2').serializeArray().filter(function(field) {
                return field.name.indexOf('adv_') !== 0;
            });

            var searchBtn = $('form.form2 button[type="submit"]');
            runPatientSearch($.param(basicFields), searchBtn, 'Go!');
        });

        $('#btn_advanced_search').on('click', function() {
            if (!validateAdvancedReferBy()) {
                return;
            }
            var advancedBtn = $(this);
            runPatientSearch($('form.form2').serialize(), advancedBtn, 'Search Advanced');
        });

        /* ===== LAZY ABHA BIOMETRIC LOADER FOR NEW PERSON TAB ===== */
        (function () {
            function applyAbhaProfileToNewPersonForm(profile) {
                if (!profile) return;
                var p = profile.abha_profile || profile.ABHAProfile || profile;
                var abhaDigits = String(p.abha_number || p.ABHANumber || profile.abha_number || '').replace(/\D/g, '');
                if (abhaDigits.length === 14) {
                    $('#input_abha_id').val(abhaDigits).removeClass('is-invalid').addClass('is-valid');
                }
                var abhaAddr = p.abha_address || p.preferredAbhaAddress || profile.abha_address || '';
                if (abhaAddr) {
                    $('#input_abha_address').val(abhaAddr);
                }
                var fullName = p.name || profile.name || '';
                if (fullName) {
                    $('#input_name').val(fullName);
                }
                var mobDigits = String(p.mobile || p.mobileNumber || profile.mobile || '').replace(/\D/g, '').slice(-10);
                if (mobDigits.length === 10) {
                    $('#input_mphone1').val(mobDigits);
                }
                var g = String(p.gender || profile.gender || '').toUpperCase();
                if (g === 'M' || g === 'MALE' || g === '1') {
                    $('#options_gender1').prop('checked', true);
                } else if (g === 'F' || g === 'FEMALE' || g === '2') {
                    $('#options_gender2').prop('checked', true);
                }
                var dobRaw = String(p.dob || profile.dob || '').trim();
                if (!dobRaw && (p.yearOfBirth || profile.yearOfBirth)) {
                    var yb = p.yearOfBirth || profile.yearOfBirth;
                    var mb = p.monthOfBirth || profile.monthOfBirth || '01';
                    var db = p.dayOfBirth || profile.dayOfBirth || '01';
                    dobRaw = ('0' + db).slice(-2) + '-' + ('0' + mb).slice(-2) + '-' + yb;
                }
                if (dobRaw) {
                    var dobIso = '';
                    var mIso = dobRaw.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/);
                    var mDmy = dobRaw.match(/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/);
                    if (mIso) {
                        dobIso = mIso[1] + '-' + ('0' + mIso[2]).slice(-2) + '-' + ('0' + mIso[3]).slice(-2);
                    } else if (mDmy) {
                        dobIso = mDmy[3] + '-' + ('0' + mDmy[2]).slice(-2) + '-' + ('0' + mDmy[1]).slice(-2);
                    }
                    if (dobIso) {
                        $('#chk_age').prop('checked', false);
                        $('#age_input_1').hide();
                        $('#age_input_2').show();
                        $('#datepicker_dob').val(dobIso);
                    }
                }
                var addrVal = p.address || profile.address || '';
                if (addrVal) {
                    $('input[name="input_address"]').val(addrVal);
                }
                var distVal = p.district || p.districtName || profile.district || '';
                if (distVal) {
                    $('#input_district').val(distVal);
                    if (!$('#input_city').val()) {
                        $('#input_city').val(distVal);
                    }
                }
                var stateVal = String(p.state || p.stateName || profile.state || '').trim();
                if (stateVal) {
                    var $stSel = $('#input_state');
                    if ($stSel.length) {
                        var stLower = stateVal.toLowerCase();
                        $stSel.find('option').each(function() {
                            if (String($(this).val() || '').trim().toLowerCase() === stLower) {
                                $stSel.val($(this).val());
                                return false;
                            }
                        });
                    }
                }
                var zipVal = p.zip || p.pinCode || p.pincode || profile.zip || '';
                if (zipVal) {
                    $('#input_zip').val(zipVal);
                }
                var emailVal = p.email || profile.email || '';
                if (emailVal && $('#input_email').length) {
                    $('#input_email').val(emailVal);
                }
                var badgeText = profile.verified_label || (String(profile.auth_mode || '').toUpperCase() === 'FACE' ? 'Verified via Live Face Capture' : 'Verified via Mantra MFS110 L1');
                $('#new_person_abha_bio_badge')
                    .removeClass('d-none')
                    .html('<span class="badge bg-success"><i class="bi bi-patch-check-fill me-1"></i>' + $('<div>').text(badgeText).html() + '</span>');
            }

            var _abhaBioLoading = null;
            function ensureAbhaBiometricModal() {
                if (window.AbhaBiometricModal) {
                    return Promise.resolve(window.AbhaBiometricModal);
                }
                if (_abhaBioLoading) {
                    return _abhaBioLoading;
                }
                _abhaBioLoading = $.get('<?= base_url('billing/patient/abha_biometric_modal') ?>')
                    .then(function(html) {
                        if (!document.getElementById('abhaBiometricModal')) {
                            $('body').append(html);
                        }
                        return window.AbhaBiometricModal || null;
                    })
                    .catch(function() {
                        _abhaBioLoading = null;
                        return null;
                    });
                return _abhaBioLoading;
            }

            $(document).off('click.npAbhaBio').on('click.npAbhaBio', '#np_btn_verify_fp, #np_btn_verify_face', function() {
                var $btn = $(this);
                var mode = $btn.attr('id') === 'np_btn_verify_face' ? 'FACE' : 'FINGERPRINT';
                var origHtml = $btn.html();
                $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading...');
                ensureAbhaBiometricModal().then(function(modalApi) {
                    $btn.prop('disabled', false).html(origHtml);
                    if (!modalApi) {
                        alert('Unable to load ABHA biometric verification modal. Please try again.');
                        return;
                    }
                    modalApi.open({
                        autoMode: mode,
                        abhaNumber: $('#input_abha_id').val(),
                        onVerified: applyAbhaProfileToNewPersonForm
                    });
                });
            });
        })();
        /* ===== END LAZY ABHA BIOMETRIC LOADER ===== */

        var isAbhaDuplicateConflict = false;
        var isAbhaAddressDuplicateConflict = false;
        var isAadhaarDuplicateConflict = false;

        function updateRegisterButtonState() {
            if (isAbhaDuplicateConflict || isAbhaAddressDuplicateConflict || isAadhaarDuplicateConflict) {
                $('#RegisterPatient').prop('disabled', true);
            } else {
                $('#RegisterPatient').prop('disabled', false);
            }
        }

        function validateAbhaUniqueness() {
            var rawVal = ($('#input_abha_id').val() || '').toString().trim();
            var digits = rawVal.replace(/\D/g, '');
            var isAddress = rawVal.indexOf('@') !== -1;

            if (rawVal === '') {
                isAbhaDuplicateConflict = false;
                $('#input_abha_id').removeClass('is-invalid is-valid');
                $('#abha_id_feedback').hide().empty();
                updateRegisterButtonState();
                return;
            }

            if (digits.length !== 14 && !isAddress) {
                isAbhaDuplicateConflict = false;
                $('#input_abha_id').removeClass('is-invalid is-valid');
                $('#abha_id_feedback').hide().empty();
                updateRegisterButtonState();
                return;
            }

            var csrf = getCsrfData();
            var postData = {
                input_abha_id: rawVal
            };
            postData[csrf.name] = csrf.value;

            $.post('<?= base_url('billing/patient/check_abha_unique') ?>', postData, function(resp) {
                if (resp && resp.is_unique === false) {
                    isAbhaDuplicateConflict = true;
                    $('#input_abha_id').addClass('is-invalid').removeClass('is-valid');
                    var p = resp.conflict_patient || {};
                    var conflictHtml = '<div class="alert alert-danger py-1 px-2 mb-0 small">' +
                        '<i class="bi bi-shield-fill-exclamation me-1"></i><strong>ABHA ID Already Registered!</strong><br/>' +
                        'Linked to: <strong>' + (p.p_fname || 'Existing Patient') + '</strong> (' + (p.p_code || '') + ')<br/>' +
                        '<a href="' + (p.profile_url || '#') + '" class="btn btn-xs btn-outline-danger mt-1" onclick="event.preventDefault(); load_form(\'' + p.profile_url + '\', \'Patient Record\');">' +
                        '<i class="bi bi-person-badge me-1"></i>View Existing Patient Profile</a>' +
                        '</div>';
                    $('#abha_id_feedback').html(conflictHtml).show();
                    updateRegisterButtonState();
                } else {
                    isAbhaDuplicateConflict = false;
                    $('#input_abha_id').removeClass('is-invalid').addClass('is-valid');
                    $('#abha_id_feedback').hide().empty();
                    updateRegisterButtonState();

                    if (digits.length === 14) {
                        fetchAbdmProfile(digits);
                    }
                }
            }, 'json');
        }

        function validateAadhaarUniqueness() {
            var rawVal = ($('#input_udai').val() || '').toString().trim();
            var digits = rawVal.replace(/\D/g, '');

            if (rawVal === '') {
                isAadhaarDuplicateConflict = false;
                $('#input_udai').removeClass('is-invalid is-valid');
                $('#udai_feedback').hide().empty();
                updateRegisterButtonState();
                return;
            }

            if (digits.length !== 12) {
                isAadhaarDuplicateConflict = false;
                $('#input_udai').removeClass('is-invalid is-valid');
                $('#udai_feedback').hide().empty();
                updateRegisterButtonState();
                return;
            }

            var csrf = getCsrfData();
            var postData = {
                input_udai: rawVal
            };
            postData[csrf.name] = csrf.value;

            $.post('<?= base_url('billing/patient/check_aadhaar_unique') ?>', postData, function(resp) {
                if (resp && resp.is_unique === false) {
                    isAadhaarDuplicateConflict = true;
                    $('#input_udai').addClass('is-invalid').removeClass('is-valid');
                    var p = resp.conflict_patient || {};
                    var conflictHtml = '<div class="alert alert-danger py-1 px-2 mb-0 small">' +
                        '<i class="bi bi-person-vcard-fill me-1"></i><strong>Aadhaar Already Registered!</strong><br/>' +
                        'Linked to: <strong>' + (p.p_fname || 'Existing Patient') + '</strong> (' + (p.p_code || '') + ')<br/>' +
                        '<a href="' + (p.profile_url || '#') + '" class="btn btn-xs btn-outline-danger mt-1" onclick="event.preventDefault(); load_form(\'' + p.profile_url + '\', \'Patient Record\');">' +
                        '<i class="bi bi-person-badge me-1"></i>View Existing Patient Profile</a>' +
                        '</div>';
                    $('#udai_feedback').html(conflictHtml).show();
                    updateRegisterButtonState();
                } else {
                    isAadhaarDuplicateConflict = false;
                    $('#input_udai').removeClass('is-invalid').addClass('is-valid');
                    $('#udai_feedback').hide().empty();
                    updateRegisterButtonState();
                }
            }, 'json');
        }

        function fetchAbdmProfile(abhaId) {
            var csrf = getCsrfData();
            var postData = {
                abha_id: abhaId
            };
            postData[csrf.name] = csrf.value;

            $.post('<?= base_url('billing/patient/abha_fetch_profile') ?>', postData, function(resp) {
                if (!resp || resp.ok != 1) {
                    return;
                }

                if (resp.already_registered && resp.conflict_patient) {
                    isAbhaDuplicateConflict = true;
                    $('#input_abha_id').addClass('is-invalid').removeClass('is-valid');
                    var cp = resp.conflict_patient;
                    var conflictHtml = '<div class="alert alert-danger py-1 px-2 mb-0 small">' +
                        '<i class="bi bi-shield-fill-exclamation me-1"></i><strong>ABHA ID Already Registered!</strong><br/>' +
                        'Linked to: <strong>' + (cp.p_fname || 'Existing Patient') + '</strong> (' + (cp.p_code || '') + ')<br/>' +
                        '<a href="' + (cp.profile_url || '#') + '" class="btn btn-xs btn-outline-danger mt-1" onclick="event.preventDefault(); load_form(\'' + cp.profile_url + '\', \'Patient Record\');">' +
                        '<i class="bi bi-person-badge me-1"></i>View Existing Patient Profile</a>' +
                        '</div>';
                    $('#abha_id_feedback').html(conflictHtml).show();
                    updateRegisterButtonState();
                    return;
                }

                var p = resp.profile || {};
                if (p.name && !$('#input_name').val()) {
                    $('#input_name').val(p.name);
                }
                if (p.mobile && !$('#input_mphone1').val()) {
                    $('#input_mphone1').val(p.mobile);
                }
                if (p.city && !$('#input_city').val()) {
                    $('#input_city').val(p.city);
                }
                if (p.state && !$('#input_state').val()) {
                    var stateTarget = (p.state || '').trim().toUpperCase();
                    var $sel = $('#input_state');
                    var bestVal = '';
                    $sel.find('option').each(function() {
                        if ($(this).val().toUpperCase() === stateTarget) { bestVal = $(this).val(); return false; }
                    });
                    if (bestVal) {
                        $sel.val(bestVal);
                    }
                }
                if (p.dob && !$('#datepicker_dob').val()) {
                    $('#datepicker_dob').val(p.dob);
                    if ($('#chk_age').is(':checked')) {
                        $('#chk_age').prop('checked', false).trigger('click');
                    }
                }

                if (p.gender) {
                    var g = (p.gender + '').toLowerCase();
                    if (g === '1' || g === 'male' || g === 'm') {
                        $('#options_gender1').prop('checked', true);
                    } else if (g === '2' || g === 'female' || g === 'f') {
                        $('#options_gender2').prop('checked', true);
                    }
                }
            }, 'json');
        }

        function validateAbhaAddressUniqueness() {
            var rawVal = ($('#input_abha_address').val() || '').toString().trim();
            if (rawVal === '') {
                isAbhaAddressDuplicateConflict = false;
                $('#input_abha_address').removeClass('is-invalid is-valid');
                $('#abha_address_feedback').hide().empty();
                updateRegisterButtonState();
                return;
            }

            if (rawVal.indexOf('@') === -1 || rawVal.length < 4) {
                isAbhaAddressDuplicateConflict = false;
                $('#input_abha_address').removeClass('is-invalid is-valid');
                $('#abha_address_feedback').hide().empty();
                updateRegisterButtonState();
                return;
            }

            var csrf = getCsrfData();
            var postData = {
                input_abha_id: rawVal
            };
            postData[csrf.name] = csrf.value;

            $.post('<?= base_url('billing/patient/check_abha_unique') ?>', postData, function(resp) {
                if (resp && resp.is_unique === false) {
                    isAbhaAddressDuplicateConflict = true;
                    $('#input_abha_address').addClass('is-invalid').removeClass('is-valid');
                    var p = resp.conflict_patient || {};
                    var conflictHtml = '<div class="alert alert-danger py-1 px-2 mb-0 small">' +
                        '<i class="bi bi-shield-fill-exclamation me-1"></i><strong>ABHA Address Already Registered!</strong><br/>' +
                        'Linked to: <strong>' + (p.p_fname || 'Existing Patient') + '</strong> (' + (p.p_code || '') + ')<br/>' +
                        '<a href="' + (p.profile_url || '#') + '" class="btn btn-xs btn-outline-danger mt-1" onclick="event.preventDefault(); load_form(\'' + p.profile_url + '\', \'Patient Record\');">' +
                        '<i class="bi bi-person-badge me-1"></i>View Existing Patient Profile</a>' +
                        '</div>';
                    $('#abha_address_feedback').html(conflictHtml).show();
                    updateRegisterButtonState();
                } else {
                    isAbhaAddressDuplicateConflict = false;
                    $('#input_abha_address').removeClass('is-invalid').addClass('is-valid');
                    $('#abha_address_feedback').hide().empty();
                    updateRegisterButtonState();
                }
            }, 'json');
        }

        $('#input_abha_id').on('change blur input', function() {
            var abhaId = ($(this).val() || '').toString().trim();
            if (abhaId !== '') {
                refreshAdvancedSearchResult({
                    input_abha_id: abhaId
                });
            } else {
                $('#search_result_update').html('');
            }
            validateAbhaUniqueness();
        });

        $('#input_abha_address').on('change blur input', function() {
            var abhaAddress = ($(this).val() || '').toString().trim();
            if (abhaAddress !== '') {
                refreshAdvancedSearchResult({
                    input_abha_address: abhaAddress
                });
            } else if (($('#input_abha_id').val() || '').toString().trim() === '') {
                $('#search_result_update').html('');
            }
            validateAbhaAddressUniqueness();
        });

        $('#input_udai').on('blur input', function() {
            validateAadhaarUniqueness();
        });

        $("#input_city").autocomplete({
            source: "<?= base_url('billing/patient/city') ?>",
            minLength: 3,
            autofocus: true,
            select: function(event, ui) {
                $("#input_district").val(ui.item.l_district);
                var stateVal = (ui.item.l_state || '').trim().toUpperCase();
                var $stateSelect = $("#input_state");
                var matched = false;
                $stateSelect.find('option').each(function() {
                    if ($(this).val().toUpperCase() === stateVal) {
                        $stateSelect.val($(this).val());
                        matched = true;
                        return false;
                    }
                });
                if (!matched && stateVal !== '') {
                    $stateSelect.append($('<option>').val(ui.item.l_state).text(ui.item.l_state).prop('selected', true));
                }
            }
        });

        $("#input_district").autocomplete({
            source: "<?= base_url('billing/patient/district_list') ?>",
            minLength: 2,
            select: function(event, ui) {
                $("#input_district").val(ui.item.value);
                return false;
            }
        });

        $("#chk_age").on("click", function() {
            if (this.checked) {
                $('#age_input_1').show();
                $('#age_input_2').hide();
            } else {
                $('#age_input_1').hide();
                $('#age_input_2').show();
            }
        });


        function split(val) {
            return val.split(/ \s*/);
        }

        function extractLast(term) {
            return split(term).pop();
        }

        $('[data-bs-toggle="tab"]').click(function(e) {
            e.preventDefault();
            var loadurl = $(this).data('url') || $(this).attr('href');
            if (loadurl && loadurl !== '#') {
                var targ = $(this).attr('data-bs-target');
                $.get(loadurl, function(data) {
                    $(targ).html(data);
                });
            }

            var tabTrigger = new bootstrap.Tab(this);
            tabTrigger.show();
        });

        $("#input_name")
            .on("focus", function() {
                // Suppress browser autocomplete suggestions
                $(this).removeAttr('readonly').off('mousedown.autocomplete');
            })
            // don't navigate away from the field on tab when selecting an item
            .on("keydown", function(event) {
                if (event.keyCode === $.ui.keyCode.TAB &&
                    $(this).autocomplete("instance").menu.active) {
                    event.preventDefault();
                }
            })
            .autocomplete({
                source: function(request, response) {
                    $.getJSON("<?= base_url('billing/patient/get_name') ?>", {
                        term: extractLast(request.term)
                    }, response);
                },
                search: function() {
                    // custom minLength
                    var term = extractLast(this.value);
                    if (term.length < 2) {
                        return false;
                    }
                },
                focus: function() {
                    // prevent value inserted on focus
                    return false;
                },
                select: function(event, ui) {
                    var terms = split(this.value);
                    // remove the current input
                    terms.pop();
                    // add the selected item
                    terms.push(ui.item.value);
                    // add placeholder to get the comma-and-space at the end
                    terms.push("");
                    this.value = terms.join(" ");
                    return false;
                }
            });

        $("#input_relative_name")
            // don't navigate away from the field on tab when selecting an item
            .on("keydown", function(event) {
                if (event.keyCode === $.ui.keyCode.TAB &&
                    $(this).autocomplete("instance").menu.active) {
                    event.preventDefault();
                }
            })
            .autocomplete({
                source: function(request, response) {
                    $.getJSON("<?= base_url('billing/patient/get_name') ?>", {
                        term: extractLast(request.term)
                    }, response);
                },
                search: function() {
                    // custom minLength
                    var term = extractLast(this.value);
                    if (term.length < 2) {
                        return false;
                    }
                },
                focus: function() {
                    // prevent value inserted on focus
                    return false;
                },
                select: function(event, ui) {
                    var terms = split(this.value);
                    // remove the current input
                    terms.pop();
                    // add the selected item
                    terms.push(ui.item.value);
                    // add placeholder to get the comma-and-space at the end
                    terms.push("");
                    this.value = terms.join(" ");
                    return false;
                }
            });

        $('[data-bs-toggle="gpill"]').click(function(e) {
            e.preventDefault();
            var loadurl = $(this).data('url') || $(this).attr('href');
            if (loadurl && loadurl !== '#') {
                var targ = $(this).attr('data-bs-target');
                $.get(loadurl, function(data) {
                    $(targ).html(data);
                });
            }

            var tabTrigger = new bootstrap.Tab(this);
            tabTrigger.show();
        });

    });

    function getCsrfData() {
        var csrfName = '<?= csrf_token() ?>';
        var csrfValue = $('input[name="<?= csrf_token() ?>"]').first().val() || '<?= csrf_hash() ?>';

        return {
            name: csrfName,
            value: csrfValue
        };
    }

    function refreshAdvancedSearchResult(payload) {
        var csrf = getCsrfData();
        var postData = $.extend({}, payload || {});
        postData[csrf.name] = csrf.value;

        $.post('<?= base_url('billing/patient/search_adv') ?>', postData, function(data) {
            $('#search_result_update').html(data);
        });
    }

    function onchange_feild_number(control_button) {
        var input_mphone1 = $('#input_mphone1').val();
        refreshAdvancedSearchResult({
            "input_mphone1": input_mphone1
        });
    }

    function onchange_aadhar(control_button) {
        var input_udai = $('#input_udai').val();
        if (typeof validateAadhaarUniqueness === 'function') {
            validateAadhaarUniqueness();
        }
        refreshAdvancedSearchResult({
            "input_udai": input_udai
        });
    }

    function onchange_relative_name(control_button) {
        var input_relative_name = $('#input_relative_name').val();
        var input_name = $('#input_name').val();
        refreshAdvancedSearchResult({
            "input_relative_name": input_relative_name,
            "input_name": input_name
        });

    }

    function onchange_title() {
        var d = $('#cbo_title').val();

        if (d == "Mr." || d == "Master" || d == "Baby Boy" || d == "Mohd.") {
            $("#options_gender1").prop("checked", true);
            $('#cbo_relation').val('S/o');
        } else if (d == "Mrs.") {
            $("#options_gender2").prop("checked", true);
            $('#cbo_relation').val('W/o');
        } else {
            $("#options_gender2").prop("checked", true);
            $('#cbo_relation').val('D/o');
        }
    }
</script>