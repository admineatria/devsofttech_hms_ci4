<div class="hsm-subnav">
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/masters/items') ?>','masters')"><i class="bi bi-box"></i> Item Master</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/masters/categories') ?>','masters')"><i class="bi bi-tags"></i> Categories</button>
    <button class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/masters/suppliers') ?>','masters')"><i class="bi bi-building"></i> Suppliers</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/masters/locations') ?>','masters')"><i class="bi bi-geo-alt"></i> Locations &amp; Sub-Stores</button>
</div>

<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-building me-1"></i> Approved Suppliers / Vendors</h6>
        <button class="btn btn-sm btn-primary" onclick="hsmOpenSupModal()"><i class="bi bi-plus-lg"></i> Add Supplier</button>
    </div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light">
                    <tr><th>Supplier Name</th><th>Contact</th><th>GSTIN / Drug License</th><th class="text-end">Credit Days</th><th>Status</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                <?php if (empty($suppliers)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No suppliers registered yet.</td></tr>
                <?php else: foreach ($suppliers as $s): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($s['name']) ?><div class="small text-muted"><?= esc($s['address'] ?? '') ?></div></td>
                        <td class="small"><?= esc($s['contact_person'] ?? '-') ?><br><?= esc($s['phone'] ?? '') ?></td>
                        <td class="small">GST: <?= esc($s['gst_no'] ?? '-') ?><br>DL: <?= esc($s['drug_license_no'] ?? '-') ?></td>
                        <td class="text-end"><?= (int) ($s['credit_days'] ?? 0) ?> d</td>
                        <td><span class="badge <?= ($s['status'] ?? 'active') === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= esc($s['status'] ?? 'active') ?></span></td>
                        <td class="text-end"><button class="btn btn-sm btn-outline-primary py-0 px-2" onclick='hsmOpenSupModal(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="hsmSupModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="hsmSupForm">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold">Supplier Details</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="sup_id" value="0">
                <div class="row g-2">
                    <div class="col-md-6"><label class="form-label small fw-semibold">Supplier Name *</label><input class="form-control form-control-sm" name="name" id="sup_name" required></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Contact Person</label><input class="form-control form-control-sm" name="contact_person" id="sup_cp"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Phone</label><input class="form-control form-control-sm" name="phone" id="sup_phone"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Email</label><input class="form-control form-control-sm" name="email" id="sup_email"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Credit Days</label><input class="form-control form-control-sm" type="number" name="credit_days" id="sup_credit" value="30"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">GSTIN</label><input class="form-control form-control-sm" name="gst_no" id="sup_gst"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Drug License No.</label><input class="form-control form-control-sm" name="drug_license_no" id="sup_dl"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">PAN No.</label><input class="form-control form-control-sm" name="pan_no" id="sup_pan"></div>
                    <div class="col-md-9"><label class="form-label small fw-semibold">Address</label><input class="form-control form-control-sm" name="address" id="sup_addr"></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Status</label><select class="form-select form-select-sm" name="status" id="sup_status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary">Save Supplier</button>
            </div>
        </form>
    </div>
</div>

<script>
window.hsmOpenSupModal = function (s) {
    $('#hsmSupForm')[0].reset();
    $('#sup_id').val(s ? s.id : 0);
    if (s) {
        $('#sup_name').val(s.name || ''); $('#sup_cp').val(s.contact_person || '');
        $('#sup_phone').val(s.phone || ''); $('#sup_email').val(s.email || '');
        $('#sup_credit').val(s.credit_days || 0); $('#sup_gst').val(s.gst_no || '');
        $('#sup_dl').val(s.drug_license_no || ''); $('#sup_pan').val(s.pan_no || '');
        $('#sup_addr').val(s.address || ''); $('#sup_status').val(s.status || 'active');
    }
    bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmSupModal')).show();
};
$('#hsmSupForm').off('submit').on('submit', function (e) {
    e.preventDefault();
    hsmPost('<?= base_url('Storestock/masters/supplier/save') ?>', $(this).serialize(), function (res) {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmSupModal')).hide();
        hsmNotify('success', res.message);
        hsmLoad('<?= base_url('Storestock/masters/suppliers') ?>', 'masters');
    });
});
</script>
