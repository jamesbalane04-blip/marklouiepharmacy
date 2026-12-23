<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AllowInventoryItemsWithoutExpiry extends Migration
{
    public function up()
    {
        if ($this->db->fieldExists('expiry', 'inventory_items')) {
            $this->forge->modifyColumn('inventory_items', [
                'expiry' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
            ]);
        }
    }

    public function down()
    {
        if (! $this->db->fieldExists('expiry', 'inventory_items')) {
            return;
        }

        if ($this->db->table('inventory_items')->where('expiry', null)->countAllResults() > 0) {
            throw new RuntimeException('Cannot require expiry dates while inventory items without expiry exist.');
        }

        $this->forge->modifyColumn('inventory_items', [
            'expiry' => [
                'type' => 'DATE',
                'null' => false,
            ],
        ]);
    }
}
