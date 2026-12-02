<?php

namespace App\Models;

use CodeIgniter\Model;

class LeaveNotificationModel extends Model
{
    protected $table            = 'leave_notifications';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'user_id',
        'leave_request_id',
        'type',
        'title',
        'message',
        'is_read',
    ];

    public function forUser(int $userId, int $limit = 30): array
    {
        return $this->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll($limit);
    }

    public function unreadCount(int $userId): int
    {
        return $this->where('user_id', $userId)
            ->where('is_read', 0)
            ->countAllResults();
    }

    public function markRead(int $id, int $userId): bool
    {
        $db = db_connect();
        $db->table('leave_notifications')
            ->where('id', $id)
            ->where('user_id', $userId)
            ->update(['is_read' => 1]);

        return $db->affectedRows() > 0;
    }

    public function markAllRead(int $userId): int
    {
        $db = db_connect();
        $db->table('leave_notifications')
            ->where('user_id', $userId)
            ->where('is_read', 0)
            ->update(['is_read' => 1]);

        return $db->affectedRows();
    }

    /**
     * @param array<int, int|string> $userIds
     * @param array{leave_request_id?: int|null, type: string, title: string, message: string} $data
     */
    public function createForUsers(array $userIds, array $data): int
    {
        $userIds = array_values(array_unique(array_filter(
            array_map('intval', $userIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($userIds === []) {
            return 0;
        }

        $rows = [];

        foreach ($userIds as $userId) {
            $rows[] = [
                'user_id'          => $userId,
                'leave_request_id' => $data['leave_request_id'] ?? null,
                'type'             => (string) $data['type'],
                'title'            => (string) $data['title'],
                'message'          => (string) $data['message'],
                'is_read'          => 0,
            ];
        }

        $db = db_connect();
        $db->table('leave_notifications')->insertBatch($rows);

        return (int) $db->affectedRows();
    }
}