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
$isSuperAdmin = ($currentRole ?? '') === 'super_admin';
$isPengurus   = ($currentRole ?? '') === 'pengurus';
$canCancel    = $isSuperAdmin || $isPengurus; // santri read-only (B14)
$today = date('Y-m-d');
?>

<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h2 class="font-heading text-2xl font-semibold">Riwayat Transaksi</h2>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Ledger peminjaman &amp; pengembalian (immutable).</p>
    </div>
    <a href="<?= site_url('/peminjaman') ?>" class="btn-primary min-h-[44px]">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
        Peminjaman Baru
    </a>
</div>

<?php if (! empty($success)): ?>
    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-300" role="alert"><?= esc($success) ?></div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300" role="alert"><?= esc($error) ?></div>
<?php endif; ?>

<!-- Filter -->
<form method="get" action="<?= site_url('/transaksi') ?>" class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center">
    <div class="flex-1">
        <label for="search" class="sr-only">Cari transaksi</label>
        <input type="text" id="search" name="search" value="<?= esc($search) ?>"
               placeholder="Cari kode / santri / barang…"
               class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30">
    </div>
    <select id="status" name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800 sm:w-56">
        <option value="">Semua Status</option>
        <?php foreach (array_keys($statusStyle) as $s): ?>
            <option value="<?= esc($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= esc($s) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-secondary min-h-[44px]">Terapkan</button>
</form>

<!-- Tabel -->
<div class="card overflow-x-auto p-0">
    <table class="min-w-[880px] w-full text-left text-sm">
        <thead class="border-b border-[var(--border)] bg-[var(--surface-2)]">
            <tr>
                <th class="px-4 py-3 font-semibold">Kode</th>
                <th class="px-4 py-3 font-semibold">Santri</th>
                <th class="px-4 py-3 font-semibold">Barang</th>
                <th class="px-4 py-3 text-right font-semibold">Jumlah</th>
                <th class="px-4 py-3 font-semibold">Tenggat</th>
                <th class="px-4 py-3 font-semibold">Status</th>
                <th class="px-4 py-3 text-right font-semibold">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[var(--border)]">
            <?php if (empty($transaksi)): ?>
                <tr>
                    <td colspan="7" class="px-4 py-10 text-center text-sm text-[var(--text-muted)]">Belum ada transaksi.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($transaksi as $t): ?>
                    <?php
                    $pinjam   = (int) $t['jumlah_pinjam'];
                    $kembali  = (int) $t['jumlah_kembali'];
                    $sisa     = $pinjam - $kembali;
                    $deadline = $t['tanggal_deadline'] ?? null;
                    $lewati   = $deadline !== null && $deadline < $today
                                && in_array($t['status'], ['Dipinjam', 'Sebagian'], true);
                    $progress = $pinjam > 0 ? round($kembali / $pinjam * 100) : 0;
                    ?>
                    <tr class="hover:bg-[var(--surface-2)]">
                        <td class="px-4 py-3 font-mono text-xs"><?= esc($t['kode']) ?></td>
                        <td class="px-4 py-3">
                            <p class="font-medium"><?= esc($t['nama_santri']) ?></p>
                            <p class="text-xs text-[var(--text-muted)]">Kamar <?= esc($t['nomor_kamar']) ?></p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium"><?= esc($t['nama_barang']) ?></p>
                            <p class="text-xs text-[var(--text-muted)]"><?= esc($t['kode_barang']) ?></p>
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            <?php if ($t['status'] === 'Sebagian'): ?>
                                <p class="font-medium text-amber-600 dark:text-amber-300"><?= $kembali ?>/<?= $pinjam ?></p>
                                <div class="mt-1 h-2 w-24 rounded-full bg-slate-200 dark:bg-slate-700">
                                    <div class="h-2 rounded-full bg-amber-500" style="width: <?= (int) $progress ?>%"></div>
                                </div>
                            <?php else: ?>
                                <span class="tabular-nums"><?= $kembali ?>/<?= $pinjam ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <span class="tabular-nums <?= $lewati ? 'font-semibold text-red-600' : 'text-[var(--text-muted)]' ?>">
                                <?= $deadline ? esc(date('d/m/Y', strtotime($deadline))) : '—' ?>
                            </span>
                            <?php if ($lewati): ?>
                                <span class="ml-1 inline-flex items-center gap-1 rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-medium text-red-700 dark:bg-red-500/15 dark:text-red-300">Terlambat</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-medium <?= $statusStyle[$t['status']] ?? 'bg-slate-100 text-slate-600' ?>">
                                <?php if ($t['status'] === 'Menunggu Pembatalan'): ?>
                                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-amber-500"></span>
                                <?php endif; ?>
                                <?= esc($t['status']) ?>
                            </span>
                            <?php if ($t['status'] === 'Sebagian'): ?>
                                <p class="mt-1 text-[11px] text-[var(--text-muted)]"><?= $kembali ?>/<?= $pinjam ?> unit dikembalikan</p>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <?php if ($canCancel && in_array($t['status'], ['Dipinjam', 'Sebagian'], true)): ?>
                                    <button type="button" x-data
                                            @click="$dispatch('open-void-modal', { mode: 'ajukan', id: <?= (int) $t['id'] ?>, kode: '<?= esc($t['kode'], 'js') ?>' })"
                                            class="btn-secondary min-h-[36px] px-3 py-1.5 text-xs">Ajukan Pembatalan</button>
                                <?php endif; ?>

                                <?php if ($isSuperAdmin && $t['status'] === 'Menunggu Pembatalan'): ?>
                                    <?php $sisaVoid = $sisa; ?>
                                    <button type="button" x-data
                                            @click="$dispatch('open-void-modal', { mode: 'void', id: <?= (int) $t['id'] ?>, kode: '<?= esc($t['kode'], 'js') ?>', sisa: <?= (int) $sisa ?> })"
                                            class="btn-danger min-h-[36px] px-3 py-1.5 text-xs">Eksekusi Void</button>
                                    <button type="button" x-data
                                            @click="$dispatch('open-void-modal', { mode: 'tolak', id: <?= (int) $t['id'] ?>, kode: '<?= esc($t['kode'], 'js') ?>' })"
                                            class="btn-secondary min-h-[36px] px-3 py-1.5 text-xs">Tolak Pembatalan</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal Ajukan / Void / Tolak -->
