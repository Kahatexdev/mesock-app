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
        <div class="cuti-actions">
            <a href="<?= site_url('cuti/persetujuan') ?>" class="cuti-btn-outline">
                <i class="ni ni-mobile-button" aria-hidden="true"></i> Versi PWA
            </a>
            <a href="<?= site_url('cuti/notifikasi') ?>" class="cuti-btn-outline">
                <i class="ni ni-bell-55" aria-hidden="true"></i> Notifikasi
                <?php $unreadNotifications = (new \App\Models\LeaveNotificationModel())->unreadCount((int) auth()->id()); ?>
                <?php if ($unreadNotifications > 0) : ?>
                    <span class="cuti-stamp is-pending"><?= (int) $unreadNotifications ?> baru</span>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <?php if (empty($leaves)) : ?>
        <div class="cuti-card">
            <div class="cuti-card-body text-center py-5" style="color: var(--cuti-muted);">
                Tidak ada pengajuan cuti yang menunggu persetujuan.
            </div>
        </div>
    <?php else : ?>
        <div class="row g-3">
            <?php foreach ($leaves as $leave) : ?>
                <?php
                $effDays = (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date']));
                $reason  = trim((string) ($leave['reason'] ?? ''));
                ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="cuti-card h-100 mb-0 d-flex flex-column">
                        <div class="cuti-card-header d-flex align-items-start justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="cuti-date-block flex-shrink-0">
                                    <span class="cuti-date-day"><?= date('d', strtotime($leave['start_date'])) ?></span>
                                    <span class="cuti-date-month"><?= leave_month_short($leave['start_date']) ?></span>
                                </span>
                                <div class="min-w-0">
                                    <div class="fw-bold text-truncate" style="font-size: 0.92rem; color: var(--cuti-ink);">
                                        <?= esc($leave['fullname'] ?? '-') ?>
                                    </div>
                                    <div class="text-truncate" style="font-size: 0.75rem; color: var(--cuti-muted);">
                                        <?= esc($leave['team_name'] ?? 'Tanpa tim') ?><?= ! empty($leave['employee_nik']) ? ' &middot; ' . esc($leave['employee_nik']) : '' ?>
                                    </div>
                                </div>
                            </div>
                            <?= leave_status_badge($leave['status'], true) ?>
                        </div>

                        <div class="cuti-card-body d-flex flex-column flex-grow-1 gap-2">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <span class="cuti-type-pill">
                                    <span class="cuti-type-dot" style="background-color: <?= esc($leave['type_color'] ?? '#8392AB') ?>;"></span>
                                    <?= esc($leave['type_name'] ?? '-') ?>
                                </span>
                                <span class="fw-bold" style="font-size: 0.84rem; color: var(--cuti-ink);">
                                    <?= $effDays ?> hari efektif
                                </span>
                            </div>

                            <div class="cuti-ledger-row py-1">
                                <span class="label">Tanggal</span>
                                <span class="value"><?= esc(leave_date_range_id($leave['start_date'], $leave['end_date'])) ?></span>
                            </div>

                            <?php if ($reason !== '') : ?>
                                <div style="font-size: 0.8rem; color: var(--cuti-muted); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    <?= esc($reason) ?>
                                </div>
                            <?php endif; ?>

                            <?php if (! empty($leave['attachment_path'])) : ?>
                                <div style="font-size: 0.74rem; color: var(--cuti-ink);">
                                    <i class="ni ni-single-copy-04 me-1" aria-hidden="true"></i>Ada lampiran
                                </div>
                            <?php endif; ?>

                            <div class="mt-auto pt-2 d-flex align-items-center justify-content-between gap-2" style="border-top: 1px dashed var(--cuti-line);">
                                <span style="font-size: 0.74rem; color: var(--cuti-muted);">
                                    <?= ! empty($leave['created_at']) ? 'Diajukan ' . esc(leave_date_id($leave['created_at'])) : '' ?>
                                </span>
                                <a href="<?= site_url('persetujuan/cuti/' . $leave['id']) ?>" class="cuti-btn-ink" style="min-height: 32px; padding: 0 14px;">
                                    Tinjau
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>