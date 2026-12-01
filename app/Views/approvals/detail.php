<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$actionLabels = [
    'submitted' => 'Diajukan',
    'approved'  => 'Disetujui',
    'rejected'  => 'Ditolak',
    'cancelled' => 'Dibatalkan',
];
?>

<?php if (session()->getFlashdata('success')) : ?>
    <div class="alert alert-success text-white"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')) : ?>
    <div class="alert alert-danger text-white"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<a href="<?= site_url('persetujuan/cuti') ?>" class="text-sm text-secondary d-inline-block mb-3">&larr; Kembali</a>

<div class="row">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header pb-0 d-flex justify-content-between align-items-start">
                <div>
                    <h6 class="mb-1"><?= esc($leave['fullname'] ?? '-') ?></h6>
                    <p class="text-xs text-secondary mb-0"><?= esc($leave['team_name'] ?? 'Tanpa tim') ?></p>
                </div>
                <?= leave_status_badge($leave['status']) ?>
            </div>
            <div class="card-body text-sm">
                <p class="mb-2"><b>Jenis:</b>
                    <span class="badge" style="background-color: <?= esc($leave['type_color'] ?? '#8392AB') ?>;"><?= esc($leave['type_name'] ?? '-') ?></span>
                </p>
                <p class="mb-2"><b>Tanggal:</b>
                    <?= date('d M Y', strtotime($leave['start_date'])) ?>
                    <?= $leave['start_date'] !== $leave['end_date'] ? ' &ndash; ' . date('d M Y', strtotime($leave['end_date'])) : '' ?>
                </p>
                <p class="mb-2"><b>Hari efektif:</b> <?= (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date'])) ?> hari</p>
                <p class="mb-2"><b>Alasan:</b> <?= $leave['reason'] ? nl2br(esc($leave['reason'])) : '-' ?></p>
                <p class="mb-2"><b>Diajukan oleh:</b> <?= esc($leave['requester_name'] ?? '-') ?>, <?= date('d M Y H:i', strtotime($leave['created_at'])) ?></p>
                <?php if (! empty($leave['attachment_path'])) : ?>
                    <p class="mb-0"><b>Lampiran:</b>
                        <a href="<?= site_url('cuti/lampiran/' . $leave['id']) ?>" target="_blank" rel="noopener"><?= esc($leave['attachment_name'] ?? 'Lihat lampiran') ?></a>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($leave['status'] === 'pending') : ?>
            <div class="card mb-4">
                <div class="card-body">
                    <form action="<?= site_url('persetujuan/cuti/' . $leave['id'] . '/setujui') ?>" method="post" class="mb-3">
                        <?= csrf_field() ?>
                        <input type="text" name="approval_note" class="form-control mb-2" placeholder="Catatan (opsional)">
                        <button type="submit" class="btn bg-gradient-success w-100 mb-0">Setujui</button>
                    </form>

                    <form action="<?= site_url('persetujuan/cuti/' . $leave['id'] . '/tolak') ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="text" name="approval_note" class="form-control mb-2" placeholder="Alasan penolakan (wajib)" required>
                        <button type="submit" class="btn btn-outline-danger w-100 mb-0">Tolak</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header pb-0">
                <h6 class="mb-0">Kuota Tahun <?= (int) $quota['year'] ?></h6>
            </div>
            <div class="card-body text-sm">
                <p class="mb-2"><b>Total:</b> <?= (int) $quota['total'] ?> hari</p>
                <p class="mb-2"><b>Terpakai:</b> <?= (int) $quota['used'] ?> hari</p>
                <p class="mb-2"><b>Menunggu:</b> <?= (int) $quota['pending'] ?> hari</p>
                <p class="mb-0"><b>Sisa:</b> <?= (int) $quota['remaining'] ?> hari</p>
            </div>
        </div>

        <div class="card">
            <div class="card-header pb-0">
                <h6 class="mb-0">Riwayat Proses</h6>
            </div>
            <div class="card-body text-sm">
                <?php if (empty($logs)) : ?>
                    <p class="text-secondary mb-0">Belum ada catatan proses.</p>
                <?php else : ?>
                    <?php foreach ($logs as $log) : ?>
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                            <div>
                                <b><?= esc($actionLabels[$log['action']] ?? $log['action']) ?></b>
                                <div class="text-xs text-secondary"><?= esc($log['actor_name'] ?? 'Sistem') ?></div>
                            </div>
                            <span class="text-xs text-secondary text-nowrap"><?= date('d M Y H:i', strtotime($log['created_at'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>