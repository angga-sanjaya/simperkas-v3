<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $allowedFields    = [
        'role_id', 'id_santri', 'fullname', 'gender', 'birth_date', 'address', 'whatsapp',
        'email', 'username', 'password', 'google_id', 'auth_provider',
        'avatar_url', 'remember_token', 'remember_expires_at', 'is_active',
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';

    /**
     * Cari user aktif berdasarkan username (login manual).
     */
    public function findByUsername(string $username): ?array
    {
        return $this->where('username', $username)->first();
    }

    /**
     * Cari user aktif berdasarkan email (whitelist OAuth).
     */
    public function findByEmail(string $email): ?array
    {
        return $this->where('email', $email)->first();
    }
}