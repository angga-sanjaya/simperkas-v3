<?php

/**
 * Feature Helper — membaca feature flag dari tabel system_settings.
 *
 * Nilai di-cache 30 detik untuk menghindari query berulang per request.
 * Kolom `key` dan `value` adalah kata kunci SQL, jadi dipakai backtick saat query.
 */

if (! function_exists('system_setting')) {
    /**
     * Ambil satu nilai setting dari system_settings dengan cache 30 detik.
     *
     * @return string|null
     */
    function system_setting(string $key): ?string
    {
        $ttl = 30;
        $cache = cache();

        if ($cached = $cache->get('setting_' . $key)) {
            return $cached;
        }

        $db = db_connect();

        $row = $db->table('system_settings')
            ->where('`key`', $key)
            ->get()
            ->getRow();

        $value = $row->value ?? null;

        $cache->save('setting_' . $key, $value, $ttl);

        return $value;
    }
}

if (! function_exists('santri_feature_enabled')) {
    /**
     * Apakah fitur santri (peminjaman mandiri) diaktifkan?
     */
    function santri_feature_enabled(): bool
    {
        return system_setting('santri_feature_toggle') === 'true';
    }
}

if (! function_exists('push_notif_enabled')) {
    /**
     * Apakah notifikasi web push diaktifkan?
     */
    function push_notif_enabled(): bool
    {
        return system_setting('push_notif_enabled') === 'true';
    }
}

if (! function_exists('deadline_default_days')) {
    /**
     * Jumlah hari default untuk tanggal tenggat pengembalian.
     */
    function deadline_default_days(): int
    {
        $value = system_setting('deadline_default_days');

        return is_numeric($value) ? (int) $value : 3;
    }
}