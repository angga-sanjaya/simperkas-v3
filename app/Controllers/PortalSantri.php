<?php

namespace App\Controllers;

use App\Models\BarangModel;
use App\Services\TransaksiService;

class PortalSantri extends BaseController
{
    protected $helpers = ['form', 'url'];

    public function index()
    {
        $idSantri = (int) session()->get('id_santri');
        if ($idSantri <= 0) {
            return $this->forbidden('Akun santri ini belum terhubung ke data santri. Hubungi administrator.');
        }

        $barang = model(BarangModel::class)->select('id, kode, nama_barang, jumlah_tersedia')
            ->where('jumlah_tersedia >', 0)->orderBy('nama_barang', 'ASC')->findAll();
        $riwayat = db_connect()->table('transaksi AS t')
            ->select('t.kode, t.jumlah_pinjam, t.jumlah_kembali, t.tanggal_pinjam, t.tanggal_deadline, t.tanggal_kembali, t.status, b.nama_barang, b.kode AS kode_barang')
            ->join('barang AS b', 'b.id = t.id_barang', 'inner')
            ->where('t.id_santri', $idSantri)->where('t.deleted_at', null)->orderBy('t.id', 'DESC')->get()->getResultArray();

        return $this->render('portal_santri/index', [
            'title' => 'Portal Peminjaman Santri', 'barang' => $barang, 'riwayat' => $riwayat,
            'success' => session()->getFlashdata('success'), 'error' => session()->getFlashdata('error'),
        ]);
    }

    public function pinjam()
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/portal-santri');
        }

        $idSantri = (int) session()->get('id_santri');
        $idBarang = (int) $this->request->getPost('id_barang');
        $jumlahRaw = (string) $this->request->getPost('jumlah_pinjam');
        $jumlah = filter_var($jumlahRaw, FILTER_VALIDATE_INT);
        if ($idSantri <= 0 || $idBarang <= 0 || $jumlah === false || $jumlah <= 0 || $jumlah > 2147483647) {
            session()->setFlashdata('error', 'Data peminjaman tidak valid. Pilih barang dan isi jumlah dengan benar.');
            return redirect()->to('/portal-santri');
        }

        $tanggalPinjam = date('Y-m-d');
        $tanggalDeadline = date('Y-m-d', strtotime('+3 days'));
        try {
            (new TransaksiService())->pinjam([
                'id_santri' => $idSantri, 'id_barang' => $idBarang, 'jumlah_pinjam' => $jumlah,
                'tanggal_pinjam' => $tanggalPinjam, 'tanggal_deadline' => $tanggalDeadline,
                'id_user' => (int) session()->get('user_id'),
            ]);
            session()->setFlashdata('success', 'Peminjaman berhasil disimpan. Tenggat pengembalian: ' . date('d/m/Y', strtotime($tanggalDeadline)) . '.');
        } catch (\RuntimeException $e) {
            session()->setFlashdata('error', $e->getMessage());
        }

        return redirect()->to('/portal-santri');
    }

    private function forbidden(string $message)
    {
        return service('response')->setStatusCode(403)->setBody(view('errors/forbidden', ['message' => $message]));
    }
}
