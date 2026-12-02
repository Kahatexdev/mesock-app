<?php

use App\Libraries\HolidaySyncService;
use CodeIgniter\Config\Factories;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\Test\CIUnitTestCase;

final class HolidaySyncTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
        Factories::reset('config');
        Services::resetSingle('curlrequest');
    }

    public function testNormalizeRowsDeduplicatesDatesAndEnforcesConstraints(): void
    {
        $service = new HolidaySyncService();

        $rows = [
            ['id' => 1, 'tanggal' => '2026-03-29', 'nama' => 'Nyepi'],
            ['id' => 2, 'tanggal' => '2026-03-29', 'nama' => 'Cuti Bersama Nyepi'],
            ['id' => 3, 'tanggal' => '2026-03-29', 'nama' => 'Nyepi'], // duplicate identical name
            ['id' => 4, 'tanggal' => 'invalid-date', 'nama' => 'Harus Di-skip'],
            ['id' => 5, 'tanggal' => '2026-02-30', 'nama' => 'Tanggal Tidak Valid'],
            ['id' => 6, 'tanggal' => '2026-01-01', 'nama' => str_repeat('A', 120)],
            ['id' => 7, 'tanggal' => '2026-05-01', 'nama' => ''],
        ];

        $normalized = $service->normalizeRows($rows);

        $this->assertCount(2, $normalized);
        $this->assertSame('2026-01-01', $normalized[0]['holiday_date']);
        $this->assertSame(100, mb_strlen($normalized[0]['name']));
        $this->assertSame('2026-03-29', $normalized[1]['holiday_date']);
        $this->assertStringContainsString('Nyepi', $normalized[1]['name']);
    }

    public function testNormalizeRowsCombinesDistinctDuplicateNames(): void
    {
        $service = new HolidaySyncService();

        $normalized = $service->normalizeRows([
            ['tanggal' => '2025-03-29', 'nama' => 'Hari Suci Nyepi'],
            ['tanggal' => '2025-03-29', 'nama' => 'Cuti Bersama'],
        ]);

        $this->assertSame([
            [
                'holiday_date' => '2025-03-29',
                'name'         => 'Hari Suci Nyepi / Cuti Bersama',
            ],
        ], $normalized);
    }

    public function testFetchParsesApiListAndDryRunCountsTotal(): void
    {
        $cfg              = new \Config\Hrs();
        $cfg->holidaysUrl = 'https://capacity.example.internal/api/getHariLibur';
        Factories::injectMock('config', 'Hrs', $cfg);

        $resp = new Response(new \Config\App());
        $resp->setStatusCode(200)->setBody(json_encode([
            ['id' => 10, 'tanggal' => '2026-08-17', 'nama' => 'Hari Kemerdekaan RI'],
            ['id' => 11, 'tanggal' => '2026-05-10', 'nama' => 'LIBUR TOTAL'],
        ]));

        $mock = $this->createMock(CURLRequest::class);
        $mock->expects($this->once())
            ->method('get')
            ->with('https://capacity.example.internal/api/getHariLibur', ['headers' => ['Accept' => 'application/json']])
            ->willReturn($resp);
        Services::injectMock('curlrequest', $mock);

        $summary = (new HolidaySyncService())->sync(true);

        $this->assertSame([
            'total'     => 2,
            'inserted'  => 0,
            'updated'   => 0,
            'unchanged' => 2,
        ], $summary);
    }

    public function testFetchThrowsOnNon200Status(): void
    {
        $cfg              = new \Config\Hrs();
        $cfg->holidaysUrl = 'https://capacity.example.internal/api/getHariLibur';
        Factories::injectMock('config', 'Hrs', $cfg);

        $resp = new Response(new \Config\App());
        $resp->setStatusCode(500)->setBody('Internal Server Error');

        $mock = $this->createMock(CURLRequest::class);
        $mock->method('get')->willReturn($resp);
        Services::injectMock('curlrequest', $mock);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('HTTP 500');
        (new HolidaySyncService())->fetch();
    }
}
