<?php
$role = $role ?? [];
$isEdit = ! empty($role['id']);
$isSuperAdmin = ($role['alias'] ?? '') === 'superadmin';
$selectedPermissions = array_values((array) ($role['permissions'] ?? []));
$groupedScopes = $groupedScopes ?? [];
?>
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h3 class="card-title mb-0"><?= $isEdit ? 'Edit Role' : 'New Role' ?></h3>
            <div class="text-muted small">Users assigned this role inherit every selected permission.</div>
        </div>
        <button class="btn btn-light" type="button" onclick="load_form_div('<?= base_url('setting/admin/roles') ?>','maindiv','Role Master');">
            <i class="bi bi-arrow-left"></i> Back to Role Master
        </button>
    </div>
    <div class="card-body">
        <?php foreach ((array) ($errors ?? []) as $error) : ?><span class="d-none" data-page-notification data-notification-type="error" data-notification-title="Role Master" data-notification-message="<?= esc((string) $error, 'attr') ?>"></span><?php endforeach ?>
        <?php if ($isSuperAdmin) : ?><div class="alert alert-info">Super Admin permissions are protected against lockout and cannot be changed.</div><?php endif ?>

        <form id="frm_role_master" action="<?= $isEdit ? base_url('setting/admin/roles/edit/' . (int) $role['id']) : base_url('setting/admin/roles') ?>" method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="alias">Role Code</label>
                    <input class="form-control" id="alias" name="alias" type="text" maxlength="64" value="<?= esc($role['alias'] ?? '') ?>" placeholder="e.g. lab_manager" <?= $isEdit ? 'readonly' : 'required' ?>>
                    <div class="form-text">Permanent lowercase system code; it cannot be changed later.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="title">Role Name</label>
                    <input class="form-control" id="title" name="title" type="text" maxlength="120" value="<?= esc($role['title'] ?? '') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="description">Description</label>
                    <input class="form-control" id="description" name="description" type="text" maxlength="255" value="<?= esc($role['description'] ?? '') ?>">
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-4 mb-2">
                <div>
                    <strong>Inherited Permissions</strong>
                    <span class="badge bg-primary-subtle text-primary-emphasis border ms-2" id="roleEffectiveCount">0 effective</span>
                    <div class="text-muted small">Selecting a module wildcard (<code>scope.*</code>) automatically covers all current and future permissions in that module.</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 240px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="text" id="rolePermSearch" class="form-control" placeholder="Search permissions...">
                    </div>
                    <?php if (! $isSuperAdmin) : ?>
                        <button class="btn btn-sm btn-outline-secondary" type="button" id="roleClearPermissions">Clear All</button>
                    <?php endif ?>
                </div>
            </div>

            <div class="row g-3" id="rolePermissionGrid">
                <?php foreach ($groupedScopes as $scope => $scopeData) : ?>
                    <?php
                    $wildcardKey = $scopeData['wildcard'] ?? null;
                    $wildcardChecked = $wildcardKey !== null && in_array($wildcardKey, $selectedPermissions, true);
                    $hasMultipleSubgroups = count($scopeData['subgroups']) > 1;
                    ?>
                    <div class="col-12 <?= $hasMultipleSubgroups ? 'col-xl-8' : 'col-md-6 col-xl-4' ?> role-scope-card" data-scope="<?= esc($scope, 'attr') ?>">
                        <div class="border rounded p-3 h-100 bg-white">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <div class="fw-bold"><?= esc($scopeData['title']) ?></div>
                                <span class="badge bg-light text-secondary border scope-selected-badge">0</span>
                            </div>

                            <?php if ($wildcardKey !== null) : ?>
                                <div class="form-check bg-light border rounded px-2 py-1 mb-2 ps-4">
                                    <input class="form-check-input role-permission role-wildcard"
                                           type="checkbox"
                                           name="permissions[]"
                                           id="role_perm_<?= esc(md5($wildcardKey)) ?>"
                                           value="<?= esc($wildcardKey) ?>"
                                           data-scope="<?= esc($scope, 'attr') ?>"
                                           <?= $wildcardChecked ? 'checked' : '' ?>
                                           <?= $isSuperAdmin ? 'disabled' : '' ?>>
                                    <label class="form-check-label fw-semibold small" for="role_perm_<?= esc(md5($wildcardKey)) ?>">
                                        <?= esc($scopeData['wildcard_label'] ?? ('All ' . $scopeData['title'] . ' permissions')) ?>
                                        <code><?= esc($wildcardKey) ?></code>
                                    </label>
                                </div>
                            <?php endif ?>

                            <div class="<?= $hasMultipleSubgroups ? 'row g-2' : '' ?>">
                                <?php foreach ($scopeData['subgroups'] as $subKey => $subgroup) : ?>
                                    <div class="<?= $hasMultipleSubgroups ? 'col-12 col-md-6' : '' ?>">
                                        <?php if ($hasMultipleSubgroups) : ?>
                                            <div class="small fw-semibold text-primary border-bottom pb-1 mb-1 mt-1"><?= esc($subgroup['title']) ?></div>
                                        <?php endif ?>
                                        <?php foreach ($subgroup['permissions'] as $key => $label) : ?>
                                            <?php $isDirectChecked = in_array($key, $selectedPermissions, true); ?>
                                            <div class="form-check mb-1 role-perm-item" data-search="<?= esc(strtolower($label . ' ' . $key . ' ' . $scopeData['title'] . ' ' . $subgroup['title']), 'attr') ?>">
                                                <input class="form-check-input role-permission role-child-perm"
                                                       type="checkbox"
                                                       name="permissions[]"
                                                       id="role_perm_<?= esc(md5($key)) ?>"
                                                       value="<?= esc($key) ?>"
                                                       data-scope="<?= esc($scope, 'attr') ?>"
                                                       <?= ($wildcardChecked || $isDirectChecked) ? 'checked' : '' ?>
                                                       <?= ($isSuperAdmin || $wildcardChecked) ? 'disabled' : '' ?>>
                                                <label class="form-check-label small <?= $wildcardChecked ? 'text-muted' : '' ?>" for="role_perm_<?= esc(md5($key)) ?>">
                                                    <?= esc($label) ?>
                                                    <code class="text-muted"><?= esc($key) ?></code>
                                                </label>
                                            </div>
                                        <?php endforeach ?>
                                    </div>
                                <?php endforeach ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary" type="submit">Save Role</button>
                <button class="btn btn-light" type="button" onclick="load_form_div('<?= base_url('setting/admin/roles') ?>','maindiv','Role Master');">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    var isSuperAdmin = <?= $isSuperAdmin ? 'true' : 'false' ?>;

    function syncScopeState($card) {
        var $wildcard = $card.find('.role-wildcard');
        var wildcardOn = $wildcard.length > 0 && $wildcard.is(':checked');
        var $children = $card.find('.role-child-perm');

        if (!isSuperAdmin) {
            if (wildcardOn) {
                $children.prop('checked', true).prop('disabled', true);
                $children.siblings('label').addClass('text-muted');
            } else {
                $children.prop('disabled', false);
                $children.siblings('label').removeClass('text-muted');
            }
        }

        var count = $children.filter(':checked').length;
        var total = $children.length;
        $card.find('.scope-selected-badge').text(count + ' / ' + total);
        return count;
    }

    function updateAllCounts() {
        var totalEffective = 0;
        $('.role-scope-card').each(function() {
            totalEffective += syncScopeState($(this));
        });
        $('#roleEffectiveCount').text(totalEffective + ' effective');
    }

    $(document).off('change.roleWildcard', '.role-wildcard').on('change.roleWildcard', '.role-wildcard', function() {
        var $card = $(this).closest('.role-scope-card');
        if (!$(this).is(':checked')) {
            $card.find('.role-child-perm').prop('checked', false);
        }
        updateAllCounts();
    });

    $(document).off('change.roleChild', '.role-child-perm').on('change.roleChild', '.role-child-perm', function() {
        updateAllCounts();
    });

    $(document).off('input.rolePermSearch', '#rolePermSearch').on('input.rolePermSearch', '#rolePermSearch', function() {
        var q = ($(this).val() || '').toString().trim().toLowerCase();
        $('.role-scope-card').each(function() {
            var $card = $(this);
            var anyVisible = false;
            $card.find('.role-perm-item').each(function() {
                var text = ($(this).data('search') || '').toString();
                var match = (q === '') || (text.indexOf(q) !== -1);
                $(this).toggle(match);
                if (match) anyVisible = true;
            });
            $card.toggle(anyVisible || q === '');
        });
    });

    $(document).off('click.roleClear', '#roleClearPermissions').on('click.roleClear', '#roleClearPermissions', function() {
        $('.role-wildcard').prop('checked', false);
        $('.role-child-perm').prop('disabled', false).prop('checked', false);
        $('.role-child-perm').siblings('label').removeClass('text-muted');
        updateAllCounts();
    });

    updateAllCounts();

    $(document).off('submit.roleMaster', '#frm_role_master').on('submit.roleMaster', '#frm_role_master', function(event) {
        event.preventDefault();
        var form = this;
        $.post($(form).attr('action'), $(form).serialize()).done(function(html) {
            $('#maindiv').html(html);
            showPageNotifications(document.getElementById('maindiv'));
        }).fail(function(xhr) {
            notify('error', 'Role Master', (xhr.responseJSON && xhr.responseJSON.error_text) || 'Unable to save role.');
        });
    });
})();
</script>
