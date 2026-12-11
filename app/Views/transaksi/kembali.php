<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div x-data="kembaliForm()">
<div class="mx-auto max-w-2xl">
    <div class="mb-6">
        <h2 class="font-heading text-2xl font-semibold">Pengembalian</h2>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Catat pengembalian perkakas (parsial / penuh).</p>
    </div>

    <?php if (! empty($success)): ?>
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-300" role="alert"><?= esc($success) ?></div>
    <?php endif; ?>
    <?php if (! empty($error)): ?>
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300" role="alert"><?= esc($error) ?></div>
    <?php endif; ?>

    <?php if (empty($aktif)): ?>
        <div class="card text-center">
            <p class="text-sm text-[var(--text-muted)]">Tidak ada transaksi aktif (Dipinjam/Sebagian) yang dapat dikembalikan.</p>
            <a href="<?= site_url('/transaksi') ?>" class="btn-secondary mt-4 min-h-[44px]">Lihat Riwayat Transaksi</a>
        </div>
    <?php else: ?>
        <form method="post" action="<?= site_url('/pengembalian/simpan') ?>" class="card space-y-4" x-ref="form">
            <?= csrf_field() ?>

            <!-- Pilih transaksi aktif -->
            <div>
                <label for="id_transaksi" class="block text-sm font-medium">Transaksi Aktif</label>
                <select id="id_transaksi" name="id_transaksi" x-model="idTransaksi" @change="onSelectTrx()" required
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
                    <option value="">— Pilih transaksi —</option>
                    <?php foreach ($aktif as $t): ?>
                        <option value="<?= (int) $t['id'] ?>"
                                data-kode="<?= esc($t['kode'], 'js') ?>"
                                data-sisa="<?= (int) $t['jumlah_pinjam'] - (int) $t['jumlah_kembali'] ?>"
                                data-pinjam="<?= esc($t['tanggal_pinjam'], 'js') ?>"
                                data-santri="<?= esc($t['nama_santri'], 'js') ?>"
                                data-kamar="<?= esc($t['nomor_kamar'], 'js') ?>"
                                data-barang="<?= esc($t['nama_barang'], 'js') ?>">
                            <?= esc($t['kode']) ?> — <?= esc($t['nama_santri']) ?> (<?= esc($t['nama_barang']) ?>, sisa <?= (int) $t['jumlah_pinjam'] - (int) $t['jumlah_kembali'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <p x-show="sisa > 0" x-cloak class="mt-1 text-xs text-[var(--text-muted)]">Sisa yang bisa dikembalikan: <span class="font-semibold" x-text="sisa"></span> unit</p>
            </div>

            <!-- Jumlah kembali -->
            <div>
                <label for="jumlah_kembali" class="block text-sm font-medium">Jumlah Kembali</label>
                <input type="text" id="jumlah_kembali" name="jumlah_kembali" x-model="jumlah" required inputmode="numeric" pattern="[0-9]+"
                       placeholder="Contoh: 1"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
            </div>

            <!-- Tanggal kembali -->
            <div>
                <label for="tanggal_kembali" class="block text-sm font-medium">Tanggal Kembali</label>
                <input type="date" id="tanggal_kembali" name="tanggal_kembali" x-model="tanggalKembali" required max="<?= date('Y-m-d') ?>"
                       :min="tanggalPinjam"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
            </div>

            <!-- Kondisi -->
            <div>
                <label for="kondisi_kembali" class="block text-sm font-medium">Kondisi Barang</label>
                <select id="kondisi_kembali" name="kondisi_kembali" x-model="kondisi" required
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
                    <option value="">— Pilih kondisi —</option>
                    <?php foreach ($kondisi as $k): ?>
                        <option value="<?= esc($k) ?>"><?= esc($k) ?></option>
                    <?php endforeach; ?>
                </select>
                <p x-show="kondisi === 'Rusak Berat' || kondisi === 'Hilang'" x-cloak
                   class="mt-2 rounded-md border border-red-300 bg-red-50 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300">
                    Stok tersedia TIDAK bertambah untuk kondisi ini.
                </p>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="<?= site_url('/transaksi') ?>" class="btn-secondary min-h-[44px]">Batal</a>
                <button type="button" @click="openPreview()" class="btn-primary min-h-[44px]">Proses Pengembalian</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<!-- Modal Pratinjau Konfirmasi -->
<div x-cloak x-show="previewOpen" x-transition.opacity
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/50" @click="previewOpen = false"></div>
    <div class="relative w-full max-w-md rounded-lg border border-[var(--border)] bg-[var(--surface)] p-6 shadow-xl" @click.stop>
        <h3 class="font-heading text-lg font-semibold">Pratinjau Pengembalian</h3>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Periksa kembali data sebelum disimpan.</p>

        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-[var(--text-muted)]">Nama Santri</dt>
                <dd class="font-medium text-right" x-text="preview.namaSantri"></dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-[var(--text-muted)]">Kamar</dt>
                <dd class="font-medium text-right" x-text="preview.kamar"></dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-[var(--text-muted)]">Perkakas</dt>
                <dd class="font-medium text-right" x-text="preview.barang"></dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-[var(--text-muted)]">Jumlah Kembali</dt>
                <dd class="font-medium text-right" x-text="preview.jumlah + ' unit'"></dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-[var(--text-muted)]">Tanggal Kembali</dt>
                <dd class="font-medium text-right" x-text="preview.tanggal"></dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-[var(--text-muted)]">Kondisi</dt>
                <dd class="font-medium text-right" x-text="preview.kondisi"></dd>
            </div>
        </dl>

        <div x-show="kondisi === 'Rusak Berat' || kondisi === 'Hilang'" x-cloak
             class="mt-4 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300" role="alert">
            <strong>Peringatan:</strong> stok tersedia TIDAK bertambah untuk kondisi "<span x-text="kondisi"></span>".
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <button type="button" @click="previewOpen = false" class="btn-secondary min-h-[44px]">Kembali</button>
            <button type="button" @click="commit()" class="btn-primary min-h-[44px]">Ya, Data Sudah Sesuai</button>
        </div>
    </div>
</div>
</div>

<script>
function kembaliForm() {
    return {
        idTransaksi: '<?= esc($old['id_transaksi'] ?? '', 'js') ?>',
        jumlah: '<?= esc($old['jumlah_kembali'] ?? '', 'js') ?>',
        tanggalKembali: '<?= esc($old['tanggal_kembali'] ?? date('Y-m-d'), 'js') ?>',
        kondisi: '<?= esc($old['kondisi_kembali'] ?? '', 'js') ?>',
        sisa: 0,
        tanggalPinjam: '',
        previewOpen: false,
        preview: { namaSantri: '', kamar: '', barang: '', jumlah: '', tanggal: '', kondisi: '' },

        onSelectTrx() {
            const opt = document.querySelector(`#id_transaksi option[value="${this.idTransaksi}"]`);
            if (!opt) { this.sisa = 0; this.tanggalPinjam = ''; return; }
            this.sisa = parseInt(opt.dataset.sisa || 0, 10);
            this.tanggalPinjam = opt.dataset.pinjam || '';
            if (!this.tanggalKembali) this.tanggalKembali = new Date().toISOString().slice(0, 10);
        },

        openPreview() {
            if (!this.idTransaksi) { alert('Pilih transaksi terlebih dahulu.'); return; }
            const opt = document.querySelector(`#id_transaksi option[value="${this.idTransaksi}"]`);
            if (!opt) return;

            this.preview = {
                namaSantri: opt.dataset.santri || '',
                kamar: opt.dataset.kamar || '',
                barang: opt.dataset.barang || '',
                jumlah: this.jumlah,
                tanggal: this.tanggalKembali,
                kondisi: this.kondisi,
            };
            this.previewOpen = true;
        },

        commit() {
            this.$refs.form.submit();
        }
    };
}
</script>

<?= $this->endSection() ?>