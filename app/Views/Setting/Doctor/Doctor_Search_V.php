<?php
$doctors = $data ?? [];
$totalDoctors = count($doctors);
$linkedCount = 0;
foreach ($doctors as $d) {
    if (! empty($d->linked_username)) {
        $linkedCount++;
    }
}
$unlinkedCount = $totalDoctors - $linkedCount;
?>
<div id="doctorMasterContainer">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2 border-bottom">
            <div>
                <h4 class="card-title mb-0 fw-bold text-dark">
                    <i class="bi bi-heart-pulse text-primary me-1"></i> Doctor Master
                </h4>
                <div class="text-muted small">Manage hospital doctors, specialities, consultation fees, and mobile app access</div>
            </div>
            <div class="card-tools ms-auto d-flex gap-2 flex-wrap">
                <button onclick="load_form_div('<?= base_url('setting/admin/doctor/specs') ?>','maindiv','Specialities');" type="button" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-journal-medical me-1"></i> Manage Specialities
                </button>
                <button onclick="load_form_div('<?= base_url('setting/admin/doctor/ipd-fee-types') ?>','maindiv','IPD Fee Types');" type="button" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-cash-coin me-1"></i> Manage IPD Fee Types
                </button>
                <button onclick="load_form_div('<?= base_url('setting/admin/doctor/new') ?>','maindiv','Add Doctor');" type="button" class="btn btn-primary btn-sm">
                    <i class="bi bi-person-plus-fill me-1"></i> Add New Doctor
                </button>
            </div>
        </div>

        <div class="card-body p-3">
            <!-- Summary Badges & Filter Bar -->
            <div class="row g-2 mb-3 align-items-end bg-light p-2 rounded border">
                <div class="col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1" for="doc_filter_search">Search Doctor</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="doc_filter_search" class="form-control" placeholder="Search by name, phone, email, device code...">
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1" for="doc_filter_account">User Account Status</label>
                    <select id="doc_filter_account" class="form-select form-select-sm">
                        <option value="">All Doctors (<?= $totalDoctors ?>)</option>
                        <option value="linked">Linked Accounts (<?= $linkedCount ?>)</option>
                        <option value="unlinked">Not Linked (<?= $unlinkedCount ?>)</option>
                    </select>
                </div>
                <div class="col-md-2 col-sm-6">
                    <button type="button" class="btn btn-outline-secondary btn-sm w-100" id="doc_filter_reset">
                        <i class="bi bi-x-circle me-1"></i> Reset
                    </button>
                </div>
                <div class="col-md-3 col-sm-6 d-flex justify-content-md-end align-items-center gap-2 flex-wrap">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                        Total: <span id="doc_visible_count"><?= $totalDoctors ?></span>
                    </span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                        Linked: <?= $linkedCount ?>
                    </span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tbl_doctor_master">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 48px;">#</th>
                            <th>Doctor</th>
                            <th>Contact Details</th>
                            <th style="width: 170px;">Device Code</th>
                            <th style="width: 155px;">User Account</th>
                            <th style="width: 195px;" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (! empty($doctors)) : ?>
                            <?php foreach ($doctors as $index => $row) : ?>
                                <?php
                                $fullName = trim(($row->p_title ?? '') . ' ' . ($row->p_fname ?? ''));
                                $rawName = trim((string) ($row->p_fname ?? ''));
                                $initial = strtoupper(substr($rawName !== '' ? $rawName : ($fullName !== '' ? $fullName : 'D'), 0, 1));
                                $phone = trim((string) ($row->mphone1 ?? ''));
                                if ($phone === '0') {
                                    $phone = '';
                                }
                                $email = trim((string) ($row->email1 ?? ''));
                                $docSign = trim((string) ($row->doc_sign ?? ''));
                                $deviceCode = trim((string) ($row->device_code ?? ''));
                                $isLinked = ! empty($row->linked_username);
                                ?>
                                <tr class="doc-master-row"
                                    data-search="<?= esc(strtolower($fullName . ' ' . $phone . ' ' . $email . ' ' . $deviceCode . ' ' . $docSign), 'attr') ?>"
                                    data-account="<?= $isLinked ? 'linked' : 'unlinked' ?>">
                                    <td class="text-muted small"><?= $index + 1 ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="d-flex align-items-center justify-content-center fw-bold bg-primary-subtle text-primary rounded-circle flex-shrink-0 border border-primary-subtle" style="width: 36px; height: 36px; font-size: 14px;">
                                                <?= esc($initial) ?>
                                            </div>
                                            <div>
                                                <div class="fw-semibold text-dark"><?= esc($fullName) ?></div>
                                                <?php if ($docSign !== '') : ?>
                                                    <div class="text-muted small text-truncate" style="max-width: 280px;" title="<?= esc($docSign, 'attr') ?>">
                                                        <?= esc($docSign) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small">
                                            <?php if ($phone !== '') : ?>
                                                <div class="text-dark">
                                                    <i class="bi bi-telephone text-muted me-1"></i><?= esc($phone) ?>
                                                </div>
                                            <?php else : ?>
                                                <div class="text-muted fst-italic">
                                                    <i class="bi bi-telephone text-muted me-1"></i>No phone
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($email !== '') : ?>
                                                <div class="text-muted">
                                                    <i class="bi bi-envelope text-muted me-1"></i><?= esc($email) ?>
                                                </div>
                                            <?php else : ?>
                                                <div class="text-muted fst-italic">
                                                    <i class="bi bi-envelope text-muted me-1"></i>No email
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <span class="badge bg-warning-subtle text-dark border border-warning font-monospace px-2 py-1" style="font-size: 13px;">
                                                <i class="bi bi-shield-lock me-1 text-warning-emphasis"></i><?= esc($deviceCode !== '' ? $deviceCode : '-') ?>
                                            </span>
                                            <?php if ($deviceCode !== '') : ?>
                                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-1 btn-copy-code" data-code="<?= esc($deviceCode, 'attr') ?>" title="Copy Device Code">
                                                    <i class="bi bi-clipboard" style="font-size: 12px;"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($isLinked) : ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" title="Linked User Account">
                                                <i class="bi bi-person-check-fill me-1"></i><?= esc($row->linked_username) ?>
                                            </span>
                                        <?php else : ?>
                                            <button type="button" onclick="load_form_div('<?= base_url('setting/admin/user-management/new?doctor_id=' . (int) $row->id) ?>','maindiv','Create User');" class="btn btn-outline-secondary btn-sm py-1 px-2" style="font-size: 12px;">
                                                <i class="bi bi-person-plus me-1"></i>Link User
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-outline-dark btn-sm me-1 btn-qr-doctor"
                                                data-id="<?= (int) $row->id ?>"
                                                data-name="<?= esc($fullName, 'attr') ?>"
                                                data-device="<?= esc($deviceCode, 'attr') ?>"
                                                title="DoctorCare Mobile App Access">
                                            <i class="bi bi-qr-code me-1"></i>App Access
                                        </button>
                                        <button onclick="load_form_div('<?= base_url('setting/admin/doctor/' . (int) $row->id) ?>','maindiv','<?= esc($fullName, 'js') ?>');" type="button" class="btn btn-success btn-sm">
                                            <i class="bi bi-pencil-square me-1"></i>Edit
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="bi bi-people fs-3 d-block mb-1 opacity-50"></i>
                                    No doctors found.
                                </td>
                            </tr>
                        <?php endif ?>
                        <tr id="doc_no_match_row" class="d-none">
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="bi bi-search fs-4 d-block mb-1 opacity-50"></i>
                                No doctors match your current filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal for Doctor App Pairing & QR Code -->
