<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * NotifikasiModel — baca/tulis notifikasi in-app (tabel notifications).
 *
 * Isolasi per user dijamin di level query (WHERE id_user = ...) di seluruh
 * method publik, bukan hanya di controller.
 */
class NotifikasiModel extends Model
{
    protected $table      = 'notifications';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_user', 'title', 'body', 'type', 'ref_type', 'ref_id', 'is_read', 'read_at',
    ];
    // Tabel notifications TIDAK punya kolom updated_at (hanya created_at + read_at),
    // jadi timestamps dimatikan; created_at diisi default DB CURRENT_TIMESTAMP.
    protected $useTimestamps = false;

    /**
     * Jumlah notifikasi belum dibaca milik satu user.
     */
    public function countUnread(int $idUser): int
    {
        $count = $this->where('id_user', $idUser)
            ->where('is_read', 0)
            ->countAllResults();

        return (int) $count;
    }

    /**
     * Daftar notifikasi milik satu user, terbaru dulu (isolasi per user).
     *
     * @return list<array>
     */
    public function listingForUser(int $idUser, int $limit = 50): array
    {
        return $this->where('id_user', $idUser)
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * 5 notifikasi terbaru milik satu user (untuk dropdown bell).
     *
     * @return list<array>
     */
    public function recentForUser(int $idUser, int $limit = 5): array
    {
        return $this->listingForUser($idUser, $limit);
    }

    /**
     * Tandai satu notifikasi sebagai dibaca — hanya jika milik user bersangkutan.
     */
    public function markRead(int $id, int $idUser): bool
    {
        return $this->where('id', $id)
            ->where('id_user', $idUser)
            ->where('is_read', 0)
            ->set(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')])
            ->update();
    }

    /**
     * Tandai semua notifikasi milik satu user sebagai dibaca.
     */
    public function markAllRead(int $idUser): bool
    {
        return $this->where('id_user', $idUser)
            ->where('is_read', 0)
            ->set(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')])
            ->update();
    }

    /**
     * Tulis satu notifikasi in-app (dipakai NotifikasiService / helper hybrid).
     */
    public function create(array $data): int
    {
        $row = [
            'id_user'  => (int) ($data['id_user'] ?? 0),
            'title'    => (string) ($data['title'] ?? ''),
            'body'     => isset($data['body']) ? (string) $data['body'] : null,
            'type'     => (string) ($data['type'] ?? 'system'),
            'ref_type' => isset($data['ref_type']) ? (string) $data['ref_type'] : null,
            'ref_id'   => isset($data['ref_id']) ? (int) $data['ref_id'] : null,
            'is_read'  => 0,
        ];

        $this->insert($row);

        return (int) $this->getInsertID();
    }

    /**
     * Dedupe sederhana pseudo-cron: apakah sudah ada notifikasi `jatuh_tempo`
     * untuk transaksi ini pada hari ini? (dipakai ReminderDue)
     */
    public function hasToday(int $idUser, int $refId, string $type): bool
    {
        $count = $this->where('id_user', $idUser)
            ->where('ref_id', $refId)
            ->where('type', $type)
            ->where('created_at >=', date('Y-m-d 00:00:00'))
            ->countAllResults();

        return $count > 0;
    }
}
