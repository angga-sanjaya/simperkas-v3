<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h2 class="font-heading text-2xl font-semibold">Kelola Pengguna</h2>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Tambah, ubah, dan nonaktifkan akun (super admin).</p>
    </div>
    <button type="button" x-data @click="$dispatch('open-user-modal', { mode: 'create' })" class="btn-primary min-h-[44px]">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
        Tambah Pengguna
    </button>
</div>

<?php if (! empty($success)): ?>
    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-300" role="alert"><?= esc($success) ?></div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300" role="alert"><?= esc($error) ?></div>
<?php endif; ?>

<?php
$roleOptions = [];
foreach ($roles as $r) {
    $roleOptions[$r['id']] = $r['name'];
}
?>

<div class="card overflow-x-auto p-0">
    <table class="min-w-[720px] w-full text-left text-sm">
        <thead class="border-b border-[var(--border)] bg-[var(--surface-2)]">
            <tr>
                <th class="px-4 py-3 font-semibold">Nama</th>
                <th class="px-4 py-3 font-semibold">Username</th>
                <th class="px-4 py-3 font-semibold">Role</th>
                <th class="px-4 py-3 font-semibold">Status</th>
                <th class="px-4 py-3 text-right font-semibold">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[var(--border)]">
            <?php foreach ($users as $u): ?>
                <tr class="hover:bg-[var(--surface-2)]">
                    <td class="px-4 py-3">
                        <p class="font-medium"><?= esc($u['fullname']) ?></p>
                        <p class="text-xs text-[var(--text-muted)]"><?= esc($u['gender']) ?? '' ?><?= ! empty($u['gender']) ? ' · ' : '' ?><?= esc($u['whatsapp']) ?></p>
                    </td>
                    <td class="px-4 py-3"><?= esc($u['username']) ?></td>
                    <td class="px-4 py-3">
                        <span class="rounded-full bg-teal-50 px-2 py-0.5 text-[11px] font-medium text-teal-700 dark:bg-teal-500/10 dark:text-teal-300"><?= esc($u['role_name']) ?></span>
                    </td>
                    <td class="px-4 py-3">
                        <?php if ((int) $u['is_active'] === 1): ?>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-medium text-green-700 dark:bg-green-500/10 dark:text-green-300"><span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>Aktif</span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300"><span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>Nonaktif</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" x-data
                                    @click="$dispatch('open-user-modal', { mode: 'edit', id: <?= (int) $u['id'] ?>, role_id: '<?= (int) $u['role_id'] ?>', fullname: '<?= esc($u['fullname'], 'js') ?>', gender: '<?= esc($u['gender'], 'js') ?>', birth_date: '<?= esc($u['birth_date'], 'js') ?>', address: '<?= esc($u['address'], 'js') ?>', whatsapp: '<?= esc($u['whatsapp'], 'js') ?>', email: '<?= esc($u['email'], 'js') ?>', username: '<?= esc($u['username'], 'js') ?>' })"
                                    class="flex h-9 w-9 items-center justify-center rounded-lg text-[var(--text-muted)] hover:bg-teal-50 hover:text-teal-600 dark:hover:bg-teal-500/10" aria-label="Ubah <?= esc($u['fullname']) ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125" /></svg>
                            </button>
                            <?php if ((int) $u['id'] !== (int) session('user_id')): ?>
                                <form method="post" action="<?= site_url('/user/toggle/' . $u['id']) ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="submit"
                                            class="flex h-9 w-9 items-center justify-center rounded-lg text-[var(--text-muted)] hover:bg-amber-50 hover:text-amber-600 dark:hover:bg-amber-500/10"
                                            aria-label="<?= (int) $u['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?> <?= esc($u['fullname']) ?>">
                                        <?php if ((int) $u['is_active'] === 1): ?>
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                                        <?php else: ?>
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                        <?php endif; ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal Tambah/Ubah -->
<div x-data="userModal()" @open-user-modal.window="open($event.detail)" x-cloak x-show="show" x-transition.opacity
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/50" @click="show = false"></div>
    <div class="relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-lg border border-[var(--border)] bg-[var(--surface)] p-6 shadow-xl" @click.stop>
        <h3 class="font-heading text-lg font-semibold" x-text="mode === 'edit' ? 'Ubah Pengguna' : 'Tambah Pengguna'"></h3>
        <form method="post" :action="mode === 'edit' ? '/simperkas_v3/public/user/update/' + form.id : '/simperkas_v3/public/user/create'" class="mt-5 space-y-4">
            <?= csrf_field() ?>
            <div>
                <label for="fullname" class="block text-sm font-medium">Nama Lengkap</label>
                <input type="text" id="fullname" name="fullname" x-model="form.fullname" required maxlength="150"
                       placeholder="Contoh: Ustadz Ahmad"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="role_id" class="block text-sm font-medium">Role</label>
                    <select id="role_id" name="role_id" x-model="form.role_id" required
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
                        <?php foreach ($roleOptions as $rid => $rname): ?>
                            <option value="<?= (int) $rid ?>"><?= esc($rname) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="gender" class="block text-sm font-medium">Jenis Kelamin</label>
                    <select id="gender" name="gender" x-model="form.gender" required
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="birth_date" class="block text-sm font-medium">Tanggal Lahir <span class="text-[var(--text-muted)]">(min. 20 tahun)</span></label>
                <input type="date" id="birth_date" name="birth_date" x-model="form.birth_date" required
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
            </div>
            <div>
                <label for="address" class="block text-sm font-medium">Alamat</label>
                <textarea id="address" name="address" x-model="form.address" required rows="2"
                          placeholder="Alamat lengkap"
                          class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800"></textarea>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="whatsapp" class="block text-sm font-medium">WhatsApp</label>
                    <input type="text" id="whatsapp" name="whatsapp" x-model="form.whatsapp" required maxlength="30"
                           placeholder="08xxxxxxxxxx"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium">Email (opsional)</label>
                    <input type="email" id="email" name="email" x-model="form.email" maxlength="255"
                           placeholder="nama@domain.com"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
                </div>
            </div>
            <div>
                <label for="username" class="block text-sm font-medium">Username</label>
                <input type="text" id="username" name="username" x-model="form.username" required maxlength="100"
                       placeholder="Username login"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
            </div>
            <template x-if="mode === 'create'">
                <div>
                    <label for="password" class="block text-sm font-medium">Password <span class="text-[var(--text-muted)]">(min. 8 karakter)</span></label>
                    <input type="password" id="password" name="password" x-model="form.password" required minlength="8" autocomplete="new-password"
                           placeholder="••••••••"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30 dark:bg-slate-800">
                </div>
            </template>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="show = false" class="btn-secondary min-h-[44px]">Batal</button>
                <button type="submit" class="btn-primary min-h-[44px]" x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Tambah Pengguna'"></button>
            </div>
        </form>
    </div>
