<?php
$totalCount = (int) ($total_count ?? 0);
$mappedCount = (int) ($mapped_count ?? 0);
$specialities = is_array($specialities ?? null) ? $specialities : [];
$internalPackages = is_array($internal_packages ?? null) ? $internal_packages : [];
$csrfName = csrf_token();
$csrfHash = csrf_hash();
?>

<div class="card border-0 shadow-sm" style="border-radius:10px; border:1px solid #e2e8f0 !important; border-top:3px solid #10b981 !important;">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3">
        <div>
            <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-shield-plus text-success me-2"></i>Ayushman Bharat (HBP) Treatment Master</h5>
            <small class="text-muted">Manage PMJAY treatment rates, pre-authorization flags &amp; internal IPD package mapping</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle py-2 px-2">
                <?= number_format($totalCount) ?> Treatments
            </span>
            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle py-2 px-2">
                <?= count($specialities) ?> Specialities
            </span>
            <span class="badge bg-light text-dark border py-2 px-2">
                Mapped: <?= number_format($mappedCount) ?>
            </span>
        </div>
    </div>

    <div class="card-body p-3">
        <div class="row g-2 mb-3">
            <div class="col-lg-4 col-md-6">
                <label class="form-label small fw-semibold mb-1">Speciality</label>
                <select class="form-select form-select-sm" id="admAyushSpec">
                    <option value="">All Specialities (<?= count($specialities) ?>)</option>
                    <?php foreach ($specialities as $sp) : ?>
                        <option value="<?= esc($sp['speciality_code'] ?? '') ?>">
                            <?= esc(($sp['speciality_name'] ?? '') . ' [' . ($sp['speciality_code'] ?? '') . '] (' . (int) ($sp['cnt'] ?? 0) . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <label class="form-label small fw-semibold mb-1">Mapping Status</label>
                <select class="form-select form-select-sm" id="admAyushMapFilter">
                    <option value="">All</option>
                    <option value="mapped">Mapped Only</option>
                    <option value="unmapped">Unmapped Only</option>
                </select>
            </div>
            <div class="col-lg-4 col-md-8">
                <label class="form-label small fw-semibold mb-1">Search Procedure Name / Code</label>
                <input type="text" class="form-control form-control-sm" id="admAyushQuery" placeholder="e.g. Appendicectomy, SG017B, Cataract...">
            </div>
            <div class="col-lg-2 col-md-4 d-flex align-items-end gap-1">
                <button type="button" class="btn btn-sm btn-success flex-fill" onclick="admAyushSearch()"><i class="bi bi-search me-1"></i>Search</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="admAyushReset()">Clear</button>
            </div>
        </div>

        <div id="admAyushSummary" class="small text-muted mb-2">Loading Ayushman Bharat treatment catalog...</div>

        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0" style="font-size: 13px;">
                <thead class="table-light">
                    <tr>
                        <th style="width: 110px;">Code</th>
                        <th>Procedure Name</th>
                        <th>Speciality</th>
                        <th class="text-end" style="width: 110px;">Rate (₹)</th>
                        <th style="width: 95px;">Pre-Auth</th>
                        <th>Mapped Internal Package</th>
                        <th class="text-end" style="width: 90px;">Action</th>
                    </tr>
                </thead>
                <tbody id="admAyushTbody">
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Loading...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Treatment Modal -->
<div class="modal fade" id="admAyushEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light py-2 px-3">
                <h5 class="modal-title fw-bold mb-0"><i class="bi bi-pencil-square text-success me-2"></i>Update Ayushman Treatment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" id="admAyushEditId" value="0">
                <div class="mb-3 p-2 bg-light rounded border">
                    <div class="fw-bold text-dark" id="admAyushEditTitle"></div>
                    <div class="small text-muted" id="admAyushEditMeta"></div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Package Rate (₹)</label>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="admAyushEditAmt">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Pre-Auth Required</label>
                        <select class="form-select form-select-sm" id="admAyushEditPreauth">
                            <option value="1">Yes — Pre-Auth Required</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label small fw-semibold mb-1">Mapped Internal IPD Package</label>
                        <select class="form-select form-select-sm" id="admAyushEditPkg">
                            <option value="0">-- Not Linked --</option>
                            <?php foreach ($internalPackages as $pkg) : ?>
                                <option value="<?= (int) ($pkg['id'] ?? 0) ?>">
                                    <?= esc(trim((string) ($pkg['pakage_group_name'] ?? '')) . ' | ' . trim((string) ($pkg['ipd_pakage_name'] ?? '')) . ' (₹' . number_format((float) ($pkg['Pakage_Min_Amount'] ?? 0), 0) . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-success px-3" id="btnAdmAyushSave" onclick="admAyushSaveEdit()">
                    <i class="bi bi-check2-circle me-1"></i>Save Changes
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    var admAyushSearchUrl = '<?= site_url('setting/charges/ayushman-treatments/search') ?>';
    var admAyushUpdateBase = '<?= site_url('setting/charges/ayushman-treatments/update') ?>';
    var admAyushCsrfName = '<?= esc($csrfName) ?>';
    var admAyushCsrfHash = '<?= esc($csrfHash) ?>';
    var admAyushCache = {};

    function admAyushEsc(v) {
        return String(v === null || v === undefined ? '' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function admAyushSearch() {
        var spec = $('#admAyushSpec').val() || '';
        var mapped = $('#admAyushMapFilter').val() || '';
        var q = $('#admAyushQuery').val() || '';
        $('#admAyushSummary').text('Searching...');

        $.getJSON(admAyushSearchUrl, { speciality_code: spec, mapped: mapped, q: q }, function(resp) {
            if (!resp || !resp.ok) {
                $('#admAyushSummary').text('Unable to load treatments.');
                return;
            }
            var items = resp.items || [];
            admAyushCache = {};
            $('#admAyushSummary').text('Showing ' + items.length + ' treatment(s)' + (items.length >= 200 ? ' (first 200 matches — refine search to narrow)' : '') + '.');

            if (!items.length) {
                $('#admAyushTbody').html('<tr><td colspan="7" class="text-center text-muted py-4">No matching Ayushman treatments found.</td></tr>');
                return;
            }

            var html = '';
            items.forEach(function(it) {
                admAyushCache[String(it.id)] = it;
                var rate = parseFloat(it.package_amount || 0) || 0;
                var pre = parseInt(it.preauth_required || 0, 10) === 1;
                var linked = (it.linked_package_name || '').trim();
                html += '<tr>'
                    + '<td><code class="fw-semibold">' + admAyushEsc(it.procedure_code) + '</code></td>'
                    + '<td><div class="fw-semibold text-dark">' + admAyushEsc(it.procedure_name) + '</div>'
                    + (it.procedure_type ? '<small class="text-muted">' + admAyushEsc(it.procedure_type) + '</small>' : '') + '</td>'
                    + '<td class="small">' + admAyushEsc(it.speciality_name) + ' <span class="text-muted">[' + admAyushEsc(it.speciality_code) + ']</span></td>'
                    + '<td class="text-end fw-semibold">₹' + rate.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</td>'
                    + '<td>' + (pre ? '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Required</span>' : '<span class="badge bg-light text-muted border">No</span>') + '</td>'
                    + '<td class="small">' + (linked ? '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">' + admAyushEsc(linked) + '</span>' : '<span class="text-muted">Not linked</span>') + '</td>'
                    + '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="admAyushOpenEdit(' + parseInt(it.id, 10) + ')"><i class="bi bi-pencil"></i> Edit</button></td>'
                    + '</tr>';
            });
            $('#admAyushTbody').html(html);
        }).fail(function() {
            $('#admAyushSummary').text('Request failed.');
        });
    }

    function admAyushReset() {
        $('#admAyushSpec').val('');
        $('#admAyushMapFilter').val('');
        $('#admAyushQuery').val('');
        admAyushSearch();
    }

    function admAyushOpenEdit(id) {
        var it = admAyushCache[String(id)];
        if (!it) return;
        $('#admAyushEditId').val(it.id);
        $('#admAyushEditTitle').text('[' + (it.procedure_code || '') + '] ' + (it.procedure_name || ''));
        $('#admAyushEditMeta').text((it.speciality_name || '') + ' (' + (it.speciality_code || '') + ')');
        $('#admAyushEditAmt').val(parseFloat(it.package_amount || 0).toFixed(2));
        $('#admAyushEditPreauth').val(parseInt(it.preauth_required || 0, 10) === 1 ? '1' : '0');
        $('#admAyushEditPkg').val(parseInt(it.linked_package_id || 0, 10));

        var mEl = document.getElementById('admAyushEditModal');
        if (mEl && window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(mEl).show();
        }
    }

    function admAyushSaveEdit() {
        var id = parseInt($('#admAyushEditId').val() || '0', 10);
        if (!id) return;
        var btn = document.getElementById('btnAdmAyushSave');
        if (btn) btn.disabled = true;

        var payload = {};
        payload[admAyushCsrfName] = admAyushCsrfHash;
        payload.package_amount = $('#admAyushEditAmt').val();
        payload.preauth_required = $('#admAyushEditPreauth').val();
        payload.linked_package_id = $('#admAyushEditPkg').val();

        $.post(admAyushUpdateBase + '/' + id, payload, function(resp) {
            if (resp && resp.csrfHash) admAyushCsrfHash = resp.csrfHash;
            if (resp && resp.ok) {
                var mEl = document.getElementById('admAyushEditModal');
                if (mEl && window.bootstrap && window.bootstrap.Modal) {
                    var inst = window.bootstrap.Modal.getInstance(mEl);
                    if (inst) inst.hide();
                }
                admAyushSearch();
                return;
            }
            alert((resp && resp.error) ? resp.error : 'Unable to save.');
        }, 'json').fail(function() {
            alert('Unable to save changes.');
        }).always(function() {
            if (btn) btn.disabled = false;
        });
    }

    $('#admAyushQuery').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            admAyushSearch();
        }
    });
    $('#admAyushSpec, #admAyushMapFilter').on('change', admAyushSearch);

    admAyushSearch();
</script>
