<?php

namespace App\Controllers\HospitalStore;

use App\Models\HospitalStockBatchModel;
use App\Models\HospitalStockLocationModel;

class IssueController extends BaseStoreController
{
    // =========================================================================
    // 1. DEPARTMENT INDENTS & ISSUE (FEFO)
    // =========================================================================

    public function indents()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.issue')) {
            return $err;
        }

        $locations = (new HospitalStockLocationModel())->where('status', 'active')->orderBy('name', 'ASC')->findAll();

        $indents = $this->db->table('hsm_indents ind')
            ->select('ind.*, (SELECT COUNT(*) FROM hsm_indent_items ii WHERE ii.indent_id = ind.id) AS line_count')
            ->orderBy('ind.id', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

        $recentDeptIssues = $this->db->table('hsm_issues')
            ->whereIn('issue_type', ['department', 'ot_transfer'])
            ->orderBy('id', 'DESC')
            ->limit(40)
            ->get()
            ->getResultArray();

        return view('hospital_store/issue/indents', [
            'locations'        => $locations,
            'indents'          => $indents,
            'recentDeptIssues' => $recentDeptIssues,
        ]);
    }

    /**
     * Pharmacy-style live search for in-stock, non-expired batches (qty_available > 0 only).
     */
    public function searchStockBatches()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.issue')) {
            return $err;
        }

        $q          = trim((string) ($this->request->getGet('q') ?? ''));
        $locationId = (int) ($this->request->getGet('location_id') ?? 0);
        if ($locationId <= 0) {
            $locationId = $this->getCentralStoreId();
        }
        $today = date('Y-m-d');

        $builder = $this->db->table('hsm_stock_batches b')
            ->select('b.id AS batch_id, b.item_id, b.batch_no, b.expiry_date, b.qty_available, b.unit_cost, b.mrp,
                      i.item_code, i.name AS item_name, i.generic_name, i.issue_uom, i.default_billable,
                      i.is_high_alert, i.is_lasa, i.tallman_name, i.is_cold_chain, i.is_implant')
            ->join('hsm_items i', 'i.id = b.item_id', 'inner')
            ->where('b.location_id', $locationId)
            ->where('b.status', 'active')
            ->where('b.qty_available >', 0)
            ->where('i.status', 'active')
            ->groupStart()
                ->where('b.expiry_date IS NULL', null, false)
                ->orWhere('b.expiry_date >=', $today)
            ->groupEnd();

        if ($q !== '') {
            $builder->groupStart()
                ->like('i.name', $q)
                ->orLike('i.item_code', $q)
                ->orLike('i.generic_name', $q)
                ->orLike('b.batch_no', $q)
                ->groupEnd();
        }

        $rows = $builder
            ->orderBy('i.name', 'ASC')
            ->orderBy('b.expiry_date', 'ASC')
            ->limit(30)
            ->get()
            ->getResultArray();

        return $this->jsonOk('Loaded available batches.', ['batches' => $rows]);
    }

    public function createIndent()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.indent.create')) {
            return $err;
        }

        $indentId = (int) ($this->request->getPost('indent_id') ?? 0);
        $deptName = trim((string) $this->request->getPost('department_name'));
        $remarks = trim((string) $this->request->getPost('remarks')) ?: null;
        $itemIds = (array) $this->request->getPost('item_id');
        $batchIds = (array) $this->request->getPost('batch_id');
        $qtys = (array) $this->request->getPost('requested_qty');

        if ($deptName === '') {
            return $this->jsonErr('Department / Location is required.');
        }

        $lines = [];
        foreach ($itemIds as $idx => $iid) {
            $itemId = (int) $iid;
            $batchId = (int) ($batchIds[$idx] ?? 0);
            $qty = (float) ($qtys[$idx] ?? 0);
            if ($itemId > 0 && $qty > 0) {
                $lines[] = [
                    'item_id'            => $itemId,
                    'preferred_batch_id' => $batchId > 0 ? $batchId : null,
                    'requested_qty'      => $qty,
                ];
            }
        }
        if ($lines === []) {
            return $this->jsonErr('Add at least one item with quantity > 0.');
        }

        $now = date('Y-m-d H:i:s');
        $hasPrefBatch = in_array('preferred_batch_id', array_map(static fn($f) => $f->name, $this->db->getFieldData('hsm_indent_items')), true);

        if ($indentId > 0) {
            $existing = $this->db->table('hsm_indents')->where('id', $indentId)->get()->getRowArray();
            if (! $existing) {
                return $this->jsonErr('Indent not found.');
            }
            if (! in_array($existing['status'], ['pending', 'approved'], true)) {
                return $this->jsonErr('Only Pending or Approved (unissued) indents can be edited.');
            }

            $this->db->transStart();
            $this->db->table('hsm_indents')->where('id', $indentId)->update([
                'department_name' => $deptName,
                'remarks'         => $remarks,
                'updated_at'      => $now,
            ]);
            $this->db->table('hsm_indent_items')->where('indent_id', $indentId)->delete();
            foreach ($lines as $ln) {
                $row = [
                    'indent_id'     => $indentId,
                    'item_id'       => $ln['item_id'],
                    'requested_qty' => $ln['requested_qty'],
                    'approved_qty'  => $ln['requested_qty'],
                    'issued_qty'    => 0,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
                if ($hasPrefBatch) {
                    $row['preferred_batch_id'] = $ln['preferred_batch_id'];
                }
                $this->db->table('hsm_indent_items')->insert($row);
            }
            $this->db->transComplete();

            if (! $this->db->transStatus()) {
                return $this->jsonErr('Failed to update indent.');
            }

            $this->auditLog('indent', 'update', 'hsm_indents', $indentId, 'Updated indent ' . $existing['indent_code']);
            return $this->jsonOk('Indent ' . $existing['indent_code'] . ' updated successfully.');
        }

        $code = $this->generateCode('IND', 'hsm_indents', 'indent_code');

        $this->db->transStart();
        $this->db->table('hsm_indents')->insert([
            'indent_code'     => $code,
            'department_name' => $deptName,
            'requested_by'    => $this->currentUserId(),
            'remarks'         => $remarks,
            'status'          => 'pending',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        $indentId = (int) $this->db->insertID();
        foreach ($lines as $ln) {
            $row = [
                'indent_id'     => $indentId,
                'item_id'       => $ln['item_id'],
                'requested_qty' => $ln['requested_qty'],
                'approved_qty'  => $ln['requested_qty'],
                'issued_qty'    => 0,
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
            if ($hasPrefBatch) {
                $row['preferred_batch_id'] = $ln['preferred_batch_id'];
            }
            $this->db->table('hsm_indent_items')->insert($row);
        }
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return $this->jsonErr('Failed to create indent.');
        }

        $this->auditLog('indent', 'create', 'hsm_indents', $indentId, 'Created indent ' . $code . ' for ' . $deptName);
        return $this->jsonOk('Indent ' . $code . ' created.');
    }

    /**
     * Fetch indent header + lines for Edit Modal.
     */
    public function getIndentDetail(int $indentId)
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.issue')) {
            return $err;
        }
        $indent = $this->db->table('hsm_indents')->where('id', $indentId)->get()->getRowArray();
        if (! $indent) {
            return $this->jsonErr('Indent not found.', 404);
        }

        $hasPrefBatch = in_array('preferred_batch_id', array_map(static fn($f) => $f->name, $this->db->getFieldData('hsm_indent_items')), true);
        $select = 'ii.id, ii.item_id, ii.requested_qty, ii.approved_qty, ii.issued_qty, i.name AS item_name, i.item_code, i.issue_uom, i.current_stock';
        $builder = $this->db->table('hsm_indent_items ii')
            ->join('hsm_items i', 'i.id = ii.item_id', 'inner')
            ->where('ii.indent_id', $indentId);

        if ($hasPrefBatch) {
            $select .= ', ii.preferred_batch_id AS batch_id, b.batch_no, b.expiry_date, COALESCE(b.qty_available, i.current_stock) AS qty_available';
            $builder->join('hsm_stock_batches b', 'b.id = ii.preferred_batch_id', 'left');
        } else {
            $select .= ', 0 AS batch_id, "" AS batch_no, NULL AS expiry_date, i.current_stock AS qty_available';
        }

        $lines = $builder->select($select, false)->orderBy('ii.id', 'ASC')->get()->getResultArray();

        return $this->jsonOk('Loaded indent detail.', [
            'indent' => $indent,
            'lines'  => $lines,
        ]);
    }

    /**
     * Printable Department Indent & Handover Slip (with signature blocks).
     */
    public function printIndent(int $indentId)
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.issue')) {
            return $err;
        }
        $indent = $this->db->table('hsm_indents')->where('id', $indentId)->get()->getRowArray();
        if (! $indent) {
            return '<div class="alert alert-danger m-3">Indent not found.</div>';
        }

        $hasPrefBatch = in_array('preferred_batch_id', array_map(static fn($f) => $f->name, $this->db->getFieldData('hsm_indent_items')), true);
        $builder = $this->db->table('hsm_indent_items ii')
            ->join('hsm_items i', 'i.id = ii.item_id', 'inner')
            ->where('ii.indent_id', $indentId);

        if ($hasPrefBatch) {
            $builder->select('ii.*, i.item_code, i.name AS item_name, i.issue_uom, b.batch_no, b.expiry_date')
                ->join('hsm_stock_batches b', 'b.id = ii.preferred_batch_id', 'left');
        } else {
            $builder->select('ii.*, i.item_code, i.name AS item_name, i.issue_uom, "" AS batch_no, NULL AS expiry_date', false);
        }
        $lines = $builder->orderBy('ii.id', 'ASC')->get()->getResultArray();

        // Also fetch issued voucher info if already issued
        $issue = $this->db->table('hsm_issues')
            ->where('indent_id', $indentId)
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return $this->renderStorePdf(
            'hospital_store/issue/indent_print',
            ['indent' => $indent, 'lines' => $lines, 'issue' => $issue],
            'Indent_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $indent['indent_code']) . '.pdf',
            'P'
        );
    }

    public function approveIndent(int $indentId)
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.indent.approve')) {
            return $err;
        }
        $ind = $this->db->table('hsm_indents')->where('id', $indentId)->get()->getRowArray();
        if (! $ind || $ind['status'] !== 'pending') {
            return $this->jsonErr('Only pending indents can be approved.');
        }
        $now = date('Y-m-d H:i:s');
        $this->db->table('hsm_indents')->where('id', $indentId)->update([
            'status'      => 'approved',
            'approved_by' => $this->currentUserId(),
            'approved_at' => $now,
            'updated_at'  => $now,
        ]);
        $this->auditLog('indent', 'approve', 'hsm_indents', $indentId, 'Approved indent ' . $ind['indent_code']);
        return $this->jsonOk('Indent ' . $ind['indent_code'] . ' approved.', [
            'indent_id'  => $indentId,
            'new_status' => 'approved',
        ]);
    }

    /**
     * Issue approved indent automatically using FEFO (earliest non-expired batch first).
     */
    public function issueIndentFefo(int $indentId)
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.issue')) {
            return $err;
        }

        $ind = $this->db->table('hsm_indents')->where('id', $indentId)->get()->getRowArray();
        if (! $ind || ! in_array($ind['status'], ['approved', 'partial_issued'], true)) {
            return $this->jsonErr('Indent must be approved before issuing.');
        }

        $verifiedByName = trim((string) ($this->request->getPost('verified_by_name') ?? ''));
        $receivedByName = trim((string) ($this->request->getPost('received_by_name') ?? ''));

        $indentItems = $this->db->table('hsm_indent_items ii')
            ->select('ii.*, i.name AS item_name, i.is_high_alert')
            ->join('hsm_items i', 'i.id = ii.item_id', 'inner')
            ->where('ii.indent_id', $indentId)
            ->get()
            ->getResultArray();

        $needsDoubleCheck = false;
        foreach ($indentItems as $ii) {
            if ((int) ($ii['is_high_alert'] ?? 0) === 1 && ((float) $ii['approved_qty'] - (float) $ii['issued_qty']) > 0) {
                $needsDoubleCheck = true;
                break;
            }
        }
        if ($needsDoubleCheck && $verifiedByName === '') {
            return $this->jsonErr('High-Alert Item present! Please enter Second Verifier Name (Double-Check).');
        }

        $centralId = $this->getCentralStoreId();
        $batchModel = new HospitalStockBatchModel();
        $now = date('Y-m-d H:i:s');
        $issueCode = $this->generateCode('ISS', 'hsm_issues', 'issue_code');

        $this->db->transStart();
        $this->db->table('hsm_issues')->insert([
            'issue_code'       => $issueCode,
            'indent_id'        => $indentId,
            'issue_type'       => 'department',
            'from_location_id' => $centralId,
            'issued_by'        => $this->currentUserId(),
            'department_name'  => $ind['department_name'],
            'received_by_name' => $receivedByName ?: null,
            'verified_by_name' => $verifiedByName ?: null,
            'billing_mode'     => 'non_billable',
            'billing_status'   => 'na',
            'remarks'          => 'FEFO issue against ' . $ind['indent_code'],
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        $issueId = (int) $this->db->insertID();

        $totalCost = 0.0;
        $anyIssued = false;
        $allCompleted = true;

        foreach ($indentItems as $ii) {
            $pendingQty = round((float) $ii['approved_qty'] - (float) $ii['issued_qty'], 2);
            if ($pendingQty <= 0) {
                continue;
            }

            $fefoBatches = $batchModel->getFefoBatches((int) $ii['item_id'], $centralId);
            $prefBatchId = (int) ($ii['preferred_batch_id'] ?? 0);
            if ($prefBatchId > 0 && count($fefoBatches) > 1) {
                usort($fefoBatches, static function (array $a, array $b) use ($prefBatchId): int {
                    if ((int) $a['id'] === $prefBatchId) {
                        return -1;
                    }
                    if ((int) $b['id'] === $prefBatchId) {
                        return 1;
                    }
                    return 0;
                });
            }
            $issuedForLine = 0.0;

            foreach ($fefoBatches as $b) {
                if ($pendingQty <= 0) {
                    break;
                }
                $take = min($pendingQty, (float) $b['qty_available']);
                if ($take <= 0) {
                    continue;
                }
                $lineCost = round($take * (float) $b['unit_cost'], 2);
                $totalCost += $lineCost;
                $issuedForLine += $take;
                $pendingQty = round($pendingQty - $take, 2);
                $anyIssued = true;

                $this->db->table('hsm_issue_items')->insert([
                    'issue_id'      => $issueId,
                    'item_id'       => (int) $ii['item_id'],
                    'batch_id'      => (int) $b['id'],
                    'batch_no'      => (string) $b['batch_no'],
                    'expiry_date'   => $b['expiry_date'] ?: null,
                    'qty'           => $take,
                    'unit_cost'     => (float) $b['unit_cost'],
                    'mrp'           => (float) $b['mrp'],
                    'billing_mode'  => 'non_billable',
                    'line_cost'     => $lineCost,
                    'line_billable' => 0,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);

                $remBatch = round((float) $b['qty_available'] - $take, 2);
                $this->db->table('hsm_stock_batches')->where('id', (int) $b['id'])->update([
                    'qty_available' => $remBatch,
                    'status'        => $remBatch <= 0 ? 'exhausted' : 'active',
                    'updated_at'    => $now,
                ]);

                $newBal = $this->syncItemStockFromBatches((int) $ii['item_id']);
                $this->recordLedger(
                    (int) $ii['item_id'],
                    'issue_dept',
                    'hsm_issues',
                    $issueId,
                    0,
                    $take,
                    $newBal,
                    (int) $b['id'],
                    (string) $b['batch_no'],
                    $centralId,
                    (float) $b['unit_cost'],
                    'Issued to ' . $ind['department_name'] . ' (' . $issueCode . ')'
                );
            }

            if ($issuedForLine > 0) {
                $newIssuedQty = round((float) $ii['issued_qty'] + $issuedForLine, 2);
                $this->db->table('hsm_indent_items')->where('id', (int) $ii['id'])->update([
                    'issued_qty' => $newIssuedQty,
                    'updated_at' => $now,
                ]);
                if ($newIssuedQty < (float) $ii['approved_qty']) {
                    $allCompleted = false;
                }
            } else {
                $allCompleted = false;
            }
        }

        if (! $anyIssued) {
            $this->db->transRollback();
            return $this->jsonErr('No active non-expired stock available in Central Store to issue this indent.');
        }

        $this->db->table('hsm_issues')->where('id', $issueId)->update(['total_cost' => $totalCost]);
        $this->db->table('hsm_indents')->where('id', $indentId)->update([
            'status'     => $allCompleted ? 'issued' : 'partial_issued',
            'updated_at' => $now,
        ]);

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            return $this->jsonErr('Failed to issue indent.');
        }

        $newStatus = $allCompleted ? 'issued' : 'partial_issued';
        $this->auditLog('issue', 'indent_fefo', 'hsm_issues', $issueId, 'FEFO Issued ' . $issueCode . ' to ' . $ind['department_name']);
        return $this->jsonOk('Issued ' . $issueCode . ' using FEFO batches!', [
            'issue_id'         => $issueId,
            'issue_code'       => $issueCode,
            'indent_id'        => $indentId,
            'new_status'       => $newStatus,
            'department_name'  => $ind['department_name'],
            'received_by_name' => $receivedByName ?: '-',
            'total_cost'       => $totalCost,
            'created_at'       => date('d-m-Y H:i'),
        ]);
    }

    // =========================================================================
    // 2. OT / SUB-STORE TRANSFER (X-Ray, OT, Lab, ICU, Wards)
    // =========================================================================

    public function transfers()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.issue')) {
            return $err;
        }

        $locations = (new HospitalStockLocationModel())->where('status', 'active')->orderBy('id', 'ASC')->findAll();
        $items = $this->db->table('hsm_items')
            ->select('id, item_code, name, issue_uom, current_stock, is_high_alert, is_lasa, tallman_name')
            ->where('status', 'active')
            ->where('current_stock >', 0)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $transfers = $this->db->table('hsm_issues hs')
            ->select('hs.*, lf.name AS from_loc_name, lt.name AS to_loc_name')
            ->join('hsm_locations lf', 'lf.id = hs.from_location_id', 'left')
            ->join('hsm_locations lt', 'lt.id = hs.to_location_id', 'left')
            ->where('hs.issue_type', 'ot_transfer')
            ->orderBy('hs.id', 'DESC')
            ->limit(60)
            ->get()
            ->getResultArray();

        return view('hospital_store/issue/transfers', [
            'locations' => $locations,
            'items'     => $items,
            'transfers' => $transfers,
        ]);
    }

    public function saveTransfer()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.issue')) {
            return $err;
        }

        $fromLoc = (int) ($this->request->getPost('from_location_id') ?: $this->getCentralStoreId());
        $toLoc = (int) ($this->request->getPost('to_location_id') ?? 0);
        $receivedBy = trim((string) ($this->request->getPost('received_by_name') ?? ''));
        $verifiedBy = trim((string) ($this->request->getPost('verified_by_name') ?? ''));
        $remarks = trim((string) ($this->request->getPost('remarks') ?? ''));
        $itemId = (int) ($this->request->getPost('item_id') ?? 0);
        $preferredBatchId = (int) ($this->request->getPost('batch_id') ?? 0);
        $qty = (float) ($this->request->getPost('qty') ?? 0);

        if ($toLoc <= 0 || $fromLoc === $toLoc) {
            return $this->jsonErr('Select a different destination department / OT / sub-store.');
        }
        if ($itemId <= 0 || $qty <= 0) {
            return $this->jsonErr('Select an item and valid quantity.');
        }

        $item = $this->db->table('hsm_items')->where('id', $itemId)->get()->getRowArray();
        if (! $item) {
            return $this->jsonErr('Item not found.');
        }
        if ((int) ($item['is_high_alert'] ?? 0) === 1 && $verifiedBy === '') {
            return $this->jsonErr('Safety Rule: High-Alert item requires Second Verifier Name (Double-Check).');
        }

        $fromLocRow = $this->db->table('hsm_locations')->where('id', $fromLoc)->get()->getRowArray();
        $toLocRow = $this->db->table('hsm_locations')->where('id', $toLoc)->get()->getRowArray();
        $batchModel = new HospitalStockBatchModel();
        $fefoBatches = $batchModel->getFefoBatches($itemId, $fromLoc);
        if ($preferredBatchId > 0 && count($fefoBatches) > 1) {
            usort($fefoBatches, static function (array $a, array $b) use ($preferredBatchId): int {
                if ((int) $a['id'] === $preferredBatchId) {
                    return -1;
                }
                if ((int) $b['id'] === $preferredBatchId) {
                    return 1;
                }
                return 0;
            });
        }

        $available = array_sum(array_map(static fn ($b) => (float) $b['qty_available'], $fefoBatches));
        if ($available < $qty) {
            return $this->jsonErr('Insufficient non-expired stock in source location (Available: ' . $available . ').');
        }

        $now = date('Y-m-d H:i:s');
        $code = $this->generateCode('TRF', 'hsm_issues', 'issue_code');

        $this->db->transStart();
        $this->db->table('hsm_issues')->insert([
            'issue_code'       => $code,
            'indent_id'        => null,
            'issue_type'       => 'ot_transfer',
            'from_location_id' => $fromLoc,
            'to_location_id'   => $toLoc,
            'issued_by'        => $this->currentUserId(),
            'department_name'  => $toLocRow['name'] ?? 'Sub-Store',
            'received_by_name' => $receivedBy ?: null,
            'verified_by_name' => $verifiedBy ?: null,
            'billing_mode'     => 'non_billable',
            'billing_status'   => 'na',
            'remarks'          => $remarks ?: 'Stock transfer to ' . ($toLocRow['name'] ?? 'Sub-Store'),
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        $issueId = (int) $this->db->insertID();

        $remToMove = $qty;
        $totalCost = 0.0;

        foreach ($fefoBatches as $b) {
            if ($remToMove <= 0) {
                break;
            }
            $take = min($remToMove, (float) $b['qty_available']);
            $remToMove = round($remToMove - $take, 2);
            $lineCost = round($take * (float) $b['unit_cost'], 2);
            $totalCost += $lineCost;

            // Deduct from source batch
            $remSrc = round((float) $b['qty_available'] - $take, 2);
            $this->db->table('hsm_stock_batches')->where('id', (int) $b['id'])->update([
                'qty_available' => $remSrc,
                'status'        => $remSrc <= 0 ? 'exhausted' : 'active',
                'updated_at'    => $now,
            ]);

            // Add/merge into destination sub-store batch so OT/X-Ray sub-store stock is tracked!
            $destBatch = $this->db->table('hsm_stock_batches')
                ->where('item_id', $itemId)
                ->where('location_id', $toLoc)
                ->where('batch_no', $b['batch_no'])
                ->where('status', 'active')
                ->get()
                ->getRowArray();

            if ($destBatch) {
                $this->db->table('hsm_stock_batches')->where('id', (int) $destBatch['id'])->update([
                    'qty_received'  => (float) $destBatch['qty_received'] + $take,
                    'qty_available' => (float) $destBatch['qty_available'] + $take,
                    'updated_at'    => $now,
                ]);
            } else {
                $this->db->table('hsm_stock_batches')->insert([
                    'item_id'       => $itemId,
                    'location_id'   => $toLoc,
                    'grn_id'        => $b['grn_id'] ?: null,
                    'batch_no'      => $b['batch_no'],
                    'mfg_date'      => $b['mfg_date'] ?: null,
                    'expiry_date'   => $b['expiry_date'] ?: null,
                    'qty_received'  => $take,
                    'qty_available' => $take,
                    'unit_cost'     => (float) $b['unit_cost'],
                    'mrp'           => (float) $b['mrp'],
                    'gst_percent'   => (float) ($b['gst_percent'] ?? 0),
                    'status'        => 'active',
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }

            $this->db->table('hsm_issue_items')->insert([
                'issue_id'      => $issueId,
                'item_id'       => $itemId,
                'batch_id'      => (int) $b['id'],
                'batch_no'      => (string) $b['batch_no'],
                'expiry_date'   => $b['expiry_date'] ?: null,
                'qty'           => $take,
                'unit_cost'     => (float) $b['unit_cost'],
                'mrp'           => (float) $b['mrp'],
                'billing_mode'  => 'non_billable',
                'line_cost'     => $lineCost,
                'line_billable' => 0,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);

            $bal = $this->syncItemStockFromBatches($itemId);
            $this->recordLedger($itemId, 'transfer_out', 'hsm_issues', $issueId, 0, $take, $bal, (int) $b['id'], (string) $b['batch_no'], $fromLoc, (float) $b['unit_cost'], 'Transfer to ' . ($toLocRow['name'] ?? '') . ' (' . $code . ')');
            $this->recordLedger($itemId, 'transfer_in', 'hsm_issues', $issueId, $take, 0, $bal, (int) $b['id'], (string) $b['batch_no'], $toLoc, (float) $b['unit_cost'], 'Received from store (' . $code . ')');
        }

        $this->db->table('hsm_issues')->where('id', $issueId)->update(['total_cost' => $totalCost]);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return $this->jsonErr('Transfer failed.');
        }

        $this->auditLog('transfer', 'create', 'hsm_issues', $issueId, 'Transferred ' . $code . ' to ' . ($toLocRow['name'] ?? ''));
        return $this->jsonOk('Transfer ' . $code . ' completed using FEFO batches!', [
            'issue_id'         => $issueId,
            'issue_code'       => $code,
            'from_loc_name'    => $fromLocRow['name'] ?? 'Central Store',
            'to_loc_name'      => $toLocRow['name'] ?? 'Sub-Store',
            'received_by_name' => $receivedBy ?: '-',
            'total_cost'       => $totalCost,
            'created_at'       => date('d-m-Y H:i'),
        ]);
    }

    // =========================================================================
    // 3. DIRECT PATIENT ISSUE (IPD / OPD / OT — with Billable / Package / Consumption)
    // =========================================================================

    public function patientIssue()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.issue')) {
            return $err;
        }

        $locations = (new HospitalStockLocationModel())->where('status', 'active')->orderBy('id', 'ASC')->findAll();
        $items = $this->db->table('hsm_items')
            ->select('id, item_code, name, issue_uom, current_stock, unit_cost, mrp, is_high_alert, is_lasa, tallman_name, is_implant, default_billable')
            ->where('status', 'active')
            ->where('current_stock >', 0)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $doctors = [];
        if ($this->db->tableExists('doctor_master')) {
            $doctors = $this->db->query(
                "SELECT id, TRIM(CONCAT_WS(' ', p_fname, p_mname, p_lname)) AS doc_name FROM doctor_master ORDER BY p_fname ASC LIMIT 200"
            )->getResultArray();
        }

        $recentPatientIssues = $this->db->table('hsm_issues')
            ->where('issue_type', 'patient_direct')
            ->orderBy('id', 'DESC')
            ->limit(60)
            ->get()
            ->getResultArray();

        return view('hospital_store/issue/patient_issue', [
            'locations'           => $locations,
            'items'               => $items,
            'doctors'             => $doctors,
            'recentPatientIssues' => $recentPatientIssues,
        ]);
    }

    /**
     * Search patient by UHID, Name (patient_master.p_fname ONLY — never p_lname), Phone, or IPD Code.
     */
    public function searchPatient()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.issue')) {
            return $err;
        }

        $q = trim((string) ($this->request->getGet('q') ?? ''));
        if (mb_strlen($q) < 2) {
            return $this->jsonOk('OK', ['patients' => []]);
        }

        $like = '%' . $this->db->escapeLikeString($q) . '%';
        $rows = $this->safeRows(
            "SELECT p.id AS patient_id, p.p_code AS uhid, p.p_fname AS patient_name, p.mphone1 AS phone,
                    i.id AS ipd_id, i.ipd_code, i.ipd_status
             FROM patient_master p
             LEFT JOIN ipd_master i ON i.p_id = p.id AND i.ipd_status = 0
             WHERE p.p_code LIKE ? OR p.p_fname LIKE ? OR p.mphone1 LIKE ? OR i.ipd_code LIKE ?
             ORDER BY (CASE WHEN i.id IS NOT NULL THEN 0 ELSE 1 END), p.id DESC
             LIMIT 15",
            [$like, $like, $like, $like]
        );

        return $this->jsonOk('OK', ['patients' => $rows]);
    }

    public function getItemBatches(int $itemId)
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.issue')) {
            return $err;
        }
        $locationId = (int) ($this->request->getGet('location_id') ?: $this->getCentralStoreId());
        $batches = (new HospitalStockBatchModel())->getFefoBatches($itemId, $locationId);
        return $this->jsonOk('OK', ['batches' => $batches]);
    }

    public function savePatientIssue()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.issue')) {
            return $err;
        }

        $patientId = (int) ($this->request->getPost('patient_id') ?? 0);
        $patientUhid = trim((string) ($this->request->getPost('patient_uhid') ?? ''));
        $patientName = trim((string) ($this->request->getPost('patient_name') ?? ''));
        $ipdId = (int) ($this->request->getPost('ipd_id') ?? 0);
        $ipdCode = trim((string) ($this->request->getPost('ipd_code') ?? ''));
        $fromLocId = (int) ($this->request->getPost('from_location_id') ?: $this->getCentralStoreId());
        $deptName = trim((string) ($this->request->getPost('department_name') ?: 'IPD / OT'));
        $doctorId = (int) ($this->request->getPost('doctor_id') ?? 0);
        $doctorName = trim((string) ($this->request->getPost('doctor_name') ?? ''));
        $receivedBy = trim((string) ($this->request->getPost('received_by_name') ?? ''));
        $verifiedBy = trim((string) ($this->request->getPost('verified_by_name') ?? ''));
        $remarks = trim((string) ($this->request->getPost('remarks') ?? ''));

        if ($patientId <= 0 || $patientName === '') {
            return $this->jsonErr('Please search and select a valid Patient (UHID / IPD).');
        }

        $itemIds = (array) $this->request->getPost('item_id');
        $batchIds = (array) $this->request->getPost('batch_id');
        $qtys = (array) $this->request->getPost('qty');
        $billingModes = (array) $this->request->getPost('billing_mode');

        $lines = [];
        $hasHighAlert = false;
        $hasBillable = false;
        $hasPackage = false;

        foreach ($itemIds as $idx => $iid) {
            $itemId = (int) $iid;
            $batchId = (int) ($batchIds[$idx] ?? 0);
            $qty = (float) ($qtys[$idx] ?? 0);
            $bm = (string) ($billingModes[$idx] ?? 'non_billable');
            if (! in_array($bm, ['non_billable', 'package_included', 'billable'], true)) {
                $bm = 'non_billable';
            }
            if ($itemId <= 0 || $qty <= 0) {
                continue;
            }
            $item = $this->db->table('hsm_items')->where('id', $itemId)->get()->getRowArray();
            if (! $item) {
                continue;
            }
            if ((int) ($item['is_high_alert'] ?? 0) === 1) {
                $hasHighAlert = true;
            }
            if ($bm === 'billable') {
                $hasBillable = true;
            } elseif ($bm === 'package_included') {
                $hasPackage = true;
            }
            $lines[] = [
                'item'         => $item,
                'batch_id'     => $batchId,
                'qty'          => $qty,
                'billing_mode' => $bm,
            ];
        }

        if ($lines === []) {
            return $this->jsonErr('Add at least one item with quantity > 0.');
        }

        if ($hasHighAlert && $verifiedBy === '') {
            return $this->jsonErr('Safety Rule: High-Alert item selected! Enter Second Staff Verifier Name (Double-Check).');
        }

        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');
        $code = $this->generateCode('PIS', 'hsm_issues', 'issue_code');
        $headerBillingMode = $hasBillable ? 'billable' : ($hasPackage ? 'package_included' : 'non_billable');
        $headerBillingStatus = $hasBillable ? 'pending' : 'na';
        $batchModel = new HospitalStockBatchModel();

        $this->db->transStart();
        $this->db->table('hsm_issues')->insert([
            'issue_code'       => $code,
            'indent_id'        => null,
            'issue_type'       => 'patient_direct',
            'from_location_id' => $fromLocId,
            'issued_by'        => $this->currentUserId(),
            'department_name'  => $deptName,
            'patient_id'       => $patientId,
            'patient_uhid'     => $patientUhid,
            'patient_name'     => $patientName,
            'ipd_id'           => $ipdId > 0 ? $ipdId : null,
            'ipd_code'         => $ipdCode ?: null,
            'doctor_id'        => $doctorId > 0 ? $doctorId : null,
            'doctor_name'      => $doctorName ?: null,
            'billing_mode'     => $headerBillingMode,
            'billing_status'   => $headerBillingStatus,
            'received_by_name' => $receivedBy ?: null,
            'verified_by_name' => $verifiedBy ?: null,
            'remarks'          => $remarks ?: null,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        $issueId = (int) $this->db->insertID();

        $totalCost = 0.0;
        $totalBillable = 0.0;

        foreach ($lines as $ln) {
            $itemId = (int) $ln['item']['id'];
            $remQty = (float) $ln['qty'];
            $bm = $ln['billing_mode'];

            // Use chosen batch (if valid, active, non-expired) else FEFO
            $candidateBatches = [];
            if ($ln['batch_id'] > 0) {
                $chosen = $this->db->table('hsm_stock_batches')->where('id', $ln['batch_id'])->get()->getRowArray();
                if (! $chosen || $chosen['status'] !== 'active') {
                    $this->db->transRollback();
                    return $this->jsonErr('Selected batch is quarantined/recalled/inactive and blocked from issue.');
                }
                if (! empty($chosen['expiry_date']) && $chosen['expiry_date'] < $today) {
                    $this->db->transRollback();
                    return $this->jsonErr('Expired Batch Block: Batch ' . $chosen['batch_no'] . ' is EXPIRED and cannot be issued to a patient!');
                }
                $candidateBatches = [$chosen];
            } else {
                $candidateBatches = $batchModel->getFefoBatches($itemId, $fromLocId);
            }

            $avail = array_sum(array_map(static fn ($b) => (float) $b['qty_available'], $candidateBatches));
            if ($avail < $remQty) {
                $this->db->transRollback();
                return $this->jsonErr('Insufficient non-expired stock for ' . $ln['item']['name'] . ' (Available: ' . $avail . ').');
            }

            foreach ($candidateBatches as $b) {
                if ($remQty <= 0) {
                    break;
                }
                $take = min($remQty, (float) $b['qty_available']);
                $remQty = round($remQty - $take, 2);
                $lineCost = round($take * (float) $b['unit_cost'], 2);
                $billRate = (float) ($b['mrp'] > 0 ? $b['mrp'] : $b['unit_cost']);
                $lineBill = $bm === 'billable' ? round($take * $billRate, 2) : 0.0;
                $totalCost += $lineCost;
                $totalBillable += $lineBill;

                $this->db->table('hsm_issue_items')->insert([
                    'issue_id'      => $issueId,
                    'item_id'       => $itemId,
                    'batch_id'      => (int) $b['id'],
                    'batch_no'      => (string) $b['batch_no'],
                    'expiry_date'   => $b['expiry_date'] ?: null,
                    'qty'           => $take,
                    'unit_cost'     => (float) $b['unit_cost'],
                    'mrp'           => $billRate,
                    'billing_mode'  => $bm,
                    'line_cost'     => $lineCost,
                    'line_billable' => $lineBill,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);

                $remBatch = round((float) $b['qty_available'] - $take, 2);
                $this->db->table('hsm_stock_batches')->where('id', (int) $b['id'])->update([
                    'qty_available' => $remBatch,
                    'status'        => $remBatch <= 0 ? 'exhausted' : 'active',
                    'updated_at'    => $now,
                ]);

                $newBal = $this->syncItemStockFromBatches($itemId);
                $this->recordLedger(
                    $itemId,
                    'issue_patient',
                    'hsm_issues',
                    $issueId,
                    0,
                    $take,
                    $newBal,
                    (int) $b['id'],
                    (string) $b['batch_no'],
                    $fromLocId,
                    (float) $b['unit_cost'],
                    'Patient ' . $patientUhid . ' (' . $patientName . ') [' . $bm . '] ' . $code
                );
            }
        }

        $this->db->table('hsm_issues')->where('id', $issueId)->update([
            'total_cost'     => $totalCost,
            'total_billable' => $totalBillable,
        ]);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return $this->jsonErr('Failed to save patient issue.');
        }

        $this->auditLog('patient_issue', 'create', 'hsm_issues', $issueId, 'Issued ' . $code . ' to patient ' . $patientUhid . ' (' . $patientName . ')', [
            'billing_mode'   => $headerBillingMode,
            'total_billable' => $totalBillable,
        ]);
        return $this->jsonOk('Patient Issue ' . $code . ' recorded successfully!', [
            'issue_id'        => $issueId,
            'issue_code'      => $code,
            'patient_name'    => $patientName,
            'patient_uhid'    => $patientUhid,
            'ipd_code'        => $ipdCode,
            'department_name' => $departmentName,
            'billing_mode'    => $headerBillingMode,
            'billing_status'  => $headerBillingMode === 'billable' ? 'pending' : 'na',
            'total_cost'      => $totalCost,
            'total_billable'  => $totalBillable,
            'created_at'      => date('d-m-Y H:i'),
        ]);
    }

    public function printIssue(int $issueId)
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.issue')) {
            return $err;
        }
        $issue = $this->db->table('hsm_issues hs')
            ->select('hs.*, lf.name AS from_loc_name, lt.name AS to_loc_name')
            ->join('hsm_locations lf', 'lf.id = hs.from_location_id', 'left')
            ->join('hsm_locations lt', 'lt.id = hs.to_location_id', 'left')
            ->where('hs.id', $issueId)
            ->get()
            ->getRowArray();

        if (! $issue) {
            return '<div class="alert alert-danger m-3">Issue voucher not found.</div>';
        }

        $items = $this->db->table('hsm_issue_items ii')
            ->select('ii.*, i.item_code, i.name AS item_name, i.issue_uom, i.is_high_alert, i.is_implant')
            ->join('hsm_items i', 'i.id = ii.item_id', 'left')
            ->where('ii.issue_id', $issueId)
            ->get()
            ->getResultArray();

        return $this->renderStorePdf(
            'hospital_store/issue/issue_print',
            ['issue' => $issue, 'items' => $items],
            'Issue_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $issue['issue_code']) . '.pdf',
            'P'
        );
    }
}
