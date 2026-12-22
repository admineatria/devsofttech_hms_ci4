<style>
.hsm-ac-wrap { position: relative; }
.hsm-ac-list {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 1085;
    max-height: 280px;
    overflow-y: auto;
    background: #fff;
    border: 1px solid #cbd5e1;
    border-top: none;
    border-radius: 0 0 8px 8px;
    box-shadow: 0 10px 26px rgba(15, 23, 42, 0.16);
    display: none;
}
.hsm-ac-item {
    padding: 7px 10px;
    cursor: pointer;
    border-bottom: 1px solid #f1f5f9;
    font-size: .83rem;
}
.hsm-ac-item:hover, .hsm-ac-item.active {
    background: #eef4ff;
}
.hsm-ac-item:last-child { border-bottom: none; }
</style>

<div class="hsm-subnav">
    <button class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/issue/indents') ?>','issue')"><i class="bi bi-journal-check"></i> Department Indents &amp; Issue</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/issue/transfers') ?>','issue')"><i class="bi bi-arrow-left-right"></i> OT / Sub-Store Transfer</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/issue/patient') ?>','issue')"><i class="bi bi-person-check"></i> Direct Patient Issue (IPD/OPD/OT)</button>
</div>

<!-- Full-Width Department Indents List -->
<div class="hsm-card">
    <div class="hsm-card-header">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h6 class="mb-0"><i class="bi bi-journal-check me-1"></i> Department Indents Queue &amp; Issued List</h6>
            <div class="btn-group btn-group-sm" id="hsmIndStatusTabs">
                <button type="button" class="btn btn-primary" data-st="all" onclick="hsmFilterIndents('all', this)">All</button>
                <button type="button" class="btn btn-outline-secondary" data-st="pending" onclick="hsmFilterIndents('pending', this)">Pending</button>
                <button type="button" class="btn btn-outline-secondary" data-st="approved" onclick="hsmFilterIndents('approved', this)">Approved</button>
                <button type="button" class="btn btn-outline-secondary" data-st="issued" onclick="hsmFilterIndents('issued', this)">Issued</button>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <input type="text" id="hsmIndListSearch" class="form-control form-control-sm" style="width:200px;" placeholder="Filter indent / dept..." oninput="hsmFilterIndents()">
            <button type="button" class="btn btn-sm btn-primary fw-semibold" onclick="hsmOpenNewIndentModal()">
                <i class="bi bi-plus-circle me-1"></i> New Department Indent
            </button>
        </div>
    </div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" id="hsmIndListTable">
                <thead class="table-light">
                    <tr>
                        <th>Indent Code</th>
                        <th>Department / Ward</th>
                        <th>Remarks</th>
                        <th class="text-center">Items</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($indents)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No department indents yet. Click <strong>+ New Department Indent</strong> to create one.</td></tr>
                <?php else: foreach ($indents as $ind):
                    $st = (string) ($ind['status'] ?? 'pending');
                    $cls = match ($st) {
                        'approved'       => 'bg-primary',
                        'partial_issued' => 'bg-info text-dark',
                        'issued'         => 'bg-success',
                        default          => 'bg-warning text-dark',
                    };
                    $canEdit = in_array($st, ['pending', 'approved'], true);
                ?>
                    <tr id="hsmIndRow_<?= (int) $ind['id'] ?>" data-st="<?= esc($st, 'attr') ?>" data-q="<?= esc(strtolower(($ind['indent_code'] ?? '') . ' ' . ($ind['department_name'] ?? '') . ' ' . ($ind['remarks'] ?? '')), 'attr') ?>">
                        <td class="fw-bold"><?= esc($ind['indent_code']) ?></td>
                        <td class="fw-semibold"><?= esc($ind['department_name']) ?></td>
                        <td class="small text-muted"><?= esc($ind['remarks'] ?: '-') ?></td>
                        <td class="text-center"><span class="badge bg-light text-dark border"><?= (int) ($ind['line_count'] ?? 0) ?></span></td>
                        <td class="hsm-ind-status"><span class="badge <?= $cls ?>"><?= esc(strtoupper(str_replace('_', ' ', $st))) ?></span></td>
                        <td class="small text-muted"><?= ! empty($ind['created_at']) ? date('d-m-Y H:i', strtotime($ind['created_at'])) : '-' ?></td>
                        <td class="text-end text-nowrap hsm-ind-actions">
                            <?php if ($canEdit): ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 hsm-btn-edit" onclick="hsmOpenEditIndentModal(<?= (int) $ind['id'] ?>)" title="Edit Indent Items">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                            <?php endif; ?>
                            <?php if ($st === 'pending'): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 hsm-btn-approve" onclick="hsmApproveIndent(<?= (int) $ind['id'] ?>, this)">Approve</button>
                            <?php elseif (in_array($st, ['approved', 'partial_issued'], true)): ?>
                                <button type="button" class="btn btn-sm btn-success py-0 px-2 hsm-btn-issue" onclick="hsmOpenIssueModal(<?= (int) $ind['id'] ?>, '<?= esc($ind['indent_code'], 'js') ?>', '<?= esc($ind['department_name'], 'js') ?>')">Issue (FEFO)</button>
                            <?php endif; ?>
                            <a class="btn btn-sm btn-outline-dark py-0 px-2" target="_blank" href="<?= base_url('Storestock/issue/indent/print/' . (int) $ind['id']) ?>" title="Print Indent / Handover Slip">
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

