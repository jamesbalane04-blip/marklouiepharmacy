<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AllowDeletingUsersWithHistory extends Migration
{
    private const USER_REFERENCES = [
        ['inventory_transactions', 'actor_id'],
        ['sales', 'actor_id'],
        ['branch_transfers', 'requested_by'],
    ];

    public function up()
    {
        foreach (self::USER_REFERENCES as [$table, $column]) {
            $this->changeUserReference($table, $column, true, 'SET NULL');
        }
    }

    public function down()
    {
        foreach (self::USER_REFERENCES as [$table, $column]) {
            if ($this->db->tableExists($table) && $this->db->fieldExists($column, $table)) {
                $nullCount = $this->db->table($table)->where($column, null)->countAllResults();
                if ($nullCount > 0) {
                    throw new RuntimeException("Cannot restore the required {$table}.{$column} user reference while null history references exist.");
                }
            }
        }

        foreach (self::USER_REFERENCES as [$table, $column]) {
            $this->changeUserReference($table, $column, false, 'RESTRICT');
        }
    }

    private function changeUserReference(string $table, string $column, bool $nullable, string $onDelete): void
    {
        if (! $this->db->tableExists($table) || ! $this->db->fieldExists($column, $table)) {
            return;
        }

        $foreignKey = $this->db->query(
            'SELECT `CONSTRAINT_NAME` FROM `information_schema`.`KEY_COLUMN_USAGE` WHERE `CONSTRAINT_SCHEMA` = DATABASE() AND `TABLE_NAME` = ? AND `COLUMN_NAME` = ? AND `REFERENCED_TABLE_NAME` = ? AND `REFERENCED_COLUMN_NAME` = ?',
            [$table, $column, 'users', 'id']
        )->getRowArray();
        if ($foreignKey === null) {
            throw new RuntimeException("Cannot update {$table}.{$column}: its foreign key to users.id was not found.");
        }

        $this->forge->dropForeignKey($table, $foreignKey['CONSTRAINT_NAME']);
        $this->forge->modifyColumn($table, [
            $column => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => $nullable,
            ],
        ]);
        $this->forge->addForeignKey($column, 'users', 'id', 'CASCADE', $onDelete);
    }
}
