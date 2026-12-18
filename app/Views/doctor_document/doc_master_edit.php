<?php
$doc = $doc_master ?? [];
$docId = (int) ($doc['df_id'] ?? 0);
$docName = (string) ($doc['doc_name'] ?? '');
$docDesc = (string) ($doc['doc_desc'] ?? '');
$docHtml = (string) ($doc['doc_raw_format'] ?? '');
$defaultPrintType = (int) ($doc['default_print_type'] ?? 0);
$printTopMargin = (float) ($doc['print_top_margin'] ?? 6.10);
$printBottomMargin = (float) ($doc['print_bottom_margin'] ?? 2.50);
$printLeftMargin = (float) ($doc['print_left_margin'] ?? 0.70);
$printRightMargin = (float) ($doc['print_right_margin'] ?? 0.70);
$printHeaderMargin = (float) ($doc['print_header_margin'] ?? 0.50);
$printFooterMargin = (float) ($doc['print_footer_margin'] ?? 1.50);
?>
<form method="post" onsubmit="return false;">
    <?= csrf_field() ?>
    <div class="card mb-3 border-0 shadow-none">
        <div class="card-body p-1">
            <div class="row g-2 mb-2">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Document Name</label>
                    <input class="form-control form-control-sm" id="input_docname" placeholder="Document Name" type="text" value="<?= esc($docName) ?>">
                    <input type="hidden" id="df_id" value="<?= $docId ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold mb-1">Description</label>
                    <input class="form-control form-control-sm" id="input_doc_desc" placeholder="Description" type="text" value="<?= esc($docDesc) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Default Print Template</label>
                    <select class="form-select form-select-sm" id="default_print_type">
                        <option value="0" <?= $defaultPrintType === 0 ? 'selected' : '' ?>>Letter Head</option>
                        <option value="1" <?= $defaultPrintType === 1 ? 'selected' : '' ?>>Plain Paper</option>
                    </select>
                </div>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-md-2 col-6">
                    <label class="form-label small fw-semibold mb-1">Top Margin (cm)</label>
                    <input class="form-control form-control-sm" id="print_top_margin" type="number" min="0.1" max="20" step="0.10" value="<?= number_format($printTopMargin, 2, '.', '') ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label small fw-semibold mb-1">Bottom Margin (cm)</label>
                    <input class="form-control form-control-sm" id="print_bottom_margin" type="number" min="0.1" max="20" step="0.10" value="<?= number_format($printBottomMargin, 2, '.', '') ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label small fw-semibold mb-1">Left Margin (cm)</label>
                    <input class="form-control form-control-sm" id="print_left_margin" type="number" min="0.1" max="20" step="0.10" value="<?= number_format($printLeftMargin, 2, '.', '') ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label small fw-semibold mb-1">Right Margin (cm)</label>
                    <input class="form-control form-control-sm" id="print_right_margin" type="number" min="0.1" max="20" step="0.10" value="<?= number_format($printRightMargin, 2, '.', '') ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label small fw-semibold mb-1">Header Margin (cm)</label>
                    <input class="form-control form-control-sm" id="print_header_margin" type="number" min="0.1" max="20" step="0.10" value="<?= number_format($printHeaderMargin, 2, '.', '') ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label small fw-semibold mb-1">Footer Margin (cm)</label>
                    <input class="form-control form-control-sm" id="print_footer_margin" type="number" min="0.1" max="20" step="0.10" value="<?= number_format($printFooterMargin, 2, '.', '') ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <textarea id="HTMLData" placeholder="Place text here"><?= esc($docHtml) ?></textarea>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                <div class="d-flex gap-2">
                    <button id="updatereport" type="button" class="btn btn-primary btn-sm">Save Template</button>
                    <?php if ($docId > 0): ?>
                        <button onclick="openDocTemplateModal('<?= base_url('Doc_Admin/doc_input_list/' . $docId) ?>', 'Input Parameter List');" type="button" class="btn btn-outline-primary btn-sm">Document Input List</button>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>

    <div class="card bg-light border mb-0">
        <div class="card-body py-2 px-3">
            <div class="small fw-semibold mb-1">Pre-Defined Parameters <span class="text-muted fw-normal">(click to insert at cursor)</span></div>
            <div class="d-flex flex-wrap gap-1 mb-2">
                <?php
                $preDefinedParams = [
                    'UHID' => 'p_code',
                    'Patient Name' => 'p_fname',
                    'Relative Name' => 'p_rname',
                    'Patient Age' => 'str_age',
                    'Relation' => 'p_relative',
                    'Gender' => 'gender',
                    'Title' => 'p_title',
                    'Patient Address' => 'p_address',
                    'HE_SHE' => 'p_he_she',
                    'HIS_HER' => 'p_his_her',
                    'Doctor Name' => 'dr_name',
                    'Doctor Sign' => 'dr_sign',
                    'Current Date' => 'current_date',
                    'Issue Date' => 'issue_date',
                ];
                foreach ($preDefinedParams as $label => $token): ?>
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 doc-param-chip" data-token="{<?= esc($token) ?>}" style="font-size: 12px;">
                        <?= esc($label) ?> <code class="ms-1">{<?= esc($token) ?>}</code>
                    </button>
                <?php endforeach; ?>
            </div>
            <div class="small fw-semibold mb-1">Custom Defined Input Parameters</div>
            <div class="d-flex flex-wrap gap-1">
                <?php if (! empty($doc_Item_List)): ?>
                    <?php foreach ($doc_Item_List as $item): ?>
                        <?php $code = (string) ($item['input_code'] ?? ''); ?>
                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 doc-param-chip" data-token="{<?= esc($code) ?>}" style="font-size: 12px;">
                            <?= esc((string) ($item['input_name'] ?? '')) ?> <code class="ms-1">{<?= esc($code) ?>}</code>
                        </button>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="text-muted small">No custom parameters defined yet.</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</form>

