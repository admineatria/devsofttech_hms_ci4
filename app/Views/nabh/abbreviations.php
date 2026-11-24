<?php
$rows = $rows ?? [];
$approvedCount = (int) ($approved_count ?? 0);
$doNotUseCount = (int) ($do_not_use_count ?? 0);
?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
        <div>
            <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-spellcheck me-2"></i>Approved Abbreviations &amp; Error-Prone Guard (NABH IMS.2e)</h5>
            <div class="small text-muted">Hospital-approved standardized abbreviations, ISMP/NABH Do-Not-Use list &amp; live prescription/treatment safety guard</div>
        </div>
        <div class="d-flex gap-2 small">
            <span class="badge bg-success">Approved: <?= $approvedCount ?></span>
            <span class="badge bg-danger">Do-Not-Use: <?= $doNotUseCount ?></span>
            <button type="button" class="btn btn-outline-secondary btn-sm py-0" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print List</button>
        </div>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>

        <!-- Live Prescription / Order Error-Prone Abbreviation Tester -->
        <div class="alert alert-light border border-warning mb-3 py-2 px-3">
            <div class="fw-bold small text-dark mb-1"><i class="bi bi-shield-check text-warning me-1"></i>Live IMS.2e Error-Prone Guard (Active across OPD/IPD Prescription &amp; Treatment inputs)</div>
            <input type="text" class="form-control form-control-sm" id="nabh_abbr_live_test" data-nabh-abbr-guard="1"
                   placeholder="Try typing: Inj Insulin 10U SC QD, Morphine MS .5 mg, Tab Paracetamol 5.0 mg...">
            <div class="small text-muted mt-1">Automatically warns clinicians in real time whenever <code>U</code>, <code>IU</code>, <code>QD</code>, <code>QOD</code>, <code>MS</code>, <code>MSO4</code>, <code>MgSO4</code>, trailing zeros (<code>5.0</code>), or naked decimals (<code>.5</code>) are entered.</div>
        </div>

        <!-- Add / Edit Form -->
        <div class="border rounded p-3 bg-light mb-3">
            <h6 class="fw-bold small text-uppercase text-muted mb-2">Add / Update Abbreviation</h6>
            <input type="hidden" id="ab_id" value="0">
            <div class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small mb-1">Abbreviation *</label>
                    <input type="text" class="form-control form-control-sm" id="ab_abbr" placeholder="e.g. TDS / U">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Full Form / Risk *</label>
                    <input type="text" class="form-control form-control-sm" id="ab_full" placeholder="Meaning or confusion risk">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Category</label>
                    <select class="form-select form-select-sm" id="ab_cat">
                        <option value="approved">Approved</option>
                        <option value="do_not_use">Do-Not-Use (Error-Prone)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Department</label>
                    <input type="text" class="form-control form-control-sm" id="ab_dept" value="Clinical">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Safe Alternative</label>
                    <input type="text" class="form-control form-control-sm" id="ab_safe" placeholder="Write in full...">
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="button" class="btn btn-primary btn-sm w-100" id="btn_ab_save">Save</button>
                </div>
            </div>
            <div id="ab_msg" class="small mt-2"></div>
        </div>

        <!-- Filters -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="input-group input-group-sm" style="max-width:280px;">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" id="ab_search" placeholder="Search abbreviation or meaning...">
            </div>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary active ab-cat-filter" data-cat="all">All</button>
                <button type="button" class="btn btn-outline-danger ab-cat-filter" data-cat="do_not_use">Do-Not-Use (<?= $doNotUseCount ?>)</button>
                <button type="button" class="btn btn-outline-success ab-cat-filter" data-cat="approved">Approved (<?= $approvedCount ?>)</button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover align-middle small">
                <thead class="table-light">
                    <tr>
                        <th style="width:140px;">Abbreviation</th>
                        <th>Full Form / Confusion Risk</th>
                        <th style="width:130px;">Category</th>
                        <th style="width:130px;">Department</th>
                        <th>Safe Alternative / Guidance</th>
                        <th style="width:90px;">Status</th>
                        <th style="width:120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php
                        $cat = (string) ($r['category'] ?? 'approved');
                        $isDnu = $cat === 'do_not_use';
                        $active = (int) ($r['is_active'] ?? 1) === 1;
                    ?>
                    <tr class="ab-row <?= $isDnu ? 'table-danger' : '' ?>"
                        data-cat="<?= esc($cat) ?>"
                        data-search="<?= esc(strtolower(($r['abbr'] ?? '') . ' ' . ($r['full_form'] ?? '') . ' ' . ($r['department'] ?? ''))) ?>">
                        <td><code class="fw-bold <?= $isDnu ? 'text-danger' : 'text-success' ?>"><?= esc((string) $r['abbr']) ?></code></td>
                        <td><?= esc((string) $r['full_form']) ?></td>
                        <td>
                            <span class="badge <?= $isDnu ? 'bg-danger' : 'bg-success' ?>"><?= $isDnu ? 'DO NOT USE' : 'APPROVED' ?></span>
                        </td>
                        <td><?= esc((string) ($r['department'] ?? 'All')) ?></td>
                        <td><?= esc((string) ($r['safe_alternative'] ?? '—')) ?></td>
                        <td><span class="badge <?= $active ? 'bg-primary-subtle text-primary' : 'bg-secondary' ?>"><?= $active ? 'Active' : 'Inactive' ?></span></td>
                        <td class="text-nowrap">
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-1 btn-ab-edit" data-row='<?= esc(json_encode($r), 'attr') ?>'>Edit</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1 btn-ab-toggle" data-id="<?= (int) $r['id'] ?>" data-next="<?= $active ? 0 : 1 ?>"><?= $active ? 'Disable' : 'Enable' ?></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    function getCsrf() {
        var inp = document.querySelector('input[name="<?= csrf_token() ?>"]');
        return inp ? { name: inp.name, val: inp.value, el: inp } : null;
    }

    var activeCat = 'all';
    function applyAbFilter() {
        var q = ($('#ab_search').val() || '').toLowerCase().trim();
        $('.ab-row').each(function () {
            var $r = $(this);
            var cat = $r.data('cat') || 'approved';
            var hay = String($r.data('search') || '');
            $r.toggle((activeCat === 'all' || cat === activeCat) && (!q || hay.indexOf(q) !== -1));
        });
    }

    $('#ab_search').off('input.nabhAb').on('input.nabhAb', applyAbFilter);
    $('.ab-cat-filter').off('click.nabhAb').on('click.nabhAb', function () {
        $('.ab-cat-filter').removeClass('active');
        $(this).addClass('active');
        activeCat = $(this).data('cat') || 'all';
        applyAbFilter();
    });

    $(document).off('click.nabhAbEdit', '.btn-ab-edit').on('click.nabhAbEdit', '.btn-ab-edit', function () {
        var r = JSON.parse($(this).attr('data-row') || '{}');
        $('#ab_id').val(r.id || 0);
        $('#ab_abbr').val(r.abbr || '');
        $('#ab_full').val(r.full_form || '');
        $('#ab_cat').val(r.category || 'approved');
        $('#ab_dept').val(r.department || 'Clinical');
        $('#ab_safe').val(r.safe_alternative || '');
    });

    $('#btn_ab_save').off('click.nabhAbSave').on('click.nabhAbSave', function () {
        var csrf = getCsrf();
        var payload = {
            id: $('#ab_id').val(),
            abbr: $('#ab_abbr').val(),
            full_form: $('#ab_full').val(),
            category: $('#ab_cat').val(),
            department: $('#ab_dept').val(),
            safe_alternative: $('#ab_safe').val()
        };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/abbreviations/save') ?>', payload, function (res) {
            if (res && res.csrfHash && csrf) { csrf.el.value = res.csrfHash; }
            if (res && res.ok == 1) {
                load_form('<?= base_url('nabh-ims/abbreviations') ?>', 'Approved Abbreviations (IMS.2e)');
            } else {
                $('#ab_msg').addClass('text-danger').text((res && res.error) || 'Unable to save.');
            }
        }, 'json');
    });

    $(document).off('click.nabhAbToggle', '.btn-ab-toggle').on('click.nabhAbToggle', '.btn-ab-toggle', function () {
        var csrf = getCsrf();
        var payload = { id: $(this).data('id'), is_active: $(this).data('next') };
        if (csrf) { payload[csrf.name] = csrf.val; }
        $.post('<?= base_url('nabh-ims/abbreviations/toggle') ?>', payload, function () {
            load_form('<?= base_url('nabh-ims/abbreviations') ?>', 'Approved Abbreviations (IMS.2e)');
        }, 'json');
    });
})();
</script>