<div class="modal fade" id="doctorQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center shadow-lg border-0">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title fs-6 mb-0" id="docQrModalTitle"><i class="bi bi-phone me-1"></i> DoctorCare Mobile App Access</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-3">
                <h6 class="fw-bold mb-1 text-dark" id="qr_doc_name">Doctor Name</h6>
                <div class="mb-3">
                    <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-shield-check me-1"></i>Device Auth Secured</span>
                </div>

                <div class="p-2 border rounded d-inline-block bg-white shadow-sm mb-3">
                    <img id="qr_doc_code_img" src="" alt="Doctor App QR Code" style="width: 170px; height: 170px;" />
                </div>

                <div class="card bg-light border-0 text-start mx-auto p-3 mb-2" style="max-width: 340px;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted">Doctor ID / Code:</small>
                        <span class="fw-bold font-monospace text-primary" id="qr_card_doc_id">-</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted">Device Security Code:</small>
                        <span class="badge bg-warning text-dark font-monospace fs-6 px-2 py-1" id="qr_card_doc_device">-</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted">App Security PIN:</small>
                        <span class="small text-secondary fst-italic">Configured in Master</span>
                    </div>
                </div>

                <p class="small text-muted mb-0" style="font-size: 11px;">
                    <i class="bi bi-info-circle me-1"></i> Scan to open the app on mobile, then enter the <strong>Doctor ID</strong>, <strong>Device Security Code</strong>, and <strong>PIN</strong> to pair this phone.
                </p>
            </div>
            <div class="modal-footer bg-light py-2 justify-content-center">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var container = document.getElementById('doctorMasterContainer');
    if (!container) {
        return;
    }

    var doctorAppBaseUrl = '<?= base_url('app/doctor') ?>';

    // Real-time search and account filter
    var searchInput = document.getElementById('doc_filter_search');
    var accountSelect = document.getElementById('doc_filter_account');
    var resetBtn = document.getElementById('doc_filter_reset');
    var visibleCountEl = document.getElementById('doc_visible_count');
    var noMatchRow = document.getElementById('doc_no_match_row');

    function applyDoctorFilter() {
        var term = (searchInput ? searchInput.value : '').trim().toLowerCase();
        var accountFilter = accountSelect ? accountSelect.value : '';
        var rows = container.querySelectorAll('tr.doc-master-row');
        var visible = 0;

        rows.forEach(function(row) {
            var searchText = row.getAttribute('data-search') || '';
            var accountType = row.getAttribute('data-account') || '';
            var matchesTerm = !term || searchText.indexOf(term) !== -1;
            var matchesAccount = !accountFilter || accountType === accountFilter;

            if (matchesTerm && matchesAccount) {
                row.classList.remove('d-none');
                visible++;
            } else {
                row.classList.add('d-none');
            }
        });

        if (visibleCountEl) {
            visibleCountEl.textContent = visible;
        }
        if (noMatchRow) {
            noMatchRow.classList.toggle('d-none', visible > 0 || rows.length === 0);
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyDoctorFilter);
    }
    if (accountSelect) {
        accountSelect.addEventListener('change', applyDoctorFilter);
    }
    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            if (searchInput) searchInput.value = '';
            if (accountSelect) accountSelect.value = '';
            applyDoctorFilter();
        });
    }

    // Scoped click handler (avoids duplicate listeners across AJAX reloads)
    container.addEventListener('click', function(e) {
        var qrBtn = e.target.closest('.btn-qr-doctor');
        if (qrBtn) {
            var docId = qrBtn.getAttribute('data-id') || '0';
            var name = qrBtn.getAttribute('data-name') || '';
            var deviceCode = qrBtn.getAttribute('data-device') || '';

            var qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(doctorAppBaseUrl);

            document.getElementById('qr_doc_name').textContent = name;
            document.getElementById('qr_card_doc_id').textContent = 'DOC-' + docId;
            document.getElementById('qr_card_doc_device').textContent = deviceCode || 'N/A';
            document.getElementById('qr_doc_code_img').src = qrApiUrl;

            var modalEl = document.getElementById('doctorQrModal');
            if (modalEl) {
                if (modalEl.parentElement !== document.body) {
                    document.body.appendChild(modalEl);
                }
                if (window.bootstrap && window.bootstrap.Modal) {
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                } else if (typeof $ !== 'undefined' && $.fn && $.fn.modal) {
                    $(modalEl).modal('show');
                }
            }
            return;
        }

        var copyBtn = e.target.closest('.btn-copy-code');
        if (copyBtn) {
            var code = copyBtn.getAttribute('data-code') || '';
            if (code) {
                var showCopiedState = function() {
                    var icon = copyBtn.querySelector('i');
                    if (icon) {
                        icon.className = 'bi bi-check-lg text-success';
                        setTimeout(function() {
                            icon.className = 'bi bi-clipboard';
                        }, 1500);
                    }
                    if (typeof notify === 'function') {
                        notify('success', 'Copied', 'Device Security Code copied: ' + code);
                    }
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(code).then(showCopiedState).catch(function() {
                        prompt('Copy Device Security Code:', code);
                    });
                } else {
                    prompt('Copy Device Security Code:', code);
                }
            }
        }
    });
})();
</script>
