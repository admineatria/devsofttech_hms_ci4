<div class="table-responsive" style="max-height:500px;overflow-y:auto;">
    <table id="purchase_report_list" class="table table-bordered table-striped table-sm align-middle">
        <thead>
        <tr>
            <th>Invoice ID</th>
            <th>Supplier</th>
            <th>Date</th>
            <th>Amount</th>
            <th style="width:170px;">Action</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach (($purchase_list ?? []) as $row): ?>
            <tr <?= ((int) ($row->ischallan ?? 0) === 1) ? 'style="color:red;"' : '' ?>>
                <td>
                    <span class="fw-bold"><?= esc((string) ($row->Invoice_no ?? '')) ?></span>
                    <?php if (!empty($row->grn_number)): ?>
                        <br><span class="badge bg-success text-white" style="font-size:0.72rem;letter-spacing:0.3px;"><i class="fas fa-boxes me-1"></i>GRN: <?= esc($row->grn_number) ?></span>
                    <?php else: ?>
                        <br><span class="badge bg-secondary text-white" style="font-size:0.72rem;letter-spacing:0.3px;"><i class="fas fa-file-invoice me-1"></i>Direct Purchase</span>
                    <?php endif; ?>
                </td>
                <td><?= esc($row->name_supplier ?? '') ?></td>
                <td><?= esc((string) ($row->str_date_of_invoice ?? $row->date_of_invoice ?? '')) ?></td>
                <td><strong><?= number_format((float) ($row->tamount ?? 0), 2) ?></strong></td>
                <td>
                    <div class="d-flex gap-1">
                        <button onclick="var t = document.getElementById('searchresult') ? 'searchresult' : 'medical-main'; load_form_div('<?= base_url('Medical/PurchaseMasterEdit/' . (int) ($row->id ?? 0)) ?>', t, 'Purchase Master Edit');" type="button" class="btn btn-warning btn-sm" title="View & Edit Invoice"><i class="fas fa-edit me-1"></i>View & Edit</button>
                        <?php 
                        $soldQty = (float)($row->total_sold_qty ?? 0);
                        if ($soldQty <= 0.0001): 
                        ?>
                            <button onclick="delete_invoice(<?= (int) ($row->id ?? 0) ?>, '<?= esc((string) ($row->Invoice_no ?? '')) ?>')" type="button" class="btn btn-outline-danger btn-sm" title="Delete un-dispensed invoice"><i class="fas fa-trash me-1"></i>Delete</button>
                        <?php else: ?>
                            <button type="button" class="btn btn-secondary btn-sm opacity-50" disabled title="Cannot delete: <?= $soldQty ?> unit(s) already dispensed/sold"><i class="fas fa-lock me-1"></i>Sold</button>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
(function () {
    if (window.jQuery && $.fn.DataTable) {
        if ($.fn.DataTable.isDataTable('#purchase_report_list')) {
            $('#purchase_report_list').DataTable().destroy();
        }
        $('#purchase_report_list').DataTable({
            pageLength: 25,
            order: [[0, 'desc']]
        });
    }

    window.delete_invoice = function (invId, invNo) {
        var promptMsg = invNo 
            ? 'Are you sure you want to delete Invoice #' + invNo + '?\n\nThis will remove the duplicate purchase invoice and its stock batches from the system.' 
            : 'Are you sure you want to delete this invoice?';
        if (!confirm(promptMsg)) {
            return;
        }
        $.post('<?= base_url('Medical/purchase_invoice_delete') ?>/' + invId, {}, function (data) {
            if (!data || (data.is_delete || 0) === 0) {
                notify('error', 'Cannot Delete', (data && data.show_text) ? data.show_text : 'Unable to delete invoice');
                return;
            }
            notify('success', 'Deleted', data.show_text || 'Invoice deleted successfully');
            $('#purchase-search-form').trigger('submit');
        }, 'json');
    };
})();
</script>
