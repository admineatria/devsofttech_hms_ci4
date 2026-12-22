<div class="hsm-subnav">
    <button type="button" class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/stock') ?>', 'stock')">
        <i class="bi bi-layers me-1"></i> Live Batch Stock
    </button>
    <button type="button" class="btn btn-sm btn-outline-primary" onclick="hsmLoad('<?= base_url('Storestock/opening-stock') ?>', 'opening')">
        <i class="bi bi-box-arrow-in-down me-1"></i> Opening Stock Register
    </button>
</div>

<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-layers me-1"></i> Live Batch-Wise Stock Register (FEFO)</h6>
        <div class="d-flex flex-wrap gap-2">
            <select id="stkLocFilter" class="form-select form-select-sm" style="width:200px;" onchange="hsmReloadStock()">
                <option value="0">All Store Locations</option>
                <?php foreach (($locations ?? []) as $l): ?>
                    <option value="<?= (int) $l['id'] ?>" <?= (int) ($locationId ?? 0) === (int) $l['id'] ? 'selected' : '' ?>><?= esc($l['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="stkStatusFilter" class="form-select form-select-sm" style="width:150px;" onchange="hsmReloadStock()">
                <option value="active" <?= ($statusFilter ?? 'active') === 'active' ? 'selected' : '' ?>>Active Stock</option>
                <option value="quarantined" <?= ($statusFilter ?? '') === 'quarantined' ? 'selected' : '' ?>>Quarantined</option>
                <option value="recalled" <?= ($statusFilter ?? '') === 'recalled' ? 'selected' : '' ?>>Recalled</option>
                <option value="all" <?= ($statusFilter ?? '') === 'all' ? 'selected' : '' ?>>All Status</option>
            </select>
            <input type="text" id="stkSearch" class="form-control form-control-sm" style="width:190px;" placeholder="Filter item / batch...">
        </div>
    </div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" id="hsmLiveStockTable">
                <thead class="table-light">
                    <tr>
                        <th>Item &amp; Safety Flags</th>
                        <th>Location</th>
                        <th>Batch No</th>
                        <th>Expiry</th>
                        <th class="text-end">Available</th>
                        <th class="text-end">Unit Cost / Value</th>
                        <th>Status</th>
                        <th class="text-end">Audit Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($batches)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No matching stock batches found.</td></tr>
                <?php else:
                    $today = date('Y-m-d');
                    foreach ($batches as $b):
                        $exp = $b['expiry_date'] ?? null;
                        $isExp = $exp && $exp < $today;
                ?>
                    <tr data-q="<?= esc(strtolower(($b['item_name'] ?? '') . ' ' . ($b['item_code'] ?? '') . ' ' . ($b['batch_no'] ?? '')), 'attr') ?>">
                        <td>
                            <div class="fw-semibold"><?= ! empty($b['is_lasa']) && ! empty($b['tallman_name']) ? esc($b['tallman_name']) : esc($b['item_name']) ?></div>
                            <div class="small text-muted"><?= esc($b['item_code']) ?>
                                <?php if (! empty($b['is_high_alert'])): ?><span class="hsm-badge-ha">HIGH ALERT</span><?php endif; ?>
                                <?php if (! empty($b['is_cold_chain'])): ?><span class="hsm-badge-cold">2-8°C</span><?php endif; ?>
                                <?php if (! empty($b['is_implant'])): ?><span class="hsm-badge-imp">IMPLANT</span><?php endif; ?>
                            </div>
                        </td>
                        <td class="small"><?= esc($b['location_name'] ?? 'Central Store') ?></td>
                        <td class="fw-semibold small"><?= esc($b['batch_no']) ?></td>
                        <td>
                            <?php if ($exp): ?>
                                <span class="badge <?= $isExp ? 'bg-dark' : 'bg-light text-dark border' ?>"><?= date('d-m-Y', strtotime($exp)) ?><?= $isExp ? ' EXPIRED' : '' ?></span>
                            <?php else: ?>
                                <span class="text-muted small">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end fw-bold"><?= number_format((float) $b['qty_available'], 2) ?> <small class="text-muted"><?= esc($b['issue_uom'] ?? '') ?></small></td>
                        <td class="text-end small">₹<?= number_format((float) $b['unit_cost'], 2) ?> / <strong>₹<?= number_format((float) $b['qty_available'] * (float) $b['unit_cost'], 2) ?></strong></td>
                        <td>
                            <span class="badge <?= $b['status'] === 'active' ? 'bg-success' : ($b['status'] === 'recalled' ? 'bg-danger' : 'bg-warning text-dark') ?>">
                                <?= esc(strtoupper($b['status'])) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="hsmBatchAction(<?= (int) $b['id'] ?>, 'adjust', <?= (float) $b['qty_available'] ?>)">Reconcile</button>
                            <?php if ($b['status'] === 'active'): ?>
                                <button class="btn btn-sm btn-outline-warning py-0 px-2" onclick="hsmBatchAction(<?= (int) $b['id'] ?>, 'quarantine')">Quarantine</button>
                            <?php elseif ($b['status'] === 'quarantined'): ?>
                                <button class="btn btn-sm btn-outline-success py-0 px-2" onclick="hsmBatchAction(<?= (int) $b['id'] ?>, 'release')">Release</button>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="hsmBatchAction(<?= (int) $b['id'] ?>, 'condemn')" title="Condemn / BMW Disposal">BMW</button>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="hsm-card">
    <div class="hsm-card-header"><h6><i class="bi bi-journal-text me-1"></i> Recent Stock Movement Ledger</h6></div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0" style="font-size:.82rem;">
                <thead class="table-light">
                    <tr><th>Date</th><th>Item</th><th>Batch</th><th>Location</th><th>Type</th><th class="text-end">In</th><th class="text-end">Out</th><th class="text-end">Balance</th><th>Remarks</th></tr>
                </thead>
                <tbody>
                <?php if (empty($ledger)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-3">No stock transactions yet.</td></tr>
                <?php else: foreach ($ledger as $lg): ?>
                    <tr>
                        <td class="text-muted"><?= ! empty($lg['created_at']) ? date('d-m-Y H:i', strtotime($lg['created_at'])) : '-' ?></td>
                        <td class="fw-semibold"><?= esc($lg['item_name'] ?? '-') ?></td>
                        <td><?= esc($lg['batch_no'] ?? '-') ?></td>
                        <td><?= esc($lg['location_name'] ?? '-') ?></td>
                        <td><span class="badge bg-light text-dark border"><?= esc(strtoupper(str_replace('_', ' ', $lg['txn_type']))) ?></span></td>
                        <td class="text-end text-success fw-semibold"><?= (float) $lg['qty_in'] > 0 ? '+' . number_format((float) $lg['qty_in'], 2) : '-' ?></td>
                        <td class="text-end text-danger fw-semibold"><?= (float) $lg['qty_out'] > 0 ? '-' . number_format((float) $lg['qty_out'], 2) : '-' ?></td>
                        <td class="text-end fw-bold"><?= number_format((float) $lg['balance_after'], 2) ?></td>
                        <td class="text-muted"><?= esc($lg['remarks'] ?? '') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
window.hsmReloadStock = function () {
    var loc = $('#stkLocFilter').val() || 0;
    var st = $('#stkStatusFilter').val() || 'active';
    hsmLoad('<?= base_url('Storestock/stock') ?>?location_id=' + loc + '&status=' + encodeURIComponent(st), 'stock');
};
$('#stkSearch').on('input', function () {
    var q = $(this).val().toLowerCase().trim();
    $('#hsmLiveStockTable tbody tr[data-q]').each(function () {
        $(this).toggle(!q || ($(this).attr('data-q') || '').indexOf(q) !== -1);
    });
});
window.hsmBatchAction = function (batchId, action, curQty) {
    var payload = { batch_id: batchId, action: action };
    if (action === 'adjust') {
        var nq = prompt('Enter physical verified quantity (Current: ' + curQty + '):', curQty);
        if (nq === null) return;
        payload.new_qty = nq;
    }
    var reason = prompt('Mandatory Audit Reason for ' + action.toUpperCase() + ':');
    if (!reason) return;
    payload.reason = reason;
    hsmPost('<?= base_url('Storestock/stock/adjust') ?>', payload, function (res) {
        hsmNotify('success', res.message);
        hsmReloadStock();
    });
};
</script>
