<?php

namespace App\Commands;

use App\Services\PushService;
use App\Services\NotifikasiService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * NotifTest — perintah uji internal (bukan fitur produksi) untuk membuktikan
 * jalur hybrid & web push bekerja. Dipakai saat quality gate.
 *
 * Jalankan: php spark notif:test
 */
class NotifTest extends BaseCommand
{
    protected $group       = 'SIMPERKAS';
    protected $name        = 'notif:test';
    protected $description = 'Uji internal: kirim notifikasi hybrid + web push (best-effort).';
    protected $usage       = 'notif:test [id_user]';

    public function run(array $params)
    {
        helper('feature');

        $idUser = isset($params[0]) && is_numeric($params[0]) ? (int) $params[0] : 1;

        CLI::write('--- NotifTest ---', 'light_gray');
        CLI::write('push_notif_enabled = ' . var_export(push_notif_enabled(), true), 'white');

        $publicKey  = (string) env('VAPID_PUBLIC_KEY', '');
        $privateKey = (string) env('VAPID_PRIVATE_KEY', '');
        CLI::write('VAPID public length = ' . strlen($publicKey) . ', private length = ' . strlen($privateKey), 'white');

        // 0) Uji model notifikasi (countUnread + isolasi + markRead/markAllRead).
        $notif = model(\App\Models\NotifikasiModel::class);
        CLI::write('countUnread(user 1) = ' . $notif->countUnread(1), 'white');
        CLI::write('countUnread(user 2) = ' . $notif->countUnread(2), 'white');
        $list = $notif->listingForUser(1, 3);
        CLI::write('listingForUser(1,3) count = ' . count($list), 'white');

        // 1) In-app + web push hybrid ke satu user.
        $service = new NotifikasiService();
        $service->notify($idUser, 'NotifTest Hybrid', 'Pesan uji hybrid in-app + web push.', 'system', 'test', null, '/notifikasi');
        CLI::write('In-app + web push (hybrid) dikirim ke user ' . $idUser . '.', 'green');

        // 2) Web push murni (uji kirim ke semua subscription).
        $sent = (new PushService())->notify($idUser, 'NotifTest Push', 'Pesan uji web push murni.', '/notifikasi');
        CLI::write('Web push murni: ' . $sent . ' device berhasil dikirim.', 'green');
        CLI::write('Selesai.', 'green');
    }
}