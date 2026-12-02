<?php

namespace App\Libraries;

use App\Models\UserProfileModel;
use CodeIgniter\Shield\Entities\User;

class EmployeeProvisioner
{
    /**
     * Pastikan akun Shield dan profil user karyawan sinkron dengan data `employees`.
     */
    public function provision(array $employee, bool $createIfMissing = true): ?User
    {
        $nik = trim((string) ($employee['nik'] ?? ''));

        if ($nik === '') {
            throw new \InvalidArgumentException('NIK karyawan kosong untuk provisioning akun.');
        }

        $isActive = (int) ($employee['is_active'] ?? 1) === 1;
        $users    = auth()->getProvider();
        $user     = $users->where('username', $nik)->first();

        if ($user === null) {
            if (! $createIfMissing || ! $isActive) {
                return null;
            }

            $user = $users->createNewUser([
                'username' => $nik,
                'email'    => $nik . '@hrs.local',
                'password' => bin2hex(random_bytes(32)),
                'active'   => 1,
            ]);

            // save() memicu afterInsert Shield untuk identitas email/password.
            $users->save($user);

            if (! $user->id) {
                $user = $users->where('username', $nik)->first();
            }
        }

        if ($user === null) {
            return null;
        }

        if ($isActive && ! (bool) $user->active) {
            return null;
        }

        if ($isActive && ! $user->inGroup('karyawan')) {
            $user->addGroup('karyawan');
        }

        $profileModel = new UserProfileModel();
        $profile      = $profileModel->where('user_id', $user->id)->first();

        $profileData = [
            'user_id'     => $user->id,
            'employee_id' => $nik,
            'team_id'     => $employee['team_id'] !== null ? (int) $employee['team_id'] : null,
            'fullname'    => $employee['name'],
            'is_active'   => $isActive ? 1 : 0,
        ];

        if ($profile) {
            $profileData['id'] = $profile['id'];

            if (! $profileModel->update($profile['id'], $profileData)) {
                throw new \RuntimeException('Gagal memperbarui profil user.');
            }
        } elseif (! $profileModel->insert($profileData)) {
            throw new \RuntimeException('Gagal membuat profil user.');
        }

        return $isActive ? $user : null;
    }
}
