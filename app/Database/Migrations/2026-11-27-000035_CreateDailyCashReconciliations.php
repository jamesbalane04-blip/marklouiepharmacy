<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDailyCashReconciliations extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('daily_cash_reconciliations')) {
            return;
        }

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'business_date' => ['type' => 'DATE'],
            'beginning_balance' => ['type' => 'DECIMAL', 'constraint' => '20,2'],
            'cash_sales' => ['type' => 'DECIMAL', 'constraint' => '20,2'],
            'cash_expenses' => ['type' => 'DECIMAL', 'constraint' => '20,2', 'default' => '0.00'],
            'cash_refunds' => ['type' => 'DECIMAL', 'constraint' => '20,2', 'default' => '0.00'],
            'expected_cash' => ['type' => 'DECIMAL', 'constraint' => '20,2'],
            'actual_cash_counted' => ['type' => 'DECIMAL', 'constraint' => '20,2'],
            'cash_variance' => ['type' => 'DECIMAL', 'constraint' => '20,2'],
            'recorded_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'reconciled_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['branch_id', 'business_date', 'reconciled_at'], false, false, 'cash_reconciliation_branch_date_index');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('recorded_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('daily_cash_reconciliations', true);
    }

    public function down()
    {
        $this->forge->dropTable('daily_cash_reconciliations', true);
    }
}
