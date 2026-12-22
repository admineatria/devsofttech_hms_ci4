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
    <button class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/issue/transfers') ?>','issue')"><i class="bi bi-arrow-left-right"></i> OT / Sub-Store Transfer</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/issue/patient') ?>','issue')"><i class="bi bi-person-check"></i> Direct Patient Issue (IPD/OPD/OT)</button>
</div>

<!-- Full-Width OT & Sub-Store Transfers List -->
<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-arrow-left-right me-1"></i> Recent OT &amp; Sub-Store Transfers</h6>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <input type="text" id="hsmTrfListSearch" class="form-control form-control-sm" style="width:200px;" placeholder="Filter transfer / dept..." oninput="hsmFilterTransfers()">
            <button type="button" class="btn btn-sm btn-primary fw-semibold" onclick="hsmOpenNewTransferModal()">
                <i class="bi bi-plus-circle me-1"></i> New Sub-Store Transfer
            </button>
        </div>
    </div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" id="hsmTrfListTable">
                <thead class="table-light">
                    <tr>
                        <th>Transfer Code</th>
                        <th>From → To</th>
                        <th>Received By</th>
                        <th class="text-end">Value</th>
                        <th>Date</th>
                        <th class="text-end">Print</th>
                    </tr>
                </thead>
                <tbody id="hsmTrfListBody">
                <?php if (empty($transfers)): ?>
                    <tr id="hsmNoTrfRow"><td colspan="6" class="text-center text-muted py-4">No sub-store transfers recorded yet. Click <strong>+ New Sub-Store Transfer</strong> to transfer stock.</td></tr>
                <?php else: foreach ($transfers as $t): ?>
                    <tr data-q="<?= esc(strtolower(($t['issue_code'] ?? '') . ' ' . ($t['from_loc_name'] ?? '') . ' ' . ($t['to_loc_name'] ?? '') . ' ' . ($t['received_by_name'] ?? '')), 'attr') ?>">
                        <td class="fw-bold"><?= esc($t['issue_code']) ?></td>
                        <td class="small"><?= esc($t['from_loc_name'] ?? 'Central') ?> → <strong><?= esc($t['to_loc_name'] ?? $t['department_name']) ?></strong></td>
                        <td class="small"><?= esc($t['received_by_name'] ?? '-') ?></td>
                        <td class="text-end fw-semibold">₹<?= number_format((float) ($t['total_cost'] ?? 0), 2) ?></td>
                        <td class="small text-muted"><?= ! empty($t['created_at']) ? date('d-m-Y H:i', strtotime($t['created_at'])) : '-' ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-secondary py-0 px-2" target="_blank" href="<?= base_url('Storestock/issue/print/' . (int) $t['id']) ?>">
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

