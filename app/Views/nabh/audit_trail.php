<?php
$activeTab = $active_tab ?? 'audit';
$filters = $filters ?? [];
$auditRows = $audit_rows ?? [];
$accessRows = $access_rows ?? [];
$auditModules = $audit_modules ?? [];
$accessModules = $access_modules ?? [];
$validCount = (int) ($valid_hash_count ?? 0);
$tamperedCount = (int) ($tampered_hash_count ?? 0);
$idleLogoffMinutes = (int) ($idle_logoff_minutes ?? 20);
?>

<div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h1>NABH Audit Trail &amp; Record Access Log</h1>
        <nav>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="javascript:load_form('<?= base_url('dashboard') ?>','Dashboard');">Home</a></li>
                <li class="breadcrumb-item">NABH / MRD (IMS)</li>
                <li class="breadcrumb-item active">IMS.4a / IMS.4b Governance</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="badge bg-info-subtle text-info border border-info-subtle px-3 py-2">
            <i class="bi bi-clock-history me-1"></i>
            Idle Auto Log-off: <strong><?= $idleLogoffMinutes > 0 ? esc((string) $idleLogoffMinutes) . ' min' : 'Disabled' ?></strong>
        </span>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btnVerifyAuditIntegrity">
            <i class="bi bi-shield-check me-1"></i> Verify SHA-256 Integrity
        </button>
    </div>
</div>

