<div class="hsm-subnav">
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/grn') ?>','grn')"><i class="bi bi-clipboard-check"></i> GRN Register</button>
    <button class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/purchase-returns') ?>','grn')"><i class="bi bi-arrow-return-left"></i> Purchase Returns (Debit Note)</button>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="hsm-card">
            <div class="hsm-card-header"><h6>Return Near-Expiry / Damaged Batch to Supplier</h6></div>
            <div class="hsm-card-body">
                <form id="hsmPurRetForm">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Supplier *</label>
                        <select class="form-select form-select-sm" name="supplier_id" required>
                            <option value="">-- Select Supplier --</option>
                            <?php foreach (($suppliers ?? []) as $s): ?>
                                <option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Select Batch to Return *</label>
                        <select class="form-select form-select-sm" name="batch_id" required>
                            <option value="">-- Select Batch --</option>
                            <?php foreach (($batches ?? []) as $b): ?>
                                <option value="<?= (int) $b['id'] ?>">
                                    <?= esc($b['item_name']) ?> | Batch: <?= esc($b['batch_no']) ?> | Exp: <?= esc($b['expiry_date'] ?: 'N/A') ?> | Avl: <?= (float) $b['qty_available'] ?> (<?= esc($b['status']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Return Quantity *</label>
                        <input class="form-control form-control-sm" type="number" step="0.01" min="0.01" name="qty" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Reason *</label>
                        <input class="form-control form-control-sm" name="reason" value="Near-Expiry / Damaged Stock Return" required>
                    </div>
                    <button type="submit" class="btn btn-sm btn-danger w-100"><i class="bi bi-arrow-return-left"></i> Record Purchase Return</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="hsm-card">
            <div class="hsm-card-header"><h6>Recent Purchase Returns</h6></div>
            <div class="hsm-card-body p-0">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Return No.</th><th>Supplier</th><th>Date</th><th>Reason</th><th class="text-end">Amount</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($returns)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No purchase returns recorded.</td></tr>
                    <?php else: foreach ($returns as $r): ?>
                        <tr>
                            <td class="fw-bold"><?= esc($r['return_no']) ?></td>
                            <td><?= esc($r['supplier_name'] ?? '-') ?></td>
                            <td class="small"><?= esc($r['return_date']) ?></td>
                            <td class="small"><?= esc($r['reason'] ?? '-') ?></td>
                            <td class="text-end fw-semibold">₹<?= number_format((float) $r['total_amount'], 2) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
$('#hsmPurRetForm').off('submit').on('submit', function (e) {
    e.preventDefault();
    hsmPost('<?= base_url('Storestock/purchase-returns/save') ?>', $(this).serialize(), function (res) {
        hsmNotify('success', res.message);
        hsmLoad('<?= base_url('Storestock/purchase-returns') ?>', 'grn');
    });
});
</script>
