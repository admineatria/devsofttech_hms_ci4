<?php
$transfers = $transfers ?? [];
$deaths = $deaths ?? [];
$defaultDoctor = $default_doctor ?? '';
?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2">
        <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-arrow-left-right me-2"></i>Inter-Hospital Transfer &amp; WHO MCCD Death Certificate (NABH IMS.3c &amp; IMS.3e)</h5>
        <div class="small text-muted">Structured patient transfer summary (IMS.3c) and WHO/RGI Form 4/4A Cause of Death certification blocking arrest-only entries (IMS.3e)</div>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item">
                <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tab_transfers" type="button">
                    <i class="bi bi-hospital me-1"></i>Inter-Hospital Transfers (IMS.3c) <span class="badge bg-primary ms-1"><?= count($transfers) ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab_mccd" type="button">
                    <i class="bi bi-file-earmark-medical me-1 text-danger"></i>WHO MCCD Death Cert — Form 4/4A (IMS.3e) <span class="badge bg-dark ms-1"><?= count($deaths) ?></span>
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: Inter-Hospital Transfer Summary (IMS.3c) -->
            <div class="tab-pane fade show active" id="tab_transfers">
                <div class="border rounded p-3 bg-light mb-3">
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">New Inter-Hospital Transfer Summary</h6>
                    <input type="hidden" id="trf_patient_id" value="0">
                    <input type="hidden" id="trf_uhid" value="">
                    <div class="row g-2">
                        <div class="col-md-4 position-relative">
                            <label class="form-label small mb-1">Search &amp; Select Patient *</label>
                            <input type="text" class="form-control form-control-sm" id="trf_patient_search" placeholder="UHID / Name / Mobile..." autocomplete="off">
                            <div id="trf_patient_dd" class="list-group position-absolute w-100 shadow" style="z-index:1060;max-height:200px;overflow-y:auto;display:none;"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Transfer Date &amp; Time *</label>
                            <input type="datetime-local" class="form-control form-control-sm" id="trf_dt" value="<?= date('Y-m-d\TH:i') ?>">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small mb-1">Receiving Hospital / Centre *</label>
                            <input type="text" class="form-control form-control-sm" id="trf_hospital" placeholder="Name &amp; city of receiving tertiary hospital">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Reason for Transfer *</label>
                            <input type="text" class="form-control form-control-sm" id="trf_reason" placeholder="e.g. Higher neurosurgery / cath lab / ventilator facility">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Pre-Transfer Clinical Condition *</label>
                            <input type="text" class="form-control form-control-sm" id="trf_condition" placeholder="e.g. Conscious, oriented, hemodynamically stable">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Pre-Transfer Vitals</label>
                            <input type="text" class="form-control form-control-sm" id="trf_vitals" placeholder="BP 120/80, PR 84, SpO2 98% RA, Temp 98.6F">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small mb-1">Treatment / Stabilization Given</label>
                            <input type="text" class="form-control form-control-sm" id="trf_treatment" placeholder="IV fluids, analgesia, oxygen, drugs given prior to transfer">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Transferring Doctor *</label>
                            <input type="text" class="form-control form-control-sm" id="trf_doctor" value="<?= esc($defaultDoctor) ?>">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="trf_pat_req">
                                <label class="form-check-label small" for="trf_pat_req">Patient Request</label>
                            </div>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-primary btn-sm w-100" id="btn_trf_save">Save Transfer</button>
                        </div>
                    </div>
                    <div id="trf_msg" class="small mt-2"></div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-hover align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>Transfer Code</th>
                                <th>Date / Time</th>
                                <th>Patient / UHID</th>
                                <th>Receiving Hospital</th>
                                <th>Reason &amp; Condition</th>
                                <th>Doctor</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($transfers)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">No inter-hospital transfers logged yet.</td></tr>
                        <?php else: foreach ($transfers as $t): ?>
                            <tr>
                                <td><code><?= esc((string) $t['transfer_code']) ?></code><?php if ((int) ($t['is_patient_request'] ?? 0) === 1): ?> <span class="badge bg-warning text-dark">Pt Req</span><?php endif; ?></td>
                                <td class="text-nowrap"><?= esc((string) $t['transfer_datetime']) ?></td>
                                <td><strong><?= esc((string) $t['patient_name']) ?></strong><div class="text-muted" style="font-size:11px;"><?= esc((string) ($t['uhid'] ?? '')) ?></div></td>
                                <td><?= esc((string) $t['receiving_hospital']) ?></td>
                                <td><div><?= esc((string) $t['reason_for_transfer']) ?></div><div class="text-muted" style="font-size:11px;"><?= esc((string) $t['clinical_condition']) ?></div></td>
                                <td><?= esc((string) $t['transferring_doctor']) ?></td>
                                <td><a href="<?= base_url('nabh-ims/transfer-death/transfer-print/' . (int) $t['id']) ?>" target="_blank" rel="noopener" class="btn btn-xs btn-outline-dark py-0 px-2">Print</a></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: WHO / RGI MCCD Death Certificate (Form 4 / 4A — IMS.3e) -->
            <div class="tab-pane fade" id="tab_mccd">
                <div class="alert alert-warning py-2 px-3 small mb-3">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>WHO MCCD / NABH IMS.3e Rule:</strong> Modes of dying such as <em>"Cardiac Arrest"</em>, <em>"Respiratory Arrest"</em>, <em>"Cardiopulmonary Arrest"</em>, or <em>"Natural Death"</em> are <strong>automatically blocked</strong> as causes of death. Certify the true clinical disease/injury sequence.
                </div>
                <div class="border rounded p-3 bg-light mb-3">
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">Issue WHO / RGI Cause of Death Certificate (Form 4 / 4A)</h6>
                    <input type="hidden" id="dc_patient_id" value="0">
                    <input type="hidden" id="dc_uhid" value="">
                    <div class="row g-2">
                        <div class="col-md-4 position-relative">
                            <label class="form-label small mb-1">Search &amp; Select Patient *</label>
                            <input type="text" class="form-control form-control-sm" id="dc_patient_search" placeholder="UHID / Name / Mobile..." autocomplete="off">
                            <div id="dc_patient_dd" class="list-group position-absolute w-100 shadow" style="z-index:1060;max-height:200px;overflow-y:auto;display:none;"></div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Form Type</label>
                            <select class="form-select form-select-sm" id="mccd_form_type">
                                <option value="Form 4">Form 4 (Institutional)</option>
                                <option value="Form 4A">Form 4A (Non-Institutional)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Date &amp; Time of Death *</label>
                            <input type="datetime-local" class="form-control form-control-sm" id="mccd_death_dt" value="<?= date('Y-m-d\TH:i') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Manner of Death</label>
                            <select class="form-select form-select-sm" id="mccd_manner">
                                <option value="Natural">Natural</option>
                                <option value="Accident">Accident</option>
                                <option value="Suicide">Suicide</option>
                                <option value="Homicide">Homicide</option>
                                <option value="Pending Investigation">Pending Investigation</option>
                            </select>
                        </div>

                        <div class="col-md-9">
                            <label class="form-label small mb-1">Part I (a) Immediate Cause of Death *</label>
                            <input type="text" class="form-control form-control-sm mccd-cause-input" id="mccd_imm" placeholder="e.g. Septic Shock / Acute Respiratory Distress Syndrome (NOT Cardiac Arrest)">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Interval (Onset to Death)</label>
                            <input type="text" class="form-control form-control-sm" id="mccd_imm_int" placeholder="e.g. 6 hours">
                        </div>

                        <div class="col-md-9">
                            <label class="form-label small mb-1">Part I (b) Antecedent Cause (due to / as a consequence of)</label>
                            <input type="text" class="form-control form-control-sm" id="mccd_ant" placeholder="e.g. Bilateral Community-Acquired Pneumonia">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Interval</label>
                            <input type="text" class="form-control form-control-sm" id="mccd_ant_int" placeholder="e.g. 5 days">
                        </div>

                        <div class="col-md-9">
                            <label class="form-label small mb-1">Part I (c) Underlying Cause of Death *</label>
                            <input type="text" class="form-control form-control-sm mccd-cause-input" id="mccd_und" placeholder="e.g. Uncontrolled Type 2 Diabetes Mellitus / Coronary Artery Disease">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Interval</label>
                            <input type="text" class="form-control form-control-sm" id="mccd_und_int" placeholder="e.g. 8 years">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small mb-1">Part II — Other Significant Contributing Conditions</label>
                            <input type="text" class="form-control form-control-sm" id="mccd_other" placeholder="e.g. Chronic Kidney Disease Stage 3, Hypertension">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Certifying Doctor *</label>
                            <input type="text" class="form-control form-control-sm" id="mccd_doctor" value="<?= esc($defaultDoctor) ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Medical Reg. No.</label>
                            <input type="text" class="form-control form-control-sm" id="mccd_reg_no" placeholder="SMC / NMC No.">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-dark btn-sm w-100" id="btn_mccd_save">Issue Certificate</button>
                        </div>
                    </div>
                    <div id="mccd_live_warn" class="alert alert-danger py-1 px-2 small mt-2 mb-0" style="display:none;"></div>
                    <div id="mccd_msg" class="small mt-2"></div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-hover align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>Cert No.</th>
                                <th>Death Date/Time</th>
                                <th>Patient / UHID</th>
                                <th>Immediate Cause (Ia)</th>
                                <th>Underlying Cause (Ic)</th>
                                <th>Certifying Doctor</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($deaths)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">No WHO MCCD Death Certificates issued yet.</td></tr>
                        <?php else: foreach ($deaths as $d): ?>
                            <tr>
                                <td><code><?= esc((string) $d['certificate_no']) ?></code> <span class="badge bg-light text-dark border"><?= esc((string) $d['form_type']) ?></span></td>
                                <td class="text-nowrap"><?= esc((string) $d['death_datetime']) ?></td>
                                <td><strong><?= esc((string) $d['patient_name']) ?></strong><div class="text-muted" style="font-size:11px;"><?= esc((string) ($d['uhid'] ?? '')) ?></div></td>
                                <td><?= esc((string) $d['immediate_cause']) ?></td>
                                <td><?= esc((string) $d['underlying_cause']) ?></td>
                                <td><?= esc((string) $d['certifying_doctor']) ?></td>
                                <td><a href="<?= base_url('nabh-ims/transfer-death/death-print/' . (int) $d['id']) ?>" target="_blank" rel="noopener" class="btn btn-xs btn-outline-dark py-0 px-2">Print Form</a></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    function getCsrf() {
        var inp = document.querySelector('input[name="<?= csrf_token() ?>"]');
        return inp ? { name: inp.name, val: inp.value, el: inp } : null;
    }
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }

    function bindPatientLookup(inputSel, ddSel, pidSel, uhidSel, ns) {
        var t = null;
        $(inputSel).off('input.' + ns).on('input.' + ns, function () {
            clearTimeout(t);
            var q = ($(this).val() || '').trim();
            var $dd = $(ddSel);
            if (q.length < 2) { $dd.hide().empty(); return; }
            t = setTimeout(function () {
                $.getJSON('<?= base_url('nabh-ims/patient-record/search') ?>', { q: q }).done(function (res) {
                    var items = (res && (res.items || res.rows)) ? (res.items || res.rows) : [];
                    if (!items.length) {
                        $dd.html('<div class="list-group-item small text-muted">No patients found</div>').show();
                        return;
                    }
                    $dd.html(items.map(function (p) {
                        return '<button type="button" class="list-group-item list-group-item-action py-1 small pick-' + ns + '" data-id="' + p.id + '" data-uhid="' + esc(p.p_code || '') + '" data-name="' + esc(p.p_fname || '') + '">'
                            + '<strong>' + esc(p.p_fname || '') + '</strong> <span class="badge bg-primary-subtle text-primary ms-1">' + esc(p.p_code || '') + '</span></button>';
                    }).join('')).show();
                });
            }, 250);
        });
        $(document).off('click.' + ns, '.pick-' + ns).on('click.' + ns, '.pick-' + ns, function () {
            $(pidSel).val($(this).data('id'));
            $(uhidSel).val($(this).data('uhid'));
            $(inputSel).val($(this).data('name'));
            $(ddSel).hide().empty();
        });
    }

    bindPatientLookup('#trf_patient_search', '#trf_patient_dd', '#trf_patient_id', '#trf_uhid', 'nabhTrf');
    bindPatientLookup('#dc_patient_search', '#dc_patient_dd', '#dc_patient_id', '#dc_uhid', 'nabhMccd');

    var blockedRegex = /\b(cardiac\s+arrest|respiratory\s+arrest|cardio[\s-]?pulmonary\s+arrest|cardio[\s-]?respiratory\s+arrest|heart\s+stopped|asystole|natural\s+death|old\s+age)\b/i;
    $('.mccd-cause-input').off('input.nabhMccdWarn').on('input.nabhMccdWarn', function () {
        var bad = blockedRegex.test($('#mccd_imm').val() || '') || blockedRegex.test($('#mccd_und').val() || '');
        if (bad) {
            $('#mccd_live_warn').text('WHO MCCD Block: "Cardiac/Respiratory Arrest" or "Natural Death" cannot be entered as cause of death. Please enter the actual underlying disease/injury.').show();
        } else {
            $('#mccd_live_warn').hide();
        }
    });

    $('#btn_trf_save').off('click.nabhTrfSave').on('click.nabhTrfSave', function () {
        var csrf = getCsrf();
        var payload = {
            patient_id: $('#trf_patient_id').val(),
            uhid: $('#trf_uhid').val(),
            patient_name: $('#trf_patient_search').val(),
            transfer_datetime: $('#trf_dt').val(),
            receiving_hospital: $('#trf_hospital').val(),
            reason_for_transfer: $('#trf_reason').val(),
            clinical_condition: $('#trf_condition').val(),
            vitals_summary: $('#trf_vitals').val(),
            treatment_given: $('#trf_treatment').val(),
            transferring_doctor: $('#trf_doctor').val(),
            is_patient_request: $('#trf_pat_req').is(':checked') ? 1 : 0
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/transfer-death/transfer-save') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                load_form('<?= base_url('nabh-ims/transfer-death') ?>', 'Transfers & WHO Death Cert (IMS.3c/3e)');
            } else {
                $('#trf_msg').addClass('text-danger').text((res && res.error) || 'Unable to save transfer.');
            }
        }, 'json');
    });

    $('#btn_mccd_save').off('click.nabhMccdSave').on('click.nabhMccdSave', function () {
        var csrf = getCsrf();
        var payload = {
            patient_id: $('#dc_patient_id').val(),
            uhid: $('#dc_uhid').val(),
            patient_name: $('#dc_patient_search').val(),
            form_type: $('#mccd_form_type').val(),
            death_datetime: $('#mccd_death_dt').val(),
            manner_of_death: $('#mccd_manner').val(),
            immediate_cause: $('#mccd_imm').val(),
            immediate_interval: $('#mccd_imm_int').val(),
            antecedent_cause: $('#mccd_ant').val(),
            antecedent_interval: $('#mccd_ant_int').val(),
            underlying_cause: $('#mccd_und').val(),
            underlying_interval: $('#mccd_und_int').val(),
            other_conditions: $('#mccd_other').val(),
            certifying_doctor: $('#mccd_doctor').val(),
            doctor_reg_no: $('#mccd_reg_no').val()
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/transfer-death/death-save') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                load_form('<?= base_url('nabh-ims/transfer-death') ?>', 'Transfers & WHO Death Cert (IMS.3c/3e)');
            } else {
                $('#mccd_msg').addClass('text-danger fw-semibold').text((res && res.error) || 'Unable to issue certificate.');
            }
        }, 'json');
    });
})();
</script>
