<?php
$ipd = $ipd_info ?? null;
$ipdId = (int) ($ipd->id ?? 0);
$csrfName = csrf_token();
$csrfHash = csrf_hash();
$insuranceLabel = trim((string) ($ipd->ins_company_name ?? ''));
$schemeLabel = trim((string) ($ipd->org_insurance_comp ?? ''));
$caseLabel = strtolower(trim($insuranceLabel . ' ' . $schemeLabel));
$isAyushmanCase = strpos($caseLabel, 'ayushman') !== false || strpos($caseLabel, 'pmjay') !== false || strpos($caseLabel, 'bharat') !== false;
$ayushmanCollapseClass = $isAyushmanCase ? 'accordion-collapse collapse show' : 'accordion-collapse collapse';
$ayushmanButtonClass = $isAyushmanCase ? 'accordion-button' : 'accordion-button collapsed';
$ayushmanChecklistItems = $ayushman_checklist_items ?? [];
$nhcxOrg = is_array($nhcx_org_case ?? null) ? $nhcx_org_case : [];
$nhcxClaimId = (int) ($nhcxOrg['nhcx_claim_id'] ?? 0);
$nhcxClaimNo = trim((string) ($nhcxOrg['nhcx_claim_no'] ?? ($ipd->insurance_no_2 ?? '')));
$nhcxOrgStatus = trim((string) ($nhcxOrg['org_approved_status'] ?? ($ipd->org_approved_status ?? 'Under Process')));
$nhcxOrgApprAmt = (float) ($nhcxOrg['org_approved_amount'] ?? ($ipd->org_approved_amount ?? 0));
$isNhcxCase = $nhcxClaimId > 0 || $nhcxClaimNo !== '';
?>

<style>
    /* Select2 - match Bootstrap form-select-sm sizing */
    #package_list_id + .select2-container .select2-selection--single {
        height: calc(1.5em + 0.5rem + 2px);
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
        border: 1px solid #ced4da;
        border-radius: 0.25rem;
    }
    #package_list_id + .select2-container .select2-selection--single .select2-selection__rendered {
        line-height: calc(1.5em + 0.5rem);
        padding-left: 0.4rem;
        color: #212529;
    }
    #package_list_id + .select2-container .select2-selection--single .select2-selection__arrow {
        height: calc(1.5em + 0.5rem);
        top: 0;
    }
    #package_list_id + .select2-container--open .select2-selection--single {
        border-color: #86b7fe;
        outline: 0;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
    }
    .select2-dropdown {
        border: 1px solid #ced4da;
        border-radius: 0.25rem;
        font-size: 0.875rem;
    }
    .select2-container--default .select2-search--dropdown .select2-search__field {
        border: 1px solid #ced4da;
        border-radius: 0.2rem;
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
    }
    .select2-results__option--highlighted {
        background-color: #0d6efd !important;
    }
</style>

