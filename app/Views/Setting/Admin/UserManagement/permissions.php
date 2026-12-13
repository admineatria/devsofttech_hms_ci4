<?php
$selectedEmail = '';
$selectedPersonName = '';
$selectedPhoneNo = '';
$selectedPermissions = [];
$inheritedPermissions = $inheritedPermissions ?? [];
if (! empty($selectedUser)) {
    $selectedPermissions = $selectedUser->getPermissions() ?? [];
    $selectedIdentity = $selectedUser->getEmailIdentity();
    $selectedEmail = trim((string) ($selectedIdentity->secret ?? ''));
    $selectedExtra = $selectedIdentity->extra ?? [];
    if (is_string($selectedExtra) && trim($selectedExtra) !== '') {
        $decodedExtra = json_decode($selectedExtra, true);
        $selectedExtra = is_array($decodedExtra) ? $decodedExtra : [];
    }
    if (is_array($selectedExtra)) {
        $selectedPersonName = trim((string) ($selectedExtra['full_name'] ?? ''));
        $selectedPhoneNo = trim((string) ($selectedExtra['phone_no'] ?? ''));
    }
}
$inheritedLookup = array_flip($inheritedPermissions);
$directLookup = array_flip($selectedPermissions);
$redundantCount = count(array_intersect($selectedPermissions, $inheritedPermissions));
$extraOnlyCount = count(array_diff($selectedPermissions, $inheritedPermissions));
$groupedScopes = $groupedScopes ?? \App\Libraries\PermissionCatalog::groupedByScope($permissions ?? null);
?>
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2 border-bottom">
        <div>
            <h4 class="card-title mb-0 fw-bold text-dark">Additional User Permissions</h4>
            <div class="text-muted small">Role permissions are inherited automatically. Only check extra permissions needed specifically for this user.</div>
        </div>
        <div class="card-tools ms-auto">
            <button class="btn btn-light" type="button" onclick="load_form_div('<?= base_url('setting/admin/user-management') ?>','maindiv','User Management');">
                <i class="bi bi-arrow-left"></i> Back to User List
            </button>
        </div>
    </div>

    <div class="card-body p-3">
        <?php $message = $message ?? session('message'); ?>
        <?php $errors = $errors ?? session('errors'); ?>
        <?php if (! empty($message)) : ?><span class="d-none" data-page-notification data-notification-type="success" data-notification-title="Additional Permissions" data-notification-message="<?= esc((string) $message, 'attr') ?>"></span><?php endif ?>
        <?php foreach ((array) $errors as $error) : ?><span class="d-none" data-page-notification data-notification-type="error" data-notification-title="Additional Permissions" data-notification-message="<?= esc((string) $error, 'attr') ?>"></span><?php endforeach ?>

        <form class="needs-validation" novalidate action="<?= base_url('setting/admin/user-management/permissions') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" value="<?= ! empty($selectedUser) ? (int) $selectedUser->id : '' ?>">

            <?php if (! empty($selectedUser)) : ?>
                <div class="border rounded p-3 mb-3 bg-light">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-person-badge fs-4 text-primary"></i>
                            <div>
                                <div class="fw-bold text-dark"><?= esc($selectedPersonName !== '' ? $selectedPersonName : (string) ($selectedUser->username ?? 'User')) ?></div>
                                <div class="text-muted small">
                                    Login: <code><?= esc((string) ($selectedUser->username ?? '-')) ?></code>
                                    &bull; Role: <span class="badge bg-primary"><?= esc(! empty($selectedRoleTitles) ? implode(', ', $selectedRoleTitles) : 'No role') ?></span>
                                    &bull; Status: <span class="badge <?= ! empty($selectedUser->active) ? 'bg-success' : 'bg-secondary' ?>"><?= ! empty($selectedUser->active) ? 'Active' : 'Inactive' ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge bg-success-subtle text-success-emphasis border px-2 py-1">
                                <i class="bi bi-shield-check"></i> Inherited from Role: <strong><?= count($inheritedPermissions) ?></strong>
                            </span>
                            <span class="badge bg-primary-subtle text-primary-emphasis border px-2 py-1" id="userExtraGrantCount">
                                <i class="bi bi-plus-circle"></i> Extra Direct Grants: <strong><?= $extraOnlyCount ?></strong>
                            </span>
                            <?php if ($redundantCount > 0) : ?>
                                <button type="button" class="btn btn-sm btn-outline-warning text-dark" id="btnClearRedundantDirect" title="Uncheck direct grants that are already inherited from the user's role">
                                    <i class="bi bi-eraser"></i> Uncheck <?= $redundantCount ?> Redundant
                                </button>
                            <?php endif ?>
                        </div>
                    </div>
                    <div class="row g-2 small text-muted border-top pt-2 mt-1">
                        <div class="col-md-4"><strong>User ID:</strong> #<?= (int) $selectedUser->id ?></div>
                        <div class="col-md-4"><strong>Email:</strong> <?= esc($selectedEmail !== '' ? $selectedEmail : '-') ?></div>
                        <div class="col-md-4"><strong>Phone:</strong> <?= esc($selectedPhoneNo !== '' ? $selectedPhoneNo : '-') ?></div>
                    </div>
                </div>
            <?php else : ?>
                <div class="alert alert-warning">No user was selected. Return to the user list and choose the permissions action for a user.</div>
            <?php endif ?>

            <!-- Toolbar: Filter Mode + Search -->
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 p-2 bg-light border rounded">
                <div class="btn-group btn-group-sm" role="group" aria-label="Filter permissions">
                    <button type="button" class="btn btn-primary user-perm-mode active" data-mode="all">All Permissions</button>
                    <button type="button" class="btn btn-outline-primary user-perm-mode" data-mode="available">Available to Add (Not in Role)</button>
                    <button type="button" class="btn btn-outline-primary user-perm-mode" data-mode="direct">Direct Grants Only</button>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 260px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="text" id="userPermSearch" class="form-control" placeholder="Search module, label, or code...">
                    </div>
                </div>
            </div>

            <div class="small text-muted mb-3">
                <span class="badge bg-success-subtle text-success-emphasis border me-1">From Role</span> Already granted by the user's role (unchecking a box does not remove role access).
                <span class="badge bg-primary-subtle text-primary-emphasis border ms-2 me-1">Extra</span> Additional permission granted directly to this user.
            </div>

            <?php if (! empty($groupedScopes)) : ?>
                <div class="row g-3" id="userPermissionGrid">
                    <?php foreach ($groupedScopes as $scope => $scopeData) : ?>
                        <?php
                        $hasMultipleSubgroups = count($scopeData['subgroups']) > 1;
                        $scopeTotal = 0;
                        $scopeInherited = 0;
                        $scopeExtra = 0;
                        foreach ($scopeData['subgroups'] as $sg) {
                            foreach ($sg['permissions'] as $pk => $_pl) {
                                $scopeTotal++;
                                $inRole = isset($inheritedLookup[$pk]);
                                $isDir = isset($directLookup[$pk]);
                                if ($inRole) {
                                    $scopeInherited++;
                                } elseif ($isDir) {
                                    $scopeExtra++;
                                }
                            }
                        }
                        ?>
                        <div class="col-12 <?= $hasMultipleSubgroups ? 'col-xl-8' : 'col-md-6 col-xl-4' ?> user-scope-card" data-scope="<?= esc($scope, 'attr') ?>">
                            <div class="border rounded p-3 h-100 bg-white">
                                <div class="d-flex align-items-center justify-content-between gap-2 pb-2 mb-2 border-bottom">
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="fw-bold text-dark"><?= esc($scopeData['title']) ?></span>
                                        <button type="button"
                                                class="btn btn-sm p-0 border-0 text-primary permission-help"
                                                data-bs-toggle="modal"
                                                data-bs-target="#permissionHelpModal"
                                                data-scope-key="<?= esc($scope, 'attr') ?>"
                                                title="About <?= esc($scopeData['title'], 'attr') ?> permissions"
                                                aria-label="About <?= esc($scopeData['title'], 'attr') ?> permissions">
                                            <i class="bi bi-info-circle" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                    <span class="badge bg-light text-secondary border user-scope-badge">
                                        <?= $scopeInherited ?> role<?= $scopeExtra > 0 ? (' · +' . $scopeExtra . ' extra') : '' ?> / <?= $scopeTotal ?>
                                    </span>
                                </div>

                                <div class="<?= $hasMultipleSubgroups ? 'row g-2' : '' ?>">
                                    <?php foreach ($scopeData['subgroups'] as $subKey => $subgroup) : ?>
                                        <div class="<?= $hasMultipleSubgroups ? 'col-12 col-md-6' : '' ?> user-subgroup-block">
                                            <?php if ($hasMultipleSubgroups) : ?>
                                                <div class="small fw-semibold text-primary border-bottom pb-1 mb-1 mt-1"><?= esc($subgroup['title']) ?></div>
                                            <?php endif ?>
                                            <?php foreach ($subgroup['permissions'] as $permissionKey => $permissionLabel) : ?>
                                                <?php
                                                $isDirect = isset($directLookup[$permissionKey]);
                                                $isInherited = isset($inheritedLookup[$permissionKey]);
                                                ?>
                                                <div class="form-check mb-1 py-1 px-2 ps-4 rounded user-perm-item <?= $isInherited ? 'bg-light' : '' ?>"
                                                     data-inherited="<?= $isInherited ? '1' : '0' ?>"
                                                     data-search="<?= esc(strtolower($permissionLabel . ' ' . $permissionKey . ' ' . $scopeData['title'] . ' ' . $subgroup['title']), 'attr') ?>">
                                                    <input class="form-check-input user-perm-checkbox"
                                                           type="checkbox"
                                                           id="perm_<?= esc(md5($permissionKey)) ?>"
                                                           name="permissions[]"
                                                           value="<?= esc($permissionKey) ?>"
                                                           data-inherited="<?= $isInherited ? '1' : '0' ?>"
                                                           <?= $isDirect ? 'checked' : '' ?>>
                                                    <label class="form-check-label small d-block" for="perm_<?= esc(md5($permissionKey)) ?>">
                                                        <span class="<?= $isInherited ? 'text-secondary' : 'text-dark' ?>"><?= esc($permissionLabel) ?></span>
                                                        <?php if ($isInherited) : ?>
                                                            <span class="badge bg-success-subtle text-success-emphasis border ms-1" style="font-size: 10px;">From Role</span>
                                                        <?php elseif ($isDirect) : ?>
                                                            <span class="badge bg-primary-subtle text-primary-emphasis border ms-1 extra-badge" style="font-size: 10px;">Extra</span>
                                                        <?php endif ?>
                                                        <div><code class="text-muted" style="font-size: 11px;"><?= esc($permissionKey) ?></code></div>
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
                <div id="userPermEmptyState" class="alert alert-light border text-center text-muted mt-3 d-none">
                    No permissions match the current filter.
                </div>
            <?php else : ?>
                <div class="text-muted">No permissions configured.</div>
            <?php endif ?>

            <div class="mt-4 pt-3 border-top d-flex gap-2">
                <button class="btn btn-primary px-4" type="submit" <?= empty($selectedUser) ? 'disabled' : '' ?>>
                    <i class="bi bi-check2-circle"></i> Save Permissions
                </button>
                <button class="btn btn-light" type="button" onclick="load_form_div('<?= base_url('setting/admin/user-management') ?>','maindiv','User Management');">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="permissionHelpModal" tabindex="-1" aria-labelledby="permissionHelpModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="permissionHelpModalLabel">Permission Guide</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="permissionHelpSummary" class="mb-3"></p>
                <h6>Permissions in this module</h6>
                <div id="permissionHelpList" class="list-group list-group-flush"></div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var form = document.querySelector('form[action="<?= base_url('setting/admin/user-management/permissions') ?>"]');
    var activeMode = 'all';

    var moduleGuides = <?= json_encode(array_reduce(array_keys($groupedScopes), static function (array $guides, string $scopeKey) use ($groupedScopes): array {
        $scope = $groupedScopes[$scopeKey];
        $permissionRows = [];
        foreach ($scope['subgroups'] as $sg) {
            foreach ($sg['permissions'] as $permissionKey => $permissionLabel) {
                $permissionRows[] = ['key' => $permissionKey, 'label' => $permissionLabel];
            }
        }
        $guides[$scopeKey] = [
            'title'       => $scope['title'] . ' Permission Guide',
            'summary'     => $scope['help'],
            'permissions' => $permissionRows,
        ];
        return $guides;
    }, []), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    $(document).off('show.bs.modal.permissionHelp', '#permissionHelpModal').on('show.bs.modal.permissionHelp', '#permissionHelpModal', function(event) {
        var button = event.relatedTarget;
        var scopeKey = button ? button.getAttribute('data-scope-key') : '';
        var guide = moduleGuides[scopeKey];
        if (!guide) {
            return;
        }

        $('#permissionHelpModalLabel').text(guide.title);
        $('#permissionHelpSummary').text(guide.summary);
        var list = document.getElementById('permissionHelpList');
        list.replaceChildren();
        guide.permissions.forEach(function(permission) {
            var item = document.createElement('div');
            item.className = 'list-group-item px-0';
            var key = document.createElement('code');
            key.className = 'd-block mb-1';
            key.textContent = permission.key;
            var label = document.createElement('div');
            label.textContent = permission.label;
            item.append(key, label);
            list.appendChild(item);
        });
    });

    function applyUserPermFilters() {
        var q = ($('#userPermSearch').val() || '').toString().trim().toLowerCase();
        var visibleCards = 0;

        $('.user-scope-card').each(function() {
            var $card = $(this);
            var cardHasVisible = false;

            $card.find('.user-subgroup-block').each(function() {
                var $sub = $(this);
                var subHasVisible = false;

                $sub.find('.user-perm-item').each(function() {
                    var $item = $(this);
                    var $cb = $item.find('.user-perm-checkbox');
                    var isInherited = $item.attr('data-inherited') === '1';
                    var isChecked = $cb.is(':checked');
                    var text = ($item.data('search') || '').toString();

                    var matchSearch = (q === '') || (text.indexOf(q) !== -1);
                    var matchMode = true;
                    if (activeMode === 'available') {
                        matchMode = !isInherited;
                    } else if (activeMode === 'direct') {
                        matchMode = isChecked;
                    }

                    var show = matchSearch && matchMode;
                    $item.toggle(show);
                    if (show) {
                        subHasVisible = true;
                        cardHasVisible = true;
                    }
                });

                $sub.toggle(subHasVisible);
            });

            $card.toggle(cardHasVisible);
            if (cardHasVisible) {
                visibleCards++;
            }
        });

        $('#userPermEmptyState').toggleClass('d-none', visibleCards > 0);
    }

    function updateUserPermCounts() {
        var totalExtra = 0;
        $('.user-scope-card').each(function() {
            var $card = $(this);
            var total = 0;
            var roleCount = 0;
            var extraCount = 0;

            $card.find('.user-perm-checkbox').each(function() {
                total++;
                var isInherited = $(this).attr('data-inherited') === '1';
                var isChecked = $(this).is(':checked');
                if (isInherited) {
                    roleCount++;
                } else if (isChecked) {
                    extraCount++;
                    totalExtra++;
                }
            });

            var badgeText = roleCount + ' role' + (extraCount > 0 ? (' · +' + extraCount + ' extra') : '') + ' / ' + total;
            $card.find('.user-scope-badge').text(badgeText);
        });

        $('#userExtraGrantCount strong').text(totalExtra);
    }

    $(document).off('click.userPermMode', '.user-perm-mode').on('click.userPermMode', '.user-perm-mode', function() {
        activeMode = $(this).data('mode') || 'all';
        $('.user-perm-mode').removeClass('btn-primary active').addClass('btn-outline-primary');
        $(this).removeClass('btn-outline-primary').addClass('btn-primary active');
        applyUserPermFilters();
    });

    $(document).off('input.userPermSearch', '#userPermSearch').on('input.userPermSearch', '#userPermSearch', applyUserPermFilters);

    $(document).off('change.userPermCheck', '.user-perm-checkbox').on('change.userPermCheck', '.user-perm-checkbox', function() {
        updateUserPermCounts();
        if (activeMode === 'direct') {
            applyUserPermFilters();
        }
    });

    $(document).off('click.clearRedundantDirect', '#btnClearRedundantDirect').on('click.clearRedundantDirect', '#btnClearRedundantDirect', function() {
        $('.user-perm-checkbox[data-inherited="1"]').prop('checked', false);
        $(this).prop('disabled', true).text('Redundant unchecked — click Save Permissions');
        updateUserPermCounts();
        applyUserPermFilters();
    });

    if (!form || !window.jQuery) {
        return;
    }

    $(form).off('submit.userPermissions').on('submit.userPermissions', function(event) {
        event.preventDefault();

        $.post($(form).attr('action'), $(form).serialize())
            .done(function(html) {
                $('#maindiv').html(html);
                showPageNotifications(document.getElementById('maindiv'));
            })
            .fail(function(xhr) {
                notify('error', 'Additional Permissions', (xhr.responseJSON && xhr.responseJSON.error_text) || 'Request failed. Please try again.');
            });
    });
})();
</script>
