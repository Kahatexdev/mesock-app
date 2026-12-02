<?php

namespace App\Models;

use CodeIgniter\Model;

class LeaveQuotaModel extends Model
{
    protected $table            = 'employee_leave_quotas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = ['employee_id', 'year', 'period_start', 'period_end', 'quota', 'carry_over', 'note'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'employee_id' => 'required|is_natural_no_zero',
        'year'        => 'required|is_natural_no_zero',
        'quota'       => 'required|is_natural',
        'carry_over'  => 'permit_empty|is_natural',
    ];

    public function getFor(int $employeeId, int $year): ?array
    {
        return $this->where('employee_id', $employeeId)
            ->where('year', $year)
            ->orderBy('period_start', 'DESC')
            ->first();
    }

    public function getForPeriod(int $employeeId, string $periodStart): ?array
    {
        if (! $this->db->fieldExists('period_start', $this->table)) {
            return $this->where('employee_id', $employeeId)
                ->where('year', (int) substr($periodStart, 0, 4))
                ->first();
        }

        return $this->where('employee_id', $employeeId)
            ->where('period_start', $periodStart)
            ->first();
    }

    public function getOrCreate(int $employeeId, int $year): array
    {
        return $this->getOrCreateForPeriod($employeeId, $year . '-01-01', $year . '-12-31');
    }

    public function getOrCreateForPeriod(int $employeeId, string $periodStart, string $periodEnd): array
    {
        $row = $this->getForPeriod($employeeId, $periodStart);

        if ($row !== null) {
            return $row;
        }

        $defaultQuota = (int) config('Cuti')->defaultAnnualQuota;
        $periodYear   = (int) substr($periodStart, 0, 4);
        $hasPeriod    = $this->db->fieldExists('period_start', $this->table);

        $insertData = [
            'employee_id' => $employeeId,
            'year'        => $periodYear,
            'quota'       => $defaultQuota,
            'carry_over'  => 0,
        ];

        if ($hasPeriod) {
            $insertData['period_start'] = $periodStart;
            $insertData['period_end']   = $periodEnd;
        }

        $id = $this->insert($insertData);

        if (! $id) {
            // Mungkin kalah race dengan request lain yang baru membuat baris yang sama.
            $row = $this->getForPeriod($employeeId, $periodStart);

            if ($row !== null) {
                return $row;
            }

            throw new \RuntimeException('Gagal membuat kuota cuti: ' . implode(', ', $this->errors()));
        }

        return $this->find($id);
    }
}
