<?php
$user = function_exists('auth') ? auth()->user() : null;

$isAdmin = false;
if ($user && method_exists($user, 'inGroup')) {
    $isAdmin = $user->inGroup('superadmin', 'admin', 'developer');
}

$canTemplate = false;
if ($user && method_exists($user, 'can')) {
    $canTemplate = $user->can('template.pathology')
        || $user->can('template.ultrasound')
        || $user->can('template.xray')
        || $user->can('template.ct')
        || $user->can('template.mri')
        || $user->can('template.echo')
        || $user->can('template.*');
}

if (! $canTemplate && $isAdmin) {
    $canTemplate = true;
}

$canIpdNursing = $user && method_exists($user, 'can')
    ? ($user->can('ipd_nursing.view') || $user->can('ipd_nursing.*'))
    : false;
$canIpdDischarge = $user && method_exists($user, 'can')
    ? ($user->can('ipd_discharge.view') || $user->can('ipd_discharge.manage') || $user->can('ipd_discharge.*'))
    : false;
$canIpdOt = $user && method_exists($user, 'can')
    ? ($user->can('ipd_ot.view') || $user->can('ipd_ot.request.manage') || $user->can('ipd_ot.schedule.manage') || $user->can('ipd_ot.status.manage') || $user->can('ipd_ot.postop.manage') || $user->can('ipd_ot.*'))
    : false;
if ($isAdmin) {
    $canIpdNursing = true;
    $canIpdDischarge = true;
    $canIpdOt = true;
}

// Granular billing links visibility:
$canPatientList = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('billing.access') || $user->can('billing.opd.edit') || $user->can('billing.*')));
$canOpdInvoice = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('billing.access') || $user->can('billing.opd.edit') || $user->can('billing.*')));
$canChargesInvoice = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('billing.charges.view') || $user->can('billing.access') || $user->can('billing.*')));
$canIpdBilling = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('billing.ipd.access') || $user->can('billing.ipd.current-admission') || $user->can('billing.ipd.invoice') || $user->can('billing.ipd.cash-balance') || $user->can('billing.access') || $user->can('billing.*')));
$canOrgOpdInvoice = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('billing.access') || $user->can('billing.opd.edit') || $user->can('billing.*')));
$canPaymentRequest = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('billing.payment_request.view') || $user->can('billing.payment_request.manage') || $user->can('billing.*')));
$canRefundRequest = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('billing.refund.view') || $user->can('billing.refund.manage') || $user->can('billing.*')));
$canReportPanel = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('billing.access') || $user->can('reports.access') || $user->can('billing.*')));
$canOrgPacking = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('billing.access') || $user->can('billing.charges.view') || $user->can('billing.*')));
$canFinanceBilling = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('finance.cash.billing.submit') || $user->can('finance.*')));

$canBilling = $canPatientList || $canOpdInvoice || $canChargesInvoice || $canIpdBilling || $canOrgOpdInvoice || $canPaymentRequest || $canRefundRequest || $canReportPanel || $canOrgPacking || $canFinanceBilling;

$canPharmacy = false;
if ($user && method_exists($user, 'can')) {
    $canPharmacy = $user->can('pharmacy.access')
        || $user->can('pharmacy.sale.access')
        || $user->can('pharmacy.store.manage')
        || $user->can('pharmacy.reports.view')
        || $user->can('pharmacy.master.manage')
        || $user->can('pharmacy.*');
}

if (! $canPharmacy && $isAdmin) {
    $canPharmacy = true;
}

$canHospitalStock = false;
if ($user && method_exists($user, 'can')) {
    $canHospitalStock = $user->can('hospital_stock.access')
        || $user->can('hospital_stock.master.manage')
        || $user->can('hospital_stock.indent.create')
        || $user->can('hospital_stock.indent.approve')
        || $user->can('hospital_stock.issue')
        || $user->can('hospital_stock.purchase.manage')
        || $user->can('hospital_stock.report.view')
        || $user->can('hospital_stock.*');
}

if (! $canHospitalStock && $isAdmin) {
    $canHospitalStock = true;
}

