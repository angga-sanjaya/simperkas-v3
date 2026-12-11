<?php

namespace App\Services;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * TransaksiServiceTest — test fungsional NYATA untuk state machine transaksi.
 *
 * Berjalan di DB test terpisah (konfigurasi `tests` -> MySQL `simperkas_v3_test`,
 * lihat app/Config/Database.php) sehingga TIDAK menyentuh data produksi.
 * Migrasi App (13 tabel) dijalankan + fixture minimal di-seed per kelas test.
 *
 * Menjalankan: vendor\bin\phpunit tests/app/Services/TransaksiServiceTest.php
 */
final class TransaksiServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';   // migrasi app/Database/Migrations
    protected $migrate   = true;
    protected $refresh   = true;
    protected $seed      = '';      // fixture di-seed manual di setUp

    private TransaksiService $svc;
    private int $idBarang;
    private int $idSantri;
    private int $adminId;
    private int $pengurusId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->insertFixture();

        $this->svc = new TransaksiService($this->db);

        $this->idBarang   = (int) $this->db->table('barang')->where('kode', 'BRGTST01')->get()->getRow()->id;
        $this->idSantri   = (int) $this->db->table('santri')->where('nama_santri', 'Test Santri')->get()->getRow()->id;
        $this->adminId    = (int) $this->db->table('users')->where('username', 'supertest')->get()->getRow()->id;
        $this->pengurusId = (int) $this->db->table('users')->where('username', 'pengurustest')->get()->getRow()->id;
    }

    private function insertFixture(): void
    {
        $this->db->table('roles')->insertBatch([
            ['name' => 'super_admin', 'description' => 'Super Admin'],
            ['name' => 'pengurus', 'description' => 'Pengurus'],
            ['name' => 'santri', 'description' => 'Santri'],
        ]);
        $roleSuper = (int) $this->db->table('roles')->where('name', 'super_admin')->get()->getRow()->id;
        $rolePeng  = (int) $this->db->table('roles')->where('name', 'pengurus')->get()->getRow()->id;

        $hash = password_hash('TestPassword@2026', PASSWORD_BCRYPT, ['cost' => 12]);
        $this->db->table('users')->insertBatch([
            ['role_id' => $roleSuper, 'fullname' => 'Super Test', 'gender' => 'Laki-laki', 'birth_date' => '1990-01-01',
             'address' => 'Pesantren', 'whatsapp' => '081', 'username' => 'supertest', 'password' => $hash, 'auth_provider' => 'manual'],
            ['role_id' => $rolePeng, 'fullname' => 'Pengurus Test', 'gender' => 'Laki-laki', 'birth_date' => '1990-01-01',
             'address' => 'Pesantren', 'whatsapp' => '082', 'username' => 'pengurustest', 'password' => $hash, 'auth_provider' => 'manual'],
        ]);

        $this->db->table('barang')->insert([
            'kode' => 'BRGTST01', 'nama_barang' => 'Test Barang', 'kategori' => 'Test',
            'jumlah_awal' => 10, 'jumlah_tersedia' => 10,
        ]);
        $this->db->table('santri')->insert(['nama_santri' => 'Test Santri', 'nomor_kamar' => '99']);
    }

    private function stok(): int
    {
        return (int) $this->db->query('SELECT jumlah_tersedia FROM barang WHERE id = ?', [$this->idBarang])->getRow()->jumlah_tersedia;
    }

    private function row(int $id): object
    {
        return $this->db->query('SELECT * FROM transaksi WHERE id = ?', [$id])->getRow();
    }

    public function testPinjamReducesStock(): void
    {
        $id = $this->svc->pinjam([
            'id_santri' => $this->idSantri, 'id_barang' => $this->idBarang, 'jumlah_pinjam' => 3,
            'tanggal_pinjam' => date('Y-m-d'), 'tanggal_deadline' => null, 'id_user' => $this->adminId,
        ]);

        $this->assertSame(7, $this->stok());
        $this->assertSame('Dipinjam', $this->row($id)->status);
    }

    public function testOversellIsRejected(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Stok tidak mencukupi');

        $this->svc->pinjam([
            'id_santri' => $this->idSantri, 'id_barang' => $this->idBarang, 'jumlah_pinjam' => 11,
            'tanggal_pinjam' => date('Y-m-d'), 'tanggal_deadline' => null, 'id_user' => $this->adminId,
        ]);
    }

    public function testPartialReturnSetsStatusSebagian(): void
    {
        $id = $this->svc->pinjam([
            'id_santri' => $this->idSantri, 'id_barang' => $this->idBarang, 'jumlah_pinjam' => 4,
            'tanggal_pinjam' => date('Y-m-d'), 'tanggal_deadline' => null, 'id_user' => $this->adminId,
        ]);

        $this->svc->kembali([
            'id_transaksi' => $id, 'jumlah_kembali' => 2, 'tanggal_kembali' => date('Y-m-d'),
            'kondisi_kembali' => 'Baik', 'id_user' => $this->adminId,
        ]);

        $row = $this->row($id);
        $this->assertSame('Sebagian', $row->status);
        $this->assertSame(2, (int) $row->jumlah_kembali);
        $this->assertSame(8, $this->stok()); // 10 - 4 + 2
    }

    public function testRusakBeratDoesNotAddStock(): void
    {
        $id = $this->svc->pinjam([
            'id_santri' => $this->idSantri, 'id_barang' => $this->idBarang, 'jumlah_pinjam' => 2,
            'tanggal_pinjam' => date('Y-m-d'), 'tanggal_deadline' => null, 'id_user' => $this->adminId,
        ]);

        $this->svc->kembali([
            'id_transaksi' => $id, 'jumlah_kembali' => 2, 'tanggal_kembali' => date('Y-m-d'),
            'kondisi_kembali' => 'Rusak Berat', 'id_user' => $this->adminId,
        ]);

        $this->assertSame('Dikembalikan', $this->row($id)->status);
        $this->assertSame(8, $this->stok()); // 10 - 2 + 0 (rusak berat tidak menambah)
    }

    public function testVoidRestoresRemainingStock(): void
    {
        $id = $this->svc->pinjam([
            'id_santri' => $this->idSantri, 'id_barang' => $this->idBarang, 'jumlah_pinjam' => 3,
            'tanggal_pinjam' => date('Y-m-d'), 'tanggal_deadline' => null, 'id_user' => $this->adminId,
        ]);
        $stokSebelumVoid = $this->stok(); // 7

        $this->svc->ajukanPembatalan($id, $this->pengurusId, 'Test ajukan');
        $this->assertSame('Menunggu Pembatalan', $this->row($id)->status);

        $this->svc->void($id, $this->adminId, 'Test void disetujui');

        $row = $this->row($id);
        $this->assertSame('Dibatalkan', $row->status);
        $this->assertSame($this->adminId, (int) $row->cancelled_by);
        $this->assertSame($stokSebelumVoid + 3, $this->stok()); // stok dipulihkan penuh
    }

    public function testVoidOnFinalStatusIsRejected(): void
    {
        $id = $this->svc->pinjam([
            'id_santri' => $this->idSantri, 'id_barang' => $this->idBarang, 'jumlah_pinjam' => 1,
            'tanggal_pinjam' => date('Y-m-d'), 'tanggal_deadline' => null, 'id_user' => $this->adminId,
        ]);
        // Kembalikan penuh -> status Dikembalikan (final).
        $this->svc->kembali([
            'id_transaksi' => $id, 'jumlah_kembali' => 1, 'tanggal_kembali' => date('Y-m-d'),
            'kondisi_kembali' => 'Baik', 'id_user' => $this->adminId,
        ]);

        $this->assertSame('Dikembalikan', $this->row($id)->status);

        $this->expectException(\RuntimeException::class);
        $this->svc->void($id, $this->adminId, 'ilegal');
    }

    public function testTolakRestoresOriginalStatus(): void
    {
        $id = $this->svc->pinjam([
            'id_santri' => $this->idSantri, 'id_barang' => $this->idBarang, 'jumlah_pinjam' => 2,
            'tanggal_pinjam' => date('Y-m-d'), 'tanggal_deadline' => null, 'id_user' => $this->adminId,
        ]);
        $this->svc->ajukanPembatalan($id, $this->pengurusId, 'Test tolak');
        $this->svc->tolakPembatalan($id, $this->adminId, 'Data valid');

        $this->assertSame('Dipinjam', $this->row($id)->status);
    }

    public function testNextKodeUsesNumericMaxId(): void
    {
        // Anti-lexicographic bug: kode dari MAX(id), bukan MAX(kode) string.
        $kode   = $this->svc->nextKode();
        $maxId  = (int) $this->db->query('SELECT MAX(id) m FROM transaksi')->getRow()->m;
        $expect = 'TRX' . date('Ymd') . str_pad((string) ($maxId + 1), 3, '0', STR_PAD_LEFT);

        $this->assertSame($expect, $kode);
    }
}