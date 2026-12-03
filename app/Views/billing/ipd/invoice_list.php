<style>
    .ipd-inv-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }
    .ipd-inv-filters {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 12px 16px;
    }
    .ipd-inv-pills .btn {
        border-radius: 20px !important;
        font-weight: 600;
        font-size: 12px;
        padding: 4px 12px;
    }
    .date-filter-inline {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: nowrap;
    }
    #native-date-range {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: nowrap;
    }
    .native-date-input {
        min-width: 135px;
        flex: 1 1 0;
    }
    #ipd-invoice-grid thead tr.ipd-inv-hdr th {
        background: #f8fafc;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
        padding: 9px 8px;
    }
    #ipd-invoice-grid thead tr.ipd-inv-search td {
        background: #fff;
        padding: 6px 6px;
        border-bottom: 1px solid #e2e8f0;
    }
    #ipd-invoice-grid thead tr.ipd-inv-search input {
        font-size: 12px;
        padding: 4px 8px;
        border-radius: 6px;
        border-color: #cbd5e1;
    }
    #ipd-invoice-grid tbody td {
        padding: 8px 8px;
        vertical-align: middle;
        border-color: #f1f5f9;
        font-size: 13px;
    }
    #ipd-invoice-grid tbody tr:hover {
        background-color: #f8fafc;
    }
    @media (max-width: 991.98px) {
        .date-filter-inline { flex-wrap: wrap; }
        #native-date-range { width: 100%; }
        .native-date-input { min-width: 0; width: calc(50% - 3px); flex: 1 1 calc(50% - 3px); }
    }
</style>