$canFinance = false;
if ($user && method_exists($user, 'can')) {
    $canFinance = $user->can('finance.workflow.view')
        || $user->can('finance.access')
        || $user->can('finance.cash.billing.submit')
        || $user->can('finance.cash.accounts.accept')
        || $user->can('finance.cash.accounts.verify')
        || $user->can('finance.bank.deposit.create')
        || $user->can('finance.bank.audit')
        || $user->can('finance.bank.statement.update')
        || $user->can('finance.payment.edit')
        || $user->can('finance.compliance.view')
        || $user->can('finance.doctor_payout.manage')
        || $user->can('finance.vendor.manage')
        || $user->can('finance.po.manage')
        || $user->can('finance.grn.manage')
        || $user->can('finance.invoice.manage')
        || $user->can('finance.*');
}

$canFinanceBilling = false;
$canFinanceAccounts = false;
$canFinanceBank = false;
$canFinancePaymentEdit = false;
$canFinancePayout = false;
if ($user && method_exists($user, 'can')) {
    $canFinanceBilling = $user->can('finance.cash.billing.submit') || $user->can('finance.*');
    $canFinanceAccounts = $user->can('finance.cash.accounts.accept') || $user->can('finance.cash.accounts.verify') || $user->can('finance.*');
    $canFinanceBank = $user->can('finance.bank.audit') || $user->can('finance.bank.statement.update') || $user->can('finance.*');
    $canFinancePaymentEdit = $user->can('finance.payment.edit') || $user->can('finance.*');
    $canFinancePayout = $user->can('finance.doctor_payout.manage') || $user->can('finance.*');
}

$canDoctorWorkAppointment = $isAdmin || ($user && method_exists($user, 'can') && (
    $user->can('doctor_work.appointment.view_self')
    || $user->can('doctor_work.appointment.view_others')
    || $user->can('doctor_work.appointment.view')
    || $user->can('doctor_work.access')
    || $user->can('doctor_work.*')
));
$canDoctorWorkRxGroup = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('doctor_work.rx_group.manage') || $user->can('doctor_work.*')));
$canDoctorWorkMedicine = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('doctor_work.medicine.manage') || $user->can('doctor_work.*')));
$canDoctorWorkAdvice = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('doctor_work.advice.manage') || $user->can('doctor_work.*')));
$canDoctorWorkTemplates = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('doctor_work.template_workspace.access') || $user->can('doctor_work.*')));
$canDoctorWorkImmunization = $isAdmin || ($user && method_exists($user, 'can') && (
    $user->can('doctor_work.immunization.access')
    || $user->can('doctor_work.immunization.record-manage')
    || $user->can('doctor_work.immunization.schedule-manage')
    || $user->can('doctor_work.*')
));
$canDoctorWork = $canDoctorWorkAppointment
    || $canDoctorWorkRxGroup
    || $canDoctorWorkMedicine
    || $canDoctorWorkAdvice
    || $canDoctorWorkTemplates
    || $canDoctorWorkImmunization;

$diagnosisAllowedModalities = \App\Libraries\DiagnosisDoctorAccess::allowedModalities($user);
$canDiagnosisWork = ! empty($diagnosisAllowedModalities);
$canDiagnosisReport = $isAdmin || ($user && method_exists($user, 'can') && (
    $user->can('diagnosis.report.view')
    || $user->can('diagnosis.*')
));

$canAbdm = false;
if ($user && method_exists($user, 'can')) {
    $canAbdm = $user->can('abdm.access')
        || $user->can('abdm.taskboard.access')
        || $user->can('abdm.gateway.use')
        || $user->can('abdm.bridge_log.view')
        || $user->can('abdm.*');
}

if (! $canAbdm && $user && method_exists($user, 'inGroup')) {
    $canAbdm = $user->inGroup('superadmin', 'admin', 'developer');
}

