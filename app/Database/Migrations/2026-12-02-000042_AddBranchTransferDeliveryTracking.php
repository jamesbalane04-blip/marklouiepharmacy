<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBranchTransferDeliveryTracking extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('branch_transfers')) {
            return;
        }

        foreach ($this->deliveryFields() as $name => $definition) {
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

        foreach (array_keys($this->deliveryFields()) as $name) {
            if ($this->db->fieldExists($name, 'branch_transfers')) {
                $this->forge->dropColumn('branch_transfers', $name);
            }
        }
    }

    private function deliveryFields(): array
    {
        return [
            'delivered_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'delivered_at' => ['type' => 'DATETIME', 'null' => true],
        ];
    }
}
