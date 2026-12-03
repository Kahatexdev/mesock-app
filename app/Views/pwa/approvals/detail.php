<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php
$actionLabels = [
    'submitted' => 'Diajukan',
    'approved'  => 'Disetujui',
    'rejected'  => 'Ditolak',
    'cancelled' => 'Dibatalkan',
];
$hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
?>

<div class="d-flex align-items-center justify-content-between gap-2 mb-2">
    <a href="<?= site_url('cuti/persetujuan') ?>" class="pwa-link-button">&larr; Antrean persetujuan</a>
    <a href="<?= site_url('persetujuan/cuti/' . (int) $leave['id']) ?>" class="pwa-link-button">Versi desktop</a>
</div>

<div class="pwa-card">
    <div class="pwa-detail-head">
        <div class="min-w-0">
            <h1 class="pwa-detail-title"><?= esc($leave['fullname'] ?? '-') ?></h1>
            <span class="pwa-muted">
                <?= esc($leave['team_name'] ?? 'Tanpa tim') ?><?= ! empty($leave['employee_nik']) ? ' &middot; NIK ' . esc($leave['employee_nik']) : '' ?>
            </span>
        </div>
        <?= leave_status_badge($leave['status']) ?>
    </div>

    <div class="pwa-detail-row">
        <span class="label">Jenis cuti</span>
        <span class="value">
            <span class="pwa-type-pill">
                <span class="pwa-type-dot" style="background-color: <?= esc($leave['type_color'] ?? '#8392AB') ?>;"></span>
                <?= esc($leave['type_name'] ?? '-') ?>
            </span>
        </span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">Tanggal</span>
        <span class="value"><?= esc(leave_date_range_id($leave['start_date'], $leave['end_date'])) ?></span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">Durasi</span>
        <span class="value"><?= (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date'])) ?> hari efektif (<?= leave_days($leave['start_date'], $leave['end_date']) ?> kalender)</span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">Alasan</span>
        <span class="value"><?= $leave['reason'] ? nl2br(esc($leave['reason'])) : '-' ?></span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">Diajukan</span>
        <span class="value"><?= esc($leave['requester_name'] ?? '-') ?>, <?= esc(leave_date_id($leave['created_at'])) ?> <?= date('H:i', strtotime($leave['created_at'])) ?></span>
    </div>
    <?= view('leaves/_attachment_preview', [
        'leave'    => $leave,
        'rowClass' => 'pwa-detail-row',
        'imgClass' => 'pwa-attachment-preview',
    ]) ?>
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
</div>

<div class="pwa-card">
    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
        <h2 class="mb-0">Kuota periode aktif</h2>
        <span class="badge <?= (int) ($quota['remaining'] ?? 0) <= 1 ? 'bg-gradient-warning' : 'bg-gradient-success' ?>">
            Sisa <?= (int) ($quota['remaining'] ?? 0) ?> hari
        </span>
    </div>
    <p class="pwa-muted mb-2" style="font-size: 11px;">
        <?= esc(leave_date_range_id($quota['period_start'] ?? ($quota['year'] . '-01-01'), $quota['period_end'] ?? ($quota['year'] . '-12-31'))) ?>
    </p>
    <div class="pwa-detail-row">
        <span class="label">Total kuota</span>
        <span class="value"><?= (int) ($quota['total'] ?? 0) ?> hari</span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">Terpakai</span>
        <span class="value">
            <?= (int) ($quota['used'] ?? 0) ?> hari
            <?php if ((int) ($quota['used_hris'] ?? 0) > 0) : ?>
                (HRIS <?= (int) $quota['used_hris'] ?> &middot; App <?= (int) ($quota['used_app'] ?? 0) ?>)
            <?php endif; ?>
        </span>
    </div>
    <div class="pwa-detail-row">
        <span class="label">Menunggu</span>
        <span class="value"><?= (int) ($quota['pending'] ?? 0) ?> hari</span>
    </div>
    <?php if (! empty($quota['reset_date'])) : ?>
        <div class="pwa-detail-row">
            <span class="label">Reset berikutnya</span>
            <span class="value"><?= esc(leave_date_id($quota['reset_date'])) ?></span>
        </div>
    <?php endif; ?>
</div>

<?php if (! empty($conflicts)) : ?>
    <div class="pwa-card">
        <h2>Kondisi tim di tanggal ini</h2>
        <p class="pwa-muted mb-2" style="font-size: 11px;">
            <?= esc($leave['team_name'] ?? 'Tanpa tim') ?> &middot; <?= (int) ($teamSize ?? 0) ?> anggota aktif
            <?= $leave['max_leave_per_day'] !== null ? ' &middot; batas ' . (int) $leave['max_leave_per_day'] . '/hari' : '' ?>
        </p>

        <?php foreach ($conflicts as $c) :
            $cls = ($c['over_limit'] || $c['all_off']) ? 'is-over' : ($c['team_off'] > 0 ? 'is-team' : '');
            $ts  = strtotime($c['date']);
        ?>
            <div class="pwa-conflict-item <?= $cls ?>">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <strong><?= $hari[(int) date('w', $ts)] ?>, <?= esc(leave_date_id($c['date'])) ?></strong>
                    <span>
                        <strong><?= (int) $c['team_total'] ?></strong><?= $teamSize ? ' / ' . (int) $teamSize : '' ?> off tim
                        (<?= (int) $c['total_off'] ?> total)
                    </span>
                </div>
                <?php if ($c['over_limit'] || $c['all_off']) : ?>
                    <div class="mt-1">
                        <?php if ($c['over_limit']) : ?><span class="badge bg-gradient-danger">Melebihi batas</span><?php endif; ?>
                        <?php if ($c['all_off']) : ?><span class="badge bg-gradient-danger">Semua off</span><?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if (! empty($c['team_names'])) : ?>
                    <div class="pwa-muted mt-1" style="font-size: 11px;">
                        Sudah cuti: <?= esc(implode(', ', $c['team_names'])) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($leave['status'] === 'pending') : ?>
    <div class="pwa-card pwa-form">
        <h2>Keputusan staff</h2>

        <?php if (! empty($hasWarning)) : ?>
            <div class="alert alert-danger pwa-alert">
                Terdapat tanggal yang melewati batas cuti tim atau seluruh anggota off. Periksa kondisi tim di atas sebelum menyetujui.
            </div>
        <?php endif; ?>

        <form action="<?= site_url('cuti/persetujuan/' . (int) $leave['id'] . '/setujui') ?>" method="post" class="mb-3" data-submit-once
            <?= ! empty($hasWarning) ? 'onsubmit="return confirm(\'Tim ini kelebihan cuti / semua anggota off di beberapa tanggal. Tetap setujui?\');"' : '' ?>>
            <?= csrf_field() ?>
            <label for="pwaApproveNote" class="form-label">Catatan persetujuan (opsional)</label>
            <input type="text" id="pwaApproveNote" name="approval_note" class="form-control mb-2" placeholder="Tambahkan catatan bila perlu">
            <button type="submit" class="btn pwa-btn-success w-100" data-loading-label="Menyetujui...">Setujui pengajuan</button>
        </form>

        <form action="<?= site_url('cuti/persetujuan/' . (int) $leave['id'] . '/tolak') ?>" method="post" data-submit-once>
            <?= csrf_field() ?>
            <label for="pwaRejectNote" class="form-label">Alasan penolakan (wajib)</label>
            <input type="text" id="pwaRejectNote" name="approval_note" class="form-control mb-2" placeholder="Tulis alasan penolakan..." required>
            <button type="submit" class="btn btn-outline-danger w-100" data-loading-label="Menolak...">Tolak pengajuan</button>
        </form>
    </div>
<?php endif; ?>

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

<?= $this->endSection() ?>
