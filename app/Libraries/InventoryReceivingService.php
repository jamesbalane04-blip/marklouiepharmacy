<?php

namespace App\Libraries;

use App\Models\InventoryItemModel;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

class InventoryReceivingService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function receiveMany(array $items, int $actorId): array
    {
        if ($items === []) {
            throw new RuntimeException('Add at least one product before recording stock received.');
        }

        $this->db->transBegin();

        try {
            $receivedItems = [];
            foreach ($items as $item) {
                if (
                    ! is_array($item)
                    || ! isset($item['product'], $item['receipt'])
                    || ! is_array($item['product'])
                    || ! is_array($item['receipt'])
                ) {
                    throw new RuntimeException('The Stock Received list contains an invalid product.');
                }

                $newProduct = $item['new_product'] ?? null;
                if ($newProduct !== null && ! is_array($newProduct)) {
                    throw new RuntimeException('The Stock Received list contains invalid new product details.');
                }

                $receivedItems[] = $this->receive($item['product'], $item['receipt'], $actorId, $newProduct);
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('The Stock Received list could not be recorded.');
            }

            $this->db->transCommit();

            return $receivedItems;
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function receive(array $product, array $receipt, int $actorId, ?array $newProduct = null): array
    {
        $this->db->transBegin();

        try {
            if ($this->db->table('inventory_transactions')
                ->where('submission_token', $receipt['submission_token'])
                ->countAllResults() > 0) {
                throw new DuplicateStockInSubmissionException('This Stock Received submission was already recorded.');
            }

            $destinationBranchId = (int) ($receipt['branch_id'] ?? 0);
            $sourceBranchId = (int) ($receipt['source_branch_id'] ?? 0);
            $productId = (int) ($product['id'] ?? 0);
            $quantity = (int) ($receipt['quantity'] ?? 0);
            $batchNumber = trim((string) ($receipt['batch_number'] ?? ''));
            $expiry = trim((string) ($receipt['expiry'] ?? ''));
            $expiry = $expiry === '' ? null : $expiry;
            $supplierSource = trim((string) ($receipt['supplier_source'] ?? ''));
            $inventoryModel = new InventoryItemModel($this->db);
            $createdNewProduct = false;
            if (
                $destinationBranchId < 1
                || $quantity < 1
                || $quantity > 4294967295
                || $batchNumber === ''
                || $supplierSource === ''
                || $actorId < 1
            ) {
                throw new RuntimeException('Enter a valid source, product, quantity, and Stock Received details.');
            }
            if (($newProduct === null && $productId < 1) || ($newProduct !== null && $productId > 0)) {
                throw new RuntimeException('Select an existing product or enter details for a new product.');
            }
            if ($newProduct !== null) {
                $newProductCategory = (string) ($newProduct['category'] ?? '');
                $newProductSrp = (string) ($newProduct['srp'] ?? '');
                $newProductGenericsName = trim((string) ($newProduct['generics_name'] ?? ''));
                if (strcasecmp($newProductGenericsName, 'none') === 0) {
                    $newProductGenericsName = '';
                }
                if (
                    strlen($newProductGenericsName) > 120
                    || trim((string) ($newProduct['strength_dosage'] ?? '')) === ''
                    || ! in_array($newProductCategory, ['Branded', 'Generics', 'Galenicals', 'Grocery'], true)
                    || ! preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/', $newProductSrp)
                ) {
                    throw new RuntimeException('Enter valid details for the new product.');
                }
            }
            if ($sourceBranchId > 0 && $sourceBranchId === $destinationBranchId) {
                throw new RuntimeException('Choose a source branch different from the receiving branch.');
            }

            $destinationBranch = $this->db->table('branches')
                ->where('id', $destinationBranchId)
                ->get()
                ->getRowArray();
            if ($destinationBranch === null) {
                throw new RuntimeException('Select a valid receiving branch.');
            }

            if ($newProduct !== null) {
                $newProductBrand = trim((string) ($newProduct['brand_name'] ?? '')) ?: null;
                $newProductManufacturer = trim((string) ($newProduct['manufactured_by'] ?? '')) ?: null;
                $newProductStrength = trim((string) $newProduct['strength_dosage']);
                $existingBatch = $inventoryModel->findActiveBatch(
                    $destinationBranchId,
                    $newProductGenericsName !== '' ? $newProductGenericsName : null,
                    $newProductBrand,
                    $newProductManufacturer,
                    $newProductStrength,
                    $batchNumber,
                    $expiry,
                    true
                );

                if ($existingBatch !== null) {
                    $productId = (int) $existingBatch['id'];
                } else {
                    $created = $this->db->table('inventory_items')->insert([
                        'branch_id'       => $destinationBranchId,
                        'generics_name'   => $newProductGenericsName !== '' ? $newProductGenericsName : null,
                        'brand_name'      => $newProductBrand,
                        'manufactured_by' => $newProductManufacturer,
                        'category'        => (string) $newProduct['category'],
                        'image_path'      => null,
                        'strength_dosage' => $newProductStrength,
                        'expiry'          => $expiry,
                        'batch_number'    => $batchNumber,
                        'supplier'        => $supplierSource,
                        'quantity'        => 0,
                        'cost_price'      => $receipt['cost_price'],
                        'srp'             => $newProduct['srp'],
                        'created_at'      => date('Y-m-d H:i:s'),
                    ]);
                    if ($created === false) {
                        throw new RuntimeException('The new inventory product could not be created.');
                    }
                    $productId = (int) $this->db->insertID();
                    if ($productId < 1) {
                        throw new RuntimeException('The new inventory product could not be identified.');
                    }
                    $createdNewProduct = true;
                }
            }

            $productQuery = $this->db->table('inventory_items')
                ->where('id', $productId)
                ->where('archived_at', null);
            $productSql = $productQuery->getCompiledSelect();
            if (strtolower($this->db->DBDriver) === 'mysqli') {
                $productSql .= ' FOR UPDATE';
            }
            $sourceProduct = $this->db->query($productSql)->getRowArray();
            if ($sourceProduct === null) {
                throw new RuntimeException('The selected inventory product is no longer available.');
            }

            $batch = $inventoryModel->findActiveBatch(
                $destinationBranchId,
                $sourceProduct['generics_name'] ?? null,
                $sourceProduct['brand_name'] ?? null,
                $sourceProduct['manufactured_by'] ?? null,
                (string) $sourceProduct['strength_dosage'],
                $batchNumber,
                $expiry,
                true
            );

            if ($batch !== null) {
                $updated = $this->db->query(
                    'UPDATE `inventory_items` SET `quantity` = `quantity` + ?, `cost_price` = ?, `supplier` = ? WHERE `id` = ? AND `quantity` <= ?',
                    [
                        $quantity,
                        $receipt['cost_price'],
                        $sourceBranchId > 0 ? $sourceProduct['supplier'] : $supplierSource,
                        $batch['id'],
                        4294967295 - $quantity,
                    ]
                );
                if ($updated === false || $this->db->affectedRows() !== 1) {
                    throw new RuntimeException('The received quantity would exceed the allowed inventory limit.');
                }
                $inventoryItemId = (int) $batch['id'];
            } else {
                $created = $this->db->table('inventory_items')->insert([
                    'branch_id'       => $destinationBranchId,
                    'generics_name'   => $sourceProduct['generics_name'],
                    'brand_name'      => $sourceProduct['brand_name'] ?? null,
                    'category'        => $sourceProduct['category'] ?? null,
                    'image_path'      => $sourceProduct['image_path'],
                    'manufactured_by' => $sourceProduct['manufactured_by'],
                    'strength_dosage' => $sourceProduct['strength_dosage'],
                    'expiry'          => $expiry,
                    'batch_number'    => $batchNumber,
                    'supplier'        => $sourceBranchId > 0 ? $sourceProduct['supplier'] : $supplierSource,
                    'quantity'        => $quantity,
                    'cost_price'      => $receipt['cost_price'],
                    'srp'             => $sourceProduct['srp'],
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
                if ($created === false) {
                    throw new RuntimeException('The inventory batch could not be created.');
                }
                $inventoryItemId = (int) $this->db->insertID();
            }

            $now = date('Y-m-d H:i:s');

            if ($createdNewProduct) {
                $productAuditInserted = $this->db->table('audit_logs')->insert([
                    'actor_id'    => $actorId,
                    'event_type'  => 'inventory.created',
                    'target_type' => 'inventory_item',
                    'target_id'   => $inventoryItemId,
                    'details'     => json_encode([
                        'branch_id'       => $destinationBranchId,
                        'generics_name'   => $sourceProduct['generics_name'],
                        'brand_name'      => $sourceProduct['brand_name'],
                        'category'        => $sourceProduct['category'],
                        'strength_dosage' => $sourceProduct['strength_dosage'],
                        'created_via'     => 'stock_in',
                    ], JSON_THROW_ON_ERROR),
                    'created_at'  => $now,
                ]);
                if ($productAuditInserted === false) {
                    throw new RuntimeException('The new inventory product could not be recorded in the audit history.');
                }
            }

            if (! $this->db->table('inventory_transactions')->insert([
                'inventory_item_id' => $inventoryItemId,
                'branch_id'         => $destinationBranchId,
                'actor_id'          => $actorId,
                'movement_type'     => 'in',
                'quantity'          => $quantity,
                'notes'             => null,
                'cost_price'        => $receipt['cost_price'],
                'supplier_source'   => $supplierSource,
                'received_at'       => $receipt['date_received'],
                'reference_number'  => null,
                'batch_number'      => $batchNumber,
                'expiry'            => $expiry,
                'submission_token'  => $receipt['submission_token'],
                'created_at'        => $now,
            ])) {
                throw new RuntimeException('The Stock Received transaction could not be recorded.');
            }

            $auditInserted = $this->db->table('audit_logs')->insert([
                'actor_id'    => $actorId,
                'event_type'  => 'inventory.stock_in',
                'target_type' => 'inventory_item',
                'target_id'   => $inventoryItemId,
                'details'     => json_encode([
                    'branch_id'        => $destinationBranchId,
                    'source_branch_id' => $sourceBranchId > 0 ? $sourceBranchId : null,
                    'source_name'      => $supplierSource,
                    'quantity'         => $quantity,
                    'batch_number'     => $batchNumber,
                    'expiry'            => $expiry,
                    'cost_price'       => $receipt['cost_price'],
                    'supplier_source'  => $supplierSource,
                    'date_received'    => $receipt['date_received'],
                ], JSON_THROW_ON_ERROR),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            if ($auditInserted === false || $this->db->transStatus() === false) {
                throw new RuntimeException('The inventory update could not be recorded.');
            }

            $receivedItem = $this->db->table('inventory_items')->where('id', $inventoryItemId)->get()->getRowArray();
            if ($receivedItem === null) {
                throw new RuntimeException('The received inventory batch could not be loaded.');
            }

            $this->db->transCommit();

            return $receivedItem;
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }
}
