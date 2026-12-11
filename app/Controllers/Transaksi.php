<?php

namespace App\Controllers;

use App\Models\BarangModel;
use App\Models\SantriModel;
use App\Services\TransaksiService;

class Transaksi extends BaseController
{
    protected $helpers = ['form', 'url', 'feature'];

    private const KONDISI = ['Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang'];

    // =====================================================================
    // Riwayat Transaksi (index)
    // =====================================================================

    public function index()
    {
        $search = trim((string) $this->request->getGet('search'));
        $status = trim((string) $this->request->getGet('status'));

        $builder = db_connect()->table('transaksi AS t')
            ->select('t.*, s.nama_santri, s.nomor_kamar, b.nama_barang, b.kode AS kode_barang')
            ->join('santri AS s', 's.id = t.id_santri', 'inner')
            ->join('barang AS b', 'b.id = t.id_barang', 'inner')
            ->where('t.deleted_at', null);

        if ($search !== '') {
            $builder->groupStart()
                ->like('t.kode', $search)
                ->orLike('s.nama_santri', $search)
                ->orLike('b.nama_barang', $search)
                ->groupEnd();
        }

        if ($status !== '') {
            $builder->where('t.status', $status);
        }

        $transaksi = $builder->orderBy('t.id', 'DESC')->get()->getResultArray();

        return $this->render('transaksi/index', [
            'title'     => 'Riwayat Transaksi',
            'transaksi' => $transaksi,
            'search'    => $search,
            'status'    => $status,
            'success'   => session()->getFlashdata('success'),
            'error'     => session()->getFlashdata('error'),
        ]);
    }

    // =====================================================================
    // Peminjaman
    // =====================================================================

    public function pinjam()
    {
        $barangModel = model(BarangModel::class);
        $santriModel = model(SantriModel::class);

        $barang = $barangModel->select('id, kode, nama_barang, kategori, jumlah_tersedia')
            ->orderBy('nama_barang', 'ASC')
            ->findAll();

        $santri = $santriModel->select('id, nama_santri, nomor_kamar')
            ->orderBy('nama_santri', 'ASC')
            ->findAll();

        return $this->render('transaksi/pinjam', [
            'title'   => 'Peminjaman',
            'barang'  => $barang,
            'santri'  => $santri,
            'success' => session()->getFlashdata('success'),
            'error'   => session()->getFlashdata('error'),
            'old'     => session()->getFlashdata('old') ?? [],
        ]);
    }

