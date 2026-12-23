<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddGoogleIdentityAndPasswordReset extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE `users` MODIFY `username` VARCHAR(254) NOT NULL');

        $columns = [
            'google_sub' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'username',
            ],
            'email_verified_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'google_sub',
            ],
            'password_reset_token_hash' => [
                'type'       => 'CHAR',
                'constraint' => 64,
                'null'       => true,
                'after'      => 'email_verified_at',
            ],
            'password_reset_expires_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'password_reset_token_hash',
            ],
        ];
        foreach ($columns as $name => $definition) {
            if (! $this->db->fieldExists($name, 'users')) {
                $this->forge->addColumn('users', [$name => $definition]);
            }
        }

        $index = $this->db->query(
            'SHOW INDEX FROM `users` WHERE `Key_name` = ?',
            ['users_google_sub_unique']
        )->getRowArray();
        if ($index === null) {
            $this->db->query('ALTER TABLE `users` ADD UNIQUE INDEX `users_google_sub_unique` (`google_sub`)');
        }
    }

    public function down()
    {
        $index = $this->db->query(
            'SHOW INDEX FROM `users` WHERE `Key_name` = ?',
            ['users_google_sub_unique']
        )->getRowArray();
        if ($index !== null) {
            $this->db->query('ALTER TABLE `users` DROP INDEX `users_google_sub_unique`');
        }

        $this->forge->dropColumn('users', [
            'google_sub',
            'email_verified_at',
            'password_reset_token_hash',
            'password_reset_expires_at',
        ]);
    }
}
