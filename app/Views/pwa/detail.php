<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php
$actionLabels = [
    'submitted' => 'Diajukan',
    'approved'  => 'Disetujui',
    'rejected'  => 'Ditolak',
    'cancelled' => 'Dibatalkan',
];
?>

<a href="<?= site_url('cuti/riwayat') ?>" class="pwa-muted d-inline-block mb-3">&larr; Kembali ke riwayat</a>

<div class="pwa-card">
    <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h6 mb-1"><?= esc($leave['type_name'] ?? 'Cuti') ?></h1>
            <span class="pwa-muted"><?= (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date'])) ?> hari efektif</span>
        </div>
        <?= leave_status_badge($leave['status']) ?>
    </div>

    <div class="pwa-detail-row">
        <span class="label">Tanggal</span>
        <span class="value">
            <?= date('d M Y', strtotime($leave['start_date'])) ?>
            <?= $leave['start_date'] !== $leave['end_date'] ? ' &ndash; ' . date('d M Y', strtotime($leave['end_date'])) : '' ?>
        </span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">Hari kalender</span>
        <span class="value"><?= leave_days($leave['start_date'], $leave['end_date']) ?> hari</span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">Alasan</span>
        <span class="value"><?= $leave['reason'] ? nl2br(esc($leave['reason'])) : '-' ?></span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">Diajukan</span>
        <span class="value"><?= esc($leave['requester_name'] ?? '-') ?>, <?= date('d M Y H:i', strtotime($leave['created_at'])) ?></span>
    </div>
    <?php if (! empty($leave['approved_by'])) : ?>
        <div class="pwa-detail-row">
            <span class="label">Diproses</span>
            <span class="value"><?= esc($leave['approver_name'] ?? '-') ?><?= $leave['approved_at'] ? ', ' . date('d M Y H:i', strtotime($leave['approved_at'])) : '' ?></span>
        </div>
    <?php endif; ?>
    <?php if (! empty($leave['approval_note'])) : ?>
        <div class="pwa-detail-row">
            <span class="label">Catatan</span>
            <span class="value"><?= nl2br(esc($leave['approval_note'])) ?></span>
        </div>
    <?php endif; ?>
    <?php if (! empty($leave['attachment_path'])) : ?>
        <div class="pwa-detail-row">
            <span class="label">Lampiran</span>
            <span class="value"><a href="<?= site_url('cuti/lampiran/' . $leave['id']) ?>" target="_blank" rel="noopener"><?= esc($leave['attachment_name'] ?? 'Lihat lampiran') ?></a></span>
        </div>
    <?php endif; ?>
</div>

<div class="pwa-card">
    <h2>Riwayat Proses</h2>

    <?php if (empty($logs)) : ?>
        <p class="pwa-muted mb-0">Belum ada catatan proses.</p>
    <?php else : ?>
        <ul class="pwa-timeline">
            <?php foreach ($logs as $log) : ?>
                <li class="done">
                    <span class="title"><?= esc($actionLabels[$log['action']] ?? $log['action']) ?></span>
                    <span class="meta"><?= esc($log['actor_name'] ?? 'Sistem') ?> &middot; <?= date('d M Y H:i', strtotime($log['created_at'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?php if ($leave['status'] === 'pending') : ?>
    <form action="<?= site_url('cuti/riwayat/' . $leave['id'] . '/batal') ?>" method="post" onsubmit="return confirm('Batalkan pengajuan ini?');">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline-secondary w-100">Batalkan Pengajuan</button>
    </form>
<?php endif; ?>

<?= $this->endSection() ?>