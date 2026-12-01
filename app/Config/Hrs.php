<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Hrs extends BaseConfig
{
    public string $baseURL = '';
    public string $apiKey  = '';
    public int $timeout    = 5;
    public bool $verifyTls = true;

    /**
     * Peta nama bagian HRS ke kode tim lokal.
     * Contoh: ['BP MULTIMEDIA' => 'PRODUCT'].
     */
    public array $teamMap = [];

    public function __construct()
    {
        parent::__construct();

        $this->baseURL   = (string) env('HRS_BASE_URL', $this->baseURL);
        $this->apiKey    = (string) env('HRS_API_KEY', $this->apiKey);
        $this->timeout   = (int) env('HRS_TIMEOUT', $this->timeout);
        $this->verifyTls = filter_var(env('HRS_VERIFY_TLS', $this->verifyTls), FILTER_VALIDATE_BOOLEAN);
    }
}