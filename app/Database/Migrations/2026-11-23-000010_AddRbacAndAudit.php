<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AddRbacAndAudit extends Migration
{
    public function up()
    {
        $unknownRoles = $this->db->query(
            'SELECT DISTINCT `role` FROM `users` WHERE `role` NOT IN (?, ?, ?, ?)',
            ['owner', 'admin', 'purchaser', 'staff']
        )->getResultArray();
        if ($unknownRoles !== []) {
            throw new RuntimeException('Cannot add RBAC role constraints: users contain an unknown role.');
        }

        $this->forge->addField([
            'role_key' => ['type' => 'VARCHAR', 'constraint' => 16],
            'label'    => ['type' => 'VARCHAR', 'constraint' => 32],
        ]);
        $this->forge->addPrimaryKey('role_key');
        $this->forge->createTable('roles', true);

        $this->db->query(
            "INSERT IGNORE INTO `roles` (`role_key`, `label`) VALUES ('owner', 'Owner'), ('admin', 'Admin'), ('purchaser', 'Purchaser'), ('staff', 'Staff')"
        );
        $foreignKey = $this->db->query(
            'SELECT `CONSTRAINT_NAME` FROM `information_schema`.`REFERENTIAL_CONSTRAINTS` WHERE `CONSTRAINT_SCHEMA` = DATABASE() AND `CONSTRAINT_NAME` = ?',
            ['users_role_fk']
        )->getRowArray();
        if ($foreignKey === null) {
            $this->db->query(
                'ALTER TABLE `users` ADD CONSTRAINT `users_role_fk` FOREIGN KEY (`role`) REFERENCES `roles` (`role_key`) ON UPDATE CASCADE ON DELETE RESTRICT'
            );
        }
        if (! $this->db->fieldExists('archived_at', 'products')) {
            $this->forge->addColumn('products', [
                'archived_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
        }

        $this->forge->addField([
            'user_id' => ['type' => 'INT', 'unsigned' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey(['user_id', 'branch_id']);
        $this->forge->addKey('branch_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('user_branch_assignments', true);
        $this->db->query(
            'INSERT IGNORE INTO `user_branch_assignments` (`user_id`, `branch_id`, `created_at`) SELECT `id`, `branch_id`, NOW() FROM `users`'
        );

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'actor_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'event_type' => ['type' => 'VARCHAR', 'constraint' => 64],
            'target_type' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'target_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'details' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['event_type', 'created_at']);
        $this->forge->addForeignKey('actor_id', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('audit_logs', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'inventory_item_id' => ['type' => 'INT', 'unsigned' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'actor_id' => ['type' => 'INT', 'unsigned' => true],
            'movement_type' => ['type' => 'VARCHAR', 'constraint' => 8],
            'quantity' => ['type' => 'INT', 'unsigned' => true],
            'notes' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['branch_id', 'created_at']);
        $this->forge->addForeignKey('inventory_item_id', 'inventory_items', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('actor_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('inventory_transactions', true);
    }

    public function down()
    {
        $this->forge->dropTable('inventory_transactions', true);
        $this->forge->dropTable('audit_logs', true);
        $this->forge->dropTable('user_branch_assignments', true);
        $this->db->query('ALTER TABLE `users` DROP FOREIGN KEY `users_role_fk`');
        $this->forge->dropColumn('products', 'archived_at');
        $this->forge->dropTable('roles', true);
    }
}
