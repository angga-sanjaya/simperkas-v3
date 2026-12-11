<?php

namespace App\Models;

use CodeIgniter\Model;

class RoleModel extends Model
{
    protected $table      = 'roles';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['name', 'description'];

    /**
     * Ambil daftar permission (name) milik sebuah role.
     *
     * @return list<string>
     */
    public function permissionsOf(int $roleId): array
    {
        $rows = $this->db->table('role_permissions')
            ->select('permissions.name')
            ->join('permissions', 'permissions.id = role_permissions.permission_id', 'inner')
            ->where('role_permissions.role_id', $roleId)
            ->get()
            ->getResultArray();

        return array_column($rows, 'name');
    }

    /**
     * Ambil nama role berdasarkan id.
     */
    public function nameOf(int $roleId): ?string
    {
        $row = $this->find($roleId);

        return $row['name'] ?? null;
    }
}