<div x-data="voidModal()" @open-void-modal.window="open($event.detail)" x-cloak x-show="show" x-transition.opacity
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/50" @click="show = false"></div>
    <div class="relative w-full max-w-md rounded-lg border border-[var(--border)] bg-[var(--surface)] p-6 shadow-xl" @click.stop>
        <h3 class="font-heading text-lg font-semibold" x-text="title"></h3>
        <p class="mt-2 text-sm text-[var(--text-muted)]" x-text="desc"></p>
        <p x-show="mode === 'void' && sisa > 0" x-cloak
           class="mt-2 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
            Stok tersedia akan dipulihkan +<span x-text="sisa"></span> unit.
        </p>
        <form method="post" :action="action" class="mt-5 space-y-4">
            <?= csrf_field() ?>
            <div>
                <label for="alasan" class="block text-sm font-medium">Alasan <span class="text-red-500">*</span></label>
                <textarea id="alasan" name="alasan" x-model="alasan" rows="3" required
                          placeholder="Tuliskan alasan…"
                          class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="show = false" class="btn-secondary min-h-[44px]">Batal</button>
                <button type="submit" class="min-h-[44px]" :class="mode === 'void' ? 'btn-danger' : 'btn-primary'" x-text="submitLabel"></button>
            </div>
        </form>
    </div>
</div>

<script>
function voidModal() {
    return {
        show: false,
        mode: 'ajukan',
        id: null,
        kode: '',
        sisa: 0,
        alasan: '',
        title: '',
        desc: '',
        submitLabel: '',
        action: '',

        open(detail) {
            this.mode = detail.mode || 'ajukan';
            this.id = detail.id;
            this.kode = detail.kode || '';
            this.sisa = detail.sisa || 0;
            this.alasan = '';
            const base = '/simperkas_v3/public/transaksi/';

            if (this.mode === 'ajukan') {
                this.title = 'Ajukan Pembatalan';
                this.desc = 'Status transaksi ' + this.kode + ' akan berubah menjadi "Menunggu Pembatalan" dan menunggu persetujuan super admin.';
                this.submitLabel = 'Ajukan Pembatalan';
                this.action = base + 'ajukan/' + this.id;
            } else if (this.mode === 'void') {
                this.title = 'Eksekusi Void';
                this.desc = 'Transaksi ' + this.kode + ' akan dibatalkan permanen (Dibatalkan). Stok yang masih beredar akan dipulihkan.';
                this.submitLabel = 'Konfirmasi Void';
                this.action = base + 'void/' + this.id;
            } else {
                this.title = 'Tolak Pembatalan';
                this.desc = 'Pengajuan pembatalan ' + this.kode + ' akan ditolak dan status dikembalikan ke semula.';
                this.submitLabel = 'Tolak Pembatalan';
                this.action = base + 'tolak/' + this.id;
            }
            this.show = true;
        }
    };
}
</script>

<?= $this->endSection() ?>