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

    public function testEightMonthValidityWithAnnualHireDateReset(): void
    {
        $calc = new LeaveCalculator();

        // Masuk 2023-08-01 -> reset terakhir 2026-08-01, berlaku 8 bulan s/d 2027-03-31, reset berikutnya 2027-08-01
        $p1 = $calc->activePeriod('2023-08-01', '2026-12-02', 8, 12);
        $this->assertSame('2026-08-01', $p1['period_start']);
        $this->assertSame('2027-03-31', $p1['period_end']);
        $this->assertSame('2027-08-01', $p1['reset_date']);
        $this->assertFalse($p1['is_expired']);

        // Bulan ke-9 s/d ke-12 (setelah 8 bulan berlalu) -> masa berlaku habis hingga reset tgl masuk berikutnya
        $pExpired = $calc->activePeriod('2023-08-01', '2027-04-01', 8, 12);
        $this->assertSame('2026-08-01', $pExpired['period_start']);
        $this->assertSame('2027-03-31', $pExpired['period_end']);
        $this->assertSame('2027-08-01', $pExpired['reset_date']);
        $this->assertTrue($pExpired['is_expired']);

        // Tepat di tanggal masuk berikutnya (2027-08-01) -> reset ke periode baru
        $p2 = $calc->activePeriod('2023-08-01', '2027-08-01', 8, 12);
        $this->assertSame('2027-08-01', $p2['period_start']);
        $this->assertSame('2028-03-31', $p2['period_end']);
        $this->assertSame('2028-08-01', $p2['reset_date']);
        $this->assertFalse($p2['is_expired']);
    }

    public function testAnnualHireDateClampsMonthEndAndFallbackWithoutHireDate(): void
    {
        $calc = new LeaveCalculator();

        // Karyawan baru < 1 tahun langsung aktif dari tanggal masuk
        $pNew = $calc->activePeriod('2026-10-01', '2026-12-02', 8, 12);
        $this->assertSame('2026-10-01', $pNew['period_start']);
        $this->assertSame('2027-05-31', $pNew['period_end']);
        $this->assertSame('2027-10-01', $pNew['reset_date']);

        // Tanggal 31 Jan + 8 bulan -> 30 Sep (clamp 30 hari), period_end 2026-09-29, reset 2027-01-31
        $pClamp = $calc->activePeriod('2026-01-31', '2026-09-29', 8, 12);
        $this->assertSame('2026-01-31', $pClamp['period_start']);
        $this->assertSame('2026-09-29', $pClamp['period_end']);
        $this->assertSame('2027-01-31', $pClamp['reset_date']);
        $this->assertFalse($pClamp['is_expired']);

        // Fallback tanpa hire_date -> tahun kalender
        $pNull = $calc->activePeriod(null, '2026-12-02', 8, 12);
        $this->assertSame('2026-01-01', $pNull['period_start']);
        $this->assertSame('2026-12-31', $pNull['period_end']);
        $this->assertFalse($pNull['is_expired']);
    }
}