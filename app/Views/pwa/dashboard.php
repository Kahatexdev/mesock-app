<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<div class="pwa-identity">
    <h1><?= esc($employee['name']) ?></h1>
    <p><?= esc($employee['team_name'] ?? 'Tanpa tim') ?> &middot; NIK <?= esc($employee['nik'] ?? '-') ?></p>
</div>

<div class="pwa-ticket">
    <div class="pwa-ticket-head">
        <p class="pwa-ticket-label">Sisa cuti <?= (int) $quota['year'] ?></p>
        <div class="pwa-ticket-value">
            <span class="pwa-ticket-number"><?= (int) $quota['remaining'] ?></span>
            <span class="pwa-ticket-unit">hari</span>
        </div>
    </div>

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
            <span class="label">Kuota</span>
            <span class="value"><?= (int) $quota['total'] ?> hari</span>
        </div>
    </div>
</div>

<a class="pwa-cta" href="<?= site_url('cuti/ajukan') ?>">Ajukan cuti</a>

<div class="pwa-section-title">
    Riwayat
    <a href="<?= site_url('cuti/riwayat') ?>">Lihat semua</a>
</div>

<?php if (empty($recent)) : ?>
    <div class="pwa-empty">Belum ada pengajuan. Mulai dengan mengajukan cuti.</div>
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
                        <?= leave_date_id($leave['start_date']) ?><?= $leave['start_date'] !== $leave['end_date'] ? ' &ndash; ' . leave_date_id($leave['end_date']) : '' ?>
                        &middot; <?= (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date'])) ?> hari efektif
                    </span>
                </span>
                <span class="pwa-list-side"><?= leave_status_badge($leave['status']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>