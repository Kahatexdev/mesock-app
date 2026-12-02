<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/cuti-admin.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="cuti-admin">
    <?php if (session()->getFlashdata('success')) : ?>
        <div class="cuti-notice is-success" role="status"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="cuti-notice is-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <a href="<?= site_url('persetujuan/cuti') ?>" class="cuti-back-link">&larr; Kembali ke antrean persetujuan</a>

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
                        <span class="value"><?= (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date'])) ?> hari (<?= leave_days($leave['start_date'], $leave['end_date']) ?> kalender)</span>
                    </div>
                    <div class="cuti-ledger-row">
                        <span class="label">Alasan</span>
                        <span class="value"><?= $leave['reason'] ? nl2br(esc($leave['reason'])) : '-' ?></span>
                    </div>
                    <div class="cuti-ledger-row">
                        <span class="label">Diajukan oleh</span>
                        <span class="value"><?= esc($leave['requester_name'] ?? '-') ?>, <?= esc(leave_date_id($leave['created_at'])) ?> <?= date('H:i', strtotime($leave['created_at'])) ?></span>
                    </div>
                    <?php if (! empty($leave['attachment_path'])) : ?>
                        <div class="cuti-ledger-row">
                            <span class="label">Lampiran</span>
                            <span class="value">
                                <a href="<?= site_url('cuti/lampiran/' . $leave['id']) ?>" target="_blank" rel="noopener"><?= esc($leave['attachment_name'] ?? 'Lihat lampiran') ?></a>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($leave['status'] === 'pending') : ?>
                <div class="cuti-card">
                    <div class="cuti-card-header">
                        <h2 class="cuti-card-title">Keputusan Staff</h2>
                    </div>
                    <div class="cuti-card-body">
                        <?php if (! empty($hasWarning)) : ?>
                            <div class="cuti-notice is-pending mb-3">
                                <span>Terdapat tanggal yang melewati batas cuti tim atau seluruh anggota off. Periksa tabel kondisi tim sebelum menyetujui.</span>
                            </div>
                        <?php endif; ?>
                        <form action="<?= site_url('persetujuan/cuti/' . $leave['id'] . '/setujui') ?>" method="post" class="mb-3"
                            <?= ! empty($hasWarning) ? 'onsubmit="return confirm(\'Tim ini kelebihan cuti / semua anggota off di beberapa tanggal. Tetap setujui?\');"' : '' ?>>
                            <?= csrf_field() ?>
                            <label for="spvApproveNote" class="cuti-form-label">Catatan persetujuan (opsional)</label>
                            <input type="text" id="spvApproveNote" name="approval_note" class="form-control mb-2" placeholder="Tambahkan catatan bila perlu">
                            <button type="submit" class="btn cuti-btn-success w-100 mb-0">Setujui pengajuan</button>
                        </form>

                        <form action="<?= site_url('persetujuan/cuti/' . $leave['id'] . '/tolak') ?>" method="post">
                            <?= csrf_field() ?>
                            <label for="spvRejectNote" class="cuti-form-label">Alasan penolakan (wajib)</label>
                            <input type="text" id="spvRejectNote" name="approval_note" class="form-control mb-2" placeholder="Tulis alasan penolakan..." required>
                            <button type="submit" class="btn cuti-btn-danger-outline w-100 mb-0">Tolak pengajuan</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-7">
            <?= view('leaves/_detail_sidebar', [
                'quota'     => $quota,
                'logs'      => $logs,
                'conflicts' => $conflicts ?? [],
                'leave'     => $leave,
                'teamSize'  => $teamSize ?? 0,
            ]) ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>