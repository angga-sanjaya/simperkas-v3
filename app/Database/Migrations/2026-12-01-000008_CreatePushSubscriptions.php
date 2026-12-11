<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreatePushSubscriptions extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'id_user'    => ['type' => 'BIGINT', 'unsigned' => true],
            'endpoint'   => ['type' => 'TEXT'],
            'p256dh'     => ['type' => 'VARCHAR', 'constraint' => 255],
            'auth'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'created_at' => ['type' => 'DATETIME', 'default' => new RawSql('CURRENT_TIMESTAMP')],
            'updated_at' => 'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('id_user', false, false, 'idx_push_user');
        $this->forge->addForeignKey('id_user', 'users', 'id', '', 'CASCADE', 'fk_push_user');
        $this->forge->createTable('push_subscriptions');
    }

    public function down()
    {
        $this->forge->dropTable('push_subscriptions');
    }
}