<section class="section mt-3">
    <div id="nabhIntegrityBanner" class="mb-3" style="display:none;"></div>

    <div class="row g-3 mb-3">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm mb-0">
                <div class="card-body py-3">
                    <div class="text-muted small">Audit Entries Shown</div>
                    <div class="fs-4 fw-bold text-primary"><?= count($auditRows) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm mb-0">
                <div class="card-body py-3">
                    <div class="text-muted small">SHA-256 Verified</div>
                    <div class="fs-4 fw-bold text-success"><?= $validCount ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm mb-0">
                <div class="card-body py-3">
                    <div class="text-muted small">Hash Mismatch / Tampered</div>
                    <div class="fs-4 fw-bold <?= $tamperedCount > 0 ? 'text-danger' : 'text-secondary' ?>"><?= $tamperedCount ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm mb-0">
                <div class="card-body py-3">
                    <div class="text-muted small">Access Logs Shown</div>
                    <div class="fs-4 fw-bold text-dark"><?= count($accessRows) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white pt-3 pb-0">
            <ul class="nav nav-tabs card-header-tabs" id="nabhAuditTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $activeTab === 'audit' ? 'active fw-semibold' : '' ?>" type="button" data-nabh-tab="audit">
                        <i class="bi bi-file-earmark-lock2 me-1"></i> Clinical Audit Trail <span class="badge bg-primary-subtle text-primary ms-1">IMS.4b</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $activeTab === 'access' ? 'active fw-semibold' : '' ?>" type="button" data-nabh-tab="access">
                        <i class="bi bi-eye me-1"></i> Record Access Log <span class="badge bg-info-subtle text-info ms-1">IMS.4a</span>
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body pt-3">
            <!-- Filter Form -->
            <form id="nabhAuditFilterForm" class="row g-2 align-items-end mb-3">
                <input type="hidden" name="tab" id="nabhFilterTab" value="<?= esc($activeTab) ?>">
                <div class="col-md-2 col-6">
                    <label class="form-label small mb-1">From Date</label>
                    <input type="date" class="form-control form-control-sm" name="date_from" value="<?= esc((string) ($filters['date_from'] ?? '')) ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label small mb-1">To Date</label>
                    <input type="date" class="form-control form-control-sm" name="date_to" value="<?= esc((string) ($filters['date_to'] ?? '')) ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label small mb-1">Module</label>
                    <select class="form-select form-select-sm" name="module">
                        <option value="">All Modules</option>
                        <?php foreach (($activeTab === 'access' ? $accessModules : $auditModules) as $mod): ?>
                            <option value="<?= esc((string) $mod) ?>" <?= ($filters['module'] ?? '') === $mod ? 'selected' : '' ?>><?= esc((string) $mod) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($activeTab === 'audit'): ?>
                    <div class="col-md-2 col-6">
                        <label class="form-label small mb-1">Record ID</label>
                        <input type="text" class="form-control form-control-sm" name="record_id" value="<?= esc((string) ($filters['record_id'] ?? '')) ?>" placeholder="e.g. IPD/OPD ID">
                    </div>
                <?php else: ?>
                    <div class="col-md-2 col-6">
                        <label class="form-label small mb-1">UHID</label>
                        <input type="text" class="form-control form-control-sm" name="uhid" value="<?= esc((string) ($filters['uhid'] ?? '')) ?>" placeholder="Patient UHID">
                    </div>
                    <div class="col-md-1 col-6">
                        <label class="form-label small mb-1">Action</label>
                        <select class="form-select form-select-sm" name="action">
                            <option value="">All</option>
                            <?php foreach (['view', 'print', 'export', 'break_glass'] as $act): ?>
                                <option value="<?= esc($act) ?>" <?= ($filters['action'] ?? '') === $act ? 'selected' : '' ?>><?= esc(ucfirst($act)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-md-2 col-6">
                    <label class="form-label small mb-1">User ID / Name</label>
                    <input type="text" class="form-control form-control-sm" name="user_id" value="<?= esc((string) ($filters['user_id'] ?? '')) ?>" placeholder="User ID">
                </div>
                <div class="col-md-1 col-6">
                    <label class="form-label small mb-1">Rows</label>
                    <select class="form-select form-select-sm" name="limit">
                        <?php foreach ([50, 100, 250, 500] as $lim): ?>
                            <option value="<?= $lim ?>" <?= (int) ($filters['limit'] ?? 100) === $lim ? 'selected' : '' ?>><?= $lim ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i> Filter</button>
                </div>
            </form>

            <?php if ($activeTab === 'audit'): ?>
                <?php if (empty($audit_table_exists)): ?>
                    <div class="alert alert-warning mb-0">Table <code>clinical_audit_trail</code> does not exist yet. Run <code>php spark migrate</code> on the server.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover align-middle mb-0" style="font-size: 12.5px;">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:60px;">ID</th>
                                    <th style="width:140px;">Timestamp</th>
                                    <th style="width:130px;">Module</th>
                                    <th style="width:100px;">Record ID</th>
                                    <th style="width:120px;">Field</th>
                                    <th>Old Value</th>
                                    <th>New Value</th>
                                    <th style="width:120px;">User</th>
                                    <th style="width:140px;">Reason</th>
                                    <th style="width:95px;" class="text-center">SHA-256</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($auditRows)): ?>
                                    <tr>
                                        <td colspan="10" class="text-center text-muted py-4">No clinical audit entries found for the selected filter.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($auditRows as $row): ?>
                                        <tr>
                                            <td class="text-muted"><?= esc((string) ($row['id'] ?? '')) ?></td>
                                            <td class="text-nowrap"><?= esc((string) ($row['action_at'] ?? '')) ?></td>
                                            <td><span class="badge bg-light text-dark border"><?= esc((string) ($row['module'] ?? '')) ?></span></td>
                                            <td class="fw-semibold"><?= esc((string) ($row['record_id'] ?? '')) ?></td>
                                            <td><code><?= esc((string) ($row['field_name'] ?? '')) ?></code></td>
                                            <td style="max-width:200px;word-break:break-word;"><?= esc(mb_strimwidth((string) ($row['old_value'] ?? ''), 0, 140, '...')) ?></td>
                                            <td style="max-width:200px;word-break:break-word;"><?= esc(mb_strimwidth((string) ($row['new_value'] ?? ''), 0, 140, '...')) ?></td>
                                            <td><?= esc((string) ($row['user_label'] ?? $row['user_id'] ?? '')) ?></td>
                                            <td><?= esc((string) ($row['reason'] ?? '—')) ?></td>
                                            <td class="text-center">
                                                <?php if (! empty($row['hash_valid'])): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle" title="<?= esc((string) ($row['hash'] ?? '')) ?>">
                                                        <i class="bi bi-check-circle-fill me-1"></i>Valid
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger" title="Hash mismatch detected!">
                                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Tampered
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <?php if (empty($access_table_exists)): ?>
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Table <code>clinical_record_access_log</code> is not created yet. Please run <code>php spark migrate</code> on the server to activate IMS.4a Record Access Logging.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover align-middle mb-0" style="font-size: 12.5px;">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:145px;">Accessed At</th>
                                    <th style="width:140px;">User</th>
                                    <th style="width:120px;">Role</th>
                                    <th style="width:95px;" class="text-center">Action</th>
                                    <th style="width:140px;">Module</th>
                                    <th style="width:120px;">UHID / Patient</th>
                                    <th style="width:100px;">Record ID</th>
                                    <th style="width:110px;">IP Address</th>
                                    <th>Reason / Context</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($accessRows)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">No clinical record access logs found for the selected filter.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($accessRows as $row): ?>
                                        <?php
                                            $act = strtolower((string) ($row['action'] ?? 'view'));
                                            $badgeClass = 'bg-secondary-subtle text-secondary';
                                            if ($act === 'print') {
                                                $badgeClass = 'bg-primary-subtle text-primary';
                                            } elseif ($act === 'export') {
                                                $badgeClass = 'bg-warning-subtle text-warning';
                                            } elseif ($act === 'break_glass') {
                                                $badgeClass = 'bg-danger text-white';
                                            }
                                        ?>
                                        <tr>
                                            <td class="text-nowrap"><?= esc((string) ($row['accessed_at'] ?? '')) ?></td>
                                            <td class="fw-semibold"><?= esc((string) ($row['username'] ?? '')) ?> <span class="text-muted small">#<?= esc((string) ($row['user_id'] ?? '')) ?></span></td>
                                            <td><span class="small text-muted"><?= esc((string) ($row['user_role'] ?? '—')) ?></span></td>
                                            <td class="text-center"><span class="badge <?= $badgeClass ?>"><?= esc(strtoupper($act)) ?></span></td>
                                            <td><span class="badge bg-light text-dark border"><?= esc((string) ($row['module'] ?? '')) ?></span></td>
                                            <td>
                                                <?php if (! empty($row['uhid'])): ?>
                                                    <strong><?= esc((string) $row['uhid']) ?></strong>
                                                <?php endif; ?>
                                                <?php if (! empty($row['patient_id'])): ?>
                                                    <span class="text-muted small">(PID: <?= esc((string) $row['patient_id']) ?>)</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= esc((string) ($row['record_id'] ?? '—')) ?></td>
                                            <td class="small text-muted"><?= esc((string) ($row['ip_address'] ?? '')) ?></td>
                                            <td><?= esc((string) ($row['reason'] ?? '—')) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
