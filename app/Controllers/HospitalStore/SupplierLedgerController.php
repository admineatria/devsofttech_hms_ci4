<?php

namespace App\Controllers\HospitalStore;

use App\Services\HospitalStoreSupplierLedgerService;

class SupplierLedgerController extends BaseStoreController
{
    public function index()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }

        $supplierId = (int) ($this->request->getGet('supplier_id') ?? 0);
        $hasLedger  = $this->db->tableExists('hsm_supplier_ledger');
        $hasPayouts = $this->db->tableExists('hsm_supplier_payouts');

        $suppliers = $this->db->query(
            "SELECT s.id, s.name, s.phone, s.gst_no, s.status,
                    COALESCE(l.total_credit, 0) AS total_invoiced,
                    COALESCE(l.total_debit, 0) AS total_settled,
                    COALESCE(l.total_credit - l.total_debit, 0) AS net_payable,
                    COALESCE(p.pending_payout, 0) AS pending_payout_req
             FROM hsm_suppliers s
             LEFT JOIN (
                 SELECT supplier_id, SUM(credit_amount) AS total_credit, SUM(debit_amount) AS total_debit
                 FROM hsm_supplier_ledger
                 GROUP BY supplier_id
             ) l ON l.supplier_id = s.id
             LEFT JOIN (
                 SELECT supplier_id, SUM(requested_amount) AS pending_payout
                 FROM hsm_supplier_payouts
                 WHERE status IN ('requested', 'approved')
                 GROUP BY supplier_id
             ) p ON p.supplier_id = s.id
             ORDER BY net_payable DESC, s.name ASC"
        )->getResultArray();

        $summary = [
            'total_payable'   => 0.0,
            'total_settled'   => 0.0,
            'pending_payouts' => 0.0,
            'unpaid_grns'     => 0,
        ];
        foreach ($suppliers as $sup) {
            if ((float) $sup['net_payable'] > 0) {
                $summary['total_payable'] += (float) $sup['net_payable'];
            }
            $summary['total_settled']   += (float) $sup['total_settled'];
            $summary['pending_payouts'] += (float) $sup['pending_payout_req'];
        }
        if ($this->db->tableExists('hsm_grns')) {
            $summary['unpaid_grns'] = (int) $this->safeScalar(
                "SELECT COUNT(*) FROM hsm_grns WHERE status = 'posted' AND COALESCE(payment_status, 'unpaid') != 'paid'",
                [],
                0
            );
        }

        $selectedSupplier = null;
        $ledgerRows       = [];
        $unpaidGrns       = [];
        $recentPayouts    = [];

        if ($supplierId > 0) {
            $selectedSupplier = $this->db->table('hsm_suppliers')->where('id', $supplierId)->get()->getRowArray();
            if ($selectedSupplier && $hasLedger) {
                $ledgerRows = $this->db->table('hsm_supplier_ledger')
                    ->where('supplier_id', $supplierId)
                    ->orderBy('entry_date', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->limit(250)
                    ->get()
                    ->getResultArray();
            }
            if ($selectedSupplier && $this->db->tableExists('hsm_grns')) {
                $unpaidGrns = $this->db->query(
                    "SELECT id, grn_no, supplier_invoice_no, invoice_date, grn_date, net_amount,
                            COALESCE(paid_amount, 0) AS paid_amount,
                            GREATEST(0, net_amount - COALESCE(paid_amount, 0)) AS pending_amount,
                            COALESCE(payment_status, 'unpaid') AS payment_status
                     FROM hsm_grns
                     WHERE supplier_id = ? AND status = 'posted'
                       AND GREATEST(0, net_amount - COALESCE(paid_amount, 0)) > 0.01
                     ORDER BY grn_date ASC, id ASC",
                    [$supplierId]
                )->getResultArray();
            }
        }

        if ($hasPayouts) {
            $pBuilder = $this->db->table('hsm_supplier_payouts p')
                ->select('p.*, s.name AS supplier_name, g.grn_no')
                ->join('hsm_suppliers s', 's.id = p.supplier_id', 'left')
                ->join('hsm_grns g', 'g.id = p.grn_id', 'left');
            if ($supplierId > 0) {
                $pBuilder->where('p.supplier_id', $supplierId);
            }
            $recentPayouts = $pBuilder->orderBy('p.id', 'DESC')->limit(100)->get()->getResultArray();
        }

        return view('hospital_store/procurement/supplier_ledger', [
            'suppliers'        => $suppliers,
            'summary'          => $summary,
            'supplierId'       => $supplierId,
            'selectedSupplier' => $selectedSupplier,
            'ledgerRows'       => $ledgerRows,
            'unpaidGrns'       => $unpaidGrns,
            'recentPayouts'    => $recentPayouts,
        ]);
    }

    /**
     * Add Opening Payable Balance (or manual adjustment) to Supplier Ledger.
     */
    public function addOpeningBalance()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }

        $supplierId = (int) ($this->request->getPost('supplier_id') ?? 0);
        $amount     = round((float) ($this->request->getPost('amount') ?? 0), 2);
        $entryType  = trim((string) ($this->request->getPost('entry_type') ?? 'opening_balance'));
        $refNo      = trim((string) ($this->request->getPost('ref_no') ?? 'OPENING-BAL'));
        $entryDate  = trim((string) ($this->request->getPost('entry_date') ?: date('Y-m-d')));
        $remarks    = trim((string) ($this->request->getPost('remarks') ?? ''));

        if ($supplierId <= 0 || $amount <= 0) {
            return $this->jsonErr('Supplier and positive amount are required.');
        }

        $svc = new HospitalStoreSupplierLedgerService($this->db);
        $isDebit = ($entryType === 'debit_note');

        $id = $svc->postLedgerEntry([
            'supplier_id'   => $supplierId,
            'entry_date'    => $entryDate,
            'entry_type'    => $isDebit ? 'adjustment' : 'opening_balance',
            'ref_no'        => substr($refNo, 0, 80),
            'credit_amount' => $isDebit ? 0 : $amount,
            'debit_amount'  => $isDebit ? $amount : 0,
            'remarks'       => $remarks !== '' ? $remarks : ($isDebit ? 'Manual Debit Note / Adjustment' : 'Opening Payable Balance'),
            'created_by'    => $this->currentUserId(),
        ]);

        $this->auditLog('supplier_ledger', 'entry', 'hsm_supplier_ledger', $id, 'Posted supplier ledger entry Rs.' . $amount);
        return $this->jsonOk('Supplier ledger entry posted successfully.');
    }

    /**
     * Raise a Payout Request from Store -> sent to Accounts / Finance queue for payment.
     */
    public function createPayoutRequest()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }

        $supplierId      = (int) ($this->request->getPost('supplier_id') ?? 0);
        $grnId           = (int) ($this->request->getPost('grn_id') ?? 0) ?: null;
        $requestedAmount = round((float) ($this->request->getPost('requested_amount') ?? 0), 2);
        $paymentMode     = trim((string) ($this->request->getPost('payment_mode') ?: 'Cash'));
        $invoiceNo       = trim((string) ($this->request->getPost('supplier_invoice_no') ?? ''));
        $remarks         = trim((string) ($this->request->getPost('remarks') ?? ''));

        if ($supplierId <= 0 || $requestedAmount <= 0) {
            return $this->jsonErr('Supplier and positive payout amount are required.');
        }

        $supplier = $this->db->table('hsm_suppliers')->where('id', $supplierId)->get()->getRowArray();
        if (! $supplier) {
            return $this->jsonErr('Supplier not found.');
        }

        $invoiceAmount = 0.0;
        if ($grnId !== null) {
            $grn = $this->db->table('hsm_grns')->where('id', $grnId)->get()->getRowArray();
            if ($grn) {
                $invoiceAmount = (float) ($grn['net_amount'] ?? 0);
                if ($invoiceNo === '') {
                    $invoiceNo = trim((string) ($grn['supplier_invoice_no'] ?: $grn['grn_no']));
                }
            }
        }

        $svc      = new HospitalStoreSupplierLedgerService($this->db);
        $payoutNo = $svc->generatePayoutNo();
        $now      = date('Y-m-d H:i:s');

        $this->db->table('hsm_supplier_payouts')->insert([
            'payout_no'           => $payoutNo,
            'supplier_id'         => $supplierId,
            'grn_id'              => $grnId,
            'supplier_invoice_no' => $invoiceNo !== '' ? substr($invoiceNo, 0, 80) : null,
            'invoice_amount'      => $invoiceAmount,
            'requested_amount'    => $requestedAmount,
            'paid_amount'         => 0,
            'status'              => 'requested',
            'payment_mode'        => $paymentMode,
            'requested_by'        => $this->currentUserId(),
            'requested_by_name'   => $this->currentUserName(),
            'requested_at'        => $now,
            'remarks'             => $remarks !== '' ? substr($remarks, 0, 255) : null,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $payoutId = (int) $this->db->insertID();

        $this->auditLog('supplier_payout', 'request', 'hsm_supplier_payouts', $payoutId, 'Raised payout ' . $payoutNo . ' for ' . $supplier['name'] . ' (Rs.' . $requestedAmount . ')');

        return $this->jsonOk('Payout Request ' . $payoutNo . ' (₹' . number_format($requestedAmount, 2) . ') sent to Accounts for payment!', [
            'payout_id' => $payoutId,
            'payout_no' => $payoutNo,
        ]);
    }

    /**
     * Printable Payment Voucher (works for both Store & Accounts).
     */
    public function printVoucher(int $payoutId)
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.report.view')) {
            return $err;
        }

        $payout = $this->db->table('hsm_supplier_payouts p')
            ->select('p.*, s.name AS supplier_name, s.phone AS supplier_phone, s.gst_no AS supplier_gst, s.address AS supplier_address, g.grn_no, g.grn_date')
            ->join('hsm_suppliers s', 's.id = p.supplier_id', 'left')
            ->join('hsm_grns g', 'g.id = p.grn_id', 'left')
            ->where('p.id', $payoutId)
            ->get()
            ->getRowArray();

        if (! $payout) {
            return '<div class="alert alert-danger m-3">Payout voucher not found.</div>';
        }

        return $this->renderStorePdf(
            'hospital_store/procurement/payout_voucher_print',
            ['payout' => $payout],
            'Voucher_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $payout['payout_no']) . '.pdf',
            'P'
        );
    }
}
