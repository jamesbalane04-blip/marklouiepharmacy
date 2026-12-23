<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddStockInBatchAndSubmissionDetails extends Migration
{
    public function up()
    {
        $columns = [];
        if (! $this->db->fieldExists('batch_number', 'inventory_transactions')) {
            $columns['batch_number'] = [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ];
        }
        if (! $this->db->fieldExists('expiry', 'inventory_transactions')) {
            $columns['expiry'] = [
                'type' => 'DATE',
                'null' => true,
            ];
        }
        if (! $this->db->fieldExists('submission_token', 'inventory_transactions')) {
            $columns['submission_token'] = [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ];
        }
        if ($columns !== []) {
            $this->forge->addColumn('inventory_transactions', $columns);
        }

        if (! array_key_exists('inventory_transactions_submission_token_unique', $this->db->getIndexData('inventory_transactions'))) {
            $this->forge->addUniqueKey('submission_token', 'inventory_transactions_submission_token_unique');
            $this->forge->processIndexes('inventory_transactions');
        }
    }

    public function down()
    {
        if (array_key_exists('inventory_transactions_submission_token_unique', $this->db->getIndexData('inventory_transactions'))) {
            $this->forge->dropKey('inventory_transactions', 'inventory_transactions_submission_token_unique');
        }
        $columns = [];
        foreach (['submission_token', 'batch_number', 'expiry'] as $column) {
            if ($this->db->fieldExists($column, 'inventory_transactions')) {
                $columns[] = $column;
            }
        }
        if ($columns !== []) {
            $this->forge->dropColumn('inventory_transactions', $columns);
        }
    }
}
