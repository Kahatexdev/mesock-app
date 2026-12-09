<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuditAdminAccessFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! auth()->loggedIn()) {
            return;
        }

        $user = auth()->user();

        if (($user !== null && $user->inGroup('staff')) || is_super_team()) {
            return;
        }

        session()->setFlashdata('error', 'Kamu tidak punya akses ke halaman admin audit.');

        $target = ($user !== null && $user->inGroup('karyawan')) ? '/cuti' : '/dashboard';

        return redirect()->to($target);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // tidak dipakai
    }
}
