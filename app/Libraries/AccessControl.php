<?php

namespace App\Libraries;

use App\Models\BranchModel;
use App\Models\UserModel;

class AccessControl
{
    public function canManageInventory(array $user): bool
    {
        return in_array($user['role'], ['owner', 'admin'], true);
    }

    public function canAddInventory(array $user): bool
    {
        return in_array($user['role'], ['owner', 'admin', 'staff'], true);
    }

    public function canRecordStockMovements(array $user): bool
    {
        return in_array($user['role'], ['owner', 'admin'], true);
    }

    public function canRecordSales(array $user): bool
    {
        return in_array($user['role'], ['owner', 'admin', 'staff'], true);
    }

    public function canManageUsers(array $user): bool
    {
        return $user['role'] === 'owner';
    }

    public function dashboardPath(string $role): string
    {
        return match ($role) {
            'owner' => '/owner',
            'admin' => '/admin',
            'purchaser' => '/purchaser',
            'staff' => '/staff',
            default => '/',
        };
    }

    public function currentUser(): ?array
    {
        $userId = session()->get('user_id');
        if ($userId === null) {
            return null;
        }

        $user = (new UserModel())
            ->where('id', $userId)
            ->where('is_active', 1)
            ->first();

        if ($user === null) {
            session()->destroy();

            return null;
        }

        session()->set('user_role', $user['role']);

        return $user;
    }

    /**
     * @return list<int>
     */
    public function branchIds(array $user): array
    {
        if (in_array($user['role'], ['owner', 'purchaser'], true)) {
            return array_map(
                'intval',
                array_column((new BranchModel())->select('id')->findAll(), 'id')
            );
        }

        $rows = db_connect()->table('user_branch_assignments')
            ->select('branch_id')
            ->where('user_id', $user['id'])
            ->get()
            ->getResultArray();
        $branchIds = array_map('intval', array_column($rows, 'branch_id'));

        if ($branchIds === [] && ! empty($user['branch_id'])) {
            $branchIds[] = (int) $user['branch_id'];
        }

        return array_values(array_unique($branchIds));
    }

    public function canAccessBranch(array $user, int $branchId): bool
    {
        return $user['role'] === 'owner' || in_array($branchId, $this->branchIds($user), true);
    }

    public function currentBranchId(array $user): ?int
    {
        $branchId = (int) session()->get('branch_id');
        if ($branchId > 0 && $this->canAccessBranch($user, $branchId)) {
            return $branchId;
        }

        $branchIds = $this->branchIds($user);
        if ($branchIds === []) {
            return null;
        }

        session()->set('branch_id', $branchIds[0]);

        return $branchIds[0];
    }

    public function log(string $eventType, ?string $targetType = null, ?int $targetId = null, array $details = []): void
    {
        $detailsJson = $details === [] ? null : json_encode($details, JSON_THROW_ON_ERROR);
        $inserted = db_connect()->table('audit_logs')->insert([
            'actor_id'   => session()->get('user_id'),
            'event_type' => $eventType,
            'target_type' => $targetType,
            'target_id'  => $targetId,
            'details'    => $detailsJson,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if ($inserted === false) {
            log_message('error', 'Could not record audit event {event}.', ['event' => $eventType]);
        }
    }
}
