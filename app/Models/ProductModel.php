<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table            = 'products';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'product_name',
        'generic_name',
        'strength',
        'dosage_form',
        'category',
        'image_path',
        'archived_at',
        'created_at',
    ];
    protected $useTimestamps    = false;
}
