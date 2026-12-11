<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h2 class="font-heading text-2xl font-semibold">Data Barang</h2>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Kelola master perkakas &amp; alat gudang.</p>
    </div>
    <button type="button" x-data @click="$dispatch('open-barang-modal', { mode: 'create' })"
            class="btn-primary min-h-[44px]">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
        Tambah Barang
    </button>
</div>

<?php if (! empty($success)): ?>
    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-300" role="alert"><?= esc($success) ?></div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300" role="alert"><?= esc($error) ?></div>
<?php endif; ?>

<!-- Filter -->
<form method="get" action="<?= site_url('/barang') ?>" class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center">
    <div class="flex-1">
        <label for="search" class="sr-only">Cari barang</label>
        <input type="text" id="search" name="search" value="<?= esc($search) ?>"
               placeholder="Cari nama / kode / kategori…"
               class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30">
    </div>
    <div>
        <label for="kategori" class="sr-only">Filter kategori</label>
        <select id="kategori" name="kategori"
                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
            <option value="">Semua Kategori</option>
            <?php foreach ($kategoriList as $k): ?>
                <option value="<?= esc($k) ?>" <?= $kategori === $k ? 'selected' : '' ?>><?= esc($k) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn-secondary min-h-[44px]">Terapkan</button>
</form>

<!-- Tabel -->
<div class="card overflow-x-auto p-0">
    <table class="min-w-[640px] w-full text-left text-sm">
        <thead class="border-b border-[var(--border)] bg-[var(--surface-2)]">
            <tr>
                <th class="px-4 py-3 font-semibold">Kode</th>
                <th class="px-4 py-3 font-semibold">Nama</th>
                <th class="px-4 py-3 font-semibold">Kategori</th>
                <th class="px-4 py-3 text-right font-semibold">Jumlah Awal</th>
                <th class="px-4 py-3 text-right font-semibold">Sisa Tersedia</th>
                <th class="px-4 py-3 text-right font-semibold">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[var(--border)]">
            <?php if (empty($barang)): ?>
                <tr>
                    <td colspan="6" class="px-4 py-10 text-center text-sm text-[var(--text-muted)]">Tidak ada data barang.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($barang as $b): ?>
                    <tr class="hover:bg-[var(--surface-2)]">
                        <td class="px-4 py-3 font-mono text-xs"><?= esc($b['kode']) ?></td>
                        <td class="px-4 py-3 font-medium"><?= esc($b['nama_barang']) ?></td>
                        <td class="px-4 py-3 text-[var(--text-muted)]"><?= esc($b['kategori']) ?></td>
                        <td class="px-4 py-3 text-right tabular-nums"><?= (int) $b['jumlah_awal'] ?></td>
                        <td class="px-4 py-3 text-right">
                            <?php if ((int) $b['jumlah_tersedia'] > 0): ?>
                                <span class="inline-flex items-center gap-1.5 font-semibold tabular-nums text-emerald-600">
                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span><?= (int) $b['jumlah_tersedia'] ?>
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1.5 font-semibold tabular-nums text-red-600">
                                    <span class="h-2 w-2 rounded-full bg-red-500"></span>Habis
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <button type="button" x-data
                                        @click="$dispatch('open-barang-modal', { mode: 'edit', id: <?= (int) $b['id'] ?>, kode: '<?= esc($b['kode'], 'js') ?>', nama: '<?= esc($b['nama_barang'], 'js') ?>', kategori: '<?= esc($b['kategori'], 'js') ?>', jumlah: <?= (int) $b['jumlah_awal'] ?> })"
                                        class="flex h-9 w-9 items-center justify-center rounded-lg text-[var(--text-muted)] hover:bg-teal-50 hover:text-teal-600 dark:hover:bg-teal-500/10" aria-label="Ubah <?= esc($b['nama_barang']) ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125" /></svg>
                                </button>
                                <button type="button" x-data
                                        @click="$dispatch('open-barang-modal', { mode: 'delete', id: <?= (int) $b['id'] ?>, kode: '<?= esc($b['kode'], 'js') ?>', nama: '<?= esc($b['nama_barang'], 'js') ?>' })"
                                        class="flex h-9 w-9 items-center justify-center rounded-lg text-[var(--text-muted)] hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10" aria-label="Hapus <?= esc($b['nama_barang']) ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal Tambah/Ubah/Hapus -->
