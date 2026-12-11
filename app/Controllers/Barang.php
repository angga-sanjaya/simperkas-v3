<?php

namespace App\Controllers;

use App\Models\BarangModel;

class Barang extends BaseController
{
    protected $helpers = ['form', 'url', 'feature'];

    public function index()
    {
        $model = model(BarangModel::class);

        $search   = trim((string) $this->request->getGet('search'));
        $kategori = trim((string) $this->request->getGet('kategori'));

        $barang    = $model->listing($search !== '' ? $search : null, $kategori !== '' ? $kategori : null);
        $kategoriList = $model->distinctKategori();

        return $this->render('barang/index', [
            'title'         => 'Data Barang',
            'barang'        => $barang,
            'kategoriList'  => $kategoriList,
            'search'        => $search,
            'kategori'      => $kategori,
            'success'       => session()->getFlashdata('success'),
            'error'         => session()->getFlashdata('error'),
            'old'           => session()->getFlashdata('old') ?? [],
        ]);
    }

    public function create()
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/barang');
        }

        $model = model(BarangModel::class);

        $nama      = (string) $this->request->getPost('nama_barang');
        $kategori  = (string) $this->request->getPost('kategori');
        $jumlahRaw = (string) $this->request->getPost('jumlah_awal');

        $errors = $this->validateBarang($nama, $kategori, $jumlahRaw);

        if ($errors !== []) {
            session()->setFlashdata('error', implode(' ', $errors));
            session()->setFlashdata('old', [
                'nama_barang' => $nama,
                'kategori'    => $kategori,
                'jumlah_awal' => $jumlahRaw,
            ]);
            return redirect()->to('/barang');
        }

        $jumlah = (int) $jumlahRaw;

        $model->insert([
            'kode'            => $model->nextKode(),
            'nama_barang'     => $nama,
            'kategori'        => $kategori,
            'jumlah_awal'     => $jumlah,
            'jumlah_tersedia' => $jumlah,
            'created_by'      => (int) session()->get('user_id'),
        ]);

        session()->setFlashdata('success', 'Barang "' . $nama . '" berhasil ditambahkan.');

        return redirect()->to('/barang');
    }

    public function update(int $id)
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/barang');
        }

        $model = model(BarangModel::class);

        if ($model->find($id) === null) {
            session()->setFlashdata('error', 'Data barang tidak ditemukan.');
            return redirect()->to('/barang');
        }

        $nama      = (string) $this->request->getPost('nama_barang');
        $kategori  = (string) $this->request->getPost('kategori');
        $jumlahRaw = (string) $this->request->getPost('jumlah_awal');

        $errors = $this->validateBarang($nama, $kategori, $jumlahRaw);

        if ($errors !== []) {
            session()->setFlashdata('error', implode(' ', $errors));
            return redirect()->to('/barang');
        }

        $jumlah = (int) $jumlahRaw;

        $existing = $model->find($id);
        $selisih  = $jumlah - (int) $existing['jumlah_awal'];

        // jumlah_tersedia ikut bergeser agar selisih pinjam tetap utuh,
        // dan tetap dijaga tidak negatif serta <= jumlah_awal.
        $tersedia = max(0, (int) $existing['jumlah_tersedia'] + $selisih);
        $tersedia = min($tersedia, $jumlah);

        $model->update($id, [
            'nama_barang'      => $nama,
            'kategori'         => $kategori,
            'jumlah_awal'      => $jumlah,
            'jumlah_tersedia'  => $tersedia,
            'updated_by'       => (int) session()->get('user_id'),
        ]);

        session()->setFlashdata('success', 'Barang "' . $nama . '" berhasil diperbarui.');

        return redirect()->to('/barang');
    }

    public function delete(int $id)
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/barang');
        }

        $model = model(BarangModel::class);

        $barang = $model->find($id);
        if ($barang === null) {
            session()->setFlashdata('error', 'Data barang tidak ditemukan.');
            return redirect()->to('/barang');
        }

        // Guard: tolak hapus bila ada transaksi aktif (FK juga RESTRICT).
        if ($model->hasActiveTransaction($id)) {
            session()->setFlashdata('error', 'Barang tidak dapat dihapus karena masih ada transaksi aktif (Dipinjam/Sebagian/Menunggu Pembatalan).');
            return redirect()->to('/barang');
        }

        $model->delete($id);

        session()->setFlashdata('success', 'Barang "' . $barang['nama_barang'] . '" berhasil dihapus.');

        return redirect()->to('/barang');
    }

    /**
     * Validasi ketat barang (sesuai PRD §8 TC26/TC30/TC138).
     *
     * @return list<string> daftar pesan error (kosong bila valid)
     */
    private function validateBarang(string $nama, string $kategori, string $jumlahRaw): array
    {
        $errors = [];

        if ($nama === '') {
            $errors[] = 'Nama barang tidak boleh kosong.';
        } elseif ($nama !== ltrim($nama)) {
            $errors[] = 'Nama barang tidak boleh diawali spasi.';
        } elseif (mb_strlen($nama) > 100) {
            $errors[] = 'Nama barang maksimal 100 karakter.';
        }

        if ($kategori === '') {
            $errors[] = 'Kategori tidak boleh kosong.';
        } elseif ($kategori !== ltrim($kategori)) {
            $errors[] = 'Kategori tidak boleh diawali spasi.';
        } elseif (mb_strlen($kategori) > 50) {
            $errors[] = 'Kategori maksimal 50 karakter.';
        }

        $jumlah = filter_var($jumlahRaw, FILTER_VALIDATE_INT);
        if ($jumlah === false || $jumlah <= 0) {
            $errors[] = 'Jumlah awal harus bilangan bulat lebih dari 0.';
        } elseif ($jumlah > 2147483647) {
            $errors[] = 'Jumlah awal terlalu besar.';
        }

        return $errors;
    }
}