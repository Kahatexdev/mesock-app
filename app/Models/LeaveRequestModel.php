<?php

namespace App\Models;

use CodeIgniter\Model;

class LeaveRequestModel extends Model
{
    protected $table            = 'leave_requests';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'employee_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'effective_days',
        'reason',
        'status',
        'requested_by',
        'approved_by',
        'approved_at',
        'approval_note',
        'attachment_path',
        'attachment_mime',
        'attachment_name',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'employee_id'   => 'required|is_natural_no_zero',
        'leave_type_id' => 'required|is_natural_no_zero',
        'start_date'    => 'required|valid_date',
        'end_date'      => 'required|valid_date',
    ];

    public function withDetails()
    {
        // nama karyawan di-alias "fullname" biar view lama tetap jalan
        return $this->select('
                leave_requests.*,
                employees.name as fullname, employees.nik as employee_nik, employees.team_id,
                teams.name as team_name, teams.max_leave_per_day,
                leave_types.name as type_name, leave_types.color as type_color,
                approver.fullname as approver_name,
                requester.fullname as requester_name
            ')
            ->join('employees', 'employees.id = leave_requests.employee_id', 'left')
            ->join('teams', 'teams.id = employees.team_id', 'left')
            ->join('leave_types', 'leave_types.id = leave_requests.leave_type_id', 'left')
            ->join('user_profiles approver', 'approver.user_id = leave_requests.approved_by', 'left')
            ->join('user_profiles requester', 'requester.user_id = leave_requests.requested_by', 'left');
    }

    public function getFiltered(array $filters = [], int $perPage = 15)
    {
        $builder = $this->withDetails();

        if (! empty($filters['employee_id'])) {
            $builder->where('leave_requests.employee_id', $filters['employee_id']);
        }
        if (! empty($filters['status'])) {
            $builder->where('leave_requests.status', $filters['status']);
        }
        if (! empty($filters['leave_type_id'])) {
            $builder->where('leave_requests.leave_type_id', $filters['leave_type_id']);
        }
        if (! empty($filters['date_from'])) {
            $builder->where('leave_requests.end_date >=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $builder->where('leave_requests.start_date <=', $filters['date_to']);
        }

        // yang menunggu persetujuan: urut dari tanggal paling dekat
        $dir = ($filters['status'] ?? '') === 'pending' ? 'ASC' : 'DESC';

        return $builder->orderBy('leave_requests.start_date', $dir)->paginate($perPage);
    }

    /**
     * Semua cuti yang beririsan dengan rentang tanggal.
     */
    public function getInRange(string $start, string $end, array $statuses = ['approved'], ?int $teamId = null, ?int $excludeId = null): array
    {
        $builder = $this->withDetails()
            ->where('leave_requests.start_date <=', $end)
            ->where('leave_requests.end_date >=', $start)
            ->whereIn('leave_requests.status', $statuses);

        if ($teamId) {
            $builder->where('employees.team_id', $teamId);
        }
        if ($excludeId) {
            $builder->where('leave_requests.id !=', $excludeId);
        }

        return $builder->orderBy('leave_requests.start_date', 'ASC')->findAll();
    }

    /**
     * Siapa aja yang off di tanggal tertentu, diurutkan per tim lalu nama.
     */
    public function getOffOnDate(string $date, ?int $teamId = null, array $statuses = ['approved']): array
    {
        $rows = $this->getInRange($date, $date, $statuses, $teamId);

        usort($rows, static fn($a, $b) => [$a['team_name'] ?? '', $a['fullname'] ?? ''] <=> [$b['team_name'] ?? '', $b['fullname'] ?? '']);

        return $rows;
    }

    public function hasOverlap(int $employeeId, string $start, string $end, ?int $excludeId = null): bool
    {
        $builder = $this->where('employee_id', $employeeId)
            ->whereIn('status', ['pending', 'approved'])
            ->where('start_date <=', $end)
            ->where('end_date >=', $start);

        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }

        return $builder->countAllResults() > 0;
    }

    public function countPending(): int
    {
        return $this->where('status', 'pending')->countAllResults();
    }

    /**
     * Per tanggal dalam rentang cuti ini: berapa orang satu tim (dan semua tim) yang sudah off.
     */
    public function getConflicts(array $request, int $teamSize = 0): array
    {
        $max    = $request['max_leave_per_day'] ?? null;
        $max    = $max !== null ? (int) $max : null;
        $others = $this->getInRange($request['start_date'], $request['end_date'], ['approved'], null, (int) $request['id']);

        $period = new \DatePeriod(
            new \DateTime($request['start_date']),
            new \DateInterval('P1D'),
            (new \DateTime($request['end_date']))->modify('+1 day')
        );

        $rows = [];

        foreach ($period as $day) {
            $date      = $day->format('Y-m-d');
            $teamNames = [];
            $total     = 0;

            foreach ($others as $o) {
                if ($o['start_date'] <= $date && $o['end_date'] >= $date) {
                    $total++;

                    if ($o['team_id'] !== null && $o['team_id'] == $request['team_id']) {
                        $teamNames[] = $o['fullname'] . ' (' . $o['type_name'] . ')';
                    }
                }
            }

            $teamTotal = count($teamNames) + 1; // termasuk orang ini

            $rows[] = [
                'date'       => $date,
                'team_off'   => count($teamNames),
                'team_total' => $teamTotal,
                'total_off'  => $total,
                'team_names' => $teamNames,
                'over_limit' => $max !== null && $teamTotal > $max,
                'all_off'    => $teamSize > 1 && $teamTotal >= $teamSize,
            ];
        }

        return $rows;
    }

    public function getForEmployee(int $employeeId, int $limit = 50): array
    {
        return $this->withDetails()
            ->where('leave_requests.employee_id', $employeeId)
            ->orderBy('leave_requests.start_date', 'DESC')
            ->findAll($limit);
    }

    public function findWithDetails(int $id): ?array
    {
        return $this->withDetails()->where('leave_requests.id', $id)->first();
    }

    public function getPendingWithDetails(): array
    {
        return $this->withDetails()
            ->where('leave_requests.status', 'pending')
            ->orderBy('leave_requests.start_date', 'ASC')
            ->findAll();
    }

    public function sumEffectiveDays(int $employeeId, int $year, array $statuses = ['approved']): int
    {
        return $this->sumEffectiveDaysInPeriod($employeeId, $year . '-01-01', $year . '-12-31', $statuses);
    }

    public function sumEffectiveDaysInPeriod(int $employeeId, string $periodStart, string $periodEnd, array $statuses = ['approved']): int
    {
        if ($statuses === []) {
            return 0;
        }

        $row = $this->selectSum('leave_requests.effective_days', 'total')
            ->join('leave_types', 'leave_types.id = leave_requests.leave_type_id', 'inner')
            ->where('leave_requests.employee_id', $employeeId)
            ->whereIn('leave_requests.status', $statuses)
            ->where('leave_requests.start_date >=', $periodStart)
            ->where('leave_requests.start_date <=', $periodEnd)
            ->where('leave_types.deducts_quota', 1)
            ->first();

        return (int) ($row['total'] ?? 0);
    }
}
