<?php

namespace App\Controllers;

use App\Models\EmployeeModel;
use App\Models\TeamModel;

class EmployeeController extends BaseController
{
    private const DAYS = [
        'minggu' => 0,
        'senin' => 1,
        'selasa' => 2,
        'rabu' => 3,
        'kamis' => 4,
        'jumat' => 5,
        "jum'at" => 5,
        'sabtu' => 6,
    ];

    public function data()
    {
        $request = service('request');
        $search  = $request->getGet('search');
        $order   = $request->getGet('order');

        $payload = (new EmployeeModel())->datatable([
            'draw'      => (int) $request->getGet('draw'),
            'start'     => (int) $request->getGet('start'),
            'length'    => $request->getGet('length') !== null ? (int) $request->getGet('length') : 25,
            'search'    => is_array($search) ? (string) ($search['value'] ?? '') : '',
            'order_col' => is_array($order) && isset($order[0]['column']) ? (int) $order[0]['column'] : 0,
            'order_dir' => is_array($order) && isset($order[0]['dir']) ? (string) $order[0]['dir'] : 'asc',
        ]);

        return $this->response->setJSON($payload);
    }

    public function bulk()
    {
        return view('master/employees_bulk', [
            'title' => 'Tambah Karyawan Sekaligus',
            'teams' => (new TeamModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function bulkStore()
    {
        $request = service('request');
        $teamId  = (int) $request->getPost('team_id');
        $rawDay  = $request->getPost('weekly_off_day');
        $default = ($rawDay === null || $rawDay === '') ? null : (int) $rawDay;
        $raw     = (string) $request->getPost('names');

        if (! $teamId || ! (new TeamModel())->find($teamId)) {
            return redirect()->back()->withInput()->with('errors', ['Pilih tim dulu.']);
        }

        // nama yang sudah ada di tim ini (aktif)
        $existing = [];

        foreach ((new EmployeeModel())->where('team_id', $teamId)->where('is_active', 1)->findAll() as $row) {
            $existing[mb_strtolower(preg_replace('/\s+/', ' ', trim($row['name'])))] = (int) $row['id'];
        }

        $toInsert = [];
        $toUpdate = [];
        $skipped  = [];
        $errors   = [];
        $seen     = [];

        foreach (preg_split('/\R/', $raw) as $i => $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $parts   = preg_split('/[\t;,|]+/', $line);
            $name    = trim(preg_replace('/\s+/', ' ', $parts[0] ?? ''));
            $dayText = mb_strtolower(trim($parts[1] ?? ''));
            $lineNo  = $i + 1;

            if ($name === '') {
                $errors[] = "Baris {$lineNo}: nama kosong.";
                continue;
            }

            if (mb_strlen($name) > 150) {
                $errors[] = "Baris {$lineNo}: nama terlalu panjang.";
                continue;
            }

            $day = $default;

            if ($dayText !== '') {
                if (! array_key_exists($dayText, self::DAYS)) {
                    $errors[] = "Baris {$lineNo}: hari libur \"" . trim($parts[1]) . '" tidak dikenal (pakai Senin sampai Minggu).';
                    continue;
                }

                $day = self::DAYS[$dayText];
            }

            $key = mb_strtolower($name);

            if (isset($seen[$key])) {
                $skipped[] = $name;
                continue;
            }

            $seen[$key] = true;

            if (isset($existing[$key])) {
                // sudah ada: kalau barisnya nyebut hari libur, perbarui. Kalau enggak, lewati
                if ($dayText !== '') {
                    $toUpdate[] = ['id' => $existing[$key], 'weekly_off_day' => $day];
                } else {
                    $skipped[] = $name;
                }

                continue;
            }

            $toInsert[] = ['name' => $name, 'team_id' => $teamId, 'weekly_off_day' => $day, 'is_active' => 1];
        }

        // ada baris yang salah -> jangan simpan apa-apa, biar bisa dibetulin lalu kirim ulang
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        if (! $toInsert && ! $toUpdate) {
            return redirect()->back()->withInput()->with('errors', ['Nggak ada yang baru: semua nama sudah ada di tim ini.']);
        }

        $model = new EmployeeModel();
        $db    = db_connect();

        $db->transStart();

        foreach ($toInsert as $row) {
            $model->insert($row);
        }

        foreach ($toUpdate as $row) {
            $model->update($row['id'], ['weekly_off_day' => $row['weekly_off_day']]);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('errors', ['Gagal menyimpan, nggak ada data yang masuk.']);
        }

        $msg = count($toInsert) . ' karyawan ditambahkan';

        if ($toUpdate) {
            $msg .= ', ' . count($toUpdate) . ' diperbarui hari liburnya';
        }

        $msg .= '.';

        if ($skipped) {
            $msg .= ' Dilewati (sudah ada): ' . implode(', ', $skipped) . '.';
        }

        session()->setFlashdata('success', $msg);

        return redirect()->to('/master/employees');
    }
}