<!-- Full-Width Recent Department Issue Vouchers -->
<div class="hsm-card">
    <div class="hsm-card-header"><h6><i class="bi bi-receipt me-1"></i> Recent Department Issue Vouchers</h6></div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Issue Code</th><th>Department</th><th>Received By</th><th class="text-end">Cost</th><th>Date</th><th class="text-end">Print Voucher</th></tr>
                </thead>
                <tbody id="hsmRecentDeptIssuesBody">
                <?php if (empty($recentDeptIssues)): ?>
                    <tr id="hsmNoDeptIssueRow"><td colspan="6" class="text-center text-muted py-3">No department issues yet.</td></tr>
                <?php else: foreach ($recentDeptIssues as $r): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($r['issue_code']) ?></td>
                        <td><?= esc($r['department_name']) ?></td>
                        <td class="small text-muted"><?= esc($r['received_by_name'] ?: '-') ?></td>
                        <td class="text-end fw-semibold">₹<?= number_format((float) ($r['total_cost'] ?? 0), 2) ?></td>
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

<!-- Add / Edit Department Indent Modal (Pharmacy-style Live Batch Search) -->
<div class="modal fade" id="hsmIndentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="hsmIndentForm">
                <input type="hidden" name="indent_id" id="hsmIndId" value="0">
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-bold" id="hsmIndModalTitle">
                        <i class="bi bi-plus-circle me-1"></i> New Department Indent
                    </h6>
                    <span class="badge bg-success-subtle text-success border border-success-subtle ms-2" style="font-size:.7rem;">In-Stock Only (Qty &gt; 0)</span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Department / Ward *</label>
                            <select class="form-select form-select-sm" name="department_name" id="hsmIndDept" required>
                                <option value="">-- Select Department --</option>
                                <?php foreach (($locations ?? []) as $l): if ($l['location_type'] === 'central_store') continue; ?>
                                    <option value="<?= esc($l['name']) ?>"><?= esc($l['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Remarks</label>
                            <input class="form-control form-control-sm" name="remarks" id="hsmIndRemarks" placeholder="e.g. X-Ray Films / OT Consumables demand">
                        </div>
                    </div>

                    <!-- Pharmacy-style Search + Batch Picker -->
                    <div class="p-2 bg-light border rounded-3 mb-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold mb-1">
                                    <i class="bi bi-search text-primary me-1"></i> Search Item / Batch (Available Stock Only)
                                </label>
                                <div class="hsm-ac-wrap">
                                    <input type="text" id="hsmIndSearch" class="form-control form-control-sm"
                                           placeholder="Type item name, code or batch no..." autocomplete="off">
                                    <div id="hsmIndDropdown" class="hsm-ac-list"></div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold mb-1">Qty</label>
                                <input type="number" step="0.01" min="0.01" id="hsmIndQty" class="form-control form-control-sm fw-bold" placeholder="Enter qty">
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-sm btn-success w-100" onclick="hsmAddIndentCartRow()">
                                    <i class="bi bi-plus-lg"></i> Add
                                </button>
                            </div>
                        </div>
                        <div id="hsmIndSelectedInfo" class="small text-primary fw-semibold mt-2" style="display:none;"></div>
                    </div>

                    <!-- Selected Items Cart -->
                    <div class="table-responsive border rounded-2" style="max-height:260px; overflow-y:auto;">
                        <table class="table table-sm align-middle mb-0" style="font-size:.83rem;">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Item Name</th>
                                    <th>Batch &amp; Expiry</th>
                                    <th class="text-end">Available</th>
                                    <th class="text-end" style="width:100px;">Indent Qty</th>
                                    <th style="width:36px;"></th>
                                </tr>
                            </thead>
                            <tbody id="hsmIndCartBody">
                                <tr><td colspan="5" class="text-center text-muted py-3">Search and add items above.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold" id="hsmIndSubmitBtn">
                        <i class="bi bi-check2-circle me-1"></i> Save Indent (<span id="hsmIndCartCount">0</span> Items)
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Issue Indent Confirmation Modal (AJAX, no page reload) -->
<div class="modal fade" id="hsmIssueConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="hsmIssueConfirmForm">
                <input type="hidden" id="hsmIssIndentId" value="0">
                <div class="modal-header py-2 bg-success text-white">
                    <h6 class="modal-title fw-bold"><i class="bi bi-box-arrow-up-right me-1"></i> Issue Indent (FEFO)</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border py-2 px-3 mb-3 small">
                        Indent: <strong id="hsmIssCode"></strong> • Department: <strong id="hsmIssDept"></strong>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Received By (Staff Name)</label>
                        <input type="text" class="form-control form-control-sm" id="hsmIssRecBy" name="received_by_name" placeholder="Ward Nurse / OT Tech / Lab Staff">
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-semibold text-danger mb-1">Second Verifier Name (Mandatory if High-Alert)</label>
                        <input type="text" class="form-control form-control-sm" id="hsmIssVerBy" name="verified_by_name" placeholder="Leave blank if no High-Alert item">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success fw-semibold" id="hsmIssSubmitBtn">
                        <i class="bi bi-check2-circle me-1"></i> Confirm &amp; Issue Stock
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var searchTimer = null;
    var results = [];
    var activeIdx = -1;
    var selectedBatch = null;
    var cart = [];
    var currentStatusFilter = 'all';

    function escHtml(s) {
        return $('<div>').text(s == null ? '' : String(s)).html();
    }

    function fmtExpiry(d) {
        if (!d) return 'No Exp';
        var p = d.split('-');
        return p.length === 3 ? (p[2] + '-' + p[1] + '-' + p[0]) : d;
    }

    window.hsmFilterIndents = function (st, btn) {
        if (typeof st === 'string') {
            currentStatusFilter = st;
            $('#hsmIndStatusTabs .btn').removeClass('btn-primary').addClass('btn-outline-secondary');
            if (btn) $(btn).removeClass('btn-outline-secondary').addClass('btn-primary');
        }
        var q = ($('#hsmIndListSearch').val() || '').toLowerCase();
        $('#hsmIndListTable tbody tr').each(function () {
            var rowSt = ($(this).data('st') || '').toString();
            if (!rowSt) return;
            var rowQ = ($(this).data('q') || '').toString();
            var matchSt = (currentStatusFilter === 'all') || (rowSt === currentStatusFilter) || (currentStatusFilter === 'issued' && rowSt === 'partial_issued');
            var matchQ = !q || rowQ.indexOf(q) !== -1;
            $(this).toggle(matchSt && matchQ);
        });
    };

    function fetchBatches(q) {
        $.getJSON('<?= base_url('Storestock/issue/search-stock-batches') ?>', { q: q || '' }, function (res) {
            results = (res && res.batches) ? res.batches : [];
            activeIdx = results.length ? 0 : -1;
            renderDropdown();
        });
    }

    function renderDropdown() {
        var $dd = $('#hsmIndDropdown');
        if (!results.length) {
            $dd.html('<div class="p-2 text-center text-muted small">No available in-stock batch found.</div>').show();
            return;
        }
        var html = '';
        results.forEach(function (b, idx) {
            var displayName = (parseInt(b.is_lasa, 10) === 1 && b.tallman_name) ? b.tallman_name : b.item_name;
            var tags = '';
            if (parseInt(b.is_high_alert, 10) === 1) tags += ' <span class="hsm-badge-ha">HIGH ALERT</span>';
            if (parseInt(b.is_cold_chain, 10) === 1) tags += ' <span class="hsm-badge-cold">2-8°C</span>';
            if (parseInt(b.is_implant, 10) === 1) tags += ' <span class="hsm-badge-imp">IMPLANT</span>';

            html += '<div class="hsm-ac-item ' + (idx === activeIdx ? 'active' : '') + '" data-idx="' + idx + '">' +
                '<div class="d-flex justify-content-between align-items-start gap-2">' +
                    '<div>' +
                        '<div class="fw-semibold text-dark">' + escHtml(displayName) + tags + '</div>' +
                        '<div class="text-muted" style="font-size:.74rem;">' +
                            'Batch: <strong>' + escHtml(b.batch_no) + '</strong> • Exp: ' + escHtml(fmtExpiry(b.expiry_date)) +
                            ' • ₹' + parseFloat(b.unit_cost || 0).toFixed(2) +
                        '</div>' +
                    '</div>' +
                    '<span class="badge bg-success-subtle text-success border border-success-subtle text-nowrap">Avl: ' +
                        parseFloat(b.qty_available).toFixed(0) + ' ' + escHtml(b.issue_uom || '') +
                    '</span>' +
                '</div>' +
            '</div>';
        });
        $dd.html(html).show();
    }

    function pickBatch(idx) {
        if (idx < 0 || idx >= results.length) return;
        selectedBatch = results[idx];
        var b = selectedBatch;
        $('#hsmIndSearch').val(b.item_name + ' [' + b.batch_no + ']');
        $('#hsmIndDropdown').hide();
        $('#hsmIndSelectedInfo')
            .html('<i class="bi bi-check-circle-fill text-success me-1"></i> Selected Batch <strong>' + escHtml(b.batch_no) +
                  '</strong> • Exp: ' + escHtml(fmtExpiry(b.expiry_date)) +
                  ' • Max Available: <strong>' + parseFloat(b.qty_available).toFixed(2) + ' ' + escHtml(b.issue_uom || '') + '</strong>')
            .show();
        $('#hsmIndQty').attr('max', b.qty_available).val('').focus();
    }

    function renderCart() {
        var $tb = $('#hsmIndCartBody');
        $('#hsmIndCartCount').text(cart.length);
        if (!cart.length) {
            $tb.html('<tr><td colspan="5" class="text-center text-muted py-3">Search and add items above.</td></tr>');
            return;
        }
        var html = '';
        cart.forEach(function (row, idx) {
            html += '<tr>' +
                '<td class="fw-semibold">' + escHtml(row.item_name) +
                    '<input type="hidden" name="item_id[]" value="' + row.item_id + '">' +
                    '<input type="hidden" name="batch_id[]" value="' + (row.batch_id || 0) + '">' +
                '</td>' +
                '<td class="small">' +
                    (row.batch_no ? ('<strong>' + escHtml(row.batch_no) + '</strong> • ' + escHtml(fmtExpiry(row.expiry_date))) : '<span class="text-muted">Auto FEFO</span>') +
                '</td>' +
                '<td class="text-end small text-success fw-semibold">' + parseFloat(row.qty_available || 0).toFixed(0) + '</td>' +
                '<td>' +
                    '<input type="number" step="0.01" min="0.01" name="requested_qty[]" ' +
                    'class="form-control form-control-sm text-end fw-bold" value="' + row.qty + '" ' +
                    'onchange="window._hsmUpdateCartQty(' + idx + ', this.value)">' +
                '</td>' +
                '<td class="text-end">' +
                    '<button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="window._hsmRemoveCartRow(' + idx + ')" title="Remove">' +
                        '<i class="bi bi-x-circle"></i>' +
                    '</button>' +
                '</td>' +
            '</tr>';
        });
        $tb.html(html);
    }

    function resetModalState() {
        cart = [];
        selectedBatch = null;
        $('#hsmIndId').val(0);
        $('#hsmIndDept').val('');
        $('#hsmIndRemarks').val('');
        $('#hsmIndSearch').val('');
        $('#hsmIndQty').val('');
        $('#hsmIndSelectedInfo').hide();
        $('#hsmIndDropdown').hide();
        renderCart();
    }

    window.hsmOpenNewIndentModal = function () {
        resetModalState();
        $('#hsmIndModalTitle').html('<i class="bi bi-plus-circle me-1"></i> New Department Indent');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmIndentModal')).show();
        setTimeout(function () { $('#hsmIndDept').focus(); }, 200);
    };

    window.hsmOpenEditIndentModal = function (indentId) {
        resetModalState();
        $.getJSON('<?= base_url('Storestock/issue/indent/detail') ?>/' + indentId, function (res) {
            if (!res || !res.ok) {
                hsmNotify('danger', (res && res.error) || 'Failed to load indent.');
                return;
            }
            var ind = res.indent || {};
            $('#hsmIndId').val(ind.id || 0);
            $('#hsmIndDept').val(ind.department_name || '');
            $('#hsmIndRemarks').val(ind.remarks || '');
            $('#hsmIndModalTitle').html('<i class="bi bi-pencil-square me-1"></i> Edit Indent — ' + escHtml(ind.indent_code || ''));
            cart = (res.lines || []).map(function (ln) {
                return {
                    batch_id: parseInt(ln.batch_id || 0, 10),
                    item_id: parseInt(ln.item_id || 0, 10),
                    item_name: ln.item_name || '',
                    batch_no: ln.batch_no || '',
                    expiry_date: ln.expiry_date || '',
                    qty_available: parseFloat(ln.qty_available || 0),
                    qty: parseFloat(ln.requested_qty || 0)
                };
            });
            renderCart();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmIndentModal')).show();
        });
    };

    window._hsmUpdateCartQty = function (idx, val) {
        var q = parseFloat(val || 0);
        if (cart[idx]) {
            var maxAv = parseFloat(cart[idx].qty_available || 0);
            if (maxAv > 0 && q > maxAv) {
                hsmNotify('warning', 'Qty capped to available batch stock (' + maxAv + ').');
                q = maxAv;
            }
            cart[idx].qty = q > 0 ? q : 1;
            renderCart();
        }
    };

    window._hsmRemoveCartRow = function (idx) {
        cart.splice(idx, 1);
        renderCart();
    };

    window.hsmAddIndentCartRow = function () {
        if (!selectedBatch) {
            hsmNotify('warning', 'Please search and select an available item/batch first.');
            $('#hsmIndSearch').focus();
            return;
        }
        var qty = parseFloat($('#hsmIndQty').val() || 0);
        var maxAvail = parseFloat(selectedBatch.qty_available || 0);
        if (qty <= 0) {
            hsmNotify('warning', 'Please enter a valid quantity > 0.');
            $('#hsmIndQty').focus();
            return;
        }
        if (qty > maxAvail) {
            hsmNotify('warning', 'Requested qty (' + qty + ') exceeds available batch stock (' + maxAvail + ').');
            $('#hsmIndQty').focus();
            return;
        }

        var existing = cart.find(function (c) { return c.batch_id === selectedBatch.batch_id && c.item_id === selectedBatch.item_id; });
        if (existing) {
            var combined = existing.qty + qty;
            if (combined > maxAvail) {
                hsmNotify('warning', 'Total qty for this batch exceeds available stock (' + maxAvail + ').');
                return;
            }
            existing.qty = combined;
        } else {
            cart.push({
                batch_id: parseInt(selectedBatch.batch_id, 10),
                item_id: parseInt(selectedBatch.item_id, 10),
                item_name: selectedBatch.item_name,
                batch_no: selectedBatch.batch_no,
                expiry_date: selectedBatch.expiry_date,
                qty_available: maxAvail,
                qty: qty
            });
        }

        renderCart();
        selectedBatch = null;
        $('#hsmIndDropdown').hide();
        $('#hsmIndSearch').val('');
        $('#hsmIndQty').val('');
        $('#hsmIndSelectedInfo').hide();
    };

    $('#hsmIndSearch').off('focus click input keydown blur').on('click', function () {
        fetchBatches($(this).val());
    }).on('input', function () {
        selectedBatch = null;
        $('#hsmIndSelectedInfo').hide();
        var q = $(this).val();
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { fetchBatches(q); }, 180);
    }).on('blur', function () {
        setTimeout(function () { $('#hsmIndDropdown').hide(); }, 160);
    }).on('keydown', function (e) {
        if (!$('#hsmIndDropdown').is(':visible')) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (results.length) {
                activeIdx = (activeIdx + 1) % results.length;
                renderDropdown();
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (results.length) {
                activeIdx = (activeIdx - 1 + results.length) % results.length;
                renderDropdown();
            }
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (activeIdx >= 0) pickBatch(activeIdx);
        } else if (e.key === 'Escape') {
            $('#hsmIndDropdown').hide();
        }
    });

    $('#hsmIndQty').off('keydown').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            hsmAddIndentCartRow();
        }
    });

    $(document).off('mousedown.hsmAc').on('mousedown.hsmAc', '#hsmIndDropdown .hsm-ac-item', function (e) {
        e.preventDefault();
        pickBatch(parseInt($(this).data('idx'), 10));
    });

    $(document).off('click.hsmAcClose').on('click.hsmAcClose', function (e) {
        if (!$(e.target).closest('.hsm-ac-wrap').length) {
            $('#hsmIndDropdown').hide();
        }
    });

    $('#hsmIndentForm').off('submit').on('submit', function (e) {
        e.preventDefault();
        if (!cart.length) {
            hsmNotify('warning', 'Please search and add at least one item to the list.');
            $('#hsmIndSearch').focus();
            return;
        }
        hsmPost('<?= base_url('Storestock/issue/indent/create') ?>', $(this).serialize(), function (res) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmIndentModal')).hide();
            hsmNotify('success', res.message);
            hsmLoad('<?= base_url('Storestock/issue/indents') ?>', 'issue');
        });
    });
})();