$canNhcxWorkspace = $isAdmin || ($user && method_exists($user, 'can') && (
    $user->can('billing.access')
    || $user->can('billing.ipd.access')
    || $user->can('billing.ipd.invoice')
    || $user->can('billing.*')
    || $user->can('abdm.access')
    || $user->can('abdm.gateway.use')
    || $user->can('abdm.*')
));

// Bed Status is open for all logged-in users
$canBedStatus = ($user !== null);


// Granular reports permissions:
$canCollectionReport = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('reports.collection.view') || $user->can('reports.access') || $user->can('reports.*')));
$canOldPaymentReport = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('reports.collection.view') || $user->can('reports.access') || $user->can('reports.*')));
$canOpdTotalReport = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('reports.access') || $user->can('reports.*') || $user->can('billing.access')));
$canInsuranceCreditReport = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('reports.insurance_credit.view') || $user->can('reports.access') || $user->can('reports.*')));
$canNabhAuditReport = $isAdmin || ($user && method_exists($user, 'can') && ($user->can('reports.nabh_audit.view') || $user->can('reports.access') || $user->can('reports.*')));

$canReports = $canCollectionReport || $canOldPaymentReport || $canOpdTotalReport || $canDiagnosisReport || $canInsuranceCreditReport || $canNabhAuditReport;

$canAdminPanel = false;
if ($user && method_exists($user, 'can')) {
    $canAdminPanel = $user->can('admin.access')
        || $user->can('admin.settings');
}

if (! $canAdminPanel && $user && method_exists($user, 'inGroup')) {
    $canAdminPanel = $user->inGroup('superadmin', 'admin', 'developer');
}

$canChargesSettings = false;
if ($user && method_exists($user, 'can')) {
    $canChargesSettings = $user->can('settings.charges.access')
        || $user->can('admin.settings')
        || $user->can('admin.access');
}

