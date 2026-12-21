<?php
$selectedPo = $selectedPo ?? null;
$poLines = $poLines ?? [];
$itemsJson = json_encode($items ?? [], JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-truck me-1"></i> New Goods Receipt Note (GRN) <?= $selectedPo ? '— Against ' . esc($selectedPo['po_code']) : '' ?></h6>
        <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/grn') ?>','grn')">Back to GRN List</button>
    </div>
    <div class="hsm-card-body">
        <form id="hsmGrnForm">
            <div class="row g-2 mb-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Link Purchase Order (Optional)</label>
                    <select class="form-select form-select-sm" name="po_id" id="grn_po_sel" onchange="if(this.value) hsmLoad('<?= base_url('Storestock/grn/new') ?>/' + this.value, 'grn');">
                        <option value="0">-- Direct / Emergency Purchase --</option>
                        <?php foreach (($openPos ?? []) as $op): ?>
                            <option value="<?= (int) $op['id'] ?>" <?= (int) ($selectedPo['id'] ?? 0) === (int) $op['id'] ? 'selected' : '' ?>>
                                <?= esc($op['po_code']) ?> — <?= esc($op['supplier_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Supplier *</label>
                    <select class="form-select form-select-sm" name="supplier_id" required>
                        <option value="">-- Select Supplier --</option>
                        <?php foreach (($suppliers ?? []) as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= (int) ($selectedPo['supplier_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Receiving Store Location</label>
                    <select class="form-select form-select-sm" name="location_id">
                        <?php foreach (($locations ?? []) as $l): ?>
                            <option value="<?= (int) $l['id'] ?>"><?= esc($l['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">GRN Date</label>
                    <input class="form-control form-control-sm" type="date" name="grn_date" value="<?= date('Y-m-d') ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Supplier Invoice No.</label>
                    <input class="form-control form-control-sm" name="supplier_invoice_no" placeholder="INV-...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Delivery Challan No.</label>
                    <input class="form-control form-control-sm" name="challan_no" placeholder="CH-...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Invoice Date</label>
                    <input class="form-control form-control-sm" type="date" name="invoice_date" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Overall QC Inspection (NABH)</label>
                    <select class="form-select form-select-sm" name="qc_status">
                        <option value="passed">Passed (Cold-Chain &amp; Seal OK)</option>
                        <option value="partial_rejected">Partial Rejected / Quarantine</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive mb-2">
                <table class="table table-sm table-bordered align-middle" style="font-size:.82rem;">
                    <thead class="table-light">
                        <tr>
                            <th style="min-width:190px;">Item</th>
                            <th style="min-width:105px;">Batch No *</th>
                            <th style="min-width:120px;">Expiry Date</th>
                            <th style="width:70px;">Rec Qty</th>
                            <th style="width:65px;">Free</th>
                            <th style="width:65px;">Rej</th>
                            <th style="width:65px;" title="Issue units per Purchase UOM">Conv ×</th>
                            <th style="width:85px;">Rate (₹)</th>
                            <th style="width:85px;">MRP (₹)</th>
                            <th style="width:65px;">GST %</th>
                            <th style="width:85px;">QC</th>
                            <th style="width:40px;"></th>
                        </tr>
                    </thead>
                    <tbody id="grnLinesBody"></tbody>
                    <tfoot>
                        <tr>
                            <td colspan="10" class="text-end fw-bold">Estimated Net Amount: <span id="grnNetTotal" class="text-primary">₹0.00</span></td>
                            <td colspan="2" class="text-center"><button type="button" class="btn btn-sm btn-outline-primary py-0" onclick="hsmAddGrnRow()">+ Item</button></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">QC / Receiving Remarks</label>
                    <input class="form-control form-control-sm" name="remarks" placeholder="Packaging intact, temperature verified, etc.">
                </div>
                <div class="col-md-6 text-end">
                    <input type="hidden" name="post_now" id="grn_post_now" value="1">
                    <button type="submit" class="btn btn-sm btn-outline-secondary" onclick="$('#grn_post_now').val(0)">Save Draft</button>
                    <button type="submit" class="btn btn-sm btn-success" onclick="$('#grn_post_now').val(1)"><i class="bi bi-check2-all"></i> Save &amp; Post to Batch Inventory</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var allItems = <?= $itemsJson ?>;
    var poLines = <?= json_encode($poLines, JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function buildOpts(selId) {
        var html = '<option value="">-- Item --</option>';
        allItems.forEach(function (it) {
            var s = Number(it.id) === Number(selId) ? 'selected' : '';
            html += '<option value="' + it.id + '" data-conv="' + (it.issue_per_purchase || 1) + '" data-cost="' + (it.unit_cost || 0) + '" data-mrp="' + (it.mrp || 0) + '" data-gst="' + (it.gst_percent || 0) + '" ' + s + '>' +
                $('<div>').text(it.name + ' [' + it.item_code + ']').html() + '</option>';
        });
        return html;
    }

    window.hsmAddGrnRow = function (ln) {
        ln = ln || {};
        var rem = ln.ordered_qty ? Math.max(0, Number(ln.ordered_qty) - Number(ln.received_qty || 0)) : 1;
        var tr = $('<tr>');
        tr.append('<td><input type="hidden" name="po_item_id[]" value="' + (ln.id || '') + '"><input type="hidden" name="ordered_qty[]" value="' + (ln.ordered_qty || 0) + '"><select class="form-select form-select-sm grn-item-sel" name="item_id[]" required>' + buildOpts(ln.item_id) + '</select></td>');
        tr.append('<td><input class="form-control form-control-sm" name="batch_no[]" placeholder="Batch" required></td>');
        tr.append('<td><input type="date" class="form-control form-control-sm" name="expiry_date[]"></td>');
        tr.append('<td><input type="number" step="0.01" min="0" class="form-control form-control-sm grn-calc" name="received_qty[]" value="' + rem + '"></td>');
        tr.append('<td><input type="number" step="0.01" min="0" class="form-control form-control-sm" name="free_qty[]" value="0"></td>');
        tr.append('<td><input type="number" step="0.01" min="0" class="form-control form-control-sm" name="rejected_qty[]" value="0"></td>');
        tr.append('<td><input type="number" step="0.01" min="1" class="form-control form-control-sm grn-conv" name="conversion_factor[]" value="' + (ln.issue_per_purchase || 1) + '"></td>');
        tr.append('<td><input type="number" step="0.01" min="0" class="form-control form-control-sm grn-calc grn-cost" name="unit_cost[]" value="' + (ln.unit_cost || 0) + '"></td>');
        tr.append('<td><input type="number" step="0.01" min="0" class="form-control form-control-sm grn-mrp" name="mrp[]" value="' + (ln.mrp || 0) + '"></td>');
        tr.append('<td><input type="number" step="0.01" min="0" class="form-control form-control-sm grn-calc grn-gst" name="gst_percent[]" value="' + (ln.gst_percent || 0) + '"></td>');
        tr.append('<td><select class="form-select form-select-sm" name="qc_pass[]"><option value="1">Pass</option><option value="0">Hold</option></select></td>');
        tr.append('<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger py-0" onclick="$(this).closest(\'tr\').remove(); hsmRecalcGrn();">&times;</button></td>');
        $('#grnLinesBody').append(tr);
        hsmRecalcGrn();
    };

    window.hsmRecalcGrn = function () {
        var net = 0;
        $('#grnLinesBody tr').each(function () {
            var q = parseFloat($(this).find('input[name="received_qty[]"]').val()) || 0;
            var c = parseFloat($(this).find('.grn-cost').val()) || 0;
            var g = parseFloat($(this).find('.grn-gst').val()) || 0;
            net += (q * c) * (1 + g / 100);
        });
        $('#grnNetTotal').text('₹' + net.toFixed(2));
    };

    $(document).off('change.hsmGrn', '.grn-item-sel').on('change.hsmGrn', '.grn-item-sel', function () {
        var o = $(this).find('option:selected');
        var tr = $(this).closest('tr');
        tr.find('.grn-conv').val(o.data('conv') || 1);
        tr.find('.grn-cost').val(o.data('cost') || 0);
        tr.find('.grn-mrp').val(o.data('mrp') || 0);
        tr.find('.grn-gst').val(o.data('gst') || 0);
        hsmRecalcGrn();
    });
    $(document).off('input.hsmGrn', '.grn-calc').on('input.hsmGrn', '.grn-calc', hsmRecalcGrn);

    if (poLines.length) {
        poLines.forEach(hsmAddGrnRow);
    } else {
        hsmAddGrnRow();
    }

    $('#hsmGrnForm').off('submit').on('submit', function (e) {
        e.preventDefault();
        hsmPost('<?= base_url('Storestock/grn/save') ?>', $(this).serialize(), function (res) {
            hsmNotify('success', res.message);
            hsmLoad('<?= base_url('Storestock/grn') ?>', 'grn');
        });
    });
})();
</script>
