<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * Reusable service to import Legacy Hospital Store Masters & Current Running Stock
 * (from `stock_supplier`, `med_store_product_master`, `purchase_invoice_item_stock`,
 * `invoice_stock_master`) into the unified NABH `hsm_*` tables as Opening Stock.
 *
 * Idempotent: uses `legacy_ref_id` on suppliers/items and `(item_id, location_id, batch_no, expiry_date)`
 * with `grn_id IS NULL` for opening batches so re-running never duplicates records.
 */
class HospitalStoreLegacyImportService
{
    private BaseConnection $targetDb;

    public function __construct(?BaseConnection $targetDb = null)
    {
        $this->targetDb = $targetDb ?? \Config\Database::connect();
    }

    /**
     * Check whether legacy tables exist in a mysqli source connection.
     */
    public function inspectSource(\mysqli $src): array
    {
        $info = [
            'has_suppliers' => false,
            'has_items'     => false,
            'has_stock'     => false,
            'has_indents'   => false,
            'suppliers'     => 0,
            'items'         => 0,
            'live_batches'  => 0,
            'valid_batches' => 0,
            'expired_batches' => 0,
            'total_units'   => 0.0,
            'approx_value'  => 0.0,
        ];

        $checkTable = static function (\mysqli $conn, string $table): bool {
            $res = @$conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($table) . "'");
            return $res && $res->num_rows > 0;
        };

        if ($checkTable($src, 'stock_supplier')) {
            $info['has_suppliers'] = true;
            $r = $src->query('SELECT COUNT(*) AS c FROM stock_supplier');
            $info['suppliers'] = (int) ($r ? ($r->fetch_assoc()['c'] ?? 0) : 0);
        }

        if ($checkTable($src, 'med_store_product_master')) {
            $info['has_items'] = true;
            $r = $src->query('SELECT COUNT(*) AS c FROM med_store_product_master');
            $info['items'] = (int) ($r ? ($r->fetch_assoc()['c'] ?? 0) : 0);
        }

        if ($checkTable($src, 'invoice_stock_master')) {
            $info['has_indents'] = true;
        }

        if ($checkTable($src, 'purchase_invoice_item_stock')) {
            $info['has_stock'] = true;
            $q = $src->query("
                SELECT
                    COUNT(*) AS live_batches,
                    SUM(CASE WHEN expiry_date IS NULL OR expiry_date >= CURDATE() THEN 1 ELSE 0 END) AS valid_batches,
                    SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date < CURDATE() THEN 1 ELSE 0 END) AS expired_batches,
                    COALESCE(SUM(total_unit - total_sale_unit - total_return_unit - total_lost_unit), 0) AS total_units,
                    COALESCE(SUM((total_unit - total_sale_unit - total_return_unit - total_lost_unit) * COALESCE(purchase_unit_rate, 0)), 0) AS approx_value
                FROM purchase_invoice_item_stock
                WHERE (total_unit - total_sale_unit - total_return_unit - total_lost_unit) > 0
                  AND COALESCE(remove_item, 0) = 0
            ");
            if ($q && ($row = $q->fetch_assoc())) {
                $info['live_batches']    = (int) ($row['live_batches'] ?? 0);
                $info['valid_batches']   = (int) ($row['valid_batches'] ?? 0);
                $info['expired_batches'] = (int) ($row['expired_batches'] ?? 0);
                $info['total_units']     = (float) ($row['total_units'] ?? 0);
                $info['approx_value']    = round((float) ($row['approx_value'] ?? 0), 2);
            }
        }

