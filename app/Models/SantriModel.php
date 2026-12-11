<?php

namespace App\Models;

use CodeIgniter\Model;

class SantriModel extends Model
{
    protected $table            = 'santri';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $allowedFields    = ['nama_santri', 'nomor_kamar'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';

    /**
     * Daftar santri dengan filter search (nama / nomor kamar).
     */
    public function listing(?string $search = null): array
    {
        $builder = $this->orderBy('nama_santri', 'ASC');

        if ($search !== null && $search !== '') {
            $builder->groupStart()
                    ->like('nama_santri', $search)
                    ->orLike('nomor_kamar', $search)
                    ->groupEnd();
        }

        return $builder->findAll();
    }

    /**
     * Deteksi duplikat nama_santri + nomor_kamar (kecuali id sendiri saat update).
     */
    public function isDuplicate(string $nama, string $kamar, ?int $excludeId = null): bool
    {
        $builder = $this->where('nama_santri', $nama)->where('nomor_kamar', $kamar);

        if ($excludeId !== null) {
            $builder->where('id !=', $excludeId);
        }

        return $builder->first() !== null;
    }
}