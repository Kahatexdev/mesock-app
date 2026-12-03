<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php $leaves = $leaves ?? []; ?>

<div class="pwa-section-title">
    Persetujuan cuti (<?= count($leaves) ?>)
    <a href="<?= site_url('persetujuan/cuti') ?>">Versi desktop</a>
</div>

<?php if (empty($leaves)) : ?>
    <div class="pwa-empty">
        Tidak ada pengajuan cuti yang menunggu persetujuan.
    </div>
<?php else : ?>
    <?php foreach ($leaves as $leave) : ?>
        <?php
        $effDays = (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date']));
        $reason  = trim((string) ($leave['reason'] ?? ''));
        ?>
        <div class="pwa-card">
            <div class="pwa-detail-head mb-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="pwa-date-block flex-shrink-0" style="width: 48px;">
                        <span class="pwa-date-day"><?= date('d', strtotime($leave['start_date'])) ?></span>
                        <span class="pwa-date-month"><?= leave_month_short($leave['start_date']) ?></span>
                    </span>
                    <div class="min-w-0">
                        <div class="pwa-list-title text-truncate" style="font-size: 14px;">
                            <?= esc($leave['fullname'] ?? '-') ?>
                        </div>
                        <div class="pwa-list-meta text-truncate">
                            <?= esc($leave['team_name'] ?? 'Tanpa tim') ?><?= ! empty($leave['employee_nik']) ? ' &middot; ' . esc($leave['employee_nik']) : '' ?>
                        </div>
                    </div>
                </div>
                <?= leave_status_badge($leave['status']) ?>
            </div>

            <div class="pwa-approval-meta">
                <span class="pwa-type-pill">
                    <span class="pwa-type-dot" style="background-color: <?= esc($leave['type_color'] ?? '#8392AB') ?>;"></span>
                    <?= esc($leave['type_name'] ?? '-') ?>
                </span>
                <span class="pwa-muted"><?= esc(leave_date_range_id($leave['start_date'], $leave['end_date'])) ?></span>
                <strong style="font-size: 12px; color: var(--pwa-ink);"><?= $effDays ?> hari efektif</strong>
            </div>

            <?php if ($reason !== '') : ?>
                <p class="pwa-list-meta mb-2"><?= esc(mb_strimwidth($reason, 0, 120, '...')) ?></p>
            <?php endif; ?>

            <?php if (! empty($leave['attachment_path'])) : ?>
                <p class="pwa-list-meta mb-2" style="color: var(--pwa-ink);">
                    <i class="ni ni-single-copy-04 me-1" aria-hidden="true"></i>Ada lampiran
                </p>
            <?php endif; ?>

            <div class="d-flex align-items-center justify-content-between gap-2 pt-2" style="border-top: 1px dashed var(--pwa-line);">
                <span class="pwa-muted" style="font-size: 11px;">
                    <?= ! empty($leave['created_at']) ? 'Diajukan ' . esc(leave_date_id($leave['created_at'])) : '' ?>
                </span>
                <a href="<?= site_url('cuti/persetujuan/' . (int) $leave['id']) ?>" class="btn pwa-btn-primary" style="min-height: 38px; padding: 6px 14px; font-size: 13px;">
                    Tinjau
                </a>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?= $this->endSection() ?>
