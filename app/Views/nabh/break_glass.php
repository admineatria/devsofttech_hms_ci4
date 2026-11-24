<?php
$recentBreakGlass = $recent_break_glass ?? [];
$lateEntries = $late_entries ?? [];
?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2">
        <h5 class="mb-0 fw-bold text-danger"><i class="bi bi-lightning-charge-fill me-2"></i>24&times;7 Emergency Break-Glass Lookup &amp; &gt;1 Hr Entry Timeliness Monitor (NABH IMS.3f &amp; IMS.2d)</h5>
        <div class="small text-muted">Instant audited emergency clinical lookup (with mandatory reason) and monitoring of clinical notes entered &gt;60 minutes after event time</div>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item">
                <button class="nav-link active fw-semibold text-danger" data-bs-toggle="tab" data-bs-target="#tab_bg_lookup" type="button">
                    <i class="bi bi-shield-exclamation me-1"></i>Emergency Break-Glass (IMS.3f)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab_late_entries" type="button">
                    <i class="bi bi-clock-history me-1"></i>&gt;1 Hr Late Entries (IMS.2d) <span class="badge bg-warning text-dark ms-1"><?= count($lateEntries) ?></span>
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: Emergency Break-Glass -->
            <div class="tab-pane fade show active" id="tab_bg_lookup">
                <div class="alert alert-danger py-2 px-3 small mb-3">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                    <strong>Break-Glass Governance Notice:</strong> Every emergency lookup triggers an immediate high-priority <code>BREAK_GLASS</code> audit alert with your user ID, IP address, timestamp, and stated emergency clinical reason.
                </div>

                <div class="border border-danger-subtle rounded p-3 bg-light mb-3">
                    <input type="hidden" id="bg_patient_id" value="0">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4 position-relative">
                            <label class="form-label small mb-1 fw-semibold">Search Emergency Patient (UHID / Name / Mobile) *</label>
                            <input type="text" class="form-control form-control-sm" id="bg_search" placeholder="Type at least 2 characters..." autocomplete="off">
                            <div id="bg_dd" class="list-group position-absolute w-100 shadow" style="z-index:1060;max-height:200px;overflow-y:auto;display:none;"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small mb-1 fw-semibold">Mandatory Emergency Clinical Reason *</label>
                            <input type="text" class="form-control form-control-sm" id="bg_reason" placeholder="e.g. Unconscious ER trauma patient — urgent need for allergy, comorbidity &amp; prior Rx">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-danger btn-sm w-100 fw-semibold" id="btn_bg_open">
                                <i class="bi bi-unlock-fill me-1"></i>Break-Glass
                            </button>
                        </div>
                    </div>
                    <div id="bg_msg" class="small mt-2"></div>
                </div>

                <!-- Emergency Snapshot Result Container -->
                <div id="bg_snapshot_wrap" class="mb-4" style="display:none;"></div>

                <h6 class="fw-bold small text-uppercase text-muted mb-2">Recent Break-Glass Audit Alerts</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered small align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Timestamp</th>
                                <th>Clinician / User</th>
                                <th>Role</th>
                                <th>UHID</th>
                                <th>Stated Emergency Reason</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($recentBreakGlass)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">No Break-Glass events logged.</td></tr>
                        <?php else: foreach ($recentBreakGlass as $bg): ?>
                            <tr>
                                <td class="text-nowrap"><?= esc((string) ($bg['accessed_at'] ?? '')) ?></td>
                                <td class="fw-semibold"><?= esc((string) ($bg['username'] ?? '')) ?></td>
                                <td><?= esc((string) ($bg['user_role'] ?? '—')) ?></td>
                                <td><span class="badge bg-danger-subtle text-danger"><?= esc((string) ($bg['uhid'] ?? ('PID:' . ($bg['patient_id'] ?? '')))) ?></span></td>
                                <td><?= esc((string) ($bg['reason'] ?? '')) ?></td>
                                <td class="text-muted"><?= esc((string) ($bg['ip_address'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: >1 Hr Late Entries Monitor (IMS.2d) -->
            <div class="tab-pane fade" id="tab_late_entries">
                <div class="alert alert-info py-2 px-3 small mb-3">
                    <i class="bi bi-info-circle me-1"></i>
                    <strong>NABH IMS.2d Timeliness Standard:</strong> Clinical assessments and nursing entries documented more than <strong>60 minutes</strong> after the clinical event timestamp are automatically flagged as <code>LATE ENTRY</code> in the SHA-256 Clinical Audit Trail and listed below for review.
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-hover small align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Entry ID</th>
                                <th>IPD ID</th>
                                <th>Entry Type</th>
                                <th>Clinical Event Time</th>
                                <th>System Entry Time</th>
                                <th>Delay</th>
                                <th>Recorded By</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($lateEntries)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">No &gt;1 hour late nursing entries detected.</td></tr>
                        <?php else: foreach ($lateEntries as $le): ?>
                            <?php $mins = (int) ($le['delay_minutes'] ?? 0); ?>
                            <tr class="table-warning">
                                <td>#<?= (int) $le['id'] ?></td>
                                <td><strong>IPD #<?= (int) $le['ipd_id'] ?></strong></td>
                                <td><span class="badge bg-light text-dark border"><?= esc(strtoupper((string) ($le['entry_type'] ?? ''))) ?></span></td>
                                <td class="text-nowrap"><?= esc((string) ($le['recorded_at'] ?? '')) ?></td>
                                <td class="text-nowrap"><?= esc((string) ($le['created_at'] ?? '')) ?></td>
                                <td><span class="badge bg-danger">+<?= $mins ?> min (<?= number_format($mins / 60, 1) ?>h)</span></td>
                                <td><?= esc((string) ($le['recorded_by'] ?? '')) ?></td>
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

    var t = null;
    $('#bg_search').off('input.nabhBg').on('input.nabhBg', function () {
        clearTimeout(t);
        var q = ($(this).val() || '').trim();
        var $dd = $('#bg_dd');
        if (q.length < 2) { $dd.hide().empty(); return; }
        t = setTimeout(function () {
            $.getJSON('<?= base_url('nabh-ims/break-glass/search') ?>', { q: q }).done(function (res) {
                var items = (res && res.items) ? res.items : [];
                if (!items.length) { $dd.html('<div class="list-group-item small text-muted">No patients found</div>').show(); return; }
                $dd.html(items.map(function (p) {
                    return '<button type="button" class="list-group-item list-group-item-action py-1 small pick-nabh-bg" data-id="' + p.id + '" data-label="' + esc((p.p_code || '') + ' - ' + (p.p_fname || '')) + '">'
                        + '<strong>' + esc(p.p_fname || '') + '</strong> <span class="badge bg-primary-subtle text-primary ms-1">' + esc(p.p_code || '') + '</span>'
                        + '<span class="text-muted float-end">' + esc(p.mphone1 || '') + '</span></button>';
                }).join('')).show();
            });
        }, 250);
    });

    $(document).off('click.nabhBgPick', '.pick-nabh-bg').on('click.nabhBgPick', '.pick-nabh-bg', function () {
        $('#bg_patient_id').val($(this).data('id'));
        $('#bg_search').val($(this).data('label'));
        $('#bg_dd').hide().empty();
    });

    $('#btn_bg_open').off('click.nabhBgOpen').on('click.nabhBgOpen', function () {
        var csrf = getCsrf();
        var payload = {
            patient_id: $('#bg_patient_id').val(),
            reason: $('#bg_reason').val()
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $('#bg_msg').removeClass('text-danger text-success').text('');
        $.post('<?= base_url('nabh-ims/break-glass/access') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (!res || res.ok != 1) {
                $('#bg_msg').addClass('text-danger fw-semibold').text((res && res.error) || 'Break-Glass access denied.');
                return;
            }
            var p = res.patient || {};
            var flagsHtml = (p.risk_flags && p.risk_flags.length)
                ? p.risk_flags.map(function (f) { return '<span class="badge bg-danger me-1">' + esc(f) + '</span>'; }).join('')
                : '<span class="text-muted small">None flagged in master</span>';
            var mlcHtml = (res.mlc && res.mlc.length)
                ? '<div class="alert alert-danger py-1 px-2 small mb-2"><strong>MLC ACTIVE:</strong> ' + res.mlc.map(function (m) { return esc(m.mlc_no + ' (' + m.police_station + ')'); }).join(', ') + '</div>'
                : '';
            var opdHtml = (res.opd && res.opd.length)
                ? res.opd.map(function (o) { return '<li>' + esc(o.apointment_date) + ' &mdash; <strong>' + esc(o.doc_name || '') + '</strong> <a target="_blank" href="<?= base_url('opd_print/opd_PDF_print') ?>/' + o.opd_id + '">[Rx PDF]</a></li>'; }).join('')
                : '<li class="text-muted">No recent OPD visits</li>';
            var ipdHtml = (res.ipd && res.ipd.length)
                ? res.ipd.map(function (i) { return '<li>' + esc(i.register_date) + ' (' + (Number(i.ipd_status) === 1 ? 'Discharged ' + esc(i.discharge_date || '') : 'Admitted') + ') &mdash; ' + esc(i.r_doc_name || '') + (Number(i.ipd_status) === 1 ? ' <a target="_blank" href="<?= base_url('Ipd_discharge/show_file3') ?>/' + i.id + '">[Discharge PDF]</a>' : '') + '</li>'; }).join('')
                : '<li class="text-muted">No recent IPD admissions</li>';
            var labHtml = (res.labs && res.labs.length)
                ? res.labs.map(function (l) { return '<li>' + esc(l.Request_Date) + ' &mdash; ' + esc(l.report_name) + ' <a target="_blank" href="<?= base_url('diagnosis/print-single-report') ?>/' + l.id + '">[Report PDF]</a></li>'; }).join('')
                : '<li class="text-muted">No completed diagnostic reports</li>';

            var card = '<div class="card border-danger shadow-sm">'
                + '<div class="card-header bg-danger text-white py-2 d-flex justify-content-between align-items-center">'
                + '<strong><i class="bi bi-heart-pulse-fill me-1"></i>EMERGENCY CLINICAL SNAPSHOT: ' + esc(p.name) + ' (' + esc(p.uhid) + ')</strong>'
                + '<span class="small">Audited at ' + esc(res.logged_at) + '</span>'
                + '</div><div class="card-body py-3 small">'
                + mlcHtml
                + '<div class="mb-2"><strong>Demographics:</strong> ' + esc(p.gender) + ' / ' + esc(p.age) + ' &bull; Ph: ' + esc(p.phone) + ' &nbsp;|&nbsp; <strong>Clinical Alerts:</strong> ' + flagsHtml + '</div>'
                + '<div class="row g-3">'
                + '<div class="col-md-4"><strong>Recent OPD Visits</strong><ul class="ps-3 mb-0">' + opdHtml + '</ul></div>'
                + '<div class="col-md-4"><strong>Recent IPD Admissions</strong><ul class="ps-3 mb-0">' + ipdHtml + '</ul></div>'
                + '<div class="col-md-4"><strong>Recent Completed Labs/Imaging</strong><ul class="ps-3 mb-0">' + labHtml + '</ul></div>'
                + '</div></div></div>';

            $('#bg_snapshot_wrap').html(card).show();
            $('#bg_msg').addClass('text-success fw-semibold').text('Emergency Break-Glass access granted & logged to IMS.4a/4b audit trail.');
        }, 'json');
    });
})();
</script>
