<?php

namespace App\Controllers;

use App\Models\PushSubscriptionModel;
use App\Services\PushService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Push — endpoint Web Push VAPID (JSON API, filter auth).
 *
 * Rute (filter auth):
 *   GET  /api/push/vapid-public-key
 *   POST /api/push/subscribe
 *   POST /api/push/unsubscribe
 *   POST /api/push/trigger   (hanya super_admin)
 */
class Push extends BaseController
{
    protected $helpers = ['url', 'feature'];

    /**
     * Public VAPID key — hanya public key (bukan private).
     */
    public function vapidPublicKey()
    {
        $publicKey = (string) env('VAPID_PUBLIC_KEY', '');

        return $this->json([
            'publicKey' => $publicKey,
        ]);
    }

    /**
     * Simpan langganan push untuk user login.
     */
    public function subscribe()
    {
        $userId = (int) session()->get('user_id');

        // Baca body JSON (default array kosong bila bukan JSON).
        $json = $this->request->getJSON(true);
        $json = is_array($json) ? $json : [];

        $endpoint = trim((string) ($json['endpoint'] ?? $this->request->getPost('endpoint')));
        $p256dh   = trim((string) ($json['keys']['p256dh'] ?? $json['p256dh'] ?? $this->request->getPost('p256dh')));
        $auth     = trim((string) ($json['keys']['auth'] ?? $json['auth'] ?? $this->request->getPost('auth')));

        // Validasi minimal.
        if ($endpoint === '' || (! str_starts_with($endpoint, 'https://') && ! str_starts_with($endpoint, 'http://localhost'))) {
            return $this->json(['error' => 'endpoint tidak valid'], ResponseInterface::HTTP_BAD_REQUEST);
        }
        if ($p256dh === '' || $auth === '') {
            return $this->json(['error' => 'keys (p256dh/auth) wajib diisi'], ResponseInterface::HTTP_BAD_REQUEST);
        }

        model(PushSubscriptionModel::class)->upsert($userId, $endpoint, $p256dh, $auth);

        log_message('info', 'Push subscribe user ' . $userId . ' endpoint ' . substr($endpoint, 0, 60) . '...');

        return $this->json(['success' => true]);
    }

    /**
     * Hapus langganan push (unsubscribe).
     */
    public function unsubscribe()
    {
        $userId = (int) session()->get('user_id');

        $json = $this->request->getJSON(true);
        $json = is_array($json) ? $json : [];

        $endpoint = trim((string) ($json['endpoint'] ?? $this->request->getPost('endpoint')));

        if ($endpoint === '') {
            // Tanpa endpoint spesifik -> hapus semua device milik user.
            model(PushSubscriptionModel::class)->removeForUser($userId);

            return $this->json(['success' => true]);
        }

        model(PushSubscriptionModel::class)->removeByEndpoint($endpoint);

        return $this->json(['success' => true]);
    }

    /**
     * Trigger uji — hanya super_admin. Mengirim web push ke user tertentu
     * (default: user login sendiri). Tidak menulis notifikasi in-app.
     */
    public function trigger()
    {
        if (session()->get('role') !== 'super_admin') {
            return $this->json(['error' => 'Akses ditolak'], ResponseInterface::HTTP_FORBIDDEN);
        }

        $json = $this->request->getJSON(true);
        $json = is_array($json) ? $json : [];

        $idUser = (int) ($json['id_user'] ?? $this->request->getPost('id_user') ?? session()->get('user_id'));
        $title  = (string) ($json['title'] ?? $this->request->getPost('title') ?? 'Uji Notifikasi');
        $body   = (string) ($json['body'] ?? $this->request->getPost('body') ?? 'Ini adalah notifikasi uji dari SIMPERKAS V3.');
        $url    = (string) ($json['url'] ?? $this->request->getPost('url') ?? '/notifikasi');

        // sanitasi panjang agar tidak melampaui batas payload push.
        $title = mb_substr($title, 0, 100);
        $body  = mb_substr($body, 0, 2000);

        $sent = 0;
        try {
            $sent = (new PushService())->notify($idUser, $title, $body, $url);
        } catch (\Throwable $e) {
            log_message('error', 'Push trigger gagal: ' . $e->getMessage());
        }

        return $this->json([
            'sent'    => $sent,
            'message' => $sent > 0 ? 'Notifikasi terkirim ke ' . $sent . ' device.' : 'Tidak ada device aktif (atau push nonaktif).',
        ]);
    }

    /**
     * Bungkus response JSON standar.
     */
    private function json(array $data, int $status = ResponseInterface::HTTP_OK)
    {
        return $this->response
            ->setStatusCode($status)
            ->setContentType('application/json')
            ->setBody(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}