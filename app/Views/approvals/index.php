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

    <div class="cuti-page-head">
        <div>
            <h1 class="cuti-page-title">Persetujuan Cuti</h1>
            <p class="cuti-page-sub"><?= count($leaves) ?> pengajuan menunggu keputusan staff.</p>
        </div>
        <a href="<?= site_url('cuti/notifikasi') ?>" class="cuti-btn-outline">
            <i class="ni ni-bell-55" aria-hidden="true"></i> Notifikasi
            <?php $unreadNotifications = (new \App\Models\LeaveNotificationModel())->unreadCount((int) auth()->id()); ?>
            <?php if ($unreadNotifications > 0) : ?>
                <span class="cuti-stamp is-pending"><?= (int) $unreadNotifications ?> baru</span>
            <?php endif; ?>
        </a>
    </div>

    <div class="cuti-card">
        <div class="table-responsive">
            <table class="table cuti-table">
                <thead>
                    <tr>
                        <th style="width: 64px;">Mulai</th>
                        <th>Karyawan</th>
                        <th>Jenis</th>
                        <th>Rentang tanggal</th>
                        <th>Hari efektif</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($leaves)) : ?>
                        <tr>
                            <td colspan="7" class="text-center py-4" style="color: var(--cuti-muted);">
                                Tidak ada pengajuan cuti yang menunggu persetujuan.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($leaves as $leave) : ?>
                            <tr>
                                <td>
                                    <span class="cuti-date-block">
                                        <span class="cuti-date-day"><?= date('d', strtotime($leave['start_date'])) ?></span>
                                        <span class="cuti-date-month"><?= leave_month_short($leave['start_date']) ?></span>
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-bold"><?= esc($leave['fullname'] ?? '-') ?></div>
                                    <div style="font-size: 0.75rem; color: var(--cuti-muted);">
                                        <?= esc($leave['team_name'] ?? 'Tanpa tim') ?><?= ! empty($leave['employee_nik']) ? ' &middot; ' . esc($leave['employee_nik']) : '' ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="cuti-type-pill">
                                        <span class="cuti-type-dot" style="background-color: <?= esc($leave['type_color'] ?? '#8392AB') ?>;"></span>
                                        <?= esc($leave['type_name'] ?? '-') ?>
                                    </span>
                                </td>
                                <td class="text-nowrap"><?= esc(leave_date_range_id($leave['start_date'], $leave['end_date'])) ?></td>
                                <td class="fw-bold"><?= (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date'])) ?> hari</td>
                                <td><?= leave_status_badge($leave['status'], true) ?></td>
                                <td class="text-end">
                                    <a href="<?= site_url('persetujuan/cuti/' . $leave['id']) ?>" class="cuti-btn-ink" style="min-height: 32px; padding: 0 12px;">Tinjau</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>