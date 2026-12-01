<?php
$path    = trim(current_url(true)->getPath(), '/');
$isHome  = $path === 'cuti' || $path === 'cuti/';
$isForm  = str_starts_with($path, 'cuti/ajukan');
$isHist  = str_starts_with($path, 'cuti/riwayat');
$isMe    = str_starts_with($path, 'cuti/profil');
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
    <link rel="apple-touch-icon" href="<?= base_url('assets/img/favicon.png') ?>">
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/favicon.png') ?>">

    <link rel="stylesheet" href="<?= base_url('assets/css/open_sans_family.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/soft-ui-dashboard.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/nucleo-icons.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/pwa.css') ?>">
    <?= $this->renderSection('styles') ?>
</head>
<body class="pwa-app" data-sw-url="<?= base_url('sw.js') ?>" data-sw-scope="<?= rtrim(site_url('cuti'), '/') ?>">

<div id="offline-banner" class="pwa-offline d-none">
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
                <a class="pwa-notif-link" href="<?= site_url('cuti/notifikasi') ?>" aria-label="Notifikasi">
                    <i class="ni ni-bell-55"></i>
                    <?php if ($unreadNotifications > 0) : ?><span class="badge bg-gradient-primary"><?= (int) $unreadNotifications ?></span><?php endif; ?>
                </a>
            <?php endif; ?>
            <span class="pwa-user-name"><?= esc($employee['name'] ?? (auth()->user()->username ?? '')) ?></span>
        </span>
    </header>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success text-white pwa-alert"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger text-white pwa-alert"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <?= $this->renderSection('content') ?>
</main>

<nav class="pwa-bottom-nav" aria-label="Navigasi utama">
    <a class="pwa-nav-link <?= $isHome ? 'active' : '' ?>" href="<?= site_url('cuti') ?>" <?= $isHome ? 'aria-current="page"' : '' ?>>
        <i class="ni ni-tv-2"></i>
        <span>Beranda</span>
    </a>
    <a class="pwa-nav-link <?= $isForm ? 'active' : '' ?>" href="<?= site_url('cuti/ajukan') ?>" <?= $isForm ? 'aria-current="page"' : '' ?>>
        <i class="ni ni-fat-add"></i>
        <span>Ajukan</span>
    </a>
    <a class="pwa-nav-link <?= $isHist ? 'active' : '' ?>" href="<?= site_url('cuti/riwayat') ?>" <?= $isHist ? 'aria-current="page"' : '' ?>>
        <i class="ni ni-bullet-list-67"></i>
        <span>Riwayat</span>
    </a>
    <a class="pwa-nav-link <?= $isMe ? 'active' : '' ?>" href="<?= site_url('cuti/profil') ?>" <?= $isMe ? 'aria-current="page"' : '' ?>>
        <i class="ni ni-single-02"></i>
        <span>Profil</span>
    </a>
</nav>

<script src="<?= base_url('assets/js/pwa.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>