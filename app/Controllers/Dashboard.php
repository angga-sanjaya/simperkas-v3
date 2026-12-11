<?php

namespace App\Controllers;

use App\Models\BarangModel;
use App\Models\TransaksiModel;

class Dashboard extends BaseController
{
    protected $helpers = ['url', 'feature'];

    public function index()
    {
        $session = session();

        $barangModel    = model(BarangModel::class);
        $transaksiModel = model(TransaksiModel::class);

        $totalBarang    = $barangModel->countAllResults();
        $dipinjam       = $transaksiModel->countSedangDipinjam();
        $santriPeminjam = $transaksiModel->countSantriPeminjam();
        $jatuhTempo     = $transaksiModel->countJatuhTempo();

        $dailySeries    = $transaksiModel->dailySeries(14);
        $topBarang      = $transaksiModel->topBarang(5);
        $recentPeminjam = $transaksiModel->recentPeminjam(5);

        return $this->render('dashboard/index', [
            'title'          => 'Dashboard',
            'fullname'       => $session->get('fullname') ?? 'Pengguna',
            'role'           => $session->get('role'),
            'totalBarang'    => $totalBarang,
            'dipinjam'       => $dipinjam,
            'santriPeminjam' => $santriPeminjam,
            'jatuhTempo'     => $jatuhTempo,
            'dailySeries'    => $dailySeries,
            'topBarang'      => $topBarang,
            'recentPeminjam' => $recentPeminjam,
        ]);
    }
}