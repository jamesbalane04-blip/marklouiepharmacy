<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

class SalesService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function runningSalesTotal(int $branchId, string $businessDate, string $beginningBalance = '0.00'): string
    {
        if ($branchId < 1) {
            throw new \InvalidArgumentException('The branch or business date is invalid.');
        }
        $beginningCents = $this->amountToCents($beginningBalance);
        [$startUtc, $endUtc] = $this->businessDateUtcBounds($businessDate);

        $row = $this->db->table('sale_transactions')
            ->select('COALESCE(SUM(total_amount), 0) AS running_sales_total', false)
            ->where('branch_id', $branchId)
            ->whereIn('payment_status', ['paid', 'legacy'])
            ->where('created_at >=', $startUtc)
            ->where('created_at <', $endUtc)
            ->get()
            ->getRowArray();

        $salesCents = $this->amountToCents((string) ($row['running_sales_total'] ?? '0.00'));
        if ($salesCents > PHP_INT_MAX - $beginningCents) {
            throw new \RuntimeException('The running sales total exceeds the allowed amount.');
        }

        return $this->formatCents($beginningCents + $salesCents);
    }

    /**
     * @return array{total: string, transactions: array<int, array{transaction_number: ?string, gcash_reference_number: ?string, gcash_applied: string, created_at: string}>}
     */
    public function gcashReceived(int $branchId, string $businessDate): array
    {
        if ($branchId < 1) {
            throw new \InvalidArgumentException('The branch or business date is invalid.');
        }
        [$startUtc, $endUtc] = $this->businessDateUtcBounds($businessDate);
        $rows = $this->db->table('sale_transactions')
            ->select('transaction_number, gcash_reference_number, gcash_applied, created_at')
            ->where('branch_id', $branchId)
            ->where('payment_status', 'paid')
            ->where('gcash_applied >', 0)
            ->where('created_at >=', $startUtc)
            ->where('created_at <', $endUtc)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $totalCents = 0;
        $transactions = [];
        foreach ($rows as $row) {
            $amountCents = $this->amountToCents((string) $row['gcash_applied']);
            if ($amountCents > PHP_INT_MAX - $totalCents) {
                throw new \RuntimeException('The GCash total exceeds the allowed amount.');
            }
            $totalCents += $amountCents;
            $transactions[] = [
                'transaction_number' => $row['transaction_number'],
                'gcash_reference_number' => $row['gcash_reference_number'],
                'gcash_applied' => $this->formatCents($amountCents),
                'created_at' => (string) $row['created_at'],
            ];
        }

        return [
            'total' => $this->formatCents($totalCents),
            'transactions' => $transactions,
        ];
    }

    /**
     * @return array<int, array{
     *     transaction_id: int,
     *     transaction_number: ?string,
     *     created_at: string,
     *     payment_method: string,
     *     payment_status: string,
     *     gcash_reference_number: ?string,
     *     staff_first_name: ?string,
     *     staff_username: ?string,
     *     items: array<int, array{
     *         generics_name: string,
     *         brand_name: ?string,
     *         strength_dosage: string,
     *         batch_number: string,
     *         quantity: int,
     *         unit_price: string,
     *         total_amount: string
     *     }>
     * }>
     */
    public function transactionsForBusinessDate(int $branchId, string $businessDate, ?int $actorId = null): array
    {
        if ($branchId < 1 || ($actorId !== null && $actorId < 1)) {
            throw new \InvalidArgumentException('The branch, actor, or business date is invalid.');
        }

        [$startUtc, $endUtc] = $this->businessDateUtcBounds($businessDate);
        $transactionIdsQuery = $this->db->table('sale_transactions AS st')
            ->select('st.id')
            ->join('sales AS s', 's.transaction_id = st.id')
            ->where('st.branch_id', $branchId)
            ->where('st.created_at >=', $startUtc)
            ->where('st.created_at <', $endUtc);
        if ($actorId !== null) {
            $transactionIdsQuery->where('s.actor_id', $actorId);
        }

        $transactionIds = array_map(
            'intval',
            array_column(
                $transactionIdsQuery
                    ->groupBy('st.id')
                    ->orderBy('st.created_at', 'DESC')
                    ->orderBy('st.id', 'DESC')
                    ->get(100)
                    ->getResultArray(),
                'id'
            )
        );
        if ($transactionIds === []) {
            return [];
        }

        $transactions = [];
        $transactionRows = $this->db->table('sale_transactions AS st')
            ->select(
                'st.id AS transaction_id, st.transaction_number, st.created_at, st.payment_method, '
                    . 'st.payment_status, st.gcash_reference_number, u.first_name AS staff_first_name, '
                    . 'u.username AS staff_username'
            )
            ->join('users AS u', 'u.id = st.actor_id', 'left')
            ->whereIn('st.id', $transactionIds)
            ->orderBy('st.created_at', 'DESC')
            ->orderBy('st.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($transactionRows as $transaction) {
            $transactionId = (int) $transaction['transaction_id'];
            $transactions[$transactionId] = [
                'transaction_id' => $transactionId,
                'transaction_number' => $transaction['transaction_number'],
                'created_at' => (string) $transaction['created_at'],
                'payment_method' => (string) $transaction['payment_method'],
                'payment_status' => (string) $transaction['payment_status'],
                'gcash_reference_number' => $transaction['gcash_reference_number'],
                'staff_first_name' => $transaction['staff_first_name'],
                'staff_username' => $transaction['staff_username'],
                'items' => [],
            ];
        }

        $itemRows = $this->db->table('sales AS s')
            ->select(
                's.transaction_id, s.quantity, s.unit_price, s.total_amount, i.generics_name, '
                    . 'i.brand_name, i.strength_dosage, i.batch_number'
            )
            ->join('inventory_items AS i', 'i.id = s.inventory_item_id')
            ->whereIn('s.transaction_id', $transactionIds)
            ->where('s.branch_id', $branchId)
            ->orderBy('s.id', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($itemRows as $item) {
            $transactionId = (int) $item['transaction_id'];
            if (! isset($transactions[$transactionId])) {
                continue;
            }

            $transactions[$transactionId]['items'][] = [
                'generics_name' => (string) $item['generics_name'],
                'brand_name' => $item['brand_name'],
                'strength_dosage' => (string) $item['strength_dosage'],
                'batch_number' => (string) $item['batch_number'],
                'quantity' => (int) $item['quantity'],
                'unit_price' => (string) $item['unit_price'],
                'total_amount' => (string) $item['total_amount'],
            ];
        }

        return array_values($transactions);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function businessDateUtcBounds(string $businessDate): array
    {
        if (! preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $businessDate)) {
            throw new \InvalidArgumentException('The branch or business date is invalid.');
        }

        [$year, $month, $day] = array_map('intval', explode('-', $businessDate));
        if (! checkdate($month, $day, $year)) {
            throw new \InvalidArgumentException('The branch or business date is invalid.');
        }

        $manila = new \DateTimeZone('Asia/Manila');
        $utc = new \DateTimeZone('UTC');
        $startUtc = (new \DateTimeImmutable($businessDate . ' 00:00:00', $manila))
            ->setTimezone($utc)
            ->format('Y-m-d H:i:s');
        $endUtc = (new \DateTimeImmutable($businessDate . ' 00:00:00', $manila))
            ->modify('+1 day')
            ->setTimezone($utc)
            ->format('Y-m-d H:i:s');

        return [$startUtc, $endUtc];
    }

    /**
     * @param array<int, array{inventory_item_id: int, quantity: int}> $items
     * @param array{method?: mixed, cash_rendered?: mixed, gcash_rendered?: mixed, gcash_reference_number?: mixed, discount_type?: mixed, discount_name?: mixed, discount_id_number?: mixed, discounts?: mixed} $payment
     */
    public function record(int $branchId, int $actorId, array $items, string $submissionToken, array $payment): array
    {
        if ($branchId < 1 || $actorId < 1 || ! preg_match('/\A[a-f0-9]{64}\z/', $submissionToken)) {
            throw new SaleException('The sale submission is invalid. Please try again.');
        }

        $quantities = $this->normalizeItems($items);
        $tender = $this->normalizePayment($payment);
        $discount = $this->normalizeDiscount($payment);
        $discountRows = $discount['type'] === 'none'
            ? []
            : $this->normalizeDiscountRows($payment['discounts'] ?? []);
        $itemIds = array_keys($quantities);
        sort($itemIds, SORT_NUMERIC);
        $businessNow = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Manila'));
        $businessDate = $businessNow->format('Y-m-d');
        $createdAt = $businessNow->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            if ($this->transactionExists($submissionToken)) {
                throw new DuplicateSaleTransactionException('This sale was already submitted.');
            }

            $placeholders = implode(', ', array_fill(0, count($itemIds), '?'));
            $lockSql = 'SELECT `id`, `generics_name`, `brand_name`, `strength_dosage`, `batch_number`, `quantity`, `srp`, `expiry` '
                . 'FROM `inventory_items` WHERE `id` IN (' . $placeholders . ') AND `branch_id` = ? AND `archived_at` IS NULL '
                . 'ORDER BY `id`';
            if (strtolower($this->db->DBDriver) === 'mysqli') {
                $lockSql .= ' FOR UPDATE';
            }
            $inventoryItems = $this->db->query($lockSql, array_merge($itemIds, [$branchId]))->getResultArray();
            if (count($inventoryItems) !== count($itemIds)) {
                throw new SaleException('One or more selected products are no longer available in this branch.');
            }

            $itemsById = [];
            foreach ($inventoryItems as $item) {
                $itemsById[(int) $item['id']] = $item;
            }

            $lines = [];
            $totalCents = 0;
            foreach ($itemIds as $itemId) {
                $item = $itemsById[$itemId];
                $quantity = $quantities[$itemId];
                if ($item['expiry'] !== null && (string) $item['expiry'] <= $businessDate) {
                    throw new SaleException('Expired items cannot be sold.');
                }
                if ((int) $item['quantity'] < $quantity) {
                    $productName = trim((string) ($item['generics_name'] ?? ''));
                    if ($productName === '' || strcasecmp($productName, 'none') === 0) {
                        $productName = trim((string) ($item['brand_name'] ?? '')) ?: 'Product';
                    }
                    throw new SaleException(
                        'There is not enough stock for ' . $productName . ' — ' . $item['strength_dosage'] . '.'
                    );
                }

                $unitPriceCents = (int) round((float) $item['srp'] * 100);
                if ($unitPriceCents < 0 || ($unitPriceCents > 0 && $quantity > intdiv(PHP_INT_MAX - $totalCents, $unitPriceCents))) {
                    throw new SaleException('The transaction total exceeds the allowed amount.');
                }
                $lineCents = $unitPriceCents * $quantity;
                $totalCents += $lineCents;
                $lines[] = [
                    'inventory_item_id' => $itemId,
                    'quantity' => $quantity,
                    'unit_price' => $this->formatCents($unitPriceCents),
                    'subtotal' => $this->formatCents($lineCents),
                    'item' => $item,
                ];
            }

            [$discountRows, $discountCents] = $this->calculateDiscountRows($discountRows, $totalCents);
            $transactionTotalCents = $totalCents - $discountCents;
            $paymentDetails = $this->calculatePayment($tender, $transactionTotalCents);
            $transactionInserted = $this->db->table('sale_transactions')->insert([
                'transaction_number' => null,
                'submission_token' => $submissionToken,
                'branch_id' => $branchId,
                'actor_id' => $actorId,
                'subtotal_amount' => $this->formatCents($totalCents),
                'discount_amount' => $this->formatCents($discountCents),
                'discount_type' => $discount['type'],
                'discount_name' => $discount['name'],
                'discount_id_number' => $discount['id_number'],
                'total_amount' => $this->formatCents($transactionTotalCents),
                'payment_method' => $paymentDetails['payment_method'],
                'cash_rendered' => $paymentDetails['cash_rendered'],
                'gcash_rendered' => $paymentDetails['gcash_rendered'],
                'gcash_reference_number' => $tender['gcash_reference_number'],
                'cash_applied' => $paymentDetails['cash_applied'],
                'gcash_applied' => $paymentDetails['gcash_applied'],
                'total_payment' => $paymentDetails['total_payment'],
                'change_amount' => $paymentDetails['change_amount'],
                'payment_status' => 'paid',
                'created_at' => $createdAt,
            ]);
            if ($transactionInserted === false) {
                if ($this->transactionExists($submissionToken)) {
                    throw new DuplicateSaleTransactionException('This sale was already submitted.');
                }
                throw new RuntimeException('The sale transaction could not be recorded.');
            }
            $transactionId = (int) $this->db->insertID();
            $transactionNumber = 'POS-' . $businessNow->format('Ymd') . '-' . str_pad((string) $transactionId, 10, '0', STR_PAD_LEFT);
            if (! $this->db->table('sale_transactions')
                ->where('id', $transactionId)
                ->update(['transaction_number' => $transactionNumber])) {
                throw new RuntimeException('The sale transaction number could not be assigned.');
            }

            foreach ($discountRows as $index => $discountRow) {
                if (! $this->db->table('sale_transaction_discounts')->insert([
                    'transaction_id' => $transactionId,
                    'discount_order' => $index + 1,
                    'label' => $discountRow['label'],
                    'discount_method' => $discountRow['method'],
                    'discount_value' => $this->formatCents($discountRow['value_cents']),
                    'discount_amount' => $this->formatCents($discountRow['amount_cents']),
                    'created_at' => $createdAt,
                ])) {
                    throw new RuntimeException('A sale discount could not be recorded.');
                }
            }

            foreach ($lines as $line) {
                $item = $line['item'];
                $quantity = $line['quantity'];
                $updated = $this->db->query(
                    'UPDATE `inventory_items` SET `quantity` = `quantity` - ? WHERE `id` = ? AND `branch_id` = ? AND `quantity` >= ? AND (`expiry` IS NULL OR `expiry` > ?) AND `archived_at` IS NULL',
                    [$quantity, $line['inventory_item_id'], $branchId, $quantity, $businessDate]
                );
                if ($updated === false || $this->db->affectedRows() !== 1) {
                    throw new SaleException(
                        'The stock changed before the sale could be recorded. Please review the cart and try again.'
                    );
                }

                if (! $this->db->table('sales')->insert([
                    'transaction_id' => $transactionId,
                    'inventory_item_id' => $line['inventory_item_id'],
                    'branch_id' => $branchId,
                    'actor_id' => $actorId,
                    'quantity' => $quantity,
                    'unit_price' => $line['unit_price'],
                    'total_amount' => $line['subtotal'],
                    'created_at' => $createdAt,
                ])) {
                    throw new RuntimeException('A sale item could not be recorded.');
                }

                if (! $this->db->table('inventory_transactions')->insert([
                    'inventory_item_id' => $line['inventory_item_id'],
                    'branch_id' => $branchId,
                    'actor_id' => $actorId,
                    'movement_type' => 'out',
                    'quantity' => $quantity,
                    'notes' => 'Sale ' . $transactionNumber,
                    'created_at' => $createdAt,
                ])) {
                    throw new RuntimeException('The sale stock movement could not be recorded.');
                }
            }

            $auditInserted = $this->db->table('audit_logs')->insert([
                'actor_id' => $actorId,
                'event_type' => 'sale.recorded',
                'target_type' => 'sale_transaction',
                'target_id' => $transactionId,
                'details' => json_encode([
                    'transaction_number' => $transactionNumber,
                    'branch_id' => $branchId,
                    'subtotal_amount' => $this->formatCents($totalCents),
                    'discount_amount' => $this->formatCents($discountCents),
                    'discount_type' => $discount['type'],
                    'discounts' => array_map(
                        fn (array $row): array => [
                            'label' => $row['label'],
                            'method' => $row['method'],
                            'value' => $this->formatCents($row['value_cents']),
                            'amount' => $this->formatCents($row['amount_cents']),
                        ],
                        $discountRows
                    ),
                    'total_amount' => $this->formatCents($transactionTotalCents),
                    'payment' => $paymentDetails,
                    'items' => array_map(
                        static fn (array $line): array => [
                            'inventory_item_id' => $line['inventory_item_id'],
                            'quantity' => $line['quantity'],
                            'unit_price' => $line['unit_price'],
                            'subtotal' => $line['subtotal'],
                        ],
                        $lines
                    ),
                ], JSON_THROW_ON_ERROR),
                'created_at' => $createdAt,
            ]);
            if ($auditInserted === false || $this->db->transStatus() === false) {
                throw new RuntimeException('The sale could not be recorded.');
            }

            if (! $this->db->transCommit()) {
                throw new RuntimeException('The sale transaction could not be committed.');
            }

            return [
                'id' => $transactionId,
                'transaction_number' => $transactionNumber,
                'subtotal_amount' => $this->formatCents($totalCents),
                'discount_amount' => $this->formatCents($discountCents),
                'discount_type' => $discount['type'],
                'discount_name' => $discount['name'],
                'discount_id_number' => $discount['id_number'],
                'discounts' => array_map(
                    fn (array $row): array => [
                        'label' => $row['label'],
                        'method' => $row['method'],
                        'value' => $this->formatCents($row['value_cents']),
                        'amount' => $this->formatCents($row['amount_cents']),
                    ],
                    $discountRows
                ),
                'total_amount' => $this->formatCents($transactionTotalCents),
                'payment' => $paymentDetails,
                'items' => array_map(
                    static fn (array $line): array => [
                        'inventory_item_id' => $line['inventory_item_id'],
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'subtotal' => $line['subtotal'],
                    ],
                    $lines
                ),
            ];
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    /**
     * @param array<int, array{inventory_item_id: int|string, quantity: int|string}> $items
     * @return array<int, int>
     */
    private function normalizeItems(array $items): array
    {
        if ($items === []) {
            throw new SaleException('Add at least one product to the sale.');
        }

        $quantities = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                throw new SaleException('The selected sale items are invalid.');
            }

            $inventoryItemId = filter_var(
                $item['inventory_item_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            $quantity = filter_var(
                $item['quantity'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 4294967295]]
            );
            if ($inventoryItemId === false || $quantity === false) {
                throw new SaleException('Each product must have a valid ID and a positive whole-number quantity.');
            }
            if (isset($quantities[$inventoryItemId])) {
                if ($quantity > 4294967295 - $quantities[$inventoryItemId]) {
                    throw new SaleException('The requested quantity exceeds the allowed limit.');
                }
                $quantities[$inventoryItemId] += $quantity;
            } else {
                $quantities[$inventoryItemId] = $quantity;
            }
        }

        return $quantities;
    }

    private function transactionExists(string $submissionToken): bool
    {
        return $this->db->table('sale_transactions')
            ->where('submission_token', $submissionToken)
            ->countAllResults() > 0;
    }

    /**
     * @param array{method?: mixed, cash_rendered?: mixed, gcash_rendered?: mixed, gcash_reference_number?: mixed} $payment
     * @return array{method: string, cash_rendered: int, gcash_rendered: int, gcash_reference_number: ?string}
     */
    private function normalizePayment(array $payment): array
    {
        $method = $payment['method'] ?? null;
        if (! is_string($method) || ! in_array($method, ['cash', 'gcash', 'split'], true)) {
            throw new SaleException('Choose Cash, GCash, or Cash + GCash as the payment method.');
        }

        $cashRendered = 0;
        $gcashRendered = 0;
        if ($method === 'cash' || $method === 'split') {
            $cashRendered = $this->parsePaymentAmount($payment['cash_rendered'] ?? null, 'Cash rendered');
        }
        if ($method === 'gcash' || $method === 'split') {
            $gcashRendered = $this->parsePaymentAmount($payment['gcash_rendered'] ?? null, 'GCash rendered');
        }
        $gcashReferenceNumber = null;
        if ($method === 'gcash' || $method === 'split') {
            $reference = $payment['gcash_reference_number'] ?? null;
            if (
                ! is_string($reference)
                || trim($reference) === ''
                || strlen(trim($reference)) > 100
                || preg_match('/[\x00-\x1F\x7F]/', trim($reference))
            ) {
                throw new SaleException('Enter a valid GCash transaction reference number (up to 100 characters).');
            }
            $gcashReferenceNumber = trim($reference);
        }

        return [
            'method' => $method,
            'cash_rendered' => $cashRendered,
            'gcash_rendered' => $gcashRendered,
            'gcash_reference_number' => $gcashReferenceNumber,
        ];
    }

    /**
     * @param array{discount_type?: mixed, discount_name?: mixed, discount_id_number?: mixed} $discount
     * @return array{type: string, name: ?string, id_number: ?string}
     */
    private function normalizeDiscount(array $discount): array
    {
        $type = $discount['discount_type'] ?? 'none';
        if (! is_string($type) || ! in_array($type, ['none', 'pwd', 'senior_citizen', 'other'], true)) {
            throw new SaleException('Choose No ID, PWD ID, Senior Citizen ID, or Other.');
        }
        if ($type === 'none') {
            return ['type' => 'none', 'name' => null, 'id_number' => null];
        }
        if ($type === 'other') {
            return ['type' => 'other', 'name' => null, 'id_number' => null];
        }

        $name = $discount['discount_name'] ?? null;
        $idNumber = $discount['discount_id_number'] ?? null;
        if (! is_string($name) || ! is_string($idNumber)) {
            throw new SaleException('Enter the discount holder’s full name and ID number.');
        }

        $name = trim($name);
        $idNumber = trim($idNumber);
        if (! mb_check_encoding($name, 'UTF-8') || ! mb_check_encoding($idNumber, 'UTF-8')) {
            throw new SaleException('Enter a valid discount holder name and ID number.');
        }
        $nameLength = mb_strlen($name, 'UTF-8');
        $idLength = mb_strlen($idNumber, 'UTF-8');
        if (
            $name === ''
            || $nameLength > 120
            || preg_match('/[\x00-\x1F\x7F]/u', $name) === 1
            || $idNumber === ''
            || $idLength > 100
            || preg_match('/[\x00-\x1F\x7F]/u', $idNumber) === 1
        ) {
            throw new SaleException('Enter a valid discount holder name (up to 120 characters) and ID number (up to 100 characters).');
        }

        return ['type' => $type, 'name' => $name, 'id_number' => $idNumber];
    }

    /**
     * @return array<int, array{label: string, method: string, value_cents: int, amount_cents?: int}>
     */
    private function normalizeDiscountRows(mixed $discountRows): array
    {
        if ($discountRows === null || $discountRows === '') {
            return [];
        }
        if (! is_array($discountRows)) {
            throw new SaleException('The selected discount entries are invalid.');
        }
        if (count($discountRows) > 1) {
            throw new SaleException('Only one discount can be applied to a sale. Remove it before choosing another.');
        }

        $normalized = [];
        foreach (array_values($discountRows) as $discountRow) {
            if (! is_array($discountRow)) {
                throw new SaleException('The selected discount entries are invalid.');
            }

            $label = $discountRow['label'] ?? null;
            $method = $discountRow['method'] ?? null;
            $rawValue = $discountRow['value'] ?? null;
            if (
                ! is_string($label)
                || ! is_string($method)
                || ! is_string($rawValue)
                || $method !== 'percentage'
            ) {
                throw new SaleException('Enter a description and percentage for each discount.');
            }

            $label = trim($label);
            $rawValue = trim($rawValue);
            if (
                $label === ''
                || ! mb_check_encoding($label, 'UTF-8')
                || mb_strlen($label, 'UTF-8') > 120
                || preg_match('/[\x00-\x1F\x7F]/u', $label) === 1
                || ! preg_match('/\A\d{1,10}(?:\.\d{1,2})?\z/', $rawValue)
            ) {
                throw new SaleException('Enter a valid discount description and value.');
            }

            $valueCents = $this->amountToCents($rawValue);
            if ($valueCents < 1 || $valueCents > 10000) {
                throw new SaleException('A percentage discount must be greater than 0% and no more than 100%.');
            }

            $normalized[] = [
                'label' => $label,
                'method' => $method,
                'value_cents' => $valueCents,
            ];
        }

        return $normalized;
    }

    /**
     * @param array<int, array{label: string, method: string, value_cents: int, amount_cents?: int}> $discountRows
     * @return array{0: array<int, array{label: string, method: string, value_cents: int, amount_cents: int}>, 1: int}
     */
    private function calculateDiscountRows(array $discountRows, int $subtotalCents): array
    {
        $remainingCents = $subtotalCents;
        $totalDiscountCents = 0;
        foreach ($discountRows as &$discountRow) {
            $discountCents = $this->calculatePercentageDiscountCents(
                $remainingCents,
                $discountRow['value_cents']
            );

            $discountRow['amount_cents'] = $discountCents;
            $remainingCents -= $discountCents;
            $totalDiscountCents += $discountCents;
        }
        unset($discountRow);

        return [$discountRows, $totalDiscountCents];
    }

    private function calculatePercentageDiscountCents(int $amountCents, int $percentageCents): int
    {
        $wholeAmount = intdiv($amountCents, 10000);
        $remainder = $amountCents % 10000;
        $wholeDiscount = $wholeAmount * $percentageCents;
        $fractionalNumerator = $remainder * $percentageCents;
        $fractionalDiscount = intdiv($fractionalNumerator, 10000)
            + ($fractionalNumerator % 10000 >= 5000 ? 1 : 0);

        return min($amountCents, $wholeDiscount + $fractionalDiscount);
    }

    private function parsePaymentAmount(mixed $amount, string $label): int
    {
        if (! is_string($amount)) {
            throw new SaleException($label . ' must be a valid amount of ₱0.00 or more.');
        }

        $amount = trim($amount);
        if (! preg_match('/\A\d{1,16}(?:\.\d{1,2})?\z/', $amount)) {
            throw new SaleException($label . ' must be a valid amount of ₱0.00 or more, with up to 2 decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');
        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;
        $fraction = str_pad($fraction, 2, '0');
        $wholeAmount = (int) $whole;
        $fractionAmount = (int) $fraction;
        if ($wholeAmount > intdiv(PHP_INT_MAX - $fractionAmount, 100)) {
            throw new SaleException($label . ' exceeds the allowed amount.');
        }

        return $wholeAmount * 100 + $fractionAmount;
    }

    /**
     * @param array{method: string, cash_rendered: int, gcash_rendered: int} $tender
     * @return array{payment_method: string, cash_rendered: string, gcash_rendered: string, cash_applied: string, gcash_applied: string, total_payment: string, change_amount: string}
     */
    private function calculatePayment(array $tender, int $totalCents): array
    {
        if ($tender['cash_rendered'] > PHP_INT_MAX - $tender['gcash_rendered']) {
            throw new SaleException('The total payment exceeds the allowed amount.');
        }

        $totalPaymentCents = $tender['cash_rendered'] + $tender['gcash_rendered'];
        if ($totalPaymentCents < $totalCents) {
            throw new SaleException('The payment amount is less than the transaction total.');
        }

        $gcashAppliedCents = min($tender['gcash_rendered'], $totalCents);
        $cashAppliedCents = $totalCents - $gcashAppliedCents;
        if ($cashAppliedCents > $tender['cash_rendered']) {
            throw new SaleException('The payment amount is less than the transaction total.');
        }

        return [
            'payment_method' => $tender['method'],
            'cash_rendered' => $this->formatCents($tender['cash_rendered']),
            'gcash_rendered' => $this->formatCents($tender['gcash_rendered']),
            'cash_applied' => $this->formatCents($cashAppliedCents),
            'gcash_applied' => $this->formatCents($gcashAppliedCents),
            'total_payment' => $this->formatCents($totalPaymentCents),
            'change_amount' => $this->formatCents($tender['cash_rendered'] - $cashAppliedCents),
        ];
    }

    private function formatCents(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function amountToCents(string $amount): int
    {
        if (! preg_match('/\A\d{1,16}(?:\.\d{1,2})?\z/', $amount)) {
            throw new \InvalidArgumentException('A valid amount is required to calculate the running sales total.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');
        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;
        $fraction = str_pad($fraction, 2, '0');
        $wholeAmount = (int) $whole;
        $fractionAmount = (int) $fraction;
        if ($wholeAmount > intdiv(PHP_INT_MAX - $fractionAmount, 100)) {
            throw new \RuntimeException('The running sales total exceeds the allowed amount.');
        }

        return $wholeAmount * 100 + $fractionAmount;
    }
}
