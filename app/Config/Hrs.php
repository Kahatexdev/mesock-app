<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Hrs extends BaseConfig
{
    public string $baseURL = '';
    public string $apiKey  = '';
    public int $timeout    = 10;
    public bool $verifyTls = true;

    /**
     * Endpoint daftar karyawan (relatif terhadap $baseURL).
     */
    public string $employeesEndpoint = '/api/getKaryawan';

    /**
     * Endpoint detail karyawan per NIK (gunakan placeholder {nik}), kosongkan untuk mencari dari $employeesEndpoint.
     */
    public string $employeeDetailEndpoint = '';

    /**
     * Endpoint surat ketidakhadiran/cuti bulanan (menerima query ?bulan=YYYY-MM).
     */
    public string $attendanceLetterEndpoint = '/api/attendance-letter';

    /**
     * URL penuh API hari libur nasional dari CapacityApps.
     */
    public string $holidaysUrl = 'http://172.23.36.126/CapacityApps/public/api/getHariLibur';

    /**
     * Peta nama bagian HRS ke kode tim lokal.
     * Contoh: ['BP MULTIMEDIA' => 'PRODUCT'].
     */
    public array $teamMap = [];

    public function __construct()
    {
        parent::__construct();

        $this->baseURL                  = (string) env('HRS_BASE_URL', $this->baseURL);
        $this->apiKey                   = (string) env('HRS_API_KEY', $this->apiKey);
        $this->timeout                  = (int) env('HRS_TIMEOUT', $this->timeout);
        $this->verifyTls                = filter_var(env('HRS_VERIFY_TLS', $this->verifyTls), FILTER_VALIDATE_BOOLEAN);
        $this->employeesEndpoint        = (string) env('HRS_EMPLOYEES_ENDPOINT', $this->employeesEndpoint);
        $this->employeeDetailEndpoint   = (string) env('HRS_EMPLOYEE_DETAIL_ENDPOINT', $this->employeeDetailEndpoint);
        $this->attendanceLetterEndpoint = (string) env('HRS_ATTENDANCE_LETTER_ENDPOINT', $this->attendanceLetterEndpoint);
        $this->holidaysUrl              = (string) env('CAPACITY_HOLIDAYS_URL', $this->holidaysUrl);
    }
}
