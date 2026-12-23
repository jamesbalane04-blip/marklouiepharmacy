<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBranchTransferApprovals extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('branch_transfers')) {
            $this->forge->addField([
                'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'transfer_date' => ['type' => 'DATE'],
                'source_branch_id' => ['type' => 'INT', 'unsigned' => true],
                'destination_branch_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'inventory_item_id' => ['type' => 'INT', 'unsigned' => true],
                'destination_inventory_item_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'quantity' => ['type' => 'INT', 'unsigned' => true],
                'prepared_by' => ['type' => 'VARCHAR', 'constraint' => 120],
                'requested_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'status' => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'pending'],
                'checked_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'checked_at' => ['type' => 'DATETIME', 'null' => true],
                'decision_note' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'submission_token' => ['type' => 'VARCHAR', 'constraint' => 64],
                'created_at' => ['type' => 'DATETIME'],
                'updated_at' => ['type' => 'DATETIME'],
                'recipient_type' => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'branch'],
                'released_to' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'owner_approved_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'owner_approved_at' => ['type' => 'DATETIME', 'null' => true],
                'admin_approved_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'admin_approved_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addUniqueKey('submission_token');
            $this->forge->addKey(['source_branch_id', 'status']);
            $this->forge->addKey(['destination_branch_id', 'status']);
            $this->forge->createTable('branch_transfers');

            return;
        }

        foreach ($this->approvalFields() as $name => $definition) {
            if (! $this->db->fieldExists($name, 'branch_transfers')) {
                $this->forge->addColumn('branch_transfers', [$name => $definition]);
            }
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('branch_transfers')) {
            return;
        }

        foreach (array_keys($this->approvalFields()) as $name) {
            if ($this->db->fieldExists($name, 'branch_transfers')) {
                $this->forge->dropColumn('branch_transfers', $name);
            }
        }
    }

    private function approvalFields(): array
    {
        return [
            'owner_approved_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'owner_approved_at' => ['type' => 'DATETIME', 'null' => true],
            'admin_approved_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'admin_approved_at' => ['type' => 'DATETIME', 'null' => true],
        ];
    }
}
