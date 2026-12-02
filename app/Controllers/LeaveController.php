<?php

namespace App\Controllers;

use App\Libraries\LeaveCalculator;
use App\Libraries\LeaveWorkflow;
use App\Models\EmployeeModel;
use App\Models\HolidayModel;
use App\Models\LeaveRequestLogModel;
use App\Models\LeaveRequestModel;
use App\Models\LeaveTypeModel;
use App\Models\TeamModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class LeaveController extends BaseController
{
    public function index()
    {
        $request = service('request');

        $filters = [
            'employee_id'   => $request->getGet('employee_id'),
            'status'        => $request->getGet('status'),
            'leave_type_id' => $request->getGet('leave_type_id'),
            'date_from'     => $request->getGet('date_from'),
            'date_to'       => $request->getGet('date_to'),
        ];

        $summaryDate = $request->getGet('date') ?: date('Y-m-d');

        $leaveModel = new LeaveRequestModel();
        $leaves     = $leaveModel->getFiltered($filters, 15);
        $pager      = $leaveModel->pager;
        $employees  = new EmployeeModel();

        return view('leaves/index', [
            'title'        => 'Cuti & Izin',
            'leaves'       => $leaves,
            'pager'        => $pager,
            'filters'      => $filters,
            'isSuperTeam'  => true, // halaman ini khusus IE (view lama masih baca variabel ini)
            'types'        => (new LeaveTypeModel())->where('is_active', 1)->findAll(),
            'employees'    => $employees->getActiveWithTeam(),
            'summaryDate'  => $summaryDate,
            'offList'      => $leaveModel->getOffOnDate($summaryDate),
            'teamSizes'    => $employees->countActiveByTeam(),
            'pendingCount' => $leaveModel->countPending(),
        ]);
    }

    public function create()
    {
        $employees    = (new EmployeeModel())->getActiveWithTeam();
        $year         = (int) date('Y');
        $holidayModel = new HolidayModel();
        $holidays     = array_values(array_unique(array_merge(
            $holidayModel->getActiveDates($year),
            $holidayModel->getActiveDates($year + 1)
        )));

        $calculator = new LeaveCalculator();
        $quotaMap   = [];

        foreach ($employees as $employee) {
            $empId            = (int) $employee['id'];
            $quotaMap[$empId] = $calculator->summaryForEmployee($employee);
        }

        return view('leaves/form', [
            'title'     => 'Catat Cuti / Izin',
            'types'     => (new LeaveTypeModel())->where('is_active', 1)->findAll(),
            'employees' => $employees,
            'holidays'  => $holidays,
            'quotaMap'  => $quotaMap,
        ]);
    }

    public function store()
    {
        $request     = service('request');
        $employeeId  = (int) $request->getPost('employee_id');
        $startDate   = (string) $request->getPost('start_date');
        $endDate     = (string) ($request->getPost('end_date') ?: $startDate);
        $autoApprove = (bool) $request->getPost('auto_approve');

        if ($employeeId < 1) {
            return redirect()->back()->withInput()->with('errors', ['Pilih nama karyawan dulu.']);
        }

        try {
            $leaveId = (new LeaveWorkflow())->submit([
                'employee_id'   => $employeeId,
                'leave_type_id' => (int) $request->getPost('leave_type_id'),
                'start_date'    => $startDate,
                'end_date'      => $endDate,
                'reason'        => $request->getPost('reason'),
            ], (int) auth()->id(), $autoApprove);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        }

        session()->setFlashdata('success', $autoApprove ? 'Cuti/izin berhasil dicatat.' : 'Tersimpan. Cek dampaknya ke tim di bawah, lalu setujui atau tolak.');

        return redirect()->to('/leaves/' . $leaveId);
    }

    public function detail(int $id)
    {
        $leaveModel = new LeaveRequestModel();
        $leave      = $leaveModel->withDetails()->where('leave_requests.id', $id)->first();

        if (! $leave) {
            throw PageNotFoundException::forPageNotFound();
        }

        $conflicts  = [];
        $teamSize   = 0;
        $hasWarning = false;

        if (in_array($leave['status'], ['pending', 'approved'], true)) {
            $sizes      = (new EmployeeModel())->countActiveByTeam();
            $teamSize   = (int) ($sizes[$leave['team_id'] ?? 0] ?? 0);
            $conflicts  = $leaveModel->getConflicts($leave, $teamSize);
            $hasWarning = (bool) array_filter($conflicts, static fn($c) => $c['over_limit'] || $c['all_off']);
        }

        return view('leaves/detail', [
            'title'       => 'Detail Cuti',
            'leave'       => $leave,
            'conflicts'   => $conflicts,
            'teamSize'    => $teamSize,
            'hasWarning'  => $hasWarning,
            'quota'       => (new LeaveCalculator())->summary((int) $leave['employee_id'], null, (string) $leave['start_date']),
            'logs'        => (new LeaveRequestLogModel())->getForLeave($id),
            'isSuperTeam' => true,
        ]);
    }

    public function approve(int $id)
    {
        $leave = (new LeaveRequestModel())->find($id);

        if (! $leave) {
            throw PageNotFoundException::forPageNotFound();
        }

        $note = trim((string) service('request')->getPost('approval_note'));

        try {
            (new LeaveWorkflow())->approve($id, (int) auth()->id(), $note !== '' ? $note : null);
            session()->setFlashdata('success', 'Disetujui.');
        } catch (\Throwable $e) {
            session()->setFlashdata('error', $e->getMessage());
        }

        return redirect()->to('/leaves/' . $id);
    }

    public function reject(int $id)
    {
        $leave = (new LeaveRequestModel())->find($id);

        if (! $leave) {
            throw PageNotFoundException::forPageNotFound();
        }

        $note = trim((string) service('request')->getPost('approval_note'));

        try {
            (new LeaveWorkflow())->reject($id, (int) auth()->id(), $note);
            session()->setFlashdata('success', 'Ditolak.');
        } catch (\Throwable $e) {
            session()->setFlashdata('error', $e->getMessage());
        }

        return redirect()->to('/leaves/' . $id);
    }

    public function cancel(int $id)
    {
        $leave = (new LeaveRequestModel())->find($id);

        if (! $leave) {
            throw PageNotFoundException::forPageNotFound();
        }

        $note = trim((string) service('request')->getPost('cancel_note'));

        try {
            (new LeaveWorkflow())->cancel($id, (int) auth()->id(), true, $note !== '' ? $note : null);
            session()->setFlashdata('success', 'Dibatalkan.');
        } catch (\Throwable $e) {
            session()->setFlashdata('error', $e->getMessage());
        }

        return redirect()->to('/leaves/' . $id);
    }

    public function calendar()
    {
        $request = service('request');
        $teamId  = $request->getGet('team_id') ?: null;
        $date    = (string) $request->getGet('date');

        $initialDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null;

        $teams = (new TeamModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        $employeeQuery = (new EmployeeModel())->where('is_active', 1);

        if ($teamId) {
            $employeeQuery->where('team_id', (int) $teamId);
        }

        $employees = $employeeQuery->orderBy('name', 'ASC')->findAll();

        $teamRows = [];

        foreach ($teams as $t) {
            if ($teamId && (int) $t['id'] !== (int) $teamId) {
                continue;
            }

            $teamRows[] = [
                'id'    => (int) $t['id'],
                'name'  => $t['name'],
                'color' => $t['color'] ?: '#8392AB',
                'max'   => $t['max_leave_per_day'] !== null ? (int) $t['max_leave_per_day'] : null,
            ];
        }

        $empRows   = [];
        $hasNoTeam = false;

        foreach ($employees as $e) {
            $tid = $e['team_id'] !== null ? (int) $e['team_id'] : 0;

            if ($tid === 0) {
                $hasNoTeam = true;
            }

            $empRows[] = [
                'id'      => (int) $e['id'],
                'name'    => $e['name'],
                'team_id' => $tid,
                'off'     => $e['weekly_off_day'] !== null ? (int) $e['weekly_off_day'] : null,
            ];
        }

        if ($hasNoTeam) {
            $teamRows[] = ['id' => 0, 'name' => 'Tanpa Tim', 'color' => '#8392AB', 'max' => null];
        }

        $leaveRows = (new LeaveRequestModel())->getInRange(
            date('Y-m-d', strtotime('-12 months')),
            date('Y-m-d', strtotime('+12 months')),
            ['approved', 'pending'],
            $teamId ? (int) $teamId : null
        );

        $leaves = array_map(static fn($r) => [
            'id'     => (int) $r['id'],
            'emp'    => (int) $r['employee_id'],
            'type'   => (int) $r['leave_type_id'],
            'start'  => $r['start_date'],
            'end'    => $r['end_date'],
            'status' => $r['status'],
        ], $leaveRows);

        $types = array_map(static fn($t) => [
            'id'    => (int) $t['id'],
            'name'  => $t['name'],
            'color' => $t['color'],
        ], (new LeaveTypeModel())->orderBy('id', 'ASC')->findAll());

        $holidayRows = (new HolidayModel())
            ->where('is_active', 1)
            ->where('holiday_date >=', date('Y-m-d', strtotime('-12 months')))
            ->where('holiday_date <=', date('Y-m-d', strtotime('+12 months')))
            ->findAll();

        $holidays = [];
        foreach ($holidayRows as $h) {
            $holidays[$h['holiday_date']] = $h['name'];
        }

        return view('leaves/calendar', [
            'title'          => 'Kalender Cuti',
            'payload'        => ['teams' => $teamRows, 'employees' => $empRows, 'leaves' => $leaves, 'types' => $types, 'holidays' => $holidays],
            'teams'          => $teams,
            'selectedTeamId' => $teamId,
            'initialDate'    => $initialDate,
        ]);
    }

    public function offDays()
    {
        $teams     = (new TeamModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $employees = (new EmployeeModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        $blank     = static fn() => [1 => [], 2 => [], 3 => [], 4 => [], 5 => [], 6 => [], 0 => [], 'none' => []];
        $dayTotals = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0, 6 => 0, 0 => 0, 'none' => 0];

        $rows = [];

        foreach ($teams as $t) {
            $rows[(int) $t['id']] = ['name' => $t['name'], 'days' => $blank(), 'total' => 0];
        }

        $rows[0] = ['name' => 'Tanpa Tim', 'days' => $blank(), 'total' => 0];

        foreach ($employees as $e) {
            $tid = (int) ($e['team_id'] ?? 0);

            if (! isset($rows[$tid])) {
                continue; // tim nonaktif
            }

            $key = $e['weekly_off_day'] === null ? 'none' : (int) $e['weekly_off_day'];

            $rows[$tid]['days'][$key][] = $e['name'];
            $rows[$tid]['total']++;
            $dayTotals[$key]++;
        }

        $rows = array_filter($rows, static fn($r) => $r['total'] > 0);

        return view('leaves/off_days', [
            'title'      => 'Jadwal Libur',
            'rows'       => $rows,
            'dayTotals'  => $dayTotals,
            'grandTotal' => array_sum($dayTotals),
        ]);
    }
}
