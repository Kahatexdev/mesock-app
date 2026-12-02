<?php

namespace App\Libraries;

use App\Models\HolidayModel;

class HolidaySyncService
{
    /**
     * Ambil daftar hari libur dari API CapacityApps dan normalisasi per tanggal unik.
     *
     * @return list<array{holiday_date: string, name: string}>
     */
    public function fetch(): array
    {
        $config = config('Hrs');
        $url    = trim((string) ($config->holidaysUrl ?? ''));

        if ($url === '') {
            throw new \RuntimeException('URL API hari libur (CAPACITY_HOLIDAYS_URL) belum dikonfigurasi.');
        }

        $client = service('curlrequest', [
            'timeout'     => max(5, (int) $config->timeout),
            'verify'      => (bool) $config->verifyTls,
            'http_errors' => false,
        ]);

        $response = $client->get($url, ['headers' => ['Accept' => 'application/json']]);

        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException('API hari libur mengembalikan HTTP ' . $response->getStatusCode() . '.');
        }

        $decoded = json_decode($response->getBody(), true);

        if (! is_array($decoded)) {
            throw new \RuntimeException('Respons API hari libur bukan JSON yang valid.');
        }

        $rows = array_is_list($decoded) ? $decoded : ($decoded['data'] ?? $decoded['holidays'] ?? []);

        if (! is_array($rows)) {
            throw new \RuntimeException('Format data hari libur tidak dikenali.');
        }

        return $this->normalizeRows($rows);
    }

    /**
     * @return list<array{holiday_date: string, name: string}>
     */
    public function normalizeRows(array $rows): array
    {
        $byDate = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $dateRaw = substr(trim((string) ($row['tanggal'] ?? $row['holiday_date'] ?? '')), 0, 10);
            $name    = trim((string) ($row['nama'] ?? $row['name'] ?? ''));

            if ($dateRaw === '' || $name === '') {
                continue;
            }

            $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $dateRaw);
            if ($dt === false || $dt->format('Y-m-d') !== $dateRaw) {
                continue;
            }

            $name = mb_substr($name, 0, 100);

            if (isset($byDate[$dateRaw]) && $byDate[$dateRaw]['name'] !== $name) {
                $combined = mb_substr($byDate[$dateRaw]['name'] . ' / ' . $name, 0, 100);
                $byDate[$dateRaw]['name'] = $combined;
            } else {
                $byDate[$dateRaw] = [
                    'holiday_date' => $dateRaw,
                    'name'         => $name,
                ];
            }
        }

        ksort($byDate);

        return array_values($byDate);
    }

    /**
     * Sinkronkan hari libur dari API ke tabel `holidays`.
     *
     * @return array{total: int, inserted: int, updated: int, unchanged: int}
     */
    public function sync(bool $dryRun = false): array
    {
        $items = $this->fetch();

        if ($dryRun || $items === []) {
            return [
                'total'     => count($items),
                'inserted'  => 0,
                'updated'   => 0,
                'unchanged' => count($items),
            ];
        }

        $model    = new HolidayModel();
        $existing = [];

        foreach ($model->findAll() as $row) {
            $existing[$row['holiday_date']] = $row;
        }

        $db        = db_connect();
        $inserted  = 0;
        $updated   = 0;
        $unchanged = 0;

        $db->transBegin();

        try {
            foreach ($items as $item) {
                $date = $item['holiday_date'];

                if (! isset($existing[$date])) {
                    if (! $model->insert([
                        'holiday_date' => $date,
                        'name'         => $item['name'],
                        'is_active'    => 1,
                    ])) {
                        throw new \RuntimeException('Gagal menyimpan libur ' . $date . ': ' . implode(', ', $model->errors()));
                    }
                    $inserted++;
                    continue;
                }

                $current = $existing[$date];

                if ($current['name'] === $item['name']) {
                    $unchanged++;
                    continue;
                }

                if (! $model->update($current['id'], ['name' => $item['name']])) {
                    throw new \RuntimeException('Gagal memperbarui libur ' . $date . ': ' . implode(', ', $model->errors()));
                }
                $updated++;
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return [
            'total'     => count($items),
            'inserted'  => $inserted,
            'updated'   => $updated,
            'unchanged' => $unchanged,
        ];
    }
}