<?php if ($isNhcxCase) : ?>
<!-- Live NHCX / PMJAY Claim & Approved Package Sync Card -->
<div class="card border-0 shadow-sm mb-3" style="border-left: 4px solid #0d6efd !important;" id="ipdNhcxSyncCard">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="fw-bold text-primary"><i class="bi bi-shield-check me-1"></i>NHCX / PMJAY Live Pre-Auth &amp; Claim Status</span>
            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle font-monospace"><?= esc($nhcxClaimNo !== '' ? $nhcxClaimNo : ('Claim #' . $nhcxClaimId)) ?></span>
            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle" id="ipdNhcxStatusBadge">
                <?= esc($nhcxOrgStatus) ?><?= $nhcxOrgApprAmt > 0 ? ' · ₹' . number_format($nhcxOrgApprAmt, 0) : '' ?>
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" id="btnIpdNhcxRefresh" onclick="ipdLoadNhcxSnapshot()">
                <i class="bi bi-arrow-clockwise me-1"></i>Sync Bridge
            </button>
            <button type="button" class="btn btn-sm btn-primary py-0 px-2" onclick="load_form('<?= base_url('nhcx/workspace') ?>','NHCX / PMJAY Workspace')">
                <i class="bi bi-box-arrow-up-right me-1"></i>Open NHCX Workspace
            </button>
        </div>
    </div>
    <div class="card-body py-2 px-3">
        <!-- Lifecycle Checklist Strip -->
        <div class="d-flex flex-wrap gap-2 mb-2" id="ipdNhcxLifecycleStrip">
            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle"><i class="bi bi-check-circle-fill me-1"></i>Eligibility</span>
            <span class="badge bg-light text-dark border" id="nhcxStepKyc"><i class="bi bi-hourglass-split me-1"></i>ABDM M1 KYC</span>
            <span class="badge <?= (int) ($ipd->preauth_send ?? 0) === 1 ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-light text-dark border' ?>" id="nhcxStepPreauth"><i class="bi bi-send-check me-1"></i>Pre-Auth</span>
            <span class="badge bg-light text-dark border" id="nhcxStepDocs"><i class="bi bi-paperclip me-1"></i>Docs</span>
            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle"><i class="bi bi-hospital me-1"></i>IPD: <?= esc($ipd->ipd_code ?? '') ?></span>
            <span class="badge <?= (int) ($ipd->ipd_status ?? 0) === 1 ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-light text-muted border' ?>"><i class="bi bi-box-arrow-right me-1"></i><?= (int) ($ipd->ipd_status ?? 0) === 1 ? 'Discharged' : 'Admitted' ?></span>
            <span class="badge bg-light text-muted border" id="nhcxStepClaim"><i class="bi bi-file-earmark-check me-1"></i>Final Claim</span>
        </div>
        <!-- Approved NHCX Packages with 1-Click Import -->
        <div id="ipdNhcxPackagesArea" class="small text-muted">
            <span class="spinner-border spinner-border-sm text-primary me-1"></span>Checking sanctioned NHCX package(s) from ABDM Bridge...
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
        <strong class="text-dark"><i class="bi bi-box-seam text-primary me-1"></i>IPD Package</strong>
        <span class="small text-muted">Applied packages are included in the IPD bill</span>
    </div>
    <div class="card-body">
        <div class="table-responsive mb-3">
            <table class="table table-striped table-sm align-middle">
                <thead>
                    <tr>
                        <th style="width: 40px">#</th>
                        <th>Package Name</th>
                        <th style="width: 140px">Amount</th>
                        <th style="width: 180px"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (! empty($ipd_packages)) : ?>
                        <?php $srNo = 1; ?>
                        <?php foreach ($ipd_packages as $row) : ?>
                            <?php
                            $isAyushmanRow = stripos((string) ($row->package_desc ?? ''), 'Ayushman') !== false
                                || stripos((string) ($row->comment ?? ''), 'Ayushman Code:') !== false;
                            ?>
                            <tr>
                                <td><?= $srNo++ ?></td>
                                <td>
                                    <?= esc($row->package_name ?? '') ?>
                                    <?php if ($isAyushmanRow) : ?>
                                        <span class="badge bg-success ms-1">Ayushman</span>
                                    <?php endif; ?>
                                    <?php if (! empty($row->org_code ?? '')) : ?>
                                        <span class="badge bg-info text-dark ms-1"><?= esc($row->org_code ?? '') ?></span>
                                    <?php endif; ?>
                                    <?php if (! empty($row->package_desc ?? $row->comment ?? '')) : ?>
                                        <br><em><?= esc($row->package_desc ?? $row->comment ?? '') ?></em>
                                    <?php endif; ?>
                                    <?php if (! empty($row->comment ?? '') && ($row->comment ?? '') !== ($row->package_desc ?? '')) : ?>
                                        <br><small class="text-muted"><?= esc($row->comment ?? '') ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <input class="form-control form-control-sm" style="width: 120px" id="input_amt_<?= (int) ($row->id ?? 0) ?>" value="<?= esc($row->package_Amount ?? 0) ?>" type="number" step="1" />
                                </td>
                                <td>
                                    <button type="button" class="btn btn-primary btn-sm" onclick="ipdPackageUpdate(<?= (int) ($row->id ?? 0) ?>)">Update</button>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="ipdPackageRemove(<?= (int) ($row->id ?? 0) ?>)">-Remove</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted">No packages found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="accordion" id="accordion_package">
            <div class="accordion-item">
                <h2 class="accordion-header" id="heading_package_manual">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_package_manual" aria-expanded="false">
                        Manual Package
                    </button>
                </h2>
                <div id="collapse_package_manual" class="accordion-collapse collapse" aria-labelledby="heading_package_manual" data-bs-parent="#accordion_package">
                    <div class="accordion-body">
                        <div class="row g-2">
                            <div class="col-md-12">
                                <label class="form-label">Package Name</label>
                                <input class="form-control form-control-sm" id="input_pakage_name_m" value="" type="text" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Comment</label>
                                <input class="form-control form-control-sm" id="input_Package_comment_m" value="" type="text" />
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Rate</label>
                                <input class="form-control form-control-sm" id="input_amount_m" value="0.00" type="number" step="0.01" />
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="button" class="btn btn-primary btn-sm" onclick="ipdPackageAddManual()">Add in List</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header" id="heading_package_list">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_package_list" aria-expanded="false">
                        Package List
                    </button>
                </h2>
                <div id="collapse_package_list" class="accordion-collapse collapse" aria-labelledby="heading_package_list" data-bs-parent="#accordion_package">
                    <div class="accordion-body">
                        <div class="row g-2">
                            <div class="col-md-12">
                                <label class="form-label">Package Name</label>
                                <select class="form-select form-select-sm select2" id="package_list_id" onchange="ipdPackageSetRate()" style="width:100%">
                                    <option value="">Select</option>
                                    <?php foreach ($package_list ?? [] as $row) : ?>
                                        <?php $displayAmount = (float) ($row->amount1 ?? $row->Pakage_Min_Amount ?? 0); ?>
                                        <option value="<?= esc($row->id ?? '') ?>" data-rate="<?= esc($displayAmount) ?>">
                                            <?= esc(($row->ipd_pakage_name ?? '') . '  : ' . ($row->org_code ?? '')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Amount</label>
                                <input class="form-control form-control-sm" id="input_amount_p" value="0.00" type="number" step="0.01" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Comment</label>
                                <input class="form-control form-control-sm" id="input_comment_p" value="" type="text" />
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="button" class="btn btn-primary btn-sm" onclick="ipdPackageAddPredefine()">Add in List</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php if ($isAyushmanCase) : ?>
            <div class="accordion-item">
                <h2 class="accordion-header" id="heading_package_checklist">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_package_checklist" aria-expanded="true">
                        Ayushman Preauth Checklist
                    </button>
                </h2>
                <div id="collapse_package_checklist" class="accordion-collapse collapse show" aria-labelledby="heading_package_checklist" data-bs-parent="#accordion_package">
                    <div class="accordion-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" id="ayushman_preauth_send" <?= (int) ($ipd->preauth_send ?? 0) === 1 ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="ayushman_preauth_send">Preauth Sent</label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" id="ayushman_doc_recd" <?= (int) ($ipd->doc_recd ?? 0) === 1 ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="ayushman_doc_recd">Documents Received</label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" id="ayushman_final_bill_send" <?= (int) ($ipd->final_bill_send ?? 0) === 1 ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="ayushman_final_bill_send">Final Bill Sent</label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Approval Status</label>
                                <select class="form-select form-select-sm" id="ayushman_org_status">
                                    <?php
                                    $currentOrgStatus = trim((string) ($ipd->org_approved_status ?? 'Under Process'));
                                    $statusOptions = ['Under Process', 'Pre-Auth Approved', 'Query', 'Approved', 'Deny'];
                                    if ($currentOrgStatus !== '' && ! in_array($currentOrgStatus, $statusOptions, true)) {
                                        $statusOptions[] = $currentOrgStatus;
                                    }
                                    ?>
                                    <?php foreach ($statusOptions as $statusLabel) : ?>
                                        <option value="<?= esc($statusLabel) ?>" <?= $currentOrgStatus === $statusLabel ? 'selected' : '' ?>><?= esc($statusLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Case Remark</label>
                                <textarea class="form-control form-control-sm" rows="2" id="ayushman_case_remark"><?= esc((string) ($ipd->remark ?? '')) ?></textarea>
                            </div>
                        </div>

                        <div class="table-responsive mt-3">
                            <table class="table table-bordered table-sm align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Selected Procedure</th>
                                        <th>Speciality</th>
                                        <th>Preauth</th>
                                        <th>Pre Investigations</th>
                                        <th>Post Investigations</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (! empty($ayushmanChecklistItems)) : ?>
                                        <?php foreach ($ayushmanChecklistItems as $item) : ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold"><?= esc(($item['procedure_name'] ?? '') . ' [' . ($item['procedure_code'] ?? '') . ']') ?></div>
                                                    <div class="small text-muted">Package: <?= esc($item['package_name'] ?? '') ?></div>
                                                </td>
                                                <td><?= esc(($item['speciality_name'] ?? '') . ' [' . ($item['speciality_code'] ?? '') . ']') ?></td>
                                                <td><?= (int) ($item['preauth_required'] ?? 0) === 1 ? '<span class="badge bg-warning text-dark">Required</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                                                <td><?= esc((string) ($item['pre_investigations'] ?? '-')) ?></td>
                                                <td><?= esc((string) ($item['post_investigations'] ?? '-')) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else : ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No Ayushman procedures have been added to this IPD package list yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3 d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-primary btn-sm" onclick="ipdAyushmanSaveChecklist()">Save Checklist</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ipdAyushmanClaimSheetPreview()">Preview Claim Sheet</button>
                            <button type="button" class="btn btn-outline-success btn-sm" onclick="ipdAyushmanClaimSheetExport()">Export Claim Sheet</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header" id="heading_package_ayushman">
                    <button class="<?= $ayushmanButtonClass ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_package_ayushman" aria-expanded="<?= $isAyushmanCase ? 'true' : 'false' ?>">
                        Ayushman Bharat Treatment Search
                    </button>
                </h2>
                <div id="collapse_package_ayushman" class="<?= $ayushmanCollapseClass ?>" aria-labelledby="heading_package_ayushman" data-bs-parent="#accordion_package">
                    <div class="accordion-body">
                        <div class="alert <?= $isAyushmanCase ? 'alert-success' : 'alert-secondary' ?> py-2 mb-3">
                            <div><strong>Insurance:</strong> <?= esc($insuranceLabel !== '' ? $insuranceLabel : 'Not set') ?></div>
                            <div><strong>Scheme:</strong> <?= esc($schemeLabel !== '' ? $schemeLabel : 'Not set') ?></div>
                            <div><strong>Preauth Status:</strong> <?= esc((string) ($ipd->org_approved_status ?? 'Under Process')) ?></div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Speciality</label>
                                <select class="form-select form-select-sm" id="ayushman_speciality_code">
                                    <option value="">All</option>
                                    <?php foreach ($ayushman_specialities ?? [] as $speciality) : ?>
                                        <option value="<?= esc($speciality['speciality_code'] ?? '') ?>">
                                            <?= esc(($speciality['speciality_name'] ?? '') . ' [' . ($speciality['speciality_code'] ?? '') . ']') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Procedure Search</label>
                                <input class="form-control form-control-sm" id="ayushman_search_query" type="text" placeholder="Procedure name or code" />
                            </div>
                            <div class="col-md-3 d-flex align-items-end gap-2">
                                <button type="button" class="btn btn-success btn-sm" onclick="ipdAyushmanSearch()">Search</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ipdAyushmanClear()">Clear</button>
                            </div>
                        </div>
                        <div id="ayushman_search_summary" class="small text-muted mb-2">Search imported Ayushman Bharat treatment list and add the selected treatment as an IPD package entry.</div>
                        <div class="table-responsive">
                            <table class="table table-striped table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Procedure</th>
                                        <th>Speciality</th>
                                        <th>Mapped Package</th>
                                        <th>Amount</th>
                                        <th>Preauth</th>
                                        <th style="width: 170px"></th>
                                    </tr>
                                </thead>
                                <tbody id="ayushman_search_results">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">Run a search to view Ayushman treatments.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card border-top border-3 border-info mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Pharmacy Bills Package Mapping</strong>
        <span class="small text-muted">Select whether pharmacy bill is covered In Package or billed to IPD</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Invoice Code</th>
                        <th>Date</th>
                        <th class="text-end">Amount</th>
                        <th class="text-center">Bill Type</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (! empty($medical_bills)) : ?>
                        <?php $medicalSrNo = 1; ?>
                        <?php foreach ($medical_bills as $medicalBill) : ?>
                            <?php $includeInBill = (int) ($medicalBill->ipd_credit_type ?? 1) === 1; ?>
                            <tr>
                                <td><?= $medicalSrNo++ ?></td>
                                <td>
                                    <?= esc($medicalBill->inv_med_code ?? $medicalBill->id ?? '') ?>
                                    <?php if ((int) ($medicalBill->payment_status ?? 0) > 0) : ?>
                                        <span class="badge bg-success ms-1">Paid</span>
                                    <?php else : ?>
                                        <span class="badge bg-warning text-dark ms-1">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc((string) ($medicalBill->inv_date ?? '')) ?></td>
                                <td class="text-end"><?= esc(number_format((float) ($medicalBill->net_amount ?? 0), 2)) ?></td>
                                <td class="text-center">
                                    <select class="form-select form-select-sm d-inline-block" style="width: auto; min-width: 210px; font-weight: 600;" onchange="ipdPackageMedicalBillChangeType(this, <?= (int) ($medicalBill->id ?? 0) ?>)">
                                        <option value="1" <?= $includeInBill ? 'selected' : '' ?>>✓ Include in IPD Bill (Normal)</option>
                                        <option value="0" <?= ! $includeInBill ? 'selected' : '' ?>>📦 In Package (Covered)</option>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">No pharmacy bills found for this IPD.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="ayushmanMappingModal" tabindex="-1" aria-labelledby="ayushmanMappingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ayushmanMappingModalLabel">Map Ayushman Procedure to Internal Package</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="ayushman_mapping_item_id" value="0" />
                <div class="mb-3">
                    <div class="fw-semibold" id="ayushman_mapping_title">Select a procedure</div>
                    <div class="small text-muted" id="ayushman_mapping_meta"></div>
                </div>
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label">Internal Package</label>
                        <select class="form-select" id="ayushman_mapping_package_id">
                            <option value="0">Not linked</option>
                            <?php foreach ($all_package_options ?? [] as $row) : ?>
                                <option value="<?= (int) ($row['id'] ?? 0) ?>">
                                    <?= esc(trim((string) ($row['pakage_group_name'] ?? '')) . ' | ' . trim((string) ($row['ipd_pakage_name'] ?? '')) . ' | Rs. ' . number_format((float) ($row['Pakage_Min_Amount'] ?? 0), 2)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="ipdAyushmanSaveMapping()">Save Mapping</button>
            </div>
        </div>
    </div>
</div>

<script>
    var ipdPackageCsrfName = '<?= esc($csrfName) ?>';
    var ipdPackageCsrfHash = '<?= esc($csrfHash) ?>';
    var ipdPackageBaseUrl = '<?= base_url() ?>';
    var ipdPackageIpdId = <?= (int) $ipdId ?>;
    var ipdAyushmanSearchUrl = '<?= site_url('billing/ipd/panel/' . $ipdId . '/ayushman/search') ?>';
    var ipdAyushmanMapUrlBase = '<?= site_url('billing/ipd/panel/' . $ipdId . '/ayushman/map') ?>';
    var ipdAyushmanChecklistUrl = '<?= site_url('billing/ipd/panel/' . $ipdId . '/ayushman/checklist') ?>';
    var ipdAyushmanClaimSheetUrl = '<?= site_url('billing/ipd/panel/' . $ipdId . '/ayushman/claim-sheet') ?>';
    var ipdMedicalBillCreditTypeUrlBase = '<?= site_url('billing/ipd/medical-bill/credit-type') ?>';
    var ipdAyushmanResults = {};

    // Initialize Select2 on package list select
    (function initPackageSelect2() {
        if (window.jQuery && $.fn && $.fn.select2) {
            $('#package_list_id').select2({
                placeholder: 'Search package...',
                allowClear: true,
                width: '100%'
            }).on('select2:select select2:clear', function() {
                ipdPackageSetRate();
            });
        }
    })();

    function normalizeText(value) {
        return String(value || '')
            .toLowerCase()
            .replace(/[^a-z0-9\s]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function scorePackageSuggestion(procedureName, packageName) {
        var p = normalizeText(procedureName);
        var q = normalizeText(packageName);
        if (!p || !q) {
            return 0;
        }

        var score = 0;
        if (q.indexOf(p) >= 0 || p.indexOf(q) >= 0) {
            score += 8;
        }

        var pWords = p.split(' ');
        var qWords = q.split(' ');
        pWords.forEach(function(word) {
            if (word.length >= 4 && qWords.indexOf(word) >= 0) {
                score += 2;
            }
        });

        return score;
    }

    function ipdAyushmanSuggestPackageId(procedureName) {
        var select = document.getElementById('ayushman_mapping_package_id');
        if (!select) {
            return 0;
        }

        var bestId = 0;
        var bestScore = 0;
        for (var i = 0; i < select.options.length; i++) {
            var option = select.options[i];
            var id = parseInt(option.value || '0', 10);
            if (id <= 0) {
                continue;
            }
            var score = scorePackageSuggestion(procedureName, option.text || '');
            if (score > bestScore) {
                bestScore = score;
                bestId = id;
            }
        }

        return bestScore >= 4 ? bestId : 0;
    }

    function ipdPackageReload() {
        load_form_div('<?= base_url('billing/ipd/panel/' . $ipdId . '/tab/package') ?>', 'tab_package_content');
    }

    function ipdPackageSetRate() {
        var select = document.getElementById('package_list_id');
        var rateInput = document.getElementById('input_amount_p');
        if (!select || !rateInput) {
            return;
        }
        var selected = select.options[select.selectedIndex];
        var rate = selected ? selected.getAttribute('data-rate') : 0;
        rateInput.value = rate || 0;
    }

    function ipdPackageAddManual() {
        var payload = {};
        payload[ipdPackageCsrfName] = ipdPackageCsrfHash;
        payload.package_name = document.getElementById('input_pakage_name_m').value;
        payload.package_id = 1;
        payload.input_amount = document.getElementById('input_amount_m').value;
        payload.comment = document.getElementById('input_Package_comment_m').value;

        $.post(ipdPackageBaseUrl + 'billing/ipd/package/add/' + ipdPackageIpdId, payload, function() {
            ipdPackageReload();
        });
    }

    function ipdPackageAddPredefine() {
        var payload = {};
        payload[ipdPackageCsrfName] = ipdPackageCsrfHash;
        payload.package_name = $('#package_list_id option:selected').text();
        payload.package_id = document.getElementById('package_list_id').value;
        payload.input_amount = document.getElementById('input_amount_p').value;
        payload.comment = document.getElementById('input_comment_p').value;

        if (!payload.package_id) {
            alert('Select a package.');
            return;
        }

        $.post(ipdPackageBaseUrl + 'billing/ipd/package/add/' + ipdPackageIpdId, payload, function() {
            ipdPackageReload();
        });
    }

    function ipdPackageMedicalBillChangeType(select, invoiceId) {
        var val = parseInt(select.value, 10);
        var payload = {};
        payload[ipdPackageCsrfName] = ipdPackageCsrfHash;
        payload.ipd_id = ipdPackageIpdId;
        payload.ipd_credit_type = val;
        select.disabled = true;

        $.post(ipdMedicalBillCreditTypeUrlBase + '/' + invoiceId, payload, function(resp) {
            if (!resp || !resp.ok) {
                select.value = val === 1 ? '0' : '1';
                alert((resp && resp.error) ? resp.error : 'Unable to update pharmacy bill option.');
                return;
            }
            // Update dashboard summary cards if function exists
            if (resp.summary && typeof ipdMedicalBillsUpdateDashboardCards === 'function') {
                ipdMedicalBillsUpdateDashboardCards(resp.summary);
            }
            ipdPackageReload();
        }).fail(function(xhr) {
            select.value = val === 1 ? '0' : '1';
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to update pharmacy bill option.';
            alert(msg);
        }).always(function() {
            select.disabled = false;
        });
    }

    function ipdAyushmanRenderResults(items) {
        var tbody = $('#ayushman_search_results');
        tbody.empty();
        ipdAyushmanResults = {};

        if (!items || !items.length) {
            tbody.append('<tr><td colspan="6" class="text-center text-muted">No Ayushman treatment matched the search.</td></tr>');
            $('#ayushman_search_summary').text('No matching treatments found.');
            return;
        }

        $('#ayushman_search_summary').text(items.length + ' treatment(s) found.');

        items.forEach(function(item) {
            ipdAyushmanResults[String(item.id)] = item;

            var procedure = $('<div></div>');
            procedure.append($('<div class="fw-semibold"></div>').text((item.procedure_name || '') + ' [' + (item.procedure_code || '') + ']'));

            var meta = [];
            if (item.procedure_type) {
                meta.push('Type: ' + item.procedure_type);
            }
            if (Number(item.government_reserved || 0) === 1) {
                meta.push('Government Reserved');
            }
            if (item.pre_investigations) {
                meta.push('Pre: ' + item.pre_investigations);
            }
            if (item.post_investigations) {
                meta.push('Post: ' + item.post_investigations);
            }
            if (meta.length > 0) {
                procedure.append($('<div class="small text-muted"></div>').text(meta.join(' | ')));
            }

            var linkedText = item.linked_package_name ? item.linked_package_name : 'Not linked';
            var linkedCell = $('<td></td>');
            linkedCell.append($('<div></div>').text(linkedText));
            linkedCell.append($('<button type="button" class="btn btn-outline-primary btn-sm mt-1">Map</button>').attr('onclick', 'ipdAyushmanOpenMapping(' + Number(item.id || 0) + ')'));

            var row = $('<tr></tr>');
            row.append($('<td></td>').append(procedure));
            row.append($('<td></td>').text((item.speciality_name || '') + ' [' + (item.speciality_code || '') + ']'));
            row.append(linkedCell);
            row.append($('<td class="text-end"></td>').text(Number(item.package_amount || 0).toFixed(2)));
            row.append($('<td></td>').html(Number(item.preauth_required || 0) === 1 ? '<span class="badge bg-warning text-dark">Yes</span>' : '<span class="badge bg-secondary">No</span>'));
            row.append($('<td></td>').html('<button type="button" class="btn btn-success btn-sm">Add</button>').find('button').attr('onclick', 'ipdAyushmanAdd(' + Number(item.id || 0) + ')').end());
            tbody.append(row);
        });
    }

    function ipdAyushmanOpenMapping(itemId) {
        var item = ipdAyushmanResults[String(itemId)] || null;
        if (!item) {
            alert('Ayushman treatment not found in current result list.');
            return;
        }

        $('#ayushman_mapping_item_id').val(itemId);
        $('#ayushman_mapping_title').text((item.procedure_name || '') + ' [' + (item.procedure_code || '') + ']');
        var selectedPackageId = Number(item.linked_package_id || 0);
        var suggestedPackageId = 0;
        if (selectedPackageId <= 0) {
            suggestedPackageId = ipdAyushmanSuggestPackageId(item.procedure_name || '');
            if (suggestedPackageId > 0) {
                selectedPackageId = suggestedPackageId;
            }
        }

        $('#ayushman_mapping_package_id').val(String(selectedPackageId || 0));

        var metaText = (item.speciality_name || '') + ' | Current link: ' + (item.linked_package_name || 'Not linked');
        if (suggestedPackageId > 0) {
            var suggestedText = $('#ayushman_mapping_package_id option:selected').text() || '';
            metaText += ' | Suggested: ' + suggestedText;
        }
        $('#ayushman_mapping_meta').text(metaText);

        var modalEl = document.getElementById('ayushmanMappingModal');
        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }

    function ipdAyushmanSaveMapping() {
        var itemId = parseInt($('#ayushman_mapping_item_id').val() || '0', 10);
        if (itemId <= 0) {
            alert('Select an Ayushman procedure first.');
            return;
        }

        var payload = {};
        payload[ipdPackageCsrfName] = ipdPackageCsrfHash;
        payload.linked_package_id = $('#ayushman_mapping_package_id').val() || 0;

        $.post(ipdAyushmanMapUrlBase + '/' + itemId, payload, function(resp) {
            if (!resp || !resp.ok) {
                alert((resp && resp.error) ? resp.error : 'Unable to save mapping');
                return;
            }

            var item = ipdAyushmanResults[String(itemId)] || null;
            if (item) {
                item.linked_package_id = Number(resp.linked_package_id || 0);
                item.linked_package_name = resp.linked_package_name || '';
            }

            var modalEl = document.getElementById('ayushmanMappingModal');
            var modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) {
                modal.hide();
            }

            ipdAyushmanSearch();
        }, 'json').fail(function(xhr) {
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to save mapping';
            alert(msg);
        });
    }

    function ipdAyushmanSaveChecklist() {
        var payload = {};
        payload[ipdPackageCsrfName] = ipdPackageCsrfHash;
        payload.preauth_send = $('#ayushman_preauth_send').is(':checked') ? 1 : 0;
        payload.doc_recd = $('#ayushman_doc_recd').is(':checked') ? 1 : 0;
        payload.final_bill_send = $('#ayushman_final_bill_send').is(':checked') ? 1 : 0;
        payload.org_approved_status = $('#ayushman_org_status').val() || 'Under Process';
        payload.remark = $('#ayushman_case_remark').val() || '';

        $.post(ipdAyushmanChecklistUrl, payload, function(resp) {
            if (!resp || !resp.ok) {
                alert((resp && resp.error) ? resp.error : 'Unable to save Ayushman checklist');
                return;
            }
            alert(resp.message || 'Ayushman checklist updated.');
            ipdPackageReload();
        }, 'json').fail(function(xhr) {
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to save Ayushman checklist';
            alert(msg);
        });
    }

    function ipdAyushmanClaimSheetPreview() {
        window.open(ipdAyushmanClaimSheetUrl, '_blank');
    }

    function ipdAyushmanClaimSheetExport() {
        window.open(ipdAyushmanClaimSheetUrl + '/1', '_blank');
    }

    function ipdAyushmanSearch() {
        var specialityCode = $('#ayushman_speciality_code').val() || '';
        var query = $('#ayushman_search_query').val() || '';
        $('#ayushman_search_summary').text('Searching...');

        $.getJSON(ipdAyushmanSearchUrl, {
            speciality_code: specialityCode,
            q: query
        }, function(resp) {
            if (!resp || !resp.ok) {
                $('#ayushman_search_summary').text('Unable to load Ayushman treatments.');
                return;
            }
            ipdAyushmanRenderResults(resp.items || []);
        }).fail(function() {
            $('#ayushman_search_summary').text('Unable to load Ayushman treatments.');
            $('#ayushman_search_results').html('<tr><td colspan="6" class="text-center text-danger">Search request failed.</td></tr>');
        });
    }

    function ipdAyushmanClear() {
        $('#ayushman_speciality_code').val('');
        $('#ayushman_search_query').val('');
        $('#ayushman_search_summary').text('Search imported Ayushman Bharat treatment list and add the selected treatment as an IPD package entry.');
        $('#ayushman_search_results').html('<tr><td colspan="6" class="text-center text-muted">Run a search to view Ayushman treatments.</td></tr>');
    }

    function ipdAyushmanAdd(itemId) {
        var item = ipdAyushmanResults[String(itemId)] || null;
        if (!item) {
            alert('Ayushman treatment not found in current result list.');
            return;
        }

        var payload = {};
        payload[ipdPackageCsrfName] = ipdPackageCsrfHash;
        payload.ayushman_package_id = itemId;
        payload.package_id = item.linked_package_id || 0;
        payload.package_name = item.procedure_name || '';
        payload.input_amount = item.package_amount || 0;
        payload.comment = '';

        $.post(ipdPackageBaseUrl + 'billing/ipd/package/add/' + ipdPackageIpdId, payload, function(resp) {
            if (resp && resp.ok) {
                ipdPackageReload();
                return;
            }
            alert((resp && resp.error) ? resp.error : 'Unable to add Ayushman package');
        }, 'json').fail(function(xhr) {
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to add Ayushman package';
            alert(msg);
        });
    }

    function ipdPackageUpdate(itemId) {
        var payload = {};
        payload[ipdPackageCsrfName] = ipdPackageCsrfHash;
        payload.input_amount = document.getElementById('input_amt_' + itemId).value;

        $.post(ipdPackageBaseUrl + 'billing/ipd/package/update/' + itemId, payload, function() {
            ipdPackageReload();
        });
    }

    function ipdPackageRemove(itemId) {
        if (!confirm('Are you sure Remove this item ?')) {
            return;
        }

        var payload = {};
        payload[ipdPackageCsrfName] = ipdPackageCsrfHash;

        $.post(ipdPackageBaseUrl + 'billing/ipd/package/delete/' + itemId, payload, function() {
            ipdPackageReload();
        });
    }

    $('#ayushman_search_query').on('keydown', function(event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            ipdAyushmanSearch();
        }
    });

    <?php if ($isAyushmanCase) : ?>
    ipdAyushmanSearch();
    <?php endif; ?>

    <?php if ($isNhcxCase) : ?>
    var ipdNhcxClaimId = <?= (int) $nhcxClaimId ?>;
    var ipdNhcxClaimNo = <?= json_encode($nhcxClaimNo) ?>;
    var ipdNhcxSnapshotBase = <?= json_encode(base_url('nhcx/api/case')) ?>;
    var ipdNhcxExistingNames = <?= json_encode(array_values(array_map(static fn ($r) => strtolower(trim((string) ($r->package_name ?? ''))), $ipd_packages ?? []))) ?>;

    function ipdNhcxEsc(v) {
        return String(v === null || v === undefined ? '' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function ipdLoadNhcxSnapshot() {
        var area = document.getElementById('ipdNhcxPackagesArea');
        var btn = document.getElementById('btnIpdNhcxRefresh');
        if (!area) return;

        if (!ipdNhcxClaimId) {
            area.innerHTML = '<div class="text-muted"><i class="bi bi-info-circle me-1"></i>Linked via Service/Claim Ref <code>' + ipdNhcxEsc(ipdNhcxClaimNo) + '</code>. Open NHCX Workspace for full Bridge sync.</div>';
            return;
        }

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Syncing...';
        }
        area.innerHTML = '<span class="spinner-border spinner-border-sm text-primary me-1"></span>Fetching live pre-auth snapshot &amp; sanctioned packages from ABDM Bridge...';

        fetch(ipdNhcxSnapshotBase + '/' + ipdNhcxClaimId + '/snapshot', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) {
            return r.text().then(function(txt) {
                var data = null;
                try { data = JSON.parse(txt); } catch (e) {}
                return { ok: r.ok, status: r.status, data: data };
            });
        })
        .then(function(res) {
            if (!res.ok || !res.data || res.data.error) {
                var errMsg = (res.data && (res.data.error || res.data.message)) || ('ABDM Bridge returned HTTP ' + res.status);
                area.innerHTML = '<div class="alert alert-warning py-1 px-2 mb-0 small d-flex align-items-center justify-content-between gap-2">'
                    + '<span><i class="bi bi-exclamation-triangle-fill me-1"></i>' + ipdNhcxEsc(errMsg) + '. Showing local HMIS Org. Case status — click <strong>Sync Bridge</strong> to retry.</span>'
                    + '</div>';
                return;
            }

            var snap = res.data.snapshot || res.data.data || res.data;
            var claim = snap.claim || {};
            var badge = snap.status_badge || {};
            var lines = Array.isArray(snap.lines) ? snap.lines : [];
            var docs = Array.isArray(snap.documents) ? snap.documents : [];
            var apprAmt = parseFloat(claim.approved_amount || claim.claimed_amount || 0) || 0;

            var statusBadgeEl = document.getElementById('ipdNhcxStatusBadge');
            if (statusBadgeEl && badge.label) {
                statusBadgeEl.textContent = badge.label + (apprAmt > 0 ? (' · ₹' + Math.round(apprAmt).toLocaleString('en-IN')) : '');
            }

            var kycEl = document.getElementById('nhcxStepKyc');
            if (kycEl) {
                var kycDone = !!(claim.preauth_verified || claim.abha_number || claim.patient_verified);
                kycEl.className = 'badge ' + (kycDone ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-light text-dark border');
                kycEl.innerHTML = '<i class="bi ' + (kycDone ? 'bi-check-circle-fill' : 'bi-hourglass-split') + ' me-1"></i>ABDM M1 KYC';
            }

            var preauthEl = document.getElementById('nhcxStepPreauth');
            if (preauthEl) {
                var preauthApproved = String(claim.status || badge.label || '').toLowerCase().indexOf('approv') >= 0;
                preauthEl.className = 'badge ' + (preauthApproved ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle');
                preauthEl.innerHTML = '<i class="bi ' + (preauthApproved ? 'bi-check-circle-fill' : 'bi-send-check') + ' me-1"></i>' + ipdNhcxEsc(badge.label || 'Pre-Auth');
            }

            var docsEl = document.getElementById('nhcxStepDocs');
            if (docsEl) {
                docsEl.className = 'badge ' + (docs.length > 0 ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-light text-dark border');
                docsEl.innerHTML = '<i class="bi bi-paperclip me-1"></i>Docs (' + docs.length + ')';
            }

            var claimEl = document.getElementById('nhcxStepClaim');
            if (claimEl && String(claim.claim_type || claim.use || '').toLowerCase() === 'claim') {
                claimEl.className = 'badge bg-success-subtle text-success-emphasis border border-success-subtle';
                claimEl.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Final Claim';
            }

            // Soft-sync local Ayushman checklist checkboxes if present
            if (document.getElementById('ayushman_preauth_send')) {
                document.getElementById('ayushman_preauth_send').checked = true;
            }
            if (docs.length > 0 && document.getElementById('ayushman_doc_recd')) {
                document.getElementById('ayushman_doc_recd').checked = true;
            }

            if (!lines.length) {
                area.innerHTML = '<div class="text-muted"><i class="bi bi-info-circle me-1"></i>No procedure line items returned in NHCX snapshot yet.</div>';
                return;
            }

            var html = '<div class="fw-semibold text-dark mb-1" style="font-size:12px;"><i class="bi bi-bag-check text-success me-1"></i>Sanctioned NHCX Package(s) — 1-Click Import to IPD Bill:</div>'
                + '<div class="table-responsive"><table class="table table-sm table-bordered align-middle mb-0" style="font-size:12px;">'
                + '<thead class="table-light"><tr><th>Code</th><th>Procedure / Package Name</th><th class="text-end" style="width:110px;">Sanctioned (₹)</th><th class="text-end" style="width:155px;">Action</th></tr></thead><tbody>';

            lines.forEach(function(ln, idx) {
                var code = String(ln.item_code || ln.code || ln.procedure_code || '').trim();
                var name = String(ln.item_name || ln.name || ln.procedure_name || 'NHCX Procedure').trim();
                var spec = String(ln.category || ln.speciality || '').trim();
                var amt = parseFloat(ln.approved_amount || ln.total_price || ln.unit_price || ln.amount || 0) || 0;
                var fullTitle = code ? ('[' + code + '] ' + name) : name;
                var alreadyAdded = ipdNhcxExistingNames.some(function(ex) {
                    return (code && ex.indexOf(code.toLowerCase()) >= 0) || ex.indexOf(name.toLowerCase()) >= 0;
                });

                html += '<tr>'
                    + '<td><code>' + ipdNhcxEsc(code || 'PKG') + '</code></td>'
                    + '<td><strong>' + ipdNhcxEsc(name) + '</strong>' + (spec ? (' <span class="badge bg-light text-muted border">' + ipdNhcxEsc(spec) + '</span>') : '') + '</td>'
                    + '<td class="text-end fw-semibold">₹' + amt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</td>'
                    + '<td class="text-end">'
                    + (alreadyAdded
                        ? '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle"><i class="bi bi-check2 me-1"></i>In IPD Bill</span>'
                        : '<button type="button" class="btn btn-sm btn-success py-0 px-2" data-idx="' + idx + '" onclick="ipdImportNhcxPackage(this)" data-code="' + ipdNhcxEsc(code) + '" data-name="' + ipdNhcxEsc(fullTitle) + '" data-amount="' + amt + '" data-spec="' + ipdNhcxEsc(spec) + '"><i class="bi bi-plus-circle me-1"></i>Import to IPD Bill</button>')
                    + '</td></tr>';
            });
            html += '</tbody></table></div>';
            area.innerHTML = html;
        })
        .catch(function(err) {
            area.innerHTML = '<div class="alert alert-warning py-1 px-2 mb-0 small"><i class="bi bi-wifi-off me-1"></i>Unable to reach ABDM Bridge (' + ipdNhcxEsc(err && err.message ? err.message : 'network error') + '). Click <strong>Sync Bridge</strong> to retry.</div>';
        })
        .finally(function() {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i>Sync Bridge';
            }
        });
    }

    function ipdImportNhcxPackage(btnEl) {
        if (!btnEl) return;
        var code = btnEl.getAttribute('data-code') || '';
        var name = btnEl.getAttribute('data-name') || 'NHCX Package';
        var amount = parseFloat(btnEl.getAttribute('data-amount') || '0') || 0;
        var spec = btnEl.getAttribute('data-spec') || '';

        btnEl.disabled = true;
        btnEl.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Adding...';

        var payload = {};
        payload[ipdPackageCsrfName] = ipdPackageCsrfHash;
        payload.package_id = 1;
        payload.package_name = name;
        payload.input_amount = amount;
        payload.comment = 'NHCX Approved Package | Claim: ' + (ipdNhcxClaimNo || ('#' + ipdNhcxClaimId)) + (code ? (' | Ayushman Code: ' + code) : '') + (spec ? (' | ' + spec) : '');

        $.post(ipdPackageBaseUrl + 'billing/ipd/package/add/' + ipdPackageIpdId, payload, function(resp) {
            if (resp && resp.ok) {
                ipdPackageReload();
                return;
            }
            alert((resp && resp.error) ? resp.error : 'Unable to import NHCX package');
            btnEl.disabled = false;
            btnEl.innerHTML = '<i class="bi bi-plus-circle me-1"></i>Import to IPD Bill';
        }, 'json').fail(function(xhr) {
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to import NHCX package';
            alert(msg);
            btnEl.disabled = false;
            btnEl.innerHTML = '<i class="bi bi-plus-circle me-1"></i>Import to IPD Bill';
        });
    }

    ipdLoadNhcxSnapshot();
    <?php endif; ?>
</script>
