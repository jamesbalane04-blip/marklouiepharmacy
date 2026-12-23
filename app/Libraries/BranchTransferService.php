<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

class BranchTransferService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function notificationsForUserInBranch(int $userId, int $branchId): array
    {
        $notificationTypes = ['transfer_requested', 'transfer_approved', 'transfer_marked_ready'];
        $notifications = $this->db->table('user_notifications AS n')
            ->select('n.id, n.notification_type, n.title, n.message, n.target_id, n.created_at, n.read_at')
            ->join('branch_transfers AS t', 't.id = n.target_id')
            ->where('n.user_id', $userId)
            ->where('n.target_type', 'branch_transfer')
            ->where('t.source_branch_id', $branchId)
            ->whereIn('n.notification_type', $notificationTypes)
            ->orderBy('n.created_at', 'DESC')
            ->orderBy('n.id', 'DESC')
            ->get(20)
            ->getResultArray();
        $unreadCount = $this->db->table('user_notifications AS n')
            ->join('branch_transfers AS t', 't.id = n.target_id')
            ->where('n.user_id', $userId)
            ->where('n.target_type', 'branch_transfer')
            ->where('t.source_branch_id', $branchId)
            ->whereIn('n.notification_type', $notificationTypes)
            ->where('n.read_at', null)
            ->countAllResults();

        return [
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
        ];
    }

    public function requestMany(array $transfers, int $requesterId, string $preparedBy): array
    {
        if ($transfers === []) {
            throw new RuntimeException('Add at least one product before recording the transfer.');
        }

        $this->db->transBegin();

        try {
            $transferIds = [];
            $requestedByItem = [];
            foreach ($transfers as $transfer) {
                if (! is_array($transfer)) {
                    throw new RuntimeException('The transfer list contains an invalid product.');
                }

                $sourceBranchId = (int) ($transfer['source_branch_id'] ?? 0);
                $inventoryItemId = (int) ($transfer['inventory_item_id'] ?? 0);
                $quantity = (int) ($transfer['quantity'] ?? 0);
                $itemKey = $sourceBranchId . ':' . $inventoryItemId;
                $requestedByItem[$itemKey] = ($requestedByItem[$itemKey] ?? 0) + $quantity;
                $source = $this->lockRow(
                    $this->db->table('inventory_items')
                        ->where('id', $inventoryItemId)
                        ->where('branch_id', $sourceBranchId)
                        ->where('archived_at', null)
                );
                if ($source === null || (int) $source['quantity'] < $requestedByItem[$itemKey]) {
                    throw new RuntimeException('The selected batch no longer has enough stock for this transfer.');
                }

                $transferIds[] = $this->request($transfer, $requesterId, $preparedBy);
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('The transfer list could not be recorded.');
            }

            $this->db->transCommit();

            return $transferIds;
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function request(array $transfer, int $requesterId, string $preparedBy): int
    {
        $sourceBranchId = (int) ($transfer['source_branch_id'] ?? 0);
        $rawDestinationBranchId = $transfer['destination_branch_id'] ?? null;
        $destinationBranchId = $rawDestinationBranchId === null ? null : (int) $rawDestinationBranchId;
        $otherRecipientName = trim((string) ($transfer['other_recipient_name'] ?? ''));
        $isOtherRecipient = $destinationBranchId === null;
        $inventoryItemId = (int) ($transfer['inventory_item_id'] ?? 0);
        $quantity = (int) ($transfer['quantity'] ?? 0);
        $submissionToken = (string) ($transfer['submission_token'] ?? '');

        if (
            $sourceBranchId < 1
            || ($isOtherRecipient && $otherRecipientName === '')
            || (! $isOtherRecipient && ($destinationBranchId < 1 || $sourceBranchId === $destinationBranchId))
            || $inventoryItemId < 1
            || $quantity < 1
            || $quantity > 4294967295
            || $requesterId < 1
            || trim($preparedBy) === ''
            || preg_match('/\A[a-f0-9]{64}\z/', $submissionToken) !== 1
        ) {
            throw new RuntimeException('Enter a valid source, destination, product, quantity, and transfer form token.');
        }

        $this->db->transBegin();

        try {
            if ($this->db->table('branch_transfers')->where('submission_token', $submissionToken)->countAllResults() > 0) {
                throw new RuntimeException('This transfer request was already submitted.');
            }

            $sourceBranch = $this->db->table('branches')->where('id', $sourceBranchId)->get()->getRowArray();
            $destinationBranch = $isOtherRecipient
                ? null
                : $this->db->table('branches')->where('id', $destinationBranchId)->get()->getRowArray();
            if ($sourceBranch === null || (! $isOtherRecipient && $destinationBranch === null)) {
                throw new RuntimeException('Select an available source and destination for this transfer.');
            }

            $source = $this->lockRow(
                $this->db->table('inventory_items')
                    ->where('id', $inventoryItemId)
                    ->where('branch_id', $sourceBranchId)
                    ->where('archived_at', null)
            );
            if ($source === null || (int) $source['quantity'] < $quantity) {
                throw new RuntimeException('The selected batch no longer has enough stock for this transfer.');
            }

            $now = date('Y-m-d H:i:s');
            $inserted = $this->db->table('branch_transfers')->insert([
                'transfer_date' => date('Y-m-d'),
                'source_branch_id' => $sourceBranchId,
                'destination_branch_id' => $destinationBranchId,
                'inventory_item_id' => $inventoryItemId,
                'destination_inventory_item_id' => null,
                'quantity' => $quantity,
                'prepared_by' => trim($preparedBy),
                'requested_by' => $requesterId,
                'status' => 'pending',
                'checked_by' => null,
                'checked_at' => null,
                'decision_note' => null,
                'submission_token' => $submissionToken,
                'created_at' => $now,
                'updated_at' => $now,
                'recipient_type' => $isOtherRecipient ? 'other' : 'branch',
                'released_to' => $isOtherRecipient ? $otherRecipientName : $destinationBranch['name'],
                'reason' => null,
                'owner_approved_by' => null,
                'owner_approved_at' => null,
                'admin_approved_by' => null,
                'admin_approved_at' => null,
            ]);
            if ($inserted === false) {
                throw new RuntimeException('The transfer request could not be saved.');
            }
            $transferId = (int) $this->db->insertID();
            if ($transferId < 1) {
                throw new RuntimeException('The transfer request could not be saved.');
            }

            $this->insertAudit($requesterId, 'branch_transfer.requested', $transferId, [
                'source_branch_id' => $sourceBranchId,
                'destination_branch_id' => $destinationBranchId,
                'destination_branch_name' => $isOtherRecipient ? $otherRecipientName : $destinationBranch['name'],
                'inventory_item_id' => $inventoryItemId,
                'quantity' => $quantity,
                'batch_number' => $source['batch_number'],
                'expiry' => $source['expiry'],
            ]);
            $this->notifyTransferStatus(
                $transferId,
                [
                    'source_branch_id' => $sourceBranchId,
                    'released_to' => $isOtherRecipient ? $otherRecipientName : $destinationBranch['name'],
                    'inventory_item_id' => $inventoryItemId,
                    'quantity' => $quantity,
                ],
                $now,
                'transfer_requested',
                'New transfer request',
                'is awaiting approval'
            );
            $this->assertTransactionSucceeded('The transfer request could not be recorded.');
            $this->db->transCommit();

            return $transferId;
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function approve(int $transferId, string $role, int $approverId): array
    {
        if (! in_array($role, ['owner', 'admin'], true) || $transferId < 1 || $approverId < 1) {
            throw new RuntimeException('Only an Owner or Admin can approve a transfer.');
        }

        $this->db->transBegin();

        try {
            $transfer = $this->lockedTransfer($transferId);
            if ($transfer === null || $transfer['status'] !== 'pending') {
                throw new RuntimeException('This transfer is no longer waiting for approval.');
            }

            $now = date('Y-m-d H:i:s');
            $alreadyApproved = $transfer['owner_approved_by'] !== null || $transfer['admin_approved_by'] !== null;
            if (! $alreadyApproved) {
                $approvalColumn = $role . '_approved_by';
                $approvalTimeColumn = $role . '_approved_at';
                $updated = $this->db->table('branch_transfers')
                    ->where('id', $transferId)
                    ->where('status', 'pending')
                    ->where($approvalColumn, null)
                    ->update([
                        $approvalColumn => $approverId,
                        $approvalTimeColumn => $now,
                        'updated_at' => $now,
                    ]);
                if ($updated === false || $this->db->affectedRows() !== 1) {
                    throw new RuntimeException('The approval was already recorded or this transfer is no longer pending.');
                }

                $eventType = 'branch_transfer.' . $role . '_approved';
                $this->insertAudit($approverId, $eventType, $transferId, ['role' => $role]);

                $transfer = $this->db->table('branch_transfers')->where('id', $transferId)->get()->getRowArray();
                if ($transfer === null) {
                    throw new RuntimeException('The transfer request could not be loaded after approval.');
                }
            }
            $source = $this->lockRow(
                $this->db->table('inventory_items')
                    ->where('id', (int) $transfer['inventory_item_id'])
                    ->where('branch_id', (int) $transfer['source_branch_id'])
                    ->where('archived_at', null)
            );
            if ($source === null || (int) $source['quantity'] < (int) $transfer['quantity']) {
                throw new RuntimeException('There is not enough stock in the selected batch to approve this transfer.');
            }
            if (
                $this->db->table('branches')
                    ->where('id', (int) $transfer['source_branch_id'])
                    ->countAllResults() === 0
            ) {
                throw new RuntimeException('A transfer branch is no longer available.');
            }
            if ($transfer['recipient_type'] !== 'other') {
                $destinationBranchId = (int) ($transfer['destination_branch_id'] ?? 0);
                if (
                    $destinationBranchId < 1
                    || $this->db->table('branches')->where('id', $destinationBranchId)->countAllResults() === 0
                ) {
                    throw new RuntimeException('A transfer branch is no longer available.');
                }
            }

            $updated = $this->db->table('branch_transfers')
                ->where('id', $transferId)
                ->where('status', 'pending')
                ->update([
                    'destination_inventory_item_id' => null,
                    'status' => 'packing',
                    'checked_by' => $approverId,
                    'checked_at' => $now,
                    'decision_note' => 'Approved by ' . ucfirst($role) . '.',
                    'updated_at' => $now,
                ]);
            if ($updated === false || $this->db->affectedRows() !== 1) {
                throw new RuntimeException('The transfer could not be finalized.');
            }

            $this->insertAudit($approverId, 'branch_transfer.approved', $transferId, [
                'source_branch_id' => (int) $transfer['source_branch_id'],
                'destination_branch_id' => $transfer['destination_branch_id'] === null
                    ? null
                    : (int) $transfer['destination_branch_id'],
                'inventory_item_id' => (int) $transfer['inventory_item_id'],
                'destination_inventory_item_id' => null,
                'quantity' => (int) $transfer['quantity'],
            ]);
            $this->notifyTransferStatus(
                $transferId,
                $transfer,
                $now,
                'transfer_approved',
                'Transfer approved',
                'was approved and is ready for packing'
            );
            $this->assertTransactionSucceeded('The approved transfer could not be recorded.');
            $this->db->transCommit();

            return ['status' => 'packing', 'completed' => true];
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function markReadyForDelivery(int $transferId, string $role, int $actorId): void
    {
        if (! in_array($role, ['owner', 'admin'], true) || $transferId < 1 || $actorId < 1) {
            throw new RuntimeException('Only an Owner or Admin can mark a transfer ready for delivery.');
        }

        $this->db->transBegin();

        try {
            $transfer = $this->lockedTransfer($transferId);
            if ($transfer === null || $transfer['status'] !== 'packing') {
                throw new RuntimeException('Only a transfer being packed can be marked ready for delivery.');
            }

            $now = date('Y-m-d H:i:s');
            $updated = $this->db->table('branch_transfers')
                ->where('id', $transferId)
                ->where('status', 'packing')
                ->update([
                    'status' => 'approved',
                    'ready_for_delivery_by' => $actorId,
                    'ready_for_delivery_at' => $now,
                    'updated_at' => $now,
                ]);
            if ($updated === false || $this->db->affectedRows() !== 1) {
                throw new RuntimeException('This transfer is no longer being packed.');
            }

            $this->insertAudit($actorId, 'branch_transfer.ready_for_delivery', $transferId, [
                'source_branch_id' => (int) $transfer['source_branch_id'],
                'destination_branch_id' => $transfer['destination_branch_id'] === null
                    ? null
                    : (int) $transfer['destination_branch_id'],
                'recipient' => $transfer['released_to'],
                'inventory_item_id' => (int) $transfer['inventory_item_id'],
                'quantity' => (int) $transfer['quantity'],
            ]);
            $this->notifyTransferStatus(
                $transferId,
                $transfer,
                $now,
                'transfer_marked_ready',
                'Transfer ready for delivery',
                'is ready for delivery'
            );
            $this->assertTransactionSucceeded('The transfer could not be marked ready for delivery.');
            $this->db->transCommit();
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function markDelivered(int $transferId, string $role, int $deliveredBy): void
    {
        if (! in_array($role, ['owner', 'admin'], true) || $transferId < 1 || $deliveredBy < 1) {
            throw new RuntimeException('Only an Owner or Admin can mark a transfer as delivered.');
        }

        $this->db->transBegin();

        try {
            $transfer = $this->lockedTransfer($transferId);
            if ($transfer === null || $transfer['status'] !== 'approved') {
                throw new RuntimeException('Only a transfer ready for delivery can be marked delivered.');
            }

            $this->deductSourceInventory($transfer, $deliveredBy);

            $now = date('Y-m-d H:i:s');
            $updated = $this->db->table('branch_transfers')
                ->where('id', $transferId)
                ->where('status', 'approved')
                ->update([
                    'status' => 'delivered',
                    'delivered_by' => $deliveredBy,
                    'delivered_at' => $now,
                    'updated_at' => $now,
                ]);
            if ($updated === false || $this->db->affectedRows() !== 1) {
                throw new RuntimeException('This transfer is no longer ready for delivery.');
            }

            $this->insertAudit($deliveredBy, 'branch_transfer.delivered', $transferId, [
                'source_branch_id' => (int) $transfer['source_branch_id'],
                'destination_branch_id' => $transfer['destination_branch_id'] === null
                    ? null
                    : (int) $transfer['destination_branch_id'],
                'recipient' => $transfer['released_to'],
                'quantity' => (int) $transfer['quantity'],
            ]);
            $this->assertTransactionSucceeded('The delivery status could not be recorded.');
            $this->db->transCommit();
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function reject(int $transferId, string $role, int $approverId): void
    {
        if (! in_array($role, ['owner', 'admin'], true) || $transferId < 1 || $approverId < 1) {
            throw new RuntimeException('Only an Owner or Admin can reject a transfer.');
        }

        $this->db->transBegin();

        try {
            $transfer = $this->lockedTransfer($transferId);
            if ($transfer === null || $transfer['status'] !== 'pending') {
                throw new RuntimeException('This transfer is no longer waiting for a decision.');
            }

            $now = date('Y-m-d H:i:s');
            $updated = $this->db->table('branch_transfers')
                ->where('id', $transferId)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'checked_by' => $approverId,
                    'checked_at' => $now,
                    'decision_note' => 'Rejected by ' . ucfirst($role) . '.',
                    'updated_at' => $now,
                ]);
            if ($updated === false || $this->db->affectedRows() !== 1) {
                throw new RuntimeException('This transfer was already decided.');
            }

            $this->insertAudit($approverId, 'branch_transfer.rejected', $transferId, [
                'role' => $role,
                'source_branch_id' => (int) $transfer['source_branch_id'],
                'destination_branch_id' => $transfer['destination_branch_id'] === null
                    ? null
                    : (int) $transfer['destination_branch_id'],
                'destination_branch_name' => $transfer['released_to'],
                'quantity' => (int) $transfer['quantity'],
            ]);
            $this->assertTransactionSucceeded('The rejected transfer could not be recorded.');
            $this->db->transCommit();
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function deductSourceInventory(array $transfer, int $actorId): void
    {
        $quantity = (int) $transfer['quantity'];
        $source = $this->lockRow(
            $this->db->table('inventory_items')
                ->where('id', (int) $transfer['inventory_item_id'])
                ->where('branch_id', (int) $transfer['source_branch_id'])
                ->where('archived_at', null)
        );
        if ($source === null || (int) $source['quantity'] < $quantity) {
            throw new RuntimeException('There is not enough stock in the selected batch to complete this transfer.');
        }

        $sourceBranch = $this->db->table('branches')
            ->where('id', (int) $transfer['source_branch_id'])
            ->get()
            ->getRowArray();
        if ($sourceBranch === null) {
            throw new RuntimeException('A transfer branch is no longer available.');
        }

        $destinationName = trim((string) ($transfer['released_to'] ?? ''));
        if ($transfer['recipient_type'] === 'other') {
            if ($destinationName === '') {
                throw new RuntimeException('Enter the name of the external branch or recipient.');
            }
        } else {
            $destinationBranchId = (int) ($transfer['destination_branch_id'] ?? 0);
            $destinationBranch = $this->db->table('branches')
                ->where('id', $destinationBranchId)
                ->get()
                ->getRowArray();
            if ($destinationBranchId < 1 || $destinationBranch === null) {
                throw new RuntimeException('A transfer branch is no longer available.');
            }
            $destinationName = (string) $destinationBranch['name'];
        }

        $sourceUpdate = $this->db->query(
            'UPDATE `inventory_items` SET `quantity` = `quantity` - ? WHERE `id` = ? AND `branch_id` = ? AND `archived_at` IS NULL AND `quantity` >= ?',
            [$quantity, (int) $source['id'], (int) $transfer['source_branch_id'], $quantity]
        );
        if ($sourceUpdate === false || $this->db->affectedRows() !== 1) {
            throw new RuntimeException('There is not enough stock in the selected batch to complete this transfer.');
        }

        $now = date('Y-m-d H:i:s');
        $transferLabel = 'Transfer #' . (int) $transfer['id'];
        $inserted = $this->db->table('inventory_transactions')->insert([
            'inventory_item_id' => (int) $source['id'],
            'branch_id' => (int) $transfer['source_branch_id'],
            'actor_id' => $actorId,
            'movement_type' => 'out',
            'quantity' => $quantity,
            'notes' => $transferLabel . ' to ' . $destinationName,
            'cost_price' => null,
            'supplier_source' => null,
            'received_at' => null,
            'reference_number' => $transferLabel,
            'batch_number' => $source['batch_number'],
            'expiry' => $source['expiry'],
            'submission_token' => null,
            'movement_date' => $transfer['transfer_date'],
            'stock_out_request_id' => (int) $transfer['id'],
            'created_at' => $now,
        ]);
        if ($inserted === false) {
            throw new RuntimeException('The inventory movement history could not be recorded.');
        }
    }

    private function lockedTransfer(int $transferId): ?array
    {
        return $this->lockRow($this->db->table('branch_transfers')->where('id', $transferId));
    }

    private function notifyTransferStatus(
        int $transferId,
        array $transfer,
        string $createdAt,
        string $notificationType,
        string $title,
        string $statusMessage
    ): void
    {
        $sourceBranchId = (int) $transfer['source_branch_id'];
        $ownerIds = array_map(
            'intval',
            array_column(
                $this->db->table('users')
                    ->select('id')
                    ->where('role', 'owner')
                    ->where('is_active', 1)
                    ->get()
                    ->getResultArray(),
                'id'
            )
        );
        $assignedAdminIds = array_map(
            'intval',
            array_column(
                $this->db->table('user_branch_assignments')
                    ->select('user_id')
                    ->where('branch_id', $sourceBranchId)
                    ->get()
                    ->getResultArray(),
                'user_id'
            )
        );

        $adminsQuery = $this->db->table('users')
            ->select('id')
            ->where('role', 'admin')
            ->where('is_active', 1)
            ->groupStart()
            ->where('branch_id', $sourceBranchId);
        if ($assignedAdminIds !== []) {
            $adminsQuery->orWhereIn('id', $assignedAdminIds);
        }
        $adminIds = array_map(
            'intval',
            array_column($adminsQuery->groupEnd()->get()->getResultArray(), 'id')
        );

        $sourceBranch = $this->db->table('branches')
            ->select('name')
            ->where('id', $sourceBranchId)
            ->get()
            ->getRowArray();
        $product = $this->db->table('inventory_items')
            ->select('brand_name, generics_name, strength_dosage, batch_number')
            ->where('id', (int) $transfer['inventory_item_id'])
            ->get()
            ->getRowArray();
        $productName = trim((string) ($product['brand_name'] ?? ''));
        if ($productName === '') {
            $productName = trim((string) ($product['generics_name'] ?? 'Product'));
        }
        if (trim((string) ($product['strength_dosage'] ?? '')) !== '') {
            $productName .= ' — ' . trim((string) $product['strength_dosage']);
        }
        $batchNumber = trim((string) ($product['batch_number'] ?? ''));
        $sourceName = (string) ($sourceBranch['name'] ?? 'source branch');
        $destinationName = trim((string) ($transfer['released_to'] ?? 'recipient'));
        $message = sprintf(
            'Transfer #%d: %s, batch %s, quantity %d from %s to %s %s.',
            $transferId,
            $productName,
            $batchNumber === '' ? 'not set' : $batchNumber,
            (int) $transfer['quantity'],
            $sourceName,
            $destinationName === '' ? 'recipient' : $destinationName,
            $statusMessage
        );
        $message = substr($message, 0, 255);

        foreach (array_unique(array_merge($ownerIds, $adminIds)) as $userId) {
            $inserted = $this->db->table('user_notifications')->insert([
                'user_id' => $userId,
                'notification_type' => $notificationType,
                'title' => $title,
                'message' => $message,
                'target_type' => 'branch_transfer',
                'target_id' => $transferId,
                'created_at' => $createdAt,
                'read_at' => null,
            ]);
            if ($inserted === false) {
                throw new RuntimeException('The transfer notification could not be saved.');
            }
        }
    }

    private function lockRow($query): ?array
    {
        $sql = $query->getCompiledSelect();
        if (strtolower($this->db->DBDriver) === 'mysqli') {
            $sql .= ' FOR UPDATE';
        }

        return $this->db->query($sql)->getRowArray();
    }

    private function insertAudit(int $actorId, string $eventType, int $transferId, array $details): void
    {
        $inserted = $this->db->table('audit_logs')->insert([
            'actor_id' => $actorId,
            'event_type' => $eventType,
            'target_type' => 'branch_transfer',
            'target_id' => $transferId,
            'details' => json_encode($details, JSON_THROW_ON_ERROR),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        if ($inserted === false) {
            throw new RuntimeException('The transfer activity could not be recorded.');
        }
    }

    private function assertTransactionSucceeded(string $message): void
    {
        if ($this->db->transStatus() === false) {
            throw new RuntimeException($message);
        }
    }
}
