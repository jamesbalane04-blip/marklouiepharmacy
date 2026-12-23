<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AddInventoryBranchAssignment extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('branch_id', 'inventory_items')) {
            $this->forge->addColumn('inventory_items', [
                'branch_id' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'null'     => true,
                    'after'    => 'id',
                ],
            ]);
        }

        $defaultBranch = $this->db->table('branches')->orderBy('id', 'ASC')->get()->getRowArray();
        if ($defaultBranch === null) {
            throw new RuntimeException('Create at least one branch before assigning inventory.');
        }

        $this->db->query(
            'UPDATE `inventory_items` AS i LEFT JOIN `branches` AS b ON b.`id` = i.`branch_id` SET i.`branch_id` = ? WHERE b.`id` IS NULL',
            [$defaultBranch['id']]
        );
        $this->db->query('ALTER TABLE `inventory_items` MODIFY `branch_id` INT UNSIGNED NOT NULL');

        $index = $this->db->query(
            'SHOW INDEX FROM `inventory_items` WHERE `Key_name` = ?',
            ['inventory_items_branch_id_index']
        )->getRowArray();
        if ($index === null) {
            $this->db->query('ALTER TABLE `inventory_items` ADD INDEX `inventory_items_branch_id_index` (`branch_id`)');
        }
    }

    public function down()
    {
        $index = $this->db->query(
            'SHOW INDEX FROM `inventory_items` WHERE `Key_name` = ?',
            ['inventory_items_branch_id_index']
        )->getRowArray();
        if ($index !== null) {
            $this->db->query('ALTER TABLE `inventory_items` DROP INDEX `inventory_items_branch_id_index`');
        }

        $this->forge->dropColumn('inventory_items', 'branch_id');
    }
}
