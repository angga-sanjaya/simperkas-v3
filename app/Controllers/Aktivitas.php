<?php

namespace App\Controllers;

/**
 * Aktivitas — halaman log aktivitas pengguna (read-only).
 *
 * TIDAK ada tombol Hapus/Hapus Semua di sini. Pembersihan log dilakukan oleh
 * super_admin lewat purge terpisah (bukan di modul ini).
 */
class Aktivitas extends BaseController
{
    protected $helpers = ['url', 'form', 'feature'];

    public function index()
    {
        $search = trim((string) $this->request->getGet('search'));

        $db = db_connect();

        $builder = $db->table('activity_logs AS a')
            ->select('a.*, u.fullname AS user_name, u.username')
            ->join('users AS u', 'u.id = a.id_user', 'left')
            ->orderBy('a.id', 'DESC');

        if ($search !== '') {
            $builder->groupStart()
                ->like('a.aktivitas', $search)
                ->orLike('u.fullname', $search)
                ->orLike('u.username', $search)
                ->orLike('a.nama_santri', $search)
                ->orLike('a.nama_barang', $search)
                ->groupEnd();
        }

        $logs = $builder->limit(500)->get()->getResultArray();

        return $this->render('aktivitas/index', [
            'title'  => 'Aktivitas Pengguna',
            'logs'   => $logs,
            'search' => $search,
        ]);
    }
}