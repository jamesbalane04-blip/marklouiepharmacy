<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInventoryItems extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'generics_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'strength_dosage' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'expiry' => [
                'type' => 'DATE',
            ],
            'batch_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'supplier' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'quantity' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'cost_price' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
            ],
            'srp' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->createTable('inventory_items', true);
    }

    public function down()
    {
        $this->forge->dropTable('inventory_items', true);
    }
}
