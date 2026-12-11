<?php

namespace App\Controllers;

use App\Models\NotifikasiModel;

class Notifikasi extends BaseController
{
    protected $helpers = ['url', 'form', 'feature'];

    /**
     * Daftar notifikasi milik user login (isolasi per user), terbaru dulu.
     */
    public function index()
    {
        $userId = (int) session()->get('user_id');
        $model  = model(NotifikasiModel::class);

        $notifikasi = $model->listingForUser($userId, 100);
        $unread     = $model->countUnread($userId);

        return $this->render('notifikasi/index', [
            'title'      => 'Notifikasi',
            'notifikasi' => $notifikasi,
            'unread'     => $unread,
            'success'    => session()->getFlashdata('success'),
            'error'      => session()->getFlashdata('error'),
        ]);
    }

    /**
     * Tandai satu notifikasi dibaca (hanya milik user login).
     */
    public function markRead(int $id)
    {
        $userId = (int) session()->get('user_id');
        model(NotifikasiModel::class)->markRead($id, $userId);

        // Kembali ke halaman sebelumnya (jika ada), atau daftar notifikasi.
        $referrer = $this->request->getServer('HTTP_REFERER');
        if ($referrer && str_contains($referrer, site_url())) {
            return redirect()->to($referrer);
        }

        return redirect()->to('/notifikasi');
    }

    /**
     * Tandai semua notifikasi user login dibaca.
     */
    public function markAllRead()
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/notifikasi');
        }

        $userId = (int) session()->get('user_id');
        model(NotifikasiModel::class)->markAllRead($userId);

        session()->setFlashdata('success', 'Semua notifikasi telah ditandai dibaca.');

        return redirect()->to('/notifikasi');
    }
}
