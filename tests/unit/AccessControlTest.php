<?php

use App\Libraries\AccessControl;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AccessControlTest extends CIUnitTestCase
{
    public function testRoleDashboardAndPermissions(): void
    {
        $access = new AccessControl();

        $this->assertSame('/owner', $access->dashboardPath('owner'));
        $this->assertSame('/admin', $access->dashboardPath('admin'));
        $this->assertSame('/purchaser', $access->dashboardPath('purchaser'));
        $this->assertSame('/staff', $access->dashboardPath('staff'));
        $this->assertSame('/', $access->dashboardPath('unknown'));

        foreach (['owner', 'admin'] as $role) {
            $this->assertTrue($access->canManageInventory(['role' => $role]));
        }
        foreach (['purchaser', 'staff'] as $role) {
            $this->assertFalse($access->canManageInventory(['role' => $role]));
        }
        foreach (['owner', 'admin', 'staff'] as $role) {
            $this->assertTrue($access->canAddInventory(['role' => $role]));
        }
        $this->assertFalse($access->canAddInventory(['role' => 'purchaser']));
        foreach (['owner', 'admin'] as $role) {
            $this->assertTrue($access->canRecordStockMovements(['role' => $role]));
        }
        foreach (['purchaser', 'staff'] as $role) {
            $this->assertFalse($access->canRecordStockMovements(['role' => $role]));
        }
        foreach (['owner', 'admin', 'staff'] as $role) {
            $this->assertTrue($access->canRecordSales(['role' => $role]));
        }
        $this->assertFalse($access->canRecordSales(['role' => 'purchaser']));

        $this->assertTrue($access->canManageUsers(['role' => 'owner']));
        foreach (['admin', 'purchaser', 'staff'] as $role) {
            $this->assertFalse($access->canManageUsers(['role' => $role]));
        }
    }

    public function testInventoryTableDisplaysProductAndStockDataWithoutMovementActions(): void
    {
        helper(['form', 'url']);
        $inventory = [[
            'id'              => 12,
            'generics_name'   => 'Example item',
            'category'        => 'Generics',
            'strength_dosage' => '10 mg',
            'expiry'          => '2027-01-01',
            'batch_number'    => 'B-1',
            'supplier'        => 'Supplier',
            'quantity'        => 15,
            'cost_price'      => '1.00',
            'srp'             => '2.00',
        ]];

        $inventoryView = view('partials/inventory_items_table', [
            'inventoryItems' => $inventory,
            'tableId' => 'inventory-items-table',
        ]);

        $this->assertStringNotContainsString('stock-in', $inventoryView);
        $this->assertStringNotContainsString('stock-out', $inventoryView);
        $this->assertStringContainsString('Example item', $inventoryView);
        $this->assertStringContainsString('15', $inventoryView);
        $this->assertStringContainsString('id="inventory-items-table"', $inventoryView);
        $this->assertStringContainsString('data-quantity="15"', $inventoryView);
        $this->assertStringContainsString('data-category="generics"', $inventoryView);
        $this->assertStringContainsString('SRP', $inventoryView);
        $this->assertStringNotContainsString('edit-inventory-button', $inventoryView);
    }

    public function testInventoryTableShowsEditAndDeleteActionsForInventoryManagers(): void
    {
        helper(['form', 'url']);
        $inventory = [[
            'id'              => 12,
            'generics_name'   => 'Example item',
            'strength_dosage' => '10 mg',
            'expiry'          => '2027-01-01',
            'batch_number'    => 'B-1',
            'supplier'        => 'Supplier',
            'quantity'        => 15,
            'cost_price'      => '1.00',
            'srp'             => '2.00',
        ]];

        $inventoryView = view('partials/inventory_items_table', [
            'inventoryItems' => $inventory,
            'showActions' => true,
            'canManageInventory' => true,
        ]);

        $this->assertStringContainsString('edit-inventory-button', $inventoryView);
        $this->assertStringContainsString('owner/inventory/12/delete', $inventoryView);
        $this->assertStringContainsString('Delete', $inventoryView);

        $readonlyView = view('partials/inventory_items_table', [
            'inventoryItems' => $inventory,
            'showActions' => true,
            'canManageInventory' => false,
        ]);
        $this->assertStringNotContainsString('edit-inventory-button', $readonlyView);
    }
}
