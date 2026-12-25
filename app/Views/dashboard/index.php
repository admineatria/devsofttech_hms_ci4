<?php
$opdToday = $opd_today ?? 0;
$opdLast7Days = $opd_last_7_days ?? 0;
$admitToday = $admit_today ?? 0;
$dischargeToday = $discharge_today ?? 0;
$currentIpd = $current_ipd ?? 0;
$currentOrgIpd = $current_org_ipd ?? 0;
$diagnosisToday = $diagnosis_today ?? 0;
$diagnosisCompletedToday = $diagnosis_completed_today ?? 0;
$opdOrgList = $opd_org_list ?? [];
$opdDoctorList = $opd_doctor_list ?? [];
$ipdDoctorList = $ipd_doctor_list ?? [];
$ipdOrgList = $ipd_org_list ?? [];
$trendLabels = $trend_labels ?? [];
$trendOpd = $trend_opd ?? [];
$trendIpd = $trend_ipd ?? [];
$abdm = $abdm_insights ?? [];
$abhaVerifiedToday = (int) ($abdm['abha_verified_today'] ?? 0);
$abhaVerifiedMonth = (int) ($abdm['abha_verified_month'] ?? 0);
$abhaVerifiedTotal = (int) ($abdm['abha_verified_total'] ?? 0);
$abhaCreatedToday = (int) ($abdm['abha_created_today'] ?? 0);
$abhaCreatedMonth = (int) ($abdm['abha_created_month'] ?? 0);
$abhaCreatedTotal = (int) ($abdm['abha_created_total'] ?? 0);
$recordsLinkedToday = (int) ($abdm['records_linked_today'] ?? 0);
$recordsLinkedMonth = (int) ($abdm['records_linked_month'] ?? 0);
$recordsLinkedTotal = (int) ($abdm['records_linked_total'] ?? 0);
$opdTokensToday = (int) ($abdm['opd_tokens_today'] ?? 0);
$opdTokensMonth = (int) ($abdm['opd_tokens_month'] ?? 0);
$opdTokensTotal = (int) ($abdm['opd_tokens_total'] ?? 0);
$trendAbhaCreated = $abdm['trend_abha_created'] ?? [];
$trendAbhaVerified = $abdm['trend_abha_verified'] ?? [];
$trendRecordsLinked = $abdm['trend_records_linked'] ?? [];
?>

<div class="pagetitle">
    <h1>Dashboard</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
            <li class="breadcrumb-item active">Dashboard</li>
        </ol>
    </nav>
</div>

