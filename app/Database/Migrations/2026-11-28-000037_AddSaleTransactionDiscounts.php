<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSaleTransactionDiscounts extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('sale_transactions')) {
            return;
        }

        $addSubtotalAmount = ! $this->db->fieldExists('subtotal_amount', 'sale_transactions');
        if ($addSubtotalAmount) {
            $this->forge->addColumn('sale_transactions', [
                'subtotal_amount' => [
                    'type' => 'DECIMAL',
                    'constraint' => '12,2',
                    'default' => 0,
                    'null' => false,
                ],
            ]);
        }
        if (! $this->db->fieldExists('discount_amount', 'sale_transactions')) {
            $this->forge->addColumn('sale_transactions', [
                'discount_amount' => [
                    'type' => 'DECIMAL',
                    'constraint' => '12,2',
                    'default' => 0,
                    'null' => false,
                ],
            ]);
        }
        if (! $this->db->fieldExists('discount_type', 'sale_transactions')) {
            $this->forge->addColumn('sale_transactions', [
                'discount_type' => [
                    'type' => 'VARCHAR',
                    'constraint' => 20,
                    'default' => 'none',
                    'null' => false,
                ],
            ]);
        }
        if (! $this->db->fieldExists('discount_name', 'sale_transactions')) {
            $this->forge->addColumn('sale_transactions', [
                'discount_name' => [
                    'type' => 'VARCHAR',
                    'constraint' => 120,
                    'null' => true,
                ],
            ]);
        }
        if (! $this->db->fieldExists('discount_id_number', 'sale_transactions')) {
            $this->forge->addColumn('sale_transactions', [
                'discount_id_number' => [
                    'type' => 'VARCHAR',
                    'constraint' => 100,
                    'null' => true,
                ],
            ]);
        }

        $this->db->query(
            "UPDATE sale_transactions SET subtotal_amount = total_amount
            WHERE subtotal_amount = 0 AND discount_amount = 0 AND discount_type = 'none'"
        );
    }

    public function down()
    {
        if (! $this->db->tableExists('sale_transactions')) {
            return;
        }

        foreach (['discount_id_number', 'discount_name', 'discount_type', 'discount_amount', 'subtotal_amount'] as $field) {
            if ($this->db->fieldExists($field, 'sale_transactions')) {
                $this->forge->dropColumn('sale_transactions', $field);
            }
        }
    }
}