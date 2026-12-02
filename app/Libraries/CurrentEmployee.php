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

        $employeeModel = new EmployeeModel();
        $employee      = $employeeModel
            ->select('employees.*, teams.name as team_name')
            ->join('teams', 'teams.id = employees.team_id', 'left')
            ->where('employees.nik', $profile['employee_id'])
            ->first();

        if ($employee === null || ! $employee['is_active']) {
            return null;
        }

        // Backfill hire_date otomatis untuk sesi lama yang login sebelum kolom hire_date ada.
        if (empty($employee['hire_date']) && ! empty($employee['nik'])) {
            try {
                $payload = (new HrsClient())->findEmployeeByNik((string) $employee['nik']);

                if ($payload !== null) {
                    $employeeModel->upsertFromHrs($payload);
                    $employee = $employeeModel
                        ->select('employees.*, teams.name as team_name')
                        ->join('teams', 'teams.id = employees.team_id', 'left')
                        ->where('employees.id', $employee['id'])
                        ->first();
                }
            } catch (\Throwable $e) {
                log_message('warning', 'Auto-backfill hire_date gagal: ' . $e->getMessage());
            }
        }

        return $employee !== null && $employee['is_active'] ? $employee : null;
    }
}
