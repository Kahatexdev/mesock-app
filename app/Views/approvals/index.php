<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php if (session()->getFlashdata('success')) : ?>
    <div class="alert alert-success text-white"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')) : ?>
    <div class="alert alert-danger text-white"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h6 class="mb-0">Persetujuan Cuti</h6>
        <p class="text-xs text-secondary mb-0">Pengajuan yang menunggu keputusan staff.</p>
    </div>
    <a href="<?= site_url('cuti/notifikasi') ?>" class="btn btn-sm btn-outline-secondary mb-0">
        <i class="ni ni-bell-55 me-1"></i> Notifikasi
        <?php $unreadNotifications = (new \App\Models\LeaveNotificationModel())->unreadCount((int) auth()->id()); ?>
        <?php if ($unreadNotifications > 0) : ?><span class="badge bg-gradient-primary"><?= (int) $unreadNotifications ?></span><?php endif; ?>
    </a>
</div>

<div class="card">
    <div class="card-body px-0 pt-0 pb-2">
        <div class="table-responsive p-0">
            <table class="table align-items-center mb-0">
                <thead>
                    <tr>
                        <th class="text-xs text-secondary text-uppercase">Karyawan</th>
                        <th class="text-xs text-secondary text-uppercase">Tim</th>
                        <th class="text-xs text-secondary text-uppercase">Jenis</th>
                        <th class="text-xs text-secondary text-uppercase">Tanggal</th>
                        <th class="text-xs text-secondary text-uppercase">Hari Efektif</th>
                        <th class="text-xs text-secondary text-uppercase">Status</th>
                        <th class="text-xs text-secondary text-uppercase text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($leaves)) : ?>
                        <tr>
                            <td colspan="99" class="text-center text-secondary py-4">Tidak ada pengajuan yang menunggu.</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($leaves as $leave) : ?>
                        <tr>
                            <td class="text-sm"><?= esc($leave['fullname'] ?? '-') ?></td>
                            <td class="text-sm"><?= esc($leave['team_name'] ?? '-') ?></td>
                            <td class="text-sm">
                                <span class="badge" style="background-color: <?= esc($leave['type_color'] ?? '#8392AB') ?>;"><?= esc($leave['type_name'] ?? '-') ?></span>
                            </td>
                            <td class="text-sm text-nowrap">
                                <?= date('d M Y', strtotime($leave['start_date'])) ?>
                                <?= $leave['start_date'] !== $leave['end_date'] ? ' &ndash; ' . date('d M Y', strtotime($leave['end_date'])) : '' ?>
                            </td>
                            <td class="text-sm"><?= (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date'])) ?> hari</td>
                            <td class="text-sm"><?= leave_status_badge($leave['status']) ?></td>
                            <td class="text-end">
                                <a href="<?= site_url('persetujuan/cuti/' . $leave['id']) ?>" class="btn btn-sm btn-outline-primary mb-0">Tinjau</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>