<!-- KPI Summary Strip -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3">
        <div class="hsm-kpi">
            <div class="hsm-kpi-label">Total Payable (Credit)</div>
            <div class="hsm-kpi-value text-danger">₹<?= number_format((float) ($summary['total_payable'] ?? 0), 2) ?></div>
            <div class="small text-muted">Net due to all suppliers</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hsm-kpi">
            <div class="hsm-kpi-label">Total Settled / Returned</div>
            <div class="hsm-kpi-value text-success">₹<?= number_format((float) ($summary['total_settled'] ?? 0), 2) ?></div>
            <div class="small text-muted">Paid + Purchase Returns</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hsm-kpi">
            <div class="hsm-kpi-label">Pending Payouts (Accounts)</div>
            <div class="hsm-kpi-value text-warning">₹<?= number_format((float) ($summary['pending_payouts'] ?? 0), 2) ?></div>
            <div class="small text-muted">Awaiting Accounts settlement</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hsm-kpi">
            <div class="hsm-kpi-label">Unpaid GRN Invoices</div>
            <div class="hsm-kpi-value text-primary"><?= number_format((int) ($summary['unpaid_grns'] ?? 0)) ?></div>
            <div class="small text-muted">Posted GRNs with balance</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Left Column: Supplier Balances Directory -->
    <div class="col-lg-5">
        <div class="hsm-card">
            <div class="hsm-card-header">
                <h6><i class="bi bi-people me-1"></i> Supplier Balances</h6>
                <input type="text" id="hsmSupSearch" class="form-control form-control-sm" style="width:180px;" placeholder="Filter supplier..." oninput="hsmFilterSuppliers()">
            </div>
            <div class="hsm-card-body p-0" style="max-height:540px; overflow-y:auto;">
                <table class="table table-sm table-hover align-middle mb-0" id="hsmSupListTable">
                    <thead class="table-light sticky-top">
                        <tr>
                            <th>Supplier</th>
                            <th class="text-end">Payable (₹)</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($suppliers)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">No suppliers found.</td></tr>
                    <?php else: foreach ($suppliers as $s):
                        $net = (float) ($s['net_payable'] ?? 0);
                        $isSel = (int) ($supplierId ?? 0) === (int) $s['id'];
                    ?>
                        <tr class="<?= $isSel ? 'table-primary' : '' ?>" data-q="<?= esc(strtolower($s['name'] . ' ' . ($s['gst_no'] ?? '')), 'attr') ?>">
                            <td>
                                <div class="fw-semibold small"><?= esc($s['name']) ?></div>
                                <div class="text-muted" style="font-size:.72rem;">
                                    <?= esc($s['gst_no'] ?: 'No GST') ?>
                                    <?php if ((float) ($s['pending_payout_req'] ?? 0) > 0): ?>
                                        • <span class="text-warning fw-semibold">Req: ₹<?= number_format((float) $s['pending_payout_req'], 2) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="text-end fw-bold small <?= $net > 0 ? 'text-danger' : 'text-success' ?>">
                                ₹<?= number_format($net, 2) ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm <?= $isSel ? 'btn-primary' : 'btn-outline-primary' ?> py-0 px-2"
                                        onclick="hsmLoad('<?= base_url('Storestock/supplier-ledger?supplier_id=' . (int) $s['id']) ?>', 'ledger')">
                                    Ledger
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Selected Supplier Detail + Unpaid GRNs + Raise Payout -->
    <div class="col-lg-7">
        <?php if (! empty($selectedSupplier)): ?>
            <div class="hsm-card">
                <div class="hsm-card-header">
                    <div>
                        <h6 class="mb-0"><i class="bi bi-journal-bookmark me-1"></i> <?= esc($selectedSupplier['name']) ?></h6>
                        <small class="text-muted">GST: <?= esc($selectedSupplier['gst_no'] ?: 'N/A') ?> • Phone: <?= esc($selectedSupplier['phone'] ?: 'N/A') ?></small>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="hsmOpenOpeningBalModal(<?= (int) $selectedSupplier['id'] ?>, '<?= esc($selectedSupplier['name'], 'js') ?>')">
                            <i class="bi bi-plus-slash-minus"></i> Opening / Adj
                        </button>
                        <button type="button" class="btn btn-sm btn-success" onclick="hsmOpenPayoutModal(<?= (int) $selectedSupplier['id'] ?>, '<?= esc($selectedSupplier['name'], 'js') ?>', 0, '', '')">
                            <i class="bi bi-send-check"></i> Raise Payout to Accounts
                        </button>
                    </div>
                </div>

                <?php if (! empty($unpaidGrns)): ?>
                <div class="p-2 bg-light border-bottom">
                    <div class="small fw-bold text-primary mb-1"><i class="bi bi-receipt me-1"></i> Unpaid / Partial GRN Invoices (1-Click Send to Accounts)</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered bg-white mb-0" style="font-size:.8rem;">
                            <thead class="table-light">
                                <tr><th>GRN / Invoice No</th><th>Date</th><th class="text-end">Net Amt</th><th class="text-end">Paid</th><th class="text-end">Pending</th><th class="text-end">Payout</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($unpaidGrns as $g): ?>
                                <tr>
                                    <td class="fw-semibold"><?= esc($g['grn_no']) ?><?= ! empty($g['supplier_invoice_no']) ? ' <span class="text-muted">(' . esc($g['supplier_invoice_no']) . ')</span>' : '' ?></td>
                                    <td><?= date('d-m-Y', strtotime($g['grn_date'])) ?></td>
                                    <td class="text-end">₹<?= number_format((float) $g['net_amount'], 2) ?></td>
                                    <td class="text-end text-success">₹<?= number_format((float) $g['paid_amount'], 2) ?></td>
                                    <td class="text-end fw-bold text-danger">₹<?= number_format((float) $g['pending_amount'], 2) ?></td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-xs btn-success py-0 px-2" style="font-size:.75rem;"
                                                onclick="hsmOpenPayoutModal(<?= (int) $selectedSupplier['id'] ?>, '<?= esc($selectedSupplier['name'], 'js') ?>', <?= (int) $g['id'] ?>, '<?= esc($g['supplier_invoice_no'] ?: $g['grn_no'], 'js') ?>', '<?= number_format((float) $g['pending_amount'], 2, '.', '') ?>')">
                                            <i class="bi bi-cash-coin"></i> Request Payout
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <div class="hsm-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size:.82rem;">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Type &amp; Ref</th>
                                    <th class="text-end">Credit (Bill)</th>
                                    <th class="text-end">Debit (Paid/Ret)</th>
                                    <th class="text-end">Balance</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($ledgerRows)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">No ledger transactions for this supplier yet. Post a GRN or add Opening Balance.</td></tr>
                            <?php else: foreach ($ledgerRows as $lr): ?>
                                <tr>
                                    <td class="text-muted"><?= date('d-m-Y', strtotime($lr['entry_date'])) ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border"><?= esc(strtoupper(str_replace('_', ' ', $lr['entry_type']))) ?></span>
                                        <div class="small fw-semibold"><?= esc($lr['ref_no'] ?? '-') ?></div>
                                    </td>
                                    <td class="text-end text-danger fw-semibold"><?= (float) $lr['credit_amount'] > 0 ? '₹' . number_format((float) $lr['credit_amount'], 2) : '-' ?></td>
                                    <td class="text-end text-success fw-semibold"><?= (float) $lr['debit_amount'] > 0 ? '₹' . number_format((float) $lr['debit_amount'], 2) : '-' ?></td>
                                    <td class="text-end fw-bold">₹<?= number_format((float) $lr['balance_after'], 2) ?></td>
                                    <td class="small text-muted">
                                        <?= esc($lr['remarks'] ?? '') ?>
                                        <?php if (! empty($lr['payment_mode'])): ?>
                                            <span class="badge bg-info text-dark"><?= esc($lr['payment_mode']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-light border py-3 mb-3">
                <i class="bi bi-arrow-left-circle text-primary me-1"></i>
                Left side se kisi bhi <strong>Supplier</strong> par click karein uska poora <strong>Ledger Statement</strong> dekhne aur <strong>Accounts Payout Request</strong> bhejne ke liye.
            </div>
        <?php endif; ?>

        <!-- Payout Requests Tracker (Sent to Accounts) -->
        <div class="hsm-card">
            <div class="hsm-card-header">
                <h6><i class="bi bi-cash-stack me-1"></i> Supplier Payout Requests (Accounts Queue Tracker)</h6>
                <a href="javascript:load_form('<?= base_url('Finance/store_supplier_payouts') ?>','Hospital Store Supplier Payouts');" class="btn btn-sm btn-outline-warning text-dark">
                    <i class="bi bi-bank me-1"></i> Open Accounts Payout Desk
                </a>
            </div>
            <div class="hsm-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size:.82rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Payout No</th>
                                <th>Supplier &amp; Invoice</th>
                                <th class="text-end">Requested</th>
                                <th class="text-end">Paid</th>
                                <th>Mode</th>
                                <th>Status</th>
                                <th class="text-end">Voucher</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($recentPayouts)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">No payout requests raised yet.</td></tr>
                        <?php else: foreach ($recentPayouts as $p):
                            $st = (string) $p['status'];
                            $badge = $st === 'paid' ? 'bg-success' : ($st === 'rejected' ? 'bg-danger' : ($st === 'approved' ? 'bg-info text-dark' : 'bg-warning text-dark'));
                        ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($p['payout_no']) ?><div class="text-muted" style="font-size:.7rem;"><?= date('d-m-Y H:i', strtotime($p['requested_at'])) ?></div></td>
                                <td>
                                    <div class="fw-semibold"><?= esc($p['supplier_name']) ?></div>
                                    <div class="text-muted" style="font-size:.72rem;"><?= esc($p['supplier_invoice_no'] ?: ($p['grn_no'] ?: 'General Settlement')) ?></div>
                                </td>
                                <td class="text-end fw-bold">₹<?= number_format((float) $p['requested_amount'], 2) ?></td>
                                <td class="text-end text-success fw-bold"><?= (float) $p['paid_amount'] > 0 ? '₹' . number_format((float) $p['paid_amount'], 2) : '-' ?></td>
                                <td><span class="badge bg-light text-dark border"><?= esc($p['payment_mode']) ?></span></td>
                                <td><span class="badge <?= $badge ?>"><?= esc(strtoupper($st)) ?></span></td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-secondary py-0 px-2" target="_blank" href="<?= base_url('Storestock/supplier-ledger/voucher/' . (int) $p['id']) ?>">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Raise Payout Request Modal -->
<div class="modal fade" id="hsmPayoutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="hsmPayoutForm" onsubmit="return hsmSubmitPayoutRequest(event)">
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-bold"><i class="bi bi-send-check me-1"></i> Send Supplier Payout Request to Accounts</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="supplier_id" id="poReqSupId">
                    <input type="hidden" name="grn_id" id="poReqGrnId">
                    <div class="alert alert-light border py-2 px-3 mb-3 small">
                        Supplier: <strong id="poReqSupName"></strong>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Invoice / GRN Ref</label>
                            <input type="text" name="supplier_invoice_no" id="poReqInvNo" class="form-control form-control-sm" placeholder="e.g. INV-2026-01">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Payout Amount (₹) *</label>
                            <input type="number" step="0.01" min="0.01" name="requested_amount" id="poReqAmt" class="form-control form-control-sm fw-bold" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Preferred Payment Mode</label>
                            <select name="payment_mode" class="form-select form-select-sm">
                                <option value="Cash">Cash (Hospital Accounts Cashbook)</option>
                                <option value="NEFT/RTGS">Bank Transfer (NEFT / RTGS)</option>
                                <option value="UPI">UPI</option>
                                <option value="Cheque">Cheque</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Remarks for Accounts</label>
                            <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Verified goods received...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-send me-1"></i> Submit to Accounts</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Opening Balance / Adjustment Modal -->
<div class="modal fade" id="hsmOpeningBalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="hsmOpeningBalForm" onsubmit="return hsmSubmitOpeningBal(event)">
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-bold"><i class="bi bi-plus-slash-minus me-1"></i> Supplier Opening Balance / Adjustment</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="supplier_id" id="obSupId">
                    <div class="alert alert-light border py-2 px-3 mb-3 small">Supplier: <strong id="obSupName"></strong></div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Entry Type</label>
                            <select name="entry_type" class="form-select form-select-sm">
                                <option value="opening_balance">Opening Payable (Credit +)</option>
                                <option value="debit_note">Debit Note / Discount (Debit -)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Amount (₹) *</label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm fw-bold" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Date</label>
                            <input type="date" name="entry_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Ref / Bill No</label>
                            <input type="text" name="ref_no" class="form-control form-control-sm" value="OPENING-BAL">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Remarks</label>
                            <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Carried forward from legacy ledger...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Save Entry</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.hsmFilterSuppliers = function () {
    var q = ($('#hsmSupSearch').val() || '').toLowerCase();
    $('#hsmSupListTable tbody tr').each(function () {
        var txt = ($(this).data('q') || '').toString();
        $(this).toggle(!q || txt.indexOf(q) !== -1);
    });
};

window.hsmOpenPayoutModal = function (supId, supName, grnId, invNo, amt) {
    $('#poReqSupId').val(supId);
    $('#poReqSupName').text(supName);
    $('#poReqGrnId').val(grnId || 0);
    $('#poReqInvNo').val(invNo || '');
    $('#poReqAmt').val(amt || '');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmPayoutModal')).show();
};

window.hsmSubmitPayoutRequest = function (e) {
    e.preventDefault();
    var csrf = hsmGetCsrf();
    var data = $('#hsmPayoutForm').serializeArray();
    data.push({ name: csrf.name, value: csrf.hash });
    $.post('<?= base_url('Storestock/supplier-ledger/payout-request') ?>', data, function (res) {
        hsmUpdateCsrf(res);
        if (res && res.ok) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmPayoutModal')).hide();
            hsmNotify('success', res.message);
            hsmLoad('<?= base_url('Storestock/supplier-ledger?supplier_id=') ?>' + $('#poReqSupId').val(), 'ledger');
        } else {
            hsmNotify('danger', (res && res.error) || 'Failed to raise payout.');
        }
    }, 'json');
    return false;
};

window.hsmOpenOpeningBalModal = function (supId, supName) {
    $('#obSupId').val(supId);
    $('#obSupName').text(supName);
    bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmOpeningBalModal')).show();
};

window.hsmSubmitOpeningBal = function (e) {
    e.preventDefault();
    var csrf = hsmGetCsrf();
    var data = $('#hsmOpeningBalForm').serializeArray();
    data.push({ name: csrf.name, value: csrf.hash });
    $.post('<?= base_url('Storestock/supplier-ledger/opening-balance') ?>', data, function (res) {
        hsmUpdateCsrf(res);
        if (res && res.ok) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('hsmOpeningBalModal')).hide();
            hsmNotify('success', res.message);
            hsmLoad('<?= base_url('Storestock/supplier-ledger?supplier_id=') ?>' + $('#obSupId').val(), 'ledger');
        } else {
            hsmNotify('danger', (res && res.error) || 'Failed to save entry.');
        }
    }, 'json');
    return false;
};
</script>
