<?php
$records = $records ?? [];
$stats = $stats ?? ['total' => 0, 'legal_hold' => 0, 'intimation_pending' => 0, 'closed' => 0];
$defaultDoctor = $default_doctor ?? '';
?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
        <div>
            <h5 class="mb-0 fw-bold text-danger"><i class="bi bi-shield-exclamation me-2"></i>Medico-Legal Case (MLC) Register (NABH IMS.2b &amp; IMS.4d)</h5>
            <div class="small text-muted">Restricted medico-legal case register with Police Intimation tracking, Legal Hold protection &amp; automatic exclusion from record destruction</div>
        </div>
        <div class="d-flex gap-2 small flex-wrap">
            <span class="badge bg-dark">Total MLC: <?= (int) $stats['total'] ?></span>
            <span class="badge bg-danger">Legal Hold: <?= (int) $stats['legal_hold'] ?></span>
            <span class="badge bg-warning text-dark">Intimation Pending: <?= (int) $stats['intimation_pending'] ?></span>
            <span class="badge bg-secondary">Closed: <?= (int) $stats['closed'] ?></span>
        </div>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <div class="border border-danger-subtle rounded p-3 bg-light mb-3">
            <h6 class="fw-bold small text-uppercase text-danger mb-2">Register / Update Medico-Legal Case (MLC)</h6>
            <input type="hidden" id="mlc_id" value="0">
            <input type="hidden" id="mlc_patient_id" value="0">
            <input type="hidden" id="mlc_uhid" value="">
            <div class="row g-2">
                <div class="col-md-4 position-relative">
                    <label class="form-label small mb-1">Search &amp; Select Patient (UHID / Name / Mobile) *</label>
                    <input type="text" class="form-control form-control-sm" id="mlc_patient_search" placeholder="Type at least 2 chars to select patient..." autocomplete="off">
                    <div id="mlc_patient_dropdown" class="list-group position-absolute w-100 shadow" style="z-index:1060;max-height:220px;overflow-y:auto;display:none;"></div>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">MLC No. (Auto if blank)</label>
                    <input type="text" class="form-control form-control-sm" id="mlc_no" placeholder="MLC-YYYYMMDD-001">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Encounter Type</label>
                    <select class="form-select form-select-sm" id="mlc_enc_type">
                        <option value="ER">Emergency (ER)</option>
                        <option value="IPD">IPD Admission</option>
                        <option value="OPD">OPD</option>
                        <option value="BROUGHT_DEAD">Brought Dead</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Incident Date &amp; Time</label>
                    <input type="datetime-local" class="form-control form-control-sm" id="mlc_incident_dt" value="<?= date('Y-m-d\TH:i') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Attending Doctor</label>
                    <input type="text" class="form-control form-control-sm" id="mlc_doctor" value="<?= esc($defaultDoctor) ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label small mb-1">Police Station *</label>
                    <input type="text" class="form-control form-control-sm" id="mlc_police_station" placeholder="e.g. Kotwali PS">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">FIR / DD No.</label>
                    <input type="text" class="form-control form-control-sm" id="mlc_fir_no" placeholder="Optional FIR / DD">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Brought By (Name / Relation / Police)</label>
                    <input type="text" class="form-control form-control-sm" id="mlc_brought_by" placeholder="Constable / Relative / 108 Ambulance">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Status</label>
                    <select class="form-select form-select-sm" id="mlc_status">
                        <option value="active">Active</option>
                        <option value="under_investigation">Under Investigation</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex flex-column justify-content-end">
                    <div class="form-check form-check-sm">
                        <input class="form-check-input" type="checkbox" id="mlc_intimation_sent">
                        <label class="form-check-label small" for="mlc_intimation_sent">Police Intimation Sent</label>
                    </div>
                    <div class="form-check form-check-sm">
                        <input class="form-check-input" type="checkbox" id="mlc_legal_hold" checked>
                        <label class="form-check-label small fw-bold text-danger" for="mlc_legal_hold">Legal Hold (No Purge)</label>
                    </div>
                </div>

                <div class="col-md-10">
                    <label class="form-label small mb-1">Brief Injury / Incident Summary</label>
                    <input type="text" class="form-control form-control-sm" id="mlc_injury_summary" placeholder="RTA / Assault / Poisoning / Burns / Fall — brief clinical &amp; injury summary">
                </div>
                <div class="col-md-2 d-flex align-items-end gap-1">
                    <button type="button" class="btn btn-danger btn-sm w-100" id="btn_mlc_save">Save MLC</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_mlc_reset">Clear</button>
                </div>
            </div>
            <div id="mlc_msg" class="small mt-2"></div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="input-group input-group-sm" style="max-width:320px;">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" id="mlc_table_filter" placeholder="Filter by MLC No., UHID, Patient, Police Stn...">
            </div>
            <span class="small text-muted"><i class="bi bi-lock-fill text-danger me-1"></i>All views &amp; prints of MLC records are logged in IMS.4a Record Access Log.</span>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover align-middle small">
                <thead class="table-light">
                    <tr>
                        <th>MLC No.</th>
                        <th>Patient / UHID</th>
                        <th>Type &amp; Incident</th>
                        <th>Police Station / FIR</th>
                        <th>Brought By</th>
                        <th>Police Intimation</th>
                        <th>Legal Hold</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($records)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-3">No Medico-Legal Cases registered yet.</td></tr>
                <?php else: foreach ($records as $r): ?>
                    <?php
                        $st = (string) ($r['status'] ?? 'active');
                        $sent = (int) ($r['police_intimation_sent'] ?? 0) === 1;
                        $hold = (int) ($r['legal_hold'] ?? 1) === 1;
                    ?>
                    <tr class="mlc-row" data-search="<?= esc(strtolower(($r['mlc_no'] ?? '') . ' ' . ($r['uhid'] ?? '') . ' ' . ($r['patient_name'] ?? '') . ' ' . ($r['police_station'] ?? ''))) ?>">
                        <td><code class="fw-bold text-danger"><?= esc((string) $r['mlc_no']) ?></code></td>
                        <td>
                            <a href="javascript:load_form('<?= base_url('nabh-ims/patient-record/' . (int) $r['patient_id']) ?>','Complete Medical Record (UHID)')" class="fw-bold text-decoration-none">
                                <?= esc((string) $r['patient_name']) ?>
                            </a>
                            <div class="text-muted" style="font-size:11px;"><?= esc((string) ($r['uhid'] ?? '')) ?></div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border"><?= esc((string) ($r['encounter_type'] ?? 'ER')) ?></span>
                            <div class="text-muted" style="font-size:11px;"><?= esc((string) ($r['incident_datetime'] ?? '')) ?></div>
                        </td>
                        <td>
                            <strong><?= esc((string) ($r['police_station'] ?? '')) ?></strong>
                            <?php if (! empty($r['fir_dd_no'])): ?>
                                <div class="text-muted" style="font-size:11px;">FIR/DD: <?= esc((string) $r['fir_dd_no']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= esc((string) ($r['brought_by'] ?? '—')) ?></td>
                        <td>
                            <?php if ($sent): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">SENT</span>
                                <div class="text-muted" style="font-size:10px;"><?= esc((string) ($r['police_intimation_at'] ?? '')) ?></div>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">PENDING</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($hold): ?>
                                <span class="badge bg-danger"><i class="bi bi-lock-fill me-1"></i>HOLD</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Released</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?= $st === 'closed' ? 'bg-secondary' : ($st === 'under_investigation' ? 'bg-warning text-dark' : 'bg-danger') ?>"><?= esc(strtoupper($st)) ?></span></td>
                        <td class="text-nowrap">
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-1 btn-mlc-edit" data-row='<?= esc(json_encode($r), 'attr') ?>'>Edit</button>
                            <a href="<?= base_url('nabh-ims/mlc-register/print/' . (int) $r['id']) ?>" target="_blank" rel="noopener" class="btn btn-xs btn-outline-dark py-0 px-1">Print</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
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

    var searchTimer = null;
    $('#mlc_patient_search').off('input.nabhMlc').on('input.nabhMlc', function () {
        clearTimeout(searchTimer);
        var q = ($(this).val() || '').trim();
        var $dd = $('#mlc_patient_dropdown');
        if (q.length < 2) { $dd.hide().empty(); return; }
        searchTimer = setTimeout(function () {
            $.getJSON('<?= base_url('nabh-ims/patient-record/search') ?>', { q: q }).done(function (res) {
                var items = (res && (res.items || res.rows)) ? (res.items || res.rows) : [];
                if (!items.length) {
                    $dd.html('<div class="list-group-item small text-muted">No patients found</div>').show();
                    return;
                }
                $dd.html(items.map(function (p) {
                    return '<button type="button" class="list-group-item list-group-item-action py-1 small mlc-pick-patient" data-id="' + p.id + '" data-uhid="' + esc(p.p_code || '') + '" data-name="' + esc(p.p_fname || '') + '">'
                        + '<strong>' + esc(p.p_fname || '') + '</strong> <span class="badge bg-primary-subtle text-primary ms-1">' + esc(p.p_code || '') + '</span>'
                        + '<span class="text-muted float-end">' + esc(p.mphone1 || '') + '</span></button>';
                }).join('')).show();
            });
        }, 250);
    });

    $(document).off('click.nabhMlcPick', '.mlc-pick-patient').on('click.nabhMlcPick', '.mlc-pick-patient', function () {
        $('#mlc_patient_id').val($(this).data('id'));
        $('#mlc_uhid').val($(this).data('uhid'));
        $('#mlc_patient_search').val($(this).data('name'));
        $('#mlc_patient_dropdown').hide().empty();
    });

    $('#mlc_table_filter').off('input.nabhMlcFilter').on('input.nabhMlcFilter', function () {
        var q = ($(this).val() || '').toLowerCase().trim();
        $('.mlc-row').each(function () {
            $(this).toggle(!q || String($(this).data('search') || '').indexOf(q) !== -1);
        });
    });

    $('#btn_mlc_reset').off('click.nabhMlcReset').on('click.nabhMlcReset', function () {
        $('#mlc_id,#mlc_patient_id').val('0');
        $('#mlc_uhid,#mlc_patient_search,#mlc_no,#mlc_police_station,#mlc_fir_no,#mlc_brought_by,#mlc_injury_summary').val('');
        $('#mlc_enc_type').val('ER');
        $('#mlc_status').val('active');
        $('#mlc_intimation_sent').prop('checked', false);
        $('#mlc_legal_hold').prop('checked', true);
        $('#mlc_msg').text('');
    });

    $(document).off('click.nabhMlcEdit', '.btn-mlc-edit').on('click.nabhMlcEdit', '.btn-mlc-edit', function () {
        var r = JSON.parse($(this).attr('data-row') || '{}');
        $('#mlc_id').val(r.id || 0);
        $('#mlc_patient_id').val(r.patient_id || 0);
        $('#mlc_uhid').val(r.uhid || '');
        $('#mlc_patient_search').val(r.patient_name || '');
        $('#mlc_no').val(r.mlc_no || '');
        $('#mlc_enc_type').val(r.encounter_type || 'ER');
        if (r.incident_datetime) {
            $('#mlc_incident_dt').val(String(r.incident_datetime).replace(' ', 'T').substring(0, 16));
        }
        $('#mlc_doctor').val(r.attending_doctor || '');
        $('#mlc_police_station').val(r.police_station || '');
        $('#mlc_fir_no').val(r.fir_dd_no || '');
        $('#mlc_brought_by').val(r.brought_by || '');
        $('#mlc_injury_summary').val(r.injury_summary || '');
        $('#mlc_status').val(r.status || 'active');
        $('#mlc_intimation_sent').prop('checked', Number(r.police_intimation_sent) === 1);
        $('#mlc_legal_hold').prop('checked', Number(r.legal_hold) === 1);
    });

    $('#btn_mlc_save').off('click.nabhMlcSave').on('click.nabhMlcSave', function () {
        var csrf = getCsrf();
        var payload = {
            id: $('#mlc_id').val(),
            patient_id: $('#mlc_patient_id').val(),
            uhid: $('#mlc_uhid').val(),
            patient_name: $('#mlc_patient_search').val(),
            mlc_no: $('#mlc_no').val(),
            encounter_type: $('#mlc_enc_type').val(),
            incident_datetime: $('#mlc_incident_dt').val(),
            attending_doctor: $('#mlc_doctor').val(),
            police_station: $('#mlc_police_station').val(),
            fir_dd_no: $('#mlc_fir_no').val(),
            brought_by: $('#mlc_brought_by').val(),
            injury_summary: $('#mlc_injury_summary').val(),
            status: $('#mlc_status').val(),
            police_intimation_sent: $('#mlc_intimation_sent').is(':checked') ? 1 : 0,
            legal_hold: $('#mlc_legal_hold').is(':checked') ? 1 : 0
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/mlc-register/save') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                load_form('<?= base_url('nabh-ims/mlc-register') ?>', 'MLC Register (IMS.4d)');
            } else {
                $('#mlc_msg').addClass('text-danger').text((res && res.error) || 'Unable to save MLC record.');
            }
        }, 'json');
    });
})();
</script>
