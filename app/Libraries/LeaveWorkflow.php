<?php

namespace App\Libraries;

use App\Models\EmployeeModel;
use App\Models\LeaveRequestLogModel;
use App\Models\LeaveRequestModel;
use App\Models\LeaveTypeModel;

class LeaveWorkflow
{
    private LeaveCalculator $calculator;

    public function __construct()
    {
        $this->calculator = new LeaveCalculator();
    }

    /**
     * Ajukan cuti baru. Mengembalikan ID pengajuan.
     *
     * @param array{employee_id:int, leave_type_id:int, start_date:string, end_date:string, reason?:string, attachment_path?:?string, attachment_mime?:?string, attachment_name?:?string} $data
     */
    public function submit(array $data, int $requestedBy, bool $autoApprove = false): int
    {
        $employeeId  = (int) ($data['employee_id'] ?? 0);
        $leaveTypeId = (int) ($data['leave_type_id'] ?? 0);
        $startDate   = (string) ($data['start_date'] ?? '');
        $endDate     = (string) ($data['end_date'] ?? '');

        $employee = (new EmployeeModel())->find($employeeId);
        $type     = (new LeaveTypeModel())->find($leaveTypeId);

        if (! $employee) {
            throw new \RuntimeException('Karyawan tidak ditemukan.');
        }

        if (! $type || ! $type['is_active']) {
            throw new \RuntimeException('Jenis cuti tidak valid.');
        }

        if ($startDate === '' || $endDate === '') {
            throw new \RuntimeException('Tanggal mulai dan selesai wajib diisi.');
        }

        $period = $this->calculator->activePeriod($employee['hire_date'] ?? null, $startDate);

        if ((bool) $type['deducts_quota']) {
            if ($startDate > $period['period_end']) {
                throw new \RuntimeException(
                    'Masa berlaku kuota cuti sudah berakhir pada ' . $period['period_end'] . ' (reset ' . $period['reset_date'] . ').'
                );
            }

            if ($endDate > $period['period_end']) {
                throw new \RuntimeException(
                    'Pengajuan melewati batas masa berlaku kuota (' . $period['period_end'] . ', reset ' . $period['reset_date'] . ').'
                );
            }
        }

        $effectiveDays = $this->calculator->calculate($startDate, $endDate, $employee['weekly_off_day'] !== null ? (int) $employee['weekly_off_day'] : null);

        if ($effectiveDays < 1) {
            throw new \RuntimeException('Tidak ada hari kerja efektif pada rentang tanggal tersebut.');
        }

        if ($type['max_days'] !== null && $effectiveDays > (int) $type['max_days']) {
            throw new \RuntimeException('Durasi melebihi batas maksimum untuk jenis cuti ini.');
        }

        if ((bool) $type['deducts_quota']) {
            $summary = $this->calculator->summaryForEmployee($employee, null, $startDate);

            if ($effectiveDays > $summary['remaining']) {
                throw new \RuntimeException('Sisa kuota cuti tidak mencukupi (tersedia ' . $summary['remaining'] . ' hari).');
            }
        }

        $leaveModel = new LeaveRequestModel();

        if ($leaveModel->hasOverlap($employeeId, $startDate, $endDate)) {
            throw new \RuntimeException('Karyawan sudah punya pengajuan cuti pada rentang tanggal tersebut.');
        }

        $payload = [
            'employee_id'    => $employeeId,
            'leave_type_id'  => $leaveTypeId,
            'start_date'     => $startDate,
            'end_date'       => $endDate,
            'effective_days' => $effectiveDays,
            'reason'         => $data['reason'] ?? null,
            'status'         => $autoApprove ? 'approved' : 'pending',
            'requested_by'   => $requestedBy,
        ];

        if ($autoApprove) {
            $payload['approved_by'] = $requestedBy;
            $payload['approved_at'] = date('Y-m-d H:i:s');
        }

        foreach (['attachment_path', 'attachment_mime', 'attachment_name'] as $field) {
            if (! empty($data[$field])) {
                $payload[$field] = $data[$field];
            }
        }

        $db = db_connect();
        $db->transStart();

        $id = $leaveModel->insert($payload);

        if (! $id) {
            $db->transRollback();

            throw new \RuntimeException('Gagal menyimpan pengajuan: ' . implode(', ', $leaveModel->errors()));
        }

        (new LeaveRequestLogModel())->record((int) $id, $requestedBy, 'submitted', null, 'pending', null);

        if ($autoApprove) {
            (new LeaveRequestLogModel())->record((int) $id, $requestedBy, 'approved', 'pending', 'approved', null);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            throw new \RuntimeException('Gagal menyimpan pengajuan cuti.');
        }

        if (! $autoApprove) {
            $this->notify(function () use ($leaveModel, $id, $requestedBy): void {
                $row = $leaveModel->find($id);

                if ($row !== null) {
                    (new LeaveNotifier())->submitted($row, $requestedBy);
                }
            });
        }

        return (int) $id;
    }

