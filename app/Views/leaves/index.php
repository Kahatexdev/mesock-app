<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php if (session()->getFlashdata('success')) : ?>
    <div class="alert alert-success text-white"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="mb-0">Cuti & Izin</h6>
    <div>
        <a href="<?= site_url('leaves/kuota') ?>" class="btn btn-sm btn-outline-secondary mb-0 me-1">
            <i class="ni ni-credit-card me-1"></i> Kuota
        </a>
        <a href="<?= site_url('leaves/off-days') ?>" class="btn btn-sm btn-outline-secondary mb-0 me-1">
            <i class="ni ni-calendar-grid-58 me-1"></i> Jadwal Libur
        </a>
        <a href="<?= site_url('leaves/calendar') ?>" class="btn btn-sm btn-outline-primary mb-0 me-1">
            <i class="ni ni-calendar-grid-58 me-1"></i> Kalender
        </a>
        <a href="<?= site_url('leaves/create') ?>" class="btn btn-sm bg-gradient-primary mb-0">
            <i class="ni ni-fat-add me-1"></i> <?= $isSuperTeam ? 'Catat / Ajukan' : 'Ajukan Cuti' ?>
        </a>
    </div>
</div>

<?php if ($pendingCount > 0 && ($filters['status'] ?? '') !== 'pending') : ?>
    <div class="alert alert-warning text-white d-flex justify-content-between align-items-center">
        <span><b><?= $pendingCount ?></b> pengajuan menunggu persetujuan.</span>
        <a href="<?= site_url('leaves?status=pending') ?>" class="btn btn-sm btn-light mb-0">Tinjau</a>
    </div>
<?php endif; ?>

<div class="mb-4">
    <?= view('leaves/_off_summary', ['offList' => $offList, 'date' => $summaryDate, 'teamSizes' => $teamSizes, 'showDatePicker' => true]) ?>
</div>

<form method="get" class="row g-2 mb-3">
    <?php if ($isSuperTeam) : ?>
        <div class="col-md-3">
            <select name="employee_id" class="form-control" onchange="this.form.submit()">
                <option value="">-- Semua Karyawan --</option>
                <?php foreach ($employees as $e) : ?>
                    <option value="<?= $e['id'] ?>" <?= $filters['employee_id'] == $e['id'] ? 'selected' : '' ?>><?= esc($e['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <div class="col-md-2">
        <select name="status" class="form-control" onchange="this.form.submit()">
            <option value="">-- Semua Status --</option>
            <?php foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'] as $val => $label) : ?>
                <option value="<?= $val ?>" <?= ($filters['status'] ?? '') === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="leave_type_id" class="form-control" onchange="this.form.submit()">
            <option value="">-- Semua Jenis --</option>
            <?php foreach ($types as $t) : ?>
                <option value="<?= $t['id'] ?>" <?= $filters['leave_type_id'] == $t['id'] ? 'selected' : '' ?>><?= esc($t['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <input type="date" name="date_from" class="form-control" value="<?= esc($filters['date_from']) ?>" onchange="this.form.submit()">
    </div>
    <div class="col-md-2">
        <input type="date" name="date_to" class="form-control" value="<?= esc($filters['date_to']) ?>" onchange="this.form.submit()">
    </div>
    <div class="col-md-1">
        <a href="<?= site_url('leaves') ?>" class="btn btn-outline-secondary w-100 mb-0">Reset</a>
    </div>
</form>

<div class="card">
    <div class="card-body px-0 pt-0 pb-2">
        <div class="table-responsive p-0">
            <table class="table align-items-center mb-0">
                <thead>
                    <tr>
                        <th class="text-xs text-secondary text-uppercase">Karyawan</th>
                        <th class="text-xs text-secondary text-uppercase">Tim</th>
                        <th class="text-xs text-secondary text-uppercase">Jenis</th>
                        <th class="text-xs text-secondary text-uppercase">Tanggal</th>
                        <th class="text-xs text-secondary text-uppercase">Durasi</th>
                        <th class="text-xs text-secondary text-uppercase">Status</th>
                        <th class="text-xs text-secondary text-uppercase text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($leaves)) : ?>
                        <tr>
                            <td colspan="99" class="text-center text-secondary py-4">Belum ada data.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($leaves as $l) : ?>
                        <tr>
                            <td class="text-sm"><?= esc($l['fullname'] ?? '-') ?></td>
                            <td class="text-sm"><?= esc($l['team_name'] ?? '-') ?></td>
                            <td class="text-sm">
                                <span class="badge" style="background-color: <?= esc($l['type_color'] ?? '#8392AB') ?>;"><?= esc($l['type_name'] ?? '-') ?></span>
                            </td>
                            <td class="text-sm text-nowrap">
                                <?= date('d M Y', strtotime($l['start_date'])) ?>
                                <?= $l['start_date'] !== $l['end_date'] ? ' &ndash; ' . date('d M Y', strtotime($l['end_date'])) : '' ?>
                            </td>
                            <td class="text-sm"><?= leave_days($l['start_date'], $l['end_date']) ?> hari</td>
                            <td class="text-sm"><?= leave_status_badge($l['status']) ?></td>
                            <td class="text-end">
                                <a href="<?= site_url('leaves/' . $l['id']) ?>" class="text-xs text-primary">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $pager->links() ?>
<?= $this->endSection() ?>