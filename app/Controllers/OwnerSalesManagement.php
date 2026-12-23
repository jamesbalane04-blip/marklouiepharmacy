<?php

namespace App\Controllers;

use App\Libraries\AccessControl;
use App\Libraries\OwnerSalesManagementService;
use App\Libraries\SalesService;
use App\Models\BranchModel;
use DateTimeImmutable;
use DateTimeZone;
use Dompdf\Dompdf;
use Dompdf\Options;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;

class OwnerSalesManagement extends BaseController
{
    public function index()
    {
        $user = $this->salesManagementUser();
        if ($user === null) {
            return redirect()->to('/');
        }

        $access = new AccessControl();
        $isOwner = $user['role'] === 'owner';
        $branchModel = new BranchModel();
        $branchesQuery = $branchModel->orderBy('name', 'ASC');
        $branches = $isOwner
            ? $branchesQuery->findAll()
            : $branchesQuery->whereIn('id', $access->branchIds($user))->findAll();
        if ($branches === []) {
            return redirect()->to($access->dashboardPath($user['role']))
                ->with('error', 'No assigned branches are available for Sales Management.');
        }

        $businessDate = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
        $branchIds = array_map(static fn (array $branch): int => (int) $branch['id'], $branches);
        $beginningBalances = db_connect()->table('beginning_balances')
            ->whereIn('branch_id', $branchIds)
            ->where('business_date', $businessDate)
            ->get()
            ->getResultArray();
        $balancesByBranch = [];
        foreach ($beginningBalances as $balance) {
            $balancesByBranch[(int) $balance['branch_id']] = $balance;
        }

        $salesService = new SalesService();
        $branchSales = [];
        foreach ($branches as $branch) {
            $branchId = (int) $branch['id'];
            $beginningBalance = $balancesByBranch[$branchId]['beginning_balance'] ?? null;
            $branchSales[] = [
                'id' => $branchId,
                'name' => (string) $branch['name'],
                'beginning_balance' => $beginningBalance,
                'running_total' => $salesService->runningSalesTotal(
                    $branchId,
                    $businessDate,
                    $beginningBalance === null ? '0.00' : (string) $beginningBalance
                ),
            ];
        }

        return view('owner_sales_management', [
            'currentUser' => $user,
            'branchSales' => $branchSales,
            'businessDate' => $businessDate,
            'dashboardUrl' => site_url($access->dashboardPath($user['role'])),
            'error' => session()->getFlashdata('error'),
        ]);
    }

