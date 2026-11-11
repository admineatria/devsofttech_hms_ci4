<?php
$ipdId = (int) ($ipd_id ?? 0);
$ipdCode = (string) ($ipd_info->ipd_code ?? ('IPD-' . $ipdId));

$documents = is_array($documents ?? null) ? $documents : [];
$uploadedIpdDocs = is_array($uploaded_ipd_docs ?? null) ? $uploaded_ipd_docs : [];
?>

<!-- Nursing IPD Patient Photos (Geo-Tagged) & Uploaded Documents -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <h6 class="mb-0 fw-bold text-primary">
                    <i class="bi bi-geo-alt-fill text-danger me-1"></i> IPD Patient Photos (Geo-Location) &amp; Scanned Documents
                </h6>
                <small class="text-muted">Captured via Nursing App with GPS Location Stamp &amp; Timestamp</small>
            </div>
            <span class="badge bg-primary"><?= count($uploadedIpdDocs) ?> Uploaded</span>
        </div>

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
                        <th style="width: 130px;" class="text-end">Action</th>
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
                                <a class="btn btn-sm btn-outline-primary" target="_blank" href="<?= base_url(ltrim($uDoc['path'], '/')) ?>">
                                    <i class="bi bi-eye"></i> View Photo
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

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h6 class="mb-0">Pre-Print Documents</h6>
            <div class="d-flex align-items-center gap-2">
                <small class="text-muted">IPD: <?= esc($ipdCode) ?></small>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="load_form_div('<?= base_url('setting/template/ipd_document_templates') ?>','maindiv','IPD Document Master');">
                    <i class="bi bi-pencil-square"></i> Document Master
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle mb-0">
                <thead>
                <tr>
                    <th style="width: 80px;">Form ID</th>
                    <th>Document</th>
                    <th style="width: 170px;" class="text-end">Action</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($documents)) : ?>
                    <tr>
                        <td colspan="3" class="text-center text-muted py-3">No active document template found. Add templates from Document Master.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($documents as $document) : ?>
                    <tr>
                        <td><?= (int) $document['id'] ?></td>
                        <td><?= esc($document['label']) ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-primary" target="_blank" href="<?= site_url('IpdNew/show_ipd_form/' . $ipdId . '/' . (int) $document['id']) ?>">
                                <i class="bi bi-printer"></i> Print
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
