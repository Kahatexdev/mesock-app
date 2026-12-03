<?php

namespace App\Libraries;

use App\Models\EmployeeModel;
use App\Models\HolidayModel;
use App\Models\HrsAttendanceLetterModel;
use App\Models\LeaveQuotaModel;
use App\Models\LeaveRequestModel;

class LeaveCalculator
{
    /**
     * Hitung hari efektif dengan memotong hari libur rutin dan libur nasional.
     */
    public function effectiveDays(string $startDate, string $endDate, ?int $weeklyOffDay, array $holidayDates = []): int
    {
        $start = new \DateTimeImmutable($startDate);
        $end   = new \DateTimeImmutable($endDate);

        if ($end < $start) {
            throw new \InvalidArgumentException('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        }

        if ($weeklyOffDay !== null && ($weeklyOffDay < 0 || $weeklyOffDay > 6)) {
            throw new \InvalidArgumentException('Hari libur rutin tidak valid.');
        }

        $holidays = array_flip($holidayDates);
        $total    = 0;
        $cursor   = $start;

        while ($cursor <= $end) {
            $date = $cursor->format('Y-m-d');
            $day  = (int) $cursor->format('w');

            $isWeeklyOff = $weeklyOffDay !== null && $day === $weeklyOffDay;
            $isHoliday   = isset($holidays[$date]);

            if (! $isWeeklyOff && ! $isHoliday) {
                $total++;
            }

            $cursor = $cursor->modify('+1 day');
        }

        return $total;
    }

    /**
     * Hitung hari efektif sekaligus memuat libur nasional pada tahun terkait.
     */
    public function calculate(string $startDate, string $endDate, ?int $weeklyOffDay): int
    {
        $startYear = (int) substr($startDate, 0, 4);
        $endYear   = (int) substr($endDate, 0, 4);
        $holidays  = [];
        $holiday   = new HolidayModel();

        for ($year = $startYear; $year <= $endYear; $year++) {
            $holidays = array_merge($holidays, $holiday->getActiveDates($year));
        }

        return $this->effectiveDays($startDate, $endDate, $weeklyOffDay, $holidays);
    }

    public function isCrossYear(string $startDate, string $endDate): bool
    {
        return substr($startDate, 0, 4) !== substr($endDate, 0, 4);
    }

    /**
     * Tentukan periode kuota aktif: reset tiap tanggal masuk (siklus 12 bulan),
     * sedangkan masa berlaku kuota hanya N bulan (default 8 bulan) sejak tanggal reset.
     *
     * @return array{period_year: int, period_start: string, period_end: string, reset_date: string, cycle_index: int, is_expired: bool}
     */
    public function activePeriod(?string $hireDate, ?string $referenceDate = null, ?int $validityMonths = null, ?int $resetMonths = null): array
    {
        $resetMonths    ??= max(1, (int) config('Cuti')->quotaResetMonths);
        $validityMonths ??= max(1, min($resetMonths, (int) config('Cuti')->quotaValidityMonths));
        $refStr           = $referenceDate !== null && $referenceDate !== '' ? substr($referenceDate, 0, 10) : date('Y-m-d');
        $ref              = \DateTimeImmutable::createFromFormat('Y-m-d', $refStr) ?: new \DateTimeImmutable(date('Y-m-d'));
        $refYmd           = $ref->format('Y-m-d');

        $hireStr = $hireDate !== null ? substr(trim($hireDate), 0, 10) : '';
        $anchor  = $hireStr !== '' ? \DateTimeImmutable::createFromFormat('Y-m-d', $hireStr) : false;

        if ($anchor === false || $anchor->format('Y-m-d') !== $hireStr) {
            $year = (int) $ref->format('Y');

            return [
                'period_year'  => $year,
                'period_start' => $year . '-01-01',
                'period_end'   => $year . '-12-31',
                'reset_date'   => ($year + 1) . '-01-01',
                'cycle_index'  => 0,
                'is_expired'   => false,
            ];
        }

        if ($ref < $anchor) {
            $cycleIndex = 0;
        } else {
            $monthsDiff = ((int) $ref->format('Y') - (int) $anchor->format('Y')) * 12
                + ((int) $ref->format('n') - (int) $anchor->format('n'));

            $daysInRefMonth     = (int) $ref->format('t');
            $resetDayInRefMonth = min((int) $anchor->format('j'), $daysInRefMonth);

            if ((int) $ref->format('j') < $resetDayInRefMonth) {
                $monthsDiff--;
            }

            $cycleIndex = intdiv(max(0, $monthsDiff), $resetMonths);
        }

        $periodStart  = $this->addMonthsClamped($anchor, $cycleIndex * $resetMonths);
        $resetDate    = $this->addMonthsClamped($anchor, ($cycleIndex + 1) * $resetMonths);
        $validityEnd  = $this->addMonthsClamped($periodStart, $validityMonths)->modify('-1 day');
        $maxCycleEnd  = $resetDate->modify('-1 day');
        $periodEnd    = $validityEnd < $maxCycleEnd ? $validityEnd : $maxCycleEnd;
        $periodEndYmd = $periodEnd->format('Y-m-d');

        return [
            'period_year'  => (int) $periodStart->format('Y'),
            'period_start' => $periodStart->format('Y-m-d'),
            'period_end'   => $periodEndYmd,
            'reset_date'   => $resetDate->format('Y-m-d'),
            'cycle_index'  => $cycleIndex,
            'is_expired'   => $refYmd > $periodEndYmd,
        ];
    }

    /**
     * Ringkasan kuota periode aktif (siklus 8 bulan dari hire_date, non-akumulatif):
     * terpakai dari HRIS (attendance-letter type 'T') + aplikasi, terpesan, dan sisa.
     */
    public function summary(int $employeeId, ?int $year = null, ?string $referenceDate = null): array
    {
        $employee = db_connect()->tableExists('employees')
            ? (new EmployeeModel())->find($employeeId)
            : null;

        return $this->summaryForEmployee($employee ?? ['id' => $employeeId], $year, $referenceDate);
    }

    public function summaryForEmployee(array $employee, ?int $year = null, ?string $referenceDate = null): array
    {
        $employeeId = (int) ($employee['id'] ?? 0);
        $cutiConfig = config('Cuti');

        if ($referenceDate === null && $year !== null && $year !== (int) date('Y')) {
            $referenceDate = $year . '-01-01';
        }

        $period   = $this->activePeriod($employee['hire_date'] ?? null, $referenceDate);
        $quotaRow = (new LeaveQuotaModel())->getOrCreateForPeriod($employeeId, $period['period_start'], $period['period_end']);

        $leaveModel = new LeaveRequestModel();
        $usedApp    = $leaveModel->sumEffectiveDaysInPeriod($employeeId, $period['period_start'], $period['period_end'], ['approved']);
        $pending    = $leaveModel->sumEffectiveDaysInPeriod($employeeId, $period['period_start'], $period['period_end'], ['pending']);

        $usedHris = 0;
        $nik      = trim((string) ($employee['nik'] ?? ''));

        if ($nik !== '' && db_connect()->tableExists('hrs_attendance_letters')) {
            $usedHris = (new HrsAttendanceLetterModel())->sumTotalDays(
                $nik,
                $period['period_start'],
                $period['period_end'],
                $cutiConfig->hrisDeductingLetterTypes
            );
        }

        $quota     = (int) $quotaRow['quota'];
        $carryOver = $cutiConfig->allowCarryOver ? (int) $quotaRow['carry_over'] : 0;
        $total     = $quota + $carryOver;
        $used      = $usedHris + $usedApp;
        $isExpired = (bool) ($period['is_expired'] ?? false);

        return [
            'year'         => $period['period_year'],
            'period_start' => $period['period_start'],
            'period_end'   => $period['period_end'],
            'reset_date'   => $period['reset_date'],
            'is_expired'   => $isExpired,
            'quota'        => $quota,
            'carry_over'   => $carryOver,
            'total'        => $total,
            'used_hris'    => $usedHris,
            'used_app'     => $usedApp,
            'used'         => $used,
            'pending'      => $pending,
            'remaining'    => $isExpired ? 0 : max(0, $total - $used - $pending),
        ];
    }

    private function addMonthsClamped(\DateTimeImmutable $anchor, int $monthsToAdd): \DateTimeImmutable
    {
        $anchorYear  = (int) $anchor->format('Y');
        $anchorMonth = (int) $anchor->format('n');
        $anchorDay   = (int) $anchor->format('j');

        $totalMonths = ($anchorYear * 12 + ($anchorMonth - 1)) + $monthsToAdd;
        $targetYear  = intdiv($totalMonths, 12);
        $targetMonth = ($totalMonths % 12) + 1;
        $daysInMonth = (int) (new \DateTimeImmutable(sprintf('%04d-%02d-01', $targetYear, $targetMonth)))->format('t');
        $targetDay   = min($anchorDay, $daysInMonth);

        return new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $targetYear, $targetMonth, $targetDay));
    }
}
