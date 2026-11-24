<?php
$patient = $patient ?? null;
$opdVisits = $opd_visits ?? [];
$ipdAdmissions = $ipd_admissions ?? [];
$labReports = $lab_reports ?? [];
$nabhScans = $nabh_scans ?? [];
$missingSheets = $missing_sheets ?? [];
$mlcRecords = $mlc_records ?? [];
$timeline = $timeline ?? [];
$recentPatients = $recent_patients ?? [];
$missingTableExists = ! empty($missing_sheet_table_exists);
?>

<div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h1>Complete Medical Record (UHID)</h1>
        <nav>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="javascript:load_form('<?= base_url('dashboard') ?>','Dashboard');">Home</a></li>
                <li class="breadcrumb-item">NABH / MRD (IMS)</li>
                <li class="breadcrumb-item active">Consolidated UHID Record (IMS.2a / 2b)</li>
            </ol>
        </nav>
    </div>
    <?php if ($patient !== null): ?>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Print Summary
            </button>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="load_form('<?= base_url('nabh-ims/patient-record') ?>','Complete Medical Record (UHID)')">
                <i class="bi bi-search me-1"></i> Change Patient
            </button>
        </div>
    <?php endif; ?>
</div>

<section class="section mt-3">
    <!-- Patient UHID Search Card -->
    <div class="card shadow-sm mb-3">
        <div class="card-body py-3">
            <label class="form-label fw-semibold small mb-1">
                <i class="bi bi-person-badge me-1 text-primary"></i>
                Search Patient by UHID, Full Name, or Mobile Number
            </label>
            <div class="position-relative">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text"
                           class="form-control"
                           id="nabhUhidSearchInput"
                           placeholder="Type at least 2 characters (e.g. UHID, Patient Name, or Mobile)..."
                           autocomplete="off"
                           value="<?= $patient ? esc((string) ($patient['p_code'] ?? '') . ' - ' . (string) ($patient['p_fname'] ?? '')) : '' ?>">
                    <span class="input-group-text d-none" id="nabhUhidSearchSpinner">
                        <span class="spinner-border spinner-border-sm"></span>
                    </span>
                </div>
                <div id="nabhUhidSearchResults"
                     class="list-group position-absolute w-100 shadow"
                     style="z-index: 1050; max-height: 280px; overflow-y: auto; display: none;"></div>
            </div>
        </div>
    </div>

    <?php if ($patient === null): ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="card-title pt-0 mb-2">Recent Registered Patients</h6>
                <p class="text-muted small mb-3">Select a patient below or search by UHID above to open their consolidated longitudinal medical record (OPD, IPD, Diagnostics, Consents/Scans, and Missing Sheet Notes).</p>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>UHID</th>
                                <th>Patient Full Name</th>
                                <th>Mobile</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentPatients)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No patients found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentPatients as $rp): ?>
                                    <tr>
                                        <td><span class="badge bg-primary-subtle text-primary"><?= esc((string) ($rp['p_code'] ?? '')) ?></span></td>
                                        <td class="fw-semibold"><?= esc((string) ($rp['p_fname'] ?? '')) ?></td>
                                        <td><?= esc((string) ($rp['mphone1'] ?? '—')) ?></td>
                                        <td class="text-end">
                                            <button type="button"
                                                    class="btn btn-xs btn-sm btn-outline-primary"
                                                    onclick="load_form('<?= base_url('nabh-ims/patient-record/' . (int) $rp['id']) ?>','Complete Medical Record (UHID)')">
                                                <i class="bi bi-folder2-open me-1"></i> Open Record
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php if (! empty($mlcRecords)): ?>
            <div class="alert alert-danger d-flex justify-content-between align-items-center flex-wrap gap-2 py-2 px-3 mb-3">
                <div>
                    <i class="bi bi-shield-exclamation me-1"></i>
                    <strong>MEDICO-LEGAL CASE (MLC) — LEGAL HOLD:</strong>
                    <?php foreach ($mlcRecords as $mr): ?>
                        <span class="badge bg-danger ms-1"><?= esc((string) ($mr['mlc_no'] ?? '')) ?></span>
                        <span class="small">(PS: <?= esc((string) ($mr['police_station'] ?? '—')) ?>)</span>
                    <?php endforeach; ?>
                </div>
                <a href="javascript:load_form('<?= base_url('nabh-ims/mlc-register') ?>','MLC Register (IMS.4d)')" class="btn btn-sm btn-outline-danger">Open MLC Register</a>
            </div>
        <?php endif; ?>
        <!-- Patient Demographics Header -->
        <div class="card shadow-sm border-start border-4 border-primary mb-3">
            <div class="card-body py-3">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge bg-primary fs-6"><?= esc((string) ($patient['p_code'] ?? 'UHID')) ?></span>
                            <h4 class="mb-0 fw-bold"><?= esc((string) ($patient['p_fname'] ?? '')) ?></h4>
                            <?php if (! empty($patient['abha_id'])): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">ABHA: <?= esc((string) $patient['abha_id']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted small mt-2 d-flex flex-wrap gap-3">
                            <span><i class="bi bi-telephone me-1"></i><?= esc((string) ($patient['mphone1'] ?? '—')) ?></span>
                            <?php if (! empty($patient['age']) || ! empty($patient['gender'])): ?>
                                <span><i class="bi bi-person me-1"></i><?= esc((string) ($patient['gender'] ?? '')) ?> <?= ! empty($patient['age']) ? '(' . esc((string) $patient['age']) . ')' : '' ?></span>
                            <?php endif; ?>
                            <?php if (! empty($patient['p_rname'])): ?>
                                <span><i class="bi bi-people me-1"></i><?= esc((string) ($patient['p_relative'] ?? 'Rel')) ?>: <?= esc((string) $patient['p_rname']) ?></span>
                            <?php endif; ?>
                            <?php if (! empty($patient['city']) || ! empty($patient['add1'])): ?>
                                <span><i class="bi bi-geo-alt me-1"></i><?= esc(trim((string) ($patient['add1'] ?? '') . ' ' . (string) ($patient['city'] ?? ''))) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap text-center">
                        <div class="border rounded px-3 py-1 bg-light">
                            <div class="fw-bold text-primary"><?= count($opdVisits) ?></div>
                            <div class="small text-muted">OPD</div>
                        </div>
                        <div class="border rounded px-3 py-1 bg-light">
                            <div class="fw-bold text-success"><?= count($ipdAdmissions) ?></div>
                            <div class="small text-muted">IPD</div>
                        </div>
                        <div class="border rounded px-3 py-1 bg-light">
                            <div class="fw-bold text-info"><?= count($labReports) ?></div>
                            <div class="small text-muted">Lab/Rad</div>
                        </div>
                        <div class="border rounded px-3 py-1 bg-light">
                            <div class="fw-bold text-secondary"><?= count($nabhScans) ?></div>
                            <div class="small text-muted">Scans</div>
                        </div>
                        <div class="border rounded px-3 py-1 bg-light">
                            <div class="fw-bold <?= count($missingSheets) > 0 ? 'text-danger' : 'text-muted' ?>"><?= count($missingSheets) ?></div>
                            <div class="small text-muted">Missing</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Consolidated Clinical Record Tabs -->
        <div class="card shadow-sm">
            <div class="card-header bg-white pt-3 pb-0">
                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-uhid-timeline" type="button">
                            <i class="bi bi-clock-history me-1"></i> Timeline (<?= count($timeline) ?>)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-uhid-opd" type="button">
                            OPD (<?= count($opdVisits) ?>)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-uhid-ipd" type="button">
                            IPD (<?= count($ipdAdmissions) ?>)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-uhid-lab" type="button">
                            Lab &amp; Radiology (<?= count($labReports) ?>)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-uhid-scans" type="button">
                            Consents &amp; Scans (<?= count($nabhScans) ?>)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-uhid-missing" type="button">
                            <i class="bi bi-file-earmark-excel me-1 text-danger"></i> Missing Sheet Notes (<?= count($missingSheets) ?>)
                        </button>
                    </li>
                </ul>
            </div>

            <div class="card-body tab-content pt-3">
                <!-- Tab 1: Unified Chronological Timeline -->
                <div class="tab-pane fade show active" id="tab-uhid-timeline">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:145px;">Date / Time</th>
                                    <th style="width:115px;">Category</th>
                                    <th>Clinical Event / Record</th>
                                    <th style="width:105px;">Status</th>
                                    <th style="width:120px;" class="text-end">Document</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($timeline)): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-4">No clinical records found for this UHID yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($timeline as $ev): ?>
                                        <tr>
                                            <td class="text-nowrap text-muted"><?= esc((string) ($ev['date'] ?? '—')) ?></td>
                                            <td><span class="badge bg-<?= esc((string) ($ev['badge'] ?? 'secondary')) ?>"><?= esc((string) ($ev['type'] ?? '')) ?></span></td>
                                            <td>
                                                <div class="fw-semibold"><?= esc((string) ($ev['title'] ?? '')) ?></div>
                                                <div class="small text-muted"><?= esc((string) ($ev['subtitle'] ?? '')) ?></div>
                                            </td>
                                            <td><span class="badge bg-light text-dark border"><?= esc((string) ($ev['status'] ?? '')) ?></span></td>
                                            <td class="text-end">
                                                <?php if (! empty($ev['url'])): ?>
                                                    <a href="<?= esc((string) $ev['url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary py-0 px-2">
                                                        <i class="bi bi-file-earmark-pdf me-1"></i><?= esc((string) ($ev['url_label'] ?? 'Open')) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted small">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 2: OPD Visits -->
                <div class="tab-pane fade" id="tab-uhid-opd">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th>OPD Code</th>
                                    <th>Date</th>
                                    <th>Consultant</th>
                                    <th>Department / Specialty</th>
                                    <th class="text-end">Prescription</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($opdVisits)): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-3">No OPD visits recorded.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($opdVisits as $o): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= esc((string) ($o['opd_code'] ?: '#' . $o['opd_id'])) ?></td>
                                            <td><?= esc((string) ($o['apointment_date'] ?? '')) ?></td>
                                            <td><?= esc((string) ($o['doc_name'] ?? '—')) ?></td>
                                            <td><?= esc((string) ($o['doc_spec'] ?? '—')) ?></td>
                                            <td class="text-end">
                                                <a href="<?= base_url('opd_print/opd_PDF_print/' . (int) $o['opd_id']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary py-0 px-2">
                                                    <i class="bi bi-file-earmark-pdf me-1"></i>Rx PDF
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 3: IPD Admissions -->
                <div class="tab-pane fade" id="tab-uhid-ipd">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th>IPD Code</th>
                                    <th>Admission Date</th>
                                    <th>Discharge Date</th>
                                    <th>Consultant</th>
                                    <th>Status</th>
                                    <th class="text-end">Discharge Summary</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($ipdAdmissions)): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-3">No IPD admissions recorded.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($ipdAdmissions as $i): ?>
                                        <?php $discharged = (int) ($i['ipd_status'] ?? 0) === 1; ?>
                                        <tr>
                                            <td class="fw-semibold"><?= esc((string) ($i['ipd_code'] ?: '#' . $i['id'])) ?></td>
                                            <td><?= esc((string) ($i['register_date'] ?? '')) ?></td>
                                            <td><?= esc((string) ($i['discharge_date'] ?? '—')) ?></td>
                                            <td><?= esc((string) ($i['r_doc_name'] ?? '—')) ?></td>
                                            <td>
                                                <span class="badge <?= $discharged ? 'bg-secondary-subtle text-secondary' : 'bg-success-subtle text-success' ?>">
                                                    <?= $discharged ? 'Discharged' : 'Admitted' ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <?php if ($discharged): ?>
                                                    <a href="<?= base_url('Ipd_discharge/show_file3/' . (int) $i['id']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success py-0 px-2">
                                                        <i class="bi bi-file-earmark-medical me-1"></i>Discharge PDF
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted small">In-house</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 4: Lab & Radiology Reports -->
                <div class="tab-pane fade" id="tab-uhid-lab">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Modality</th>
                                    <th>Investigation / Report</th>
                                    <th>Invoice</th>
                                    <th>Status</th>
                                    <th class="text-end">Report</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($labReports)): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-3">No pathology or radiology reports recorded.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($labReports as $lr): ?>
                                        <?php $done = (int) ($lr['status'] ?? 0) === 2; ?>
                                        <tr>
                                            <td class="text-nowrap"><?= esc((string) ($lr['Request_Date'] ?? '')) ?></td>
                                            <td><span class="badge bg-info-subtle text-info border border-info-subtle"><?= esc((string) ($lr['modality_name'] ?? '')) ?></span></td>
                                            <td class="fw-semibold"><?= esc((string) ($lr['report_name'] ?? '')) ?></td>
                                            <td><?= esc((string) ($lr['invoice_code'] ?? '—')) ?></td>
                                            <td><span class="badge <?= $done ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?>"><?= $done ? 'Completed' : 'Pending' ?></span></td>
                                            <td class="text-end">
                                                <?php if ($done): ?>
                                                    <a href="<?= base_url('diagnosis/print-single-report/' . (int) $lr['id']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary py-0 px-2">
                                                        <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted small">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 5: NABH Consents & Scans -->
                <div class="tab-pane fade" id="tab-uhid-scans">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th>Uploaded At</th>
                                    <th>NABH Code</th>
                                    <th>Document Title</th>
                                    <th>IPD ID</th>
                                    <th>File</th>
                                    <th class="text-end">View</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($nabhScans)): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-3">No scanned NABH consents or uploaded documents found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($nabhScans as $sc): ?>
                                        <tr>
                                            <td class="text-nowrap"><?= esc((string) ($sc['display_date'] ?? '—')) ?></td>
                                            <td><span class="badge bg-secondary-subtle text-secondary"><?= esc((string) ($sc['nabh_category'] ?? '')) ?></span></td>
                                            <td class="fw-semibold"><?= esc((string) ($sc['category_title'] ?? '')) ?></td>
                                            <td><?= ! empty($sc['ipd_id']) ? '#' . esc((string) $sc['ipd_id']) : '—' ?></td>
                                            <td class="small text-muted"><?= esc((string) ($sc['file_name'] ?? '')) ?></td>
                                            <td class="text-end">
                                                <?php if (! empty($sc['file_path'])): ?>
                                                    <a href="<?= base_url(ltrim((string) $sc['file_path'], '/')) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                                        <i class="bi bi-box-arrow-up-right me-1"></i>Open
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 6: Missing Sheet Notes (IMS.2b) -->
                <div class="tab-pane fade" id="tab-uhid-missing">
                    <?php if (! $missingTableExists): ?>
                        <div class="alert alert-warning mb-0">
                            Table <code>nabh_missing_sheet_notes</code> does not exist yet. Run <code>php spark migrate</code> on the server to enable Missing Sheet Notes.
                        </div>
                    <?php else: ?>
                        <div class="card bg-light border mb-3">
                            <div class="card-body py-3">
                                <h6 class="fw-bold mb-2"><i class="bi bi-plus-circle me-1 text-danger"></i>Log Missing Sheet / Hybrid File Note (NABH IMS.2b)</h6>
                                <form id="nabhMissingSheetForm" class="row g-2 align-items-end">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="patient_id" value="<?= (int) $patient['id'] ?>">
                                    <input type="hidden" name="uhid" value="<?= esc((string) ($patient['p_code'] ?? '')) ?>">
                                    <div class="col-md-2 col-6">
                                        <label class="form-label small mb-1">Encounter Type</label>
                                        <select class="form-select form-select-sm" name="encounter_type">
                                            <option value="IPD">IPD</option>
                                            <option value="OPD">OPD</option>
                                            <option value="OT">OT / Surgery</option>
                                            <option value="LAB">Diagnostics</option>
                                            <option value="OTHER">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 col-6">
                                        <label class="form-label small mb-1">Encounter ID (Optional)</label>
                                        <input type="number" class="form-control form-control-sm" name="encounter_id" placeholder="IPD / OPD ID">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small mb-1">Missing Sheet / Form Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" name="sheet_name" list="nabhSheetPresets" placeholder="e.g. Signed Consent NABH-IPD-02" required>
                                        <datalist id="nabhSheetPresets">
                                            <option value="Initial Medical Assessment (NABH-IPD-01)">
                                            <option value="General Informed Consent (NABH-IPD-02)">
                                            <option value="Surgical Consent (NABH-IPD-03)">
                                            <option value="Anaesthesia Record (NABH-IPD-04)">
                                            <option value="Operation / Procedure Notes">
                                            <option value="Nursing Care / Vitals Sheet">
                                            <option value="External Lab / Imaging Report">
                                        </datalist>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Reason / Location / Action Note <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" name="note" placeholder="Why sheet is missing or where physical copy is kept" required>
                                    </div>
                                    <div class="col-md-1">
                                        <button type="submit" class="btn btn-sm btn-danger w-100" id="btnSaveMissingSheet">Log</button>
                                    </div>
                                </form>
                                <div id="nabhMissingSheetMsg" class="mt-2"></div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle mb-0" style="font-size: 13px;">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:145px;">Logged At</th>
                                        <th style="width:110px;">Encounter</th>
                                        <th style="width:220px;">Missing Sheet</th>
                                        <th>Explanation / Action Note</th>
                                        <th style="width:130px;">Recorded By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($missingSheets)): ?>
                                        <tr><td colspan="5" class="text-center text-muted py-3">No missing sheet notes logged for this UHID.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($missingSheets as $ms): ?>
                                            <tr>
                                                <td class="text-nowrap"><?= esc((string) ($ms['created_at'] ?? '')) ?></td>
                                                <td><span class="badge bg-danger-subtle text-danger"><?= esc((string) ($ms['encounter_type'] ?? 'IPD')) ?><?= ! empty($ms['encounter_id']) ? ' #' . esc((string) $ms['encounter_id']) : '' ?></span></td>
                                                <td class="fw-semibold"><?= esc((string) ($ms['sheet_name'] ?? '')) ?></td>
                                                <td><?= esc((string) ($ms['note'] ?? '')) ?></td>
                                                <td><?= esc((string) ($ms['recorded_by'] ?? '')) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>

