<?php

namespace App\Controllers;

use App\Libraries\LeaveCalculator;
use App\Libraries\LeaveWorkflow;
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
        $leave = (new LeaveRequestModel())->findWithDetails($id);

        if ($leave === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('approvals/detail', [
            'title'  => 'Detail Persetujuan Cuti',
            'leave'  => $leave,
            'quota'  => (new LeaveCalculator())->summary((int) $leave['employee_id'], (int) substr($leave['start_date'], 0, 4)),
            'logs'   => (new LeaveRequestLogModel())->getForLeave($id),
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