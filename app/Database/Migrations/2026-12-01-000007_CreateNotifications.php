<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateNotifications extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'id_user'    => ['type' => 'BIGINT', 'unsigned' => true],
            'title'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'body'       => ['type' => 'TEXT', 'null' => true],
            'type'       => ['type' => 'ENUM', 'constraint' => ['pinjam', 'kembali', 'stok', 'jatuh_tempo', 'pembatalan', 'system'], 'default' => 'system'],
            'ref_type'   => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'ref_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'is_read'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'read_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'default' => new RawSql('CURRENT_TIMESTAMP')],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['id_user', 'is_read'], false, false, 'idx_notif_user_read');
        $this->forge->addKey('created_at', false, false, 'idx_notif_created');
        $this->forge->addForeignKey('id_user', 'users', 'id', '', 'CASCADE', 'fk_notif_user');
        $this->forge->createTable('notifications');
    }

    public function down()
    {
        $this->forge->dropTable('notifications');
    }
}
