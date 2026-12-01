<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php $errors = session()->getFlashdata('errors'); ?>
<?php if (! empty($errors)) : ?>
    <div class="alert alert-danger text-white">
        <ul class="mb-0 ps-3">
            <?php foreach ((array) $errors as $error) : ?>
                <li><?= esc($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h6 class="mb-0"><?= esc($title) ?></h6>
    </div>
    <div class="card-body">
        <form action="<?= site_url('leaves/store') ?>" method="post" class="row g-3">
            <?= csrf_field() ?>

            <div class="col-md-6">
                <label>Nama Karyawan</label>
                <select name="employee_id" class="form-control" required>
                    <option value="">-- Pilih karyawan --</option>
                    <?php foreach ($employees as $e) : ?>
                        <option value="<?= $e['id'] ?>" <?= old('employee_id') == $e['id'] ? 'selected' : '' ?>>
                            <?= esc($e['name']) ?><?= $e['team_name'] ? ' (' . esc($e['team_name']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-secondary">Belum ada namanya? <a href="<?= site_url('master/employees/create') ?>">Tambah karyawan baru</a></small>
            </div>

            <div class="col-md-6">
                <label>Jenis</label>
                <select name="leave_type_id" class="form-control" required>
                    <?php foreach ($types as $t) : ?>
                        <option value="<?= $t['id'] ?>" <?= old('leave_type_id') == $t['id'] ? 'selected' : '' ?>><?= esc($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label>Tanggal Mulai</label>
                <input type="date" name="start_date" id="startDate" class="form-control" value="<?= esc(old('start_date') ?? date('Y-m-d')) ?>" required>
            </div>
            <div class="col-md-3">
                <label>Tanggal Selesai</label>
                <input type="date" name="end_date" id="endDate" class="form-control" value="<?= esc(old('end_date') ?? date('Y-m-d')) ?>" required>
            </div>

            <div class="col-md-12">
                <label>Alasan (opsional)</label>
                <textarea name="reason" class="form-control" rows="3"><?= esc(old('reason') ?? '') ?></textarea>
            </div>

            <div class="col-md-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="auto_approve" id="auto_approve" value="1" <?= old('auto_approve') ? 'checked' : '' ?>>
                    <label class="form-check-label" for="auto_approve">Langsung setujui (sudah pasti, misal kabar sakit hari ini)</label>
                </div>
                <small class="text-secondary">Kalau nggak dicentang, tersimpan "Menunggu" dan lu lihat dampaknya ke tim dulu sebelum setujui.</small>
            </div>

            <div class="col-md-12">
                <button type="submit" class="btn bg-gradient-primary">Simpan</button>
                <a href="<?= site_url('leaves') ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const start = document.getElementById('startDate');
        const end = document.getElementById('endDate');

        end.min = start.value;

        start.addEventListener('change', function() {
            if (!end.value || end.value < start.value) end.value = start.value;
            end.min = start.value;
        });
    });
</script>
<?= $this->endSection() ?>