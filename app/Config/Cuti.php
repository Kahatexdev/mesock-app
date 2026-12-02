<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Cuti extends BaseConfig
{
    public int $defaultAnnualQuota = 8;
    public int $quotaValidityMonths = 8;
    public int $quotaResetMonths = 12;
    public bool $allowCarryOver = false;
    public array $hrisDeductingLetterTypes = ['T'];

    public int $attachmentRequiredAfterDays = 1;
    public int $maxAttachmentSizeMb = 5;

    public array $allowedAttachmentMimes = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    public bool $allowCrossYear = false;
    public bool $authFallback = false;
    public int $maxStaleDays = 7;

    public function __construct()
    {
        parent::__construct();

        $this->authFallback = filter_var(env('CUTI_AUTH_FALLBACK', $this->authFallback), FILTER_VALIDATE_BOOLEAN);
        $this->maxStaleDays = (int) env('CUTI_MAX_STALE_DAYS', $this->maxStaleDays);
    }
}
