<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInventoryBrandAndManufacturer extends Migration
{
    public function up()
    {
        $columns = [];
        if (! $this->db->fieldExists('brand_name', 'inventory_items')) {
            $columns['brand_name'] = [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
                'after'      => 'generics_name',
            ];
        }
        if (! $this->db->fieldExists('manufactured_by', 'inventory_items')) {
            $columns['manufactured_by'] = [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
                'after'      => 'brand_name',
            ];
        }
        if ($columns !== []) {
            $this->forge->addColumn('inventory_items', $columns);
        }
    }

    public function down()
    {
        $columns = [];
        foreach (['brand_name', 'manufactured_by'] as $column) {
            if ($this->db->fieldExists($column, 'inventory_items')) {
                $columns[] = $column;
            }
        }
        if ($columns !== []) {
            $this->forge->dropColumn('inventory_items', $columns);
        }
    }
}