<script>
(function() {
    if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.HTMLData) {
        try {
            CKEDITOR.instances.HTMLData.destroy(true);
        } catch (e) {
            console.warn('Unable to destroy stale CKEditor HTMLData instance', e);
        }
    }

    if (window.tinymce) {
        var existingEditor = tinymce.get('HTMLData');
        if (existingEditor) {
            try {
                existingEditor.remove();
            } catch (e) {
                console.warn('Unable to remove stale TinyMCE HTMLData instance', e);
            }
        }

        tinymce.init({
            selector: '#HTMLData',
            license_key: 'gpl',
            base_url: '<?= base_url('assets/vendor/tinymce') ?>',
            suffix: '.min',
            height: 420,
            menubar: false,
            branding: false,
            promotion: false,
            entity_encoding: 'raw',
            relative_urls: false,
            convert_urls: false,
            plugins: 'lists advlist table code fullscreen preview searchreplace pagebreak charmap visualblocks wordcount',
            toolbar: [
                'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | forecolor backcolor | removeformat',
                'alignleft aligncenter alignright alignjustify | lineheight | bullist numlist outdent indent | table hr pagebreak charmap | code preview fullscreen'
            ],
            toolbar_mode: 'wrap',
            font_size_formats: '8pt 9pt 10pt 11pt 12pt 14pt 16pt 18pt 20pt 24pt 28pt 32pt 36pt',
            line_height_formats: '1 1.15 1.3 1.5 1.75 2',
            content_style: 'body { font-family: Arial, Helvetica, sans-serif; font-size: 13px; line-height: 1.5; }'
        });
    }
})();

$('.doc-param-chip').off('click').on('click', function() {
    var token = $(this).data('token') || '';
    if (!token) {
        return;
    }
    if (window.tinymce && tinymce.get('HTMLData')) {
        tinymce.get('HTMLData').insertContent(token);
        tinymce.get('HTMLData').focus();
    } else {
        var el = document.getElementById('HTMLData');
        if (el) {
            el.value = (el.value || '') + token;
        }
    }
});

$('#updatereport').off('click').on('click', function() {
    var df_id = $('#df_id').val();
    var input_docname = $('#input_docname').val();
    var input_doc_desc = $('#input_doc_desc').val();
    var htmlData = (window.tinymce && tinymce.get('HTMLData'))
        ? tinymce.get('HTMLData').getContent()
        : $('#HTMLData').val();
    var csrfName = $('input[name="<?= csrf_token() ?>"]').attr('name');
    var csrfHash = $('input[name="<?= csrf_token() ?>"]').val();

    var url = (parseInt(df_id || '0', 10) > 0)
        ? '<?= base_url('Doc_Admin/report_update') ?>'
        : '<?= base_url('Doc_Admin/report_insert') ?>';

    $.post(url, {
        df_id: df_id,
        input_docname: input_docname,
        input_doc_desc: input_doc_desc,
        default_print_type: $('#default_print_type').val(),
        print_top_margin: $('#print_top_margin').val(),
        print_bottom_margin: $('#print_bottom_margin').val(),
        print_left_margin: $('#print_left_margin').val(),
        print_right_margin: $('#print_right_margin').val(),
        print_header_margin: $('#print_header_margin').val(),
        print_footer_margin: $('#print_footer_margin').val(),
        HTMLData: htmlData,
        [csrfName]: csrfHash
    }, function(data) {
        alert(data.showcontent || 'Saved');
        if (data.csrfName && data.csrfHash) {
            $('input[name="' + data.csrfName + '"]').val(data.csrfHash);
        }
        if (data.insertid && parseInt(data.insertid, 10) > 0) {
            if (typeof window.closeDocTemplateModalAndReloadList === 'function') {
                window.closeDocTemplateModalAndReloadList();
            } else {
                load_form('<?= base_url('Doc_Admin/doc_list') ?>');
            }
        }
    }, 'json');
});
</script>
