<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use RuntimeException;

class BeginningBalanceService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function record(int $branchId, int $staffId, string $businessDate, string $balance): void
    {
        try {
            $inserted = $this->db->table('beginning_balances')->insert([
                'branch_id' => $branchId,
                'business_date' => $businessDate,
                'staff_id' => $staffId,
                'beginning_balance' => $balance,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (DatabaseException $exception) {
            if ($this->existsForBranchAndDate($branchId, $businessDate)) {
                throw new DuplicateBeginningBalanceException(
                    'A beginning balance has already been saved for this branch today.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        if ($inserted === false) {
            if ($this->existsForBranchAndDate($branchId, $businessDate)) {
                throw new DuplicateBeginningBalanceException('A beginning balance has already been saved for this branch today.');
            }

            throw new RuntimeException('The beginning balance could not be saved.');
        }
    }

    private function existsForBranchAndDate(int $branchId, string $businessDate): bool
    {
        return $this->db->table('beginning_balances')
            ->where('branch_id', $branchId)
            ->where('business_date', $businessDate)
            ->countAllResults() > 0;
    }
}
