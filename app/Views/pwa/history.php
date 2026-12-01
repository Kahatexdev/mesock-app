<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h6 mb-0">Riwayat Cuti</h1>
    <a class="pwa-muted" href="<?= site_url('cuti/ajukan') ?>">+ Ajukan</a>
</div>

<?php if (empty($leaves)) : ?>
    <div class="pwa-card">
        <div class="pwa-empty">Belum ada riwayat pengajuan cuti.</div>
    </div>
<?php else : ?>
    <div class="pwa-list">
        <?php foreach ($leaves as $leave) : ?>
            <a class="pwa-card pwa-list-item" href="<?= site_url('cuti/riwayat/' . $leave['id']) ?>" style="text-decoration:none;">
                <span class="pwa-list-main">
                    <span class="pwa-list-title">
                        <?= esc($leave['type_name'] ?? 'Cuti') ?>
                        <span class="badge" style="background-color: <?= esc($leave['type_color'] ?? '#8392AB') ?>;">&nbsp;</span>
                    </span>
                    <span class="pwa-list-meta">
                        <?= date('d M Y', strtotime($leave['start_date'])) ?>
                        <?= $leave['start_date'] !== $leave['end_date'] ? ' &ndash; ' . date('d M Y', strtotime($leave['end_date'])) : '' ?>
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