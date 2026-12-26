<?php

namespace App\Models;

use CodeIgniter\Model;

class EmployeeModel extends Model
{
    protected $table            = 'employees';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    private ?array $teamLookupCache = null;
    private array $loggedUnknownTeams = [];

    protected $allowedFields = [
        'name',
        'team_id',
        'weekly_off_day',
        'is_active',
        'nik',
        'hrs_employee_id',
        'card_code',
        'birth_date',
        'hire_date',
        'shift',
        'hrs_synced_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'id'         => 'permit_empty|is_natural',
        'name'       => 'required|max_length[150]',
        'team_id'    => 'permit_empty|is_natural_no_zero',
        'nik'        => 'permit_empty|max_length[20]|is_unique[employees.nik,id,{id}]',
        'birth_date' => 'permit_empty|valid_date[Y-m-d]',
        'hire_date'  => 'permit_empty|valid_date[Y-m-d]',
    ];

    public function getActiveWithTeam(): array
    {
        return $this->select('employees.*, teams.name as team_name')
            ->join('teams', 'teams.id = employees.team_id', 'left')
            ->where('employees.is_active', 1)
            ->orderBy('employees.name', 'ASC')
            ->findAll();
    }

    public function countActiveByTeam(): array
    {
        $rows = $this->select('team_id, COUNT(*) as total')
            ->where('is_active', 1)
            ->where('team_id IS NOT NULL')
            ->groupBy('team_id')
            ->findAll();

        return array_column($rows, 'total', 'team_id');
    }

    public function findByNik(string $nik): ?array
    {
        return $this->where('nik', trim($nik))->first();
    }

