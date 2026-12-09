<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditEntryResultModel extends Model
{
    protected $table            = 'audit_entry_results';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'entry_id',
        'checklist_item_id',
        'status_value',
        'value_text',
    ];

    /**
     * Peta hasil pemeriksaan untuk seluruh entri pada sesi: [entry_id][checklist_item_id] => row.
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function getMapForSession(int $sessionId): array
    {
        $rows = $this->select('audit_entry_results.*')
            ->join('audit_machine_entries', 'audit_machine_entries.id = audit_entry_results.entry_id')
            ->where('audit_machine_entries.session_id', $sessionId)
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['entry_id']][(int) $row['checklist_item_id']] = $row;
        }

        return $map;
    }

    /**
     * Rekap jumlah temuan (status_value = 0) per parameter checklist.
     *
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function getFindingsRecap(array $filters = []): array
    {
        $builder = $this->db->table('audit_entry_results r')
            ->select('r.checklist_item_id, ci.code, ci.category, ci.label, COUNT(r.id) as total_temuan')
            ->join('audit_machine_entries e', 'e.id = r.entry_id')
            ->join('audit_sessions s', 's.id = e.session_id')
            ->join('checklist_items ci', 'ci.id = r.checklist_item_id')
            ->where('r.status_value', 0);

        if (! empty($filters['area_code'])) {
            $builder->where('s.area_code', (string) $filters['area_code']);
        }
        if (! empty($filters['status'])) {
            $builder->where('s.status', (string) $filters['status']);
        }
        if (! empty($filters['date_from'])) {
            $builder->where('s.audit_date >=', (string) $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $builder->where('s.audit_date <=', (string) $filters['date_to']);
        }

        $rows = $builder
            ->groupBy('r.checklist_item_id, ci.code, ci.category, ci.label')
            ->orderBy('total_temuan', 'DESC')
            ->orderBy('ci.code', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['checklist_item_id'] = (int) $row['checklist_item_id'];
            $row['total_temuan']      = (int) $row['total_temuan'];
        }
        unset($row);

        return $rows;
    }
}
