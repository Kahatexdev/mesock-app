<?php

namespace App\Commands\Concerns;

use CodeIgniter\CLI\CLI;

trait ReadsCliOptions
{
    /**
     * Baca nilai opsi CLI baik dalam format `--opt val` maupun `--opt=val`.
     */
    protected function readOption(array $params, string $name, mixed $default = null): mixed
    {
        if (array_key_exists($name, $params) && $params[$name] !== null && $params[$name] !== true) {
            return $params[$name];
        }

        $prefix = $name . '=';
        foreach ($params as $key => $val) {
            if (is_string($key) && str_starts_with($key, $prefix)) {
                return substr($key, strlen($prefix));
            }
        }

        return CLI::getOption($name) ?? $default;
    }

    protected function hasFlag(array $params, string $name): bool
    {
        return array_key_exists($name, $params) || CLI::getOption($name) !== null;
    }
}
