<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProductImagePath extends Migration
{
    public function up()
    {
        $this->forge->addColumn('products', [
            'image_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'category',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('products', 'image_path');
    }
}
