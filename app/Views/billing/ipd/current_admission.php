

<?php
$recordsList = is_array($records ?? null) ? $records : [];
$allCount = count($recordsList);
$ipdCount = 0;
$dcCount = 0;
$erCount = 0;
$cashlessCount = 0;
$directOver50k = 0;
$directOver100k = 0;
$directOver150k = 0;

foreach ($recordsList as $r) {
    $t = strtolower((string) ($r->admission_type ?? 'ipd'));
    if ($t === 'daycare') {
        $dcCount++;
    } elseif ($t === 'emergency') {
        $erCount++;
    } else {
        $ipdCount++;
    }

    $admitTypeStr = strtolower(trim((string) ($r->admit_type ?? '')));
    $isDirect = ($admitTypeStr === '' || $admitTypeStr === 'direct');
    if (! $isDirect) {
        $cashlessCount++;
    }

    $chg = (float) ($r->charge_amount ?? 0);
    $med = (float) ($r->med_amount ?? 0);
    $pd  = (float) ($r->paid_amount ?? 0);
    $due = max(0.0, ($chg + $med) - $pd);

    if ($isDirect) {
        if ($due > 50000) {
            $directOver50k++;
        }
        if ($due > 100000) {
            $directOver100k++;
        }
        if ($due > 150000) {
            $directOver150k++;
        }
    }
}
$directCount = max(0, $allCount - $cashlessCount);
?>

