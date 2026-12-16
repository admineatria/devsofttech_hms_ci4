<?php
$bridgeCfg = $bridge_config ?? ['configured' => false, 'base_url' => '', 'hfr_id' => '', 'has_key' => false];
$isConfigured = ! empty($bridgeCfg['configured']);
$rulesCfg = $rules_config ?? ['discount_limit' => 500, 'refund_limit' => 1000, 'rules' => []];
?>
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2 border-bottom">
        <div>
            <h4 class="card-title mb-0 fw-bold text-dark">
                <i class="bi bi-bell-fill text-success me-1"></i> Mobile App Notify — Staff Gmail Linking
            </h4>
            <div class="text-muted small">
                Link HMIS staff to the <strong>E-Atria HMS Notify</strong> mobile app via <code><?= esc((string) ($bridgeCfg['base_url'] ?: 'https://abdm-bridge.e-atria.in')) ?></code>
            </div>
        </div>
        <div class="card-tools ms-auto d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-outline-warning btn-sm" id="btn_test_mobile_approval">
                <i class="bi bi-shield-check"></i> Test Approval Flow
            </button>
            <button class="btn btn-outline-secondary btn-sm" type="button" onclick="load_form_div('<?= base_url('setting/admin/user-management') ?>','maindiv','User Management');">
                <i class="bi bi-arrow-left"></i> Back to User List
            </button>
        </div>
    </div>

    <div class="card-body p-3">
        <!-- Bridge Relay Status Banner -->
        <div class="alert <?= $isConfigured ? 'alert-success' : 'alert-warning' ?> d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3 mb-3">
            <div class="small">
                <?php if ($isConfigured) : ?>
                    <i class="bi bi-cloud-check-fill me-1"></i>
                    <strong>Bridge Relay Connected:</strong>
                    <code><?= esc((string) $bridgeCfg['base_url']) ?></code>
                    <?php if (! empty($bridgeCfg['hfr_id'])) : ?>
                        &nbsp;|&nbsp; HFR ID: <code><?= esc((string) $bridgeCfg['hfr_id']) ?></code>
                    <?php endif ?>
                    &nbsp;|&nbsp; API Key: <span class="badge bg-success">Configured</span>
                <?php else : ?>
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Bridge Relay Not Configured:</strong> Configure <code>EATRIA_BRIDGE_URL</code> and <code>EATRIA_BRIDGE_TOKEN</code> in Admin &rarr; ABDM Gateway Config (or <code>.env</code>).
                <?php endif ?>
            </div>
            <div class="small text-muted">
                Zero Firebase secrets stored in HMIS
            </div>
        </div>

        <!-- Tabs: Staff Linking vs Notification Rules -->
        <ul class="nav nav-tabs mb-3" id="mnTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-semibold" id="mn-tab-users" data-bs-toggle="tab" data-bs-target="#mn-pane-users" type="button" role="tab">
                    <i class="bi bi-people-fill me-1"></i> Linked Staff &amp; Devices
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="mn-tab-rules" data-bs-toggle="tab" data-bs-target="#mn-pane-rules" type="button" role="tab">
                    <i class="bi bi-sliders me-1"></i> Notification Rules &amp; Approval Limits
                </button>
            </li>
        </ul>

        <div class="tab-content" id="mnTabContent">
        <div class="tab-pane fade show active" id="mn-pane-users" role="tabpanel">

        <!-- Search filter -->
        <div class="row g-2 mb-3 align-items-center">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" id="mn_filter_search" class="form-control" placeholder="Filter staff by name, username, emp code, or Gmail...">
                </div>
            </div>
            <div class="col-md-7 text-md-end small text-muted">
                Roles: <strong>admin</strong> (approvals + alerts), <strong>doctor</strong> (clinical alerts/approvals), <strong>staff</strong> (general alerts)
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tbl_mobile_notify_users">
                <thead class="table-light">
                    <tr>
                        <th style="width:45px;">#</th>
                        <th>Staff / HMIS User</th>
                        <th style="min-width:250px;">Google / Gmail ID</th>
                        <th style="width:140px;">Notify Role</th>
                        <th style="width:95px;" class="text-center">Active</th>
                        <th style="width:155px;">Bridge Sync</th>
                        <th style="width:210px;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (! empty($users)) : ?>
                        <?php foreach ($users as $idx => $u) : ?>
                            <?php
                            $uid = (int) ($u['id'] ?? 0);
                            $fullName = trim((string) ($u['full_name'] ?? ''));
                            $username = trim((string) ($u['username'] ?? ''));
                            $empCode = trim((string) ($u['employee_code'] ?? ''));
                            $hmisCode = $empCode !== '' ? $empCode : ($username !== '' ? $username : 'USER_' . $uid);
                            $notifyEmail = trim((string) ($u['notify_google_email'] ?? ''));
                            $notifyRole = strtolower(trim((string) ($u['notify_role'] ?? '')));
                            if (! in_array($notifyRole, ['admin', 'doctor', 'staff'], true)) {
                                $groups = (array) ($u['groups'] ?? []);
                                if (array_intersect($groups, ['superadmin', 'admin'])) {
                                    $notifyRole = 'admin';
                                } elseif (in_array('doctor', $groups, true)) {
                                    $notifyRole = 'doctor';
                                } else {
                                    $notifyRole = 'staff';
                                }
                            }
                            $notifyEnabled = (int) ($u['notify_enabled'] ?? 0) === 1;
                            $syncedAt = trim((string) ($u['notify_synced_at'] ?? ''));
                            ?>
                            <tr class="mn-user-row"
                                data-user-id="<?= $uid ?>"
                                data-search="<?= esc(strtolower($fullName . ' ' . $username . ' ' . $empCode . ' ' . $notifyEmail), 'attr') ?>">
                                <td class="text-muted small"><?= $idx + 1 ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= esc($fullName !== '' ? $fullName : $username) ?></div>
                                    <div class="small text-muted">
                                        <code><?= esc($hmisCode) ?></code>
                                        <?php if (! empty($u['groups'])) : ?>
                                            &bull; <?= esc(implode(', ', (array) $u['groups'])) ?>
                                        <?php endif ?>
                                    </div>
                                </td>
                                <td>
                                    <input type="email"
                                           class="form-control form-control-sm mn-email"
                                           value="<?= esc($notifyEmail, 'attr') ?>"
                                           placeholder="name@gmail.com"
                                           maxlength="191">
                                </td>
                                <td>
                                    <select class="form-select form-select-sm mn-role">
                                        <option value="admin" <?= $notifyRole === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        <option value="doctor" <?= $notifyRole === 'doctor' ? 'selected' : '' ?>>Doctor</option>
                                        <option value="staff" <?= $notifyRole === 'staff' ? 'selected' : '' ?>>Staff</option>
                                    </select>
                                </td>
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-block mb-0">
                                        <input class="form-check-input mn-active" type="checkbox" role="switch" <?= $notifyEnabled ? 'checked' : '' ?>>
                                    </div>
                                </td>
                                <td class="mn-sync-cell">
                                    <?php if ($syncedAt !== '') : ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="bi bi-cloud-check"></i> Synced
                                        </span>
                                        <div class="text-muted" style="font-size:11px;"><?= esc(date('d-M H:i', strtotime($syncedAt))) ?></div>
                                    <?php elseif ($notifyEmail !== '') : ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                            Pending Sync
                                        </span>
                                    <?php else : ?>
                                        <span class="badge bg-light text-muted border">Not Linked</span>
                                    <?php endif ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-primary btn-mn-save" data-user-id="<?= $uid ?>">
                                            <i class="bi bi-cloud-upload"></i> Save
                                        </button>
                                        <button type="button"
                                                class="btn btn-outline-success btn-mn-test"
                                                data-user-id="<?= $uid ?>"
                                                <?= $notifyEmail === '' ? 'disabled' : '' ?>
                                                title="Send Test Notification">
                                            <i class="bi bi-send"></i> Test
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No active users found.</td>
                        </tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
        </div><!-- /#mn-pane-users -->

        <div class="tab-pane fade" id="mn-pane-rules" role="tabpanel">
            <form id="frm_mn_rules">
                <div class="row g-3 mb-3 p-3 bg-light rounded border">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small mb-1" for="mn_discount_limit">
                            Bill / Pharmacy Discount Approval Limit (Rs.)
                        </label>
                        <input type="number" step="1" min="0" class="form-control form-control-sm" id="mn_discount_limit" name="discount_limit" value="<?= esc((string) ($rulesCfg['discount_limit'] ?? 500), 'attr') ?>">
                        <div class="form-text small">Discounts above this amount require 1-tap / OTP Admin approval. Set 0 for all discounts.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small mb-1" for="mn_refund_limit">
                            Patient Cash Refund Approval Limit (Rs.)
                        </label>
                        <input type="number" step="1" min="0" class="form-control form-control-sm" id="mn_refund_limit" name="refund_limit" value="<?= esc((string) ($rulesCfg['refund_limit'] ?? 1000), 'attr') ?>">
                        <div class="form-text small">Cash refunds above this amount require Admin approval (all refunds still send an alert).</div>
                    </div>
                    <div class="col-md-4 d-flex align-items-end justify-content-md-end">
                        <button type="submit" class="btn btn-primary btn-sm px-3" id="btn_save_mn_rules">
                            <i class="bi bi-save"></i> Save Rules &amp; Limits
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:90px;">Phase</th>
                                <th>Trigger / Workflow</th>
                                <th style="width:120px;">Mode</th>
                                <th style="width:130px;">Target</th>
                                <th style="width:90px;" class="text-center">Enabled</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (($rulesCfg['rules'] ?? []) as $ruleKey => $rule) : ?>
                                <tr>
                                    <td><span class="badge bg-secondary-subtle text-secondary border"><?= esc((string) ($rule['phase'] ?? '')) ?></span></td>
                                    <td class="fw-semibold text-dark small"><?= esc((string) ($rule['label'] ?? $ruleKey)) ?></td>
                                    <td>
                                        <?php $mode = (string) ($rule['mode'] ?? 'alert'); ?>
                                        <span class="badge <?= $mode === 'permission' ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-info-subtle text-info-emphasis border border-info-subtle' ?>">
                                            <?= esc(ucfirst($mode)) ?>
                                        </span>
                                    </td>
                                    <td class="small text-muted"><?= esc((string) ($rule['target'] ?? 'admin')) ?></td>
                                    <td class="text-center">
                                        <div class="form-check form-switch d-inline-block mb-0">
                                            <input class="form-check-input" type="checkbox" role="switch"
                                                   name="rules[<?= esc($ruleKey, 'attr') ?>]"
                                                   value="1"
                                                   <?= ! empty($rule['enabled']) ? 'checked' : '' ?>>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div><!-- /#mn-pane-rules -->
        </div><!-- /.tab-content -->
    </div>
