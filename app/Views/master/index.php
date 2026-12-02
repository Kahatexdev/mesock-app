<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php if (session()->getFlashdata('success')) : ?>
    <div class="alert alert-success text-white"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')) : ?>
    <div class="alert alert-danger text-white"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<ul class="nav nav-pills nav-fill mb-4 bg-white border-radius-lg p-2 shadow-sm">
    <?php foreach ($menuConfig as $slug => $cfg) : ?>
        <li class="nav-item">
            <a class="nav-link <?= $slug === $type ? 'active bg-gradient-primary text-white' : 'text-dark' ?>" href="<?= site_url('master/' . $slug) ?>">
                <?= esc($cfg['label']) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><?= esc($label) ?></h6>
        <div>
            <?php if ($type === 'holidays') : ?>
                <form action="<?= site_url('master/holidays/sync') ?>" method="post" class="d-inline me-1">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-info mb-0" onclick="return confirm('Sinkronkan hari libur dari API CapacityApps sekarang?')">
                        <i class="ni ni-cloud-download-95 me-1"></i> Sync dari API
                    </button>
                </form>
            <?php endif; ?>
            <?php if ($type === 'employees') : ?>
                <a href="<?= site_url('master/employees/bulk') ?>" class="btn btn-sm btn-outline-primary mb-0 me-1">Tambah Banyak</a>
            <?php endif; ?>
            <a href="<?= site_url('master/' . $type . '/create') ?>" class="btn btn-sm bg-gradient-primary mb-0">
                <i class="ni ni-fat-add me-1"></i> Tambah
            </a>
        </div>
    </div>
    <div class="card-body <?= $type === 'employees' ? 'px-4 pt-3 pb-3' : 'px-0 pt-0 pb-2' ?>">
        <div class="table-responsive p-0">
            <table <?= $type === 'employees' ? 'id="employeesTable"' : '' ?> class="table align-items-center mb-0 w-100">
                <thead>
                    <tr>
                        <?php foreach ($fields as $field) : ?>
                            <?php if ($field['type'] === 'textarea') continue; ?>
                            <th class="text-xs text-secondary text-uppercase"><?= esc($field['label']) ?></th>
                        <?php endforeach; ?>
                        <th class="text-xs text-secondary text-uppercase text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($type !== 'employees') : ?>
                        <?php if (empty($rows)) : ?>
                            <tr>
                                <td colspan="99" class="text-center text-secondary py-4">Belum ada data.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($rows as $row) : ?>
                            <tr>
                                <?php foreach ($fields as $field) : ?>
                                    <?php if ($field['type'] === 'textarea') continue; ?>
                                    <td class="text-sm">
                                        <?php if ($field['type'] === 'color') : ?>
                                            <span class="badge" style="background-color: <?= esc($row[$field['name']] ?? '#ccc') ?>">&nbsp;&nbsp;&nbsp;</span>
                                            <span class="ms-1"><?= esc($row[$field['name']] ?? '-') ?></span>
                                        <?php elseif ($field['type'] === 'switch') : ?>
                                            <?= ! empty($row[$field['name']]) ? '<span class="badge bg-gradient-success">Aktif</span>' : '<span class="badge bg-gradient-secondary">Nonaktif</span>' ?>
                                        <?php elseif ($field['type'] === 'select') : ?>
                                            <?= esc($field['options'][$row[$field['name']] ?? ''] ?? '-') ?>
                                        <?php else : ?>
                                            <?= esc($row[$field['name']] ?? '-') ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="text-end">
                                    <a href="<?= site_url('master/' . $type . '/' . $row['id'] . '/edit') ?>" class="btn btn-link text-dark px-2 mb-0">
                                        <i class="ni ni-ruler-pencil"></i>
                                    </a>
                                    <form action="<?= site_url('master/' . $type . '/' . $row['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus data ini?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-link text-danger px-2 mb-0">
                                            <i class="ni ni-fat-remove"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?php if ($type === 'employees') : ?>
<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var dayNames = { 0: 'Minggu', 1: 'Senin', 2: 'Selasa', 3: 'Rabu', 4: 'Kamis', 5: 'Jumat', 6: 'Sabtu' };
    var baseUrl = <?= json_encode(site_url('master/employees')) ?>;
    var csrfName = <?= json_encode(csrf_token()) ?>;
    var csrfHash = <?= json_encode(csrf_hash()) ?>;

    function escHtml(val) {
        return String(val === null || val === undefined ? '-' : val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function textCol(key) {
        return {
            data: key,
            className: 'text-sm',
            render: function (data) { return escHtml(data); }
        };
    }

    new DataTable('#employeesTable', {
        processing: true,
        serverSide: true,
        searchDelay: 300,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        ajax: <?= json_encode(site_url('master/employees/data')) ?>,
        order: [[0, 'asc']],
        language: {
            processing: 'Memuat data...',
            search: 'Cari:',
            searchPlaceholder: 'Nama, NIK, kartu, shift, tim...',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_–_END_ dari _TOTAL_ karyawan',
            infoEmpty: 'Belum ada data karyawan',
            infoFiltered: '(disaring dari _MAX_ total karyawan)',
            zeroRecords: 'Tidak ada karyawan yang cocok.',
            emptyTable: 'Belum ada data karyawan.'
        },
        columns: [
            textCol('name'),
            textCol('nik'),
            textCol('birth_date'),
            textCol('hire_date'),
            textCol('card_code'),
            textCol('shift'),
            textCol('team_name'),
            {
                data: 'is_active',
                className: 'text-sm',
                render: function (data) {
                    return Number(data) === 1
                        ? '<span class="badge bg-gradient-success">Aktif</span>'
                        : '<span class="badge bg-gradient-secondary">Nonaktif</span>';
                }
            },
            {
                data: 'weekly_off_day',
                className: 'text-sm',
                render: function (data) {
                    return escHtml(data !== null && dayNames[data] ? dayNames[data] : '-');
                }
            },
            {
                data: 'id',
                orderable: false,
                searchable: false,
                className: 'text-end',
                render: function (id) {
                    var safeId = Number(id);
                    return '<a href="' + baseUrl + '/' + safeId + '/edit" class="btn btn-link text-dark px-2 mb-0">' +
                        '<i class="ni ni-ruler-pencil"></i></a>' +
                        '<form action="' + baseUrl + '/' + safeId + '/delete" method="post" class="d-inline" onsubmit="return confirm(\'Hapus data ini?\');">' +
                        '<input type="hidden" name="' + escHtml(csrfName) + '" value="' + escHtml(csrfHash) + '">' +
                        '<button type="submit" class="btn btn-link text-danger px-2 mb-0"><i class="ni ni-fat-remove"></i></button>' +
                        '</form>';
                }
            }
        ]
    });
});
</script>
<?= $this->endSection() ?>
<?php endif; ?>