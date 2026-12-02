<?php

namespace App\Libraries;

use App\Models\EmployeeModel;
use App\Models\UserProfileModel;

class CurrentEmployee
{
    public function get(): ?array
    {
        if (! auth()->loggedIn()) {
            return null;
        }

        $profile = (new UserProfileModel())->where('user_id', auth()->id())->first();

        if ($profile === null || empty($profile['employee_id']) || empty($profile['is_active'])) {
            return null;
        }

        $employee = (new EmployeeModel())
            ->select('employees.*, teams.name as team_name')
            ->join('teams', 'teams.id = employees.team_id', 'left')
            ->where('employees.nik', $profile['employee_id'])
            ->first();

        return $employee !== null && $employee['is_active'] ? $employee : null;
    }
}