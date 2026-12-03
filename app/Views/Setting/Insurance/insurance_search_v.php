<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h3 class="card-title mb-0">Insurance Company</h3>
        <div class="card-tools ms-auto d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-success" id="btnOpenNhcxPayerSync">
                <i class="bi bi-cloud-download me-1"></i>Sync NHCX Payers / TPAs
            </button>
            <button onclick="load_form_div('<?= base_url('setting/admin/insurance/new') ?>','maindiv','Insurance - New TPA');" type="button" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i>
                Add New
            </button>
        </div>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <div class="table-responsive">
            <table class="table table-striped datatable">
                <thead>
                    <tr>
                        <th>Company Name</th>
                        <th>Contact Number</th>
                        <th>OPD Fee</th>
                        <th>Active</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (! empty($data)) : ?>
                        <?php foreach ($data as $row) : ?>
                            <?php
                                $nhcxMapped  = ! empty($row->nhcx_enabled) || ! empty($row->nhcx_payer_id);
                                $nhcxScheme  = trim((string) ($row->nhcx_scheme_code ?? ''));
                                $nhcxPayerId = trim((string) ($row->nhcx_payer_id ?? ''));
                            ?>
                            <tr>
                                <td>
                                    <?= esc($row->ins_company_name ?? '') ?>
                                    <?php if ($nhcxMapped) : ?>
                                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle ms-1"
                                              <?php if ($nhcxPayerId !== '') : ?>title="NHCX Payer ID: <?= esc($nhcxPayerId) ?>"<?php endif ?>>
                                            <i class="bi bi-shield-check me-1"></i>NHCX<?= $nhcxScheme !== '' ? ': ' . esc($nhcxScheme) : '' ?>
                                        </span>
                                    <?php endif ?>
                                </td>
                                <td><?= esc($row->ins_contact_number ?? '') ?></td>
                                <td><?= esc($row->opd_fee ?? '') ?></td>
                                <td><?= esc($row->activestatus ?? '') ?></td>
                                <td>
                                    <button onclick="load_form_div('<?= base_url('setting/admin/insurance/' . $row->id) ?>','maindiv','Insurance: <?= esc($row->ins_company_name ?? '') ?>');" type="button" class="btn btn-primary btn-sm">Edit</button>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">No insurance companies found.</td>
                        </tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Sync NHCX Payers / TPAs Modal -->
