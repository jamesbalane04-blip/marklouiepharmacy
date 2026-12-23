<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddStockInReceiptDetails extends Migration
{
    public function up()
    {
        $this->forge->addColumn('inventory_transactions', [
            'cost_price' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'null'       => true,
            ],
            'supplier_source' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'received_at' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'reference_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('inventory_transactions', [
            'cost_price',
            'supplier_source',
            'received_at',
            'reference_number',
        ]);
    }
}
