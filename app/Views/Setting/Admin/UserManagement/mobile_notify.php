<?php
$bridgeCfg = $bridge_config ?? ['configured' => false, 'base_url' => '', 'hfr_id' => '', 'has_key' => false];
$isConfigured = ! empty($bridgeCfg['configured']);
$rulesCfg = $rules_config ?? ['discount_limit' => 500, 'refund_limit' => 1000, 'old_report_days' => 0, 'rules' => []];
$eligibleApprovers = $eligible_approvers ?? [];
$approverMappings = $approver_mappings ?? [];
$moduleScopes = $module_scopes ?? ['all' => 'All Departments'];
$activeGrants = $active_grants ?? [];
$approvalLogs = $approval_logs ?? [];
$activityLogs = $activity_logs ?? [];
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
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="mn-tab-approvers" data-bs-toggle="tab" data-bs-target="#mn-pane-approvers" type="button" role="tab">
                    <i class="bi bi-diagram-3-fill me-1"></i> Department Approver Routing
                    <span class="badge bg-primary-subtle text-primary ms-1"><?= count($approverMappings) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="mn-tab-grants" data-bs-toggle="tab" data-bs-target="#mn-pane-grants" type="button" role="tab">
                    <i class="bi bi-unlock-fill me-1"></i> Active Record Grants
                    <span class="badge bg-warning-subtle text-warning-emphasis ms-1"><?= count($activeGrants) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="mn-tab-logs" data-bs-toggle="tab" data-bs-target="#mn-pane-logs" type="button" role="tab">
                    <i class="bi bi-journal-text me-1"></i> Approval &amp; Edit Logs
                    <span class="badge bg-secondary-subtle text-secondary ms-1"><?= count($approvalLogs) + count($activityLogs) ?></span>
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
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small mb-1" for="mn_discount_limit">
                            Discount Approval Limit (Rs.)
                        </label>
                        <input type="number" step="1" min="0" class="form-control form-control-sm" id="mn_discount_limit" name="discount_limit" value="<?= esc((string) ($rulesCfg['discount_limit'] ?? 500), 'attr') ?>">
                        <div class="form-text small">Discounts above this require Dept approval.</div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small mb-1" for="mn_refund_limit">
                            Refund Approval Limit (Rs.)
                        </label>
                        <input type="number" step="1" min="0" class="form-control form-control-sm" id="mn_refund_limit" name="refund_limit" value="<?= esc((string) ($rulesCfg['refund_limit'] ?? 1000), 'attr') ?>">
                        <div class="form-text small">Cash refunds above this require approval.</div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small mb-1" for="mn_old_report_days">
                            Old Report Reprint Lock (Days)
                        </label>
                        <input type="number" step="1" min="0" class="form-control form-control-sm" id="mn_old_report_days" name="old_report_days" value="<?= esc((string) ($rulesCfg['old_report_days'] ?? 0), 'attr') ?>">
                        <div class="form-text small">0 = off; e.g. 30 = require approval for reports &gt;30 days old.</div>
                    </div>
                    <div class="col-md-3 d-flex align-items-end justify-content-md-end">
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

        <!-- Tab 3: Department Approver Routing -->
        <div class="tab-pane fade" id="mn-pane-approvers" role="tabpanel">
            <form id="frm_mn_approver_map" class="row g-2 p-3 mb-3 bg-light rounded border align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Staff User (Requester)</label>
                    <select class="form-select form-select-sm" name="user_id" required>
                        <option value="">-- Select Staff User --</option>
                        <?php foreach (($users ?? []) as $u) : ?>
                            <option value="<?= (int) $u['id'] ?>">
                                <?= esc(trim((string) (($u['full_name'] ?: $u['username']) . ' (' . ($u['username'] ?? '') . ')'))) ?>
                            </option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Assigned Dept Head / Approver</label>
                    <select class="form-select form-select-sm" name="approver_user_id" required>
                        <option value="">-- Select Linked Approver --</option>
                        <?php foreach ($eligibleApprovers as $ap) : ?>
                            <option value="<?= (int) $ap['id'] ?>">
                                <?= esc(trim((string) ($ap['full_name'] ?: $ap['username']))) ?> (<?= esc((string) ($ap['notify_google_email'] ?? '')) ?>)
                            </option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Department Scope</label>
                    <select class="form-select form-select-sm" name="module_scope">
                        <?php foreach ($moduleScopes as $sk => $sl) : ?>
                            <option value="<?= esc($sk) ?>"><?= esc($sl) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <div class="form-check form-check-inline small">
                        <input class="form-check-input" type="checkbox" name="can_approve" value="1" id="mn_map_approve" checked>
                        <label class="form-check-label" for="mn_map_approve">Approvals</label>
                    </div>
                    <div class="form-check form-check-inline small">
                        <input class="form-check-input" type="checkbox" name="receive_alerts" value="1" id="mn_map_alerts" checked>
                        <label class="form-check-label" for="mn_map_alerts">Alerts</label>
                    </div>
                </div>
                <div class="col-md-2 text-end">
                    <button type="submit" class="btn btn-primary btn-sm w-100" id="btn_add_approver_map">
                        <i class="bi bi-plus-circle"></i> Assign Approver
                    </button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Staff User</th>
                            <th>Department Scope</th>
                            <th>Assigned Approver (Mobile App Gmail)</th>
                            <th>Routing</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (! empty($approverMappings)) : ?>
                            <?php foreach ($approverMappings as $mp) : ?>
                                <tr>
                                    <td class="fw-semibold">
                                        <?= esc(trim((string) (($mp['staff_name'] ?: $mp['staff_username']) ?? ''))) ?>
                                        <code class="small ms-1"><?= esc((string) ($mp['staff_username'] ?? '')) ?></code>
                                    </td>
                                    <td><span class="badge bg-primary-subtle text-primary border"><?= esc((string) ($moduleScopes[$mp['module_scope'] ?? 'all'] ?? ($mp['module_scope'] ?? 'all'))) ?></span></td>
                                    <td>
                                        <div class="fw-semibold"><?= esc(trim((string) (($mp['approver_name'] ?: $mp['approver_username']) ?? ''))) ?></div>
                                        <div class="small text-muted"><?= esc((string) ($mp['approver_email'] ?? '')) ?></div>
                                    </td>
                                    <td class="small">
                                        <?php if (! empty($mp['can_approve'])) : ?><span class="badge bg-warning-subtle text-warning-emphasis border">Approvals</span><?php endif ?>
                                        <?php if (! empty($mp['receive_alerts'])) : ?><span class="badge bg-info-subtle text-info-emphasis border">Alerts</span><?php endif ?>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-outline-danger btn-sm btn-del-approver-map" data-id="<?= (int) ($mp['id'] ?? 0) ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No department-wise approver mappings configured yet. Use the form above to assign staff to their Department Head.</td>
                            </tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div><!-- /#mn-pane-approvers -->

        <!-- Tab 4: Active Record-Scoped Grants -->
        <div class="tab-pane fade" id="mn-pane-grants" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Patient</th>
                            <th>Locked Record / Action</th>
                            <th>Staff User</th>
                            <th>Approved By</th>
                            <th>Expires At</th>
                            <th class="text-end">Control</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (! empty($activeGrants)) : ?>
                            <?php foreach ($activeGrants as $gr) : ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= esc((string) ($gr['patient_name'] ?: ('Patient #' . (int) ($gr['patient_id'] ?? 0)))) ?></div>
                                        <?php if (! empty($gr['patient_uhid'])) : ?><code class="small"><?= esc((string) $gr['patient_uhid']) ?></code><?php endif ?>
                                    </td>
                                    <td class="small">
                                        <span class="badge bg-secondary-subtle text-dark border"><?= esc((string) ($gr['entity_type'] ?? '')) ?> #<?= esc((string) ($gr['entity_id'] ?? '')) ?></span>
                                        <div class="text-muted"><?= esc((string) ($gr['action_type'] ?? '')) ?></div>
                                    </td>
                                    <td class="small"><?= esc((string) ($gr['staff_name'] ?: $gr['staff_username'] ?: ('User #' . ($gr['user_id'] ?? '')))) ?></td>
                                    <td class="small"><?= esc((string) ($gr['approver_name'] ?: $gr['approver_username'] ?: ('User #' . ($gr['approver_user_id'] ?? '')))) ?></td>
                                    <td class="small text-muted"><?= esc(! empty($gr['expires_at']) ? date('d-M H:i', strtotime((string) $gr['expires_at'])) : '-') ?></td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-outline-danger btn-sm btn-revoke-grant" data-id="<?= (int) ($gr['id'] ?? 0) ?>">
                                            <i class="bi bi-lock-fill"></i> Lock Now
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No active record-scoped unlock grants right now. Grants automatically close when bills/reports are finalized.</td>
                            </tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div><!-- /#mn-pane-grants -->

        <!-- Tab 5: Approval & Billing/Edit Activity Logs -->
        <div class="tab-pane fade" id="mn-pane-logs" role="tabpanel">
            <h6 class="fw-bold text-dark mb-2"><i class="bi bi-pencil-square text-primary me-1"></i> Recent Billing, Discount, Payment &amp; Grant Edit Logs</h6>
            <div class="table-responsive mb-4">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:145px;">Time</th>
                            <th style="width:130px;">Module</th>
                            <th style="width:140px;">Action / Field</th>
                            <th style="width:130px;">Record / Invoice</th>
                            <th style="width:130px;">Staff User</th>
                            <th>Changes (Old &rarr; New)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (! empty($activityLogs)) : ?>
                            <?php foreach ($activityLogs as $al) : ?>
                                <tr>
                                    <td class="small text-muted"><?= esc(! empty($al['action_at']) ? date('d-M H:i:s', strtotime((string) $al['action_at'])) : '-') ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= esc((string) ($al['module'] ?? '')) ?></span></td>
                                    <td class="small fw-semibold"><?= esc((string) ($al['field_name'] ?? '')) ?></td>
                                    <td class="small"><code><?= esc((string) ($al['record_id'] ?? '')) ?></code></td>
                                    <td class="small"><?= esc(trim((string) (($al['actor_name'] ?: $al['actor_username']) ?: ('User #' . ($al['user_id'] ?? ''))))) ?></td>
                                    <td class="small text-break">
                                        <?php if (! empty($al['old_value']) && $al['old_value'] !== 'null') : ?>
                                            <span class="text-muted">Old: <code><?= esc(mb_substr((string) $al['old_value'], 0, 120)) ?></code></span><br>
                                        <?php endif ?>
                                        <span class="text-dark">New: <code><?= esc(mb_substr((string) ($al['new_value'] ?? ''), 0, 160)) ?></code></span>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">No billing/edit activity logs recorded yet.</td>
                            </tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>

            <h6 class="fw-bold text-dark mb-2"><i class="bi bi-shield-check text-success me-1"></i> Mobile Approval Request History</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:145px;">Requested At</th>
                            <th>Action / Ref</th>
                            <th>Requested By</th>
                            <th>Approver Email</th>
                            <th style="width:110px;">Status</th>
                            <th style="width:145px;">Consumed At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (! empty($approvalLogs)) : ?>
                            <?php foreach ($approvalLogs as $ap) : ?>
                                <?php
                                $st = strtolower((string) ($ap['status'] ?? 'pending'));
                                $stBadge = $st === 'approved' ? 'bg-success' : ($st === 'rejected' ? 'bg-danger' : ($st === 'expired' ? 'bg-secondary' : 'bg-warning text-dark'));
                                ?>
                                <tr>
                                    <td class="small text-muted"><?= esc(! empty($ap['created_at']) ? date('d-M H:i:s', strtotime((string) $ap['created_at'])) : '-') ?></td>
                                    <td class="small">
                                        <strong><?= esc((string) ($ap['action_type'] ?? '')) ?></strong>
                                        <?php if (! empty($ap['reference_id'])) : ?><code class="ms-1"><?= esc((string) $ap['reference_id']) ?></code><?php endif ?>
                                    </td>
                                    <td class="small"><?= esc((string) ($ap['requested_by_user_id'] ?? '')) ?></td>
                                    <td class="small"><?= esc((string) ($ap['decided_by_email'] ?: ($ap['approver_email'] ?? '-'))) ?></td>
                                    <td><span class="badge <?= $stBadge ?>"><?= esc(ucfirst($st)) ?></span></td>
                                    <td class="small text-muted"><?= esc(! empty($ap['consumed_at']) ? date('d-M H:i:s', strtotime((string) $ap['consumed_at'])) : '-') ?></td>
                                </tr>
                            <?php endforeach ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">No mobile approval requests yet.</td>
                            </tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div><!-- /#mn-pane-logs -->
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

    $('#frm_mn_approver_map').off('submit.mnApproverMap').on('submit.mnApproverMap', function(e) {
        e.preventDefault();
        var $btn = $('#btn_add_approver_map');
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: '<?= base_url('setting/admin/user-management/mobile-notify/approvers/save') ?>',
            method: 'POST',
            dataType: 'json',
            data: $(this).serialize()
        }).done(function(res) {
            updateCsrf(res);
            if (res && res.ok) {
                showToast('success', 'Approver Routing', res.message || 'Saved.');
                load_form_div('<?= base_url('setting/admin/user-management/mobile-notify') ?>', 'maindiv', 'Mobile App Notify');
            } else {
                showToast('error', 'Approver Routing', (res && res.message) || 'Save failed.');
            }
        }).fail(function(xhr) {
            var res = xhr.responseJSON || {};
            updateCsrf(res);
            showToast('error', 'Approver Routing', res.message || 'Request failed.');
        }).always(function() {
            $btn.prop('disabled', false).html(origHtml);
        });
    });

    $(document).off('click.mnDelMap', '.btn-del-approver-map').on('click.mnDelMap', '.btn-del-approver-map', function() {
        var id = $(this).data('id');
        if (!id || !confirm('Remove this department approver mapping?')) return;
        $.ajax({
            url: '<?= base_url('setting/admin/user-management/mobile-notify/approvers/delete') ?>/' + id,
            method: 'POST',
            dataType: 'json',
            data: {}
        }).done(function(res) {
            updateCsrf(res);
            showToast('success', 'Approver Routing', (res && res.message) || 'Removed.');
            load_form_div('<?= base_url('setting/admin/user-management/mobile-notify') ?>', 'maindiv', 'Mobile App Notify');
        });
    });

    $(document).off('click.mnRevokeGrant', '.btn-revoke-grant').on('click.mnRevokeGrant', '.btn-revoke-grant', function() {
        var id = $(this).data('id');
        if (!id || !confirm('Lock this record grant immediately?')) return;
        $.ajax({
            url: '<?= base_url('notify-approval/revoke-grant') ?>/' + id,
            method: 'POST',
            dataType: 'json',
            data: {}
        }).done(function(res) {
            updateCsrf(res);
            showToast('success', 'Record Grant', (res && res.message) || 'Locked.');
            load_form_div('<?= base_url('setting/admin/user-management/mobile-notify') ?>', 'maindiv', 'Mobile App Notify');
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
