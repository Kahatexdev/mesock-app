<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<div class="pwa-hero">
    <h1>Halo, <?= esc($employee['name']) ?></h1>
    <p><?= esc($employee['team_name'] ?? 'Tanpa tim') ?> &middot; NIK <?= esc($employee['nik'] ?? '-') ?></p>
</div>

<div class="pwa-quota-grid">
    <div class="pwa-quota-card primary">
        <span class="label">Sisa Cuti <?= (int) $quota['year'] ?></span>
        <span class="value"><?= (int) $quota['remaining'] ?> <small>hari</small></span>
    </div>
    <div class="pwa-quota-card">
        <span class="label">Terpakai</span>
        <span class="value"><?= (int) $quota['used'] ?> <small>hari</small></span>
    </div>
    <div class="pwa-quota-card">
        <span class="label">Kuota</span>
        <span class="value"><?= (int) $quota['total'] ?> <small>hari</small></span>
    </div>
    <div class="pwa-quota-card">
        <span class="label">Menunggu</span>
        <span class="value"><?= (int) $quota['pending'] ?> <small>hari</small></span>
    </div>
</div>

<a class="pwa-cta mb-3" href="<?= site_url('cuti/ajukan') ?>">+ Ajukan Cuti</a>

<div class="pwa-card">
    <h2>Pengajuan Terakhir</h2>

    <?php if (empty($recent)) : ?>
        <div class="pwa-empty">Belum ada pengajuan cuti.</div>
    <?php else : ?>
        <div class="pwa-list">
            <?php foreach ($recent as $leave) : ?>
                <a class="pwa-list-item" href="<?= site_url('cuti/riwayat/' . $leave['id']) ?>">
                    <span class="pwa-list-main">
                        <span class="pwa-list-title"><?= esc($leave['type_name'] ?? 'Cuti') ?></span>
                        <span class="pwa-list-meta">
                            <?= date('d M Y', strtotime($leave['start_date'])) ?>
                            <?= $leave['start_date'] !== $leave['end_date'] ? ' &ndash; ' . date('d M Y', strtotime($leave['end_date'])) : '' ?>
                            &middot; <?= (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date'])) ?> hari efektif
                        </span>
                    </span>
                    <span class="pwa-list-side"><?= leave_status_badge($leave['status']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="text-center mt-3">
        <a href="<?= site_url('cuti/riwayat') ?>" class="pwa-muted">Lihat semua riwayat</a>
    </div>
</div>

<?= $this->endSection() ?>