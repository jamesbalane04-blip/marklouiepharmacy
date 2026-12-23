<div class="table-wrap<?= ! empty($tableId) && $tableId === 'inventory-items-table' ? ' inventory-table-wrap' : '' ?>">
    <table<?= ! empty($tableId) ? ' id="' . esc($tableId, 'attr') . '"' : '' ?> class="inventory-table<?= ! empty($showActions) && (! empty($canManageInventory) || ! empty($canDuplicateInventory)) ? ' inventory-table--actions' : '' ?>">
        <thead>
            <tr>
                <th>Image</th>
                <th>Generics Name</th>
                <th>Brand Name</th>
                <th>Manufactured By</th>
                <th>Category</th>
                <th>Strength / dosage / details</th>
                <th>Expiry</th>
                <th>Batch No. / Lot Number</th>
                <th>Supplier</th>
                <th>Quantity</th>
                <th>Cost Price</th>
                <th>SRP</th>
                <?php if (! empty($showActions) && (! empty($canManageInventory) || ! empty($canDuplicateInventory))): ?>
                    <th>Actions</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inventoryItems as $item): ?>
                <?php $category = ($item['category'] ?? '') === 'Generic' ? 'Generics' : ($item['category'] ?? ''); ?>
                <tr data-inventory-row data-quantity="<?= esc((string) $item['quantity'], 'attr') ?>" data-category="<?= esc(strtolower(trim((string) $category)), 'attr') ?>" data-search="<?= esc(strtolower(implode(' ', [$item['generics_name'], $item['brand_name'] ?? '', $item['manufactured_by'] ?? '', $category, $item['strength_dosage'], $item['expiry'], $item['batch_number'], $item['supplier']])), 'attr') ?>">
                    <td>
                        <div class="inventory-image-cell">
                            <?php if (! empty($item['image_path'])): ?>
                                <img class="inventory-thumbnail" src="<?= esc(base_url('uploads/products/' . $item['image_path']), 'attr') ?>" alt="<?= esc($item['generics_name'], 'attr') ?>" loading="lazy">
                            <?php else: ?>
                                <span class="inventory-image-initial" aria-hidden="true"><?= esc(strtoupper(substr(trim((string) $item['generics_name']), 0, 1)) ?: '?') ?></span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><?= esc(trim((string) ($item['generics_name'] ?? '')) ?: 'None') ?></td>
                    <td><?= esc($item['brand_name'] ?? '—') ?></td>
                    <td><?= esc($item['manufactured_by'] ?? '—') ?></td>
                    <td><?= esc($category !== '' ? $category : '—') ?></td>
                    <td><?= esc($item['strength_dosage']) ?></td>
                    <td><?= esc(empty($item['expiry']) ? 'No expiry' : date('M j, Y', strtotime($item['expiry']))) ?></td>
                    <td><?= esc($item['batch_number']) ?></td>
                    <td><?= esc($item['supplier']) ?></td>
                    <td><?= esc((string) $item['quantity']) ?></td>
                    <td>₱<?= esc(number_format((float) $item['cost_price'], 2)) ?></td>
                    <td>₱<?= esc(number_format((float) $item['srp'], 2)) ?></td>
                    <?php if (! empty($showActions) && (! empty($canManageInventory) || ! empty($canDuplicateInventory))): ?>
                        <td>
                            <div class="inventory-row-actions">
                                <?php if (! empty($canDuplicateInventory)): ?>
                                    <button
                                        class="account-action duplicate-inventory-button"
                                        type="button"
                                        data-generics-name="<?= esc($item['generics_name'] ?? '', 'attr') ?>"
                                        data-brand-name="<?= esc($item['brand_name'] ?? '', 'attr') ?>"
                                        data-manufactured-by="<?= esc($item['manufactured_by'] ?? '', 'attr') ?>"
                                        data-category="<?= esc($category, 'attr') ?>"
                                        data-strength-dosage="<?= esc($item['strength_dosage'], 'attr') ?>"
                                        data-expiry="<?= esc($item['expiry'] ?? '', 'attr') ?>"
                                        data-batch-number="<?= esc($item['batch_number'], 'attr') ?>"
                                        data-supplier="<?= esc($item['supplier'], 'attr') ?>"
                                        data-cost-price="<?= esc((string) $item['cost_price'], 'attr') ?>"
                                        data-srp="<?= esc((string) $item['srp'], 'attr') ?>"
                                    >Duplicate</button>
                                <?php endif; ?>
                                <?php if (! empty($canManageInventory)): ?>
                                    <button
                                        class="account-action edit-inventory-button"
                                        type="button"
                                        data-inventory-id="<?= esc((string) $item['id'], 'attr') ?>"
                                        data-generics-name="<?= esc($item['generics_name'], 'attr') ?>"
                                        data-brand-name="<?= esc($item['brand_name'] ?? '', 'attr') ?>"
                                        data-manufactured-by="<?= esc($item['manufactured_by'] ?? '', 'attr') ?>"
                                        data-category="<?= esc($category, 'attr') ?>"
                                        data-strength-dosage="<?= esc($item['strength_dosage'], 'attr') ?>"
                                        data-expiry="<?= esc($item['expiry'] ?? '', 'attr') ?>"
                                        data-batch-number="<?= esc($item['batch_number'], 'attr') ?>"
                                        data-supplier="<?= esc($item['supplier'], 'attr') ?>"
                                        data-quantity="<?= esc((string) $item['quantity'], 'attr') ?>"
                                        data-cost-price="<?= esc((string) $item['cost_price'], 'attr') ?>"
                                        data-srp="<?= esc((string) $item['srp'], 'attr') ?>"
                                        data-image-url="<?= esc(empty($item['image_path']) ? '' : base_url('uploads/products/' . $item['image_path']), 'attr') ?>"
                                    >Edit</button>
                                    <form action="<?= site_url('owner/inventory/' . (int) $item['id'] . '/delete') ?>" method="post" onsubmit="return confirm('Delete this inventory item? Its transaction history will be kept.');">
                                        <?= csrf_field() ?>
                                        <button class="account-action product-delete-button" type="submit">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if ($inventoryItems === []): ?>
                <tr><td class="empty-row" colspan="<?= ! empty($showActions) && (! empty($canManageInventory) || ! empty($canDuplicateInventory)) ? '13' : '12' ?>">No inventory items to display.</td></tr>
            <?php else: ?>
                <tr data-inventory-filter-empty hidden><td class="empty-row" colspan="<?= ! empty($showActions) && (! empty($canManageInventory) || ! empty($canDuplicateInventory)) ? '13' : '12' ?>">No inventory items match the selected category, search, or stock filter.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
