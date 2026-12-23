<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBranchAddress extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('address', 'branches')) {
            $this->forge->addColumn('branches', [
                'address' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'logo_path',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('address', 'branches')) {
            $this->forge->dropColumn('branches', 'address');
        }
    }
}
