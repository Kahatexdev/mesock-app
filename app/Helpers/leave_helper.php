<?php

if (! function_exists('leave_days')) {
    function leave_days(string $start, string $end): int
    {
        return (int) round((strtotime($end) - strtotime($start)) / 86400) + 1;
    }
}

if (! function_exists('leave_status_badge')) {
    function leave_status_badge(string $status): string
    {
        $map = [
            'pending'   => ['bg-gradient-warning', 'Menunggu'],
            'approved'  => ['bg-gradient-success', 'Disetujui'],
            'rejected'  => ['bg-gradient-danger', 'Ditolak'],
            'cancelled' => ['bg-gradient-secondary', 'Dibatalkan'],
        ];

        [$class, $label] = $map[$status] ?? ['bg-gradient-secondary', $status];

        return '<span class="badge ' . $class . '">' . esc($label) . '</span>';
    }
}