    public function simpanPinjam()
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/peminjaman');
        }

        $idSantri  = (int) $this->request->getPost('id_santri');
        $idBarang  = (int) $this->request->getPost('id_barang');
        $jumlahRaw = (string) $this->request->getPost('jumlah_pinjam');
        $tglPinjam = (string) $this->request->getPost('tanggal_pinjam');
        $tglDead   = (string) $this->request->getPost('tanggal_deadline');

        $old = [
            'id_santri'        => $idSantri,
            'id_barang'        => $idBarang,
            'jumlah_pinjam'    => $jumlahRaw,
            'tanggal_pinjam'   => $tglPinjam,
            'tanggal_deadline' => $tglDead,
        ];

        $errors = [];

        $jumlah = filter_var($jumlahRaw, FILTER_VALIDATE_INT);
        if ($jumlah === false || $jumlah <= 0) {
            $errors[] = 'Jumlah pinjam harus bilangan bulat lebih dari 0.';
        } elseif ($jumlah > 2147483647) {
            $errors[] = 'Jumlah pinjam terlalu besar.';
        }

        if ($tglPinjam === '' || ! $this->validDate($tglPinjam)) {
            $errors[] = 'Tanggal pinjam tidak valid.';
        } elseif ($tglPinjam > date('Y-m-d')) {
            $errors[] = 'Tanggal pinjam tidak boleh lebih dari hari ini.';
        }

        if ($tglDead !== '' && (! $this->validDate($tglDead) || $tglDead < $tglPinjam)) {
            $errors[] = 'Tanggal tenggat tidak valid (harus >= tanggal pinjam).';
        }

        if ($idSantri <= 0) {
            $errors[] = 'Pilih santri terlebih dahulu.';
        }
        if ($idBarang <= 0) {
            $errors[] = 'Pilih barang terlebih dahulu.';
        }

        if ($errors !== []) {
            session()->setFlashdata('error', implode(' ', $errors));
            session()->setFlashdata('old', $old);
            return redirect()->to('/peminjaman');
        }

        $service = new TransaksiService();
        try {
            $service->pinjam([
                'id_santri'        => $idSantri,
                'id_barang'        => $idBarang,
                'jumlah_pinjam'    => $jumlah,
                'tanggal_pinjam'   => $tglPinjam,
                'tanggal_deadline' => $tglDead !== '' ? $tglDead : null,
                'id_user'          => (int) session()->get('user_id'),
            ]);
        } catch (\RuntimeException $e) {
            session()->setFlashdata('error', $e->getMessage());
            session()->setFlashdata('old', $old);
            return redirect()->to('/peminjaman');
        }

        session()->setFlashdata('success', 'Peminjaman berhasil disimpan.');

        return redirect()->to('/transaksi');
    }

    // =====================================================================
    // Pengembalian
    // =====================================================================

    public function kembali()
    {
        $builder = db_connect()->table('transaksi AS t')
            ->select('t.*, s.nama_santri, s.nomor_kamar, b.nama_barang, b.kode AS kode_barang')
            ->join('santri AS s', 's.id = t.id_santri', 'inner')
            ->join('barang AS b', 'b.id = t.id_barang', 'inner')
            ->where('t.deleted_at', null)
            ->whereIn('t.status', ['Dipinjam', 'Sebagian'])
            ->orderBy('t.id', 'DESC');

        $aktif = $builder->get()->getResultArray();

        return $this->render('transaksi/kembali', [
            'title'   => 'Pengembalian',
            'aktif'   => $aktif,
            'kondisi' => self::KONDISI,
            'success' => session()->getFlashdata('success'),
            'error'   => session()->getFlashdata('error'),
            'old'     => session()->getFlashdata('old') ?? [],
        ]);
    }

    public function simpanKembali()
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/pengembalian');
        }

        $idTrx       = (int) $this->request->getPost('id_transaksi');
        $jmlRaw      = (string) $this->request->getPost('jumlah_kembali');
        $tglKembali  = (string) $this->request->getPost('tanggal_kembali');
        $kondisi     = (string) $this->request->getPost('kondisi_kembali');

        $old = [
            'id_transaksi'    => $idTrx,
            'jumlah_kembali'  => $jmlRaw,
            'tanggal_kembali' => $tglKembali,
            'kondisi_kembali' => $kondisi,
        ];

        $errors = [];

        $jml = filter_var($jmlRaw, FILTER_VALIDATE_INT);
        if ($jml === false || $jml <= 0) {
            $errors[] = 'Jumlah kembali harus bilangan bulat lebih dari 0.';
        }

        if (! in_array($kondisi, self::KONDISI, true)) {
            $errors[] = 'Pilih kondisi barang yang valid.';
        }

        if ($tglKembali === '' || ! $this->validDate($tglKembali)) {
            $errors[] = 'Tanggal kembali tidak valid.';
        } elseif ($tglKembali > date('Y-m-d')) {
            $errors[] = 'Tanggal kembali tidak boleh lebih dari hari ini.';
        }

        if ($idTrx <= 0) {
            $errors[] = 'Pilih transaksi terlebih dahulu.';
        }

        if ($errors !== []) {
            session()->setFlashdata('error', implode(' ', $errors));
            session()->setFlashdata('old', $old);
            return redirect()->to('/pengembalian');
        }

        $service = new TransaksiService();
        try {
            $service->kembali([
                'id_transaksi'    => $idTrx,
                'jumlah_kembali'  => $jml,
                'tanggal_kembali' => $tglKembali,
                'kondisi_kembali' => $kondisi,
                'id_user'         => (int) session()->get('user_id'),
            ]);
        } catch (\RuntimeException $e) {
            session()->setFlashdata('error', $e->getMessage());
            session()->setFlashdata('old', $old);
            return redirect()->to('/pengembalian');
        }

        session()->setFlashdata('success', 'Pengembalian berhasil dicatat.');

        return redirect()->to('/transaksi');
    }

    // =====================================================================
    // Aksi void (Ajukan / Void / Tolak)
    // =====================================================================

    public function ajukanPembatalan(int $id)
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/transaksi');
        }

        $alasan = trim((string) $this->request->getPost('alasan'));

        if ($alasan === '') {
            session()->setFlashdata('error', 'Alasan pembatalan wajib diisi.');
            return redirect()->to('/transaksi');
        }

        $service = new TransaksiService();
        try {
            $service->ajukanPembatalan($id, (int) session()->get('user_id'), $alasan);
        } catch (\RuntimeException $e) {
            session()->setFlashdata('error', $e->getMessage());
            return redirect()->to('/transaksi');
        }

        session()->setFlashdata('success', 'Pengajuan pembatalan terkirim. Menunggu persetujuan super admin.');

        return redirect()->to('/transaksi');
    }

    public function void(int $id)
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/transaksi');
        }

        $alasan = trim((string) $this->request->getPost('alasan'));

        if ($alasan === '') {
            session()->setFlashdata('error', 'Alasan void wajib diisi.');
            return redirect()->to('/transaksi');
        }

        $service = new TransaksiService();
        try {
            $service->void($id, (int) session()->get('user_id'), $alasan);
        } catch (\RuntimeException $e) {
            session()->setFlashdata('error', $e->getMessage());
            return redirect()->to('/transaksi');
        }

        session()->setFlashdata('success', 'Transaksi dibatalkan (void) dan stok dipulihkan.');

        return redirect()->to('/transaksi');
    }

    public function tolakPembatalan(int $id)
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/transaksi');
        }

        $alasan = trim((string) $this->request->getPost('alasan'));

        if ($alasan === '') {
            session()->setFlashdata('error', 'Alasan penolakan wajib diisi.');
            return redirect()->to('/transaksi');
        }

        $service = new TransaksiService();
        try {
            $service->tolakPembatalan($id, (int) session()->get('user_id'), $alasan);
        } catch (\RuntimeException $e) {
            session()->setFlashdata('error', $e->getMessage());
            return redirect()->to('/transaksi');
        }

        session()->setFlashdata('success', 'Pengajuan pembatalan ditolak; status dikembalikan.');

        return redirect()->to('/transaksi');
    }

    // =====================================================================
    // Helper
    // =====================================================================

    private function validDate(string $date): bool
    {
        $d = date_parse($date);

        return $d['error_count'] === 0 && $d['warning_count'] === 0 && checkdate($d['month'], $d['day'], $d['year']);
    }
}