if (! $canChargesSettings && $user && method_exists($user, 'inGroup')) {
    $canChargesSettings = $user->inGroup('superadmin', 'admin', 'developer');
}
?>
<ul class="sidebar-nav" id="sidebar-nav">
    <li class="nav-item">
        <a class="nav-link" href="javascript:load_form('<?= base_url('dashboard') ?>','Dashboard');">
            <i class="bi bi-grid"></i>
            <span>Dashboard</span>
        </a>
    </li>
    <?php if ($canBedStatus) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('setting/admin/bed-status') ?>','Bed Status');">
                <i class="bi bi-geo-alt"></i>
                <span>Bed Status</span>
            </a>
        </li>
    <?php } ?>
    <?php $isNhcxEnabled = function_exists('hospital_setting_value') && hospital_setting_value('HMS_NHCX_ENABLED', '0') === '1'; ?>
    <?php if ($isNhcxEnabled && ($canIpdBilling || $canPatientList || $canInsuranceCreditReport || $canAbdm || $canReports)) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed d-flex align-items-center" href="javascript:load_form('<?= base_url('reception/claim-status') ?>','Live Claim Status (NHCX)');">
                <i class="bi bi-shield-check"></i>
                <span>Live Claim Status (NHCX)</span>
                <span class="badge rounded-pill bg-danger ms-auto d-none" id="nhcxSidebarBadge" style="font-size:10.5px;">0</span>
            </a>
        </li>
    <?php } ?>
    <?php if ($canBilling || ($isNhcxEnabled && $canNhcxWorkspace)) { ?>
    <li class="nav-heading">Billing</li>
    <?php if ($canPatientList) { ?>
    <li class="nav-item">
        <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('/billing/patient') ?>','Patient List')">
            <i class="bi bi-person-lines-fill"></i>
            <span>Patient List</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('/billing/patient/abha') ?>','ABHA Management')">
            <i class="bi bi-person-vcard-fill"></i>
            <span>ABHA Management</span>
        </a>
    </li>
    <?php } ?>
    <?php if ($canOpdInvoice) { ?>
    <li class="nav-item">
        <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Invoice/opdlist') ?>','OPD Invoice')">
            <i class="bi bi-receipt"></i>
            <span>OPD Invoice</span>
        </a>
    </li>
    <?php } ?>
    <?php if ($canChargesInvoice) { ?>
    <li class="nav-item">
        <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Invoice/chargeslist') ?>','Charges Invoice')">
            <i class="bi bi-journal-text"></i>
            <span>Charges Invoice</span>
        </a>
    </li>
    <?php } ?>
    <?php if ($canIpdBilling) { ?>
    <li class="nav-item">
        <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('/billing/ipd') ?>','IPD List')">
            <i class="bi bi-hospital"></i>
            <span>IPD Billing</span>
        </a>
    </li>
    <?php } ?>
    <?php if ($isNhcxEnabled && $canNhcxWorkspace) { ?>
    <li class="nav-item">
        <a class="nav-link collapsed d-flex align-items-center" href="javascript:load_form('<?= base_url('nhcx/workspace') ?>','NHCX / PMJAY Workspace');">
            <i class="bi bi-file-earmark-medical"></i>
            <span>NHCX / PMJAY Workspace</span>
        </a>
    </li>
    <?php } ?>
    <?php if ($canOrgOpdInvoice) { ?>
    <li class="nav-item">
        <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Orgcase/search_all') ?>','Org. OPD\'s Invoice')">
            <i class="bi bi-receipt-cutoff"></i>
            <span>Org. OPD's Invoice</span>
        </a>
    </li>
    <?php } ?>
    <?php if ($canPaymentRequest) { ?>
    <li class="nav-item">
        <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Invoice/list_req_payment') ?>','Payment Request')">
            <i class="bi bi-cash-coin"></i>
            <span>Payment Request</span>
        </a>
    </li>
    <?php } ?>
    <?php if ($canRefundRequest) { ?>
    <li class="nav-item">
        <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Invoice/list_refund') ?>','Refund Amount Request')">
            <i class="bi bi-arrow-counterclockwise"></i>
            <span>Refund Amount Request</span>
        </a>
    </li>
    <?php } ?>
    <?php if ($canReportPanel) { ?>
    <li class="nav-item">
        <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Report/index') ?>','Report Panel')">
            <i class="bi bi-grid-1x2"></i>
            <span>Report Panel</span>
        </a>
    </li>
    <?php } ?>
    <?php if ($canOrgPacking) { ?>
    <li class="nav-item">
        <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('org-packing') ?>','Organization Packing')">
            <i class="bi bi-box-seam"></i>
            <span>Org Packing </span>
        </a>
    </li>
    <?php } ?>
    <?php if ($canFinanceBilling) { ?>
    <li class="nav-item">
        <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('billing/cash-submission/create') ?>','Cash Submission')">
            <i class="bi bi-cash-stack"></i>
            <span>Cash Submission</span>
        </a>
    </li>
    <?php } ?>
    <?php } ?>
    <?php if ($canFinance) { ?>
        <li class="nav-heading">Accounts And Finance</li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Finance/index') ?>','Finance & Accounting')">
                <i class="bi bi-bank"></i>
                <span>Accounts And Finance</span>
            </a>
        </li>
        <?php if ($canFinanceBilling) { ?>
            <li class="nav-item">
                <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('billing/cash-submission/create') ?>','Billing Cash Statement Submission')">
                    <i class="bi bi-journal-arrow-up"></i>
                    <span>Billing Cash Statement</span>
                </a>
            </li>
        <?php } ?>
        <?php if ($canFinanceAccounts) { ?>
            <li class="nav-item">
                <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Finance/cashbook/accounts') ?>','Accounts Accept and Verify')">
                    <i class="bi bi-patch-check"></i>
                    <span>Accounts Verify Payment</span>
                </a>
            </li>
        <?php } ?>
        <?php if ($canFinancePaymentEdit) { ?>
            <li class="nav-item">
                <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Payment') ?>','Payment Edit')">
                    <i class="bi bi-pencil-square"></i>
                    <span>Payment Edit</span>
                </a>
            </li>
        <?php } ?>
        <?php if ($canFinanceBank) { ?>
            <li class="nav-item">
                <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Finance/bank_audit') ?>','Bank Payment Audit')">
                    <i class="bi bi-building"></i>
                    <span>Bank Audit And Statement</span>
                </a>
            </li>
        <?php } ?>
        <?php if ($canFinancePayout) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" data-bs-target="#finance-payout-nav" data-bs-toggle="collapse" href="#">
                <i class="bi bi-cash-stack"></i>
                <span>Payout</span>
                <i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <ul id="finance-payout-nav" class="nav-content collapse" data-bs-parent="#sidebar-nav">
                <li>
                    <a href="javascript:load_form('<?= base_url('Finance/payout/opd-consult') ?>','OPD Consult Payout')">
                        <i class="bi bi-circle"></i>
                        <span>OPD Consult Payout</span>
                    </a>
                </li>
            </ul>
        </li>
        <?php } ?>
    <?php } ?>
    <?php if ($canIpdNursing || $canIpdDischarge || $canIpdOt) { ?>
        <li class="nav-heading">In-Patient & Nursing Care</li>
        <?php if ($canIpdNursing) { ?>

        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('/ipd/patient') ?>','IPD Patient List')">
                <i class="bi bi-person-vcard"></i>
                <span>IPD Patient List</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('DoctorDocument/index') ?>','MRD & Patient Documents')">
                <i class="bi bi-folder2-open"></i>
                <span>MRD & Patient Documents</span>
            </a>
        </li>
        <?php } ?>
        <?php if ($canIpdOt) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('ot/queue') ?>','OT Surgery Queue')">
                <i class="bi bi-calendar2-week"></i>
                <span>OT Surgery Queue</span>
            </a>
        </li>
        <?php } ?>
        <?php if ($canIpdDischarge) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Ipd_discharge/search_patient') ?>','Discharge Management')">
                <i class="bi bi-file-medical"></i>
                <span>Discharge</span>
            </a>
        </li>
        <?php } ?>
    <?php } ?>
    
    <?php if ($canDoctorWork) { ?>
        <li class="nav-heading">Doctor's Work</li>
        <?php if ($canDoctorWorkAppointment) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('/opd/appointment') ?>','OPD Appointment List')">
                <i class="bi bi-calendar2-check"></i>
                <span>OPD Appointment List</span>
            </a>
        </li>
        <?php } ?>
        <?php if ($canDoctorWorkRxGroup) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Opd_prescription/rx_group_panel') ?>','Rx-Group')">
                <i class="bi bi-collection"></i>
                <span>Rx-Group</span>
            </a>
        </li>
        <?php } ?>
        <?php if ($canDoctorWorkMedicine) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Opd_prescription/opd_medicince') ?>','OPD Medicine')">
                <i class="bi bi-capsule"></i>
                <span>OPD Medicine</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Opd_prescription/opd_invest_master') ?>','Investigation Master')">
                <i class="bi bi-clipboard2-pulse"></i>
                <span>Investigation Master</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Opd_prescription/clinical_master_workspace') ?>','Clinical Master')">
                <i class="bi bi-heart-pulse"></i>
                <span>Clinical Master</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Opd_prescription/opd_invest_profile_master') ?>','Investigation Profile Master')">
                <i class="bi bi-collection"></i>
                <span>Investigation Profile Master</span>
            </a>
        </li>
        <?php } ?>
        <?php if ($canDoctorWorkAdvice) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Opd_prescription/opd_advice') ?>','OPD Advice Master')">
                <i class="bi bi-chat-left-text"></i>
                <span>OPD Advice Master</span>
            </a>
        </li>
        <?php } ?>
        <?php if ($canDoctorWorkTemplates) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Opd_prescription/template_workspace') ?>','Clinical Templates')">
                <i class="bi bi-journal-text"></i>
                <span>Clinical Templates</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('doctor_work/document_workspace') ?>','Doctor Documents Workspace')">
                <i class="bi bi-file-earmark-text"></i>
                <span>Document Issue </span>
            </a>
        </li>
        <?php } ?>
        <?php if ($canDoctorWorkImmunization) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Immunization') ?>','Immunization Record')">
                <i class="bi bi-shield-check"></i>
                <span>Immunization</span>
            </a>
        </li>
        <?php } ?>
    <?php } ?>
   
    <?php if ($canPharmacy) { ?>
        <li class="nav-heading">Pharmacy</li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Medical') ?>','Medical Store')">
                <i class="bi bi-capsule-pill"></i>
                <span>Pharmacy</span>
            </a>
        </li>
    <?php } ?>
    <?php if ($canHospitalStock) { ?>
        <li class="nav-heading">Hospital Stock</li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Storestock') ?>','Hospital Stock');">
                <i class="bi bi-box-seam"></i>
                <span>Hospital Stock</span>
            </a>
        </li>
    <?php } ?>

    <?php if ($canAbdm) { ?>
        <li class="nav-heading">ABDM</li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('AbdmTaskBoard') ?>','ABDM Task Board')">
                <i class="bi bi-shield-check"></i>
                <span>ABDM Task Board</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('AbdmFhirInspector') ?>','ABHA Filter & FHIR Inspector')">
                <i class="bi bi-funnel"></i>
                <span>ABHA Filter & FHIR Inspector</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('AbdmHiu') ?>','ABHA Patient Request List')">
                <i class="bi bi-clipboard2-pulse"></i>
                <span>ABHA Patient Request List</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('AbdmOpdQueue') ?>','ABDM OPD Queue')">
                <i class="bi bi-people"></i>
                <span>ABDM OPD Queue</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('AbdmBridgeLog') ?>','ABDM Bridge Log')">
                <i class="bi bi-journal-text"></i>
                <span>ABDM Bridge Log</span>
            </a>
        </li>
    <?php } ?>

    <?php if ($canReports) { ?>
        <li class="nav-heading">Reports</li>

        <?php if ($canCollectionReport) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Report/collection_report') ?>','Collection Report')">
                <i class="bi bi-graph-up"></i>
                <span>Collection Report</span>
            </a>
        </li>
        <?php } ?>
        <?php if ($canOldPaymentReport) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Report/old_payment_received_report') ?>','Old Payment Received Report')">
                <i class="bi bi-clock-history"></i>
                <span>Old Payment Received</span>
            </a>
        </li>
        <?php } ?>
        <?php if ($canOpdTotalReport) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Report/report_opd_total') ?>','OPD Total Report')">
                <i class="bi bi-bar-chart"></i>
                <span>OPD Total Report</span>
            </a>
        </li>
        <?php } ?>
        <?php if ($canDiagnosisReport) { ?>
            <li class="nav-item">
                <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Report/diagnosis_report') ?>','Diagnosis Report')">
                    <i class="bi bi-activity"></i>
                    <span>Diagnosis Report</span>
                </a>
            </li>
        <?php } ?>
        <?php if ($canInsuranceCreditReport) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Report/insurance_credit_main') ?>','Insurance Credit')">
                <i class="bi bi-file-medical"></i>
                <span>Insurance Credit </span>
            </a>
        </li>
        <?php } ?>
        <?php if ($canNabhAuditReport) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('Report/nabh_audit_report') ?>','NABH Audit Report')">
                <i class="bi bi-clipboard2-check"></i>
                <span>NABH Audit Report</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link collapsed" data-bs-target="#nabh-ims-nav" data-bs-toggle="collapse" href="#">
                <i class="bi bi-award"></i><span>NABH / MRD (IMS)</span><i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <ul id="nabh-ims-nav" class="nav-content collapse" data-bs-parent="#sidebar-nav">
                <li>
                    <a href="javascript:load_form('<?= base_url('nabh-ims/patient-record') ?>','Complete Medical Record (UHID)')">
                        <i class="bi bi-circle"></i><span>UHID Complete Record</span>
                    </a>
                </li>
                <li>
                    <a href="javascript:load_form('<?= base_url('nabh-ims/audit-trail') ?>','Clinical Audit &amp; Access Log')">
                        <i class="bi bi-circle"></i><span>Audit Trail &amp; Access Log</span>
                    </a>
                </li>
                <li>
                    <a href="javascript:load_form('<?= base_url('nabh-ims/document-control') ?>','Document Control Register')">
                        <i class="bi bi-circle"></i><span>Document Control (IMS.5a)</span>
                    </a>
                </li>
                <li>
                    <a href="javascript:load_form('<?= base_url('nabh-ims/retention') ?>','Retention &amp; Destruction')">
                        <i class="bi bi-circle"></i><span>Retention &amp; Destruction</span>
                    </a>
                </li>
                <li>
                    <a href="javascript:load_form('<?= base_url('nabh-ims/mr-audit') ?>','Medical Record Audit &amp; CAPA')">
                        <i class="bi bi-circle"></i><span>MR Audit &amp; CAPA (IMS.6)</span>
                    </a>
                </li>
                <li>
                    <a href="javascript:load_form('<?= base_url('nabh-ims/it-readiness') ?>','IT Backup &amp; Downtime Log')">
                        <i class="bi bi-circle"></i><span>IT Backup &amp; Downtime</span>
                    </a>
                </li>
                <li>
                    <a href="javascript:load_form('<?= base_url('nabh-ims/mlc-register') ?>','MLC Register (IMS.4d)')">
                        <i class="bi bi-circle"></i><span>MLC Register (IMS.4d)</span>
                    </a>
                </li>
                <li>
                    <a href="javascript:load_form('<?= base_url('nabh-ims/transfer-death') ?>','Transfers &amp; WHO Death Cert')">
                        <i class="bi bi-circle"></i><span>Transfer &amp; WHO Death Cert</span>
                    </a>
                </li>
                <li>
                    <a href="javascript:load_form('<?= base_url('nabh-ims/abbreviations') ?>','Approved Abbreviations (IMS.2e)')">
                        <i class="bi bi-circle"></i><span>Abbreviations Guard (IMS.2e)</span>
                    </a>
                </li>
                <li>
                    <a href="javascript:load_form('<?= base_url('nabh-ims/mrd-desk') ?>','ROI / RTI &amp; File Tracer')">
                        <i class="bi bi-circle"></i><span>ROI / RTI &amp; File Tracer</span>
                    </a>
                </li>
                <li>
                    <a href="javascript:load_form('<?= base_url('nabh-ims/mis-statutory') ?>','Management MIS &amp; Statutory')">
                        <i class="bi bi-circle"></i><span>MIS &amp; Statutory Registers</span>
                    </a>
                </li>
                <li>
                    <a href="javascript:load_form('<?= base_url('nabh-ims/break-glass') ?>','Emergency Break-Glass &amp; Timeliness')">
                        <i class="bi bi-circle"></i><span>Break-Glass &amp; Timeliness</span>
                    </a>
                </li>
                <li>
                    <a href="javascript:load_form('<?= base_url('nabh-ims/ai-assistants') ?>','AI NABH Compliance Assistants')">
                        <i class="bi bi-circle"></i><span>AI NABH Assistants</span>
                    </a>
                </li>
            </ul>
        </li>
        <?php } ?>
    <?php } ?>
    
    
    <?php if ($canDiagnosisWork) { ?>
        <li class="nav-heading">Diagnosis</li>
        <?php if (in_array('pathology', $diagnosisAllowedModalities, true)) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('diagnosis/pathology') ?>','Pathology')">
                <i class="bi bi-eyedropper"></i>
                <span>Pathology</span>
            </a>
        </li>
        <?php } ?>
        <?php if (in_array('biopsy', $diagnosisAllowedModalities, true)) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('diagnosis/biopsy') ?>','Biopsy')">
                <i class="bi bi-capsule"></i>
                <span>Biopsy</span>
            </a>
        </li>
        <?php } ?>
        <?php if (in_array('xray', $diagnosisAllowedModalities, true)) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('diagnosis/xray') ?>','X-Ray')">
                <i class="bi bi-file-medical"></i>
                <span>X-Ray</span>
            </a>
        </li>
        <?php } ?>
        <?php if (in_array('mri', $diagnosisAllowedModalities, true)) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('diagnosis/mri') ?>','MRI')">
                <i class="bi bi-circle-square"></i>
                <span>MRI</span>
            </a>
        </li>
        <?php } ?>
        <?php if (in_array('ctscan', $diagnosisAllowedModalities, true)) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('diagnosis/ctscan') ?>','CT-Scan')">
                <i class="bi bi-disc"></i>
                <span>CT-Scan</span>
            </a>
        </li>
        <?php } ?>
        <?php if (in_array('ultrasound', $diagnosisAllowedModalities, true)) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('diagnosis/ultrasound') ?>','Ultrasound')">
                <i class="bi bi-soundwave"></i>
                <span>Ultrasound</span>
            </a>
        </li>
        <?php } ?>
        <?php if (in_array('echo', $diagnosisAllowedModalities, true)) { ?>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('diagnosis/echo') ?>','Echo')">
                <i class="bi bi-heart-pulse"></i>
                <span>Echo</span>
            </a>
        </li>
        <?php } ?>
    <?php } ?>
    <?php if ($canAdminPanel || $canTemplate || $canChargesSettings) { ?>
        <li class="nav-heading">Admin & Settings</li>
        <?php if ($canAdminPanel) { ?>
            <li class="nav-item">
                <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('setting/admin') ?>','Admin Panel')">
                    <i class="bi bi-gear"></i>
                    <span>Admin</span>
                </a>
            </li>
        <?php } ?>
        <?php if ($canTemplate) { ?>
            <li class="nav-item">
                <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('setting/template') ?>','Template')">
                    <i class="bi bi-palette"></i>
                    <span>Template</span>
                </a>
            </li>
        <?php } ?>
        <?php if ($canChargesSettings) { ?>
            <li class="nav-item">
                <a class="nav-link collapsed" href="javascript:load_form('<?= base_url('setting/charges') ?>','Charges')">
                    <i class="bi bi-tags"></i>
                    <span>Charges</span>
                </a>
            </li>
        <?php } ?>
    <?php } ?>

