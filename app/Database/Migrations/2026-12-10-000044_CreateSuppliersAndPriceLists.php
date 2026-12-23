<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSuppliersAndPriceLists extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('suppliers')) {
            $this->forge->addField([
                'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'name' => ['type' => 'VARCHAR', 'constraint' => 120],
                'created_at' => ['type' => 'DATETIME'],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addUniqueKey('name', 'suppliers_name_unique');
            $this->forge->createTable('suppliers');
        }

        $supplierColumns = [
            'label' => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Supplier'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'Active'],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ];
        foreach ($supplierColumns as $name => $definition) {
            if (! $this->db->fieldExists($name, 'suppliers')) {
                $this->forge->addColumn('suppliers', [$name => $definition]);
            }
        }
        if (! $this->db->tableExists('supplier_files')) {
            $this->forge->addField([
                'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'supplier_id' => ['type' => 'INT', 'unsigned' => true],
                'version' => ['type' => 'INT', 'unsigned' => true],
                'original_name' => ['type' => 'VARCHAR', 'constraint' => 255],
                'file_path' => ['type' => 'VARCHAR', 'constraint' => 255],
                'file_type' => ['type' => 'VARCHAR', 'constraint' => 120],
                'file_size' => ['type' => 'INT', 'unsigned' => true],
                'uploaded_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'uploaded_at' => ['type' => 'DATETIME'],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addUniqueKey(['supplier_id', 'version'], 'supplier_files_supplier_version_unique');
            $this->forge->addForeignKey('supplier_id', 'suppliers', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('uploaded_by', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('supplier_files');
        }
    }

    public function down()
    {
        $this->forge->dropTable('supplier_files', true);
        foreach (['created_by', 'updated_at', 'status', 'label'] as $name) {
            if ($this->db->tableExists('suppliers') && $this->db->fieldExists($name, 'suppliers')) {
                $this->forge->dropColumn('suppliers', $name);
            }
        }
    }
}
