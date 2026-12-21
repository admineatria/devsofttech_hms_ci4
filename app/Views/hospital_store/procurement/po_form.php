<?php
$po = $po ?? null;
$poItems = $poItems ?? [];
$itemsJson = json_encode($items ?? [], JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-file-earmark-plus me-1"></i> <?= $po ? 'Edit Purchase Order: ' . esc($po['po_code']) : 'New Purchase Order (PO)' ?></h6>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-warning" onclick="hsmLoadLowStockToPo()"><i class="bi bi-lightning"></i> Load Low-Stock Items</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/po') ?>','po')">Back to List</button>
        </div>
    </div>
    <div class="hsm-card-body">
        <form id="hsmPoForm">
            <input type="hidden" name="id" value="<?= (int) ($po['id'] ?? 0) ?>">
            <div class="row g-2 mb-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Supplier *</label>
                    <select class="form-select form-select-sm" name="supplier_id" required>
                        <option value="">-- Select Supplier --</option>
                        <?php foreach (($suppliers ?? []) as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= (int) ($po['supplier_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Order Date</label>
                    <input class="form-control form-control-sm" type="date" name="order_date" value="<?= esc($po['order_date'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Expected Delivery</label>
                    <input class="form-control form-control-sm" type="date" name="expected_date" value="<?= esc($po['expected_date'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Payment Terms</label>
                    <input class="form-control form-control-sm" name="payment_terms" value="<?= esc($po['payment_terms'] ?? 'Net 30 Days') ?>">
                </div>
            </div>

            <div class="table-responsive mb-2">
                <table class="table table-sm table-bordered align-middle" id="poLinesTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width:36%;">Item</th>
                            <th style="width:12%;">Order Qty</th>
                            <th style="width:15%;">Rate (₹ / Pur. UOM)</th>
                            <th style="width:10%;">GST %</th>
                            <th style="width:17%;" class="text-end">Line Total (₹)</th>
                            <th style="width:10%;" class="text-center">Remove</th>
                        </tr>
                    </thead>
                    <tbody id="poLinesBody"></tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="text-end fw-bold">Grand Total:</td>
                            <td class="text-end fw-bold text-primary" id="poGrandTotal">₹0.00</td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-primary py-0" onclick="hsmAddPoRow()">+ Row</button></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Remarks</label>
                    <input class="form-control form-control-sm" name="remarks" value="<?= esc($po['remarks'] ?? '') ?>" placeholder="Delivery instructions / notes">
                </div>
                <div class="col-md-6 text-end">
                    <input type="hidden" name="auto_approve" id="po_auto_approve" value="0">
                    <button type="submit" class="btn btn-sm btn-outline-primary" onclick="$('#po_auto_approve').val(0)">Save Draft</button>
                    <button type="submit" class="btn btn-sm btn-success" onclick="$('#po_auto_approve').val(1)"><i class="bi bi-check2-circle"></i> Save &amp; Approve PO</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var allItems = <?= $itemsJson ?>;
    var existingLines = <?= json_encode($poItems, JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function buildItemOptions(selectedId) {
        var html = '<option value="">-- Select Item --</option>';
        allItems.forEach(function (it) {
            var sel = Number(it.id) === Number(selectedId) ? 'selected' : '';
            html += '<option value="' + it.id + '" data-cost="' + (it.unit_cost || 0) + '" data-gst="' + (it.gst_percent || 0) + '" ' + sel + '>' +
                $('<div>').text(it.name + ' [' + it.item_code + '] (' + (it.purchase_uom || 'Unit') + ')').html() + '</option>';
        });
        return html;
    }

    window.hsmAddPoRow = function (line) {
        line = line || {};
        var tr = $('<tr>');
        tr.append('<td><select class="form-select form-select-sm po-item-sel" name="item_id[]" required>' + buildItemOptions(line.item_id) + '</select></td>');
        tr.append('<td><input type="number" step="0.01" min="0.01" class="form-control form-control-sm po-qty" name="ordered_qty[]" value="' + (line.ordered_qty || 1) + '" required></td>');
        tr.append('<td><input type="number" step="0.01" min="0" class="form-control form-control-sm po-cost" name="unit_cost[]" value="' + (line.unit_cost || 0) + '"></td>');
        tr.append('<td><input type="number" step="0.01" min="0" class="form-control form-control-sm po-gst" name="gst_percent[]" value="' + (line.gst_percent || 0) + '"></td>');
        tr.append('<td class="text-end fw-semibold po-line-total">0.00</td>');
        tr.append('<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger py-0" onclick="$(this).closest(\'tr\').remove(); hsmRecalcPo();">&times;</button></td>');
        $('#poLinesBody').append(tr);
        hsmRecalcPo();
    };

    window.hsmRecalcPo = function () {
        var grand = 0;
        $('#poLinesBody tr').each(function () {
            var q = parseFloat($(this).find('.po-qty').val()) || 0;
            var c = parseFloat($(this).find('.po-cost').val()) || 0;
            var g = parseFloat($(this).find('.po-gst').val()) || 0;
            var tot = (q * c) * (1 + g / 100);
            $(this).find('.po-line-total').text(tot.toFixed(2));
            grand += tot;
        });
        $('#poGrandTotal').text('₹' + grand.toFixed(2));
    };

    $(document).off('change.hsmPo', '.po-item-sel').on('change.hsmPo', '.po-item-sel', function () {
        var opt = $(this).find('option:selected');
        var tr = $(this).closest('tr');
        tr.find('.po-cost').val(opt.data('cost') || 0);
        tr.find('.po-gst').val(opt.data('gst') || 0);
        hsmRecalcPo();
    });

    $(document).off('input.hsmPo', '.po-qty, .po-cost, .po-gst').on('input.hsmPo', '.po-qty, .po-cost, .po-gst', hsmRecalcPo);

    window.hsmLoadLowStockToPo = function () {
        $.getJSON('<?= base_url('Storestock/po/low-stock') ?>', function (res) {
            if (!res.ok || !res.items || !res.items.length) {
                hsmNotify('warning', 'No low-stock items found.');
                return;
            }
            $('#poLinesBody').empty();
            res.items.forEach(function (it) {
                var target = Math.max(Number(it.max_stock_level || 0), Number(it.reorder_level || 10) * 2);
                var need = Math.max(1, target - Number(it.current_stock || 0));
                var conv = Math.max(1, Number(it.issue_per_purchase || 1));
                hsmAddPoRow({
                    item_id: it.id,
                    ordered_qty: Math.ceil(need / conv),
                    unit_cost: (Number(it.unit_cost || 0) * conv).toFixed(2),
                    gst_percent: it.gst_percent || 0
                });
            });
            hsmNotify('success', 'Loaded ' + res.items.length + ' low-stock items.');
        });
    };

    if (existingLines.length) {
        existingLines.forEach(hsmAddPoRow);
    } else {
        hsmAddPoRow();
    }

    $('#hsmPoForm').off('submit').on('submit', function (e) {
        e.preventDefault();
        hsmPost('<?= base_url('Storestock/po/save') ?>', $(this).serialize(), function (res) {
            hsmNotify('success', res.message);
            hsmLoad('<?= base_url('Storestock/po') ?>', 'po');
        });
    });
})();
</script>