</ul>
<?php if (! empty($isNhcxEnabled) && ($canIpdBilling || $canPatientList || $canInsuranceCreditReport || $canAbdm || $canReports)) { ?>
<script>
(function () {
    'use strict';
    if (window.__nhcxSidebarPollerInit) return;
    window.__nhcxSidebarPollerInit = true;

    window.updateNhcxSidebarBadge = function (data) {
        var badge = document.getElementById('nhcxSidebarBadge');
        if (!badge || !data) return;

        var unread  = Number(data.unread_count || 0);
        var queries = Number((data.summary && data.summary.queries_pending) || 0);
        var count   = unread > 0 ? unread : queries;

        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.classList.remove('d-none');
            var parts = [];
            if (unread > 0) parts.push(unread + ' unread update' + (unread === 1 ? '' : 's'));
            if (queries > 0) parts.push(queries + ' pending quer' + (queries === 1 ? 'y' : 'ies'));
            badge.title = parts.join(' · ');
        } else {
            badge.classList.add('d-none');
            badge.textContent = '0';
            badge.title = '';
        }
    };

    var statusUrl = '<?= esc(base_url('reception/claim-status/json'), 'js') ?>';
    function pollSidebarBadge() {
        if (document.hidden) return;
        // Skip duplicate poll when the Live Claim Status Board itself is actively open
        if (document.getElementById('nhcxReceptionBoard')) return;

        var params = new URLSearchParams({ scheme: 'ALL', bucket: 'all', q: '' });
        try {
            var since = localStorage.getItem('hmis_nhcx_last_seen_at') || '';
            if (since) params.set('since', since);
        } catch (e) {}

        fetch(statusUrl + '?' + params.toString(), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
            if (data && data.status !== 'error') {
                window.updateNhcxSidebarBadge(data);
            }
        })
        .catch(function () {});
    }

    setTimeout(pollSidebarBadge, 1500);
    setInterval(pollSidebarBadge, 60000);
})();
</script>
<?php } ?>