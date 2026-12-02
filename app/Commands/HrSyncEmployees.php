<?php

namespace App\Commands;

use App\Commands\Concerns\ReadsCliOptions;
use App\Libraries\EmployeeProvisioner;
use App\Libraries\HrsClient;
use App\Models\EmployeeModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class HrSyncEmployees extends BaseCommand
{
    use ReadsCliOptions;

    protected $group       = 'Cuti';
    protected $name        = 'hrs:sync-employees';
    protected $description = 'Sinkronisasi data karyawan dari API HRS ke tabel employees (upsert by NIK).';
    protected $usage       = 'hrs:sync-employees [--only-existing] [--create-users] [--per-page 100] [--dry-run]';
    protected $options     = [
        '--only-existing' => 'Hanya perbarui karyawan yang NIK-nya sudah ada di tabel lokal (tanpa menambah baru atau mengubah tim).',
        '--create-users'  => 'Buat atau perbarui akun Shield (grup karyawan) untuk karyawan aktif.',
        '--per-page'      => 'Jumlah data per halaman API HRS (default: 100).',
        '--dry-run'       => 'Validasi respons API HRS tanpa menulis ke database.',
    ];

    public function run(array $params)
    {
        $onlyExisting = $this->hasFlag($params, 'only-existing');
        $createUsers  = $this->hasFlag($params, 'create-users');
        $dryRun       = $this->hasFlag($params, 'dry-run');
        $perPageRaw   = $this->readOption($params, 'per-page', 100);
        $perPage      = max(1, min(500, (int) $perPageRaw));

        try {
            $rawRows = (new HrsClient())->fetchEmployees($perPage);
        } catch (\Throwable $e) {
            CLI::error('Gagal mengambil data dari HRS: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        if ($rawRows === []) {
            CLI::write('Tidak ada data karyawan dari API HRS.', 'yellow');

            return EXIT_SUCCESS;
        }

        $byNik        = [];
        $skippedNoNik = 0;

        foreach ($rawRows as $row) {
            $nik = trim((string) ($row['nik'] ?? ''));

            if ($nik === '') {
                $skippedNoNik++;
                continue;
            }

            $key       = strtoupper($nik);
            $newActive = $this->isRowActive($row);

            if (! isset($byNik[$key])) {
                $byNik[$key] = $row;
                continue;
            }

            $prevActive = $this->isRowActive($byNik[$key]);

            // Jangan timpa record aktif dengan record resign duplikat.
            if ($newActive || ! $prevActive) {
                $byNik[$key] = $row;
            }
        }

        $rows = array_values($byNik);
        $db   = db_connect();

        $existingNiks = array_flip(array_map(
            static fn (array $r): string => strtoupper(trim((string) $r['nik'])),
            $db->table('employees')->select('nik')->where('nik IS NOT NULL')->where('nik !=', '')->get()->getResultArray()
        ));

        $skippedNotExisting = 0;

        if ($onlyExisting) {
            $filtered = [];

            foreach ($rows as $row) {
                $key = strtoupper(trim((string) ($row['nik'] ?? '')));

                if (isset($existingNiks[$key])) {
                    $filtered[] = $row;
                } else {
                    $skippedNotExisting++;
                }
            }

            $rows = $filtered;
        }

        if ($dryRun) {
            $activeCount   = 0;
            $inactiveCount = 0;

            foreach ($rows as $row) {
                if ($this->isRowActive($row)) {
                    $activeCount++;
                } else {
                    $inactiveCount++;
                }
            }

            CLI::write(sprintf(
                '[DRY-RUN] Diterima: %d | Diproses: %d | Aktif: %d | Nonaktif: %d | Dilewati (tanpa NIK): %d%s',
                count($rawRows),
                count($rows),
                $activeCount,
                $inactiveCount,
                $skippedNoNik,
                $onlyExisting ? ' | Dilewati (NIK belum ada di lokal): ' . $skippedNotExisting : ''
            ), 'cyan');

            return EXIT_SUCCESS;
        }

        $employeeModel = new EmployeeModel();
        $provisioner   = new EmployeeProvisioner();

        $inserted    = 0;
        $updated     = 0;
        $inactive    = 0;
        $provisioned = 0;

        $db->transBegin();

        try {
            foreach ($rows as $row) {
                $nik           = trim((string) $row['nik']);
                $existedBefore = isset($existingNiks[strtoupper($nik)]);

                if ($onlyExisting) {
                    unset($row['team_id'], $row['nama_bagian']);
                }

                $employee      = $employeeModel->upsertFromHrs($row);

                if ($existedBefore) {
                    $updated++;
                } else {
                    $inserted++;
                }

                if (! (int) ($employee['is_active'] ?? 0)) {
                    $inactive++;
                }

                if ($createUsers) {
                    $user = $provisioner->provision($employee, (int) ($employee['is_active'] ?? 0) === 1);

                    if ($user !== null) {
                        $provisioned++;
                    }
                }
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            CLI::error('Sinkronisasi dibatalkan (rollback): ' . $e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write(sprintf(
            'Sinkronisasi HRS selesai. Total diproses: %d | Baru: %d | Diperbarui: %d | Nonaktif: %d | Dilewati tanpa NIK: %d%s | Akun Shield: %d',
            count($rows),
            $inserted,
            $updated,
            $inactive,
            $skippedNoNik,
            $onlyExisting ? ' | Dilewati bukan lokal: ' . $skippedNotExisting : '',
            $provisioned
        ), 'green');

        return EXIT_SUCCESS;
    }

    private function isRowActive(array $row): bool
    {
        if (array_key_exists('status_aktif', $row)) {
            return strtolower(trim((string) $row['status_aktif'])) === 'aktif';
        }

        return (bool) ($row['is_active'] ?? true);
    }
}
