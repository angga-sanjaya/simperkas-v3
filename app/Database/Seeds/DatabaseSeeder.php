<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Password default semua akun seed (dilaporkan di akhir tugas).
     * Dihash dengan PASSWORD_BCRYPT cost 12.
     */
    private const DEFAULT_PASSWORD = 'Simperkas@2026';

    public function run()
    {
        $this->resetSeedTables();
        $this->seedRoles();
        $this->seedSantri();
        $this->seedUsers();
        $this->seedBarang();
        $this->seedSystemSettings();
    }

    private function resetSeedTables(): void
    {
        // Hapus data seed lama agar seeder idempotent.
        // Nonaktifkan FK check sementara agar TRUNCATE tidak ditolak oleh FK RESTRICT.
        $this->db->disableForeignKeyChecks();
        try {
            $this->db->table('users')->truncate();
            $this->db->table('roles')->truncate();
            $this->db->table('barang')->truncate();
            $this->db->table('santri')->truncate();
            $this->db->table('system_settings')->truncate();
        } finally {
            $this->db->enableForeignKeyChecks();
        }
    }

    private function seedRoles(): void
    {
        $roles = [
            ['name' => 'super_admin', 'description' => 'Ketua Yayasan / Ketua Gudang - akses penuh'],
            ['name' => 'pengurus', 'description' => 'Petugas harian operasional'],
            ['name' => 'santri', 'description' => 'Peminjam mandiri (feature toggle)'],
        ];

        foreach ($roles as $role) {
            $this->db->table('roles')->insert($role);
        }
    }

    private function seedUsers(): void
    {
        $roles = $this->db->table('roles')->get()->getResultArray();
        $roleMap = array_column($roles, 'id', 'name');

        $hash = password_hash(self::DEFAULT_PASSWORD, PASSWORD_BCRYPT, ['cost' => 12]);

        $users = [
            [
                'role_id'      => $roleMap['super_admin'],
                'fullname'     => 'Super Admin',
                'gender'       => 'Laki-laki',
                'birth_date'   => '1990-01-01',
                'address'      => 'Pondok Pesantren',
                'whatsapp'     => '081200000001',
                'email'        => 'superadmin@simperkas.local',
                'username'     => 'superadmin01',
                'password'     => $hash,
                'auth_provider' => 'manual',
            ],
            [
                'role_id'      => $roleMap['pengurus'],
                'fullname'     => 'Pengurus Satu',
                'gender'       => 'Laki-laki',
                'birth_date'   => '1995-05-15',
                'address'      => 'Pondok Pesantren',
                'whatsapp'     => '081200000002',
                'email'        => 'pengurus1@simperkas.local',
                'username'     => 'pengurus01',
                'password'     => $hash,
                'auth_provider' => 'manual',
            ],
            [
                'role_id'      => $roleMap['santri'],
                'id_santri'    => (int) $this->db->table('santri')->select('id')->where('nama_santri', 'Ahmad Fauzi')->where('nomor_kamar', '12')->get()->getRow()->id,
                'fullname'     => 'Ahmad Fauzi',
                'gender'       => 'Laki-laki',
                'birth_date'   => '2008-01-01',
                'address'      => 'Pondok Pesantren',
                'whatsapp'     => '081200000004',
                'email'        => 'santri01@simperkas.local',
                'username'     => 'santri01',
                'password'     => $hash,
                'auth_provider' => 'manual',
            ],
            [
                'role_id'      => $roleMap['pengurus'],
                'fullname'     => 'Pengurus Dua',
                'gender'       => 'Perempuan',
                'birth_date'   => '1997-09-20',
                'address'      => 'Pondok Pesantren',
                'whatsapp'     => '081200000003',
                'email'        => 'pengurus2@simperkas.local',
                'username'     => 'pengurus02',
                'password'     => $hash,
                'auth_provider' => 'manual',
            ],
        ];

        foreach ($users as $user) {
            $this->db->table('users')->insert($user);
        }
    }

    private function seedBarang(): void
    {
        $barang = [
            ['kode' => 'BRG001', 'nama_barang' => 'Obeng Plus', 'kategori' => 'Perkakas Tangan', 'jumlah_awal' => 10, 'jumlah_tersedia' => 10],
            ['kode' => 'BRG002', 'nama_barang' => 'Palu Besi', 'kategori' => 'Perkakas Tangan', 'jumlah_awal' => 5, 'jumlah_tersedia' => 5],
            ['kode' => 'BRG003', 'nama_barang' => 'Gergaji Tangan', 'kategori' => 'Perkakas Tangan', 'jumlah_awal' => 3, 'jumlah_tersedia' => 3],
            ['kode' => 'BRG004', 'nama_barang' => 'Tang Potong', 'kategori' => 'Perkakas Tangan', 'jumlah_awal' => 0, 'jumlah_tersedia' => 0],
            ['kode' => 'BRG005', 'nama_barang' => 'Bor Listrik', 'kategori' => 'Perkakas Listrik', 'jumlah_awal' => 2, 'jumlah_tersedia' => 2],
            ['kode' => 'BRG006', 'nama_barang' => 'Kunci Pas', 'kategori' => 'Perkakas Tangan', 'jumlah_awal' => 4, 'jumlah_tersedia' => 4],
        ];

        foreach ($barang as $item) {
            $this->db->table('barang')->insert($item);
        }
    }

    private function seedSantri(): void
    {
        $this->db->table('santri')->insert([
            'nama_santri' => 'Ahmad Fauzi',
            'nomor_kamar' => '12',
        ]);
    }

    private function seedSystemSettings(): void
    {
        $settings = [
            ['key' => 'santri_feature_toggle', 'value' => 'false'],
            ['key' => 'push_notif_enabled', 'value' => 'false'],
            ['key' => 'deadline_default_days', 'value' => '3'],
        ];

        foreach ($settings as $setting) {
            $this->db->table('system_settings')->insert($setting);
        }
    }
}
