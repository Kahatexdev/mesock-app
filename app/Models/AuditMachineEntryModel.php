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
     * Urutan: needle (168 -> 120 -> 144 -> ''), nomor mesin numerik, natural string, lalu id ASC.
     *
     * @return list<array<string, mixed>>
     */
    public function getOrderedForSession(int $sessionId): array
    {
        $rows = $this->where('session_id', $sessionId)
            ->orderBy('id', 'ASC')
            ->findAll();

        $needleWeight = [
            '168' => 1,
            '120' => 2,
            '144' => 3,
            ''    => 4,
        ];

        usort($rows, static function (array $a, array $b) use ($needleWeight): int {
            $needleA = (string) ($a['needle'] ?? '');
            $needleB = (string) ($b['needle'] ?? '');

            $weightA = $needleWeight[$needleA] ?? 99;
            $weightB = $needleWeight[$needleB] ?? 99;

            if ($weightA !== $weightB) {
                return $weightA <=> $weightB;
            }

            $mcA = (string) ($a['machine_no'] ?? '');
            $mcB = (string) ($b['machine_no'] ?? '');

            $numCmp = ((int) $mcA) <=> ((int) $mcB);
            if ($numCmp !== 0) {
                return $numCmp;
            }

            $natCmp = strnatcmp($mcA, $mcB);
            if ($natCmp !== 0) {
                return $natCmp;
            }

            return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
        });

        return $rows;
    }
}
