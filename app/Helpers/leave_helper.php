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

if (! function_exists('leave_date_range_id')) {
    function leave_date_range_id(string $start, string $end): string
    {
        $startTs = strtotime($start);
        $endTs   = strtotime($end);

        if ($startTs === false) {
            return $start;
        }

        if ($endTs === false || $start === $end) {
            return leave_date_id($start);
        }

        if (date('Y-m', $startTs) === date('Y-m', $endTs)) {
            return date('d', $startTs) . '–' . date('d', $endTs) . ' ' . leave_month_short($end) . ' ' . date('Y', $endTs);
        }

        if (date('Y', $startTs) === date('Y', $endTs)) {
            return date('d', $startTs) . ' ' . leave_month_short($start) . ' – ' . date('d', $endTs) . ' ' . leave_month_short($end) . ' ' . date('Y', $endTs);
        }

        return leave_date_id($start) . ' – ' . leave_date_id($end);
    }
}

if (! function_exists('leave_status_badge')) {
    function leave_status_badge(string $status, bool $stamp = false): string
    {
        $map = [
            'pending'   => ['bg-gradient-warning', 'cuti-stamp is-pending', 'Menunggu'],
            'approved'  => ['bg-gradient-success', 'cuti-stamp is-approved', 'Disetujui'],
            'rejected'  => ['bg-gradient-danger', 'cuti-stamp is-rejected', 'Ditolak'],
            'cancelled' => ['bg-gradient-secondary', 'cuti-stamp is-cancelled', 'Dibatalkan'],
        ];

        [$badgeClass, $stampClass, $label] = $map[$status] ?? ['bg-gradient-secondary', 'cuti-stamp is-cancelled', $status];

        if ($stamp) {
            return '<span class="' . $stampClass . '">' . esc($label) . '</span>';
        }

        return '<span class="badge ' . $badgeClass . '">' . esc($label) . '</span>';
    }
}
