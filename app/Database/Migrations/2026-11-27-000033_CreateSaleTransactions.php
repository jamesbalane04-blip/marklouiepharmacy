<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class CreateSaleTransactions extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('sale_transactions')) {
            $this->forge->addField([
                'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'transaction_number' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'submission_token' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
                'branch_id' => ['type' => 'INT', 'unsigned' => true],
                'actor_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'total_amount' => ['type' => 'DECIMAL', 'constraint' => '20,2'],
                'created_at' => ['type' => 'DATETIME'],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addUniqueKey('transaction_number', 'sale_transactions_number_unique');
            $this->forge->addUniqueKey('submission_token', 'sale_transactions_submission_token_unique');
            $this->forge->addKey(['branch_id', 'created_at'], false, false, 'sale_transactions_branch_created_index');
            $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'RESTRICT');
            $this->forge->addForeignKey('actor_id', 'users', 'id', 'CASCADE', 'SET NULL');
            $this->forge->createTable('sale_transactions', true);
        }

        if (! $this->db->fieldExists('transaction_id', 'sales')) {
            $this->forge->addColumn('sales', [
                'transaction_id' => [
                    'type' => 'INT',
                    'unsigned' => true,
                    'null' => true,
                    'after' => 'id',
                ],
            ]);
        }

        $legacySales = $this->db->table('sales')
            ->select('id, branch_id, actor_id, total_amount, created_at')
            ->where('transaction_id', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        foreach ($legacySales as $sale) {
            $transactionNumber = 'POS-LEGACY-' . $sale['id'];
            $existingTransaction = $this->db->table('sale_transactions')
                ->select('id')
                ->where('transaction_number', $transactionNumber)
                ->get()
                ->getRowArray();

            if ($existingTransaction === null) {
                $inserted = $this->db->table('sale_transactions')->insert([
                    'transaction_number' => $transactionNumber,
                    'submission_token' => null,
                    'branch_id' => $sale['branch_id'],
                    'actor_id' => $sale['actor_id'],
                    'total_amount' => $sale['total_amount'],
                    'created_at' => $sale['created_at'],
                ]);
                if ($inserted === false) {
                    throw new RuntimeException('An existing sale could not be migrated to a transaction.');
                }
                $transactionId = (int) $this->db->insertID();
            } else {
                $transactionId = (int) $existingTransaction['id'];
            }

            $updated = $this->db->table('sales')
                ->where('id', $sale['id'])
                ->update(['transaction_id' => $transactionId]);
            if ($updated === false) {
                throw new RuntimeException('An existing sale could not be linked to its transaction.');
            }
        }

        $this->db->query('ALTER TABLE `sales` MODIFY `transaction_id` INT UNSIGNED NOT NULL');

        $indexes = $this->db->getIndexData('sales');
        if (! array_key_exists('sales_transaction_id_index', $indexes)) {
            $this->db->query('ALTER TABLE `sales` ADD INDEX `sales_transaction_id_index` (`transaction_id`)');
        }

        $foreignKey = $this->db->query(
            'SELECT `CONSTRAINT_NAME` FROM `information_schema`.`KEY_COLUMN_USAGE` WHERE `CONSTRAINT_SCHEMA` = DATABASE() AND `TABLE_NAME` = ? AND `CONSTRAINT_NAME` = ?',
            ['sales', 'sales_transaction_id_fk']
        )->getRowArray();
        if ($foreignKey === null) {
            $this->db->query(
                'ALTER TABLE `sales` ADD CONSTRAINT `sales_transaction_id_fk` FOREIGN KEY (`transaction_id`) REFERENCES `sale_transactions` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT'
            );
        }
    }

    public function down()
    {
        $foreignKey = $this->db->query(
            'SELECT `CONSTRAINT_NAME` FROM `information_schema`.`KEY_COLUMN_USAGE` WHERE `CONSTRAINT_SCHEMA` = DATABASE() AND `TABLE_NAME` = ? AND `CONSTRAINT_NAME` = ?',
            ['sales', 'sales_transaction_id_fk']
        )->getRowArray();
        if ($foreignKey !== null) {
            $this->db->query('ALTER TABLE `sales` DROP FOREIGN KEY `sales_transaction_id_fk`');
        }

        if (array_key_exists('sales_transaction_id_index', $this->db->getIndexData('sales'))) {
            $this->db->query('ALTER TABLE `sales` DROP INDEX `sales_transaction_id_index`');
        }
        if ($this->db->fieldExists('transaction_id', 'sales')) {
            $this->forge->dropColumn('sales', 'transaction_id');
        }
        $this->forge->dropTable('sale_transactions', true);
    }
}
