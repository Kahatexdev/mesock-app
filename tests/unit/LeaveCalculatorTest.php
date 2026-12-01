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
}