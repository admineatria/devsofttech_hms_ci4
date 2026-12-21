<div class="hsm-subnav">
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/masters/items') ?>','masters')"><i class="bi bi-box"></i> Item Master</button>
    <button class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/masters/categories') ?>','masters')"><i class="bi bi-tags"></i> Categories</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/masters/suppliers') ?>','masters')"><i class="bi bi-building"></i> Suppliers</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/masters/locations') ?>','masters')"><i class="bi bi-geo-alt"></i> Locations &amp; Sub-Stores</button>
</div>

<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-tags me-1"></i> Store Categories</h6>
        <button class="btn btn-sm btn-primary" onclick="hsmOpenCatModal()"><i class="bi bi-plus-lg"></i> Add Category</button>
    </div>
    <div class="hsm-card-body p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
                <tr><th>Category Name</th><th>Description</th><th class="text-end">Items</th><th>Status</th><th class="text-end">Action</th></tr>
            </thead>
            <tbody>
            <?php foreach (($categories ?? []) as $c): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($c['name']) ?></td>
                    <td class="small text-muted"><?= esc($c['description'] ?? '-') ?></td>
                    <td class="text-end"><?= (int) ($c['item_count'] ?? 0) ?></td>
                    <td><span class="badge <?= ($c['status'] ?? 'active') === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= esc($c['status'] ?? 'active') ?></span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick='hsmOpenCatModal(<?= json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="hsmCatModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="hsmCatForm">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold">Category</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="cat_id" value="0">
                <div class="mb-2"><label class="form-label small fw-semibold">Name *</label><input class="form-control form-control-sm" name="name" id="cat_name" required></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Description</label><textarea class="form-control form-control-sm" name="description" id="cat_desc" rows="2"></textarea></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Status</label><select class="form-select form-select-sm" name="status" id="cat_status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
window.hsmOpenCatModal = function (c) {
    $('#hsmCatForm')[0].reset();
    $('#cat_id').val(c ? c.id : 0);
    if (c) { $('#cat_name').val(c.name || ''); $('#cat_desc').val(c.description || ''); $('#cat_status').val(c.status || 'active'); }
    bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmCatModal')).show();
};
$('#hsmCatForm').off('submit').on('submit', function (e) {
    e.preventDefault();
    hsmPost('<?= base_url('Storestock/masters/category/save') ?>', $(this).serialize(), function (res) {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmCatModal')).hide();
        hsmNotify('success', res.message);
        hsmLoad('<?= base_url('Storestock/masters/categories') ?>', 'masters');
    });
});
</script>
