<?php

namespace App\Commands;

use App\Commands\Concerns\ReadsCliOptions;
use App\Libraries\LeaveCalculator;
use App\Models\HolidayModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class LeaveBackfillEffectiveDays extends BaseCommand
{
    use ReadsCliOptions;

    protected $group       = 'Cuti';
    protected $name        = 'leave:backfill-effective-days';
    protected $description = 'Hitung ulang dan isi effective_days pada leave_requests secara idempotent.';
    protected $usage       = 'leave:backfill-effective-days [--year 2026] [--all] [--dry-run]';
    protected $options     = [
        '--year'    => 'Hitung ulang seluruh pengajuan pada tahun mulai tertentu (mis. --year=2026).',
        '--all'     => 'Hitung ulang seluruh pengajuan meskipun effective_days sudah terisi.',
        '--dry-run' => 'Simulasikan perhitungan tanpa menyimpan perubahan ke database.',
    ];

    public function run(array $params)
    {
        $yearOpt = $this->readOption($params, 'year');
        $all     = $this->hasFlag($params, 'all');
        $dryRun  = $this->hasFlag($params, 'dry-run');

        $year = null;

        if ($yearOpt !== null && $yearOpt !== '' && $yearOpt !== true) {
            $year = (int) $yearOpt;

            if ($year < 2000 || $year > 2100) {
                CLI::error('Nilai --year tidak valid. Gunakan tahun 4 digit (2000-2100).');

                return EXIT_ERROR;
            }
        }

        $db      = db_connect();
        $builder = $db->table('leave_requests')
            ->select('id, employee_id, start_date, end_date, effective_days')
            ->orderBy('id', 'ASC');

        if ($year !== null) {
            $builder->where('start_date >=', $year . '-01-01')
                ->where('start_date <=', $year . '-12-31');
        } elseif (! $all) {
            $builder->where('effective_days IS NULL', null, false);
        }

        $leaves = $builder->get()->getResultArray();

        if ($leaves === []) {
            CLI::write('Tidak ada pengajuan cuti yang perlu di-backfill.', 'green');

            return EXIT_SUCCESS;
        }

        $employeeRows = $db->table('employees')
            ->select('id, weekly_off_day')
            ->get()
            ->getResultArray();

        $weeklyOffMap = [];
        foreach ($employeeRows as $emp) {
            $weeklyOffMap[(int) $emp['id']] = $emp['weekly_off_day'] !== null ? (int) $emp['weekly_off_day'] : null;
        }

        $holidayModel    = new HolidayModel();
        $holidaysByYear  = [];
        $calculator      = new LeaveCalculator();

        $checked   = 0;
        $updated   = 0;
        $unchanged = 0;
        $skipped   = 0;

        if (! $dryRun) {
            $db->transBegin();
        }

        try {
            foreach ($leaves as $row) {
                $checked++;
                $leaveId    = (int) $row['id'];
                $employeeId = (int) $row['employee_id'];
                $startDate  = (string) ($row['start_date'] ?? '');
                $endDate    = (string) ($row['end_date'] ?? '');

                if ($startDate === '' || $endDate === '' || ! array_key_exists($employeeId, $weeklyOffMap)) {
                    $skipped++;
                    continue;
                }

                $startYear = (int) substr($startDate, 0, 4);
                $endYear   = (int) substr($endDate, 0, 4);

                if ($startYear < 2000 || $endYear < $startYear) {
                    $skipped++;
                    continue;
                }

                $holidays = [];
                for ($y = $startYear; $y <= $endYear; $y++) {
                    if (! isset($holidaysByYear[$y])) {
                        $holidaysByYear[$y] = $holidayModel->getActiveDates($y);
                    }
                    $holidays = array_merge($holidays, $holidaysByYear[$y]);
                }

                try {
                    $calculated = $calculator->effectiveDays($startDate, $endDate, $weeklyOffMap[$employeeId], $holidays);
                } catch (\Throwable $e) {
                    $skipped++;
                    continue;
                }

                $current = $row['effective_days'] !== null ? (int) $row['effective_days'] : null;

                if ($current === $calculated) {
                    $unchanged++;
                    continue;
                }

                if (! $dryRun) {
                    $db->table('leave_requests')
                        ->where('id', $leaveId)
                        ->update(['effective_days' => $calculated]);
                }

                $updated++;
            }

            if (! $dryRun) {
                if ($db->transStatus() === false) {
                    throw new \RuntimeException('Transaksi database gagal.');
                }

                $db->transCommit();
            }
        } catch (\Throwable $e) {
            if (! $dryRun) {
                $db->transRollback();
            }

            CLI::error('Backfill gagal (rollback): ' . $e->getMessage());

            return EXIT_ERROR;
        }

        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        CLI::write(sprintf(
            '%sBackfill effective_days selesai. Diperiksa: %d | Diperbarui: %d | Tidak berubah: %d | Dilewati: %d',
            $prefix,
            $checked,
            $updated,
            $unchanged,
            $skipped
        ), $dryRun ? 'cyan' : 'green');

        return EXIT_SUCCESS;
    }
}