    public function reconcile()
    {
        $user = $this->salesManagementUser();
        if ($user === null) {
            return redirect()->to('/');
        }

        $branchId = filter_var($this->request->getPost('branch_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $businessDate = trim((string) $this->request->getPost('business_date'));
        $actualCash = trim((string) $this->request->getPost('actual_cash_counted'));
        $access = new AccessControl();

        if ($branchId === false || ! $access->canAccessBranch($user, $branchId)) {
            return redirect()->to('/sales-management')->with('error', 'Select a valid branch for reconciliation.');
        }

        try {
            $result = (new OwnerSalesManagementService())->recordCashReconciliation(
                $branchId,
                (int) $user['id'],
                $businessDate,
                $actualCash
            );
        } catch (InvalidArgumentException | RuntimeException $exception) {
            return redirect()->to('/sales-management?' . http_build_query([
                'branch_id' => $branchId,
                'cash_date' => $businessDate,
            ]))->with('error', $exception->getMessage())->withInput();
        }

        return redirect()->to('/sales-management?' . http_build_query([
            'branch_id' => $branchId,
            'cash_date' => $businessDate,
        ]))->with(
            'success',
            'Cash reconciliation recorded. Expected ' . $result['expected_cash']
                . ', counted ' . $result['actual_cash_counted']
                . ', variance ' . $result['cash_variance'] . '.'
        );
    }

    public function export(string $format)
    {
        $user = $this->salesManagementUser();
        if ($user === null) {
            return redirect()->to('/');
        }

        $format = strtolower($format);
        if (! in_array($format, ['xlsx', 'pdf'], true)) {
            return $this->response->setStatusCode(404);
        }

        $access = new AccessControl();
        $isOwner = $user['role'] === 'owner';
        $branchesQuery = (new BranchModel())->orderBy('name', 'ASC');
        $branches = $isOwner
            ? $branchesQuery->findAll()
            : $branchesQuery->whereIn('id', $access->branchIds($user))->findAll();
        try {
            $range = $this->resolveDateRange();
            $branchId = $this->resolveBranchId(
                $branches,
                $isOwner,
                $isOwner ? null : $access->currentBranchId($user)
            );
        } catch (InvalidArgumentException $exception) {
            return redirect()->to('/sales-management')->with('error', $exception->getMessage());
        }

        $service = new OwnerSalesManagementService();
        $filters = [
            'search' => trim((string) $this->request->getGet('search')),
            'payment_method' => trim((string) $this->request->getGet('payment_method')),
            'status' => trim((string) $this->request->getGet('status')),
            'staff_id' => trim((string) $this->request->getGet('staff_id')),
        ];
        $report = [
            'range' => $range,
            'branchName' => $branchId === null
                ? 'All branches'
                : (string) (array_column($branches, 'name', 'id')[$branchId] ?? 'Selected branch'),
            'summary' => $service->summary($branchId, $range['from'], $range['to']),
            'discountRecords' => $service->discountRecords($branchId, $range['from'], $range['to']),
            'transactions' => $service->transactions($branchId, $range['from'], $range['to'], $filters, 0),
            'staffBreakdown' => $service->staffBreakdown($branchId, $range['from'], $range['to']),
            'bestSellingProducts' => $service->bestSellingProducts($branchId, $range['from'], $range['to']),
            'cashHistory' => $service->cashHistory($branchId, $range['from'], $range['to']),
        ];
        $filename = 'sales-report-' . $range['from'] . '-to-' . $range['to'];

        if ($format === 'pdf') {
            $options = new Options();
            $options->set('isRemoteEnabled', false);
            $pdf = new Dompdf($options);
            $pdf->loadHtml(view('owner_sales_report_pdf', $report), 'UTF-8');
            $pdf->setPaper('A4', 'landscape');
            $pdf->render();

            return $this->downloadResponse($pdf->output(), $filename . '.pdf', 'application/pdf');
        }

        $temporaryFile = tempnam(sys_get_temp_dir(), 'sales-report-');
        if ($temporaryFile === false) {
            throw new RuntimeException('A temporary file could not be created for the sales report.');
        }

        try {
            $writer = new Writer();
            $writer->openToFile($temporaryFile);
            $writer->addRow(Row::fromValues(['Sales report', $range['from'] . ' to ' . $range['to']]));
            $writer->addRow(Row::fromValues(['Branch', $report['branchName']]));
            $writer->addRow(Row::fromValues(['Transactions', $report['summary']['transaction_count']]));
            $writer->addRow(Row::fromValues(['Total sales', $report['summary']['total_sales']]));
            $writer->addRow(Row::fromValues(['Cash sales', $report['summary']['cash_sales']]));
            $writer->addRow(Row::fromValues(['GCash collections', $report['summary']['gcash_collections']]));
            $writer->addRow(Row::fromValues(['Unclassified legacy sales', $report['summary']['unclassified_legacy_sales']]));
            $writer->addRow(Row::fromValues(['Discounts granted', $report['summary']['discounts']]));
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues(['Discount records']));
            $writer->addRow(Row::fromValues([
                'Transaction', 'Date / time (UTC)', 'Branch', 'Staff', 'ID type', 'Applied discounts',
                'Beneficiary', 'ID (last 4)', 'Subtotal', 'Discount', 'Transaction total',
            ]));
            foreach ($report['discountRecords'] as $record) {
                $idNumber = (string) $record['discount_id_number'];
                $discountDetails = array_map(
                    static fn (array $discount): string => $discount['label'] . ' ('
                        . $discount['value'] . ($discount['method'] === 'percentage' ? '%' : ' PHP') . ')',
                    $record['discounts']
                );
                $writer->addRow(Row::fromValues([
                    $record['transaction_number'],
                    $record['created_at'],
                    $record['branch_name'],
                    $record['staff_name'],
                    match ($record['discount_type']) {
                        'pwd' => 'PWD',
                        'senior_citizen' => 'Senior Citizen',
                        'other' => 'Other',
                        default => 'No ID',
                    },
                    $discountDetails === [] ? 'Legacy / unspecified discount' : implode('; ', $discountDetails),
                    $record['discount_name'] ?: '—',
                    $idNumber === '' ? '—' : (strlen($idNumber) > 4 ? '...' . substr($idNumber, -4) : '****'),
                    $record['subtotal_amount'],
                    $record['discount_amount'],
                    $record['total_amount'],
                ]));
            }
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues(['Best sellers']));
            $writer->addRow(Row::fromValues(['Generic name', 'Brand', 'Strength / dosage / details', 'Quantity sold', 'Sales amount']));
            foreach ($report['bestSellingProducts'] as $product) {
                $writer->addRow(Row::fromValues([
                    $product['generics_name'],
                    $product['brand_name'],
                    $product['strength_dosage'],
                    $product['quantity_sold'],
                    $product['sales_amount'],
                ]));
            }
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues(['Staff breakdown']));
            $writer->addRow(Row::fromValues(['Staff', 'Transactions', 'Total sales', 'Cash sales', 'GCash sales']));
            foreach ($report['staffBreakdown'] as $staff) {
                $writer->addRow(Row::fromValues([
                    $staff['staff_name'],
                    $staff['transaction_count'],
                    $staff['total_sales'],
                    $staff['cash_sales'],
                    $staff['gcash_sales'],
                ]));
            }
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues(['Cash reconciliation history']));
            $writer->addRow(Row::fromValues([
                'Business date', 'Branch', 'Beginning balance', 'Cash sales', 'Expenses',
                'Refunds', 'Expected cash', 'Actual cash counted', 'Variance', 'Recorded at (UTC)',
            ]));
            foreach ($report['cashHistory'] as $record) {
                $writer->addRow(Row::fromValues([
                    $record['business_date'],
                    $record['branch_name'],
                    $record['beginning_balance'],
                    $record['cash_sales'],
                    $record['cash_expenses'],
                    $record['cash_refunds'],
                    $record['expected_cash'],
                    $record['actual_cash_counted'],
                    $record['cash_variance'],
                    $record['reconciled_at'],
                ]));
            }
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues(['Transaction history']));
            $writer->addRow(Row::fromValues([
                'Transaction number', 'Date / time (UTC)', 'Branch', 'Staff', 'Payment method',
                'GCash reference', 'Payment status', 'Subtotal', 'Discount', 'Discount type',
                'Total amount', 'Cash applied', 'GCash applied', 'Change',
            ]));
            foreach ($report['transactions'] as $transaction) {
                $writer->addRow(Row::fromValues([
                    $transaction['transaction_number'],
                    $transaction['created_at'],
                    $transaction['branch_name'],
                    $transaction['staff_name'],
                    strtoupper((string) $transaction['payment_method']),
                    $transaction['gcash_reference_number'],
                    strtoupper((string) $transaction['payment_status']),
                    $transaction['subtotal_amount'],
                    $transaction['discount_amount'],
                    strtoupper((string) $transaction['discount_type']),
                    $transaction['total_amount'],
                    $transaction['cash_applied'],
                    $transaction['gcash_applied'],
                    $transaction['change_amount'],
                ]));
            }
            $writer->close();
            $content = file_get_contents($temporaryFile);
            if ($content === false) {
                throw new RuntimeException('The generated sales report could not be read.');
            }
        } finally {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }

        return $this->downloadResponse(
            $content,
            $filename . '.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
    }

    private function salesManagementUser(): ?array
    {
        $user = (new AccessControl())->currentUser();

        return $user !== null && in_array($user['role'], ['owner', 'admin'], true) ? $user : null;
    }

    private function resolveDateRange(): array
    {
        $timezone = new DateTimeZone('Asia/Manila');
        $today = new DateTimeImmutable('today', $timezone);
        $period = strtolower(trim((string) $this->request->getGet('period')));

        if ($period === '') {
            $period = 'today';
        }

        if ($period === 'custom') {
            $from = trim((string) $this->request->getGet('from'));
            $to = trim((string) $this->request->getGet('to'));
        } elseif ($period === 'week') {
            $from = $today->modify('monday this week')->format('Y-m-d');
            $to = $today->modify('sunday this week')->format('Y-m-d');
        } elseif ($period === 'month') {
            $from = $today->modify('first day of this month')->format('Y-m-d');
            $to = $today->modify('last day of this month')->format('Y-m-d');
        } elseif ($period === 'today') {
            $from = $today->format('Y-m-d');
            $to = $from;
        } else {
            throw new InvalidArgumentException('Choose a valid sales report period.');
        }

        if (! $this->isValidDate($from) || ! $this->isValidDate($to) || $from > $to) {
            throw new InvalidArgumentException('Enter a valid start and end date for the report.');
        }

        return ['period' => $period, 'from' => $from, 'to' => $to];
    }

    private function resolveCashDate(): string
    {
        $date = trim((string) $this->request->getGet('cash_date'));
        if ($date === '') {
            return (new DateTimeImmutable('today', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
        }
        if (! $this->isValidDate($date)) {
            throw new InvalidArgumentException('Choose a valid cash reconciliation date.');
        }

        return $date;
    }

    private function resolveBranchId(array $branches, bool $allowAllBranches, ?int $defaultBranchId = null): ?int
    {
        $value = trim((string) $this->request->getGet('branch_id'));
        if ($value === '' && ! $allowAllBranches && $defaultBranchId !== null) {
            $value = (string) $defaultBranchId;
        }
        if ($value === '' || $value === 'all') {
            if (! $allowAllBranches) {
                throw new InvalidArgumentException('Choose one of your assigned branches.');
            }

            return null;
        }

        $branchId = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($branchId === false || ! in_array($branchId, array_map('intval', array_column($branches, 'id')), true)) {
            throw new InvalidArgumentException('Choose a valid branch.');
        }

        return $branchId;
    }

    private function isValidDate(string $date): bool
    {
        if (! preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date)) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));

        return checkdate($month, $day, $year);
    }

    private function downloadResponse(string $content, string $filename, string $contentType)
    {
        return $this->response
            ->setHeader('Content-Type', $contentType)
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Content-Length', (string) strlen($content))
            ->setBody($content);
    }
}
