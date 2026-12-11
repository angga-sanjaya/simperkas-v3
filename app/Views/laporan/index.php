<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$statusStyle = [
    'Dipinjam'           => 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
    'Sebagian'           => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
    'Dikembalikan'       => 'bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-300',
    'Menunggu Pembatalan' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
    'Dibatalkan'         => 'bg-slate-200 text-slate-700 dark:bg-slate-500/15 dark:text-slate-300',
];
$statusList = array_keys($statusStyle);
?>

<div class="mb-6">
    <h2 class="font-heading text-2xl font-semibold">Laporan Transaksi</h2>
    <p class="mt-1 text-sm text-[var(--text-muted)]">Filter periode &amp; status, lalu ekspor ke PDF, Excel, atau Word.</p>
</div>

<?php if (! empty($errors)): ?>
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300" role="alert">
        <ul class="list-inside list-disc">
            <?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<?php if (! empty($success)): ?>
    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-300" role="alert"><?= esc($success) ?></div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300" role="alert"><?= esc($error) ?></div>
<?php endif; ?>

<!-- Filter -->
<form method="get" action="<?= site_url('/laporan') ?>" class="mb-4">
    <div class="card">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-4 md:items-end">
            <div>
                <label for="dari" class="block text-sm font-medium">Tanggal Awal <span class="text-red-500">*</span></label>
                <input type="date" id="dari" name="dari" value="<?= esc($dari) ?>"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
            </div>
            <div>
                <label for="sampai" class="block text-sm font-medium">Tanggal Akhir <span class="text-red-500">*</span></label>
                <input type="date" id="sampai" name="sampai" value="<?= esc($sampai) ?>"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
            </div>
            <div>
                <label for="status" class="block text-sm font-medium">Status</label>
                <select id="status" name="status"
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Semua Status</option>
                    <?php foreach ($statusList as $s): ?>
                        <option value="<?= esc($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= esc($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" name="submit" value="1" class="btn-primary min-h-[44px] flex-1">Tampilkan</button>
                <a href="<?= site_url('/laporan') ?>" class="btn-secondary min-h-[44px]">Reset</a>
            </div>
        </div>
    </div>
</form>

<?php if ($submitted && $errors === []): ?>
    <!-- Tombol ekspor -->
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="<?= site_url('/laporan/export/pdf?' . http_build_query(['dari' => $dari, 'sampai' => $sampai, 'status' => $status])) ?>"
           class="btn-primary min-h-[44px]">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
            Ekspor PDF
        </a>
        <a href="<?= site_url('/laporan/export/excel?' . http_build_query(['dari' => $dari, 'sampai' => $sampai, 'status' => $status])) ?>"
           class="btn-secondary min-h-[44px]">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
            Ekspor Excel
        </a>
        <a href="<?= site_url('/laporan/export/word?' . http_build_query(['dari' => $dari, 'sampai' => $sampai, 'status' => $status])) ?>"
           class="btn-secondary min-h-[44px]">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
            Ekspor Word
        </a>
    </div>

    <!-- Tabel ringkasan -->
    <div class="card overflow-x-auto p-0">
        <table class="min-w-[880px] w-full text-left text-sm">
            <thead class="border-b border-[var(--border)] bg-[var(--surface-2)]">
                <tr>
                    <th class="px-4 py-3 font-semibold">Kode</th>
                    <th class="px-4 py-3 font-semibold">Barang</th>
                    <th class="px-4 py-3 font-semibold">Santri</th>
                    <th class="px-4 py-3 text-right font-semibold">Jumlah</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 font-semibold">Tgl Pinjam</th>
                    <th class="px-4 py-3 font-semibold">Tenggat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--border)]">
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-sm text-[var(--text-muted)]">Tidak ada data pada periode ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $t): ?>
                        <tr class="hover:bg-[var(--surface-2)]">
                            <td class="px-4 py-3 font-mono text-xs"><?= esc($t['kode']) ?></td>
                            <td class="px-4 py-3 font-medium"><?= esc($t['nama_barang']) ?></td>
                            <td class="px-4 py-3">
                                <p class="font-medium"><?= esc($t['nama_santri']) ?></p>
                                <p class="text-xs text-[var(--text-muted)]">Kamar <?= esc($t['nomor_kamar']) ?></p>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums"><?= (int) $t['jumlah_pinjam'] ?></td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-medium <?= $statusStyle[$t['status']] ?? 'bg-slate-100 text-slate-600' ?>">
                                    <?= esc($t['status']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 tabular-nums"><?= esc(date('d/m/Y', strtotime($t['tanggal_pinjam']))) ?></td>
                            <td class="px-4 py-3 tabular-nums <?= ! empty($t['tanggal_deadline']) && $t['tanggal_deadline'] < date('Y-m-d') && in_array($t['status'], ['Dipinjam', 'Sebagian'], true) ? 'font-semibold text-red-600' : 'text-[var(--text-muted)]' ?>">
                                <?= ! empty($t['tanggal_deadline']) ? esc(date('d/m/Y', strtotime($t['tanggal_deadline']))) : '—' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