    /**
     * Ambil data karyawan terpaginasi untuk server-side DataTables.
     *
     * @param array{draw?:int, start?:int, length?:int, search?:string, order_col?:int, order_dir?:string} $params
     */
    public function datatable(array $params): array
    {
        $draw     = max(0, (int) ($params['draw'] ?? 1));
        $start    = max(0, (int) ($params['start'] ?? 0));
        $length   = (int) ($params['length'] ?? 25);
        $search   = trim((string) ($params['search'] ?? ''));
        $orderCol = (int) ($params['order_col'] ?? 0);
        $orderDir = strtolower((string) ($params['order_dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

        $sortable = [
            0 => 'employees.name',
            1 => 'employees.nik',
            2 => 'employees.birth_date',
            3 => 'employees.hire_date',
            4 => 'employees.card_code',
            5 => 'employees.shift',
            6 => 'teams.name',
            7 => 'employees.is_active',
            8 => 'employees.weekly_off_day',
        ];

        $orderBy      = $sortable[$orderCol] ?? 'employees.name';
        $recordsTotal = $this->db->table('employees')->countAllResults();

        $builder = $this->db->table('employees')
            ->select('employees.id, employees.name, employees.nik, employees.birth_date, employees.hire_date, employees.card_code, employees.shift, employees.is_active, employees.weekly_off_day, teams.name AS team_name')
            ->join('teams', 'teams.id = employees.team_id', 'left');

        if ($search !== '') {
            $builder->groupStart()
                ->like('employees.name', $search)
                ->orLike('employees.nik', $search)
                ->orLike('employees.birth_date', $search)
                ->orLike('employees.hire_date', $search)
                ->orLike('employees.card_code', $search)
                ->orLike('employees.shift', $search)
                ->orLike('teams.name', $search)
                ->groupEnd();
        }

        $recordsFiltered = $builder->countAllResults(false);

        $builder->orderBy($orderBy, $orderDir);

        if ($length !== -1) {
            $builder->limit($length > 0 ? min($length, 200) : 25, $start);
        }

        $rows = $builder->get()->getResultArray();

        $data = array_map(static fn(array $row): array => [
            'id'             => (int) $row['id'],
            'name'           => $row['name'] ?? '-',
            'nik'            => $row['nik'] ?: '-',
            'birth_date'     => $row['birth_date'] ?: '-',
            'hire_date'      => $row['hire_date'] ?: '-',
            'card_code'      => $row['card_code'] ?: '-',
            'shift'          => $row['shift'] ?: '-',
            'team_name'      => $row['team_name'] ?: '-',
            'is_active'      => (int) ($row['is_active'] ?? 0),
            'weekly_off_day' => $row['weekly_off_day'] !== null ? (int) $row['weekly_off_day'] : null,
        ], $rows);

        return [
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ];
    }

    /**
     * Upsert data karyawan dari payload HRS (atau fallback lokal).
     */
    public static function normalizeName(string $name): string
    {
        $name = mb_strtolower(explode('/', $name)[0]);      // buang suffix "/WR", "/KR"
        $name = preg_replace('/[^a-z ]/u', '', $name);
        return trim(preg_replace('/\s+/', ' ', $name));
    }

    /**
     * Cari baris manual (NIK kosong) dengan nama persis sama.
     * Hanya dipakai kalau cocoknya TEPAT 1, kalau ambigu jangan ditebak.
     */
    private function findUnlinkedByName(string $name): ?array
    {
        $key = self::normalizeName($name);

        if ($key === '') {
            return null;
        }

        $found = [];

        $candidates = $this->groupStart()
            ->where('nik IS NULL', null, false)
            ->orWhere('nik', '')
            ->groupEnd()
            ->findAll();

        foreach ($candidates as $row) {
            if (self::normalizeName((string) $row['name']) === $key) {
                $found[] = $row;
            }
        }

        return count($found) === 1 ? $found[0] : null;
    }

    /**
     * Upsert dari HRS. Aturan: data yang diatur admin (nama, tim, hari libur) TIDAK PERNAH ditimpa.
     * HRS cuma boleh ngisi yang masih kosong + data milik HRS (NIK, tgl lahir, shift, dll).
     */
    public function upsertFromHrs(array $payload): array
    {
        $nik = trim((string) ($payload['nik'] ?? ''));

        if ($nik === '') {
            throw new \InvalidArgumentException('NIK karyawan kosong.');
        }

        $payloadName = trim((string) ($payload['nama_karyawan'] ?? $payload['name'] ?? ''));

        // 1) cocokkan via NIK, 2) kalau belum ada, "adopsi" baris manual yang namanya sama persis
        $existing = $this->where('nik', $nik)->first();

        if (! $existing && $payloadName !== '') {
            $existing = $this->findUnlinkedByName($payloadName);
        }

        $data = ['nik' => $nik];

        // nama: pakai nama yang sudah ada (diatur admin), HRS cuma buat baris baru
        if ($existing) {
            if (trim((string) $existing['name']) === '') {
                $data['name'] = $payloadName !== '' ? $payloadName : $nik;
            }
        } else {
            $data['name']      = $payloadName !== '' ? $payloadName : $nik;
            $data['is_active'] = 1;
        }

        $hrsEmployeeId = trim((string) ($payload['id_karyawan'] ?? $payload['hrs_employee_id'] ?? ''));
        if ($hrsEmployeeId !== '') {
            $data['hrs_employee_id'] = $hrsEmployeeId;
        }

        $cardCode = trim((string) ($payload['kode_kartu'] ?? $payload['card_code'] ?? ''));
        if ($cardCode !== '') {
            $data['card_code'] = $cardCode;
        }

        $birthDate = $this->parseValidYmd($payload['tgl_lahir'] ?? $payload['birth_date'] ?? null);
        if ($birthDate !== null) {
            $data['birth_date'] = $birthDate;
        }

        $hireDate = $this->parseValidYmd($payload['tanggal_masuk'] ?? $payload['hire_date'] ?? null);
        if ($hireDate !== null) {
            $data['hire_date'] = $hireDate;
        }

        $shift = trim((string) ($payload['shift'] ?? ''));
        if ($shift !== '') {
            $data['shift'] = $shift;
        }

        if (array_key_exists('status_aktif', $payload)) {
            $data['is_active'] = strtolower(trim((string) $payload['status_aktif'])) === 'aktif' ? 1 : 0;
        } elseif (array_key_exists('is_active', $payload)) {
            $data['is_active'] = (int) $payload['is_active'];
        }

        // TIM: cuma diisi kalau masih kosong. Tidak pernah menimpa yang sudah diatur admin.
        $teamFromHrs = null;
        if (array_key_exists('team_id', $payload)) {
            $teamFromHrs = $payload['team_id'] !== null ? (int) $payload['team_id'] : null;
        } elseif (array_key_exists('nama_bagian', $payload)) {
            $teamFromHrs = $this->resolveTeamId((string) $payload['nama_bagian']);
        }

        if ($teamFromHrs !== null && (! $existing || empty($existing['team_id']))) {
            $data['team_id'] = $teamFromHrs;
        }

        // HARI LIBUR: sama, cuma isi kalau masih kosong (NULL)
        $off = null;
        if (array_key_exists('weekly_off_day', $payload)) {
            $off = $payload['weekly_off_day'] !== null ? (int) $payload['weekly_off_day'] : null;
        } elseif (array_key_exists('libur', $payload)) {
            $off = $this->mapWeeklyOffDay((string) $payload['libur']);
        }

        if ($off !== null && (! $existing || $existing['weekly_off_day'] === null)) {
            $data['weekly_off_day'] = $off;
        }

        $data['hrs_synced_at'] = date('Y-m-d H:i:s');

        if ($existing) {
            $data['id'] = $existing['id'];

            if (! $this->update($existing['id'], $data)) {
                throw new \RuntimeException('Gagal memperbarui data karyawan: ' . implode(', ', $this->errors()));
            }

            return $this->find($existing['id']);
        }

        $id = $this->insert($data);

        if (! $id) {
            throw new \RuntimeException('Gagal menyimpan data karyawan: ' . implode(', ', $this->errors()));
        }

        return $this->find($id);
    }

    private function resolveTeamId(string $bagian): ?int
    {
        $bagian = trim($bagian);

        if ($bagian === '') {
            return null;
        }

        if ($this->teamLookupCache === null) {
            $this->teamLookupCache = [];
            foreach ((new TeamModel())->select('id, name, code')->findAll() as $team) {
                $id = (int) $team['id'];
                if (! empty($team['name'])) {
                    $this->teamLookupCache['name:' . mb_strtolower(trim((string) $team['name']))] = $id;
                }
                if (! empty($team['code'])) {
                    $this->teamLookupCache['code:' . mb_strtolower(trim((string) $team['code']))] = $id;
                }
            }
        }

        $lower = mb_strtolower($bagian);
        if (isset($this->teamLookupCache['name:' . $lower])) {
            return $this->teamLookupCache['name:' . $lower];
        }
        if (isset($this->teamLookupCache['code:' . $lower])) {
            return $this->teamLookupCache['code:' . $lower];
        }

        $map  = config('Hrs')->teamMap ?? [];
        $code = $map[$bagian] ?? null;

        if ($code === null) {
            if (! isset($this->loggedUnknownTeams[$bagian])) {
                $this->loggedUnknownTeams[$bagian] = true;
                log_message('warning', 'Tim HRS tidak dikenali: {bagian}', ['bagian' => $bagian]);
            }

            return null;
        }

        return $this->teamLookupCache['code:' . mb_strtolower(trim((string) $code))] ?? null;
    }

    public function mapWeeklyOffDay(string $libur): ?int
    {
        $trimmed = trim($libur);

        if ($trimmed === '') {
            return null;
        }

        $key = mb_strtolower($trimmed);

        $map = [
            'minggu' => 0,
            'senin'  => 1,
            'selasa' => 2,
            'rabu'   => 3,
            'kamis'  => 4,
            'jumat'  => 5,
            "jum'at" => 5,
            'sabtu'  => 6,
        ];

        if (! array_key_exists($key, $map)) {
            log_message('warning', 'Hari libur HRS tidak dikenali: {libur}', ['libur' => $trimmed]);

            return null;
        }

        return $map[$key];
    }

    private function parseValidYmd(mixed $raw): ?string
    {
        $ymd = substr(trim((string) ($raw ?? '')), 0, 10);

        if ($ymd === '') {
            return null;
        }

        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $ymd);

        return ($parsed !== false && $parsed->format('Y-m-d') === $ymd) ? $ymd : null;
    }
}
