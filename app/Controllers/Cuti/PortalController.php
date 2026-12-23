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
use App\Libraries\LeaveCalendarBuilder;
use App\Models\EmployeeModel;
use App\Models\HolidayModel;
use App\Models\LeaveTypeModel;
use App\Models\TeamModel;
use App\Models\UserProfileModel;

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
            'teamCalendar' => $this->buildTeamCalendar($employee),
        ]);
    }
    private function buildTeamCalendar(array $employee): ?array
    {
        try {
            $isSuper = is_super_team();
            $teamId  = null;

            if ($isSuper) {
                // IE: semua tim aktif
                $teams = (new TeamModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
            } else {
                $profile = (new UserProfileModel())->where('user_id', auth()->id())->first();
                $teamId  = (int) ($profile['team_id'] ?? 0) ?: (int) ($employee['team_id'] ?? 0);

                if ($teamId < 1) {
                    return null;
                }

                $team = (new TeamModel())->where('is_active', 1)->find($teamId);

                if ($team === null) {
                    return null;
                }

                $teams = [$team];
            }

            if ($teams === []) {
                return null;
            }

            $start = date('Y-m-d', strtotime('first day of -2 months'));
            $end   = date('Y-m-d', strtotime('last day of +6 months'));

            $employeeQuery = (new EmployeeModel())->where('is_active', 1);

            if (! $isSuper) {
                $employeeQuery->where('team_id', $teamId);
            }

            $employees = $employeeQuery->orderBy('name', 'ASC')->findAll();

            $niks = array_values(array_filter(
                array_map(static fn(array $e): string => trim((string) ($e['nik'] ?? '')), $employees),
                static fn(string $n): bool => $n !== ''
            ));

            // mangkir cuma ditampilkan ke IE
            $letterTypes = $isSuper
                ? LeaveCalendarBuilder::HRIS_LETTER_TYPES
                : array_values(array_diff(LeaveCalendarBuilder::HRIS_LETTER_TYPES, ['M']));

            $letters = [];

            if ($niks !== [] && db_connect()->tableExists('hrs_attendance_letters')) {
                $letters = (new HrsAttendanceLetterModel())->getInRangeForNiks($niks, $start, $end, $letterTypes);
            }

            $holidays = (new HolidayModel())
                ->where('is_active', 1)
                ->where('holiday_date >=', $start)
                ->where('holiday_date <=', $end)
                ->findAll();

            $payload = (new LeaveCalendarBuilder())->build(
                $teams,
                $employees,
                (new LeaveRequestModel())->getInRange($start, $end, ['approved', 'pending'], $isSuper ? null : $teamId),
                $letters,
                (new LeaveTypeModel())->orderBy('id', 'ASC')->findAll(),
                $holidays,
                $isSuper ? null : $teamId
            );

            return [
                'title'   => $isSuper ? 'Kalender Semua Tim' : 'Kalender Tim ' . $teams[0]['name'],
                'isSuper' => $isSuper,
                'payload' => $payload,
                'meId'    => (int) $employee['id'],
                'min'     => substr($start, 0, 7),
                'max'     => substr($end, 0, 7),
            ];
        } catch (\Throwable $e) {
            log_message('error', 'Kalender tim PWA gagal: ' . $e->getMessage());

            return null; // home tetap kebuka walau kalender gagal
        }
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
