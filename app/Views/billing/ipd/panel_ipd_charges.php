<?php
$ipd = $ipd_info ?? null;
$ipdId = (int) ($ipd->id ?? 0);
$packages = $ipd_packages ?? [];
$hasPackage = ! empty($packages);
$defaultPackageId = $hasPackage ? (int) ($packages[0]->id ?? 0) : 0;
$csrfName = csrf_token();
$csrfHash = csrf_hash();
$today = date('Y-m-d');
$bedsideItemsByCategory = $bedside_items_by_category ?? [];
$doctorVisitFeeTypes = $doctor_visit_fee_types ?? [];
$doctorVisitFeeMap = $doctor_visit_fee_map ?? [];

$cleanNursingMarker = static function (string $text): string {
    return trim((string) preg_replace('/\s*\[NURSING_CHARGE_ID:\d+\]\s*/', ' ', $text));
};
?>

<style>
    .ipd-charge-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .ipd-charge-card-hdr {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 10px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .ipd-charge-header {
        background: #eef2ff;
        color: #1e3a8a;
        font-weight: 700;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: .03em;
    }
    .ipd-charge-subtotal {
        background: #f8fafc;
        font-weight: 600;
        color: #334155;
        font-size: 12.5px;
    }
    .ipd-charge-actions .btn {
        padding: 3px 7px;
    }
    .ipd-charge-accordion .accordion-item {
        border: 1px solid #e2e8f0;
        border-radius: 8px !important;
        margin-bottom: 6px;
        overflow: hidden;
        background: #fff;
    }
    .ipd-charge-accordion .accordion-button {
        padding: 8px 12px;
        font-weight: 600;
        font-size: 13px;
        color: #1e293b;
        background: #fff;
        box-shadow: none !important;
    }
    .ipd-charge-accordion .accordion-button:not(.collapsed) {
        background: #eff6ff;
        color: #1d4ed8;
    }
    .ipd-charge-accordion .accordion-body {
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        padding: 12px;
    }
    .ipd-charge-section-toggle {
        width: 100%;
        border: 0;
        background: transparent;
        padding: 0;
        text-align: left;
        font-weight: 600;
        font-size: 13px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: inherit;
    }
    .ipd-charge-section-toggle:focus {
        outline: none;
        box-shadow: none;
    }
    .ipd-charge-section-toggle .bi-chevron-down {
        transition: transform 0.2s ease;
    }
    .ipd-charge-section-toggle.collapsed .bi-chevron-down {
        transform: rotate(-90deg);
    }
</style>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="ipd-charge-card" style="border-top: 3px solid #2563eb;">
            <div class="ipd-charge-card-hdr">
                <strong class="text-dark"><i class="bi bi-list-check text-primary me-2"></i>IPD Charges Ledger</strong>
                <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">
                    Total: ₹<?= esc(number_format((float) ($ipd_charges_total ?? 0), 2)) ?>
                </span>
            </div>
            <div class="p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 36px">#</th>
                                <th>Charge / Particulars</th>
                                <th class="text-end" style="width: 95px">Rate (₹)</th>
                                <th style="width: 86px">Qty</th>
                                <th class="text-end" style="width: 110px">Amount (₹)</th>
                                <th class="text-end" style="width: 84px">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (! empty($ipd_charges_grouped)) : ?>
                                <?php $srNo = 0; ?>
                                <?php $currentGroup = null; ?>
                                <?php $groupTotal = 0.0; ?>
                                <?php foreach ($ipd_charges_grouped as $row) : ?>
                                    <?php
                                    $groupDesc = $row->group_desc ?? '';
                                    if ($currentGroup !== $groupDesc) {
                                        if ($currentGroup !== null) {
                                            echo '<tr class="ipd-charge-subtotal">';
                                            echo '<td colspan="4" class="text-end">Sub Total (' . esc($currentGroup) . ')</td>';
                                            echo '<td class="text-end">₹' . esc(number_format($groupTotal, 2)) . '</td>';
                                            echo '<td></td>';
                                            echo '</tr>';
                                        }
                                        $currentGroup = $groupDesc;
                                        $groupTotal = 0.0;
                                        echo '<tr class="ipd-charge-header">';
                                        echo '<th colspan="6"><i class="bi bi-folder2 me-1"></i>' . esc($currentGroup) . '</th>';
                                        echo '</tr>';
                                    }
                                    $srNo++;
                                    $groupTotal += (float) ($row->item_amount ?? 0);
                                    $itemId = (int) ($row->id ?? 0);
                                    $qty = (float) ($row->item_qty ?? 0);
                                    $rate = (float) ($row->item_rate ?? 0);
                                    $docName = trim((string) ($row->doctor_display_name ?? ''));
                                    if ($docName === '') {
                                        $docName = trim((string) ($row->doc_name ?? ''));
                                    }
                                    if (strcasecmp($docName, 'Dr.') === 0) {
                                        $docName = '';
                                    }
                                    $docSpec = trim((string) ($row->doctor_specialization ?? ''));
                                    $comment = $cleanNursingMarker((string) ($row->comment ?? ''));
                                    $packageChecked = (int) ($row->package_id ?? 0) > 0 ? 'checked' : '';
                                    ?>
                                    <tr>
                                        <td class="text-muted"><?= $srNo ?></td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= esc($row->item_name ?? '') ?></div>
                                            <?php if ($docName !== '' || $comment !== '') : ?>
                                                <div class="small text-muted">
                                                    <?php if ($docName !== '') : ?>
                                                        <span class="me-2"><i class="bi bi-person-badge me-1"></i><?= esc($docName) ?><?= $docSpec !== '' ? ' [' . esc($docSpec) . ']' : '' ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($comment !== '') : ?>
                                                        <em><?= esc($comment) ?></em>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($hasPackage) : ?>
                                                <div class="mt-1">
                                                    <label class="form-check-label small text-primary" style="cursor:pointer;">
                                                        <input class="form-check-input me-1" type="checkbox" onchange="ipdChargeTogglePackage(this, <?= $itemId ?>)" <?= $packageChecked ?> />
                                                        Included in Package
                                                    </label>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <input type="hidden" id="hidden_rate_<?= $itemId ?>" value="<?= esc($rate) ?>" />
                                            <?= esc(number_format($rate, 2)) ?>
                                        </td>
                                        <td>
                                            <input class="form-control form-control-sm text-center" style="width: 72px" id="input_qty_<?= $itemId ?>" value="<?= esc($qty) ?>" type="number" step="1" />
                                        </td>
                                        <td class="text-end fw-semibold">₹<?= esc(number_format((float) ($row->item_amount ?? 0), 2)) ?></td>
                                        <td class="text-end ipd-charge-actions">
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-primary" title="Update Qty" onclick="ipdChargeUpdate(<?= $itemId ?>)"><i class="bi bi-check-lg"></i></button>
                                                <button type="button" class="btn btn-outline-danger" title="Delete Charge" onclick="ipdChargeDelete(<?= $itemId ?>)"><i class="bi bi-trash"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if ($currentGroup !== null) : ?>
                                    <tr class="ipd-charge-subtotal">
                                        <td colspan="4" class="text-end">Sub Total (<?= esc($currentGroup) ?>)</td>
                                        <td class="text-end">₹<?= esc(number_format($groupTotal, 2)) ?></td>
                                        <td></td>
                                    </tr>
                                <?php endif; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="bi bi-receipt d-block fs-4 mb-1 opacity-50"></i>
                                        No IPD charges added yet. Use the right panel to add charges.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="4" class="text-end">Grand Total</th>
                                <th class="text-end text-primary fs-6">₹<?= esc(number_format((float) ($ipd_charges_total ?? 0), 2)) ?></th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="ipd-charge-card" style="border-top: 3px solid #f59e0b;">
            <div class="ipd-charge-card-hdr">
                <strong class="text-dark"><i class="bi bi-plus-circle text-warning me-2"></i>Add Charges</strong>
                <span class="small text-muted">Select category below</span>
            </div>
            <div class="p-3">
                <div class="card mb-2 border shadow-none" style="border-left: 3px solid #0ea5e9 !important;">
                    <div class="card-header bg-white py-2">
                        <button type="button" class="ipd-charge-section-toggle collapsed" data-bs-toggle="collapse" data-bs-target="#bedsideChargeCollapse" aria-expanded="false" aria-controls="bedsideChargeCollapse">
                            <span><i class="bi bi-bandaid text-info me-2"></i>Bedside Clinical / Nursing Charge</span>
                            <i class="bi bi-chevron-down" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div id="bedsideChargeCollapse" class="collapse">
                        <div class="card-body bg-light-subtle p-2">
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Item Type</label>
                                    <select class="form-select form-select-sm" id="bedside_item_type">
                                        <option value="">All</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Category</label>
                                    <select class="form-select form-select-sm" id="bedside_category">
                                        <option value="">Select</option>
                                        <?php foreach (array_keys($bedsideItemsByCategory) as $categoryName) : ?>
                                            <option value="<?= esc($categoryName) ?>"><?= esc($categoryName) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Quick Search</label>
                                    <input type="text" class="form-control form-control-sm" id="bedside_item_search" placeholder="Code or name">
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small mb-1">Item</label>
                                    <select class="form-select form-select-sm" id="bedside_item_id">
                                        <option value="">Select</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Rate (₹)</label>
                                    <input class="form-control form-control-sm" id="bedside_item_rate" value="0" type="number" step="0.01" />
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small mb-1">Qty</label>
                                    <input class="form-control form-control-sm" id="bedside_item_qty" value="1" type="number" step="1" />
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small mb-1">Date</label>
                                    <input class="form-control form-control-sm" id="bedside_item_date" value="<?= esc($today) ?>" type="date" />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Doctor</label>
                                    <select class="form-select form-select-sm" id="bedside_doc_id">
                                        <option value="0">NONE</option>
                                        <?php foreach ($doc_list ?? [] as $doc) : ?>
                                            <option value="<?= esc($doc->id ?? '') ?>"><?= esc($doc->DocSpecName ?? '') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Comment</label>
                                    <input class="form-control form-control-sm" id="bedside_comment" value="" type="text" />
                                </div>
                                <div class="col-md-12 text-end">
                                    <button type="button" class="btn btn-primary btn-sm" onclick="ipdBedsideChargeAdd()"><i class="bi bi-plus-lg me-1"></i>Add Bedside Charge</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3 border shadow-none" style="border-left: 3px solid #2563eb !important;">
                    <div class="card-header bg-white py-2">
                        <button type="button" class="ipd-charge-section-toggle collapsed" data-bs-toggle="collapse" data-bs-target="#doctorVisitChargeCollapse" aria-expanded="false" aria-controls="doctorVisitChargeCollapse">
                            <span><i class="bi bi-person-badge text-primary me-2"></i>Doctor Visit Charge</span>
                            <i class="bi bi-chevron-down" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div id="doctorVisitChargeCollapse" class="collapse">
                        <div class="card-body bg-light-subtle p-2">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Doctor</label>
                                    <select class="form-select form-select-sm" id="doctor_visit_doc_id">
                                        <option value="">Select</option>
                                        <?php foreach ($doc_list ?? [] as $doc) : ?>
                                            <option value="<?= esc($doc->id ?? '') ?>"><?= esc($doc->DocSpecName ?? '') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Visit Type</label>
                                    <select class="form-select form-select-sm" id="doctor_visit_fee_type">
                                        <option value="">Select</option>
                                        <?php foreach ($doctorVisitFeeTypes as $row) : ?>
                                            <option value="<?= esc($row['id'] ?? 0) ?>"><?= esc($row['fee_type'] ?? '') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Rate (₹)</label>
                                    <input class="form-control form-control-sm" id="doctor_visit_rate" value="0.00" type="number" step="0.01" />
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small mb-1">Qty</label>
                                    <input class="form-control form-control-sm" id="doctor_visit_qty" value="1" type="number" step="1" />
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small mb-1">Description</label>
                                    <input class="form-control form-control-sm" id="doctor_visit_fee_desc" value="" type="text" readonly />
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Date</label>
                                    <input class="form-control form-control-sm" id="doctor_visit_date" value="<?= esc($today) ?>" type="date" />
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Time</label>
                                    <input class="form-control form-control-sm" id="doctor_visit_time" type="time" />
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Duration (min)</label>
                                    <input class="form-control form-control-sm" id="doctor_visit_duration" value="0" type="number" min="0" step="1" />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Hospital/Clinic</label>
                                    <input class="form-control form-control-sm" id="doctor_visit_hospital" value="" type="text" />
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <div class="form-check mb-1">
                                        <input class="form-check-input" type="checkbox" id="doctor_visit_outside" value="1">
                                        <label class="form-check-label small" for="doctor_visit_outside">Outside Doctor</label>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small mb-1">Comment</label>
                                    <input class="form-control form-control-sm" id="doctor_visit_comment" value="" type="text" />
                                </div>
                                <div class="col-md-12 text-end">
                                    <button type="button" class="btn btn-primary btn-sm" onclick="ipdDoctorVisitChargeAdd()"><i class="bi bi-plus-lg me-1"></i>Add Doctor Visit</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="small fw-semibold text-muted text-uppercase mb-2" style="letter-spacing:.04em;">Charge Categories</div>
                <div class="accordion ipd-charge-accordion" id="ipdChargeAccordion">
                    <?php
                    foreach ($item_types ?? [] as $type) :
                        $typeId = (int) ($type->itype_id ?? 0);
                        $items = $item_lists[$typeId] ?? [];
                        $collapseId = 'chargeType' . $typeId;
                        $headingId = 'heading' . $typeId;
                    ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="<?= esc($headingId) ?>">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?= esc($collapseId) ?>" aria-expanded="false" aria-controls="<?= esc($collapseId) ?>">
                                    <span class="me-auto"><?= esc($type->group_desc ?? '') ?></span>
                                    <span class="badge bg-light text-muted border me-2 fw-normal"><?= count($items) ?></span>
                                </button>
                            </h2>
                            <div id="<?= esc($collapseId) ?>" class="accordion-collapse collapse" aria-labelledby="<?= esc($headingId) ?>" data-bs-parent="#ipdChargeAccordion">
                                <div class="accordion-body">
                                    <div class="mb-2">
                                        <label class="form-label small mb-1">Charge Name</label>
                                        <select class="form-select form-select-sm" id="itype_name_id_<?= $typeId ?>" onchange="ipdChargeSetRate(<?= $typeId ?>)">
                                            <option value="">Select</option>
                                            <?php foreach ($items as $item) : ?>
                                                <?php $displayRate = (float) ($item->display_amount ?? $item->amount ?? 0); ?>
                                                <option value="<?= esc($item->id ?? '') ?>" data-rate="<?= esc($displayRate) ?>">
                                                    <?= esc($item->idesc ?? '') ?> [₹<?= esc(number_format($displayRate, 2)) ?>]
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-4">
                                            <label class="form-label small mb-1">Rate (₹)</label>
                                            <input class="form-control form-control-sm" id="input_rate_<?= $typeId ?>" value="0.00" type="number" step="0.01" />
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">Qty</label>
                                            <input class="form-control form-control-sm" id="input_qty_<?= $typeId ?>" value="1" type="number" step="1" />
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label small mb-1">Date</label>
                                            <input class="form-control form-control-sm" id="datepicker_itemdate_<?= $typeId ?>" value="<?= esc($today) ?>" type="date" />
                                        </div>
                                    </div>
                                    <div class="row g-2 mt-1">
                                        <div class="col-md-6">
                                            <label class="form-label small mb-1">Doctor</label>
                                            <select class="form-select form-select-sm" id="doc_name_id_<?= $typeId ?>">
                                                <option value="0">NONE</option>
                                                <?php foreach ($doc_list ?? [] as $doc) : ?>
                                                    <option value="<?= esc($doc->id ?? '') ?>"><?= esc($doc->DocSpecName ?? '') ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small mb-1">Comment</label>
                                            <input class="form-control form-control-sm" id="input_comment_<?= $typeId ?>" value="" type="text" />
                                        </div>
                                    </div>
                                    <div class="mt-2 text-end">
                                        <button type="button" class="btn btn-primary btn-sm" onclick="ipdChargeAdd(<?= $typeId ?>)"><i class="bi bi-plus-lg me-1"></i>Add to Bill</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    var ipdChargeCsrfName = '<?= esc($csrfName) ?>';
    var ipdChargeCsrfHash = '<?= esc($csrfHash) ?>';
    var ipdChargeBaseUrl = '<?= base_url() ?>';
    var ipdChargeIpdId = <?= (int) $ipdId ?>;
    var ipdChargeTabRefreshUrl = '<?= base_url('billing/ipd/panel/' . $ipdId . '/tab/ipd-charges') ?>';
    var ipdChargeDefaultPackageId = <?= (int) $defaultPackageId ?>;
    var bedsideItemsByCategory = <?= json_encode($bedsideItemsByCategory, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var doctorVisitFeeTypes = <?= json_encode($doctorVisitFeeTypes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var doctorVisitFeeMap = <?= json_encode($doctorVisitFeeMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function getAllBedsideItems() {
        var all = [];
        Object.keys(bedsideItemsByCategory || {}).forEach(function (categoryName) {
            var rows = bedsideItemsByCategory[categoryName] || [];
            rows.forEach(function (row) {
                all.push(row);
            });
        });

        return all;
    }

    function ipdChargeSetRate(typeId) {
        var select = document.getElementById('itype_name_id_' + typeId);
        var rateInput = document.getElementById('input_rate_' + typeId);
        if (!select || !rateInput) {
            return;
        }
        var selected = select.options[select.selectedIndex];
        var rate = selected ? selected.getAttribute('data-rate') : 0;
        rateInput.value = rate || 0;
    }

    function bedsideRefreshTypeOptions() {
        var allItems = getAllBedsideItems();
        var selectedType = $('#bedside_item_type').val() || '';
        var types = {};

        allItems.forEach(function (item) {
            var typeName = String(item.item_type || '').trim();
            if (typeName !== '') {
                types[typeName] = true;
            }
        });

        var typeSelect = $('#bedside_item_type');
        typeSelect.empty().append('<option value="">All</option>');
        Object.keys(types).sort().forEach(function (typeName) {
            typeSelect.append('<option value="' + typeName + '">' + typeName + '</option>');
        });

        if (selectedType !== '' && types[selectedType]) {
            typeSelect.val(selectedType);
        }
    }

    function bedsideRefreshCategories() {
        var selectedType = $('#bedside_item_type').val() || '';
        var selectedCategory = $('#bedside_category').val() || '';
        var allItems = getAllBedsideItems();
        var categories = {};

        allItems.forEach(function (item) {
            var typeName = String(item.item_type || '').trim();
            if (selectedType !== '' && typeName !== selectedType) {
                return;
            }

            var categoryName = String(item.category || '').trim();
            if (categoryName === '') {
                categoryName = 'General';
            }
            categories[categoryName] = true;
        });

        var categorySelect = $('#bedside_category');
        categorySelect.empty().append('<option value="">Select</option>');
        Object.keys(categories).sort().forEach(function (categoryName) {
            categorySelect.append('<option value="' + categoryName + '">' + categoryName + '</option>');
        });

        if (selectedCategory !== '' && categories[selectedCategory]) {
            categorySelect.val(selectedCategory);
        }
    }

    function bedsideRefreshItems() {
        var selectedType = $('#bedside_item_type').val() || '';
        var category = $('#bedside_category').val() || '';
        var search = ($('#bedside_item_search').val() || '').toLowerCase().trim();
        var itemSelect = $('#bedside_item_id');
        itemSelect.empty().append('<option value="">Select</option>');

        var items = (bedsideItemsByCategory[category] || []).filter(function (item) {
            var typeName = String(item.item_type || '').trim();
            var itemName = String(item.item_name || '').toLowerCase();
            var itemCode = String(item.item_code || '').toLowerCase();

            if (search !== '' && itemName.indexOf(search) === -1 && itemCode.indexOf(search) === -1) {
                return false;
            }

            return selectedType === '' || typeName === selectedType;
        });
        items.forEach(function(item) {
            var rate = Number(item.default_rate || 0);
            var label = (item.item_name || '') + ' [' + rate.toFixed(2) + ']';
            var insuranceCode = String(item.insurance_code || '').trim();
            if (insuranceCode !== '') {
                label += ' {' + insuranceCode + '}';
            }
            var option = $('<option></option>')
                .attr('value', item.item_id)
                .attr('data-rate', rate)
                .text(label);
            itemSelect.append(option);
        });

        $('#bedside_item_rate').val(items.length > 0 ? Number(items[0].default_rate || 0).toFixed(2) : '0.00');
    }

    function bedsideSetRate() {
        var selected = $('#bedside_item_id option:selected');
        var rate = selected.data('rate');
        $('#bedside_item_rate').val(rate !== undefined ? Number(rate).toFixed(2) : '0.00');
    }

    function ipdChargeAdd(typeId) {
        var itemId = document.getElementById('itype_name_id_' + typeId).value;
        var rate = document.getElementById('input_rate_' + typeId).value;
        var qty = document.getElementById('input_qty_' + typeId).value;
        var dateItem = document.getElementById('datepicker_itemdate_' + typeId).value;
        var comment = document.getElementById('input_comment_' + typeId).value;
        var docId = document.getElementById('doc_name_id_' + typeId).value;

        if (!itemId) {
            alert('Select a charge item.');
            return;
        }

        var payload = {};
        payload[ipdChargeCsrfName] = ipdChargeCsrfHash;
        payload.item_type = typeId;
        payload.item_id = itemId;
        payload.item_rate = rate;
        payload.item_qty = qty;
        payload.item_date = dateItem;
        payload.comment = comment;
        payload.doc_id = docId;

        $.post(ipdChargeBaseUrl + 'billing/ipd/charge/add/' + ipdChargeIpdId, payload, function() {
            load_form_div(ipdChargeTabRefreshUrl, 'tab_charges_content');
        });
    }

    function ipdBedsideChargeAdd() {
        var bedsideItemId = $('#bedside_item_id').val() || '';
        if (!bedsideItemId) {
            alert('Select bedside item.');
            return;
        }

        var payload = {};
        payload[ipdChargeCsrfName] = ipdChargeCsrfHash;
        payload.bedside_item_id = bedsideItemId;
        payload.item_rate = $('#bedside_item_rate').val() || 0;
        payload.item_qty = $('#bedside_item_qty').val() || 1;
        payload.item_date = $('#bedside_item_date').val() || '<?= esc($today) ?>';
        payload.comment = $('#bedside_comment').val() || '';
        payload.doc_id = $('#bedside_doc_id').val() || 0;

        $.post(ipdChargeBaseUrl + 'billing/ipd/bedside-charge/add/' + ipdChargeIpdId, payload, function(resp) {
            if (resp && resp.ok) {
                load_form_div(ipdChargeTabRefreshUrl, 'tab_charges_content');
                return;
            }
            alert((resp && resp.error) ? resp.error : 'Unable to add bedside charge');
        }, 'json').fail(function(xhr) {
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to add bedside charge';
            alert(msg);
        });
    }

    function doctorVisitRefreshTypes() {
        var docId = parseInt($('#doctor_visit_doc_id').val() || '0', 10);
        var selectedFeeType = $('#doctor_visit_fee_type').val() || '';
        var feeTypeSelect = $('#doctor_visit_fee_type');
        feeTypeSelect.empty().append('<option value="">Select</option>');

        if (docId > 0 && doctorVisitFeeMap[docId]) {
            var docFees = doctorVisitFeeMap[docId];
            Object.keys(docFees).forEach(function (feeTypeId) {
                var row = docFees[feeTypeId] || {};
                var label = String(row.fee_type || '').trim();
                if (label === '') {
                    label = 'Visit Type ' + feeTypeId;
                }
                feeTypeSelect.append('<option value="' + feeTypeId + '">' + label + '</option>');
            });
        } else {
            (doctorVisitFeeTypes || []).forEach(function (row) {
                feeTypeSelect.append('<option value="' + row.id + '">' + (row.fee_type || '') + '</option>');
            });
        }

        if (selectedFeeType !== '' && feeTypeSelect.find('option[value="' + selectedFeeType + '"]').length > 0) {
            feeTypeSelect.val(selectedFeeType);
        }
    }

    function doctorVisitRefreshRate() {
        var docId = parseInt($('#doctor_visit_doc_id').val() || '0', 10);
        var feeTypeId = parseInt($('#doctor_visit_fee_type').val() || '0', 10);
        var feeDetail = null;

        if (docId > 0 && doctorVisitFeeMap[docId]) {
            var docFees = doctorVisitFeeMap[docId];
            if (feeTypeId > 0 && docFees[feeTypeId]) {
                feeDetail = docFees[feeTypeId];
            } else {
                var firstKey = Object.keys(docFees)[0] || null;
                if (firstKey && docFees[firstKey]) {
                    feeDetail = docFees[firstKey];
                    $('#doctor_visit_fee_type').val(String(firstKey));
                }
            }
        }

        if (feeDetail) {
            $('#doctor_visit_rate').val(Number(feeDetail.amount || 0).toFixed(2));
            $('#doctor_visit_fee_desc').val(feeDetail.fee_desc || feeDetail.fee_type || '');
            return;
        }

        $('#doctor_visit_rate').val('0.00');
        $('#doctor_visit_fee_desc').val('');
    }

    function ipdDoctorVisitChargeAdd() {
        var docId = $('#doctor_visit_doc_id').val() || '';
        if (!docId) {
            alert('Select doctor.');
            return;
        }

        var payload = {};
        payload[ipdChargeCsrfName] = ipdChargeCsrfHash;
        payload.doc_id = docId;
        payload.fee_type_id = $('#doctor_visit_fee_type').val() || 0;
        payload.item_rate = $('#doctor_visit_rate').val() || 0;
        payload.item_qty = $('#doctor_visit_qty').val() || 1;
        payload.item_date = $('#doctor_visit_date').val() || '<?= esc($today) ?>';
        payload.visit_time = $('#doctor_visit_time').val() || '';
        payload.duration = $('#doctor_visit_duration').val() || 0;
        payload.hospital_clinic = $('#doctor_visit_hospital').val() || '';
        payload.is_outside_doctor = $('#doctor_visit_outside').is(':checked') ? 1 : 0;
        payload.comment = $('#doctor_visit_comment').val() || '';

        $.post(ipdChargeBaseUrl + 'billing/ipd/doctor-visit/add/' + ipdChargeIpdId, payload, function(resp) {
            if (resp && resp.ok) {
                load_form_div(ipdChargeTabRefreshUrl, 'tab_charges_content');
                return;
            }
            alert((resp && resp.error) ? resp.error : 'Unable to add doctor visit charge');
        }, 'json').fail(function(xhr) {
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to add doctor visit charge';
            alert(msg);
        });
    }

    function ipdChargeUpdate(itemId) {
        var qty = document.getElementById('input_qty_' + itemId).value;
        var rate = document.getElementById('hidden_rate_' + itemId).value;

        var payload = {};
        payload[ipdChargeCsrfName] = ipdChargeCsrfHash;
        payload.item_qty = qty;
        payload.item_rate = rate;

        $.post(ipdChargeBaseUrl + 'billing/ipd/charge/update/' + itemId, payload, function() {
            load_form_div(ipdChargeTabRefreshUrl, 'tab_charges_content');
        });
    }

    function ipdChargeDelete(itemId) {
        if (!confirm('Remove this charge item?')) {
            return;
        }

        var payload = {};
        payload[ipdChargeCsrfName] = ipdChargeCsrfHash;

        $.post(ipdChargeBaseUrl + 'billing/ipd/charge/delete/' + itemId, payload, function(resp) {
            if (resp && resp.ok) {
                load_form_div(ipdChargeTabRefreshUrl, 'tab_charges_content');
                return;
            }
            alert((resp && resp.error) ? resp.error : 'Unable to remove charge item');
        }, 'json').fail(function(xhr) {
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to remove charge item';
            alert(msg);
        });
    }

    function ipdChargeTogglePackage(checkbox, itemId) {
        var payload = {};
        payload[ipdChargeCsrfName] = ipdChargeCsrfHash;
        payload.package_id = checkbox.checked ? ipdChargeDefaultPackageId : 0;

        $.post(ipdChargeBaseUrl + 'billing/ipd/charge/package/' + itemId, payload, function() {
            load_form_div(ipdChargeTabRefreshUrl, 'tab_charges_content');
        });
    }

    $('#bedside_item_type').on('change', function () {
        bedsideRefreshCategories();
        bedsideRefreshItems();
    });
    $('#bedside_category').on('change', bedsideRefreshItems);
    $('#bedside_item_search').on('input', bedsideRefreshItems);
    $('#bedside_item_id').on('change', bedsideSetRate);
    $('#doctor_visit_doc_id').on('change', function () {
        doctorVisitRefreshTypes();
        doctorVisitRefreshRate();
    });
    $('#doctor_visit_fee_type').on('change', doctorVisitRefreshRate);

    bedsideRefreshTypeOptions();
    bedsideRefreshCategories();
    bedsideRefreshItems();
    doctorVisitRefreshTypes();
    doctorVisitRefreshRate();
</script>
