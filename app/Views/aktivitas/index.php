<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="mb-6">
    <h2 class="font-heading text-2xl font-semibold">Aktivitas Pengguna</h2>
    <p class="mt-1 text-sm text-[var(--text-muted)]">Catatan aktivitas pengguna (hanya baca, tanpa penghapusan di halaman ini).</p>
</div>

<!-- Filter search -->
<form method="get" action="<?= site_url('/aktivitas') ?>" class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center">
    <div class="flex-1">
        <label for="search" class="sr-only">Cari aktivitas</label>
        <input type="text" id="search" name="search" value="<?= esc($search) ?>"
               placeholder="Cari aktivitas / pengguna / santri / barang…"
               class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
    </div>
    <button type="submit" class="btn-secondary min-h-[44px]">Terapkan</button>
</form>

<!-- Tabel log (read-only) -->
<div class="card overflow-x-auto p-0">
    <table class="min-w-[720px] w-full text-left text-sm">
        <thead class="border-b border-[var(--border)] bg-[var(--surface-2)]">
            <tr>
                <th class="px-4 py-3 font-semibold">Waktu</th>
                <th class="px-4 py-3 font-semibold">Pengguna</th>
                <th class="px-4 py-3 font-semibold">Aktivitas</th>
                <th class="px-4 py-3 font-semibold">Santri</th>
                <th class="px-4 py-3 font-semibold">Barang</th>
                <th class="px-4 py-3 text-right font-semibold">Jumlah</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[var(--border)]">
            <?php if (empty($logs)): ?>
                <tr>
                    <td colspan="6" class="px-4 py-10 text-center text-sm text-[var(--text-muted)]">Belum ada aktivitas tercatat.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <tr class="hover:bg-[var(--surface-2)]">
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-[var(--text-muted)] tabular-nums"><?= esc(date('d/m/Y H:i', strtotime($log['created_at']))) ?></td>
                        <td class="px-4 py-3">
                            <p class="font-medium"><?= esc($log['user_name'] ?? '—') ?></p>
                            <p class="text-xs text-[var(--text-muted)]"><?= esc($log['username'] ?? '') ?></p>
                        </td>
                        <td class="px-4 py-3 text-[var(--text-muted)]"><?= esc($log['aktivitas']) ?></td>
                        <td class="px-4 py-3">
                            <?php if (! empty($log['nama_santri'])): ?>
                                <p class="font-medium"><?= esc($log['nama_santri']) ?></p>
                                <p class="text-xs text-[var(--text-muted)]">Kamar <?= esc($log['nomor_kamar'] ?? '-') ?></p>
                            <?php else: ?>
                                <span class="text-[var(--text-subtle)]">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-[var(--text-muted)]"><?= esc($log['nama_barang'] ?? '—') ?></td>
                        <td class="px-4 py-3 text-right tabular-nums"><?= $log['jumlah_barang'] !== null ? (int) $log['jumlah_barang'] : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
