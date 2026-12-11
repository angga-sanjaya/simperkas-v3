<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div x-data="pinjamForm()">
<div class="mx-auto max-w-2xl">
    <div class="mb-6">
        <h2 class="font-heading text-2xl font-semibold">Peminjaman</h2>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Catat peminjaman perkakas oleh santri.</p>
    </div>

    <?php if (! empty($success)): ?>
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-300" role="alert"><?= esc($success) ?></div>
    <?php endif; ?>
    <?php if (! empty($error)): ?>
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300" role="alert"><?= esc($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= site_url('/peminjaman/simpan') ?>" class="card space-y-4" x-ref="form">
        <?= csrf_field() ?>

        <!-- Santri autocomplete -->
        <div>
            <label for="nama_santri" class="block text-sm font-medium">Nama Santri</label>
            <div class="relative">
                <input type="text" id="nama_santri" name="nama_santri" autocomplete="off"
                       x-model="santriQuery" @focus="santriOpen = true" @input="santriOpen = true"
                       @keydown.escape="santriOpen = false" required
                       placeholder="Ketik nama santri…"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
                <input type="hidden" name="id_santri" :value="santriId">
                <div x-show="santriOpen && filteredSantri.length > 0" x-cloak
                     @click.outside="santriOpen = false"
                     class="absolute z-20 mt-1 max-h-56 w-full overflow-y-auto rounded-lg border border-[var(--border)] bg-[var(--surface)] shadow-lg">
                    <template x-for="s in filteredSantri" :key="s.id">
                        <button type="button" @click="pickSantri(s)"
                                class="flex w-full items-center justify-between gap-2 px-3 py-2.5 text-left text-sm hover:bg-[var(--surface-2)]">
                            <span class="font-medium" x-text="s.nama_santri"></span>
                            <span class="text-xs text-[var(--text-muted)]" x-text="'Kamar ' + s.nomor_kamar"></span>
                        </button>
                    </template>
                </div>
            </div>
            <p x-show="santriOpen && filteredSantri.length === 0" x-cloak class="mt-1 text-xs text-[var(--text-muted)]">Tidak ada santri cocok. Pastikan sudah terdaftar di Kelola Santri.</p>
        </div>

        <!-- Nomor kamar otomatis -->
        <div>
            <label for="nomor_kamar" class="block text-sm font-medium">Nomor Kamar</label>
            <input type="text" id="nomor_kamar" x-model="nomorKamar" readonly
                   class="mt-1 block w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2.5 text-sm text-slate-500 dark:bg-slate-700 dark:text-slate-300">
        </div>

        <!-- Barang -->
        <div>
            <label for="id_barang" class="block text-sm font-medium">Perkakas</label>
            <select id="id_barang" name="id_barang" x-model="idBarang" required
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
                <option value="">— Pilih perkakas —</option>
                <?php foreach ($barang as $b): ?>
                    <option value="<?= (int) $b['id'] ?>"
                            data-tersedia="<?= (int) $b['jumlah_tersedia'] ?>">
                        <?= esc($b['nama_barang']) ?> (<?= esc($b['kode']) ?> · tersisa <?= (int) $b['jumlah_tersedia'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="mt-1 text-xs text-[var(--text-muted)]">Stok tersedia: <span class="font-semibold" x-text="barangTersedia"></span> unit</p>
        </div>

        <!-- Jumlah -->
        <div>
            <label for="jumlah_pinjam" class="block text-sm font-medium">Jumlah</label>
            <input type="text" id="jumlah_pinjam" name="jumlah_pinjam" x-model="jumlah" required inputmode="numeric" pattern="[0-9]+"
                   placeholder="Contoh: 2"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
        </div>

        <!-- Tanggal -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="tanggal_pinjam" class="block text-sm font-medium">Tanggal Pinjam</label>
                <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" x-model="tanggalPinjam" required max="<?= date('Y-m-d') ?>"
                       @change="recalcDeadline()"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
            </div>
            <div>
                <label for="tanggal_deadline" class="block text-sm font-medium">Tanggal Tenggat</label>
                <input type="date" id="tanggal_deadline" name="tanggal_deadline" x-model="tanggalDeadline"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <a href="<?= site_url('/transaksi') ?>" class="btn-secondary min-h-[44px]">Batal</a>
            <button type="button" @click="openPreview()" class="btn-primary min-h-[44px]">Proses Peminjaman</button>
        </div>
    </form>
</div>

<!-- Modal Pratinjau Konfirmasi -->
<div x-cloak x-show="previewOpen" x-transition.opacity
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/50" @click="previewOpen = false"></div>
    <div class="relative w-full max-w-md rounded-lg border border-[var(--border)] bg-[var(--surface)] p-6 shadow-xl" @click.stop>
        <h3 class="font-heading text-lg font-semibold">Pratinjau Peminjaman</h3>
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
                <dt class="text-[var(--text-muted)]">Jumlah</dt>
                <dd class="font-medium text-right" x-text="preview.jumlah + ' unit'"></dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-[var(--text-muted)]">Tanggal Tenggat</dt>
                <dd class="font-medium text-right" x-text="preview.deadline"></dd>
            </div>
        </dl>

        <div class="mt-6 flex justify-end gap-2">
            <button type="button" @click="previewOpen = false" class="btn-secondary min-h-[44px]">Kembali</button>
            <button type="button" @click="commit()" class="btn-primary min-h-[44px]">Ya, Data Sudah Sesuai</button>
        </div>
    </div>
</div>

<script>
function pinjamForm() {
    return {
        // form state
        santri: <?= json_encode($santri, JSON_UNESCAPED_UNICODE) ?>,
        santriQuery: '<?= esc($old['nama_santri'] ?? '', 'js') ?>',
        santriId: <?= (int) ($old['id_santri'] ?? 0) ?>,
        nomorKamar: '',
        idBarang: '<?= esc($old['id_barang'] ?? '', 'js') ?>',
        jumlah: '<?= esc($old['jumlah_pinjam'] ?? '', 'js') ?>',
        tanggalPinjam: '<?= esc($old['tanggal_pinjam'] ?? date('Y-m-d'), 'js') ?>',
        tanggalDeadline: '<?= esc($old['tanggal_deadline'] ?? date('Y-m-d', strtotime('+' . deadline_default_days() . ' days')), 'js') ?>',
        santriOpen: false,
        previewOpen: false,
        preview: { namaSantri: '', kamar: '', barang: '', jumlah: '', deadline: '' },

        init() {
            if (this.santriId) {
                const s = this.santri.find(x => String(x.id) === String(this.santriId));
                if (s) { this.santriQuery = s.nama_santri; this.nomorKamar = s.nomor_kamar; }
            }
        },

        get filteredSantri() {
            const q = this.santriQuery.trim().toLowerCase();
            if (!q) return [];
            return this.santri.filter(s =>
                s.nama_santri.toLowerCase().includes(q) || s.nomor_kamar.toLowerCase().includes(q)
            ).slice(0, 8);
        },

        get barangTersedia() {
            if (!this.idBarang) return 0;
            const opt = document.querySelector(`#id_barang option[value="${this.idBarang}"]`);
            return opt ? (opt.dataset.tersedia || 0) : 0;
        },

        pickSantri(s) {
            this.santriId = s.id;
            this.santriQuery = s.nama_santri;
            this.nomorKamar = s.nomor_kamar;
            this.santriOpen = false;
        },

        recalcDeadline() {
            if (!this.tanggalPinjam) return;
            const d = new Date(this.tanggalPinjam);
            d.setDate(d.getDate() + <?= (int) deadline_default_days() ?>);
            this.tanggalDeadline = d.toISOString().slice(0, 10);
        },

        openPreview() {
            if (!this.santriId) { alert('Pilih santri terlebih dahulu.'); return; }
            if (!this.idBarang) { alert('Pilih perkakas terlebih dahulu.'); return; }
            const opt = document.querySelector(`#id_barang option[value="${this.idBarang}"]`);
            const namaBarang = opt ? opt.textContent.trim() : '';

            this.preview = {
                namaSantri: this.santriQuery,
                kamar: this.nomorKamar,
                barang: namaBarang,
                jumlah: this.jumlah,
                deadline: this.tanggalDeadline || '-',
            };
            this.previewOpen = true;
        },

        commit() {
            this.$refs.form.submit();
        }
    };
}
</script>
</div>

<?= $this->endSection() ?>