<!-- New Sub-Store Transfer Modal (Pharmacy-style Live Batch Search) -->
<div class="modal fade" id="hsmTransferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="hsmTransferForm">
                <input type="hidden" name="item_id" id="trfItemId" value="0">
                <input type="hidden" name="batch_id" id="trfBatchId" value="0">
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-bold"><i class="bi bi-arrow-left-right me-1"></i> Transfer Stock to OT / X-Ray / Lab / Ward</h6>
                    <span class="badge bg-success-subtle text-success border border-success-subtle ms-2" style="font-size:.7rem;">In-Stock Only (Qty &gt; 0)</span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">From Store *</label>
                            <select class="form-select form-select-sm" name="from_location_id" id="trfFromLoc" required onchange="hsmTrfClearSelected()">
                                <?php foreach (($locations ?? []) as $l): ?>
                                    <option value="<?= (int) $l['id'] ?>" <?= $l['location_type'] === 'central_store' ? 'selected' : '' ?>><?= esc($l['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">To Department / OT *</label>
                            <select class="form-select form-select-sm" name="to_location_id" id="trfToLoc" required>
                                <option value="">-- Select Destination --</option>
                                <?php foreach (($locations ?? []) as $l): if ($l['location_type'] === 'central_store') continue; ?>
                                    <option value="<?= (int) $l['id'] ?>"><?= esc($l['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="p-2 bg-light border rounded-3 mb-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold mb-1"><i class="bi bi-search text-primary me-1"></i> Search Item / Batch (Available Stock in From Store) *</label>
                                <div class="hsm-ac-wrap">
                                    <input type="text" id="trfBatchSearch" class="form-control form-control-sm" placeholder="Type item name, code or batch no..." autocomplete="off">
                                    <div id="trfBatchDropdown" class="hsm-ac-list"></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold mb-1">Transfer Qty *</label>
                                <input type="number" step="0.01" min="0.01" class="form-control form-control-sm fw-bold" name="qty" id="trfQty" required placeholder="Enter qty">
                            </div>
                        </div>
                        <div id="trfSelectedInfo" class="small text-primary fw-semibold mt-2" style="display:none;"></div>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Received By</label>
                            <input class="form-control form-control-sm" name="received_by_name" id="trfRecBy" placeholder="OT Nurse / Tech">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-danger mb-1">Verified By (High-Alert)</label>
                            <input class="form-control form-control-sm" name="verified_by_name" id="trfVerBy" placeholder="2nd Staff (if High-Alert)">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Remarks</label>
                            <input class="form-control form-control-sm" name="remarks" id="trfRemarks" placeholder="OT tray replenishment / X-Ray films">
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold" id="trfSubmitBtn">
                        <i class="bi bi-send me-1"></i> Execute FEFO Transfer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var timer = null, results = [], activeIdx = -1, selected = null;
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function fmtExp(d) { if (!d) return 'No Exp'; var p = d.split('-'); return p.length === 3 ? (p[2]+'-'+p[1]+'-'+p[0]) : d; }

    window.hsmFilterTransfers = function () {
        var q = ($('#hsmTrfListSearch').val() || '').toLowerCase();
        $('#hsmTrfListTable tbody tr').each(function () {
            var rq = ($(this).data('q') || '').toString();
            if (!rq && this.id === 'hsmNoTrfRow') return;
            $(this).toggle(!q || rq.indexOf(q) !== -1);
        });
    };

    window.hsmTrfClearSelected = function () {
        selected = null;
        $('#trfItemId').val(0);
        $('#trfBatchId').val(0);
        $('#trfBatchSearch').val('');
        $('#trfSelectedInfo').hide();
        $('#trfBatchDropdown').hide();
    };

    window.hsmOpenNewTransferModal = function () {
        hsmTrfClearSelected();
        $('#trfToLoc').val('');
        $('#trfQty').val('');
        $('#trfRecBy').val('');
        $('#trfVerBy').val('');
        $('#trfRemarks').val('');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmTransferModal')).show();
        setTimeout(function () { $('#trfToLoc').focus(); }, 200);
    };

    function fetchBatches(q) {
        var locId = $('#trfFromLoc').val() || 0;
        $.getJSON('<?= base_url('Storestock/issue/search-stock-batches') ?>', { q: q || '', location_id: locId }, function (res) {
            results = (res && res.batches) ? res.batches : [];
            activeIdx = results.length ? 0 : -1;
            var $dd = $('#trfBatchDropdown');
            if (!results.length) {
                $dd.html('<div class="p-2 text-center text-muted small">No available stock in selected From Store.</div>').show();
                return;
            }
            var html = '';
            results.forEach(function (b, idx) {
                var nm = (parseInt(b.is_lasa, 10) === 1 && b.tallman_name) ? b.tallman_name : b.item_name;
                var tags = (parseInt(b.is_high_alert, 10) === 1 ? ' <span class="hsm-badge-ha">HIGH ALERT</span>' : '') +
                           (parseInt(b.is_cold_chain, 10) === 1 ? ' <span class="hsm-badge-cold">2-8°C</span>' : '');
                html += '<div class="hsm-ac-item ' + (idx === activeIdx ? 'active' : '') + '" data-idx="' + idx + '">' +
                    '<div class="d-flex justify-content-between align-items-start gap-2">' +
                        '<div><div class="fw-semibold text-dark">' + esc(nm) + tags + '</div>' +
                        '<div class="text-muted" style="font-size:.73rem;">Batch: <strong>' + esc(b.batch_no) + '</strong> • Exp: ' + esc(fmtExp(b.expiry_date)) + ' • ₹' + parseFloat(b.unit_cost || 0).toFixed(2) + '</div></div>' +
                        '<span class="badge bg-success-subtle text-success border border-success-subtle text-nowrap">Avl: ' + parseFloat(b.qty_available).toFixed(0) + ' ' + esc(b.issue_uom || '') + '</span>' +
                    '</div></div>';
            });
            $dd.html(html).show();
        });
    }

    function pick(idx) {
        if (idx < 0 || idx >= results.length) return;
        selected = results[idx];
        $('#trfItemId').val(selected.item_id);
        $('#trfBatchId').val(selected.batch_id);
        $('#trfBatchSearch').val(selected.item_name + ' [' + selected.batch_no + ']');
        $('#trfBatchDropdown').hide();
        $('#trfSelectedInfo')
            .html('<i class="bi bi-check-circle-fill text-success me-1"></i> Batch <strong>' + esc(selected.batch_no) + '</strong> • Exp: ' + esc(fmtExp(selected.expiry_date)) + ' • Max Available: <strong>' + parseFloat(selected.qty_available).toFixed(2) + ' ' + esc(selected.issue_uom || '') + '</strong>')
            .show();
        $('#trfQty').attr('max', selected.qty_available).val('').focus();
    }

    $('#trfBatchSearch').off('focus click input keydown blur').on('click', function () {
        fetchBatches($(this).val());
    }).on('input', function () {
        $('#trfItemId').val(0); $('#trfBatchId').val(0); $('#trfSelectedInfo').hide();
        var q = $(this).val(); clearTimeout(timer); timer = setTimeout(function () { fetchBatches(q); }, 180);
    }).on('blur', function () {
        setTimeout(function () { $('#trfBatchDropdown').hide(); }, 160);
    }).on('keydown', function (e) {
        if (!$('#trfBatchDropdown').is(':visible')) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); if (results.length) { activeIdx = (activeIdx + 1) % results.length; $('#trfBatchDropdown .hsm-ac-item').removeClass('active').eq(activeIdx).addClass('active'); } }
        else if (e.key === 'ArrowUp') { e.preventDefault(); if (results.length) { activeIdx = (activeIdx - 1 + results.length) % results.length; $('#trfBatchDropdown .hsm-ac-item').removeClass('active').eq(activeIdx).addClass('active'); } }
        else if (e.key === 'Enter') { e.preventDefault(); if (activeIdx >= 0) pick(activeIdx); }
        else if (e.key === 'Escape') { $('#trfBatchDropdown').hide(); }
    });

    $(document).off('mousedown.trfAc').on('mousedown.trfAc', '#trfBatchDropdown .hsm-ac-item', function (e) {
        e.preventDefault(); pick(parseInt($(this).data('idx'), 10));
    });
    $(document).off('click.trfAcClose').on('click.trfAcClose', function (e) {
        if (!$(e.target).closest('.hsm-ac-wrap').length) { $('#trfBatchDropdown').hide(); }
    });

    $('#hsmTransferForm').off('submit').on('submit', function (e) {
        e.preventDefault();
        if (!parseInt($('#trfItemId').val() || 0, 10)) {
            hsmNotify('warning', 'Please search and select an in-stock item/batch.');
            $('#trfBatchSearch').focus();
            return;
        }
        var $btn = $('#trfSubmitBtn').prop('disabled', true).text('Transferring...');
        hsmPost('<?= base_url('Storestock/issue/transfers/save') ?>', $(this).serialize(), function (res) {
            $btn.prop('disabled', false).html('<i class="bi bi-send me-1"></i> Execute FEFO Transfer');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmTransferModal')).hide();
            hsmNotify('success', res.message);
            if (res.issue_id) {
                $('#hsmNoTrfRow').remove();
                var rowQ = ((res.issue_code || '') + ' ' + (res.from_loc_name || '') + ' ' + (res.to_loc_name || '') + ' ' + (res.received_by_name || '')).toLowerCase();
                var tr = '<tr class="table-success" data-q="' + esc(rowQ) + '">' +
                    '<td class="fw-bold">' + esc(res.issue_code) + '</td>' +
                    '<td class="small">' + esc(res.from_loc_name) + ' → <strong>' + esc(res.to_loc_name) + '</strong></td>' +
                    '<td class="small">' + esc(res.received_by_name || '-') + '</td>' +
                    '<td class="text-end fw-semibold">₹' + parseFloat(res.total_cost || 0).toFixed(2) + '</td>' +
                    '<td class="small text-muted">' + esc(res.created_at || '') + '</td>' +
                    '<td class="text-end"><a class="btn btn-sm btn-outline-secondary py-0 px-2" target="_blank" href="<?= base_url('Storestock/issue/print/') ?>' + res.issue_id + '"><i class="bi bi-printer"></i> Print</a></td>' +
                '</tr>';
                $('#hsmTrfListBody').prepend(tr);
            }
        });
    });
})();
</script>
