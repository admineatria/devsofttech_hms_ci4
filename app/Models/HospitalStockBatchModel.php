<?php

namespace App\Models;

use CodeIgniter\Model;

class HospitalStockBatchModel extends Model
{
    protected $table = 'hsm_stock_batches';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'item_id',
        'location_id',
        'grn_id',
        'batch_no',
        'mfg_date',
        'expiry_date',
        'qty_received',
        'qty_available',
        'unit_cost',
        'mrp',
        'gst_percent',
        'status',
        'quarantine_reason',
    ];
    protected $useTimestamps = true;

    /**
     * Fetch active, non-expired batches ordered by FEFO (earliest expiry first), then FIFO (oldest id first).
     */
    public function getFefoBatches(int $itemId, int $locationId = 1): array
    {
        $today = date('Y-m-d');
        return $this->where('item_id', $itemId)
            ->where('location_id', $locationId)
            ->where('status', 'active')
            ->where('qty_available >', 0)
            ->groupStart()
                ->where('expiry_date IS NULL', null, false)
                ->orWhere('expiry_date >=', $today)
            ->groupEnd()
            ->orderBy('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END', 'ASC', false)
            ->orderBy('expiry_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}
