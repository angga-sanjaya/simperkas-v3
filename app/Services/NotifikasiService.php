<?php

namespace App\Services;

use App\Models\NotifikasiModel;
use App\Models\PushSubscriptionModel;

/**
 * NotifikasiService — satu pintu untuk mengirim notifikasi hybrid
 * (In-App `notifications` + Out-App Web Push VAPID).
 *
 * Semua trigger menulis in-app terlebih dahulu (selalu jalan), lalu mencoba
 * web push (skip bila `push_notif_enabled()` OFF atau belum ada subscription).
 * Web push TIDAK pernah melempar fatal — kegagalan dicatat di log.
 */
class NotifikasiService
{
    protected NotifikasiModel $notif;
    protected PushService $push;

    public function __construct()
    {
        $this->notif = model(NotifikasiModel::class);
        $this->push  = new PushService();
    }

    /**
     * Kirim notifikasi hybrid ke satu user.
     *
     * @param int $idUser penerima
     * @param array{title:string,body?:string,type?:string,ref_type?:string,ref_id?:int,url?:string} $data
     */
    public function notify(int $idUser, string $title, string $body, string $type = 'system', ?string $refType = null, ?int $refId = null, string $url = '/'): void
    {
        if ($idUser <= 0) {
            return;
        }

        // 1) In-app (selalu).
        $this->notif->create([
            'id_user'  => $idUser,
            'title'    => $title,
            'body'     => $body,
            'type'     => $type,
            'ref_type' => $refType,
            'ref_id'   => $refId,
        ]);

        // 2) Out-app web push (best-effort).
        try {
            $this->push->notify($idUser, $title, $body, $url);
        } catch (\Throwable $e) {
            log_message('error', 'NotifikasiService: web push gagal: ' . $e->getMessage());
        }
    }

    /**
     * Kirim ke seluruh user dengan role tertentu.
     *
     * @return list<int> daftar id_user penerima
     */
    public function notifyRole(string $roleName, string $title, string $body, string $type = 'system', ?string $refType = null, ?int $refId = null, string $url = '/'): array
    {
        $db = db_connect();
        $rows = $db->query(
            'SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = ? AND u.deleted_at IS NULL AND u.is_active = 1',
            [$roleName]
        )->getResultArray();

        $ids = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $ids[] = $id;
            $this->notify($id, $title, $body, $type, $refType, $refId, $url);
        }

        return $ids;
    }

    // ---------------------------------------------------------------------
    // Trigger khusus (hybrid) — dipanggil dari alur bisnis / pseudo-cron
    // ---------------------------------------------------------------------

    /**
     * Peminjaman baru — beri tahu pengurus + super_admin (toggle santri ON).
     */
    public function triggerPinjam(string $kode, string $namaSantri, string $nomorKamar, string $namaBarang, int $jumlah, int $refId, ?int $exceptUserId = null): void
    {
        $title = 'Peminjaman Baru';
        $body  = 'Santri ' . $namaSantri . ' (Kamar ' . $nomorKamar . ') meminjam ' . $jumlah . 'x ' . $namaBarang . ' (' . $kode . ').';
        $url   = '/transaksi';

        $ids = $this->idsForRoles(['super_admin', 'pengurus'], $exceptUserId);
        foreach ($ids as $id) {
            $this->notify($id, $title, $body, 'pinjam', 'transaksi', $refId, $url);
        }
    }

    /**
     * Pengembalian — beri tahu pengurus + super_admin.
     */
    public function triggerKembali(string $kode, string $namaBarang, int $jmlKembali, int $refId, ?int $exceptUserId = null): void
    {
        $title = 'Pengembalian Barang';
        $body  = 'Transaksi ' . $kode . ': ' . $jmlKembali . 'x ' . $namaBarang . ' dikembalikan.';
        $url   = '/transaksi';

        $ids = $this->idsForRoles(['super_admin', 'pengurus'], $exceptUserId);
        foreach ($ids as $id) {
            $this->notify($id, $title, $body, 'kembali', 'transaksi', $refId, $url);
        }
    }

    /**
     * Stok barang habis — beri tahu pengurus + super_admin.
     */
    public function triggerStokHabis(string $kode, string $namaBarang, int $idBarang): void
    {
        $title = 'Stok Barang Habis';
        $body  = 'Stok ' . $namaBarang . ' (' . $kode . ') sudah habis (0 unit tersisa).';
        $url   = '/barang';

        $ids = $this->idsForRoles(['super_admin', 'pengurus']);
        foreach ($ids as $id) {
            $this->notify($id, $title, $body, 'stok', 'barang', $idBarang, $url);
        }
    }

    /**
     * Jatuh tempo / terlambat — beri tahu pengurus + super_admin (dari pseudo-cron).
     */
    public function triggerJatuhTempo(string $kode, string $namaSantri, string $namaBarang, int $refId): void
    {
        $title = 'Jatuh Tempo Pengembalian';
        $body  = 'Transaksi ' . $kode . ' (' . $namaSantri . ' — ' . $namaBarang . ') melewati tenggat pengembalian.';
        $url   = '/transaksi';

        $ids = $this->idsForRoles(['super_admin', 'pengurus']);
        foreach ($ids as $id) {
            $this->notify($id, $title, $body, 'jatuh_tempo', 'transaksi', $refId, $url);
        }
    }

    /**
     * Pembatalan (hybrid wajib B15): pengajuan -> super_admin; void/tolak -> pengaju.
     */
    public function triggerPembatalan(int $idUser, string $title, string $body, int $refId, string $url = '/transaksi'): void
    {
        $this->notify($idUser, $title, $body, 'pembatalan', 'transaksi', $refId, $url);
    }

    /**
     * Daftar id user aktif untuk beberapa role sekaligus (kecuali satu user).
     *
     * @param list<string> $roles
     * @return list<int>
     */
    private function idsForRoles(array $roles, ?int $exceptUserId = null): array
    {
        $db = db_connect();

        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $params = $roles;

        $sql = 'SELECT DISTINCT u.id FROM users u JOIN roles r ON r.id = u.role_id '
             . 'WHERE r.name IN (' . $placeholders . ') AND u.deleted_at IS NULL AND u.is_active = 1';

        $rows = $db->query($sql, $params)->getResultArray();

        $ids = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            if ($exceptUserId !== null && $id === $exceptUserId) {
                continue;
            }
            $ids[] = $id;
        }

        return $ids;
    }
}
