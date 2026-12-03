<?php
$ipdId = (int) ($ipd_id ?? 0);
$ipdCode = (string) ($ipd_info->ipd_code ?? ('IPD-' . $ipdId));

$documents = is_array($documents ?? null) ? $documents : [];
$uploadedIpdDocs = is_array($uploaded_ipd_docs ?? null) ? $uploaded_ipd_docs : [];
?>

<!-- Nursing IPD Patient Photos (Geo-Tagged) & Uploaded Documents -->
<div class="card border-0 shadow-sm mb-3" style="border-radius:10px; border:1px solid #e2e8f0 !important; border-top: 3px solid #0ea5e9 !important;">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3">
        <div>
            <strong class="text-dark">
                <i class="bi bi-geo-alt-fill text-danger me-1"></i>IPD Patient Photos (Geo-Location) &amp; Scanned Documents
            </strong>
            <div class="small text-muted">Captured via Nursing App with GPS Location Stamp &amp; Timestamp</div>
        </div>
        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle"><?= count($uploadedIpdDocs) ?> Uploaded</span>
    </div>
    <div class="card-body p-3">
        <?php if (empty($uploadedIpdDocs)) : ?>
            <div class="alert alert-light border py-2 mb-0 small text-muted">
                <i class="bi bi-camera me-1"></i> No geo-tagged patient photos or scanned IPD documents uploaded yet for this admission. Nurses can capture GPS Patient Photos directly from the Nursing App.
            </div>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th style="width: 75px;">Preview</th>
                        <th>Category / Details</th>
                        <th>Geo-Location (GPS)</th>
                        <th>Captured By &amp; Date</th>
                        <th style="width: 120px;" class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($uploadedIpdDocs as $uDoc) : ?>
                        <tr>
                            <td>
                                <a href="<?= base_url(ltrim($uDoc['path'], '/')) ?>" target="_blank">
                                    <img src="<?= base_url(ltrim($uDoc['path'], '/')) ?>" alt="IPD Photo" class="rounded border shadow-sm" style="width: 60px; height: 48px; object-fit: cover;" />
                                </a>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= esc($uDoc['document_type']) ?></div>
                                <small class="text-muted"><?= esc($uDoc['content_description']) ?></small>
                            </td>
                            <td>
                                <?php if (! empty($uDoc['gps_lat']) && ! empty($uDoc['gps_lng'])) : ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-block mb-1">
                                        <i class="bi bi-geo-alt-fill me-1"></i>Lat <?= esc($uDoc['gps_lat']) ?>°, Long <?= esc($uDoc['gps_lng']) ?>°
                                    </span>
                                    <?php if (! empty($uDoc['gps_address'])) : ?>
                                        <div class="small text-muted" style="max-width: 260px;"><?= esc($uDoc['gps_address']) ?></div>
                                    <?php endif; ?>
                                <?php else : ?>
                                    <span class="text-muted small">Embedded in Photo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold small"><?= esc($uDoc['upload_by']) ?></div>
                                <small class="text-muted"><?= esc($uDoc['insert_date']) ?></small>
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary py-0 px-2" target="_blank" href="<?= base_url(ltrim($uDoc['path'], '/')) ?>">
                                    <i class="bi bi-eye me-1"></i>View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Pre-Print Statutory & IPD Document Templates -->
<div class="card border-0 shadow-sm" style="border-radius:10px; border:1px solid #e2e8f0 !important; border-top: 3px solid #2563eb !important;">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3">
        <div>
            <strong class="text-dark"><i class="bi bi-file-earmark-text text-primary me-1"></i>Pre-Print IPD &amp; Statutory Documents</strong>
            <span class="badge bg-light text-dark border ms-2 font-monospace"><?= esc($ipdCode) ?></span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <input type="text" class="form-control form-control-sm" style="max-width: 220px;" id="ipdDocSearch_<?= $ipdId ?>" placeholder="Filter templates...">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="load_form_div('<?= base_url('setting/template/ipd_document_templates') ?>','maindiv','IPD Document Master');">
                <i class="bi bi-pencil-square me-1"></i>Document Master
            </button>
        </div>
    </div>
    <div class="card-body p-3">
        <?php if (empty($documents)) : ?>
            <div class="text-center text-muted py-4">
                <i class="bi bi-folder2-open d-block fs-4 mb-1 opacity-50"></i>
                No active document templates found. Add templates from Document Master.
            </div>
        <?php else : ?>
            <div class="row g-2" id="ipdDocGrid_<?= $ipdId ?>">
                <?php foreach ($documents as $document) : ?>
                    <div class="col-md-6 ipd-doc-card-item">
                        <div class="d-flex align-items-center justify-content-between gap-2 p-2 px-3 border rounded-3 bg-light-subtle h-100">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle font-monospace">#<?= (int) $document['id'] ?></span>
                                <span class="fw-semibold text-dark small text-truncate" title="<?= esc($document['label']) ?>"><?= esc($document['label']) ?></span>
                            </div>
                            <a class="btn btn-sm btn-outline-primary py-0 px-2 flex-shrink-0" target="_blank" href="<?= site_url('IpdNew/show_ipd_form/' . $ipdId . '/' . (int) $document['id']) ?>">
                                <i class="bi bi-printer me-1"></i>Print
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <script>
                (function() {
                    var input = document.getElementById('ipdDocSearch_<?= $ipdId ?>');
                    var grid = document.getElementById('ipdDocGrid_<?= $ipdId ?>');
                    if (!input || !grid) return;
                    input.addEventListener('input', function() {
                        var q = (this.value || '').trim().toLowerCase();
                        grid.querySelectorAll('.ipd-doc-card-item').forEach(function(item) {
                            var txt = (item.textContent || '').toLowerCase();
                            item.style.display = (!q || txt.indexOf(q) >= 0) ? '' : 'none';
                        });
                    });
                })();
            </script>
        <?php endif; ?>
    </div>
</div>