<style>
    .ca-kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 14px;
    }
    @media (max-width: 1199.98px) {
        .ca-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 767.98px) {
        .ca-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
        .ca-kpi-grid { grid-template-columns: 1fr; }
    }
    .ca-kpi-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 11px 13px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        cursor: pointer;
        transition: transform 0.12s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        user-select: none;
    }
    .ca-kpi-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.08);
    }
    .ca-kpi-card.k-active  { border-left: 4px solid #2563eb; }
    .ca-kpi-card.k-tpa     { border-left: 4px solid #10b981; }
    .ca-kpi-card.k-due50   { border-left: 4px solid #f59e0b; }
    .ca-kpi-card.k-due100  { border-left: 4px solid #f97316; }
    .ca-kpi-card.k-due150  { border-left: 4px solid #dc2626; }
    .ca-kpi-card.ca-kpi-selected {
        box-shadow: 0 0 0 2px #2563eb, 0 4px 12px rgba(37, 99, 235, 0.16);
        background: #f8fbff;
    }
    .ca-kpi-card.k-due50.ca-kpi-selected  { box-shadow: 0 0 0 2px #f59e0b, 0 4px 12px rgba(245, 158, 11, 0.18); background: #fffbeb; }
    .ca-kpi-card.k-due100.ca-kpi-selected { box-shadow: 0 0 0 2px #f97316, 0 4px 12px rgba(249, 115, 22, 0.18); background: #fff7ed; }
    .ca-kpi-card.k-due150.ca-kpi-selected { box-shadow: 0 0 0 2px #dc2626, 0 4px 12px rgba(220, 38, 38, 0.18); background: #fef2f2; }
    .ca-kpi-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 4px;
    }
    .ca-kpi-val {
        font-size: 21px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
        margin: 3px 0;
    }
    .ca-kpi-sub {
        font-size: 11.5px;
        color: #64748b;
    }
    .ca-table-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }
    .ca-avatar {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        background: linear-gradient(135deg, #e0f2fe, #dbeafe);
        color: #1d4ed8;
        font-weight: 700;
        font-size: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    #ipd-current-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
        padding: 10px 10px;
    }
    #ipd-current-table tbody td {
        padding: 10px 10px;
        vertical-align: middle;
        border-color: #f1f5f9;
        font-size: 13px;
    }
    #ipd-current-table tbody tr:hover {
        background-color: #f8fafc;
    }
    .ca-filter-pills .btn {
        border-radius: 20px !important;
        margin-right: 4px;
        font-weight: 600;
        font-size: 12px;
        padding: 4px 11px;
    }
    .ca-bill-box {
        font-size: 12px;
        line-height: 1.45;
        min-width: 150px;
    }
</style>

<div class="col-md-12">
    <!-- Interactive KPI & Direct Cash High-Due Alert Strip -->
    <div class="ca-kpi-grid" id="caKpiStrip">
        <div class="ca-kpi-card k-active ca-kpi-selected" data-kpi-filter="all" title="Show all active admissions">
            <div class="ca-kpi-label">
                <span><i class="bi bi-hospital text-primary me-1"></i>Active Admissions</span>
            </div>
            <div class="ca-kpi-val"><?= $allCount ?></div>
            <div class="ca-kpi-sub">IPD: <strong><?= $ipdCount ?></strong> &middot; DC: <strong><?= $dcCount ?></strong> &middot; ER: <strong><?= $erCount ?></strong></div>
        </div>
        <div class="ca-kpi-card k-tpa" data-kpi-filter="cashless" title="Click to filter Cashless / TPA / PMJAY patients">
            <div class="ca-kpi-label">
                <span><i class="bi bi-shield-check text-success me-1"></i>Cashless / TPA / PMJAY</span>
            </div>
            <div class="ca-kpi-val text-success"><?= $cashlessCount ?></div>
            <div class="ca-kpi-sub">
                Direct Cash: <a href="javascript:void(0)" class="fw-bold text-dark text-decoration-underline" id="caFilterDirectLink" title="Filter all Direct Cash patients"><?= $directCount ?></a>
            </div>
        </div>
        <div class="ca-kpi-card k-due50" data-kpi-filter="due_50k" title="Click to filter Direct Cash patients with outstanding > ₹50,000">
            <div class="ca-kpi-label">
                <span><i class="bi bi-exclamation-circle text-warning me-1"></i>Cash Due &gt; ₹50K</span>
                <?php if ($directOver50k > 0): ?><span class="badge bg-warning text-dark">Alert</span><?php endif; ?>
            </div>
            <div class="ca-kpi-val <?= $directOver50k > 0 ? 'text-warning-emphasis' : 'text-muted' ?>"><?= $directOver50k ?></div>
            <div class="ca-kpi-sub">Direct Cash &gt; ₹50,000 due</div>
        </div>
        <div class="ca-kpi-card k-due100" data-kpi-filter="due_100k" title="Click to filter Direct Cash patients with outstanding > ₹1,00,000">
            <div class="ca-kpi-label">
                <span><i class="bi bi-exclamation-triangle text-danger me-1"></i>Cash Due &gt; ₹1L</span>
                <?php if ($directOver100k > 0): ?><span class="badge text-white" style="background:#f97316;">High</span><?php endif; ?>
            </div>
            <div class="ca-kpi-val <?= $directOver100k > 0 ? 'text-danger' : 'text-muted' ?>"><?= $directOver100k ?></div>
            <div class="ca-kpi-sub">Direct Cash &gt; ₹1,00,000 due</div>
        </div>
        <div class="ca-kpi-card k-due150" data-kpi-filter="due_150k" title="Click to filter Direct Cash patients with outstanding > ₹1,50,000">
            <div class="ca-kpi-label">
                <span><i class="bi bi-bell-fill text-danger me-1"></i>Cash Due &gt; ₹1.5L</span>
                <?php if ($directOver150k > 0): ?><span class="badge bg-danger">Critical</span><?php endif; ?>
            </div>
            <div class="ca-kpi-val <?= $directOver150k > 0 ? 'text-danger' : 'text-muted' ?>"><?= $directOver150k ?></div>
            <div class="ca-kpi-sub">Direct Cash &gt; ₹1,50,000 due</div>
        </div>
    </div>

    <!-- Main Admissions Table Card -->
    <div class="ca-table-card">
        <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3 border-bottom">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-people-fill text-primary me-2"></i>Current Admissions</h5>
                <div class="ca-filter-pills d-flex flex-wrap align-items-center ms-md-2" id="admTypeFilterGroup">
                    <button type="button" class="btn btn-sm btn-outline-primary active" data-filter="all">All (<?= $allCount ?>)</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-filter="ipd">IPD (<?= $ipdCount ?>)</button>
                    <button type="button" class="btn btn-sm btn-outline-warning text-dark" data-filter="daycare"><i class="bi bi-clock-history me-1"></i>Day Care (<?= $dcCount ?>)</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" data-filter="emergency"><i class="bi bi-ambulance me-1"></i>Emergency (<?= $erCount ?>)</button>
                </div>
                <span id="caActiveKpiChip" class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle d-none align-items-center gap-1 py-1 px-2" style="font-size:12px;">
                    <span id="caActiveKpiChipText"></span>
                    <button type="button" class="btn-close ms-1" style="font-size:9px;" aria-label="Clear filter" id="caClearKpiChip"></button>
                </span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="load_form('<?= base_url('reception/claim-status') ?>','Live Claim Status (NHCX)')">
                    <i class="bi bi-shield-check me-1"></i>Live Claim Status
                </button>
                <div class="dropdown">
                    <button class="btn btn-sm btn-success dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-plus-circle me-1"></i>New Admission
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><a class="dropdown-item text-danger fw-semibold" href="javascript:load_form_div('<?= base_url('billing/ipd/admit?type=emergency') ?>','maindiv','Emergency Admission')"><i class="bi bi-ambulance me-2"></i>Emergency (Casualty)</a></li>
                        <li><a class="dropdown-item text-warning fw-semibold" href="javascript:load_form_div('<?= base_url('billing/ipd/admit?type=daycare') ?>','maindiv','Day Care Admission')"><i class="bi bi-clock-history me-2"></i>Day Care (&lt; 24 Hrs)</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-primary fw-semibold" href="javascript:load_form_div('<?= base_url('billing/ipd/admit?type=ipd') ?>','maindiv','Inpatient Admission')"><i class="bi bi-hospital me-2"></i>Regular Inpatient (IPD)</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="card-body p-3">
            <div class="alert alert-warning d-none" id="datatable-missing">
                DataTable plugin is not loaded. Please include jQuery DataTables to enable filtering.
            </div>
            <div class="table-responsive">
                <table id="ipd-current-table" class="table table-hover align-middle mb-0 TableData" style="width:100%">
                    <thead>
                        <tr>
                            <th>Admission &amp; Stay</th>
                            <th>Patient</th>
                            <th>Bed &amp; Ward</th>
                            <th>Treating Doctor</th>
                            <th>Payer &amp; NHCX Status</th>
                            <th>Billing Summary</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recordsList as $row) :
                            $admType = strtolower((string) ($row->admission_type ?? 'ipd'));
                            $pName = trim((string) ($row->p_fname ?? 'Patient'));
                            $parts = preg_split('/\s+/', $pName);
                            $init = strtoupper(substr($parts[0] ?? 'P', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'A'), 0, 1));

                            // Parse "Bed No :GW-03[General Ward]" cleanly into bed + ward
                            $rawBed = trim((string) ($row->Bed_Desc ?? ''));
                            $bedNoParsed = $rawBed;
                            $wardParsed = '';
                            if (preg_match('/Bed\s*No\s*:\s*([^\[\]]+?)\s*\[([^\]]+)\]/i', $rawBed, $m)) {
                                $bedNoParsed = trim($m[1]);
                                $wardParsed = trim($m[2]);
                            } elseif (preg_match('/^([^\/\[\]]+)[\/\[]([^\]]+)/', $rawBed, $m)) {
                                $bedNoParsed = trim(str_ireplace('Bed No:', '', $m[1]));
                                $wardParsed = trim($m[2]);
                            }
                            $bedNoParsed = trim($bedNoParsed, " :/[]");

                            $admitTypeLabel = trim((string) ($row->admit_type ?? 'Direct'));
                            $isDirectCash = strtolower($admitTypeLabel) === 'direct' || $admitTypeLabel === '';
                            $nhcx = ($nhcxStatuses ?? [])[trim((string) ($row->ipd_code ?? ''))] ?? null;

                            $chgAmt = (float) ($row->charge_amount ?? 0);
                            $medAmt = (float) ($row->med_amount ?? 0);
                            $paidAmt = (float) ($row->paid_amount ?? 0);
                            $balAmt = (float) ($row->balance ?? 0);
                            $billTotal = $chgAmt + $medAmt;
                            $outstandingDue = max(0.0, $billTotal - $paidAmt);
                            $advanceCredit = max(0.0, $paidAmt - $billTotal);
                        ?>
                            <tr data-adm-type="<?= esc($admType) ?>" data-payer-type="<?= $isDirectCash ? 'direct' : 'cashless' ?>" data-due="<?= number_format($outstandingDue, 2, '.', '') ?>">
                                <!-- 1. Admission & Stay -->
                                <td class="text-nowrap">
                                    <div class="fw-bold font-monospace text-dark"><?= esc($row->ipd_code ?? '') ?></div>
                                    <div class="small text-muted">
                                        <i class="bi bi-calendar3 me-1"></i><?= esc($row->str_register_date ?? '') ?>
                                        <span class="badge bg-light text-dark border ms-1"><?= esc($row->no_days ?? '1') ?>d</span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        <?php if ($admType === 'daycare'): ?>
                                            <span class="badge bg-warning text-dark" style="font-size:10.5px;"><i class="bi bi-clock-history me-1"></i>Day Care</span>
                                        <?php elseif ($admType === 'emergency'): ?>
                                            <?php
                                                $tLvl = (int) ($row->triage_level ?? 3);
                                                $tColor = $tLvl === 1 ? 'danger' : ($tLvl <= 3 ? 'warning text-dark' : 'info text-dark');
                                            ?>
                                            <span class="badge bg-<?= $tColor ?>" style="font-size:10.5px;"><i class="bi bi-ambulance me-1"></i>ER ESI-<?= $tLvl ?></span>
                                        <?php endif; ?>
                                        <?php if (! empty($row->converted_from_type)): ?>
                                            <span class="badge bg-info text-dark" style="font-size:10px;"><i class="bi bi-arrow-repeat"></i> from <?= ucfirst(esc($row->converted_from_type)) ?></span>
                                        <?php endif; ?>
                                        <?php if (! empty($row->is_mlc)): ?>
                                            <span class="badge bg-danger" style="font-size:10px;">MLC</span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- 2. Patient -->
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="ca-avatar"><?= esc($init) ?></div>
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark"><?= esc($pName) ?></div>
                                            <div class="small text-muted d-flex flex-wrap align-items-center gap-1">
                                                <span class="badge bg-light text-dark border font-monospace" style="font-size:10.5px;"><?= esc($row->p_code ?? '') ?></span>
                                                <?php if (! empty($row->p_rname)): ?>
                                                    <span><?= esc($row->p_rname) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (! empty($row->daycare_procedure_name)): ?>
                                                <div class="small text-primary font-monospace"><?= esc($row->daycare_procedure_name) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <!-- 3. Bed & Ward -->
                                <td>
                                    <?php if ($bedNoParsed !== ''): ?>
                                        <span class="badge text-white" style="background-color:#4f46e5;"><i class="bi bi-hospital me-1"></i><?= esc($bedNoParsed) ?></span>
                                        <?php if ($wardParsed !== ''): ?>
                                            <div class="small text-muted mt-1"><?= esc($wardParsed) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border">Unassigned</span>
                                    <?php endif; ?>
                                </td>

                                <!-- 4. Treating Doctor -->
                                <td>
                                    <?php if (! empty(trim((string) ($row->doc_name ?? '')))): ?>
                                        <div class="fw-semibold text-dark small"><i class="bi bi-person-badge text-primary me-1"></i><?= esc($row->doc_name) ?></div>
                                    <?php else: ?>
                                        <span class="small text-muted fst-italic">Not assigned</span>
                                    <?php endif; ?>
                                </td>

                                <!-- 5. Payer & NHCX Status -->
                                <td>
                                    <div class="d-flex align-items-center flex-wrap gap-1">
                                        <span class="badge <?= $isDirectCash ? 'bg-light text-dark border' : 'bg-primary-subtle text-primary-emphasis border border-primary-subtle' ?>">
                                            <?= esc($isDirectCash ? 'Direct Cash' : $admitTypeLabel) ?>
                                        </span>
                                        <?php if (! empty($row->insurance_no_1)): ?>
                                            <code class="small text-muted"><?= esc($row->insurance_no_1) ?></code>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($nhcx):
                                        $nBucket = strtolower((string) ($nhcx['bucket'] ?? ''));
                                        $nStatus = ucwords(str_replace('_', ' ', (string) ($nhcx['status'] ?? $nBucket ?: 'Pending')));
                                        $nBadgeCls = match ($nBucket) {
                                            'approved'     => 'bg-success',
                                            'settled'      => 'bg-info text-dark',
                                            'queries'      => 'bg-danger',
                                            'under_review' => 'bg-warning text-dark',
                                            'processing'   => 'bg-primary',
                                            'rejected'     => 'bg-secondary',
                                            default        => 'bg-dark',
                                        };
                                        $nScheme   = strtoupper((string) ($nhcx['scheme_code'] ?? 'NHCX'));
                                        $nApproved = (float) ($nhcx['approved_amount'] ?? 0);
                                        $nTooltip  = trim((string) ($nhcx['patient_facing_status'] ?? ''));
                                        if (! empty($nhcx['claim_no'])) {
                                            $nTooltip = '[' . $nhcx['claim_no'] . '] ' . $nTooltip;
                                        }
                                    ?>
                                        <div class="mt-1">
                                            <span class="badge <?= $nBadgeCls ?>" style="font-size:10.5px;" title="<?= esc($nTooltip) ?>">
                                                <i class="bi bi-shield-check me-1"></i><?= esc($nScheme) ?>: <?= esc($nStatus) ?><?= $nApproved > 0 ? ' (₹' . number_format($nApproved, 0) . ')' : '' ?>
                                            </span>
                                        </div>
                                    <?php elseif (! $isDirectCash && ! empty($row->Org_Status)): ?>
                                        <div class="small text-muted mt-1"><?= esc($row->Org_Status) ?></div>
                                    <?php endif; ?>
                                </td>

                                <!-- 6. Billing Summary -->
                                <td>
                                    <div class="ca-bill-box">
                                        <div class="d-flex justify-content-between">
                                            <span class="text-muted">Bill:</span>
                                            <strong class="text-dark">₹<?= number_format($billTotal, 2) ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span class="text-muted">Paid:</span>
                                            <span class="text-success fw-semibold">₹<?= number_format($paidAmt, 2) ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top">
                                            <span class="text-muted"><?= $advanceCredit > 0 ? 'Adv:' : 'Due:' ?></span>
                                            <?php if ($outstandingDue > 0): ?>
                                                <span class="badge bg-danger-subtle text-danger" style="font-size:11px;">
                                                    ₹<?= number_format($outstandingDue, 2) ?>
                                                </span>
                                            <?php elseif ($advanceCredit > 0): ?>
                                                <span class="badge bg-info-subtle text-info-emphasis" style="font-size:11px;">
                                                    +₹<?= number_format($advanceCredit, 2) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-success-subtle text-success" style="font-size:11px;">
                                                    ₹0.00
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <!-- 7. Action -->
                                <td class="text-end text-nowrap">
                                    <?php if (! empty($row->id)) : ?>
                                        <button type="button" class="btn btn-primary btn-sm px-3" onclick="load_form_div('<?= base_url('billing/ipd/panel') ?>/<?= (int) ($row->id ?? 0) ?>','maindiv','IPD Panel');">
                                            Open Panel <i class="bi bi-arrow-right ms-1"></i>
                                        </button>
                                    <?php else : ?>
                                        <button type="button" class="btn btn-secondary btn-sm" disabled>Open Panel</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        if (!$.fn || !$.fn.DataTable) {
            $('#datatable-missing').removeClass('d-none');
            return;
        }

        var currentAdmFilter = 'all';
        var currentKpiFilter = 'all';

        var kpiLabels = {
            cashless: 'Cashless / TPA / PMJAY',
            direct: 'Direct Cash Patients',
            due_50k: 'Direct Cash Due > ₹50,000',
            due_100k: 'Direct Cash Due > ₹1,00,000',
            due_150k: 'Direct Cash Due > ₹1,50,000'
        };

        // Custom DataTables filter on data-adm-type, data-payer-type, and data-due attributes
        $.fn.dataTable.ext.search = $.fn.dataTable.ext.search.filter(function(fn) {
            return !fn._isIpdAdmTypeFilter;
        });
        var admTypeFilterFn = function(settings, data, dataIndex) {
            if (!settings || !settings.nTable || settings.nTable.id !== 'ipd-current-table') {
                return true;
            }
            var rowNode = settings.aoData[dataIndex] ? settings.aoData[dataIndex].nTr : null;
            if (!rowNode) return true;

            if (currentAdmFilter !== 'all') {
                var rowType = rowNode.getAttribute('data-adm-type') || 'ipd';
                if (rowType !== currentAdmFilter) return false;
            }

            if (currentKpiFilter !== 'all') {
                var payer = rowNode.getAttribute('data-payer-type') || 'direct';
                var due = parseFloat(rowNode.getAttribute('data-due') || '0') || 0;
                if (currentKpiFilter === 'cashless') return payer === 'cashless';
                if (currentKpiFilter === 'direct') return payer === 'direct';
                if (currentKpiFilter === 'due_50k') return payer === 'direct' && due > 50000;
                if (currentKpiFilter === 'due_100k') return payer === 'direct' && due > 100000;
                if (currentKpiFilter === 'due_150k') return payer === 'direct' && due > 150000;
            }

            return true;
        };
        admTypeFilterFn._isIpdAdmTypeFilter = true;
        $.fn.dataTable.ext.search.push(admTypeFilterFn);

        var table = $('#ipd-current-table').DataTable({
            pageLength: 25,
            order: [[0, 'desc']],
            columnDefs: [
                { orderable: false, targets: [6] }
            ]
        });

        function applyKpiFilter(filterKey) {
            currentKpiFilter = filterKey || 'all';
            $('#caKpiStrip .ca-kpi-card').removeClass('ca-kpi-selected');
            var cardKey = (currentKpiFilter === 'direct') ? 'cashless' : currentKpiFilter;
            $('#caKpiStrip .ca-kpi-card[data-kpi-filter="' + cardKey + '"]').addClass('ca-kpi-selected');

            var chip = $('#caActiveKpiChip');
            if (currentKpiFilter !== 'all' && kpiLabels[currentKpiFilter]) {
                $('#caActiveKpiChipText').text('Filter: ' + kpiLabels[currentKpiFilter]);
                chip.removeClass('d-none').addClass('d-inline-flex');
            } else {
                chip.addClass('d-none').removeClass('d-inline-flex');
            }
            table.draw();
        }

        $('#caKpiStrip .ca-kpi-card').on('click', function() {
            var key = $(this).data('kpi-filter') || 'all';
            if (key !== 'all' && key === currentKpiFilter) {
                applyKpiFilter('all');
            } else {
                applyKpiFilter(key);
            }
        });

        $('#caFilterDirectLink').on('click', function(e) {
            e.stopPropagation();
            applyKpiFilter(currentKpiFilter === 'direct' ? 'all' : 'direct');
        });

        $('#caClearKpiChip').on('click', function() {
            applyKpiFilter('all');
        });

        $('#admTypeFilterGroup button').on('click', function() {
            $('#admTypeFilterGroup button').removeClass('active');
            $(this).addClass('active');
            currentAdmFilter = $(this).data('filter') || 'all';
            table.draw();
        });
    });
</script>

