<?php

namespace App\Controllers;

use App\Models\SantriModel;
use App\Models\TransaksiModel;

class Santri extends BaseController
{
    protected $helpers = ['form', 'url', 'feature'];

    public function index()
    {
        $model = model(SantriModel::class);

        $search = trim((string) $this->request->getGet('search'));

        return $this->render('santri/index', [
            'title'     => 'Kelola Santri',
            'santri'    => $model->listing($search !== '' ? $search : null),
            'search'    => $search,
            'success'   => session()->getFlashdata('success'),
            'error'     => session()->getFlashdata('error'),
            'old'       => session()->getFlashdata('old') ?? [],
        ]);
    }

    public function create()
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/santri');
        }

        $model = model(SantriModel::class);

        $nama  = (string) $this->request->getPost('nama_santri');
        $kamar = (string) $this->request->getPost('nomor_kamar');

        $errors = $this->validateSantri($nama, $kamar);
        if ($errors !== []) {
            session()->setFlashdata('error', implode(' ', $errors));
            session()->setFlashdata('old', ['nama_santri' => $nama, 'nomor_kamar' => $kamar]);
            return redirect()->to('/santri');
        }

        if ($model->isDuplicate($nama, $kamar)) {
            session()->setFlashdata('error', 'Santri dengan nama "' . $nama . '" dan kamar ' . $kamar . ' sudah terdaftar.');
        } else {
            $model->insert(['nama_santri' => $nama, 'nomor_kamar' => $kamar]);
            session()->setFlashdata('success', 'Santri "' . $nama . '" berhasil ditambahkan.');
        }

        return redirect()->to('/santri');
    }

    public function update(int $id)
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/santri');
        }

        $model = model(SantriModel::class);

        if ($model->find($id) === null) {
            session()->setFlashdata('error', 'Data santri tidak ditemukan.');
            return redirect()->to('/santri');
        }

        $nama  = (string) $this->request->getPost('nama_santri');
        $kamar = (string) $this->request->getPost('nomor_kamar');

        $errors = $this->validateSantri($nama, $kamar);
        if ($errors !== []) {
            session()->setFlashdata('error', implode(' ', $errors));
            return redirect()->to('/santri');
        }

        if ($model->isDuplicate($nama, $kamar, $id)) {
            session()->setFlashdata('error', 'Santri dengan nama "' . $nama . '" dan kamar ' . $kamar . ' sudah terdaftar.');
        } else {
            $model->update($id, ['nama_santri' => $nama, 'nomor_kamar' => $kamar]);
            session()->setFlashdata('success', 'Santri "' . $nama . '" berhasil diperbarui.');
        }

        return redirect()->to('/santri');
    }

    public function delete(int $id)
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/santri');
        }

        $model = model(SantriModel::class);

        $santri = $model->find($id);
        if ($santri === null) {
            session()->setFlashdata('error', 'Data santri tidak ditemukan.');
            return redirect()->to('/santri');
        }

        // FK RESTRICT: tidak boleh hapus bila masih dipakai transaksi.
        $dipakai = (bool) $this->countTransaksi($id);
        if ($dipakai) {
            session()->setFlashdata('error', 'Santri tidak dapat dihapus karena masih memiliki riwayat transaksi.');
        } else {
            $model->delete($id);
            session()->setFlashdata('success', 'Santri "' . $santri['nama_santri'] . '" berhasil dihapus.');
        }

        return redirect()->to('/santri');
    }

    /**
     * Validasi ketat santri (PRD §8 TC54–TC55).
     *
     * @return list<string>
     */
    private function validateSantri(string $nama, string $kamar): array
    {
        $errors = [];

        if ($nama === '') {
            $errors[] = 'Nama santri tidak boleh kosong.';
        } elseif ($nama !== ltrim($nama)) {
            $errors[] = 'Nama santri tidak boleh diawali spasi.';
        } elseif (mb_strlen($nama) > 150) {
            $errors[] = 'Nama santri maksimal 150 karakter.';
        }

        if ($kamar === '') {
            $errors[] = 'Nomor kamar tidak boleh kosong.';
        } elseif (! preg_match('/^[A-Za-z0-9]{1,10}$/', $kamar)) {
            $errors[] = 'Nomor kamar hanya boleh huruf & angka (maksimal 10 karakter, tanpa spasi).';
        }

        return $errors;
    }

    private function countTransaksi(int $santriId): int
    {
        return (int) model(TransaksiModel::class)->where('id_santri', $santriId)->countAllResults();
    }
}