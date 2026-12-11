<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateBarang extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'kode'            => ['type' => 'VARCHAR', 'constraint' => 20, 'unique' => true],
            'nama_barang'     => ['type' => 'VARCHAR', 'constraint' => 100],
            'kategori'        => ['type' => 'VARCHAR', 'constraint' => 50],
            'jumlah_awal'     => ['type' => 'INT', 'unsigned' => true],
            'jumlah_tersedia' => ['type' => 'INT', 'unsigned' => true],
            'created_by'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'updated_by'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'default' => new RawSql('CURRENT_TIMESTAMP')],
            'updated_at'      => 'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
            'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('nama_barang', false, false, 'idx_barang_nama');
        $this->forge->addKey('kategori', false, false, 'idx_barang_kategori');
        $this->forge->addForeignKey('created_by', 'users', 'id', '', 'SET NULL', 'fk_barang_created');
        $this->forge->addForeignKey('updated_by', 'users', 'id', '', 'SET NULL', 'fk_barang_updated');
        $this->forge->createTable('barang');

        $this->db->query('ALTER TABLE barang ADD CONSTRAINT chk_barang_stok CHECK (jumlah_tersedia <= jumlah_awal)');
    }

    public function down()
    {
        $this->forge->dropTable('barang');
    }
}