<div class="modal fade" id="nhcxPayerSyncModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white py-2 px-3 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="modal-title mb-0 fs-6 fw-bold">
                        <i class="bi bi-cloud-download me-2"></i>Sync NHCX Payers / TPAs from ABDM Bridge
                    </h5>
                    <div class="small opacity-75">Map Bridge NHCX payers to your existing HMIS Insurance Master records or import new ones.</div>
                </div>
                <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div id="nhcxSyncAlert" class="alert d-none py-2 px-3 small mb-3"></div>

                <!-- Filter bar -->
                <div class="row g-2 align-items-end mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Search Payer / TPA / Code</label>
                        <input type="text" class="form-control form-control-sm" id="nhcxSyncSearch" placeholder="Type name, short name, state, or @hcx ID...">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Scheme</label>
                        <select class="form-select form-select-sm" id="nhcxSyncScheme">
                            <option value="ALL">All Schemes</option>
                            <option value="PMJAY">PMJAY</option>
                            <option value="PRIVATE">PRIVATE</option>
                            <option value="CGHS">CGHS</option>
                            <option value="ECHS">ECHS</option>
                            <option value="STATE">STATE</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Mapping State</label>
                        <select class="form-select form-select-sm" id="nhcxSyncMapFilter">
                            <option value="all">All Payers</option>
                            <option value="mapped">Mapped Only</option>
                            <option value="unmapped">Unmapped Only</option>
                        </select>
                    </div>
                    <div class="col-md-4 text-md-end d-flex align-items-center justify-content-md-end gap-2">
                        <span class="badge bg-light text-dark border" id="nhcxSyncCountBadge">0 payers</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="nhcxSyncBtnReload">
                            <i class="bi bi-arrow-clockwise me-1"></i>Refresh from Bridge
                        </button>
                    </div>
                </div>

                <!-- Payers Table -->
                <div class="table-responsive" style="max-height: 60vh;">
                    <table class="table table-sm table-bordered table-hover align-middle mb-0" style="font-size: 12.5px;">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th style="width: 28%;">NHCX Payer / TPA</th>
                                <th style="width: 11%;">Scheme / Type</th>
                                <th style="width: 18%;">NHCX Payer ID</th>
                                <th style="width: 43%;">HMIS Insurance Master Mapping</th>
                            </tr>
                        </thead>
                        <tbody id="nhcxSyncTableBody">
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Click Sync to load payers from ABDM Bridge...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 d-flex justify-content-between align-items-center">
                <div class="small text-muted" id="nhcxSyncUpdatedAt"></div>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var PAYERS_URL = '<?= esc(base_url('nhcx/api/payers'), 'js') ?>';
    var MAP_URL    = '<?= esc(base_url('nhcx/api/insurance-masters/map'), 'js') ?>';
    var IMPORT_URL = '<?= esc(base_url('nhcx/api/insurance-masters/import'), 'js') ?>';
    var LIST_URL   = '<?= esc(base_url('setting/admin/insurance'), 'js') ?>';
    var CSRF_NAME  = '<?= esc(csrf_token(), 'js') ?>';

    var syncState = {
        payers: [],
        hmisMasters: [],
        mappedByPayerId: {},
        dirty: false
    };
    var modalInst = null;

    function esc(s) {
        if (s === null || s === undefined) return '';
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function getCsrfToken() {
        if (window.CSRF_GUARD && typeof window.CSRF_GUARD.getToken === 'function') {
            return window.CSRF_GUARD.getToken();
        }
        var el = document.querySelector('input[name="' + CSRF_NAME + '"]');
        return el ? el.value : '';
    }

    function syncCsrf(res, data) {
        var next = (res && res.headers && res.headers.get('X-CSRF-TOKEN')) || (data && (data.csrf_hash || data.csrfHash)) || '';
        if (!next) return;
        document.querySelectorAll('input[name="' + CSRF_NAME + '"]').forEach(function (el) { el.value = next; });
        if (typeof window.updateCsrfToken === 'function') {
            window.updateCsrfToken(next);
        } else if (window.CSRF_GUARD && typeof window.CSRF_GUARD.setToken === 'function') {
            window.CSRF_GUARD.setToken(next);
        }
    }

    function showAlert(msg, type) {
        var el = document.getElementById('nhcxSyncAlert');
        if (!el) return;
        if (!msg) {
            el.classList.add('d-none');
            return;
        }
        el.className = 'alert alert-' + (type || 'info') + ' py-2 px-3 small mb-3';
        el.textContent = msg;
        el.classList.remove('d-none');
    }

    function suggestBestMasterId(payer) {
        var pName = String(payer.payer_name || '').toLowerCase();
        var pShort = String(payer.short_name || '').toLowerCase();
        var tokens = pName.replace(/[^a-z0-9 ]/g, ' ').split(/\s+/).filter(function (t) {
            return t.length >= 3 && ['ltd', 'pvt', 'limited', 'private', 'insurance', 'general', 'health', 'company', 'india', 'tpa', 'services', 'care', 'payer'].indexOf(t) === -1;
        });

        for (var i = 0; i < syncState.hmisMasters.length; i++) {
            var m = syncState.hmisMasters[i];
            var mName = String(m.ins_company_name || '').toLowerCase();
            var mShort = String(m.short_name || '').toLowerCase();
            if (pShort.length >= 3 && (mShort === pShort || mName.indexOf(pShort) !== -1)) {
                return m.id;
            }
            for (var j = 0; j < tokens.length; j++) {
                if (mName.indexOf(tokens[j]) !== -1) {
                    return m.id;
                }
            }
        }
        return '';
    }

    function buildMasterOptions(selectedId) {
        var html = '<option value="">-- Select HMIS Insurance Master --</option>';
        for (var i = 0; i < syncState.hmisMasters.length; i++) {
            var m = syncState.hmisMasters[i];
            var sel = String(m.id) === String(selectedId) ? ' selected' : '';
            html += '<option value="' + esc(m.id) + '"' + sel + '>' + esc(m.ins_company_name) + (m.short_name ? ' (' + esc(m.short_name) + ')' : '') + '</option>';
        }
        return html;
    }

    function renderTable() {
        var tbody = document.getElementById('nhcxSyncTableBody');
        var q = String((document.getElementById('nhcxSyncSearch') || {}).value || '').trim().toLowerCase();
        var scheme = String((document.getElementById('nhcxSyncScheme') || {}).value || 'ALL').toUpperCase();
        var mapFilter = String((document.getElementById('nhcxSyncMapFilter') || {}).value || 'all');

        var filtered = syncState.payers.filter(function (p) {
            var pScheme = String(p.scheme_code || '').toUpperCase();
            if (scheme !== 'ALL' && pScheme !== scheme) return false;

            var pidKey = String(p.payer_id || '').toLowerCase();
            var isMapped = !!syncState.mappedByPayerId[pidKey];
            if (mapFilter === 'mapped' && !isMapped) return false;
            if (mapFilter === 'unmapped' && isMapped) return false;

            if (q !== '') {
                var hay = [p.payer_name, p.short_name, p.payer_id, p.processing_id, p.state_code, p.payer_type].join(' ').toLowerCase();
                if (hay.indexOf(q) === -1) return false;
            }
            return true;
        });

        var countBadge = document.getElementById('nhcxSyncCountBadge');
        if (countBadge) {
            countBadge.textContent = filtered.length + ' of ' + syncState.payers.length + ' payers';
        }

        if (filtered.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">No matching NHCX payers found.</td></tr>';
            return;
        }

        // Render up to 120 rows at a time for instant responsiveness
        var visible = filtered.slice(0, 120);
        var html = visible.map(function (p) {
            var pidKey = String(p.payer_id || '').toLowerCase();
            var mapped = syncState.mappedByPayerId[pidKey] || null;
            var schemeCls = String(p.scheme_code || '').toUpperCase() === 'PMJAY'
                ? 'bg-success-subtle text-success border border-success-subtle'
                : 'bg-primary-subtle text-primary border border-primary-subtle';

            var mappingHtml = '';
            if (mapped) {
                mappingHtml =
                    '<div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">' +
                        '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle py-1 px-2">' +
                            '<i class="bi bi-check-circle-fill me-1"></i>Mapped &rarr; ' + esc(mapped.ins_company_name) +
                        '</span>' +
                        '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 nhcx-btn-remap" data-pid="' + esc(p.payer_id) + '" style="font-size:11px;">Change</button>' +
                    '</div>';
            } else {
                var suggested = suggestBestMasterId(p);
                mappingHtml =
                    '<div class="d-flex align-items-center gap-1 flex-wrap">' +
                        '<select class="form-select form-select-sm nhcx-sync-select" style="flex:1 1 180px; font-size:12px;">' +
                            buildMasterOptions(suggested) +
                        '</select>' +
                        '<button type="button" class="btn btn-primary btn-sm py-1 px-2 nhcx-btn-map" data-pid="' + esc(p.payer_id) + '" title="Map to selected HMIS Insurance Master">Map</button>' +
                        '<button type="button" class="btn btn-outline-success btn-sm py-1 px-2 nhcx-btn-import" data-pid="' + esc(p.payer_id) + '" title="Create new record in HMIS Insurance Master">+ Import</button>' +
                    '</div>';
            }

            return '<tr data-payer-id="' + esc(p.payer_id) + '">' +
                '<td>' +
                    '<div class="fw-semibold text-dark">' + esc(p.payer_name || '') + '</div>' +
                    '<div class="text-muted" style="font-size:11px;">' +
                        (p.short_name ? '<span class="me-2">' + esc(p.short_name) + '</span>' : '') +
                        (p.state_code ? '<span><i class="bi bi-geo-alt"></i> ' + esc(p.state_code) + '</span>' : '') +
                    '</div>' +
                '</td>' +
                '<td>' +
                    '<span class="badge ' + schemeCls + '">' + esc(p.scheme_code || 'PRIVATE') + '</span>' +
                    (p.payer_type ? '<div class="text-muted mt-1" style="font-size:10.5px;">' + esc(p.payer_type) + '</div>' : '') +
                '</td>' +
                '<td><code class="small">' + esc(p.payer_id || '') + '</code></td>' +
                '<td>' + mappingHtml + '</td>' +
            '</tr>';
        }).join('');

        if (filtered.length > 120) {
            html += '<tr><td colspan="4" class="text-center text-muted small py-2">Showing first 120 of ' + filtered.length + ' matches — refine your search above to narrow results.</td></tr>';
        }

        tbody.innerHTML = html;
    }

    function findPayerById(pid) {
        for (var i = 0; i < syncState.payers.length; i++) {
            if (String(syncState.payers[i].payer_id) === String(pid)) return syncState.payers[i];
        }
        return null;
    }

    async function loadPayers() {
        var tbody = document.getElementById('nhcxSyncTableBody');
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm text-success me-2"></span>Fetching NHCX Payers / TPAs from ABDM Bridge...</td></tr>';
        showAlert('');

        try {
            var res = await fetch(PAYERS_URL + '?scheme=ALL&active_only=1', {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            var data = await res.json();
            syncCsrf(res, data);
            if (!res.ok || data.status === 'error') {
                throw new Error((data && data.message) || ('HTTP ' + res.status));
            }
            syncState.payers = Array.isArray(data.payers) ? data.payers : [];
            syncState.hmisMasters = Array.isArray(data.insurance_masters) ? data.insurance_masters : [];
            syncState.mappedByPayerId = data.mapped_by_payer_id || {};

            var updEl = document.getElementById('nhcxSyncUpdatedAt');
            if (updEl) {
                updEl.textContent = data.updated_at ? ('Bridge registry updated: ' + data.updated_at) : '';
            }
            renderTable();
        } catch (err) {
            showAlert('Failed to load payers from ABDM Bridge: ' + (err.message || 'Unknown error'), 'danger');
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-danger py-4">Unable to load payers.</td></tr>';
        }
    }

    async function handleMap(payer, insuranceId, btn) {
        if (!insuranceId) {
            showAlert('Please select an HMIS Insurance Master record first, or click + Import.', 'warning');
            return;
        }
        btn.disabled = true;
        showAlert('');
        try {
            var res = await fetch(MAP_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken()
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    insurance_id: Number(insuranceId),
                    nhcx_payer_id: payer.payer_id,
                    nhcx_processing_id: payer.processing_id || payer.payer_id,
                    nhcx_scheme_code: payer.scheme_code || 'PRIVATE',
                    nhcx_payer_name: payer.payer_name || ''
                })
            });
            var data = await res.json();
            syncCsrf(res, data);
            if (!res.ok || data.status === 'error') {
                throw new Error((data && data.message) || ('HTTP ' + res.status));
            }
            var ins = data.insurance || {};
            syncState.mappedByPayerId[String(payer.payer_id).toLowerCase()] = {
                id: ins.id || insuranceId,
                ins_company_name: ins.ins_company_name || 'Mapped',
                short_name: ins.short_name || ''
            };
            syncState.dirty = true;
            showAlert('Mapped "' + payer.payer_name + '" (' + payer.payer_id + ') to "' + (ins.ins_company_name || 'HMIS Insurance Master') + '".', 'success');
            renderTable();
        } catch (err) {
            showAlert('Mapping failed: ' + (err.message || 'Unknown error'), 'danger');
            btn.disabled = false;
        }
    }

    async function handleImport(payer, btn) {
        btn.disabled = true;
        showAlert('');
        try {
            var res = await fetch(IMPORT_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken()
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    payer_id: payer.payer_id,
                    processing_id: payer.processing_id || payer.payer_id,
                    payer_name: payer.payer_name,
                    short_name: payer.short_name || '',
                    scheme_code: payer.scheme_code || 'PRIVATE'
                })
            });
            var data = await res.json();
            syncCsrf(res, data);
            if (!res.ok || data.status === 'error') {
                throw new Error((data && data.message) || ('HTTP ' + res.status));
            }
            var ins = data.insurance || {};
            if (ins.id) {
                syncState.hmisMasters.push(ins);
            }
            syncState.mappedByPayerId[String(payer.payer_id).toLowerCase()] = {
                id: ins.id || 0,
                ins_company_name: ins.ins_company_name || payer.payer_name,
                short_name: ins.short_name || payer.short_name || ''
            };
            syncState.dirty = true;
            showAlert('Imported "' + (ins.ins_company_name || payer.payer_name) + '" into HMIS Insurance Master.', 'success');
            renderTable();
        } catch (err) {
            showAlert('Import failed: ' + (err.message || 'Unknown error'), 'danger');
            btn.disabled = false;
        }
    }

    var openBtn = document.getElementById('btnOpenNhcxPayerSync');
    var modalEl = document.getElementById('nhcxPayerSyncModal');
    if (openBtn && modalEl) {
        openBtn.addEventListener('click', function () {
            if (!modalInst && window.bootstrap && window.bootstrap.Modal) {
                modalInst = new window.bootstrap.Modal(modalEl);
            }
            if (modalInst) modalInst.show();
            loadPayers();
        });

        modalEl.addEventListener('hidden.bs.modal', function () {
            if (syncState.dirty && typeof window.load_form_div === 'function') {
                syncState.dirty = false;
                window.load_form_div(LIST_URL, 'maindiv', 'Insurance Company');
            }
        });
    }

    var reloadBtn = document.getElementById('nhcxSyncBtnReload');
    if (reloadBtn) reloadBtn.addEventListener('click', loadPayers);

    ['nhcxSyncSearch', 'nhcxSyncScheme', 'nhcxSyncMapFilter'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) {
            el.addEventListener(id === 'nhcxSyncSearch' ? 'input' : 'change', renderTable);
        }
    });

    var tbody = document.getElementById('nhcxSyncTableBody');
    if (tbody) {
        tbody.addEventListener('click', function (e) {
            var mapBtn = e.target.closest('.nhcx-btn-map');
            if (mapBtn) {
                var pid = mapBtn.getAttribute('data-pid');
                var tr = mapBtn.closest('tr');
                var sel = tr ? tr.querySelector('.nhcx-sync-select') : null;
                var payer = findPayerById(pid);
                if (payer) handleMap(payer, sel ? sel.value : '', mapBtn);
                return;
            }
            var impBtn = e.target.closest('.nhcx-btn-import');
            if (impBtn) {
                var pid2 = impBtn.getAttribute('data-pid');
                var payer2 = findPayerById(pid2);
                if (payer2) handleImport(payer2, impBtn);
                return;
            }
            var remapBtn = e.target.closest('.nhcx-btn-remap');
            if (remapBtn) {
                var pid3 = remapBtn.getAttribute('data-pid');
                delete syncState.mappedByPayerId[String(pid3).toLowerCase()];
                renderTable();
            }
        });
    }
})();
</script>
