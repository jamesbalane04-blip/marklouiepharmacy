<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProductBranchAssignments extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'product_id' => ['type' => 'INT', 'unsigned' => true],
            'branch_id'  => ['type' => 'INT', 'unsigned' => true],
        ]);
        $this->forge->addPrimaryKey(['product_id', 'branch_id']);
        $this->forge->addKey('branch_id');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('product_branch_assignments', true);

        $this->db->query(
            'INSERT IGNORE INTO `product_branch_assignments` (`product_id`, `branch_id`) SELECT `p`.`id`, `b`.`id` FROM `products` AS `p` CROSS JOIN `branches` AS `b`'
        );
    }

    public function down()
    {
        $this->forge->dropTable('product_branch_assignments', true);
    }
}
