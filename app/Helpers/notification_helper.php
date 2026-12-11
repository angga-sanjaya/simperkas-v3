<?php

use App\Services\NotifikasiService;
use App\Services\PushService;

/**
 * Notification Helper — shortcut untuk mengirim notifikasi hybrid
 * (In-App + Web Push VAPID) dari titik mana pun.
 */

if (! function_exists('notify_hybrid')) {
    /**
     * Kirim notifikasi hybrid (in-app + web push) ke satu user.
     *
     * Menulis baris di `notifications` (selalu) lalu mencoba web push (best-effort,
     * patuh `push_notif_enabled()`). Tidak pernah melempar fatal.
     *
     * @param int    $idUser penerima
     * @param string $title  judul notifikasi
     * @param string $body   isi notifikasi
     * @param string $type   tipe: pinjam|kembali|stok|jatuh_tempo|pembatalan|system
     * @param int|null $refId referensi entitas (mis. id transaksi)
     * @param string $refType referensi tipe (mis. 'transaksi')
     * @param string $url  URL tujuan klik notifikasi (relatif)
     */
    function notify_hybrid(
        int $idUser,
        string $title,
        string $body,
        string $type = 'system',
        ?int $refId = null,
        string $refType = 'transaksi',
        string $url = '/'
    ): void {
        static $service = null;

        if ($service === null) {
            $service = new NotifikasiService();
        }

        try {
            $service->notify($idUser, $title, $body, $type, $refType, $refId, $url);
        } catch (\Throwable $e) {
            log_message('error', 'notify_hybrid: gagal: ' . $e->getMessage());
        }
    }
}

if (! function_exists('notify_webpush_only')) {
    /**
     * Kirim hanya web push (tanpa menulis in-app) — untuk keperluan uji.
     */
    function notify_webpush_only(int $idUser, string $title, string $body, string $url = '/'): int
    {
        try {
            return (new PushService())->notify($idUser, $title, $body, $url);
        } catch (\Throwable $e) {
            log_message('error', 'notify_webpush_only: gagal: ' . $e->getMessage());
            return 0;
        }
    }
}
