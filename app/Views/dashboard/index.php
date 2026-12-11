<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="mb-6">
    <h2 class="font-heading text-2xl font-semibold">Selamat datang, <?= esc($fullname) ?></h2>
    <p class="mt-1 text-sm text-[var(--text-muted)]">Anda masuk sebagai <span class="rounded bg-teal-50 px-2 py-0.5 font-medium text-teal-700 dark:bg-teal-500/10 dark:text-teal-300"><?= esc($role) ?></span></p>
</div>

<!-- 4 Card Statistik -->
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="card">
        <div class="flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" /></svg>
            </div>
            <div>
                <p class="text-sm text-[var(--text-muted)]">Total Perkakas</p>
                <p class="text-2xl font-semibold tabular-nums"><?= (int) $totalBarang ?></p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
            <div>
                <p class="text-sm text-[var(--text-muted)]">Sedang Dipinjam</p>
                <p class="text-2xl font-semibold tabular-nums"><?= (int) $dipinjam ?></p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>
            </div>
            <div>
                <p class="text-sm text-[var(--text-muted)]">Santri Peminjam</p>
                <p class="text-2xl font-semibold tabular-nums"><?= (int) $santriPeminjam ?></p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
            </div>
            <div>
                <p class="text-sm text-[var(--text-muted)]">Jatuh Tempo / Terlambat</p>
                <div class="flex items-center gap-2">
                    <p class="text-2xl font-semibold tabular-nums <?= $jatuhTempo > 0 ? 'text-red-600' : '' ?>"><?= (int) $jatuhTempo ?></p>
                    <?php if ($jatuhTempo > 0): ?>
                        <span class="rounded-full bg-red-600 px-2 py-0.5 text-[11px] font-semibold text-white">Perlu tindakan</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Grafik 14 hari -->
<div class="card mt-6">
    <div class="mb-4 flex items-center justify-between">
        <h3 class="font-heading text-base font-semibold">Peminjaman 14 Hari Terakhir</h3>
        <span class="text-xs text-[var(--text-muted)]">Total <?= (int) array_sum(array_column($dailySeries, 'total')) ?> transaksi</span>
    </div>
    <div class="flex h-40 items-end gap-1.5" aria-label="Grafik peminjaman 14 hari terakhir">
        <?php
        $max = 1;
        foreach ($dailySeries as $d) {
            $max = max($max, (int) $d['total']);
        }
        ?>
        <?php foreach ($dailySeries as $d): ?>
            <?php $h = $max > 0 ? round(((int) $d['total'] / $max) * 100) : 0; ?>
            <div class="flex flex-1 flex-col items-center gap-1" title="<?= esc($d['label']) ?>: <?= (int) $d['total'] ?>">
                <span class="text-[10px] text-[var(--text-muted)] tabular-nums <?= (int) $d['total'] === 0 ? 'opacity-0' : '' ?>"><?= (int) $d['total'] ?></span>
                <div class="w-full rounded-t <?= (int) $d['total'] > 0 ? 'bg-teal-500' : 'bg-[var(--surface-2)]' ?>" style="height: <?= (int) $h ?>%"></div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="mt-2 flex gap-1.5">
        <?php foreach ($dailySeries as $d): ?>
            <div class="flex-1 text-center text-[10px] text-[var(--text-muted)]"><?= esc(date('d/m', strtotime($d['label']))) ?></div>
        <?php endforeach; ?>
    </div>
</div>

<div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
    <!-- 5 Barang Terpopuler -->
    <div class="card">
        <h3 class="mb-4 font-heading text-base font-semibold">Barang Terpopuler</h3>
        <?php if (empty($topBarang)): ?>
            <p class="text-sm text-[var(--text-muted)]">Belum ada data transaksi.</p>
        <?php else: ?>
            <ol class="space-y-3">
                <?php foreach ($topBarang as $i => $b): ?>
                    <li class="flex items-center gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-teal-50 text-xs font-semibold text-teal-700 dark:bg-teal-500/10 dark:text-teal-300"><?= (int) ($i + 1) ?></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium"><?= esc($b['nama_barang']) ?></p>
                            <p class="text-xs text-[var(--text-muted)]"><?= esc($b['kode']) ?></p>
                        </div>
                        <span class="text-sm font-semibold tabular-nums"><?= (int) $b['total'] ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>

    <!-- Peminjam Terbaru -->
    <div class="card">
        <h3 class="mb-4 font-heading text-base font-semibold">Peminjam Terbaru</h3>
        <?php if (empty($recentPeminjam)): ?>
            <p class="text-sm text-[var(--text-muted)]">Belum ada transaksi peminjaman.</p>
        <?php else: ?>
            <ul class="space-y-3">
                <?php foreach ($recentPeminjam as $r): ?>
                    <li class="flex items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium"><?= esc($r['nama_santri']) ?> <span class="text-xs text-[var(--text-muted)]">· Kamar <?= esc($r['nomor_kamar']) ?></span></p>
                            <p class="truncate text-xs text-[var(--text-muted)]"><?= esc($r['nama_barang']) ?> (<?= (int) $r['jumlah_pinjam'] ?> unit) · <?= esc($r['kode']) ?></p>
                        </div>
                        <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-slate-700 dark:text-slate-300"><?= esc($r['status']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