window.hsmApproveIndent = function (id, btnEl) {
    var $btn = $(btnEl);
    $btn.prop('disabled', true).text('...');
    hsmPost('<?= base_url('Storestock/issue/indent/approve') ?>/' + id, {}, function (res) {
        hsmNotify('success', res.message);
        var $tr = $('#hsmIndRow_' + id);
        if ($tr.length) {
            var code = $tr.find('td:eq(0)').text().trim();
            var dept = $tr.find('td:eq(1)').text().trim();
            $tr.attr('data-st', 'approved').data('st', 'approved');
            $tr.find('.hsm-ind-status').html('<span class="badge bg-primary">APPROVED</span>');
            $btn.replaceWith(
                '<button type="button" class="btn btn-sm btn-success py-0 px-2 hsm-btn-issue" ' +
                'onclick="hsmOpenIssueModal(' + id + ', ' + JSON.stringify(code) + ', ' + JSON.stringify(dept) + ')">Issue (FEFO)</button>'
            );
            hsmFilterIndents();
        }
    });
};

window.hsmOpenIssueModal = function (id, code, dept) {
    $('#hsmIssIndentId').val(id);
    $('#hsmIssCode').text(code || '');
    $('#hsmIssDept').text(dept || '');
    $('#hsmIssRecBy').val('');
    $('#hsmIssVerBy').val('');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmIssueConfirmModal')).show();
    setTimeout(function () { $('#hsmIssRecBy').focus(); }, 200);
};

