<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Akses Ditolak</title>
    <link rel="stylesheet" href="<?= base_url('css/app.css') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-slate-50 font-sans antialiased">
    <div class="flex min-h-screen items-center justify-center px-4">
        <div class="w-full max-w-md text-center">
            <p class="text-6xl font-bold text-slate-900">403</p>
            <p class="mt-2 text-base font-semibold text-slate-700">Akses ditolak</p>
            <p class="mt-1 text-sm text-slate-500"><?= esc($message ?? 'Anda tidak memiliki izin untuk halaman ini.') ?></p>
            <a href="<?= site_url('/') ?>"
               class="mt-6 inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
                Kembali ke Dashboard
            </a>
        </div>
    </div>
</body>
</html>