<?php

namespace App\Commands;

use App\Commands\Concerns\ReadsCliOptions;
use App\Libraries\HolidaySyncService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SyncHolidays extends BaseCommand
{
    use ReadsCliOptions;

    protected $group       = 'Cuti';
    protected $name        = 'holidays:sync';
    protected $description = 'Sinkronisasi data hari libur nasional/perusahaan dari API CapacityApps ke tabel holidays.';
    protected $usage       = 'holidays:sync [--dry-run]';
    protected $options     = [
        '--dry-run' => 'Validasi dan hitung perubahan tanpa menulis ke database.',
    ];

    public function run(array $params)
    {
        $dryRun = $this->hasFlag($params, 'dry-run');

        try {
            $summary = (new HolidaySyncService())->sync($dryRun);
        } catch (\Throwable $e) {
            CLI::error('Gagal sinkronisasi hari libur: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        CLI::write(sprintf(
            '%sSelesai sinkronisasi hari libur: total %d tanggal (%d baru, %d diperbarui, %d tidak berubah).',
            $prefix,
            $summary['total'],
            $summary['inserted'],
            $summary['updated'],
            $summary['unchanged']
        ), 'green');

        return EXIT_SUCCESS;
    }
}
