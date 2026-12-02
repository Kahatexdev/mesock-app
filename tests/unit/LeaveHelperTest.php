<?php

use CodeIgniter\Test\CIUnitTestCase;

final class LeaveHelperTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('leave');
    }

    public function testSingleDayUsesIndonesianMonth(): void
    {
        $this->assertSame('02 Des 2026', leave_date_range_id('2026-12-02', '2026-12-02'));
    }

    public function testSameMonthRangeCompactsDate(): void
    {
        $this->assertSame('02–04 Des 2026', leave_date_range_id('2026-12-02', '2026-12-04'));
    }

    public function testCrossMonthSameYearRange(): void
    {
        $this->assertSame('30 Nov – 02 Des 2026', leave_date_range_id('2026-11-30', '2026-12-02'));
    }

    public function testStatusBadgeSupportsStampVariant(): void
    {
        $stamp = leave_status_badge('pending', true);
        $this->assertStringContainsString('cuti-stamp is-pending', $stamp);
        $this->assertStringContainsString('Menunggu', $stamp);

        $badge = leave_status_badge('approved');
        $this->assertStringContainsString('badge bg-gradient-success', $badge);
    }
}
