<br /><br />
<style>
  #example1_length select {
    min-width: 72px;
    padding-right: 1.75rem;
  }
</style>
<div class="box">
<div class="box-header d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
  <h3 class="box-title mb-0">Patient Search Results</h3>
  <?php if (! empty($client_mode)) : ?>
    <span class="badge bg-success-subtle text-success border border-success-subtle">
      <i class="bi bi-lightning-charge-fill me-1"></i>Instant Client Filter (<?= (int) ($records_filtered ?? 0) ?> records) — search by Name, Relative/Father Name, UHID, Age or Date
    </span>
  <?php else : ?>
    <span class="badge bg-secondary-subtle text-secondary border">
      Server Paging (<?= number_format((int) ($records_filtered ?? 0)) ?> records) — search includes Name &amp; Relative/Father Name
    </span>
  <?php endif; ?>
</div>
<!-- /.box-header -->
<div class="box-body">
  <table id="example1" class="table table-bordered table-striped TableData">
    <thead>
    <tr>
      <th>Sr.No.</th>
      <th>Patient/UHID Code</th>
      <th>Name {Relative Name}</th>
      <th>Age</th>
      <th>Last Visit</th>
      <th>Insurance</th>
      <th>Patient History</th>
    </tr>
    </thead>
    <tbody>
    </tbody>
    <tfoot>
    <tr>
      <th>Sr.No.</th>
      <th>Patient/UHID Code</th>
      <th>Name {Relative Name}</th>
      <th>Age</th>
      <th>Last Visit</th>
      <th>Insurance</th>
      <th>Patient History</th>
    </tr>
    </tfoot>
  </table>
</div>
<!-- /.box-body -->
</div>

<script>
(function() {
    var searchQuery = '<?= esc($search_query ?? '', 'js') ?>';
    var advancedFilters = <?= json_encode($advanced_filters ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    var isClientMode = <?= ! empty($client_mode) ? 'true' : 'false' ?>;
    var clientRows = <?= ! empty($client_mode)
        ? json_encode($client_rows ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
        : '[]' ?>;

    if (window.jQuery && $.fn.DataTable) {
        var dtConfig = {
            processing: !isClientMode,
            serverSide: !isClientMode,
            searching: true,
            lengthChange: true,
            columns: [
                { data: 0, orderable: false },
                { data: 1, orderable: true },
                { data: 2, orderable: true },
                { data: 3, orderable: true },
                { data: 4, orderable: true },
                { data: 5, orderable: true },
                { data: 6, orderable: false }
            ],
            order: isClientMode ? [] : [[4, 'desc']],
            pageLength: 30,
            lengthMenu: [[10, 25, 30, 50, 100, -1], [10, 25, 30, 50, 100, "All"]],
            language: {
                processing: '<i class="fa fa-spinner fa-spin fa-3x fa-fw"></i><span class="sr-only">Loading...</span>',
                emptyTable: searchQuery ? 'No patients found matching your search' : 'No patients available for the selected criteria',
                info: 'Showing _START_ to _END_ of _TOTAL_ patients',
                infoEmpty: 'Showing 0 to 0 of 0 patients',
                infoFiltered: '(filtered from _MAX_ total patients)',
                lengthMenu: 'Show _MENU_ patients per page',
                search: 'Filter Results:',
                searchPlaceholder: 'Name, Father/Relative, UHID...',
                zeroRecords: 'No matching patients found'
            }
        };

        if (isClientMode) {
            dtConfig.data = clientRows;
            dtConfig.deferRender = true;
        } else {
            dtConfig.ajax = {
                url: '<?= base_url('billing/patient/search_ajax') ?>',
                type: 'GET',
                data: function(d) {
                    d.search_query = searchQuery;
                    d.dt_search = d.search && d.search.value ? d.search.value : '';
                    d.adv_search_by = advancedFilters.adv_search_by || '';
                    d.adv_search_value = advancedFilters.adv_search_value || '';
                    d.adv_age_mode = advancedFilters.adv_age_mode || '';
                    d.adv_age_value = advancedFilters.adv_age_value || '';
                    d.adv_age_from = advancedFilters.adv_age_from || '';
                    d.adv_age_to = advancedFilters.adv_age_to || '';
                    d.adv_age_tolerance = advancedFilters.adv_age_tolerance || '2';
                }
            };
        }

        $('#example1').DataTable(dtConfig);
    }
})();
</script>
