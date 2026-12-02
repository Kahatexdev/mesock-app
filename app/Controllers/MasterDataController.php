<?php

namespace App\Controllers;

use App\Models\AreaModel;
use App\Models\EvidenceCategoryModel;
use App\Models\PriorityModel;
use App\Models\ProjectCategoryModel;
use App\Models\ProjectStatusModel;
use App\Models\TeamModel;
use App\Models\LeaveTypeModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use App\Libraries\HolidaySyncService;
use App\Models\EmployeeModel;
use App\Models\HolidayModel;

class MasterDataController extends BaseController
{
    private function config(): array
    {
        return [
            'teams' => [
                'label'  => 'Teams',
                'model'  => TeamModel::class,
                'fields' => [
                    ['name' => 'name', 'label' => 'Nama Tim', 'type' => 'text', 'required' => true],
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true],
                    ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
                    ['name' => 'color', 'label' => 'Warna', 'type' => 'color'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number'],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'switch'],
                    ['name' => 'max_leave_per_day', 'label' => 'Maks. Cuti Bersamaan', 'type' => 'number_nullable'],
                ],
            ],
            'areas' => [
                'label'  => 'Areas',
                'model'  => AreaModel::class,
                'fields' => [
                    ['name' => 'name', 'label' => 'Nama Area', 'type' => 'text', 'required' => true],
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true],
                    ['name' => 'group_area', 'label' => 'Grup Area', 'type' => 'text', 'required' => true],
                    ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'switch'],
                ],
            ],
            'categories' => [
                'label'  => 'Kategori Project',
                'model'  => ProjectCategoryModel::class,
                'fields' => [
                    ['name' => 'name', 'label' => 'Nama Kategori', 'type' => 'text', 'required' => true],
                    ['name' => 'color', 'label' => 'Warna', 'type' => 'color'],
                    ['name' => 'icon', 'label' => 'Icon (nucleo class)', 'type' => 'text'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number'],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'switch'],
                ],
            ],
            'priorities' => [
                'label'  => 'Prioritas',
                'model'  => PriorityModel::class,
                'fields' => [
                    ['name' => 'name', 'label' => 'Nama Prioritas', 'type' => 'text', 'required' => true],
                    ['name' => 'color', 'label' => 'Warna', 'type' => 'color'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number'],
                ],
            ],
            'statuses' => [
                'label'  => 'Status Project',
                'model'  => ProjectStatusModel::class,
                'fields' => [
                    ['name' => 'name', 'label' => 'Nama Status', 'type' => 'text', 'required' => true],
                    ['name' => 'slug', 'label' => 'Slug', 'type' => 'text', 'required' => true],
                    ['name' => 'color', 'label' => 'Warna', 'type' => 'color'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number'],
                ],
            ],
            'evidence-categories' => [
                'label'  => 'Kategori Evidence',
                'model'  => EvidenceCategoryModel::class,
                'fields' => [
                    ['name' => 'name', 'label' => 'Nama Kategori', 'type' => 'text', 'required' => true],
                    ['name' => 'color', 'label' => 'Warna', 'type' => 'color'],
                ],
            ],
            'leave-types' => [
                'label'  => 'Jenis Cuti',
                'model'  => LeaveTypeModel::class,
                'fields' => [
                    ['name' => 'name', 'label' => 'Nama Jenis', 'type' => 'text', 'required' => true],
                    ['name' => 'color', 'label' => 'Warna', 'type' => 'color'],
                    ['name' => 'deducts_quota', 'label' => 'Potong Kuota', 'type' => 'switch'],
                    ['name' => 'requires_attachment', 'label' => 'Wajib Lampiran', 'type' => 'switch'],
                    ['name' => 'max_days', 'label' => 'Maks. Hari', 'type' => 'number_nullable'],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'switch'],
                ],
            ],
            'employees' => [
                'label'  => 'Karyawan',
                'model'  => EmployeeModel::class,
                'fields' => [
                    ['name' => 'name', 'label' => 'Nama Karyawan', 'type' => 'text', 'required' => true],
                    ['name' => 'nik', 'label' => 'NIK', 'type' => 'text'],
                    ['name' => 'birth_date', 'label' => 'Tanggal Lahir', 'type' => 'date'],
                    ['name' => 'hire_date', 'label' => 'Tanggal Masuk', 'type' => 'date'],
                    ['name' => 'card_code', 'label' => 'Kode Kartu', 'type' => 'text'],
                    ['name' => 'shift', 'label' => 'Shift', 'type' => 'text'],
                    ['name' => 'team_id', 'label' => 'Tim', 'type' => 'select', 'options' => $this->teamOptions()],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'switch'],
                    ['name' => 'weekly_off_day', 'label' => 'Hari Libur', 'type' => 'select', 'options' => $this->dayOptions()],
                ],
            ],
            'holidays' => [
                'label'  => 'Libur Nasional',
                'model'  => HolidayModel::class,
                'fields' => [
                    ['name' => 'holiday_date', 'label' => 'Tanggal', 'type' => 'date', 'required' => true],
                    ['name' => 'name', 'label' => 'Nama Libur', 'type' => 'text', 'required' => true],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'switch'],
                ],
            ],
        ];
    }
    private function teamOptions(): array
    {
        return array_column((new TeamModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll(), 'name', 'id');
    }
    private function dayOptions(): array
    {
        return [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'];
    }
    private function getConfigOrFail(string $type): array
    {
        $config = $this->config();

        if (! isset($config[$type])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $config[$type];
    }

    private function collectPostData(array $fields): array
    {
        $request = service('request');
        $data    = [];

        foreach ($fields as $field) {
            $value = $request->getPost($field['name']);

            if ($field['type'] === 'switch') {
                $data[$field['name']] = $value ? 1 : 0;
            } elseif ($field['type'] === 'number') {
                $data[$field['name']] = ($value === null || $value === '') ? 1 : (int) $value;
            } elseif ($field['type'] === 'number_nullable' || $field['type'] === 'select') {
                $data[$field['name']] = ($value === null || $value === '') ? null : (int) $value;
            } else {
                $data[$field['name']] = $value;
            }
        }

        return $data;
    }

    public function index(string $type = 'teams')
    {
        $allConfig = $this->config();
        $config    = $this->getConfigOrFail($type);
        $modelClass = $config['model'];
        $model      = new $modelClass();

        $fieldNames = array_column($config['fields'], 'name');
        $orderCol   = match (true) {
            $type === 'holidays'                   => 'holiday_date',
            in_array('sort_order', $fieldNames, true) => 'sort_order',
            default                                => 'name',
        };
        $orderDir = $type === 'holidays' ? 'DESC' : 'ASC';

        return view('master/index', [
            'title'      => 'Konfigurasi Sistem - ' . $config['label'],
            'type'       => $type,
            'menuConfig' => $allConfig,
            'label'      => $config['label'],
            'fields'     => $config['fields'],
            'rows'       => $type === 'employees' ? [] : $model->orderBy($orderCol, $orderDir)->findAll(),
        ]);
    }

    public function create(string $type)
    {
        $config = $this->getConfigOrFail($type);

        return view('master/form', [
            'title'  => 'Tambah ' . $config['label'],
            'type'   => $type,
            'fields' => $config['fields'],
            'row'    => [],
            'isEdit' => false,
        ]);
    }

    public function store(string $type)
    {
        $config     = $this->getConfigOrFail($type);
        $modelClass = $config['model'];
        $model      = new $modelClass();

        $data = $this->collectPostData($config['fields']);

        if (! $model->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $model->errors());
        }

        session()->setFlashdata('success', $config['label'] . ' berhasil ditambahkan.');

        return redirect()->to('/master/' . $type);
    }

    public function edit(string $type, int $id)
    {
        $config     = $this->getConfigOrFail($type);
        $modelClass = $config['model'];
        $model      = new $modelClass();

        $row = $model->find($id);

        if (! $row) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('master/form', [
            'title'  => 'Edit ' . $config['label'],
            'type'   => $type,
            'fields' => $config['fields'],
            'row'    => $row,
            'isEdit' => true,
        ]);
    }

    public function update(string $type, int $id)
    {
        $config     = $this->getConfigOrFail($type);
        $modelClass = $config['model'];
        $model      = new $modelClass();

        $data = $this->collectPostData($config['fields']);

        // Isi primary key agar placeholder {id} pada aturan is_unique terisi saat update.
        $validationRules = $model->getValidationRules();

        if (isset($validationRules['id'])) {
            $data['id'] = $id;
        }

        if (! $model->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $model->errors());
        }

        session()->setFlashdata('success', $config['label'] . ' berhasil diperbarui.');

        return redirect()->to('/master/' . $type);
    }

    public function delete(string $type, int $id)
    {
        $config     = $this->getConfigOrFail($type);
        $modelClass = $config['model'];
        $model      = new $modelClass();

        try {
            $model->delete($id);
            session()->setFlashdata('success', $config['label'] . ' berhasil dihapus.');
        } catch (\Throwable $e) {
            session()->setFlashdata('error', 'Data ini masih dipakai di data lain, jadi nggak bisa dihapus. Nonaktifkan aja kalau ada switch "Aktif".');
        }

        return redirect()->to('/master/' . $type);
    }

    /**
     * Sinkronisasi daftar hari libur dari API CapacityApps (`getHariLibur`).
     */
    public function syncHolidays()
    {
        try {
            $summary = (new HolidaySyncService())->sync();
            session()->setFlashdata(
                'success',
                sprintf(
                    'Sinkronisasi hari libur selesai: %d tanggal (%d baru, %d diperbarui, %d tidak berubah).',
                    $summary['total'],
                    $summary['inserted'],
                    $summary['updated'],
                    $summary['unchanged']
                )
            );
        } catch (\Throwable $e) {
            session()->setFlashdata('error', 'Gagal sinkronisasi hari libur dari API: ' . $e->getMessage());
        }

        return redirect()->to('/master/holidays');
    }
}
