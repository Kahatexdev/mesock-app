<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<div class="pwa-section-title">
    Riwayat cuti
    <a href="<?= site_url('cuti/ajukan') ?>">+ Ajukan</a>
</div>

<?php if (empty($leaves)) : ?>
    <div class="pwa-empty">Belum ada riwayat pengajuan cuti.</div>
<?php else : ?>
    <div class="pwa-ledger">
        <?php foreach ($leaves as $leave) : ?>
            <a class="pwa-ledger-row" href="<?= site_url('cuti/riwayat/' . $leave['id']) ?>">
                <span class="pwa-date-block">
                    <span class="pwa-date-day"><?= date('d', strtotime($leave['start_date'])) ?></span>
                    <span class="pwa-date-month"><?= leave_month_short($leave['start_date']) ?></span>
                </span>
                <span class="pwa-list-main">
                    <span class="pwa-list-title"><?= esc($leave['type_name'] ?? 'Cuti') ?></span>
                    <span class="pwa-list-meta">
                        <?= leave_date_id($leave['start_date']) ?><?= $leave['start_date'] !== $leave['end_date'] ? ' &ndash; ' . leave_date_id($leave['end_date']) : '' ?>
                    </span>
                    <span class="pwa-list-meta">
                        <?= (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date'])) ?> hari efektif
                    </span>
                </span>
                <span class="pwa-list-side"><?= leave_status_badge($leave['status']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>