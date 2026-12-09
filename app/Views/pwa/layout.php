<?php
$path    = trim(current_url(true)->getPath(), '/');
$isHome  = $path === 'cuti' || $path === 'cuti/';
$isForm  = str_starts_with($path, 'cuti/ajukan');
$isHist  = str_starts_with($path, 'cuti/riwayat');
$isAppr  = str_starts_with($path, 'cuti/persetujuan');
$isMe    = str_starts_with($path, 'cuti/profil');
$isNotif = str_starts_with($path, 'cuti/notifikasi');
$isStaff = auth()->loggedIn() && auth()->user()?->inGroup('staff');
$pendingApprovals = $isStaff ? (new \App\Models\LeaveRequestModel())->countPending() : 0;
$vapidPublicKey   = auth()->loggedIn() ? trim((string) (config('Cuti')->vapidPublicKey ?? '')) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc($title ?? 'Cuti') ?> | ME Socks Cuti</title>

    <meta name="theme-color" content="#14213D">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Cuti">

    <link rel="manifest" href="<?= base_url('manifest.webmanifest') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/img/pwa/icon-192.png') ?>">
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/pwa/icon-192.png') ?>">

    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/nucleo-icons.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/pwa.css') ?>">
    <?= $this->renderSection('styles') ?>
</head>
<body class="pwa-app"
    data-sw-url="<?= base_url('sw.js') ?>?v=<?= @filemtime(FCPATH . 'sw.js') ?: '1' ?>"
    data-sw-scope="<?= rtrim(site_url('cuti'), '/') ?>"
    <?php if (auth()->loggedIn() && $vapidPublicKey !== '') : ?>
        data-vapid-key="<?= esc($vapidPublicKey) ?>"
        data-push-subscribe="<?= esc(site_url('cuti/push/subscribe')) ?>"
        data-push-unsubscribe="<?= esc(site_url('cuti/push/unsubscribe')) ?>"
        data-csrf-header="<?= esc(config('Security')->headerName) ?>"
        data-csrf-hash="<?= esc(csrf_hash()) ?>"
    <?php endif; ?>>

<div id="offline-banner" class="pwa-offline d-none" role="status" aria-live="polite">
    Kamu sedang offline. Sambungkan internet untuk melanjutkan.
</div>

<main class="pwa-shell">
    <button type="button" id="pwa-refresh" class="pwa-update d-none">Versi baru tersedia. Muat ulang.</button>

    <header class="pwa-header">
        <a class="pwa-brand" href="<?= site_url('cuti') ?>">
            <span class="pwa-brand-mark">ME Socks</span>
            <span class="pwa-brand-sub">Cuti</span>
        </a>
        <span class="pwa-user">
            <?php if (auth()->loggedIn()) : ?>
                <?php $unreadNotifications = (new \App\Models\LeaveNotificationModel())->unreadCount((int) auth()->id()); ?>
                <a class="pwa-notif-link <?= $isNotif ? 'is-active' : '' ?>" href="<?= site_url('cuti/notifikasi') ?>" aria-label="Notifikasi<?= $unreadNotifications > 0 ? ' (' . (int) $unreadNotifications . ' belum dibaca)' : '' ?>">
                    <i class="ni ni-bell-55" aria-hidden="true"></i>
                    <?php if ($unreadNotifications > 0) : ?><span class="pwa-notif-count"><?= (int) $unreadNotifications ?></span><?php endif; ?>
                </a>
            <?php endif; ?>
            <span class="pwa-user-name"><?= esc($employee['name'] ?? (auth()->user()->username ?? '')) ?></span>
        </span>
    </header>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success pwa-alert" role="status" aria-live="polite"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger pwa-alert" role="alert" aria-live="polite"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <?php if (auth()->loggedIn() && $vapidPublicKey !== '' && ($isHome || $isAppr)) : ?>
        <div id="pwa-push-banner" class="pwa-card d-none" role="region" aria-label="Notifikasi HP">
            <div class="d-flex align-items-start justify-content-between gap-2">
                <div>
                    <strong class="d-block">Aktifkan notifikasi di HP</strong>
                    <p class="pwa-muted mb-2">Terima pemberitahuan langsung saat pengajuan cuti dibuat atau diproses.</p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button type="button" id="pwa-push-banner-enable" class="btn btn-sm pwa-btn-primary">Aktifkan</button>
                <button type="button" id="pwa-push-banner-dismiss" class="btn btn-sm btn-outline-secondary">Nanti</button>
            </div>
        </div>
    <?php endif; ?>

    <?= $this->renderSection('content') ?>
</main>

<nav class="pwa-bottom-nav <?= $isStaff ? 'has-staff' : '' ?>" aria-label="Navigasi utama">
    <a class="pwa-nav-link <?= $isHome ? 'active' : '' ?>" href="<?= site_url('cuti') ?>" <?= $isHome ? 'aria-current="page"' : '' ?>>
        <i class="ni ni-tv-2" aria-hidden="true"></i>
        <span>Beranda</span>
    </a>
    <a class="pwa-nav-link <?= $isForm ? 'active' : '' ?>" href="<?= site_url('cuti/ajukan') ?>" <?= $isForm ? 'aria-current="page"' : '' ?>>
        <i class="ni ni-fat-add" aria-hidden="true"></i>
        <span>Ajukan</span>
    </a>
    <a class="pwa-nav-link <?= $isHist ? 'active' : '' ?>" href="<?= site_url('cuti/riwayat') ?>" <?= $isHist ? 'aria-current="page"' : '' ?>>
        <i class="ni ni-bullet-list-67" aria-hidden="true"></i>
        <span>Riwayat</span>
    </a>
    <?php if ($isStaff) : ?>
        <a class="pwa-nav-link <?= $isAppr ? 'active' : '' ?>" href="<?= site_url('cuti/persetujuan') ?>" <?= $isAppr ? 'aria-current="page"' : '' ?>>
            <i class="ni ni-check-bold" aria-hidden="true"></i>
            <?php if ($pendingApprovals > 0) : ?>
                <span class="pwa-nav-badge"><?= (int) $pendingApprovals ?></span>
            <?php endif; ?>
            <span>Setujui</span>
        </a>
    <?php endif; ?>
    <a class="pwa-nav-link <?= $isMe ? 'active' : '' ?>" href="<?= site_url('cuti/profil') ?>" <?= $isMe ? 'aria-current="page"' : '' ?>>
        <i class="ni ni-single-02" aria-hidden="true"></i>
        <span>Profil</span>
    </a>
</nav>

<script src="<?= base_url('assets/js/pwa.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/pwa.js') ?: '1' ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>