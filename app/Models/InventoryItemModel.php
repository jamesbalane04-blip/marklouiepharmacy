<?php

namespace App\Models;

use CodeIgniter\Model;

class InventoryItemModel extends Model
{
    protected $table            = 'inventory_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'branch_id',
        'generics_name',
        'brand_name',
        'manufactured_by',
        'category',
        'image_path',
        'strength_dosage',
        'expiry',
        'batch_number',
        'supplier',
        'quantity',
        'cost_price',
        'srp',
        'archived_at',
        'created_at',
    ];
    protected $useTimestamps    = false;

    public function findActiveBatch(
        int $branchId,
        ?string $genericsName,
        ?string $brandName,
        ?string $manufacturedBy,
        string $strengthDosage,
        string $batchNumber,
        ?string $expiry,
        bool $lock = false
    ): ?array {
        $sql = "SELECT * FROM `inventory_items`
            WHERE `branch_id` = ?
                AND LOWER(TRIM(COALESCE(`generics_name`, ''))) = ?
                AND LOWER(TRIM(COALESCE(`brand_name`, ''))) = ?
                AND LOWER(TRIM(COALESCE(`manufactured_by`, ''))) = ?
                AND LOWER(TRIM(`strength_dosage`)) = ?
                AND LOWER(TRIM(`batch_number`)) = ?
                AND `expiry` " . ($expiry === null ? 'IS NULL' : '= ?') . "
                AND `archived_at` IS NULL
            ORDER BY `id` ASC
            LIMIT 1";
        if ($lock && strtolower($this->db->DBDriver) === 'mysqli') {
            $sql .= ' FOR UPDATE';
        }

        $bindings = [
            $branchId,
            strtolower(trim((string) $genericsName)),
            strtolower(trim((string) $brandName)),
            strtolower(trim((string) $manufacturedBy)),
            strtolower(trim($strengthDosage)),
            strtolower(trim($batchNumber)),
        ];
        if ($expiry !== null) {
            $bindings[] = $expiry;
        }

        return $this->db->query($sql, $bindings)->getRowArray() ?: null;
    }
}
