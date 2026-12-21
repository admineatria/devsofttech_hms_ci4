<?php

namespace App\Models;

use CodeIgniter\Model;

class HospitalStockItemModel extends Model
{
    protected $table = 'hsm_items';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'item_code',
        'name',
        'generic_name',
        'category_id',
        'item_type',
        'hsn_code',
        'gst_percent',
        'uom',
        'purchase_uom',
        'issue_uom',
        'issue_per_purchase',
        'is_daily_use',
        'store_location',
        'barcode',
        'qr_code',
        'current_stock',
        'min_stock_level',
        'reorder_level',
        'max_stock_level',
        'unit_cost',
        'mrp',
        'expiry_date',
        'is_high_alert',
        'is_lasa',
        'tallman_name',
        'is_cold_chain',
        'is_narcotic',
        'is_implant',
        'batch_mandatory',
        'default_billable',
        'legacy_ref_id',
        'status',
    ];
    protected $useTimestamps = true;
}
