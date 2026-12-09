<?php

namespace App\Models;

use CodeIgniter\Model;

class PushSubscriptionModel extends Model
{
    protected $table            = 'push_subscriptions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $dateFormat       = 'datetime';
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'user_id',
        'endpoint',
        'endpoint_hash',
        'public_key',
        'auth_token',
        'content_encoding',
        'user_agent',
    ];

    public function upsertForUser(int $userId, array $input): int
    {
        $endpoint = trim((string) ($input['endpoint'] ?? ''));
        $p256dh   = trim((string) ($input['public_key'] ?? ''));
        $auth     = trim((string) ($input['auth_token'] ?? ''));
        $encoding = trim((string) ($input['content_encoding'] ?? 'aes128gcm'));
        $agent    = trim((string) ($input['user_agent'] ?? ''));

        if ($userId < 1 || ! $this->isValidEndpoint($endpoint) || $p256dh === '' || $auth === '') {
            throw new \InvalidArgumentException('Data langganan notifikasi tidak valid.');
        }

        if (! in_array($encoding, ['aes128gcm', 'aesgcm'], true)) {
            $encoding = 'aes128gcm';
        }

        $hash     = hash('sha256', $endpoint);
        $existing = $this->where('endpoint_hash', $hash)->first();

        $payload = [
            'user_id'          => $userId,
            'endpoint'         => $endpoint,
            'endpoint_hash'    => $hash,
            'public_key'       => substr($p256dh, 0, 255),
            'auth_token'       => substr($auth, 0, 255),
            'content_encoding' => $encoding,
            'user_agent'       => $agent !== '' ? mb_substr($agent, 0, 255) : null,
        ];

        if ($existing !== null) {
            $this->update((int) $existing['id'], $payload);

            return (int) $existing['id'];
        }

        return (int) $this->insert($payload);
    }

    public function deleteForUserByEndpoint(int $userId, string $endpoint): bool
    {
        $endpoint = trim($endpoint);

        if ($userId < 1 || $endpoint === '') {
            return false;
        }

        $this->where('user_id', $userId)
            ->where('endpoint_hash', hash('sha256', $endpoint))
            ->delete();

        return $this->db->affectedRows() > 0;
    }

    public function deleteByEndpoints(array $endpoints): int
    {
        $hashes = array_values(array_unique(array_map(
            static fn (string $ep): string => hash('sha256', trim($ep)),
            array_filter($endpoints, static fn ($ep): bool => is_string($ep) && trim($ep) !== '')
        )));

        if ($hashes === []) {
            return 0;
        }

        $this->whereIn('endpoint_hash', $hashes)->delete();

        return $this->db->affectedRows();
    }

    /**
     * @param list<int|string> $userIds
     */
    public function forUsers(array $userIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $userIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($cleanIds === []) {
            return [];
        }

        return $this->whereIn('user_id', $cleanIds)->findAll();
    }

    private function isValidEndpoint(string $endpoint): bool
    {
        if ($endpoint === '' || strlen($endpoint) > 2048) {
            return false;
        }

        $parts = parse_url($endpoint);

        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && ! empty($parts['host']);
    }
}
