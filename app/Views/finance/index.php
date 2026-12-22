<section class="content finance-sop">
    <?php $user = function_exists('auth') ? auth()->user() : null; ?>
    <?php $canBillingSubmit = $user && method_exists($user, 'can') ? ($user->can('finance.cash.billing.submit') || $user->can('finance.*')) : false; ?>
    <?php $canAccountsVerify = $user && method_exists($user, 'can') ? ($user->can('finance.cash.accounts.accept') || $user->can('finance.cash.accounts.verify') || $user->can('finance.*')) : false; ?>
    <?php $canBankAudit = $user && method_exists($user, 'can') ? ($user->can('finance.bank.deposit.create') || $user->can('finance.bank.audit') || $user->can('finance.bank.statement.update') || $user->can('finance.*')) : false; ?>
    <?php $canMedicalStoreCredit = $user && method_exists($user, 'can') ? ($user->can('finance.workflow.view') || $user->can('finance.access') || $user->can('finance.cash.accounts.accept') || $user->can('finance.cash.accounts.verify') || $user->can('finance.doctor_payout.manage') || $user->can('finance.*')) : false; ?>

    <div class="mb-3">
        <h2 class="mb-1">Accounts And Finance</h2>
        <p class="text-muted mb-0">Simple operational workflow for Billing cash statement submission, Accounts verification, and bank transaction audit.</p>
    </div>

    <div class="row g-3">
        <?php if ($canBillingSubmit): ?>
            <div class="col-md-4">
                <div class="card h-100 border-primary">
                    <div class="card-body">
                        <h5 class="card-title">1) Cash Collection Statement</h5>
                        <p class="small text-muted">Billing Department creates and submits daily cash statement to Accounts.</p>
                        <a class="btn btn-primary btn-sm" href="javascript:load_form('<?= base_url('billing/cash-submission/create') ?>','Billing Cash Statement Submission');">
                            Open Billing Statement
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($canAccountsVerify): ?>
            <div class="col-md-4">
                <div class="card h-100 border-info">
                    <div class="card-body">
                        <h5 class="card-title">2) Accounts Accept & Verify</h5>
                        <p class="small text-muted">Accounts Department accepts submitted statements and verifies payment records.</p>
                        <a class="btn btn-info btn-sm text-white" href="javascript:load_form('<?= base_url('Finance/cashbook/accounts') ?>','Accounts Accept and Verify');">
                            Open Verification Queue
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($canBankAudit): ?>
            <div class="col-md-4">
                <div class="card h-100 border-success">
                    <div class="card-body">
                        <h5 class="card-title">3) Bank Trans Audit</h5>
                        <p class="small text-muted">Audit bank transactions and mark updates posted in the bank statement register.</p>
                        <a class="btn btn-success btn-sm" href="javascript:load_form('<?= base_url('Finance/bank_deposits') ?>','Bank Transaction Audit');">
                            Open Bank Audit Register
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($canMedicalStoreCredit): ?>
            <div class="col-md-4">
                <div class="card h-100 border-warning">
                    <div class="card-body">
                        <h5 class="card-title">4) Medical Store Credit Account</h5>
                        <p class="small text-muted">Review credit payout requests raised by Medical Store and post settlement payments.</p>
                        <a class="btn btn-warning btn-sm text-white" href="javascript:load_form('<?= base_url('Finance/medical_store_credit_account') ?>','Medical Store Credit Account');">
                            Open Medical Store Credit
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-danger">
                    <div class="card-body">
                        <h5 class="card-title">5) Hospital Store Supplier Payouts</h5>
                        <p class="small text-muted">Settle Hospital Store (/Storestock) supplier purchase invoices in Cash, NEFT, UPI or Cheque with auto Cashbook &amp; Ledger sync.</p>
                        <a class="btn btn-danger btn-sm text-white" href="javascript:load_form('<?= base_url('Finance/store_supplier_payouts') ?>','Hospital Store Supplier Payouts');">
                            Open Store Supplier Payouts
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
