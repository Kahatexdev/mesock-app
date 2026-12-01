<?php

namespace App\Controllers\Cuti;

use App\Controllers\BaseController;
use App\Libraries\HrsClient;
use App\Models\EmployeeModel;
use App\Models\UserProfileModel;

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
            $user = $this->provision($employee);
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

    private function provision(array $employee)
    {
        $users = auth()->getProvider();
        $user  = $users->where('username', $employee['nik'])->first();

        if ($user === null) {
            $user = $users->createNewUser([
                'username' => $employee['nik'],
                'email'    => $employee['nik'] . '@hrs.local',
                'password' => bin2hex(random_bytes(32)),
                'active'   => 1,
            ]);

            $users->save($user);

            if (! $user->id) {
                $user = $users->where('username', $employee['nik'])->first();
            }
        }

        if ($user === null || ! (bool) $user->active) {
            return null;
        }

        if (! $user->inGroup('karyawan')) {
            $user->addGroup('karyawan');
        }

        $profileModel = new UserProfileModel();
        $profile      = $profileModel->where('user_id', $user->id)->first();

        $profileData = [
            'user_id'     => $user->id,
            'employee_id' => $employee['nik'],
            'team_id'     => $employee['team_id'] !== null ? (int) $employee['team_id'] : null,
            'fullname'    => $employee['name'],
            'is_active'   => 1,
        ];

        if ($profile) {
            $profileData['id'] = $profile['id'];

            if (! $profileModel->update($profile['id'], $profileData)) {
                throw new \RuntimeException('Gagal memperbarui profil user.');
            }
        } elseif (! $profileModel->insert($profileData)) {
            throw new \RuntimeException('Gagal membuat profil user.');
        }

        return $user;
    }
}