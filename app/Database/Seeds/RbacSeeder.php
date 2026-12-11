<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * RbacSeeder — mengisi tabel permissions & role_permissions (idempotent).
 *
 * Dijalankan: php spark db:seed RbacSeeder
 */
class RbacSeeder extends Seeder
{
    /**
     * Daftar permission aplikasi (name => description).
     */
    private const PERMISSIONS = [
        'barang.create'          => 'Membuat data barang',
        'barang.view'            => 'Melihat data barang',
        'barang.update'          => 'Mengubah data barang',
        'barang.delete'          => 'Menghapus data barang',
        'transaksi.create'       => 'Membuat transaksi peminjaman',
        'transaksi.view'         => 'Melihat transaksi',
        'transaksi.cancel_request' => 'Mengajukan pembatalan transaksi',
        'transaksi.void'         => 'Mengeksekusi void transaksi (super_admin)',
        'user.manage'            => 'Mengelola pengguna',
        'role.manage'            => 'Mengelola role',
        'setting.access'         => 'Mengakses pengaturan sistem',
        'arsip.view'             => 'Melihat arsip transaksi',
        'log.purge'              => 'Membersihkan log aktivitas',
        'notif.view'             => 'Melihat notifikasi',
        'push.subscribe'         => 'Berlangganan notifikasi web push',
    ];

    public function run()
    {
        $this->seedPermissions();
        $this->seedRolePermissions();
    }

    private function seedPermissions(): void
    {
        $rows = [];
        foreach (self::PERMISSIONS as $name => $description) {
            $rows[] = ['name' => $name, 'description' => $description];
        }

        // Idempotent: lewati nama yang sudah ada (UNIQUE name).
        $this->db->table('permissions')->ignore(true)->insertBatch($rows);
    }

    private function seedRolePermissions(): void
    {
        $permIds = $this->permissionIdsByName();

        // super_admin => semua.
        $superAdminPerms = array_values($permIds);

        // pengurus => semua kecuali yang dilarang.
        $pengurusExcluded = [
            'user.manage', 'role.manage', 'setting.access',
            'arsip.view', 'log.purge', 'transaksi.void',
        ];
        $pengurusPerms = [];
        foreach ($permIds as $name => $id) {
            if (! in_array($name, $pengurusExcluded, true)) {
                $pengurusPerms[] = $id;
            }
        }

        // santri => transaksi.view, notif.view, push.subscribe, transaksi.create
        // (tanpa transaksi.cancel_request).
        $santriPerms = [
            $permIds['transaksi.view'],
            $permIds['notif.view'],
            $permIds['push.subscribe'],
            $permIds['transaksi.create'],
        ];

        $roleIds = $this->roleIdsByName();

        $mapping = [
            'super_admin' => $superAdminPerms,
            'pengurus'    => $pengurusPerms,
            'santri'      => $santriPerms,
        ];

        $rows = [];
        foreach ($mapping as $roleName => $permissionIds) {
            if (! isset($roleIds[$roleName])) {
                continue;
            }
            $roleId = $roleIds[$roleName];
            foreach ($permissionIds as $permissionId) {
                $rows[] = ['role_id' => $roleId, 'permission_id' => $permissionId];
            }
        }

        // PK gabungan (role_id, permission_id) => insert ignore idempotent.
        $this->db->table('role_permissions')->ignore(true)->insertBatch($rows);
    }

    /**
     * @return array<string, int> name => id
     */
    private function permissionIdsByName(): array
    {
        $rows = $this->db->table('permissions')->get()->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[$row['name']] = (int) $row['id'];
        }

        return $map;
    }

    /**
     * @return array<string, int> name => id
     */
    private function roleIdsByName(): array
    {
        $rows = $this->db->table('roles')->get()->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[$row['name']] = (int) $row['id'];
        }

        return $map;
    }
}