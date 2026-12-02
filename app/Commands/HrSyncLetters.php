<?php

namespace App\Commands;

use App\Commands\Concerns\ReadsCliOptions;
use App\Libraries\HrsClient;
use App\Models\HrsAttendanceLetterModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class HrSyncLetters extends BaseCommand
{
    use ReadsCliOptions;

    protected $group       = 'Cuti';
    protected $name        = 'hrs:sync-letters';
    protected $description = 'Sinkronisasi data surat cuti/izin dari API HRIS (api/attendance-letter) ke tabel lokal.';
    protected $usage       = 'hrs:sync-letters [--month YYYY-MM] [--months 2] [--dry-run]';
    protected $options     = [
        '--month'   => 'Sinkronkan satu bulan tertentu (format YYYY-MM, mis. 2026-11).',
        '--months'  => 'Jumlah bulan ke belakang yang disinkronkan (default: 2 untuk jadwal harian 00:00; pakai 9 untuk backfill awal).',
        '--dry-run' => 'Simulasikan pembacaan API tanpa menulis ke database.',
    ];

    public function run(array $params)
    {
        $monthOpt  = $this->readOption($params, 'month');
        $monthsOpt = $this->readOption($params, 'months', 2);
        $dryRun    = $this->hasFlag($params, 'dry-run');

        $months = [];

        if ($monthOpt !== null && $monthOpt !== '' && $monthOpt !== true) {
            $monthStr = trim((string) $monthOpt);

            if (! preg_match('/^\d{4}-\d{2}$/', $monthStr)) {
                CLI::error('Format --month harus YYYY-MM (contoh: 2026-11).');

                return EXIT_ERROR;
            }

            $months[] = $monthStr;
        } else {
            $count = max(1, min(36, (int) $monthsOpt));
            $base  = new \DateTimeImmutable(date('Y-m-01'));

            for ($i = $count - 1; $i >= 0; $i--) {
                $months[] = $base->modify("-{$i} months")->format('Y-m');
            }
        }

        $client = new HrsClient();
        $model  = new HrsAttendanceLetterModel();

        $totalProcessed = 0;
        $totalInserted  = 0;
        $totalUpdated   = 0;
        $totalSkipped   = 0;

        foreach ($months as $ym) {
            try {
                $rows = $client->fetchAttendanceLettersByMonth($ym);
            } catch (\Throwable $e) {
                CLI::error("Gagal mengambil bulan {$ym}: " . $e->getMessage());

                return EXIT_ERROR;
            }

            if ($dryRun) {
                $cutiT = 0;
                foreach ($rows as $r) {
                    if (trim((string) ($r['letter_type'] ?? '')) === 'T') {
                        $cutiT++;
                    }
                }

                CLI::write(sprintf('[DRY-RUN] %s: total=%d | letter_type T=%d', $ym, count($rows), $cutiT), 'cyan');
                $totalProcessed += count($rows);
                continue;
            }

            try {
                $res = $model->upsertBatchFromHrs($rows, $ym);
            } catch (\Throwable $e) {
                CLI::error("Gagal menyimpan bulan {$ym}: " . $e->getMessage());

                return EXIT_ERROR;
            }

            $totalProcessed += $res['processed'];
            $totalInserted  += $res['inserted'];
            $totalUpdated   += $res['updated'];
            $totalSkipped   += $res['skipped'];

            CLI::write(sprintf(
                '%s: diproses=%d (baru=%d, diperbarui=%d, dilewati=%d)',
                $ym,
                $res['processed'],
                $res['inserted'],
                $res['updated'],
                $res['skipped']
            ));
        }

        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        CLI::write(sprintf(
            '%sSinkronisasi attendance-letter selesai. Total: %d | Baru: %d | Diperbarui: %d | Dilewati: %d',
            $prefix,
            $totalProcessed,
            $totalInserted,
            $totalUpdated,
            $totalSkipped
        ), $dryRun ? 'cyan' : 'green');

        return EXIT_SUCCESS;
    }
}
