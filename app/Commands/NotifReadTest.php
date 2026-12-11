<?php

namespace App\Commands;

use App\Models\NotifikasiModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * NotifReadTest — verifikasi markRead / markAllRead (tandai dibaca) + isolasi.
 * Jalankan: php spark notif:readtest
 */
class NotifReadTest extends BaseCommand
{
    protected $group       = 'SIMPERKAS';
    protected $name        = 'notif:readtest';
    protected $description = 'Uji internal: tandai dibaca + isolasi notifikasi.';

    public function run(array $params)
    {
        $model = model(NotifikasiModel::class);

        CLI::write('countUnread(1) sebelum = ' . $model->countUnread(1), 'white');

        // Ambil satu notif user 1, tandai dibaca, pastikan hanya itu berubah.
        $list = $model->listingForUser(1, 1);
        if ($list !== []) {
            $firstId = (int) $list[0]['id'];
            $ok = $model->markRead($firstId, 1);
            CLI::write('markRead(' . $firstId . ', 1) = ' . var_export($ok, true), 'white');
        }

        // Uji isolasi: coba tandai notif user 2 dengan id_user=1 -> tidak boleh berubah.
        $list2 = $model->listingForUser(2, 1);
        if ($list2 !== []) {
            $id2 = (int) $list2[0]['id'];
            $before = (int) $list2[0]['is_read'];
            $model->markRead($id2, 1); // id_user salah
            $after = $model->find($id2);
            CLI::write('isolasi markRead lintas-user (harus tetap ' . $before . '): ' . (int) $after['is_read'], 'white');
        }

        CLI::write('countUnread(1) sesudah markRead = ' . $model->countUnread(1), 'white');

        // markAllRead user 1
        $model->markAllRead(1);
        CLI::write('countUnread(1) sesudah markAllRead = ' . $model->countUnread(1), 'white');
        CLI::write('countUnread(2) tidak tersentuh = ' . $model->countUnread(2), 'white');
    }
}