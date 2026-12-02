<?php

namespace App\Libraries;

use App\Models\EmployeeModel;

class HrsClient
{
    private string $baseURL;
    private string $apiKey;
    private int $timeout;
    private bool $verifyTls;
    private string $employeesEndpoint;
    private string $employeeDetailEndpoint;
    private string $attendanceLetterEndpoint;
    private bool $allowFallback;
    private int $maxStaleDays;

    public function __construct()
    {
        $config = config('Hrs');
        $cuti   = config('Cuti');

        $this->baseURL                  = rtrim((string) $config->baseURL, '/');
        $this->apiKey                   = (string) $config->apiKey;
        $this->timeout                  = (int) $config->timeout;
        $this->verifyTls                = (bool) $config->verifyTls;
        $this->employeesEndpoint        = '/' . ltrim((string) ($config->employeesEndpoint ?: '/api/getKaryawan'), '/');
        $this->employeeDetailEndpoint   = trim((string) $config->employeeDetailEndpoint);
        $this->attendanceLetterEndpoint = '/' . ltrim((string) ($config->attendanceLetterEndpoint ?: '/api/attendance-letter'), '/');
        $this->allowFallback            = (bool) $cuti->authFallback;
        $this->maxStaleDays             = (int) $cuti->maxStaleDays;
    }

    /**
     * Verifikasi NIK + tanggal lahir ke HRS, atau fallback ke data lokal.
     */
    public function verifyEmployee(string $nik, string $birthDate): ?array
    {
        $payload = $this->fetchEmployee($nik);

        if ($payload === null) {
            return $this->localFallback($nik, $birthDate);
        }

        $payload['nik'] = trim((string) ($payload['nik'] ?? $nik));

        $apiBirthDate = substr(trim((string) ($payload['tgl_lahir'] ?? '')), 0, 10);

        if ($apiBirthDate === '' || $apiBirthDate !== $birthDate) {
            return null;
        }

        $status = strtolower(trim((string) ($payload['status_aktif'] ?? '')));

        if ($status !== 'aktif') {
            return null;
        }

        return $payload;
    }

    /**
     * Ambil satu halaman daftar karyawan dari API HRS.
     *
     * @return array{items: list<array>, has_more: bool, paginated: bool}
     */
    public function fetchEmployeesPage(int $page = 1, int $perPage = 100): array
    {
        if ($this->baseURL === '') {
            throw new \RuntimeException('HRS_BASE_URL belum dikonfigurasi.');
        }

        $data = $this->requestJson($this->employeesEndpoint, [
            'page'     => max(1, $page),
            'per_page' => max(1, $perPage),
        ], true, false);

        if ($data === null) {
            return ['items' => [], 'has_more' => false, 'paginated' => false];
        }

        // Bentuk respons: list langsung atau objek dengan key data/employees/karyawan/items/rows.
        if (array_is_list($data)) {
            $items = array_values(array_filter($data, 'is_array'));

            return ['items' => $items, 'has_more' => false, 'paginated' => false];
        }

        $items = null;
        foreach (['data', 'employees', 'karyawan', 'items', 'rows', 'results'] as $key) {
            if (array_key_exists($key, $data)) {
                $items = $data[$key];
                break;
            }
        }

        if (! is_array($items)) {
            throw new \RuntimeException(
                'Format respons daftar karyawan HRS tidak dikenali (key: ' . implode(', ', array_keys($data)) . ').'
            );
        }

        $items       = array_values(array_filter($items, 'is_array'));
        $meta        = is_array($data['meta'] ?? null) ? $data['meta'] : $data;
        $currentPage = isset($meta['current_page']) ? (int) $meta['current_page'] : $page;
        $lastPage    = isset($meta['last_page']) ? (int) $meta['last_page'] : null;
        $paginated   = $lastPage !== null || ! empty($meta['next_page_url']);

        if ($lastPage !== null) {
            $hasMore = $currentPage < $lastPage;
        } elseif (! empty($meta['next_page_url'])) {
            $hasMore = true;
        } else {
            // Tanpa metadata paginasi, anggap respons sudah berisi seluruh data pada 1 panggilan.
            $hasMore = false;
        }

        return ['items' => $items, 'has_more' => $hasMore, 'paginated' => $paginated];
    }

    /**
     * Ambil seluruh karyawan dari API HRS.
     *
     * @return list<array>
     */
    public function fetchEmployees(int $perPage = 100): array
    {
        $all      = [];
        $page     = 1;
        $maxPages = 500;
        $prevSig  = null;

        do {
            $result = $this->fetchEmployeesPage($page, $perPage);
            $items  = $result['items'];

            if ($items === []) {
                break;
            }

            $sig = sha1(json_encode($items));
            if ($prevSig !== null && $sig === $prevSig) {
                break;
            }
            $prevSig = $sig;

            foreach ($items as $item) {
                $all[] = $item;
            }

            $page++;
        } while ($result['has_more'] && $page <= $maxPages);

        return $all;
    }

