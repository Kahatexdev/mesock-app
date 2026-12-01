<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php if (session()->getFlashdata('success')) : ?>
    <div class="alert alert-success text-white"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<?php if (session()->getFlashdata('errors')) : ?>
    <div class="alert alert-danger text-white"><?= esc(implode(' ', (array) session()->getFlashdata('errors'))) ?></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="mb-0">Kuota Cuti <?= (int) $year ?></h6>
    <a href="<?= site_url('leaves') ?>" class="btn btn-sm btn-outline-secondary mb-0">Kembali</a>
</div>

<form method="get" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="year" class="form-control" onchange="this.form.submit()">
            <?php for ($y = (int) date('Y') - 2; $y <= (int) date('Y') + 2; $y++) : ?>
                <option value="<?= $y ?>" <?= $y === (int) $year ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
    </div>
    <div class="col-md-4">
        <select name="team_id" class="form-control" onchange="this.form.submit()">
            <option value="0">-- Semua Tim --</option>
            <?php foreach ($teams as $team) : ?>
                <option value="<?= (int) $team['id'] ?>" <?= (int) $team['id'] === (int) $teamId ? 'selected' : '' ?>><?= esc($team['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<?php if (empty($rows)) : ?>
    <div class="alert alert-info text-white">Belum ada karyawan aktif pada filter ini.</div>
<?php else : ?>
    <?php foreach ($rows as $row) : ?>
        <?php $employee = $row['employee']; $summary = $row['summary']; ?>
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <strong><?= esc($employee['name']) ?></strong>
                        <div class="text-muted small"><?= esc($employee['team_name'] ?? 'Tanpa tim') ?> &middot; NIK <?= esc($employee['nik'] ?? '-') ?></div>
                    </div>
                    <span class="badge bg-gradient-secondary">Sisa <?= (int) $summary['remaining'] ?> hari</span>
                </div>

                <div class="row g-2 mb-3 small text-muted">
                    <div class="col">Terpakai: <?= (int) $summary['used'] ?> hari</div>
                    <div class="col">Menunggu: <?= (int) $summary['pending'] ?> hari</div>
                    <div class="col">Total kuota: <?= (int) $summary['total'] ?> hari</div>
                </div>

                <form action="<?= site_url('leaves/kuota') ?>" method="post" class="row g-2 align-items-end">
                    <?= csrf_field() ?>
                    <input type="hidden" name="employee_id" value="<?= (int) $employee['id'] ?>">
                    <input type="hidden" name="year" value="<?= (int) $year ?>">
                    <input type="hidden" name="team_id" value="<?= (int) $teamId ?>">

                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1">Kuota</label>
                        <input type="number" min="0" name="quota" class="form-control form-control-sm" value="<?= (int) $summary['quota'] ?>">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1">Carry over</label>
                        <input type="number" min="0" name="carry_over" class="form-control form-control-sm" value="<?= (int) $summary['carry_over'] ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Catatan</label>
                        <input type="text" name="note" class="form-control form-control-sm" placeholder="Opsional" value="<?= esc($row['quota']['note'] ?? '') ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-sm bg-gradient-primary mb-0">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?= $this->endSection() ?>