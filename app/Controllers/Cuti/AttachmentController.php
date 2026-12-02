<?php

namespace App\Controllers\Cuti;

use App\Controllers\BaseController;
use App\Models\LeaveRequestModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class AttachmentController extends BaseController
{
    public function show(int $id)
    {
        $leave = (new LeaveRequestModel())->find($id);

        if ($leave === null || empty($leave['attachment_path'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $user = auth()->user();
        $isOwner = (int) $leave['requested_by'] === (int) auth()->id();
        $isStaff = $user !== null && ($user->inGroup('staff') || is_super_team());

        if (! $isOwner && ! $isStaff) {
            throw PageNotFoundException::forPageNotFound();
        }

        $base = realpath(WRITEPATH . 'uploads/leaves');
        $path = realpath(WRITEPATH . 'uploads/' . $leave['attachment_path']);

        if ($base === false || $path === false || ! str_starts_with($path, $base . DIRECTORY_SEPARATOR) || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string) ($leave['attachment_name'] ?: 'lampiran')));

        return $this->response
            ->setHeader('Content-Type', $leave['attachment_mime'] ?: 'application/octet-stream')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setHeader('Content-Length', (string) filesize($path))
            ->setBody(file_get_contents($path));
    }
}