<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInventoryAlertLog extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'inventory_item_id' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'alert_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
            ],
            'fingerprint' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'sent_at' => [
                'type' => 'DATETIME',
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['inventory_item_id', 'alert_type', 'fingerprint'], 'inventory_alert_unique');
        $this->forge->createTable('inventory_alerts', true);
    }

    public function down()
    {
        $this->forge->dropTable('inventory_alerts', true);
    }
}
