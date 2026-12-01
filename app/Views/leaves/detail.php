<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php if (session()->getFlashdata('success')) : ?>
    <div class="alert alert-success text-white"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<?php
$canCancel = in_array($leave['status'], ['pending', 'approved'], true);
$hari      = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
?>

<a href="<?= site_url('leaves') ?>" class="text-sm text-secondary mb-3 d-inline-block">&larr; Kembali</a>

<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h5 class="mb-0"><?= esc($leave['fullname'] ?? '-') ?></h5>
        <p class="text-xs text-secondary mb-0"><?= esc($leave['team_name'] ?? 'Tanpa tim') ?></p>
    </div>
    <?= leave_status_badge($leave['status']) ?>
</div>

<div class="row">
    <div class="col-md-5">
        <div class="card mb-4">
            <div class="card-body text-sm">
                <p class="mb-2"><b>Jenis:</b>
                    <span class="badge" style="background-color: <?= esc($leave['type_color'] ?? '#8392AB') ?>;"><?= esc($leave['type_name'] ?? '-') ?></span>
                </p>
                <p class="mb-2"><b>Tanggal:</b>
                    <?= date('d M Y', strtotime($leave['start_date'])) ?>
                    <?= $leave['start_date'] !== $leave['end_date'] ? ' &ndash; ' . date('d M Y', strtotime($leave['end_date'])) : '' ?>
                    (<?= leave_days($leave['start_date'], $leave['end_date']) ?> hari)
                </p>
                <p class="mb-2"><b>Hari efektif:</b> <?= (int) ($leave['effective_days'] ?? 0) ?> hari</p>
                <p class="mb-2"><b>Alasan:</b> <?= $leave['reason'] ? nl2br(esc($leave['reason'])) : '-' ?></p>
                <?php if (! empty($leave['attachment_path'])) : ?>
                    <p class="mb-2"><b>Lampiran:</b>
                        <a href="<?= site_url('cuti/lampiran/' . $leave['id']) ?>" target="_blank" rel="noopener"><?= esc($leave['attachment_name'] ?? 'Lihat lampiran') ?></a>
                    </p>
                <?php endif; ?>
                <p class="mb-2"><b>Dicatat oleh:</b> <?= esc($leave['requester_name'] ?? '-') ?>, <?= date('d M Y H:i', strtotime($leave['created_at'])) ?></p>
                <?php if ($leave['approved_by']) : ?>
                    <p class="mb-2"><b>Diproses oleh:</b> <?= esc($leave['approver_name'] ?? '-') ?>
                        <?= $leave['approved_at'] ? ', ' . date('d M Y H:i', strtotime($leave['approved_at'])) : '' ?></p>
                <?php endif; ?>
                <?php if (! empty($leave['approval_note'])) : ?>
                    <p class="mb-0"><b>Catatan:</b> <?= nl2br(esc($leave['approval_note'])) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($isSuperTeam && $leave['status'] === 'pending') : ?>
            <div class="card mb-4">
                <div class="card-body">
                    <form action="<?= site_url('leaves/' . $leave['id'] . '/approve') ?>" method="post" class="mb-3"
                        <?= $hasWarning ? 'onsubmit="return confirm(\'Tim ini kelebihan cuti / semua anggota off di beberapa tanggal. Tetap setujui?\');"' : '' ?>>
                        <?= csrf_field() ?>
                        <input type="text" name="approval_note" class="form-control mb-2" placeholder="Catatan (opsional)">
                        <button type="submit" class="btn bg-gradient-success w-100 mb-0">Setujui</button>
                    </form>
                    <form action="<?= site_url('leaves/' . $leave['id'] . '/reject') ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="text" name="approval_note" class="form-control mb-2" placeholder="Alasan penolakan (wajib)" required>
                        <button type="submit" class="btn btn-outline-danger w-100 mb-0">Tolak</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($canCancel) : ?>
            <form action="<?= site_url('leaves/' . $leave['id'] . '/cancel') ?>" method="post" onsubmit="return confirm('Batalkan pengajuan ini?');">
                <?= csrf_field() ?>
                <input type="text" name="cancel_note" class="form-control form-control-sm mb-2" placeholder="Alasan pembatalan<?= $leave['status'] === 'approved' ? ' (wajib)' : '' ?>" <?= $leave['status'] === 'approved' ? 'required' : '' ?>>
                <button type="submit" class="btn btn-sm btn-outline-secondary mb-0">Batalkan</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($isSuperTeam && ! empty($conflicts)) : ?>
        <div class="col-md-7">
            <div class="card mb-4">
                <div class="card-header pb-0">
                    <h6 class="mb-0">Kondisi Tim di Tanggal Ini</h6>
                    <p class="text-xs text-secondary mb-0">
                        <?= esc($leave['team_name'] ?? 'Tanpa tim') ?> &middot; <?= $teamSize ?> anggota aktif
                        <?= $leave['max_leave_per_day'] !== null ? ' &middot; batas cuti bersamaan ' . (int) $leave['max_leave_per_day'] : '' ?>
                    </p>
                </div>
                <div class="card-body px-0 pb-2">
                    <div class="table-responsive">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th class="text-xs text-secondary text-uppercase">Tanggal</th>
                                    <th class="text-xs text-secondary text-uppercase">Cuti di tim (termasuk ini)</th>
                                    <th class="text-xs text-secondary text-uppercase">Yang sudah cuti</th>
                                    <th class="text-xs text-secondary text-uppercase">Semua tim</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($conflicts as $c) :
                                    $rowStyle = ($c['over_limit'] || $c['all_off'])
                                        ? 'background-color: rgba(245,54,92,.10);'
                                        : ($c['team_off'] > 0 ? 'background-color: rgba(251,99,64,.10);' : '');
                                    $ts = strtotime($c['date']);
                                ?>
                                    <tr style="<?= $rowStyle ?>">
                                        <td class="text-sm text-nowrap"><?= $hari[(int) date('w', $ts)] ?>, <?= date('d M', $ts) ?></td>
                                        <td class="text-sm">
                                            <b><?= $c['team_total'] ?></b><?= $teamSize ? ' / ' . $teamSize : '' ?>
                                            <?php if ($c['over_limit']) : ?><span class="badge bg-gradient-danger">Melebihi batas</span><?php endif; ?>
                                            <?php if ($c['all_off']) : ?><span class="badge bg-gradient-danger">Semua anggota off</span><?php endif; ?>
                                        </td>
                                        <td class="text-xs"><?= $c['team_names'] ? esc(implode(', ', $c['team_names'])) : '-' ?></td>
                                        <td class="text-sm"><?= $c['total_off'] ?> orang</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-xs text-secondary px-3 mt-2 mb-0">Merah: melebihi batas / semua anggota tim off. Oranye: sudah ada rekan satu tim yang cuti.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>