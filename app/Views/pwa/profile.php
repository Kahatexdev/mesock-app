<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php
$days = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
?>

<?php if (! empty($employee)) : ?>
<?php
$offDay = $employee['weekly_off_day'] !== null ? ($days[(int) $employee['weekly_off_day']] ?? '-') : 'Belum diatur';
?>
<div class="pwa-card">
    <h2>Profil karyawan</h2>

    <div class="pwa-detail-row">
        <span class="label">Nama</span>
        <span class="value"><?= esc($employee['name']) ?></span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">NIK</span>
        <span class="value"><?= esc($employee['nik'] ?? '-') ?></span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">Tim</span>
        <span class="value"><?= esc($employee['team_name'] ?? 'Tanpa tim') ?></span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">Shift</span>
        <span class="value"><?= esc($employee['shift'] ?? '-') ?></span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">Hari libur</span>
        <span class="value"><?= esc($offDay) ?></span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">Tanggal masuk</span>
        <span class="value"><?= ! empty($employee['hire_date']) ? esc(leave_date_id($employee['hire_date'])) : '-' ?></span>
    </div>
    <?php if (! empty($quota['reset_date'])) : ?>
        <div class="pwa-detail-row">
            <span class="label">Reset kuota</span>
            <span class="value"><?= esc(leave_date_id($quota['reset_date'])) ?></span>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="pwa-card">
    <h2>Notifikasi HP</h2>
    <div class="pwa-install">
        <p id="pwa-push-status" class="mb-2">Memeriksa dukungan notifikasi...</p>
        <button type="button" id="pwa-push-toggle" class="btn pwa-btn-primary w-100 d-none">Aktifkan notifikasi HP</button>
    </div>
</div>

<div class="pwa-card">
    <h2>Pasang Aplikasi</h2>
    <div class="pwa-install">
        <strong class="d-block">ME Socks Cuti</strong>
        <p id="pwa-install-status">Memeriksa status pemasangan...</p>
        <button type="button" id="install-app" class="btn pwa-btn-primary w-100 d-none mb-2">Pasang aplikasi</button>
        <p id="pwa-ios-hint" class="mb-0 d-none">Di iPhone/iPad: ketuk tombol Bagikan lalu pilih "Tambah ke Layar Utama".</p>
    </div>
</div>

<?php if (auth()->user() !== null && auth()->user()->inGroup('staff')) : ?>
    <a class="pwa-cta mb-3" href="<?= site_url('persetujuan/cuti') ?>">Buka Persetujuan Cuti</a>
<?php endif; ?>

<form action="<?= site_url('cuti/keluar') ?>" method="post" onsubmit="return confirm('Keluar dari aplikasi cuti?');" data-submit-once>
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-outline-danger w-100" data-loading-label="Keluar...">Keluar</button>
</form>

<?= $this->endSection() ?>