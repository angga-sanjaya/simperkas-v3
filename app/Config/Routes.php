<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

/*
 * --------------------------------------------------------------------
 * AUTENTIKASI & ROUTE PUBLIK
 * --------------------------------------------------------------------
 * Public signup DITUTUP TOTAL. Rute /signup dialihkan ke /login (302),
 * tidak pernah membuat akun baru.
 */
$routes->get('signup', 'Auth::signupDisabled');
$routes->post('signup', 'Auth::signupDisabled');

$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attemptLogin');
$routes->get('login/google', 'Auth::googleLogin');
$routes->get('login/google/callback', 'Auth::googleCallback');
$routes->post('logout', 'Auth::logout');

/*
 * --------------------------------------------------------------------
 * AREA TERPROTEKSI (wajib login)
 * --------------------------------------------------------------------
 */
$routes->group('', ['filter' => 'auth'], static function ($routes): void {
    // Dashboard (Task 3).
    $routes->get('/', 'Dashboard::index');
    $routes->get('dashboard', 'Dashboard::index');

    // Data Barang (semua role yang punya izin barang).
    $routes->get('barang', 'Barang::index');
    $routes->post('barang/create', 'Barang::create');
    $routes->post('barang/update/(:num)', 'Barang::update');
    $routes->post('barang/delete/(:num)', 'Barang::delete');

    // Kelola Santri (master data).
    $routes->get('santri', 'Santri::index');
    $routes->post('santri/create', 'Santri::create');
    $routes->post('santri/update/(:num)', 'Santri::update');
    $routes->post('santri/delete/(:num)', 'Santri::delete');

    // Kelola Pengguna — hanya super_admin (RBAC role).
    $routes->group('', ['filter' => 'role:super_admin'], static function ($routes): void {
        $routes->get('user', 'User::index');
        $routes->post('user/create', 'User::create');
        $routes->post('user/update/(:num)', 'User::update');
        $routes->post('user/toggle/(:num)', 'User::toggle');

        // Pengaturan sistem — hanya super_admin (RBAC role).
        $routes->get('settings', 'Settings::index');
        $routes->post('settings', 'Settings::update');

        // Arsip transaksi — hanya super_admin (placeholder Task 4/5).
        $routes->get('arsip', 'Dashboard::index');
    });

    // Peminjaman & Pengembalian (Task 4).
    $routes->get('peminjaman', 'Transaksi::pinjam');
    $routes->post('peminjaman/simpan', 'Transaksi::simpanPinjam');
    $routes->get('pengembalian', 'Transaksi::kembali');
    $routes->post('pengembalian/simpan', 'Transaksi::simpanKembali');

    // Portal peminjaman mandiri, terpisah dari master data /santri.
    $routes->group('portal-santri', ['filter' => ['role:santri', 'santriFeature']], static function ($routes): void {
        $routes->get('/', 'PortalSantri::index');
        $routes->post('pinjam', 'PortalSantri::pinjam');
    });

    // Riwayat transaksi (semua role yang punya izin transaksi.view).
    $routes->get('transaksi', 'Transaksi::index');

    // Ajukan pembatalan — pengurus & super_admin (permission transaksi.cancel_request).
    $routes->post('transaksi/ajukan/(:num)', 'Transaksi::ajukanPembatalan/$1', ['filter' => 'permission:transaksi.cancel_request']);

    // Eksekusi Void & Tolak — hanya super_admin (permission transaksi.void).
    $routes->group('', ['filter' => 'permission:transaksi.void'], static function ($routes): void {
        $routes->post('transaksi/void/(:num)', 'Transaksi::void/$1');
        $routes->post('transaksi/tolak/(:num)', 'Transaksi::tolakPembatalan/$1');
    });

    // Notifikasi in-app (bell + daftar + tandai dibaca).
    $routes->get('notifikasi', 'Notifikasi::index');
    $routes->get('notifikasi/baca/(:num)', 'Notifikasi::markRead/$1');
    $routes->post('notifikasi/tandai-semua', 'Notifikasi::markAllRead');

    // Web Push VAPID (API, filter auth).
    $routes->get('api/push/vapid-public-key', 'Push::vapidPublicKey');
    $routes->post('api/push/subscribe', 'Push::subscribe');
    $routes->post('api/push/unsubscribe', 'Push::unsubscribe');
    // Trigger uji web push — hanya super_admin.
    $routes->post('api/push/trigger', 'Push::trigger', ['filter' => 'role:super_admin']);

    // Aktivitas pengguna (read-only).
    $routes->get('aktivitas', 'Aktivitas::index');

    // Laporan + ekspor resmi.
    $routes->get('laporan', 'Laporan::index');
    $routes->get('laporan/export/pdf', 'Laporan::exportPdf');
    $routes->get('laporan/export/excel', 'Laporan::exportExcel');
    $routes->get('laporan/export/word', 'Laporan::exportWord');
});
