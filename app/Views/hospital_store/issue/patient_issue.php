<?php
$itemsJson = json_encode($items ?? [], JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div class="hsm-subnav">
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/issue/indents') ?>','issue')"><i class="bi bi-journal-check"></i> Department Indents &amp; Issue</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/issue/transfers') ?>','issue')"><i class="bi bi-arrow-left-right"></i> OT / Sub-Store Transfer</button>
    <button class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/issue/patient') ?>','issue')"><i class="bi bi-person-check"></i> Direct Patient Issue (IPD/OPD/OT)</button>
</div>

<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-person-check me-1"></i> Issue Store Item / Implant / Medicine Against Patient (NABH Traceability)</h6>
    </div>
    <div class="hsm-card-body">
        <form id="hsmPatientIssueForm">
            <input type="hidden" name="patient_id" id="pi_patient_id" value="0">
            <input type="hidden" name="patient_uhid" id="pi_patient_uhid" value="">
            <input type="hidden" name="patient_name" id="pi_patient_name" value="">
            <input type="hidden" name="ipd_id" id="pi_ipd_id" value="0">
            <input type="hidden" name="ipd_code" id="pi_ipd_code" value="">
            <input type="hidden" name="doctor_name" id="pi_doctor_name" value="">

            <div class="row g-2 mb-3">
                <div class="col-md-5 position-relative">
                    <label class="form-label small fw-semibold mb-1">Search Patient (UHID / Name / IPD No / Phone) *</label>
                    <input type="text" class="form-control form-control-sm" id="pi_patient_search" placeholder="Type at least 2 characters..." autocomplete="off">
                    <div id="pi_search_results" class="list-group position-absolute w-100 shadow-sm" style="z-index:1050; display:none; max-height:220px; overflow-y:auto;"></div>
                    <div id="pi_selected_patient" class="small text-success fw-semibold mt-1"></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Issuing Store / Sub-Store</label>
                    <select class="form-select form-select-sm" name="from_location_id" id="pi_from_loc">
                        <?php foreach (($locations ?? []) as $l): ?>
                            <option value="<?= (int) $l['id'] ?>"><?= esc($l['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Department / Unit</label>
                    <input class="form-control form-control-sm" name="department_name" value="Operation Theatre / IPD">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Consultant / Surgeon</label>
                    <select class="form-select form-select-sm" name="doctor_id" id="pi_doctor_id" onchange="$('#pi_doctor_name').val($(this).find('option:selected').text())">
                        <option value="0">-- Select --</option>
                        <?php foreach (($doctors ?? []) as $d): ?>
                            <option value="<?= (int) $d['id'] ?>"><?= esc($d['doc_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="table-responsive mb-2">
                <table class="table table-sm table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width:30%;">Item (Implant / Consumable / Medicine)</th>
                            <th style="width:26%;">Batch &amp; Expiry (FEFO Sorted)</th>
                            <th style="width:10%;">Qty</th>
                            <th style="width:26%;">Billing / Accountability Mode</th>
                            <th style="width:8%;" class="text-center">Del</th>
                        </tr>
                    </thead>
                    <tbody id="piLinesBody"></tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="small text-muted">
                                <i class="bi bi-info-circle"></i> <strong>Billable (IPD)</strong> marks the item for IPD Billing review (e.g., IOL Lens, Implants). <strong>Package Included</strong> &amp; <strong>Non-Billable</strong> track consumption &amp; NABH batch traceability.
                            </td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-primary py-0" onclick="hsmAddPiRow()">+ Row</button></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Received By (Nurse / OT Tech)</label>
                    <input class="form-control form-control-sm" name="received_by_name" placeholder="Staff Name">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-danger mb-1">Verified By (NABH High-Alert Double Check)</label>
                    <input class="form-control form-control-sm" name="verified_by_name" placeholder="2nd Staff Name if High-Alert">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Remarks / Procedure</label>
                    <input class="form-control form-control-sm" name="remarks" placeholder="e.g. Cataract OT / Dressing">
                </div>
                <div class="col-md-3 text-end">
                    <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-check2-circle"></i> Issue to Patient</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="hsm-card">
    <div class="hsm-card-header"><h6>Recent Patient-Linked Issues (Traceability Register)</h6></div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light">
                    <tr><th>Issue Code</th><th>Patient (UHID / IPD)</th><th>Department</th><th>Billing Mode</th><th class="text-end">Cost / Billable</th><th>Date</th><th class="text-end">Slip</th></tr>
                </thead>
                <tbody>
                <?php if (empty($recentPatientIssues)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No patient issues recorded yet.</td></tr>
                <?php else: foreach ($recentPatientIssues as $r):
                    $bm = $r['billing_mode'] ?? 'non_billable';
                    $bmCls = $bm === 'billable' ? 'bg-info text-dark' : ($bm === 'package_included' ? 'bg-secondary' : 'bg-light text-dark border');
                ?>
                    <tr>
                        <td class="fw-bold"><?= esc($r['issue_code']) ?></td>
                        <td>
                            <strong><?= esc($r['patient_name']) ?></strong>
                            <div class="small text-muted">UHID: <?= esc($r['patient_uhid']) ?> <?= ! empty($r['ipd_code']) ? '| IPD: ' . esc($r['ipd_code']) : '' ?></div>
                        </td>
                        <td class="small"><?= esc($r['department_name']) ?></td>
                        <td>
                            <span class="badge <?= $bmCls ?>"><?= esc(strtoupper(str_replace('_', ' ', $bm))) ?></span>
                            <?php if ($bm === 'billable'): ?>
                                <div class="small text-muted">Status: <?= esc($r['billing_status'] ?? 'pending') ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end small">₹<?= number_format((float) ($r['total_cost'] ?? 0), 2) ?> / <strong>₹<?= number_format((float) ($r['total_billable'] ?? 0), 2) ?></strong></td>
                        <td class="small text-muted"><?= ! empty($r['created_at']) ? date('d-m-Y H:i', strtotime($r['created_at'])) : '-' ?></td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-secondary py-0 px-2" target="_blank" href="<?= base_url('Storestock/issue/print/' . (int) $r['id']) ?>"><i class="bi bi-printer"></i></a></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    var allItems = <?= $itemsJson ?>;
    var searchTimer = null;

    $('#pi_patient_search').off('input').on('input', function () {
        var q = $(this).val().trim();
        clearTimeout(searchTimer);
        if (q.length < 2) { $('#pi_search_results').hide(); return; }
        searchTimer = setTimeout(function () {
            $.getJSON('<?= base_url('Storestock/issue/search-patient') ?>?q=' + encodeURIComponent(q), function (res) {
                var box = $('#pi_search_results').empty();
                if (!res.ok || !res.patients || !res.patients.length) {
                    box.html('<div class="list-group-item small text-muted">No matching patient found.</div>').show();
                    return;
                }
                res.patients.forEach(function (p) {
                    var label = p.patient_name + ' | UHID: ' + (p.uhid || '-') + (p.ipd_code ? ' | IPD: ' + p.ipd_code : ' (OPD)');
                    var a = $('<a href="javascript:void(0)" class="list-group-item list-group-item-action py-1 px-2 small"></a>').text(label);
                    a.on('click', function () {
                        $('#pi_patient_id').val(p.patient_id);
                        $('#pi_patient_uhid').val(p.uhid || '');
                        $('#pi_patient_name').val(p.patient_name || '');
                        $('#pi_ipd_id').val(p.ipd_id || 0);
                        $('#pi_ipd_code').val(p.ipd_code || '');
                        $('#pi_patient_search').val(p.patient_name);
                        $('#pi_selected_patient').text('Selected: ' + label);
                        box.hide();
                    });
                    box.append(a);
                });
                box.show();
            });
        }, 250);
    });

    function buildItemOpts() {
        var html = '<option value="">-- Select Item --</option>';
        allItems.forEach(function (it) {
            var lbl = (Number(it.is_lasa) === 1 && it.tallman_name) ? it.tallman_name : it.name;
            if (Number(it.is_high_alert) === 1) lbl += ' [HIGH ALERT]';
            if (Number(it.is_implant) === 1) lbl += ' [IMPLANT]';
            html += '<option value="' + it.id + '" data-bill="' + (it.default_billable || 0) + '">' + $('<div>').text(lbl + ' (Avl: ' + it.current_stock + ')').html() + '</option>';
        });
        return html;
    }

    window.hsmAddPiRow = function () {
        var tr = $('<tr>');
        tr.append('<td><select class="form-select form-select-sm pi-item-sel" name="item_id[]" required>' + buildItemOpts() + '</select></td>');
        tr.append('<td><select class="form-select form-select-sm pi-batch-sel" name="batch_id[]"><option value="0">Auto FEFO Batch</option></select></td>');
        tr.append('<td><input type="number" step="0.01" min="0.01" class="form-control form-control-sm" name="qty[]" value="1" required></td>');
        tr.append('<td><select class="form-select form-select-sm pi-bm-sel" name="billing_mode[]">' +
            '<option value="non_billable">Non-Billable (Hospital Consumption)</option>' +
            '<option value="package_included">Package Included (IPD/OT Pkg)</option>' +
            '<option value="billable">Billable (Mark for IPD Billing)</option>' +
            '</select></td>');
        tr.append('<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger py-0" onclick="$(this).closest(\'tr\').remove()">&times;</button></td>');
        $('#piLinesBody').append(tr);
    };

    $(document).off('change.hsmPi', '.pi-item-sel').on('change.hsmPi', '.pi-item-sel', function () {
        var tr = $(this).closest('tr');
        var itemId = $(this).val();
        var defBill = Number($(this).find('option:selected').data('bill') || 0);
        tr.find('.pi-bm-sel').val(defBill === 1 ? 'billable' : 'non_billable');
        var bSel = tr.find('.pi-batch-sel').html('<option value="0">Auto FEFO Batch</option>');
        if (!itemId) return;
        var locId = $('#pi_from_loc').val() || 1;
        $.getJSON('<?= base_url('Storestock/issue/item-batches') ?>/' + itemId + '?location_id=' + locId, function (res) {
            if (res.ok && res.batches && res.batches.length) {
                res.batches.forEach(function (b) {
                    bSel.append('<option value="' + b.id + '">' + $('<div>').text(b.batch_no + ' | Exp: ' + (b.expiry_date || 'N/A') + ' | Avl: ' + b.qty_available).html() + '</option>');
                });
            }
        });
    });

    hsmAddPiRow();

    $('#hsmPatientIssueForm').off('submit').on('submit', function (e) {
        e.preventDefault();
        hsmPost('<?= base_url('Storestock/issue/patient/save') ?>', $(this).serialize(), function (res) {
            hsmNotify('success', res.message);
            hsmLoad('<?= base_url('Storestock/issue/patient') ?>', 'issue');
        });
    });
})();
</script>
