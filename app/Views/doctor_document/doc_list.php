<div class="pagetitle">
    <h1>Document Template List</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
            <li class="breadcrumb-item"><a href="javascript:load_form('<?= base_url('doctor_work/document_workspace') ?>')">Doctor Documents</a></li>
            <li class="breadcrumb-item active">Template List</li>
        </ol>
    </nav>
</div>

<section class="section">
    <div class="row g-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title mb-0">Templates</h5>
                        <button onclick="openDocTemplateModal('<?= base_url('Doc_Admin/docedit_load/0') ?>', 'Add New Document Template');" type="button" class="btn btn-primary btn-sm">Add New Template</button>
                    </div>
                    <div class="table-responsive">
                    <table id="report_list" class="table table-bordered table-striped align-middle">
                        <thead>
                        <tr>
                            <th>Title</th>
                            <th>Description</th>
                            <th style="width: 190px;">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach (($doc_master ?? []) as $row): ?>
                            <tr>
                                <td><?= esc((string) ($row['doc_name'] ?? '')) ?></td>
                                <td><?= esc((string) ($row['doc_desc'] ?? '')) ?></td>
                                <td>
                                    <button onclick="openDocTemplateModal('<?= base_url('Doc_Admin/doc_input_list/' . (int) ($row['df_id'] ?? 0)) ?>', 'Input Parameter List');" type="button" class="btn btn-outline-primary btn-sm">Input List</button>
                                    <button onclick="openDocTemplateModal('<?= base_url('Doc_Admin/docedit_load/' . (int) ($row['df_id'] ?? 0)) ?>', 'Edit Document Template');" type="button" class="btn btn-primary btn-sm">Edit</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="docTemplateModal" tabindex="-1" aria-labelledby="docTemplateModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" style="max-width: 94vw;">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="docTemplateModalLabel">Document Template Editor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="test_div"></div>
        </div>
    </div>
</div>

<script>
if (!window.__tinymceBsModalFocusFix) {
    window.__tinymceBsModalFocusFix = true;
    document.addEventListener('focusin', function (e) {
        if (e.target && e.target.closest && e.target.closest('.tox-tinymce, .tox-tinymce-aux, .moxman-window, .tam-assetmanager-root') !== null) {
            e.stopImmediatePropagation();
        }
    });
}

window.openDocTemplateModal = function(url, title) {
    var modalEl = document.getElementById('docTemplateModal');
    var titleEl = document.getElementById('docTemplateModalLabel');
    if (titleEl && title) {
        titleEl.textContent = title;
    }
    if (modalEl && window.bootstrap && bootstrap.Modal) {
        var modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstance.show();
    }
    $('#test_div').html('<div class="text-center py-5 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</div>');
    load_form_div(url, 'test_div');
};

window.closeDocTemplateModalAndReloadList = function() {
    if (window.tinymce && tinymce.get('HTMLData')) {
        try { tinymce.get('HTMLData').remove(); } catch (e) {}
    }
    var modalEl = document.getElementById('docTemplateModal');
    if (modalEl && window.bootstrap && bootstrap.Modal) {
        var modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) {
            modalInstance.hide();
        }
    }
    document.querySelectorAll('.modal-backdrop').forEach(function(el) { el.remove(); });
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('padding-right');
    document.body.style.removeProperty('overflow');
    load_form('<?= base_url('Doc_Admin/doc_list') ?>');
};

(function() {
    var modalEl = document.getElementById('docTemplateModal');
    if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', function() {
            if (window.tinymce && tinymce.get('HTMLData')) {
                try { tinymce.get('HTMLData').remove(); } catch (e) {}
            }
            $('#test_div').empty();
        });
    }
})();

if (window.jQuery && $.fn.DataTable) {
    $('#report_list').DataTable();
}
</script>
