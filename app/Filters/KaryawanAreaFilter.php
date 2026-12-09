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

        // Staff/admin atau anggota tim IE (super team) yang juga punya grup karyawan tetap boleh masuk area internal.
        if (
            $user->inGroup('staff', 'admin', 'superadmin', 'developer')
            || (function_exists('is_super_team') && is_super_team())
        ) {
            return;
        }

        $path = trim($request->getUri()->getPath(), '/');

        // Buang base path aplikasi (bisa bersubdirektori) dan segmen index.php.
        $basePath = trim((string) parse_url(base_url(), PHP_URL_PATH), '/');

        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
            $path = trim(substr($path, strlen($basePath)), '/');
        }

        if ($path === 'index.php' || str_starts_with($path, 'index.php/')) {
            $path = trim(substr($path, strlen('index.php')), '/');
        }

        $allowed = $path === 'cuti'
            || str_starts_with($path, 'cuti/')
            || $path === 'audit-mc'
            || (str_starts_with($path, 'audit-mc/') && ! str_starts_with($path, 'audit-mc/admin'))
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