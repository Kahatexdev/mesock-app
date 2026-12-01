<?php

namespace App\Models;

use CodeIgniter\Model;

class EmployeeModel extends Model
{
    protected $table            = 'employees';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = ['name', 'team_id', 'weekly_off_day', 'is_active'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'name'    => 'required|max_length[150]',
        'team_id' => 'permit_empty|is_natural_no_zero',
    ];

    public function getActiveWithTeam(): array
    {
        return $this->select('employees.*, teams.name as team_name')
            ->join('teams', 'teams.id = employees.team_id', 'left')
            ->where('employees.is_active', 1)
            ->orderBy('employees.name', 'ASC')
            ->findAll();
    }

    public function countActiveByTeam(): array
    {
        $rows = $this->select('team_id, COUNT(*) as total')
            ->where('is_active', 1)
            ->where('team_id IS NOT NULL')
            ->groupBy('team_id')
            ->findAll();

        return array_column($rows, 'total', 'team_id');
    }
}
