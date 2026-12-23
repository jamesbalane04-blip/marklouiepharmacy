<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class OwnerSalesManagementService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function summary(?int $branchId, string $fromDate, string $toDate): array
    {
        [$startUtc, $endUtc] = $this->utcBounds($fromDate, $toDate);
        $query = $this->db->table('sale_transactions AS st')
            ->select(
                "COUNT(*) AS transaction_count,
                COALESCE(SUM(st.total_amount), 0) AS total_sales,
                COALESCE(SUM(CASE WHEN st.payment_status = 'paid' THEN st.cash_applied ELSE 0 END), 0) AS cash_sales,
                COALESCE(SUM(CASE WHEN st.payment_status = 'paid' THEN st.gcash_applied ELSE 0 END), 0) AS gcash_collections,
                COALESCE(SUM(CASE WHEN st.payment_status = 'legacy' THEN st.total_amount ELSE 0 END), 0) AS unclassified_legacy_sales,
                COALESCE(SUM(st.discount_amount), 0) AS discounts",
                false
            )
            ->whereIn('st.payment_status', ['paid', 'legacy'])
            ->where('st.created_at >=', $startUtc)
            ->where('st.created_at <', $endUtc);
        if ($branchId !== null) {
            $query->where('st.branch_id', $branchId);
        }

        $row = $query->get()->getRowArray() ?? [];
        $gcashCents = $this->toCents($row['gcash_collections'] ?? 0);

        $inventoryQuery = $this->db->table('inventory_items AS i')
            ->select(
                'COALESCE(SUM(i.quantity * i.cost_price), 0) AS total_cost, '
                . 'COALESCE(SUM(i.quantity * i.srp), 0) AS total_srp',
                false
            )
            ->where('i.archived_at', null);
        if ($branchId !== null) {
            $inventoryQuery->where('i.branch_id', $branchId);
        }
        $inventoryTotals = $inventoryQuery->get()->getRowArray() ?? [];
        $totalCostCents = $this->toCents($inventoryTotals['total_cost'] ?? 0);
        $totalSrpCents = $this->toCents($inventoryTotals['total_srp'] ?? 0);

        return [
            'transaction_count' => (int) ($row['transaction_count'] ?? 0),
            'total_sales' => $this->formatCents($this->toCents($row['total_sales'] ?? 0)),
            'cash_sales' => $this->formatCents($this->toCents($row['cash_sales'] ?? 0)),
            'gcash_collections' => $this->formatCents($gcashCents),
            'gcash_refunds' => '0.00',
            'net_gcash_collections' => $this->formatCents($gcashCents),
            'unclassified_legacy_sales' => $this->formatCents($this->toCents($row['unclassified_legacy_sales'] ?? 0)),
            'total_cost' => $this->formatCents($totalCostCents),
            'total_srp' => $this->formatCents($totalSrpCents),
            'potential_profit' => $this->formatCents($totalSrpCents - $totalCostCents),
            'discounts' => $this->formatCents($this->toCents($row['discounts'] ?? 0)),
        ];
    }

    public function transactions(
        ?int $branchId,
        string $fromDate,
        string $toDate,
        array $filters = [],
        int $limit = 50,
        int $offset = 0
    ): array {
        $query = $this->transactionQuery($branchId, $fromDate, $toDate, $filters)
            ->select(
                "st.id, st.transaction_number, st.branch_id, st.actor_id, st.subtotal_amount,
                st.discount_amount, st.discount_type, st.discount_name, st.discount_id_number, st.total_amount,
                st.payment_method, st.payment_status, st.cash_rendered, st.gcash_rendered, st.gcash_reference_number,
                st.cash_applied, st.gcash_applied, st.total_payment, st.change_amount, st.created_at,
                b.name AS branch_name,
                COALESCE(NULLIF(TRIM(u.first_name), ''), u.username, 'Deleted account') AS staff_name",
                false
            )
            ->join('branches AS b', 'b.id = st.branch_id')
            ->join('users AS u', 'u.id = st.actor_id', 'left')
            ->orderBy('st.created_at', 'DESC')
            ->orderBy('st.id', 'DESC');

        $result = $limit > 0
            ? $query->get($limit, max(0, $offset))
            : $query->get();

        return $result->getResultArray();
    }

    public function discountRecords(?int $branchId, string $fromDate, string $toDate): array
    {
        [$startUtc, $endUtc] = $this->utcBounds($fromDate, $toDate);
        $query = $this->db->table('sale_transactions AS st')
            ->select(
                "st.id, st.transaction_number, st.created_at, st.discount_type, st.discount_name, st.discount_id_number,
                st.subtotal_amount, st.discount_amount, st.total_amount,
                b.name AS branch_name,
                COALESCE(NULLIF(TRIM(u.first_name), ''), u.username, 'Deleted account') AS staff_name",
                false
            )
            ->join('branches AS b', 'b.id = st.branch_id')
            ->join('users AS u', 'u.id = st.actor_id', 'left')
            ->where('st.payment_status', 'paid')
            ->where('st.discount_amount >', 0)
            ->where('st.created_at >=', $startUtc)
            ->where('st.created_at <', $endUtc);
        if ($branchId !== null) {
            $query->where('st.branch_id', $branchId);
        }

        $records = $query
            ->orderBy('st.created_at', 'DESC')
            ->orderBy('st.id', 'DESC')
            ->get()
            ->getResultArray();
        if ($records === []) {
            return [];
        }

        $transactionIds = array_map(static fn (array $record): int => (int) $record['id'], $records);
        $discountRows = $this->db->table('sale_transaction_discounts')
            ->whereIn('transaction_id', $transactionIds)
            ->orderBy('transaction_id', 'ASC')
            ->orderBy('discount_order', 'ASC')
            ->get()
            ->getResultArray();
        $discountsByTransaction = [];
        foreach ($discountRows as $discountRow) {
            $discountsByTransaction[(int) $discountRow['transaction_id']][] = [
                'label' => (string) $discountRow['label'],
                'method' => (string) $discountRow['discount_method'],
                'value' => (string) $discountRow['discount_value'],
                'amount' => (string) $discountRow['discount_amount'],
            ];
        }
        foreach ($records as &$record) {
            $record['discounts'] = $discountsByTransaction[(int) $record['id']] ?? [];
        }
        unset($record);

        return $records;
    }

    public function salesByCategory(?int $branchId): array
    {
        $categoryAmounts = ['Generics' => 0, 'Branded' => 0, 'Galenicals' => 0, 'Grocery' => 0];
        $query = $this->db->table('sales AS s')
            ->select('i.category, SUM(s.total_amount) AS sales_amount')
            ->join('inventory_items AS i', 'i.id = s.inventory_item_id')
            ->groupBy('i.category');
        if ($branchId !== null) {
            $query->where('s.branch_id', $branchId);
        }

        foreach ($query->get()->getResultArray() as $row) {
            $categoryValue = strtolower(trim((string) ($row['category'] ?? '')));
            $category = match ($categoryValue) {
                'generic', 'generics' => 'Generics',
                'branded' => 'Branded',
                'galenicals' => 'Galenicals',
                'grocery' => 'Grocery',
                default => null,
            };
            if ($category === null) {
                continue;
            }

            $categoryAmounts[$category] += $this->toCents($row['sales_amount'] ?? 0);
        }

        $salesTotalCents = array_sum($categoryAmounts);
        $categories = [];
        foreach ($categoryAmounts as $category => $amountCents) {
            $categories[] = [
                'category' => $category,
                'amount' => $this->formatCents($amountCents),
                'percentage' => $salesTotalCents > 0 ? ($amountCents / $salesTotalCents) * 100 : 0,
            ];
        }

        return [
            'categories' => $categories,
            'total' => $this->formatCents($salesTotalCents),
        ];
    }

    public function inventoryValueByCategory(?int $branchId): array
    {
        $categoryValues = [
            'Generics' => ['quantity' => 0, 'cost' => 0, 'srp' => 0],
            'Branded' => ['quantity' => 0, 'cost' => 0, 'srp' => 0],
            'Galenicals' => ['quantity' => 0, 'cost' => 0, 'srp' => 0],
            'Grocery' => ['quantity' => 0, 'cost' => 0, 'srp' => 0],
        ];
        $query = $this->db->table('inventory_items AS i')
            ->select(
                'i.category, SUM(i.quantity) AS quantity_in_stock, '
                    . 'SUM(i.quantity * i.cost_price) AS inventory_cost, '
                    . 'SUM(i.quantity * i.srp) AS inventory_srp',
                false
            )
            ->where('i.archived_at', null)
            ->groupBy('i.category');
        if ($branchId !== null) {
            $query->where('i.branch_id', $branchId);
        }

        foreach ($query->get()->getResultArray() as $row) {
            $categoryValue = strtolower(trim((string) ($row['category'] ?? '')));
            $category = match ($categoryValue) {
                'generic', 'generics' => 'Generics',
                'branded' => 'Branded',
                'galenicals' => 'Galenicals',
                'grocery' => 'Grocery',
                default => null,
            };
            if ($category === null) {
                continue;
            }

            $categoryValues[$category]['quantity'] += (int) ($row['quantity_in_stock'] ?? 0);
            $categoryValues[$category]['cost'] += $this->toCents($row['inventory_cost'] ?? 0);
            $categoryValues[$category]['srp'] += $this->toCents($row['inventory_srp'] ?? 0);
        }

        $categories = [];
        foreach ($categoryValues as $category => $values) {
            $categories[] = [
                'category' => $category,
                'quantity_in_stock' => $values['quantity'],
                'cost_amount' => $this->formatCents($values['cost']),
                'srp_amount' => $this->formatCents($values['srp']),
                'profit_amount' => $this->formatCents($values['srp'] - $values['cost']),
            ];
        }

        return ['categories' => $categories];
    }

    public function transactionCount(?int $branchId, string $fromDate, string $toDate, array $filters = []): int
    {
        $row = $this->transactionQuery($branchId, $fromDate, $toDate, $filters)
            ->select('COUNT(st.id) AS total', false)
            ->get()
            ->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    public function staffOptions(?int $branchId = null): array
    {
        $query = $this->db->table('sale_transactions AS st')
            ->select(
                "st.actor_id, COALESCE(NULLIF(TRIM(u.first_name), ''), u.username, 'Deleted account') AS staff_name",
                false
            )
            ->join('users AS u', 'u.id = st.actor_id', 'left')
            ->where('st.actor_id IS NOT NULL', null, false)
            ->groupBy(['st.actor_id', 'u.first_name', 'u.username'])
            ->orderBy('staff_name', 'ASC');
        if ($branchId !== null) {
            $query->where('st.branch_id', $branchId);
        }

        return $query->get()
            ->getResultArray();
    }

    public function bestSellingProducts(?int $branchId, string $fromDate, string $toDate, int $limit = 20): array
    {
        [$startUtc, $endUtc] = $this->utcBounds($fromDate, $toDate);
        $query = $this->db->table('sales AS s')
            ->select(
                'i.generics_name, i.brand_name, i.strength_dosage, SUM(s.quantity) AS quantity_sold, SUM(s.total_amount) AS sales_amount',
                false
            )
            ->join('sale_transactions AS st', 'st.id = s.transaction_id')
            ->join('inventory_items AS i', 'i.id = s.inventory_item_id')
            ->whereIn('st.payment_status', ['paid', 'legacy'])
            ->where('st.created_at >=', $startUtc)
            ->where('st.created_at <', $endUtc);
        if ($branchId !== null) {
            $query->where('st.branch_id', $branchId);
        }

        return $query
            ->groupBy(['i.generics_name', 'i.brand_name', 'i.strength_dosage'])
            ->orderBy('quantity_sold', 'DESC')
            ->orderBy('i.generics_name', 'ASC')
            ->get(max(1, $limit))
            ->getResultArray();
    }

    public function staffBreakdown(?int $branchId, string $fromDate, string $toDate): array
    {
        [$startUtc, $endUtc] = $this->utcBounds($fromDate, $toDate);
        $query = $this->db->table('sale_transactions AS st')
            ->select(
                "st.actor_id,
                COALESCE(NULLIF(TRIM(u.first_name), ''), u.username, 'Deleted account') AS staff_name,
                COUNT(st.id) AS transaction_count,
                SUM(st.total_amount) AS total_sales,
                SUM(CASE WHEN st.payment_status = 'paid' THEN st.cash_applied ELSE 0 END) AS cash_sales,
                SUM(CASE WHEN st.payment_status = 'paid' THEN st.gcash_applied ELSE 0 END) AS gcash_sales",
                false
            )
            ->join('users AS u', 'u.id = st.actor_id', 'left')
            ->whereIn('st.payment_status', ['paid', 'legacy'])
            ->where('st.created_at >=', $startUtc)
            ->where('st.created_at <', $endUtc);
        if ($branchId !== null) {
            $query->where('st.branch_id', $branchId);
        }

        return $query
            ->groupBy(['st.actor_id', 'u.first_name', 'u.username'])
            ->orderBy('total_sales', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function cashSummary(array $branches, string $businessDate): array
    {
        if ($branches === []) {
            return [];
        }
        [$startUtc, $endUtc] = $this->utcBounds($businessDate, $businessDate);
        $branchIds = array_map(static fn (array $branch): int => (int) $branch['id'], $branches);

        $openingRows = $this->db->table('beginning_balances')
            ->where('business_date', $businessDate)
            ->whereIn('branch_id', $branchIds)
            ->get()
            ->getResultArray();
        $openingByBranch = [];
        foreach ($openingRows as $row) {
            $openingByBranch[(int) $row['branch_id']] = $row['beginning_balance'];
        }

        $salesRows = $this->db->table('sale_transactions')
            ->select('branch_id, COALESCE(SUM(cash_applied), 0) AS cash_sales, COALESCE(SUM(gcash_applied), 0) AS gcash_sales', false)
            ->where('payment_status', 'paid')
            ->where('created_at >=', $startUtc)
            ->where('created_at <', $endUtc)
            ->whereIn('branch_id', $branchIds)
            ->groupBy('branch_id')
            ->get()
            ->getResultArray();
        $salesByBranch = [];
        foreach ($salesRows as $row) {
            $salesByBranch[(int) $row['branch_id']] = $row;
        }

        $reconciliationRows = $this->db->table('daily_cash_reconciliations AS r')
            ->select('r.*, u.first_name AS recorder_first_name, u.username AS recorder_username')
            ->join('users AS u', 'u.id = r.recorded_by', 'left')
            ->where('r.business_date', $businessDate)
            ->whereIn('r.branch_id', $branchIds)
            ->orderBy('r.id', 'DESC')
            ->get()
            ->getResultArray();
        $latestByBranch = [];
        foreach ($reconciliationRows as $row) {
            $branchKey = (int) $row['branch_id'];
            $latestByBranch[$branchKey] ??= $row;
        }

        $result = [];
        foreach ($branches as $branch) {
            $id = (int) $branch['id'];
            $openingExists = array_key_exists($id, $openingByBranch);
            $openingCents = $openingExists ? $this->toCents($openingByBranch[$id]) : 0;
            $branchSales = $salesByBranch[$id] ?? [];
            $cashSalesCents = $this->toCents($branchSales['cash_sales'] ?? 0);
            $gcashCents = $this->toCents($branchSales['gcash_sales'] ?? 0);
            $expensesCents = 0;
            $refundsCents = 0;
            $expectedCents = $openingCents + $cashSalesCents - $expensesCents - $refundsCents;
            $result[] = [
                'branch_id' => $id,
                'branch_name' => (string) $branch['name'],
                'has_beginning_balance' => $openingExists,
                'beginning_balance' => $this->formatCents($openingCents),
                'cash_sales' => $this->formatCents($cashSalesCents),
                'cash_expenses' => $this->formatCents($expensesCents),
                'cash_refunds' => $this->formatCents($refundsCents),
                'expected_cash' => $openingExists ? $this->formatCents($expectedCents) : null,
                'gcash_collections' => $this->formatCents($gcashCents),
                'last_reconciliation' => $latestByBranch[$id] ?? null,
            ];
        }

        return $result;
    }

    public function cashHistory(?int $branchId, string $fromDate, string $toDate, int $limit = 100): array
    {
        $this->utcBounds($fromDate, $toDate);
        $query = $this->db->table('daily_cash_reconciliations AS r')
            ->select('r.*, b.name AS branch_name, u.first_name AS recorder_first_name, u.username AS recorder_username')
            ->join('branches AS b', 'b.id = r.branch_id')
            ->join('users AS u', 'u.id = r.recorded_by', 'left')
            ->where('r.business_date >=', $fromDate)
            ->where('r.business_date <=', $toDate)
            ->orderBy('r.reconciled_at', 'DESC')
            ->orderBy('r.id', 'DESC');
        if ($branchId !== null) {
            $query->where('r.branch_id', $branchId);
        }

        return $query->get(max(1, $limit))->getResultArray();
    }

    public function recordCashReconciliation(int $branchId, int $actorId, string $businessDate, string $actualCash): array
    {
        if ($branchId < 1 || $actorId < 1 || ! $this->isBusinessDate($businessDate)) {
            throw new InvalidArgumentException('The cash reconciliation details are invalid.');
        }
        if (! preg_match('/\A\d{1,10}(?:\.\d{1,2})?\z/', $actualCash)) {
            throw new InvalidArgumentException('Enter an actual cash count of zero or greater with up to two decimal places.');
        }

        $actualCents = $this->toCents($actualCash);
        $this->db->transBegin();

        try {
            $openingQuery = $this->db->table('beginning_balances')
                ->where('branch_id', $branchId)
                ->where('business_date', $businessDate);
            if (strtolower($this->db->DBDriver) === 'mysqli') {
                $openingQuery->orderBy('id', 'ASC');
            }
            $opening = $openingQuery->get()->getRowArray();
            if ($opening === null) {
                throw new RuntimeException('Record the beginning balance for this branch and date before reconciling cash.');
            }

            [$startUtc, $endUtc] = $this->utcBounds($businessDate, $businessDate);
            $sales = $this->db->table('sale_transactions')
                ->select('COALESCE(SUM(cash_applied), 0) AS cash_sales', false)
                ->where('branch_id', $branchId)
                ->where('payment_status', 'paid')
                ->where('created_at >=', $startUtc)
                ->where('created_at <', $endUtc)
                ->get()
                ->getRowArray();

            $openingCents = $this->toCents($opening['beginning_balance']);
            $cashSalesCents = $this->toCents($sales['cash_sales'] ?? 0);
            $expectedCents = $openingCents + $cashSalesCents;
            $varianceCents = $actualCents - $expectedCents;
            $reconciledAt = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))
                ->setTimezone(new DateTimeZone('UTC'))
                ->format('Y-m-d H:i:s');

            $inserted = $this->db->table('daily_cash_reconciliations')->insert([
                'branch_id' => $branchId,
                'business_date' => $businessDate,
                'beginning_balance' => $this->formatCents($openingCents),
                'cash_sales' => $this->formatCents($cashSalesCents),
                'cash_expenses' => '0.00',
                'cash_refunds' => '0.00',
                'expected_cash' => $this->formatCents($expectedCents),
                'actual_cash_counted' => $this->formatCents($actualCents),
                'cash_variance' => $this->formatCents($varianceCents),
                'recorded_by' => $actorId,
                'reconciled_at' => $reconciledAt,
            ]);
            if ($inserted === false) {
                throw new RuntimeException('The cash reconciliation could not be saved.');
            }

            $reconciliationId = (int) $this->db->insertID();
            $auditInserted = $this->db->table('audit_logs')->insert([
                'actor_id' => $actorId,
                'event_type' => 'cash.reconciled',
                'target_type' => 'daily_cash_reconciliation',
                'target_id' => $reconciliationId,
                'details' => json_encode([
                    'branch_id' => $branchId,
                    'business_date' => $businessDate,
                    'expected_cash' => $this->formatCents($expectedCents),
                    'actual_cash_counted' => $this->formatCents($actualCents),
                    'cash_variance' => $this->formatCents($varianceCents),
                ], JSON_THROW_ON_ERROR),
                'created_at' => $reconciledAt,
            ]);
            if ($auditInserted === false || $this->db->transStatus() === false) {
                throw new RuntimeException('The cash reconciliation could not be audited.');
            }
            if (! $this->db->transCommit()) {
                throw new RuntimeException('The cash reconciliation could not be committed.');
            }

            return [
                'id' => $reconciliationId,
                'expected_cash' => $this->formatCents($expectedCents),
                'actual_cash_counted' => $this->formatCents($actualCents),
                'cash_variance' => $this->formatCents($varianceCents),
                'status' => $varianceCents === 0 ? 'balanced' : ($varianceCents < 0 ? 'short' : 'over'),
            ];
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function allTransactions(?int $branchId, string $fromDate, string $toDate): array
    {
        return $this->transactions($branchId, $fromDate, $toDate, [], 0);
    }

    private function transactionQuery(?int $branchId, string $fromDate, string $toDate, array $filters): BaseBuilder
    {
        [$startUtc, $endUtc] = $this->utcBounds($fromDate, $toDate);
        $query = $this->db->table('sale_transactions AS st')
            ->whereIn('st.payment_status', ['paid', 'legacy'])
            ->where('st.created_at >=', $startUtc)
            ->where('st.created_at <', $endUtc);
        if ($branchId !== null) {
            $query->where('st.branch_id', $branchId);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->like('st.transaction_number', $search);
        }
        $paymentMethod = (string) ($filters['payment_method'] ?? '');
        if (in_array($paymentMethod, ['cash', 'gcash', 'split', 'legacy'], true)) {
            $query->where('st.payment_method', $paymentMethod);
        }
        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, ['paid', 'legacy'], true)) {
            $query->where('st.payment_status', $status);
        }
        $staffId = filter_var($filters['staff_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($staffId !== false) {
            $query->where('st.actor_id', $staffId);
        }

        return $query;
    }

    private function utcBounds(string $fromDate, string $toDate): array
    {
        if (! $this->isBusinessDate($fromDate) || ! $this->isBusinessDate($toDate) || $fromDate > $toDate) {
            throw new InvalidArgumentException('The selected date range is invalid.');
        }

        $manila = new DateTimeZone('Asia/Manila');
        $utc = new DateTimeZone('UTC');
        $start = new DateTimeImmutable($fromDate . ' 00:00:00', $manila);
        $end = (new DateTimeImmutable($toDate . ' 00:00:00', $manila))->modify('+1 day');

        return [
            $start->setTimezone($utc)->format('Y-m-d H:i:s'),
            $end->setTimezone($utc)->format('Y-m-d H:i:s'),
        ];
    }

    private function isBusinessDate(string $date): bool
    {
        if (! preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date)) {
            return false;
        }
        [$year, $month, $day] = array_map('intval', explode('-', $date));

        return checkdate($month, $day, $year);
    }

    private function toCents(mixed $amount): int
    {
        $value = trim((string) ($amount ?? '0'));
        if (preg_match('/\A(-?)(\d+)(?:\.(\d{1,2}))?\z/', $value, $matches)) {
            $cents = ((int) $matches[2] * 100) + (int) str_pad($matches[3] ?? '', 2, '0');

            return ($matches[1] ?? '') === '-' ? -$cents : $cents;
        }

        return (int) round((float) $value * 100);
    }

    private function formatCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign . intdiv($absolute, 100) . '.' . str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
