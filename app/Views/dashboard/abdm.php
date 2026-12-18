<?php
$rangeCreated   = (int) ($rangeTotals['abha_created'] ?? 0);
$rangeVerified  = (int) ($rangeTotals['abha_verified'] ?? 0);
$rangeRecords   = (int) ($rangeTotals['records_linked'] ?? 0);
$rangeTokens    = (int) ($rangeTotals['opd_tokens'] ?? 0);

$totalCreated   = (int) ($abdmSummary['abha_created_total'] ?? 0);
$totalVerified  = (int) ($abdmSummary['abha_verified_total'] ?? 0);
$totalRecords   = (int) ($abdmSummary['records_linked_total'] ?? 0);
$totalTokens    = (int) ($abdmSummary['opd_tokens_total'] ?? 0);

$monthCreated   = (int) ($abdmSummary['abha_created_month'] ?? 0);
$monthVerified  = (int) ($abdmSummary['abha_verified_month'] ?? 0);
$monthRecords   = (int) ($abdmSummary['records_linked_month'] ?? 0);
$monthTokens    = (int) ($abdmSummary['opd_tokens_month'] ?? 0);

$hiTypeRows     = $hiTypeRows ?? [];
$recentAbha     = $recentAbha ?? [];
$recentRecords  = $recentRecords ?? [];
$trendLabels    = $trendLabels ?? [];
$trendCreated   = $trendCreated ?? [];
$trendVerified  = $trendVerified ?? [];
$trendRecords   = $trendRecords ?? [];

$maxHiType = max(array_merge([1], array_map(static fn (array $row): int => (int) ($row['total'] ?? 0), $hiTypeRows)));
?>

<div class="pagetitle d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div>
        <h1>ABDM Insights Dashboard</h1>
        <div class="text-muted small">ABHA creation, ABHA verification, digital health records linked, and Scan &amp; Share activity</div>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary btn-sm" type="button" onclick="load_form('<?= base_url('AbdmTaskBoard') ?>','ABDM Work Task Board');">
            <i class="bi bi-kanban"></i> ABDM Task Board
        </button>
        <button class="btn btn-light btn-sm" type="button" onclick="load_form('<?= base_url('dashboard') ?>','Dashboard');">
            <i class="bi bi-arrow-left"></i> Main Dashboard
        </button>
    </div>
</div>

