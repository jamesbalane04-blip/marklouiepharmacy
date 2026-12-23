<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AddUserBranchAssignment extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('branch_id', 'users')) {
            $this->forge->addColumn('users', [
                'branch_id' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'null'     => true,
                    'after'    => 'role',
                ],
            ]);
        }

        $defaultBranch = $this->db->table('branches')->orderBy('id', 'ASC')->get()->getRowArray();
        if ($defaultBranch === null) {
            throw new RuntimeException('Create at least one branch before assigning user accounts.');
        }

        $this->db->query(
            'UPDATE `users` AS u LEFT JOIN `branches` AS b ON b.`id` = u.`branch_id` SET u.`branch_id` = ? WHERE b.`id` IS NULL',
            [$defaultBranch['id']]
        );
        $this->db->query('ALTER TABLE `users` MODIFY `branch_id` INT UNSIGNED NOT NULL');
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'branch_id');
    }
}
