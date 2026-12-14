<?php
$pharmUser = function_exists('auth') ? auth()->user() : null;
$pharmIsAdmin = $pharmUser && method_exists($pharmUser, 'inGroup') && $pharmUser->inGroup('superadmin', 'admin', 'developer');
$canPharmSale = $pharmIsAdmin || ($pharmUser && method_exists($pharmUser, 'can') && ($pharmUser->can('pharmacy.sale.access') || $pharmUser->can('pharmacy.*')));
$canPharmStore = $pharmIsAdmin || ($pharmUser && method_exists($pharmUser, 'can') && ($pharmUser->can('pharmacy.store.manage') || $pharmUser->can('pharmacy.*')));
$canPharmReports = $pharmIsAdmin || ($pharmUser && method_exists($pharmUser, 'can') && ($pharmUser->can('pharmacy.reports.view') || $pharmUser->can('pharmacy.*')));
$canPharmMaster = $pharmIsAdmin || ($pharmUser && method_exists($pharmUser, 'can') && ($pharmUser->can('pharmacy.master.manage') || $pharmUser->can('pharmacy.*')));
$hasAnyPharmSection = $canPharmSale || $canPharmStore || $canPharmReports || $canPharmMaster;
?>
<div class="pagetitle d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2 pb-2 border-bottom">
    <div class="d-flex align-items-center gap-2">
        <h4 class="mb-0 text-primary fw-bold">
            <i class="bi bi-capsule-pill"></i> Medical Store
        </h4>
    </div>

    <!-- Right-aligned Actions & Dropdowns -->
    <div class="d-flex align-items-center flex-wrap gap-2">
        <?php if ($canPharmSale) { ?>
        <!-- Individual Frequent Sales & Billing Buttons -->
        <a class="btn btn-outline-primary btn-sm shadow-sm" href="javascript:load_form_div('<?= base_url('Medical/search_customer') ?>','medical-main','OPD Search Panel :Pharmacy');" title="Quick OPD Medicine Dispensing">
            <i class="bi bi-cart"></i> OPD Sale
        </a>
        <a class="btn btn-outline-primary btn-sm shadow-sm" href="javascript:load_form_div('<?= base_url('Medical/Invoice_Med_Draft') ?>','medical-main','Invoice List :Pharmacy');" title="Counter Sale Invoices">
            <i class="bi bi-receipt"></i> Invoice
        </a>
        <a class="btn btn-outline-primary btn-sm shadow-sm" href="javascript:load_form_div('<?= base_url('Medical/list_org_ipd') ?>','medical-main','IPD List :Pharmacy');" title="IPD / Indoor Patient Credit Billing">
            <i class="bi bi-hospital"></i> IPD or Credit Invoice
        </a>
        <a class="btn btn-outline-primary btn-sm shadow-sm" href="javascript:load_form_div('<?= base_url('Medical/list_org') ?>','medical-main','OrgCr. List :Pharmacy');" title="Corporate / TPA Organization Credit">
            <i class="bi bi-building"></i> Org. Credit Invoice
        </a>
        <?php } ?>

        <?php if ($canPharmStore) { ?>
        <!-- Store & Procurement Group -->
        <div class="btn-group">
            <button type="button" class="btn btn-outline-info btn-sm dropdown-toggle shadow-sm text-dark" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-box-seam"></i> Store &amp; Orders
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li><h6 class="dropdown-header text-uppercase py-1" style="font-size: 10px; letter-spacing: 0.5px;">Purchasing &amp; Supply</h6></li>
                <li>
                    <a class="dropdown-item py-1" href="javascript:load_form_div('<?= base_url('Medical/purchase_orders') ?>','medical-main','Purchase Orders :Pharmacy');">
                        <i class="bi bi-file-earmark-text text-primary me-2"></i> <strong>Purchase Orders (PO)</strong>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-1" href="javascript:load_form_div('<?= base_url('Medical/grn_list') ?>','medical-main','GRN Register :Pharmacy');">
                        <i class="bi bi-box-arrow-in-down text-success me-2"></i> <strong>Inward GRN</strong>
                    </a>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li><h6 class="dropdown-header text-uppercase py-1" style="font-size: 10px; letter-spacing: 0.5px;">Inventory &amp; Stores</h6></li>
                <li>
                    <a class="dropdown-item py-1" href="javascript:load_form_div('<?= base_url('Medical/store_stock') ?>','medical-main','Store Stock :Pharmacy');">
                        <i class="bi bi-boxes text-info me-2"></i> Store Stock &amp; Batches
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-1" href="javascript:load_form_div('<?= base_url('Medical/stock_audit_report') ?>','medical-main','Stock Audit :Pharmacy');">
                        <i class="bi bi-clipboard2-check text-warning me-2"></i> <strong>Stock Audit &amp; Reconciliation</strong>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-1 text-primary" href="<?= base_url('Medical/mobile') ?>" target="_blank">
                        <i class="bi bi-phone text-primary me-2"></i> <strong>Main Pharmacy Mobile App</strong>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-1" href="javascript:load_form_div('<?= base_url('Medical/main_store') ?>','medical-main','Store Main :Pharmacy');">
                        <i class="bi bi-display text-dark me-2"></i> Central Store Main
                    </a>
                </li>
            </ul>
        </div>
        <?php } ?>

        <?php if ($canPharmReports) { ?>
        <!-- Reports & Finance Group -->
        <div class="btn-group">
            <button type="button" class="btn btn-outline-success btn-sm dropdown-toggle shadow-sm" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-graph-up"></i> Reports &amp; Finance
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li><h6 class="dropdown-header text-uppercase py-1" style="font-size: 10px; letter-spacing: 0.5px;">Sales &amp; Cash</h6></li>
                <li>
                    <a class="dropdown-item py-1" href="javascript:load_form_div('<?= base_url('Medical_Report/Report_2') ?>','medical-main','Day Report :Pharmacy');">
                        <i class="bi bi-calendar-day text-primary me-2"></i> Day Counter Report
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-1" href="javascript:load_form_div('<?= base_url('Medical_Report/Report_1') ?>','medical-main','Sale Day Report :Pharmacy');">
                        <i class="bi bi-graph-up-arrow text-success me-2"></i> Sale Day Summary Report
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-1" href="javascript:load_form_div('<?= base_url('Medical_Report/Report_Payment_Recieved') ?>','medical-main','Payment Report :Pharmacy');">
                        <i class="bi bi-cash-stack text-info me-2"></i> Payment Received Report
                    </a>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li><h6 class="dropdown-header text-uppercase py-1" style="font-size: 10px; letter-spacing: 0.5px;">Settlement &amp; Dues</h6></li>
                <li>
                    <a class="dropdown-item py-1" href="javascript:load_form_div('<?= base_url('Medical/credit_payout_request') ?>','medical-main','Credit Payout Request :Pharmacy');">
                        <i class="bi bi-wallet2 text-warning me-2"></i> Credit Payout Request
                    </a>
                </li>
            </ul>
        </div>
        <?php } ?>

        <?php if ($canPharmMaster) { ?>
        <!-- Master Button -->
        <a class="btn btn-outline-secondary btn-sm shadow-sm" href="javascript:load_form_div('<?= base_url('Medical/master') ?>','medical-main','Master :Pharmacy');" title="Drug &amp; Pharmacy Masters">
            <i class="bi bi-sliders"></i> Master
        </a>
        <?php } ?>
    </div>
</div>

<section class="section">
    <div id="medical-main" class="pt-1" style="min-height: calc(100vh - 160px);">
        <?php if (! $hasAnyPharmSection) { ?>
            <div class="alert alert-info m-3">
                You have Pharmacy module access, but no Pharmacy sub-section permissions (Sales, Store &amp; Orders, Reports, or Master) are assigned to your role yet. Ask an administrator to grant the required Pharmacy permissions in Role Master.
            </div>
        <?php } ?>
    </div>
</section>
