<?php

namespace App\Libraries;

use App\Models\HolidayModel;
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
     * Ringkasan kuota tahunan: terpakai, terpesan, dan sisa.
     */
    public function summary(int $employeeId, int $year): array
    {
        $quotaRow = (new LeaveQuotaModel())->getOrCreate($employeeId, $year);
        $leave    = new LeaveRequestModel();

        $used    = $leave->sumEffectiveDays($employeeId, $year, ['approved']);
        $pending = $leave->sumEffectiveDays($employeeId, $year, ['pending']);

        $quota     = (int) $quotaRow['quota'];
        $carryOver = (int) $quotaRow['carry_over'];
        $total     = $quota + $carryOver;

        return [
            'year'       => $year,
            'quota'      => $quota,
            'carry_over' => $carryOver,
            'total'      => $total,
            'used'       => $used,
            'pending'    => $pending,
            'remaining'  => max(0, $total - $used - $pending),
        ];
    }
}