$('#hsmIssueConfirmForm').off('submit').on('submit', function (e) {
    e.preventDefault();
    var id = parseInt($('#hsmIssIndentId').val() || 0, 10);
    if (!id) return;
    var $btn = $('#hsmIssSubmitBtn').prop('disabled', true).html('<i class="bi bi-hourglass-split me-1"></i> Issuing...');
    hsmPost('<?= base_url('Storestock/issue/indent/issue') ?>/' + id, {
        received_by_name: $('#hsmIssRecBy').val() || '',
        verified_by_name: $('#hsmIssVerBy').val() || ''
    }, function (res) {
        $btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i> Confirm &amp; Issue Stock');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmIssueConfirmModal')).hide();
        hsmNotify('success', res.message);

        // Update indent row in-place via AJAX (NO page reload)
        var $tr = $('#hsmIndRow_' + id);
        if ($tr.length) {
            var newSt = res.new_status || 'issued';
            $tr.attr('data-st', newSt).data('st', newSt);
            if (newSt === 'issued') {
                $tr.find('.hsm-ind-status').html('<span class="badge bg-success">ISSUED</span>');
                $tr.find('.hsm-btn-edit, .hsm-btn-issue').remove();
            } else {
                $tr.find('.hsm-ind-status').html('<span class="badge bg-info text-dark">PARTIAL ISSUED</span>');
                $tr.find('.hsm-btn-edit').remove();
            }
            hsmFilterIndents();
        }

        // Prepend new voucher row into Recent Department Issue Vouchers table
        if (res.issue_id) {
            $('#hsmNoDeptIssueRow').remove();
            var esc = function (v) { return $('<div>').text(v == null ? '' : String(v)).html(); };
            var newRow = '<tr class="table-success">' +
                '<td class="fw-semibold">' + esc(res.issue_code) + '</td>' +
                '<td>' + esc(res.department_name) + '</td>' +
                '<td class="small text-muted">' + esc(res.received_by_name || '-') + '</td>' +
                '<td class="text-end fw-semibold">₹' + parseFloat(res.total_cost || 0).toFixed(2) + '</td>' +
                '<td class="small text-muted">' + esc(res.created_at || '') + '</td>' +
                '<td class="text-end"><a class="btn btn-sm btn-outline-secondary py-0 px-2" target="_blank" href="<?= base_url('Storestock/issue/print/') ?>' + res.issue_id + '"><i class="bi bi-printer"></i> Print</a></td>' +
            '</tr>';
            $('#hsmRecentDeptIssuesBody').prepend(newRow);
        }
    });
});
</script>
