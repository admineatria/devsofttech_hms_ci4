<?php

namespace App\Commands;

use App\Models\MedicalModel;
use App\Models\PharmacyGrnModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class PharmacyMergeDuplicateInvoices extends BaseCommand
{
    protected $group = 'Pharmacy';
    protected $name = 'pharmacy:merge-duplicate-invoices';
    protected $description = 'Merge duplicate purchase invoices into the GRN Main invoice, transfer sales/dispensing records to GRN batches, and delete the duplicate invoice.';
    protected $usage = 'pharmacy:merge-duplicate-invoices [--invoice <number>] [--dry-run] [--yes]';
    protected $arguments = [];
    protected $options = [
        '--invoice' => 'Specific invoice number to resolve (e.g. --invoice=CE02386).',
        '--dry-run' => 'Simulate merge and print details without altering database records.',
        '--yes'     => 'Run without interactive confirmation prompt.',
    ];

    public function run(array $params)
    {
        $db = \Config\Database::connect();
        $targetInvoice = trim((string) (CLI::getOption('invoice') ?? ''));
        $dryRun = CLI::getOption('dry-run') !== null;
        $autoYes = CLI::getOption('yes') !== null;

        CLI::write('');
        CLI::write('====================================================================', 'cyan');
        CLI::write('   PHARMACY PURCHASE INVOICE DUPLICATE RESOLUTION & SALE ADJUSTMENT   ', 'yellow');
        CLI::write('====================================================================', 'cyan');
        if ($dryRun) {
            CLI::write('MODE: DRY-RUN (Simulation only — NO database records will be modified)', 'light_red');
        } else {
            CLI::write('MODE: LIVE EXECUTION (Changes WILL be committed to database)', 'green');
        }
        if ($targetInvoice !== '') {
            CLI::write("FILTER: Invoice No = {$targetInvoice}", 'yellow');
        }
        CLI::write('');

        if (! $db->tableExists('purchase_invoice')) {
            CLI::error('Table purchase_invoice does not exist.');
            return;
        }

        // 1. Find all duplicate groups
        $builder = $db->table('purchase_invoice')
            ->select('sid, Invoice_no, COUNT(*) as dup_count')
            ->where('Invoice_no IS NOT NULL')
            ->where("TRIM(Invoice_no) != ''");

        if ($targetInvoice !== '') {
            $builder->where('Invoice_no', $targetInvoice);
        }

        $dupGroups = $builder->groupBy('sid, Invoice_no')
            ->having('COUNT(*) >', 1)
            ->get()
            ->getResultArray();

        if (empty($dupGroups)) {
            CLI::write('No duplicate purchase invoices found!', 'green');
            return;
        }

        CLI::write('Found ' . count($dupGroups) . ' duplicate invoice group(s) to process.', 'yellow');
        CLI::write('');

        if (! $dryRun && ! $autoYes) {
            $confirm = CLI::prompt('Are you sure you want to merge these duplicate invoices and transfer sales to GRN main invoices?', ['y', 'n'], 'required');
            if (strtolower($confirm) !== 'y') {
                CLI::write('Aborted by user.', 'red');
                return;
            }
            CLI::write('');
        }

        $medModel = new MedicalModel();
        $totalMergedInvoices = 0;
        $totalSalesAdjusted = 0;
        $totalDeletedDuplicates = 0;

        foreach ($dupGroups as $group) {
            $sid = (int) $group['sid'];
            $invNo = trim((string) $group['Invoice_no']);

            CLI::write("--------------------------------------------------------------------", 'dark_gray');
            CLI::write("Processing Invoice: [{$invNo}] (Supplier ID: {$sid}) - Duplicates: {$group['dup_count']}", 'cyan');

            // Fetch all duplicate invoices
            $invoices = $db->table('purchase_invoice p')
                ->select("p.*, IFNULL(s.name_supplier, 'Unknown') AS supplier_name", false)
                ->join('med_supplier s', 's.sid = p.sid', 'left')
                ->where('p.sid', $sid)
                ->where('p.Invoice_no', $invNo)
                ->orderBy('p.id', 'ASC')
                ->get()
                ->getResultArray();

            if (count($invoices) < 2) {
                CLI::write("Skipping {$invNo}: less than 2 records found.", 'yellow');
                continue;
            }

            // Check if there is an associated GRN
            $grn = null;
            if ($db->tableExists('mst_grns')) {
                $grn = $db->table('mst_grns')
                    ->where('supplier_id', $sid)
                    ->where('supplier_invoice_no', $invNo)
                    ->orderBy('grn_id', 'DESC')
                    ->get()
                    ->getRowArray();
            }

            // Determine Keeper (GRN Main Invoice) and Duplicate Invoices
            $keeperInvoice = null;
            $dupInvoices = [];

            if ($grn && ! empty($grn['purchase_id'])) {
                $grnPurchaseId = (int) $grn['purchase_id'];
                foreach ($invoices as $inv) {
                    if ((int) $inv['id'] === $grnPurchaseId) {
                        $keeperInvoice = $inv;
                    } else {
                        $dupInvoices[] = $inv;
                    }
                }
            }

            // Fallback: If keeper not identified via grn.purchase_id
            if (! $keeperInvoice) {
                // If GRN exists, match by verified status or net amount matching GRN
                if ($grn) {
                    foreach ($invoices as $inv) {
                        if (abs((float)$inv['T_Net_Amount'] - (float)$grn['net_amount']) < 0.05) {
                            $keeperInvoice = $inv;
                            break;
                        }
                    }
                }

                // If still not found, pick the one with inv_status = 1, else the first row
                if (! $keeperInvoice) {
                    foreach ($invoices as $inv) {
                        if ((int) ($inv['inv_status'] ?? 0) === 1) {
                            $keeperInvoice = $inv;
                            break;
                        }
                    }
                }

                if (! $keeperInvoice) {
                    $keeperInvoice = $invoices[0];
                }

                // Remaining are duplicates
                $dupInvoices = [];
                foreach ($invoices as $inv) {
                    if ((int) $inv['id'] !== (int) $keeperInvoice['id']) {
                        $dupInvoices[] = $inv;
                    }
                }
            }

            $grnLabel = $grn ? "GRN #{$grn['grn_number']} (GRN ID: {$grn['grn_id']})" : "No GRN linked";
            CLI::write("  -> Keeper (GRN Main Invoice): ID #{$keeperInvoice['id']} | Amount: {$keeperInvoice['T_Net_Amount']} | {$grnLabel}", 'green');

            foreach ($dupInvoices as $dup) {
                CLI::write("  -> Duplicate to Merge & Delete: ID #{$dup['id']} | Amount: {$dup['T_Net_Amount']}", 'light_red');
            }

            if (! $dryRun) {
                $db->transStart();
            }

            $groupSalesAdjusted = 0;
            $keeperId = (int) $keeperInvoice['id'];

            // Fetch keeper items
            $keeperItems = $db->table('purchase_invoice_item')
                ->where('purchase_id', $keeperId)
                ->get()
                ->getResultArray();

            foreach ($dupInvoices as $dup) {
                $dupId = (int) $dup['id'];

                // Fetch items belonging to duplicate invoice
                $dupItems = $db->table('purchase_invoice_item')
                    ->where('purchase_id', $dupId)
                    ->get()
                    ->getResultArray();

                foreach ($dupItems as $dItem) {
                    $dItemId = (int) $dItem['id'];
                    $dItemCode = (int) ($dItem['item_code'] ?? 0);
                    $dBatchNo = trim((string) ($dItem['batch_no'] ?? ''));
                    $dItemName = trim((string) ($dItem['Item_name'] ?? ''));

                    // Find matching item in Keeper invoice
                    $matchedKeeperItem = null;

                    // Match 1: item_code + batch_no
                    if ($dItemCode > 0 && $dBatchNo !== '') {
                        foreach ($keeperItems as $kItem) {
                            if ((int)$kItem['item_code'] === $dItemCode && trim((string)$kItem['batch_no']) === $dBatchNo) {
                                $matchedKeeperItem = $kItem;
                                break;
                            }
                        }
                    }

                    // Match 2: batch_no + Item_name
                    if (! $matchedKeeperItem && $dBatchNo !== '' && $dItemName !== '') {
                        foreach ($keeperItems as $kItem) {
                            if (trim((string)$kItem['batch_no']) === $dBatchNo && strcasecmp(trim((string)$kItem['Item_name']), $dItemName) === 0) {
                                $matchedKeeperItem = $kItem;
                                break;
                            }
                        }
                    }

                    // Match 3: batch_no only
                    if (! $matchedKeeperItem && $dBatchNo !== '') {
                        foreach ($keeperItems as $kItem) {
                            if (trim((string)$kItem['batch_no']) === $dBatchNo) {
                                $matchedKeeperItem = $kItem;
                                break;
                            }
                        }
                    }

                    if ($matchedKeeperItem) {
                        $kItemId = (int) $matchedKeeperItem['id'];

                        // Check if sales exist on duplicate item
                        $salesCount = 0;
                        $soldQty = 0.0;

                        if ($db->tableExists('inv_med_item')) {
                            $salesRows = $db->table('inv_med_item')
                                ->where('store_stock_id', $dItemId)
                                ->orWhere('purchase_item_id', $dItemId)
                                ->get()
                                ->getResultArray();

                            $salesCount = count($salesRows);
                            foreach ($salesRows as $sr) {
                                $soldQty += (float) ($sr['qty'] ?? 0);
                            }
                        }

                        if ($salesCount > 0) {
                            CLI::write("     [SALE ADJUSTMENT] Moving {$salesCount} sale line(s) ({$soldQty} units) of '{$dItemName}' (Batch: {$dBatchNo}) from Dup Item #{$dItemId} -> GRN Item #{$kItemId}", 'yellow');
                            $groupSalesAdjusted += $salesCount;

                            if (! $dryRun) {
                                // Transfer sales in inv_med_item
                                $db->table('inv_med_item')
                                    ->where('store_stock_id', $dItemId)
                                    ->update(['store_stock_id' => $kItemId]);

                                $db->table('inv_med_item')
                                    ->where('purchase_item_id', $dItemId)
                                    ->update(['purchase_item_id' => $kItemId]);

                                // Transfer returns if table exists
                                if ($db->tableExists('inv_med_item_return')) {
                                    $db->table('inv_med_item_return')
                                        ->where('store_stock_id', $dItemId)
                                        ->update(['store_stock_id' => $kItemId]);

                                    $db->table('inv_med_item_return')
                                        ->where('purchase_item_id', $dItemId)
                                        ->update(['purchase_item_id' => $kItemId]);
                                }

                                // Transfer deleted sale audit if table exists
                                if ($db->tableExists('inv_med_item_delete')) {
                                    $db->table('inv_med_item_delete')
                                        ->where('store_stock_id', $dItemId)
                                        ->update(['store_stock_id' => $kItemId]);

                                    $db->table('inv_med_item_delete')
                                        ->where('purchase_item_id', $dItemId)
                                        ->update(['purchase_item_id' => $kItemId]);
                                }

                                // Recompute stock on keeper item
                                $medModel->updatePurchaseStockById($kItemId);
                            }
                        }

                        // Remove duplicate item
                        if (! $dryRun) {
                            $db->table('purchase_invoice_item')->where('id', $dItemId)->delete();
                        }
                    } else {
                        // If no matching item found in GRN invoice, move item to GRN invoice so stock is not lost
                        CLI::write("     [ITEM TRANSFER] Reassigning un-matched item '{$dItemName}' (Batch: {$dBatchNo}) from Dup Invoice #{$dupId} -> GRN Invoice #{$keeperId}", 'magenta');
                        if (! $dryRun) {
                            $db->table('purchase_invoice_item')
                                ->where('id', $dItemId)
                                ->update(['purchase_id' => $keeperId]);
                        }
                    }
                }

                // Check other tables referencing purchase_id
                if (! $dryRun) {
                    if ($db->tableExists('med_supplier_ledger')) {
                        $db->table('med_supplier_ledger')
                            ->where('purchase_id', $dupId)
                            ->update(['purchase_id' => $keeperId]);
                    }
                    if ($db->tableExists('purchase_refund')) {
                        $db->table('purchase_refund')
                            ->where('purchase_id', $dupId)
                            ->update(['purchase_id' => $keeperId]);
                    }
                    if ($db->tableExists('purchase_return_invoice_item')) {
                        $db->table('purchase_return_invoice_item')
                            ->where('purchase_inv_id', $dupId)
                            ->update(['purchase_inv_id' => $keeperId]);
                    }

                    // Delete the duplicate purchase invoice header
                    $db->table('purchase_invoice')->where('id', $dupId)->delete();
                }

                $totalDeletedDuplicates++;
                CLI::write("     [DELETED] Duplicate purchase invoice #{$dupId} removed.", 'green');
            }

            // Ensure GRN is linked to the Keeper Invoice
            if ($grn && ! $dryRun) {
                $db->table('mst_grns')
                    ->where('grn_id', $grn['grn_id'])
                    ->update([
                        'purchase_id' => $keeperId,
                        'status'      => 'posted_to_inventory',
                        'updated_at'  => date('Y-m-d H:i:s'),
                    ]);

                // Also ensure keeper invoice has proper monthyear format
                $db->table('purchase_invoice')
                    ->where('id', $keeperId)
                    ->update([
                        'monthyear'  => date('my', strtotime($keeperInvoice['date_of_invoice'])),
                        'inv_status' => 1,
                    ]);
            }

            if (! $dryRun) {
                $db->transComplete();

                if ($db->transStatus() === false) {
                    CLI::write("  [ERROR] Transaction failed for Invoice {$invNo}! Rolled back.", 'red');
                    continue;
                }
            }

            $totalMergedInvoices++;
            $totalSalesAdjusted += $groupSalesAdjusted;
            CLI::write("  -> Invoice {$invNo} successfully reconciled! (Sales adjusted: {$groupSalesAdjusted})", 'green');
        }

        CLI::write('');
        CLI::write('====================================================================', 'cyan');
        CLI::write('                       RESOLUTION SUMMARY                           ', 'yellow');
        CLI::write('====================================================================', 'cyan');
        CLI::write("Invoice Groups Processed: {$totalMergedInvoices}");
        CLI::write("Duplicate Invoices Removed: {$totalDeletedDuplicates}");
        CLI::write("Pharmacy Sales Reassigned to GRN: {$totalSalesAdjusted}");
        if ($dryRun) {
            CLI::write("Note: This was a DRY-RUN. To execute live, run:", 'yellow');
            CLI::write("php spark pharmacy:merge-duplicate-invoices" . ($targetInvoice !== '' ? " --invoice={$targetInvoice}" : ""), 'green');
        } else {
            CLI::write("All duplicates have been merged and inventory sales reconciled successfully!", 'green');
        }
        CLI::write('====================================================================', 'cyan');
        CLI::write('');
    }
}

