<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php
$days      = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
$offDay    = $employee['weekly_off_day'] !== null ? ($days[(int) $employee['weekly_off_day']] ?? '-') : 'Belum diatur';
$remaining = (int) $quota['remaining'];
$isCritical = $remaining <= 1;
?>

<div class="pwa-identity">
    <h1><?= esc($employee['name']) ?></h1>
    <p><?= esc($employee['team_name'] ?? 'Tanpa tim') ?> &middot; NIK <?= esc($employee['nik'] ?? '-') ?> &middot; Libur <?= esc($offDay) ?></p>
</div>

<div class="pwa-ticket <?= $isCritical ? 'is-critical' : '' ?>">
    <div class="pwa-ticket-head">
        <p class="pwa-ticket-label">
            Sisa cuti (<?= esc(leave_date_range_id($quota['period_start'] ?? ($quota['year'] . '-01-01'), $quota['period_end'] ?? ($quota['year'] . '-12-31'))) ?>)
        </p>
        <div class="pwa-ticket-value">
            <span class="pwa-ticket-number"><?= $remaining ?></span>
            <span class="pwa-ticket-unit">hari</span>
        </div>
    </div>

    <?php if ($isCritical) : ?>
        <p class="pwa-ticket-warning">
            <?php if (! empty($quota['is_expired'])) : ?>
                Masa berlaku kuota (8 bulan) berakhir.
            <?php else : ?>
                <?= $remaining === 0 ? 'Kuota periode ini habis.' : 'Kuota tinggal 1 hari.' ?>
            <?php endif; ?>
            <?= ! empty($quota['reset_date']) ? 'Reset pada ' . esc(leave_date_id($quota['reset_date'])) . '.' : 'Hubungi HRD bila perlu penyesuaian.' ?>
        </p>
    <?php endif; ?>

    <div class="pwa-ticket-cut" aria-hidden="true"></div>

    <div class="pwa-ticket-meta">
        <div>
            <span class="label">Terpakai</span>
            <span class="value"><?= (int) $quota['used'] ?> hari</span>
        </div>
        <div>
            <span class="label">Menunggu</span>
            <span class="value"><?= (int) $quota['pending'] ?> hari</span>
        </div>
        <div>
            <span class="label">Reset</span>
            <span class="value"><?= ! empty($quota['reset_date']) ? esc(leave_date_id($quota['reset_date'])) : ((int) $quota['total'] . ' hr') ?></span>
        </div>
    </div>
</div>

<a class="pwa-cta" href="<?= site_url('cuti/ajukan') ?>">Ajukan cuti</a>

<a class="pwa-quick-module" href="<?= site_url('audit-mc') ?>">
    <span class="pwa-quick-module-main">
        <strong>Audit Checklist MC</strong>
        <span>Catat pengecekan mesin knitting &amp; unduh Excel</span>
    </span>
    <span class="pwa-quick-module-arrow" aria-hidden="true">&rarr;</span>
</a>

<div class="pwa-section-title">
    Riwayat terakhir
    <a href="<?= site_url('cuti/riwayat') ?>">Lihat semua</a>
</div>

<?php if (empty($recent)) : ?>
    <div class="pwa-empty">Belum ada pengajuan. Ketuk "Ajukan cuti" untuk membuat pengajuan pertama.</div>
<?php else : ?>
    <div class="pwa-ledger">
        <?php foreach ($recent as $leave) : ?>
            <a class="pwa-ledger-row" href="<?= site_url('cuti/riwayat/' . $leave['id']) ?>">
                <span class="pwa-date-block">
                    <span class="pwa-date-day"><?= date('d', strtotime($leave['start_date'])) ?></span>
                    <span class="pwa-date-month"><?= leave_month_short($leave['start_date']) ?></span>
                </span>
                <span class="pwa-list-main">
                    <span class="pwa-list-title"><?= esc($leave['type_name'] ?? 'Cuti') ?></span>
                    <span class="pwa-list-meta">
                        <?= esc(leave_date_range_id($leave['start_date'], $leave['end_date'])) ?>
                        &middot; <?= (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date'])) ?> hari efektif
                    </span>
                </span>
                <span class="pwa-list-side"><?= leave_status_badge($leave['status']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>