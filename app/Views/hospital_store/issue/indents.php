<div class="hsm-subnav">
    <button class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/issue/indents') ?>','issue')"><i class="bi bi-journal-check"></i> Department Indents &amp; Issue</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/issue/transfers') ?>','issue')"><i class="bi bi-arrow-left-right"></i> OT / Sub-Store Transfer</button>
    <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/issue/patient') ?>','issue')"><i class="bi bi-person-check"></i> Direct Patient Issue (IPD/OPD/OT)</button>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="hsm-card">
            <div class="hsm-card-header"><h6><i class="bi bi-plus-circle me-1"></i> Raise Department Indent</h6></div>
            <div class="hsm-card-body">
                <form id="hsmIndentForm">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Department / Ward *</label>
                        <select class="form-select form-select-sm" name="department_name" required>
                            <option value="">-- Select Department --</option>
                            <?php foreach (($locations ?? []) as $l): if ($l['location_type'] === 'central_store') continue; ?>
                                <option value="<?= esc($l['name']) ?>"><?= esc($l['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="indentRows">
                        <div class="row g-1 mb-2 indent-row">
                            <div class="col-8">
                                <select class="form-select form-select-sm" name="item_id[]" required>
                                    <option value="">-- Select Item --</option>
                                    <?php foreach (($items ?? []) as $it): ?>
                                        <option value="<?= (int) $it['id'] ?>"><?= esc($it['name']) ?> (Avl: <?= (float) $it['current_stock'] ?> <?= esc($it['issue_uom']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-4">
                                <input type="number" step="0.01" min="0.01" class="form-control form-control-sm" name="requested_qty[]" placeholder="Qty" required>
                            </div>
                        </div>
                    </div>
                    <div class="mb-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0" onclick="$('#indentRows').append($('#indentRows .indent-row:first').clone().find('input').val('').end())">+ Add Item</button>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Remarks</label>
                        <input class="form-control form-control-sm" name="remarks" placeholder="e.g. X-Ray Films / Lab Reagents weekly demand">
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Submit Indent</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="hsm-card">
            <div class="hsm-card-header"><h6>Department Indents Queue (Auto-FEFO Issue)</h6></div>
            <div class="hsm-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Indent Code</th><th>Department</th><th>Lines</th><th>Status</th><th>Date</th><th class="text-end">Action</th></tr>
                        </thead>
                        <tbody>
                        <?php if (empty($indents)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No department indents yet.</td></tr>
                        <?php else: foreach ($indents as $ind):
                            $st = (string) ($ind['status'] ?? 'pending');
                            $cls = match ($st) {
                                'approved' => 'bg-primary',
                                'partial_issued' => 'bg-info text-dark',
                                'issued' => 'bg-success',
                                default => 'bg-warning text-dark',
                            };
                        ?>
                            <tr>
                                <td class="fw-bold"><?= esc($ind['indent_code']) ?></td>
                                <td><?= esc($ind['department_name']) ?></td>
                                <td><?= (int) ($ind['line_count'] ?? 0) ?></td>
                                <td><span class="badge <?= $cls ?>"><?= esc(strtoupper(str_replace('_', ' ', $st))) ?></span></td>
                                <td class="small text-muted"><?= ! empty($ind['created_at']) ? date('d-m-Y', strtotime($ind['created_at'])) : '-' ?></td>
                                <td class="text-end">
                                    <?php if ($st === 'pending'): ?>
                                        <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="hsmApproveIndent(<?= (int) $ind['id'] ?>)">Approve</button>
                                    <?php elseif (in_array($st, ['approved', 'partial_issued'], true)): ?>
                                        <button class="btn btn-sm btn-success py-0 px-2" onclick="hsmIssueIndent(<?= (int) $ind['id'] ?>)">Issue (FEFO)</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="hsm-card">
            <div class="hsm-card-header"><h6>Recent Department Issue Vouchers</h6></div>
            <div class="hsm-card-body p-0">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Issue Code</th><th>Department</th><th class="text-end">Cost</th><th>Date</th><th class="text-end">Print</th></tr></thead>
                    <tbody>
                    <?php if (empty($recentDeptIssues)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No department issues yet.</td></tr>
                    <?php else: foreach ($recentDeptIssues as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($r['issue_code']) ?></td>
                            <td><?= esc($r['department_name']) ?></td>
                            <td class="text-end">₹<?= number_format((float) ($r['total_cost'] ?? 0), 2) ?></td>
                            <td class="small text-muted"><?= ! empty($r['created_at']) ? date('d-m-Y H:i', strtotime($r['created_at'])) : '-' ?></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-secondary py-0 px-2" target="_blank" href="<?= base_url('Storestock/issue/print/' . (int) $r['id']) ?>"><i class="bi bi-printer"></i></a></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
$('#hsmIndentForm').off('submit').on('submit', function (e) {
    e.preventDefault();
    hsmPost('<?= base_url('Storestock/issue/indent/create') ?>', $(this).serialize(), function (res) {
        hsmNotify('success', res.message);
        hsmLoad('<?= base_url('Storestock/issue/indents') ?>', 'issue');
    });
});
window.hsmApproveIndent = function (id) {
    hsmPost('<?= base_url('Storestock/issue/indent/approve') ?>/' + id, {}, function (res) {
        hsmNotify('success', res.message);
        hsmLoad('<?= base_url('Storestock/issue/indents') ?>', 'issue');
    });
};
window.hsmIssueIndent = function (id) {
    var recBy = prompt('Received By (Staff Name):') || '';
    var verBy = prompt('Second Verifier Name (Mandatory if High-Alert item, else leave blank):') || '';
    hsmPost('<?= base_url('Storestock/issue/indent/issue') ?>/' + id, {
        received_by_name: recBy,
        verified_by_name: verBy
    }, function (res) {
        hsmNotify('success', res.message);
        hsmLoad('<?= base_url('Storestock/issue/indents') ?>', 'issue');
    });
};
</script>
