<?php
$transactionTime = (new \DateTimeImmutable((string) $transaction['created_at'], new \DateTimeZone('UTC')))
    ->setTimezone(new \DateTimeZone('Asia/Manila'));
$paymentMethodLabels = [
    'cash' => 'Cash',
    'gcash' => 'GCash',
    'split' => 'Cash + GCash',
    'legacy' => 'Payment details unavailable (legacy sale)',
];
$paymentMethodLabel = $paymentMethodLabels[$transaction['payment_method']] ?? 'Unknown';
$money = static function ($amount): string {
    [$whole, $fraction] = array_pad(explode('.', (string) $amount, 2), 2, '00');

    return '₱' . number_format((int) $whole) . '.' . str_pad(substr($fraction, 0, 2), 2, '0');
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#145aa8">
    <title>Receipt <?= esc($transaction['transaction_number']) ?> | Mark Louie Pharmacy</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 18px 10px; background: #f3f6fa; color: #17212d; font-family: Arial, sans-serif; }
        .receipt { width: min(100%, 480px); margin: 0 auto; padding: 22px; border: 1px solid #dce5ef; border-radius: 8px; background: #fff; box-shadow: 0 10px 28px rgb(16 43 76 / 8%); }
        .receipt-header { padding-bottom: 14px; border-bottom: 1px dashed #9baabc; text-align: center; }
        .receipt-header h1 { margin: 0 0 5px; color: #123f76; font-size: 19px; }
        .receipt-header p { margin: 3px 0; color: #536274; font-size: 12px; }
        .receipt-success { margin: 14px 0; padding: 9px; border-radius: 6px; background: #e7f5eb; color: #25643a; font-size: 12px; font-weight: 700; text-align: center; }
        .receipt-meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px 12px; margin: 14px 0; font-size: 11px; }
        .receipt-meta div { min-width: 0; overflow-wrap: anywhere; }
        .receipt-meta strong { color: #536274; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 11px; }
        th, td { padding: 6px 4px; border-bottom: 1px solid #e5eaf0; text-align: left; vertical-align: top; }
        th:first-child, td:first-child { width: 49%; }
        th:nth-child(2), td:nth-child(2) { width: 8%; text-align: right; white-space: nowrap; }
        th:nth-child(3), td:nth-child(3) { width: 20%; text-align: right; white-space: nowrap; }
        th:nth-child(4), td:nth-child(4) { width: 23%; text-align: right; white-space: nowrap; }
        th { color: #536274; font-size: 10px; text-transform: uppercase; }
        .item-name { display: block; font-size: 11px; font-weight: 700; overflow-wrap: anywhere; }
        .item-batch { display: block; margin-top: 2px; color: #68788a; font-size: 9px; }
        tbody tr { break-inside: avoid; page-break-inside: avoid; }
        .receipt-total { display: flex; justify-content: space-between; gap: 12px; margin: 12px 0; color: #123f76; font-size: 17px; font-weight: 800; }
        .payment-details { margin-top: 14px; padding-top: 11px; border-top: 1px dashed #9baabc; }
        .payment-details h2 { margin: 0 0 8px; color: #123f76; font-size: 13px; }
        .payment-line { display: flex; justify-content: space-between; gap: 10px; margin: 5px 0; font-size: 11px; }
        .payment-line strong { max-width: 60%; text-align: right; overflow-wrap: anywhere; }
        .payment-line--cash { color: #176b3a; }
        .payment-line--change { color: #98550c; }
        .receipt-actions { display: flex; justify-content: center; gap: 8px; margin-top: 18px; }
        .receipt-actions a, .receipt-actions button { min-height: 36px; padding: 0 12px; border: 1px solid #145aa8; border-radius: 6px; background: #145aa8; color: #fff; cursor: pointer; font: inherit; font-size: 12px; font-weight: 700; text-decoration: none; }
        .receipt-actions a { display: inline-flex; align-items: center; background: #fff; color: #145aa8; }
        @media (max-width: 520px) {
            body { padding: 12px 8px; }
            .receipt { padding: 16px 10px; }
            .receipt-meta { grid-template-columns: 1fr; }
            .receipt-actions { flex-wrap: wrap; }
            .receipt-actions a, .receipt-actions button { justify-content: center; }
        }
        @media print {
            body { padding: 0; background: #fff; }
            .receipt { width: 100%; margin: 0; padding: 0; border: 0; border-radius: 0; box-shadow: none; }
            .receipt-actions { display: none; }
        }
    </style>
</head>
<body>
    <main class="receipt">
        <header class="receipt-header">
            <h1>Mark Louie Pharmacy</h1>
            <p><?= esc($transaction['branch_name']) ?></p>
            <?php if (! empty($transaction['branch_address'])): ?>
                <p><?= esc($transaction['branch_address']) ?></p>
            <?php endif; ?>
            <p>Sales Receipt</p>
        </header>

        <?php if ($transaction['payment_status'] === 'paid'): ?>
            <p class="receipt-success">Payment successful — sale recorded and inventory updated.</p>
        <?php else: ?>
            <p class="receipt-success">Legacy sale receipt — payment details were not recorded for this transaction.</p>
        <?php endif; ?>

        <section class="receipt-meta" aria-label="Transaction details">
            <div><strong>Transaction #:</strong> <?= esc($transaction['transaction_number']) ?></div>
            <div><strong>Date and time:</strong> <time datetime="<?= esc($transactionTime->format(DATE_ATOM), 'attr') ?>"><?= esc($transactionTime->format('M j, Y g:i A')) ?></time></div>
            <div><strong>Staff:</strong> <?= esc($staffName) ?></div>
            <div><strong>Payment status:</strong> <?= esc(ucfirst((string) $transaction['payment_status'])) ?></div>
        </section>

        <table>
            <thead>
                <tr><th>Product</th><th>Qty</th><th>Unit price</th><th>Subtotal</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <?php
                    $genericName = trim((string) ($item['generics_name'] ?? ''));
                    $brandName = trim((string) ($item['brand_name'] ?? ''));
                    if ($genericName === '/' || strcasecmp($genericName, 'none') === 0) {
                        $genericName = '';
                    }
                    $productName = $genericName !== '' ? $genericName : ($brandName !== '' ? $brandName : 'Product');
                    if ($genericName !== '' && $brandName !== '') {
                        $productName .= ' (' . $brandName . ')';
                    }
                    $strength = trim((string) ($item['strength_dosage'] ?? ''));
                    if ($strength !== '') {
                        $productName .= ' — ' . $strength;
                    }
                    ?>
                    <tr>
                        <td>
                            <span class="item-name"><?= esc($productName) ?></span>
                            <span class="item-batch">Batch <?= esc($item['batch_number']) ?></span>
                        </td>
                        <td><?= esc((string) $item['quantity']) ?></td>
                        <td><?= esc($money($item['unit_price'])) ?></td>
                        <td><?= esc($money($item['subtotal'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="payment-line"><span>Subtotal</span><strong><?= esc($money($transaction['subtotal_amount'] ?? $transaction['total_amount'])) ?></strong></div>
        <?php if ($discounts !== []): ?>
            <?php foreach ($discounts as $discount): ?>
                <?php
                $discountValue = $discount['discount_method'] === 'percentage'
                    ? number_format((float) $discount['discount_value'], 2) . '%'
                    : $money($discount['discount_value']);
                ?>
                <div class="payment-line">
                    <span><?= esc($discount['label']) ?> (<?= esc($discountValue) ?>)</span>
                    <strong>-<?= esc($money($discount['discount_amount'])) ?></strong>
                </div>
            <?php endforeach; ?>
        <?php elseif ((float) ($transaction['discount_amount'] ?? 0) > 0): ?>
            <?php
            $legacyDiscountLabel = match ($transaction['discount_type']) {
                'pwd' => 'PWD discount (legacy 20%)',
                'senior_citizen' => 'Senior Citizen discount (legacy 20%)',
                default => 'Other discount',
            };
            ?>
            <div class="payment-line"><span><?= esc($legacyDiscountLabel) ?></span><strong>-<?= esc($money($transaction['discount_amount'])) ?></strong></div>
        <?php endif; ?>
        <?php if (($transaction['discount_type'] ?? 'none') !== 'none'): ?>
            <?php if ($transaction['discount_type'] === 'pwd' || $transaction['discount_type'] === 'senior_citizen'): ?>
                <div class="payment-line">
                    <span><?= esc($transaction['discount_type'] === 'pwd' ? 'PWD ID holder' : 'Senior Citizen ID holder') ?></span>
                    <strong><?= esc(trim((string) ($transaction['discount_name'] ?? '')) ?: '—') ?></strong>
                </div>
                <div class="payment-line">
                    <span>ID number</span>
                    <strong><?= esc(trim((string) ($transaction['discount_id_number'] ?? '')) ?: '—') ?></strong>
                </div>
            <?php else: ?>
                <div class="payment-line"><span>Discount category</span><strong>Other</strong></div>
            <?php endif; ?>
        <?php endif; ?>
        <div class="receipt-total">
            <span>Transaction Total</span>
            <span><?= esc($money($transaction['total_amount'])) ?></span>
        </div>

        <section class="payment-details" aria-labelledby="receipt-payment-title">
            <h2 id="receipt-payment-title">Payment breakdown — <?= esc($paymentMethodLabel) ?></h2>
            <div class="payment-line payment-line--cash"><span>Cash rendered</span><strong><?= esc($money($transaction['cash_rendered'])) ?></strong></div>
            <div class="payment-line"><span>GCash rendered</span><strong><?= esc($money($transaction['gcash_rendered'])) ?></strong></div>
            <div class="payment-line payment-line--cash"><span>Cash applied</span><strong><?= esc($money($transaction['cash_applied'])) ?></strong></div>
            <div class="payment-line"><span>GCash applied</span><strong><?= esc($money($transaction['gcash_applied'])) ?></strong></div>
            <?php if (! empty($transaction['gcash_reference_number'])): ?>
                <div class="payment-line"><span>GCash reference number</span><strong><?= esc($transaction['gcash_reference_number']) ?></strong></div>
            <?php endif; ?>
            <div class="payment-line"><span>Total payment received</span><strong><?= esc($money($transaction['total_payment'])) ?></strong></div>
            <div class="payment-line payment-line--change"><span>Change (cash only)</span><strong><?= esc($money($transaction['change_amount'])) ?></strong></div>
        </section>

        <div class="receipt-actions">
            <a href="<?= esc($salesUrl, 'attr') ?>">Back to Sales</a>
            <button type="button" id="print-receipt">Print Receipt</button>
        </div>
    </main>
    <script>
        document.getElementById('print-receipt').addEventListener('click', () => window.print());
    </script>
</body>
</html>
