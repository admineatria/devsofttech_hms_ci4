<?php

namespace App\Controllers\HospitalStore;

class DashboardController extends BaseStoreController
{
    public function index()
    {
        if ($err = $this->ensureStoreAccess()) {
            return $err;
        }

        $section = (string) ($this->request->getGet('section') ?? 'dashboard');
        return view('hospital_store/_shell', [
            'activeSection' => $section,
            'dashboardHtml' => $this->renderDashboardContent(),
        ]);
    }

    public function dashboard()
    {
        if ($err = $this->ensureStoreAccess()) {
            return $err;
        }

        return $this->renderDashboardContent();
    }

    private function renderDashboardContent(): string
    {
        $today = date('Y-m-d');

        $stats = [
            'total_items'        => (int) $this->safeScalar("SELECT COUNT(*) FROM hsm_items WHERE status = 'active'"),
            'stock_value'        => (float) $this->safeScalar("SELECT ROUND(COALESCE(SUM(qty_available * unit_cost), 0), 2) FROM hsm_stock_batches WHERE status = 'active' AND qty_available > 0"),
            'low_stock_count'    => (int) $this->safeScalar("SELECT COUNT(*) FROM hsm_items WHERE status = 'active' AND current_stock <= reorder_level"),
            'near_expiry_30'     => (int) $this->safeScalar("SELECT COUNT(*) FROM hsm_stock_batches WHERE status = 'active' AND qty_available > 0 AND expiry_date BETWEEN ? AND DATE_ADD(?, INTERVAL 30 DAY)", [$today, $today]),
            'near_expiry_90'     => (int) $this->safeScalar("SELECT COUNT(*) FROM hsm_stock_batches WHERE status = 'active' AND qty_available > 0 AND expiry_date BETWEEN ? AND DATE_ADD(?, INTERVAL 90 DAY)", [$today, $today]),
            'expired_batches'    => (int) $this->safeScalar("SELECT COUNT(*) FROM hsm_stock_batches WHERE status = 'active' AND qty_available > 0 AND expiry_date < ?", [$today]),
            'quarantined_batches'=> (int) $this->safeScalar("SELECT COUNT(*) FROM hsm_stock_batches WHERE status IN ('quarantined','recalled') AND qty_available > 0"),
            'pending_indents'    => (int) $this->safeScalar("SELECT COUNT(*) FROM hsm_indents WHERE status IN ('pending','approved','partial_issued')"),
            'open_pos'           => (int) $this->safeScalar("SELECT COUNT(*) FROM hsm_purchase_orders WHERE status IN ('draft','approved','ordered','partial_received')"),
            'draft_grns'         => (int) $this->safeScalar("SELECT COUNT(*) FROM hsm_grns WHERE status IN ('draft','verified')"),
            'today_issues'       => (int) $this->safeScalar("SELECT COUNT(*) FROM hsm_issues WHERE DATE(created_at) = ?", [$today]),
            'pending_billable'   => (int) $this->safeScalar("SELECT COUNT(*) FROM hsm_issues WHERE issue_type = 'patient_direct' AND billing_mode = 'billable' AND billing_status = 'pending'"),
            'high_alert_items'   => (int) $this->safeScalar("SELECT COUNT(*) FROM hsm_items WHERE status = 'active' AND is_high_alert = 1"),
            'temp_alerts_today'  => (int) $this->safeScalar("SELECT COUNT(*) FROM hsm_temperature_logs WHERE log_date = ? AND is_out_of_range = 1", [$today]),
        ];

        $lowStockItems = $this->safeRows(
            "SELECT i.id, i.item_code, i.name, i.current_stock, i.reorder_level, i.issue_uom, i.is_high_alert, c.name AS category_name
             FROM hsm_items i
             LEFT JOIN hsm_categories c ON c.id = i.category_id
             WHERE i.status = 'active' AND i.current_stock <= i.reorder_level
             ORDER BY (i.current_stock - i.reorder_level) ASC, i.name ASC
             LIMIT 10"
        );

        $nearExpiryBatches = $this->safeRows(
            "SELECT b.id, b.batch_no, b.expiry_date, b.qty_available, i.item_code, i.name AS item_name, i.issue_uom, l.name AS location_name,
                    DATEDIFF(b.expiry_date, ?) AS days_left
             FROM hsm_stock_batches b
             JOIN hsm_items i ON i.id = b.item_id
             LEFT JOIN hsm_locations l ON l.id = b.location_id
             WHERE b.status = 'active' AND b.qty_available > 0 AND b.expiry_date IS NOT NULL
               AND b.expiry_date <= DATE_ADD(?, INTERVAL 90 DAY)
             ORDER BY b.expiry_date ASC
             LIMIT 10",
            [$today, $today]
        );

        $recentIssues = $this->safeRows(
            "SELECT hs.id, hs.issue_code, hs.issue_type, hs.department_name, hs.patient_uhid, hs.patient_name,
                    hs.billing_mode, hs.total_cost, hs.created_at
             FROM hsm_issues hs
             ORDER BY hs.id DESC
             LIMIT 8"
        );

        return view('hospital_store/dashboard', [
            'stats'             => $stats,
            'lowStockItems'     => $lowStockItems,
            'nearExpiryBatches' => $nearExpiryBatches,
            'recentIssues'      => $recentIssues,
        ]);
    }
}
