<?php

namespace App\Controllers;

use App\Libraries\CurrentEmployee;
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

    public function pwaIndex()
    {
        return view('pwa/approvals/index', [
            'title'    => 'Persetujuan Cuti',
            'employee' => (new CurrentEmployee())->get(),
            'leaves'   => (new LeaveRequestModel())->getPendingWithDetails(),
        ]);
    }

    public function detail(int $id)
    {
        return view('approvals/detail', $this->buildDetailData($id));
    }

    public function pwaDetail(int $id)
    {
        $data             = $this->buildDetailData($id);
        $data['employee'] = (new CurrentEmployee())->get();

        return view('pwa/approvals/detail', $data);
    }

    public function approve(int $id)
    {
        return $this->handleDecision($id, 'approved', '/persetujuan/cuti');
    }

    public function pwaApprove(int $id)
    {
        return $this->handleDecision($id, 'approved', '/cuti/persetujuan');
    }

    public function reject(int $id)
    {
        return $this->handleDecision($id, 'rejected', '/persetujuan/cuti');
    }

    public function pwaReject(int $id)
    {
        return $this->handleDecision($id, 'rejected', '/cuti/persetujuan');
    }

    /**
     * Susun data detail pengajuan cuti beserta ringkasan kuota, log, dan konflik tim.
     */
    private function buildDetailData(int $id): array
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
            $hasWarning = (bool) array_filter($conflicts, static fn ($c) => $c['over_limit'] || $c['all_off']);
        }

        return [
            'title'      => 'Detail Persetujuan Cuti',
            'leave'      => $leave,
            'quota'      => (new LeaveCalculator())->summary((int) $leave['employee_id'], null, (string) $leave['start_date']),
            'logs'       => (new LeaveRequestLogModel())->getForLeave($id),
            'conflicts'  => $conflicts,
            'teamSize'   => $teamSize,
            'hasWarning' => $hasWarning,
        ];
    }

    private function handleDecision(int $id, string $decision, string $redirectTo)
    {
        $note     = trim((string) $this->request->getPost('approval_note'));
        $workflow = new LeaveWorkflow();

        try {
            if ($decision === 'approved') {
                $workflow->approve($id, auth()->id(), $note !== '' ? $note : null);
                session()->setFlashdata('success', 'Pengajuan cuti disetujui.');
            } else {
                $workflow->reject($id, auth()->id(), $note);
                session()->setFlashdata('success', 'Pengajuan cuti ditolak.');
            }
        } catch (\Throwable $e) {
            session()->setFlashdata('error', $e->getMessage());
        }

        return redirect()->to($redirectTo);
    }
}
