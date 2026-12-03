<?php

namespace App\Models;

use CodeIgniter\Model;

class HrsAttendanceLetterModel extends Model
{
    protected $table            = 'hrs_attendance_letters';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'hrs_letter_id',
        'hrs_employee_id',
        'nik',
        'letter_type',
        'date_from',
        'date_to',
        'total_days',
        'reason',
        'source_month',
        'synced_at',
    ];

    /**
     * Upsert batch data surat ketidakhadiran dari API HRIS berdasarkan id_letter.
     *
     * @return array{processed: int, inserted: int, updated: int, skipped: int}
     */
    public function upsertBatchFromHrs(array $rows, string $sourceMonth): array
    {
        $now     = date('Y-m-d H:i:s');
        $byId    = [];
        $skipped = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                $skipped++;
                continue;
            }

            $letterId = (int) ($row['id_letter'] ?? 0);
            $nik      = trim((string) ($row['nik'] ?? ''));
            $dateFrom = substr(trim((string) ($row['date_from'] ?? '')), 0, 10);
            $dateTo   = substr(trim((string) ($row['date_to'] ?? $dateFrom)), 0, 10);
            $type     = trim((string) ($row['letter_type'] ?? ''));

            if ($letterId < 1 || $nik === '' || $dateFrom === '' || $type === '') {
                $skipped++;
                continue;
            }

            $byId[$letterId] = [
                'hrs_letter_id'   => $letterId,
                'hrs_employee_id' => isset($row['employee_id']) ? substr(trim((string) $row['employee_id']), 0, 20) : null,
                'nik'             => substr($nik, 0, 20),
                'letter_type'     => substr($type, 0, 30),
                'date_from'       => $dateFrom,
                'date_to'         => $dateTo !== '' ? $dateTo : $dateFrom,
                'total_days'      => max(0, (int) ($row['total_days'] ?? 1)),
                'reason'          => isset($row['reason']) ? trim((string) $row['reason']) : null,
                'source_month'    => $sourceMonth,
                'synced_at'       => $now,
            ];
        }

        if ($byId === []) {
            return ['processed' => 0, 'inserted' => 0, 'updated' => 0, 'skipped' => $skipped];
        }

        $db  = db_connect();
        $ids = array_keys($byId);

        $existingIds = [];
        foreach (array_chunk($ids, 1000) as $chunk) {
            $found = $db->table($this->table)
                ->select('hrs_letter_id')
                ->whereIn('hrs_letter_id', $chunk)
                ->get()
                ->getResultArray();

            foreach ($found as $f) {
                $existingIds[(int) $f['hrs_letter_id']] = true;
            }
        }

        $toInsert = [];
        $toUpdate = [];

        foreach ($byId as $letterId => $record) {
            if (isset($existingIds[$letterId])) {
                $toUpdate[] = $record;
            } else {
                $toInsert[] = $record;
            }
        }

        $db->transBegin();

        try {
            if ($toInsert !== []) {
                foreach (array_chunk($toInsert, 500) as $chunk) {
                    $db->table($this->table)->insertBatch($chunk);
                }
            }

            if ($toUpdate !== []) {
                foreach (array_chunk($toUpdate, 500) as $chunk) {
                    $db->table($this->table)->updateBatch($chunk, 'hrs_letter_id');
                }
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal saat menyimpan surat HRIS.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return [
            'processed' => count($byId),
            'inserted'  => count($toInsert),
            'updated'   => count($toUpdate),
            'skipped'   => $skipped,
        ];
    }

    /**
     * Jumlahkan total_days dari surat HRIS (mis. letter_type = 'T') pada periode tertentu.
     */
    public function sumTotalDays(string $nik, string $periodStart, string $periodEnd, array $letterTypes = ['T']): int
    {
        $nik = trim($nik);

        if ($nik === '' || $letterTypes === []) {
            return 0;
        }

        $row = $this->select('COALESCE(SUM(total_days), 0) AS total', false)
            ->where('nik', $nik)
            ->whereIn('letter_type', $letterTypes)
            ->where('date_from >=', $periodStart)
            ->where('date_from <=', $periodEnd)
            ->first();

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Ambil surat ketidakhadiran HRIS dalam rentang tanggal untuk daftar NIK tertentu.
     */
    public function getInRangeForNiks(
        array $niks,
        string $start,
        string $end,
        array $letterTypes = ['T', 'SI', 'S2', 'MI', 'PI', 'M', 'H2', 'H3']
    ): array {
        $cleanNiks = array_values(array_unique(array_filter(array_map(
            static fn ($nik): string => trim((string) $nik),
            $niks
        ), static fn (string $nik): bool => $nik !== '')));

        if ($cleanNiks === [] || $letterTypes === []) {
            return [];
        }

        $rows = [];

        foreach (array_chunk($cleanNiks, 500) as $chunk) {
            $batch = $this->whereIn('nik', $chunk)
                ->whereIn('letter_type', $letterTypes)
                ->where('total_days >', 0)
                ->where('date_from <=', $end)
                ->where('date_to >=', $start)
                ->orderBy('date_from', 'ASC')
                ->findAll();

            foreach ($batch as $row) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * Ambil seluruh riwayat surat ketidakhadiran HRIS untuk satu NIK (evidence absensi karyawan).
     */
    public function getForEmployeeHistory(string $nik, int $limit = 200): array
    {
        $nik = trim($nik);

        if ($nik === '') {
            return [];
        }

        return $this->where('nik', $nik)
            ->orderBy('date_from', 'DESC')
            ->orderBy('hrs_letter_id', 'DESC')
            ->findAll($limit);
    }
}
