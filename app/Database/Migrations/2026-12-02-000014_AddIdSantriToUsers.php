<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddIdSantriToUsers extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'id_santri' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'role_id',
            ],
        ]);

        // FK nullable ke santri: ON DELETE SET NULL (akun tetap ada meski master santri dihapus).
        // Perlu indeks dulu agar FK bisa dibuat di InnoDB.
        $this->forge->addKey('id_santri', false);
        $this->db->query(
            'ALTER TABLE `users` ADD CONSTRAINT `fk_users_santri` FOREIGN KEY (`id_santri`) REFERENCES `santri`(`id`) ON DELETE SET NULL'
        );
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `users` DROP FOREIGN KEY IF EXISTS `fk_users_santri`');
        $this->forge->dropColumn('users', 'id_santri');
    }
}