<section class="section dashboard">
    <div class="row g-3 mb-3">
        <div class="col-xxl col-md-6">
            <div class="card info-card sales-card dashboard-drill-card h-100 mb-0" role="button" tabindex="0" data-dashboard-url="<?= base_url('dashboard/opd') ?>" data-dashboard-title="OPD Dashboard">
                <div class="card-body">
                    <h5 class="card-title">OPD <span>| Today</span></h5>
                    <div class="d-flex align-items-center">
                        <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                            <i class="bi bi-person-plus"></i>
                        </div>
                        <div class="ps-3">
                            <h6><?= esc((string) $opdToday) ?></h6>
                            <span class="text-muted small pt-1">Last 7 days: <?= esc((string) $opdLast7Days) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl col-md-6">
            <div class="card info-card revenue-card dashboard-drill-card h-100 mb-0" role="button" tabindex="0" data-dashboard-url="<?= base_url('dashboard/ipd') ?>" data-dashboard-title="IPD Dashboard">
                <div class="card-body">
                    <h5 class="card-title">Admit & Discharge <span>| Today</span></h5>
                    <div class="d-flex align-items-center">
                        <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                            <i class="bi bi-clipboard2-pulse"></i>
                        </div>
                        <div class="ps-3">
                            <h6><?= esc((string) $admitToday) ?> / <?= esc((string) $dischargeToday) ?></h6>
                            <span class="text-muted small pt-1">Admit / Discharge</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl col-md-6">
            <div class="card info-card customers-card dashboard-drill-card h-100 mb-0" role="button" tabindex="0" data-dashboard-url="<?= base_url('dashboard/ipd') ?>" data-dashboard-title="IPD Dashboard">
                <div class="card-body">
                    <h5 class="card-title">Current IPD <span>| In-house</span></h5>
                    <div class="d-flex align-items-center">
                        <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                            <i class="bi bi-hospital"></i>
                        </div>
                        <div class="ps-3">
                            <h6><?= esc((string) $currentIpd) ?></h6>
                            <span class="text-muted small pt-1">Org cases: <?= esc((string) $currentOrgIpd) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl col-md-6">
            <div class="card info-card dashboard-drill-card h-100 mb-0" role="button" tabindex="0" data-dashboard-url="<?= base_url('dashboard/diagnosis') ?>" data-dashboard-title="Diagnosis Dashboard">
                <div class="card-body">
                    <h5 class="card-title">Diagnosis <span>| Today</span></h5>
                    <div class="d-flex align-items-center"><div class="card-icon rounded-circle d-flex align-items-center justify-content-center"><i class="bi bi-clipboard2-pulse"></i></div><div class="ps-3"><h6><?= esc((string) $diagnosisToday) ?></h6><span class="text-muted small pt-1">Completed: <?= esc((string) $diagnosisCompletedToday) ?></span></div></div>
                </div>
            </div>
        </div>

        <div class="col-xxl col-md-6">
            <div class="card info-card h-100 mb-0">
                <div class="card-body">
                    <h5 class="card-title">Daily Trend <span>| Current Month</span></h5>
                    <div class="d-flex align-items-center">
                        <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                            <i class="bi bi-bar-chart"></i>
                        </div>
                        <div class="ps-3">
                            <h6><?= esc((string) array_sum($trendOpd)) ?> / <?= esc((string) array_sum($trendIpd)) ?></h6>
                            <span class="text-muted small pt-1">OPD / IPD total (this month)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                    <i class="bi bi-shield-check me-1"></i>ABDM Insights
                </span>
                <span class="text-muted small">Today &amp; Current Month ABHA / Digital Health Record Status</span>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="load_form('<?= base_url('dashboard/abdm') ?>','ABDM Insights Dashboard');">
                <i class="bi bi-graph-up-arrow me-1"></i>Detailed ABDM Insights
            </button>
        </div>

        <div class="col-xxl-3 col-md-6">
            <div class="card info-card abdm-card abdm-card-verified dashboard-drill-card h-100 mb-0" role="button" tabindex="0" data-dashboard-url="<?= base_url('dashboard/abdm') ?>" data-dashboard-title="ABDM Insights Dashboard">
                <div class="card-body">
                    <h5 class="card-title">ABHA Verified <span>| Today</span></h5>
                    <div class="d-flex align-items-center">
                        <div class="card-icon rounded-circle d-flex align-items-center justify-content-center abdm-icon-verified">
                            <i class="bi bi-patch-check"></i>
                        </div>
                        <div class="ps-3">
                            <h6><?= esc(number_format($abhaVerifiedToday)) ?></h6>
                            <div class="text-muted small pt-1">
                                Month: <strong><?= esc(number_format($abhaVerifiedMonth)) ?></strong>
                                <span class="mx-1">&middot;</span>
                                Total: <strong><?= esc(number_format($abhaVerifiedTotal)) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl-3 col-md-6">
            <div class="card info-card abdm-card abdm-card-created dashboard-drill-card h-100 mb-0" role="button" tabindex="0" data-dashboard-url="<?= base_url('dashboard/abdm') ?>" data-dashboard-title="ABDM Insights Dashboard">
                <div class="card-body">
                    <h5 class="card-title">New ABHA Created <span>| Today</span></h5>
                    <div class="d-flex align-items-center">
                        <div class="card-icon rounded-circle d-flex align-items-center justify-content-center abdm-icon-created">
                            <i class="bi bi-person-badge"></i>
                        </div>
                        <div class="ps-3">
                            <h6><?= esc(number_format($abhaCreatedToday)) ?></h6>
                            <div class="text-muted small pt-1">
                                Month: <strong><?= esc(number_format($abhaCreatedMonth)) ?></strong>
                                <span class="mx-1">&middot;</span>
                                Total: <strong><?= esc(number_format($abhaCreatedTotal)) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl-3 col-md-6">
            <div class="card info-card abdm-card abdm-card-records dashboard-drill-card h-100 mb-0" role="button" tabindex="0" data-dashboard-url="<?= base_url('dashboard/abdm') ?>" data-dashboard-title="ABDM Insights Dashboard">
                <div class="card-body">
                    <h5 class="card-title">Digital Records Linked <span>| Today</span></h5>
                    <div class="d-flex align-items-center">
                        <div class="card-icon rounded-circle d-flex align-items-center justify-content-center abdm-icon-records">
                            <i class="bi bi-file-earmark-medical"></i>
                        </div>
                        <div class="ps-3">
                            <h6><?= esc(number_format($recordsLinkedToday)) ?></h6>
                            <div class="text-muted small pt-1">
                                Month: <strong><?= esc(number_format($recordsLinkedMonth)) ?></strong>
                                <span class="mx-1">&middot;</span>
                                Total: <strong><?= esc(number_format($recordsLinkedTotal)) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl-3 col-md-6">
            <div class="card info-card abdm-card abdm-card-tokens dashboard-drill-card h-100 mb-0" role="button" tabindex="0" data-dashboard-url="<?= base_url('dashboard/abdm') ?>" data-dashboard-title="ABDM Insights Dashboard">
                <div class="card-body">
                    <h5 class="card-title">Scan &amp; Share Tokens <span>| Today</span></h5>
                    <div class="d-flex align-items-center">
                        <div class="card-icon rounded-circle d-flex align-items-center justify-content-center abdm-icon-tokens">
                            <i class="bi bi-qr-code-scan"></i>
                        </div>
                        <div class="ps-3">
                            <h6><?= esc(number_format($opdTokensToday)) ?></h6>
                            <div class="text-muted small pt-1">
                                Month: <strong><?= esc(number_format($opdTokensMonth)) ?></strong>
                                <span class="mx-1">&middot;</span>
                                Total: <strong><?= esc(number_format($opdTokensTotal)) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Daily Case Trend <span>| Current Month</span></h5>
                    <div style="height: 260px;">
                        <canvas id="caseTrendChart" style="height: 260px;"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">ABDM Daily Activity <span>| Current Month</span></h5>
                    <div style="height: 260px;">
                        <canvas id="abdmTrendChart" style="height: 260px;"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <h5 class="card-title">OPD by Doctor</h5>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Doctor</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-end">Direct</th>
                                    <th class="text-end">Org</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($opdDoctorList)) : ?>
                                    <?php foreach ($opdDoctorList as $row) : ?>
                                        <tr>
                                            <td><?= esc($row->doc_name) ?></td>
                                            <td class="text-end"><?= esc((string) $row->total_cases) ?></td>
                                            <td class="text-end"><?= esc((string) $row->direct_cases) ?></td>
                                            <td class="text-end"><?= esc((string) $row->org_cases) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No data</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <h5 class="card-title">OPD by Organization</h5>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Organization</th>
                                    <th class="text-end">Cases</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($opdOrgList)) : ?>
                                    <?php foreach ($opdOrgList as $row) : ?>
                                        <tr>
                                            <td><?= esc($row->org_name ?? 'Direct') ?></td>
                                            <td class="text-end"><?= esc((string) $row->total_cases) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="2" class="text-center text-muted">No data</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <h5 class="card-title">IPD Doctors</h5>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Doctor</th>
                                    <th class="text-end">Cases</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($ipdDoctorList)) : ?>
                                    <?php foreach ($ipdDoctorList as $row) : ?>
                                        <tr>
                                            <td><?= esc($row->doc_name) ?></td>
                                            <td class="text-end"><?= esc((string) $row->total_cases) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="2" class="text-center text-muted">No data</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <h5 class="card-title">IPD by Organization</h5>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Organization</th>
                                    <th class="text-end">Cases</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($ipdOrgList)) : ?>
                                    <?php foreach ($ipdOrgList as $row) : ?>
                                        <tr>
                                            <td><?= esc($row->org_name ?? 'Direct') ?></td>
                                            <td class="text-end"><?= esc((string) $row->total_cases) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="2" class="text-center text-muted">No data</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.dashboard-drill-card{cursor:pointer;transition:transform .16s ease,box-shadow .16s ease}
