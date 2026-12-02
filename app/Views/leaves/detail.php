<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/cuti-admin.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="cuti-admin">
    <?php $canCancel = in_array($leave['status'], ['pending', 'approved'], true); ?>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="cuti-notice is-success" role="status"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')) : ?>
        <div class="cuti-notice is-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <a href="<?= site_url('leaves') ?>" class="cuti-back-link">&larr; Kembali ke daftar cuti</a>

    <div class="cuti-page-head">
        <div>
            <h1 class="cuti-page-title"><?= esc($leave['fullname'] ?? '-') ?></h1>
            <p class="cuti-page-sub">
                <?= esc($leave['team_name'] ?? 'Tanpa tim') ?><?= ! empty($leave['employee_nik']) ? ' &middot; NIK ' . esc($leave['employee_nik']) : '' ?>
            </p>
        </div>
        <?= leave_status_badge($leave['status'], true) ?>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="cuti-card">
                <div class="cuti-card-header">
                    <h2 class="cuti-card-title">Ringkasan Pengajuan</h2>
                </div>
                <div class="cuti-card-body">
                    <div class="cuti-ledger-row">
                        <span class="label">Jenis cuti</span>
                        <span class="value">
                            <span class="cuti-type-pill">
                                <span class="cuti-type-dot" style="background-color: <?= esc($leave['type_color'] ?? '#8392AB') ?>;"></span>
                                <?= esc($leave['type_name'] ?? '-') ?>
                            </span>
                        </span>
                    </div>
                    <div class="cuti-ledger-row">
                        <span class="label">Rentang tanggal</span>
                        <span class="value"><?= esc(leave_date_range_id($leave['start_date'], $leave['end_date'])) ?></span>
                    </div>
                    <div class="cuti-ledger-row">
                        <span class="label">Hari efektif</span>
                        <span class="value"><?= (int) ($leave['effective_days'] ?? 0) ?> hari (<?= leave_days($leave['start_date'], $leave['end_date']) ?> kalender)</span>
                    </div>
                    <div class="cuti-ledger-row">
                        <span class="label">Alasan</span>
                        <span class="value"><?= $leave['reason'] ? nl2br(esc($leave['reason'])) : '-' ?></span>
                    </div>
                    <?php if (! empty($leave['attachment_path'])) : ?>
                        <div class="cuti-ledger-row">
                            <span class="label">Lampiran</span>
                            <span class="value">
                                <a href="<?= site_url('cuti/lampiran/' . $leave['id']) ?>" target="_blank" rel="noopener"><?= esc($leave['attachment_name'] ?? 'Lihat lampiran') ?></a>
                            </span>
                        </div>
                    <?php endif; ?>
                    <div class="cuti-ledger-row">
                        <span class="label">Dicatat oleh</span>
                        <span class="value"><?= esc($leave['requester_name'] ?? '-') ?>, <?= esc(leave_date_id($leave['created_at'])) ?> <?= date('H:i', strtotime($leave['created_at'])) ?></span>
                    </div>
                    <?php if ($leave['approved_by']) : ?>
                        <div class="cuti-ledger-row">
                            <span class="label">Diproses oleh</span>
                            <span class="value">
                                <?= esc($leave['approver_name'] ?? '-') ?><?= $leave['approved_at'] ? ', ' . esc(leave_date_id($leave['approved_at'])) . ' ' . date('H:i', strtotime($leave['approved_at'])) : '' ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($leave['approval_note'])) : ?>
                        <div class="cuti-ledger-row">
                            <span class="label">Catatan keputusan</span>
                            <span class="value"><?= nl2br(esc($leave['approval_note'])) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($isSuperTeam && $leave['status'] === 'pending') : ?>
                <div class="cuti-card">
                    <div class="cuti-card-header">
                        <h2 class="cuti-card-title">Keputusan HRD</h2>
                    </div>
                    <div class="cuti-card-body">
                        <?php if ($hasWarning) : ?>
                            <div class="cuti-notice is-pending mb-3">
                                <span>Terdapat tanggal dengan benturan batas tim atau seluruh anggota off. Periksa tabel di kanan sebelum menyetujui.</span>
                            </div>
                        <?php endif; ?>
                        <form action="<?= site_url('leaves/' . $leave['id'] . '/approve') ?>" method="post" class="mb-3"
                            <?= $hasWarning ? 'onsubmit="return confirm(\'Tim ini kelebihan cuti / semua anggota off di beberapa tanggal. Tetap setujui?\');"' : '' ?>>
                            <?= csrf_field() ?>
                            <label for="hrdApproveNote" class="cuti-form-label">Catatan persetujuan (opsional)</label>
                            <input type="text" id="hrdApproveNote" name="approval_note" class="form-control mb-2" placeholder="Tambahkan catatan bila perlu">
                            <button type="submit" class="btn cuti-btn-success w-100 mb-0">Setujui pengajuan</button>
                        </form>
                        <form action="<?= site_url('leaves/' . $leave['id'] . '/reject') ?>" method="post">
                            <?= csrf_field() ?>
                            <label for="hrdRejectNote" class="cuti-form-label">Alasan penolakan (wajib)</label>
                            <input type="text" id="hrdRejectNote" name="approval_note" class="form-control mb-2" placeholder="Tulis alasan penolakan..." required>
                            <button type="submit" class="btn cuti-btn-danger-outline w-100 mb-0">Tolak pengajuan</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($canCancel) : ?>
                <div class="cuti-card">
                    <div class="cuti-card-header">
                        <h2 class="cuti-card-title">Pembatalan</h2>
                    </div>
                    <div class="cuti-card-body">
                        <form action="<?= site_url('leaves/' . $leave['id'] . '/cancel') ?>" method="post" onsubmit="return confirm('Batalkan pengajuan ini?');">
                            <?= csrf_field() ?>
                            <label for="hrdCancelNote" class="cuti-form-label">Alasan pembatalan<?= $leave['status'] === 'approved' ? ' (wajib)' : ' (opsional)' ?></label>
                            <input type="text" id="hrdCancelNote" name="cancel_note" class="form-control form-control-sm mb-2" placeholder="Alasan pembatalan" <?= $leave['status'] === 'approved' ? 'required' : '' ?>>
                            <button type="submit" class="cuti-btn-outline w-100">Batalkan pengajuan</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-7">
            <?= view('leaves/_detail_sidebar', [
                'quota'     => $quota,
                'logs'      => $logs,
                'conflicts' => $conflicts,
                'leave'     => $leave,
                'teamSize'  => $teamSize,
            ]) ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>