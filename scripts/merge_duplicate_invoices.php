<?php
/**
 * Standalone CLI script to merge duplicate purchase invoices into the verified GRN Main invoice.
 * Reallocates any patient sales/dispensing records to the official GRN batch and deletes the duplicate manual invoice.
 *
 * Usage:
 *   php scripts/merge_duplicate_invoices.php [--dry-run]
 *   php scripts/merge_duplicate_invoices.php --invoice=CE02386
 *   php scripts/merge_duplicate_invoices.php --invoice=CE02386 --dry-run
 */

// Parse CLI options
$options = getopt('', ['invoice:', 'dry-run', 'help']);

if (isset($options['help'])) {
    echo "Usage: php scripts/merge_duplicate_invoices.php [options]\n";
    echo "Options:\n";
    echo "  --invoice=<number>   Specific invoice number to resolve (e.g. --invoice=CE02386)\n";
    echo "  --dry-run            Simulate without making database changes\n";
    echo "  --help               Display this help message\n";
    exit(0);
}

$targetInvoice = isset($options['invoice']) ? trim($options['invoice']) : '';
$dryRun = isset($options['dry-run']);

// Locate project root & env
$rootDir = dirname(__DIR__);
$envFile = file_exists($rootDir . '/.env') ? $rootDir . '/.env' : ($rootDir . '/env');

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'hms_data_ci4';
$dbPort = 3306;

if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (preg_match('/^database\.default\.hostname\s*=\s*(.+)$/i', $line, $m)) {
            $dbHost = trim($m[1], " \t\n\r\0\x0B\"'");
        } elseif (preg_match('/^database\.default\.username\s*=\s*(.+)$/i', $line, $m)) {
            $dbUser = trim($m[1], " \t\n\r\0\x0B\"'");
        } elseif (preg_match('/^database\.default\.password\s*=\s*(.+)$/i', $line, $m)) {
            $dbPass = trim($m[1], " \t\n\r\0\x0B\"'");
        } elseif (preg_match('/^database\.default\.database\s*=\s*(.+)$/i', $line, $m)) {
            $dbName = trim($m[1], " \t\n\r\0\x0B\"'");
        } elseif (preg_match('/^database\.default\.port\s*=\s*(\d+)$/i', $line, $m)) {
            $dbPort = (int)$m[1];
        }
    }
}

$mysqli = @new mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
if ($mysqli->connect_error) {
    // Try without custom port or fallback to localhost
    $mysqli = @new mysqli('127.0.0.1', $dbUser, $dbPass, $dbName);
    if ($mysqli->connect_error) {
        fwrite(STDERR, "Database connection failed: " . $mysqli->connect_error . "\n");
        exit(1);
    }
}
$mysqli->set_charset("utf8mb4");

echo "\n====================================================================\n";
echo "   PHARMACY PURCHASE INVOICE DUPLICATE RESOLUTION & SALE ADJUSTMENT   \n";
echo "====================================================================\n";
echo "Database: {$dbName} on {$dbHost}\n";
echo "Mode: " . ($dryRun ? "DRY-RUN (Simulation only)" : "LIVE EXECUTION (Will modify database)") . "\n";
if ($targetInvoice !== '') {
    echo "Filter: Invoice No = {$targetInvoice}\n";
}
echo "\n";

// Helper function
function escVal($conn, $val) {
    return "'" . $conn->real_escape_string($val) . "'";
}

// 1. Find duplicates
$filterSql = ($targetInvoice !== '') ? "AND Invoice_no = " . escVal($mysqli, $targetInvoice) : "";
$dupSql = "SELECT sid, Invoice_no, COUNT(*) as cnt 
           FROM purchase_invoice 
           WHERE Invoice_no IS NOT NULL AND TRIM(Invoice_no) != '' {$filterSql}
           GROUP BY sid, Invoice_no 
           HAVING COUNT(*) > 1";

$res = $mysqli->query($dupSql);
if (!$res || $res->num_rows === 0) {
    echo "No duplicate purchase invoices found!\n\n";
    exit(0);
}

$dupGroups = [];
while ($row = $res->fetch_assoc()) {
    $dupGroups[] = $row;
}

echo "Found " . count($dupGroups) . " duplicate invoice group(s) to process.\n\n";

$totalInvoicesMerged = 0;
$totalDupDeleted = 0;
$totalSalesReassigned = 0;

