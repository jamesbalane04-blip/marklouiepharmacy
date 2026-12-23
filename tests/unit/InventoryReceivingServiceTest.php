<?php

use App\Libraries\DuplicateStockInSubmissionException;
use App\Libraries\InventoryReceivingService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class InventoryReceivingServiceTest extends CIUnitTestCase
{
    private $database;

    protected function setUp(): void
    {
        parent::setUp();

        $this->database = Database::connect([
            'DSN'          => '',
            'hostname'     => '',
            'username'     => '',
            'password'     => '',
            'database'     => ':memory:',
            'DBDriver'     => 'SQLite3',
            'DBPrefix'     => '',
            'pConnect'     => false,
            'DBDebug'      => true,
            'charset'      => 'utf8',
            'DBCollat'     => 'utf8_general_ci',
            'swapPre'      => '',
            'encrypt'      => false,
            'compress'     => false,
            'strictOn'     => false,
            'failover'     => [],
            'port'         => 3306,
            'numberNative' => false,
            'foundRows'    => false,
            'foreignKeys'  => false,
        ], false);
        $this->database->initialize();

        $this->database->query('CREATE TABLE inventory_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT, branch_id INTEGER NOT NULL, generics_name TEXT NULL, brand_name TEXT NULL,
            category TEXT NULL, image_path TEXT NULL, manufactured_by TEXT NULL, strength_dosage TEXT NOT NULL, expiry TEXT NULL,
            batch_number TEXT NOT NULL, supplier TEXT NOT NULL, quantity INTEGER NOT NULL,
            cost_price NUMERIC NOT NULL, srp NUMERIC NOT NULL, created_at TEXT NOT NULL, archived_at TEXT NULL
        )');
        $this->database->query('CREATE TABLE inventory_transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT, inventory_item_id INTEGER NOT NULL, branch_id INTEGER NOT NULL,
            actor_id INTEGER NOT NULL, movement_type TEXT NOT NULL, quantity INTEGER NOT NULL, notes TEXT NULL,
            cost_price NUMERIC NULL, supplier_source TEXT NULL, received_at TEXT NULL, reference_number TEXT NULL,
            batch_number TEXT NULL, expiry TEXT NULL, submission_token TEXT UNIQUE, created_at TEXT NOT NULL
        )');
        $this->database->query('CREATE TABLE audit_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT, actor_id INTEGER NULL, event_type TEXT NOT NULL,
            target_type TEXT NULL, target_id INTEGER NULL, details TEXT NULL, created_at TEXT NOT NULL
        )');
        $this->database->query('CREATE TABLE branches (
            id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, logo_path TEXT NULL,
            address TEXT NULL, created_at TEXT NOT NULL
        )');
        $this->addBranch(1, 'North');
        $this->addBranch(2, 'South');
    }

    protected function tearDown(): void
    {
        $this->database->close();
        parent::tearDown();
    }

    public function testMatchingBatchAndExpiryAddsQuantityAndHistory(): void
    {
        $id = $this->addProduct(1, 'LOT-1', '2027-06-01', 10);
        $product = $this->product($id);
        $service = new InventoryReceivingService($this->database);

        $service->receive($product, $this->receipt(1, 'LOT-1', '2027-06-01', 'token-one', 5), 7);
        $service->receive($product, $this->receipt(1, 'LOT-1', '2027-06-01', 'token-two', 2), 7);

        $this->assertSame(17, (int) $this->product($id)['quantity']);
        $this->assertSame(2, $this->database->table('inventory_transactions')->countAllResults());
        $history = $this->database->table('inventory_transactions')->where('submission_token', 'token-one')->get()->getRowArray();
        $this->assertSame('LOT-1', $history['batch_number']);
        $this->assertSame('2027-06-01', $history['expiry']);
        $this->assertSame(7, (int) $history['actor_id']);
    }

    public function testMatchingNoExpiryBatchAddsQuantityAndHistory(): void
    {
        $id = $this->addProduct(1, 'LOT-NO-EXPIRY', '', 10);
        $receipt = $this->receipt(1, 'LOT-NO-EXPIRY', '', 'token-no-expiry', 5);

        (new InventoryReceivingService($this->database))->receive($this->product($id), $receipt, 7);

        $this->assertSame(15, (int) $this->product($id)['quantity']);
        $history = $this->database->table('inventory_transactions')
            ->where('submission_token', 'token-no-expiry')
            ->get()
            ->getRowArray();
        $this->assertNull($history['expiry']);
    }

    public function testMatchingBatchWithDifferentBrandRemainsSeparate(): void
    {
        $firstBrandId = $this->addProduct(1, 'LOT-1', '2027-06-01', 10);
        $secondBrandId = $this->addProduct(1, 'LOT-1', '2027-06-01', 0);
        $this->database->table('inventory_items')->where('id', $firstBrandId)->update(['brand_name' => 'Bigen B']);
        $this->database->table('inventory_items')->where('id', $secondBrandId)->update(['brand_name' => 'Bigen C']);

        (new InventoryReceivingService($this->database))->receive(
            $this->product($secondBrandId),
            $this->receipt(1, 'LOT-1', '2027-06-01', 'token-different-brand', 3),
            7
        );

        $this->assertSame(10, (int) $this->product($firstBrandId)['quantity']);
        $this->assertSame(3, (int) $this->product($secondBrandId)['quantity']);
        $this->assertSame('Bigen B', $this->product($firstBrandId)['brand_name']);
        $this->assertSame('Bigen C', $this->product($secondBrandId)['brand_name']);
    }

    public function testDifferentBatchOrExpiryCreatesSeparateInventoryRows(): void
    {
        $id = $this->addProduct(1, 'LOT-1', '2027-06-01', 10);
        $service = new InventoryReceivingService($this->database);
        $product = $this->product($id);
        $newBatchReceipt = $this->receipt(1, 'LOT-2', '2027-06-01', 'token-batch', 4);
        $newBatchReceipt['cost_price'] = '4.25';
        $newBatchReceipt['date_received'] = '2026-02-03';

        $service->receive($product, $newBatchReceipt, 7);
        $service->receive($product, $this->receipt(1, 'LOT-2', '2028-06-01', 'token-expiry', 6), 7);

        $this->assertSame(3, $this->database->table('inventory_items')->countAllResults());
        $receivedBatch = $this->database->table('inventory_items')
            ->where('batch_number', 'LOT-2')
            ->where('expiry', '2027-06-01')
            ->get()
            ->getRowArray();
        $this->assertSame(4, (int) $receivedBatch['quantity']);
        $this->assertSame('4.25', (string) $receivedBatch['cost_price']);
        $this->assertSame(1, $this->database->table('inventory_transactions')
            ->where('batch_number', 'LOT-2')
            ->where('expiry', '2027-06-01')
            ->where('cost_price', '4.25')
            ->where('received_at', '2026-02-03')
            ->where('quantity', 4)
            ->countAllResults());
        $this->assertSame(1, $this->database->table('inventory_items')->where('batch_number', 'LOT-2')->where('expiry', '2028-06-01')->countAllResults());
    }

    public function testBranchStockIsIndependent(): void
    {
        $this->addProduct(1, 'LOT-1', '2027-06-01', 10);
        $branchTwoId = $this->addProduct(2, 'LOT-1', '2027-06-01', 20);

        (new InventoryReceivingService($this->database))->receive(
            $this->product($branchTwoId),
            $this->receipt(2, 'LOT-1', '2027-06-01', 'token-branch-two', 3),
            7
        );

        $this->assertSame(10, (int) $this->product(1)['quantity']);
        $this->assertSame(23, (int) $this->product($branchTwoId)['quantity']);
    }

    public function testStockInCanAddProductIdentityToAnotherBranch(): void
    {
        $sourceProductId = $this->addProduct(1, 'LOT-1', '2027-06-01', 10);
        $receipt = $this->receipt(2, 'LOT-2', '2027-06-01', 'token-new-branch-product', 3);

        $receivedItem = (new InventoryReceivingService($this->database))->receive(
            $this->product($sourceProductId),
            $receipt,
            7
        );

        $this->assertSame(2, (int) $receivedItem['branch_id']);
        $this->assertSame(3, (int) $receivedItem['quantity']);
        $this->assertSame('Branded', $receivedItem['category']);
        $this->assertSame(10, (int) $this->product($sourceProductId)['quantity']);
    }

    public function testStockInCanCreateAndReceiveNewProductAtomically(): void
    {
        $newProduct = [
            'generics_name'   => 'Ibuprofen',
            'brand_name'      => 'Example Brand',
            'manufactured_by' => 'Example Pharma',
            'category'        => 'Branded',
            'strength_dosage' => '200 mg tablet',
            'srp'             => '8.50',
        ];
        $receipt = $this->receipt(1, 'IBU-LOT-1', '2028-06-01', 'token-new-product', 12);
        $receipt['source_branch_id'] = 2;
        $receipt['supplier_source'] = 'South';

        $receivedItem = (new InventoryReceivingService($this->database))->receive([], $receipt, 7, $newProduct);
        $history = $this->database->table('inventory_transactions')
            ->where('submission_token', 'token-new-product')
            ->get()
            ->getRowArray();
        $stockInAudit = $this->database->table('audit_logs')
            ->where('event_type', 'inventory.stock_in')
            ->get()
            ->getRowArray();
        $auditDetails = json_decode($stockInAudit['details'], true);

        $this->assertSame(1, $this->database->table('inventory_items')->countAllResults());
        $this->assertSame(1, $this->database->table('inventory_transactions')->countAllResults());
        $this->assertSame('Ibuprofen', $receivedItem['generics_name']);
        $this->assertSame('Example Brand', $receivedItem['brand_name']);
        $this->assertSame('Branded', $receivedItem['category']);
        $this->assertSame(12, (int) $receivedItem['quantity']);
        $this->assertSame('South', $receivedItem['supplier']);
        $this->assertSame('in', $history['movement_type']);
        $this->assertSame('South', $history['supplier_source']);
        $this->assertSame(2, $auditDetails['source_branch_id']);
        $this->assertSame(1, $this->database->table('audit_logs')->where('event_type', 'inventory.created')->countAllResults());
        $this->assertSame(1, $this->database->table('audit_logs')->where('event_type', 'inventory.stock_in')->countAllResults());
    }

    public function testStockInNewProductWithExistingBatchAddsQuantityWithoutCreatingDuplicate(): void
    {
        $id = $this->addProduct(1, 'IBU-LOT-1', '2028-06-01', 10);
        $this->database->table('inventory_items')->where('id', $id)->update([
            'generics_name'   => 'Ibuprofen',
            'brand_name'      => 'Example Brand',
            'manufactured_by' => 'Example Pharma',
            'strength_dosage' => '200 mg tablet',
        ]);
        $newProduct = [
            'generics_name'   => ' Ibuprofen ',
            'brand_name'      => 'Example Brand',
            'manufactured_by' => 'Example Pharma',
            'category'        => 'Branded',
            'strength_dosage' => '200 mg tablet',
            'srp'             => '8.50',
        ];
        $receipt = $this->receipt(1, 'IBU-LOT-1', '2028-06-01', 'token-existing-new-product', 4);

        $receivedItem = (new InventoryReceivingService($this->database))->receive([], $receipt, 7, $newProduct);

        $this->assertSame($id, (int) $receivedItem['id']);
        $this->assertSame(14, (int) $receivedItem['quantity']);
        $this->assertSame(1, $this->database->table('inventory_items')->countAllResults());
        $this->assertSame(0, $this->database->table('audit_logs')->where('event_type', 'inventory.created')->countAllResults());
        $this->assertSame(1, $this->database->table('audit_logs')->where('event_type', 'inventory.stock_in')->countAllResults());
    }

    public function testStockInCanCreateNewProductWithoutGenericName(): void
    {
        $newProduct = [
            'generics_name'   => 'None',
            'brand_name'      => 'Example Brand',
            'category'        => 'Branded',
            'strength_dosage' => '200 mg tablet',
            'srp'             => '8.50',
        ];
        $receipt = $this->receipt(1, 'IBU-LOT-2', '2028-06-01', 'token-no-generic', 12);
        $receipt['source_branch_id'] = 2;
        $receipt['supplier_source'] = 'South';

        $receivedItem = (new InventoryReceivingService($this->database))->receive([], $receipt, 7, $newProduct);

        $this->assertNull($receivedItem['generics_name']);
        $this->assertSame('Example Brand', $receivedItem['brand_name']);
    }

    public function testStockInCanCreateNewProductWithBlankGenericName(): void
    {
        $newProduct = [
            'generics_name'   => '',
            'brand_name'      => 'Example Brand',
            'category'        => 'Branded',
            'strength_dosage' => '200 mg tablet',
            'srp'             => '8.50',
        ];
        $receipt = $this->receipt(1, 'IBU-LOT-3', '2028-06-01', 'token-blank-generic', 12);
        $receipt['source_branch_id'] = 2;
        $receipt['supplier_source'] = 'South';

        $receivedItem = (new InventoryReceivingService($this->database))->receive([], $receipt, 7, $newProduct);

        $this->assertNull($receivedItem['generics_name']);
        $this->assertSame('Example Brand', $receivedItem['brand_name']);
    }

    public function testNewProductCreationRollsBackWhenAuditFails(): void
    {
        $this->database->query("CREATE TRIGGER reject_audit BEFORE INSERT ON audit_logs BEGIN SELECT RAISE(ABORT, 'audit failure'); END");
        $newProduct = [
            'generics_name'   => 'Ibuprofen',
            'category'        => 'Generics',
            'strength_dosage' => '200 mg tablet',
            'srp'             => '8.50',
        ];
        $receipt = $this->receipt(1, 'IBU-LOT-1', '2028-06-01', 'token-new-product-rollback', 12);

        try {
            (new InventoryReceivingService($this->database))->receive([], $receipt, 7, $newProduct);
            $this->fail('A failed audit write should abort the new product receipt.');
        } catch (\Throwable) {
            $this->assertSame(0, $this->database->table('inventory_items')->countAllResults());
            $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());
        }
    }

    public function testOtherSourceDoesNotCreateBranch(): void
    {
        $sourceProductId = $this->addProduct(1, 'LOT-NEW', '2027-06-01', 0);
        $this->database->table('inventory_items')->where('id', $sourceProductId)->update(['brand_name' => 'Example Brand']);
        $receipt = $this->receipt(1, 'LOT-NEW', '2027-06-01', 'token-external-source', 5);
        $receipt['supplier_source'] = 'External Pharmacy';

        $receivedItem = (new InventoryReceivingService($this->database))->receive(
            $this->product($sourceProductId),
            $receipt,
            7
        );

        $history = $this->database->table('inventory_transactions')
            ->where('submission_token', 'token-external-source')
            ->get()
            ->getRowArray();
        $this->assertSame(2, $this->database->table('branches')->countAllResults());
        $this->assertSame(1, (int) $receivedItem['branch_id']);
        $this->assertSame('Example Brand', $receivedItem['brand_name']);
        $this->assertSame(1, (int) $history['branch_id']);
        $this->assertSame('External Pharmacy', $history['supplier_source']);
        $this->assertNull($history['reference_number']);
        $this->assertSame(0, $this->database->table('audit_logs')->where('event_type', 'branch.created')->countAllResults());
    }

    public function testSelectedSourceBranchIsRecordedWithoutChangingItsInventory(): void
    {
        $destinationProductId = $this->addProduct(1, 'LOT-DESTINATION', '2027-06-01', 10);
        $sourceProductId = $this->addProduct(2, 'LOT-SOURCE', '2027-06-01', 3);
        $receipt = $this->receipt(1, 'LOT-RECEIVED', '2027-06-01', 'token-branch-source', 5);
        $receipt['source_branch_id'] = 2;
        $receipt['supplier_source'] = 'South';

        $receivedItem = (new InventoryReceivingService($this->database))->receive(
            $this->product($destinationProductId),
            $receipt,
            7
        );
        $movement = $this->database->table('inventory_transactions')
            ->where('submission_token', 'token-branch-source')
            ->get()
            ->getRowArray();

        $this->assertSame(3, (int) $this->product($sourceProductId)['quantity']);
        $this->assertSame(1, (int) $receivedItem['branch_id']);
        $this->assertSame(5, (int) $receivedItem['quantity']);
        $this->assertSame(10, (int) $this->product($destinationProductId)['quantity']);
        $this->assertSame(1, $this->database->table('inventory_transactions')->countAllResults());
        $this->assertSame('in', $movement['movement_type']);
        $this->assertSame(1, (int) $movement['branch_id']);
        $this->assertSame('South', $movement['supplier_source']);
    }

    public function testDuplicateSubmissionIsRejected(): void
    {
        $id = $this->addProduct(1, 'LOT-1', '2027-06-01', 10);
        $service = new InventoryReceivingService($this->database);
        $product = $this->product($id);
        $receipt = $this->receipt(1, 'LOT-1', '2027-06-01', 'token-repeat', 5);
        $service->receive($product, $receipt, 7);

        $this->expectException(DuplicateStockInSubmissionException::class);
        $service->receive($product, $receipt, 7);
    }

    public function testAuditFailureRollsBackInventoryAndTransaction(): void
    {
        $id = $this->addProduct(1, 'LOT-1', '2027-06-01', 10);
        $this->database->query("CREATE TRIGGER reject_audit BEFORE INSERT ON audit_logs BEGIN SELECT RAISE(ABORT, 'audit failure'); END");

        try {
            (new InventoryReceivingService($this->database))->receive(
                $this->product($id),
                $this->receipt(1, 'LOT-1', '2027-06-01', 'token-rollback', 5),
                7
            );
            $this->fail('The failed audit write should abort the receipt.');
        } catch (\RuntimeException) {
            $this->assertSame(10, (int) $this->product($id)['quantity']);
            $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());
        }
    }

    public function testReceiveManyRollsBackEveryItemWhenOneReceiptFails(): void
    {
        $id = $this->addProduct(1, 'LOT-1', '2027-06-01', 10);
        $firstReceipt = $this->receipt(1, 'LOT-2', '2027-06-01', str_repeat('a', 64), 5);
        $invalidReceipt = $this->receipt(1, 'LOT-3', '2027-06-01', str_repeat('b', 64), 0);

        try {
            (new InventoryReceivingService($this->database))->receiveMany([
                ['product' => $this->product($id), 'receipt' => $firstReceipt],
                ['product' => $this->product($id), 'receipt' => $invalidReceipt],
            ], 7);
            $this->fail('A failed receipt should roll back the entire multi-item submission.');
        } catch (\RuntimeException) {
            $this->assertSame(10, (int) $this->product($id)['quantity']);
            $this->assertSame(1, $this->database->table('inventory_items')->countAllResults());
            $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());
        }
    }

    public function testReceiveManyRecordsAllItemsTogether(): void
    {
        $id = $this->addProduct(1, 'LOT-1', '2027-06-01', 10);
        $firstReceipt = $this->receipt(1, 'LOT-2', '2027-06-01', str_repeat('c', 64), 5);
        $secondReceipt = $this->receipt(1, 'LOT-3', '2028-06-01', str_repeat('d', 64), 7);

        $receivedItems = (new InventoryReceivingService($this->database))->receiveMany([
            ['product' => $this->product($id), 'receipt' => $firstReceipt],
            ['product' => $this->product($id), 'receipt' => $secondReceipt],
        ], 7);

        $this->assertCount(2, $receivedItems);
        $this->assertSame(3, $this->database->table('inventory_items')->countAllResults());
        $this->assertSame(2, $this->database->table('inventory_transactions')->countAllResults());
        $this->assertSame(2, $this->database->table('audit_logs')->where('event_type', 'inventory.stock_in')->countAllResults());
    }

    private function addProduct(int $branchId, string $batch, string $expiry, int $quantity): int
    {
        $this->database->table('inventory_items')->insert([
            'branch_id'       => $branchId,
            'generics_name'   => 'Paracetamol',
            'category'        => 'Branded',
            'image_path'      => null,
            'manufactured_by' => 'Example Pharma',
            'strength_dosage' => '500 mg tablet',
            'expiry'          => $expiry !== '' ? $expiry : null,
            'batch_number'    => $batch,
            'supplier'        => 'Original Supplier',
            'quantity'        => $quantity,
            'cost_price'      => '2.00',
            'srp'             => '5.00',
            'created_at'      => '2026-01-01 00:00:00',
            'archived_at'     => null,
        ]);

        return (int) $this->database->insertID();
    }

    private function addBranch(int $id, string $name): void
    {
        $this->database->table('branches')->insert([
            'id' => $id,
            'name' => $name,
            'created_at' => '2026-01-01 00:00:00',
        ]);
    }

    private function product(int $id): array
    {
        return $this->database->table('inventory_items')->where('id', $id)->get()->getRowArray();
    }

    private function receipt(int $branchId, string $batch, string $expiry, string $token, int $quantity): array
    {
        return [
            'branch_id'        => $branchId,
            'quantity'         => $quantity,
            'cost_price'       => '3.50',
            'batch_number'     => $batch,
            'expiry'           => $expiry,
            'supplier_source'  => 'New Supplier',
            'date_received'    => '2026-01-02',
            'reference_number' => 'REF-1',
            'submission_token' => $token,
        ];
    }
}