<section class="section dashboard dashboard-detail">
    <div class="card dashboard-filter-card">
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-sm-4 col-lg-2">
                    <label class="form-label" for="abdm_from_date">From date</label>
                    <input class="form-control" id="abdm_from_date" type="date" value="<?= esc($fromDate) ?>">
                </div>
                <div class="col-sm-4 col-lg-2">
                    <label class="form-label" for="abdm_to_date">To date</label>
                    <input class="form-control" id="abdm_to_date" type="date" value="<?= esc($toDate) ?>">
                </div>
                <div class="col-sm-4 col-lg-2">
                    <button class="btn btn-primary w-100" id="abdm_apply_range" type="button">
                        <i class="bi bi-funnel"></i> Apply
                    </button>
                </div>
                <div class="col-lg-6">
                    <div class="btn-group w-100" role="group" aria-label="ABDM quick date range">
                        <button class="btn btn-outline-secondary abdm-range" data-mode="days" data-days="0" type="button">Today</button>
                        <button class="btn btn-outline-secondary abdm-range" data-mode="days" data-days="6" type="button">7 days</button>
                        <button class="btn btn-outline-secondary abdm-range" data-mode="month" type="button">This Month</button>
                        <button class="btn btn-outline-secondary abdm-range" data-mode="days" data-days="29" type="button">30 days</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <?php
        $kpiCards = [
            ['ABHA Verified', $rangeVerified, $monthVerified, $totalVerified, 'bi-patch-check', 'primary'],
            ['New ABHA Created', $rangeCreated, $monthCreated, $totalCreated, 'bi-person-badge', 'success'],
            ['Digital Records Linked', $rangeRecords, $monthRecords, $totalRecords, 'bi-file-earmark-medical', 'info'],
            ['Scan & Share Tokens', $rangeTokens, $monthTokens, $totalTokens, 'bi-qr-code-scan', 'warning'],
        ];
        foreach ($kpiCards as [$label, $rangeVal, $monthVal, $totalVal, $icon, $tone]) : ?>
            <div class="col-6 col-xl-3">
                <div class="card h-100 dashboard-kpi">
                    <div class="card-body">
                        <div class="dashboard-kpi-icon text-bg-<?= $tone ?>">
                            <i class="bi <?= $icon ?>"></i>
                        </div>
                        <div>
                            <div class="dashboard-kpi-value"><?= esc(number_format($rangeVal)) ?></div>
                            <div class="fw-semibold small"><?= esc($label) ?></div>
                            <div class="text-muted" style="font-size: 11px;">
                                Month: <strong><?= esc(number_format($monthVal)) ?></strong>
                                &middot;
                                Overall: <strong><?= esc(number_format($totalVal)) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title">
                        ABDM Daily Trend
                        <span>| <?= esc(date('d M', strtotime($fromDate))) ?> - <?= esc(date('d M Y', strtotime($toDate))) ?></span>
                    </h5>
                    <div style="height: 270px;">
                        <canvas id="abdmDetailTrendChart" style="height: 270px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title">Digital Records by HI Type <span>| Selected Period</span></h5>
                    <?php if (empty($hiTypeRows)) : ?>
                        <div class="dashboard-empty">No digital health records linked in this period.</div>
                    <?php else : ?>
                        <div class="dashboard-bars">
                            <?php foreach ($hiTypeRows as $row) : ?>
                                <div class="dashboard-bar-row">
                                    <div class="d-flex justify-content-between gap-3">
                                        <span><?= esc((string) ($row['label'] ?? 'Other')) ?></span>
                                        <strong><?= (int) ($row['total'] ?? 0) ?></strong>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-primary" style="width:<?= round((((int) ($row['total'] ?? 0)) / $maxHiType) * 100, 1) ?>%"></div>
                                    </div>
                                    <div class="small text-muted">
                                        <?= (int) ($row['patients'] ?? 0) ?> unique patient<?= (int) ($row['patients'] ?? 0) === 1 ? '' : 's' ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title">Recent ABHA Activity <span>| Latest 25 in Range</span></h5>
                    <?php if (empty($recentAbha)) : ?>
                        <div class="dashboard-empty">No ABHA verifications or creations recorded in this period.</div>
                    <?php else : ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Patient</th>
                                        <th>ABHA Number</th>
                                        <th>Type</th>
                                        <th class="text-end">Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentAbha as $row) : ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold"><?= esc((string) ($row['p_fname'] ?? '')) ?></div>
                                                <div class="text-muted small"><?= esc((string) ($row['p_code'] ?? '')) ?></div>
                                            </td>
                                            <td>
                                                <div><?= esc((string) ($row['abha_number'] ?? '')) ?></div>
                                                <?php if (! empty($row['abha_address'])) : ?>
                                                    <div class="text-muted small"><?= esc((string) $row['abha_address']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (! empty($row['abha_created_in_hms'])) : ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle">New Created</span>
                                                <?php else : ?>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Verified</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end small text-muted">
                                                <?= ! empty($row['activity_at']) ? esc(date('d M, h:i A', strtotime((string) $row['activity_at']))) : '-' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title">Recent Digital Records Linked <span>| Latest 25 in Range</span></h5>
                    <?php if (empty($recentRecords)) : ?>
                        <div class="dashboard-empty">No digital health records linked in this period.</div>
                    <?php else : ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Patient</th>
                                        <th>HI Type</th>
                                        <th>Status</th>
                                        <th class="text-end">Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentRecords as $row) : ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold"><?= esc((string) ($row['p_fname'] ?? 'Patient')) ?></div>
                                                <div class="text-muted small"><?= esc((string) ($row['p_code'] ?? $row['abha_id'] ?? '')) ?></div>
                                            </td>
                                            <td>
                                                <div><?= esc((string) ($row['hi_type'] ?? '')) ?></div>
                                                <?php if (! empty($row['care_context_reference'])) : ?>
                                                    <div class="text-muted small"><?= esc((string) $row['care_context_reference']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info-subtle text-info border border-info-subtle text-uppercase">
                                                    <?= esc((string) ($row['push_status'] ?? 'linked')) ?>
                                                </span>
                                            </td>
                                            <td class="text-end small text-muted">
                                                <?= ! empty($row['linked_time']) ? esc(date('d M, h:i A', strtotime((string) $row['linked_time']))) : '-' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?= view('dashboard/partials/detail_assets') ?>
<script src="<?= base_url('assets/vendor/chart.js/chart.umd.js') ?>"></script>
<script>
(function () {
    function ymd(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    function loadRange(from, to) {
        load_form('<?= base_url('dashboard/abdm') ?>?from_date=' + encodeURIComponent(from) + '&to_date=' + encodeURIComponent(to), 'ABDM Insights Dashboard');
    }

    $('#abdm_apply_range').off('click.abdmDash').on('click.abdmDash', function () {
        loadRange($('#abdm_from_date').val(), $('#abdm_to_date').val());
    });

    $('.abdm-range').off('click.abdmDash').on('click.abdmDash', function () {
        var end = new Date();
        var start = new Date();
        if ($(this).data('mode') === 'month') {
            start = new Date(end.getFullYear(), end.getMonth(), 1);
        } else {
            start.setDate(end.getDate() - Number($(this).data('days') || 0));
        }
        loadRange(ymd(start), ymd(end));
    });

    var ctx = document.getElementById('abdmDetailTrendChart');
    if (ctx && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($trendLabels) ?>,
                datasets: [
                    {
                        label: 'ABHA Verified',
                        data: <?= json_encode($trendVerified) ?>,
                        backgroundColor: 'rgba(13, 110, 253, 0.8)',
                        borderRadius: 4
                    },
                    {
                        label: 'New ABHA Created',
                        data: <?= json_encode($trendCreated) ?>,
                        backgroundColor: 'rgba(25, 135, 84, 0.85)',
                        borderRadius: 4
                    },
                    {
                        label: 'Digital Records Linked',
                        data: <?= json_encode($trendRecords) ?>,
                        backgroundColor: 'rgba(111, 66, 193, 0.8)',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                },
                plugins: {
                    legend: { position: 'top' }
                }
            }
        });
    }
})();
</script>
