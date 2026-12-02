<?php

use App\Libraries\HrsClient;
use App\Models\EmployeeModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\Test\CIUnitTestCase;

final class HrsClientTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
        Factories::reset('config');
        Services::resetSingle('curlrequest');
    }

    public function testFetchEmployeesRequiresBaseUrl(): void
    {
        $cfg          = new \Config\Hrs();
        $cfg->baseURL = '';
        Factories::injectMock('config', 'Hrs', $cfg);

        $this->expectException(RuntimeException::class);
        (new HrsClient())->fetchEmployees();
    }

    public function testFetchEmployeesPaginatesAndRetriesOnceOnNetworkError(): void
    {
        $cfg          = new \Config\Hrs();
        $cfg->baseURL = 'https://hrs.example.internal/api';
        $cfg->apiKey  = 'secret';
        Factories::injectMock('config', 'Hrs', $cfg);

        $page1Body = json_encode([
            'data' => [
                ['nik' => 'KH-001', 'nama_karyawan' => 'BUDI'],
            ],
            'meta' => ['current_page' => 1, 'last_page' => 2],
        ]);
        $page2Body = json_encode([
            'data' => [
                ['nik' => 'KH-002', 'nama_karyawan' => 'SARI'],
            ],
            'meta' => ['current_page' => 2, 'last_page' => 2],
        ]);

        $resp1 = new Response(new \Config\App());
        $resp1->setStatusCode(200)->setBody($page1Body);

        $resp2 = new Response(new \Config\App());
        $resp2->setStatusCode(200)->setBody($page2Body);

        $calls = 0;
        $mock  = $this->createMock(CURLRequest::class);
        $mock->method('get')->willReturnCallback(static function () use (&$calls, $resp1, $resp2) {
            $calls++;
            if ($calls === 1) {
                throw new RuntimeException('Temporary timeout');
            }

            return $calls === 2 ? $resp1 : $resp2;
        });

        Services::injectMock('curlrequest', $mock);

        $rows = (new HrsClient())->fetchEmployees(1);

        $this->assertSame(3, $calls);
        $this->assertCount(2, $rows);
        $this->assertSame('KH-001', $rows[0]['nik']);
        $this->assertSame('KH-002', $rows[1]['nik']);
    }

    public function testFetchEmployeesThrowsOnHttp500(): void
    {
        $cfg          = new \Config\Hrs();
        $cfg->baseURL = 'https://hrs.example.internal/api';
        Factories::injectMock('config', 'Hrs', $cfg);

        $resp = new Response(new \Config\App());
        $resp->setStatusCode(500)->setBody('Server error');

        $mock = $this->createMock(CURLRequest::class);
        $mock->method('get')->willReturn($resp);
        Services::injectMock('curlrequest', $mock);

        $this->expectException(RuntimeException::class);
        (new HrsClient())->fetchEmployees();
    }

    public function testFetchEmployeesThrowsOnHttp404(): void
    {
        $cfg          = new \Config\Hrs();
        $cfg->baseURL = 'https://hrs.example.internal/api';
        Factories::injectMock('config', 'Hrs', $cfg);

        $resp = new Response(new \Config\App());
        $resp->setStatusCode(404)->setBody('Not Found');

        $mock = $this->createMock(CURLRequest::class);
        $mock->method('get')->willReturn($resp);
        Services::injectMock('curlrequest', $mock);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('HTTP 404');
        (new HrsClient())->fetchEmployees();
    }

    public function testVerifyEmployeeMatchesCaseInsensitivelyAndPrefersAktif(): void
    {
        $cfg          = new \Config\Hrs();
        $cfg->baseURL = 'https://hrs.example.internal';
        Factories::injectMock('config', 'Hrs', $cfg);

        $body = json_encode([
            [
                'nik'           => 'KH-24074',
                'nama_karyawan' => 'YUDA OLD',
                'tgl_lahir'     => '2002-07-28',
                'status_aktif'  => 'Resign',
            ],
            [
                'nik'           => 'KH-24074',
                'nama_karyawan' => 'YUDA WAHFIUDIN',
                'tgl_lahir'     => '2002-07-28',
                'status_aktif'  => 'Aktif',
            ],
        ]);

        $resp = new Response(new \Config\App());
        $resp->setStatusCode(200)->setBody($body);

        $mock = $this->createMock(CURLRequest::class);
        $mock->method('get')->willReturn($resp);
        Services::injectMock('curlrequest', $mock);

        $matched = (new HrsClient())->verifyEmployee('kh-24074', '2002-07-28');

        $this->assertNotNull($matched);
        $this->assertSame('YUDA WAHFIUDIN', $matched['nama_karyawan']);
        $this->assertNull((new HrsClient())->verifyEmployee('kh-24074', '1999-01-01'));
    }

    public function testMapWeeklyOffDayMapsIndonesianDays(): void
    {
        $model = new EmployeeModel();

        $this->assertSame(0, $model->mapWeeklyOffDay('Minggu'));
        $this->assertSame(5, $model->mapWeeklyOffDay("Jum'at"));
        $this->assertSame(5, $model->mapWeeklyOffDay('jumat'));
        $this->assertSame(6, $model->mapWeeklyOffDay('Sabtu'));
        $this->assertNull($model->mapWeeklyOffDay(''));
        $this->assertNull($model->mapWeeklyOffDay('Holiday'));
    }

    public function testFetchAttendanceLettersByMonthParsesData(): void
    {
        $cfg          = new \Config\Hrs();
        $cfg->baseURL = 'https://hrs.example.internal';
        Factories::injectMock('config', 'Hrs', $cfg);

        $body = json_encode([
            'status' => true,
            'total'  => 2,
            'data'   => [
                ['id_letter' => 1, 'nik' => 'KH-001', 'letter_type' => 'T', 'date_from' => '2026-11-10', 'date_to' => '2026-11-11', 'total_days' => 2],
                ['id_letter' => 2, 'nik' => 'KH-001', 'letter_type' => 'SI', 'date_from' => '2026-11-12', 'date_to' => '2026-11-12', 'total_days' => 1],
            ],
        ]);

        $resp = new Response(new \Config\App());
        $resp->setStatusCode(200)->setBody($body);

        $mock = $this->createMock(CURLRequest::class);
        $mock->method('get')->willReturn($resp);
        Services::injectMock('curlrequest', $mock);

        $rows = (new HrsClient())->fetchAttendanceLettersByMonth('2026-11');

        $this->assertCount(2, $rows);
        $this->assertSame('T', $rows[0]['letter_type']);
        $this->assertSame(2, $rows[0]['total_days']);
    }

    public function testFetchAttendanceLettersRejectsInvalidMonthFormat(): void
    {
        $cfg          = new \Config\Hrs();
        $cfg->baseURL = 'https://hrs.example.internal';
        Factories::injectMock('config', 'Hrs', $cfg);

        $this->expectException(InvalidArgumentException::class);
        (new HrsClient())->fetchAttendanceLettersByMonth('2026/11');
    }
}
