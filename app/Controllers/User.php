<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;

class User extends BaseController
{
    protected $helpers = ['form', 'url', 'feature'];

    public function index()
    {
        $userModel = model(UserModel::class);

        $users = $userModel->select('users.*, roles.name AS role_name')
            ->join('roles', 'roles.id = users.role_id', 'left')
            ->orderBy('users.id', 'ASC')
            ->findAll();

        return $this->render('user/index', [
            'title'    => 'Kelola Pengguna',
            'users'    => $users,
            'roles'    => model(RoleModel::class)->findAll(),
            'success'  => session()->getFlashdata('success'),
            'error'    => session()->getFlashdata('error'),
            'old'      => session()->getFlashdata('old') ?? [],
        ]);
    }

    public function create()
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/user');
        }

        $userModel = model(UserModel::class);

        $payload = $this->collectPayload();
        $errors  = $this->validateUser($payload, null, true);

        // Username harus unik.
        if ($errors === [] && $userModel->where('username', $payload['username'])->first() !== null) {
            $errors[] = 'Username "' . $payload['username'] . '" sudah digunakan.';
        }

        if ($errors !== []) {
            session()->setFlashdata('error', implode(' ', $errors));
            session()->setFlashdata('old', $payload);
            return redirect()->to('/user');
        }

        $payload['password'] = password_hash($payload['password'], PASSWORD_BCRYPT, ['cost' => 12]);

        $userModel->insert($payload);

        session()->setFlashdata('success', 'Pengguna "' . $payload['fullname'] . '" berhasil ditambahkan.');

        return redirect()->to('/user');
    }

    public function update(int $id)
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/user');
        }

        $userModel = model(UserModel::class);

        $user = $userModel->find($id);
        if ($user === null) {
            session()->setFlashdata('error', 'Pengguna tidak ditemukan.');
            return redirect()->to('/user');
        }

        $payload = $this->collectPayload(false);
        $errors  = $this->validateUser($payload, $id, false);

        if ($errors === [] && $userModel->where('username', $payload['username'])->where('id !=', $id)->first() !== null) {
            $errors[] = 'Username "' . $payload['username'] . '" sudah digunakan.';
        }

        if ($errors !== []) {
            session()->setFlashdata('error', implode(' ', $errors));
            return redirect()->to('/user');
        }

        $userModel->update($id, $payload);

        session()->setFlashdata('success', 'Pengguna "' . $payload['fullname'] . '" berhasil diperbarui.');

        return redirect()->to('/user');
    }

    public function toggle(int $id)
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/user');
        }

        $userModel = model(UserModel::class);

        $user = $userModel->find($id);
        if ($user === null) {
            session()->setFlashdata('error', 'Pengguna tidak ditemukan.');
            return redirect()->to('/user');
        }

        // Escalation guard: jangan nonaktifkan diri sendiri (anti lock-out).
        if ((int) $id === (int) session()->get('user_id')) {
            session()->setFlashdata('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
            return redirect()->to('/user');
        }

        $newState = (int) $user['is_active'] === 1 ? 0 : 1;
        $userModel->update($id, ['is_active' => $newState]);

        $status = $newState === 1 ? 'diaktifkan' : 'dinonaktifkan';
        session()->setFlashdata('success', 'Akun "' . $user['fullname'] . '" berhasil ' . $status . '.');

        return redirect()->to('/user');
    }

    /**
     * Kumpulkan input form (dengan/tanpa password & is_active).
     */
    private function collectPayload(bool $withAuth = true): array
    {
        $payload = [
            'role_id'     => (int) $this->request->getPost('role_id'),
            'fullname'    => (string) $this->request->getPost('fullname'),
            'gender'      => (string) $this->request->getPost('gender'),
            'birth_date'  => (string) $this->request->getPost('birth_date'),
            'address'     => (string) $this->request->getPost('address'),
            'whatsapp'    => (string) $this->request->getPost('whatsapp'),
            'email'       => (string) $this->request->getPost('email'),
            'username'    => (string) $this->request->getPost('username'),
        ];

        if ($withAuth) {
            $payload['password']      = (string) $this->request->getPost('password');
            $payload['auth_provider'] = 'manual';
        }

        return $payload;
    }

    /**
     * Validasi ketat pengguna (PRD §8 TC103/TC108/TC112/TC114/TC115/TC146).
     *
     * @param array<string, mixed> $p
     * @return list<string>
     */
    private function validateUser(array $p, ?int $id, bool $isCreate): array
    {
        $errors = [];

        if ($p['fullname'] === '') {
            $errors[] = 'Nama lengkap tidak boleh kosong.';
        } elseif ($p['fullname'] !== ltrim($p['fullname'])) {
            $errors[] = 'Nama lengkap tidak boleh diawali spasi.';
        } elseif (mb_strlen($p['fullname']) > 150) {
            $errors[] = 'Nama lengkap maksimal 150 karakter.';
        }

        if (! in_array($p['gender'], ['Laki-laki', 'Perempuan'], true)) {
            $errors[] = 'Jenis kelamin harus Laki-laki atau Perempuan.';
        }

        if ($p['birth_date'] === '') {
            $errors[] = 'Tanggal lahir tidak boleh kosong.';
        } elseif (! $this->validDate($p['birth_date'])) {
            $errors[] = 'Tanggal lahir tidak valid.';
        } elseif (! $this->usiaMinimal($p['birth_date'], 20)) {
            $errors[] = 'Usia pengguna minimal 20 tahun.';
        }

        if ($p['address'] === '') {
            $errors[] = 'Alamat tidak boleh kosong.';
        }

        if ($p['whatsapp'] === '') {
            $errors[] = 'Nomor WhatsApp tidak boleh kosong.';
        } elseif (mb_strlen($p['whatsapp']) > 30) {
            $errors[] = 'Nomor WhatsApp maksimal 30 karakter.';
        }

        if ($p['email'] !== '' && ! filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }

        if ($p['username'] === '') {
            $errors[] = 'Username tidak boleh kosong.';
        } elseif ($p['username'] !== ltrim($p['username'])) {
            $errors[] = 'Username tidak boleh diawali spasi.';
        } elseif (mb_strlen($p['username']) > 100) {
            $errors[] = 'Username maksimal 100 karakter.';
        }

        if ($isCreate && $p['password'] === '') {
            $errors[] = 'Password tidak boleh kosong.';
        } elseif ($isCreate && mb_strlen($p['password']) < 8) {
            $errors[] = 'Password minimal 8 karakter.';
        }

        return $errors;
    }

    private function validDate(string $date): bool
    {
        $d = date_parse($date);

        return $d['error_count'] === 0 && $d['warning_count'] === 0 && checkdate($d['month'], $d['day'], $d['year']);
    }

    private function usiaMinimal(string $birthDate, int $minAge): bool
    {
        $birth = new \DateTimeImmutable($birthDate);
        $now   = new \DateTimeImmutable('today');

        return $birth->diff($now)->y >= $minAge;
    }
}