        return $info;
    }

    /**
     * Import Masters + Current Running Stock as Opening Stock.
     *
     * @param array{dry_run?:bool,include_expired?:bool,user_id?:int,location_id?:int} $options
     */
    public function importFromMysqli(\mysqli $src, array $options = []): array
    {
        $dryRun         = (bool) ($options['dry_run'] ?? false);
        $includeExpired = (bool) ($options['include_expired'] ?? true);
        $userId         = (int) ($options['user_id'] ?? 0);
        $targetLocId    = (int) ($options['location_id'] ?? 0);

        $stats = [
            'dry_run'              => $dryRun,
            'suppliers_inserted'   => 0,
            'suppliers_skipped'    => 0,
            'locations_inserted'   => 0,
            'items_inserted'       => 0,
            'items_skipped'        => 0,
            'batches_inserted'     => 0,
            'batches_expired'      => 0,
            'batches_skipped'      => 0,
            'opening_units_added'  => 0.0,
            'opening_value_added'  => 0.0,
            'items_synced'         => 0,
        ];

        $now   = date('Y-m-d H:i:s');
        $today = date('Y-m-d');

        // 1. Ensure Categories map
        $catMap = $this->loadCategoryMap();

        // 2. Ensure Central Store location ID
        if ($targetLocId <= 0) {
            $mainLoc = $this->targetDb->table('hsm_locations')
                ->where('code', 'MAIN-STORE')
                ->get()
                ->getRowArray();
            if ($mainLoc) {
                $targetLocId = (int) $mainLoc['id'];
            } else {
                $firstLoc = $this->targetDb->table('hsm_locations')->orderBy('id', 'ASC')->limit(1)->get()->getRowArray();
                $targetLocId = $firstLoc ? (int) $firstLoc['id'] : 1;
            }
        }

        if (! $dryRun) {
            $this->targetDb->transStart();
        }

        // ---------------------------------------------------------------------
        // A. SUPPLIERS (stock_supplier -> hsm_suppliers)
        // ---------------------------------------------------------------------
        $resSup = @$src->query('SELECT * FROM stock_supplier ORDER BY sid ASC');
        if ($resSup) {
            $existingByLegacy = [];
            $existingByName   = [];
            foreach ($this->targetDb->table('hsm_suppliers')->select('id, name, legacy_ref_id')->get()->getResultArray() as $r) {
                if (! empty($r['legacy_ref_id'])) {
                    $existingByLegacy[(int) $r['legacy_ref_id']] = (int) $r['id'];
                }
                $existingByName[strtolower(trim((string) $r['name']))] = (int) $r['id'];
            }

            while ($row = $resSup->fetch_assoc()) {
                $sid  = (int) ($row['sid'] ?? 0);
                $name = trim((string) ($row['name_supplier'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $nameKey = strtolower($name);
                if (isset($existingByLegacy[$sid]) || isset($existingByName[$nameKey])) {
                    $stats['suppliers_skipped']++;
                    continue;
                }

                $addrParts = array_filter([trim((string) ($row['city'] ?? '')), trim((string) ($row['state'] ?? ''))]);
                $payload = [
                    'name'           => $name,
                    'contact_person' => trim((string) ($row['short_name'] ?? '')) ?: null,
                    'phone'          => trim((string) ($row['contact_no'] ?? '')) ?: null,
                    'gst_no'         => trim((string) ($row['gst_no'] ?? '')) ?: null,
                    'address'        => $addrParts ? implode(', ', $addrParts) : null,
                    'status'         => ((int) ($row['active'] ?? 1)) === 1 ? 'active' : 'inactive',
                    'legacy_ref_id'  => $sid > 0 ? $sid : null,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ];

                if (! $dryRun) {
                    $this->targetDb->table('hsm_suppliers')->insert($payload);
                    $newId = (int) $this->targetDb->insertID();
                    $existingByLegacy[$sid] = $newId;
                    $existingByName[$nameKey] = $newId;
                }
                $stats['suppliers_inserted']++;
            }
        }

        // ---------------------------------------------------------------------
        // B. DEPARTMENTS / LOCATIONS (invoice_stock_master -> hsm_locations)
        // ---------------------------------------------------------------------
        $resLoc = @$src->query("SELECT DISTINCT TRIM(issued_name) AS loc_name FROM invoice_stock_master WHERE issued_name IS NOT NULL AND TRIM(issued_name) != ''");
        if ($resLoc) {
            $existingLocNames = [];
            $existingLocCodes = [];
            foreach ($this->targetDb->table('hsm_locations')->select('code, name')->get()->getResultArray() as $lr) {
                $existingLocNames[strtolower(trim((string) $lr['name']))] = true;
                $existingLocCodes[strtoupper(trim((string) $lr['code']))] = true;
            }

            while ($row = $resLoc->fetch_assoc()) {
                $locName = trim((string) ($row['loc_name'] ?? ''));
                if ($locName === '' || isset($existingLocNames[strtolower($locName)])) {
                    continue;
                }
                $baseCode = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', $locName));
                $baseCode = trim(substr($baseCode, 0, 22), '-');
                if ($baseCode === '') {
                    $baseCode = 'DEPT';
                }
                $code = $baseCode;
                $suffix = 1;
                while (isset($existingLocCodes[$code])) {
                    $code = substr($baseCode, 0, 19) . '-' . $suffix++;
                }

                $locType = 'department';
                $low = strtolower($locName);
                if (str_contains($low, 'ward') || str_contains($low, 'hdu') || str_contains($low, 'icu')) {
                    $locType = 'ward';
                } elseif (str_contains($low, 'ot')) {
                    $locType = 'ot';
                } elseif (str_contains($low, 'lab') || str_contains($low, 'x-ray') || str_contains($low, 'ct')) {
                    $locType = 'diagnostic';
                }

                if (! $dryRun) {
                    $this->targetDb->table('hsm_locations')->insert([
                        'code'          => $code,
                        'name'          => $locName,
                        'location_type' => $locType,
                        'status'        => 'active',
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]);
                }
                $existingLocNames[strtolower($locName)] = true;
                $existingLocCodes[$code] = true;
                $stats['locations_inserted']++;
            }
        }

        // ---------------------------------------------------------------------
        // C. ITEMS MASTER (med_store_product_master -> hsm_items)
        // ---------------------------------------------------------------------
        $itemIdMap = []; // legacy_id => hsm_items.id
        $existingCodes = [];
        foreach ($this->targetDb->table('hsm_items')->select('id, item_code, name, legacy_ref_id')->get()->getResultArray() as $ir) {
            if (! empty($ir['legacy_ref_id'])) {
                $itemIdMap[(int) $ir['legacy_ref_id']] = (int) $ir['id'];
            }
            $existingCodes[strtoupper(trim((string) $ir['item_code']))] = (int) $ir['id'];
        }

        $resItems = @$src->query('SELECT * FROM med_store_product_master ORDER BY id ASC');
        if ($resItems) {
            while ($row = $resItems->fetch_assoc()) {
                $legacyId = (int) ($row['id'] ?? 0);
                $itemName = trim((string) ($row['item_name'] ?? ''));
                if ($legacyId <= 0 || $itemName === '') {
                    continue;
                }
                if (isset($itemIdMap[$legacyId])) {
                    $stats['items_skipped']++;
                    continue;
                }

                $formulation = strtoupper(trim((string) ($row['formulation'] ?? '')));
                $catId       = $this->resolveCategoryId($formulation, $itemName, $catMap);
                $uom         = $this->normalizeUom($formulation);
                $packing     = max(1, (int) ($row['packing'] ?? 1));
                $gst         = round((float) ($row['CGST_per'] ?? 0) + (float) ($row['SGST_per'] ?? 0), 2);
                $generic     = trim((string) ($row['genericname'] ?? ''));
                if (in_array(strtoupper($generic), ['', 'NA', 'N/A', '0', '-'], true)) {
                    $generic = null;
                }

                $code = sprintf('LEG-%05d', $legacyId);
                if (isset($existingCodes[$code])) {
                    $code = sprintf('LEG-%05d-%d', $legacyId, rand(10, 99));
                }

                $isImplant = (bool) preg_match('/\b(IMPLANT|IOL|LENS|STENT|MESH|PLATE|SCREW)\b/i', $itemName);
                $isCold    = ! empty($row['cold_storage']) && ! in_array(strtolower(trim((string) $row['cold_storage'])), ['0', 'no', 'na', ''], true);

                $payload = [
                    'item_code'          => $code,
                    'name'               => substr($itemName, 0, 180),
                    'generic_name'       => $generic ? substr($generic, 0, 180) : null,
                    'category_id'        => $catId,
                    'item_type'          => $isImplant ? 'implant' : 'consumable',
                    'hsn_code'           => trim((string) ($row['HSNCODE'] ?? '')) ?: null,
                    'gst_percent'        => $gst,
                    'uom'                => $uom,
                    'purchase_uom'       => $packing > 1 ? 'Pack' : $uom,
                    'issue_uom'          => $uom,
                    'issue_per_purchase' => $packing,
                    'store_location'     => trim(implode(' / ', array_filter([
                        trim((string) ($row['rack_no'] ?? '')),
                        trim((string) ($row['shelf_no'] ?? '')),
                    ]))) ?: null,
                    'current_stock'      => 0,
                    'min_stock_level'    => max(0, (float) ($row['re_order_qty'] ?? 0)),
                    'reorder_level'      => max(0, (float) ($row['re_order_qty'] ?? 0)),
                    'unit_cost'          => 0,
                    'mrp'                => 0,
                    'is_high_alert'      => ((int) ($row['high_risk'] ?? 0)) === 1 ? 1 : 0,
                    'is_cold_chain'      => $isCold ? 1 : 0,
                    'is_narcotic'        => ((int) ($row['narcotic'] ?? 0)) === 1 ? 1 : 0,
                    'is_implant'         => $isImplant ? 1 : 0,
                    'batch_mandatory'    => ((int) ($row['batch_applicable'] ?? 1)) === 1 ? 1 : 0,
                    'default_billable'   => $isImplant ? 1 : 0,
                    'status'             => ((int) ($row['is_continue'] ?? 1)) === 1 ? 'active' : 'inactive',
                    'legacy_ref_id'      => $legacyId,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ];

                if (! $dryRun) {
                    $this->targetDb->table('hsm_items')->insert($payload);
                    $newItemId = (int) $this->targetDb->insertID();
                    $itemIdMap[$legacyId] = $newItemId;
                    $existingCodes[$code] = $newItemId;
                } else {
                    // Use negative placeholder in dry-run so stock preview still counts accurately
                    $itemIdMap[$legacyId] = -$legacyId;
                }
                $stats['items_inserted']++;
            }
        }

        // ---------------------------------------------------------------------
        // D. CURRENT RUNNING STOCK AS OPENING STOCK (purchase_invoice_item_stock)
        // Consolidated by (item_code, batch_no, expiry_date) so multiple legacy
        // purchase invoices of the same batch sum cleanly to 100% exact stock.
        // ---------------------------------------------------------------------
        $resStock = @$src->query("
            SELECT
                MIN(id) AS id,
                item_code,
                MAX(Item_name) AS Item_name,
                MAX(packing) AS packing,
                TRIM(COALESCE(batch_no, '')) AS batch_no,
                CASE WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' THEN NULL ELSE expiry_date END AS expiry_date,
                SUM(total_unit - total_sale_unit - total_return_unit - total_lost_unit) AS avail_qty,
                ROUND(
                    SUM(
                        (total_unit - total_sale_unit - total_return_unit - total_lost_unit) *
                        CASE
                            WHEN COALESCE(purchase_unit_rate, 0) > 0 THEN purchase_unit_rate
                            WHEN COALESCE(purchase_price, 0) > 0 THEN (purchase_price / GREATEST(1, COALESCE(packing, 1)))
                            ELSE 0
                        END
                    ) / NULLIF(SUM(total_unit - total_sale_unit - total_return_unit - total_lost_unit), 0),
                    2
                ) AS purchase_unit_rate,
                MAX(mrp) AS mrp,
                MAX(COALESCE(CGST_per, 0) + COALESCE(SGST_per, 0)) AS gst_percent,
                COUNT(*) AS legacy_row_count
            FROM purchase_invoice_item_stock
            WHERE (total_unit - total_sale_unit - total_return_unit - total_lost_unit) > 0
              AND COALESCE(remove_item, 0) = 0
            GROUP BY item_code,
                     TRIM(COALESCE(batch_no, '')),
                     CASE WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' THEN NULL ELSE expiry_date END
            ORDER BY MIN(id) ASC
        ");

        $touchedItemIds = [];

        if ($resStock) {
            while ($row = $resStock->fetch_assoc()) {
                $legacyItemId = (int) ($row['item_code'] ?? 0);
                $availQty     = round((float) ($row['avail_qty'] ?? 0), 2);
                if ($availQty <= 0) {
                    continue;
                }

                // If stock references an item missing from master, auto-create placeholder item
                if (! isset($itemIdMap[$legacyItemId])) {
                    $fallbackName = trim((string) ($row['Item_name'] ?? ('Legacy Item #' . $legacyItemId)));
                    $fallbackCode = sprintf('LEG-%05d', $legacyItemId > 0 ? $legacyItemId : (int) $row['id']);
                    if (! $dryRun) {
                        $this->targetDb->table('hsm_items')->insert([
                            'item_code'     => $fallbackCode,
                            'name'          => substr($fallbackName, 0, 180),
                            'category_id'   => $catMap['general'],
                            'item_type'     => 'consumable',
                            'uom'           => 'Unit',
                            'purchase_uom'  => 'Unit',
                            'issue_uom'     => 'Unit',
                            'status'        => 'active',
                            'legacy_ref_id' => $legacyItemId > 0 ? $legacyItemId : null,
                            'created_at'    => $now,
                            'updated_at'    => $now,
                        ]);
                        $itemIdMap[$legacyItemId] = (int) $this->targetDb->insertID();
                    } else {
                        $itemIdMap[$legacyItemId] = -900000 - (int) $row['id'];
                    }
                    $stats['items_inserted']++;
                }

                $targetItemId = $itemIdMap[$legacyItemId];
                $expiry       = ! empty($row['expiry_date']) && $row['expiry_date'] !== '0000-00-00'
                    ? (string) $row['expiry_date']
                    : null;
                $isExpired    = ($expiry !== null && $expiry < $today);

                if ($isExpired && ! $includeExpired) {
                    $stats['batches_skipped']++;
                    continue;
                }

                $batchNo = trim((string) ($row['batch_no'] ?? ''));
                if ($batchNo === '') {
                    $batchNo = 'OPENING-' . (int) $row['id'];
                }
                $batchNo = substr($batchNo, 0, 60);

                $unitCost = round((float) ($row['purchase_unit_rate'] ?? 0), 2);
                $mrp = round((float) ($row['mrp'] ?? 0), 2);
                $gst = round((float) ($row['gst_percent'] ?? 0), 2);
                $status = $isExpired ? 'expired' : 'active';

                // Check idempotency: skip if same opening batch already exists
                if (! $dryRun && $targetItemId > 0) {
                    $dupQ = $this->targetDb->table('hsm_stock_batches')
                        ->where('item_id', $targetItemId)
                        ->where('location_id', $targetLocId)
                        ->where('batch_no', $batchNo)
                        ->where('grn_id IS NULL', null, false);
                    if ($expiry !== null) {
                        $dupQ->where('expiry_date', $expiry);
                    } else {
                        $dupQ->where('expiry_date IS NULL', null, false);
                    }
                    if ($dupQ->countAllResults() > 0) {
                        $stats['batches_skipped']++;
                        continue;
                    }

                    $this->targetDb->table('hsm_stock_batches')->insert([
                        'item_id'           => $targetItemId,
                        'location_id'       => $targetLocId,
                        'grn_id'            => null,
                        'batch_no'          => $batchNo,
                        'expiry_date'       => $expiry,
                        'qty_received'      => $availQty,
                        'qty_available'     => $availQty,
                        'unit_cost'         => $unitCost,
                        'mrp'               => $mrp,
                        'gst_percent'       => $gst,
                        'status'            => $status,
                        'quarantine_reason' => $isExpired ? 'Imported as Expired Opening Stock (Legacy #' . (int) $row['id'] . ')' : null,
                        'created_at'        => $now,
                        'updated_at'        => $now,
                    ]);
                    $batchId = (int) $this->targetDb->insertID();

                    $this->targetDb->table('hsm_stock_ledger')->insert([
                        'item_id'       => $targetItemId,
                        'txn_type'      => 'opening_stock',
                        'ref_table'     => 'hsm_stock_batches',
                        'ref_id'        => $batchId,
                        'batch_id'      => $batchId,
                        'batch_no'      => $batchNo,
                        'location_id'   => $targetLocId,
                        'unit_cost'     => $unitCost,
                        'qty_in'        => $availQty,
                        'qty_out'       => 0,
                        'balance_after' => $availQty,
                        'remarks'       => 'Opening Stock imported from legacy DB (purchase_item #' . (int) $row['id'] . ')',
                        'created_by'    => $userId > 0 ? $userId : null,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]);

                    $touchedItemIds[$targetItemId] = [
                        'unit_cost' => $unitCost,
                        'mrp'       => $mrp,
                    ];
                }

                $stats['batches_inserted']++;
                if ($isExpired) {
                    $stats['batches_expired']++;
                }
                $stats['opening_units_added'] = round($stats['opening_units_added'] + $availQty, 2);
                $stats['opening_value_added'] = round($stats['opening_value_added'] + ($availQty * $unitCost), 2);
            }
        }

        // ---------------------------------------------------------------------
        // E. SYNC hsm_items.current_stock, unit_cost, mrp, expiry_date
        // ---------------------------------------------------------------------
        if (! $dryRun && $touchedItemIds !== []) {
            foreach ($touchedItemIds as $itemId => $meta) {
                $agg = $this->targetDb->query(
                    "SELECT COALESCE(SUM(qty_available), 0) AS total_qty,
                            MIN(CASE WHEN qty_available > 0 AND expiry_date IS NOT NULL THEN expiry_date ELSE NULL END) AS next_expiry
                     FROM hsm_stock_batches
                     WHERE item_id = ? AND status = 'active'",
                    [$itemId]
                )->getRowArray();

                $upd = [
                    'current_stock' => (float) ($agg['total_qty'] ?? 0),
                    'expiry_date'   => $agg['next_expiry'] ?? null,
                    'updated_at'    => $now,
                ];
                if ($meta['unit_cost'] > 0) {
                    $upd['unit_cost'] = $meta['unit_cost'];
                }
                if ($meta['mrp'] > 0) {
                    $upd['mrp'] = $meta['mrp'];
                }

                $this->targetDb->table('hsm_items')->where('id', $itemId)->update($upd);
                $stats['items_synced']++;
            }
        }

        if (! $dryRun) {
            $this->targetDb->transComplete();
            if (! $this->targetDb->transStatus()) {
                throw new \RuntimeException('Database transaction failed during legacy stock import.');
            }
        }

        return $stats;
    }

    private function loadCategoryMap(): array
    {
        $rows = $this->targetDb->table('hsm_categories')->select('id, name')->get()->getResultArray();
        $map = [
            'surgical'  => 1,
            'implant'   => 2,
            'radiology' => 3,
            'pathology' => 4,
            'fluids'    => 5,
            'medicines' => 6,
            'general'   => 7,
        ];
        $fallbackId = $rows ? (int) $rows[0]['id'] : 1;

        foreach ($rows as $r) {
            $id = (int) $r['id'];
            $n  = strtolower((string) $r['name']);
            if (str_contains($n, 'surg')) {
                $map['surgical'] = $id;
            } elseif (str_contains($n, 'implant') || str_contains($n, 'lens')) {
                $map['implant'] = $id;
            } elseif (str_contains($n, 'radio') || str_contains($n, 'x-ray')) {
                $map['radiology'] = $id;
            } elseif (str_contains($n, 'path') || str_contains($n, 'reagent')) {
                $map['pathology'] = $id;
            } elseif (str_contains($n, 'fluid') || str_contains($n, 'liquid')) {
                $map['fluids'] = $id;
            } elseif (str_contains($n, 'med')) {
                $map['medicines'] = $id;
            } elseif (str_contains($n, 'general') || str_contains($n, 'station')) {
                $map['general'] = $id;
            }
        }

        foreach ($map as $k => $v) {
            if ($v <= 0) {
                $map[$k] = $fallbackId;
            }
        }
        return $map;
    }

    private function resolveCategoryId(string $formulation, string $itemName, array $catMap): int
    {
        $nameUpper = strtoupper($itemName);
        if (preg_match('/\b(IMPLANT|IOL|LENS|STENT|MESH|PLATE|SCREW)\b/', $nameUpper)) {
            return $catMap['implant'];
        }
        if (preg_match('/\b(X-?RAY|FILM|OMNIPAQUE|CONTRAST|CT\s+FILM|USG\s+GEL)\b/', $nameUpper)) {
            return $catMap['radiology'];
        }
        if (preg_match('/\b(REAGENT|KIT|STRIP|SLIDE|VACUTAINER|EDTA)\b/', $nameUpper)) {
            return $catMap['pathology'];
        }
        if (in_array($formulation, ['SUR', 'SURGICAL', 'SURGICALS', 'SUTURE', 'GLOVES', 'COTTON', 'BANDAGE', 'SYRINGE'], true)) {
            return $catMap['surgical'];
        }
        if (in_array($formulation, ['INF', 'FLU', 'FLUID', 'SOL', 'SOLUTION', 'IV', 'DRIP'], true)) {
            return $catMap['fluids'];
        }
        if (in_array($formulation, ['TAB', 'TABLET', 'T', 'CAP', 'CAPSULE', 'INJ', 'ING', 'INJECTION', 'SYP', 'SYR', 'SYRUP', 'OIN', 'OINT', 'LOT', 'CREAM', 'GEL', 'DROP', 'DROPS', 'RESP', 'RES', 'POWDER', 'SUSP'], true)) {
            return $catMap['medicines'];
        }
        return $catMap['general'];
    }

    private function normalizeUom(string $formulation): string
    {
        return match ($formulation) {
            'TAB', 'TABLET', 'T'          => 'Tab',
            'CAP', 'CAPSULE'              => 'Cap',
            'INJ', 'ING', 'INJECTION'     => 'Vial/Amp',
            'SYP', 'SYR', 'SYRUP', 'SUSP' => 'Bottle',
            'INF', 'FLU', 'FLUID', 'SOL'  => 'Bottle',
            'OIN', 'OINT', 'CREAM', 'GEL' => 'Tube',
            'SUR', 'SURGICAL', 'SURGICALS'=> 'Pcs',
            default                       => 'Unit',
        };
    }
}