</div>

<script>
function userModal() {
    return {
        show: false,
        mode: 'create',
        form: { id: null, role_id: '1', fullname: '', gender: 'Laki-laki', birth_date: '', address: '', whatsapp: '', email: '', username: '', password: '' },
        open(detail) {
            this.mode = detail.mode || 'create';
            if (this.mode === 'edit') {
                this.form = { id: detail.id, role_id: detail.role_id, fullname: detail.fullname, gender: detail.gender, birth_date: detail.birth_date, address: detail.address, whatsapp: detail.whatsapp, email: detail.email, username: detail.username, password: '' };
            } else {
                this.form = { id: null, role_id: '1', fullname: '<?= esc($old['fullname'] ?? '', 'js') ?>', gender: '<?= esc($old['gender'] ?? 'Laki-laki', 'js') ?>', birth_date: '<?= esc($old['birth_date'] ?? '', 'js') ?>', address: '<?= esc($old['address'] ?? '', 'js') ?>', whatsapp: '<?= esc($old['whatsapp'] ?? '', 'js') ?>', email: '<?= esc($old['email'] ?? '', 'js') ?>', username: '<?= esc($old['username'] ?? '', 'js') ?>', password: '' };
            }
            this.show = true;
        }
    };
}
</script>

<?= $this->endSection() ?>