<div x-data="barangModal()" @open-barang-modal.window="open($event.detail)" x-cloak x-show="show" x-transition.opacity
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/50" @click="show = false"></div>
    <div class="relative w-full max-w-lg rounded-lg border border-[var(--border)] bg-[var(--surface)] p-6 shadow-xl" @click.stop>
        <template x-if="mode === 'delete'">
            <div>
                <h3 class="font-heading text-lg font-semibold">Hapus Barang</h3>
                <p class="mt-2 text-sm text-[var(--text-muted)]">
                    Yakin ingin menghapus <span class="font-semibold" x-text="'&quot;' + form.nama + '&quot; (' + form.kode + ')'"></span>?
                    Barang yang masih memiliki transaksi aktif tidak dapat dihapus.
                </p>
                <form method="post" :action="'/simperkas_v3/public/barang/delete/' + form.id" class="mt-5 flex justify-end gap-2">
                    <?= csrf_field() ?>
                    <button type="button" @click="show = false" class="btn-secondary min-h-[44px]">Batal</button>
                    <button type="submit" class="btn-danger min-h-[44px]">Hapus</button>
                </form>
            </div>
        </template>

        <template x-if="mode !== 'delete'">
            <div>
                <h3 class="font-heading text-lg font-semibold" x-text="mode === 'edit' ? 'Ubah Barang' : 'Tambah Barang'"></h3>
                <form method="post" :action="mode === 'edit' ? '/simperkas_v3/public/barang/update/' + form.id : '/simperkas_v3/public/barang/create'" class="mt-5 space-y-4">
                    <?= csrf_field() ?>
                    <div>
                        <label for="nama_barang" class="block text-sm font-medium">Nama Barang</label>
                        <input type="text" id="nama_barang" name="nama_barang" x-model="form.nama" required maxlength="100"
                               placeholder="Contoh: Obeng Plus"
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
                    </div>
                    <div>
                        <label for="kategori" class="block text-sm font-medium">Kategori</label>
                        <input type="text" id="kategori" name="kategori" x-model="form.kategori" required maxlength="50"
                               list="kategori-list" placeholder="Contoh: Perkakas Tangan"
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
                        <datalist id="kategori-list">
                            <?php foreach ($kategoriList as $k): ?>
                                <option value="<?= esc($k) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div>
                        <label for="jumlah_awal" class="block text-sm font-medium">Jumlah Awal</label>
                        <input type="text" id="jumlah_awal" name="jumlah_awal" x-model="form.jumlah" required inputmode="numeric" pattern="[0-9]+"
                               placeholder="Contoh: 10"
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
                        <p class="mt-1 text-xs text-[var(--text-muted)]">Bilangan bulat lebih dari 0.</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="show = false" class="btn-secondary min-h-[44px]">Batal</button>
                        <button type="submit" class="btn-primary min-h-[44px]" x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Tambah Barang'"></button>
                    </div>
                </form>
            </div>
        </template>
    </div>
</div>

<script>
function barangModal() {
    return {
        show: false,
        mode: 'create',
        form: { id: null, kode: '', nama: '', kategori: '', jumlah: '' },
        open(detail) {
            this.mode = detail.mode || 'create';
            if (this.mode === 'edit') {
                this.form = { id: detail.id, kode: detail.kode, nama: detail.nama, kategori: detail.kategori, jumlah: detail.jumlah };
            } else if (this.mode === 'delete') {
                this.form = { id: detail.id, kode: detail.kode, nama: detail.nama, kategori: '', jumlah: '' };
            } else {
                this.form = { id: null, kode: '', nama: '<?= esc($old['nama_barang'] ?? '', 'js') ?>', kategori: '<?= esc($old['kategori'] ?? '', 'js') ?>', jumlah: '<?= esc($old['jumlah_awal'] ?? '', 'js') ?>' };
            }
            this.show = true;
        }
    };
}
</script>

<?= $this->endSection() ?>
