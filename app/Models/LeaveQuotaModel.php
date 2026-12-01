<?php

namespace App\Models;

use CodeIgniter\Model;

class LeaveQuotaModel extends Model
{
    protected $table            = 'employee_leave_quotas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = ['employee_id', 'year', 'quota', 'carry_over', 'note'];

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
            ->first();
    }

    public function getOrCreate(int $employeeId, int $year): array
    {
        $row = $this->getFor($employeeId, $year);

        if ($row !== null) {
            return $row;
        }

        $defaultQuota = (int) config('Cuti')->defaultAnnualQuota;

        $id = $this->insert([
            'employee_id' => $employeeId,
            'year'        => $year,
            'quota'       => $defaultQuota,
            'carry_over'  => 0,
        ]);

        if (! $id) {
            // Mungkin kalah race dengan request lain yang baru membuat baris yang sama.
            $row = $this->getFor($employeeId, $year);

            if ($row !== null) {
                return $row;
            }

            throw new \RuntimeException('Gagal membuat kuota cuti: ' . implode(', ', $this->errors()));
        }

        return $this->find($id);
    }
}