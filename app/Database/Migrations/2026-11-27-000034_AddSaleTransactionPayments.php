<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSaleTransactionPayments extends Migration
{
    public function up()
    {
        $fields = [
            'payment_method' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'default' => 'legacy',
            ],
            'cash_rendered' => [
                'type' => 'DECIMAL',
                'constraint' => '20,2',
                'default' => '0.00',
            ],
            'gcash_rendered' => [
                'type' => 'DECIMAL',
                'constraint' => '20,2',
                'default' => '0.00',
            ],
            'cash_applied' => [
                'type' => 'DECIMAL',
                'constraint' => '20,2',
                'default' => '0.00',
            ],
            'gcash_applied' => [
                'type' => 'DECIMAL',
                'constraint' => '20,2',
                'default' => '0.00',
            ],
            'total_payment' => [
                'type' => 'DECIMAL',
                'constraint' => '20,2',
                'default' => '0.00',
            ],
            'change_amount' => [
                'type' => 'DECIMAL',
                'constraint' => '20,2',
                'default' => '0.00',
            ],
            'payment_status' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'default' => 'legacy',
            ],
        ];

        foreach ($fields as $name => $definition) {
            if (! $this->db->fieldExists($name, 'sale_transactions')) {
                $this->forge->addColumn('sale_transactions', [$name => $definition]);
            }
        }
    }

    public function down()
    {
        $fields = [
            'payment_method',
            'cash_rendered',
            'gcash_rendered',
            'cash_applied',
            'gcash_applied',
            'total_payment',
            'change_amount',
            'payment_status',
        ];

        foreach ($fields as $field) {
            if ($this->db->fieldExists($field, 'sale_transactions')) {
                $this->forge->dropColumn('sale_transactions', $field);
            }
        }
    }
}
