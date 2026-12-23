<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProductsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'product_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'generic_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'strength' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'dosage_form' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'category' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->createTable('products', true);
    }

    public function down()
    {
        $this->forge->dropTable('products', true);
    }
}
