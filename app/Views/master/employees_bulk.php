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
        <form action="<?= site_url('master/employees/bulk') ?>" method="post" class="row g-3">
            <?= csrf_field() ?>

            <div class="col-md-4">
                <label>Tim *</label>
                <select name="team_id" class="form-control" required>
                    <option value="">-- Pilih tim --</option>
                    <?php foreach ($teams as $team) : ?>
                        <option value="<?= $team['id'] ?>" <?= old('team_id') == $team['id'] ? 'selected' : '' ?>><?= esc($team['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label>Hari libur (default)</label>
                <select name="weekly_off_day" class="form-control">
                    <option value="">-- Tidak diatur --</option>
                    <?php foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'] as $val => $label) : ?>
                        <option value="<?= $val ?>" <?= (string) old('weekly_off_day') === (string) $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="text-secondary">Dipakai buat baris yang nggak nyebut hari liburnya sendiri.</small>
            </div>

            <div class="col-md-12">
                <label>Daftar nama (satu nama per baris) *</label>
                <textarea name="names" class="form-control" rows="12" required
                    placeholder="Budi Santoso&#10;Siti Aminah, Senin&#10;Agus Pratama, Rabu"><?= esc(old('names') ?? '') ?></textarea>
                <small class="text-secondary">
                    Mau sekalian isi hari libur per orang? Tulis di belakang nama, dipisah koma atau tab:
                    <code>Siti Aminah, Senin</code>. Bisa langsung copy-paste dari Excel (kolom A nama, kolom B hari libur).
                    Kalau nama sudah ada di tim ini dan barisnya nyebut hari libur, hari liburnya diperbarui.
                </small>
            </div>

            <div class="col-md-12">
                <button type="submit" class="btn bg-gradient-primary">Simpan Semua</button>
                <a href="<?= site_url('master/employees') ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>