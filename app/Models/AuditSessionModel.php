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
        'running_machine_total',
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
    public function findOrCreateDraft(
        string $areaCode,
        string $auditDate,
        ?int $userId,
        string $auditorName,
        ?int $runningMachineTotal = null
    ): array {
        $areaCode    = trim($areaCode);
        $auditDate   = trim($auditDate);
        $auditorName = trim($auditorName);

        $existing = $this->where('area_code', $areaCode)
            ->where('audit_date', $auditDate)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $payload = [
            'area_code'             => $areaCode,
            'audit_date'            => $auditDate,
            'auditor_user_id'       => $userId,
            'auditor_name'          => $auditorName !== '' ? $auditorName : null,
            'running_machine_total' => max(0, (int) ($runningMachineTotal ?? 0)),
            'status'                => 'DRAFT',
        ];

        $id = $this->insert($payload, true);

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

    /**
     * Ambil agregasi baris laporan SUMARRY AUDIT TENSION per sesi terfilter.
     *
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function getSummaryTensionRows(array $filters = []): array
    {
        $builder = $this->builder();

        if (! empty($filters['month']) && preg_match('/^\d{4}-\d{2}$/', (string) $filters['month']) === 1) {
            $start = (string) $filters['month'] . '-01';
            $end   = date('Y-m-t', strtotime($start));
            $builder->where('audit_date >=', $start)->where('audit_date <=', $end);
        } else {
            if (! empty($filters['date_from'])) {
                $builder->where('audit_date >=', (string) $filters['date_from']);
            }
            if (! empty($filters['date_to'])) {
                $builder->where('audit_date <=', (string) $filters['date_to']);
            }
        }

        if (! empty($filters['area_code'])) {
            $builder->where('area_code', (string) $filters['area_code']);
        }
        if (! empty($filters['status'])) {
            $builder->where('status', (string) $filters['status']);
        }

        $sessions = $builder
            ->orderBy('audit_date', 'ASC')
            ->orderBy('area_code', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if ($sessions === []) {
            return [];
        }

        $sessionIds = array_map(static fn (array $r): int => (int) $r['id'], $sessions);

        $entryRows = $this->db->table('audit_machine_entries')
            ->select('session_id, machine_brand')
            ->whereIn('session_id', $sessionIds)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        
        $auditedCounts = [];
        $brandsBySess  = [];
        foreach ($entryRows as $row) {
            $sid   = (int) $row['session_id'];
            $brand = trim((string) ($row['machine_brand'] ?? ''));
            $bKey  = mb_strtolower($brand);

            $brandsBySess[$sid][$bKey]  = $brand;
            $auditedCounts[$sid][$bKey] = ($auditedCounts[$sid][$bKey] ?? 0) + 1;
        }

        $targetCodes = [
            'SENSOR_KAKI',
            'SENSOR_LATCH_HOOK',
            'TENSION_RUBBER',
            'TENSION_FACE_YARN',
            'TENSION_BACK_YARN',
            'TENSION_DESIGN',
            'SUCTION',
            'BENANG_TUMPUK_SAMBUNG',
        ];

        $findingRows = $this->db->table('audit_entry_results r')
            ->select('e.session_id, e.machine_brand, e.id as entry_id, ci.code')
            ->join('audit_machine_entries e', 'e.id = r.entry_id')
            ->join('checklist_items ci', 'ci.id = r.checklist_item_id')
            ->whereIn('e.session_id', $sessionIds)
            ->whereIn('ci.code', $targetCodes)
            ->where('r.status_value', 0)
            ->get()
            ->getResultArray();

        $countsByCode      = [];
        $sensorEntryIds    = [];
        $problemEntryIds   = [];
        $benangEntryIds    = [];
        foreach ($findingRows as $row) {
            $sid     = (int) $row['session_id'];
            $brand   = trim((string) ($row['machine_brand'] ?? ''));
            $bKey    = mb_strtolower($brand);
            $entryId = (int) $row['entry_id'];
            $code    = (string) $row['code'];

            if ($code === 'BENANG_TUMPUK_SAMBUNG') {
                $benangEntryIds[$sid][$bKey][$entryId] = true;
                continue;
            }

            $problemEntryIds[$sid][$bKey][$entryId] = true;

            if ($code === 'SENSOR_KAKI' || $code === 'SENSOR_LATCH_HOOK') {
                $sensorEntryIds[$sid][$bKey][$entryId] = true;
            }

            $countsByCode[$sid][$bKey][$code] = ($countsByCode[$sid][$bKey][$code] ?? 0) + 1;
        }

        $output = [];
        foreach ($sessions as $s) {
            $sid      = (int) $s['id'];
            $brandMap = $brandsBySess[$sid] ?? ['' => ''];

            foreach ($brandMap as $bKey => $brandLabel) {
                $codes = $countsByCode[$sid][$bKey] ?? [];

                $output[] = [
                    'session_id'            => $sid,
                    'audit_date'            => (string) ($s['audit_date'] ?? ''),
                    'area_code'             => (string) ($s['area_code'] ?? ''),
                    'status'                => (string) ($s['status'] ?? 'DRAFT'),
                    'machine_brands'        => $brandLabel,
                    'running_machine_total' => max(0, (int) ($s['running_machine_total'] ?? 0)),
                    'audited_count'         => (int) ($auditedCounts[$sid][$bKey] ?? 0),
                    'problem_machine_count' => count($problemEntryIds[$sid][$bKey] ?? []),
                    'benang_tumpuk_count'   => count($benangEntryIds[$sid][$bKey] ?? []),
                    'counts'                => [
                        'SENSOR_JARUM'      => count($sensorEntryIds[$sid][$bKey] ?? []),
                        'SENSOR_KAKI'       => (int) ($codes['SENSOR_KAKI'] ?? 0),
                        'SENSOR_LATCH_HOOK' => (int) ($codes['SENSOR_LATCH_HOOK'] ?? 0),
                        'TENSION_RUBBER'    => (int) ($codes['TENSION_RUBBER'] ?? 0),
                        'TENSION_FACE_YARN' => (int) ($codes['TENSION_FACE_YARN'] ?? 0),
                        'TENSION_BACK_YARN' => (int) ($codes['TENSION_BACK_YARN'] ?? 0),
                        'TENSION_DESIGN'    => (int) ($codes['TENSION_DESIGN'] ?? 0),
                        'SUCTION'           => (int) ($codes['SUCTION'] ?? 0),
                    ],
                    'notes' => trim((string) ($s['notes'] ?? '')),
                ];
            }
        }

        return $output;
    }
}
