<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditMachineAttachmentModel extends Model
{
    protected $table            = 'audit_machine_attachments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'entry_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'created_by_user_id',
        'created_at',
    ];

    /**
     * Ambil daftar lampiran milik satu entri mesin (urut upload).
     *
     * @return list<array<string, mixed>>
     */
    public function getForEntry(int $entryId): array
    {
        return $this->where('entry_id', $entryId)
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Ambil peta lampiran seluruh entri mesin dalam suatu sesi: [entry_id => list<attachment>].
     *
     * @return array<int, list<array<string, mixed>>>
     */
    public function getGroupedForSession(int $sessionId): array
    {
        $rows = $this->select('audit_machine_attachments.*')
            ->join('audit_machine_entries', 'audit_machine_entries.id = audit_machine_attachments.entry_id')
            ->where('audit_machine_entries.session_id', $sessionId)
            ->orderBy('audit_machine_attachments.id', 'ASC')
            ->findAll();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['entry_id']][] = $row;
        }

        return $grouped;
    }
}
