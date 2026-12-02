<?php

namespace App\Controllers\Cuti;

use App\Controllers\BaseController;
use App\Libraries\CurrentEmployee;
use App\Libraries\LeaveCalculator;
use App\Libraries\LeaveWorkflow;
use App\Models\HolidayModel;
use App\Models\LeaveRequestModel;
use App\Models\LeaveTypeModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class PengajuanController extends BaseController
{
    public function create()
    {
        $employee = (new CurrentEmployee())->get();

        if ($employee === null) {
            return redirect()->to('/cuti/masuk')->with('error', 'Data karyawan tidak ditemukan. Silakan masuk ulang.');
        }

        $year         = (int) date('Y');
        $holidayModel = new HolidayModel();
        $holidays     = array_values(array_unique(array_merge(
            $holidayModel->getActiveDates($year),
            $holidayModel->getActiveDates($year + 1)
        )));

        return view('pwa/form', [
            'title'    => 'Ajukan Cuti',
            'employee' => $employee,
            'types'    => (new LeaveTypeModel())->where('is_active', 1)->findAll(),
            'quota'    => (new LeaveCalculator())->summary((int) $employee['id'], $year),
            'holidays' => $holidays,
        ]);
    }

    public function store()
    {
        $employee = (new CurrentEmployee())->get();

        if ($employee === null) {
            return redirect()->to('/cuti/masuk')->with('error', 'Data karyawan tidak ditemukan. Silakan masuk ulang.');
        }

        $rules = [
            'leave_type_id' => 'required|is_natural_no_zero',
            'start_date'    => 'required|valid_date[Y-m-d]',
            'end_date'      => 'required|valid_date[Y-m-d]',
            'reason'        => 'permit_empty|max_length[1000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $leaveTypeId = (int) $this->request->getPost('leave_type_id');
        $startDate   = (string) $this->request->getPost('start_date');
        $endDate     = (string) $this->request->getPost('end_date');
        $reason      = trim((string) $this->request->getPost('reason'));
        $type        = (new LeaveTypeModel())->find($leaveTypeId);

        if (! $type || ! $type['is_active']) {
            return redirect()->back()->withInput()->with('errors', ['Jenis cuti tidak valid.']);
        }

        $weeklyOff = $employee['weekly_off_day'] !== null ? (int) $employee['weekly_off_day'] : null;

        try {
            $effectiveDays = (new LeaveCalculator())->calculate($startDate, $endDate, $weeklyOff);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        }

        $cuti             = config('Cuti');
        $requiresUpload   = (bool) $type['requires_attachment'] && $effectiveDays > (int) $cuti->attachmentRequiredAfterDays;
        $file             = $this->request->getFile('attachment');
        $attachment       = [];
        $movedFilePath    = null;
        $uploadedFilename = null;

        if ($file !== null && $file->isValid()) {
            if ($file->getSize() > (int) $cuti->maxAttachmentSizeMb * 1024 * 1024) {
                return redirect()->back()->withInput()->with('errors', ['Ukuran lampiran maksimal ' . $cuti->maxAttachmentSizeMb . ' MB.']);
            }

            $mime = $file->getMimeType() ?: $file->getClientMimeType();

            if (! in_array($mime, $cuti->allowedAttachmentMimes, true)) {
                return redirect()->back()->withInput()->with('errors', ['Format lampiran harus PDF, JPG, atau PNG.']);
            }

            $uploadDir = WRITEPATH . 'uploads/leaves';

            if (! is_dir($uploadDir) && ! mkdir($uploadDir, 0775, true) && ! is_dir($uploadDir)) {
                return redirect()->back()->withInput()->with('errors', ['Folder lampiran tidak dapat dibuat.']);
            }

            $uploadedFilename = $file->getRandomName();

            try {
                $file->move($uploadDir, $uploadedFilename);
            } catch (\Throwable $e) {
                return redirect()->back()->withInput()->with('errors', ['Lampiran gagal diunggah.']);
            }

            $movedFilePath = $uploadDir . DIRECTORY_SEPARATOR . $uploadedFilename;

            if (! is_file($movedFilePath)) {
                return redirect()->back()->withInput()->with('errors', ['Lampiran gagal diunggah.']);
            }

            $attachment = [
                'attachment_path' => 'leaves/' . $uploadedFilename,
                'attachment_mime' => $mime,
                'attachment_name' => basename($file->getClientName()),
            ];
        } elseif ($requiresUpload) {
            return redirect()->back()->withInput()->with('errors', ['Lampiran wajib diunggah untuk pengajuan ini.']);
        } elseif ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            return redirect()->back()->withInput()->with('errors', ['Lampiran gagal diunggah.']);
        }

        try {
            $leaveId = (new LeaveWorkflow())->submit([
                'employee_id'   => (int) $employee['id'],
                'leave_type_id' => $leaveTypeId,
                'start_date'    => $startDate,
                'end_date'      => $endDate,
                'reason'        => $reason,
            ] + $attachment, auth()->id());
        } catch (\Throwable $e) {
            if ($movedFilePath !== null && is_file($movedFilePath)) {
                @unlink($movedFilePath);
            }

            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        }

        session()->setFlashdata('success', 'Pengajuan terkirim dan menunggu persetujuan staff.');

        return redirect()->to('/cuti/riwayat/' . $leaveId);
    }

    public function cancel(int $id)
    {
        $employee = (new CurrentEmployee())->get();

        if ($employee === null) {
            return redirect()->to('/cuti/masuk')->with('error', 'Data karyawan tidak ditemukan. Silakan masuk ulang.');
        }

        $leave = (new LeaveRequestModel())->find($id);

        if ($leave === null || (int) $leave['employee_id'] !== (int) $employee['id']) {
            throw PageNotFoundException::forPageNotFound();
        }

        try {
            (new LeaveWorkflow())->cancel($id, auth()->id(), false);
            session()->setFlashdata('success', 'Pengajuan berhasil dibatalkan.');
        } catch (\Throwable $e) {
            session()->setFlashdata('error', $e->getMessage());
        }

        return redirect()->to('/cuti/riwayat/' . $id);
    }
}