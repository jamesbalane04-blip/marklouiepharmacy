<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { color:#1b2938; font-family:DejaVu Sans,sans-serif; font-size:9px; }
        h1 { margin:0 0 4px; color:#123f76; font-size:20px; }
        h2 { margin:18px 0 7px; color:#123f76; font-size:13px; }
        p { margin:4px 0; color:#5d6d7f; }
        table { width:100%; border-collapse:collapse; }
        th,td { padding:5px 6px; border-bottom:1px solid #dce5ef; text-align:left; vertical-align:top; }
        th { background:#edf4fb; color:#334b67; font-size:8px; text-transform:uppercase; }
        .metrics td { width:25%; }
        .note { margin-top:10px; padding:7px; background:#fff8e7; color:#765312; }
    </style>
</head>
<body>
    <h1>Sales Management Report</h1>
    <p><?= esc($range['from']) ?> to <?= esc($range['to']) ?> · <?= esc($branchName) ?> · Amounts in PHP</p>

    <h2>Summary</h2>
    <table class="metrics">
        <tbody>
            <tr>
                <td><strong>Transactions</strong><br><?= number_format((int) $summary['transaction_count']) ?></td>
                <td><strong>Total sales</strong><br>₱<?= number_format((float) $summary['total_sales'], 2) ?></td>
                <td><strong>Cash sales</strong><br>₱<?= number_format((float) $summary['cash_sales'], 2) ?></td>
                <td><strong>GCash collections</strong><br>₱<?= number_format((float) $summary['gcash_collections'], 2) ?></td>
            </tr>
            <tr>
                <td><strong>Unclassified legacy sales</strong><br>₱<?= number_format((float) $summary['unclassified_legacy_sales'], 2) ?></td>
                <td><strong>Discounts granted</strong><br>₱<?= number_format((float) $summary['discounts'], 2) ?></td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>
    <p class="note">Refunds and cash expenses are not currently captured by the system and are not estimated in this report.</p>

    <h2>Discount records</h2>
    <table>
        <thead><tr><th>Transaction</th><th>Branch</th><th>Staff</th><th>ID type</th><th>Applied discount(s)</th><th>Beneficiary</th><th>ID (last 4)</th><th>Subtotal</th><th>Discount</th><th>Total</th></tr></thead>
        <tbody>
        <?php if ($discountRecords === []): ?>
            <tr><td colspan="10">No discount records found.</td></tr>
        <?php else: foreach ($discountRecords as $record): ?>
            <?php $discountIdNumber = (string) $record['discount_id_number']; ?>
            <tr>
                <td><?= esc($record['transaction_number']) ?></td>
                <td><?= esc($record['branch_name']) ?></td>
                <td><?= esc($record['staff_name']) ?></td>
                <td><?= esc(match ($record['discount_type']) {
                    'pwd' => 'PWD',
                    'senior_citizen' => 'Senior Citizen',
                    'other' => 'Other',
                    default => 'No ID',
                }) ?></td>
                <td>
                    <?php if ($record['discounts'] === []): ?>
                        <?= esc('Legacy / unspecified discount') ?>
                    <?php else: ?>
                        <?php foreach ($record['discounts'] as $discount): ?>
                            <?= esc($discount['label'] . ' (' . $discount['value'] . ($discount['method'] === 'percentage' ? '%' : ' PHP') . ')') ?><br>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </td>
                <td><?= esc($record['discount_name'] ?: '—') ?></td>
                <td><?= esc($discountIdNumber === '' ? '—' : (strlen($discountIdNumber) > 4 ? '...' . substr($discountIdNumber, -4) : '****')) ?></td>
                <td>₱<?= number_format((float) $record['subtotal_amount'], 2) ?></td>
                <td>₱<?= number_format((float) $record['discount_amount'], 2) ?></td>
                <td>₱<?= number_format((float) $record['total_amount'], 2) ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <h2>Best sellers</h2>
    <table>
        <thead><tr><th>Generic name</th><th>Brand</th><th>Strength / dosage / details</th><th>Qty sold</th><th>Sales</th></tr></thead>
        <tbody>
        <?php if ($bestSellingProducts === []): ?>
            <tr><td colspan="5">No product sales found.</td></tr>
        <?php else: foreach ($bestSellingProducts as $product): ?>
            <tr><td><?= esc($product['generics_name']) ?></td><td><?= esc($product['brand_name']) ?></td><td><?= esc($product['strength_dosage']) ?></td><td><?= number_format((int) $product['quantity_sold']) ?></td><td>₱<?= number_format((float) $product['sales_amount'], 2) ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <h2>Staff breakdown</h2>
    <table>
        <thead><tr><th>Staff</th><th>Transactions</th><th>Total sales</th><th>Cash</th><th>GCash</th></tr></thead>
        <tbody>
        <?php if ($staffBreakdown === []): ?>
            <tr><td colspan="5">No staff sales found.</td></tr>
        <?php else: foreach ($staffBreakdown as $staff): ?>
            <tr><td><?= esc($staff['staff_name']) ?></td><td><?= number_format((int) $staff['transaction_count']) ?></td><td>₱<?= number_format((float) $staff['total_sales'], 2) ?></td><td>₱<?= number_format((float) $staff['cash_sales'], 2) ?></td><td>₱<?= number_format((float) $staff['gcash_sales'], 2) ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <h2>Cash reconciliation history</h2>
    <table>
        <thead><tr><th>Business date</th><th>Branch</th><th>Beginning</th><th>Cash sales</th><th>Expected</th><th>Counted</th><th>Variance</th><th>Recorded at UTC</th></tr></thead>
        <tbody>
        <?php if ($cashHistory === []): ?>
            <tr><td colspan="8">No reconciliation records found for this period.</td></tr>
        <?php else: foreach ($cashHistory as $record): ?>
            <tr><td><?= esc($record['business_date']) ?></td><td><?= esc($record['branch_name']) ?></td><td>₱<?= number_format((float) $record['beginning_balance'], 2) ?></td><td>₱<?= number_format((float) $record['cash_sales'], 2) ?></td><td>₱<?= number_format((float) $record['expected_cash'], 2) ?></td><td>₱<?= number_format((float) $record['actual_cash_counted'], 2) ?></td><td>₱<?= number_format((float) $record['cash_variance'], 2) ?></td><td><?= esc($record['reconciled_at']) ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <h2>Transaction history (<?= number_format(count($transactions)) ?>)</h2>
    <table>
        <thead><tr><th>Transaction</th><th>Date / time UTC</th><th>Branch</th><th>Staff</th><th>Method / status</th><th>GCash reference</th><th>Total</th><th>Cash applied</th><th>GCash applied</th><th>Change</th></tr></thead>
        <tbody>
        <?php if ($transactions === []): ?>
            <tr><td colspan="10">No transactions found.</td></tr>
        <?php else: foreach ($transactions as $transaction): ?>
            <tr>
                <td><?= esc($transaction['transaction_number'] ?: ('Sale #' . $transaction['id'])) ?></td>
                <td><?= esc($transaction['created_at']) ?></td>
                <td><?= esc($transaction['branch_name']) ?></td>
                <td><?= esc($transaction['staff_name']) ?></td>
                <td><?= esc(strtoupper((string) $transaction['payment_method']) . ' / ' . strtoupper((string) $transaction['payment_status'])) ?></td>
                <td><?= esc($transaction['gcash_reference_number'] ?? '—') ?></td>
                <td>₱<?= number_format((float) $transaction['total_amount'], 2) ?></td>
                <td>₱<?= number_format((float) $transaction['cash_applied'], 2) ?></td>
                <td>₱<?= number_format((float) $transaction['gcash_applied'], 2) ?></td>
                <td>₱<?= number_format((float) $transaction['change_amount'], 2) ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</body>
</html>
