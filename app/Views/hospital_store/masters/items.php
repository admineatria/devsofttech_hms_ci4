<?php
$activeSub = 'items';
?>
<div class="hsm-subnav">
    <button class="btn btn-sm <?= $activeSub === 'items' ? 'btn-primary' : 'btn-outline-secondary' ?>" onclick="hsmLoad('<?= base_url('Storestock/masters/items') ?>','masters')"><i class="bi bi-box"></i> Item Master</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/masters/categories') ?>','masters')"><i class="bi bi-tags"></i> Categories</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/masters/suppliers') ?>','masters')"><i class="bi bi-building"></i> Suppliers</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/masters/locations') ?>','masters')"><i class="bi bi-geo-alt"></i> Locations &amp; Sub-Stores</button>
</div>

<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-box me-1"></i> Item Master (High-Alert, LASA &amp; Cold-Chain Flags)</h6>
        <div class="d-flex flex-wrap gap-2">
            <input type="text" id="itemSearchBox" class="form-control form-control-sm" style="width:220px;" placeholder="Search name, code, HSN...">
            <select id="itemNabhFilter" class="form-select form-select-sm" style="width:160px;">
                <option value="">All Safety Flags</option>
                <option value="high_alert">High-Alert Only</option>
                <option value="lasa">LASA Only</option>
                <option value="cold_chain">Cold-Chain Only</option>
                <option value="implant">Implants / Lenses</option>
            </select>
            <button class="btn btn-sm btn-primary" onclick="hsmOpenItemModal()"><i class="bi bi-plus-lg"></i> Add Item</button>
        </div>
    </div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" id="hsmItemsTable">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Item Name &amp; Safety Flags</th>
                        <th>Category / Type</th>
                        <th>UOM (Pur → Iss)</th>
                        <th class="text-end">Stock</th>
                        <th class="text-end">Reorder</th>
                        <th class="text-end">Cost / MRP</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">No items added yet. Click <strong>Add Item</strong> to start.</td></tr>
                <?php else: foreach ($items as $it):
                    $tags = [];
                    if (! empty($it['is_high_alert'])) $tags[] = 'high_alert';
                    if (! empty($it['is_lasa'])) $tags[] = 'lasa';
                    if (! empty($it['is_cold_chain'])) $tags[] = 'cold_chain';
                    if (! empty($it['is_implant'])) $tags[] = 'implant';
                ?>
                    <tr data-search="<?= esc(strtolower(($it['item_code'] ?? '') . ' ' . ($it['name'] ?? '') . ' ' . ($it['generic_name'] ?? '') . ' ' . ($it['hsn_code'] ?? '')), 'attr') ?>"
                        data-tags="<?= esc(implode(',', $tags), 'attr') ?>">
                        <td class="fw-semibold small"><?= esc($it['item_code']) ?></td>
                        <td>
                            <div class="fw-semibold">
                                <?= ! empty($it['is_lasa']) && ! empty($it['tallman_name']) ? esc($it['tallman_name']) : esc($it['name']) ?>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                <?php if (! empty($it['is_high_alert'])): ?><span class="hsm-badge-ha">HIGH ALERT</span><?php endif; ?>
                                <?php if (! empty($it['is_lasa'])): ?><span class="hsm-badge-lasa">LASA</span><?php endif; ?>
                                <?php if (! empty($it['is_cold_chain'])): ?><span class="hsm-badge-cold">2-8°C COLD</span><?php endif; ?>
                                <?php if (! empty($it['is_implant'])): ?><span class="hsm-badge-imp">IMPLANT</span><?php endif; ?>
                                <?php if (! empty($it['default_billable'])): ?><span class="badge bg-info text-dark" style="font-size:.68rem;">BILLABLE</span><?php endif; ?>
                            </div>
                        </td>
                        <td class="small"><?= esc($it['category_name'] ?? '-') ?><div class="text-muted"><?= esc($it['item_type'] ?? '') ?></div></td>
                        <td class="small"><?= esc($it['purchase_uom'] ?? 'Unit') ?> → <?= esc($it['issue_uom'] ?? 'Unit') ?> (×<?= (float) ($it['issue_per_purchase'] ?? 1) ?>)</td>
                        <td class="text-end fw-bold <?= ((float) $it['current_stock'] <= (float) $it['reorder_level']) ? 'text-danger' : 'text-success' ?>">
                            <?= number_format((float) $it['current_stock'], 2) ?>
                        </td>
                        <td class="text-end small"><?= number_format((float) $it['reorder_level'], 2) ?></td>
                        <td class="text-end small">₹<?= number_format((float) $it['unit_cost'], 2) ?> / ₹<?= number_format((float) ($it['mrp'] ?? 0), 2) ?></td>
                        <td><span class="badge <?= ($it['status'] ?? 'active') === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= esc($it['status'] ?? 'active') ?></span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick='hsmOpenItemModal(<?= json_encode($it, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="hsmDeleteItem(<?= (int) $it['id'] ?>)"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Item Add/Edit Modal -->