foreach ($dupGroups as $group) {
    $sid = (int)$group['sid'];
    $invNo = $group['Invoice_no'];

    echo "--------------------------------------------------------------------\n";
    echo "Processing Invoice: [{$invNo}] (Supplier ID: {$sid}) - Duplicates: {$group['cnt']}\n";

    // Fetch duplicate invoice rows
    $invSql = "SELECT p.*, IFNULL(s.name_supplier, 'Unknown') as supplier_name 
               FROM purchase_invoice p 
               LEFT JOIN med_supplier s ON s.sid = p.sid 
               WHERE p.sid = {$sid} AND p.Invoice_no = " . escVal($mysqli, $invNo) . " 
               ORDER BY p.id ASC";
    $invRes = $mysqli->query($invSql);
    $invoices = [];
    while ($r = $invRes->fetch_assoc()) {
        $invoices[] = $r;
    }

    if (count($invoices) < 2) {
        echo "  Skipping: less than 2 rows found.\n";
        continue;
    }

    // Check if GRN exists
    $grnSql = "SELECT * FROM mst_grns WHERE supplier_id = {$sid} AND supplier_invoice_no = " . escVal($mysqli, $invNo) . " ORDER BY grn_id DESC LIMIT 1";
    $grnRes = $mysqli->query($grnSql);
    $grn = ($grnRes && $grnRes->num_rows > 0) ? $grnRes->fetch_assoc() : null;

    $keeperInvoice = null;
    $dupInvoices = [];

    // Prioritize GRN linked purchase_id
    if ($grn && !empty($grn['purchase_id'])) {
        $grnPurchaseId = (int)$grn['purchase_id'];
        foreach ($invoices as $inv) {
            if ((int)$inv['id'] === $grnPurchaseId) {
                $keeperInvoice = $inv;
            } else {
                $dupInvoices[] = $inv;
            }
        }
    }

    // Fallback keeper selection
    if (!$keeperInvoice) {
        if ($grn) {
            foreach ($invoices as $inv) {
                if (abs((float)$inv['T_Net_Amount'] - (float)$grn['net_amount']) < 0.05) {
                    $keeperInvoice = $inv;
                    break;
                }
            }
        }
        if (!$keeperInvoice) {
            foreach ($invoices as $inv) {
                if ((int)($inv['inv_status'] ?? 0) === 1) {
                    $keeperInvoice = $inv;
                    break;
                }
            }
        }
        if (!$keeperInvoice) {
            $keeperInvoice = $invoices[0];
        }

        $dupInvoices = [];
        foreach ($invoices as $inv) {
            if ((int)$inv['id'] !== (int)$keeperInvoice['id']) {
                $dupInvoices[] = $inv;
            }
        }
    }

    $grnInfo = $grn ? "GRN #{$grn['grn_number']} (ID: {$grn['grn_id']})" : "No GRN found";
    echo "  -> Keeper (GRN Main Invoice): ID #{$keeperInvoice['id']} | Net: {$keeperInvoice['T_Net_Amount']} | {$grnInfo}\n";
    foreach ($dupInvoices as $dup) {
        echo "  -> Duplicate to Merge & Delete: ID #{$dup['id']} | Net: {$dup['T_Net_Amount']}\n";
    }

    if (!$dryRun) {
        $mysqli->begin_transaction();
    }

    $keeperId = (int)$keeperInvoice['id'];
    $groupSalesAdjusted = 0;

    // Fetch keeper items
    $kItemRes = $mysqli->query("SELECT * FROM purchase_invoice_item WHERE purchase_id = {$keeperId}");
    $keeperItems = [];
    while ($ki = $kItemRes->fetch_assoc()) {
        $keeperItems[] = $ki;
    }

    foreach ($dupInvoices as $dup) {
        $dupId = (int)$dup['id'];

        $dItemRes = $mysqli->query("SELECT * FROM purchase_invoice_item WHERE purchase_id = {$dupId}");
        $dupItems = [];
        while ($di = $dItemRes->fetch_assoc()) {
            $dupItems[] = $di;
        }

        foreach ($dupItems as $dItem) {
            $dItemId = (int)$dItem['id'];
            $dItemCode = (int)($dItem['item_code'] ?? 0);
            $dBatchNo = trim($dItem['batch_no'] ?? '');
            $dItemName = trim($dItem['Item_name'] ?? '');

            // Match keeper item
            $matchedKeeperItem = null;
            if ($dItemCode > 0 && $dBatchNo !== '') {
                foreach ($keeperItems as $ki) {
                    if ((int)$ki['item_code'] === $dItemCode && trim($ki['batch_no']) === $dBatchNo) {
                        $matchedKeeperItem = $ki;
                        break;
                    }
                }
            }
            if (!$matchedKeeperItem && $dBatchNo !== '' && $dItemName !== '') {
                foreach ($keeperItems as $ki) {
                    if (trim($ki['batch_no']) === $dBatchNo && strcasecmp(trim($ki['Item_name']), $dItemName) === 0) {
                        $matchedKeeperItem = $ki;
                        break;
                    }
                }
            }
            if (!$matchedKeeperItem && $dBatchNo !== '') {
                foreach ($keeperItems as $ki) {
                    if (trim($ki['batch_no']) === $dBatchNo) {
                        $matchedKeeperItem = $ki;
                        break;
                    }
                }
            }

            if ($matchedKeeperItem) {
                $kItemId = (int)$matchedKeeperItem['id'];

                // Check sales in inv_med_item
                $salesSql = "SELECT id, qty FROM inv_med_item WHERE store_stock_id = {$dItemId} OR purchase_item_id = {$dItemId}";
                $sRes = $mysqli->query($salesSql);
                $salesCount = $sRes ? $sRes->num_rows : 0;
                $soldUnits = 0.0;
                if ($sRes) {
                    while ($sr = $sRes->fetch_assoc()) {
                        $soldUnits += (float)($sr['qty'] ?? 0);
                    }
                }

                if ($salesCount > 0) {
                    echo "     [SALE ADJUSTMENT] Moving {$salesCount} sale line(s) ({$soldUnits} units) of '{$dItemName}' (Batch: {$dBatchNo}) from Dup Item #{$dItemId} -> GRN Item #{$kItemId}\n";
                    $groupSalesAdjusted += $salesCount;

                    if (!$dryRun) {
                        $mysqli->query("UPDATE inv_med_item SET store_stock_id = {$kItemId}, purchase_item_id = {$kItemId} WHERE store_stock_id = {$dItemId} OR purchase_item_id = {$dItemId}");
                        $mysqli->query("UPDATE inv_med_item_return SET store_stock_id = {$kItemId}, purchase_item_id = {$kItemId} WHERE store_stock_id = {$dItemId} OR purchase_item_id = {$dItemId}");
                        $mysqli->query("UPDATE inv_med_item_delete SET store_stock_id = {$kItemId}, purchase_item_id = {$kItemId} WHERE store_stock_id = {$dItemId} OR purchase_item_id = {$dItemId}");

                        // Recompute total_sale_unit on keeper item directly from inv_med_item
                        $recalcSql = "SELECT SUM(CASE WHEN IFNULL(sale_return,0)=1 OR IFNULL(amount,0)<0 THEN IFNULL(qty,0)*-1 ELSE IFNULL(qty,0) END) AS sold_qty 
                                      FROM inv_med_item 
                                      WHERE store_stock_id = {$kItemId}";
                        $rcRes = $mysqli->query($recalcSql);
                        $rcRow = $rcRes ? $rcRes->fetch_assoc() : null;
                        $newSold = max(0.0, (float)($rcRow['sold_qty'] ?? 0));
                        $mysqli->query("UPDATE purchase_invoice_item SET total_sale_unit = {$newSold} WHERE id = {$kItemId}");
                    }
                }

                // Delete duplicate item row
                if (!$dryRun) {
                    $mysqli->query("DELETE FROM purchase_invoice_item WHERE id = {$dItemId}");
                }
            } else {
                echo "     [ITEM TRANSFER] Reassigning un-matched item '{$dItemName}' (Batch: {$dBatchNo}) from Dup Invoice #{$dupId} -> GRN Invoice #{$keeperId}\n";
                if (!$dryRun) {
                    $mysqli->query("UPDATE purchase_invoice_item SET purchase_id = {$keeperId} WHERE id = {$dItemId}");
                }
            }
        }

        // Cleanup other tables referencing duplicate purchase_id
        if (!$dryRun) {
            $mysqli->query("UPDATE med_supplier_ledger SET purchase_id = {$keeperId} WHERE purchase_id = {$dupId}");
            $mysqli->query("UPDATE purchase_refund SET purchase_id = {$keeperId} WHERE purchase_id = {$dupId}");
            $mysqli->query("UPDATE purchase_return_invoice_item SET purchase_inv_id = {$keeperId} WHERE purchase_inv_id = {$dupId}");

            // Delete the duplicate purchase invoice header
            $mysqli->query("DELETE FROM purchase_invoice WHERE id = {$dupId}");
        }

        $totalDupDeleted++;
        echo "     [DELETED] Duplicate purchase invoice #{$dupId} removed.\n";
    }

    // Link GRN to Keeper Invoice
    if ($grn && !$dryRun) {
        $mysqli->query("UPDATE mst_grns SET purchase_id = {$keeperId}, status = 'posted_to_inventory', updated_at = NOW() WHERE grn_id = {$grn['grn_id']}");
        $mysqli->query("UPDATE purchase_invoice SET monthyear = DATE_FORMAT(date_of_invoice, '%m%y'), inv_status = 1 WHERE id = {$keeperId}");
    }

    if (!$dryRun) {
        $mysqli->commit();
    }

    $totalInvoicesMerged++;
    $totalSalesReassigned += $groupSalesAdjusted;
    echo "  -> Invoice {$invNo} successfully reconciled! (Sales adjusted: {$groupSalesAdjusted})\n";
}

echo "\n====================================================================\n";
echo "                       RESOLUTION SUMMARY                           \n";
echo "====================================================================\n";
echo "Invoice Groups Processed: {$totalInvoicesMerged}\n";
echo "Duplicate Invoices Removed: {$totalDupDeleted}\n";
echo "Pharmacy Sales Reassigned to GRN: {$totalSalesReassigned}\n";
if ($dryRun) {
    echo "Note: This was a DRY-RUN. To execute live, run:\n";
    echo "  php scripts/merge_duplicate_invoices.php" . ($targetInvoice !== '' ? " --invoice={$targetInvoice}" : "") . "\n";
} else {
    echo "All duplicates have been merged and inventory sales reconciled successfully!\n";
}
echo "====================================================================\n\n";

