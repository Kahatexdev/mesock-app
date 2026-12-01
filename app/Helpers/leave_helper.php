<?php

if (! function_exists('leave_days')) {
    function leave_days(string $start, string $end): int
    {
        return (int) round((strtotime($end) - strtotime($start)) / 86400) + 1;
    }
}

if (! function_exists('leave_month_short')) {
    function leave_month_short(string $date): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $timestamp = strtotime($date);

        if ($timestamp === false) {
            return '';
        }

        return $months[(int) date('n', $timestamp)] ?? '';
    }
}

if (! function_exists('leave_date_id')) {
    function leave_date_id(string $date): string
    {
        $timestamp = strtotime($date);

        if ($timestamp === false) {
            return $date;
        }

        return date('d', $timestamp) . ' ' . leave_month_short($date) . ' ' . date('Y', $timestamp);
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