(function() {
    var baseUrl = '<?= base_url('nabh-ims/audit-trail') ?>';
    var verifyUrl = '<?= base_url('nabh-ims/audit-trail/verify') ?>';

    function reloadWithForm(tabOverride) {
        var form = document.getElementById('nabhAuditFilterForm');
        if (!form) return;
        if (tabOverride) {
            var tabInput = document.getElementById('nabhFilterTab');
            if (tabInput) tabInput.value = tabOverride;
        }
        var params = new URLSearchParams(new FormData(form)).toString();
        load_form(baseUrl + '?' + params, 'NABH Audit Trail & Access Log');
    }

    document.querySelectorAll('[data-nabh-tab]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            reloadWithForm(this.getAttribute('data-nabh-tab'));
        });
    });

    var form = document.getElementById('nabhAuditFilterForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            reloadWithForm(null);
        });
    }

    var verifyBtn = document.getElementById('btnVerifyAuditIntegrity');
    if (verifyBtn) {
        verifyBtn.addEventListener('click', function() {
            var banner = document.getElementById('nabhIntegrityBanner');
            verifyBtn.disabled = true;
            verifyBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Verifying...';
            fetch(verifyUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (!banner) return;
                banner.style.display = 'block';
                if (!res || !res.ok) {
                    banner.innerHTML = '<div class="alert alert-danger mb-0">' + (res && res.message ? res.message : 'Integrity check failed.') + '</div>';
                    return;
                }
                if (Number(res.tampered || 0) === 0) {
                    banner.innerHTML = '<div class="alert alert-success mb-0"><i class="bi bi-shield-fill-check me-2"></i><strong>Integrity Verified:</strong> All <strong>' + res.scanned + '</strong> recent clinical audit trail rows passed SHA-256 tamper-evidence verification (Checked at ' + res.checked_at + ').</div>';
                } else {
                    banner.innerHTML = '<div class="alert alert-danger mb-0"><i class="bi bi-exclamation-octagon-fill me-2"></i><strong>Integrity Alert:</strong> ' + res.tampered + ' of ' + res.scanned + ' rows failed SHA-256 verification! Mismatched IDs: <code>' + (res.tampered_ids || []).join(', ') + '</code></div>';
                }
            })
            .catch(function() {
                if (banner) {
                    banner.style.display = 'block';
                    banner.innerHTML = '<div class="alert alert-danger mb-0">Unable to run integrity verification.</div>';
                }
            })
            .finally(function() {
                verifyBtn.disabled = false;
                verifyBtn.innerHTML = '<i class="bi bi-shield-check me-1"></i> Verify SHA-256 Integrity';
            });
        });
    }
})();
</script>
