<?php

use App\Libraries\LeaveCalculator;
use CodeIgniter\Test\CIUnitTestCase;

final class LeaveCalculatorTest extends CIUnitTestCase
{
    public function testCountsWeekdaysWithoutHolidays(): void
    {
        // Senin 7 Des 2026 s/d Minggu 13 Des 2026
        $this->assertSame(6, (new LeaveCalculator())->effectiveDays('2026-12-07', '2026-12-13', 0));
    }

    public function testSkipsNationalHoliday(): void
    {
        $this->assertSame(2, (new LeaveCalculator())->effectiveDays('2026-12-07', '2026-12-09', 0, ['2026-12-08']));
    }

    public function testWeeklyOffRemovesDay(): void
    {
        $this->assertSame(1, (new LeaveCalculator())->effectiveDays('2026-12-07', '2026-12-08', 1));
    }

    public function testNullWeeklyOffCountsAllDays(): void
    {
        $this->assertSame(2, (new LeaveCalculator())->effectiveDays('2026-12-07', '2026-12-08', null));
    }

    public function testReversedRangeThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new LeaveCalculator())->effectiveDays('2026-12-09', '2026-12-07', 0);
    }

    public function testAllDaysOffReturnsZero(): void
    {
        $this->assertSame(0, (new LeaveCalculator())->effectiveDays('2026-12-13', '2026-12-13', 0));
    }

    public function testEightMonthCycleFromHireDate(): void
    {
        $calc = new LeaveCalculator();

        // Masuk 2022-05-16 -> siklus ke-6 pada 2026-12-02 adalah 2026-05-16 s/d 2027-01-15
        $p1 = $calc->activePeriod('2022-05-16', '2026-12-02', 8);
        $this->assertSame('2026-05-16', $p1['period_start']);
        $this->assertSame('2027-01-15', $p1['period_end']);
        $this->assertSame('2027-01-16', $p1['reset_date']);

        // Tepat di hari reset (2027-01-16) bergeser ke siklus baru
        $p2 = $calc->activePeriod('2022-05-16', '2027-01-16', 8);
        $this->assertSame('2027-01-16', $p2['period_start']);
        $this->assertSame('2027-09-15', $p2['period_end']);
        $this->assertSame('2027-09-16', $p2['reset_date']);
    }

    public function testEightMonthCycleClampsMonthEndAndStartsImmediately(): void
    {
        $calc = new LeaveCalculator();

        // Karyawan baru < 1 tahun langsung aktif dari tanggal masuk
        $pNew = $calc->activePeriod('2026-10-01', '2026-12-02', 8);
        $this->assertSame('2026-10-01', $pNew['period_start']);
        $this->assertSame('2027-05-31', $pNew['period_end']);

        // Tanggal 31 Jan + 8 bulan -> 30 Sep (clamp 30 hari)
        $pClamp = $calc->activePeriod('2026-01-31', '2026-09-30', 8);
        $this->assertSame('2026-09-30', $pClamp['period_start']);
        $this->assertSame('2027-05-30', $pClamp['period_end']);

        // Fallback tanpa hire_date -> tahun kalender
        $pNull = $calc->activePeriod(null, '2026-12-02', 8);
        $this->assertSame('2026-01-01', $pNull['period_start']);
        $this->assertSame('2026-12-31', $pNull['period_end']);
    }
}