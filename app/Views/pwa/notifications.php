<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h6 mb-0">Notifikasi</h1>
    <?php if (! empty($items)) : ?>
        <form action="<?= site_url('cuti/notifikasi/baca-semua') ?>" method="post" class="mb-0">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm pwa-muted p-0 border-0 bg-transparent">Tandai semua dibaca</button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($items)) : ?>
    <div class="pwa-card">
        <div class="pwa-empty">Belum ada notifikasi.</div>
    </div>
<?php else : ?>
    <div class="pwa-list">
        <?php foreach ($items as $item) : ?>
            <div class="pwa-card pwa-list-item">
                <span class="pwa-list-main">
                    <span class="pwa-list-title">
                        <?= esc($item['title']) ?>
                        <?php if (! (int) $item['is_read']) : ?>
                            <span class="badge bg-gradient-primary">Baru</span>
                        <?php endif; ?>
                    </span>
                    <span class="pwa-list-meta"><?= esc($item['message']) ?></span>
                    <span class="pwa-list-meta"><?= date('d M Y H:i', strtotime($item['created_at'])) ?></span>
                </span>
                <?php if (! (int) $item['is_read']) : ?>
                    <div class="pwa-list-side">
                        <form action="<?= site_url('cuti/notifikasi/' . $item['id'] . '/baca') ?>" method="post" class="mb-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm pwa-muted p-0 border-0 bg-transparent">Tandai dibaca</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>