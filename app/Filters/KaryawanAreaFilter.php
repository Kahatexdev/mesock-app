<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class KaryawanAreaFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! auth()->loggedIn()) {
            return;
        }

        $user = auth()->user();

        if ($user === null || ! $user->inGroup('karyawan')) {
            return;
        }

        // Staff/admin yang juga punya grup karyawan tetap boleh masuk area internal.
        if ($user->inGroup('staff', 'admin', 'superadmin', 'developer')) {
            return;
        }

        $path = trim($request->getUri()->getPath(), '/');

        $allowed = $path === 'cuti'
            || str_starts_with($path, 'cuti/')
            || $path === 'logout'
            || $path === 'manifest.webmanifest'
            || $path === 'sw.js'
            || $path === 'offline.html'
            || $path === 'favicon.ico'
            || $path === 'robots.txt'
            || str_starts_with($path, 'assets/');

        if ($allowed) {
            return;
        }

        return redirect()->to('/cuti')->with('error', 'Akun karyawan hanya dapat mengakses portal cuti.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // tidak dipakai
    }
}