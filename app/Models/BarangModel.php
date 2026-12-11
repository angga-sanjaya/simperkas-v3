<?php

namespace App\Models;

use CodeIgniter\Model;

class BarangModel extends Model
{
    protected $table            = 'barang';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $allowedFields    = [
        'kode', 'nama_barang', 'kategori', 'jumlah_awal', 'jumlah_tersedia',
        'created_by', 'updated_by',
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';

    /**
     * Hasilkan kode barang berikutnya (BRG###) dari id auto-increment,
     * bukan MAX() string — anti lexicographic bug (BRG999 > BRG1000).
     */
    public function nextKode(): string
    {
        $row = $this->db->query(
            'SELECT MAX(id) AS max_id FROM barang'
        )->getRow();

        $next = ((int) ($row->max_id ?? 0)) + 1;

        return 'BRG' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Query dasar daftar barang dengan filter search + kategori (soft-delete diabaikan).
     */
    public function listing(?string $search = null, ?string $kategori = null): array
    {
        $builder = $this->orderBy('nama_barang', 'ASC');

        if ($search !== null && $search !== '') {
            $builder->groupStart()
                    ->like('nama_barang', $search)
                    ->orLike('kode', $search)
                    ->orLike('kategori', $search)
                    ->groupEnd();
        }

        if ($kategori !== null && $kategori !== '') {
            $builder->where('kategori', $kategori);
        }

        return $builder->findAll();
    }

    /**
     * Daftar kategori unik (untuk dropdown filter & form).
     *
     * @return list<string>
     */
    public function distinctKategori(): array
    {
        $rows = $this->select('kategori')
            ->distinct()
            ->orderBy('kategori', 'ASC')
            ->findAll();

        return array_map(static fn (array $r): string => (string) $r['kategori'], $rows);
    }

    /**
     * Apakah ada transaksi aktif (belum final) yang mereferensikan barang ini?
     */
    public function hasActiveTransaction(int $id): bool
    {
        $count = $this->db->table('transaksi')
            ->where('id_barang', $id)
            ->whereIn('status', ['Dipinjam', 'Sebagian', 'Menunggu Pembatalan'])
            ->where('deleted_at', null)
            ->countAllResults();

        return $count > 0;
    }
}