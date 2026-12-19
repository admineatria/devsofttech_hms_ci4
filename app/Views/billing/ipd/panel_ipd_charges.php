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

// Build unified searchable catalog across all IPD charge categories + Bedside/Nursing items
$unifiedCatalog = [];
$categoryOptions = [];
$bedsideCategoryOptions = [];

foreach ($item_types ?? [] as $type) {
    $typeId = (int) ($type->itype_id ?? 0);
    if ($typeId <= 0) {
        continue;
    }
    $groupDesc = trim((string) ($type->group_desc ?? 'Other'));
    $items = $item_lists[$typeId] ?? [];
    if (empty($items)) {
        continue;
    }
    $catKey = 'std:' . $typeId;
    $categoryOptions[] = [
        'key' => $catKey,
        'label' => $groupDesc,
        'count' => count($items),
    ];

    foreach ($items as $item) {
        $displayRate = (float) ($item->display_amount ?? $item->amount ?? 0);
        $unifiedCatalog[] = [
            'uid' => 'std:' . $typeId . ':' . (int) ($item->id ?? 0),
            'source' => 'standard',
            'type_id' => $typeId,
            'item_id' => (int) ($item->id ?? 0),
            'name' => trim((string) ($item->idesc ?? '')),
            'detail' => trim((string) ($item->idesc_detail ?? '')),
            'category' => $groupDesc,
            'cat_key' => $catKey,
            'code' => trim((string) ($item->code ?? '')),
            'rate' => round($displayRate, 2),
        ];
    }
}

foreach ($bedsideItemsByCategory as $categoryName => $rows) {
    if (empty($rows) || ! is_array($rows)) {
        continue;
    }
    $catLabel = trim((string) $categoryName) !== '' ? trim((string) $categoryName) : 'General';
    $catKey = 'bedside:' . $catLabel;
    $bedsideCategoryOptions[] = [
        'key' => $catKey,
        'label' => 'Bedside · ' . $catLabel,
        'count' => count($rows),
    ];

    foreach ($rows as $row) {
        $rate = (float) ($row['default_rate'] ?? 0);
        $itemCode = trim((string) ($row['item_code'] ?? ''));
        $insCode = trim((string) ($row['insurance_code'] ?? ''));
        $codeCombined = trim($itemCode . ($insCode !== '' ? ' ' . $insCode : ''));
        $unifiedCatalog[] = [
            'uid' => 'bedside:' . (int) ($row['item_id'] ?? 0),
            'source' => 'bedside',
            'type_id' => 0,
            'item_id' => (int) ($row['item_id'] ?? 0),
            'name' => trim((string) ($row['item_name'] ?? '')),
            'detail' => trim((string) ($row['item_type'] ?? '')),
            'category' => 'Bedside · ' . $catLabel,
            'cat_key' => $catKey,
            'code' => $codeCombined,
            'rate' => round($rate, 2),
        ];
    }
}

$totalLedgerItems = count($ipd_charges_grouped ?? []);
$kpiSummary = [
    'net_amount' => (float) ($ipd->net_amount ?? 0),
    'charge_amount' => (float) ($ipd->charge_amount ?? 0),
    'med_amount' => (float) ($ipd->med_amount ?? 0),
    'total_paid_amount' => (float) ($ipd->total_paid_amount ?? 0),
    'balance_amount' => (float) ($ipd->balance_amount ?? 0),
    'cash_med_amount' => (float) ($ipd->cash_med_amount ?? 0),
    'med_paid' => (float) ($ipd->med_paid ?? 0),
];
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
        gap: 8px;
        flex-wrap: wrap;
    }
    .ipd-charge-header {
        background: #eef2ff;
        color: #1e3a8a;
        font-weight: 700;
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: .03em;
    }
    .ipd-charge-subtotal {
        background: #f8fafc;
        font-weight: 600;
        color: #334155;
        font-size: 12px;
    }
    .ipd-charge-actions .btn {
        padding: 2px 7px;
    }
    .ipd-mode-pills {
        display: inline-flex;
        background: #e2e8f0;
        padding: 3px;
        border-radius: 8px;
        gap: 3px;
    }
    .ipd-mode-pill {
        border: 0;
        background: transparent;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 6px;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .ipd-mode-pill:hover {
        color: #0f172a;
    }
    .ipd-mode-pill.active {
        background: #ffffff;
        color: #1d4ed8;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.12);
    }
    .ipd-search-input-wrap {
        position: relative;
    }
    .ipd-search-input-wrap .ipd-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        pointer-events: none;
    }
    .ipd-search-input-wrap input {
        padding-left: 33px;
        padding-right: 32px;
        border-color: #cbd5e1;
        font-size: 13px;
    }
    .ipd-search-input-wrap input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }
    .ipd-search-clear {
        position: absolute;
        right: 6px;
        top: 50%;
        transform: translateY(-50%);
        border: 0;
        background: transparent;
        color: #94a3b8;
        padding: 2px 5px;
        line-height: 1;
        display: none;
    }
    .ipd-search-clear:hover {
        color: #334155;
    }
    .ipd-catalog-list {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        max-height: 215px;
        overflow-y: auto;
        background: #fff;
    }
    .ipd-catalog-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 10px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        transition: background-color 0.12s ease;
    }
    .ipd-catalog-item:last-child {
        border-bottom: 0;
    }
    .ipd-catalog-item:hover,
    .ipd-catalog-item.kbd-active {
        background: #eff6ff;
    }
    .ipd-catalog-item.is-selected {
        background: #dbeafe;
        border-left: 3px solid #2563eb;
        padding-left: 7px;
    }
    .ipd-catalog-name {
        font-size: 12.5px;
        font-weight: 600;
        color: #0f172a;
        line-height: 1.25;
    }
    .ipd-catalog-meta {
        font-size: 11px;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 5px;
        flex-wrap: wrap;
        margin-top: 2px;
    }
    .ipd-catalog-cat {
        background: #f1f5f9;
        color: #334155;
        border-radius: 4px;
        padding: 1px 5px;
        font-weight: 500;
    }
    .ipd-catalog-cat.is-bedside {
        background: #e0f2fe;
        color: #0369a1;
    }
    .ipd-catalog-price {
        font-size: 12.5px;
        font-weight: 700;
        color: #1e3a8a;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .ipd-selected-banner {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 8px;
        padding: 7px 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .ipd-entry-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 12px;
    }
    .ipd-amt-preview {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
        border-radius: 6px;
        padding: 4px 8px;
        font-weight: 700;
        font-size: 13px;
        text-align: right;
    }
    .ipd-ledger-search {
        max-width: 190px;
        font-size: 12px;
        height: 28px;
    }
    .ipd-catalog-highlight {
        background: #fef08a;
        color: #0f172a;
        border-radius: 2px;
        padding: 0 1px;
    }