<div class="col-md-12">
    <div class="ipd-inv-card">
        <!-- Header Bar -->
        <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 border-bottom">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-archive text-primary me-2"></i>IPD Archive &amp; Invoices (All IPDs)</h5>
                <span class="small text-muted d-none d-md-inline">Find discharged &amp; historical IPD admissions</span>
            </div>
            <div class="ipd-inv-pills d-flex flex-wrap align-items-center gap-1" id="ipdStatusFilterPills">
                <button type="button" class="btn btn-sm btn-outline-primary active" data-status="">All IPDs</button>
                <button type="button" class="btn btn-sm btn-outline-primary" data-status="0"><i class="bi bi-hospital me-1"></i>Admitted</button>
                <button type="button" class="btn btn-sm btn-outline-success" data-status="1"><i class="bi bi-check-circle me-1"></i>Discharged</button>
            </div>
        </div>

        <!-- Date Range & Reset Filter Bar -->
        <div class="ipd-inv-filters">
            <div class="row g-2 align-items-center">
                <div class="col-lg-6 col-md-8">
                    <div class="date-filter-inline">
                        <label class="form-check form-switch d-flex align-items-center gap-2 mb-0 text-nowrap small fw-semibold text-dark" style="cursor:pointer;">
                            <input class="form-check-input mt-0" type="checkbox" id="chk_date" name="chk_date">
                            <span>Date Filter</span>
                        </label>
                        <div id="reportrange" class="form-control form-control-sm flex-grow-1 bg-white" style="cursor: pointer; min-width: 210px;">
                            <i class="bi bi-calendar3 text-primary me-1"></i>
                            <span></span>
                        </div>
                        <div id="native-date-range" class="d-none align-items-center flex-wrap gap-2 flex-grow-1">
                            <input type="date" id="date_from" class="form-control form-control-sm native-date-input" aria-label="From date">
                            <input type="date" id="date_to" class="form-control form-control-sm native-date-input" aria-label="To date">
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-4">
                    <select class="form-select form-select-sm" id="ipd_admit_type" name="ipd_admit_type" title="Date filter applies to">
                        <option value="-1">Date: Admit or Discharge</option>
                        <option value="0">Date: Admission Date Only</option>
                        <option value="1">Date: Discharge Date Only</option>
                    </select>
                </div>
                <div class="col-lg-3 col-md-12 text-lg-end">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnIpdArchiveReset">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filters
                    </button>
                </div>
            </div>
        </div>

        <div class="card-body p-3">
            <div class="alert alert-warning d-none" id="datatable-missing">
                DataTable plugin is not loaded. Please include jQuery DataTables to enable filtering.
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 TableData" id="ipd-invoice-grid" width="100%">
                    <thead>
                        <tr class="ipd-inv-hdr">
                            <th>IPD Code</th>
                            <th>UHID</th>
                            <th>Patient Name</th>
                            <th>Payer</th>
                            <th>Claim / Member</th>
                            <th>Doctor</th>
                            <th>Status</th>
                            <th>Admit Date</th>
                            <th>Discharge</th>
                            <th>Outcome</th>
                            <th class="text-end">Action</th>
                        </tr>
                        <tr class="ipd-inv-search">
                            <td><input class="form-control form-control-sm ipd-col-search" type="text" data-column="0" placeholder="IPD code..."></td>
                            <td><input class="form-control form-control-sm ipd-col-search" type="text" data-column="1" placeholder="UHID..."></td>
                            <td><input class="form-control form-control-sm ipd-col-search" type="text" data-column="2" placeholder="Patient name..."></td>
                            <td><input class="form-control form-control-sm ipd-col-search" type="text" data-column="3" placeholder="PMJAY / Direct"></td>
                            <td><input class="form-control form-control-sm ipd-col-search" type="text" data-column="4" placeholder="Claim / Mem ID"></td>
                            <td><input class="form-control form-control-sm ipd-col-search" type="text" data-column="5" placeholder="Doctor..."></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="mt-2" id="show_msg"></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<script>
    $(document).ready(function() {
        if (!$.fn || !$.fn.DataTable) {
            $('#datatable-missing').removeClass('d-none');
            return;
        }

        var dateFilterReady = (typeof window.moment === 'function') && $.fn && (typeof $.fn.daterangepicker === 'function');
        var start = null;
        var end = null;
        var startIso = '<?= date('Y-m-d') ?>';
        var endIso = '<?= date('Y-m-d') ?>';

        function getNativeRange() {
            var from = ($('#date_from').val() || '').toString().trim();
            var to = ($('#date_to').val() || '').toString().trim();

            if (from === '' && to !== '') from = to;
            if (to === '' && from !== '') to = from;
            if (from === '' && to === '') { from = startIso; to = endIso; }
            if (from > to) { var tmp = from; from = to; to = tmp; }

            return { from: from, to: to };
        }

        function fmtYmd(dateValue) {
            if (!dateValue) return '';
            if (typeof dateValue.format === 'function') return dateValue.format('YYYY-MM-DD');
            var txt = String(dateValue || '').trim();
            return /^\d{4}-\d{2}-\d{2}/.test(txt) ? txt.substring(0, 10) : '';
        }

        function getActiveRange() {
            return dateFilterReady ? { from: fmtYmd(start), to: fmtYmd(end) } : getNativeRange();
        }

        if (dateFilterReady) {
            start = moment();
            end = moment();
            startIso = start.format('YYYY-MM-DD');
            endIso = end.format('YYYY-MM-DD');

            function cb(startDate, endDate) {
                $('#reportrange span').html(startDate.format('DD MMM YYYY') + ' - ' + endDate.format('DD MMM YYYY'));
                startIso = startDate.format('YYYY-MM-DD');
                endIso = endDate.format('YYYY-MM-DD');
            }

            $('#reportrange').daterangepicker({
                startDate: start,
                endDate: end,
                ranges: {
                    'Today': [moment(), moment()],
                    'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                    'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
                }
            }, cb);

            cb(start, end);
        } else {
            $('#reportrange').addClass('d-none');
            $('#native-date-range').removeClass('d-none').addClass('d-flex');
            $('#date_from').val(startIso);
            $('#date_to').val(endIso);
        }

        var dataTable = $('#ipd-invoice-grid').DataTable({
            order: [[0, 'desc']],
            orderCellsTop: true,
            pageLength: 25,
            processing: true,
            serverSide: true,
            columnDefs: [
                { targets: [10], orderable: false, searchable: false, className: 'text-end' }
            ],
            ajax: {
                url: "<?= base_url('billing/ipd/list') ?>",
                type: 'post',
                data: {
                    '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
                },
                error: function() {
                    $('#show_msg').html('<div class="alert alert-danger py-2 mb-0 small">Unable to load IPD records from server.</div>');
                }
            }
        });

        $('#ipd-invoice-grid_filter').css('display', 'none');

        function applyDateFilter() {
            if ($('#chk_date').is(':checked')) {
                var choAdmitType = $('#ipd_admit_type').val();
                var range = getActiveRange();
                dataTable.columns(7).search(range.from + '/' + range.to + '/' + choAdmitType).draw();
            } else {
                dataTable.columns(7).search('').draw();
            }
        }

        $('#chk_date').on('change', applyDateFilter);
        $('#ipd_admit_type').on('change', function() {
            if ($('#chk_date').is(':checked')) {
                applyDateFilter();
            }
        });
        $('#date_from, #date_to').on('change', function() {
            if (!dateFilterReady && $('#chk_date').is(':checked')) {
                applyDateFilter();
            }
        });

        $('#reportrange').on('apply.daterangepicker', function(ev, picker) {
            if (!dateFilterReady) return;
            start = picker.startDate;
            end = picker.endDate;
            startIso = start.format('YYYY-MM-DD');
            endIso = end.format('YYYY-MM-DD');
            if ($('#chk_date').is(':checked')) {
                applyDateFilter();
            }
        });

        // Quick Status Pills (All / Admitted / Discharged)
        $('#ipdStatusFilterPills button').on('click', function() {
            $('#ipdStatusFilterPills button').removeClass('active');
            $(this).addClass('active');
            var st = String($(this).data('status') ?? '');
            dataTable.columns(6).search(st).draw();
        });

        // Debounced per-column search
        var colSearchTimer = null;
        $('.ipd-col-search').on('input', function() {
            var i = $(this).attr('data-column');
            var v = $(this).val();
            clearTimeout(colSearchTimer);
            colSearchTimer = setTimeout(function() {
                dataTable.columns(i).search(v).draw();
            }, 220);
        });

        // Reset All Filters
        $('#btnIpdArchiveReset').on('click', function() {
            $('.ipd-col-search').val('');
            $('#chk_date').prop('checked', false);
            $('#ipd_admit_type').val('-1');
            $('#ipdStatusFilterPills button').removeClass('active');
            $('#ipdStatusFilterPills button[data-status=""]').addClass('active');
            dataTable.columns().search('').draw();
        });

        <?php if (! empty($ipdCode)) : ?>
        var ipdCodeFilter = <?= json_encode((string) $ipdCode) ?>;
        $('input[data-column="0"]').val(ipdCodeFilter);
        dataTable.columns(0).search(ipdCodeFilter).draw();
        <?php endif; ?>
    });
</script>
