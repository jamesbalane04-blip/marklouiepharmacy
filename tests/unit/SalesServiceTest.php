<?php

use App\Libraries\SaleException;
use App\Libraries\DuplicateSaleTransactionException;
use App\Libraries\SalesService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class SalesServiceTest extends CIUnitTestCase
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
            'foreignKeys'  => false,
        ], false);
        $this->database->initialize();

        $this->database->query('CREATE TABLE inventory_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT, branch_id INTEGER NOT NULL, generics_name TEXT NOT NULL,
            brand_name TEXT NULL, strength_dosage TEXT NOT NULL, batch_number TEXT NOT NULL,
            quantity INTEGER NOT NULL, srp NUMERIC NOT NULL, expiry TEXT NULL, archived_at TEXT NULL
        )');
        $this->database->query('CREATE TABLE sale_transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT, transaction_number TEXT UNIQUE NULL,
            submission_token TEXT UNIQUE NULL, branch_id INTEGER NOT NULL, actor_id INTEGER NULL,
            subtotal_amount NUMERIC NOT NULL DEFAULT 0, discount_amount NUMERIC NOT NULL DEFAULT 0,
            discount_type TEXT NULL, discount_name TEXT NULL, discount_id_number TEXT NULL,
            total_amount NUMERIC NOT NULL, payment_method TEXT NOT NULL, cash_rendered NUMERIC NOT NULL,
            gcash_rendered NUMERIC NOT NULL, cash_applied NUMERIC NOT NULL, gcash_applied NUMERIC NOT NULL,
            gcash_reference_number TEXT NULL, total_payment NUMERIC NOT NULL, change_amount NUMERIC NOT NULL, payment_status TEXT NOT NULL,
            created_at TEXT NOT NULL
        )');
        $this->database->query('CREATE TABLE sale_transaction_discounts (
            id INTEGER PRIMARY KEY AUTOINCREMENT, transaction_id INTEGER NOT NULL, discount_order INTEGER NOT NULL,
            label TEXT NOT NULL, discount_method TEXT NOT NULL, discount_value NUMERIC NOT NULL,
            discount_amount NUMERIC NOT NULL, created_at TEXT NOT NULL,
            UNIQUE(transaction_id, discount_order)
        )');
        $this->database->query('CREATE TABLE sales (
            id INTEGER PRIMARY KEY AUTOINCREMENT, transaction_id INTEGER NOT NULL, inventory_item_id INTEGER NOT NULL,
            branch_id INTEGER NOT NULL, actor_id INTEGER NULL, quantity INTEGER NOT NULL, unit_price NUMERIC NOT NULL,
            total_amount NUMERIC NOT NULL, created_at TEXT NOT NULL
        )');
        $this->database->query('CREATE TABLE inventory_transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT, inventory_item_id INTEGER NOT NULL, branch_id INTEGER NOT NULL,
            actor_id INTEGER NULL, movement_type TEXT NOT NULL, quantity INTEGER NOT NULL,
            notes TEXT NULL, created_at TEXT NOT NULL
        )');
        $this->database->query('CREATE TABLE audit_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT, actor_id INTEGER NULL, event_type TEXT NOT NULL,
            target_type TEXT NULL, target_id INTEGER NULL, details TEXT NULL, created_at TEXT NOT NULL
        )');
        $this->database->query('CREATE TABLE users (
            id INTEGER PRIMARY KEY, first_name TEXT NULL, username TEXT NOT NULL
        )');
        $this->database->table('users')->insertBatch([
            ['id' => 7, 'first_name' => 'Jamie', 'username' => 'jamie'],
            ['id' => 8, 'first_name' => 'Morgan', 'username' => 'morgan'],
        ]);
    }

    protected function tearDown(): void
    {
        $this->database->close();
        parent::tearDown();
    }

    public function testSaleUsesCurrentPriceAndRecordsStaffAndStockMovement(): void
    {
        $itemId = $this->addItem(1, 10, '5.25', date('Y-m-d', strtotime('+30 days')));

        $sale = (new SalesService($this->database))->record(1, 7, [
            ['inventory_item_id' => $itemId, 'quantity' => 3, 'unit_price' => '0.01'],
        ], str_repeat('a', 64), $this->cashPayment('15.75'));

        $this->assertSame('5.25', $sale['items'][0]['unit_price']);
        $this->assertSame('15.75', $sale['items'][0]['subtotal']);
        $this->assertSame('15.75', $sale['total_amount']);
        $this->assertSame('15.75', $sale['subtotal_amount']);
        $this->assertSame('0.00', $sale['discount_amount']);
        $businessDate = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Ymd');
        $this->assertStringStartsWith('POS-' . $businessDate . '-', $sale['transaction_number']);
        $this->assertSame(7, (int) $this->database->table('sale_transactions')->get()->getRowArray()['actor_id']);
        $this->assertSame(7, (int) $this->database->table('sales')->get()->getRowArray()['actor_id']);
        $this->assertSame(7, (int) $this->database->table('inventory_transactions')->get()->getRowArray()['actor_id']);
        $this->assertSame('out', $this->database->table('inventory_transactions')->get()->getRowArray()['movement_type']);
        $this->assertSame(7, (int) $this->database->table('inventory_items')->where('id', $itemId)->get()->getRowArray()['quantity']);
    }

    public function testSaleAllowsInventoryWithoutExpiryDate(): void
    {
        $itemId = $this->addItem(1, 10, '5.25', null);

        $sale = (new SalesService($this->database))->record(1, 7, [
            ['inventory_item_id' => $itemId, 'quantity' => 1],
        ], str_repeat('c', 64), $this->cashPayment('5.25'));

        $this->assertSame('5.25', $sale['total_amount']);
        $this->assertSame(9, (int) $this->database->table('inventory_items')->where('id', $itemId)->get()->getRowArray()['quantity']);
    }

    public function testSaleStillRejectsExpiredInventory(): void
    {
        $itemId = $this->addItem(1, 10, '5.25', date('Y-m-d', strtotime('-1 day')));

        try {
            (new SalesService($this->database))->record(1, 7, [
                ['inventory_item_id' => $itemId, 'quantity' => 1],
            ], str_repeat('d', 64), $this->cashPayment('5.25'));
            $this->fail('Expired inventory must not be sold.');
        } catch (SaleException $exception) {
            $this->assertSame('Expired items cannot be sold.', $exception->getMessage());
            $this->assertSame(0, $this->database->table('sale_transactions')->countAllResults());
        }
    }

    public function testPwdDiscountAppliesToWholeSubtotalAndPaymentCoversDiscountedTotal(): void
    {
        $firstItemId = $this->addItem(1, 10, '12.34', date('Y-m-d', strtotime('+30 days')));
        $secondItemId = $this->addItem(1, 10, '22.67', date('Y-m-d', strtotime('+30 days')));

        $sale = (new SalesService($this->database))->record(1, 7, [
            ['inventory_item_id' => $firstItemId, 'quantity' => 1],
            ['inventory_item_id' => $secondItemId, 'quantity' => 1],
        ], str_repeat('b', 64), [
            'method' => 'cash',
            'cash_rendered' => '28.01',
            'discount_type' => 'pwd',
            'discount_name' => 'Alex Customer',
            'discount_id_number' => 'PWD-12345',
            'discounts' => [
                ['label' => '20% discount', 'method' => 'percentage', 'value' => '20'],
            ],
        ]);

        $transaction = $this->database->table('sale_transactions')->get()->getRowArray();
        $this->assertSame('35.01', $sale['subtotal_amount']);
        $this->assertSame('7.00', $sale['discount_amount']);
        $this->assertSame('28.01', $sale['total_amount']);
        $this->assertSame(35.01, (float) $transaction['subtotal_amount']);
        $this->assertSame(7.0, (float) $transaction['discount_amount']);
        $this->assertSame('pwd', $transaction['discount_type']);
        $this->assertSame('Alex Customer', $transaction['discount_name']);
        $this->assertSame('PWD-12345', $transaction['discount_id_number']);
        $this->assertSame(28.01, (float) $transaction['cash_applied']);
        $discount = $this->database->table('sale_transaction_discounts')->get()->getRowArray();
        $this->assertSame('20% discount', $discount['label']);
        $this->assertSame('percentage', $discount['discount_method']);
        $this->assertSame(20.0, (float) $discount['discount_value']);
        $this->assertSame(7.0, (float) $discount['discount_amount']);
    }

    public function testOtherDiscountDoesNotRequireOrStoreHolderDetails(): void
    {
        $itemId = $this->addItem(1, 10, '12.34', date('Y-m-d', strtotime('+30 days')));

        $sale = (new SalesService($this->database))->record(1, 7, [
            ['inventory_item_id' => $itemId, 'quantity' => 1],
        ], str_repeat('a', 64), [
            'method' => 'cash',
            'cash_rendered' => '9.87',
            'discount_type' => 'other',
            'discounts' => [
                ['label' => '20% discount', 'method' => 'percentage', 'value' => '20'],
            ],
        ]);

        $transaction = $this->database->table('sale_transactions')->get()->getRowArray();
        $this->assertSame('other', $transaction['discount_type']);
        $this->assertNull($transaction['discount_name']);
        $this->assertNull($transaction['discount_id_number']);
        $this->assertSame('2.47', $sale['discount_amount']);
        $this->assertSame('9.87', $sale['total_amount']);
    }

    public function testSeniorDiscountRoundsToNearestCentAndRequiresNameAndId(): void
    {
        $itemId = $this->addItem(1, 10, '0.03', date('Y-m-d', strtotime('+30 days')));
        $service = new SalesService($this->database);
        $item = [['inventory_item_id' => $itemId, 'quantity' => 1]];

        foreach ([
            ['discount_name' => '', 'discount_id_number' => 'SC-123'],
            ['discount_name' => 'Jamie Customer', 'discount_id_number' => ''],
        ] as $index => $beneficiary) {
            try {
                $service->record(1, 7, $item, str_repeat($index === 0 ? 'c' : 'e', 64), [
                    'method' => 'cash',
                    'cash_rendered' => '0.03',
                    'discount_type' => 'senior_citizen',
                ] + $beneficiary);
                $this->fail('A discount without a beneficiary name or ID must be rejected.');
            } catch (SaleException $exception) {
                $this->assertStringContainsString('discount holder', $exception->getMessage());
                $this->assertSame(0, $this->database->table('sale_transactions')->countAllResults());
            }
        }

        $sale = $service->record(1, 7, $item, str_repeat('d', 64), [
            'method' => 'cash',
            'cash_rendered' => '0.02',
            'discount_type' => 'senior_citizen',
            'discount_name' => 'Jamie Customer',
            'discount_id_number' => 'SC-123',
            'discounts' => [
                ['label' => '20% discount', 'method' => 'percentage', 'value' => '20'],
            ],
        ]);

        $this->assertSame('0.01', $sale['discount_amount']);
        $this->assertSame('0.02', $sale['total_amount']);
        $this->assertSame('senior_citizen', $sale['discount_type']);
    }

    public function testSelectingDiscountIdAloneDoesNotApplyDiscount(): void
    {
        $itemId = $this->addItem(1, 10, '12.34', date('Y-m-d', strtotime('+30 days')));

        $sale = (new SalesService($this->database))->record(1, 7, [
            ['inventory_item_id' => $itemId, 'quantity' => 1],
        ], str_repeat('f', 64), [
            'method' => 'cash',
            'cash_rendered' => '12.34',
            'discount_type' => 'pwd',
            'discount_name' => 'Alex Customer',
            'discount_id_number' => 'PWD-12345',
        ]);

        $this->assertSame('0.00', $sale['discount_amount']);
        $this->assertSame('12.34', $sale['total_amount']);
        $this->assertSame(0, $this->database->table('sale_transaction_discounts')->countAllResults());
    }

    public function testDiscountRowsAreIgnoredWhenNoDiscountIdIsSelected(): void
    {
        $itemId = $this->addItem(1, 10, '10.00', date('Y-m-d', strtotime('+30 days')));

        $sale = (new SalesService($this->database))->record(1, 7, [
            ['inventory_item_id' => $itemId, 'quantity' => 1],
        ], str_repeat('3', 64), [
            'method' => 'cash',
            'cash_rendered' => '10.00',
            'discount_type' => 'none',
            'discounts' => [
                ['label' => '20% discount', 'method' => 'percentage', 'value' => '20'],
            ],
        ]);

        $this->assertSame('0.00', $sale['discount_amount']);
        $this->assertSame('10.00', $sale['total_amount']);
        $this->assertSame([], $sale['discounts']);
        $this->assertSame(0, $this->database->table('sale_transaction_discounts')->countAllResults());
    }

    public function testOnlyOnePercentageDiscountIsAppliedToTheSubtotal(): void
    {
        $itemId = $this->addItem(1, 10, '10.00', date('Y-m-d', strtotime('+30 days')));

        $sale = (new SalesService($this->database))->record(1, 7, [
            ['inventory_item_id' => $itemId, 'quantity' => 1],
        ], str_repeat('1', 64), [
            'method' => 'cash',
            'cash_rendered' => '8.00',
            'discount_type' => 'pwd',
            'discount_name' => 'Alex Customer',
            'discount_id_number' => 'PWD-12345',
            'discounts' => [
                ['label' => 'Store discount', 'method' => 'percentage', 'value' => '20'],
            ],
        ]);

        $this->assertSame('2.00', $sale['discount_amount']);
        $this->assertSame('8.00', $sale['total_amount']);
        $this->assertCount(1, $sale['discounts']);
        $this->assertSame('2.00', $sale['discounts'][0]['amount']);
        $this->assertSame(1, $this->database->table('sale_transaction_discounts')->countAllResults());
    }

    public function testRejectsMultipleDiscountRowsForOneSale(): void
    {
        $itemId = $this->addItem(1, 10, '10.00', date('Y-m-d', strtotime('+30 days')));

        try {
            (new SalesService($this->database))->record(1, 7, [
                ['inventory_item_id' => $itemId, 'quantity' => 1],
            ], str_repeat('4', 64), [
                'method' => 'cash',
                'cash_rendered' => '8.00',
                'discount_type' => 'pwd',
                'discount_name' => 'Alex Customer',
                'discount_id_number' => 'PWD-12345',
                'discounts' => [
                    ['label' => 'First', 'method' => 'percentage', 'value' => '10'],
                    ['label' => 'Second', 'method' => 'percentage', 'value' => '10'],
                ],
            ]);
            $this->fail('A sale must not accept more than one discount.');
        } catch (SaleException $exception) {
            $this->assertStringContainsString('Only one discount', $exception->getMessage());
            $this->assertSame(0, $this->database->table('sale_transactions')->countAllResults());
            $this->assertSame(0, $this->database->table('sale_transaction_discounts')->countAllResults());
            $this->assertSame(10, (int) $this->database->table('inventory_items')->where('id', $itemId)->get()->getRowArray()['quantity']);
        }
    }

    public function testFixedDiscountMethodIsRejected(): void
    {
        $itemId = $this->addItem(1, 10, '10.00', date('Y-m-d', strtotime('+30 days')));

        try {
            (new SalesService($this->database))->record(1, 7, [
                ['inventory_item_id' => $itemId, 'quantity' => 1],
            ], str_repeat('2', 64), [
                'method' => 'cash',
                'cash_rendered' => '10.00',
                'discount_type' => 'pwd',
                'discount_name' => 'Alex Customer',
                'discount_id_number' => 'PWD-12345',
                'discounts' => [
                    ['label' => 'Store discount', 'method' => 'fixed', 'value' => '8.01'],
                ],
            ]);
            $this->fail('Only percentage discounts should be accepted.');
        } catch (SaleException $exception) {
            $this->assertStringContainsString('percentage', $exception->getMessage());
            $this->assertSame(0, $this->database->table('sale_transactions')->countAllResults());
            $this->assertSame(0, $this->database->table('sale_transaction_discounts')->countAllResults());
            $this->assertSame(10, (int) $this->database->table('inventory_items')->where('id', $itemId)->get()->getRowArray()['quantity']);
        }
    }

    public function testRunningSalesTotalUsesManilaBusinessDateAndSelectedBranch(): void
    {
        foreach ([
            [1, 25, 'paid', '2026-03-01 16:00:00'],
            [1, 5, 'legacy', '2026-03-02 15:59:59'],
            [1, 100, 'paid', '2026-03-02 16:00:00'],
            [2, 200, 'paid', '2026-03-01 16:00:00'],
            [1, 300, 'void', '2026-03-01 16:00:00'],
        ] as [$branchId, $total, $status, $createdAt]) {
            $this->database->table('sale_transactions')->insert([
                'branch_id' => $branchId,
                'total_amount' => $total,
                'payment_method' => 'cash',
                'cash_rendered' => $total,
                'gcash_rendered' => 0,
                'cash_applied' => $total,
                'gcash_applied' => 0,
                'total_payment' => $total,
                'change_amount' => 0,
                'payment_status' => $status,
                'created_at' => $createdAt,
            ]);
        }

        $service = new SalesService($this->database);
        $salesTotal = $service->runningSalesTotal(1, '2026-03-02');
        $runningTotal = $service->runningSalesTotal(1, '2026-03-02', '1000.00');

        $this->assertSame('30.00', $salesTotal);
        $this->assertSame('1030.00', $runningTotal);
    }

    public function testTransactionHistoryFiltersByManilaBusinessDateBranchAndActor(): void
    {
        $itemBranchOne = $this->addItem(1, 10, '5.00', date('Y-m-d', strtotime('+30 days')));
        $itemBranchTwo = $this->addItem(2, 10, '5.00', date('Y-m-d', strtotime('+30 days')));
        $service = new SalesService($this->database);
        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));
        $todayDate = $today->format('Y-m-d');
        $utc = new DateTimeZone('UTC');
        $todayStartUtc = $today->setTime(0, 0)->setTimezone($utc)->format('Y-m-d H:i:s');
        $yesterdayStartUtc = $today->modify('-1 day')->setTime(0, 0)->setTimezone($utc)->format('Y-m-d H:i:s');

        foreach ([
            ['token' => str_repeat('a', 64), 'branch' => 1, 'actor' => 7, 'item' => $itemBranchOne, 'created_at' => $todayStartUtc],
            ['token' => str_repeat('b', 64), 'branch' => 1, 'actor' => 7, 'item' => $itemBranchOne, 'created_at' => $yesterdayStartUtc],
            ['token' => str_repeat('c', 64), 'branch' => 1, 'actor' => 8, 'item' => $itemBranchOne, 'created_at' => $todayStartUtc],
            ['token' => str_repeat('d', 64), 'branch' => 2, 'actor' => 7, 'item' => $itemBranchTwo, 'created_at' => $todayStartUtc],
        ] as $sale) {
            $service->record($sale['branch'], $sale['actor'], [
                ['inventory_item_id' => $sale['item'], 'quantity' => 1],
            ], $sale['token'], $this->cashPayment('5.00'));
            $this->database->table('sale_transactions')
                ->where('submission_token', $sale['token'])
                ->update(['created_at' => $sale['created_at']]);
        }

        $todayForActor = $service->transactionsForBusinessDate(1, $todayDate, 7);
        $yesterdayForActor = $service->transactionsForBusinessDate(1, $today->modify('-1 day')->format('Y-m-d'), 7);
        $todayForBranch = $service->transactionsForBusinessDate(1, $todayDate);
        $todayForOtherBranch = $service->transactionsForBusinessDate(2, $todayDate, 7);

        $this->assertCount(1, $todayForActor);
        $this->assertSame('Jamie', $todayForActor[0]['staff_first_name']);
        $this->assertCount(1, $todayForActor[0]['items']);
        $this->assertCount(1, $yesterdayForActor);
        $this->assertCount(2, $todayForBranch);
        $this->assertCount(1, $todayForOtherBranch);
    }

    public function testGcashReceivedTotalAndDetailsUseManilaBusinessDateAndPaidBranchTransactions(): void
    {
        foreach ([
            ['POS-GCASH-1', 1, 50, 'paid', '2026-03-01 16:00:00', 'GCASH-REF-1'],
            ['POS-GCASH-2', 1, 12.5, 'paid', '2026-03-02 15:59:59', 'GCASH-REF-2'],
            ['POS-GCASH-3', 1, 5, 'paid', '2026-03-02 16:00:00', 'GCASH-REF-3'],
            ['POS-GCASH-4', 1, 20, 'legacy', '2026-03-02 12:00:00', 'GCASH-REF-4'],
            ['POS-GCASH-5', 2, 100, 'paid', '2026-03-02 12:00:00', 'GCASH-REF-5'],
        ] as [$transactionNumber, $branchId, $amount, $status, $createdAt, $reference]) {
            $this->database->table('sale_transactions')->insert([
                'transaction_number' => $transactionNumber,
                'branch_id' => $branchId,
                'subtotal_amount' => $amount,
                'discount_amount' => 0,
                'discount_type' => 'none',
                'total_amount' => $amount,
                'payment_method' => 'gcash',
                'cash_rendered' => 0,
                'gcash_rendered' => $amount,
                'cash_applied' => 0,
                'gcash_applied' => $amount,
                'gcash_reference_number' => $reference,
                'total_payment' => $amount,
                'change_amount' => 0,
                'payment_status' => $status,
                'created_at' => $createdAt,
            ]);
        }

        $result = (new SalesService($this->database))->gcashReceived(1, '2026-03-02');

        $this->assertSame('62.50', $result['total']);
        $this->assertCount(2, $result['transactions']);
        $this->assertSame('POS-GCASH-2', $result['transactions'][0]['transaction_number']);
        $this->assertSame('GCASH-REF-2', $result['transactions'][0]['gcash_reference_number']);
        $this->assertSame('12.50', $result['transactions'][0]['gcash_applied']);
        $this->assertSame('POS-GCASH-1', $result['transactions'][1]['transaction_number']);
    }

    public function testExpiredItemCannotBeSold(): void
    {
        $itemId = $this->addItem(1, 10, '5.25', date('Y-m-d'));

        $this->expectException(SaleException::class);
        (new SalesService($this->database))->record(1, 7, [
            ['inventory_item_id' => $itemId, 'quantity' => 1],
        ], str_repeat('b', 64), $this->cashPayment('5.25'));
    }

    public function testInsufficientStockDoesNotRecordSale(): void
    {
        $itemId = $this->addItem(1, 2, '5.25', date('Y-m-d', strtotime('+30 days')));

        try {
            (new SalesService($this->database))->record(1, 7, [
                ['inventory_item_id' => $itemId, 'quantity' => 3],
            ], str_repeat('c', 64), $this->cashPayment('15.75'));
            $this->fail('A sale larger than available stock should be rejected.');
        } catch (SaleException) {
            $this->assertSame(0, $this->database->table('sales')->countAllResults());
            $this->assertSame(2, (int) $this->database->table('inventory_items')->where('id', $itemId)->get()->getRowArray()['quantity']);
        }
    }

    public function testAuditFailureRollsBackSaleAndStockDeduction(): void
    {
        $itemId = $this->addItem(1, 10, '5.25', date('Y-m-d', strtotime('+30 days')));
        $this->database->query("CREATE TRIGGER reject_audit BEFORE INSERT ON audit_logs BEGIN SELECT RAISE(ABORT, 'audit failure'); END");

        try {
            (new SalesService($this->database))->record(1, 7, [
                ['inventory_item_id' => $itemId, 'quantity' => 3],
            ], str_repeat('d', 64), $this->cashPayment('12.60') + [
                'discount_type' => 'pwd',
                'discount_name' => 'Alex Customer',
                'discount_id_number' => 'PWD-12345',
                'discounts' => [
                    ['label' => '20% discount', 'method' => 'percentage', 'value' => '20'],
                ],
            ]);
            $this->fail('A sale without an audit record should be rolled back.');
        } catch (\RuntimeException) {
            $this->assertSame(10, (int) $this->database->table('inventory_items')->where('id', $itemId)->get()->getRowArray()['quantity']);
            $this->assertSame(0, $this->database->table('sales')->countAllResults());
            $this->assertSame(0, $this->database->table('sale_transactions')->countAllResults());
            $this->assertSame(0, $this->database->table('sale_transaction_discounts')->countAllResults());
            $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());
        }
    }

    public function testRecordsMultipleProductsAsOneTransactionAndCalculatesTotal(): void
    {
        $firstItemId = $this->addItem(1, 10, '8.00', date('Y-m-d', strtotime('+30 days')), 'Biogesic 500mg');
        $secondItemId = $this->addItem(1, 10, '10.00', date('Y-m-d', strtotime('+30 days')), 'Neozep');

        $sale = (new SalesService($this->database))->record(1, 7, [
            ['inventory_item_id' => $firstItemId, 'quantity' => 2],
            ['inventory_item_id' => $secondItemId, 'quantity' => 3],
        ], str_repeat('e', 64), $this->cashPayment('46.00'));

        $this->assertSame('46.00', $sale['total_amount']);
        $this->assertCount(2, $sale['items']);
        $this->assertSame('16.00', $sale['items'][0]['subtotal']);
        $this->assertSame('30.00', $sale['items'][1]['subtotal']);
        $this->assertSame(1, $this->database->table('sale_transactions')->countAllResults());
        $this->assertSame(2, $this->database->table('sales')->countAllResults());
        $this->assertSame(8, (int) $this->database->table('inventory_items')->where('id', $firstItemId)->get()->getRowArray()['quantity']);
        $this->assertSame(7, (int) $this->database->table('inventory_items')->where('id', $secondItemId)->get()->getRowArray()['quantity']);
    }

    public function testDuplicateSubmissionTokenCannotDeductInventoryTwice(): void
    {
        $itemId = $this->addItem(1, 10, '5.25', date('Y-m-d', strtotime('+30 days')));
        $service = new SalesService($this->database);
        $items = [['inventory_item_id' => $itemId, 'quantity' => 3]];
        $token = str_repeat('f', 64);
        $payment = $this->cashPayment('15.75');
        $service->record(1, 7, $items, $token, $payment);

        try {
            $service->record(1, 7, $items, $token, $payment);
            $this->fail('The same transaction token must not be recorded twice.');
        } catch (DuplicateSaleTransactionException) {
            $this->assertSame(7, (int) $this->database->table('inventory_items')->where('id', $itemId)->get()->getRowArray()['quantity']);
            $this->assertSame(1, $this->database->table('sale_transactions')->countAllResults());
            $this->assertSame(1, $this->database->table('sales')->countAllResults());
        }
    }

    public function testInsufficientStockOnOneLineLeavesAllItemsUnchanged(): void
    {
        $firstItemId = $this->addItem(1, 10, '8.00', date('Y-m-d', strtotime('+30 days')));
        $secondItemId = $this->addItem(1, 2, '10.00', date('Y-m-d', strtotime('+30 days')));

        try {
            (new SalesService($this->database))->record(1, 7, [
                ['inventory_item_id' => $firstItemId, 'quantity' => 3],
                ['inventory_item_id' => $secondItemId, 'quantity' => 3],
            ], str_repeat('1', 64), $this->cashPayment('54.00'));
            $this->fail('The full cart should be rejected when one product has insufficient stock.');
        } catch (SaleException) {
            $this->assertSame(10, (int) $this->database->table('inventory_items')->where('id', $firstItemId)->get()->getRowArray()['quantity']);
            $this->assertSame(2, (int) $this->database->table('inventory_items')->where('id', $secondItemId)->get()->getRowArray()['quantity']);
            $this->assertSame(0, $this->database->table('sale_transactions')->countAllResults());
        }
    }

    public function testRejectsZeroAndFractionalQuantities(): void
    {
        $itemId = $this->addItem(1, 10, '5.25', date('Y-m-d', strtotime('+30 days')));
        $service = new SalesService($this->database);

        foreach (['0', '1.5'] as $quantity) {
            try {
                $service->record(1, 7, [
                    ['inventory_item_id' => $itemId, 'quantity' => $quantity],
                ], str_repeat($quantity === '0' ? '2' : '3', 64), $this->cashPayment('5.25'));
                $this->fail('Sale quantities must be positive whole numbers.');
            } catch (SaleException) {
                $this->assertSame(10, (int) $this->database->table('inventory_items')->where('id', $itemId)->get()->getRowArray()['quantity']);
                $this->assertSame(0, $this->database->table('sale_transactions')->countAllResults());
            }
        }
    }

    public function testCashPaymentRecordsRenderedAmountAndChange(): void
    {
        $itemId = $this->addItem(1, 10, '450.00', date('Y-m-d', strtotime('+30 days')));

        $sale = (new SalesService($this->database))->record(1, 7, [
            ['inventory_item_id' => $itemId, 'quantity' => 1],
        ], str_repeat('4', 64), $this->cashPayment('500.00'));

        $this->assertSame('500.00', $sale['payment']['cash_rendered']);
        $this->assertSame('450.00', $sale['payment']['cash_applied']);
        $this->assertSame('0.00', $sale['payment']['gcash_applied']);
        $this->assertSame('50.00', $sale['payment']['change_amount']);
        $transaction = $this->database->table('sale_transactions')->get()->getRowArray();
        $this->assertSame('cash', $transaction['payment_method']);
        $this->assertSame('paid', $transaction['payment_status']);
        $this->assertNull($transaction['gcash_reference_number']);
        $this->assertSame('500.00', number_format((float) $transaction['total_payment'], 2, '.', ''));
    }

    public function testGcashPaymentMustCoverTotalAndHasNoChange(): void
    {
        $itemId = $this->addItem(1, 10, '450.00', date('Y-m-d', strtotime('+30 days')));
        $service = new SalesService($this->database);

        try {
            $service->record(1, 7, [
                ['inventory_item_id' => $itemId, 'quantity' => 1],
            ], str_repeat('5', 64), [
                'method' => 'gcash',
                'gcash_rendered' => '449.99',
                'gcash_reference_number' => 'GCASH-REF-INSUFFICIENT',
            ]);
            $this->fail('An insufficient GCash payment must be rejected.');
        } catch (SaleException) {
            $this->assertSame(0, $this->database->table('sale_transactions')->countAllResults());
        }

        $sale = $service->record(1, 7, [
            ['inventory_item_id' => $itemId, 'quantity' => 1],
        ], str_repeat('6', 64), [
            'method' => 'gcash',
            'gcash_rendered' => '450.00',
            'gcash_reference_number' => 'GCASH-REF-123456',
        ]);
        $this->assertSame('0.00', $sale['payment']['cash_rendered']);
        $this->assertSame('450.00', $sale['payment']['gcash_applied']);
        $this->assertSame('0.00', $sale['payment']['change_amount']);
        $this->assertSame('GCASH-REF-123456', $this->database->table('sale_transactions')->get()->getRowArray()['gcash_reference_number']);
    }

    public function testSplitPaymentAppliesGcashFirstAndReturnsCashOnlyChange(): void
    {
        $itemId = $this->addItem(1, 10, '450.00', date('Y-m-d', strtotime('+30 days')));

        $sale = (new SalesService($this->database))->record(1, 7, [
            ['inventory_item_id' => $itemId, 'quantity' => 1],
        ], str_repeat('7', 64), [
            'method' => 'split',
            'cash_rendered' => '300.00',
            'gcash_rendered' => '200.00',
            'gcash_reference_number' => 'GCASH-SPLIT-REF',
        ]);

        $this->assertSame('500.00', $sale['payment']['total_payment']);
        $this->assertSame('250.00', $sale['payment']['cash_applied']);
        $this->assertSame('200.00', $sale['payment']['gcash_applied']);
        $this->assertSame('50.00', $sale['payment']['change_amount']);
        $this->assertSame('GCASH-SPLIT-REF', $this->database->table('sale_transactions')->get()->getRowArray()['gcash_reference_number']);
    }

    public function testGcashAndSplitPaymentsRequireAReferenceNumber(): void
    {
        $itemId = $this->addItem(1, 10, '10.00', date('Y-m-d', strtotime('+30 days')));
        $service = new SalesService($this->database);

        foreach ([
            ['method' => 'gcash', 'gcash_rendered' => '10.00'],
            ['method' => 'split', 'cash_rendered' => '5.00', 'gcash_rendered' => '5.00', 'gcash_reference_number' => '   '],
        ] as $index => $payment) {
            try {
                $service->record(1, 7, [
                    ['inventory_item_id' => $itemId, 'quantity' => 1],
                ], str_repeat($index === 0 ? '9' : 'a', 64), $payment);
                $this->fail('A payment containing GCash must include a reference number.');
            } catch (SaleException $exception) {
                $this->assertStringContainsString('reference number', $exception->getMessage());
                $this->assertSame(0, $this->database->table('sale_transactions')->countAllResults());
            }
        }
    }

    public function testInsufficientPaymentDoesNotRecordOrDeductStock(): void
    {
        $itemId = $this->addItem(1, 10, '10.00', date('Y-m-d', strtotime('+30 days')));

        try {
            (new SalesService($this->database))->record(1, 7, [
                ['inventory_item_id' => $itemId, 'quantity' => 1],
            ], str_repeat('8', 64), $this->cashPayment('9.99'));
            $this->fail('An insufficient payment must not complete the sale.');
        } catch (SaleException) {
            $this->assertSame(0, $this->database->table('sale_transactions')->countAllResults());
            $this->assertSame(0, $this->database->table('sales')->countAllResults());
            $this->assertSame(10, (int) $this->database->table('inventory_items')->where('id', $itemId)->get()->getRowArray()['quantity']);
        }
    }

    public function testPaymentRejectsNegativeEmptyAndMalformedAmounts(): void
    {
        $itemId = $this->addItem(1, 10, '10.00', date('Y-m-d', strtotime('+30 days')));
        $service = new SalesService($this->database);
        $invalidPayments = [
            ['method' => 'cash', 'cash_rendered' => '-1.00'],
            ['method' => 'cash', 'cash_rendered' => ''],
            ['method' => 'gcash', 'gcash_rendered' => '1.001'],
        ];

        foreach ($invalidPayments as $index => $payment) {
            try {
                $service->record(1, 7, [
                    ['inventory_item_id' => $itemId, 'quantity' => 1],
                ], str_repeat((string) ($index + 1), 64), $payment);
                $this->fail('Invalid payment input must be rejected.');
            } catch (SaleException) {
                $this->assertSame(0, $this->database->table('sale_transactions')->countAllResults());
                $this->assertSame(10, (int) $this->database->table('inventory_items')->where('id', $itemId)->get()->getRowArray()['quantity']);
            }
        }
    }

    private function addItem(int $branchId, int $quantity, string $price, ?string $expiry, string $name = ''): int
    {
        $this->database->table('inventory_items')->insert([
            'branch_id' => $branchId,
            'generics_name' => $name !== '' ? $name : 'Product ' . $price,
            'brand_name' => null,
            'strength_dosage' => '500mg',
            'batch_number' => 'BATCH-' . $price,
            'quantity' => $quantity,
            'srp' => $price,
            'expiry' => $expiry,
            'archived_at' => null,
        ]);

        return (int) $this->database->insertID();
    }

    /**
     * @return array{method: string, cash_rendered: string, gcash_rendered: string}
     */
    private function cashPayment(string $cashRendered): array
    {
        return [
            'method' => 'cash',
            'cash_rendered' => $cashRendered,
        ];
    }
}
