<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditSessionModel extends Model
{
    protected $table            = 'audit_sessions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'area_code',
        'audit_date',
        'auditor_user_id',
        'auditor_name',
        'notes',
        'status',
        'checklist_snapshot',
        'submitted_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Cari sesi berdasarkan (area_code, audit_date), atau buat sesi DRAFT baru.
     */
    public function findOrCreateDraft(string $areaCode, string $auditDate, ?int $userId, string $auditorName): array
    {
        $areaCode    = trim($areaCode);
        $auditDate   = trim($auditDate);
        $auditorName = trim($auditorName);

        $existing = $this->where('area_code', $areaCode)
            ->where('audit_date', $auditDate)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $id = $this->insert([
            'area_code'       => $areaCode,
            'audit_date'      => $auditDate,
            'auditor_user_id' => $userId,
            'auditor_name'    => $auditorName !== '' ? $auditorName : null,
            'status'          => 'DRAFT',
        ], true);

        return $this->find($id) ?? [];
    }

    /**
     * Ambil daftar sesi terfilter dilengkapi ringkasan jumlah mesin & temuan.
     *
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function getFilteredSessions(array $filters = [], int $limit = 50): array
    {
        $builder = $this->builder();

        if (! empty($filters['area_code'])) {
            $builder->where('area_code', (string) $filters['area_code']);
        }
        if (! empty($filters['status'])) {
            $builder->where('status', (string) $filters['status']);
        }
        if (! empty($filters['date_from'])) {
            $builder->where('audit_date >=', (string) $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $builder->where('audit_date <=', (string) $filters['date_to']);
        }

        $sessions = $builder
            ->orderBy('audit_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($limit > 0 ? $limit : 50)
            ->get()
            ->getResultArray();

        if ($sessions === []) {
            return [];
        }

        $sessionIds = array_map(static fn (array $row): int => (int) $row['id'], $sessions);

        $entryStats = $this->db->table('audit_machine_entries')
            ->select('session_id, machine_status, COUNT(*) as total')
            ->whereIn('session_id', $sessionIds)
            ->groupBy('session_id, machine_status')
            ->get()
            ->getResultArray();

        $countsBySession = [];
        foreach ($entryStats as $stat) {
            $sid   = (int) $stat['session_id'];
            $total = (int) $stat['total'];

            if (! isset($countsBySession[$sid])) {
                $countsBySession[$sid] = [
                    'machine_count' => 0,
                    'running_count' => 0,
                    'co_count'      => 0,
                    'stop_count'    => 0,
                    'finding_count' => 0,
                ];
            }

            $countsBySession[$sid]['machine_count'] += $total;

            $key = match ((string) $stat['machine_status']) {
                'RUNNING' => 'running_count',
                'CO'      => 'co_count',
                'STOP'    => 'stop_count',
                default   => null,
            };

            if ($key !== null) {
                $countsBySession[$sid][$key] += $total;
            }
        }

        $findingStats = $this->db->table('audit_entry_results r')
            ->select('e.session_id, COUNT(*) as total')
            ->join('audit_machine_entries e', 'e.id = r.entry_id')
            ->whereIn('e.session_id', $sessionIds)
            ->where('r.status_value', 0)
            ->groupBy('e.session_id')
            ->get()
            ->getResultArray();

        foreach ($findingStats as $stat) {
            $sid = (int) $stat['session_id'];
            if (! isset($countsBySession[$sid])) {
                $countsBySession[$sid] = [
                    'machine_count' => 0,
                    'running_count' => 0,
                    'co_count'      => 0,
                    'stop_count'    => 0,
                    'finding_count' => 0,
                ];
            }
            $countsBySession[$sid]['finding_count'] = (int) $stat['total'];
        }

        foreach ($sessions as &$session) {
            $sid   = (int) $session['id'];
            $stats = $countsBySession[$sid] ?? [
                'machine_count' => 0,
                'running_count' => 0,
                'co_count'      => 0,
                'stop_count'    => 0,
                'finding_count' => 0,
            ];

            $session = array_merge($session, $stats);
        }
        unset($session);

        return $sessions;
    }
}
