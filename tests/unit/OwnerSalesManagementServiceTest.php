<?php

use App\Libraries\OwnerSalesManagementService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class OwnerSalesManagementServiceTest extends CIUnitTestCase
{
    private $database;

    protected function setUp(): void
    {
        parent::setUp();

        $this->database = Database::connect([
            'DSN' => '',
            'hostname' => '',
            'username' => '',
            'password' => '',
            'database' => ':memory:',
            'DBDriver' => 'SQLite3',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug' => true,
            'charset' => 'utf8',
            'DBCollat' => 'utf8_general_ci',
            'foreignKeys' => false,
        ], false);
        $this->database->initialize();

        $this->database->query('CREATE TABLE branches (id INTEGER PRIMARY KEY, name TEXT NOT NULL)');
        $this->database->query('CREATE TABLE users (id INTEGER PRIMARY KEY, first_name TEXT NULL, username TEXT NOT NULL)');
        $this->database->query('CREATE TABLE inventory_items (
            id INTEGER PRIMARY KEY, generics_name TEXT NOT NULL, brand_name TEXT NULL, strength_dosage TEXT NOT NULL,
            branch_id INTEGER NOT NULL, quantity INTEGER NOT NULL, cost_price NUMERIC NOT NULL,
            srp NUMERIC NOT NULL, category TEXT NULL, archived_at TEXT NULL
        )');
        $this->database->query('CREATE TABLE sale_transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT, transaction_number TEXT NULL, branch_id INTEGER NOT NULL,
            actor_id INTEGER NULL, subtotal_amount NUMERIC NOT NULL DEFAULT 0,
            discount_amount NUMERIC NOT NULL DEFAULT 0, discount_type TEXT NULL,
            discount_name TEXT NULL, discount_id_number TEXT NULL, total_amount NUMERIC NOT NULL, payment_method TEXT NOT NULL,
            cash_rendered NUMERIC NOT NULL DEFAULT 0, gcash_rendered NUMERIC NOT NULL DEFAULT 0,
            cash_applied NUMERIC NOT NULL DEFAULT 0, gcash_applied NUMERIC NOT NULL DEFAULT 0,
            gcash_reference_number TEXT NULL,
            total_payment NUMERIC NOT NULL DEFAULT 0, change_amount NUMERIC NOT NULL DEFAULT 0,
            payment_status TEXT NOT NULL, created_at TEXT NOT NULL
        )');
        $this->database->query('CREATE TABLE sale_transaction_discounts (
            id INTEGER PRIMARY KEY AUTOINCREMENT, transaction_id INTEGER NOT NULL, discount_order INTEGER NOT NULL,
            label TEXT NOT NULL, discount_method TEXT NOT NULL, discount_value NUMERIC NOT NULL,
            discount_amount NUMERIC NOT NULL, created_at TEXT NOT NULL
        )');
        $this->database->query('CREATE TABLE sales (
            id INTEGER PRIMARY KEY AUTOINCREMENT, transaction_id INTEGER NOT NULL, inventory_item_id INTEGER NOT NULL,
            branch_id INTEGER NOT NULL, actor_id INTEGER NULL, quantity INTEGER NOT NULL,
            unit_price NUMERIC NOT NULL, total_amount NUMERIC NOT NULL, created_at TEXT NOT NULL
        )');
        $this->database->query('CREATE TABLE beginning_balances (
            id INTEGER PRIMARY KEY AUTOINCREMENT, branch_id INTEGER NOT NULL, business_date TEXT NOT NULL,
            beginning_balance NUMERIC NOT NULL
        )');
        $this->database->query('CREATE TABLE daily_cash_reconciliations (
            id INTEGER PRIMARY KEY AUTOINCREMENT, branch_id INTEGER NOT NULL, business_date TEXT NOT NULL,
            beginning_balance NUMERIC NOT NULL, cash_sales NUMERIC NOT NULL, cash_expenses NUMERIC NOT NULL,
            cash_refunds NUMERIC NOT NULL, expected_cash NUMERIC NOT NULL, actual_cash_counted NUMERIC NOT NULL,
            cash_variance NUMERIC NOT NULL, recorded_by INTEGER NULL, reconciled_at TEXT NOT NULL
        )');
        $this->database->query('CREATE TABLE audit_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT, actor_id INTEGER NULL, event_type TEXT NOT NULL,
            target_type TEXT NULL, target_id INTEGER NULL, details TEXT NULL, created_at TEXT NOT NULL
        )');

        $this->database->table('branches')->insert(['id' => 1, 'name' => 'Main Branch']);
        $this->database->table('users')->insert(['id' => 7, 'first_name' => 'Alex', 'username' => 'alex']);
        $this->database->table('inventory_items')->insert([
            'id' => 11,
            'generics_name' => 'Paracetamol',
            'brand_name' => 'Pain Away',
            'strength_dosage' => '500 mg',
            'branch_id' => 1,
            'quantity' => 3,
            'cost_price' => 2.50,
            'srp' => 5.00,
            'category' => 'Generic',
            'archived_at' => null,
        ]);
    }

    protected function tearDown(): void
    {
        $this->database->close();
        parent::tearDown();
    }

    public function testSummaryUsesManilaDateBoundsAndKeepsLegacyPaymentsUnclassified(): void
    {
        $this->addTransaction(1, 'POS-100', 100, 'split', 30, 70, 'paid', '2026-03-01 16:00:00');
        $this->addTransaction(1, 'POS-101', 10, 'legacy', 0, 0, 'legacy', '2026-03-02 15:59:59');
        $this->addTransaction(1, 'POS-102', 50, 'cash', 50, 0, 'paid', '2026-03-02 16:00:00');

        $service = new OwnerSalesManagementService($this->database);
        $summary = $service->summary(1, '2026-03-02', '2026-03-02');

        $this->assertSame(2, $summary['transaction_count']);
        $this->assertSame('110.00', $summary['total_sales']);
        $this->assertSame('30.00', $summary['cash_sales']);
        $this->assertSame('70.00', $summary['gcash_collections']);
        $this->assertSame('10.00', $summary['unclassified_legacy_sales']);
        $this->assertSame('0.00', $summary['discounts']);
        $this->assertSame(1, $service->transactionCount(1, '2026-03-02', '2026-03-02', [
            'search' => 'POS-100',
            'payment_method' => 'split',
        ]));
        $this->assertCount(1, $service->staffOptions());
    }

    public function testSummaryAndDiscountRecordsIncludeRecordedDiscounts(): void
    {
        $transactionId = $this->addTransaction(1, 'POS-120', 80, 'cash', 80, 0, 'paid', '2026-03-02 10:00:00');
        $this->database->table('sale_transactions')
            ->where('id', $transactionId)
            ->update([
                'subtotal_amount' => 100,
                'discount_amount' => 20,
                'discount_type' => 'pwd',
                'discount_name' => 'Alex Customer',
                'discount_id_number' => 'PWD-12345',
            ]);
        $this->database->table('sale_transaction_discounts')->insert([
            'transaction_id' => $transactionId,
            'discount_order' => 1,
            'label' => '20% discount',
            'discount_method' => 'percentage',
            'discount_value' => 20,
            'discount_amount' => 20,
            'created_at' => '2026-03-02 10:00:00',
        ]);

        $service = new OwnerSalesManagementService($this->database);
        $summary = $service->summary(1, '2026-03-02', '2026-03-02');
        $records = $service->discountRecords(1, '2026-03-02', '2026-03-02');

        $this->assertSame('80.00', $summary['total_sales']);
        $this->assertSame('20.00', $summary['discounts']);
        $this->assertCount(1, $records);
        $this->assertSame('Alex Customer', $records[0]['discount_name']);
        $this->assertSame('PWD-12345', $records[0]['discount_id_number']);
        $this->assertSame('100', (string) $records[0]['subtotal_amount']);
        $this->assertSame('20', (string) $records[0]['discount_amount']);
        $this->assertSame('20% discount', $records[0]['discounts'][0]['label']);
        $this->assertSame('percentage', $records[0]['discounts'][0]['method']);
    }

    public function testSummaryCalculatesCurrentInventoryValueByBranchWithoutApplyingSalesDateRange(): void
    {
        $this->database->table('branches')->insert(['id' => 2, 'name' => 'Second Branch']);
        $this->database->table('inventory_items')->insert([
            'id' => 12,
            'generics_name' => 'Aspirin',
            'brand_name' => null,
            'strength_dosage' => '100 mg',
            'branch_id' => 1,
            'quantity' => 100,
            'cost_price' => 10,
            'srp' => 15,
            'archived_at' => '2026-01-01 00:00:00',
        ]);
        $this->database->table('inventory_items')->insert([
            'id' => 13,
            'generics_name' => 'Vitamin C',
            'brand_name' => null,
            'strength_dosage' => '500 mg',
            'branch_id' => 2,
            'quantity' => 9,
            'cost_price' => 2.50,
            'srp' => 5,
            'archived_at' => null,
        ]);

        $service = new OwnerSalesManagementService($this->database);
        $summary = $service->summary(1, '2026-03-02', '2026-03-02');
        $anotherDateSummary = $service->summary(1, '2026-04-02', '2026-04-02');

        $this->assertSame('7.50', $summary['total_cost']);
        $this->assertSame('15.00', $summary['total_srp']);
        $this->assertSame('7.50', $summary['potential_profit']);
        $this->assertSame($summary['total_cost'], $anotherDateSummary['total_cost']);
        $this->assertSame($summary['total_srp'], $anotherDateSummary['total_srp']);
        $this->assertSame($summary['potential_profit'], $anotherDateSummary['potential_profit']);

        $allBranchesSummary = $service->summary(null, '2026-03-02', '2026-03-02');
        $this->assertSame('30.00', $allBranchesSummary['total_cost']);
        $this->assertSame('60.00', $allBranchesSummary['total_srp']);
        $this->assertSame('30.00', $allBranchesSummary['potential_profit']);
    }

    public function testStaffOptionsCanBeRestrictedToSelectedBranch(): void
    {
        $this->database->table('branches')->insert(['id' => 2, 'name' => 'Second Branch']);
        $this->database->table('users')->insert(['id' => 8, 'first_name' => 'Jamie', 'username' => 'jamie']);

        $this->addTransaction(1, 'POS-110', 20, 'cash', 20, 0, 'paid', '2026-03-02 10:00:00');
        $secondBranchTransactionId = $this->addTransaction(2, 'POS-111', 30, 'cash', 30, 0, 'paid', '2026-03-02 11:00:00');
        $this->database->table('sale_transactions')
            ->where('id', $secondBranchTransactionId)
            ->update(['actor_id' => 8]);

        $service = new OwnerSalesManagementService($this->database);

        $this->assertSame('Alex', $service->staffOptions(1)[0]['staff_name']);
        $this->assertSame('Jamie', $service->staffOptions(2)[0]['staff_name']);
    }

    public function testBestSellersAggregateProductLinesForSelectedManilaDate(): void
    {
        $transactionId = $this->addTransaction(1, 'POS-200', 25, 'cash', 25, 0, 'paid', '2026-03-01 17:00:00');
        $this->database->table('sales')->insert([
            'transaction_id' => $transactionId,
            'inventory_item_id' => 11,
            'branch_id' => 1,
            'actor_id' => 7,
            'quantity' => 5,
            'unit_price' => 5,
            'total_amount' => 25,
            'created_at' => '2026-03-01 17:00:00',
        ]);

        $products = (new OwnerSalesManagementService($this->database))
            ->bestSellingProducts(1, '2026-03-02', '2026-03-02');

        $this->assertCount(1, $products);
        $this->assertSame('Paracetamol', $products[0]['generics_name']);
        $this->assertSame(5, (int) $products[0]['quantity_sold']);
        $this->assertSame('25', (string) $products[0]['sales_amount']);
    }

    public function testCategoryReportsSeparateRecordedSalesFromCurrentInventoryValues(): void
    {
        $this->database->table('branches')->insert(['id' => 2, 'name' => 'Second Branch']);
        $this->database->table('inventory_items')->insert([
            'id' => 12,
            'generics_name' => 'Vitamin C',
            'brand_name' => 'Bright',
            'strength_dosage' => '500 mg',
            'branch_id' => 1,
            'quantity' => 8,
            'cost_price' => 4,
            'srp' => 6,
            'category' => 'Branded',
            'archived_at' => null,
        ]);
        $this->database->table('inventory_items')->insert([
            'id' => 13,
            'generics_name' => 'Soap',
            'brand_name' => null,
            'strength_dosage' => '100 g',
            'branch_id' => 2,
            'quantity' => 8,
            'cost_price' => 1,
            'srp' => 3,
            'category' => 'Grocery',
            'archived_at' => null,
        ]);
        $this->database->table('inventory_items')->insert([
            'id' => 14,
            'generics_name' => 'Archived item',
            'brand_name' => null,
            'strength_dosage' => '10 mg',
            'branch_id' => 1,
            'quantity' => 100,
            'cost_price' => 20,
            'srp' => 30,
            'category' => 'Generic',
            'archived_at' => '2026-03-01 00:00:00',
        ]);

        $genericTransaction = $this->addTransaction(1, 'POS-210', 15, 'cash', 15, 0, 'paid', '2026-03-01 17:00:00');
        $brandedTransaction = $this->addTransaction(1, 'POS-211', 12, 'cash', 12, 0, 'paid', '2026-03-01 18:00:00');
        $otherBranchTransaction = $this->addTransaction(2, 'POS-212', 3, 'cash', 3, 0, 'paid', '2026-03-01 19:00:00');
        foreach ([
            [$genericTransaction, 11, 3, 5, 15],
            [$brandedTransaction, 12, 2, 6, 12],
            [$otherBranchTransaction, 13, 1, 3, 3],
        ] as [$transactionId, $itemId, $quantity, $unitPrice, $totalAmount]) {
            $this->database->table('sales')->insert([
                'transaction_id' => $transactionId,
                'inventory_item_id' => $itemId,
                'branch_id' => $itemId === 13 ? 2 : 1,
                'actor_id' => 7,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total_amount' => $totalAmount,
                'created_at' => '2026-03-01 17:00:00',
            ]);
        }

        $service = new OwnerSalesManagementService($this->database);
        $salesSummary = $service->salesByCategory(1);
        $inventorySummary = $service->inventoryValueByCategory(1);
        $genericsInventory = $inventorySummary['categories'][0];
        $brandedInventory = $inventorySummary['categories'][1];

        $this->assertSame('27.00', $salesSummary['total']);
        $this->assertSame('15.00', $salesSummary['categories'][0]['amount']);
        $this->assertSame('12.00', $salesSummary['categories'][1]['amount']);
        $this->assertSame(3, $genericsInventory['quantity_in_stock']);
        $this->assertSame('7.50', $genericsInventory['cost_amount']);
        $this->assertSame('15.00', $genericsInventory['srp_amount']);
        $this->assertSame('7.50', $genericsInventory['profit_amount']);
        $this->assertSame(8, $brandedInventory['quantity_in_stock']);
        $this->assertSame('32.00', $brandedInventory['cost_amount']);
        $this->assertSame('48.00', $brandedInventory['srp_amount']);
        $this->assertSame('16.00', $brandedInventory['profit_amount']);
        $this->assertSame(0, $inventorySummary['categories'][3]['quantity_in_stock']);
    }

    public function testCashReconciliationSnapshotsCashOnlyAndAppendsHistory(): void
    {
        $this->database->table('beginning_balances')->insert([
            'branch_id' => 1,
            'business_date' => '2026-03-02',
            'beginning_balance' => 200,
        ]);
        $this->addTransaction(1, 'POS-300', 100, 'split', 30, 70, 'paid', '2026-03-01 16:00:00');
        $service = new OwnerSalesManagementService($this->database);

        $first = $service->recordCashReconciliation(1, 7, '2026-03-02', '225.00');
        $second = $service->recordCashReconciliation(1, 7, '2026-03-02', '240.00');

        $this->assertSame('230.00', $first['expected_cash']);
        $this->assertSame('-5.00', $first['cash_variance']);
        $this->assertSame('10.00', $second['cash_variance']);
        $this->assertSame(2, $this->database->table('daily_cash_reconciliations')->countAllResults());
        $this->assertSame(2, $this->database->table('audit_logs')->where('event_type', 'cash.reconciled')->countAllResults());
        $this->assertCount(2, $service->cashHistory(1, '2026-03-02', '2026-03-02'));
        $this->assertSame('30.00', $service->cashSummary(
            [['id' => 1, 'name' => 'Main Branch']],
            '2026-03-02'
        )[0]['cash_sales']);
    }

    private function addTransaction(
        int $branchId,
        string $number,
        float $total,
        string $method,
        float $cash,
        float $gcash,
        string $status,
        string $createdAt
    ): int {
        $this->database->table('sale_transactions')->insert([
            'transaction_number' => $number,
            'branch_id' => $branchId,
            'actor_id' => 7,
            'total_amount' => $total,
            'payment_method' => $method,
            'cash_rendered' => $cash,
            'gcash_rendered' => $gcash,
            'cash_applied' => $cash,
            'gcash_applied' => $gcash,
            'total_payment' => $total,
            'change_amount' => 0,
            'payment_status' => $status,
            'created_at' => $createdAt,
        ]);

        return (int) $this->database->insertID();
    }
}
