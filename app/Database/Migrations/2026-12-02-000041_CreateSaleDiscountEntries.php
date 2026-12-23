<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSaleDiscountEntries extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('sale_transaction_discounts')) {
            return;
        }

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'transaction_id' => ['type' => 'INT', 'unsigned' => true],
            'discount_order' => ['type' => 'INT', 'unsigned' => true],
            'label' => ['type' => 'VARCHAR', 'constraint' => 120],
            'discount_method' => ['type' => 'VARCHAR', 'constraint' => 16],
            'discount_value' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'discount_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['transaction_id', 'discount_order'], 'sale_transaction_discounts_order_unique');
        $this->forge->addForeignKey('transaction_id', 'sale_transactions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('sale_transaction_discounts', true);
    }

    public function down()
    {
        $this->forge->dropTable('sale_transaction_discounts', true);
    }
}
