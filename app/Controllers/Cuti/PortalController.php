<?php

namespace App\Controllers\Cuti;

use App\Controllers\BaseController;
use App\Libraries\CurrentEmployee;
use App\Libraries\LeaveCalculator;
use App\Models\HrsAttendanceLetterModel;
use App\Models\LeaveNotificationModel;
use App\Models\LeaveRequestLogModel;
use App\Models\LeaveRequestModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class PortalController extends BaseController
{
    public function index()
    {
        $employee = (new CurrentEmployee())->get();

        if ($employee === null) {
            return redirect()->to('/cuti/masuk')->with('error', 'Data karyawan tidak ditemukan. Silakan masuk ulang.');
        }

        $quota  = (new LeaveCalculator())->summaryForEmployee($employee);
        $recent = (new LeaveRequestModel())->getForEmployee((int) $employee['id'], 3);

        return view('pwa/dashboard', [
            'title'    => 'Beranda Cuti',
            'employee' => $employee,
            'quota'    => $quota,
            'recent'   => $recent,
        ]);
    }

    public function history()
    {
        $employee = (new CurrentEmployee())->get();

        if ($employee === null) {
            return redirect()->to('/cuti/masuk')->with('error', 'Data karyawan tidak ditemukan. Silakan masuk ulang.');
        }

        $leaves      = (new LeaveRequestModel())->getForEmployee((int) $employee['id'], 100);
        $quota       = (new LeaveCalculator())->summaryForEmployee($employee);
        $nik         = trim((string) ($employee['nik'] ?? ''));
        $hrisLetters = ($nik !== '' && db_connect()->tableExists('hrs_attendance_letters'))
            ? (new HrsAttendanceLetterModel())->getForEmployeeHistory($nik, 200)
            : [];

        $requestedTab = (string) service('request')->getGet('tab');
        $activeTab    = in_array($requestedTab, ['app', 'hris'], true)
            ? $requestedTab
            : ($leaves === [] && $hrisLetters !== [] ? 'hris' : 'app');

        return view('pwa/history', [
            'title'       => 'Riwayat Cuti',
            'employee'    => $employee,
            'leaves'      => $leaves,
            'hrisLetters' => $hrisLetters,
            'quota'       => $quota,
            'activeTab'   => $activeTab,
        ]);
    }

    public function detail(int $id)
    {
        $leave = (new LeaveRequestModel())->findWithDetails($id);

        if ($leave === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $employee = (new CurrentEmployee())->get();
        $isOwner  = $employee !== null && (int) $leave['employee_id'] === (int) $employee['id'];

        if (! $isOwner) {
            $user = auth()->user();

            if ($user !== null && $user->inGroup('staff')) {
                return redirect()->to('/cuti/persetujuan/' . $id);
            }

            if (function_exists('is_super_team') && is_super_team()) {
                return redirect()->to('/leaves/' . $id);
            }

            if ($employee === null) {
                return redirect()->to('/cuti/masuk')->with('error', 'Data karyawan tidak ditemukan. Silakan masuk ulang.');
            }

            throw PageNotFoundException::forPageNotFound();
        }

        return view('pwa/detail', [
            'title'    => 'Detail Cuti',
            'employee' => $employee,
            'leave'    => $leave,
            'logs'     => (new LeaveRequestLogModel())->getForLeave($id),
        ]);
    }

    public function profile()
    {
        $employee = (new CurrentEmployee())->get();
        $isStaff  = auth()->user() !== null && auth()->user()->inGroup('staff');

        if ($employee === null && ! $isStaff) {
            return redirect()->to('/cuti/masuk')->with('error', 'Data karyawan tidak ditemukan. Silakan masuk ulang.');
        }

        return view('pwa/profile', [
            'title'    => 'Profil',
            'employee' => $employee,
            'quota'    => $employee !== null ? (new LeaveCalculator())->summaryForEmployee($employee) : null,
        ]);
    }

    public function notifications()
    {
        // Staff tanpa profil karyawan tetap boleh membaca notifikasi pengajuannya.
        return view('pwa/notifications', [
            'title'    => 'Notifikasi',
            'employee' => (new CurrentEmployee())->get(),
            'items'    => (new LeaveNotificationModel())->forUser((int) auth()->id()),
        ]);
    }

    public function readNotification(int $id)
    {
        (new LeaveNotificationModel())->markRead($id, (int) auth()->id());

        return redirect()->to('/cuti/notifikasi');
    }

    public function readAllNotifications()
    {
        (new LeaveNotificationModel())->markAllRead((int) auth()->id());

        return redirect()->to('/cuti/notifikasi');
    }
}