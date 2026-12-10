<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditMachineEntryModel extends Model
{
    protected $table            = 'audit_machine_entries';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'session_id',
        'machine_no',
        'machine_status',
        'needle',
        'machine_type',
        'machine_brand',
        'keterangan',
        'created_by_user_id',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Ambil entri mesin pada sesi tertentu dengan pengurutan portabel MySQL & SQLite.
     * Urutan: nomor mesin secara natural (varchar: 1, 2, 2B, 10), needle, lalu id ASC.
     *
     * @return list<array<string, mixed>>
     */
    public function getOrderedForSession(int $sessionId): array
    {
        $rows = $this->where('session_id', $sessionId)
            ->orderBy('id', 'ASC')
            ->findAll();

        $needleWeight = [
            '120' => 1,
            '144' => 2,
            '168' => 3,
            ''    => 4,
        ];

        usort($rows, static function (array $a, array $b) use ($needleWeight): int {
            $mcA = trim((string) ($a['machine_no'] ?? ''));
            $mcB = trim((string) ($b['machine_no'] ?? ''));

            $natCmp = strnatcasecmp($mcA, $mcB);
            if ($natCmp !== 0) {
                return $natCmp;
            }

            $strCmp = strcmp($mcA, $mcB);
            if ($strCmp !== 0) {
                return $strCmp;
            }

            $weightA = $needleWeight[(string) ($a['needle'] ?? '')] ?? 99;
            $weightB = $needleWeight[(string) ($b['needle'] ?? '')] ?? 99;

            if ($weightA !== $weightB) {
                return $weightA <=> $weightB;
            }

            return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
        });

        return $rows;
    }
}
