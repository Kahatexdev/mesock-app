<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php $errors = session()->getFlashdata('errors'); ?>

<div class="pwa-card">
    <h2>Ajukan cuti</h2>
    <div class="pwa-form-quota">
        <span>Sisa cuti <?= (int) $quota['year'] ?></span>
        <strong><?= (int) $quota['remaining'] ?> hari</strong>
    </div>

    <?php if (! empty($errors)) : ?>
        <div class="alert alert-danger text-white">
            <ul class="mb-0 ps-3">
                <?php foreach ((array) $errors as $error) : ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="<?= site_url('cuti/ajukan') ?>" method="post" enctype="multipart/form-data" class="pwa-form">
        <?= csrf_field() ?>

        <div class="mb-3">
            <label class="form-label" for="leave_type_id">Jenis Cuti</label>
            <select name="leave_type_id" id="leave_type_id" class="form-control" required>
                <option value="">-- Pilih jenis --</option>
                <?php foreach ($types as $type) : ?>
                    <option value="<?= (int) $type['id'] ?>" <?= (string) old('leave_type_id') === (string) $type['id'] ? 'selected' : '' ?>>
                        <?= esc($type['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="form-label" for="start_date">Tanggal Mulai</label>
                <input type="date" name="start_date" id="start_date" class="form-control" value="<?= esc(old('start_date') ?? date('Y-m-d')) ?>" required>
            </div>
            <div class="col-6">
                <label class="form-label" for="end_date">Tanggal Selesai</label>
                <input type="date" name="end_date" id="end_date" class="form-control" value="<?= esc(old('end_date') ?? date('Y-m-d')) ?>" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="attachment">Lampiran <span class="text-secondary">(opsional)</span></label>
            <input type="file" name="attachment" id="attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
            <div class="form-text">PDF/JPG/PNG, maksimal <?= (int) config('Cuti')->maxAttachmentSizeMb ?> MB. Wajib untuk kondisi tertentu, misalnya sakit lebih dari satu hari.</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="reason">Alasan</label>
            <textarea name="reason" id="reason" class="form-control" rows="3" placeholder="Tulis alasan singkat..."><?= esc(old('reason') ?? '') ?></textarea>
        </div>

        <div class="alert alert-info text-white pwa-alert">
            Hari efektif dihitung otomatis dengan memotong hari libur rutin dan libur nasional.
        </div>

        <button type="submit" class="pwa-cta w-100">Kirim pengajuan</button>
    </form>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var start = document.getElementById('start_date');
    var end = document.getElementById('end_date');

    if (!start || !end) {
        return;
    }

    end.min = start.value;

    start.addEventListener('change', function () {
        if (!end.value || end.value < start.value) {
            end.value = start.value;
        }

        end.min = start.value;
    });
});
</script>
<?= $this->endSection() ?>