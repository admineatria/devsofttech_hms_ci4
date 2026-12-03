<?php
$ipd = $ipd_info ?? null;
$person = $person_info ?? null;
$nhcxOrg = is_array($nhcx_org_case ?? null) ? $nhcx_org_case : [];
$nhcxClaimId = (int) ($nhcxOrg['nhcx_claim_id'] ?? 0);
$nhcxClaimNo = trim((string) ($nhcxOrg['nhcx_claim_no'] ?? ($ipd->insurance_no_2 ?? '')));
$nhcxStatus  = trim((string) ($nhcxOrg['org_approved_status'] ?? ($ipd->org_approved_status ?? '')));
$nhcxApprAmt = (float) ($nhcxOrg['org_approved_amount'] ?? ($ipd->org_approved_amount ?? 0));
$netAmt      = (float) ($ipd->net_amount ?? 0);
$chargeAmt   = (float) ($ipd->charge_amount ?? 0);
$medAmt      = (float) ($ipd->med_amount ?? 0);
$paidAmt     = (float) ($ipd->total_paid_amount ?? 0);
$balAmt      = (float) ($ipd->balance_amount ?? 0);
$cashMedAmt  = (float) ($ipd->cash_med_amount ?? 0);
$medPaidAmt  = (float) ($ipd->med_paid ?? 0);
$isNhcxLinked = $nhcxClaimId > 0 || $nhcxClaimNo !== '';

$age = '';
if ($person) {
    $age = get_age_1($person->dob ?? null, $person->age ?? '', $person->age_in_month ?? '', $person->estimate_dob ?? '');
}

$fullName = trim((string) ($person->p_fname ?? 'Patient'));
$nameParts = preg_split('/\s+/', $fullName);
$initials = strtoupper(substr($nameParts[0] ?? 'P', 0, 1) . substr($nameParts[1] ?? ($nameParts[0] ?? 'A'), 0, 1));
$admType = strtolower((string) ($ipd->admission_type ?? 'ipd'));
$admTitle = $admType === 'daycare' ? 'Day Care' : ($admType === 'emergency' ? 'Emergency' : 'IPD');

$utilPct = ($nhcxApprAmt > 0) ? min(100, round(($netAmt / $nhcxApprAmt) * 100)) : 0;
$utilBarCls = $utilPct >= 100 ? 'bg-danger' : ($utilPct >= 80 ? 'bg-warning' : 'bg-success');

