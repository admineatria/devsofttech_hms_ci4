<div class="hsm-subnav">
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/issue/indents') ?>','issue')"><i class="bi bi-journal-check"></i> Department Indents &amp; Issue</button>
    <button class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/issue/transfers') ?>','issue')"><i class="bi bi-arrow-left-right"></i> OT / Sub-Store Transfer</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/issue/patient') ?>','issue')"><i class="bi bi-person-check"></i> Direct Patient Issue (IPD/OPD/OT)</button>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="hsm-card">
            <div class="hsm-card-header"><h6><i class="bi bi-arrow-left-right me-1"></i> Transfer Stock to OT / X-Ray / Lab / Ward</h6></div>
            <div class="hsm-card-body">
                <form id="hsmTransferForm">
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">From Store *</label>
                            <select class="form-select form-select-sm" name="from_location_id" required>
                                <?php foreach (($locations ?? []) as $l): ?>
                                    <option value="<?= (int) $l['id'] ?>" <?= $l['location_type'] === 'central_store' ? 'selected' : '' ?>><?= esc($l['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">To Department / OT *</label>
                            <select class="form-select form-select-sm" name="to_location_id" required>
                                <option value="">-- Select Destination --</option>
                                <?php foreach (($locations ?? []) as $l): if ($l['location_type'] === 'central_store') continue; ?>
                                    <option value="<?= (int) $l['id'] ?>"><?= esc($l['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Item (FEFO Auto-Batch) *</label>
                        <select class="form-select form-select-sm" name="item_id" required>
                            <option value="">-- Select Item --</option>
                            <?php foreach (($items ?? []) as $it): ?>
                                <option value="<?= (int) $it['id'] ?>">
                                    <?= ! empty($it['is_lasa']) && ! empty($it['tallman_name']) ? esc($it['tallman_name']) : esc($it['name']) ?>
                                    <?= ! empty($it['is_high_alert']) ? ' [HIGH ALERT]' : '' ?>
                                    (Avl: <?= (float) $it['current_stock'] ?> <?= esc($it['issue_uom']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-4"><label class="form-label small fw-semibold">Transfer Qty *</label><input type="number" step="0.01" min="0.01" class="form-control form-control-sm" name="qty" required></div>
                        <div class="col-md-4"><label class="form-label small fw-semibold">Received By</label><input class="form-control form-control-sm" name="received_by_name" placeholder="OT Nurse / Tech"></div>
                        <div class="col-md-4"><label class="form-label small fw-semibold text-danger">Verified By (High-Alert)</label><input class="form-control form-control-sm" name="verified_by_name" placeholder="2nd Staff"></div>
                    </div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Remarks</label><input class="form-control form-control-sm" name="remarks" placeholder="OT tray replenishment / X-Ray films"></div>
                    <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-send"></i> Execute FEFO Transfer</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="hsm-card">
            <div class="hsm-card-header"><h6>Recent OT &amp; Sub-Store Transfers</h6></div>
            <div class="hsm-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Transfer Code</th><th>From → To</th><th>Received By</th><th class="text-end">Value</th><th>Date</th><th class="text-end">Print</th></tr>
                        </thead>
                        <tbody>
                        <?php if (empty($transfers)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No sub-store transfers recorded yet.</td></tr>
                        <?php else: foreach ($transfers as $t): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($t['issue_code']) ?></td>
                                <td class="small"><?= esc($t['from_loc_name'] ?? 'Central') ?> → <strong><?= esc($t['to_loc_name'] ?? $t['department_name']) ?></strong></td>
                                <td class="small"><?= esc($t['received_by_name'] ?? '-') ?></td>
                                <td class="text-end">₹<?= number_format((float) ($t['total_cost'] ?? 0), 2) ?></td>
                                <td class="small text-muted"><?= ! empty($t['created_at']) ? date('d-m-Y H:i', strtotime($t['created_at'])) : '-' ?></td>
                                <td class="text-end"><a class="btn btn-sm btn-outline-secondary py-0 px-2" target="_blank" href="<?= base_url('Storestock/issue/print/' . (int) $t['id']) ?>"><i class="bi bi-printer"></i></a></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$('#hsmTransferForm').off('submit').on('submit', function (e) {
    e.preventDefault();
    hsmPost('<?= base_url('Storestock/issue/transfers/save') ?>', $(this).serialize(), function (res) {
        hsmNotify('success', res.message);
        hsmLoad('<?= base_url('Storestock/issue/transfers') ?>', 'issue');
    });
});
</script>
