<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * TransaksiService — satu-satunya tempat mutasi stok & status transaksi.
 *
 * Aturan inti (architecture-overview.md §2, PRD §2.5, B14):
 *  - Semua mutasi stok/status berjalan dalam transaksi DB + SELECT ... FOR UPDATE
 *    (anti race condition: oversell & double restore).
 *  - Setiap mutasi menulis activity_logs + (bila relevan) notifications in-app.
 *  - Tidak ada DELETE fisik: koreksi lewat void + transaksi baru (immutable ledger).
 *
 * Semua method melempar \RuntimeException bila ada pelanggaran aturan; controller
 * bertanggung jawab menangkap dan menampilkan pesan ke pengguna.
 */
class TransaksiService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Buat kode transaksi baru (TRX + YYYYMMDD + 3 digit urut).
     * Anti lexicographic bug: urutan diambil dari MAX(id) auto-increment,
     * bukan MAX(kode) string.
     */
    public function nextKode(): string
    {
        $row = $this->db->query('SELECT MAX(id) AS max_id FROM transaksi')->getRow();
        $next = ((int) ($row->max_id ?? 0)) + 1;

        return 'TRX' . date('Ymd') . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Peminjaman baru.
     *
     * @param array{id_santri:int,id_barang:int,jumlah_pinjam:int,tanggal_pinjam:string,tanggal_deadline:?string,id_user:int} $d
     * @return int id transaksi baru
     * @throws \RuntimeException
     */
    public function pinjam(array $d): int
    {
        $idUser = (int) $d['id_user'];
        $jumlah = (int) $d['jumlah_pinjam'];

        $this->db->transStart();

        // Kunci baris barang (anti oversell).
        $barang = $this->db->query(
            'SELECT id, nama_barang, kode, jumlah_tersedia FROM barang WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
            [(int) $d['id_barang']]
        )->getRow();

        if ($barang === null) {
            $this->db->transRollback();
            throw new \RuntimeException('Barang tidak ditemukan.');
        }

        if ((int) $barang->jumlah_tersedia < $jumlah) {
            $this->db->transRollback();
            throw new \RuntimeException('Stok tidak mencukupi. Tersedia hanya ' . (int) $barang->jumlah_tersedia . ' unit.');
        }

        // Kunci & pastikan santri valid.
        $santri = $this->db->query(
            'SELECT id, nama_santri, nomor_kamar FROM santri WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
            [(int) $d['id_santri']]
        )->getRow();

        if ($santri === null) {
            $this->db->transRollback();
            throw new \RuntimeException('Santri tidak ditemukan.');
        }

        $kode = $this->nextKode();

        $this->db->table('transaksi')->insert([
            'kode'             => $kode,
            'id_santri'        => (int) $d['id_santri'],
            'id_barang'        => (int) $d['id_barang'],
            'jumlah_pinjam'    => $jumlah,
            'jumlah_kembali'   => 0,
            'tanggal_pinjam'   => $d['tanggal_pinjam'],
            'tanggal_deadline' => ($d['tanggal_deadline'] !== '' && $d['tanggal_deadline'] !== null) ? $d['tanggal_deadline'] : null,
            'tanggal_kembali'  => null,
            'kondisi_kembali'  => null,
            'admin_pinjam'     => $idUser,
            'admin_kembali'    => null,
            'status'           => 'Dipinjam',
        ]);
        $trxId = (int) $this->db->insertID();

        // Kurangi stok.
        $this->db->query(
            'UPDATE barang SET jumlah_tersedia = jumlah_tersedia - ? WHERE id = ?',
            [$jumlah, (int) $d['id_barang']]
        );

        $this->log($idUser, 'Peminjaman baru', [
            'nama_santri'  => $santri->nama_santri,
            'nomor_kamar'  => $santri->nomor_kamar,
            'nama_barang'  => $barang->nama_barang,
            'jumlah_barang' => $jumlah,
        ], 'Membuat peminjaman ' . $kode . ': ' . $santri->nama_santri . ' (Kamar ' . $santri->nomor_kamar . ') meminjam ' . $jumlah . 'x ' . $barang->nama_barang . '.');

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Gagal menyimpan peminjaman.');
        }

        // Trigger hybrid di luar transaksi (komit aman): peminjaman + cek stok habis.
        try {
            $this->notifService()->triggerPinjam(
                $kode,
                $santri->nama_santri,
                $santri->nomor_kamar,
                $barang->nama_barang,
                $jumlah,
                $trxId,
                $idUser
            );

            // Stok jadi 0 -> notifikasi stok habis (B12 / TC185).
            $sisaStok = (int) $this->db->query(
                'SELECT jumlah_tersedia FROM barang WHERE id = ?',
                [(int) $d['id_barang']]
            )->getRow()->jumlah_tersedia ?? -1;

            if ($sisaStok === 0) {
                $this->notifService()->triggerStokHabis($barang->kode, $barang->nama_barang, (int) $d['id_barang']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Trigger notifikasi peminjaman gagal: ' . $e->getMessage());
        }

        return $trxId;
    }

    /**
     * Pengembalian (parsial/penuh).
     *
     * @param array{id_transaksi:int,jumlah_kembali:int,tanggal_kembali:string,kondisi_kembali:string,id_user:int} $d
     * @return void
     * @throws \RuntimeException
     */
    public function kembali(array $d): void
    {
        $idUser   = (int) $d['id_user'];
        $jmlKembali = (int) $d['jumlah_kembali'];
        $kondisi  = $d['kondisi_kembali'];

        $this->db->transStart();

        $trx = $this->db->query(
            'SELECT * FROM transaksi WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
            [(int) $d['id_transaksi']]
        )->getRow();

        if ($trx === null) {
            $this->db->transRollback();
            throw new \RuntimeException('Transaksi tidak ditemukan.');
        }

        if (! in_array($trx->status, ['Dipinjam', 'Sebagian'], true)) {
            $this->db->transRollback();
            throw new \RuntimeException('Transaksi dengan status "' . $trx->status . '" tidak dapat dikembalikan.');
        }

        $sisa = (int) $trx->jumlah_pinjam - (int) $trx->jumlah_kembali;
        if ($jmlKembali <= 0 || $jmlKembali > $sisa) {
            $this->db->transRollback();
            throw new \RuntimeException('Jumlah kembali tidak valid. Sisa yang bisa dikembalikan: ' . $sisa . ' unit.');
        }

        $barang = $this->db->query(
            'SELECT id, nama_barang FROM barang WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
            [(int) $trx->id_barang]
        )->getRow();

        if ($barang === null) {
            $this->db->transRollback();
            throw new \RuntimeException('Barang terkait tidak ditemukan.');
        }

        $santri = $this->db->query(
            'SELECT nama_santri, nomor_kamar FROM santri WHERE id = ?',
            [(int) $trx->id_santri]
        )->getRow();

        $totalKembali = (int) $trx->jumlah_kembali + $jmlKembali;
        $statusBaru   = ($totalKembali >= (int) $trx->jumlah_pinjam) ? 'Dikembalikan' : 'Sebagian';

        $this->db->table('transaksi')->where('id', (int) $trx->id)->update([
            'jumlah_kembali'  => $totalKembali,
            'tanggal_kembali' => $d['tanggal_kembali'],
            'kondisi_kembali' => $kondisi,
            'admin_kembali'   => $idUser,
            'status'          => $statusBaru,
        ]);

        // Baik / Rusak Ringan -> stok bertambah; Rusak Berat / Hilang -> TIDAK.
        if (in_array($kondisi, ['Baik', 'Rusak Ringan'], true)) {
            $this->db->query(
                'UPDATE barang SET jumlah_tersedia = jumlah_tersedia + ? WHERE id = ?',
                [$jmlKembali, (int) $trx->id_barang]
            );
        }

        $tambah = in_array($kondisi, ['Baik', 'Rusak Ringan'], true)
            ? ' (+' . $jmlKembali . ' stok)'
            : ' (stok TIDAK bertambah: ' . $kondisi . ')';

        $this->log($idUser, 'Pengembalian', [
            'nama_santri'   => $santri ? $santri->nama_santri : null,
            'nomor_kamar'   => $santri ? $santri->nomor_kamar : null,
            'nama_barang'   => $barang->nama_barang,
            'jumlah_barang' => $jmlKembali,
        ], 'Pengembalian ' . $trx->kode . ': ' . $jmlKembali . 'x ' . $barang->nama_barang . ' kondisi ' . $kondisi . ' (' . $totalKembali . '/' . (int) $trx->jumlah_pinjam . ' unit)' . $tambah . '.');

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Gagal menyimpan pengembalian.');
        }

        // Trigger hybrid pengembalian (di luar transaksi).
        try {
            $this->notifService()->triggerKembali(
                $trx->kode,
                $barang->nama_barang,
                $jmlKembali,
                (int) $trx->id,
                $idUser
            );
        } catch (\Throwable $e) {
            log_message('error', 'Trigger notifikasi pengembalian gagal: ' . $e->getMessage());
        }
    }

    /**
     * Ajukan pembatalan (pengurus / super_admin).
     *
     * @return void
     * @throws \RuntimeException
     */
    public function ajukanPembatalan(int $idTransaksi, int $idUser, string $alasan): void
    {
        $this->db->transStart();

        $trx = $this->db->query(
            'SELECT * FROM transaksi WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
            [$idTransaksi]
        )->getRow();

        if ($trx === null) {
            $this->db->transRollback();
            throw new \RuntimeException('Transaksi tidak ditemukan.');
        }

        if (! in_array($trx->status, ['Dipinjam', 'Sebagian'], true)) {
            $this->db->transRollback();
            throw new \RuntimeException('Transaksi dengan status "' . $trx->status . '" tidak dapat diajukan pembatalan.');
        }

        $this->db->table('transaksi')->where('id', $idTransaksi)->update([
            'status'                => 'Menunggu Pembatalan',
            'cancel_requested_by'   => $idUser,
            'cancel_requested_at'   => date('Y-m-d H:i:s'),
            'cancel_request_reason' => $alasan,
        ]);

        $santri = $this->db->query('SELECT nama_santri, nomor_kamar FROM santri WHERE id = ?', [(int) $trx->id_santri])->getRow();
        $barang = $this->db->query('SELECT nama_barang FROM barang WHERE id = ?', [(int) $trx->id_barang])->getRow();

        $this->log($idUser, 'Ajukan pembatalan', [
            'nama_santri'  => $santri ? $santri->nama_santri : null,
            'nomor_kamar'  => $santri ? $santri->nomor_kamar : null,
            'nama_barang'  => $barang ? $barang->nama_barang : null,
        ], 'Mengajukan pembatalan ' . $trx->kode . '. Alasan: ' . $alasan);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Gagal mengajukan pembatalan.');
        }

        // Notifikasi in-app ke seluruh super_admin (di luar transaksi agar FK/komit aman).
        $this->notifySuperAdmin(
            'Pengajuan Pembatalan',
            'Transaksi ' . $trx->kode . ' diajukan pembatalan. Alasan: ' . $alasan,
            $idTransaksi
        );
    }

    /**
     * Eksekusi Void (super_admin) — status Dibatalkan, pulihkan stok atomik, tanpa DELETE.
     *
     * @return void
     * @throws \RuntimeException
     */
    public function void(int $idTransaksi, int $idUser, string $alasan): void
    {
        $this->db->transStart();

        $trx = $this->db->query(
            'SELECT * FROM transaksi WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
            [$idTransaksi]
        )->getRow();

        if ($trx === null) {
            $this->db->transRollback();
            throw new \RuntimeException('Transaksi tidak ditemukan.');
        }

        if ($trx->status !== 'Menunggu Pembatalan') {
            $this->db->transRollback();
            throw new \RuntimeException('Void hanya dapat dilakukan pada transaksi berstatus "Menunggu Pembatalan".');
        }

        $this->db->table('transaksi')->where('id', $idTransaksi)->update([
            'status'        => 'Dibatalkan',
            'cancelled_by'  => $idUser,
            'cancelled_at'  => date('Y-m-d H:i:s'),
            'cancel_reason' => $alasan,
        ]);

        $sisa = (int) $trx->jumlah_pinjam - (int) $trx->jumlah_kembali;

        // Pulihkan stok atomik (jika masih ada sisa yang beredar).
        if ($sisa > 0) {
            $this->db->query(
                'UPDATE barang SET jumlah_tersedia = jumlah_tersedia + ? WHERE id = ?',
                [$sisa, (int) $trx->id_barang]
            );
        }

        $santri = $this->db->query('SELECT nama_santri, nomor_kamar FROM santri WHERE id = ?', [(int) $trx->id_santri])->getRow();
        $barang = $this->db->query('SELECT nama_barang FROM barang WHERE id = ?', [(int) $trx->id_barang])->getRow();

        $this->log($idUser, 'Eksekusi void', [
            'nama_santri'   => $santri ? $santri->nama_santri : null,
            'nomor_kamar'   => $santri ? $santri->nomor_kamar : null,
            'nama_barang'   => $barang ? $barang->nama_barang : null,
            'jumlah_barang' => $sisa,
        ], 'Void ' . $trx->kode . ': ' . $sisa . 'x ' . ($barang->nama_barang ?? '?') . ' dipulihkan stoknya. Alasan: ' . $alasan);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Gagal mengeksekusi void.');
        }

        // Notifikasi ke pengurus pengaju (bila ada) + super_admin lain.
        if ($trx->cancel_requested_by) {
            $this->notifyUser(
                (int) $trx->cancel_requested_by,
                'Pembatalan Disetujui (Void)',
                'Transaksi ' . $trx->kode . ' dibatalkan. Alasan: ' . $alasan,
                $idTransaksi
            );
        }
    }

    /**
     * Tolak pembatalan (super_admin) — kembali ke status asal; alasan ke activity_logs.
     *
     * @return void
     * @throws \RuntimeException
     */
    public function tolakPembatalan(int $idTransaksi, int $idUser, string $alasan): void
    {
        $this->db->transStart();

        $trx = $this->db->query(
            'SELECT * FROM transaksi WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
            [$idTransaksi]
        )->getRow();

        if ($trx === null) {
            $this->db->transRollback();
            throw new \RuntimeException('Transaksi tidak ditemukan.');
        }

        if ($trx->status !== 'Menunggu Pembatalan') {
            $this->db->transRollback();
            throw new \RuntimeException('Penolakan hanya dapat dilakukan pada transaksi berstatus "Menunggu Pembatalan".');
        }

        // Status asal ditentukan dari jumlah kembali (karena transaksi hanya Dipinjam/Sebagian):
        // jumlah_kembali == 0 -> Dipinjam; 0 < jumlah_kembali < jumlah_pinjam -> Sebagian.
        $asal = ((int) $trx->jumlah_kembali === 0) ? 'Dipinjam' : 'Sebagian';
        $pengaju = $trx->cancel_requested_by ? (int) $trx->cancel_requested_by : null;

        $this->db->table('transaksi')->where('id', $idTransaksi)->update([
            'status'                => $asal,
            'cancel_requested_by'   => null,
            'cancel_requested_at'   => null,
            'cancel_request_reason' => null,
        ]);

        $santri = $this->db->query('SELECT nama_santri, nomor_kamar FROM santri WHERE id = ?', [(int) $trx->id_santri])->getRow();
        $barang = $this->db->query('SELECT nama_barang FROM barang WHERE id = ?', [(int) $trx->id_barang])->getRow();

        $this->log($idUser, 'Tolak pembatalan', [
            'nama_santri'  => $santri ? $santri->nama_santri : null,
            'nomor_kamar'  => $santri ? $santri->nomor_kamar : null,
            'nama_barang'  => $barang ? $barang->nama_barang : null,
        ], 'Menolak pembatalan ' . $trx->kode . ' (kembali ke ' . $asal . '). Alasan: ' . $alasan);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Gagal menolak pembatalan.');
        }

        // Notifikasi ke pengurus pengaju.
        if ($pengaju) {
            $this->notifyUser(
                $pengaju,
                'Pembatalan Ditolak',
                'Transaksi ' . $trx->kode . ' kembali ke status ' . $asal . '. Alasan: ' . $alasan,
                $idTransaksi
            );
        }
    }

    // ---------------------------------------------------------------------
    // Helper: log & notifikasi
    // ---------------------------------------------------------------------

    /**
     * Tulis activity_logs (denormalisasi ringkas).
     *
     * @param array{aktivitas?:string,nama_santri?:?string,nomor_kamar?:?string,nama_barang?:?string,jumlah_barang?:?int} $meta
     */
    protected function log(int $idUser, string $jenis, array $meta, string $aktivitas): void
    {
        $this->db->table('activity_logs')->insert([
            'id_user'       => $idUser,
            'aktivitas'     => $aktivitas,
            'nama_santri'   => $meta['nama_santri'] ?? null,
            'nomor_kamar'   => $meta['nomor_kamar'] ?? null,
            'nama_barang'   => $meta['nama_barang'] ?? null,
            'jumlah_barang' => $meta['jumlah_barang'] ?? null,
        ]);
    }

    /**
     * Notifikasi in-app + web push (hybrid) ke satu user (B15 hybrid wajib).
     * Delegasikan penuh ke NotifikasiService agar in-app & web push konsisten.
     */
    protected function notifyUser(int $idUser, string $title, string $body, int $refId): void
    {
        try {
            $this->notifService()->triggerPembatalan($idUser, $title, $body, $refId);
        } catch (\Throwable $e) {
            log_message('error', 'Notifikasi pembatalan gagal: ' . $e->getMessage());
        }
    }

    /**
     * Notifikasi in-app + web push (hybrid) ke seluruh super_admin.
     */
    protected function notifySuperAdmin(string $title, string $body, int $refId): void
    {
        $rows = $this->db->query(
            'SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = ? AND u.deleted_at IS NULL',
            ['super_admin']
        )->getResultArray();

        foreach ($rows as $row) {
            $this->notifyUser((int) $row['id'], $title, $body, $refId);
        }
    }

    /**
     * Lazily instantiate NotifikasiService (untuk trigger hybrid).
     */
    protected function notifService(): \App\Services\NotifikasiService
    {
        return new \App\Services\NotifikasiService();
    }
}
