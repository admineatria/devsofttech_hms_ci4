<section class="content">
    <input type="hidden" id="fin_hsm_csrf_name" value="<?= esc(csrf_token()) ?>">
    <input type="hidden" id="fin_hsm_csrf_hash" value="<?= esc(csrf_hash()) ?>">

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="mb-0 fw-bold text-primary"><i class="bi bi-cash-coin me-1"></i> Hospital Store Supplier Payouts (Accounts Desk)</h4>
            <small class="text-muted">Settle purchase invoices raised by Hospital Store (/Storestock) — Cash payments automatically post to Accounts Cashbook &amp; Supplier Ledger.</small>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-outline-secondary" href="javascript:load_form('<?= base_url('Finance') ?>','Accounts And Finance');">
                <i class="bi bi-arrow-left"></i> Back to Accounts
            </a>
            <a class="btn btn-sm btn-outline-primary" href="javascript:load_form('<?= base_url('Storestock') ?>','Hospital Store Stock');">
                <i class="bi bi-box-seam"></i> Open Store Stock
            </a>
        </div>
    </div>

    <div id="finHsmAlert"></div>

    <!-- KPI Row -->
    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3">
            <div class="card border-warning mb-0">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted text-uppercase fw-semibold">Pending Requests</div>
                    <div class="fs-4 fw-bold text-warning"><?= number_format((int) ($summary['pending_count'] ?? 0)) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-danger mb-0">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted text-uppercase fw-semibold">Pending Amount</div>
                    <div class="fs-4 fw-bold text-danger">₹<?= number_format((float) ($summary['pending_amount'] ?? 0), 2) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-success mb-0">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted text-uppercase fw-semibold">Paid Today</div>
                    <div class="fs-4 fw-bold text-success">₹<?= number_format((float) ($summary['paid_today'] ?? 0), 2) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-primary mb-0">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted text-uppercase fw-semibold">Total Settled</div>
                    <div class="fs-4 fw-bold text-primary">₹<?= number_format((float) ($summary['total_paid'] ?? 0), 2) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Tabs & Table -->
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn <?= ($statusFilter ?? 'pending') === 'pending' ? 'btn-primary' : 'btn-outline-primary' ?>" onclick="finHsmReload('pending')">Pending Queue</button>
                <button type="button" class="btn <?= ($statusFilter ?? '') === 'paid' ? 'btn-success' : 'btn-outline-success' ?>" onclick="finHsmReload('paid')">Paid</button>
                <button type="button" class="btn <?= ($statusFilter ?? '') === 'rejected' ? 'btn-danger' : 'btn-outline-danger' ?>" onclick="finHsmReload('rejected')">Rejected</button>
                <button type="button" class="btn <?= ($statusFilter ?? '') === 'all' ? 'btn-secondary' : 'btn-outline-secondary' ?>" onclick="finHsmReload('all')">All</button>
            </div>
            <input type="text" id="finHsmSearch" class="form-control form-control-sm" style="width:220px;" placeholder="Filter supplier / payout no..." oninput="finHsmFilter()">
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0" id="finHsmTable">
                    <thead class="table-light">
                        <tr>
                            <th>Payout No &amp; Date</th>
                            <th>Supplier</th>
                            <th>Invoice / GRN Ref</th>
                            <th class="text-end">Requested (₹)</th>
                            <th class="text-end">Paid (₹)</th>
                            <th>Mode / Ref</th>
                            <th>Status</th>
                            <th class="text-end">Accounts Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($payouts)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No supplier payout requests in this queue.</td></tr>
                    <?php else: foreach ($payouts as $p):
                        $st = (string) $p['status'];
                        $badge = $st === 'paid' ? 'bg-success' : ($st === 'rejected' ? 'bg-danger' : 'bg-warning text-dark');
                    ?>
                        <tr data-q="<?= esc(strtolower(($p['payout_no'] ?? '') . ' ' . ($p['supplier_name'] ?? '') . ' ' . ($p['supplier_invoice_no'] ?? '')), 'attr') ?>">
                            <td>
                                <div class="fw-bold small"><?= esc($p['payout_no']) ?></div>
                                <div class="text-muted" style="font-size:.72rem;"><?= date('d-m-Y H:i', strtotime($p['requested_at'])) ?> by <?= esc($p['requested_by_name'] ?: 'Store') ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold small"><?= esc($p['supplier_name']) ?></div>
                                <div class="text-muted" style="font-size:.72rem;">GST: <?= esc($p['supplier_gst'] ?: 'N/A') ?></div>
                            </td>
                            <td class="small">
                                <div><?= esc($p['supplier_invoice_no'] ?: ($p['grn_no'] ?: 'General Settlement')) ?></div>
                                <?php if (! empty($p['remarks'])): ?>
                                    <div class="text-muted" style="font-size:.72rem;"><?= esc($p['remarks']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-bold">₹<?= number_format((float) $p['requested_amount'], 2) ?></td>
                            <td class="text-end fw-bold text-success"><?= (float) $p['paid_amount'] > 0 ? '₹' . number_format((float) $p['paid_amount'], 2) : '-' ?></td>
                            <td class="small">
                                <span class="badge bg-light text-dark border"><?= esc($p['payment_mode']) ?></span>
                                <?php if (! empty($p['payment_ref'])): ?>
                                    <div class="text-muted" style="font-size:.72rem;"><?= esc($p['payment_ref']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= $badge ?>"><?= esc(strtoupper($st)) ?></span></td>
                            <td class="text-end">
                                <?php if (in_array($st, ['requested', 'approved'], true)): ?>
                                    <button type="button" class="btn btn-sm btn-success py-0 px-2"
                                            onclick='finHsmOpenPayModal(<?= json_encode([
                                                "id"       => (int) $p["id"],
                                                "no"       => (string) $p["payout_no"],
                                                "supplier" => (string) $p["supplier_name"],
                                                "inv"      => (string) ($p["supplier_invoice_no"] ?: ($p["grn_no"] ?: "General")),
                                                "amount"   => (float) $p["requested_amount"],
                                                "mode"     => (string) ($p["payment_mode"] ?: "Cash"),
                                            ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                        <i class="bi bi-check2-circle"></i> Pay Now
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="finHsmReject(<?= (int) $p['id'] ?>, '<?= esc($p['payout_no'], 'js') ?>')">
                                        Reject
                                    </button>
                                <?php else: ?>
                                    <a class="btn btn-sm btn-outline-secondary py-0 px-2" target="_blank" href="<?= base_url('Storestock/supplier-ledger/voucher/' . (int) $p['id']) ?>">
                                        <i class="bi bi-printer"></i> Voucher
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<!-- Accounts Pay Now Modal -->
<div class="modal fade" id="finHsmPayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="finHsmPayForm" onsubmit="return finHsmSubmitPay(event)">
                <div class="modal-header py-2 bg-success text-white">
                    <h6 class="modal-title fw-bold"><i class="bi bi-cash-coin me-1"></i> Settle Supplier Payout (Accounts)</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="payout_id" id="fpPayoutId">
                    <div class="alert alert-light border py-2 px-3 mb-3 small">
                        <div>Payout: <strong id="fpPayoutNo"></strong> • Invoice: <strong id="fpInvNo"></strong></div>
                        <div>Supplier: <strong id="fpSupplier"></strong></div>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Paid Amount (₹) *</label>
                            <input type="number" step="0.01" min="0.01" name="paid_amount" id="fpAmount" class="form-control form-control-sm fw-bold" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Payment Mode *</label>
                            <select name="payment_mode" id="fpMode" class="form-select form-select-sm" required>
                                <option value="Cash">Cash (Auto-posts Cashbook Outflow)</option>
                                <option value="NEFT/RTGS">Bank Transfer (NEFT / RTGS)</option>
                                <option value="UPI">UPI</option>
                                <option value="Cheque">Cheque</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Voucher / UTR / Cheque No</label>
                            <input type="text" name="payment_ref" id="fpRef" class="form-control form-control-sm" placeholder="Cash Voucher / UTR No">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Accounts Remarks</label>
                            <input type="text" name="accounts_remarks" id="fpRemarks" class="form-control form-control-sm" placeholder="Paid in cash to representative...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-all me-1"></i> Confirm &amp; Mark Paid</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.finHsmReload = function (st) {
    load_form('<?= base_url('Finance/store_supplier_payouts') ?>?status=' + encodeURIComponent(st || 'pending'), 'Hospital Store Supplier Payouts');
};

window.finHsmFilter = function () {
    var q = ($('#finHsmSearch').val() || '').toLowerCase();
    $('#finHsmTable tbody tr').each(function () {
        var txt = ($(this).data('q') || '').toString();
        $(this).toggle(!q || txt.indexOf(q) !== -1);
    });
};

window.finHsmOpenPayModal = function (row) {
    $('#fpPayoutId').val(row.id);
    $('#fpPayoutNo').text(row.no);
    $('#fpInvNo').text(row.inv);
    $('#fpSupplier').text(row.supplier);
    $('#fpAmount').val(row.amount);
    $('#fpMode').val(row.mode || 'Cash');
    $('#fpRef').val('');
    $('#fpRemarks').val('');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('finHsmPayModal')).show();
};

window.finHsmSubmitPay = function (e) {
    e.preventDefault();
    var data = $('#finHsmPayForm').serializeArray();
    data.push({ name: $('#fin_hsm_csrf_name').val(), value: $('#fin_hsm_csrf_hash').val() });
    $.post('<?= base_url('Finance/store_supplier_payout_pay') ?>', data, function (res) {
        if (res && res.csrf_hash) $('#fin_hsm_csrf_hash').val(res.csrf_hash);
        if (res && res.status === 1) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('finHsmPayModal')).hide();
            $('#finHsmAlert').html('<div class="alert alert-success py-2">' + $('<div>').text(res.message).html() + '</div>');
            setTimeout(function () { finHsmReload('<?= esc($statusFilter ?? 'pending', 'js') ?>'); }, 700);
        } else {
            alert((res && res.message) || 'Payment failed.');
        }
    }, 'json').fail(function (xhr) {
        var r = xhr.responseJSON || {};
        if (r.csrf_hash) $('#fin_hsm_csrf_hash').val(r.csrf_hash);
        alert(r.message || 'Payment request failed.');
    });
    return false;
};

window.finHsmReject = function (id, no) {
    var reason = prompt('Enter rejection reason for ' + no + ':');
    if (!reason || !reason.trim()) return;
    var payload = { payout_id: id, accounts_remarks: reason.trim() };
    payload[$('#fin_hsm_csrf_name').val()] = $('#fin_hsm_csrf_hash').val();
    $.post('<?= base_url('Finance/store_supplier_payout_reject') ?>', payload, function (res) {
        if (res && res.csrf_hash) $('#fin_hsm_csrf_hash').val(res.csrf_hash);
        if (res && res.status === 1) {
            finHsmReload('<?= esc($statusFilter ?? 'pending', 'js') ?>');
        } else {
            alert((res && res.message) || 'Failed to reject.');
        }
    }, 'json');
};
</script>
