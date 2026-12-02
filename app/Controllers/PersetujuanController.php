<?php

namespace App\Controllers;

use App\Libraries\LeaveCalculator;
use App\Libraries\LeaveWorkflow;
use App\Models\EmployeeModel;
use App\Models\LeaveRequestLogModel;
use App\Models\LeaveRequestModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class PersetujuanController extends BaseController
{
    public function index()
    {
        return view('approvals/index', [
            'title'  => 'Persetujuan Cuti',
            'leaves' => (new LeaveRequestModel())->getPendingWithDetails(),
        ]);
    }

    public function detail(int $id)
    {
        $leaveModel = new LeaveRequestModel();
        $leave      = $leaveModel->findWithDetails($id);

        if ($leave === null) {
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

        return view('approvals/detail', [
            'title'      => 'Detail Persetujuan Cuti',
            'leave'      => $leave,
            'quota'      => (new LeaveCalculator())->summary((int) $leave['employee_id'], (int) substr($leave['start_date'], 0, 4)),
            'logs'       => (new LeaveRequestLogModel())->getForLeave($id),
            'conflicts'  => $conflicts,
            'teamSize'   => $teamSize,
            'hasWarning' => $hasWarning,
        ]);
    }

    public function approve(int $id)
    {
        $note = trim((string) $this->request->getPost('approval_note'));

        try {
            (new LeaveWorkflow())->approve($id, auth()->id(), $note !== '' ? $note : null);
            session()->setFlashdata('success', 'Pengajuan cuti disetujui.');
        } catch (\Throwable $e) {
            session()->setFlashdata('error', $e->getMessage());
        }

        return redirect()->to('/persetujuan/cuti');
    }

    public function reject(int $id)
    {
        $note = trim((string) $this->request->getPost('approval_note'));

        try {
            (new LeaveWorkflow())->reject($id, auth()->id(), $note);
            session()->setFlashdata('success', 'Pengajuan cuti ditolak.');
        } catch (\Throwable $e) {
            session()->setFlashdata('error', $e->getMessage());
        }

        return redirect()->to('/persetujuan/cuti');
    }
}