.dashboard-drill-card:hover,.dashboard-drill-card:focus{transform:translateY(-2px);box-shadow:0 8px 20px rgba(25,55,95,.13);outline:2px solid rgba(36,107,253,.25);outline-offset:2px}
.abdm-card{border-top:3px solid transparent}
.abdm-card-verified{border-top-color:#0d6efd}
.abdm-card-created{border-top-color:#198754}
.abdm-card-records{border-top-color:#6f42c1}
.abdm-card-tokens{border-top-color:#fd7e14}
.abdm-icon-verified{background:#e7f1ff!important;color:#0d6efd!important}
.abdm-icon-created{background:#e8f7ee!important;color:#198754!important}
.abdm-icon-records{background:#f3ecff!important;color:#6f42c1!important}
.abdm-icon-tokens{background:#fff3e6!important;color:#fd7e14!important}
</style>

<script src="<?= base_url('assets/vendor/chart.js/chart.umd.js') ?>"></script>
<script>
    (function () {
        $('.dashboard-drill-card').off('click.dashboardDrill keydown.dashboardDrill').on('click.dashboardDrill keydown.dashboardDrill', function(event) {
            if (event.type === 'keydown' && event.key !== 'Enter' && event.key !== ' ') return;
            event.preventDefault();
            load_form($(this).data('dashboard-url'), $(this).data('dashboard-title'));
        });

        const labels = <?= json_encode($trendLabels) ?>;
        const opdData = <?= json_encode($trendOpd) ?>;
        const ipdData = <?= json_encode($trendIpd) ?>;
        const abhaVerifiedData = <?= json_encode($trendAbhaVerified) ?>;
        const abhaCreatedData = <?= json_encode($trendAbhaCreated) ?>;
        const recordsLinkedData = <?= json_encode($trendRecordsLinked) ?>;
        const ctx = document.getElementById('caseTrendChart');

        if (ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'OPD Cases',
                            data: opdData,
                            borderColor: '#2c7be5',
                            backgroundColor: 'rgba(44, 123, 229, 0.1)',
                            tension: 0.35,
                            fill: true
                        },
                        {
                            label: 'IPD Cases',
                            data: ipdData,
                            borderColor: '#00a65a',
                            backgroundColor: 'rgba(0, 166, 90, 0.1)',
                            tension: 0.35,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Day of current month'
                            }
                        },
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Total cases per day'
                            },
                            ticks: {
                                precision: 0
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + context.parsed.y;
                                }
                            }
                        }
                    }
                }
            });
        }

        const abdmCtx = document.getElementById('abdmTrendChart');
        if (abdmCtx) {
            new Chart(abdmCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'ABHA Verified',
                            data: abhaVerifiedData,
                            backgroundColor: 'rgba(13, 110, 253, 0.78)',
                            borderRadius: 4
                        },
                        {
                            label: 'New ABHA Created',
                            data: abhaCreatedData,
                            backgroundColor: 'rgba(25, 135, 84, 0.82)',
                            borderRadius: 4
                        },
                        {
                            label: 'Records Linked',
                            data: recordsLinkedData,
                            backgroundColor: 'rgba(111, 66, 193, 0.78)',
                            borderRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Day of current month'
                            }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    }
                }
            });
        }
    })();
</script>
