<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInventoryCategoryAndImage extends Migration
{
    public function up()
    {
        $columns = [];
        if (! $this->db->fieldExists('category', 'inventory_items')) {
            $columns['category'] = [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
                'after'      => 'generics_name',
            ];
        }
        if (! $this->db->fieldExists('image_path', 'inventory_items')) {
            $columns['image_path'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'category',
            ];
        }
        if ($columns !== []) {
            $this->forge->addColumn('inventory_items', $columns);
        }
    }

    public function down()
    {
        $columns = [];
        foreach (['category', 'image_path'] as $column) {
            if ($this->db->fieldExists($column, 'inventory_items')) {
                $columns[] = $column;
            }
        }
        if ($columns !== []) {
            $this->forge->dropColumn('inventory_items', $columns);
        }
    }
}
