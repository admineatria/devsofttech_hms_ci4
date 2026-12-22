<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * Unified Supplier Ledger & Accounts Payout Service for Hospital Store Stock (/Storestock <-> /Finance).
 *
 * Accounting convention (Supplier Payable Ledger):
 *   Credit (+) = Payable to Supplier (GRN Purchase Invoice, Opening Credit Balance)
 *   Debit  (-) = Settled / Reduced Payable (Payout Payment by Accounts, Purchase Return Debit Note)
 *   Net Balance = SUM(credit_amount) - SUM(debit_amount)  (> 0 means Hospital owes Supplier)
 */
class HospitalStoreSupplierLedgerService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    /**
     * Get current net payable balance for a supplier.
     */
    public function getSupplierBalance(int $supplierId): float
    {
        if (! $this->db->tableExists('hsm_supplier_ledger')) {
            return 0.0;
        }
        $row = $this->db->query(
            'SELECT COALESCE(SUM(credit_amount) - SUM(debit_amount), 0) AS bal FROM hsm_supplier_ledger WHERE supplier_id = ?',
            [$supplierId]
        )->getRowArray();

        return round((float) ($row['bal'] ?? 0), 2);
    }

    /**
     * Post a single ledger entry and compute accurate running balance_after.
     */
    public function postLedgerEntry(array $data): int
    {
        if (! $this->db->tableExists('hsm_supplier_ledger')) {
            return 0;
        }

        $supplierId = (int) ($data['supplier_id'] ?? 0);
        if ($supplierId <= 0) {
            return 0;
        }

        $credit = round(max(0.0, (float) ($data['credit_amount'] ?? 0)), 2);
        $debit  = round(max(0.0, (float) ($data['debit_amount'] ?? 0)), 2);
        $curBal = $this->getSupplierBalance($supplierId);
        $newBal = round($curBal + $credit - $debit, 2);
        $now    = date('Y-m-d H:i:s');

        $this->db->table('hsm_supplier_ledger')->insert([
            'supplier_id'   => $supplierId,
            'entry_date'    => $data['entry_date'] ?? date('Y-m-d'),
            'entry_type'    => (string) ($data['entry_type'] ?? 'adjustment'),
            'ref_table'     => $data['ref_table'] ?? null,
            'ref_id'        => isset($data['ref_id']) ? (int) $data['ref_id'] : null,
            'ref_no'        => $data['ref_no'] ?? null,
            'debit_amount'  => $debit,
            'credit_amount' => $credit,
            'balance_after' => $newBal,
            'payment_mode'  => $data['payment_mode'] ?? null,
            'payment_ref'   => $data['payment_ref'] ?? null,
            'remarks'       => $data['remarks'] ?? null,
            'created_by'    => isset($data['created_by']) ? (int) $data['created_by'] : null,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * Auto-credit Supplier Ledger when a GRN is posted to inventory (idempotent).
     */
    public function postGrnInvoice(array $grn, int $userId = 0): int
    {
        if (! $this->db->tableExists('hsm_supplier_ledger')) {
            return 0;
        }
        $grnId = (int) ($grn['id'] ?? 0);
        $supplierId = (int) ($grn['supplier_id'] ?? 0);
        $netAmount = round((float) ($grn['net_amount'] ?? 0), 2);
        if ($grnId <= 0 || $supplierId <= 0 || $netAmount <= 0) {
            return 0;
        }

        $exists = $this->db->table('hsm_supplier_ledger')
            ->where('ref_table', 'hsm_grns')
            ->where('ref_id', $grnId)
            ->where('entry_type', 'grn_invoice')
            ->countAllResults();
        if ($exists > 0) {
            return 0;
        }

        $invNo = trim((string) ($grn['supplier_invoice_no'] ?? ''));
        $refNo = $invNo !== '' ? ($grn['grn_no'] . ' / Inv ' . $invNo) : (string) ($grn['grn_no'] ?? ('GRN-' . $grnId));

        return $this->postLedgerEntry([
            'supplier_id'   => $supplierId,
            'entry_date'    => ! empty($grn['invoice_date']) ? $grn['invoice_date'] : ($grn['grn_date'] ?? date('Y-m-d')),
            'entry_type'    => 'grn_invoice',
            'ref_table'     => 'hsm_grns',
            'ref_id'        => $grnId,
            'ref_no'        => substr($refNo, 0, 80),
            'credit_amount' => $netAmount,
            'debit_amount'  => 0,
            'remarks'       => 'Purchase Invoice posted via GRN ' . ($grn['grn_no'] ?? ''),
            'created_by'    => $userId,
        ]);
    }

    /**
     * Auto-debit Supplier Ledger when a Purchase Return is posted (idempotent).
     */
    public function postPurchaseReturn(int $returnId, int $supplierId, string $returnNo, float $amount, string $reason, int $userId = 0): int
    {
        if (! $this->db->tableExists('hsm_supplier_ledger') || $returnId <= 0 || $supplierId <= 0 || $amount <= 0) {
            return 0;
        }

        $exists = $this->db->table('hsm_supplier_ledger')
            ->where('ref_table', 'hsm_purchase_returns')
            ->where('ref_id', $returnId)
            ->where('entry_type', 'purchase_return')
            ->countAllResults();
        if ($exists > 0) {
            return 0;
        }

        return $this->postLedgerEntry([
            'supplier_id'   => $supplierId,
            'entry_date'    => date('Y-m-d'),
            'entry_type'    => 'purchase_return',
            'ref_table'     => 'hsm_purchase_returns',
            'ref_id'        => $returnId,
            'ref_no'        => $returnNo,
            'credit_amount' => 0,
            'debit_amount'  => round($amount, 2),
            'remarks'       => 'Purchase Return Debit Note: ' . $reason,
            'created_by'    => $userId,
        ]);
    }

    /**
     * Generate unique payout number (HSM-PAY-YYYYMM-0001).
     */
    public function generatePayoutNo(): string
    {
        $ym = date('Ym');
        $prefix = 'HSM-PAY-' . $ym . '-';
        $row = $this->db->table('hsm_supplier_payouts')
            ->select('payout_no')
            ->like('payout_no', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $next = 1;
        if (! empty($row['payout_no'])) {
            $parts = explode('-', (string) $row['payout_no']);
            $last = (int) end($parts);
            if ($last > 0) {
                $next = $last + 1;
            }
        }
        return sprintf('%s%04d', $prefix, $next);
    }

    /**
     * Settle (Mark Paid) a Supplier Payout from Accounts / Finance section.
     * Atomically updates:
     *   1. hsm_supplier_payouts (status = paid)
     *   2. hsm_supplier_ledger (Debit entry reducing payable)
     *   3. hsm_grns (paid_amount + payment_status if linked to GRN)
     *   4. finance_outgoing_payment_history (Accounts outgoing record)
     *   5. finance_cash_transactions (Accounts Cashbook outflow when paid in Cash)
     */
    public function settlePayout(
        int $payoutId,
        float $paidAmount,
        string $paymentMode,
        string $paymentRef,
        string $accountsRemarks,
        int $userId,
        string $userName
    ): array {
        $payout = $this->db->table('hsm_supplier_payouts p')
            ->select('p.*, s.name AS supplier_name')
            ->join('hsm_suppliers s', 's.id = p.supplier_id', 'left')
            ->where('p.id', $payoutId)
            ->get()
            ->getRowArray();

        if (! $payout) {
            throw new \RuntimeException('Payout request not found.');
        }
        if ($payout['status'] === 'paid') {
            throw new \RuntimeException('This payout request is already marked as Paid.');
        }
        if ($payout['status'] === 'rejected') {
            throw new \RuntimeException('Rejected payout request cannot be paid.');
        }
        if ($paidAmount <= 0) {
            throw new \RuntimeException('Paid amount must be greater than zero.');
        }

        $now          = date('Y-m-d H:i:s');
        $today        = date('Y-m-d');
        $supplierId   = (int) $payout['supplier_id'];
        $supplierName = (string) ($payout['supplier_name'] ?? ('Supplier #' . $supplierId));
        $grnId        = ! empty($payout['grn_id']) ? (int) $payout['grn_id'] : null;
        $modeClean    = trim($paymentMode) !== '' ? trim($paymentMode) : 'Cash';
        $refClean     = trim($paymentRef);

        $this->db->transStart();

        // 1. Record in Finance Outgoing Payment History (if table exists)
        $financeOutgoingId = null;
        if ($this->db->tableExists('finance_outgoing_payment_history')) {
            $modeCode = match (strtolower($modeClean)) {
                'cash' => 1,
                'bank', 'neft', 'rtgs', 'neft/rtgs', 'bank/neft' => 2,
                'upi' => 3,
                'cheque' => 4,
                default => 1,
            };
            $this->db->table('finance_outgoing_payment_history')->insert([
                'payment_no'     => $payout['payout_no'],
                'payout_type'    => 'hospital_store_supplier',
                'payee_label'    => substr($supplierName, 0, 120),
                'request_id'     => $payoutId,
                'payment_date'   => $now,
                'amount'         => $paidAmount,
                'payment_mode'   => $modeCode,
                'card_tran_id'   => $refClean !== '' ? substr($refClean, 0, 80) : null,
                'credit_debit'   => 0,
                'remark'         => trim('Hospital Store Payout ' . $payout['payout_no'] . ($accountsRemarks !== '' ? ' - ' . $accountsRemarks : '')),
                'status'         => 'paid',
                'created_by'     => $userName,
                'created_by_id'  => $userId,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $financeOutgoingId = (int) $this->db->insertID();
        }

        // 2. Record Cash Outflow in Accounts Cashbook (finance_cash_transactions) when mode is Cash
        $financeCashTxnId = null;
        if (strtolower($modeClean) === 'cash' && $this->db->tableExists('finance_cash_transactions')) {
            $flag40a3 = $paidAmount > 10000 ? 1 : 0;
            $this->db->table('finance_cash_transactions')->insert([
                'txn_date'           => $today,
                'txn_type'           => 'vendor_payout',
                'flow_type'          => 'outflow',
                'department'         => 'Hospital Store',
                'reference_no'       => $payout['payout_no'],
                'amount'             => $paidAmount,
                'mode'               => 'Cash',
                'party_name'         => substr($supplierName, 0, 150),
                'narration'          => trim(
                    'Store Supplier Payout ' . $payout['payout_no']
                    . (! empty($payout['supplier_invoice_no']) ? ' | Inv: ' . $payout['supplier_invoice_no'] : '')
                    . ($accountsRemarks !== '' ? ' | ' . $accountsRemarks : '')
                ),
                'flag_269st'         => 0,
                'flag_40a3'          => $flag40a3,
                'is_compliance_hold' => 0,
                'compliance_note'    => $flag40a3 ? 'Cash payout > Rs. 10,000 (Sec 40A(3) review)' : null,
                'created_by'         => $userName,
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
            $financeCashTxnId = (int) $this->db->insertID();
        }

        // 3. Update hsm_supplier_payouts status -> paid
        $this->db->table('hsm_supplier_payouts')->where('id', $payoutId)->update([
            'paid_amount'         => $paidAmount,
            'status'              => 'paid',
            'payment_mode'        => $modeClean,
            'payment_ref'         => $refClean !== '' ? $refClean : null,
            'finance_cash_txn_id' => $financeCashTxnId,
            'finance_outgoing_id' => $financeOutgoingId,
            'approved_by'         => $payout['approved_by'] ?: $userId,
            'approved_by_name'    => $payout['approved_by_name'] ?: $userName,
            'approved_at'         => $payout['approved_at'] ?: $now,
            'paid_by'             => $userId,
            'paid_by_name'        => $userName,
            'paid_at'             => $now,
            'accounts_remarks'    => $accountsRemarks !== '' ? substr($accountsRemarks, 0, 255) : null,
            'updated_at'          => $now,
        ]);

        // 4. Debit Supplier Ledger (reduces payable balance)
        $this->postLedgerEntry([
            'supplier_id'   => $supplierId,
            'entry_date'    => $today,
            'entry_type'    => 'payout_payment',
            'ref_table'     => 'hsm_supplier_payouts',
            'ref_id'        => $payoutId,
            'ref_no'        => $payout['payout_no'],
            'credit_amount' => 0,
            'debit_amount'  => $paidAmount,
            'payment_mode'  => $modeClean,
            'payment_ref'   => $refClean !== '' ? $refClean : null,
            'remarks'       => trim(
                'Paid by Accounts (' . $modeClean . ')'
                . (! empty($payout['supplier_invoice_no']) ? ' against Inv ' . $payout['supplier_invoice_no'] : '')
                . ($accountsRemarks !== '' ? ' - ' . $accountsRemarks : '')
            ),
            'created_by'    => $userId,
        ]);

        // 5. Update GRN paid_amount & payment_status if linked to a specific GRN invoice
        if ($grnId !== null) {
            $grn = $this->db->table('hsm_grns')->where('id', $grnId)->get()->getRowArray();
            if ($grn) {
                $newPaid = round((float) ($grn['paid_amount'] ?? 0) + $paidAmount, 2);
                $netAmt  = round((float) ($grn['net_amount'] ?? 0), 2);
                $pStatus = $newPaid >= ($netAmt - 0.01) ? 'paid' : ($newPaid > 0 ? 'partial' : 'unpaid');
                $this->db->table('hsm_grns')->where('id', $grnId)->update([
                    'paid_amount'    => $newPaid,
                    'payment_status' => $pStatus,
                    'updated_at'     => $now,
                ]);
            }
        }

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Database transaction failed while settling supplier payout.');
        }

        return [
            'payout_no'           => $payout['payout_no'],
            'supplier_name'       => $supplierName,
            'paid_amount'         => $paidAmount,
            'payment_mode'        => $modeClean,
            'finance_cash_txn_id' => $financeCashTxnId,
            'finance_outgoing_id' => $financeOutgoingId,
            'new_balance'         => $this->getSupplierBalance($supplierId),
        ];
    }
}
