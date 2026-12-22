<?php

namespace App\Controllers\HospitalStore;

use App\Models\HospitalStockLocationModel;

class StockAndNabhController extends BaseStoreController
{
    // =========================================================================
    // LIVE BATCH STOCK & LEDGER
    // =========================================================================

    public function stock()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.report.view')) {
            return $err;
        }

        $locationId = (int) ($this->request->getGet('location_id') ?? 0);
        $statusFilter = trim((string) ($this->request->getGet('status') ?? 'active'));

        $locations = (new HospitalStockLocationModel())->orderBy('id', 'ASC')->findAll();
        $builder = $this->db->table('hsm_stock_batches b')
            ->select('b.*, i.item_code, i.name AS item_name, i.issue_uom, i.is_high_alert, i.is_lasa, i.tallman_name, i.is_cold_chain, i.is_implant, l.name AS location_name, c.name AS category_name')
            ->join('hsm_items i', 'i.id = b.item_id', 'inner')
            ->join('hsm_categories c', 'c.id = i.category_id', 'left')
            ->join('hsm_locations l', 'l.id = b.location_id', 'left')
            ->where('b.qty_available >', 0);

        if ($locationId > 0) {
            $builder->where('b.location_id', $locationId);
        }
        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $builder->where('b.status', $statusFilter);
        }

        $batches = $builder->orderBy('b.expiry_date', 'ASC')->limit(300)->get()->getResultArray();
        $ledger = $this->db->table('hsm_stock_ledger sl')
            ->select('sl.*, i.item_code, i.name AS item_name, l.name AS location_name')
            ->join('hsm_items i', 'i.id = sl.item_id', 'left')
            ->join('hsm_locations l', 'l.id = sl.location_id', 'left')
            ->orderBy('sl.id', 'DESC')
            ->limit(60)
            ->get()
            ->getResultArray();

        return view('hospital_store/stock/live_stock', [
            'batches'      => $batches,
            'locations'    => $locations,
            'locationId'   => $locationId,
            'statusFilter' => $statusFilter,
            'ledger'       => $ledger,
        ]);
    }

    public function adjustBatch()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }

        $batchId = (int) ($this->request->getPost('batch_id') ?? 0);
        $action = trim((string) ($this->request->getPost('action') ?? 'adjust'));
        $reason = trim((string) ($this->request->getPost('reason') ?? ''));

        $batch = $this->db->table('hsm_stock_batches')->where('id', $batchId)->get()->getRowArray();
        if (! $batch) {
            return $this->jsonErr('Batch not found.');
        }
        if ($reason === '') {
            return $this->jsonErr('Reason is mandatory for audit trail compliance.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();

        if ($action === 'quarantine') {
            $this->db->table('hsm_stock_batches')->where('id', $batchId)->update([
                'status'            => 'quarantined',
                'quarantine_reason' => $reason,
                'updated_at'        => $now,
            ]);
            $bal = $this->syncItemStockFromBatches((int) $batch['item_id']);
            $this->recordLedger((int) $batch['item_id'], 'recall_quarantine', 'hsm_stock_batches', $batchId, 0, (float) $batch['qty_available'], $bal, $batchId, $batch['batch_no'], (int) $batch['location_id'], (float) $batch['unit_cost'], 'Quarantined: ' . $reason);
            $msg = 'Batch ' . $batch['batch_no'] . ' moved to Quarantine.';
        } elseif ($action === 'condemn') {
            $qty = (float) $batch['qty_available'];
            $this->db->table('hsm_stock_batches')->where('id', $batchId)->update([
                'qty_available'     => 0,
                'status'            => 'expired',
                'quarantine_reason' => 'BMW/Condemned: ' . $reason,
                'updated_at'        => $now,
            ]);
            $bal = $this->syncItemStockFromBatches((int) $batch['item_id']);
            $this->recordLedger((int) $batch['item_id'], 'condemnation', 'hsm_stock_batches', $batchId, 0, $qty, $bal, $batchId, $batch['batch_no'], (int) $batch['location_id'], (float) $batch['unit_cost'], 'Condemned / BMW Disposal: ' . $reason);
            $msg = 'Batch ' . $batch['batch_no'] . ' condemned & logged for BMW disposal.';
        } elseif ($action === 'release') {
            $this->db->table('hsm_stock_batches')->where('id', $batchId)->update([
                'status'            => 'active',
                'quarantine_reason' => null,
                'updated_at'        => $now,
            ]);
            $bal = $this->syncItemStockFromBatches((int) $batch['item_id']);
            $this->recordLedger((int) $batch['item_id'], 'adjustment_in', 'hsm_stock_batches', $batchId, (float) $batch['qty_available'], 0, $bal, $batchId, $batch['batch_no'], (int) $batch['location_id'], (float) $batch['unit_cost'], 'Released from Quarantine: ' . $reason);
            $msg = 'Batch ' . $batch['batch_no'] . ' released back to active stock.';
        } else {
            $newQty = (float) ($this->request->getPost('new_qty') ?? 0);
            if ($newQty < 0) {
                $this->db->transRollback();
                return $this->jsonErr('Quantity cannot be negative.');
            }
            $oldQty = (float) $batch['qty_available'];
            $diff = round($newQty - $oldQty, 2);
            $this->db->table('hsm_stock_batches')->where('id', $batchId)->update([
                'qty_available' => $newQty,
                'status'        => $newQty <= 0 ? 'exhausted' : $batch['status'],
                'updated_at'    => $now,
            ]);
            $bal = $this->syncItemStockFromBatches((int) $batch['item_id']);
            $this->recordLedger(
                (int) $batch['item_id'],
                $diff >= 0 ? 'adjustment_in' : 'adjustment_out',
                'hsm_stock_batches',
                $batchId,
                $diff > 0 ? $diff : 0,
                $diff < 0 ? abs($diff) : 0,
                $bal,
                $batchId,
                $batch['batch_no'],
                (int) $batch['location_id'],
                (float) $batch['unit_cost'],
                'Physical Stock Audit: ' . $reason
            );
            $msg = 'Batch ' . $batch['batch_no'] . ' reconciled from ' . $oldQty . ' to ' . $newQty . '.';
        }

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            return $this->jsonErr('Failed to update batch.');
        }

        $this->auditLog('stock_audit', $action, 'hsm_stock_batches', $batchId, $msg, ['reason' => $reason]);
        return $this->jsonOk($msg);
    }

    // =========================================================================
    // NABH COMPLIANCE CENTER (Batch Recall, Cold-Chain Temp Log, High-Alert Log)
    // =========================================================================

    public function nabhCenter()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.report.view')) {
            return $err;
        }

        $tempLocations = (new HospitalStockLocationModel())
            ->where('status', 'active')
            ->where('requires_temp_log', 1)
            ->orderBy('id', 'ASC')
            ->findAll();

        $tempLogs = $this->db->table('hsm_temperature_logs tl')
            ->select('tl.*, l.name AS location_name, l.temp_min_c, l.temp_max_c')
            ->join('hsm_locations l', 'l.id = tl.location_id', 'left')
            ->orderBy('tl.id', 'DESC')
            ->limit(40)
            ->get()
            ->getResultArray();

        $recalls = $this->db->table('hsm_batch_recalls r')
            ->select('r.*, i.item_code, i.name AS item_name')
            ->join('hsm_items i', 'i.id = r.item_id', 'left')
            ->orderBy('r.id', 'DESC')
            ->limit(30)
            ->get()
            ->getResultArray();

        $highAlertIssues = $this->safeRows(
            "SELECT hs.issue_code, hs.issue_type, hs.department_name, hs.patient_uhid, hs.patient_name,
                    hs.verified_by_name, hs.created_at, i.name AS item_name, ii.batch_no, ii.qty
             FROM hsm_issue_items ii
             JOIN hsm_issues hs ON hs.id = ii.issue_id
             JOIN hsm_items i ON i.id = ii.item_id
             WHERE i.is_high_alert = 1
             ORDER BY ii.id DESC
             LIMIT 30"
        );

        return view('hospital_store/nabh/center', [
            'tempLocations'   => $tempLocations,
            'tempLogs'        => $tempLogs,
            'recalls'         => $recalls,
            'highAlertIssues' => $highAlertIssues,
        ]);
    }

    /**
     * NABH 5-Minute Batch Recall Traceback: finds remaining stock, departments, and patients for a batch.
     */
    public function traceBatch()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.report.view')) {
            return $err;
        }

        $batchNo = trim((string) ($this->request->getGet('batch_no') ?? ''));
        if ($batchNo === '') {
            return $this->jsonErr('Enter a Batch No to trace.');
        }

        $stock = $this->safeRows(
            "SELECT b.id, b.item_id, i.item_code, i.name AS item_name, b.batch_no, b.expiry_date, b.qty_available, b.status, l.name AS location_name
             FROM hsm_stock_batches b
             JOIN hsm_items i ON i.id = b.item_id
             LEFT JOIN hsm_locations l ON l.id = b.location_id
             WHERE b.batch_no LIKE ?",
            ['%' . $this->db->escapeLikeString($batchNo) . '%']
        );

        $issues = $this->safeRows(
            "SELECT hs.id AS issue_id, hs.issue_code, hs.issue_type, hs.department_name, hs.patient_uhid, hs.patient_name, hs.ipd_code,
                    hs.created_at, i.name AS item_name, ii.batch_no, ii.qty
             FROM hsm_issue_items ii
             JOIN hsm_issues hs ON hs.id = ii.issue_id
             JOIN hsm_items i ON i.id = ii.item_id
             WHERE ii.batch_no LIKE ?
             ORDER BY hs.id DESC",
            ['%' . $this->db->escapeLikeString($batchNo) . '%']
        );

        return $this->jsonOk('Trace complete.', [
            'stock'  => $stock,
            'issues' => $issues,
        ]);
    }

    public function executeRecall()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }

        $batchNo = trim((string) $this->request->getPost('batch_no'));
        $authority = trim((string) ($this->request->getPost('authority') ?: 'Manufacturer'));
        $reason = trim((string) $this->request->getPost('reason'));

        if ($batchNo === '' || $reason === '') {
            return $this->jsonErr('Batch No and Recall Reason are required.');
        }

        $batches = $this->db->table('hsm_stock_batches')->where('batch_no', $batchNo)->get()->getResultArray();
        if (empty($batches)) {
            return $this->jsonErr('No exact batch found with Batch No: ' . $batchNo);
        }

        $itemId = (int) $batches[0]['item_id'];
        $quarantinedQty = 0.0;
        $now = date('Y-m-d H:i:s');
        $recallCode = $this->generateCode('RCL', 'hsm_batch_recalls', 'recall_code');

        $deptCount = (int) $this->safeScalar(
            "SELECT COUNT(DISTINCT hs.department_name) FROM hsm_issue_items ii JOIN hsm_issues hs ON hs.id = ii.issue_id WHERE ii.batch_no = ? AND hs.issue_type != 'patient_direct'",
            [$batchNo]
        );
        $patientCount = (int) $this->safeScalar(
            "SELECT COUNT(DISTINCT hs.patient_id) FROM hsm_issue_items ii JOIN hsm_issues hs ON hs.id = ii.issue_id WHERE ii.batch_no = ? AND hs.issue_type = 'patient_direct'",
            [$batchNo]
        );

        $this->db->transStart();
        foreach ($batches as $b) {
            $q = (float) $b['qty_available'];
            if ($q > 0 && $b['status'] === 'active') {
                $quarantinedQty += $q;
                $this->db->table('hsm_stock_batches')->where('id', (int) $b['id'])->update([
                    'status'            => 'recalled',
                    'quarantine_reason' => 'RECALL ' . $recallCode . ': ' . $reason,
                    'updated_at'        => $now,
                ]);
                $bal = $this->syncItemStockFromBatches((int) $b['item_id']);
                $this->recordLedger((int) $b['item_id'], 'recall_quarantine', 'hsm_batch_recalls', 0, 0, $q, $bal, (int) $b['id'], $batchNo, (int) $b['location_id'], (float) $b['unit_cost'], 'Batch Recall ' . $recallCode);
            }
        }

        $this->db->table('hsm_batch_recalls')->insert([
            'recall_code'                => $recallCode,
            'item_id'                    => $itemId,
            'batch_no'                   => $batchNo,
            'recall_date'                => date('Y-m-d'),
            'authority'                  => $authority,
            'reason'                     => $reason,
            'quarantined_qty'            => $quarantinedQty,
            'affected_departments_count' => $deptCount,
            'affected_patients_count'    => $patientCount,
            'status'                     => 'quarantined',
            'action_taken'               => 'All remaining stock quarantined across locations.',
            'created_by'                 => $this->currentUserId(),
            'created_at'                 => $now,
            'updated_at'                 => $now,
        ]);
        $recallId = (int) $this->db->insertID();
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return $this->jsonErr('Failed to execute batch recall.');
        }

        $this->auditLog('nabh_recall', 'quarantine', 'hsm_batch_recalls', $recallId, 'Batch Recall ' . $recallCode . ' for ' . $batchNo);
        return $this->jsonOk('Recall ' . $recallCode . ' logged! Quarantined ' . $quarantinedQty . ' units.');
    }

    public function saveTempLog()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.access')) {
            return $err;
        }

        $locationId = (int) ($this->request->getPost('location_id') ?? 0);
        $logDate = trim((string) ($this->request->getPost('log_date') ?: date('Y-m-d')));
        $shift = trim((string) ($this->request->getPost('shift') ?: 'AM'));
        $tempC = (float) ($this->request->getPost('temp_c') ?? 0);
        $humidity = $this->request->getPost('humidity_pct');
        $action = trim((string) ($this->request->getPost('corrective_action') ?? '')) ?: null;

        $loc = $this->db->table('hsm_locations')->where('id', $locationId)->get()->getRowArray();
        if (! $loc) {
            return $this->jsonErr('Select a valid location.');
        }

        $outOfRange = 0;
        if ($loc['temp_min_c'] !== null && $tempC < (float) $loc['temp_min_c']) {
            $outOfRange = 1;
        }
        if ($loc['temp_max_c'] !== null && $tempC > (float) $loc['temp_max_c']) {
            $outOfRange = 1;
        }
        if ($outOfRange === 1 && empty($action)) {
            return $this->jsonErr('Temperature ' . $tempC . '°C is OUT OF RANGE (' . $loc['temp_min_c'] . '–' . $loc['temp_max_c'] . '°C)! Corrective action is mandatory.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('hsm_temperature_logs')->insert([
            'location_id'       => $locationId,
            'log_date'          => $logDate,
            'shift'             => $shift,
            'temp_c'            => $tempC,
            'humidity_pct'      => ($humidity !== '' && $humidity !== null) ? (float) $humidity : null,
            'is_out_of_range'   => $outOfRange,
            'corrective_action' => $action,
            'recorded_by'       => $this->currentUserId(),
            'recorded_by_name'  => $this->currentUserName(),
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        return $this->jsonOk('Temperature log recorded' . ($outOfRange ? ' (OUT OF RANGE ALERT LOGGED).' : '.'));
    }

    // =========================================================================
    // REPORTS (Department Consumption, Patient Issue & Billable, Valuation)
    // =========================================================================

    public function reports()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.report.view')) {
            return $err;
        }

        return view('hospital_store/reports/index', $this->buildReportData());
    }

    public function reportsPdf()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.report.view')) {
            return $err;
        }
        $data = $this->buildReportData();
        return $this->renderStorePdf(
            'hospital_store/reports/reports_pdf',
            $data,
            'Store_Report_' . ($data['fromDate'] ?? date('Y-m-d')) . '_to_' . ($data['toDate'] ?? date('Y-m-d')) . '.pdf',
            'L'
        );
    }

    private function buildReportData(): array
    {
        $fromDate   = trim((string) ($this->request->getGet('from_date') ?: $this->request->getGet('from') ?: date('Y-m-01')));
        $toDate     = trim((string) ($this->request->getGet('to_date') ?: $this->request->getGet('to') ?: date('Y-m-d')));
        $billFilter = trim((string) ($this->request->getGet('billing_mode') ?? ''));

        $deptConsumption = $this->safeRows(
            "SELECT hs.department_name, COUNT(DISTINCT hs.id) AS vouchers,
                    ROUND(SUM(ii.qty), 2) AS total_qty,
                    ROUND(SUM(ii.line_cost), 2) AS total_cost
             FROM hsm_issue_items ii
             JOIN hsm_issues hs ON hs.id = ii.issue_id
             WHERE DATE(hs.created_at) BETWEEN ? AND ?
             GROUP BY hs.department_name
             ORDER BY total_cost DESC",
            [$fromDate, $toDate]
        );

        $patientParams = [$fromDate, $toDate];
        $billSql = '';
        if (in_array($billFilter, ['billable', 'package_included', 'non_billable'], true)) {
            $billSql = ' AND ii.billing_mode = ?';
            $patientParams[] = $billFilter;
        }

        $patientIssues = $this->safeRows(
            "SELECT hs.issue_code, hs.patient_uhid, hs.patient_name, hs.ipd_code, hs.department_name, hs.billing_status,
                    hs.created_at, i.name AS item_name, i.is_implant, ii.batch_no, ii.expiry_date, ii.qty, ii.billing_mode, ii.line_cost, ii.line_billable
             FROM hsm_issue_items ii
             JOIN hsm_issues hs ON hs.id = ii.issue_id
             JOIN hsm_items i ON i.id = ii.item_id
             WHERE hs.issue_type = 'patient_direct'
               AND DATE(hs.created_at) BETWEEN ? AND ?{$billSql}
             ORDER BY hs.id DESC
             LIMIT 200",
            $patientParams
        );

        $valuation = $this->safeRows(
            "SELECT c.name AS category_name, COUNT(DISTINCT b.item_id) AS item_count,
                    ROUND(SUM(b.qty_available), 2) AS total_units,
                    ROUND(SUM(b.qty_available * b.unit_cost), 2) AS total_value
             FROM hsm_stock_batches b
             JOIN hsm_items i ON i.id = b.item_id
             LEFT JOIN hsm_categories c ON c.id = i.category_id
             WHERE b.status = 'active' AND b.qty_available > 0
             GROUP BY c.name
             ORDER BY total_value DESC"
        );

        return [
            'fromDate'        => $fromDate,
            'toDate'          => $toDate,
            'billFilter'      => $billFilter,
            'deptConsumption' => $deptConsumption,
            'patientIssues'   => $patientIssues,
            'valuation'       => $valuation,
        ];
    }

    // =========================================================================
    // OPENING STOCK REGISTER (ADD, EDIT WITH DELTA RECONCILIATION, LEGACY IMPORT)
    // =========================================================================

    public function openingStock()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }

        $locationId   = (int) ($this->request->getGet('location_id') ?? 0);
        $statusFilter = trim((string) ($this->request->getGet('status') ?? 'all'));
        $search       = trim((string) ($this->request->getGet('q') ?? ''));

        $locations = (new HospitalStockLocationModel())->orderBy('id', 'ASC')->findAll();
        $items = $this->db->table('hsm_items')
            ->select('id, item_code, name, issue_uom, unit_cost, mrp, gst_percent')
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $builder = $this->db->table('hsm_stock_batches b')
            ->select('b.*, i.item_code, i.name AS item_name, i.issue_uom, c.name AS category_name, l.name AS location_name')
            ->join('hsm_items i', 'i.id = b.item_id', 'inner')
            ->join('hsm_categories c', 'c.id = i.category_id', 'left')
            ->join('hsm_locations l', 'l.id = b.location_id', 'left')
            ->where('b.grn_id IS NULL', null, false);

        if ($locationId > 0) {
            $builder->where('b.location_id', $locationId);
        }
        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $builder->where('b.status', $statusFilter);
        }
        if ($search !== '') {
            $builder->groupStart()
                ->like('i.name', $search)
                ->orLike('i.item_code', $search)
                ->orLike('b.batch_no', $search)
                ->groupEnd();
        }

        $openingBatches = $builder->orderBy('b.id', 'DESC')->limit(500)->get()->getResultArray();

        $summary = $this->db->query(
            "SELECT
                COUNT(*) AS total_batches,
                COUNT(DISTINCT item_id) AS total_items,
                COALESCE(SUM(qty_received), 0) AS total_opening_units,
                COALESCE(SUM(CASE WHEN status = 'active' THEN qty_available ELSE 0 END), 0) AS active_avail_units,
                COALESCE(SUM(CASE WHEN status = 'active' THEN qty_available * unit_cost ELSE 0 END), 0) AS active_stock_value,
                SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) AS expired_batches
             FROM hsm_stock_batches
             WHERE grn_id IS NULL"
        )->getRowArray() ?? [];

        // Check whether legacy tables exist in current DB for optional 1-click same-DB import
        $legacySummary = null;
        try {
            $rawConn = $this->db->connID;
            if ($rawConn instanceof \mysqli) {
                $svc = new \App\Services\HospitalStoreLegacyImportService($this->db);
                $info = $svc->inspectSource($rawConn);
                if ($info['has_items'] || $info['has_stock'] || $info['has_suppliers']) {
                    $legacySummary = $info;
                }
            }
        } catch (\Throwable $e) {
            $legacySummary = null;
        }

        return view('hospital_store/stock/opening_stock', [
            'openingBatches' => $openingBatches,
            'locations'      => $locations,
            'items'          => $items,
            'locationId'     => $locationId,
            'statusFilter'   => $statusFilter,
            'search'         => $search,
            'summary'        => $summary,
            'legacySummary'  => $legacySummary,
        ]);
    }

    public function addOpeningStock()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }

        $itemId     = (int) ($this->request->getPost('item_id') ?? 0);
        $locationId = (int) ($this->request->getPost('location_id') ?? 1);
        $batchNo    = trim((string) ($this->request->getPost('batch_no') ?? ''));
        $expiryDate = trim((string) ($this->request->getPost('expiry_date') ?? '')) ?: null;
        $openingQty = round((float) ($this->request->getPost('opening_qty') ?? 0), 2);
        $unitCost   = round((float) ($this->request->getPost('unit_cost') ?? 0), 2);
        $mrp        = round((float) ($this->request->getPost('mrp') ?? 0), 2);
        $gstPercent = round((float) ($this->request->getPost('gst_percent') ?? 0), 2);
        $remarks    = trim((string) ($this->request->getPost('remarks') ?? ''));

        if ($itemId <= 0 || $openingQty <= 0) {
            return $this->jsonErr('Item and positive Opening Quantity are required.');
        }

        $item = $this->db->table('hsm_items')->where('id', $itemId)->get()->getRowArray();
        if (! $item) {
            return $this->jsonErr('Selected item not found.');
        }

        if ($batchNo === '') {
            $batchNo = 'OPENING-' . date('Ymd');
        }
        $today  = date('Y-m-d');
        $status = ($expiryDate !== null && $expiryDate < $today) ? 'expired' : 'active';
        $now    = date('Y-m-d H:i:s');

        $this->db->transStart();

        $this->db->table('hsm_stock_batches')->insert([
            'item_id'       => $itemId,
            'location_id'   => $locationId > 0 ? $locationId : 1,
            'grn_id'        => null,
            'batch_no'      => substr($batchNo, 0, 60),
            'expiry_date'   => $expiryDate,
            'qty_received'  => $openingQty,
            'qty_available' => $openingQty,
            'unit_cost'     => $unitCost,
            'mrp'           => $mrp,
            'gst_percent'   => $gstPercent,
            'status'        => $status,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $batchId = (int) $this->db->insertID();

        $bal = $this->syncItemStockFromBatches($itemId);
        $this->recordLedger(
            $itemId,
            'opening_stock',
            'hsm_stock_batches',
            $batchId,
            $openingQty,
            0,
            $bal,
            $batchId,
            $batchNo,
            $locationId > 0 ? $locationId : 1,
            $unitCost,
            'Manual Opening Stock' . ($remarks !== '' ? ': ' . $remarks : '')
        );

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            return $this->jsonErr('Failed to save opening stock.');
        }

        $this->auditLog('opening_stock', 'create', 'hsm_stock_batches', $batchId, 'Added Opening Stock for ' . $item['name'] . ' (' . $openingQty . ')', [
            'batch_no' => $batchNo,
            'qty'      => $openingQty,
        ]);

        return $this->jsonOk('Opening Stock saved for ' . $item['name'] . ' (' . $openingQty . ' units).');
    }

    public function editOpeningStock()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }

        $batchId       = (int) ($this->request->getPost('batch_id') ?? 0);
        $newOpeningQty = round((float) ($this->request->getPost('opening_qty') ?? 0), 2);
        $batchNo       = trim((string) ($this->request->getPost('batch_no') ?? ''));
        $expiryDate    = trim((string) ($this->request->getPost('expiry_date') ?? '')) ?: null;
        $unitCost      = round((float) ($this->request->getPost('unit_cost') ?? 0), 2);
        $mrp           = round((float) ($this->request->getPost('mrp') ?? 0), 2);
        $statusInput   = trim((string) ($this->request->getPost('status') ?? ''));
        $reason        = trim((string) ($this->request->getPost('reason') ?? ''));

        if ($batchId <= 0) {
            return $this->jsonErr('Invalid opening stock batch.');
        }
        if ($reason === '') {
            return $this->jsonErr('Edit reason is mandatory for audit trail.');
        }
        if ($newOpeningQty < 0) {
            return $this->jsonErr('Opening Quantity cannot be negative.');
        }

        $batch = $this->db->table('hsm_stock_batches')
            ->where('id', $batchId)
            ->where('grn_id IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (! $batch) {
            return $this->jsonErr('Opening Stock batch not found (GRN batches must be reconciled from Live Stock).');
        }

        $oldOpeningQty = (float) $batch['qty_received'];
        $oldAvailQty   = (float) $batch['qty_available'];
        $alreadyUsed   = round(max(0.0, $oldOpeningQty - $oldAvailQty), 2);

        if ($newOpeningQty < $alreadyUsed) {
            return $this->jsonErr(
                'Cannot set Opening Qty to ' . $newOpeningQty . ' because ' . $alreadyUsed . ' units have already been issued/used from this batch.'
            );
        }

        $delta        = round($newOpeningQty - $oldOpeningQty, 2);
        $newAvailQty  = round($oldAvailQty + $delta, 2);
        $finalBatchNo = $batchNo !== '' ? substr($batchNo, 0, 60) : (string) $batch['batch_no'];

        $today = date('Y-m-d');
        if (in_array($statusInput, ['active', 'expired', 'quarantined', 'exhausted'], true)) {
            $newStatus = $statusInput;
        } else {
            $newStatus = $newAvailQty <= 0 ? 'exhausted' : (($expiryDate !== null && $expiryDate < $today) ? 'expired' : 'active');
        }
        if ($newAvailQty <= 0 && $newStatus === 'active') {
            $newStatus = 'exhausted';
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();

        $this->db->table('hsm_stock_batches')->where('id', $batchId)->update([
            'batch_no'      => $finalBatchNo,
            'expiry_date'   => $expiryDate,
            'qty_received'  => $newOpeningQty,
            'qty_available' => $newAvailQty,
            'unit_cost'     => $unitCost,
            'mrp'           => $mrp,
            'status'        => $newStatus,
            'updated_at'    => $now,
        ]);

        $bal = $this->syncItemStockFromBatches((int) $batch['item_id']);

        $this->recordLedger(
            (int) $batch['item_id'],
            'opening_adjust',
            'hsm_stock_batches',
            $batchId,
            $delta > 0 ? $delta : 0,
            $delta < 0 ? abs($delta) : 0,
            $bal,
            $batchId,
            $finalBatchNo,
            (int) $batch['location_id'],
            $unitCost,
            sprintf('Opening Stock Edited (%.2f -> %.2f; Avail %.2f): %s', $oldOpeningQty, $newOpeningQty, $newAvailQty, $reason)
        );

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            return $this->jsonErr('Failed to update Opening Stock.');
        }

        $msg = sprintf('Opening Stock updated: %.2f -> %.2f (Available: %.2f).', $oldOpeningQty, $newOpeningQty, $newAvailQty);
        $this->auditLog('opening_stock', 'edit', 'hsm_stock_batches', $batchId, $msg, [
            'old_opening_qty' => $oldOpeningQty,
            'new_opening_qty' => $newOpeningQty,
            'new_avail_qty'   => $newAvailQty,
            'reason'          => $reason,
        ]);

        return $this->jsonOk($msg);
    }

    public function importLegacyStock()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }

        $includeExpired = (bool) $this->request->getPost('include_expired');
        $locationId     = (int) ($this->request->getPost('location_id') ?? 0);

        $rawConn = $this->db->connID;
        if (! ($rawConn instanceof \mysqli)) {
            return $this->jsonErr('Legacy same-DB import requires a MySQLi connection.');
        }

        try {
            $svc = new \App\Services\HospitalStoreLegacyImportService($this->db);
            $stats = $svc->importFromMysqli($rawConn, [
                'dry_run'         => false,
                'include_expired' => $includeExpired,
                'user_id'         => $this->currentUserId(),
                'location_id'     => $locationId,
            ]);

            $msg = sprintf(
                'Legacy Import Complete: %d Suppliers, %d Items, %d Opening Batches (%.2f units) imported. Skipped duplicates: %d batches.',
                $stats['suppliers_inserted'],
                $stats['items_inserted'],
                $stats['batches_inserted'],
                $stats['opening_units_added'],
                $stats['batches_skipped']
            );
            $this->auditLog('opening_stock', 'legacy_import', 'hsm_stock_batches', 0, $msg, $stats);
            return $this->jsonOk($msg, ['stats' => $stats]);
        } catch (\Throwable $e) {
            return $this->jsonErr('Legacy import failed: ' . $e->getMessage(), 500);
        }
    }
}
