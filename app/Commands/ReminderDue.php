<?php

namespace App\Commands;

use App\Models\NotifikasiModel;
use App\Services\NotifikasiService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * ReminderDue — pseudo-cron harian (08:00 WIB) pengingat jatuh tempo.
 *
 * Cek transaksi berstatus Dipinjam/Sebagian yang tanggal_deadline < hari ini
 * (terlambat) dan belum diingatkan hari ini, lalu kirim notifikasi hybrid
 * (in-app + web push) ke pengurus & super_admin. Dedupe sederhana: cek notifikasi
 * `jatuh_tempo` untuk transaksi itu pada hari ini.
 *
 * Jalankan: php spark reminder:due
 */
class ReminderDue extends BaseCommand
{
    protected $group       = 'SIMPERKAS';
    protected $name        = 'reminder:due';
    protected $description = 'Kirim pengingat jatuh tempo transaksi terlambat (in-app + web push).';
    protected $usage       = 'reminder:due';

    public function run(array $params)
    {
        $db = db_connect();
        $notifModel = model(NotifikasiModel::class);
        $service    = new NotifikasiService();

        $today = date('Y-m-d');

        // Transaksi terlambat (deadline < hari ini) dan masih aktif.
        $rows = $db->query(
            'SELECT t.id, t.kode, t.id_santri, t.id_barang, t.tanggal_deadline,
                    s.nama_santri, b.nama_barang
             FROM transaksi t
             JOIN santri s ON s.id = t.id_santri
             JOIN barang b ON b.id = t.id_barang
             WHERE t.deleted_at IS NULL
               AND t.status IN (\'Dipinjam\', \'Sebagian\')
               AND t.tanggal_deadline IS NOT NULL
               AND t.tanggal_deadline < ?',
            [$today]
        )->getResultArray();

        CLI::write('Pengecekan pengingat jatuh tempo (' . $today . ')...', 'light_gray');
        CLI::write('Ditemukan ' . count($rows) . ' transaksi terlambat.', 'white');

        // Kumpulkan penerima (pengurus + super_admin) sekali saja.
        $penerima = $this->penerimaIds();

        if ($penerima === []) {
            CLI::write('Tidak ada penerima (pengurus/super_admin aktif).', 'yellow');
        }

        $dikirim = 0;

        foreach ($rows as $row) {
            $trxId = (int) $row['id'];

            // Dedupe: cek apakah sudah ada notifikasi jatuh_tempo hari ini.
            $already = false;
            foreach ($penerima as $uid) {
                if ($notifModel->hasToday($uid, $trxId, 'jatuh_tempo')) {
                    $already = true;
                    break;
                }
            }

            if ($already) {
                CLI::write('  [skip] ' . $row['kode'] . ' sudah diingatkan hari ini.', 'yellow');
                continue;
            }

            $title = 'Jatuh Tempo Pengembalian';
            $body  = 'Transaksi ' . $row['kode'] . ' (' . $row['nama_santri'] . ' — ' . $row['nama_barang']
                   . ') melewati tenggat ' . date('d/m/Y', strtotime($row['tanggal_deadline'])) . '.';

            foreach ($penerima as $uid) {
                try {
                    $service->notify($uid, $title, $body, 'jatuh_tempo', 'transaksi', $trxId, '/transaksi');
                } catch (\Throwable $e) {
                    CLI::error('  Gagal kirim ke user ' . $uid . ': ' . $e->getMessage());
                }
            }

            $dikirim++;
            CLI::write('  [kirim] ' . $row['kode'] . ' -> ' . count($penerima) . ' penerima', 'green');
        }

        CLI::write('Selesai: ' . $dikirim . ' transaksi diingatkan, ' . (count($rows) - $dikirim) . ' dilewati.', 'green');
    }

    /**
     * @return list<int> id user aktif dengan role pengurus / super_admin.
     */
    private function penerimaIds(): array
    {
        $db = db_connect();

        $rows = $db->query(
            'SELECT DISTINCT u.id FROM users u JOIN roles r ON r.id = u.role_id
             WHERE r.name IN (?, ?) AND u.deleted_at IS NULL AND u.is_active = 1',
            ['pengurus', 'super_admin']
        )->getResultArray();

        return array_map(static fn (array $r): int => (int) $r['id'], $rows);
    }
}