</div>

<script>
(function() {
    var $table = $('#tbl_mobile_notify_users');
    if (!$table.length) return;

    $('#mn_filter_search').off('input.mnFilter').on('input.mnFilter', function() {
        var q = ($(this).val() || '').toString().trim().toLowerCase();
        $table.find('tbody tr.mn-user-row').each(function() {
            var $tr = $(this);
            var emailVal = ($tr.find('.mn-email').val() || '').toString().trim().toLowerCase();
            var hay = (($tr.attr('data-search') || '') + ' ' + emailVal).toLowerCase();
            $tr.toggle(q === '' || hay.indexOf(q) !== -1);
        });
    });

    function showToast(type, title, msg) {
        if (typeof notify === 'function') {
            notify(type, title, msg);
        } else {
            alert(title + ': ' + msg);
        }
    }

    function updateCsrf(res) {
        if (res && res.csrfHash && window.CsrfGuard && typeof window.CsrfGuard.updateToken === 'function') {
            window.CsrfGuard.updateToken(res.csrfHash);
        }
    }

    $table.off('click.mnSave', '.btn-mn-save').on('click.mnSave', '.btn-mn-save', function() {
        var $btn = $(this);
        var $tr = $btn.closest('tr');
        var userId = $btn.data('user-id');
        var email = ($tr.find('.mn-email').val() || '').toString().trim();
        var role = ($tr.find('.mn-role').val() || 'staff').toString().trim();
        var enabled = $tr.find('.mn-active').is(':checked') ? 1 : 0;

        if (!email) {
            showToast('error', 'Mobile Notify', 'Please enter a valid Gmail ID.');
            $tr.find('.mn-email').focus();
            return;
        }

        // Default to active when first linking an email if switch wasn't touched
        if (!$tr.find('.mn-active').is(':checked') && $tr.find('.btn-mn-test').prop('disabled')) {
            $tr.find('.mn-active').prop('checked', true);
            enabled = 1;
        }

        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: '<?= base_url('setting/admin/user-management/mobile-notify/save') ?>/' + userId,
            method: 'POST',
            dataType: 'json',
            data: {
                notify_google_email: email,
                notify_role: role,
                notify_enabled: enabled
            }
        }).done(function(res) {
            updateCsrf(res);
            if (res && res.ok) {
                $tr.find('.btn-mn-test').prop('disabled', false);
                if (res.synced) {
                    $tr.find('.mn-sync-cell').html(
                        '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-cloud-check"></i> Synced</span>' +
                        '<div class="text-muted" style="font-size:11px;">Just now</div>'
                    );
                    showToast('success', 'Mobile Notify', res.message || 'Synced successfully.');
                } else {
                    $tr.find('.mn-sync-cell').html(
                        '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Pending Sync</span>'
                    );
                    showToast('warning', 'Mobile Notify', res.message || 'Saved locally, Bridge sync failed.');
                }
            } else {
                showToast('error', 'Mobile Notify', (res && res.message) || 'Save failed.');
            }
        }).fail(function(xhr) {
            var res = xhr.responseJSON || {};
            updateCsrf(res);
            showToast('error', 'Mobile Notify', res.message || 'Request failed.');
        }).always(function() {
            $btn.prop('disabled', false).html(origHtml);
        });
    });

    $table.off('click.mnTest', '.btn-mn-test').on('click.mnTest', '.btn-mn-test', function() {
        var $btn = $(this);
        var userId = $btn.data('user-id');
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: '<?= base_url('setting/admin/user-management/mobile-notify/test') ?>/' + userId,
            method: 'POST',
            dataType: 'json',
            data: {}
        }).done(function(res) {
            updateCsrf(res);
            if (res && res.ok) {
                showToast('success', 'Test Notification', res.message || 'Test notification delivered.');
            } else {
                showToast('error', 'Test Notification', (res && res.message) || 'Delivery failed.');
            }
        }).fail(function(xhr) {
            var res = xhr.responseJSON || {};
            updateCsrf(res);
            showToast('error', 'Test Notification', res.message || 'Failed to send test notification.');
        }).always(function() {
            $btn.prop('disabled', false).html(origHtml);
        });
    });

    $('#frm_mn_rules').off('submit.mnRules').on('submit.mnRules', function(e) {
        e.preventDefault();
        var $btn = $('#btn_save_mn_rules');
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Saving...');

        $.ajax({
            url: '<?= base_url('setting/admin/user-management/mobile-notify/rules') ?>',
            method: 'POST',
            dataType: 'json',
            data: $(this).serialize()
        }).done(function(res) {
            updateCsrf(res);
            if (res && res.ok) {
                showToast('success', 'Notification Rules', res.message || 'Saved.');
            } else {
                showToast('error', 'Notification Rules', (res && res.message) || 'Save failed.');
            }
        }).fail(function(xhr) {
            var res = xhr.responseJSON || {};
            updateCsrf(res);
            showToast('error', 'Notification Rules', res.message || 'Failed to save rules.');
        }).always(function() {
            $btn.prop('disabled', false).html(origHtml);
        });
    });

    $('#btn_test_mobile_approval').off('click.mnTestApproval').on('click.mnTestApproval', function() {
        if (typeof window.requestMobileApproval !== 'function') {
            showToast('error', 'Approval Modal', 'Mobile approval modal is not loaded.');
            return;
        }
        window.requestMobileApproval({
            action_type: 'test_approval',
            reference_id: 'TEST-' + Date.now(),
            approver_role: 'admin',
            summary: 'Test Permission Approval from HMIS User Management',
            details: {
                module: 'Admin Settings',
                note: 'Verifying 1-tap approval & 6-digit OTP fallback'
            },
            onApproved: function(requestUuid) {
                showToast('success', 'Approval Verified', 'Approved! Request UUID: ' + requestUuid);
            }
        });
    });
})();
</script>
