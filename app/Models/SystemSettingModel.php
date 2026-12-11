<?php

namespace App\Models;

use CodeIgniter\Model;

class SystemSettingModel extends Model
{
    protected $table      = 'system_settings';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    // `key`/`value` adalah kata kunci SQL sehingga tidak dimasukkan allowedFields default;
    // pembaruan dilakukan lewat query builder dengan backtick agar aman.
    protected $allowedFields = [];

    /**
     * Ambil semua setting dalam bentuk [key => value].
     *
     * @return array<string, string|null>
     */
    public function allKeyValue(): array
    {
        $rows = $this->orderBy('`key`', 'ASC')->findAll();

        $map = [];
        foreach ($rows as $row) {
            $map[$row['key']] = $row['value'] ?? null;
        }

        return $map;
    }

    /**
     * Set nilai satu setting (INSERT ... ON DUPLICATE KEY UPDATE).
     */
    public function setValue(string $key, string $value): void
    {
        $now = date('Y-m-d H:i:s');

        $this->db->query(
            'INSERT INTO system_settings (`key`, `value`, `updated_at`) VALUES (?, ?, ?) '
            . 'ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `updated_at` = VALUES(`updated_at`)',
            [$key, $value, $now]
        );

        // Bersihkan cache helper agar perubahan langsung terasa.
        cache()->delete('setting_' . $key);
    }
}