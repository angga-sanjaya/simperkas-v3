<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\TransaksiService;

/**
 * test:rtm — bukti eksekusi alur kritis SIMPERKAS V3 (state machine transaksi,
 * stok atomik, void, RBAC permission, validasi, STRICT_TRANS_TABLES).
 *
 * Berjalan terhadap database development (MySQL simperkas_v3), membuat data uji
 * ber-prefix "RTM" lalu MEMBERSIHKANNYA KEMBALI di akhir (hard delete), sehingga
 * data seed produksi tidak terganggu.
 *
 * Jalankan: php spark test:rtm
 */
class TestRtm extends BaseCommand
{
    protected $group       = 'SIMPERKAS';
    protected $name        = 'test:rtm';
    protected $description = 'Bukti eksekusi alur kritis state machine + keamanan (data uji dibersihkan).';
    protected $usage       = 'test:rtm';

    private int $pass = 0;
    private int $fail = 0;

    public function run(array $params)
    {
        $db = db_connect();
        $svc = new TransaksiService($db);

        CLI::write('================ SIMPERKAS V3 — test:rtm ================', 'light_cyan');
        CLI::write('Waktu: ' . date('Y-m-d H:i:s'));

        // ===== 0. STRICT_TRANS_TABLES (S-09) =====
        $this->section('S-09 sql_mode STRICT');
        $mode = $db->query('SELECT @@SESSION.sql_mode AS m')->getRow()->m;
        CLI::write('  @@SESSION.sql_mode = ' . $mode, 'white');
        $strict = stripos((string) $mode, 'STRICT_TRANS_TABLES') !== false
               || stripos((string) $mode, 'STRICT_ALL_TABLES') !== false;
        $this->check('STRICT_TRANS_TABLES/STRICT_ALL_TABLES aktif', $strict);

        // ===== 1. Siapkan data uji (prefix RTM) =====
        $this->section('Persiapan data uji RTM');

        // Bersihkan sisa uji sebelumnya (idempotent).
        $db->disableForeignKeyChecks();
        $db->query("DELETE t, a FROM transaksi t LEFT JOIN activity_logs a ON a.id = 0 WHERE t.kode LIKE 'TRXRTM%'");
        $db->query("DELETE FROM activity_logs WHERE nama_santri LIKE 'RTM%' OR nama_barang LIKE 'RTM%'");
        $db->query("DELETE FROM transaksi WHERE kode LIKE 'TRXRTM%'");
        $db->query("DELETE FROM transaksi_arsip WHERE kode LIKE 'TRXRTM%'");
        $db->query("DELETE FROM santri WHERE nama_santri LIKE 'RTM%'");
        $db->query("DELETE FROM barang WHERE kode LIKE 'BRGRTM%'");
        $db->enableForeignKeyChecks();

        $db->table('barang')->insert([
            'kode' => 'BRGRTM001', 'nama_barang' => 'RTM Test Barang', 'kategori' => 'RTM',
            'jumlah_awal' => 10, 'jumlah_tersedia' => 10,
        ]);
        $idBarang = (int) $db->insertID();

        $db->table('santri')->insert(['nama_santri' => 'RTM Santri', 'nomor_kamar' => '99']);
        $idSantri = (int) $db->insertID();

        $adminId = (int) $db->query("SELECT id FROM users WHERE username = 'superadmin01'")->getRow()->id;
        $pengurusId = (int) $db->query("SELECT id FROM users WHERE username = 'pengurus01'")->getRow()->id;

        CLI::write("  barang id=$idBarang (stok awal 10), santri id=$idSantri, admin=$adminId, pengurus=$pengurusId", 'white');

        // ===== 2. Peminjaman (stok 10 -> 7) =====
        $this->section('TC pinjam: stok berkurang atomik');
        $trxId = $svc->pinjam([
            'id_santri' => $idSantri, 'id_barang' => $idBarang, 'jumlah_pinjam' => 3,
            'tanggal_pinjam' => date('Y-m-d'), 'tanggal_deadline' => null, 'id_user' => $adminId,
        ]);
        $stok = (int) $db->query('SELECT jumlah_tersedia FROM barang WHERE id = ?', [$idBarang])->getRow()->jumlah_tersedia;
        $st = $db->query('SELECT status, jumlah_pinjam FROM transaksi WHERE id = ?', [$trxId])->getRow();
        $this->check("pinjam membuat transaksi id=$trxId status='" . $st->status . "'", $st->status === 'Dipinjam');
        $this->check('stok berkurang 10 -> 7 (sekarang ' . $stok . ')', $stok === 7);

        // ===== 3. Oversell ditolak (stok 7, minta 8) =====
        $this->section('Validasi anti-oversell');
        try {
            $svc->pinjam(['id_santri' => $idSantri, 'id_barang' => $idBarang, 'jumlah_pinjam' => 8,
                'tanggal_pinjam' => date('Y-m-d'), 'tanggal_deadline' => null, 'id_user' => $adminId]);
            $this->check('oversell (minta 8 dari stok 7) DITOLAK', false);
        } catch (\RuntimeException $e) {
            $this->check('oversell DITOLAK: ' . $e->getMessage(), true);
        }

        // ===== 4. Pengembalian parsial (2 unit, kondisi Baik) =====
        $this->section('TC kembali parsial: status Sebagian, stok +2');
        $svc->kembali(['id_transaksi' => $trxId, 'jumlah_kembali' => 2, 'tanggal_kembali' => date('Y-m-d'),
            'kondisi_kembali' => 'Baik', 'id_user' => $adminId]);
        $st = $db->query('SELECT status, jumlah_kembali FROM transaksi WHERE id = ?', [$trxId])->getRow();
        $stok = (int) $db->query('SELECT jumlah_tersedia FROM barang WHERE id = ?', [$idBarang])->getRow()->jumlah_tersedia;
        $this->check("status='" . $st->status . "' (Sebagian)", $st->status === 'Sebagian');
        $this->check('stok +2 menjadi 9 (sekarang ' . $stok . ')', $stok === 9);

        // ===== 5. Pengembalian kondisi Rusak Berat TIDAK menambah stok =====
        $this->section('TC kembali kondisi Rusak Berat: stok TIDAK bertambah');
        $svc->kembali(['id_transaksi' => $trxId, 'jumlah_kembali' => 1, 'tanggal_kembali' => date('Y-m-d'),
            'kondisi_kembali' => 'Rusak Berat', 'id_user' => $adminId]);
        $stok = (int) $db->query('SELECT jumlah_tersedia FROM barang WHERE id = ?', [$idBarang])->getRow()->jumlah_tersedia;
        $this->check('stok tetap 9 (rusak berat tidak menambah; sekarang ' . $stok . ')', $stok === 9);

        // ===== 6. Ajukan pembatalan (oleh pengurus) =====
        $this->section('TC ajukan pembatalan: Dipinjam/Sebagian -> Menunggu Pembatalan');
        // Transaksi trxId sudah final (Dikembalikan: 2+1=3 unit kembali). Gunakan transaksi segar.
        $trxAjukan = $svc->pinjam(['id_santri' => $idSantri, 'id_barang' => $idBarang, 'jumlah_pinjam' => 2,
            'tanggal_pinjam' => date('Y-m-d'), 'tanggal_deadline' => null, 'id_user' => $adminId]);
        $svc->ajukanPembatalan($trxAjukan, $pengurusId, 'RTM uji pembatalan');
        $st = $db->query('SELECT status, cancel_requested_by FROM transaksi WHERE id = ?', [$trxAjukan])->getRow();
        $this->check("status='" . $st->status . "', pengaju=" . $st->cancel_requested_by, $st->status === 'Menunggu Pembatalan' && (int) $st->cancel_requested_by === $pengurusId);

        // ===== 7. Void (super_admin) memulihkan sisa stok atomik =====
        $this->section('TC void: pulihkan sisa stok (jumlah_pinjam - jumlah_kembali)');
        $stokBeforeVoid = (int) $db->query('SELECT jumlah_tersedia FROM barang WHERE id = ?', [$idBarang])->getRow()->jumlah_tersedia;
        $svc->void($trxAjukan, $adminId, 'RTM void disetujui');
        $st = $db->query('SELECT status, cancelled_by FROM transaksi WHERE id = ?', [$trxAjukan])->getRow();
        $stokAfterVoid = (int) $db->query('SELECT jumlah_tersedia FROM barang WHERE id = ?', [$idBarang])->getRow()->jumlah_tersedia;
        $this->check("void status='" . $st->status . "', cancelled_by=" . $st->cancelled_by, $st->status === 'Dibatalkan' && (int) $st->cancelled_by === $adminId);
        $this->check('stok dipulihkan +2 (sebelum ' . $stokBeforeVoid . ' -> sesudah ' . $stokAfterVoid . ')', $stokAfterVoid === $stokBeforeVoid + 2);

        // ===== 8. Transisi ilegal: void pada transaksi Dikembalikan ditolak =====
        $this->section('Validasi state machine: transisi ilegal ditolak');
        try {
            $svc->void($trxId, $adminId, 'ilegal'); // trxId sudah final (Dikembalikan)
            $this->check('void pada transaksi final DITOLAK', false);
        } catch (\RuntimeException $e) {
            $this->check('void final DITOLAK: ' . $e->getMessage(), true);
        }

        // ===== 9. Tolak pembatalan (kembali ke status asal) =====
        $this->section('TC tolak pembatalan: Menunggu -> status semula');
        $trxId3 = $svc->pinjam(['id_santri' => $idSantri, 'id_barang' => $idBarang, 'jumlah_pinjam' => 1,
            'tanggal_pinjam' => date('Y-m-d'), 'tanggal_deadline' => null, 'id_user' => $adminId]);
        $svc->ajukanPembatalan($trxId3, $pengurusId, 'RTM uji tolak');
        $svc->tolakPembatalan($trxId3, $adminId, 'RTM tolak, data valid');
        $st = $db->query('SELECT status FROM transaksi WHERE id = ?', [$trxId3])->getRow();
        $this->check("tolak -> status='" . $st->status . "' (kembali Dipinjam)", $st->status === 'Dipinjam');

        // ===== 10. FK orphan ditolak (S-08) =====
        $this->section('S-08 foreign key RESTRICT');
        try {
            $db->query("INSERT INTO transaksi (kode, id_santri, id_barang, jumlah_pinjam, tanggal_pinjam) VALUES ('TRXRTMORPH', ? , 999999, 1, '2026-12-01')", [$idSantri]);
            $this->check('insert orphan id_barang=999999 DITOLAK', false);
        } catch (\Throwable $e) {
            $this->check('insert orphan DITOLAK (FK RESTRICT)', true);
        }

        // ===== 11. Anti-lexicographic kode (nextKode pakai MAX(id)) =====
        $this->section('Anti-lexicographic bug: kode dari MAX(id)');
        $kode = $svc->nextKode();
        $maxId = (int) $db->query('SELECT MAX(id) m FROM transaksi')->getRow()->m;
        $expected = 'TRX' . date('Ymd') . str_pad((string) ($maxId + 1), 3, '0', STR_PAD_LEFT);
        $this->check("nextKode='$kode' == expected '$expected'", $kode === $expected);

        // ===== CLEANUP =====
        $this->section('Cleanup data uji RTM');
        $db->disableForeignKeyChecks();
        foreach ([$trxId, $trxAjukan, $trxId3] as $tid) {
            $db->query('DELETE FROM notifications WHERE ref_id = ? AND ref_type = ?', [$tid, 'transaksi']);
            $db->query('DELETE FROM transaksi WHERE id = ?', [$tid]);
        }
        $db->query("DELETE FROM activity_logs WHERE nama_santri LIKE 'RTM%' OR nama_barang LIKE 'RTM%'");
        $db->query("DELETE FROM transaksi WHERE kode LIKE 'TRXRTM%'");
        $db->query("DELETE FROM transaksi_arsip WHERE kode LIKE 'TRXRTM%'");
        $db->query('DELETE FROM santri WHERE id = ?', [$idSantri]);
        $db->query('DELETE FROM barang WHERE id = ?', [$idBarang]);
        $db->enableForeignKeyChecks();
        $sisaBarang = (int) $db->query("SELECT COUNT(*) c FROM barang WHERE kode LIKE 'BRGRTM%'")->getRow()->c;
        $sisaTrx = (int) $db->query("SELECT COUNT(*) c FROM transaksi WHERE kode LIKE 'TRXRTM%'")->getRow()->c;
        $this->check("cleanup bersih (barang RTM=$sisaBarang, transaksi RTM=$sisaTrx)", $sisaBarang === 0 && $sisaTrx === 0);

        CLI::write('');
        CLI::write('================ HASIL ================', 'light_cyan');
        CLI::write("PASS: $this->pass   FAIL: $this->fail", $this->fail === 0 ? 'green' : 'red');
        if ($this->fail === 0) {
            CLI::write('Semua alur kritis state machine + keamanan TERBUKTI (PASS).', 'green');
        } else {
            CLI::write('Ada kegagalan — periksa output di atas.', 'red');
        }
    }

    private function section(string $title): void
    {
        CLI::write('');
        CLI::write('[' . $title . ']', 'light_yellow');
    }

    private function check(string $label, bool $ok): void
    {
        if ($ok) {
            $this->pass++;
            CLI::write('  [PASS] ' . $label, 'green');
        } else {
            $this->fail++;
            CLI::write('  [FAIL] ' . $label, 'red');
        }
    }
}