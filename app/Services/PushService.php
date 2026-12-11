<?php

namespace App\Services;

use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * PushService — kirim notifikasi web push (VAPID) ke semua langganan user.
 *
 * Aturan (architecture §4, PRD §4.2, B12):
 *  - Patuh `push_notif_enabled()`: bila OFF, out-app di-skip (in-app tetap jalan).
 *  - VAPID keys dibaca dari .env (VAPID_PUBLIC_KEY / VAPID_PRIVATE_KEY).
 *  - Gagal kirim / belum ada subscription TIDAK melempar fatal: cukup log/skip.
 */
class PushService
{
    /**
     * Kirim notifikasi web push ke semua device milik satu user.
     *
     * @param array{title:string, body?:string, url?:string} $payload
     * @return int jumlah subscription yang berhasil dikirim (0 = tidak ada/ter-skip)
     */
    public function notify(int $idUser, string $title, string $body, string $url = '/'): int
    {
        helper('feature');

        // Feature toggle OFF -> skip out-app sepenuhnya.
        if (! function_exists('push_notif_enabled') || ! push_notif_enabled()) {
            log_message('debug', 'PushService: push_notif_enabled OFF, skip web push.');
            return 0;
        }

        $publicKey  = (string) env('VAPID_PUBLIC_KEY', '');
        $privateKey = (string) env('VAPID_PRIVATE_KEY', '');

        if ($publicKey === '' || $privateKey === '') {
            log_message('warning', 'PushService: VAPID keys belum tersedia di .env, skip.');
            return 0;
        }

        $subs = model(\App\Models\PushSubscriptionModel::class)->forUser($idUser);

        if ($subs === []) {
            log_message('debug', 'PushService: tidak ada subscription untuk user ' . $idUser . '.');
            return 0;
        }

        // URL notifikasi dinormalisasi ke absolute URL (default base_url).
        $url = $this->absoluteUrl($url);

        $payload = json_encode([
            'title' => $title,
            'body'  => $body,
            'url'   => $url,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject'    => 'mailto:admin@simperkas.local',
                    'publicKey'  => $publicKey,
                    'privateKey' => $privateKey,
                ],
            ]);

            $sent = 0;
            $invalid = [];

            foreach ($subs as $sub) {
                try {
                    $subscription = Subscription::create([
                        'endpoint' => $sub['endpoint'],
                        'keys'     => [
                            'p256dh' => $sub['p256dh'],
                            'auth'   => $sub['auth'],
                        ],
                        'contentEncoding' => 'aesgcm',
                    ]);
                    $report = $webPush->sendOneNotification($subscription, $payload);

                    if ($report->isSuccess()) {
                        $sent++;
                    } else {
                        log_message('warning', 'PushService: kirim gagal ke ' . $sub['endpoint']
                            . ' (alasan: ' . $report->getReason() . ')');
                        if ($report->isSubscriptionExpired()) {
                            $invalid[] = $sub['endpoint'];
                        }
                    }
                } catch (\Throwable $e) {
                    log_message('warning', 'PushService: error kirim ke subscription: ' . $e->getMessage());
                }
            }

            // Bersihkan subscription yang sudah kadaluarsa/ditolak endpoint push.
            foreach ($invalid as $endpoint) {
                model(\App\Models\PushSubscriptionModel::class)->removeByEndpoint($endpoint);
            }

            return $sent;
        } catch (\Throwable $e) {
            log_message('error', 'PushService: gagal inisialisasi/pengiriman push: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Ubah path relatif menjadi URL absolute (pakai base_url bila bukan URL penuh).
     */
    private function absoluteUrl(string $url): string
    {
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }

        return site_url($url);
    }
}
