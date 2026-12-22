<?php
$stats = $stats ?? [];
$lowStockItems = $lowStockItems ?? [];
$nearExpiryBatches = $nearExpiryBatches ?? [];
$recentIssues = $recentIssues ?? [];
?>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="hsm-kpi">
            <div class="hsm-kpi-label">Active Stock Value</div>
            <div class="hsm-kpi-value text-primary">₹<?= number_format((float) ($stats['stock_value'] ?? 0), 2) ?></div>
            <small class="text-muted"><?= (int) ($stats['total_items'] ?? 0) ?> Active Items</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hsm-kpi">
            <div class="hsm-kpi-label">Open POs / Draft GRNs</div>
            <div class="hsm-kpi-value"><?= (int) ($stats['open_pos'] ?? 0) ?> / <?= (int) ($stats['draft_grns'] ?? 0) ?></div>
            <small class="text-muted">Procurement Pipeline</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hsm-kpi">
            <div class="hsm-kpi-label">Low Stock / Pending Indents</div>
            <div class="hsm-kpi-value text-warning"><?= (int) ($stats['low_stock_count'] ?? 0) ?> / <?= (int) ($stats['pending_indents'] ?? 0) ?></div>
            <small class="text-muted">Action Required</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hsm-kpi">
            <div class="hsm-kpi-label">Near Expiry (30d / 90d)</div>
            <div class="hsm-kpi-value text-danger"><?= (int) ($stats['near_expiry_30'] ?? 0) ?> / <?= (int) ($stats['near_expiry_90'] ?? 0) ?></div>
            <small class="text-muted">Expired: <?= (int) ($stats['expired_batches'] ?? 0) ?> | Quarantined: <?= (int) ($stats['quarantined_batches'] ?? 0) ?></small>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="hsm-kpi py-2">
            <div class="hsm-kpi-label">Issues Today</div>
            <div class="hsm-kpi-value fs-5"><?= (int) ($stats['today_issues'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hsm-kpi py-2">
            <div class="hsm-kpi-label">Pending Billable (IPD)</div>
            <div class="hsm-kpi-value fs-5 text-info"><?= (int) ($stats['pending_billable'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hsm-kpi py-2">
            <div class="hsm-kpi-label">High-Alert Items</div>
            <div class="hsm-kpi-value fs-5 text-danger"><?= (int) ($stats['high_alert_items'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hsm-kpi py-2">
            <div class="hsm-kpi-label">Cold-Chain Temp Alerts</div>
            <div class="hsm-kpi-value fs-5 <?= ((int) ($stats['temp_alerts_today'] ?? 0)) > 0 ? 'text-danger' : 'text-success' ?>">
                <?= (int) ($stats['temp_alerts_today'] ?? 0) ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="hsm-card">
            <div class="hsm-card-header">
                <h6><i class="bi bi-exclamation-triangle text-warning me-1"></i> Low Stock &amp; Reorder Alerts</h6>
                <button class="btn btn-sm btn-outline-primary" onclick="hsmLoad('<?= base_url('Storestock/po/new') ?>', 'po')">Create PO</button>
            </div>
            <div class="hsm-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th>Category</th>
                                <th class="text-end">Stock</th>
                                <th class="text-end">Reorder</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($lowStockItems)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">All active items are above reorder level.</td></tr>
                        <?php else: foreach ($lowStockItems as $it): ?>
                            <tr>
                                <td>
                                    <strong><?= esc($it['name']) ?></strong>
                                    <div class="small text-muted"><?= esc($it['item_code']) ?>
                                        <?php if ((int) ($it['is_high_alert'] ?? 0) === 1): ?><span class="hsm-badge-ha">HIGH ALERT</span><?php endif; ?>
                                    </div>
                                </td>
                                <td class="small"><?= esc($it['category_name'] ?? '-') ?></td>
                                <td class="text-end fw-bold text-danger"><?= number_format((float) $it['current_stock'], 2) ?> <?= esc($it['issue_uom'] ?? '') ?></td>
                                <td class="text-end"><?= number_format((float) $it['reorder_level'], 2) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="hsm-card">
            <div class="hsm-card-header">
                <h6><i class="bi bi-calendar-x text-danger me-1"></i> Near-Expiry &amp; Expired Batches (FEFO)</h6>
                <button class="btn btn-sm btn-outline-danger" onclick="hsmLoad('<?= base_url('Storestock/nabh') ?>', 'nabh')">Safety &amp; Recall</button>
            </div>
            <div class="hsm-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Item / Batch</th>
                                <th>Location</th>
                                <th>Expiry</th>
                                <th class="text-end">Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($nearExpiryBatches)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">No batches expiring within 90 days.</td></tr>
                        <?php else: foreach ($nearExpiryBatches as $b):
                            $dl = (int) ($b['days_left'] ?? 0);
                            $badgeCls = $dl < 0 ? 'bg-dark' : ($dl <= 30 ? 'bg-danger' : 'bg-warning text-dark');
                        ?>
                            <tr>
                                <td>
                                    <strong><?= esc($b['item_name']) ?></strong>
                                    <div class="small text-muted">Batch: <?= esc($b['batch_no']) ?></div>
                                </td>
                                <td class="small"><?= esc($b['location_name'] ?? 'Central Store') ?></td>
                                <td>
                                    <span class="badge <?= $badgeCls ?>">
                                        <?= esc(date('d-m-Y', strtotime($b['expiry_date']))) ?> (<?= $dl < 0 ? 'EXPIRED' : $dl . 'd' ?>)
                                    </span>
                                </td>
                                <td class="text-end fw-semibold"><?= number_format((float) $b['qty_available'], 2) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="hsm-card">
    <div class="hsm-card-header">
        <h6><i class="bi bi-clock-history text-primary me-1"></i> Recent Issues &amp; Transfers</h6>
        <button class="btn btn-sm btn-outline-secondary" onclick="hsmLoad('<?= base_url('Storestock/issue/indents') ?>', 'issue')">View All</button>
    </div>
    <div class="hsm-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Issue Code</th>
                        <th>Type</th>
                        <th>Department / Patient</th>
                        <th>Billing Mode</th>
                        <th class="text-end">Cost</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($recentIssues)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">No issues recorded yet.</td></tr>
                <?php else: foreach ($recentIssues as $iss): ?>
                    <tr>
                        <td><strong><?= esc($iss['issue_code']) ?></strong></td>
                        <td><span class="badge bg-light text-dark border"><?= esc(strtoupper(str_replace('_', ' ', $iss['issue_type'] ?? 'department'))) ?></span></td>
                        <td>
                            <?php if (($iss['issue_type'] ?? '') === 'patient_direct'): ?>
                                <i class="bi bi-person-badge text-primary"></i> <?= esc($iss['patient_name'] ?? '-') ?>
                                <span class="small text-muted">(<?= esc($iss['patient_uhid'] ?? '') ?>)</span>
                            <?php else: ?>
                                <?= esc($iss['department_name'] ?? '-') ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $bm = $iss['billing_mode'] ?? 'non_billable';
                            $bmCls = $bm === 'billable' ? 'bg-info text-dark' : ($bm === 'package_included' ? 'bg-secondary' : 'bg-light text-muted border');
                            ?>
                            <span class="badge <?= $bmCls ?>"><?= esc(strtoupper(str_replace('_', ' ', $bm))) ?></span>
                        </td>
                        <td class="text-end">₹<?= number_format((float) ($iss['total_cost'] ?? 0), 2) ?></td>
                        <td class="small text-muted"><?= ! empty($iss['created_at']) ? date('d-m-Y H:i', strtotime($iss['created_at'])) : '-' ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
