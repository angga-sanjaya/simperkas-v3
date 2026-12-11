<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Arsipkan transaksi Dikembalikan yang berusia > N hari ke transaksi_arsip.
 * Default N = 365 hari (akhir tahun). Untuk pengujian, N bisa dioverride.
 *
 * Jalankan: php spark archive:old [--days=365]
 */
class ArchiveOld extends BaseCommand
{
    protected $group       = 'SIMPERKAS';
    protected $name        = 'archive:old';
    protected $description = 'Pindahkan transaksi Dikembalikan > N hari ke transaksi_arsip (default 365).';
    protected $usage       = 'archive:old [--days=365]';

    public function run(array $params)
    {
        // Nilai hari bisa diberikan lewat opsi --days N atau --days=N.
        $days = 0;

        if (isset($params['days']) && is_numeric($params['days'])) {
            $days = (int) $params['days'];
        } else {
            // Bentuk --days=N dipecah CLI menjadi key "days=N".
            foreach ($params as $key => $val) {
                if (is_string($key) && str_starts_with($key, 'days=') && is_numeric(substr($key, 5))) {
                    $days = (int) substr($key, 5);
                    break;
                }
            }
            // Argumen posisi (angka pertama) sebagai fallback.
            if ($days <= 0) {
                foreach ($params as $key => $val) {
                    if (is_int($key) && is_numeric($val)) {
                        $days = (int) $val;
                        break;
                    }
                }
            }
        }

        if ($days <= 0) {
            $days = 365;
        }

        $db = db_connect();

        $cutoff = date('Y-m-d', strtotime('-' . $days . ' days'));

        CLI::write('Mengarsipkan transaksi Dikembalikan dengan tanggal_kembali < ' . $cutoff . '...', 'light_gray');

        // Ambil kandidat (Dikembalikan, usia > N hari, belum soft-delete).
        $rows = $db->query(
            'SELECT * FROM transaksi
             WHERE status = \'Dikembalikan\'
               AND deleted_at IS NULL
               AND (tanggal_kembali IS NOT NULL AND tanggal_kembali < ?)',
            [$cutoff]
        )->getResultArray();

        CLI::write('Ditemukan ' . count($rows) . ' transaksi kandidat.', 'white');

        if (count($rows) === 0) {
            CLI::write('Tidak ada yang diarsipkan.', 'green');
            return;
        }

        $moved = 0;

        $db->transStart();

        foreach ($rows as $row) {
            // Simpan id asli untuk soft-delete baris sumber.
            $id = (int) $row['id'];

            // Salin ke arsip tanpa kolom id auto-increment (agar schema cocok).
            unset($row['id']);
            $db->table('transaksi_arsip')->insert($row);

            // Soft-delete baris sumber (immutable: tanpa DELETE fisik).
            $db->query(
                'UPDATE transaksi SET deleted_at = ? WHERE id = ?',
                [date('Y-m-d H:i:s'), $id]
            );

            $moved++;
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            CLI::error('Gagal mengarsipkan (rolled back).');
            return;
        }

        CLI::write($moved . ' transaksi berhasil dipindah ke transaksi_arsip.', 'green');
    }
}