<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateUsers extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'role_id'             => ['type' => 'BIGINT', 'unsigned' => true],
            'fullname'            => ['type' => 'VARCHAR', 'constraint' => 150],
            'gender'              => ['type' => 'ENUM', 'constraint' => ['Laki-laki', 'Perempuan']],
            'birth_date'          => ['type' => 'DATE'],
            'address'             => ['type' => 'TEXT'],
            'whatsapp'            => ['type' => 'VARCHAR', 'constraint' => 30],
            'email'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'unique' => true],
            'username'            => ['type' => 'VARCHAR', 'constraint' => 100, 'unique' => true],
            'password'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'google_id'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'auth_provider'       => ['type' => 'ENUM', 'constraint' => ['manual', 'google', 'both'], 'default' => 'manual'],
            'avatar_url'          => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'remember_token'      => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'remember_expires_at' => ['type' => 'DATETIME', 'null' => true],
            'is_active'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'          => ['type' => 'DATETIME', 'default' => new RawSql('CURRENT_TIMESTAMP')],
            'updated_at'          => 'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
            'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('role_id', false, false, 'idx_users_role');
        $this->forge->addKey('username', false, false, 'idx_users_username');
        $this->forge->addKey('email', false, false, 'idx_users_email');
        $this->forge->addForeignKey('role_id', 'roles', 'id', '', 'RESTRICT', 'fk_users_role');
        $this->forge->createTable('users');
    }

    public function down()
    {
        $this->forge->dropTable('users');
    }
}