    /**
     * Ambil data surat ketidakhadiran/cuti HRIS untuk satu bulan (YYYY-MM).
     *
     * @return list<array>
     */
    public function fetchAttendanceLettersByMonth(string $yearMonth): array
    {
        if ($this->baseURL === '') {
            throw new \RuntimeException('HRS_BASE_URL belum dikonfigurasi.');
        }

        if (! preg_match('/^\d{4}-\d{2}$/', $yearMonth)) {
            throw new \InvalidArgumentException('Format bulan harus YYYY-MM.');
        }

        $data = $this->requestJson($this->attendanceLetterEndpoint, ['bulan' => $yearMonth], true, false);

        if ($data === null) {
            return [];
        }

        if (array_is_list($data)) {
            return array_values(array_filter($data, 'is_array'));
        }

        $items = $data['data'] ?? $data['items'] ?? $data['rows'] ?? null;

        if (! is_array($items)) {
            throw new \RuntimeException('Format respons attendance-letter HRIS tidak dikenali.');
        }

        return array_values(array_filter($items, 'is_array'));
    }

    /**
     * Ambil data karyawan tunggal berdasarkan NIK dari API HRS (tanpa memvalidasi tgl_lahir).
     */
    public function findEmployeeByNik(string $nik): ?array
    {
        return $this->fetchEmployee($nik);
    }

    private function fetchEmployee(string $nik): ?array
    {
        if ($this->baseURL === '') {
            return null;
        }

        if ($this->employeeDetailEndpoint !== '') {
            $path = str_contains($this->employeeDetailEndpoint, '{nik}')
                ? str_replace('{nik}', rawurlencode($nik), $this->employeeDetailEndpoint)
                : rtrim($this->employeeDetailEndpoint, '/') . '/' . rawurlencode($nik);

            $data = $this->requestJson('/' . ltrim($path, '/'), [], false, true);

            if ($data !== null) {
                $payload = $data['data'] ?? $data;

                return is_array($payload) ? $payload : null;
            }
        }

        try {
            $rows = $this->fetchEmployees();
        } catch (\Throwable $e) {
            return null;
        }

        $target   = strtoupper(trim($nik));
        $fallback = null;

        foreach ($rows as $row) {
            if (strtoupper(trim((string) ($row['nik'] ?? ''))) !== $target) {
                continue;
            }

            if (strtolower(trim((string) ($row['status_aktif'] ?? ''))) === 'aktif') {
                return $row;
            }

            $fallback = $row;
        }

        return $fallback;
    }

    private function resolveUrl(string $path): string
    {
        $normalizedPath = '/' . ltrim($path, '/');

        if (str_ends_with($this->baseURL, '/api') && str_starts_with($normalizedPath, '/api/')) {
            $normalizedPath = substr($normalizedPath, 4);
        }

        return $this->baseURL . $normalizedPath;
    }

    private function requestJson(string $path, array $query = [], bool $throwOnError = false, bool $nullOn404 = true): ?array
    {
        $options = [
            'timeout'     => $this->timeout,
            'verify'      => $this->verifyTls,
            'http_errors' => false,
        ];

        $headers = ['Accept' => 'application/json'];

        if ($this->apiKey !== '') {
            $headers['Authorization'] = 'Bearer ' . $this->apiKey;
        }

        $requestOptions = ['headers' => $headers];

        if ($query !== []) {
            $requestOptions['query'] = $query;
        }

        $url = $this->resolveUrl($path);

        // Retry maksimal 1 kali untuk error jaringan (PRD §10.1).
        $response = null;

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $client   = service('curlrequest', $options);
                $response = $client->get($url, $requestOptions);
                break;
            } catch (\Throwable $e) {
                if ($attempt === 0) {
                    continue;
                }

                // Jangan log NIK/tanggal lahir atau URL yang memuat NIK.
                log_message('error', 'HRS request gagal.');

                if ($throwOnError) {
                    throw new \RuntimeException('Gagal terhubung ke API HRS.', 0, $e);
                }

                return null;
            }
        }

        if ($response === null) {
            return null;
        }

        $status = $response->getStatusCode();

        if ($status === 404 && $nullOn404) {
            return null;
        }

        if ($status !== 200) {
            if ($throwOnError) {
                $suffix = $status === 404 ? ' pada ' . $url . ' (periksa HRS_BASE_URL)' : '';
                throw new \RuntimeException('API HRS mengembalikan status HTTP ' . $status . $suffix . '.');
            }

            return null;
        }

        $decoded = json_decode($response->getBody(), true);

        if (! is_array($decoded)) {
            if ($throwOnError) {
                throw new \RuntimeException('Respons API HRS bukan JSON yang valid.');
            }

            return null;
        }

        return $decoded;
    }

    private function localFallback(string $nik, string $birthDate): ?array
    {
        if ($this->baseURL !== '' && ! $this->allowFallback) {
            return null;
        }

        $employee = (new EmployeeModel())->findByNik($nik);

        if ($employee === null || empty($employee['birth_date']) || ! $employee['is_active']) {
            return null;
        }

        if ($employee['birth_date'] !== $birthDate) {
            return null;
        }

        if ($this->baseURL !== '' && $this->maxStaleDays > 0) {
            $syncedAt = $employee['hrs_synced_at'] ?? null;

            if ($syncedAt === null || strtotime($syncedAt) < strtotime('-' . $this->maxStaleDays . ' days')) {
                return null;
            }
        }

        return [
            'nik'             => $employee['nik'],
            'nama_karyawan'   => $employee['name'],
            'hrs_employee_id' => $employee['hrs_employee_id'],
            'card_code'       => $employee['card_code'],
            'birth_date'      => $employee['birth_date'],
            'tanggal_masuk'   => $employee['hire_date'] ?? null,
            'status_aktif'    => 'Aktif',
            'shift'           => $employee['shift'],
            'team_id'         => $employee['team_id'],
            'weekly_off_day'  => $employee['weekly_off_day'],
        ];
    }
}
