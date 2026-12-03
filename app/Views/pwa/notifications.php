<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<div class="pwa-section-title">
    Notifikasi
    <?php if (! empty($items)) : ?>
        <form action="<?= site_url('cuti/notifikasi/baca-semua') ?>" method="post" class="mb-0" data-submit-once>
            <?= csrf_field() ?>
            <button type="submit" class="pwa-link-button" data-loading-label="Memproses...">Tandai semua dibaca</button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($items)) : ?>
    <div class="pwa-empty">Belum ada notifikasi. Pembaruan status cuti akan muncul di sini.</div>
<?php else : ?>
    <div class="pwa-list">
        <?php foreach ($items as $item) : ?>
            <div class="pwa-list-item <?= (int) $item['is_read'] ? '' : 'is-unread' ?>">
                <span class="pwa-list-main">
                    <span class="pwa-list-title">
                        <?= esc($item['title']) ?>
                        <?php if (! (int) $item['is_read']) : ?>
                            <span class="pwa-new">Baru</span>
                        <?php endif; ?>
                    </span>
                    <span class="pwa-list-meta"><?= esc($item['message']) ?></span>
                    <span class="pwa-list-meta"><?= esc(leave_date_id($item['created_at'])) ?> <?= date('H:i', strtotime($item['created_at'])) ?></span>

                    <div class="pwa-notif-actions">
                        <?php if (! empty($item['leave_request_id'])) : ?>
                            <?php
                            $user      = auth()->user();
                            $isStaff   = $user !== null && $user->inGroup('staff');
                            $notifType = (string) ($item['type'] ?? '');
                            $detailUrl = ($isStaff && $notifType === 'submitted')
                                ? site_url('cuti/persetujuan/' . (int) $item['leave_request_id'])
                                : site_url('cuti/riwayat/' . (int) $item['leave_request_id']);
                            ?>
                            <a href="<?= $detailUrl ?>" class="pwa-link-button">Lihat detail</a>
                        <?php endif; ?>
                        <?php if (! (int) $item['is_read']) : ?>
                            <form action="<?= site_url('cuti/notifikasi/' . $item['id'] . '/baca') ?>" method="post" class="mb-0" data-submit-once>
                                <?= csrf_field() ?>
                                <button type="submit" class="pwa-link-button" data-loading-label="Menyimpan...">Tandai dibaca</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>