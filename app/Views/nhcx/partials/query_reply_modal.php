<?php
$nhcxQrCaseApiBase   = rtrim(base_url('nhcx/api/case'), '/');
$nhcxQrCsrfName      = csrf_token();
$nhcxQrCsrfHash      = csrf_hash();
$nhcxQrCsrfCookie    = config('Security')->cookieName ?? 'csrf_cookie_name';
?>

<style>
    #nhcxQueryReplyModal .modal-dialog {
        max-width: min(980px, 96vw);
    }
    .nhcx-qr-doc-row {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 12px;
    }
    .nhcx-qr-existing-row {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 8px 10px;
        background: #ffffff;
    }
    .nhcx-qr-existing-row.selected {
        border-color: #0d6efd;
        background: #f0f7ff;
    }
</style>

<input type="hidden" name="<?= esc($nhcxQrCsrfName) ?>" value="<?= esc($nhcxQrCsrfHash) ?>" id="nhcxQrCsrfFallback">

<div class="modal fade" id="nhcxQueryReplyModal" tabindex="-1" aria-labelledby="nhcxQueryReplyModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <!-- Header -->
            <div class="modal-header bg-warning text-dark py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                <div class="min-w-0">
                    <h5 class="modal-title mb-0 fs-6 fw-bold text-truncate" id="nhcxQueryReplyModalLabel">
                        <i class="bi bi-question-circle-fill me-2"></i>NHCX Payer Query Resolution
                    </h5>
                    <div class="small text-dark opacity-75 text-truncate" id="nhcxQrHeaderMeta">Loading query details...</div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <span class="badge bg-dark text-white text-uppercase" id="nhcxQrStageBadge">QUERY</span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <!-- Body -->
            <div class="modal-body p-3">
                <div id="nhcxQrLoader" class="text-center py-5 d-none">
                    <div class="spinner-border text-warning mb-2" role="status"></div>
                    <div class="small text-muted">Loading payer query thread &amp; case documents from ABDM Bridge...</div>
                </div>

                <div id="nhcxQrAlert" class="alert d-none py-2 px-3 small mb-3" role="alert"></div>

                <div id="nhcxQrContent" class="d-none">
                    <!-- 1. Highlighted Amber Payer Query Card -->
                    <div class="card border-warning mb-3" style="border-left: 4px solid #f59e0b !important; background:#fffbeb;">
                        <div class="card-header bg-warning-subtle py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="fw-bold text-warning-emphasis small">
                                <i class="bi bi-chat-left-quote-fill me-1"></i>Open Payer / Adjudicator Query
                            </span>
                            <span class="small text-muted" id="nhcxQrReceivedAt"></span>
                        </div>
                        <div class="card-body py-2 px-3">
                            <div id="nhcxQrQuestionText" class="p-2 bg-white border border-warning-subtle rounded fw-bold text-dark" style="font-size:14px;"></div>

                            <!-- Collapsible Previous Query History -->
                            <div class="mt-2 d-none" id="nhcxQrPrevWrap">
                                <button class="btn btn-sm btn-link p-0 text-decoration-none fw-semibold text-warning-emphasis" type="button" data-bs-toggle="collapse" data-bs-target="#nhcxQrPrevCollapse" aria-expanded="false">
                                    <i class="bi bi-clock-history me-1"></i><span id="nhcxQrPrevToggleLabel">Previous Query History</span>
                                </button>
                                <div class="collapse mt-2" id="nhcxQrPrevCollapse">
                                    <div id="nhcxQrPrevList" class="d-flex flex-column gap-2"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Overall Hospital Reply / Clarification Remarks -->
                    <div class="card border mb-3">
                        <div class="card-header bg-light py-2 px-3">
                            <strong class="small text-dark"><i class="bi bi-reply-fill text-primary me-1"></i>Hospital Reply / Clarification Remarks <span class="text-danger">*</span></strong>
                        </div>
                        <div class="card-body p-3">
                            <textarea class="form-control form-control-sm" id="nhcxQrAnswerText" rows="3"
                                placeholder="e.g. Malaria antigen test positive on 04-Dec-2026. Pathlab report and CBC attached."></textarea>
                            <div class="small text-muted mt-1">
                                Provide a clear clinical/billing clarification addressing the payer's query above.
                            </div>
                        </div>
                    </div>

                    <!-- 3. Supporting Documents (Upload Multiple + Per-Doc Remarks) -->
                    <div class="card border mb-3">
                        <div class="card-header bg-light py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <strong class="small text-dark"><i class="bi bi-cloud-upload text-primary me-1"></i>Upload Supporting Documents (Multiple Allowed)</strong>
                                <span class="small text-muted ms-2">Max 2 MB per file · PDF, JPG, PNG, TIFF, DICOM (PAYR-1008)</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary py-0 px-2" id="nhcxQrBtnAddDocRow">
                                <i class="bi bi-plus-circle me-1"></i>Add Document
                            </button>
                        </div>
                        <div class="card-body p-3">
                            <div id="nhcxQrNewDocsList" class="d-flex flex-column gap-2"></div>
                        </div>
                    </div>

                    <!-- 4. Attach Existing Case Documents (Optional Checkboxes + Remarks) -->
                    <div class="card border mb-0">
                        <div class="card-header bg-light py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <strong class="small text-dark"><i class="bi bi-paperclip text-secondary me-1"></i>Existing Case Documents</strong>
                            <span class="small text-muted" id="nhcxQrExistingCount">0 documents</span>
                        </div>
                        <div class="card-body p-3">
                            <div id="nhcxQrExistingDocsList" class="d-flex flex-column gap-2"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer bg-light py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted" id="nhcxQrFooterHint">
                    <i class="bi bi-shield-check me-1"></i>Files are uploaded with <code>stage=query</code> and linked to this query reply.
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="nhcxQrBtnSaveDraft">
                        <i class="bi bi-save me-1"></i>Save Draft
                    </button>
                    <button type="button" class="btn btn-sm btn-success px-3" id="nhcxQrBtnSubmit">
                        <i class="bi bi-send-fill me-1"></i>Send Reply to Payer
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var CASE_API_BASE = <?= json_encode($nhcxQrCaseApiBase) ?>;
    var CSRF_TOKEN_NAME = <?= json_encode($nhcxQrCsrfName) ?>;
    var CSRF_COOKIE_NAME = <?= json_encode($nhcxQrCsrfCookie) ?>;
    var MAX_BYTES = 2097152; // 2 MB PAYR-1008
    var ALLOWED_MIMES = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'image/tiff', 'application/dicom'];
    var ALLOWED_EXTS = ['pdf', 'jpg', 'jpeg', 'png', 'tif', 'tiff', 'dcm'];

    var DOC_TYPES = [
        { code: 'MAND0015', label: 'Lab / Pathlab Report (MAND0015)' },
        { code: 'MAND0015', label: 'Radiology / Imaging (MAND0015)' },
        { code: 'MAND0003', label: 'OPD / Clinical Note (MAND0003)' },
        { code: 'MAND0006', label: 'Discharge Summary (MAND0006)' },
        { code: 'MAND0005', label: 'Final Bill / Invoice (MAND0005)' },
        { code: 'OTHER',    label: 'Other Supporting Document (OTHER)' }
    ];

    var qrState = {
        caseId: null,
        rowFallback: null,
        openQuery: null,
        queries: [],
        existingDocs: [],
        selectedExisting: {}, // docId -> { checked: bool, remark: string }
        newDocRowSeq: 0,
        busy: false
    };

    function esc(v) {
        if (v === null || v === undefined) return '';
        return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function getCsrfCookieValue() {
        if (!CSRF_COOKIE_NAME || !document.cookie) return '';
        var parts = document.cookie.split(';');
        for (var i = 0; i < parts.length; i++) {
            var p = parts[i].trim();
            if (p.indexOf(CSRF_COOKIE_NAME + '=') === 0) {
                return decodeURIComponent(p.substring(CSRF_COOKIE_NAME.length + 1));
            }
        }
        return '';
    }

    function getCsrfToken() {
        var fromCookie = getCsrfCookieValue();
        if (fromCookie) return fromCookie;
        var el = document.querySelector('input[name="' + CSRF_TOKEN_NAME + '"]');
        if (el && el.value) return el.value;
        var fb = document.getElementById('nhcxQrCsrfFallback');
        return fb ? fb.value : '';
    }

    function syncCsrfToken(newHash) {
        var fresh = newHash || getCsrfCookieValue();
        if (!fresh) return;
        document.querySelectorAll('input[name="' + CSRF_TOKEN_NAME + '"]').forEach(function (inp) {
            inp.value = fresh;
        });
        var fb = document.getElementById('nhcxQrCsrfFallback');
        if (fb) fb.value = fresh;
        if (typeof window.updateCsrfToken === 'function') {
            window.updateCsrfToken(fresh);
        }
    }

    function setQrAlert(msg, type) {
        var el = document.getElementById('nhcxQrAlert');
        if (!el) return;
        if (!msg) {
            el.className = 'alert d-none py-2 px-3 small mb-3';
            el.innerHTML = '';
            return;
        }
        el.className = 'alert alert-' + (type || 'info') + ' py-2 px-3 small mb-3';
        el.innerHTML = msg;
    }

    async function qrApiRequest(url, opts) {
        opts = opts || {};
        var method = (opts.method || 'GET').toUpperCase();
        var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (method !== 'GET' && method !== 'HEAD') {
            var tok = getCsrfToken();
            if (tok) headers['X-CSRF-TOKEN'] = tok;
        }
        var fetchOpts = { method: method, headers: headers, credentials: 'same-origin' };
        if (opts.json !== undefined) {
            headers['Content-Type'] = 'application/json';
            fetchOpts.body = JSON.stringify(opts.json);
        } else if (opts.formData) {
            fetchOpts.body = opts.formData;
        }

        var resp = await fetch(url, fetchOpts);
        var hdrTok = resp.headers.get('X-CSRF-TOKEN') || resp.headers.get('x-csrf-token');
        if (hdrTok) syncCsrfToken(hdrTok);

        var text = await resp.text();
        var data = {};
        try { data = text ? JSON.parse(text) : {}; } catch (e) { data = { error: text || ('HTTP ' + resp.status) }; }
        if (data && data.csrfHash) syncCsrfToken(data.csrfHash);
        if (data && data.csrf_hash) syncCsrfToken(data.csrf_hash);
        syncCsrfToken(getCsrfCookieValue());

        if (!resp.ok || data.status === 'error' || data.ok === false || data.success === false) {
            var err = new Error(data.message || data.error || data.detail || ('Request failed (HTTP ' + resp.status + ')'));
            err.status = resp.status;
            err.payload = data;
            throw err;
        }
        return data;
    }

    function addNewDocRow() {
        var list = document.getElementById('nhcxQrNewDocsList');
        if (!list) return;
        var rowId = 'nhcxQrDocRow_' + (++qrState.newDocRowSeq);
        var optsHtml = DOC_TYPES.map(function (t, i) {
            return '<option value="' + esc(t.code) + '" data-label="' + esc(t.label) + '"' + (i === 0 ? ' selected' : '') + '>' + esc(t.label) + '</option>';
        }).join('');

        var div = document.createElement('div');
        div.className = 'nhcx-qr-doc-row';
        div.id = rowId;
        div.innerHTML =
            '<div class="row g-2 align-items-end">' +
                '<div class="col-md-4">' +
                    '<label class="form-label small fw-semibold mb-1">Document Type</label>' +
                    '<select class="form-select form-select-sm nhcx-qr-doc-code">' + optsHtml + '</select>' +
                '</div>' +
                '<div class="col-md-4">' +
                    '<label class="form-label small fw-semibold mb-1">File (max 2 MB)</label>' +
                    '<input type="file" class="form-control form-control-sm nhcx-qr-doc-file" accept=".pdf,.jpg,.jpeg,.png,.tif,.tiff,.dcm">' +
                '</div>' +
                '<div class="col-md-3">' +
                    '<label class="form-label small fw-semibold mb-1">Document Remark</label>' +
                    '<input type="text" class="form-control form-control-sm nhcx-qr-doc-remark" placeholder="e.g. Malaria report 04-Dec">' +
                '</div>' +
                '<div class="col-md-1 text-end">' +
                    '<button type="button" class="btn btn-sm btn-outline-danger nhcx-qr-doc-remove" title="Remove row"><i class="bi bi-x-lg"></i></button>' +
                '</div>' +
            '</div>' +
            '<div class="small mt-1 nhcx-qr-doc-file-meta text-muted d-none"></div>';

        list.appendChild(div);
    }

    function validateFileInput(file) {
        if (!file) return { ok: true };
        if (file.size > MAX_BYTES) {
            return { ok: false, error: 'Exceeds 2 MB limit (' + (file.size / 1048576).toFixed(2) + ' MB).' };
        }
        var ext = String(file.name || '').split('.').pop().toLowerCase();
        if (file.type && ALLOWED_MIMES.indexOf(file.type.toLowerCase()) === -1 && ALLOWED_EXTS.indexOf(ext) === -1) {
            return { ok: false, error: 'Unsupported file type (' + file.type + ').' };
        }
        return { ok: true, sizeLabel: (file.size / 1024).toFixed(0) + ' KB' };
    }

    function renderExistingDocs() {
        var wrap = document.getElementById('nhcxQrExistingDocsList');
        var cntEl = document.getElementById('nhcxQrExistingCount');
        if (!wrap) return;
        var docs = qrState.existingDocs || [];
        if (cntEl) cntEl.textContent = docs.length + ' document' + (docs.length === 1 ? '' : 's');

        if (!docs.length) {
            wrap.innerHTML = '<div class="small text-muted text-center py-2">No existing case documents yet. Use <strong>+ Add Document</strong> above to upload files.</div>';
            return;
        }

        wrap.innerHTML = docs.map(function (d) {
            var id = Number(d.id || d.document_id || 0);
            var sel = qrState.selectedExisting[id] || { checked: false, remark: '' };
            var title = d.doc_title || d.doc_label || d.file_name || d.filename || d.document_type || ('Document #' + id);
            var code = d.doc_code || d.code || d.document_type || 'DOC';
            var stage = String(d.stage || '').toUpperCase();
            return '<div class="nhcx-qr-existing-row' + (sel.checked ? ' selected' : '') + '" data-doc-id="' + id + '">' +
                '<div class="row g-2 align-items-center">' +
                    '<div class="col-md-7">' +
                        '<label class="form-check d-flex align-items-center gap-2 mb-0" style="cursor:pointer;">' +
                            '<input type="checkbox" class="form-check-input mt-0 nhcx-qr-existing-chk" data-doc-id="' + id + '"' + (sel.checked ? ' checked' : '') + '>' +
                            '<span class="small">' +
                                '<strong class="text-dark">' + esc(title) + '</strong> ' +
                                '<span class="badge bg-light text-dark border ms-1" style="font-size:10px;">' + esc(code) + '</span>' +
                                (stage ? ' <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1" style="font-size:10px;">' + esc(stage) + '</span>' : '') +
                            '</span>' +
                        '</label>' +
                    '</div>' +
                    '<div class="col-md-5">' +
                        '<input type="text" class="form-control form-control-sm nhcx-qr-existing-remark" data-doc-id="' + id + '" value="' + esc(sel.remark || '') + '" placeholder="Remark for this document (optional)">' +
                    '</div>' +
                '</div>' +
            '</div>';
        }).join('');
    }

    function extractQuestionText(q) {
        if (!q || typeof q !== 'object') return '';
        var list = [];
        if (q.questions_json) {
            try {
                var parsed = typeof q.questions_json === 'string' ? JSON.parse(q.questions_json) : q.questions_json;
                if (Array.isArray(parsed)) {
                    parsed.forEach(function (it) {
                        var t = typeof it === 'string' ? it : (it && (it.question || it.text || it.message) || '');
                        if (t && list.indexOf(t) === -1) list.push(t);
                    });
                }
            } catch (e) {}
        }
        if (!list.length) {
            var direct = q.question_text || q.message || q.question || q.remarks || '';
            if (direct) list.push(direct);
        }
        return list.join(' | ');
    }

    function hydrateQueryModal(data) {
        var queries = Array.isArray(data.queries) ? data.queries : [];
        var docs = Array.isArray(data.documents) ? data.documents : [];
        qrState.queries = queries;
        qrState.existingDocs = docs;
        qrState.selectedExisting = {};

        var openQ = queries.find(function (q) { return q && String(q.status || '').toLowerCase() === 'open'; }) || queries[0] || null;
        qrState.openQuery = openQ;

        var r = qrState.rowFallback || {};
        var claimNo = r.claim_no || (data.claim && data.claim.claim_no) || ('Case #' + qrState.caseId);
        var ptName = r.patient_name || r.beneficiary_name || (data.claim && data.claim.beneficiary_name) || 'Patient';
        var uhid = r.uhid || r.p_code || '';
        var ipd = r.ipd_no || '';
        var payer = r.payer_name || (data.claim && data.claim.payer_name) || '';

        document.getElementById('nhcxQrHeaderMeta').textContent = [claimNo, ptName, uhid ? ('UHID: ' + uhid) : '', ipd ? ('IPD: ' + ipd) : '', payer].filter(Boolean).join(' · ');
        document.getElementById('nhcxQrStageBadge').textContent = openQ && openQ.stage ? String(openQ.stage).toUpperCase() : 'QUERY';
        document.getElementById('nhcxQrReceivedAt').textContent = openQ && openQ.received_at ? ('Received: ' + openQ.received_at) : '';

        var qText = extractQuestionText(openQ) || 'Payer requested additional clinical documents or clarification.';
        document.getElementById('nhcxQrQuestionText').innerHTML = '<i class="bi bi-chat-right-quote text-warning me-2"></i>' + esc(qText);

        // Previous answered queries
        var prevQueries = queries.filter(function (q) { return q && q !== openQ; });
        var prevWrap = document.getElementById('nhcxQrPrevWrap');
        var prevList = document.getElementById('nhcxQrPrevList');
        if (prevWrap && prevList) {
            if (prevQueries.length) {
                document.getElementById('nhcxQrPrevToggleLabel').textContent = 'Previous Query History (' + prevQueries.length + ')';
                prevList.innerHTML = prevQueries.map(function (pq) {
                    var docCnt = Array.isArray(pq.reply_documents) ? pq.reply_documents.length : 0;
                    return '<div class="p-2 bg-white border rounded small">' +
                        '<div class="d-flex justify-content-between"><strong class="text-dark">' + esc(extractQuestionText(pq)) + '</strong><span class="badge bg-success-subtle text-success">' + esc(String(pq.status || 'answered').toUpperCase()) + '</span></div>' +
                        (pq.answer_text ? '<div class="text-success mt-1"><i class="bi bi-reply-fill me-1"></i>' + esc(pq.answer_text) + '</div>' : '') +
                        '<div class="text-muted mt-1" style="font-size:11px;">' + esc(pq.received_at || '') + (docCnt ? ' · ' + docCnt + ' doc(s) attached' : '') + '</div>' +
                    '</div>';
                }).join('');
                prevWrap.classList.remove('d-none');
            } else {
                prevWrap.classList.add('d-none');
            }
        }

        // Pre-fill draft answer & pre-select draft reply_documents if any
        document.getElementById('nhcxQrAnswerText').value = (openQ && openQ.answer_text) ? String(openQ.answer_text) : '';
        if (openQ && openQ.reply_documents) {
            var repDocs = openQ.reply_documents;
            if (typeof repDocs === 'string') {
                try { repDocs = JSON.parse(repDocs); } catch (e) { repDocs = []; }
            }
            if (Array.isArray(repDocs)) {
                repDocs.forEach(function (rd) {
                    var did = Number(typeof rd === 'object' ? (rd.document_id || rd.id || 0) : rd);
                    if (did > 0) {
                        qrState.selectedExisting[did] = {
                            checked: true,
                            remark: (typeof rd === 'object' && rd.remark) ? String(rd.remark) : ''
                        };
                    }
                });
            }
        }

        // Reset new doc repeater with 1 fresh row
        var newList = document.getElementById('nhcxQrNewDocsList');
        if (newList) newList.innerHTML = '';
        addNewDocRow();
        renderExistingDocs();
    }

    async function handleQueryReply(action) {
        if (qrState.busy) return;
        if (!qrState.caseId || !qrState.openQuery || !qrState.openQuery.id) {
            setQrAlert('No open payer query found for this case.', 'danger');
            return;
        }

        var answerText = (document.getElementById('nhcxQrAnswerText').value || '').trim();
        var rows = Array.prototype.slice.call(document.querySelectorAll('#nhcxQrNewDocsList .nhcx-qr-doc-row'));

        // Validate all selected files client-side before uploading
        var pendingUploads = [];
        for (var i = 0; i < rows.length; i++) {
            var fileInp = rows[i].querySelector('.nhcx-qr-doc-file');
            var file = fileInp && fileInp.files && fileInp.files[0] ? fileInp.files[0] : null;
            if (!file) continue;
            var check = validateFileInput(file);
            if (!check.ok) {
                setQrAlert('File "' + esc(file.name) + '": ' + esc(check.error), 'danger');
                return;
            }
            var codeSel = rows[i].querySelector('.nhcx-qr-doc-code');
            var selOpt = codeSel ? codeSel.options[codeSel.selectedIndex] : null;
            var remarkInp = rows[i].querySelector('.nhcx-qr-doc-remark');
            pendingUploads.push({
                file: file,
                doc_code: codeSel ? codeSel.value : 'OTHER',
                doc_label: (remarkInp && remarkInp.value.trim()) ? remarkInp.value.trim() : (selOpt ? selOpt.getAttribute('data-label') : file.name),
                remark: remarkInp ? remarkInp.value.trim() : ''
            });
        }

        // Gather checked existing documents
        var attachments = [];
        var docIds = [];
        Object.keys(qrState.selectedExisting).forEach(function (k) {
            var entry = qrState.selectedExisting[k];
            var did = Number(k);
            if (entry && entry.checked && did > 0) {
                docIds.push(did);
                attachments.push({ document_id: did, remark: String(entry.remark || '').trim() });
            }
        });

        if (action === 'submit' && !answerText && !pendingUploads.length && !docIds.length) {
            setQrAlert('Please enter Hospital Reply / Clarification Remarks or attach at least 1 supporting document before sending.', 'warning');
            return;
        }

        qrState.busy = true;
        var draftBtn = document.getElementById('nhcxQrBtnSaveDraft');
        var submitBtn = document.getElementById('nhcxQrBtnSubmit');
        draftBtn.disabled = true;
        submitBtn.disabled = true;

        try {
            // 1. Upload any new files with stage = "query"
            for (var u = 0; u < pendingUploads.length; u++) {
                var item = pendingUploads[u];
                setQrAlert('<span class="spinner-border spinner-border-sm me-2"></span>Uploading document ' + (u + 1) + ' of ' + pendingUploads.length + ': <strong>' + esc(item.file.name) + '</strong>...', 'info');
                var fd = new FormData();
                fd.append('file', item.file);
                fd.append('stage', 'query');
                fd.append('doc_code', item.doc_code);
                fd.append('doc_label', item.doc_label);
                fd.append('doc_title', item.doc_label);

                var upRes = await qrApiRequest(CASE_API_BASE + '/' + encodeURIComponent(qrState.caseId) + '/documents/upload', {
                    method: 'POST',
                    formData: fd
                });
                var docObj = upRes.document || upRes.data || upRes;
                var newDocId = Number(docObj.id || docObj.document_id || upRes.document_id || 0);
                if (newDocId > 0) {
                    if (docIds.indexOf(newDocId) === -1) docIds.push(newDocId);
                    attachments.push({ document_id: newDocId, remark: item.remark || item.doc_label });
                }
            }

            // 2. Save Draft or Submit Query Reply
            setQrAlert('<span class="spinner-border spinner-border-sm me-2"></span>' + (action === 'submit' ? 'Sending query reply to NHCX Payer...' : 'Saving query reply draft...'), 'info');
            var queryId = qrState.openQuery.id || qrState.openQuery.query_id;
            var res = await qrApiRequest(CASE_API_BASE + '/' + encodeURIComponent(qrState.caseId) + '/queries/' + encodeURIComponent(queryId) + '/reply', {
                method: 'POST',
                json: {
                    action: action,
                    answer_text: answerText,
                    document_ids: docIds,
                    attachments: attachments
                }
            });

            if (action === 'submit') {
                var mEl = document.getElementById('nhcxQueryReplyModal');
                if (mEl && window.bootstrap && window.bootstrap.Modal) {
                    var inst = window.bootstrap.Modal.getInstance(mEl);
                    if (inst) inst.hide();
                }
                var toastMsg = res.message || ('Query response sent to NHCX with ' + docIds.length + ' document(s).');
                if (typeof window.showNhcxToast === 'function') {
                    window.showNhcxToast('Query Reply Sent', toastMsg, 'success');
                } else if (typeof window.notify === 'function') {
                    window.notify('success', 'Query Reply Sent', toastMsg);
                } else {
                    alert(toastMsg);
                }
                if (typeof window.NhcxWorkspaceReload === 'function') {
                    window.NhcxWorkspaceReload();
                }
            } else {
                setQrAlert('<i class="bi bi-check-circle-fill me-1"></i>' + esc(res.message || 'Query reply draft saved successfully.'), 'success');
                // Refresh query thread so newly uploaded docs appear under Existing Case Documents
                var fresh = await qrApiRequest(CASE_API_BASE + '/' + encodeURIComponent(qrState.caseId) + '/queries', { method: 'GET' });
                hydrateQueryModal(fresh);
            }
        } catch (err) {
            setQrAlert('<i class="bi bi-exclamation-octagon-fill me-1"></i>' + esc(err.message || 'Failed to save/send query reply.'), 'danger');
        } finally {
            qrState.busy = false;
            draftBtn.disabled = false;
            submitBtn.disabled = false;
        }
    }

    // Bindings
    document.getElementById('nhcxQrBtnAddDocRow').addEventListener('click', addNewDocRow);
    document.getElementById('nhcxQrBtnSaveDraft').addEventListener('click', function () { handleQueryReply('draft'); });
    document.getElementById('nhcxQrBtnSubmit').addEventListener('click', function () { handleQueryReply('submit'); });

    document.getElementById('nhcxQrNewDocsList').addEventListener('click', function (e) {
        var rm = e.target.closest('.nhcx-qr-doc-remove');
        if (!rm) return;
        var row = rm.closest('.nhcx-qr-doc-row');
        if (row) row.remove();
        if (!document.querySelectorAll('#nhcxQrNewDocsList .nhcx-qr-doc-row').length) {
            addNewDocRow();
        }
    });

    document.getElementById('nhcxQrNewDocsList').addEventListener('change', function (e) {
        var inp = e.target.closest('.nhcx-qr-doc-file');
        if (!inp) return;
        var row = inp.closest('.nhcx-qr-doc-row');
        var meta = row ? row.querySelector('.nhcx-qr-doc-file-meta') : null;
        var file = inp.files && inp.files[0] ? inp.files[0] : null;
        if (!meta) return;
        if (!file) {
            meta.classList.add('d-none');
            return;
        }
        var chk = validateFileInput(file);
        meta.classList.remove('d-none');
        if (!chk.ok) {
            meta.className = 'small mt-1 nhcx-qr-doc-file-meta text-danger fw-semibold';
            meta.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i>' + esc(chk.error);
        } else {
            meta.className = 'small mt-1 nhcx-qr-doc-file-meta text-success';
            meta.innerHTML = '<i class="bi bi-check-circle me-1"></i>' + esc(file.name) + ' <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">' + esc(chk.sizeLabel) + '</span>';
        }
    });

    document.getElementById('nhcxQrExistingDocsList').addEventListener('change', function (e) {
        var chk = e.target.closest('.nhcx-qr-existing-chk');
        if (!chk) return;
        var did = Number(chk.getAttribute('data-doc-id') || 0);
        if (!did) return;
        if (!qrState.selectedExisting[did]) qrState.selectedExisting[did] = { checked: false, remark: '' };
        qrState.selectedExisting[did].checked = chk.checked;
        var row = chk.closest('.nhcx-qr-existing-row');
        if (row) row.classList.toggle('selected', chk.checked);
    });

    document.getElementById('nhcxQrExistingDocsList').addEventListener('input', function (e) {
        var inp = e.target.closest('.nhcx-qr-existing-remark');
        if (!inp) return;
        var did = Number(inp.getAttribute('data-doc-id') || 0);
        if (!did) return;
        if (!qrState.selectedExisting[did]) qrState.selectedExisting[did] = { checked: false, remark: '' };
        qrState.selectedExisting[did].remark = inp.value;
    });

    // Public Entrypoint
    window.openNhcxQueryModal = async function (caseId, rowFallback) {
        if (!caseId) return;
        qrState.caseId = caseId;
        qrState.rowFallback = rowFallback || null;
        setQrAlert('');

        document.getElementById('nhcxQrLoader').classList.remove('d-none');
        document.getElementById('nhcxQrContent').classList.add('d-none');

        var mEl = document.getElementById('nhcxQueryReplyModal');
        if (mEl && window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(mEl).show();
        }

        try {
            var data = await qrApiRequest(CASE_API_BASE + '/' + encodeURIComponent(caseId) + '/queries', { method: 'GET' });
            hydrateQueryModal(data);
            document.getElementById('nhcxQrLoader').classList.add('d-none');
            document.getElementById('nhcxQrContent').classList.remove('d-none');
        } catch (err) {
            document.getElementById('nhcxQrLoader').classList.add('d-none');
            setQrAlert('<i class="bi bi-exclamation-octagon-fill me-1"></i>' + esc(err.message || 'Unable to load payer query thread.'), 'danger');
        }
    };
})();
</script>
