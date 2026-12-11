<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * TransaksiModel — model baca/tulis tabel transaksi.
 *
 * CATATAN: kelas ini fokus pada agregasi statistik dashboard (Task 3).
 * Operasi mutasi stok + state machine (Pinjam/Kembali/Void) dikerjakan penuh
 * pada Task 4 lewat Service Layer agar konsisten dengan blueprint arsitektur.
 */
class TransaksiModel extends Model
{
    protected $table            = 'transaksi';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $allowedFields    = [
        'kode', 'id_santri', 'id_barang', 'jumlah_pinjam', 'jumlah_kembali',
        'tanggal_pinjam', 'tanggal_deadline', 'tanggal_kembali', 'kondisi_kembali',
        'admin_pinjam', 'admin_kembali', 'status',
        'cancel_requested_by', 'cancel_requested_at', 'cancel_request_reason',
        'cancelled_by', 'cancelled_at', 'cancel_reason',
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';

    /**
     * Jumlah unit yang sedang dipinjam (status Dipinjam + Sebagian).
     * Menghitung jumlah unit (jumlah_pinjam - jumlah_kembali) yang masih beredar.
     */
    public function countSedangDipinjam(): int
    {
        $row = $this->db->query(
            'SELECT COALESCE(SUM(jumlah_pinjam - jumlah_kembali), 0) AS total
             FROM transaksi
             WHERE deleted_at IS NULL AND status IN (\'Dipinjam\', \'Sebagian\')'
        )->getRow();

        return (int) ($row->total ?? 0);
    }

    /**
     * Jumlah santri unik yang punya transaksi aktif (belum final).
     */
    public function countSantriPeminjam(): int
    {
        $row = $this->db->query(
            'SELECT COUNT(DISTINCT id_santri) AS total
             FROM transaksi
             WHERE deleted_at IS NULL AND status IN (\'Dipinjam\', \'Sebagian\')'
        )->getRow();

        return (int) ($row->total ?? 0);
    }

    /**
     * Jumlah transaksi aktif yang melewati tanggal_deadline (jatuh tempo/terlambat).
     */
    public function countJatuhTempo(): int
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS total
             FROM transaksi
             WHERE deleted_at IS NULL
               AND status IN (\'Dipinjam\', \'Sebagian\')
               AND tanggal_deadline IS NOT NULL
               AND tanggal_deadline < CURDATE()'
        )->getRow();

        return (int) ($row->total ?? 0);
    }

    /**
     * Deret 14 hari terakhir: jumlah transaksi peminjaman per hari (untuk grafik).
     *
     * @return list<array{label: string, total: int}>
     */
    public function dailySeries(int $days = 14): array
    {
        $start = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

        $rows = $this->db->query(
            'SELECT tanggal_pinjam AS tgl, COUNT(*) AS total
             FROM transaksi
             WHERE deleted_at IS NULL AND tanggal_pinjam >= ?
             GROUP BY tanggal_pinjam
             ORDER BY tanggal_pinjam ASC',
            [$start]
        )->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[$row['tgl']] = (int) $row['total'];
        }

        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $date = date('Y-m-d', strtotime('+' . $i . ' days', strtotime($start)));
            $series[] = [
                'label' => date('d M', strtotime($date)),
                'total' => $map[$date] ?? 0,
            ];
        }

        return $series;
    }

    /**
     * 5 barang terpopuler berdasarkan frekuensi transaksi (aktif + historis).
     *
     * @return list<array>
     */
    public function topBarang(int $limit = 5): array
    {
        return $this->db->table('transaksi AS t')
            ->select('b.nama_barang, b.kode, COUNT(*) AS total')
            ->join('barang AS b', 'b.id = t.id_barang', 'inner')
            ->where('t.deleted_at', null)
            ->groupBy('t.id_barang, b.nama_barang, b.kode')
            ->orderBy('total', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * Daftar peminjam terbaru (transaksi paling baru).
     *
     * @return list<array>
     */
    public function recentPeminjam(int $limit = 5): array
    {
        return $this->db->table('transaksi AS t')
            ->select('t.id, t.kode, t.jumlah_pinjam, t.status, t.tanggal_pinjam, t.tanggal_deadline, s.nama_santri, s.nomor_kamar, b.nama_barang')
            ->join('santri AS s', 's.id = t.id_santri', 'inner')
            ->join('barang AS b', 'b.id = t.id_barang', 'inner')
            ->where('t.deleted_at', null)
            ->orderBy('t.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}