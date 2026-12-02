<?php

namespace App\Libraries;

/**
 * Menyusun payload JSON untuk halaman Kalender Cuti (/leaves/calendar).
 */
class LeaveCalendarBuilder
{
    /**
     * Jenis surat HRIS yang dihitung tidak hadir penuh di kalender
     * (mengecualikan 'Lain-lain' seperti izin jam masuk/keluar).
     */
    public const HRIS_LETTER_TYPES = ['T', 'SI', 'S2', 'MI', 'PI', 'M', 'H2', 'H3'];

    private const HRIS_TYPE_MAP = [
        'T'  => ['CUTI'],
        'SI' => ['SAKIT'],
        'S2' => ['SAKIT'],
        'H2' => ['CUTI MELAHIRKAN', 'CUTI'],
        'H3' => ['CUTI MELAHIRKAN', 'CUTI'],
        'MI' => ['IZIN'],
        'PI' => ['IZIN'],
        'M'  => ['MANGKIR'],
    ];

    /**
     * Susun payload kalender: hanya karyawan aktif yang tergabung di tim aktif,
     * gabungan pengajuan lokal (leave_requests) dan surat ketidakhadiran HRIS.
     *
     * @return array{teams: list<array>, employees: list<array>, leaves: list<array>, types: list<array>, holidays: array<string, string>}
     */
    public function build(
        array $teams,
        array $employees,
        array $leaveRows,
        array $hrisLetters,
        array $leaveTypes,
        array $holidayRows,
        ?int $teamId = null
    ): array {
        $teamRows      = [];
        $activeTeamIds = [];

        foreach ($teams as $t) {
            $id = (int) ($t['id'] ?? 0);
            if ($id < 1) {
                continue;
            }
            if ($teamId !== null && $teamId > 0 && $id !== $teamId) {
                continue;
            }

            $activeTeamIds[$id] = true;
            $teamRows[]         = [
                'id'    => $id,
                'name'  => (string) ($t['name'] ?? ''),
                'color' => ($t['color'] ?? '') !== '' ? (string) $t['color'] : '#8392AB',
                'max'   => isset($t['max_leave_per_day']) && $t['max_leave_per_day'] !== null
                    ? (int) $t['max_leave_per_day']
                    : null,
            ];
        }

        $empRows     = [];
        $validEmpIds = [];
        $empIdByNik  = [];

        foreach ($employees as $e) {
            $tid = isset($e['team_id']) && $e['team_id'] !== null ? (int) $e['team_id'] : 0;
            if ($tid < 1 || ! isset($activeTeamIds[$tid])) {
                continue;
            }

            $empId               = (int) $e['id'];
            $validEmpIds[$empId] = true;

            $nik = strtoupper(trim((string) ($e['nik'] ?? '')));
            if ($nik !== '') {
                $empIdByNik[$nik] = $empId;
            }

            $empRows[] = [
                'id'      => $empId,
                'name'    => (string) ($e['name'] ?? ''),
                'team_id' => $tid,
                'off'     => isset($e['weekly_off_day']) && $e['weekly_off_day'] !== null
                    ? (int) $e['weekly_off_day']
                    : null,
            ];
        }

        $types          = [];
        $typeIdByName   = [];
        $fallbackTypeId = 0;

        foreach ($leaveTypes as $lt) {
            $ltId   = (int) ($lt['id'] ?? 0);
            $ltName = (string) ($lt['name'] ?? '');
            if ($ltId < 1) {
                continue;
            }

            if ($fallbackTypeId === 0) {
                $fallbackTypeId = $ltId;
            }

            $typeIdByName[strtoupper(trim($ltName))] = $ltId;
            $types[]                                = [
                'id'    => $ltId,
                'name'  => $ltName,
                'color' => (string) ($lt['color'] ?? '#8392AB'),
            ];
        }

        $leaves = [];

        foreach ($leaveRows as $r) {
            $empId = (int) ($r['employee_id'] ?? 0);
            if (! isset($validEmpIds[$empId])) {
                continue;
            }

            $leaves[] = [
                'id'     => (int) ($r['id'] ?? 0),
                'emp'    => $empId,
                'type'   => (int) ($r['leave_type_id'] ?? $fallbackTypeId),
                'start'  => (string) ($r['start_date'] ?? ''),
                'end'    => (string) ($r['end_date'] ?? ''),
                'status' => (string) ($r['status'] ?? 'approved'),
                'source' => 'app',
            ];
        }

        foreach ($hrisLetters as $hl) {
            $letterType = strtoupper(trim((string) ($hl['letter_type'] ?? '')));
            $totalDays  = (int) ($hl['total_days'] ?? 0);

            if ($totalDays <= 0 || ! in_array($letterType, self::HRIS_LETTER_TYPES, true)) {
                continue;
            }

            $nik = strtoupper(trim((string) ($hl['nik'] ?? '')));
            if ($nik === '' || ! isset($empIdByNik[$nik])) {
                continue;
            }

            $dateFrom = substr(trim((string) ($hl['date_from'] ?? '')), 0, 10);
            $dateTo   = substr(trim((string) ($hl['date_to'] ?? $dateFrom)), 0, 10);
            if ($dateFrom === '') {
                continue;
            }
            if ($dateTo === '' || $dateTo < $dateFrom) {
                $dateTo = $dateFrom;
            }

            $leaves[] = [
                'id'          => 0,
                'emp'         => $empIdByNik[$nik],
                'type'        => $this->resolveLeaveTypeId($letterType, $typeIdByName, $types, $fallbackTypeId),
                'start'       => $dateFrom,
                'end'         => $dateTo,
                'status'      => 'approved',
                'source'      => 'hris',
                'letter_type' => $letterType,
            ];
        }

        $holidays = [];
        foreach ($holidayRows as $h) {
            $date = (string) ($h['holiday_date'] ?? '');
            if ($date !== '') {
                $holidays[$date] = (string) ($h['name'] ?? '');
            }
        }

        return [
            'teams'     => $teamRows,
            'employees' => $empRows,
            'leaves'    => $leaves,
            'types'     => $types,
            'holidays'  => $holidays,
        ];
    }

    private function resolveLeaveTypeId(
        string $letterType,
        array &$typeIdByName,
        array &$types,
        int $fallbackTypeId
    ): int {
        $candidates = self::HRIS_TYPE_MAP[$letterType] ?? ['IZIN', 'CUTI'];

        foreach ($candidates as $name) {
            if (isset($typeIdByName[$name])) {
                return $typeIdByName[$name];
            }
        }

        if ($letterType === 'M') {
            $typeIdByName['MANGKIR'] = -1;
            $types[]                 = [
                'id'    => -1,
                'name'  => 'MANGKIR',
                'color' => '#B3392E',
            ];

            return -1;
        }

        return $fallbackTypeId;
    }
}
