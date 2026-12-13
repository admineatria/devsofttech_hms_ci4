<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h3 class="card-title mb-0">Role Master</h3>
            <div class="text-muted small">Define job roles and their inherited permissions.</div>
        </div>
        <div class="card-tools ms-auto d-flex gap-2">
            <button class="btn btn-primary" type="button" onclick="load_form_div('<?= base_url('setting/admin/roles/new') ?>','maindiv','New Role');">
                <i class="bi bi-plus-lg"></i> New Role
            </button>
            <button class="btn btn-light" type="button" onclick="load_form_div('<?= base_url('setting/admin/user-management') ?>','maindiv','User Management');">
                <i class="bi bi-arrow-left"></i> Back to Users
            </button>
        </div>
    </div>
    <div class="card-body">
        <?php if (! empty($message)) : ?><span class="d-none" data-page-notification data-notification-type="success" data-notification-title="Role Master" data-notification-message="<?= esc((string) $message, 'attr') ?>"></span><?php endif ?>
        <?php foreach ((array) ($errors ?? []) as $error) : ?><span class="d-none" data-page-notification data-notification-type="error" data-notification-title="Role Master" data-notification-message="<?= esc((string) $error, 'attr') ?>"></span><?php endforeach ?>

        <div class="row g-2 mb-3 align-items-center bg-light p-2 rounded border">
            <div class="col-md-5 col-sm-6">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" id="rm_filter_search" class="form-control" placeholder="Search role name, code, or description...">
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <select id="rm_filter_status" class="form-select form-select-sm">
                    <option value="active" selected>Active Roles Only</option>
                    <option value="inactive">Inactive Roles Only</option>
                    <option value="">All Roles</option>
                </select>
            </div>
            <div class="col-md-4 text-md-end small text-muted" id="rm_count_label"></div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped align-middle" id="tbl_role_master">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Code</th>
                        <th>Effective Permissions</th>
                        <th>Users</th>
                        <th>Status</th>
                        <th>Type</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (($roles ?? []) as $role) : ?>
                    <?php
                    $isActive = (int) $role['is_active'] === 1;
                    $isBuiltin = (int) $role['is_builtin'] === 1;
                    $userCount = (int) $role['user_count'];
                    $effectiveCount = (int) ($role['effective_permission_count'] ?? $role['permission_count'] ?? 0);
                    $wildcardCount = (int) ($role['wildcard_count'] ?? 0);
                    ?>
                    <tr data-status="<?= $isActive ? 'active' : 'inactive' ?>"
                        data-search="<?= esc(strtolower(($role['title'] ?? '') . ' ' . ($role['alias'] ?? '') . ' ' . ($role['description'] ?? '')), 'attr') ?>">
                        <td>
                            <strong><?= esc($role['title']) ?></strong>
                            <div class="text-muted small"><?= esc($role['description'] ?? '') ?></div>
                        </td>
                        <td><code><?= esc($role['alias']) ?></code></td>
                        <td>
                            <span class="fw-semibold"><?= $effectiveCount ?></span>
                            <?php if ($wildcardCount > 0) : ?>
                                <span class="badge bg-info-subtle text-info-emphasis border ms-1" title="Includes <?= $wildcardCount ?> module wildcard grant(s)">
                                    <?= $wildcardCount ?> wildcard<?= $wildcardCount === 1 ? '' : 's' ?>
                                </span>
                            <?php endif ?>
                        </td>
                        <td><?= $userCount ?></td>
                        <td>
                            <span class="badge <?= $isActive ? 'bg-success' : 'bg-secondary' ?>">
                                <?= $isActive ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td><?= $isBuiltin ? '<span class="badge bg-light text-dark border">Built-in</span>' : '<span class="badge bg-light text-secondary border">Custom</span>' ?></td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <button class="btn btn-sm btn-outline-primary" type="button" onclick="load_form_div('<?= base_url('setting/admin/roles/edit/' . (int) $role['id']) ?>','maindiv','Edit Role');">Edit</button>
                                <?php if (! $isBuiltin) : ?>
                                    <?php if ($isActive && $userCount > 0) : ?>
                                        <button class="btn btn-sm btn-outline-secondary" type="button" disabled title="Reassign <?= $userCount ?> user(s) to another role before deactivating">Deactivate</button>
                                    <?php else : ?>
                                        <button class="btn btn-sm btn-outline-secondary btn-role-status" type="button" data-role-id="<?= (int) $role['id'] ?>" data-active="<?= $isActive ? 0 : 1 ?>">
                                            <?= $isActive ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    <?php endif ?>
                                    <?php if (! $isActive && $userCount === 0) : ?>
                                        <button class="btn btn-sm btn-outline-danger btn-role-delete" type="button" data-role-id="<?= (int) $role['id'] ?>" data-title="<?= esc($role['title'], 'attr') ?>">Delete</button>
                                    <?php endif ?>
                                <?php endif ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function() {
    var csrfName = '<?= csrf_token() ?>';
    var csrfHash = '<?= csrf_hash() ?>';

    function filterRoles() {
        var query = ($('#rm_filter_search').val() || '').toString().trim().toLowerCase();
        var status = ($('#rm_filter_status').val() || '').toString().trim().toLowerCase();
        var visible = 0;
        var total = 0;

        $('#tbl_role_master tbody tr').each(function() {
            var $row = $(this);
            total++;
            var rowSearch = ($row.data('search') || '').toString();
            var rowStatus = ($row.data('status') || '').toString();
            var matchSearch = (query === '') || (rowSearch.indexOf(query) !== -1);
            var matchStatus = (status === '') || (rowStatus === status);
            var show = matchSearch && matchStatus;
            $row.toggle(show);
            if (show) visible++;
        });

        $('#rm_count_label').text('Showing ' + visible + ' of ' + total + ' roles');
    }

    $(document).off('input.rmFilter', '#rm_filter_search').on('input.rmFilter', '#rm_filter_search', filterRoles);
    $(document).off('change.rmFilter', '#rm_filter_status').on('change.rmFilter', '#rm_filter_status', filterRoles);
    filterRoles();

    function postRole(url, data) {
        data[csrfName] = csrfHash;
        $.post(url, data, null, 'json').done(function(response) {
            csrfHash = response.csrf_hash || csrfHash;
            notify('success', 'Role Master', response.message || 'Role updated successfully.');
            load_form_div('<?= base_url('setting/admin/roles') ?>', 'maindiv', 'Role Master');
        }).fail(function(xhr) {
            var response = xhr.responseJSON || {};
            csrfHash = response.csrf_hash || csrfHash;
            notify('error', 'Role Master', response.error_text || 'Unable to update role.');
        });
    }

    $(document).off('click.roleStatus', '.btn-role-status').on('click.roleStatus', '.btn-role-status', function() {
        postRole('<?= base_url('setting/admin/roles/status') ?>/' + $(this).data('role-id'), {is_active: $(this).data('active')});
    });

    $(document).off('click.roleDelete', '.btn-role-delete').on('click.roleDelete', '.btn-role-delete', function() {
        if (!confirm('Delete role ' + $(this).data('title') + '?')) return;
        postRole('<?= base_url('setting/admin/roles/delete') ?>/' + $(this).data('role-id'), {});
    });
})();
</script>
