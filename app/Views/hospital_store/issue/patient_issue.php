<style>
.hsm-ac-wrap { position: relative; }
.hsm-ac-list {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 1085;
    max-height: 270px;
    overflow-y: auto;
    background: #fff;
    border: 1px solid #cbd5e1;
    border-top: none;
    border-radius: 0 0 8px 8px;
    box-shadow: 0 10px 26px rgba(15, 23, 42, 0.16);
    display: none;
}
.hsm-ac-item { padding: 7px 10px; cursor: pointer; border-bottom: 1px solid #f1f5f9; font-size: .83rem; }
.hsm-ac-item:hover, .hsm-ac-item.active { background: #eef4ff; }
.hsm-ac-item:last-child { border-bottom: none; }
</style>

<div class="hsm-subnav">
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/issue/indents') ?>','issue')"><i class="bi bi-journal-check"></i> Department Indents &amp; Issue</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/issue/transfers') ?>','issue')"><i class="bi bi-arrow-left-right"></i> OT / Sub-Store Transfer</button>
    <button class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/issue/patient') ?>','issue')"><i class="bi bi-person-check"></i> Direct Patient Issue (IPD/OPD/OT)</button>
</div>

<!-- Full-Width Patient Issues Register -->
<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-person-check me-1"></i> Recent Patient-Linked Issues (Batch &amp; Patient Traceability Register)</h6>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <input type="text" id="piListSearch" class="form-control form-control-sm" style="width:210px;" placeholder="Filter patient / UHID / IPD..." oninput="hsmFilterPiList()">
            <button type="button" class="btn btn-sm btn-primary fw-semibold" onclick="hsmOpenNewPatientIssueModal()">
                <i class="bi bi-plus-circle me-1"></i> New Patient Issue
            </button>
        </div>
    </div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" id="hsmPiListTable">
                <thead class="table-light">
                    <tr>
                        <th>Issue Code</th>
                        <th>Patient (UHID / IPD)</th>
                        <th>Department</th>
                        <th>Billing Mode</th>
                        <th class="text-end">Cost / Billable</th>
                        <th>Date</th>
                        <th class="text-end">Slip</th>
                    </tr>
                </thead>
                <tbody id="hsmPiListBody">
                <?php if (empty($recentPatientIssues)): ?>
                    <tr id="hsmNoPiRow"><td colspan="7" class="text-center text-muted py-4">No patient issues recorded yet. Click <strong>+ New Patient Issue</strong> to issue items against a patient.</td></tr>
                <?php else: foreach ($recentPatientIssues as $r):
                    $bm = $r['billing_mode'] ?? 'non_billable';
                    $bmCls = $bm === 'billable' ? 'bg-info text-dark' : ($bm === 'package_included' ? 'bg-secondary' : 'bg-light text-dark border');
                ?>
                    <tr data-q="<?= esc(strtolower(($r['issue_code'] ?? '') . ' ' . ($r['patient_name'] ?? '') . ' ' . ($r['patient_uhid'] ?? '') . ' ' . ($r['ipd_code'] ?? '')), 'attr') ?>">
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
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-secondary py-0 px-2" target="_blank" href="<?= base_url('Storestock/issue/print/' . (int) $r['id']) ?>">
                                <i class="bi bi-printer"></i> Print
                            </a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- New Direct Patient Issue Modal (Patient Search + Pharmacy-style Batch Search Cart) -->
