<?php

namespace App\Models;

use CodeIgniter\Model;

class LeaveRequestLogModel extends Model
{
    protected $table            = 'leave_request_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'leave_request_id',
        'actor_user_id',
        'action',
        'from_status',
        'to_status',
        'note',
    ];

    public function record(
        int $leaveRequestId,
        ?int $actorUserId,
        string $action,
        ?string $fromStatus = null,
        ?string $toStatus = null,
        ?string $note = null
    ): bool {
        return (bool) $this->insert([
            'leave_request_id' => $leaveRequestId,
            'actor_user_id'    => $actorUserId,
            'action'           => $action,
            'from_status'      => $fromStatus,
            'to_status'        => $toStatus,
            'note'             => $note,
        ]);
    }

    public function getForLeave(int $leaveRequestId): array
    {
        return $this->select('leave_request_logs.*, user_profiles.fullname as actor_name')
            ->join('user_profiles', 'user_profiles.user_id = leave_request_logs.actor_user_id', 'left')
            ->where('leave_request_logs.leave_request_id', $leaveRequestId)
            ->orderBy('leave_request_logs.id', 'ASC')
            ->findAll();
    }
}