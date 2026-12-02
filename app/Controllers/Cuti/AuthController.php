<?php

namespace App\Controllers\Cuti;

use App\Controllers\BaseController;
use App\Libraries\EmployeeProvisioner;
use App\Libraries\HrsClient;
use App\Libraries\LeaveCalculator;
use App\Models\EmployeeModel;

class AuthController extends BaseController
{
    public function loginForm()
    {
        if (auth()->loggedIn()) {
            return $this->redirectLoggedIn();
        }

        return view('pwa/auth/login', ['title' => 'Masuk Cuti']);
    }

    public function login()
    {
        if (auth()->loggedIn()) {
            return $this->redirectLoggedIn();
        }

        $request = service('request');

        $rules = [
            'nik'        => 'required|max_length[20]',
            'birth_date' => 'required|valid_date[Y-m-d]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $nik       = trim((string) $request->getPost('nik'));
        $birthDate = trim((string) $request->getPost('birth_date'));

        $throttler = service('throttler');
        $throttleKey = 'cuti-login-' . sha1($request->getIPAddress() . '|' . strtoupper($nik));

        if ($throttler->check($throttleKey, 5, 15 * MINUTE) === false) {
            return redirect()->back()->withInput()->with('errors', ['Terlalu banyak percobaan. Coba lagi beberapa menit lagi.']);
        }

        $genericError = ['NIK atau tanggal lahir tidak cocok.'];

        try {
            $payload = (new HrsClient())->verifyEmployee($nik, $birthDate);
        } catch (\Throwable $e) {
            log_message('error', 'Cuti auth gagal: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('errors', ['Layanan autentikasi sedang tidak tersedia.']);
        }

        if ($payload === null) {
            return redirect()->back()->withInput()->with('errors', $genericError);
        }

        try {
            $employee = (new EmployeeModel())->upsertFromHrs($payload);
        } catch (\Throwable $e) {
            log_message('error', 'Cuti upsert karyawan gagal: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('errors', ['Data karyawan tidak dapat disiapkan.']);
        }

        if (! $employee || ! $employee['is_active']) {
            return redirect()->back()->withInput()->with('errors', $genericError);
        }

        try {
            // Pastikan baris kuota periode 8 bulan aktif tersedia (reset otomatis per tanggal masuk).
            (new LeaveCalculator())->summaryForEmployee($employee);
        } catch (\Throwable $e) {
            log_message('error', 'Inisialisasi kuota periode saat login gagal: ' . $e->getMessage());
        }

        try {
            $user = (new EmployeeProvisioner())->provision($employee);
        } catch (\Throwable $e) {
            log_message('error', 'Cuti provisioning gagal: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('errors', ['Akun karyawan tidak dapat disiapkan.']);
        }

        if (! $user || ! (bool) $user->active) {
            return redirect()->back()->withInput()->with('errors', $genericError);
        }

        auth()->login($user);

        return redirect()->to('/cuti');
    }

    public function logout()
    {
        auth()->logout();

        return redirect()->to('/cuti/masuk');
    }

    /**
     * Shield menolak login kedua tanpa logout. Arahkan pengguna keluar dulu.
     */
    private function redirectLoggedIn()
    {
        $user   = auth()->user();
        $target = $user !== null && $user->inGroup('karyawan') ? '/cuti' : '/dashboard';

        session()->setFlashdata('error', 'Anda masih masuk. Keluar dulu untuk masuk dengan akun lain.');

        return redirect()->to($target);
    }
}