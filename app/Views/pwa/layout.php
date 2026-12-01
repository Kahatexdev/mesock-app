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

    <meta name="theme-color" content="#cb0c9f">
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
<body class="pwa-app">

<div id="offline-banner" class="pwa-offline d-none">
    Kamu sedang offline. Sambungkan internet untuk melanjutkan.
</div>

<main class="pwa-shell">
    <header class="pwa-header">
        <a class="pwa-brand" href="<?= site_url('cuti') ?>">ME Socks Cuti</a>
        <span class="pwa-user"><?= esc($employee['name'] ?? (auth()->user()->username ?? '')) ?></span>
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
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        const scope = new URL('<?= site_url('cuti') ?>').pathname.replace(/\/$/, '');
        navigator.serviceWorker.register('<?= base_url('sw.js') ?>', { scope }).catch(() => {});
    });
}
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>