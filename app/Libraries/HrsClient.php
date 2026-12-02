<?php

namespace App\Libraries;

use App\Models\EmployeeModel;

class HrsClient
{
    private string $baseURL;
    private string $apiKey;
    private int $timeout;
    private bool $verifyTls;
    private bool $allowFallback;
    private int $maxStaleDays;

    public function __construct()
    {
        $config = config('Hrs');
        $cuti   = config('Cuti');

        $this->baseURL       = rtrim((string) $config->baseURL, '/');
        $this->apiKey        = (string) $config->apiKey;
        $this->timeout       = (int) $config->timeout;
        $this->verifyTls     = (bool) $config->verifyTls;
        $this->allowFallback = (bool) $cuti->authFallback;
        $this->maxStaleDays  = (int) $cuti->maxStaleDays;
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

    private function fetchEmployee(string $nik): ?array
    {
        if ($this->baseURL === '') {
            return null;
        }

        try {
            $options = [
                'timeout'     => $this->timeout,
                'verify'      => $this->verifyTls,
                'http_errors' => false,
            ];

            $headers = ['Accept' => 'application/json'];

            if ($this->apiKey !== '') {
                $headers['Authorization'] = 'Bearer ' . $this->apiKey;
            }

            $client   = service('curlrequest', $options);
            $response = $client->get($this->baseURL . '/employees/' . rawurlencode($nik), ['headers' => $headers]);

            if ($response->getStatusCode() !== 200) {
                return null;
            }

            $data = json_decode($response->getBody(), true);

            if (! is_array($data)) {
                return null;
            }

            $payload = $data['data'] ?? $data;

            return is_array($payload) ? $payload : null;
        } catch (\Throwable $e) {
            // Jangan log NIK/tanggal lahir atau URL yang memuat NIK.
            log_message('error', 'HRS request gagal.');

            return null;
        }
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
            'status_aktif'    => 'Aktif',
            'shift'           => $employee['shift'],
            'team_id'         => $employee['team_id'],
            'weekly_off_day'  => $employee['weekly_off_day'],
        ];
    }
}