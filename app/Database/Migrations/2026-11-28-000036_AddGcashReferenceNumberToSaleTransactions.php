<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddGcashReferenceNumberToSaleTransactions extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('sale_transactions') && ! $this->db->fieldExists('gcash_reference_number', 'sale_transactions')) {
            $this->forge->addColumn('sale_transactions', [
                'gcash_reference_number' => [
                    'type' => 'VARCHAR',
                    'constraint' => 100,
                    'null' => true,
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('gcash_reference_number', 'sale_transactions')) {
            $this->forge->dropColumn('sale_transactions', 'gcash_reference_number');
        }
    }
}
