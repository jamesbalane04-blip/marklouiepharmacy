<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFirstNameToUsers extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('first_name', 'users')) {
            $this->forge->addColumn('users', [
                'first_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                    'after'      => 'username',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('first_name', 'users')) {
            $this->forge->dropColumn('users', 'first_name');
        }
    }
}
