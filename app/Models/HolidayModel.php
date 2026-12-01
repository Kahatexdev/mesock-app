<?php

namespace App\Models;

use CodeIgniter\Model;

class HolidayModel extends Model
{
    protected $table            = 'holidays';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = ['holiday_date', 'name', 'is_active'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'holiday_date' => 'required|valid_date[Y-m-d]',
        'name'         => 'required|max_length[100]',
    ];

    public function getActiveDates(int $year): array
    {
        $rows = $this->select('holiday_date')
            ->where('is_active', 1)
            ->where('holiday_date >=', $year . '-01-01')
            ->where('holiday_date <=', $year . '-12-31')
            ->findAll();

        return array_column($rows, 'holiday_date');
    }

    public function isHoliday(string $date): bool
    {
        return $this->where('holiday_date', $date)
            ->where('is_active', 1)
            ->countAllResults() > 0;
    }
}