<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateTransaksiArsip extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                    => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'kode'                  => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'id_santri'             => ['type' => 'BIGINT', 'unsigned' => true],
            'id_barang'             => ['type' => 'BIGINT', 'unsigned' => true],
            'jumlah_pinjam'         => ['type' => 'INT', 'unsigned' => true],
            'jumlah_kembali'        => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'tanggal_pinjam'        => ['type' => 'DATE'],
            'tanggal_deadline'      => ['type' => 'DATE', 'null' => true],
            'tanggal_kembali'       => ['type' => 'DATE', 'null' => true],
            'kondisi_kembali'       => ['type' => 'ENUM', 'constraint' => ['Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang'], 'null' => true],
            'admin_pinjam'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'admin_kembali'         => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'status'                => ['type' => 'ENUM', 'constraint' => ['Dipinjam', 'Sebagian', 'Dikembalikan', 'Menunggu Pembatalan', 'Dibatalkan'], 'default' => 'Dipinjam'],
            'cancel_requested_by'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'cancel_requested_at'   => ['type' => 'DATETIME', 'null' => true],
            'cancel_request_reason' => ['type' => 'TEXT', 'null' => true],
            'cancelled_by'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'cancelled_at'          => ['type' => 'DATETIME', 'null' => true],
            'cancel_reason'         => ['type' => 'TEXT', 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'default' => new RawSql('CURRENT_TIMESTAMP')],
            'updated_at'            => 'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
            'deleted_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('status', false, false, 'idx_trx_arsip_status');
        $this->forge->addKey('tanggal_pinjam', false, false, 'idx_trx_arsip_tanggal_pinjam');
        $this->forge->addKey('id_barang', false, false, 'idx_trx_arsip_barang');
        $this->forge->addKey('id_santri', false, false, 'idx_trx_arsip_santri');
        $this->forge->addKey('tanggal_deadline', false, false, 'idx_trx_arsip_deadline');
        // Standalone archive table: same columns/indexes as transaksi, but NO foreign keys.
        $this->forge->createTable('transaksi_arsip');

        $this->db->query('ALTER TABLE transaksi_arsip ADD CONSTRAINT chk_trx_arsip_kembali CHECK (jumlah_kembali <= jumlah_pinjam)');
    }

    public function down()
    {
        $this->forge->dropTable('transaksi_arsip');
    }
}
