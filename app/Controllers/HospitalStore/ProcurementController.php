<?php

namespace App\Controllers\HospitalStore;

use App\Models\HospitalStockLocationModel;
use App\Models\HospitalStockSupplierModel;

class ProcurementController extends BaseStoreController
{
    // =========================================================================
    // PURCHASE ORDERS (PO)
    // =========================================================================

    public function poList()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }

        $pos = $this->db->table('hsm_purchase_orders p')
            ->select('p.*, s.name AS supplier_name, (SELECT COUNT(*) FROM hsm_purchase_order_items pi WHERE pi.purchase_order_id = p.id) AS item_count')
            ->join('hsm_suppliers s', 's.id = p.supplier_id', 'left')
            ->orderBy('p.id', 'DESC')
            ->limit(150)
            ->get()
            ->getResultArray();

        return view('hospital_store/procurement/po_list', ['pos' => $pos]);
    }

    public function poForm(int $poId = 0)
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }

        $suppliers = (new HospitalStockSupplierModel())->where('status', 'active')->orderBy('name', 'ASC')->findAll();
        $items = $this->db->table('hsm_items')
            ->select('id, item_code, name, purchase_uom, issue_uom, issue_per_purchase, unit_cost, mrp, gst_percent, current_stock, reorder_level, max_stock_level')
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $po = null;
        $poItems = [];
        if ($poId > 0) {
            $po = $this->db->table('hsm_purchase_orders')->where('id', $poId)->get()->getRowArray();
            $poItems = $this->db->table('hsm_purchase_order_items pi')
                ->select('pi.*, i.item_code, i.name AS item_name, i.purchase_uom')
                ->join('hsm_items i', 'i.id = pi.item_id', 'left')
                ->where('pi.purchase_order_id', $poId)
                ->get()
                ->getResultArray();
        }

        return view('hospital_store/procurement/po_form', [
            'po'        => $po,
            'poItems'   => $poItems,
            'suppliers' => $suppliers,
            'items'     => $items,
        ]);
    }

    public function poLowStockItems()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }

        $rows = $this->db->query(
            "SELECT id, item_code, name, purchase_uom, issue_per_purchase, unit_cost, gst_percent, current_stock, reorder_level, max_stock_level
             FROM hsm_items
             WHERE status = 'active' AND current_stock <= reorder_level
             ORDER BY name ASC LIMIT 40"
        )->getResultArray();

        return $this->jsonOk('Loaded low-stock items.', ['items' => $rows]);
    }

    public function poSave()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }

        $poId = (int) ($this->request->getPost('id') ?? 0);
        $supplierId = (int) ($this->request->getPost('supplier_id') ?? 0);
        $orderDate = trim((string) ($this->request->getPost('order_date') ?: date('Y-m-d')));
        $expectedDate = trim((string) ($this->request->getPost('expected_date') ?? '')) ?: null;
        $paymentTerms = trim((string) ($this->request->getPost('payment_terms') ?? '')) ?: null;
        $remarks = trim((string) ($this->request->getPost('remarks') ?? '')) ?: null;
        $autoApprove = (int) ($this->request->getPost('auto_approve') ?? 0);

        $itemIds = (array) $this->request->getPost('item_id');
        $qtys = (array) $this->request->getPost('ordered_qty');
        $costs = (array) $this->request->getPost('unit_cost');
        $gsts = (array) $this->request->getPost('gst_percent');

        if ($supplierId <= 0) {
            return $this->jsonErr('Please select a supplier.');
        }

        $lines = [];
        $subtotal = 0.0;
        $taxTotal = 0.0;
        foreach ($itemIds as $idx => $iid) {
            $itemId = (int) $iid;
            $qty = (float) ($qtys[$idx] ?? 0);
            $cost = (float) ($costs[$idx] ?? 0);
            $gst = (float) ($gsts[$idx] ?? 0);
            if ($itemId <= 0 || $qty <= 0) {
                continue;
            }
            $base = round($qty * $cost, 2);
            $tax = round($base * ($gst / 100), 2);
            $lineTotal = round($base + $tax, 2);
            $subtotal += $base;
            $taxTotal += $tax;
            $lines[] = [
                'item_id'       => $itemId,
                'ordered_qty'   => $qty,
                'received_qty'  => 0,
                'remaining_qty' => $qty,
                'unit_cost'     => $cost,
                'gst_percent'   => $gst,
                'line_total'    => $lineTotal,
                'item_status'   => 'pending',
            ];
        }

        if ($lines === []) {
            return $this->jsonErr('Add at least one item with quantity > 0.');
        }

        $now = date('Y-m-d H:i:s');
        $grandTotal = round($subtotal + $taxTotal, 2);
        $status = $autoApprove === 1 ? 'approved' : 'draft';

        $this->db->transStart();
        if ($poId > 0) {
            $existing = $this->db->table('hsm_purchase_orders')->where('id', $poId)->get()->getRowArray();
            if (! $existing || ! in_array($existing['status'], ['draft', 'approved'], true)) {
                $this->db->transRollback();
                return $this->jsonErr('Only draft/approved POs can be edited.');
            }
            $this->db->table('hsm_purchase_orders')->where('id', $poId)->update([
                'supplier_id'     => $supplierId,
                'order_date'      => $orderDate,
                'expected_date'   => $expectedDate,
                'payment_terms'   => $paymentTerms,
                'subtotal_amount' => $subtotal,
                'tax_amount'      => $taxTotal,
                'grand_total'     => $grandTotal,
                'status'          => $status,
                'approved_by'     => $status === 'approved' ? $this->currentUserId() : $existing['approved_by'],
                'approved_at'     => $status === 'approved' ? $now : $existing['approved_at'],
                'remarks'         => $remarks,
                'updated_at'      => $now,
            ]);
            $this->db->table('hsm_purchase_order_items')->where('purchase_order_id', $poId)->delete();
            $poCode = (string) $existing['po_code'];
        } else {
            $poCode = $this->generateCode('PO', 'hsm_purchase_orders', 'po_code');
            $this->db->table('hsm_purchase_orders')->insert([
                'po_code'         => $poCode,
                'supplier_id'     => $supplierId,
                'order_date'      => $orderDate,
                'expected_date'   => $expectedDate,
                'ordered_by'      => $this->currentUserId(),
                'payment_terms'   => $paymentTerms,
                'subtotal_amount' => $subtotal,
                'tax_amount'      => $taxTotal,
                'grand_total'     => $grandTotal,
                'status'          => $status,
                'approved_by'     => $status === 'approved' ? $this->currentUserId() : null,
                'approved_at'     => $status === 'approved' ? $now : null,
                'remarks'         => $remarks,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $poId = (int) $this->db->insertID();
        }

        foreach ($lines as $ln) {
            $ln['purchase_order_id'] = $poId;
            $ln['created_at'] = $now;
            $ln['updated_at'] = $now;
            $this->db->table('hsm_purchase_order_items')->insert($ln);
        }
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return $this->jsonErr('Failed to save Purchase Order.');
        }

        $this->auditLog('po', 'save', 'hsm_purchase_orders', $poId, 'Saved PO ' . $poCode, ['grand_total' => $grandTotal, 'status' => $status]);
        return $this->jsonOk('Purchase Order ' . $poCode . ' saved.', ['po_id' => $poId]);
    }

    public function poUpdateStatus(int $poId)
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }
        $action = (string) ($this->request->getPost('action') ?? '');
        $reason = trim((string) ($this->request->getPost('reason') ?? ''));
        $po = $this->db->table('hsm_purchase_orders')->where('id', $poId)->get()->getRowArray();
        if (! $po) {
            return $this->jsonErr('PO not found.');
        }
        $now = date('Y-m-d H:i:s');
        if ($action === 'approve') {
            $this->db->table('hsm_purchase_orders')->where('id', $poId)->update([
                'status'      => 'approved',
                'approved_by' => $this->currentUserId(),
                'approved_at' => $now,
                'updated_at'  => $now,
            ]);
            $this->auditLog('po', 'approve', 'hsm_purchase_orders', $poId, 'Approved PO ' . $po['po_code']);
            return $this->jsonOk('PO ' . $po['po_code'] . ' approved.');
        }
        if ($action === 'cancel') {
            if (in_array($po['status'], ['partial_received', 'completed'], true)) {
                return $this->jsonErr('Cannot cancel a PO that already has received goods.');
            }
            $this->db->table('hsm_purchase_orders')->where('id', $poId)->update([
                'status'           => 'cancelled',
                'cancelled_by'     => $this->currentUserId(),
                'cancelled_at'     => $now,
                'cancelled_reason' => $reason ?: 'Cancelled by user',
                'updated_at'       => $now,
            ]);
            $this->auditLog('po', 'cancel', 'hsm_purchase_orders', $poId, 'Cancelled PO ' . $po['po_code'], ['reason' => $reason]);
            return $this->jsonOk('PO ' . $po['po_code'] . ' cancelled.');
        }
        return $this->jsonErr('Invalid action.');
    }

    public function poPrint(int $poId)
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }
        $po = $this->db->table('hsm_purchase_orders p')
            ->select('p.*, s.name AS supplier_name, s.address AS supplier_address, s.gst_no AS supplier_gst, s.phone AS supplier_phone')
            ->join('hsm_suppliers s', 's.id = p.supplier_id', 'left')
            ->where('p.id', $poId)
            ->get()
            ->getRowArray();
        if (! $po) {
            return '<div class="alert alert-danger m-3">PO not found.</div>';
        }
        $items = $this->db->table('hsm_purchase_order_items pi')
            ->select('pi.*, i.item_code, i.name AS item_name, i.hsn_code, i.purchase_uom')
            ->join('hsm_items i', 'i.id = pi.item_id', 'left')
            ->where('pi.purchase_order_id', $poId)
            ->get()
            ->getResultArray();

        return $this->renderStorePdf(
            'hospital_store/procurement/po_print',
            ['po' => $po, 'items' => $items],
            'PO_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $po['po_code']) . '.pdf',
            'P'
        );
    }

    // =========================================================================
    // GRN (GOODS RECEIPT NOTE)
    // =========================================================================

    public function grnList()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }

        $grns = $this->db->table('hsm_grns g')
            ->select('g.*, s.name AS supplier_name, p.po_code, l.name AS location_name')
            ->join('hsm_suppliers s', 's.id = g.supplier_id', 'left')
            ->join('hsm_purchase_orders p', 'p.id = g.po_id', 'left')
            ->join('hsm_locations l', 'l.id = g.location_id', 'left')
            ->orderBy('g.id', 'DESC')
            ->limit(150)
            ->get()
            ->getResultArray();

        return view('hospital_store/procurement/grn_list', ['grns' => $grns]);
    }

    public function grnForm(int $poId = 0)
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }

        $suppliers = (new HospitalStockSupplierModel())->where('status', 'active')->orderBy('name', 'ASC')->findAll();
        $locations = (new HospitalStockLocationModel())->where('status', 'active')->orderBy('id', 'ASC')->findAll();
        $openPos = $this->db->table('hsm_purchase_orders p')
            ->select('p.id, p.po_code, p.supplier_id, s.name AS supplier_name')
            ->join('hsm_suppliers s', 's.id = p.supplier_id', 'left')
            ->whereIn('p.status', ['approved', 'ordered', 'partial_received'])
            ->orderBy('p.id', 'DESC')
            ->get()
            ->getResultArray();

        $items = $this->db->table('hsm_items')
            ->select('id, item_code, name, purchase_uom, issue_uom, issue_per_purchase, unit_cost, mrp, gst_percent')
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $selectedPo = null;
        $poLines = [];
        if ($poId > 0) {
            $selectedPo = $this->db->table('hsm_purchase_orders')->where('id', $poId)->get()->getRowArray();
            $poLines = $this->db->table('hsm_purchase_order_items pi')
                ->select('pi.*, i.item_code, i.name AS item_name, i.purchase_uom, i.issue_uom, i.issue_per_purchase, i.mrp')
                ->join('hsm_items i', 'i.id = pi.item_id', 'left')
                ->where('pi.purchase_order_id', $poId)
                ->where('(pi.ordered_qty - pi.received_qty) >', 0, false)
                ->get()
                ->getResultArray();
        }

        return view('hospital_store/procurement/grn_form', [
            'suppliers'  => $suppliers,
            'locations'  => $locations,
            'openPos'    => $openPos,
            'items'      => $items,
            'selectedPo' => $selectedPo,
            'poLines'    => $poLines,
        ]);
    }

    public function grnSave()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }

        $poId = (int) ($this->request->getPost('po_id') ?? 0);
        $supplierId = (int) ($this->request->getPost('supplier_id') ?? 0);
        $locationId = (int) ($this->request->getPost('location_id') ?: $this->getCentralStoreId());
        $challanNo = trim((string) ($this->request->getPost('challan_no') ?? '')) ?: null;
        $invoiceNo = trim((string) ($this->request->getPost('supplier_invoice_no') ?? '')) ?: null;
        $invoiceDate = trim((string) ($this->request->getPost('invoice_date') ?? '')) ?: null;
        $grnDate = trim((string) ($this->request->getPost('grn_date') ?: date('Y-m-d')));
        $qcStatus = trim((string) ($this->request->getPost('qc_status') ?: 'passed'));
        $qcRemarks = trim((string) ($this->request->getPost('qc_remarks') ?? '')) ?: null;
        $remarks = trim((string) ($this->request->getPost('remarks') ?? '')) ?: null;
        $postNow = (int) ($this->request->getPost('post_now') ?? 0);

        if ($supplierId <= 0) {
            return $this->jsonErr('Please select a supplier.');
        }

        $itemIds = (array) $this->request->getPost('item_id');
        $poItemIds = (array) $this->request->getPost('po_item_id');
        $batches = (array) $this->request->getPost('batch_no');
        $mfgDates = (array) $this->request->getPost('mfg_date');
        $expDates = (array) $this->request->getPost('expiry_date');
        $orderedQtys = (array) $this->request->getPost('ordered_qty');
        $receivedQtys = (array) $this->request->getPost('received_qty');
        $freeQtys = (array) $this->request->getPost('free_qty');
        $rejectedQtys = (array) $this->request->getPost('rejected_qty');
        $convFactors = (array) $this->request->getPost('conversion_factor');
        $unitCosts = (array) $this->request->getPost('unit_cost');
        $mrps = (array) $this->request->getPost('mrp');
        $gsts = (array) $this->request->getPost('gst_percent');
        $qcPasses = (array) $this->request->getPost('qc_pass');

        $lines = [];
        $subtotal = 0.0;
        $taxTotal = 0.0;

        foreach ($itemIds as $idx => $iid) {
            $itemId = (int) $iid;
            $recQty = (float) ($receivedQtys[$idx] ?? 0);
            $freeQty = (float) ($freeQtys[$idx] ?? 0);
            $rejQty = (float) ($rejectedQtys[$idx] ?? 0);
            if ($itemId <= 0 || ($recQty <= 0 && $freeQty <= 0)) {
                continue;
            }
            $batchNo = trim((string) ($batches[$idx] ?? ''));
            if ($batchNo === '') {
                $batchNo = 'B-' . date('Ymd') . '-' . ($idx + 1);
            }
            $conv = (float) ($convFactors[$idx] ?? 1);
            if ($conv <= 0) {
                $conv = 1;
            }
            $cost = (float) ($unitCosts[$idx] ?? 0);
            $mrp = (float) ($mrps[$idx] ?? 0);
            $gst = (float) ($gsts[$idx] ?? 0);
            $base = round($recQty * $cost, 2);
            $tax = round($base * ($gst / 100), 2);
            $lineTotal = round($base + $tax, 2);
            $subtotal += $base;
            $taxTotal += $tax;

            $acceptedPacks = max(0, $recQty + $freeQty - $rejQty);
            $stockUnits = round($acceptedPacks * $conv, 2);

            $lines[] = [
                'po_item_id'        => ! empty($poItemIds[$idx]) ? (int) $poItemIds[$idx] : null,
                'item_id'           => $itemId,
                'batch_no'          => $batchNo,
                'mfg_date'          => ! empty($mfgDates[$idx]) ? (string) $mfgDates[$idx] : null,
                'expiry_date'       => ! empty($expDates[$idx]) ? (string) $expDates[$idx] : null,
                'ordered_qty'       => (float) ($orderedQtys[$idx] ?? 0),
                'received_qty'      => $recQty,
                'free_qty'          => $freeQty,
                'rejected_qty'      => $rejQty,
                'conversion_factor' => $conv,
                'stock_units_added' => $stockUnits,
                'unit_cost'         => $cost,
                'mrp'               => $mrp,
                'gst_percent'       => $gst,
                'tax_amount'        => $tax,
                'line_total'        => $lineTotal,
                'qc_pass'           => isset($qcPasses[$idx]) ? (int) $qcPasses[$idx] : 1,
            ];
        }

        if ($lines === []) {
            return $this->jsonErr('Add at least one received item line.');
        }

        $now = date('Y-m-d H:i:s');
        $grnNo = $this->generateCode('GRN', 'hsm_grns', 'grn_no');
        $netAmount = round($subtotal + $taxTotal, 2);

        $this->db->transStart();
        $this->db->table('hsm_grns')->insert([
            'grn_no'              => $grnNo,
            'po_id'               => $poId > 0 ? $poId : null,
            'supplier_id'         => $supplierId,
            'location_id'         => $locationId,
            'challan_no'          => $challanNo,
            'supplier_invoice_no' => $invoiceNo,
            'invoice_date'        => $invoiceDate,
            'grn_date'            => $grnDate,
            'subtotal_amount'     => $subtotal,
            'tax_amount'          => $taxTotal,
            'discount_amount'     => 0,
            'net_amount'          => $netAmount,
            'qc_status'           => $qcStatus,
            'qc_remarks'          => $qcRemarks,
            'status'              => 'draft',
            'received_by'         => $this->currentUserId(),
            'remarks'             => $remarks,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $grnId = (int) $this->db->insertID();

        foreach ($lines as $ln) {
            $ln['grn_id'] = $grnId;
            $ln['created_at'] = $now;
            $ln['updated_at'] = $now;
            $this->db->table('hsm_grn_items')->insert($ln);
        }
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return $this->jsonErr('Failed to create GRN.');
        }

        $this->auditLog('grn', 'create', 'hsm_grns', $grnId, 'Created GRN ' . $grnNo, ['net_amount' => $netAmount]);

        if ($postNow === 1) {
            return $this->postGrnInternal($grnId);
        }

        return $this->jsonOk('GRN ' . $grnNo . ' saved as Draft.', ['grn_id' => $grnId]);
    }

    public function grnPost(int $grnId)
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }
        return $this->postGrnInternal($grnId);
    }

    private function postGrnInternal(int $grnId)
    {
        $grn = $this->db->table('hsm_grns')->where('id', $grnId)->get()->getRowArray();
        if (! $grn) {
            return $this->jsonErr('GRN not found.');
        }
        if ($grn['status'] === 'posted') {
            return $this->jsonErr('GRN is already posted to inventory.');
        }

        $items = $this->db->table('hsm_grn_items')->where('grn_id', $grnId)->get()->getResultArray();
        if (empty($items)) {
            return $this->jsonErr('GRN has no items.');
        }

        $now = date('Y-m-d H:i:s');
        $locationId = (int) ($grn['location_id'] ?: $this->getCentralStoreId());

        $this->db->transStart();
        foreach ($items as $it) {
            $units = (float) $it['stock_units_added'];
            if ($units <= 0) {
                continue;
            }
            $conv = (float) ($it['conversion_factor'] ?: 1);
            $unitCostPerIssue = round(((float) $it['unit_cost']) / max(0.0001, $conv), 4);
            $mrpPerIssue = round(((float) $it['mrp']) / max(0.0001, $conv), 4);
            $batchStatus = ((int) ($it['qc_pass'] ?? 1) === 1) ? 'active' : 'quarantined';

            $this->db->table('hsm_stock_batches')->insert([
                'item_id'           => (int) $it['item_id'],
                'location_id'       => $locationId,
                'grn_id'            => $grnId,
                'batch_no'          => (string) $it['batch_no'],
                'mfg_date'          => $it['mfg_date'] ?: null,
                'expiry_date'       => $it['expiry_date'] ?: null,
                'qty_received'      => $units,
                'qty_available'     => $units,
                'unit_cost'         => $unitCostPerIssue,
                'mrp'               => $mrpPerIssue,
                'gst_percent'       => (float) ($it['gst_percent'] ?? 0),
                'status'            => $batchStatus,
                'quarantine_reason' => $batchStatus === 'quarantined' ? 'QC Hold at GRN ' . $grn['grn_no'] : null,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $batchId = (int) $this->db->insertID();

            $newBalance = $this->syncItemStockFromBatches((int) $it['item_id']);
            if ($unitCostPerIssue > 0) {
                $this->db->table('hsm_items')->where('id', (int) $it['item_id'])->update([
                    'unit_cost' => $unitCostPerIssue,
                    'mrp'       => $mrpPerIssue > 0 ? $mrpPerIssue : null,
                ]);
            }

            $this->recordLedger(
                (int) $it['item_id'],
                'grn',
                'hsm_grns',
                $grnId,
                $units,
                0,
                $newBalance,
                $batchId,
                (string) $it['batch_no'],
                $locationId,
                $unitCostPerIssue,
                'GRN ' . $grn['grn_no'] . ($batchStatus === 'quarantined' ? ' [QC HOLD]' : '')
            );

            // Update PO line if linked
            if (! empty($it['po_item_id'])) {
                $poItem = $this->db->table('hsm_purchase_order_items')->where('id', (int) $it['po_item_id'])->get()->getRowArray();
                if ($poItem) {
                    $newRec = (float) $poItem['received_qty'] + (float) $it['received_qty'];
                    $rem = max(0, (float) $poItem['ordered_qty'] - $newRec);
                    $this->db->table('hsm_purchase_order_items')->where('id', (int) $poItem['id'])->update([
                        'received_qty'  => $newRec,
                        'remaining_qty' => $rem,
                        'batch_no'      => (string) $it['batch_no'],
                        'expiry_date'   => $it['expiry_date'] ?: null,
                        'item_status'   => $rem <= 0 ? 'received' : 'partial',
                        'updated_at'    => $now,
                    ]);
                }
            }
        }

        // Update PO header status if linked
        if (! empty($grn['po_id'])) {
            $poRem = (float) $this->safeScalar(
                'SELECT COALESCE(SUM(GREATEST(0, ordered_qty - received_qty)), 0) FROM hsm_purchase_order_items WHERE purchase_order_id = ?',
                [(int) $grn['po_id']],
                0
            );
            $this->db->table('hsm_purchase_orders')->where('id', (int) $grn['po_id'])->update([
                'status'     => $poRem <= 0 ? 'completed' : 'partial_received',
                'updated_at' => $now,
            ]);
        }

        $this->db->table('hsm_grns')->where('id', $grnId)->update([
            'status'      => 'posted',
            'verified_by' => $this->currentUserId(),
            'verified_at' => $now,
            'posted_by'   => $this->currentUserId(),
            'posted_at'   => $now,
            'updated_at'  => $now,
        ]);

        // Auto-post Supplier Ledger Credit (Invoice Payable)
        (new \App\Services\HospitalStoreSupplierLedgerService($this->db))->postGrnInvoice($grn, $this->currentUserId());

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            return $this->jsonErr('Failed to post GRN to inventory.');
        }

        $this->auditLog('grn', 'post', 'hsm_grns', $grnId, 'Posted GRN ' . $grn['grn_no'] . ' to batch inventory');
        return $this->jsonOk('GRN ' . $grn['grn_no'] . ' posted to inventory successfully!', ['grn_id' => $grnId]);
    }

    public function grnPrint(int $grnId)
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }
        $grn = $this->db->table('hsm_grns g')
            ->select('g.*, s.name AS supplier_name, s.gst_no AS supplier_gst, p.po_code, l.name AS location_name')
            ->join('hsm_suppliers s', 's.id = g.supplier_id', 'left')
            ->join('hsm_purchase_orders p', 'p.id = g.po_id', 'left')
            ->join('hsm_locations l', 'l.id = g.location_id', 'left')
            ->where('g.id', $grnId)
            ->get()
            ->getRowArray();
        if (! $grn) {
            return '<div class="alert alert-danger m-3">GRN not found.</div>';
        }
        $items = $this->db->table('hsm_grn_items gi')
            ->select('gi.*, i.item_code, i.name AS item_name, i.purchase_uom, i.issue_uom')
            ->join('hsm_items i', 'i.id = gi.item_id', 'left')
            ->where('gi.grn_id', $grnId)
            ->get()
            ->getResultArray();

        return $this->renderStorePdf(
            'hospital_store/procurement/grn_print',
            ['grn' => $grn, 'items' => $items],
            'GRN_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $grn['grn_no']) . '.pdf',
            'P'
        );
    }

    // =========================================================================
    // PURCHASE RETURNS (DEBIT NOTE TO SUPPLIER)
    // =========================================================================

    public function returnList()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }
        $returns = $this->db->table('hsm_purchase_returns r')
            ->select('r.*, s.name AS supplier_name')
            ->join('hsm_suppliers s', 's.id = r.supplier_id', 'left')
            ->orderBy('r.id', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

        $suppliers = (new HospitalStockSupplierModel())->where('status', 'active')->orderBy('name', 'ASC')->findAll();
        $batches = $this->db->table('hsm_stock_batches b')
            ->select('b.id, b.item_id, b.batch_no, b.expiry_date, b.qty_available, b.unit_cost, b.status, i.item_code, i.name AS item_name, l.name AS location_name')
            ->join('hsm_items i', 'i.id = b.item_id', 'inner')
            ->join('hsm_locations l', 'l.id = b.location_id', 'left')
            ->where('b.qty_available >', 0)
            ->orderBy('b.expiry_date', 'ASC')
            ->limit(250)
            ->get()
            ->getResultArray();

        return view('hospital_store/procurement/purchase_returns', [
            'returns'   => $returns,
            'suppliers' => $suppliers,
            'batches'   => $batches,
        ]);
    }

    public function returnSave()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.purchase.manage')) {
            return $err;
        }
        $supplierId = (int) ($this->request->getPost('supplier_id') ?? 0);
        $batchId = (int) ($this->request->getPost('batch_id') ?? 0);
        $qty = (float) ($this->request->getPost('qty') ?? 0);
        $reason = trim((string) ($this->request->getPost('reason') ?? 'Near-expiry / Damaged Return'));

        if ($supplierId <= 0 || $batchId <= 0 || $qty <= 0) {
            return $this->jsonErr('Supplier, batch, and valid return quantity are required.');
        }

        $batch = $this->db->table('hsm_stock_batches')->where('id', $batchId)->get()->getRowArray();
        if (! $batch || (float) $batch['qty_available'] < $qty) {
            return $this->jsonErr('Insufficient batch quantity available for return.');
        }

        $now = date('Y-m-d H:i:s');
        $returnNo = $this->generateCode('PRN', 'hsm_purchase_returns', 'return_no');
        $lineTotal = round($qty * (float) $batch['unit_cost'], 2);

        $this->db->transStart();
        $this->db->table('hsm_purchase_returns')->insert([
            'return_no'    => $returnNo,
            'supplier_id'  => $supplierId,
            'grn_id'       => $batch['grn_id'] ?: null,
            'return_date'  => date('Y-m-d'),
            'reason'       => $reason,
            'total_amount' => $lineTotal,
            'status'       => 'posted',
            'created_by'   => $this->currentUserId(),
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $retId = (int) $this->db->insertID();

        $this->db->table('hsm_purchase_return_items')->insert([
            'return_id'   => $retId,
            'item_id'     => (int) $batch['item_id'],
            'batch_id'    => $batchId,
            'batch_no'    => (string) $batch['batch_no'],
            'expiry_date' => $batch['expiry_date'] ?: null,
            'qty'         => $qty,
            'unit_cost'   => (float) $batch['unit_cost'],
            'line_total'  => $lineTotal,
            'reason'      => $reason,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        $newBatchQty = round((float) $batch['qty_available'] - $qty, 2);
        $this->db->table('hsm_stock_batches')->where('id', $batchId)->update([
            'qty_available' => $newBatchQty,
            'status'        => $newBatchQty <= 0 ? 'exhausted' : $batch['status'],
            'updated_at'    => $now,
        ]);

        $newBal = $this->syncItemStockFromBatches((int) $batch['item_id']);
        $this->recordLedger(
            (int) $batch['item_id'],
            'purchase_return',
            'hsm_purchase_returns',
            $retId,
            0,
            $qty,
            $newBal,
            $batchId,
            (string) $batch['batch_no'],
            (int) $batch['location_id'],
            (float) $batch['unit_cost'],
            'Purchase Return ' . $returnNo . ': ' . $reason
        );

        // Auto-post Supplier Ledger Debit (Purchase Return Credit Note)
        (new \App\Services\HospitalStoreSupplierLedgerService($this->db))->postPurchaseReturn(
            $retId,
            $supplierId,
            $returnNo,
            $lineTotal,
            $reason,
            $this->currentUserId()
        );
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return $this->jsonErr('Failed to record purchase return.');
        }

        $this->auditLog('purchase_return', 'create', 'hsm_purchase_returns', $retId, 'Purchase return ' . $returnNo);
        return $this->jsonOk('Purchase Return ' . $returnNo . ' recorded.');
    }
}