<script>
(function() {
    var searchInput = document.getElementById('nabhUhidSearchInput');
    var resultsBox = document.getElementById('nabhUhidSearchResults');
    var spinner = document.getElementById('nabhUhidSearchSpinner');
    var searchUrl = '<?= base_url('nabh-ims/patient-record/search') ?>';
    var recordBaseUrl = '<?= base_url('nabh-ims/patient-record') ?>';
    var timer = null;

    function escHtml(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    if (searchInput && resultsBox) {
        searchInput.addEventListener('input', function() {
            clearTimeout(timer);
            var q = (this.value || '').trim();
            if (q.length < 2) {
                resultsBox.style.display = 'none';
                resultsBox.innerHTML = '';
                return;
            }
            if (spinner) spinner.classList.remove('d-none');
            timer = setTimeout(function() {
                fetch(searchUrl + '?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (spinner) spinner.classList.add('d-none');
                    var items = (data && Array.isArray(data.items)) ? data.items : [];
                    if (items.length === 0) {
                        resultsBox.innerHTML = '<div class="list-group-item text-muted small">No matching patients found.</div>';
                        resultsBox.style.display = 'block';
                        return;
                    }
                    resultsBox.innerHTML = items.map(function(p) {
                        return '<button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" data-pid="' + p.id + '">'
                            + '<div><span class="badge bg-primary-subtle text-primary me-2">' + escHtml(p.p_code || ('#' + p.id)) + '</span>'
                            + '<strong>' + escHtml(p.p_fname || '') + '</strong></div>'
                            + '<span class="small text-muted">' + escHtml(p.mphone1 || '') + '</span>'
                            + '</button>';
                    }).join('');
                    resultsBox.style.display = 'block';
                    resultsBox.querySelectorAll('[data-pid]').forEach(function(btn) {
                        btn.addEventListener('click', function() {
                            var pid = this.getAttribute('data-pid');
                            resultsBox.style.display = 'none';
                            load_form(recordBaseUrl + '/' + pid, 'Complete Medical Record (UHID)');
                        });
                    });
                })
                .catch(function() {
                    if (spinner) spinner.classList.add('d-none');
                });
            }, 250);
        });

        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !resultsBox.contains(e.target)) {
                resultsBox.style.display = 'none';
            }
        });
    }

    var missingForm = document.getElementById('nabhMissingSheetForm');
    if (missingForm) {
        missingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var btn = document.getElementById('btnSaveMissingSheet');
            var msg = document.getElementById('nabhMissingSheetMsg');
            if (btn) btn.disabled = true;

            fetch('<?= base_url('nabh-ims/patient-record/missing-sheet') ?>', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(missingForm),
                credentials: 'same-origin'
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res && res.csrfName && res.csrfHash) {
                    var csrfInput = missingForm.querySelector('input[name="' + res.csrfName + '"]');
                    if (csrfInput) csrfInput.value = res.csrfHash;
                }
                if (!res || !res.ok) {
                    if (msg) msg.innerHTML = '<div class="alert alert-danger py-1 px-2 small mb-0">' + escHtml((res && res.message) || 'Unable to save note.') + '</div>';
                    return;
                }
                var pid = missingForm.querySelector('input[name="patient_id"]').value;
                load_form(recordBaseUrl + '/' + pid, 'Complete Medical Record (UHID)');
            })
            .catch(function() {
                if (msg) msg.innerHTML = '<div class="alert alert-danger py-1 px-2 small mb-0">Request failed. Please try again.</div>';
            })
            .finally(function() {
                if (btn) btn.disabled = false;
            });
        });
    }
})();
</script>
