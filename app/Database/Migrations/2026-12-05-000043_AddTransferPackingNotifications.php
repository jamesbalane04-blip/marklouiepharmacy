<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTransferPackingNotifications extends Migration
{
    public function up()
    {
        foreach ($this->transferFields() as $name => $definition) {
            if ($this->db->tableExists('branch_transfers') && ! $this->db->fieldExists($name, 'branch_transfers')) {
                $this->forge->addColumn('branch_transfers', [$name => $definition]);
            }
        }

        if ($this->db->tableExists('user_notifications')) {
            return;
        }

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true],
            'notification_type' => ['type' => 'VARCHAR', 'constraint' => 48],
            'title' => ['type' => 'VARCHAR', 'constraint' => 120],
            'message' => ['type' => 'VARCHAR', 'constraint' => 255],
            'target_type' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'target_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
            'read_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['user_id', 'read_at', 'created_at'], false, false, 'user_notifications_user_read_created_index');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('user_notifications');
    }

    public function down()
    {
        $this->forge->dropTable('user_notifications', true);

        if (! $this->db->tableExists('branch_transfers')) {
            return;
        }

        foreach (array_keys($this->transferFields()) as $name) {
            if ($this->db->fieldExists($name, 'branch_transfers')) {
                $this->forge->dropColumn('branch_transfers', $name);
            }
        }
    }

    private function transferFields(): array
    {
        return [
            'ready_for_delivery_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'ready_for_delivery_at' => ['type' => 'DATETIME', 'null' => true],
        ];
    }
}