    public function approve(int $leaveId, int $approverId, ?string $note = null): bool
    {
        return $this->decide($leaveId, $approverId, 'approved', $note);
    }

    public function reject(int $leaveId, int $approverId, string $note): bool
    {
        if (trim($note) === '') {
            throw new \RuntimeException('Alasan penolakan wajib diisi.');
        }

        return $this->decide($leaveId, $approverId, 'rejected', $note);
    }

    private function decide(int $leaveId, int $approverId, string $toStatus, ?string $note): bool
    {
        $leaveModel = new LeaveRequestModel();
        $leave      = $leaveModel->find($leaveId);

        if (! $leave || $leave['status'] !== 'pending') {
            throw new \RuntimeException('Pengajuan ini sudah diproses.');
        }

        if ((int) $leave['requested_by'] === $approverId) {
            throw new \RuntimeException('Tidak dapat memproses pengajuan sendiri.');
        }

        $employee = (new EmployeeModel())->find((int) $leave['employee_id']);

        if (! $employee) {
            throw new \RuntimeException('Karyawan pengaju tidak ditemukan.');
        }

        $effectiveDays = $this->calculator->calculate(
            (string) $leave['start_date'],
            (string) $leave['end_date'],
            $employee['weekly_off_day'] !== null ? (int) $employee['weekly_off_day'] : null
        );

        if ($effectiveDays < 1) {
            throw new \RuntimeException('Tidak ada hari kerja efektif pada rentang tanggal tersebut.');
        }

        $db = db_connect();
        $db->transStart();

        $db->table('leave_requests')
            ->where('id', $leaveId)
            ->where('status', 'pending')
            ->update([
                'status'         => $toStatus,
                'effective_days' => $effectiveDays,
                'approved_by'    => $approverId,
                'approved_at'    => date('Y-m-d H:i:s'),
                'approval_note'  => $note,
            ]);

        $updated = $db->affectedRows() > 0;

        if (! $updated) {
            $db->transRollback();

            throw new \RuntimeException('Pengajuan ini sudah diproses.');
        }

        (new LeaveRequestLogModel())->record(
            $leaveId,
            $approverId,
            $toStatus === 'approved' ? 'approved' : 'rejected',
            'pending',
            $toStatus,
            $note
        );

        $db->transComplete();

        if (! $db->transStatus()) {
            throw new \RuntimeException('Gagal memproses pengajuan.');
        }

        $this->notify(function () use ($leaveModel, $leaveId, $toStatus, $approverId): void {
            $row = $leaveModel->find($leaveId);

            if ($row !== null) {
                (new LeaveNotifier())->decided($row, $toStatus, $approverId);
            }
        });

        return true;
    }

    public function cancel(int $leaveId, int $actorId, bool $isStaff = false, ?string $note = null): bool
    {
        $leaveModel = new LeaveRequestModel();
        $leave      = $leaveModel->find($leaveId);

        if (! $leave || ! in_array($leave['status'], ['pending', 'approved'], true)) {
            throw new \RuntimeException('Pengajuan ini tidak bisa dibatalkan.');
        }

        if (! $isStaff && (int) $leave['requested_by'] !== $actorId) {
            throw new \RuntimeException('Kamu tidak berhak membatalkan pengajuan ini.');
        }

        if (! $isStaff && $leave['status'] === 'approved') {
            throw new \RuntimeException('Pengajuan yang sudah disetujui hanya bisa dibatalkan oleh staff.');
        }

        if ($leave['status'] === 'approved' && trim((string) $note) === '') {
            throw new \RuntimeException('Alasan pembatalan wajib diisi.');
        }

        $db = db_connect();
        $db->transStart();

        $db->table('leave_requests')
            ->where('id', $leaveId)
            ->whereIn('status', ['pending', 'approved'])
            ->update(['status' => 'cancelled']);

        $updated = $db->affectedRows() > 0;

        if (! $updated) {
            $db->transRollback();

            throw new \RuntimeException('Pengajuan ini sudah diproses.');
        }

        (new LeaveRequestLogModel())->record(
            $leaveId,
            $actorId,
            'cancelled',
            $leave['status'],
            'cancelled',
            $note
        );

        $db->transComplete();

        if (! $db->transStatus()) {
            throw new \RuntimeException('Gagal membatalkan pengajuan.');
        }

        $this->notify(function () use ($leaveModel, $leaveId, $actorId, $isStaff): void {
            $row = $leaveModel->find($leaveId);

            if ($row !== null) {
                (new LeaveNotifier())->cancelled($row, $actorId, $isStaff);
            }
        });

        return true;
    }

    private function notify(callable $callback): void
    {
        try {
            $callback();
        } catch (\Throwable $e) {
            log_message('error', 'Notifikasi cuti gagal: ' . $e->getMessage());
        }
    }
}