</style>

<div class="row g-3 align-items-start">
    <!-- Left: IPD Charges Ledger -->
    <div class="col-lg-7">
        <div class="ipd-charge-card" style="border-top: 3px solid #2563eb;">
            <div class="ipd-charge-card-hdr">
                <div class="d-flex align-items-center gap-2">
                    <strong class="text-dark"><i class="bi bi-list-check text-primary me-1"></i>IPD Charges Ledger</strong>
                    <span class="badge bg-light text-secondary border fw-normal"><?= $totalLedgerItems ?> item<?= $totalLedgerItems === 1 ? '' : 's' ?></span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($totalLedgerItems > 3) : ?>
                        <input type="text" id="ipd_ledger_filter" class="form-control form-control-sm ipd-ledger-search" placeholder="Filter ledger..." autocomplete="off">
                    <?php endif; ?>
                    <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle fs-6 fw-semibold py-1 px-2">
                        Total: ₹<?= esc(number_format((float) ($ipd_charges_total ?? 0), 2)) ?>
                    </span>
                </div>
            </div>
            <div class="p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0" id="ipdLedgerTable" style="font-size: 13px;">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 34px">#</th>
                                <th>Charge / Particulars</th>
                                <th class="text-end" style="width: 90px">Rate (₹)</th>
                                <th style="width: 78px">Qty</th>
                                <th class="text-end" style="width: 106px">Amount (₹)</th>
                                <th class="text-end" style="width: 78px">Action</th>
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
                                            echo '<tr class="ipd-charge-subtotal" data-ledger-meta="1">';
                                            echo '<td colspan="4" class="text-end">Sub Total (' . esc($currentGroup) . ')</td>';
                                            echo '<td class="text-end">₹' . esc(number_format($groupTotal, 2)) . '</td>';
                                            echo '<td></td>';
                                            echo '</tr>';
                                        }
                                        $currentGroup = $groupDesc;
                                        $groupTotal = 0.0;
                                        echo '<tr class="ipd-charge-header" data-ledger-meta="1">';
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
                                    $searchHaystack = strtolower(trim(($row->item_name ?? '') . ' ' . $currentGroup . ' ' . $docName . ' ' . $comment));
                                    ?>
                                    <tr data-ledger-row="1" data-search="<?= esc($searchHaystack) ?>">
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
                                            <input class="form-control form-control-sm text-center" style="width: 68px" id="input_qty_<?= $itemId ?>" value="<?= esc($qty) ?>" type="number" step="1" onkeydown="if(event.key==='Enter'){event.preventDefault();ipdChargeUpdate(<?= $itemId ?>);}" />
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
                                    <tr class="ipd-charge-subtotal" data-ledger-meta="1">
                                        <td colspan="4" class="text-end">Sub Total (<?= esc($currentGroup) ?>)</td>
                                        <td class="text-end">₹<?= esc(number_format($groupTotal, 2)) ?></td>
                                        <td></td>
                                    </tr>
                                <?php endif; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="bi bi-receipt d-block fs-4 mb-1 opacity-50"></i>
                                        No IPD charges added yet. Search and add any charge from the right panel.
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

    <!-- Right: Streamlined Unified Add Charges Composer -->
    <div class="col-lg-5">
        <div class="ipd-charge-card" style="border-top: 3px solid #f59e0b;">
            <div class="ipd-charge-card-hdr">
                <strong class="text-dark"><i class="bi bi-plus-circle text-warning me-1"></i>Add Charges</strong>
                <div class="ipd-mode-pills" role="tablist">
                    <button type="button" class="ipd-mode-pill active" data-mode="quick" onclick="ipdSwitchAddMode('quick')">
                        <i class="bi bi-search me-1"></i>Quick Search
                    </button>
                    <button type="button" class="ipd-mode-pill" data-mode="doctor" onclick="ipdSwitchAddMode('doctor')">
                        <i class="bi bi-person-badge me-1"></i>Doctor Visit
                    </button>
                    <button type="button" class="ipd-mode-pill" data-mode="bedside" onclick="ipdSwitchAddMode('bedside')">
                        <i class="bi bi-bandaid me-1"></i>Bedside
                    </button>
                </div>
            </div>

            <div class="p-3">
                <div id="ipdChargeStatusAlert" class="alert py-2 px-3 small mb-2 d-none" role="alert"></div>

                <!-- MODE 1: Unified Quick Search across ALL categories & Bedside items -->
                <div id="ipdAddModeQuick">
                    <div class="ipd-search-input-wrap mb-2">
                        <i class="bi bi-search ipd-search-icon"></i>
                        <input type="text"
                               class="form-control form-control-sm"
                               id="ipd_global_charge_search"
                               placeholder="Search any charge across all groups (e.g. Bed, ICU, Oxygen, ECG...)"
                               autocomplete="off" />
                        <button type="button" class="ipd-search-clear" id="ipd_global_search_clear" title="Clear search">
                            <i class="bi bi-x-circle-fill"></i>
                        </button>
                    </div>

                    <div class="d-flex align-items-center gap-2 mb-2">
                        <select class="form-select form-select-sm flex-grow-1" id="ipd_global_category_filter">
                            <option value="">All Categories (<?= count($unifiedCatalog) ?> items)</option>
                            <?php if (! empty($categoryOptions)) : ?>
                                <optgroup label="IPD Charge Categories">
                                    <?php foreach ($categoryOptions as $cat) : ?>
                                        <option value="<?= esc($cat['key']) ?>"><?= esc($cat['label']) ?> (<?= (int) $cat['count'] ?>)</option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                            <?php if (! empty($bedsideCategoryOptions)) : ?>
                                <optgroup label="Bedside / Nursing Charges">
                                    <?php foreach ($bedsideCategoryOptions as $bCat) : ?>
                                        <option value="<?= esc($bCat['key']) ?>"><?= esc($bCat['label']) ?> (<?= (int) $bCat['count'] ?>)</option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                        <span class="small text-muted text-nowrap" id="ipd_catalog_match_count"></span>
                    </div>

                    <!-- Scrollable Live Results List -->
                    <div class="ipd-catalog-list mb-3" id="ipd_catalog_results"></div>

                    <!-- Unified Entry Form -->
                    <div class="ipd-entry-box">
                        <input type="hidden" id="unified_selected_uid" value="" />
                        <input type="hidden" id="unified_selected_source" value="" />
                        <input type="hidden" id="unified_selected_type_id" value="0" />
                        <input type="hidden" id="unified_selected_item_id" value="0" />

                        <div id="unified_selected_banner" class="ipd-selected-banner mb-2 d-none">
                            <div class="text-truncate">
                                <div class="fw-semibold text-primary-emphasis small text-truncate" id="unified_selected_name"></div>
                                <div class="text-muted" style="font-size: 11px;" id="unified_selected_cat"></div>
                            </div>
                            <button type="button" class="btn btn-sm btn-link text-secondary p-0 text-decoration-none" onclick="ipdClearSelectedItem()" title="Clear selection">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>

                        <div id="unified_empty_hint" class="small text-muted mb-2">
                            <i class="bi bi-hand-index-thumb me-1 text-primary"></i>Click any item above (or use ↑/↓ + Enter) to fill rate &amp; add to bill.
                        </div>

                        <div class="row g-2">
                            <div class="col-4">
                                <label class="form-label small mb-1 fw-semibold">Rate (₹)</label>
                                <input class="form-control form-control-sm" id="unified_rate" value="0.00" type="number" step="0.01" min="0" />
                            </div>
                            <div class="col-3">
                                <label class="form-label small mb-1 fw-semibold">Qty</label>
                                <input class="form-control form-control-sm" id="unified_qty" value="1" type="number" step="1" min="1" />
                            </div>
                            <div class="col-5">
                                <label class="form-label small mb-1 fw-semibold">Amount</label>
                                <div class="ipd-amt-preview" id="unified_amount_preview">₹0.00</div>
                            </div>
                            <div class="col-5">
                                <label class="form-label small mb-1">Date</label>
                                <input class="form-control form-control-sm" id="unified_date" value="<?= esc($today) ?>" type="date" />
                            </div>
                            <div class="col-7">
                                <label class="form-label small mb-1">Doctor (Optional)</label>
                                <select class="form-select form-select-sm" id="unified_doc_id">
                                    <option value="0">NONE</option>
                                    <?php foreach ($doc_list ?? [] as $doc) : ?>
                                        <option value="<?= esc($doc->id ?? '') ?>"><?= esc($doc->DocSpecName ?? '') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-1">Comment / Remark</label>
                                <input class="form-control form-control-sm" id="unified_comment" value="" type="text" placeholder="Optional note for this charge..." />
                            </div>
                            <div class="col-12 d-grid mt-2">
                                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btn_unified_add" onclick="ipdUnifiedChargeAdd()" disabled>
                                    <i class="bi bi-plus-circle me-1"></i>Add Charge to Bill
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- MODE 2: Doctor Visit Charge -->
                <div id="ipdAddModeDoctor" class="d-none">
                    <div class="ipd-entry-box">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small mb-1 fw-semibold">Doctor</label>
                                <select class="form-select form-select-sm" id="doctor_visit_doc_id">
                                    <option value="">Select Doctor</option>
                                    <?php foreach ($doc_list ?? [] as $doc) : ?>
                                        <option value="<?= esc($doc->id ?? '') ?>"><?= esc($doc->DocSpecName ?? '') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-1 fw-semibold">Visit Type</label>
                                <select class="form-select form-select-sm" id="doctor_visit_fee_type">
                                    <option value="">Select Type</option>
                                    <?php foreach ($doctorVisitFeeTypes as $row) : ?>
                                        <option value="<?= esc($row['id'] ?? 0) ?>"><?= esc($row['fee_type'] ?? '') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-4">
                                <label class="form-label small mb-1 fw-semibold">Rate (₹)</label>
                                <input class="form-control form-control-sm" id="doctor_visit_rate" value="0.00" type="number" step="0.01" min="0" />
                            </div>
                            <div class="col-3">
                                <label class="form-label small mb-1 fw-semibold">Qty</label>
                                <input class="form-control form-control-sm" id="doctor_visit_qty" value="1" type="number" step="1" min="1" />
                            </div>
                            <div class="col-5">
                                <label class="form-label small mb-1 fw-semibold">Amount</label>
                                <div class="ipd-amt-preview" id="doctor_visit_amount_preview">₹0.00</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-1">Description</label>
                                <input class="form-control form-control-sm bg-white" id="doctor_visit_fee_desc" value="" type="text" readonly placeholder="Auto-filled from fee schedule" />
                            </div>
                            <div class="col-4">
                                <label class="form-label small mb-1">Date</label>
                                <input class="form-control form-control-sm" id="doctor_visit_date" value="<?= esc($today) ?>" type="date" />
                            </div>
                            <div class="col-4">
                                <label class="form-label small mb-1">Time</label>
                                <input class="form-control form-control-sm" id="doctor_visit_time" type="time" />
                            </div>
                            <div class="col-4">
                                <label class="form-label small mb-1">Duration (min)</label>
                                <input class="form-control form-control-sm" id="doctor_visit_duration" value="0" type="number" min="0" step="1" />
                            </div>
                            <div class="col-7">
                                <label class="form-label small mb-1">Hospital / Clinic</label>
                                <input class="form-control form-control-sm" id="doctor_visit_hospital" value="" type="text" />
                            </div>
                            <div class="col-5 d-flex align-items-end">
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" id="doctor_visit_outside" value="1">
                                    <label class="form-check-label small" for="doctor_visit_outside">Outside Doctor</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-1">Comment</label>
                                <input class="form-control form-control-sm" id="doctor_visit_comment" value="" type="text" />
                            </div>
                            <div class="col-12 d-grid mt-2">
                                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btn_doctor_visit_add" onclick="ipdDoctorVisitChargeAdd()">
                                    <i class="bi bi-plus-circle me-1"></i>Add Doctor Visit Charge
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- MODE 3: Bedside Clinical / Nursing Filter View -->
                <div id="ipdAddModeBedside" class="d-none">
                    <div class="ipd-entry-box">
                        <div class="small text-muted mb-2">
                            <i class="bi bi-info-circle me-1 text-info"></i>Tip: Bedside items are also searchable in <strong>Quick Search</strong>. Use this view to filter by Item Type.
                        </div>
                        <div class="row g-2">
                            <div class="col-4">
                                <label class="form-label small mb-1">Item Type</label>
                                <select class="form-select form-select-sm" id="bedside_item_type">
                                    <option value="">All</option>
                                </select>
                            </div>
                            <div class="col-4">
                                <label class="form-label small mb-1">Category</label>
                                <select class="form-select form-select-sm" id="bedside_category">
                                    <option value="">All</option>
                                    <?php foreach (array_keys($bedsideItemsByCategory) as $categoryName) : ?>
                                        <option value="<?= esc($categoryName) ?>"><?= esc($categoryName) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-4">
                                <label class="form-label small mb-1">Search</label>
                                <input type="text" class="form-control form-control-sm" id="bedside_item_search" placeholder="Code / name">
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-1 fw-semibold">Bedside Item</label>
                                <select class="form-select form-select-sm" id="bedside_item_id">
                                    <option value="">Select Item</option>
                                </select>
                            </div>
                            <div class="col-4">
                                <label class="form-label small mb-1 fw-semibold">Rate (₹)</label>
                                <input class="form-control form-control-sm" id="bedside_item_rate" value="0.00" type="number" step="0.01" min="0" />
                            </div>
                            <div class="col-3">
                                <label class="form-label small mb-1 fw-semibold">Qty</label>
                                <input class="form-control form-control-sm" id="bedside_item_qty" value="1" type="number" step="1" min="1" />
                            </div>
                            <div class="col-5">
                                <label class="form-label small mb-1">Date</label>
                                <input class="form-control form-control-sm" id="bedside_item_date" value="<?= esc($today) ?>" type="date" />
                            </div>
                            <div class="col-6">
                                <label class="form-label small mb-1">Doctor</label>
                                <select class="form-select form-select-sm" id="bedside_doc_id">
                                    <option value="0">NONE</option>
                                    <?php foreach ($doc_list ?? [] as $doc) : ?>
                                        <option value="<?= esc($doc->id ?? '') ?>"><?= esc($doc->DocSpecName ?? '') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small mb-1">Comment</label>
                                <input class="form-control form-control-sm" id="bedside_comment" value="" type="text" />
                            </div>
                            <div class="col-12 d-grid mt-2">
                                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btn_bedside_add" onclick="ipdBedsideChargeAdd()">
                                    <i class="bi bi-plus-circle me-1"></i>Add Bedside Charge
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var ipdChargeCsrfName = '<?= esc($csrfName) ?>';
    var ipdChargeCsrfHash = '<?= esc($csrfHash) ?>';
    var ipdChargeBaseUrl = '<?= base_url() ?>';
    var ipdChargeIpdId = <?= (int) $ipdId ?>;
    var ipdChargeTabRefreshUrl = '<?= base_url('billing/ipd/panel/' . $ipdId . '/tab/ipd-charges') ?>';
    var ipdChargeDefaultPackageId = <?= (int) $defaultPackageId ?>;
    var ipdToday = '<?= esc($today) ?>';

    var unifiedCatalog = <?= json_encode($unifiedCatalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || [];
    var bedsideItemsByCategory = <?= json_encode($bedsideItemsByCategory, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || {};
    var doctorVisitFeeTypes = <?= json_encode($doctorVisitFeeTypes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || [];
    var doctorVisitFeeMap = <?= json_encode($doctorVisitFeeMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || {};
    var kpiSummary = <?= json_encode($kpiSummary, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    // Keep top IPD Billing KPI cards in sync on every load/refresh
    if (typeof window.ipdUpdateKpiCards === 'function' && kpiSummary) {
        window.ipdUpdateKpiCards(kpiSummary);
    }

    var catalogByUid = {};
    unifiedCatalog.forEach(function (item) {
        item._search = (
            String(item.name || '') + ' ' +
            String(item.category || '') + ' ' +
            String(item.code || '') + ' ' +
            String(item.detail || '')
        ).toLowerCase();
        catalogByUid[item.uid] = item;
    });

    var filteredItems = [];
    var kbdIndex = -1;
    var selectedUid = '';

    function escHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function escapeRegex(str) {
        return String(str || '').replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function highlightText(text, tokens) {
        var safe = escHtml(text);
        if (!tokens || !tokens.length) {
            return safe;
        }
        tokens.forEach(function (tok) {
            if (!tok) return;
            var re = new RegExp('(' + escapeRegex(escHtml(tok)) + ')', 'gi');
            safe = safe.replace(re, '<span class="ipd-catalog-highlight">$1</span>');
        });
        return safe;
    }

    function fmtRupee(val) {
        var n = parseFloat(val);
        if (isNaN(n)) n = 0;
        return '₹' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function showChargeAlert(msg, type) {
        var box = $('#ipdChargeStatusAlert');
        box.removeClass('d-none alert-danger alert-success alert-warning')
           .addClass('alert-' + (type || 'danger'))
           .text(msg);
    }

    function clearChargeAlert() {
        $('#ipdChargeStatusAlert').addClass('d-none').text('');
    }

    function updateUnifiedAmountPreview() {
        var rate = parseFloat($('#unified_rate').val()) || 0;
        var qty = parseFloat($('#unified_qty').val()) || 0;
        $('#unified_amount_preview').text(fmtRupee(rate * qty));
    }

    function updateDoctorVisitAmountPreview() {
        var rate = parseFloat($('#doctor_visit_rate').val()) || 0;
        var qty = parseFloat($('#doctor_visit_qty').val()) || 0;
        $('#doctor_visit_amount_preview').text(fmtRupee(rate * qty));
    }

    function renderCatalogList() {
        var rawQuery = ($('#ipd_global_charge_search').val() || '').trim();
        var catKey = $('#ipd_global_category_filter').val() || '';
        var tokens = rawQuery.toLowerCase().split(/\s+/).filter(Boolean);

        $('#ipd_global_search_clear').toggle(rawQuery.length > 0);

        filteredItems = unifiedCatalog.filter(function (item) {
            if (catKey !== '' && item.cat_key !== catKey) {
                return false;
            }
            if (tokens.length === 0) {
                return true;
            }
            for (var i = 0; i < tokens.length; i++) {
                if (item._search.indexOf(tokens[i]) === -1) {
                    return false;
                }
            }
            return true;
        });

        var totalMatches = filteredItems.length;
        var displayLimit = 60;
        var visibleItems = filteredItems.slice(0, displayLimit);

        if (rawQuery !== '' || catKey !== '') {
            $('#ipd_catalog_match_count').text(totalMatches + ' match' + (totalMatches === 1 ? '' : 'es'));
        } else {
            $('#ipd_catalog_match_count').text(totalMatches + ' total');
        }

        var container = $('#ipd_catalog_results');
        if (visibleItems.length === 0) {
            container.html(
                '<div class="text-center text-muted py-4 px-2 small">' +
                '<i class="bi bi-search d-block fs-5 mb-1 opacity-50"></i>' +
                'No matching charge found. Try another keyword or switch category to <strong>All Categories</strong>.' +
                '</div>'
            );
            kbdIndex = -1;
            return;
        }

        var html = '';
        visibleItems.forEach(function (item, idx) {
            var isSel = item.uid === selectedUid;
            var isBedside = item.source === 'bedside';
            var cls = 'ipd-catalog-item' + (isSel ? ' is-selected' : '');
            html += '<div class="' + cls + '" data-uid="' + escHtml(item.uid) + '" data-idx="' + idx + '">';
            html += '<div class="min-w-0 flex-grow-1">';
            html += '<div class="ipd-catalog-name text-truncate" title="' + escHtml(item.name) + '">' + highlightText(item.name, tokens) + '</div>';
            html += '<div class="ipd-catalog-meta">';
            html += '<span class="ipd-catalog-cat' + (isBedside ? ' is-bedside' : '') + '">' + highlightText(item.category, tokens) + '</span>';
            if (item.code) {
                html += '<span class="font-monospace">' + highlightText(item.code, tokens) + '</span>';
            }
            html += '</div></div>';
            html += '<div class="ipd-catalog-price">' + fmtRupee(item.rate) + '</div>';
            html += '</div>';
        });

        if (totalMatches > displayLimit) {
            html += '<div class="text-center text-muted small py-2 bg-light border-top">Showing first ' + displayLimit + ' of ' + totalMatches + ' items — type to narrow down</div>';
        }

        container.html(html);
        kbdIndex = -1;
    }

    function selectCatalogItem(uid, focusQty) {
        var item = catalogByUid[uid];
        if (!item) return;

        clearChargeAlert();
        selectedUid = uid;
        $('#unified_selected_uid').val(item.uid);
        $('#unified_selected_source').val(item.source);
        $('#unified_selected_type_id').val(item.type_id || 0);
        $('#unified_selected_item_id').val(item.item_id || 0);

        $('#unified_selected_name').text(item.name);
        $('#unified_selected_cat').text(item.category + (item.code ? ' · ' + item.code : ''));
        $('#unified_selected_banner').removeClass('d-none');
        $('#unified_empty_hint').addClass('d-none');

        $('#unified_rate').val(Number(item.rate || 0).toFixed(2));
        $('#unified_qty').val(1);
        $('#btn_unified_add').prop('disabled', false);
        updateUnifiedAmountPreview();

        $('#ipd_catalog_results .ipd-catalog-item').removeClass('is-selected');
        $('#ipd_catalog_results .ipd-catalog-item[data-uid="' + uid.replace(/"/g, '\\"') + '"]').addClass('is-selected');

        if (focusQty) {
            $('#unified_qty').focus().select();
        }
    }

    window.ipdClearSelectedItem = function () {
        selectedUid = '';
        $('#unified_selected_uid').val('');
        $('#unified_selected_source').val('');
        $('#unified_selected_type_id').val('0');
        $('#unified_selected_item_id').val('0');
        $('#unified_selected_banner').addClass('d-none');
        $('#unified_empty_hint').removeClass('d-none');
        $('#unified_rate').val('0.00');
        $('#unified_qty').val('1');
        $('#btn_unified_add').prop('disabled', true);
        updateUnifiedAmountPreview();
        $('#ipd_catalog_results .ipd-catalog-item').removeClass('is-selected');
        $('#ipd_global_charge_search').focus();
    };

    window.ipdSwitchAddMode = function (mode) {
        clearChargeAlert();
        $('.ipd-mode-pill').removeClass('active');
        $('.ipd-mode-pill[data-mode="' + mode + '"]').addClass('active');
        $('#ipdAddModeQuick').toggleClass('d-none', mode !== 'quick');
        $('#ipdAddModeDoctor').toggleClass('d-none', mode !== 'doctor');
        $('#ipdAddModeBedside').toggleClass('d-none', mode !== 'bedside');
        window.__ipdLastAddMode = mode;

        if (mode === 'quick') {
            setTimeout(function () { $('#ipd_global_charge_search').focus(); }, 30);
        }
    };

    window.ipdUnifiedChargeAdd = function () {
        clearChargeAlert();
        var source = $('#unified_selected_source').val() || '';
        var itemId = parseInt($('#unified_selected_item_id').val() || '0', 10);
        var typeId = parseInt($('#unified_selected_type_id').val() || '0', 10);

        if (!source || itemId <= 0) {
            showChargeAlert('Please select a charge item first.', 'warning');
            return;
        }

        var btn = $('#btn_unified_add');
        var origHtml = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Adding...');

        var payload = {};
        payload[ipdChargeCsrfName] = ipdChargeCsrfHash;
        payload.item_rate = $('#unified_rate').val() || 0;
        payload.item_qty = $('#unified_qty').val() || 1;
        payload.item_date = $('#unified_date').val() || ipdToday;
        payload.comment = $('#unified_comment').val() || '';
        payload.doc_id = $('#unified_doc_id').val() || 0;

        var url = '';
        if (source === 'bedside') {
            payload.bedside_item_id = itemId;
            url = ipdChargeBaseUrl + 'billing/ipd/bedside-charge/add/' + ipdChargeIpdId;
        } else {
            payload.item_type = typeId;
            payload.item_id = itemId;
            url = ipdChargeBaseUrl + 'billing/ipd/charge/add/' + ipdChargeIpdId;
        }

        $.post(url, payload, function (resp) {
            if (resp && resp.ok === false) {
                btn.prop('disabled', false).html(origHtml);
                showChargeAlert(resp.error || 'Unable to add charge.', 'danger');
                return;
            }
            load_form_div(ipdChargeTabRefreshUrl, 'tab_charges_content');
        }, 'json').fail(function (xhr) {
            btn.prop('disabled', false).html(origHtml);
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to add charge.';
            showChargeAlert(msg, 'danger');
        });
    };

    // Bedside Mode Helpers
    function getAllBedsideItems() {
        var all = [];
        Object.keys(bedsideItemsByCategory || {}).forEach(function (categoryName) {
            (bedsideItemsByCategory[categoryName] || []).forEach(function (row) {
                all.push(row);
            });
        });
        return all;
    }

    function bedsideRefreshTypeOptions() {
        var allItems = getAllBedsideItems();
        var selectedType = $('#bedside_item_type').val() || '';
        var types = {};
        allItems.forEach(function (item) {
            var typeName = String(item.item_type || '').trim();
            if (typeName !== '') types[typeName] = true;
        });

        var typeSelect = $('#bedside_item_type');
        typeSelect.empty().append('<option value="">All</option>');
        Object.keys(types).sort().forEach(function (typeName) {
            typeSelect.append($('<option></option>').attr('value', typeName).text(typeName));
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
            if (selectedType !== '' && typeName !== selectedType) return;
            var categoryName = String(item.category || '').trim() || 'General';
            categories[categoryName] = true;
        });

        var categorySelect = $('#bedside_category');
        categorySelect.empty().append('<option value="">All</option>');
        Object.keys(categories).sort().forEach(function (categoryName) {
            categorySelect.append($('<option></option>').attr('value', categoryName).text(categoryName));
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
        itemSelect.empty().append('<option value="">Select Item</option>');

        var sourceList = category !== '' ? (bedsideItemsByCategory[category] || []) : getAllBedsideItems();
        var items = sourceList.filter(function (item) {
            var typeName = String(item.item_type || '').trim();
            var itemName = String(item.item_name || '').toLowerCase();
            var itemCode = String(item.item_code || '').toLowerCase();
            if (search !== '' && itemName.indexOf(search) === -1 && itemCode.indexOf(search) === -1) {
                return false;
            }
            return selectedType === '' || typeName === selectedType;
        });

        items.forEach(function (item) {
            var rate = Number(item.default_rate || 0);
            var label = (item.item_name || '') + ' [₹' + rate.toFixed(2) + ']';
            var insuranceCode = String(item.insurance_code || '').trim();
            if (insuranceCode !== '') {
                label += ' {' + insuranceCode + '}';
            }
            itemSelect.append(
                $('<option></option>')
                    .attr('value', item.item_id)
                    .attr('data-rate', rate)
                    .text(label)
            );
        });
        $('#bedside_item_rate').val('0.00');
    }

    function bedsideSetRate() {
        var selected = $('#bedside_item_id option:selected');
        var rate = selected.data('rate');
        $('#bedside_item_rate').val(rate !== undefined ? Number(rate).toFixed(2) : '0.00');
    }

    window.ipdBedsideChargeAdd = function () {
        clearChargeAlert();
        var bedsideItemId = $('#bedside_item_id').val() || '';
        if (!bedsideItemId) {
            showChargeAlert('Please select a bedside item.', 'warning');
            return;
        }

        var btn = $('#btn_bedside_add');
        var origHtml = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Adding...');

        var payload = {};
        payload[ipdChargeCsrfName] = ipdChargeCsrfHash;
        payload.bedside_item_id = bedsideItemId;
        payload.item_rate = $('#bedside_item_rate').val() || 0;
        payload.item_qty = $('#bedside_item_qty').val() || 1;
        payload.item_date = $('#bedside_item_date').val() || ipdToday;
        payload.comment = $('#bedside_comment').val() || '';
        payload.doc_id = $('#bedside_doc_id').val() || 0;

        $.post(ipdChargeBaseUrl + 'billing/ipd/bedside-charge/add/' + ipdChargeIpdId, payload, function (resp) {
            if (resp && resp.ok) {
                load_form_div(ipdChargeTabRefreshUrl, 'tab_charges_content');
                return;
            }
            btn.prop('disabled', false).html(origHtml);
            showChargeAlert((resp && resp.error) ? resp.error : 'Unable to add bedside charge.', 'danger');
        }, 'json').fail(function (xhr) {
            btn.prop('disabled', false).html(origHtml);
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to add bedside charge.';
            showChargeAlert(msg, 'danger');
        });
    };

    // Doctor Visit Helpers
    function doctorVisitRefreshTypes() {
        var docId = parseInt($('#doctor_visit_doc_id').val() || '0', 10);
        var selectedFeeType = $('#doctor_visit_fee_type').val() || '';
        var feeTypeSelect = $('#doctor_visit_fee_type');
        feeTypeSelect.empty().append('<option value="">Select Type</option>');

        if (docId > 0 && doctorVisitFeeMap[docId]) {
            var docFees = doctorVisitFeeMap[docId];
            Object.keys(docFees).forEach(function (feeTypeId) {
                var row = docFees[feeTypeId] || {};
                var label = String(row.fee_type || '').trim() || ('Visit Type ' + feeTypeId);
                feeTypeSelect.append($('<option></option>').attr('value', feeTypeId).text(label));
            });
        } else {
            (doctorVisitFeeTypes || []).forEach(function (row) {
                feeTypeSelect.append($('<option></option>').attr('value', row.id).text(row.fee_type || ''));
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
        } else {
            $('#doctor_visit_rate').val('0.00');
            $('#doctor_visit_fee_desc').val('');
        }
        updateDoctorVisitAmountPreview();
    }

    window.ipdDoctorVisitChargeAdd = function () {
        clearChargeAlert();
        var docId = $('#doctor_visit_doc_id').val() || '';
        if (!docId) {
            showChargeAlert('Please select a doctor.', 'warning');
            return;
        }

        var btn = $('#btn_doctor_visit_add');
        var origHtml = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Adding...');

        var payload = {};
        payload[ipdChargeCsrfName] = ipdChargeCsrfHash;
        payload.doc_id = docId;
        payload.fee_type_id = $('#doctor_visit_fee_type').val() || 0;
        payload.item_rate = $('#doctor_visit_rate').val() || 0;
        payload.item_qty = $('#doctor_visit_qty').val() || 1;
        payload.item_date = $('#doctor_visit_date').val() || ipdToday;
        payload.visit_time = $('#doctor_visit_time').val() || '';
        payload.duration = $('#doctor_visit_duration').val() || 0;
        payload.hospital_clinic = $('#doctor_visit_hospital').val() || '';
        payload.is_outside_doctor = $('#doctor_visit_outside').is(':checked') ? 1 : 0;
        payload.comment = $('#doctor_visit_comment').val() || '';

        $.post(ipdChargeBaseUrl + 'billing/ipd/doctor-visit/add/' + ipdChargeIpdId, payload, function (resp) {
            if (resp && resp.ok) {
                load_form_div(ipdChargeTabRefreshUrl, 'tab_charges_content');
                return;
            }
            btn.prop('disabled', false).html(origHtml);
            showChargeAlert((resp && resp.error) ? resp.error : 'Unable to add doctor visit charge.', 'danger');
        }, 'json').fail(function (xhr) {
            btn.prop('disabled', false).html(origHtml);
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to add doctor visit charge.';
            showChargeAlert(msg, 'danger');
        });
    };

    // Ledger Actions
    window.ipdChargeUpdate = function (itemId) {
        var qty = document.getElementById('input_qty_' + itemId).value;
        var rate = document.getElementById('hidden_rate_' + itemId).value;

        var payload = {};
        payload[ipdChargeCsrfName] = ipdChargeCsrfHash;
        payload.item_qty = qty;
        payload.item_rate = rate;

        $.post(ipdChargeBaseUrl + 'billing/ipd/charge/update/' + itemId, payload, function () {
            load_form_div(ipdChargeTabRefreshUrl, 'tab_charges_content');
        });
    };

    window.ipdChargeDelete = function (itemId) {
        if (!confirm('Remove this charge item?')) {
            return;
        }
        var payload = {};
        payload[ipdChargeCsrfName] = ipdChargeCsrfHash;

        $.post(ipdChargeBaseUrl + 'billing/ipd/charge/delete/' + itemId, payload, function (resp) {
            if (resp && resp.ok) {
                load_form_div(ipdChargeTabRefreshUrl, 'tab_charges_content');
                return;
            }
            alert((resp && resp.error) ? resp.error : 'Unable to remove charge item');
        }, 'json').fail(function (xhr) {
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to remove charge item';
            alert(msg);
        });
    };

    window.ipdChargeTogglePackage = function (checkbox, itemId) {
        var payload = {};
        payload[ipdChargeCsrfName] = ipdChargeCsrfHash;
        payload.package_id = checkbox.checked ? ipdChargeDefaultPackageId : 0;

        $.post(ipdChargeBaseUrl + 'billing/ipd/charge/package/' + itemId, payload, function () {
            load_form_div(ipdChargeTabRefreshUrl, 'tab_charges_content');
        });
    };

    // Event Bindings
    $('#ipd_global_charge_search').on('input', renderCatalogList);
    $('#ipd_global_category_filter').on('change', renderCatalogList);
    $('#ipd_global_search_clear').on('click', function () {
        $('#ipd_global_charge_search').val('').focus();
        renderCatalogList();
    });

    $('#ipd_global_charge_search').on('keydown', function (e) {
        var rows = $('#ipd_catalog_results .ipd-catalog-item');
        if (!rows.length) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            kbdIndex = Math.min(rows.length - 1, kbdIndex + 1);
            rows.removeClass('kbd-active');
            var activeRow = rows.eq(kbdIndex).addClass('kbd-active')[0];
            if (activeRow) activeRow.scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            kbdIndex = Math.max(0, kbdIndex - 1);
            rows.removeClass('kbd-active');
            var activeRowUp = rows.eq(kbdIndex).addClass('kbd-active')[0];
            if (activeRowUp) activeRowUp.scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            var targetIdx = kbdIndex >= 0 ? kbdIndex : 0;
            var uid = rows.eq(targetIdx).attr('data-uid');
            if (uid) selectCatalogItem(uid, true);
        }
    });

    $('#ipd_catalog_results').on('click', '.ipd-catalog-item', function () {
        var uid = $(this).attr('data-uid');
        if (uid) selectCatalogItem(uid, true);
    });

    $('#unified_rate, #unified_qty').on('input', updateUnifiedAmountPreview);
    $('#unified_qty, #unified_rate, #unified_comment').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (!$('#btn_unified_add').prop('disabled')) {
                window.ipdUnifiedChargeAdd();
            }
        }
    });

    $('#doctor_visit_rate, #doctor_visit_qty').on('input', updateDoctorVisitAmountPreview);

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

    $('#ipd_ledger_filter').on('input', function () {
        var q = ($(this).val() || '').toLowerCase().trim();
        var rows = $('#ipdLedgerTable tbody tr[data-ledger-row="1"]');
        var metaRows = $('#ipdLedgerTable tbody tr[data-ledger-meta="1"]');
        if (q === '') {
            rows.show();
            metaRows.show();
            return;
        }
        metaRows.hide();
        rows.each(function () {
            var hay = String($(this).attr('data-search') || '');
            $(this).toggle(hay.indexOf(q) !== -1);
        });
    });

    // Init
    renderCatalogList();
    bedsideRefreshTypeOptions();
    bedsideRefreshCategories();
    bedsideRefreshItems();
    doctorVisitRefreshTypes();
    doctorVisitRefreshRate();

    // Restore last used add mode across AJAX tab refreshes
    if (window.__ipdLastAddMode && ['quick', 'doctor', 'bedside'].indexOf(window.__ipdLastAddMode) !== -1) {
        window.ipdSwitchAddMode(window.__ipdLastAddMode);
    }
})();
</script>