$bedAssignments = is_array($bed_assignments ?? null) ? $bed_assignments : [];
$activeBed = null;
foreach ($bedAssignments as $bRow) {
    if (empty($bRow->released_date)) {
        $activeBed = $bRow;
        break;
    }
}
if ($activeBed === null && ! empty($bedAssignments)) {
    $activeBed = $bedAssignments[0];
}
$heroBedNo = trim((string) ($activeBed->bed_number ?? $activeBed->bed_code ?? ($ipd->bed_no ?? '')));
$heroWardName = trim((string) ($activeBed->ward_name ?? ''));
$heroBedDisplay = $heroBedNo !== '' ? ($heroWardName !== '' ? ($heroWardName . ' · ' . $heroBedNo) : $heroBedNo) : 'Unassigned';
$bedHistoryCount = count($bedAssignments);
?>
<section class="content">
    <style>
        .ipd-hero-banner {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #f8fafc;
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 12px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.14);
        }
        .ipd-hero-avatar {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: linear-gradient(135deg, #0ea5e9, #2563eb);
            color: #fff;
            font-weight: 700;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .ipd-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }
        @media (max-width: 1199.98px) {
            .ipd-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 575.98px) {
            .ipd-kpi-grid { grid-template-columns: 1fr; }
        }
        .ipd-kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #0d6efd;
            border-radius: 10px;
            padding: 12px 14px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
        }
        .ipd-kpi-card.kpi-bill { border-left-color: #f59e0b; }
        .ipd-kpi-card.kpi-pay  { border-left-color: #16a34a; }
        .ipd-kpi-card.kpi-rx   { border-left-color: #0ea5e9; }
        .ipd-kpi-card.kpi-tpa  { border-left-color: #6366f1; }
        .ipd-kpi-title {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .ipd-kpi-main {
            font-size: 1.25rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
        }
        .ipd-kpi-meta {
            font-size: 12px;
            color: #475569;
            margin-top: 4px;
        }
        .ipd-tabs-wrap {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .ipd-tabs-bar {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 8px 10px;
            overflow-x: auto;
        }
        .ipd-tabs {
            flex-wrap: nowrap;
            gap: 4px;
            border-bottom: none;
        }
        .ipd-tabs .nav-link {
            border: 1px solid transparent;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 12.5px;
            font-weight: 600;
            color: #475569;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s ease;
        }
        .ipd-tabs .nav-link:hover {
            background: #e2e8f0;
            color: #0f172a;
        }
        .ipd-tabs .nav-link.active {
            background: #0d6efd;
            color: #ffffff;
            border-color: #0d6efd;
            box-shadow: 0 2px 6px rgba(13, 110, 253, 0.25);
        }
        .ipd-tab-panel {
            padding: 16px;
            background: #fff;
        }
    </style>

    <!-- Modern Patient & IPD Hero Banner -->
    <div class="ipd-hero-banner">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <div class="ipd-hero-avatar"><?= esc($initials) ?></div>
                <div>
                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                        <h5 class="mb-0 fw-bold text-white"><?= esc($fullName) ?></h5>
                        <?php if (! empty($person->p_rname)): ?>
                            <span class="small text-light opacity-75">(<?= esc($person->p_rname) ?>)</span>
                        <?php endif; ?>
                        <span class="badge bg-primary font-monospace"><?= esc($admTitle) ?>: <?= esc($ipd->ipd_code ?? '') ?></span>
                        <span class="badge bg-light text-dark font-monospace">UHID: <?= esc($person->p_code ?? '') ?></span>
                        <span class="badge bg-indigo text-white border border-light border-opacity-25" style="background-color:#4f46e5;" <?= $bedHistoryCount > 0 ? 'role="button" data-bs-toggle="modal" data-bs-target="#ipdBedHistoryModal" title="Click to view bed assignment history (managed in Nursing Panel)"' : '' ?>>
                            <i class="bi bi-hospital me-1"></i>Bed: <?= esc($heroBedDisplay) ?>
                            <?php if ($bedHistoryCount > 1): ?>
                                <span class="ms-1 opacity-75">(<?= $bedHistoryCount ?>)</span>
                            <?php endif; ?>
                        </span>
                        <?php if ($admType === 'daycare'): ?>
                            <span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i>Day Care</span>
                        <?php elseif ($admType === 'emergency'): ?>
                            <?php $tLevel = (int) ($ipd->triage_level ?? 3); ?>
                            <span class="badge bg-danger"><i class="bi bi-ambulance me-1"></i>ER ESI-<?= $tLevel ?></span>
                        <?php endif; ?>
                        <?php if (! empty($ipd->is_mlc)): ?>
                            <span class="badge bg-danger"><i class="bi bi-shield-exclamation me-1"></i>MLC</span>
                        <?php endif; ?>
                        <?php if (! empty($ipd->case_id_code ?? '')): ?>
                            <span class="badge bg-success"><i class="bi bi-building-check me-1"></i>Org: <?= esc($ipd->case_id_code) ?></span>
                        <?php endif; ?>
                        <?php if ($isNhcxLinked): ?>
                            <span class="badge bg-info text-dark font-monospace">
                                <i class="bi bi-shield-check me-1"></i><?= esc($nhcxClaimNo !== '' ? $nhcxClaimNo : ('Claim #' . $nhcxClaimId)) ?>
                                <?= $nhcxStatus !== '' ? ' · ' . esc($nhcxStatus) : '' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex align-items-center flex-wrap gap-3 small text-light opacity-75">
                        <span><i class="bi bi-person me-1"></i><?= esc($person->xgender ?? '') ?> &middot; <?= esc($age) ?></span>
                        <span><i class="bi bi-calendar-event me-1"></i>Admit: <strong class="text-white" id="ipd-panel-admit-date"><?= esc($ipd->str_register_date ?? '') ?></strong></span>
                        <span><i class="bi bi-calendar-check me-1"></i>Discharge: <strong class="text-white" id="ipd-panel-discharge-date"><?= esc($ipd->str_discharge_date ?: 'Active') ?></strong></span>
                        <span><i class="bi bi-clock me-1"></i>LOS: <strong class="text-white" id="ipd-panel-no-days"><?= esc($ipd->no_days ?? '1') ?></strong> Day(s)</span>
                        <?php if (! empty($ipd->daycare_procedure_name)): ?>
                            <span><i class="bi bi-scissors me-1"></i><?= esc($ipd->daycare_procedure_name) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <?php if (in_array($admType, ['daycare', 'emergency'], true) && (int) ($ipd->ipd_status ?? 0) === 0): ?>
                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#convertToIpdModal">
                        <i class="bi bi-arrow-up-right-circle-fill me-1"></i>Convert to IPD
                    </button>
                <?php endif; ?>
                <?php if ($isNhcxLinked): ?>
                    <button type="button" class="btn btn-sm btn-outline-info" onclick="javascript:load_form('<?= base_url('nhcx/workspace') ?>','NHCX / PMJAY Workspace');">
                        <i class="bi bi-shield-check me-1"></i>NHCX Workspace
                    </button>
                <?php endif; ?>
                <button class="btn btn-sm btn-primary" onclick="javascript:load_form_div('<?= base_url('billing/patient/person_record') ?>/<?= esc($person->id ?? 0) ?>/0','maindiv','Patient Record');">
                    <i class="bi bi-person-lines-fill me-1"></i>Patient Record
                </button>
            </div>
        </div>
        <?php if ($admType === 'emergency' || ! empty($ipd->is_mlc) || ! empty($ipd->converted_from_type)): ?>
            <div class="mt-2 pt-2 border-top border-secondary border-opacity-50 d-flex flex-wrap gap-3 small text-light opacity-90">
                <?php if ($admType === 'emergency'): ?>
                    <span><strong>Triage:</strong> ESI-<?= esc($ipd->triage_level ?? '3') ?></span>
                    <?php if (! empty($ipd->brought_by)): ?><span><strong>Brought By:</strong> <?= esc($ipd->brought_by) ?></span><?php endif; ?>
                <?php endif; ?>
                <?php if (! empty($ipd->is_mlc)): ?>
                    <span class="text-warning"><strong>MLC No:</strong> <?= esc($ipd->mlc_number ?: 'Pending') ?></span>
                    <?php if (! empty($ipd->police_station)): ?><span><strong>Police Station:</strong> <?= esc($ipd->police_station) ?></span><?php endif; ?>
                <?php endif; ?>
                <?php if (! empty($ipd->converted_from_type)): ?>
                    <span><i class="bi bi-arrow-repeat me-1"></i>Converted from <?= ucfirst(esc($ipd->converted_from_type)) ?> (<?= esc($ipd->converted_from_code) ?>)</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- 4 Crisp Modern KPI Cards -->
    <div class="ipd-kpi-grid">
        <!-- 1. Hospital Bill -->
        <div class="ipd-kpi-card kpi-bill">
            <div>
                <div class="ipd-kpi-title">
                    <span><i class="bi bi-receipt text-warning me-1"></i>Hospital Bill</span>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Net</span>
                </div>
                <div class="ipd-kpi-main" id="ipd-kpi-net">₹<?= number_format($netAmt, 2) ?></div>
                <div class="ipd-kpi-meta d-flex justify-content-between">
                    <span>Charges: <strong id="ipd-kpi-charges">₹<?= number_format($chargeAmt, 2) ?></strong></span>
                    <span>Rx Cr.: <strong id="ipd-kpi-med-cr">₹<?= number_format($medAmt, 2) ?></strong></span>
                </div>
            </div>
        </div>

        <!-- 2. Payments & Balance -->
        <div class="ipd-kpi-card kpi-pay">
            <div>
                <div class="ipd-kpi-title">
                    <span><i class="bi bi-cash-stack text-success me-1"></i>Payments &amp; Balance</span>
                    <span id="ipd-kpi-bal" class="badge <?= $balAmt > 0 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>">
                        Bal: ₹<?= number_format($balAmt, 2) ?>
                    </span>
                </div>
                <div class="d-flex align-items-baseline justify-content-between">
                    <div class="ipd-kpi-main text-success" id="ipd-kpi-paid" role="button" data-bs-toggle="modal" data-bs-target="#ipdPaymentsModal" title="View Payments History">₹<?= number_format($paidAmt, 2) ?></div>
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" style="font-size:12px;" data-bs-toggle="modal" data-bs-target="#ipdPaymentsModal">
                        <i class="bi bi-receipt-cutoff me-1"></i>Payments List
                    </button>
                </div>
            </div>
            <div class="d-flex gap-2 mt-2">
                <button type="button" class="btn btn-sm btn-success flex-fill py-1" data-bs-toggle="modal" data-bs-target="#payModal" data-ipd-id="<?= (int) ($ipd->id ?? 0) ?>">
                    <i class="bi bi-plus-circle me-1"></i>Add Payment
                </button>
                <button type="button" class="btn btn-sm btn-outline-warning text-dark py-1" data-bs-toggle="modal" data-bs-target="#payModal_ded" data-ipd-id="<?= (int) ($ipd->id ?? 0) ?>">
                    Refund
                </button>
            </div>
        </div>

        <!-- 3. Pharmacy Summary -->
        <div class="ipd-kpi-card kpi-rx">
            <div>
                <div class="ipd-kpi-title">
                    <span><i class="bi bi-capsule text-info me-1"></i>Pharmacy (Cash)</span>
                </div>
                <div class="ipd-kpi-main" id="ipd-kpi-rx-cash">₹<?= number_format($cashMedAmt, 2) ?></div>
                <div class="ipd-kpi-meta">
                    Paid Amount: <strong class="text-success" id="ipd-kpi-rx-paid">₹<?= number_format($medPaidAmt, 2) ?></strong>
                </div>
            </div>
        </div>

        <!-- 4. TPA / PMJAY / NHCX Card -->
        <div class="ipd-kpi-card kpi-tpa">
            <div>
                <div class="ipd-kpi-title">
                    <span><i class="bi bi-shield-check text-primary me-1"></i>TPA / Cashless / NHCX</span>
                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size:11px;" data-bs-toggle="modal" data-bs-target="#payModal_TPA" data-ipd-id="<?= (int) ($ipd->id ?? 0) ?>">
                        Payment TPA
                    </button>
                </div>
                <?php if (! empty($ipd->ins_company_name ?? '') || ! empty($ipd->case_id_code ?? '') || $isNhcxLinked): ?>
                    <div class="fw-bold text-dark small text-truncate" title="<?= esc($ipd->ins_company_name ?? '') ?>">
                        <?= esc($ipd->ins_company_name ?? 'Cashless / TPA') ?>
                        <?php if (! empty($ipd->ins_short_name ?? '')): ?>
                            <span class="badge bg-primary-subtle text-primary ms-1"><?= esc($ipd->ins_short_name) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="ipd-kpi-meta" style="font-size:11.5px;">
                        <?php if (! empty($ipd->insurance_no ?? '')): ?>Policy: <code><?= esc($ipd->insurance_no) ?></code><?php endif; ?>
                        <?php if (! empty($ipd->insurance_no_1 ?? '')): ?> &middot; Mem: <code><?= esc($ipd->insurance_no_1) ?></code><?php endif; ?>
                    </div>
                    <?php if ($nhcxApprAmt > 0): ?>
                        <div class="mt-2">
                            <div class="d-flex justify-content-between" style="font-size:11px;">
                                <span class="text-muted">Bill vs Sanctioned</span>
                                <strong id="ipd-kpi-util-label" data-sanctioned="<?= esc($nhcxApprAmt) ?>" class="<?= $utilPct >= 100 ? 'text-danger' : 'text-success' ?>">₹<?= number_format($netAmt, 0) ?> / ₹<?= number_format($nhcxApprAmt, 0) ?> (<?= $utilPct ?>%)</strong>
                            </div>
                            <div class="progress mt-1" style="height:5px;">
                                <div id="ipd-kpi-util-bar" class="progress-bar <?= $utilBarCls ?>" role="progressbar" style="width: <?= $utilPct ?>%;"></div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="small text-muted mt-1">Direct Cash Account (No TPA / Org Case linked)</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Single-Row Modern Icon-Pill Tabs -->
    <div class="ipd-tabs-wrap">
        <div class="ipd-tabs-bar">
            <ul class="nav nav-pills ipd-tabs" id="ipdPanelTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab_admission" data-url="<?= site_url('billing/ipd/panel/' . (int) ($ipd->id ?? 0) . '/tab/admission') ?>" type="button" role="tab">
                        <i class="bi bi-info-circle"></i>Admission
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab_charges" data-url="<?= site_url('billing/ipd/panel/' . (int) ($ipd->id ?? 0) . '/tab/ipd-charges') ?>" type="button" role="tab">
                        <i class="bi bi-list-ul"></i>IPD Charges
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab_package" data-url="<?= site_url('billing/ipd/panel/' . (int) ($ipd->id ?? 0) . '/tab/package') ?>" type="button" role="tab">
                        <i class="bi bi-box-seam"></i><?= $isNhcxLinked ? 'Package &amp; NHCX' : 'Package' ?>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab_diagnosis" data-url="<?= site_url('billing/ipd/panel/' . (int) ($ipd->id ?? 0) . '/tab/diagnosis-charges') ?>" type="button" role="tab">
                        <i class="bi bi-activity"></i>Diagnostics
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab_medical" data-url="<?= site_url('billing/ipd/panel/' . (int) ($ipd->id ?? 0) . '/tab/medical-bills') ?>" type="button" role="tab">
                        <i class="bi bi-capsule"></i>Pharmacy
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab_bill" data-url="<?= site_url('billing/ipd/panel/' . (int) ($ipd->id ?? 0) . '/tab/bill-details') ?>" type="button" role="tab">
                        <i class="bi bi-file-earmark-spreadsheet"></i>Bill Details
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab_discharge" data-url="<?= site_url('billing/ipd/panel/' . (int) ($ipd->id ?? 0) . '/tab/discharge-process') ?>" type="button" role="tab">
                        <i class="bi bi-box-arrow-right"></i>Discharge
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab_documents" data-url="<?= site_url('billing/ipd/panel/' . (int) ($ipd->id ?? 0) . '/tab/documents') ?>" type="button" role="tab">
                        <i class="bi bi-folder2-open"></i>Documents
                    </button>
                </li>
            </ul>
        </div>
        <div class="tab-content">
            <div class="tab-pane fade show active" id="tab_admission" role="tabpanel">
                <div class="ipd-tab-panel" id="tab_admission_content">Loading...</div>
            </div>
            <div class="tab-pane fade" id="tab_charges" role="tabpanel">
                <div class="ipd-tab-panel" id="tab_charges_content">Loading...</div>
            </div>
            <div class="tab-pane fade" id="tab_package" role="tabpanel">
                <div class="ipd-tab-panel" id="tab_package_content">Loading...</div>
            </div>
            <div class="tab-pane fade" id="tab_diagnosis" role="tabpanel">
                <div class="ipd-tab-panel" id="tab_diagnosis_content">Loading...</div>
            </div>
            <div class="tab-pane fade" id="tab_medical" role="tabpanel">
                <div class="ipd-tab-panel" id="tab_medical_content">Loading...</div>
            </div>
            <div class="tab-pane fade" id="tab_bill" role="tabpanel">
                <div class="ipd-tab-panel" id="tab_bill_content">Loading...</div>
            </div>
            <div class="tab-pane fade" id="tab_discharge" role="tabpanel">
                <div class="ipd-tab-panel" id="tab_discharge_content">Loading...</div>
            </div>
            <div class="tab-pane fade" id="tab_documents" role="tabpanel">
                <div class="ipd-tab-panel" id="tab_documents_content">Loading...</div>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="payModal" tabindex="-1" aria-labelledby="payModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="payModalLabel">Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="payModal-bodyc"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="payModal_ded" tabindex="-1" aria-labelledby="payModalDedLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="payModalDedLabel">Payment Deduction</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="payModal_ded-bodyc"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="payModal_TPA" tabindex="-1" aria-labelledby="payModalTpaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="payModalTpaLabel">Payment TPA and Others</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="payModal_TPA-bodyc"></div>
            </div>
        </div>
    </div>
</div>

<script>
    (function() {
        function loadTabContent(tabButton) {
            var url = tabButton.getAttribute('data-url');
            var target = tabButton.getAttribute('data-bs-target');
            if (!url || !target) {
                return;
            }
            var panel = document.querySelector(target + ' .ipd-tab-panel');
            if (!panel) {
                return;
            }
            panel.innerHTML = 'Loading...';
            load_form_div(url, panel.id);
        }

        var tabButtons = document.querySelectorAll('#ipdPanelTabs button[data-url]');
        tabButtons.forEach(function(button) {
            button.addEventListener('shown.bs.tab', function() {
                loadTabContent(button);
            });
        });

        var firstTab = document.querySelector('#ipdPanelTabs button[data-url]');
        if (firstTab) {
            loadTabContent(firstTab);
        }

        if (window.jQuery) {
            $(document).on('ipd:admission-updated', function(event, detail) {
                detail = detail || {};
                var admitDate = document.getElementById('ipd-panel-admit-date');
                var dischargeDate = document.getElementById('ipd-panel-discharge-date');
                var noDays = document.getElementById('ipd-panel-no-days');

                if (admitDate && typeof detail.admit_date === 'string') {
                    admitDate.textContent = detail.admit_date;
                }
                if (dischargeDate && typeof detail.discharge_date === 'string') {
                    dischargeDate.textContent = detail.discharge_date;
                }
                if (noDays && typeof detail.no_days === 'string') {
                    noDays.textContent = detail.no_days;
                }
            });
        } else {
            document.addEventListener('ipd:admission-updated', function(event) {
                var detail = event.detail || {};
                var admitDate = document.getElementById('ipd-panel-admit-date');
                var dischargeDate = document.getElementById('ipd-panel-discharge-date');
                var noDays = document.getElementById('ipd-panel-no-days');

                if (admitDate && typeof detail.admit_date === 'string') {
                    admitDate.textContent = detail.admit_date;
                }
                if (dischargeDate && typeof detail.discharge_date === 'string') {
                    dischargeDate.textContent = detail.discharge_date;
                }
                if (noDays && typeof detail.no_days === 'string') {
                    noDays.textContent = detail.no_days;
                }
            });
        }

        var payModal = document.getElementById('payModal');
        if (payModal) {
            payModal.addEventListener('shown.bs.modal', function(event) {
                var button = event.relatedTarget;
                var ipdId = button ? button.getAttribute('data-ipd-id') : '';
                if (ipdId) {
                    load_form_div('<?= site_url('billing/ipd/payment/modal') ?>/' + ipdId, 'payModal-bodyc');
                }
            });
        }

        var payModalDed = document.getElementById('payModal_ded');
        if (payModalDed) {
            payModalDed.addEventListener('shown.bs.modal', function(event) {
                var button = event.relatedTarget;
                var ipdId = button ? button.getAttribute('data-ipd-id') : '';
                if (ipdId) {
                    load_form_div('<?= site_url('billing/ipd/payment/deduction-modal') ?>/' + ipdId, 'payModal_ded-bodyc');
                }
            });
        }

        var payModalTpa = document.getElementById('payModal_TPA');
        if (payModalTpa) {
            payModalTpa.addEventListener('shown.bs.modal', function(event) {
                var button = event.relatedTarget;
                var ipdId = button ? button.getAttribute('data-ipd-id') : '';
                if (ipdId) {
                    load_form_div('<?= site_url('billing/ipd/payment/tpa-modal') ?>/' + ipdId, 'payModal_TPA-bodyc');
                }
            });
        }

        // Convert to IPD Modal handling
        var convertModal = document.getElementById('convertToIpdModal');
        if (convertModal) {
            convertModal.addEventListener('shown.bs.modal', function() {
                var $bedSelect = $('#convert_target_bed_id');
                var $docSelect = $('#convert_doctor_id');

                $bedSelect.html('<option value="">Loading available beds...</option>');

                $.getJSON('<?= site_url('billing/ipd/available-ipd-beds') ?>', function(resp) {
                    if (resp && resp.status) {
                        var bedHtml = '<option value="">-- Select Target Inpatient Bed --</option>';
                        var groupedBeds = {};
                        (resp.beds || []).forEach(function(b) {
                            var wName = b.ward_name ? (b.ward_name + ' (' + (b.ward_type || 'General') + ')') : 'General Wards';
                            if (!groupedBeds[wName]) {
                                groupedBeds[wName] = [];
                            }
                            groupedBeds[wName].push(b);
                        });

                        for (var group in groupedBeds) {
                            bedHtml += '<optgroup label="' + group + '">';
                            groupedBeds[group].forEach(function(b) {
                                bedHtml += '<option value="' + b.id + '">Bed ' + (b.bed_number || b.bed_code) + ' - ' + group + '</option>';
                            });
                            bedHtml += '</optgroup>';
                        }
                        $bedSelect.html(bedHtml);

                        var docHtml = '<option value="">Keep current attending doctor</option>';
                        (resp.doctors || []).forEach(function(d) {
                            docHtml += '<option value="' + d.id + '">' + d.doc_name + '</option>';
                        });
                        $docSelect.html(docHtml);
                    } else {
                        $bedSelect.html('<option value="">Failed to load beds</option>');
                    }
                }).fail(function() {
                    $bedSelect.html('<option value="">Unable to load beds</option>');
                });
            });

            $('#convertIpdForm').on('submit', function(e) {
                e.preventDefault();
                var $btn = $('#btnConfirmConvertToIpd');
                var bedId = $('#convert_target_bed_id').val();
                var reason = $('#convert_reason').val();

                if (!bedId) {
                    alert('Please select a target Inpatient Bed.');
                    return;
                }
                if (!reason || reason.trim() === '') {
                    alert('Please specify the clinical reason for conversion to IPD.');
                    return;
                }

                $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Converting...');

                $.post('<?= site_url('billing/ipd/convert-to-ipd') ?>', $(this).serialize(), function(res) {
                    $btn.prop('disabled', false).html('<i class="bi bi-check-circle-fill"></i> Confirm &amp; Transfer to IPD');
                    if (res && res.status) {
                        var modalInstance = bootstrap.Modal.getInstance(convertModal);
                        if (modalInstance) {
                            modalInstance.hide();
                        }
                        if (typeof window.notify === 'function') {
                            window.notify('success', 'IPD Conversion', res.message || 'Converted to Inpatient successfully');
                        } else {
                            alert(res.message || 'Converted to Inpatient successfully');
                        }
                        load_form_div('<?= base_url('billing/ipd/panel/' . (int) ($ipd->id ?? 0)) ?>', 'maindiv', 'IPD Panel');
                    } else {
                        alert(res.message || 'Failed to convert to IPD');
                    }
                }, 'json').fail(function(xhr) {
                    $btn.prop('disabled', false).html('<i class="bi bi-check-circle-fill"></i> Confirm &amp; Transfer to IPD');
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Server error occurred during conversion';
                    alert(msg);
                });
            });
        }
    })();
</script>

<!-- Convert / Escalate to IPD Modal -->
<div class="modal fade" id="convertToIpdModal" tabindex="-1" aria-labelledby="convertToIpdModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="convertToIpdModalLabel">
                    <i class="bi bi-arrow-up-right-circle-fill"></i> Escalate / Convert to Inpatient (IPD)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2" style="font-size:13px;">
                    <i class="bi bi-info-circle-fill"></i>
                    Converting this patient to <strong>Inpatient (IPD)</strong> will transfer the patient to an IPD ward/bed and update their encounter status.
                    <strong>All current Day Care / Emergency bills, orders, and medications will automatically remain unified under this patient's invoice.</strong>
                </div>

                <form id="convertIpdForm">
                    <input type="hidden" name="ipd_id" value="<?= (int) ($ipd->id ?? 0) ?>">
                    
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold">Select Inpatient Ward &amp; Bed <span class="text-danger">*</span></label>
                            <select class="form-select" id="convert_target_bed_id" name="target_bed_id" required>
                                <option value="">Loading available beds...</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold">Admitting / Primary Consultant</label>
                            <select class="form-select" id="convert_doctor_id" name="doctor_id">
                                <option value="">Keep current doctor</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Reason for Escalation / IPD Admission <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="conversion_reason" id="convert_reason" placeholder="e.g. Clinical deterioration, post-op complication, stay required > 24 hours, ICU monitoring needed" required>
                    </div>

                    <div class="card border-light-subtle mb-3">
                        <div class="card-header bg-light py-2">
                            <strong class="small text-primary"><i class="bi bi-journal-medical"></i> SBAR Clinical Handover Protocol (Medical Standard)</strong>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small mb-1"><strong>S - Situation:</strong></label>
                                    <textarea class="form-control form-control-sm" name="sbar_situation" rows="2" placeholder="Current condition, acute change, vital signs..."></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1"><strong>B - Background:</strong></label>
                                    <textarea class="form-control form-control-sm" name="sbar_background" rows="2" placeholder="Admission diagnosis, procedures done in ER/Day Care, past medical history..."></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1"><strong>A - Assessment:</strong></label>
                                    <textarea class="form-control form-control-sm" name="sbar_assessment" rows="2" placeholder="Clinical findings, lab investigations, IV access, O2 requirements..."></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1"><strong>R - Recommendation:</strong></label>
                                    <textarea class="form-control form-control-sm" name="sbar_recommendation" rows="2" placeholder="Target monitoring plan, stat medications, pending lab reviews..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger" id="btnConfirmConvertToIpd">
                            <i class="bi bi-check-circle-fill"></i> Confirm &amp; Transfer to IPD
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ipdPaymentsModal" tabindex="-1" aria-labelledby="ipdPaymentsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="ipdPaymentsModalLabel">
                    <i class="bi bi-cash-stack text-success me-2"></i>IPD Payments &amp; Receipts History
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="ipdPaymentsModalBody">
                <div class="text-center text-muted py-4">
                    <span class="spinner-border spinner-border-sm text-primary me-2"></span>Loading payment history...
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-success" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#payModal" data-ipd-id="<?= (int) ($ipd->id ?? 0) ?>">
                    <i class="bi bi-plus-circle me-1"></i>Add Payment
                </button>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php if ($bedHistoryCount > 0): ?>
<div class="modal fade" id="ipdBedHistoryModal" tabindex="-1" aria-labelledby="ipdBedHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="ipdBedHistoryModalLabel">
                        <i class="bi bi-hospital text-primary me-2"></i>Bed Assignment History
                    </h5>
                    <small class="text-muted">Bed transfers &amp; assignments are managed in the Nursing Panel</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Ward</th>
                                <th>Bed</th>
                                <th>Assigned</th>
                                <th>Released</th>
                                <th>Type</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bedAssignments as $bRow): ?>
                                <tr>
                                    <td class="fw-semibold"><?= esc($bRow->ward_name ?? '-') ?></td>
                                    <td><code><?= esc($bRow->bed_number ?? $bRow->bed_code ?? '-') ?></code></td>
                                    <td class="small"><?= esc($bRow->assigned_date ?? '-') ?></td>
                                    <td class="small">
                                        <?= ! empty($bRow->released_date) ? esc($bRow->released_date) : '<span class="badge bg-success-subtle text-success">Current</span>' ?>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?= esc($bRow->assignment_type ?? 'Assign') ?></span></td>
                                    <td class="small text-muted"><?= esc($bRow->remarks ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
(function() {
    var payHistModal = document.getElementById('ipdPaymentsModal');
    if (payHistModal) {
        payHistModal.addEventListener('show.bs.modal', function() {
            var body = document.getElementById('ipdPaymentsModalBody');
            if (!body) return;
            body.innerHTML = '<div class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm text-primary me-2"></span>Loading payment history...</div>';
            fetch('<?= site_url('billing/ipd/panel/' . (int) ($ipd->id ?? 0) . '/tab/payments') ?>', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function(r) { return r.text(); })
            .then(function(html) { body.innerHTML = html; })
            .catch(function() {
                body.innerHTML = '<div class="alert alert-danger mb-0">Unable to load payment history.</div>';
            });
        });
    }
})();

window.ipdUpdateKpiCards = function(s) {
    if (!s || typeof s !== 'object') return;
    var fmt = function(v, dec) {
        var n = parseFloat(v);
        if (isNaN(n)) n = 0;
        return '₹' + n.toLocaleString('en-IN', { minimumFractionDigits: dec, maximumFractionDigits: dec });
    };
    var setEl = function(id, text) {
        var el = document.getElementById(id);
        if (el) el.textContent = text;
    };
    if (s.net_amount !== undefined) setEl('ipd-kpi-net', fmt(s.net_amount, 2));
    if (s.charge_amount !== undefined) setEl('ipd-kpi-charges', fmt(s.charge_amount, 2));
    if (s.med_amount !== undefined) setEl('ipd-kpi-med-cr', fmt(s.med_amount, 2));
    if (s.total_paid_amount !== undefined) setEl('ipd-kpi-paid', fmt(s.total_paid_amount, 2));
    if (s.balance_amount !== undefined) {
        var balEl = document.getElementById('ipd-kpi-bal');
        if (balEl) {
            var bVal = parseFloat(s.balance_amount) || 0;
            balEl.textContent = 'Bal: ' + fmt(bVal, 2);
            balEl.className = 'badge ' + (bVal > 0 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success');
        }
    }
    if (s.cash_med_amount !== undefined) setEl('ipd-kpi-rx-cash', fmt(s.cash_med_amount, 2));
    if (s.med_paid !== undefined) setEl('ipd-kpi-rx-paid', fmt(s.med_paid, 2));

    var utilLabel = document.getElementById('ipd-kpi-util-label');
    var utilBar = document.getElementById('ipd-kpi-util-bar');
    if (utilLabel && utilBar && s.net_amount !== undefined) {
        var sanc = parseFloat(utilLabel.getAttribute('data-sanctioned') || '0') || 0;
        if (sanc > 0) {
            var net = parseFloat(s.net_amount) || 0;
            var pct = Math.min(100, Math.round((net / sanc) * 100));
            utilLabel.textContent = fmt(net, 0) + ' / ' + fmt(sanc, 0) + ' (' + pct + '%)';
            utilLabel.className = pct >= 100 ? 'text-danger' : 'text-success';
            utilBar.style.width = pct + '%';
            utilBar.className = 'progress-bar ' + (pct >= 100 ? 'bg-danger' : (pct >= 80 ? 'bg-warning' : 'bg-success'));
        }
    }
};
if (typeof window.ipdMedicalBillsUpdateDashboardCards !== 'function') {
    window.ipdMedicalBillsUpdateDashboardCards = window.ipdUpdateKpiCards;
}
</script>