<div class="modal fade" id="hsmItemModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="hsmItemForm">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold" id="hsmItemModalTitle">Add Hospital Store Item</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="itm_id" value="0">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Item Code</label>
                        <input class="form-control form-control-sm" name="item_code" id="itm_code" placeholder="Auto if blank">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold mb-1">Item Name *</label>
                        <input class="form-control form-control-sm" name="name" id="itm_name" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Category *</label>
                        <select class="form-select form-select-sm" name="category_id" id="itm_category_id" required>
                            <option value="">-- Select --</option>
                            <?php foreach (($categories ?? []) as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Generic / Composition</label>
                        <input class="form-control form-control-sm" name="generic_name" id="itm_generic">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Item Type</label>
                        <select class="form-select form-select-sm" name="item_type" id="itm_type">
                            <option value="consumable">Medical Consumable</option>
                            <option value="surgical_ot">Surgical / OT Item</option>
                            <option value="implant">Implant / Lens</option>
                            <option value="radiology_film">X-Ray Film / Radiology</option>
                            <option value="lab_reagent">Pathology Reagent / Kit</option>
                            <option value="liquid_iv">IV Fluid / Liquid</option>
                            <option value="medicine">Ward/OT Medicine</option>
                            <option value="general">General / Stationery</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">HSN Code</label>
                        <input class="form-control form-control-sm" name="hsn_code" id="itm_hsn">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">GST %</label>
                        <input class="form-control form-control-sm" type="number" step="0.01" name="gst_percent" id="itm_gst" value="0">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Purchase UOM</label>
                        <input class="form-control form-control-sm" name="purchase_uom" id="itm_puom" value="Box">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Issue UOM</label>
                        <input class="form-control form-control-sm" name="issue_uom" id="itm_iuom" value="Unit">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Issue Units / Purchase</label>
                        <input class="form-control form-control-sm" type="number" step="0.01" name="issue_per_purchase" id="itm_conv" value="1">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Rack / Bin Location</label>
                        <input class="form-control form-control-sm" name="store_location" id="itm_loc" placeholder="e.g. Rack A-2">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Min Level</label>
                        <input class="form-control form-control-sm" type="number" step="0.01" name="min_stock_level" id="itm_min" value="5">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Reorder Level</label>
                        <input class="form-control form-control-sm" type="number" step="0.01" name="reorder_level" id="itm_reorder" value="10">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Max Level</label>
                        <input class="form-control form-control-sm" type="number" step="0.01" name="max_stock_level" id="itm_max" value="100">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Unit Cost (₹)</label>
                        <input class="form-control form-control-sm" type="number" step="0.01" name="unit_cost" id="itm_cost" value="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">MRP (₹)</label>
                        <input class="form-control form-control-sm" type="number" step="0.01" name="mrp" id="itm_mrp" value="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Status</label>
                        <select class="form-select form-select-sm" name="status" id="itm_status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <hr class="my-3">
                <h6 class="small fw-bold text-primary mb-2"><i class="bi bi-shield-check"></i> Clinical Safety &amp; Billing Controls</h6>
                <div class="row g-2">
                    <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_high_alert" id="itm_ha" value="1"><label class="form-check-label small fw-semibold text-danger" for="itm_ha">High-Alert (Double Check)</label></div></div>
                    <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_lasa" id="itm_lasa" value="1"><label class="form-check-label small fw-semibold text-warning" for="itm_lasa">LASA Item</label></div></div>
                    <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_cold_chain" id="itm_cold" value="1"><label class="form-check-label small fw-semibold text-info" for="itm_cold">Cold-Chain (2–8°C)</label></div></div>
                    <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_implant" id="itm_imp" value="1"><label class="form-check-label small fw-semibold" for="itm_imp">Implant / Lens</label></div></div>
                    <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_narcotic" id="itm_narc" value="1"><label class="form-check-label small" for="itm_narc">Narcotic / Schedule</label></div></div>
                    <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="batch_mandatory" id="itm_batch_m" value="1" checked><label class="form-check-label small" for="itm_batch_m">Batch Mandatory</label></div></div>
                    <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="default_billable" id="itm_bill" value="1"><label class="form-check-label small text-primary" for="itm_bill">Default Billable (IPD)</label></div></div>
                    <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_daily_use" id="itm_daily" value="1"><label class="form-check-label small" for="itm_daily">Daily Use Item</label></div></div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Tall-Man Lettering Name (for LASA)</label>
                        <input class="form-control form-control-sm" name="tallman_name" id="itm_tallman" placeholder="e.g. dopaMINE vs dobuTAMINE">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Barcode / QR</label>
                        <input class="form-control form-control-sm" name="barcode" id="itm_barcode">
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary">Save Item</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    function filterItems() {
        var q = ($('#itemSearchBox').val() || '').toLowerCase().trim();
        var tag = $('#itemNabhFilter').val() || '';
        $('#hsmItemsTable tbody tr[data-search]').each(function () {
            var $r = $(this);
            var okQ = !q || ($r.attr('data-search') || '').indexOf(q) !== -1;
            var okT = !tag || ($r.attr('data-tags') || '').indexOf(tag) !== -1;
            $r.toggle(okQ && okT);
        });
    }
    $('#itemSearchBox').on('input', filterItems);
    $('#itemNabhFilter').on('change', filterItems);

    window.hsmOpenItemModal = function (it) {
        $('#hsmItemForm')[0].reset();
        $('#itm_id').val(0);
        $('#itm_batch_m').prop('checked', true);
        $('#hsmItemModalTitle').text(it ? 'Edit Item' : 'Add Hospital Store Item');
        if (it) {
            $('#itm_id').val(it.id || 0);
            $('#itm_code').val(it.item_code || '');
            $('#itm_name').val(it.name || '');
            $('#itm_category_id').val(it.category_id || '');
            $('#itm_generic').val(it.generic_name || '');
            $('#itm_type').val(it.item_type || 'consumable');
            $('#itm_hsn').val(it.hsn_code || '');
            $('#itm_gst').val(it.gst_percent || 0);
            $('#itm_puom').val(it.purchase_uom || 'Unit');
            $('#itm_iuom').val(it.issue_uom || 'Unit');
            $('#itm_conv').val(it.issue_per_purchase || 1);
            $('#itm_loc').val(it.store_location || '');
            $('#itm_min').val(it.min_stock_level || 0);
            $('#itm_reorder').val(it.reorder_level || 0);
            $('#itm_max').val(it.max_stock_level || 0);
            $('#itm_cost').val(it.unit_cost || 0);
            $('#itm_mrp').val(it.mrp || 0);
            $('#itm_status').val(it.status || 'active');
            $('#itm_ha').prop('checked', Number(it.is_high_alert) === 1);
            $('#itm_lasa').prop('checked', Number(it.is_lasa) === 1);
            $('#itm_cold').prop('checked', Number(it.is_cold_chain) === 1);
            $('#itm_imp').prop('checked', Number(it.is_implant) === 1);
            $('#itm_narc').prop('checked', Number(it.is_narcotic) === 1);
            $('#itm_batch_m').prop('checked', Number(it.batch_mandatory) === 1);
            $('#itm_bill').prop('checked', Number(it.default_billable) === 1);
            $('#itm_daily').prop('checked', Number(it.is_daily_use) === 1);
            $('#itm_tallman').val(it.tallman_name || '');
            $('#itm_barcode').val(it.barcode || '');
        }
        bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmItemModal')).show();
    };

    $('#hsmItemForm').off('submit').on('submit', function (e) {
        e.preventDefault();
        hsmPost('<?= base_url('Storestock/masters/item/save') ?>', $(this).serialize(), function (res) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmItemModal')).hide();
            hsmNotify('success', res.message);
            hsmLoad('<?= base_url('Storestock/masters/items') ?>', 'masters');
        });
    });

    window.hsmDeleteItem = function (id) {
        if (!confirm('Delete or deactivate this item?')) return;
        hsmPost('<?= base_url('Storestock/masters/item/delete') ?>', { id: id }, function (res) {
            hsmNotify('success', res.message);
            hsmLoad('<?= base_url('Storestock/masters/items') ?>', 'masters');
        });
    };
})();
</script>
