<?php

namespace App\Libraries;

use App\Models\EmployeeModel;
use App\Models\LeaveNotificationModel;
use App\Models\LeaveTypeModel;
use App\Models\UserProfileModel;

class LeaveNotifier
{
    private LeaveNotificationModel $notifications;

    public function __construct()
    {
        $this->notifications = new LeaveNotificationModel();
    }

    public function submitted(array $leave, int $actorUserId): void
    {
        $info       = $this->describe($leave);
        $recipients = $this->staffUserIds($actorUserId);
        $title      = 'Pengajuan cuti baru';
        $message    = sprintf(
            '%s mengajukan %s %s s/d %s (%d hari efektif).',
            $info['name'],
            $info['type'],
            $info['start'],
            $info['end'],
            $info['days']
        );

        $this->notifications->createForUsers($recipients, [
            'leave_request_id' => (int) $leave['id'],
            'type'             => 'submitted',
            'title'            => $title,
            'message'          => $message,
        ]);

        $this->push($recipients, $title, $message, site_url('cuti/persetujuan/' . (int) $leave['id']), (int) $leave['id']);
    }

    public function decided(array $leave, string $decision, int $actorUserId): void
    {
        $recipient = $this->ownerUserId($leave);

        if ($recipient === null || $recipient === $actorUserId) {
            return;
        }

        $info     = $this->describe($leave);
        $approved = $decision === 'approved';
        $note     = trim((string) ($leave['approval_note'] ?? ''));
        $title    = $approved ? 'Pengajuan cuti disetujui' : 'Pengajuan cuti ditolak';
        $message  = sprintf(
            'Pengajuan %s %s s/d %s %s.',
            $info['type'],
            $info['start'],
            $info['end'],
            $approved ? 'disetujui' : 'ditolak'
        );

        if (! $approved && $note !== '') {
            $message .= ' Catatan: ' . $note;
        }

        $this->notifications->createForUsers([$recipient], [
            'leave_request_id' => (int) $leave['id'],
            'type'             => $approved ? 'approved' : 'rejected',
            'title'            => $title,
            'message'          => $message,
        ]);

        $this->push([$recipient], $title, $message, site_url('cuti/riwayat/' . (int) $leave['id']), (int) $leave['id']);
    }

    public function cancelled(array $leave, int $actorUserId, bool $byStaff): void
    {
        $info       = $this->describe($leave);
        $recipients = $byStaff ? [$this->ownerUserId($leave)] : $this->staffUserIds($actorUserId);
        $recipients = array_values(array_filter(
            $recipients,
            static fn (?int $id): bool => $id !== null && $id !== $actorUserId
        ));

        if ($recipients === []) {
            return;
        }

        $title   = 'Pengajuan cuti dibatalkan';
        $message = sprintf(
            'Pengajuan %s %s s/d %s dibatalkan.',
            $info['type'],
            $info['start'],
            $info['end']
        );

        $this->notifications->createForUsers($recipients, [
            'leave_request_id' => (int) $leave['id'],
            'type'             => 'cancelled',
            'title'            => $title,
            'message'          => $message,
        ]);

        $url = $byStaff
            ? site_url('cuti/riwayat/' . (int) $leave['id'])
            : site_url('cuti/persetujuan/' . (int) $leave['id']);

        $this->push($recipients, $title, $message, $url, (int) $leave['id']);
    }

    private function push(array $userIds, string $title, string $message, string $url, int $leaveId): void
    {
        if ($userIds === []) {
            return;
        }

        try {
            (new WebPushNotifier())->sendToUsers($userIds, [
                'title' => $title,
                'body'  => $message,
                'url'   => $url,
                'tag'   => 'leave-' . $leaveId,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'WebPush gagal: ' . $e->getMessage());
        }
    }

    public function ownerUserId(array $leave): ?int
    {
        $employeeId = (int) ($leave['employee_id'] ?? 0);

        if ($employeeId > 0) {
            $employee = (new EmployeeModel())->find($employeeId);

            if ($employee !== null && ! empty($employee['nik'])) {
                $profile = (new UserProfileModel())->where('employee_id', $employee['nik'])->first();

                if ($profile !== null && (int) $profile['user_id'] > 0) {
                    return (int) $profile['user_id'];
                }
            }
        }

        $requestedBy = (int) ($leave['requested_by'] ?? 0);

        return $requestedBy > 0 ? $requestedBy : null;
    }

    private function staffUserIds(int $excludeUserId): array
    {
        $builder = db_connect()->table('auth_groups_users agu')
            ->select('agu.user_id')
            ->join('users u', 'u.id = agu.user_id', 'inner')
            ->where('agu.group', 'staff')
            ->where('u.active', 1);

        if ($excludeUserId > 0) {
            $builder->where('agu.user_id !=', $excludeUserId);
        }

        $rows = $builder->get()->getResultArray();

        return array_map('intval', array_column($rows, 'user_id'));
    }

    private function describe(array $leave): array
    {
        $employee = (new EmployeeModel())->find((int) ($leave['employee_id'] ?? 0));
        $type     = (new LeaveTypeModel())->find((int) ($leave['leave_type_id'] ?? 0));

        return [
            'name'  => $employee['name'] ?? 'Karyawan',
            'type'  => $type['name'] ?? 'Cuti',
            'start' => date('d M Y', strtotime((string) ($leave['start_date'] ?? ''))),
            'end'   => date('d M Y', strtotime((string) ($leave['end_date'] ?? ''))),
            'days'  => (int) ($leave['effective_days'] ?? 0),
        ];
    }
}