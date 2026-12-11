<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateActivityLogs extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'id_user'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'aktivitas'    => ['type' => 'TEXT'],
            'nama_santri'  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'nomor_kamar'  => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'nama_barang'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'jumlah_barang' => ['type' => 'INT', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'default' => new RawSql('CURRENT_TIMESTAMP')],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('id_user', false, false, 'idx_activity_user');
        $this->forge->addKey('created_at', false, false, 'idx_activity_created');
        $this->forge->addForeignKey('id_user', 'users', 'id', '', 'SET NULL', 'fk_log_user');
        $this->forge->createTable('activity_logs');
    }

    public function down()
    {
        $this->forge->dropTable('activity_logs');
    }
}
