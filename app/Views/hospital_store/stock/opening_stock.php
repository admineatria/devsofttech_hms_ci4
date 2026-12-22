<div class="hsm-subnav">
    <button type="button" class="btn btn-sm btn-outline-primary" onclick="hsmLoad('<?= base_url('Storestock/stock') ?>', 'stock')">
        <i class="bi bi-layers me-1"></i> Live Batch Stock
    </button>
    <button type="button" class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/opening-stock') ?>', 'opening')">
        <i class="bi bi-box-arrow-in-down me-1"></i> Opening Stock Register
    </button>
</div>

<!-- KPI Summary -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3">
        <div class="hsm-kpi">
            <div class="hsm-kpi-label">Opening Batches</div>
            <div class="hsm-kpi-value"><?= number_format((int) ($summary['total_batches'] ?? 0)) ?></div>
            <div class="small text-muted"><?= number_format((int) ($summary['total_items'] ?? 0)) ?> unique items</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hsm-kpi">
            <div class="hsm-kpi-label">Active Available Units</div>
            <div class="hsm-kpi-value text-success"><?= number_format((float) ($summary['active_avail_units'] ?? 0), 2) ?></div>
            <div class="small text-muted">Total Opening: <?= number_format((float) ($summary['total_opening_units'] ?? 0), 2) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hsm-kpi">
            <div class="hsm-kpi-label">Active Opening Value</div>
            <div class="hsm-kpi-value text-primary">₹<?= number_format((float) ($summary['active_stock_value'] ?? 0), 2) ?></div>
            <div class="small text-muted">At purchase unit cost</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hsm-kpi">
            <div class="hsm-kpi-label">Expired / Blocked</div>
            <div class="hsm-kpi-value <?= ((int) ($summary['expired_batches'] ?? 0)) > 0 ? 'text-danger' : 'text-muted' ?>">
                <?= number_format((int) ($summary['expired_batches'] ?? 0)) ?>
            </div>
            <div class="small text-muted">Auto-blocked from issue (Expired)</div>
        </div>
    </div>
</div>

<?php if (! empty($legacySummary) && (($legacySummary['items'] ?? 0) > 0 || ($legacySummary['live_batches'] ?? 0) > 0)): ?>
<div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3">
    <div class="small">
        <i class="bi bi-database-down me-1"></i>
        <strong>Legacy Store Data Detected in This Database:</strong>
        <?= number_format((int) ($legacySummary['suppliers'] ?? 0)) ?> Suppliers,
        <?= number_format((int) ($legacySummary['items'] ?? 0)) ?> Master Items,
        <?= number_format((int) ($legacySummary['live_batches'] ?? 0)) ?> Live Batches
        (<?= number_format((int) ($legacySummary['valid_batches'] ?? 0)) ?> valid, <?= number_format((int) ($legacySummary['expired_batches'] ?? 0)) ?> expired).
        Re-running safely skips already imported records.
    </div>
    <div class="d-flex align-items-center gap-2">
        <div class="form-check form-check-inline mb-0 small">
            <input class="form-check-input" type="checkbox" id="hsmLegacyIncludeExp" checked>
            <label class="form-check-label" for="hsmLegacyIncludeExp">Include Expired (Blocked)</label>
        </div>
        <button type="button" class="btn btn-sm btn-primary" id="btnLegacyImport" onclick="hsmRunLegacyImport()">
            <i class="bi bi-cloud-download me-1"></i> Import Legacy Opening Stock
        </button>
    </div>
</div>
<?php endif; ?>

