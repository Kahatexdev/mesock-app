<?php

namespace App\Controllers\Cuti;

use App\Controllers\BaseController;
use App\Libraries\CurrentEmployee;
use App\Libraries\LeaveCalculator;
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

        $quota  = (new LeaveCalculator())->summary((int) $employee['id'], (int) date('Y'));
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

        return view('pwa/history', [
            'title'    => 'Riwayat Cuti',
            'employee' => $employee,
            'leaves'   => (new LeaveRequestModel())->getForEmployee((int) $employee['id'], 100),
        ]);
    }

    public function detail(int $id)
    {
        $employee = (new CurrentEmployee())->get();

        if ($employee === null) {
            return redirect()->to('/cuti/masuk')->with('error', 'Data karyawan tidak ditemukan. Silakan masuk ulang.');
        }

        $leave = (new LeaveRequestModel())->findWithDetails($id);

        if ($leave === null || (int) $leave['employee_id'] !== (int) $employee['id']) {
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

        if ($employee === null) {
            return redirect()->to('/cuti/masuk')->with('error', 'Data karyawan tidak ditemukan. Silakan masuk ulang.');
        }

        return view('pwa/profile', [
            'title'    => 'Profil',
            'employee' => $employee,
        ]);
    }

    public function notifications()
    {
        $employee = (new CurrentEmployee())->get();

        if ($employee === null) {
            return redirect()->to('/cuti/masuk')->with('error', 'Data karyawan tidak ditemukan. Silakan masuk ulang.');
        }

        return view('pwa/notifications', [
            'title'    => 'Notifikasi',
            'employee' => $employee,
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