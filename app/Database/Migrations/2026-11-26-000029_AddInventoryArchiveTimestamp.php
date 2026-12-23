<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInventoryArchiveTimestamp extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('archived_at', 'inventory_items')) {
            $this->forge->addColumn('inventory_items', [
                'archived_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('archived_at', 'inventory_items')) {
            $this->forge->dropColumn('inventory_items', 'archived_at');
        }
    }
}
