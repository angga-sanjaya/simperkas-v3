<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$typeStyle = [
    'pinjam'       => 'bg-teal-100 text-teal-700 dark:bg-teal-500/15 dark:text-teal-300',
    'kembali'      => 'bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-300',
    'stok'         => 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
    'jatuh_tempo'  => 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
    'pembatalan'   => 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
    'system'       => 'bg-slate-100 text-slate-700 dark:bg-slate-500/15 dark:text-slate-300',
];
$typeLabel = [
    'pinjam'      => 'Peminjaman',
    'kembali'     => 'Pengembalian',
    'stok'        => 'Stok Habis',
    'jatuh_tempo' => 'Jatuh Tempo',
    'pembatalan'  => 'Pembatalan',
    'system'      => 'Sistem',
];
?>

<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h2 class="font-heading text-2xl font-semibold">Notifikasi</h2>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Pemberitahuan peminjaman, pengembalian, stok, dan pembatalan.</p>
    </div>
    <?php if (! empty($notifikasi)): ?>
        <form action="<?= site_url('/notifikasi/tandai-semua') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="btn-secondary min-h-[44px]">Tandai Semua Dibaca</button>
        </form>
    <?php endif; ?>
</div>

<?php if (! empty($success)): ?>
    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-300" role="alert"><?= esc($success) ?></div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300" role="alert"><?= esc($error) ?></div>
<?php endif; ?>

<!-- Banner izin web push + deteksi iOS Safari non-PWA -->
<?php if (push_notif_enabled()): ?>
    <div x-data="pushManager()" x-init="init()" class="mb-4 rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 dark:border-teal-500/20 dark:bg-teal-500/10">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-teal-800 dark:text-teal-300">Aktifkan notifikasi</p>
                <p class="mt-1 text-xs text-teal-700 dark:text-teal-300/80">
                    Terima info peminjaman &amp; pengembalian langsung di perangkat Anda.
                </p>
                <p x-show="isIOS && !isStandalone" x-cloak class="mt-2 text-xs font-medium text-amber-800 dark:text-amber-300">
                    Di iPhone/iPad: ketuk ikon <strong>Bagikan</strong> → <strong>Tambah ke Layar Utama</strong> untuk mengaktifkan notifikasi.
                </p>
            </div>
            <div class="flex shrink-0 flex-col items-end gap-2">
                <button type="button" @click="enable()" x-show="canEnable && !isEnabled" :disabled="isIOS && !isStandalone"
                        class="btn-primary min-h-[44px] px-4 py-2 text-xs"
                        :class="(isIOS && !isStandalone) ? 'opacity-50 pointer-events-none' : ''">
                    Aktifkan
                </button>
                <button type="button" @click="disable()" x-show="isEnabled"
                        class="btn-secondary min-h-[36px] px-3 py-1.5 text-xs">Nonaktifkan</button>
                <span x-show="isEnabled" x-cloak class="text-xs font-medium text-green-700 dark:text-green-300">✓ Aktif</span>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Daftar notifikasi -->
