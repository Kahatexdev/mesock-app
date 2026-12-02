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

<a href="<?= site_url('cuti/riwayat') ?>" class="pwa-link-button mb-2">&larr; Kembali ke riwayat</a>

<div class="pwa-card">
    <div class="pwa-detail-head">
        <div>
            <h1 class="pwa-detail-title"><?= esc($leave['type_name'] ?? 'Cuti') ?></h1>
            <span class="pwa-muted"><?= (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date'])) ?> hari efektif</span>
        </div>
        <?= leave_status_badge($leave['status']) ?>
    </div>

    <div class="pwa-detail-row">
        <span class="label">Tanggal</span>
        <span class="value"><?= esc(leave_date_range_id($leave['start_date'], $leave['end_date'])) ?></span>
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
        <span class="value"><?= esc($leave['requester_name'] ?? '-') ?>, <?= esc(leave_date_id($leave['created_at'])) ?> <?= date('H:i', strtotime($leave['created_at'])) ?></span>
    </div>
    <?php if (! empty($leave['approved_by'])) : ?>
        <div class="pwa-detail-row">
            <span class="label">Diproses</span>
            <span class="value">
                <?= esc($leave['approver_name'] ?? '-') ?><?= $leave['approved_at'] ? ', ' . esc(leave_date_id($leave['approved_at'])) . ' ' . date('H:i', strtotime($leave['approved_at'])) : '' ?>
            </span>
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
    <h2>Riwayat proses</h2>

    <?php if (empty($logs)) : ?>
        <p class="pwa-muted mb-0">Belum ada catatan proses.</p>
    <?php else : ?>
        <ul class="pwa-timeline">
            <?php foreach ($logs as $log) : ?>
                <li class="done">
                    <span class="title"><?= esc($actionLabels[$log['action']] ?? $log['action']) ?></span>
                    <span class="meta"><?= esc($log['actor_name'] ?? 'Sistem') ?> &middot; <?= esc(leave_date_id($log['created_at'])) ?> <?= date('H:i', strtotime($log['created_at'])) ?></span>
                    <?php if (! empty($log['note'])) : ?>
                        <span class="note"><?= nl2br(esc($log['note'])) ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?php if ($leave['status'] === 'pending') : ?>
    <form action="<?= site_url('cuti/riwayat/' . $leave['id'] . '/batal') ?>" method="post" onsubmit="return confirm('Batalkan pengajuan cuti ini?');" data-submit-once>
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline-danger w-100" data-loading-label="Membatalkan...">Batalkan pengajuan</button>
    </form>
<?php elseif ($leave['status'] === 'approved') : ?>
    <div class="alert alert-info pwa-alert mb-0">
        Pengajuan ini sudah disetujui. Hubungi HRD bila perlu pembatalan.
    </div>
<?php endif; ?>

<?= $this->endSection() ?>