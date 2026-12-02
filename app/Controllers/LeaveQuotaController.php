<?php

namespace App\Controllers;

use App\Libraries\LeaveCalculator;
use App\Models\EmployeeModel;
use App\Models\LeaveQuotaModel;
use App\Models\TeamModel;

class LeaveQuotaController extends BaseController
{
    public function index()
    {
        $request = service('request');
        $year    = (int) ($request->getGet('year') ?: date('Y'));
        $teamId  = (int) ($request->getGet('team_id') ?: 0);

        if ($year < 2000 || $year > 2100) {
            $year = (int) date('Y');
        }

        $employees = (new EmployeeModel())->getActiveWithTeam();

        if ($teamId > 0) {
            $employees = array_values(array_filter(
                $employees,
                static fn (array $employee): bool => (int) ($employee['team_id'] ?? 0) === $teamId
            ));
        }

        $quotaModel = new LeaveQuotaModel();
        $calculator = new LeaveCalculator();
        $rows       = [];

        foreach ($employees as $employee) {
            $summary = $calculator->summaryForEmployee($employee, $year);
            $rows[]  = [
                'employee' => $employee,
                'quota'    => $quotaModel->getOrCreateForPeriod((int) $employee['id'], $summary['period_start'], $summary['period_end']),
                'summary'  => $summary,
            ];
        }

        return view('leaves/quota', [
            'title'  => 'Kuota Cuti',
            'year'   => $year,
            'teamId' => $teamId,
            'teams'  => (new TeamModel())->orderBy('name', 'ASC')->findAll(),
            'rows'   => $rows,
        ]);
    }

    public function update()
    {
        $request = service('request');

        $rules = [
            'employee_id'  => 'required|is_natural_no_zero',
            'year'         => 'required|is_natural_no_zero',
            'period_start' => 'permit_empty|valid_date[Y-m-d]',
            'period_end'   => 'permit_empty|valid_date[Y-m-d]',
            'quota'        => 'required|is_natural',
            'carry_over'   => 'permit_empty|is_natural',
            'note'         => 'permit_empty|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $employeeId  = (int) $request->getPost('employee_id');
        $year        = (int) $request->getPost('year');
        $periodStart = trim((string) $request->getPost('period_start'));
        $periodEnd   = trim((string) $request->getPost('period_end'));
        $quota       = (int) $request->getPost('quota');
        $carryOver   = (int) ($request->getPost('carry_over') ?: 0);
        $note        = trim((string) $request->getPost('note'));
        $teamId      = (int) ($request->getPost('team_id') ?: 0);

        if ($periodStart === '' || $periodEnd === '') {
            $employee = (new EmployeeModel())->find($employeeId);
            $period   = (new LeaveCalculator())->activePeriod($employee['hire_date'] ?? null);
            $periodStart = $period['period_start'];
            $periodEnd   = $period['period_end'];
        }

        $periodYear = (int) substr($periodStart, 0, 4);

        if ($note === 'Sync HRIS') {
            $note = 'Penyesuaian HRD';
        }

        $model = new LeaveQuotaModel();
        $row   = $model->getForPeriod($employeeId, $periodStart);
        $data  = [
            'employee_id'  => $employeeId,
            'year'         => $periodYear,
            'period_start' => $periodStart,
            'period_end'   => $periodEnd,
            'quota'        => $quota,
            'carry_over'   => $carryOver,
            'note'         => $note !== '' ? $note : null,
        ];

        $saved = $row !== null ? $model->update($row['id'], $data) : $model->insert($data);

        if (! $saved) {
            return redirect()->back()->withInput()->with('errors', $model->errors() ?: ['Kuota gagal disimpan.']);
        }

        log_message('info', sprintf(
            'Kuota cuti diubah user=%d employee=%d period=%s..%s quota=%d carry=%d',
            (int) auth()->id(),
            $employeeId,
            $periodStart,
            $periodEnd,
            $quota,
            $carryOver
        ));

        session()->setFlashdata('success', 'Kuota cuti diperbarui.');

        return redirect()->to(site_url('leaves/kuota') . '?year=' . $year . '&team_id=' . $teamId);
    }
}
