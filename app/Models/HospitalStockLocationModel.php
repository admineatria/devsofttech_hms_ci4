<?php

namespace App\Models;

use CodeIgniter\Model;

class HospitalStockLocationModel extends Model
{
    protected $table = 'hsm_locations';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'code',
        'name',
        'location_type',
        'incharge_name',
        'requires_temp_log',
        'temp_min_c',
        'temp_max_c',
        'status',
    ];
    protected $useTimestamps = true;
}
