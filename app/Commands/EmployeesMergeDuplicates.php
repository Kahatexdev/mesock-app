<?php

namespace App\Commands;

use App\Commands\Concerns\ReadsCliOptions;
use App\Models\EmployeeModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class EmployeesMergeDuplicates extends BaseCommand
{
    use ReadsCliOptions;

    protected $group       = 'Cuti';
    protected $name        = 'employees:merge-duplicates';
    protected $description = 'Gabungkan baris employees manual (tanpa NIK) dengan baris HRIS yang namanya sama persis.';
    protected $usage       = 'employees:merge-duplicates [--dry-run]';
    protected $options     = ['--dry-run' => 'Tampilkan rencana tanpa mengubah database.'];

    public function run(array $params)
    {
        $dry = $this->hasFlag($params, 'dry-run');
        $db  = db_connect();

        $rows    = $db->table('employees')->orderBy('id', 'ASC')->get()->getResultArray();
        $manual  = [];
        $withNik = [];

        foreach ($rows as $r) {
            if (trim((string) ($r['nik'] ?? '')) === '') {
                $manual[EmployeeModel::normalizeName((string) $r['name'])][] = $r;
            } else {
                $withNik[] = $r;
            }
        }

        $plans = [];
        $used  = [];

        foreach ($withNik as $e) {
            $key = EmployeeModel::normalizeName((string) $e['name']);
            $c   = $key !== '' ? ($manual[$key] ?? []) : [];

            if (count($c) > 1) {
                CLI::write("Lewati (ambigu, >1 kembaran manual): {$e['name']}", 'yellow');
                continue;
            }

            if (count($c) !== 1 || isset($used[$c[0]['id']])) {
                continue;
            }

            $used[$c[0]['id']] = true;
            $plans[]           = [$e, $c[0]];
        }

        foreach ($plans as [$e, $m]) {
            CLI::write(sprintf(
                '%sGabung: [%d] %s (NIK %s)  <-  [%d] %s (tim %s, libur %s)',
                $dry ? '[DRY] ' : '',
                $e['id'],
                $e['name'],
                $e['nik'],
                $m['id'],
                $m['name'],
                $m['team_id'] ?? '-',
                $m['weekly_off_day'] ?? '-'
            ));
        }

        $fillSql = 'FROM employees e JOIN user_profiles up ON up.employee_id = e.nik
                    WHERE e.team_id IS NULL AND up.team_id IS NOT NULL';

        if ($dry) {
            $n = (int) $db->query('SELECT COUNT(*) AS c ' . $fillSql)->getRow()->c;
            CLI::write(count($plans) . " baris akan digabung. (+ sekitar {$n} employee akan diisi tim dari akun user)", 'cyan');

            return EXIT_SUCCESS;
        }

        $hasQuota = $db->tableExists('employee_leave_quotas');

        $db->transStart();

        foreach ($plans as [$e, $m]) {
            $upd = [];

            if (empty($e['team_id']) && ! empty($m['team_id'])) {
                $upd['team_id'] = (int) $m['team_id'];
            }

            if ($m['weekly_off_day'] !== null) {
                $upd['weekly_off_day'] = (int) $m['weekly_off_day'];
            }

            if ($upd !== []) {
                $db->table('employees')->where('id', $e['id'])->update($upd);
            }

            $db->table('leave_requests')->where('employee_id', $m['id'])->update(['employee_id' => $e['id']]);

            if ($hasQuota) {
                $db->query('UPDATE IGNORE employee_leave_quotas SET employee_id = ? WHERE employee_id = ?', [$e['id'], $m['id']]);
            }

            $db->table('employees')->where('id', $m['id'])->delete();
        }

        // employee yang timnya masih kosong: isi dari tim akun user (yang diatur admin)
        $db->query('UPDATE employees e JOIN user_profiles up ON up.employee_id = e.nik
                    SET e.team_id = up.team_id
                    WHERE e.team_id IS NULL AND up.team_id IS NOT NULL');

        $db->transComplete();

        if (! $db->transStatus()) {
            CLI::error('Gagal, semua perubahan di-rollback.');

            return EXIT_ERROR;
        }

        $left = (int) $db->query("SELECT COUNT(*) AS c FROM employees WHERE nik IS NOT NULL AND nik <> '' AND team_id IS NULL AND is_active = 1")->getRow()->c;

        CLI::write(count($plans) . " baris digabung. Sisa karyawan ber-NIK yang timnya masih kosong: {$left}", 'green');

        return EXIT_SUCCESS;
    }
}
