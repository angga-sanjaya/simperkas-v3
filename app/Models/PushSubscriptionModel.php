<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * PushSubscriptionModel — baca/tulis langganan web push (tabel push_subscriptions).
 */
class PushSubscriptionModel extends Model
{
    protected $table      = 'push_subscriptions';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['id_user', 'endpoint', 'p256dh', 'auth'];

    // Tabel ini TIDAK dikelola timestamps oleh CI4 (ada default DB). Query builder
    // insert() tidak menyentuh created_at/updated_at karena tidak di allowedFields.
    protected $useTimestamps = false;

    /**
     * Semua langganan milik satu user.
     *
     * @return list<array>
     */
    public function forUser(int $idUser): array
    {
        return $this->where('id_user', $idUser)->findAll();
    }

    /**
     * Simpan langganan baru. Jika endpoint yang sama sudah ada untuk user ini,
     * perbarui key-nya (dedupe per endpoint per user).
     */
    public function upsert(int $idUser, string $endpoint, string $p256dh, string $auth): void
    {
        $existing = $this->where('id_user', $idUser)
            ->where('endpoint', $endpoint)
            ->first();

        if ($existing !== null) {
            $this->update($existing['id'], ['p256dh' => $p256dh, 'auth' => $auth]);
            return;
        }

        $this->insert([
            'id_user'  => $idUser,
            'endpoint' => $endpoint,
            'p256dh'   => $p256dh,
            'auth'     => $auth,
        ]);
    }

    /**
     * Hapus langganan berdasarkan endpoint (unsubscribe). Endpoint cukup unik
     * secara global sehingga aman untuk dihapus lintas user.
     */
    public function removeByEndpoint(string $endpoint): bool
    {
        return $this->where('endpoint', $endpoint)->delete();
    }

    /**
     * Hapus semua langganan milik satu user.
     */
    public function removeForUser(int $idUser): bool
    {
        return $this->where('id_user', $idUser)->delete();
    }
}
