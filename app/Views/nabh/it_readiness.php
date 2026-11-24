<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
        <div>
            <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-hdd-network me-2"></i>IT Backup, Restore Test &amp; Downtime Readiness (NABH IMS.4c &amp; IMS.1b)</h5>
            <div class="small text-muted">Scheduled backup &amp; restore-test logs, antivirus/licence/AMC register, and printable HIS downtime forms</div>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-danger btn-sm" target="_blank" href="<?= base_url('nabh-ims/it-readiness/downtime-form/opd') ?>"><i class="bi bi-printer me-1"></i>OPD Downtime Form</a>
            <a class="btn btn-outline-danger btn-sm" target="_blank" href="<?= base_url('nabh-ims/it-readiness/downtime-form/ipd') ?>"><i class="bi bi-printer me-1"></i>IPD Downtime Form</a>
        </div>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <?php $sum = $summary ?? []; ?>
        <div class="row g-2 mb-3">
            <div class="col-md-3 col-6">
                <div class="border rounded p-2 bg-light">
                    <div class="text-muted" style="font-size:11px;">Last Verified Backup</div>
                    <div class="fw-bold small text-success"><?= esc((string) ($sum['last_backup'] ?: 'Not logged yet')) ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-2 bg-light">
                    <div class="text-muted" style="font-size:11px;">Last Restore Test</div>
                    <div class="fw-bold small text-primary"><?= esc((string) ($sum['last_restore'] ?: 'Not logged yet')) ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-2 bg-light">
                    <div class="text-muted" style="font-size:11px;">IT Assets / Licences</div>
                    <div class="fw-bold small"><?= (int) ($sum['total_assets'] ?? 0) ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-2 bg-light">
                    <div class="text-muted" style="font-size:11px;">Due / Expiring (&le;30d)</div>
                    <div class="fw-bold small <?= ((int) ($sum['due_or_soon'] ?? 0)) > 0 ? 'text-danger' : 'text-secondary' ?>"><?= (int) ($sum['due_or_soon'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="row g-3">
            <!-- Backup / Restore / Downtime Log -->
            <div class="col-lg-6">
                <div class="border rounded p-3 bg-light mb-3">
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">Log Backup / Restore Test / Downtime Event</h6>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Event Type</label>
                            <select class="form-select form-select-sm" id="bk_type">
                                <option value="backup">DB Backup</option>
                                <option value="restore_test">Restore Verification Test</option>
                                <option value="downtime">HIS Downtime / Back-Entry</option>
                                <option value="antivirus_scan">Antivirus / Security Check</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Status</label>
                            <select class="form-select form-select-sm" id="bk_status">
                                <option value="success">Success / Verified</option>
                                <option value="warning">Partial / Warning</option>
                                <option value="failed">Failed / Incident</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Location / File</label>
                            <input type="text" class="form-control form-control-sm" id="bk_loc" placeholder="NAS / Cloud / SQL dump">
                        </div>
                        <div class="col-md-9">
                            <input type="text" class="form-control form-control-sm" id="bk_remarks" placeholder="Verification notes or downtime duration &amp; back-entry confirmation...">
                        </div>
                        <div class="col-md-3">
                            <button type="button" class="btn btn-primary btn-sm w-100" id="btn_bk_save">Log Entry</button>
                        </div>
                    </div>
                </div>
                <div class="table-responsive" style="max-height:320px;">
                    <table class="table table-sm table-bordered small align-middle">
                        <thead class="table-light"><tr><th>Date</th><th>Type</th><th>Status</th><th>Location / Notes</th><th>Verified By</th></tr></thead>
                        <tbody>
                        <?php if (empty($backup_logs)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">No backup/restore logs yet.</td></tr>
                        <?php else: foreach ($backup_logs as $b): ?>
                            <tr>
                                <td class="text-nowrap"><?= esc((string) $b['event_date']) ?></td>
                                <td><span class="badge bg-info-subtle text-dark"><?= esc(strtoupper((string) $b['log_type'])) ?></span></td>
                                <td><span class="badge <?= $b['status'] === 'success' ? 'bg-success' : ($b['status'] === 'failed' ? 'bg-danger' : 'bg-warning text-dark') ?>"><?= esc(strtoupper((string) $b['status'])) ?></span></td>
                                <td><?= esc((string) ($b['location_or_file'] ?? '')) ?><div class="text-muted" style="font-size:11px;"><?= esc((string) ($b['remarks'] ?? '')) ?></div></td>
                                <td><?= esc((string) ($b['verified_by'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- IT Assets / Licences / Antivirus Register -->
            <div class="col-lg-6">
                <div class="border rounded p-3 bg-light mb-3">
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">IT Asset, Software Licence &amp; Antivirus Maintenance (IMS.1b)</h6>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <select class="form-select form-select-sm" id="as_type">
                                <option value="Server">Server / Fire Safety</option>
                                <option value="Software Licence">Software Licence</option>
                                <option value="Antivirus">Antivirus / Firewall</option>
                                <option value="Workstation">Workstation / Printer</option>
                                <option value="UPS / Network">UPS / Network / PBX</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="text" class="form-control form-control-sm" id="as_name" placeholder="Asset / Software Name *">
                        </div>
                        <div class="col-md-4">
                            <input type="text" class="form-control form-control-sm" id="as_lic" placeholder="Licence / AMC No.">
                        </div>
                        <div class="col-md-4">
                            <input type="text" class="form-control form-control-sm" id="as_vendor" placeholder="Vendor">
                        </div>
                        <div class="col-md-4">
                            <input type="text" class="form-control form-control-sm" id="as_av" placeholder="Antivirus / Patch Status">
                        </div>
                        <div class="col-md-4">
                            <input type="date" class="form-control form-control-sm" id="as_due" title="Expiry / Next Maintenance Due">
                        </div>
                        <div class="col-md-12">
                            <button type="button" class="btn btn-success btn-sm w-100" id="btn_as_save">Add Asset / Licence</button>
                        </div>
                    </div>
                </div>
                <div class="table-responsive" style="max-height:320px;">
                    <table class="table table-sm table-bordered small align-middle">
                        <thead class="table-light"><tr><th>Type</th><th>Asset / Licence</th><th>Vendor / AV</th><th>Expiry / Next Due</th></tr></thead>
                        <tbody>
                        <?php if (empty($assets)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">No IT assets or licences registered yet.</td></tr>
                        <?php else: foreach ($assets as $a): ?>
                            <?php
                                $due = (string) ($a['expiry_or_next_due'] ?? '');
                                $exp = ($due !== '' && $due < date('Y-m-d'));
                                $soon = (! $exp && $due !== '' && $due <= date('Y-m-d', strtotime('+30 days')));
                            ?>
                            <tr class="<?= $exp ? 'table-danger' : ($soon ? 'table-warning' : '') ?>">
                                <td><?= esc((string) $a['asset_type']) ?></td>
                                <td><strong><?= esc((string) $a['asset_name']) ?></strong><div class="text-muted" style="font-size:11px;"><?= esc((string) ($a['license_or_amc_no'] ?? '')) ?></div></td>
                                <td>
                                    <?= esc((string) ($a['vendor_name'] ?? '-')) ?>
                                    <?php if (! empty($a['antivirus_status'])): ?>
                                        <div class="text-muted" style="font-size:11px;">AV: <?= esc((string) $a['antivirus_status']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <?= esc($due ?: '-') ?>
                                    <?php if ($exp): ?> <span class="badge bg-danger">DUE</span><?php elseif ($soon): ?> <span class="badge bg-warning text-dark">SOON</span><?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    function getCsrf() {
        var inp = document.querySelector('input[name="<?= csrf_token() ?>"]');
        return inp ? { name: inp.name, val: inp.value, el: inp } : null;
    }

    $('#btn_bk_save').off('click.nabhItBk').on('click.nabhItBk', function () {
        var csrf = getCsrf();
        var payload = {
            log_type: $('#bk_type').val(),
            status: $('#bk_status').val(),
            location_or_file: $('#bk_loc').val(),
            remarks: $('#bk_remarks').val()
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/it-readiness/backup-save') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            load_form('<?= base_url('nabh-ims/it-readiness') ?>', 'IT Backup & Downtime Log');
        }, 'json');
    });

    $('#btn_as_save').off('click.nabhItAs').on('click.nabhItAs', function () {
        var csrf = getCsrf();
        var payload = {
            asset_type: $('#as_type').val(),
            asset_name: $('#as_name').val(),
            license_or_amc_no: $('#as_lic').val(),
            vendor_name: $('#as_vendor').val(),
            antivirus_status: $('#as_av').val(),
            expiry_or_next_due: $('#as_due').val()
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/it-readiness/asset-save') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                load_form('<?= base_url('nabh-ims/it-readiness') ?>', 'IT Backup & Downtime Log');
            } else if (typeof window.notify === 'function') {
                window.notify('error', 'IT Asset Register', (res && res.error) || 'Asset name is required.');
            }
        }, 'json');
    });
})();
</script>
