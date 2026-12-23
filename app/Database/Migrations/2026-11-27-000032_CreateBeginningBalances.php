<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBeginningBalances extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('beginning_balances')) {
            return;
        }

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'business_date' => ['type' => 'DATE'],
            'staff_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'beginning_balance' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['branch_id', 'business_date'], 'beginning_balances_branch_date_unique');
        $this->forge->addKey('staff_id');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('staff_id', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('beginning_balances', true);
    }

    public function down()
    {
        $this->forge->dropTable('beginning_balances', true);
    }
}
