<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBranchLogos extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('logo_path', 'branches')) {
            $this->forge->addColumn('branches', [
                'logo_path' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'name',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('logo_path', 'branches')) {
            $this->forge->dropColumn('branches', 'logo_path');
        }
    }
}