<!-- Add Manual Opening Stock -->
<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-plus-circle me-1"></i> Add Manual Opening Stock</h6>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="$('#hsmAddOpeningBody').slideToggle(150)">
            <i class="bi bi-chevron-down"></i> Toggle Form
        </button>
    </div>
    <div class="hsm-card-body" id="hsmAddOpeningBody" style="display:none;">
        <form id="hsmAddOpeningForm" onsubmit="return hsmSaveOpeningStock(event)">
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Item *</label>
                    <select name="item_id" id="opAddItemId" class="form-select form-select-sm" required onchange="hsmFillOpeningItemMeta(this)">
                        <option value="">-- Select Store Item --</option>
                        <?php foreach (($items ?? []) as $it): ?>
                            <option value="<?= (int) $it['id'] ?>"
                                    data-cost="<?= esc((string) ($it['unit_cost'] ?? 0)) ?>"
                                    data-mrp="<?= esc((string) ($it['mrp'] ?? 0)) ?>"
                                    data-gst="<?= esc((string) ($it['gst_percent'] ?? 0)) ?>">
                                <?= esc($it['name']) ?> (<?= esc($it['item_code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Store Location *</label>
                    <select name="location_id" class="form-select form-select-sm" required>
                        <?php foreach (($locations ?? []) as $l): ?>
                            <option value="<?= (int) $l['id'] ?>"><?= esc($l['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Batch No</label>
                    <input type="text" name="batch_no" class="form-control form-control-sm" value="OPENING-<?= date('Ymd') ?>" placeholder="OPENING-...">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Expiry Date</label>
                    <input type="date" name="expiry_date" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Opening Qty *</label>
                    <input type="number" step="0.01" min="0.01" name="opening_qty" class="form-control form-control-sm fw-bold" required placeholder="e.g. 50">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Unit Cost (₹)</label>
                    <input type="number" step="0.01" min="0" name="unit_cost" id="opAddCost" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">MRP (₹)</label>
                    <input type="number" step="0.01" min="0" name="mrp" id="opAddMrp" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">GST %</label>
                    <input type="number" step="0.01" min="0" name="gst_percent" id="opAddGst" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Remarks</label>
                    <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Physical count opening balance...">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-sm btn-success w-100">
                        <i class="bi bi-check2-circle me-1"></i> Save Opening
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Opening Stock Register Table -->
<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-table me-1"></i> Opening Stock Register (Editable with Audit Trail)</h6>
        <div class="d-flex flex-wrap gap-2">
            <select id="opLocFilter" class="form-select form-select-sm" style="width:190px;" onchange="hsmReloadOpening()">
                <option value="0">All Locations</option>
                <?php foreach (($locations ?? []) as $l): ?>
                    <option value="<?= (int) $l['id'] ?>" <?= (int) ($locationId ?? 0) === (int) $l['id'] ? 'selected' : '' ?>><?= esc($l['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="opStatusFilter" class="form-select form-select-sm" style="width:150px;" onchange="hsmReloadOpening()">
                <option value="all" <?= ($statusFilter ?? 'all') === 'all' ? 'selected' : '' ?>>All Status</option>
                <option value="active" <?= ($statusFilter ?? '') === 'active' ? 'selected' : '' ?>>Active Only</option>
                <option value="expired" <?= ($statusFilter ?? '') === 'expired' ? 'selected' : '' ?>>Expired Only</option>
                <option value="exhausted" <?= ($statusFilter ?? '') === 'exhausted' ? 'selected' : '' ?>>Exhausted</option>
            </select>
            <input type="text" id="opSearch" class="form-control form-control-sm" style="width:210px;" value="<?= esc($search ?? '') ?>" placeholder="Search item / code / batch..." onkeydown="if(event.key==='Enter'){hsmReloadOpening();}">
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="hsmReloadOpening()"><i class="bi bi-search"></i></button>
        </div>
    </div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" id="hsmOpeningTable">
                <thead class="table-light">
                    <tr>
                        <th>Item &amp; Category</th>
                        <th>Location</th>
                        <th>Batch &amp; Expiry</th>
                        <th class="text-end">Opening Qty</th>
                        <th class="text-end">Issued / Used</th>
                        <th class="text-end">Current Avail</th>
                        <th class="text-end">Rate / MRP</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($openingBatches)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">No Opening Stock entries found. Add manually above or import legacy stock.</td></tr>
                <?php else:
                    $today = date('Y-m-d');
                    foreach ($openingBatches as $b):
                        $opQty   = (float) ($b['qty_received'] ?? 0);
                        $avQty   = (float) ($b['qty_available'] ?? 0);
                        $usedQty = max(0.0, round($opQty - $avQty, 2));
                        $exp     = $b['expiry_date'] ?? null;
                        $isExp   = $exp && $exp < $today;
                ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= esc($b['item_name']) ?></div>
                            <div class="small text-muted"><?= esc($b['item_code']) ?> • <?= esc($b['category_name'] ?? 'General') ?></div>
                        </td>
                        <td class="small"><?= esc($b['location_name'] ?? 'Central Store') ?></td>
                        <td>
                            <div class="fw-semibold small"><?= esc($b['batch_no']) ?></div>
                            <?php if ($exp): ?>
                                <span class="badge <?= $isExp ? 'bg-dark' : 'bg-light text-dark border' ?>" style="font-size:.7rem;">
                                    <?= date('d-m-Y', strtotime($exp)) ?><?= $isExp ? ' EXPIRED' : '' ?>
                                </span>
                            <?php else: ?>
                                <span class="text-muted small">No Expiry</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end fw-bold text-primary"><?= number_format($opQty, 2) ?> <small class="text-muted"><?= esc($b['issue_uom'] ?? '') ?></small></td>
                        <td class="text-end small text-muted"><?= number_format($usedQty, 2) ?></td>
                        <td class="text-end fw-bold <?= $avQty > 0 ? 'text-success' : 'text-muted' ?>"><?= number_format($avQty, 2) ?></td>
                        <td class="text-end small">
                            ₹<?= number_format((float) ($b['unit_cost'] ?? 0), 2) ?>
                            <div class="text-muted">MRP ₹<?= number_format((float) ($b['mrp'] ?? 0), 2) ?></div>
                        </td>
                        <td>
                            <span class="badge <?= $b['status'] === 'active' ? 'bg-success' : ($b['status'] === 'expired' ? 'bg-danger' : 'bg-secondary') ?>">
                                <?= esc(strtoupper($b['status'])) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2"
                                    onclick='hsmOpenEditOpening(<?= json_encode([
                                        "id"          => (int) $b["id"],
                                        "item_name"   => (string) $b["item_name"],
                                        "batch_no"    => (string) $b["batch_no"],
                                        "expiry_date" => (string) ($b["expiry_date"] ?? ""),
                                        "opening_qty" => $opQty,
                                        "used_qty"    => $usedQty,
                                        "avail_qty"   => $avQty,
                                        "unit_cost"   => (float) ($b["unit_cost"] ?? 0),
                                        "mrp"         => (float) ($b["mrp"] ?? 0),
                                        "status"      => (string) ($b["status"] ?? "active"),
                                    ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                <i class="bi bi-pencil-square"></i> Edit
                            </button>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Opening Stock Modal -->
<div class="modal fade" id="hsmEditOpeningModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="hsmEditOpeningForm" onsubmit="return hsmSubmitEditOpening(event)">
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square me-1"></i> Edit Opening Stock</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="batch_id" id="edOpBatchId">
                    <div class="alert alert-light border py-2 px-3 mb-3 small">
                        <div class="fw-bold text-dark" id="edOpItemName"></div>
                        <div class="text-muted mt-1">
                            Already Issued/Used: <strong id="edOpUsedQty" class="text-danger">0</strong> |
                            Projected New Available Qty: <strong id="edOpProjectedAvail" class="text-success">0</strong>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Opening Qty *</label>
                            <input type="number" step="0.01" min="0" name="opening_qty" id="edOpQty" class="form-control form-control-sm fw-bold" required oninput="hsmUpdateOpeningPreview()">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Status</label>
                            <select name="status" id="edOpStatus" class="form-select form-select-sm">
                                <option value="active">Active</option>
                                <option value="expired">Expired (Blocked)</option>
                                <option value="quarantined">Quarantined</option>
                                <option value="exhausted">Exhausted</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Batch No</label>
                            <input type="text" name="batch_no" id="edOpBatchNo" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Expiry Date</label>
                            <input type="date" name="expiry_date" id="edOpExpiry" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Purchase Unit Cost (₹)</label>
                            <input type="number" step="0.01" min="0" name="unit_cost" id="edOpCost" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">MRP (₹)</label>
                            <input type="number" step="0.01" min="0" name="mrp" id="edOpMrp" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Reason for Correction (Audit Trail) *</label>
                            <input type="text" name="reason" id="edOpReason" class="form-control form-control-sm" required placeholder="e.g. Physical shelf count mismatch vs legacy DB">
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check2-circle me-1"></i> Save Correction</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window._hsmEditUsedQty = 0;

window.hsmReloadOpening = function () {
    var loc = $('#opLocFilter').val() || 0;
    var st = $('#opStatusFilter').val() || 'all';
    var q = $('#opSearch').val() || '';
    hsmLoad('<?= base_url('Storestock/opening-stock') ?>?location_id=' + loc + '&status=' + encodeURIComponent(st) + '&q=' + encodeURIComponent(q), 'opening');
};

window.hsmFillOpeningItemMeta = function (sel) {
    var opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    $('#opAddCost').val(opt.getAttribute('data-cost') || 0);
    $('#opAddMrp').val(opt.getAttribute('data-mrp') || 0);
    $('#opAddGst').val(opt.getAttribute('data-gst') || 0);
};

window.hsmSaveOpeningStock = function (e) {
    e.preventDefault();
    var csrf = hsmGetCsrf();
    var data = $('#hsmAddOpeningForm').serializeArray();
    data.push({ name: csrf.name, value: csrf.hash });
    $.post('<?= base_url('Storestock/opening-stock/add') ?>', data, function (res) {
        hsmUpdateCsrf(res);
        if (res && res.ok) {
            hsmNotify('success', res.message);
            hsmReloadOpening();
        } else {
            hsmNotify('danger', (res && res.error) || 'Failed to save opening stock.');
        }
    }, 'json').fail(function (xhr) {
        var r = xhr.responseJSON || {};
        hsmUpdateCsrf(r);
        hsmNotify('danger', r.error || 'Request failed.');
    });
    return false;
};

window.hsmOpenEditOpening = function (row) {
    window._hsmEditUsedQty = parseFloat(row.used_qty || 0);
    $('#edOpBatchId').val(row.id);
    $('#edOpItemName').text(row.item_name);
    $('#edOpUsedQty').text(window._hsmEditUsedQty.toFixed(2));
    $('#edOpQty').val(row.opening_qty);
    $('#edOpBatchNo').val(row.batch_no);
    $('#edOpExpiry').val(row.expiry_date || '');
    $('#edOpCost').val(row.unit_cost);
    $('#edOpMrp').val(row.mrp);
    $('#edOpStatus').val(row.status || 'active');
    $('#edOpReason').val('');
    hsmUpdateOpeningPreview();
    var modalEl = document.getElementById('hsmEditOpeningModal');
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
};

window.hsmUpdateOpeningPreview = function () {
    var val = parseFloat($('#edOpQty').val() || 0);
    var avail = val - window._hsmEditUsedQty;
    var el = $('#edOpProjectedAvail');
    el.text(avail.toFixed(2));
    el.toggleClass('text-danger', avail < 0).toggleClass('text-success', avail >= 0);
};

window.hsmSubmitEditOpening = function (e) {
    e.preventDefault();
    var csrf = hsmGetCsrf();
    var data = $('#hsmEditOpeningForm').serializeArray();
    data.push({ name: csrf.name, value: csrf.hash });
    $.post('<?= base_url('Storestock/opening-stock/edit') ?>', data, function (res) {
        hsmUpdateCsrf(res);
        if (res && res.ok) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmEditOpeningModal')).hide();
            hsmNotify('success', res.message);
            hsmReloadOpening();
        } else {
            hsmNotify('danger', (res && res.error) || 'Failed to update opening stock.');
        }
    }, 'json').fail(function (xhr) {
        var r = xhr.responseJSON || {};
        hsmUpdateCsrf(r);
        hsmNotify('danger', r.error || 'Request failed.');
    });
    return false;
};

window.hsmRunLegacyImport = function () {
    if (!confirm('Import legacy Store Masters & current running stock as Opening Stock? Already imported records will be skipped safely.')) return;
    var btn = $('#btnLegacyImport').prop('disabled', true).html('<i class="bi bi-hourglass-split me-1"></i> Importing...');
    var csrf = hsmGetCsrf();
    var payload = {
        include_expired: $('#hsmLegacyIncludeExp').is(':checked') ? 1 : 0
    };
    payload[csrf.name] = csrf.hash;
    $.post('<?= base_url('Storestock/opening-stock/import-legacy') ?>', payload, function (res) {
        hsmUpdateCsrf(res);
        btn.prop('disabled', false).html('<i class="bi bi-cloud-download me-1"></i> Import Legacy Opening Stock');
        if (res && res.ok) {
            hsmNotify('success', res.message);
            hsmReloadOpening();
        } else {
            hsmNotify('danger', (res && res.error) || 'Import failed.');
        }
    }, 'json').fail(function (xhr) {
        var r = xhr.responseJSON || {};
        hsmUpdateCsrf(r);
        btn.prop('disabled', false).html('<i class="bi bi-cloud-download me-1"></i> Import Legacy Opening Stock');
        hsmNotify('danger', r.error || 'Import request failed.');
    });
};
</script>
