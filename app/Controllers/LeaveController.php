<?php

namespace App\Controllers;

use App\Models\EmployeeModel;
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
        return view('leaves/form', [
            'title'     => 'Catat Cuti / Izin',
            'types'     => (new LeaveTypeModel())->where('is_active', 1)->findAll(),
            'employees' => (new EmployeeModel())->getActiveWithTeam(),
        ]);
    }

    public function store()
    {
        $request    = service('request');
        $employeeId = (int) $request->getPost('employee_id');
        $startDate  = $request->getPost('start_date');
        $endDate    = $request->getPost('end_date') ?: $startDate;

        if (! $employeeId || ! (new EmployeeModel())->find($employeeId)) {
            return redirect()->back()->withInput()->with('errors', ['Pilih nama karyawan dulu.']);
        }

        if (! $startDate) {
            return redirect()->back()->withInput()->with('errors', ['Tanggal mulai wajib diisi.']);
        }

        if ($endDate < $startDate) {
            return redirect()->back()->withInput()->with('errors', ['Tanggal selesai tidak boleh lebih awal dari tanggal mulai.']);
        }

        $leaveModel = new LeaveRequestModel();

        if ($leaveModel->hasOverlap($employeeId, $startDate, $endDate)) {
            return redirect()->back()->withInput()->with('errors', ['Karyawan ini sudah punya catatan cuti di rentang tanggal tersebut.']);
        }

        $autoApprove = (bool) $request->getPost('auto_approve');

        $data = [
            'employee_id'   => $employeeId,
            'leave_type_id' => $request->getPost('leave_type_id'),
            'start_date'    => $startDate,
            'end_date'      => $endDate,
            'reason'        => $request->getPost('reason'),
            'status'        => $autoApprove ? 'approved' : 'pending',
            'requested_by'  => auth()->id(),
            'approved_by'   => $autoApprove ? auth()->id() : null,
            'approved_at'   => $autoApprove ? date('Y-m-d H:i:s') : null,
        ];

        if (! $leaveModel->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $leaveModel->errors());
        }

        session()->setFlashdata('success', $autoApprove ? 'Cuti/izin berhasil dicatat.' : 'Tersimpan. Cek dampaknya ke tim di bawah, lalu setujui atau tolak.');

        return redirect()->to('/leaves/' . $leaveModel->getInsertID());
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
            'isSuperTeam' => true,
        ]);
    }

    public function approve(int $id)
    {
        $leaveModel = new LeaveRequestModel();
        $leave      = $leaveModel->find($id);

        if (! $leave) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($leave['status'] !== 'pending') {
            session()->setFlashdata('error', 'Pengajuan ini sudah diproses.');

            return redirect()->to('/leaves/' . $id);
        }

        $leaveModel->update($id, [
            'status'        => 'approved',
            'approved_by'   => auth()->id(),
            'approved_at'   => date('Y-m-d H:i:s'),
            'approval_note' => service('request')->getPost('approval_note') ?: null,
        ]);

        session()->setFlashdata('success', 'Disetujui.');

        return redirect()->to('/leaves?status=pending');
    }

    public function reject(int $id)
    {
        $leaveModel = new LeaveRequestModel();
        $leave      = $leaveModel->find($id);

        if (! $leave) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($leave['status'] !== 'pending') {
            session()->setFlashdata('error', 'Pengajuan ini sudah diproses.');

            return redirect()->to('/leaves/' . $id);
        }

        $note = trim((string) service('request')->getPost('approval_note'));

        if ($note === '') {
            session()->setFlashdata('error', 'Alasan penolakan wajib diisi.');

            return redirect()->to('/leaves/' . $id);
        }

        $leaveModel->update($id, [
            'status'        => 'rejected',
            'approved_by'   => auth()->id(),
            'approved_at'   => date('Y-m-d H:i:s'),
            'approval_note' => $note,
        ]);

        session()->setFlashdata('success', 'Ditolak.');

        return redirect()->to('/leaves?status=pending');
    }

    public function cancel(int $id)
    {
        $leaveModel = new LeaveRequestModel();
        $leave      = $leaveModel->find($id);

        if (! $leave || ! in_array($leave['status'], ['pending', 'approved'], true)) {
            session()->setFlashdata('error', 'Data ini tidak bisa dibatalkan.');

            return redirect()->to('/leaves');
        }

        $leaveModel->update($id, ['status' => 'cancelled']);

        session()->setFlashdata('success', 'Dibatalkan.');

        return redirect()->to('/leaves');
    }

    public function calendar()
    {
        $teamId = service('request')->getGet('team_id') ?: null;

        $rows = (new LeaveRequestModel())->getInRange(
            date('Y-m-d', strtotime('-12 months')),
            date('Y-m-d', strtotime('+12 months')),
            ['approved', 'pending'],
            $teamId ? (int) $teamId : null
        );

        $events = [];

        foreach ($rows as $r) {
            $pending = $r['status'] === 'pending';

            $events[] = [
                'id'    => $r['id'],
                'title' => ($r['fullname'] ?? '-') . ' - ' . ($r['type_name'] ?? '') . ($pending ? ' (menunggu)' : ''),
                'start' => $r['start_date'],
                'end'   => date('Y-m-d', strtotime($r['end_date'] . ' +1 day')), // end di FullCalendar itu exclusive
                'color' => $pending ? '#8392AB' : ($r['type_color'] ?? '#5E72E4'),
                'url'   => site_url('leaves/' . $r['id']),
            ];
        }

        return view('leaves/calendar', [
            'title'          => 'Kalender Cuti',
            'events'         => $events,
            'teams'          => (new TeamModel())->where('is_active', 1)->findAll(),
            'types'          => (new LeaveTypeModel())->where('is_active', 1)->findAll(),
            'selectedTeamId' => $teamId,
        ]);
    }
}
