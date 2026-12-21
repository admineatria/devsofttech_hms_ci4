<div class="hsm-subnav">
    <button class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/grn') ?>','grn')"><i class="bi bi-clipboard-check"></i> GRN Register</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/purchase-returns') ?>','grn')"><i class="bi bi-arrow-return-left"></i> Purchase Returns (Debit Note)</button>
</div>

<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-clipboard-check me-1"></i> Goods Receipt Notes (GRN)</h6>
        <button class="btn btn-sm btn-success" onclick="hsmLoad('<?= base_url('Storestock/grn/new') ?>','grn')"><i class="bi bi-plus-lg"></i> New GRN</button>
    </div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>GRN No.</th>
                        <th>PO Ref</th>
                        <th>Supplier</th>
                        <th>Invoice / Challan</th>
                        <th>GRN Date</th>
                        <th>Store Location</th>
                        <th class="text-end">Net Amount</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($grns)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">No GRNs recorded yet. Click <strong>New GRN</strong> to receive goods.</td></tr>
                <?php else: foreach ($grns as $g):
                    $st = (string) ($g['status'] ?? 'draft');
                ?>
                    <tr>
                        <td class="fw-bold"><?= esc($g['grn_no']) ?></td>
                        <td class="small"><?= esc($g['po_code'] ?? 'Direct') ?></td>
                        <td><?= esc($g['supplier_name'] ?? '-') ?></td>
                        <td class="small"><?= esc($g['supplier_invoice_no'] ?: '-') ?> / <?= esc($g['challan_no'] ?: '-') ?></td>
                        <td class="small"><?= ! empty($g['grn_date']) ? date('d-m-Y', strtotime($g['grn_date'])) : '-' ?></td>
                        <td class="small"><?= esc($g['location_name'] ?? 'Central Store') ?></td>
                        <td class="text-end fw-semibold">₹<?= number_format((float) ($g['net_amount'] ?? 0), 2) ?></td>
                        <td><span class="badge <?= $st === 'posted' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= esc(strtoupper($st)) ?></span></td>
                        <td class="text-end">
                            <?php if ($st !== 'posted'): ?>
                                <button class="btn btn-sm btn-success py-0 px-2" onclick="hsmPostGrn(<?= (int) $g['id'] ?>)">Post to Stock</button>
                            <?php endif; ?>
                            <a class="btn btn-sm btn-outline-secondary py-0 px-2" target="_blank" href="<?= base_url('Storestock/grn/print/' . (int) $g['id']) ?>"><i class="bi bi-printer"></i></a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
window.hsmPostGrn = function (id) {
    if (!confirm('Post this GRN to live batch inventory?')) return;
    hsmPost('<?= base_url('Storestock/grn/post') ?>/' + id, {}, function (res) {
        hsmNotify('success', res.message);
        hsmLoad('<?= base_url('Storestock/grn') ?>', 'grn');
    });
};
</script>
