<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AllowEmptyInventoryGenericNames extends Migration
{
    public function up()
    {
        if ($this->db->fieldExists('generics_name', 'inventory_items')) {
            $this->forge->modifyColumn('inventory_items', [
                'generics_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
            ]);
        }
    }

    public function down()
    {
        if (! $this->db->fieldExists('generics_name', 'inventory_items')) {
            return;
        }

        if ($this->db->table('inventory_items')->where('generics_name', null)->countAllResults() > 0) {
            throw new RuntimeException('Cannot require generic names while inventory items without a generic name exist.');
        }

        $this->forge->modifyColumn('inventory_items', [
            'generics_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => false,
            ],
        ]);
    }
}
