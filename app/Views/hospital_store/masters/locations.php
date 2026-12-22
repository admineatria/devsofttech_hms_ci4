<div class="hsm-subnav">
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/masters/items') ?>','masters')"><i class="bi bi-box"></i> Item Master</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/masters/categories') ?>','masters')"><i class="bi bi-tags"></i> Categories</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/masters/suppliers') ?>','masters')"><i class="bi bi-building"></i> Suppliers</button>
    <button class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/masters/locations') ?>','masters')"><i class="bi bi-geo-alt"></i> Locations &amp; Sub-Stores</button>
</div>

<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-geo-alt me-1"></i> Store Locations, Departments &amp; Sub-Stores</h6>
        <button class="btn btn-sm btn-primary" onclick="hsmOpenLocModal()"><i class="bi bi-plus-lg"></i> Add Location</button>
    </div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light">
                    <tr><th>Code</th><th>Location / Department</th><th>Type</th><th>Incharge</th><th>Temp Range</th><th>Status</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                <?php foreach (($locations ?? []) as $l): ?>
                    <tr>
                        <td class="fw-semibold small"><?= esc($l['code']) ?></td>
                        <td class="fw-semibold"><?= esc($l['name']) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= esc(strtoupper(str_replace('_', ' ', $l['location_type']))) ?></span></td>
                        <td class="small"><?= esc($l['incharge_name'] ?? '-') ?></td>
                        <td class="small">
                            <?php if (! empty($l['requires_temp_log'])): ?>
                                <span class="badge bg-info text-dark"><?= esc($l['temp_min_c'] ?? '-') ?>°C – <?= esc($l['temp_max_c'] ?? '-') ?>°C</span>
                            <?php else: ?>
                                <span class="text-muted">Not required</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?= ($l['status'] ?? 'active') === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= esc($l['status'] ?? 'active') ?></span></td>
                        <td class="text-end"><button class="btn btn-sm btn-outline-primary py-0 px-2" onclick='hsmOpenLocModal(<?= json_encode($l, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="hsmLocModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="hsmLocForm">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold">Location / Sub-Store</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="loc_id" value="0">
                <div class="row g-2">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Code *</label><input class="form-control form-control-sm" name="code" id="loc_code" required></div>
                    <div class="col-md-8"><label class="form-label small fw-semibold">Name *</label><input class="form-control form-control-sm" name="name" id="loc_name" required></div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Type</label>
                        <select class="form-select form-select-sm" name="location_type" id="loc_type">
                            <option value="central_store">Central Store</option>
                            <option value="cold_storage">Cold Storage (2–8°C)</option>
                            <option value="ot">Operation Theatre (OT)</option>
                            <option value="radiology">X-Ray / Radiology</option>
                            <option value="pathology">Pathology / Lab</option>
                            <option value="icu">ICU / HDU</option>
                            <option value="ward">IPD Ward</option>
                            <option value="opd">OPD / Emergency</option>
                            <option value="general">General Department</option>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Incharge</label><input class="form-control form-control-sm" name="incharge_name" id="loc_inc"></div>
                    <div class="col-12"><div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="requires_temp_log" id="loc_treq" value="1"><label class="form-check-label small fw-semibold" for="loc_treq">Requires Daily Cold-Chain / Store Temperature Log</label></div></div>
                    <div class="col-md-4"><label class="form-label small">Min °C</label><input class="form-control form-control-sm" type="number" step="0.1" name="temp_min_c" id="loc_tmin"></div>
                    <div class="col-md-4"><label class="form-label small">Max °C</label><input class="form-control form-control-sm" type="number" step="0.1" name="temp_max_c" id="loc_tmax"></div>
                    <div class="col-md-4"><label class="form-label small">Status</label><select class="form-select form-select-sm" name="status" id="loc_status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
window.hsmOpenLocModal = function (l) {
    $('#hsmLocForm')[0].reset();
    $('#loc_id').val(l ? l.id : 0);
    if (l) {
        $('#loc_code').val(l.code || ''); $('#loc_name').val(l.name || '');
        $('#loc_type').val(l.location_type || 'general'); $('#loc_inc').val(l.incharge_name || '');
        $('#loc_treq').prop('checked', Number(l.requires_temp_log) === 1);
        $('#loc_tmin').val(l.temp_min_c !== null ? l.temp_min_c : '');
        $('#loc_tmax').val(l.temp_max_c !== null ? l.temp_max_c : '');
        $('#loc_status').val(l.status || 'active');
    }
    bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmLocModal')).show();
};
$('#hsmLocForm').off('submit').on('submit', function (e) {
    e.preventDefault();
    hsmPost('<?= base_url('Storestock/masters/location/save') ?>', $(this).serialize(), function (res) {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmLocModal')).hide();
        hsmNotify('success', res.message);
        hsmLoad('<?= base_url('Storestock/masters/locations') ?>', 'masters');
    });
});
</script>
