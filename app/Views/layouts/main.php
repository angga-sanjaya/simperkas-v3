<!DOCTYPE html>
<html lang="id" class="" x-data="{ dark: false, drawerOpen: false }" :class="dark ? 'dark' : ''">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'SIMPERKAS V3') ?> — SIMPERKAS V3</title>
    <link rel="stylesheet" href="<?= base_url('css/app.css') ?>">
    <link rel="manifest" href="<?= base_url('manifest.json') ?>">
    <meta name="theme-color" content="#14b8a6">
    <link rel="apple-touch-icon" href="<?= base_url('icons/icon-192.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen bg-[var(--bg)] font-body antialiased">

<div class="flex min-h-screen">

    <?php
    $menu = [
        ['href' => '/dashboard', 'label' => 'Dashboard', 'icon' => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z'],
        ['href' => '/barang', 'label' => 'Data Barang', 'icon' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z'],
        ['href' => '/santri', 'label' => 'Kelola Santri', 'icon' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z'],
        ['href' => '/peminjaman', 'label' => 'Peminjaman', 'icon' => 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['href' => '/pengembalian', 'label' => 'Pengembalian', 'icon' => 'M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3'],
        ['href' => '/aktivitas', 'label' => 'Aktivitas', 'icon' => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['href' => '/user', 'label' => 'Kelola Pengguna', 'icon' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z', 'role' => 'super_admin'],
        ['href' => '/laporan', 'label' => 'Laporan', 'icon' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z'],
        ['href' => '/settings', 'label' => 'Pengaturan', 'icon' => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z', 'role' => 'super_admin'],
        ['href' => '/arsip', 'label' => 'Arsip', 'icon' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z', 'role' => 'super_admin'],
    ];

    if ($currentRole === 'santri') {
        $menu = [[
            'href' => '/portal-santri',
            'label' => 'Portal Peminjaman',
            'icon' => 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ]];
    }

    $currentUri = '/' . ltrim((string) uri_string(), '/');

    $isActive = static function (string $href) use ($currentUri): bool {
        return $currentUri === $href || str_starts_with($currentUri, rtrim($href, '/') . '/');
    };

    $menuVisible = static function (array $item) use ($currentRole): bool {
        if (isset($item['role']) && $item['role'] !== $currentRole) {
            return false;
        }
        return true;
    };
    ?>

    <!-- ===== Sidebar (desktop) ===== -->
    <aside class="hidden w-64 shrink-0 flex-col border-r border-[var(--border)] bg-[var(--surface)] xl:flex">
        <div class="flex h-16 items-center gap-2 border-b border-[var(--border)] px-4">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-teal-600 text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            </div>
            <span class="font-heading text-sm font-semibold">SIMPERKAS V3</span>
        </div>
        <nav class="flex-1 overflow-y-auto p-3">
            <?php foreach ($menu as $item): if (! $menuVisible($item)) continue; ?>
                <a href="<?= site_url($item['href']) ?>"
                   class="<?= $isActive($item['href']) ? 'bg-teal-50 text-teal-700 dark:bg-teal-500/10 dark:text-teal-300' : 'text-[var(--text-muted)] hover:bg-[var(--surface-2)] hover:text-[var(--text)]' ?> mb-1 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="<?= esc($item['icon']) ?>" />
                    </svg>
                    <span class="flex-1"><?= esc($item['label']) ?></span>
                    <?php if (($item['href'] === '/peminjaman' || $item['href'] === '/pengembalian') && ($pendingBadge ?? 0) > 0): ?>
                        <span class="ml-auto min-w-[18px] rounded-full bg-red-600 px-1.5 py-0.5 text-center text-[11px] font-semibold text-white tabular-nums"><?= (int) $pendingBadge ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <!-- ===== Drawer (mobile/tablet) ===== -->
    <div x-show="drawerOpen" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-slate-900/50 xl:hidden" @click="drawerOpen = false" aria-hidden="true"></div>
    <aside x-show="drawerOpen" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
           class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-[var(--surface)] xl:hidden">
        <div class="flex h-16 items-center justify-between border-b border-[var(--border)] px-4">
            <span class="font-heading text-sm font-semibold">SIMPERKAS V3</span>
            <button type="button" @click="drawerOpen = false" class="flex h-9 w-9 items-center justify-center rounded-lg text-[var(--text-muted)] hover:bg-[var(--surface-2)]" aria-label="Tutup menu">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <nav class="flex-1 overflow-y-auto p-3">
            <?php foreach ($menu as $item): if (! $menuVisible($item)) continue; ?>
                <a href="<?= site_url($item['href']) ?>" @click="drawerOpen = false"
                   class="<?= $isActive($item['href']) ? 'bg-teal-50 text-teal-700 dark:bg-teal-500/10 dark:text-teal-300' : 'text-[var(--text-muted)] hover:bg-[var(--surface-2)] hover:text-[var(--text)]' ?> mb-1 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="<?= esc($item['icon']) ?>" />
                    </svg>
                    <span class="flex-1"><?= esc($item['label']) ?></span>
                    <?php if (($item['href'] === '/peminjaman' || $item['href'] === '/pengembalian') && ($pendingBadge ?? 0) > 0): ?>
                        <span class="ml-auto min-w-[18px] rounded-full bg-red-600 px-1.5 py-0.5 text-center text-[11px] font-semibold text-white tabular-nums"><?= (int) $pendingBadge ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <!-- ===== Konten utama ===== -->
    <div class="flex min-w-0 flex-1 flex-col">

        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-[var(--border)] bg-[var(--surface)] px-4 md:px-6">
            <div class="flex items-center gap-3">
                <button type="button" @click="drawerOpen = true" class="flex h-10 w-10 items-center justify-center rounded-lg text-[var(--text-muted)] hover:bg-[var(--surface-2)] xl:hidden" aria-label="Buka menu">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>
                <h1 class="hidden font-heading text-base font-semibold sm:block"><?= esc($title ?? 'Dashboard') ?></h1>
            </div>

            <div class="flex items-center gap-2">
                <!-- Toggle mode gelap -->
                <button type="button" @click="dark = !dark" class="flex h-10 w-10 items-center justify-center rounded-lg text-[var(--text-muted)] hover:bg-[var(--surface-2)]" aria-label="Ganti tema terang/gelap">
                    <svg x-show="!dark" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" /></svg>
                    <svg x-show="dark" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" /></svg>
                </button>

                <?php if ($currentRole !== 'santri'): ?>
                <!-- Lonceng notifikasi (dropdown) -->
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="relative flex h-10 w-10 items-center justify-center rounded-lg text-[var(--text-muted)] hover:bg-[var(--surface-2)]" aria-label="Notifikasi" :aria-expanded="open">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" /></svg>
                        <?php if (($unreadNotif ?? 0) > 0): ?>
                            <span class="absolute -top-1 -right-1 grid min-w-[18px] h-[18px] place-items-center rounded-full bg-red-600 px-1 text-[11px] font-semibold text-white tabular-nums"><?= (int) $unreadNotif ?></span>
                        <?php endif; ?>
                    </button>

                    <!-- Dropdown -->
                    <div x-show="open" x-cloak x-transition @click.outside="open = false"
                         class="absolute right-0 mt-2 w-80 overflow-hidden rounded-lg border border-[var(--border)] bg-[var(--surface)] shadow-lg">
                        <div class="flex items-center justify-between border-b border-[var(--border)] px-4 py-3">
                            <p class="text-sm font-semibold text-[var(--text)]">Notifikasi</p>
                            <?php if (($unreadNotif ?? 0) > 0): ?>
                                <a href="<?= site_url('/notifikasi') ?>" class="text-xs font-medium text-teal-600 hover:text-teal-700 dark:text-teal-300"><?= (int) $unreadNotif ?> baru</a>
                            <?php endif; ?>
                        </div>

                        <div class="max-h-72 overflow-y-auto">
                            <?php if (empty($recentNotif ?? [])): ?>
                                <p class="px-4 py-8 text-center text-sm text-[var(--text-muted)]">Belum ada notifikasi.</p>
                            <?php else: ?>
                                <ul class="divide-y divide-[var(--border)]">
                                    <?php foreach ($recentNotif as $rn): ?>
                                        <li>
                                            <a href="<?= site_url('/notifikasi') ?>" class="flex items-start gap-2 px-4 py-3 hover:bg-[var(--surface-2)]">
                                                <span class="mt-1 h-2 w-2 shrink-0 rounded-full <?= (int) $rn['is_read'] === 0 ? 'bg-teal-500' : 'bg-slate-300 dark:bg-slate-600' ?>"></span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="block truncate text-sm font-medium <?= (int) $rn['is_read'] === 0 ? 'text-[var(--text)]' : 'text-[var(--text-muted)]' ?>"><?= esc($rn['title']) ?></span>
                                                    <span class="mt-0.5 block truncate text-xs text-[var(--text-muted)]"><?= esc($rn['body']) ?></span>
                                                    <span class="mt-0.5 block text-[11px] text-[var(--text-subtle)]"><?= esc(date('d/m H:i', strtotime($rn['created_at']))) ?></span>
                                                </span>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>

                        <a href="<?= site_url('/notifikasi') ?>" class="block border-t border-[var(--border)] px-4 py-3 text-center text-sm font-medium text-teal-600 hover:bg-teal-50 dark:text-teal-300 dark:hover:bg-teal-500/10">Lihat semua</a>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Avatar + dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="flex items-center gap-2 rounded-lg px-1.5 py-1.5 hover:bg-[var(--surface-2)]" aria-haspopup="true" :aria-expanded="open">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-teal-600 text-sm font-semibold text-white">
                            <?= esc(mb_strtoupper(mb_substr($currentUser ?? 'P', 0, 1))) ?>
                        </span>
                        <span class="hidden text-sm font-medium text-[var(--text)] md:block"><?= esc($currentUser) ?></span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="hidden h-4 w-4 text-[var(--text-muted)] md:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                    </button>
                    <div x-show="open" x-cloak x-transition @click.outside="open = false"
                         class="absolute right-0 mt-2 w-56 overflow-hidden rounded-lg border border-[var(--border)] bg-[var(--surface)] shadow-lg">
                        <div class="border-b border-[var(--border)] px-4 py-3">
                            <p class="text-sm font-semibold text-[var(--text)]"><?= esc($currentUser) ?></p>
                            <p class="text-xs text-[var(--text-muted)]"><?= esc($currentRole ?? '') ?></p>
                        </div>
                        <?php if ($currentRole !== 'santri'): ?>
                            <a href="<?= site_url('/dashboard') ?>" class="flex items-center gap-2 px-4 py-2.5 text-sm text-[var(--text-muted)] hover:bg-[var(--surface-2)]">Profil</a>
                        <?php endif; ?>
                        <form action="<?= site_url('logout') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10">Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 p-4 md:p-6 xl:p-8">
            <?= $this->renderSection('content') ?>
        </main>

        <footer class="border-t border-[var(--border)] px-4 py-4 text-center text-xs text-[var(--text-muted)] md:px-6">
            SIMPERKAS V3 — Sistem Inventaris &amp; Peminjaman Perkakas
        </footer>
    </div>
</div>

<!-- Tombol Install Aplikasi (muncul saat beforeinstallprompt) -->
<div x-data="installPrompt()" x-init="init()" x-cloak x-show="visible" x-transition.opacity
     class="fixed bottom-4 right-4 z-50">
    <button type="button" @click="install()"
            class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg hover:bg-teal-700">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
        Install aplikasi
    </button>
</div>

<script>
// --- PWA: service worker + install prompt ---
function registerServiceWorker() {
    if ('serviceWorker' in navigator) {
        var baseUrl = '<?= base_url() ?>';
        navigator.serviceWorker.register(baseUrl + 'sw.js')
            .then(function (reg) { console.log('[SW] registered, scope=', reg.scope); })
            .catch(function (err) { console.warn('[SW] register failed:', err); });
    }
}

function installPrompt() {
    return {
        visible: false,
        deferredPrompt: null,
        init() {
            var self = this;
            window.addEventListener('beforeinstallprompt', function (e) {
                e.preventDefault();
                self.deferredPrompt = e;
                self.visible = true;
            });
            if (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) {
                self.visible = false;
            }
        },
        install() {
            if (!this.deferredPrompt) {
                return;
            }
            this.deferredPrompt.prompt();
            this.deferredPrompt.userChoice.then(() => {
                this.visible = false;
                this.deferredPrompt = null;
            });
        }
    };
}

registerServiceWorker();
</script>

</body>
</html>
