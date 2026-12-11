<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengaturan Sistem — SIMPERKAS V3</title>
    <link rel="stylesheet" href="<?= base_url('css/app.css') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-slate-50 font-sans antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-3">
            <a href="<?= site_url('/') ?>" class="text-sm font-semibold text-slate-900">SIMPERKAS V3</a>
            <form action="<?= site_url('logout') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    Keluar
                </button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 py-10">
        <h1 class="text-3xl font-bold text-slate-900">Pengaturan Sistem</h1>
        <p class="mt-1 text-sm text-slate-500">Kelola fitur aplikasi. Hanya super_admin yang dapat mengakses halaman ini.</p>

        <?php if (! empty($success)): ?>
            <div class="mt-4 rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-700" role="alert">
                <?= esc($success) ?>
            </div>
        <?php endif; ?>

        <?php if (! empty($error)): ?>
            <div class="mt-4 rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700" role="alert">
                <?= esc($error) ?>
            </div>
        <?php endif; ?>

        <form action="<?= site_url('settings') ?>" method="post" class="mt-6 space-y-6">
            <?= csrf_field() ?>

            <div class="rounded-lg border border-slate-200 bg-white p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Fitur Santri</h2>
                        <p class="mt-1 text-sm text-slate-500">Aktifkan peminjaman mandiri oleh santri. Saat nonaktif, pencatatan dilakukan oleh pengurus.</p>
                    </div>
                    <label class="relative inline-flex cursor-pointer items-center">
                        <input type="checkbox" name="santri_feature_toggle" value="1"
                               class="peer sr-only" <?= $santriToggle ? 'checked' : '' ?>>
                        <div class="peer h-6 w-11 rounded-full bg-slate-300 after:absolute after:top-0.5 after:left-0.5 after:h-5 after:w-5 after:rounded-full after:border after:border-slate-300 after:bg-white after:transition-all after:content-[''] peer-checked:bg-teal-600 peer-checked:after:translate-x-full peer-checked:after:border-white peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-teal-600"></div>
                    </label>
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Notifikasi Web Push</h2>
                        <p class="mt-1 text-sm text-slate-500">Kirim notifikasi web push (VAPID). Saat nonaktif, hanya notifikasi in-app yang berjalan.</p>
                    </div>
                    <label class="relative inline-flex cursor-pointer items-center">
                        <input type="checkbox" name="push_notif_enabled" value="1"
                               class="peer sr-only" <?= $pushNotif ? 'checked' : '' ?>>
                        <div class="peer h-6 w-11 rounded-full bg-slate-300 after:absolute after:top-0.5 after:left-0.5 after:h-5 after:w-5 after:rounded-full after:border after:border-slate-300 after:bg-white after:transition-all after:content-[''] peer-checked:bg-teal-600 peer-checked:after:translate-x-full peer-checked:after:border-white peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-teal-600"></div>
                    </label>
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-5">
                <label for="deadline_default_days" class="block text-base font-semibold text-slate-900">Batas Tenggat Default (hari)</label>
                <p class="mt-1 text-sm text-slate-500">Jumlah hari default untuk tanggal tenggat pengembalian.</p>
                <input
                    type="number"
                    id="deadline_default_days"
                    name="deadline_default_days"
                    min="1"
                    max="90"
                    required
                    value="<?= esc($deadlineDefaultDays) ?>"
                    class="mt-3 block w-32 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/30">
            </div>

            <button type="submit"
                    class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 active:scale-[.98]">
                Simpan Pengaturan
            </button>
        </form>
    </main>
</body>
</html>