<div class="modal fade" id="hsmPatientIssueModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="hsmPatientIssueForm">
                <input type="hidden" name="patient_id" id="pi_patient_id" value="0">
                <input type="hidden" name="patient_uhid" id="pi_patient_uhid" value="">
                <input type="hidden" name="patient_name" id="pi_patient_name" value="">
                <input type="hidden" name="ipd_id" id="pi_ipd_id" value="0">
                <input type="hidden" name="ipd_code" id="pi_ipd_code" value="">
                <input type="hidden" name="doctor_name" id="pi_doctor_name" value="">

                <div class="modal-header py-2">
                    <h6 class="modal-title fw-bold"><i class="bi bi-person-check me-1"></i> Direct Patient Issue (IPD / OPD / OT — Batch Traceable)</h6>
                    <span class="badge bg-success-subtle text-success border border-success-subtle ms-2" style="font-size:.7rem;">In-Stock Only (Qty &gt; 0)</span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-5 position-relative">
                            <label class="form-label small fw-semibold mb-1">Search Patient (UHID / Name / IPD No / Phone) *</label>
                            <input type="text" class="form-control form-control-sm" id="pi_patient_search" placeholder="Type at least 2 characters..." autocomplete="off">
                            <div id="pi_search_results" class="list-group position-absolute w-100 shadow" style="z-index:1090; display:none; max-height:220px; overflow-y:auto;"></div>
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
                            <label class="form-label small fw-semibold mb-1">Department / Unit *</label>
                            <select class="form-select form-select-sm" name="department_name" id="pi_dept_name" required>
                                <option value="">-- Select Dept --</option>
                                <?php foreach (($locations ?? []) as $l): if ($l['location_type'] === 'central_store') continue; ?>
                                    <option value="<?= esc($l['name']) ?>" <?= stripos((string) $l['name'], 'OT') !== false || ($l['location_type'] ?? '') === 'ot' ? 'selected' : '' ?>><?= esc($l['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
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

                    <!-- Pharmacy-style Live Batch Search Bar -->
                    <div class="p-2 bg-light border rounded-3 mb-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold mb-1"><i class="bi bi-search text-primary me-1"></i> Search Item / Batch (Available Stock Only)</label>
                                <div class="hsm-ac-wrap">
                                    <input type="text" id="piBatchSearch" class="form-control form-control-sm" placeholder="Type item name, implant, code or batch..." autocomplete="off">
                                    <div id="piBatchDropdown" class="hsm-ac-list"></div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold mb-1">Qty</label>
                                <input type="number" step="0.01" min="0.01" id="piAddQty" class="form-control form-control-sm fw-bold" placeholder="Qty">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold mb-1">Billing Mode</label>
                                <select id="piAddBillingMode" class="form-select form-select-sm">
                                    <option value="non_billable">Non-Billable (Consumption)</option>
                                    <option value="package_included">Package Included (IPD/OT)</option>
                                    <option value="billable">Billable (Mark for IPD Bill)</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-sm btn-success w-100" onclick="hsmAddPiCartRow()">
                                    <i class="bi bi-plus-lg"></i> Add Item
                                </button>
                            </div>
                        </div>
                        <div id="piBatchSelectedInfo" class="small text-primary fw-semibold mt-2" style="display:none;"></div>
                    </div>

                    <!-- Patient Issue Cart -->
                    <div class="table-responsive border rounded-2 mb-3" style="max-height:240px; overflow-y:auto;">
                        <table class="table table-sm align-middle mb-0" style="font-size:.83rem;">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Item &amp; Safety Flags</th>
                                    <th>Batch &amp; Expiry</th>
                                    <th class="text-end">Avl</th>
                                    <th class="text-end" style="width:90px;">Qty</th>
                                    <th style="width:210px;">Billing Mode</th>
                                    <th style="width:36px;"></th>
                                </tr>
                            </thead>
                            <tbody id="piCartBody">
                                <tr><td colspan="6" class="text-center text-muted py-3">Search and add items above.</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Received By (Nurse / OT Tech)</label>
                            <input class="form-control form-control-sm" name="received_by_name" placeholder="Staff Name">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-danger mb-1">Verified By (High-Alert Double Check)</label>
                            <input class="form-control form-control-sm" name="verified_by_name" placeholder="2nd Staff Name if High-Alert">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Remarks / Procedure</label>
                            <input class="form-control form-control-sm" name="remarks" placeholder="e.g. Cataract OT / Dressing">
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold" id="piSubmitBtn">
                        <i class="bi bi-check2-circle me-1"></i> Issue to Patient (<span id="piCartCount">0</span> Items)
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var ptTimer = null, bTimer = null, bResults = [], bActiveIdx = -1, bSelected = null, piCart = [];
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function fmtExp(d) { if (!d) return 'No Exp'; var p = d.split('-'); return p.length === 3 ? (p[2]+'-'+p[1]+'-'+p[0]) : d; }

    window.hsmFilterPiList = function () {
        var q = ($('#piListSearch').val() || '').toLowerCase();
        $('#hsmPiListTable tbody tr').each(function () {
            var rq = ($(this).data('q') || '').toString();
            if (!rq && this.id === 'hsmNoPiRow') return;
            $(this).toggle(!q || rq.indexOf(q) !== -1);
        });
    };

    window.hsmOpenNewPatientIssueModal = function () {
        piCart = []; bSelected = null;
        $('#hsmPatientIssueForm')[0].reset();
        $('#pi_patient_id').val(0); $('#pi_patient_uhid').val(''); $('#pi_patient_name').val('');
        $('#pi_ipd_id').val(0); $('#pi_ipd_code').val(''); $('#pi_selected_patient').text('');
        $('#piBatchSearch').val(''); $('#piAddQty').val(''); $('#piBatchSelectedInfo').hide(); $('#piBatchDropdown').hide();
        renderPiCart();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmPatientIssueModal')).show();
        setTimeout(function () { $('#pi_patient_search').focus(); }, 200);
    };

    // Patient Search
    $('#pi_patient_search').off('input').on('input', function () {
        var q = $(this).val().trim();
        clearTimeout(ptTimer);
        if (q.length < 2) { $('#pi_search_results').hide(); return; }
        ptTimer = setTimeout(function () {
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
                        $('#piBatchSearch').focus();
                    });
                    box.append(a);
                });
                box.show();
            });
        }, 220);
    });

    // Pharmacy-style Batch Search
    function fetchPiBatches(q) {
        var locId = $('#pi_from_loc').val() || 0;
        $.getJSON('<?= base_url('Storestock/issue/search-stock-batches') ?>', { q: q || '', location_id: locId }, function (res) {
            bResults = (res && res.batches) ? res.batches : [];
            bActiveIdx = bResults.length ? 0 : -1;
            var $dd = $('#piBatchDropdown');
            if (!bResults.length) {
                $dd.html('<div class="p-2 text-center text-muted small">No available in-stock batch found in selected store.</div>').show();
                return;
            }
            var html = '';
            bResults.forEach(function (b, idx) {
                var nm = (parseInt(b.is_lasa, 10) === 1 && b.tallman_name) ? b.tallman_name : b.item_name;
                var tags = (parseInt(b.is_high_alert, 10) === 1 ? ' <span class="hsm-badge-ha">HIGH ALERT</span>' : '') +
                           (parseInt(b.is_implant, 10) === 1 ? ' <span class="hsm-badge-imp">IMPLANT</span>' : '') +
                           (parseInt(b.is_cold_chain, 10) === 1 ? ' <span class="hsm-badge-cold">2-8°C</span>' : '');
                html += '<div class="hsm-ac-item ' + (idx === bActiveIdx ? 'active' : '') + '" data-idx="' + idx + '">' +
                    '<div class="d-flex justify-content-between align-items-start gap-2">' +
                        '<div><div class="fw-semibold text-dark">' + esc(nm) + tags + '</div>' +
                        '<div class="text-muted" style="font-size:.73rem;">Batch: <strong>' + esc(b.batch_no) + '</strong> • Exp: ' + esc(fmtExp(b.expiry_date)) + ' • MRP ₹' + parseFloat(b.mrp || 0).toFixed(2) + '</div></div>' +
                        '<span class="badge bg-success-subtle text-success border border-success-subtle text-nowrap">Avl: ' + parseFloat(b.qty_available).toFixed(0) + ' ' + esc(b.issue_uom || '') + '</span>' +
                    '</div></div>';
            });
            $dd.html(html).show();
        });
    }

    function pickPiBatch(idx) {
        if (idx < 0 || idx >= bResults.length) return;
        bSelected = bResults[idx];
        $('#piBatchSearch').val(bSelected.item_name + ' [' + bSelected.batch_no + ']');
        $('#piBatchDropdown').hide();
        $('#piAddBillingMode').val(parseInt(bSelected.default_billable || 0, 10) === 1 ? 'billable' : 'non_billable');
        $('#piBatchSelectedInfo')
            .html('<i class="bi bi-check-circle-fill text-success me-1"></i> Batch <strong>' + esc(bSelected.batch_no) + '</strong> • Exp: ' + esc(fmtExp(bSelected.expiry_date)) + ' • Max Available: <strong>' + parseFloat(bSelected.qty_available).toFixed(2) + ' ' + esc(bSelected.issue_uom || '') + '</strong>')
            .show();
        $('#piAddQty').attr('max', bSelected.qty_available).val('1').focus().select();
    }

    function renderPiCart() {
        var $tb = $('#piCartBody');
        $('#piCartCount').text(piCart.length);
        if (!piCart.length) {
            $tb.html('<tr><td colspan="6" class="text-center text-muted py-3">Search and add items above.</td></tr>');
            return;
        }
        var html = '';
        piCart.forEach(function (r, idx) {
            html += '<tr>' +
                '<td class="fw-semibold">' + esc(r.item_name) +
                    '<input type="hidden" name="item_id[]" value="' + r.item_id + '">' +
                    '<input type="hidden" name="batch_id[]" value="' + r.batch_id + '">' +
                '</td>' +
                '<td class="small"><strong>' + esc(r.batch_no) + '</strong> • ' + esc(fmtExp(r.expiry_date)) + '</td>' +
                '<td class="text-end small text-success fw-semibold">' + parseFloat(r.qty_available).toFixed(0) + '</td>' +
                '<td><input type="number" step="0.01" min="0.01" max="' + r.qty_available + '" name="qty[]" class="form-control form-control-sm text-end fw-bold" value="' + r.qty + '" onchange="window._hsmPiQty(' + idx + ', this.value)"></td>' +
                '<td><select name="billing_mode[]" class="form-select form-select-sm" onchange="window._hsmPiBm(' + idx + ', this.value)">' +
                    '<option value="non_billable"' + (r.billing_mode === 'non_billable' ? ' selected' : '') + '>Non-Billable</option>' +
                    '<option value="package_included"' + (r.billing_mode === 'package_included' ? ' selected' : '') + '>Package Included</option>' +
                    '<option value="billable"' + (r.billing_mode === 'billable' ? ' selected' : '') + '>Billable (IPD)</option>' +
                '</select></td>' +
                '<td class="text-end"><button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="window._hsmPiDel(' + idx + ')"><i class="bi bi-x-circle"></i></button></td>' +
            '</tr>';
        });
        $tb.html(html);
    }

    window._hsmPiQty = function (idx, val) {
        var q = parseFloat(val || 0);
        if (piCart[idx]) {
            if (q > piCart[idx].qty_available) q = piCart[idx].qty_available;
            piCart[idx].qty = q > 0 ? q : 1;
            renderPiCart();
        }
    };
    window._hsmPiBm = function (idx, bm) { if (piCart[idx]) piCart[idx].billing_mode = bm; };
    window._hsmPiDel = function (idx) { piCart.splice(idx, 1); renderPiCart(); };

    window.hsmAddPiCartRow = function () {
        if (!bSelected) { hsmNotify('warning', 'Search and select an in-stock item/batch first.'); $('#piBatchSearch').focus(); return; }
        var qty = parseFloat($('#piAddQty').val() || 0);
        var maxAv = parseFloat(bSelected.qty_available || 0);
        if (qty <= 0 || qty > maxAv) { hsmNotify('warning', 'Enter valid qty (max ' + maxAv + ').'); $('#piAddQty').focus(); return; }
        var bm = $('#piAddBillingMode').val() || 'non_billable';
        var ex = piCart.find(function (c) { return c.batch_id === bSelected.batch_id; });
        if (ex) {
            if (ex.qty + qty > maxAv) { hsmNotify('warning', 'Total qty exceeds batch stock (' + maxAv + ').'); return; }
            ex.qty += qty;
        } else {
            piCart.push({
                batch_id: parseInt(bSelected.batch_id, 10),
                item_id: parseInt(bSelected.item_id, 10),
                item_name: bSelected.item_name,
                batch_no: bSelected.batch_no,
                expiry_date: bSelected.expiry_date,
                qty_available: maxAv,
                qty: qty,
                billing_mode: bm
            });
        }
        renderPiCart();
        bSelected = null;
        $('#piBatchDropdown').hide();
        $('#piBatchSearch').val('');
        $('#piAddQty').val('');
        $('#piBatchSelectedInfo').hide();
    };

    $('#piBatchSearch').off('focus input keydown blur').on('click', function () {
        fetchPiBatches($(this).val());
    }).on('input', function () {
        bSelected = null; $('#piBatchSelectedInfo').hide();
        var q = $(this).val(); clearTimeout(bTimer);
        bTimer = setTimeout(function () { fetchPiBatches(q); }, 180);
    }).on('blur', function () {
        setTimeout(function () { $('#piBatchDropdown').hide(); }, 160);
    }).on('keydown', function (e) {
        if (!$('#piBatchDropdown').is(':visible')) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); if (bResults.length) { bActiveIdx = (bActiveIdx + 1) % bResults.length; $('#piBatchDropdown .hsm-ac-item').removeClass('active').eq(bActiveIdx).addClass('active'); } }
        else if (e.key === 'ArrowUp') { e.preventDefault(); if (bResults.length) { bActiveIdx = (bActiveIdx - 1 + bResults.length) % bResults.length; $('#piBatchDropdown .hsm-ac-item').removeClass('active').eq(bActiveIdx).addClass('active'); } }
        else if (e.key === 'Enter') { e.preventDefault(); if (bActiveIdx >= 0) pickPiBatch(bActiveIdx); }
        else if (e.key === 'Escape') { $('#piBatchDropdown').hide(); }
    });

    $('#pi_patient_search').on('blur', function () {
        setTimeout(function () { $('#pi_search_results').hide(); }, 160);
    });

    $('#piAddQty').off('keydown').on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); hsmAddPiCartRow(); } });

    $(document).off('mousedown.piAc').on('mousedown.piAc', '#piBatchDropdown .hsm-ac-item', function (e) {
        e.preventDefault(); pickPiBatch(parseInt($(this).data('idx'), 10));
    });

    $(document).off('click.piAcClose').on('click.piAcClose', function (e) {
        if (!$(e.target).closest('.hsm-ac-wrap').length) { $('#piBatchDropdown').hide(); }
        if (!$(e.target).closest('#pi_patient_search, #pi_search_results').length) { $('#pi_search_results').hide(); }
    });

    $('#hsmPatientIssueForm').off('submit').on('submit', function (e) {
        e.preventDefault();
        if (!parseInt($('#pi_patient_id').val() || 0, 10)) {
            hsmNotify('warning', 'Please search and select a patient first.');
            $('#pi_patient_search').focus();
            return;
        }
        if (!piCart.length) {
            hsmNotify('warning', 'Please search and add at least one item to issue.');
            $('#piBatchSearch').focus();
            return;
        }
        var $btn = $('#piSubmitBtn').prop('disabled', true).text('Issuing...');
        var csrf = hsmGetCsrf();
        var payload = $(this).serialize() + '&' + encodeURIComponent(csrf.name) + '=' + encodeURIComponent(csrf.hash);
        $.post('<?= base_url('Storestock/issue/patient/save') ?>', payload, function (res) {
            hsmUpdateCsrf(res);
            if (!res || !res.ok) {
                hsmNotify('danger', (res && res.error) || 'Failed to save patient issue.');
                return;
            }
            bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmPatientIssueModal')).hide();
            hsmNotify('success', res.message);
            if (res.issue_id) {
                $('#hsmNoPiRow').remove();
                var bm = res.billing_mode || 'non_billable';
                var bmCls = bm === 'billable' ? 'bg-info text-dark' : (bm === 'package_included' ? 'bg-secondary' : 'bg-light text-dark border');
                var rowQ = ((res.issue_code || '') + ' ' + (res.patient_name || '') + ' ' + (res.patient_uhid || '') + ' ' + (res.ipd_code || '')).toLowerCase();
                var tr = '<tr class="table-success" data-q="' + esc(rowQ) + '">' +
                    '<td class="fw-bold">' + esc(res.issue_code) + '</td>' +
                    '<td><strong>' + esc(res.patient_name) + '</strong><div class="small text-muted">UHID: ' + esc(res.patient_uhid) + (res.ipd_code ? ' | IPD: ' + esc(res.ipd_code) : '') + '</div></td>' +
                    '<td class="small">' + esc(res.department_name) + '</td>' +
                    '<td><span class="badge ' + bmCls + '">' + esc(bm.replace('_', ' ').toUpperCase()) + '</span></td>' +
                    '<td class="text-end small">₹' + parseFloat(res.total_cost || 0).toFixed(2) + ' / <strong>₹' + parseFloat(res.total_billable || 0).toFixed(2) + '</strong></td>' +
                    '<td class="small text-muted">' + esc(res.created_at || '') + '</td>' +
                    '<td class="text-end"><a class="btn btn-sm btn-outline-secondary py-0 px-2" target="_blank" href="<?= base_url('Storestock/issue/print/') ?>' + res.issue_id + '"><i class="bi bi-printer"></i> Print</a></td>' +
                '</tr>';
                $('#hsmPiListBody').prepend(tr);
            }
        }, 'json').fail(function (xhr) {
            var r = xhr.responseJSON || {};
            hsmUpdateCsrf(r);
            hsmNotify('danger', r.error || 'Failed to save patient issue.');
        }).always(function () {
            $btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i> Issue to Patient (<span id="piCartCount">' + piCart.length + '</span> Items)');
        });
    });
})();
</script>
