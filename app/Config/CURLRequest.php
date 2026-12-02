<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class CURLRequest extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * CURLRequest Share Connection Options
     * --------------------------------------------------------------------------
     *
     * Share connection options between requests.
     *
     * @var list<int>
     *
     * @see https://www.php.net/manual/en/curl.constants.php#constant.curl-lock-data-connect
     */
    public array $shareConnectionOptions = [];

    public function __construct()
    {
        parent::__construct();

        // XAMPP libcurl 7.53.1 tidak mendefinisikan CURL_LOCK_DATA_CONNECT.
        foreach (['CURL_LOCK_DATA_CONNECT', 'CURL_LOCK_DATA_DNS'] as $const) {
            if (defined($const)) {
                $this->shareConnectionOptions[] = constant($const);
            }
        }
    }

    /**
     * --------------------------------------------------------------------------
     * CURLRequest Share Options
     * --------------------------------------------------------------------------
     *
     * Whether share options between requests or not.
     *
     * If true, all the options won't be reset between requests.
     * It may cause an error request with unnecessary headers.
     */
    public bool $shareOptions = false;
}