<div class="card p-0">
    <?php if (empty($notifikasi)): ?>
        <div class="px-4 py-16 text-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-12 w-12 text-[var(--text-subtle)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
            </svg>
            <p class="mt-3 text-sm font-medium text-[var(--text)]">Belum ada notifikasi</p>
            <p class="mt-1 text-sm text-[var(--text-muted)]">Pemberitahuan terbaru akan muncul di sini.</p>
        </div>
    <?php else: ?>
        <ul class="divide-y divide-[var(--border)]">
            <?php foreach ($notifikasi as $n): ?>
                <li class="flex items-start gap-3 px-4 py-3 <?= (int) $n['is_read'] === 0 ? 'bg-teal-50/50 dark:bg-teal-500/5' : '' ?>">
                    <span class="mt-1 inline-flex shrink-0 items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-medium <?= $typeStyle[$n['type']] ?? $typeStyle['system'] ?>">
                        <?= esc($typeLabel[$n['type']] ?? 'Sistem') ?>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-semibold <?= (int) $n['is_read'] === 0 ? 'text-[var(--text)]' : 'text-[var(--text-muted)]' ?>"><?= esc($n['title']) ?></p>
                            <?php if ((int) $n['is_read'] === 0): ?>
                                <span class="h-2 w-2 shrink-0 rounded-full bg-teal-500" title="Belum dibaca"></span>
                            <?php endif; ?>
                        </div>
                        <p class="mt-0.5 text-sm text-[var(--text-muted)]"><?= esc($n['body']) ?></p>
                        <p class="mt-1 text-xs text-[var(--text-subtle)]"><?= esc(date('d/m/Y H:i', strtotime($n['created_at']))) ?></p>
                    </div>
                    <?php if ((int) $n['is_read'] === 0): ?>
                        <a href="<?= site_url('/notifikasi/baca/' . (int) $n['id']) ?>"
                           class="shrink-0 rounded-lg px-2 py-1 text-xs font-medium text-teal-600 hover:bg-teal-50 dark:text-teal-300 dark:hover:bg-teal-500/10">Tandai dibaca</a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<script>
function pushManager() {
    return {
        isEnabled: false,
        canEnable: false,
        isIOS: false,
        isStandalone: false,

        init() {
            this.detectIOS();
            if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                this.canEnable = false;
                return;
            }
            this.canEnable = true;
            navigator.serviceWorker.ready.then(reg => {
                return reg.pushManager.getSubscription();
            }).then(sub => {
                this.isEnabled = !!sub;
            }).catch(() => {});
        },

        detectIOS() {
            const ua = navigator.userAgent || '';
            this.isIOS = /iPad|iPhone|iPod/.test(ua) && !/Windows/.test(ua);
            this.isStandalone = window.matchMedia && window.matchMedia('(display-mode: standalone)').matches
                || window.navigator.standalone === true;
        },

        async enable() {
            try {
                const perm = await Notification.requestPermission();
                if (perm !== 'granted') {
                    alert('Izin notifikasi tidak diberikan.');
                    return;
                }
                const reg = await navigator.serviceWorker.ready;
                const keyResp = await fetch('<?= site_url('/api/push/vapid-public-key') ?>');
                const keyData = await keyResp.json();
                const publicKey = keyData.publicKey;

                let sub = await reg.pushManager.getSubscription();
                if (!sub) {
                    sub = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: this.urlBase64ToUint8Array(publicKey),
                    });
                }

                const json = sub.toJSON ? sub.toJSON() : {
                    endpoint: sub.endpoint,
                    keys: { p256dh: sub.getKey('p256dh') ? btoa(String.fromCharCode(...new Uint8Array(sub.getKey('p256dh')))) : null,
                            auth: sub.getKey('auth') ? btoa(String.fromCharCode(...new Uint8Array(sub.getKey('auth')))) : null }
                };

                await fetch('<?= site_url('/api/push/subscribe') ?>', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(json),
                });

                this.isEnabled = true;
            } catch (e) {
                console.error(e);
                alert('Gagal mengaktifkan notifikasi: ' + e.message);
            }
        },

        async disable() {
            try {
                const reg = await navigator.serviceWorker.ready;
                const sub = await reg.pushManager.getSubscription();
                if (sub) {
                    const json = sub.toJSON ? sub.toJSON() : { endpoint: sub.endpoint };
                    await fetch('<?= site_url('/api/push/unsubscribe') ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(json),
                    });
                    await sub.unsubscribe();
                }
                this.isEnabled = false;
            } catch (e) {
                console.error(e);
            }
        },

        urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - base64String.length % 4) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const rawData = atob(base64);
            const outputArray = new Uint8Array(rawData.length);
            for (let i = 0; i < rawData.length; ++i) {
                outputArray[i] = rawData.charCodeAt(i);
            }
            return outputArray;
        }
    };
}
</script>

<?= $this->endSection() ?>
