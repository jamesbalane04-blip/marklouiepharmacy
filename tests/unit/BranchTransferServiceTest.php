<?php

use App\Libraries\BranchTransferService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class BranchTransferServiceTest extends CIUnitTestCase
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

        $this->database->query('CREATE TABLE branches (
            id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, logo_path TEXT NULL,
            address TEXT NULL, created_at TEXT NOT NULL
        )');
        $this->database->query('CREATE TABLE inventory_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT, branch_id INTEGER NOT NULL, generics_name TEXT NOT NULL,
            brand_name TEXT NULL, category TEXT NULL, image_path TEXT NULL, image_suppressed INTEGER DEFAULT 0,
            manufactured_by TEXT NULL, strength_dosage TEXT NOT NULL, expiry TEXT NOT NULL, batch_number TEXT NOT NULL,
            supplier TEXT NULL, quantity INTEGER NOT NULL, cost_price NUMERIC NOT NULL, srp NUMERIC NOT NULL,
            created_at TEXT NOT NULL, archived_at TEXT NULL
        )');
        $this->database->query('CREATE TABLE inventory_transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT, inventory_item_id INTEGER NOT NULL, branch_id INTEGER NOT NULL,
            actor_id INTEGER NULL, movement_type TEXT NOT NULL, quantity INTEGER NOT NULL, notes TEXT NULL,
            cost_price NUMERIC NULL, supplier_source TEXT NULL, received_at TEXT NULL, reference_number TEXT NULL,
            batch_number TEXT NULL, expiry TEXT NULL, submission_token TEXT NULL, movement_date TEXT NULL,
            stock_out_request_id INTEGER NULL, created_at TEXT NOT NULL
        )');
        $this->database->query('CREATE TABLE branch_transfers (
            id INTEGER PRIMARY KEY AUTOINCREMENT, transfer_date TEXT NOT NULL, source_branch_id INTEGER NOT NULL,
            destination_branch_id INTEGER NULL, inventory_item_id INTEGER NOT NULL,
            destination_inventory_item_id INTEGER NULL, quantity INTEGER NOT NULL, prepared_by TEXT NOT NULL,
            requested_by INTEGER NULL, status TEXT NOT NULL, checked_by INTEGER NULL, checked_at TEXT NULL,
            decision_note TEXT NULL, submission_token TEXT UNIQUE, created_at TEXT NOT NULL, updated_at TEXT NOT NULL,
            recipient_type TEXT NOT NULL, released_to TEXT NULL, reason TEXT NULL, owner_approved_by INTEGER NULL,
            owner_approved_at TEXT NULL, admin_approved_by INTEGER NULL, admin_approved_at TEXT NULL,
            delivered_by INTEGER NULL, delivered_at TEXT NULL, ready_for_delivery_by INTEGER NULL,
            ready_for_delivery_at TEXT NULL
        )');
        $this->database->query('CREATE TABLE audit_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT, actor_id INTEGER NULL, event_type TEXT NOT NULL,
            target_type TEXT NULL, target_id INTEGER NULL, details TEXT NULL, created_at TEXT NOT NULL
        )');
        $this->database->query('CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT NOT NULL, first_name TEXT NULL,
            role TEXT NOT NULL, branch_id INTEGER NULL, is_active INTEGER NOT NULL
        )');
        $this->database->query('CREATE TABLE user_branch_assignments (
            user_id INTEGER NOT NULL, branch_id INTEGER NOT NULL
        )');
        $this->database->query('CREATE TABLE user_notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, notification_type TEXT NOT NULL,
            title TEXT NOT NULL, message TEXT NOT NULL, target_type TEXT NULL, target_id INTEGER NULL,
            created_at TEXT NOT NULL, read_at TEXT NULL
        )');
        $this->addBranch(1, 'North');
        $this->addBranch(2, 'South');
    }

    protected function tearDown(): void
    {
        $this->database->close();
        parent::tearDown();
    }

    public function testApprovalLeavesInventoryUnchangedUntilDelivery(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 20);
        $destinationId = $this->addProduct(2, 'LOT-OTHER', '2027-06-01', 4);
        $transferId = $this->request($sourceId, 6);
        $service = new BranchTransferService($this->database);

        $this->assertSame(20, (int) $this->product($sourceId)['quantity']);
        $this->assertSame(4, (int) $this->product($destinationId)['quantity']);
        $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());

        $approval = $service->approve($transferId, 'owner', 7);
        $transfer = $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray();

        $this->assertTrue($approval['completed']);
        $this->assertSame('packing', $transfer['status']);
        $this->assertSame(7, (int) $transfer['owner_approved_by']);
        $this->assertNull($transfer['admin_approved_by']);
        $this->assertSame(20, (int) $this->product($sourceId)['quantity']);
        $this->assertSame(4, (int) $this->product($destinationId)['quantity']);
        $this->assertNull($transfer['destination_inventory_item_id']);
        $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());
        $this->assertSame(2, $this->database->table('inventory_items')->countAllResults());
    }

    public function testExistingSingleApprovalCompletesPreviouslyPendingTransfer(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 12);
        $transferId = $this->request($sourceId, 5);
        $this->database->table('branch_transfers')->where('id', $transferId)->update([
            'owner_approved_by' => 7,
            'owner_approved_at' => '2026-12-01 10:00:00',
        ]);

        $result = (new BranchTransferService($this->database))->approve($transferId, 'admin', 9);
        $transfer = $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray();

        $this->assertTrue($result['completed']);
        $this->assertSame('packing', $transfer['status']);
        $this->assertNull($transfer['admin_approved_by']);
        $this->assertSame(7, (int) $transfer['owner_approved_by']);
        $this->assertSame(12, (int) $this->product($sourceId)['quantity']);
        $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());
    }

    public function testDeliveryDeductsSourceStockWithoutAddingDestinationStock(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 20);
        $transferId = $this->request($sourceId, 6);
        $service = new BranchTransferService($this->database);
        $service->approve($transferId, 'owner', 7);
        $service->markReadyForDelivery($transferId, 'admin', 9);

        $this->assertSame(20, (int) $this->product($sourceId)['quantity']);
        $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());

        $service->markDelivered($transferId, 'admin', 9);

        $transfer = $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray();
        $this->assertSame('delivered', $transfer['status']);
        $this->assertSame(9, (int) $transfer['delivered_by']);
        $this->assertNotNull($transfer['delivered_at']);
        $this->assertSame(14, (int) $this->product($sourceId)['quantity']);
        $this->assertNull($transfer['destination_inventory_item_id']);
        $this->assertSame(1, $this->database->table('inventory_items')->countAllResults());
        $this->assertSame(1, $this->database->table('inventory_transactions')->countAllResults());
        $this->assertSame('out', $this->movement(1)['movement_type']);
        $this->assertSame($sourceId, (int) $this->movement(1)['inventory_item_id']);
        $this->assertSame('LOT-1', $this->movement(1)['batch_number']);
        $this->assertSame('2027-06-01', $this->movement(1)['expiry']);
        $this->assertSame(1, $this->database->table('audit_logs')->where('event_type', 'branch_transfer.delivered')->countAllResults());
    }

    public function testPendingTransferCannotBeMarkedDelivered(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 12);
        $transferId = $this->request($sourceId, 5);

        try {
            (new BranchTransferService($this->database))->markDelivered($transferId, 'admin', 9);
            $this->fail('A pending transfer cannot be marked delivered.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('ready for delivery', $exception->getMessage());
        }

        $transfer = $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray();
        $this->assertSame('pending', $transfer['status']);
        $this->assertNull($transfer['delivered_by']);
        $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());
    }

    public function testRejectingTransferLeavesStockAndMovementHistoryUnchanged(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 12);
        $transferId = $this->request($sourceId, 5);

        (new BranchTransferService($this->database))->reject($transferId, 'admin', 9);

        $transfer = $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray();
        $this->assertSame('rejected', $transfer['status']);
        $this->assertSame(12, (int) $this->product($sourceId)['quantity']);
        $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());
        $this->assertSame(1, $this->database->table('audit_logs')->where('event_type', 'branch_transfer.rejected')->countAllResults());
    }

    public function testDeliveryDoesNotIncreaseAnExistingDestinationBatch(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 12);
        $destinationId = $this->addProduct(2, 'LOT-1', '2027-06-01', 4);
        $transferId = $this->request($sourceId, 5);
        $service = new BranchTransferService($this->database);
        $service->approve($transferId, 'admin', 9);
        $service->markReadyForDelivery($transferId, 'admin', 9);
        $service->markDelivered($transferId, 'admin', 9);

        $transfer = $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray();
        $this->assertSame(7, (int) $this->product($sourceId)['quantity']);
        $this->assertSame(4, (int) $this->product($destinationId)['quantity']);
        $this->assertNull($transfer['destination_inventory_item_id']);
        $this->assertSame(2, $this->database->table('inventory_items')->countAllResults());
        $this->assertSame(1, $this->database->table('inventory_transactions')->countAllResults());
        $this->assertSame('out', $this->movement(1)['movement_type']);
    }

    public function testDeliveryDoesNotCreateDestinationBatchForDifferentBrand(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 12);
        $destinationId = $this->addProduct(2, 'LOT-1', '2027-06-01', 4);
        $this->database->table('inventory_items')->where('id', $destinationId)->update(['brand_name' => 'Different Brand']);
        $transferId = $this->request($sourceId, 5);

        $service = new BranchTransferService($this->database);
        $service->approve($transferId, 'admin', 9);
        $service->markReadyForDelivery($transferId, 'admin', 9);
        $service->markDelivered($transferId, 'admin', 9);

        $transfer = $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray();
        $this->assertSame(4, (int) $this->product($destinationId)['quantity']);
        $this->assertSame(7, (int) $this->product($sourceId)['quantity']);
        $this->assertNull($transfer['destination_inventory_item_id']);
        $this->assertSame(2, $this->database->table('inventory_items')->countAllResults());
        $this->assertSame(1, $this->database->table('inventory_transactions')->countAllResults());
    }

    public function testOtherRecipientApprovalDoesNotCreateBranchOrDestinationInventory(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-NEW', '2027-06-01', 12);
        $transferId = $this->requestToExternalRecipient($sourceId, 5, 'West Pharmacy');

        $this->assertSame(2, $this->database->table('branches')->countAllResults());
        $service = new BranchTransferService($this->database);
        $result = $service->approve($transferId, 'admin', 9);

        $transfer = $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray();
        $this->assertTrue($result['completed']);
        $this->assertSame(2, $this->database->table('branches')->countAllResults());
        $this->assertNull($transfer['destination_branch_id']);
        $this->assertNull($transfer['destination_inventory_item_id']);
        $this->assertSame('West Pharmacy', $transfer['released_to']);
        $this->assertSame(12, (int) $this->product($sourceId)['quantity']);
        $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());

        $service->markReadyForDelivery($transferId, 'admin', 9);
        $service->markDelivered($transferId, 'admin', 9);

        $movement = $this->movement(1);
        $this->assertSame(7, (int) $this->product($sourceId)['quantity']);
        $this->assertSame(1, $this->database->table('inventory_items')->countAllResults());
        $this->assertSame(1, $this->database->table('inventory_transactions')->countAllResults());
        $this->assertSame('out', $movement['movement_type']);
        $this->assertStringContainsString('West Pharmacy', $movement['notes']);
        $this->assertSame(0, $this->database->table('audit_logs')->where('event_type', 'branch.created')->countAllResults());
    }

    public function testRejectingOtherRecipientLeavesStockUnchanged(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-NEW', '2027-06-01', 12);
        $transferId = $this->requestToExternalRecipient($sourceId, 5, 'West Pharmacy');

        (new BranchTransferService($this->database))->reject($transferId, 'admin', 9);

        $this->assertSame(2, $this->database->table('branches')->countAllResults());
        $this->assertSame(12, (int) $this->product($sourceId)['quantity']);
        $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());
    }

    public function testInsufficientStockAtApprovalRollsBackApprovalAndMovement(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 12);
        $transferId = $this->request($sourceId, 8);
        $service = new BranchTransferService($this->database);
        $this->database->table('inventory_items')->where('id', $sourceId)->update(['quantity' => 3]);

        try {
            $service->approve($transferId, 'owner', 7);
            $this->fail('Approval should fail when the source batch no longer has enough stock.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('enough stock', strtolower($exception->getMessage()));
        }

        $transfer = $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray();
        $this->assertSame('pending', $transfer['status']);
        $this->assertNull($transfer['owner_approved_by']);
        $this->assertSame(3, (int) $this->product($sourceId)['quantity']);
        $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());
        $this->assertSame(0, $this->database->table('inventory_items')->where('branch_id', 2)->countAllResults());
    }

    public function testInsufficientStockAtDeliveryLeavesTransferReadyAndDoesNotRecordMovement(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 12);
        $transferId = $this->request($sourceId, 8);
        $service = new BranchTransferService($this->database);
        $service->approve($transferId, 'owner', 7);
        $service->markReadyForDelivery($transferId, 'admin', 9);
        $this->database->table('inventory_items')->where('id', $sourceId)->update(['quantity' => 3]);

        try {
            $service->markDelivered($transferId, 'admin', 9);
            $this->fail('Delivery should fail when the source batch no longer has enough stock.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('enough stock', strtolower($exception->getMessage()));
        }

        $transfer = $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray();
        $this->assertSame('approved', $transfer['status']);
        $this->assertNull($transfer['delivered_by']);
        $this->assertSame(3, (int) $this->product($sourceId)['quantity']);
        $this->assertSame(0, $this->database->table('inventory_transactions')->countAllResults());
        $this->assertSame(0, $this->database->table('audit_logs')->where('event_type', 'branch_transfer.delivered')->countAllResults());
    }

    public function testRecordingTransferNotifiesOwnersAndAdminsAssignedToSourceBranch(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 20);
        $this->database->table('users')->insertBatch([
            ['id' => 1, 'username' => 'owner', 'first_name' => 'Owner User', 'role' => 'owner', 'branch_id' => 1, 'is_active' => 1],
            ['id' => 2, 'username' => 'north-admin', 'first_name' => 'North Admin', 'role' => 'admin', 'branch_id' => 1, 'is_active' => 1],
            ['id' => 3, 'username' => 'south-admin', 'first_name' => 'South Admin', 'role' => 'admin', 'branch_id' => 2, 'is_active' => 1],
            ['id' => 4, 'username' => 'inactive-admin', 'first_name' => 'Inactive Admin', 'role' => 'admin', 'branch_id' => 1, 'is_active' => 0],
        ]);
        $this->database->table('user_branch_assignments')->insertBatch([
            ['user_id' => 2, 'branch_id' => 1],
            ['user_id' => 3, 'branch_id' => 2],
        ]);
        $service = new BranchTransferService($this->database);
        $transferId = $this->request($sourceId, 6);
        $notifications = $this->database->table('user_notifications')
            ->where('target_id', $transferId)
            ->orderBy('user_id', 'ASC')
            ->get()
            ->getResultArray();

        $this->assertSame('pending', $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray()['status']);
        $this->assertSame([1, 2], array_map('intval', array_column($notifications, 'user_id')));
        $this->assertSame('transfer_requested', $notifications[0]['notification_type']);
        $this->assertSame('New transfer request', $notifications[0]['title']);
        $this->assertStringContainsString('LOT-1', $notifications[0]['message']);
        $this->assertStringContainsString('awaiting approval', $notifications[0]['message']);

        $service->approve($transferId, 'admin', 2);
        $this->assertSame('packing', $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray()['status']);
        $approvalNotifications = $this->database->table('user_notifications')
            ->where('target_id', $transferId)
            ->where('notification_type', 'transfer_approved')
            ->orderBy('user_id', 'ASC')
            ->get()
            ->getResultArray();
        $this->assertSame([1, 2], array_map('intval', array_column($approvalNotifications, 'user_id')));
        $this->assertSame('Transfer approved', $approvalNotifications[0]['title']);
        $this->assertStringContainsString('ready for packing', $approvalNotifications[0]['message']);

        $service->markReadyForDelivery($transferId, 'admin', 2);

        $transfer = $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray();
        $readyNotifications = $this->database->table('user_notifications')
            ->where('target_id', $transferId)
            ->where('notification_type', 'transfer_marked_ready')
            ->orderBy('user_id', 'ASC')
            ->get()
            ->getResultArray();

        $this->assertSame('approved', $transfer['status']);
        $this->assertSame(2, (int) $transfer['ready_for_delivery_by']);
        $this->assertNotNull($transfer['ready_for_delivery_at']);
        $this->assertSame([1, 2], array_map('intval', array_column($readyNotifications, 'user_id')));
        $this->assertSame('Transfer ready for delivery', $readyNotifications[0]['title']);
        $this->assertStringContainsString('is ready for delivery', $readyNotifications[0]['message']);
        $this->assertSame(6, $this->database->table('user_notifications')->where('target_id', $transferId)->countAllResults());
        $this->assertSame(1, $this->database->table('audit_logs')->where('event_type', 'branch_transfer.ready_for_delivery')->countAllResults());
    }

    public function testNotificationFeedOnlyIncludesTheSelectedSourceBranch(): void
    {
        $northItemId = $this->addProduct(1, 'NORTH-1', '2027-06-01', 20);
        $southItemId = $this->addProduct(2, 'SOUTH-1', '2027-06-01', 20);
        $northTransferId = $this->request($northItemId, 2);
        $southTransferId = (new BranchTransferService($this->database))->request([
            'source_branch_id' => 2,
            'destination_branch_id' => 1,
            'inventory_item_id' => $southItemId,
            'quantity' => 2,
            'submission_token' => bin2hex(random_bytes(32)),
        ], 7, 'requester');
        $this->database->table('user_notifications')->insertBatch([
            [
                'user_id' => 1,
                'notification_type' => 'transfer_requested',
                'title' => 'North transfer',
                'message' => 'North branch update',
                'target_type' => 'branch_transfer',
                'target_id' => $northTransferId,
                'created_at' => '2026-01-01 10:00:00',
                'read_at' => null,
            ],
            [
                'user_id' => 1,
                'notification_type' => 'transfer_requested',
                'title' => 'South transfer',
                'message' => 'South branch update',
                'target_type' => 'branch_transfer',
                'target_id' => $southTransferId,
                'created_at' => '2026-01-01 11:00:00',
                'read_at' => null,
            ],
        ]);

        $service = new BranchTransferService($this->database);
        $northFeed = $service->notificationsForUserInBranch(1, 1);
        $southFeed = $service->notificationsForUserInBranch(1, 2);

        $this->assertSame([$northTransferId], array_map('intval', array_column($northFeed['notifications'], 'target_id')));
        $this->assertSame(1, $northFeed['unread_count']);
        $this->assertSame([$southTransferId], array_map('intval', array_column($southFeed['notifications'], 'target_id')));
        $this->assertSame(1, $southFeed['unread_count']);
    }

    public function testOnlyOwnerOrAdminCanMarkTransferReadyForDelivery(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 12);
        $transferId = $this->request($sourceId, 5);
        $service = new BranchTransferService($this->database);
        $service->approve($transferId, 'owner', 7);

        try {
            $service->markReadyForDelivery($transferId, 'staff', 8);
            $this->fail('Staff cannot mark a transfer ready for delivery.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Owner or Admin', $exception->getMessage());
        }

        $this->assertSame('packing', $this->database->table('branch_transfers')->where('id', $transferId)->get()->getRowArray()['status']);
        $this->assertSame(0, $this->database->table('user_notifications')->countAllResults());
    }

    public function testRepeatedSubmissionTokenDoesNotCreateAnotherRequest(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 12);
        $service = new BranchTransferService($this->database);
        $transfer = [
            'source_branch_id' => 1,
            'destination_branch_id' => 2,
            'inventory_item_id' => $sourceId,
            'quantity' => 5,
            'submission_token' => str_repeat('a', 64),
        ];
        $service->request($transfer, 7, 'requester');

        try {
            $service->request($transfer, 7, 'requester');
            $this->fail('A repeated submission token should not create another request.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('already submitted', strtolower($exception->getMessage()));
        }

        $this->assertSame(1, $this->database->table('branch_transfers')->countAllResults());
        $this->assertSame(12, (int) $this->product($sourceId)['quantity']);
    }

    public function testRequestManyCreatesPendingRequestsWithoutMovingInventory(): void
    {
        $firstSourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 12);
        $secondSourceId = $this->addProduct(1, 'LOT-2', '2028-06-01', 8);
        $service = new BranchTransferService($this->database);

        $transferIds = $service->requestMany([
            [
                'source_branch_id' => 1,
                'destination_branch_id' => 2,
                'inventory_item_id' => $firstSourceId,
                'quantity' => 5,
                'submission_token' => str_repeat('e', 64),
            ],
            [
                'source_branch_id' => 1,
                'destination_branch_id' => 2,
                'inventory_item_id' => $secondSourceId,
                'quantity' => 3,
                'submission_token' => str_repeat('f', 64),
            ],
        ], 7, 'requester');

        $this->assertCount(2, $transferIds);
        $this->assertSame(2, $this->database->table('branch_transfers')->countAllResults());
        $this->assertSame(2, $this->database->table('audit_logs')->where('event_type', 'branch_transfer.requested')->countAllResults());
        $this->assertSame(12, (int) $this->product($firstSourceId)['quantity']);
        $this->assertSame(8, (int) $this->product($secondSourceId)['quantity']);
    }

    public function testRequestManyRollsBackEveryRequestWhenOneBatchLacksStock(): void
    {
        $firstSourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 12);
        $secondSourceId = $this->addProduct(1, 'LOT-2', '2028-06-01', 3);

        try {
            (new BranchTransferService($this->database))->requestMany([
                [
                    'source_branch_id' => 1,
                    'destination_branch_id' => 2,
                    'inventory_item_id' => $firstSourceId,
                    'quantity' => 5,
                    'submission_token' => str_repeat('1', 64),
                ],
                [
                    'source_branch_id' => 1,
                    'destination_branch_id' => 2,
                    'inventory_item_id' => $secondSourceId,
                    'quantity' => 4,
                    'submission_token' => str_repeat('2', 64),
                ],
            ], 7, 'requester');
            $this->fail('The failed item should roll back all transfer requests.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('enough stock', strtolower($exception->getMessage()));
        }

        $this->assertSame(0, $this->database->table('branch_transfers')->countAllResults());
        $this->assertSame(0, $this->database->table('audit_logs')->countAllResults());
        $this->assertSame(12, (int) $this->product($firstSourceId)['quantity']);
        $this->assertSame(3, (int) $this->product($secondSourceId)['quantity']);
    }

    public function testRequestManyChecksCombinedQuantityForRepeatedBatch(): void
    {
        $sourceId = $this->addProduct(1, 'LOT-1', '2027-06-01', 12);

        try {
            (new BranchTransferService($this->database))->requestMany([
                [
                    'source_branch_id' => 1,
                    'destination_branch_id' => 2,
                    'inventory_item_id' => $sourceId,
                    'quantity' => 7,
                    'submission_token' => str_repeat('3', 64),
                ],
                [
                    'source_branch_id' => 1,
                    'destination_branch_id' => 2,
                    'inventory_item_id' => $sourceId,
                    'quantity' => 7,
                    'submission_token' => str_repeat('4', 64),
                ],
            ], 7, 'requester');
            $this->fail('Repeated batches must be checked against their combined requested quantity.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('enough stock', strtolower($exception->getMessage()));
        }

        $this->assertSame(0, $this->database->table('branch_transfers')->countAllResults());
        $this->assertSame(12, (int) $this->product($sourceId)['quantity']);
    }

    private function addBranch(int $id, string $name): void
    {
        $this->database->table('branches')->insert([
            'id' => $id,
            'name' => $name,
            'created_at' => '2026-01-01 00:00:00',
        ]);
    }

    private function addProduct(int $branchId, string $batch, string $expiry, int $quantity): int
    {
        $this->database->table('inventory_items')->insert([
            'branch_id' => $branchId,
            'generics_name' => 'Paracetamol',
            'brand_name' => 'Example Brand',
            'category' => 'Branded',
            'image_path' => null,
            'image_suppressed' => 0,
            'manufactured_by' => 'Example Pharma',
            'strength_dosage' => '500 mg tablet',
            'expiry' => $expiry,
            'batch_number' => $batch,
            'supplier' => 'Original Supplier',
            'quantity' => $quantity,
            'cost_price' => '2.00',
            'srp' => '5.00',
            'created_at' => '2026-01-01 00:00:00',
            'archived_at' => null,
        ]);

        return (int) $this->database->insertID();
    }

    private function product(int $id): array
    {
        return $this->database->table('inventory_items')->where('id', $id)->get()->getRowArray();
    }

    private function request(int $sourceItemId, int $quantity): int
    {
        return (new BranchTransferService($this->database))->request([
            'source_branch_id' => 1,
            'destination_branch_id' => 2,
            'inventory_item_id' => $sourceItemId,
            'quantity' => $quantity,
            'submission_token' => bin2hex(random_bytes(32)),
        ], 7, 'requester');
    }

    private function requestToExternalRecipient(int $sourceItemId, int $quantity, string $recipientName): int
    {
        return (new BranchTransferService($this->database))->request([
            'source_branch_id' => 1,
            'destination_branch_id' => null,
            'other_recipient_name' => $recipientName,
            'inventory_item_id' => $sourceItemId,
            'quantity' => $quantity,
            'submission_token' => bin2hex(random_bytes(32)),
        ], 7, 'requester');
    }

    private function movement(int $id): array
    {
        return $this->database->table('inventory_transactions')->where('id', $id)->get()->getRowArray();
    }
}
