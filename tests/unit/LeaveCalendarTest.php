<?php

use App\Libraries\LeaveCalendarBuilder;
use CodeIgniter\Test\CIUnitTestCase;

final class LeaveCalendarTest extends CIUnitTestCase
{
    public function testBuildExcludesEmployeesWithoutTeamAndIncludesHrisLetters(): void
    {
        $builder = new LeaveCalendarBuilder();

        $teams = [
            ['id' => 1, 'name' => 'IE Downstream', 'color' => '#112233', 'max_leave_per_day' => 2],
            ['id' => 2, 'name' => 'Product', 'color' => '#445566', 'max_leave_per_day' => null],
        ];

        $employees = [
            ['id' => 10, 'nik' => '23H0001', 'name' => 'Ani', 'team_id' => 1, 'weekly_off_day' => 0],
            ['id' => 11, 'nik' => '23H0002', 'name' => 'Budi Tanpa Tim', 'team_id' => null, 'weekly_off_day' => 0],
            ['id' => 12, 'nik' => '23H0003', 'name' => 'Cici Tim Nonaktif', 'team_id' => 99, 'weekly_off_day' => 0],
        ];

        $leaveTypes = [
            ['id' => 1, 'name' => 'CUTI', 'color' => '#62d5e4'],
            ['id' => 2, 'name' => 'IZIN', 'color' => '#b30000'],
            ['id' => 3, 'name' => 'SAKIT', 'color' => '#c2b205'],
            ['id' => 4, 'name' => 'Cuti Melahirkan', 'color' => '#d600af'],
        ];

        $leaveRows = [
            ['id' => 50, 'employee_id' => 10, 'leave_type_id' => 1, 'start_date' => '2026-12-02', 'end_date' => '2026-12-02', 'status' => 'approved'],
            ['id' => 51, 'employee_id' => 11, 'leave_type_id' => 1, 'start_date' => '2026-12-02', 'end_date' => '2026-12-02', 'status' => 'approved'],
        ];

        $hrisLetters = [
            ['nik' => '23h0001', 'letter_type' => 'T', 'date_from' => '2026-12-04', 'date_to' => '2026-12-04', 'total_days' => 1],
            ['nik' => '23H0001', 'letter_type' => 'SI', 'date_from' => '2026-12-05', 'date_to' => '2026-12-06', 'total_days' => 2],
            ['nik' => '23H0001', 'letter_type' => 'H2', 'date_from' => '2026-12-08', 'date_to' => '2026-12-08', 'total_days' => 1],
            ['nik' => '23H0001', 'letter_type' => 'MI', 'date_from' => '2026-12-09', 'date_to' => '2026-12-09', 'total_days' => 1],
            ['nik' => '23H0001', 'letter_type' => 'M', 'date_from' => '2026-12-10', 'date_to' => '2026-12-10', 'total_days' => 1],
            ['nik' => '23H0001', 'letter_type' => 'Lain-lain', 'date_from' => '2026-12-10', 'date_to' => '2026-12-10', 'total_days' => 1],
            ['nik' => '23H0001', 'letter_type' => 'T', 'date_from' => '2026-12-11', 'date_to' => '2026-12-11', 'total_days' => 0],
            ['nik' => '23H0002', 'letter_type' => 'T', 'date_from' => '2026-12-04', 'date_to' => '2026-12-04', 'total_days' => 1],
        ];

        $holidays = [
            ['holiday_date' => '2026-12-25', 'name' => 'Kelahiran Yesus Kristus'],
        ];

        $payload = $builder->build($teams, $employees, $leaveRows, $hrisLetters, $leaveTypes, $holidays);

        // Tidak ada tim id=0 ("Tanpa Tim"), hanya 2 tim aktif
        $this->assertCount(2, $payload['teams']);
        $this->assertSame([1, 2], array_column($payload['teams'], 'id'));

        // Hanya karyawan dengan tim aktif (id 10) yang masuk
        $this->assertCount(1, $payload['employees']);
        $this->assertSame(10, $payload['employees'][0]['id']);

        // Leave untuk emp 11 (tanpa tim) di-skip, HRIS Lain-lain & total_days=0 di-skip
        $this->assertCount(6, $payload['leaves']);

        $this->assertSame('app', $payload['leaves'][0]['source']);
        $this->assertSame(50, $payload['leaves'][0]['id']);

        $this->assertSame('hris', $payload['leaves'][1]['source']);
        $this->assertSame(1, $payload['leaves'][1]['type']); // T -> CUTI

        $this->assertSame(3, $payload['leaves'][2]['type']);  // SI -> SAKIT
        $this->assertSame(4, $payload['leaves'][3]['type']);  // H2 -> Cuti Melahirkan
        $this->assertSame(2, $payload['leaves'][4]['type']);  // MI -> IZIN
        $this->assertSame(-1, $payload['leaves'][5]['type']); // M -> MANGKIR (virtual type)
        $this->assertSame('MANGKIR', end($payload['types'])['name']);

        $this->assertSame(['2026-12-25' => 'Kelahiran Yesus Kristus'], $payload['holidays']);
    }

    public function testBuildFiltersSelectedTeamOnly(): void
    {
        $builder = new LeaveCalendarBuilder();

        $teams = [
            ['id' => 1, 'name' => 'Tim A', 'color' => '#111111', 'max_leave_per_day' => null],
            ['id' => 2, 'name' => 'Tim B', 'color' => '#222222', 'max_leave_per_day' => null],
        ];

        $employees = [
            ['id' => 1, 'nik' => 'N1', 'name' => 'E1', 'team_id' => 1, 'weekly_off_day' => 0],
            ['id' => 2, 'nik' => 'N2', 'name' => 'E2', 'team_id' => 2, 'weekly_off_day' => 0],
        ];

        $payload = $builder->build($teams, $employees, [], [], [], [], 2);

        $this->assertCount(1, $payload['teams']);
        $this->assertSame(2, $payload['teams'][0]['id']);
        $this->assertCount(1, $payload['employees']);
        $this->assertSame(2, $payload['employees'][0]['id']);
    }
}
