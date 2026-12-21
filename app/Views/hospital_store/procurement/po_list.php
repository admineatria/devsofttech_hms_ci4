<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-cart-check me-1"></i> Purchase Orders (PO)</h6>
        <button class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/po/new') ?>','po')"><i class="bi bi-plus-lg"></i> New Purchase Order</button>
    </div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>PO No.</th>
                        <th>Supplier</th>
                        <th>Order Date</th>
                        <th>Expected</th>
                        <th class="text-end">Items</th>
                        <th class="text-end">Grand Total</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($pos)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No Purchase Orders yet. Click <strong>New Purchase Order</strong> to create one.</td></tr>
                <?php else: foreach ($pos as $p):
                    $st = (string) ($p['status'] ?? 'draft');
                    $stCls = match ($st) {
                        'approved', 'ordered' => 'bg-primary',
                        'partial_received' => 'bg-info text-dark',
                        'completed' => 'bg-success',
                        'cancelled' => 'bg-danger',
                        default => 'bg-secondary',
                    };
                ?>
                    <tr>
                        <td class="fw-bold"><?= esc($p['po_code']) ?></td>
                        <td><?= esc($p['supplier_name'] ?? '-') ?></td>
                        <td class="small"><?= ! empty($p['order_date']) ? date('d-m-Y', strtotime($p['order_date'])) : '-' ?></td>
                        <td class="small"><?= ! empty($p['expected_date']) ? date('d-m-Y', strtotime($p['expected_date'])) : '-' ?></td>
                        <td class="text-end"><?= (int) ($p['item_count'] ?? 0) ?></td>
                        <td class="text-end fw-semibold">₹<?= number_format((float) ($p['grand_total'] ?? 0), 2) ?></td>
                        <td><span class="badge <?= $stCls ?>"><?= esc(strtoupper(str_replace('_', ' ', $st))) ?></span></td>
                        <td class="text-end">
                            <?php if ($st === 'draft'): ?>
                                <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="hsmLoad('<?= base_url('Storestock/po/edit/' . (int) $p['id']) ?>','po')" title="Edit"><i class="bi bi-pencil"></i></button>
                                <button class="btn btn-sm btn-success py-0 px-2" onclick="hsmPoAction(<?= (int) $p['id'] ?>, 'approve')">Approve</button>
                            <?php endif; ?>
                            <?php if (in_array($st, ['approved', 'ordered', 'partial_received'], true)): ?>
                                <button class="btn btn-sm btn-success py-0 px-2" onclick="hsmLoad('<?= base_url('Storestock/grn/new/' . (int) $p['id']) ?>','grn')"><i class="bi bi-truck"></i> Create GRN</button>
                            <?php endif; ?>
                            <a class="btn btn-sm btn-outline-secondary py-0 px-2" target="_blank" href="<?= base_url('Storestock/po/print/' . (int) $p['id']) ?>" title="Print PO"><i class="bi bi-printer"></i></a>
                            <?php if (in_array($st, ['draft', 'approved'], true)): ?>
                                <button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="hsmPoAction(<?= (int) $p['id'] ?>, 'cancel')" title="Cancel"><i class="bi bi-x-lg"></i></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
window.hsmPoAction = function (id, action) {
    var reason = '';
    if (action === 'cancel') {
        reason = prompt('Reason for cancelling PO:') || '';
        if (!reason) return;
    } else if (!confirm('Approve this Purchase Order?')) {
        return;
    }
    hsmPost('<?= base_url('Storestock/po/status') ?>/' + id, { action: action, reason: reason }, function (res) {
        hsmNotify('success', res.message);
        hsmLoad('<?= base_url('Storestock/po') ?>', 'po');
    });
};
</script>
