<?php $errors = session()->getFlashdata('errors'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Masuk Cuti | ME Socks</title>

    <meta name="theme-color" content="#14213D">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="<?= base_url('manifest.webmanifest') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/img/pwa/icon-192.png') ?>">
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/pwa/icon-192.png') ?>">

    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/nucleo-icons.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/pwa.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/pwa.css') ?: '1' ?>">
</head>
<body class="pwa-app pwa-login-body" data-sw-url="<?= base_url('sw.js') ?>?v=<?= @filemtime(FCPATH . 'sw.js') ?: '1' ?>" data-sw-scope="<?= rtrim(site_url('cuti'), '/') ?>">

<div id="offline-banner" class="pwa-offline d-none" role="status" aria-live="polite">
    Kamu sedang offline. Sambungkan internet untuk masuk.
</div>

<main class="pwa-login-wrap">
    <div class="pwa-login-card">
        <div class="pwa-login-brand">ME Socks <span>Cuti</span></div>
        <p class="pwa-login-sub">Masukkan NIK dan tanggal lahir sesuai data HRIS. Akun Anda akan aktif otomatis saat pertama kali masuk.</p>

        <?php if (session()->getFlashdata('error')) : ?>
            <div class="alert alert-danger" role="alert" aria-live="polite"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <?php if (! empty($errors)) : ?>
            <div class="alert alert-danger" role="alert" aria-live="polite">
                <ul class="mb-0 ps-3">
                    <?php foreach ((array) $errors as $error) : ?>
                        <li><?= esc($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="<?= site_url('cuti/masuk') ?>" method="post" class="pwa-form" data-submit-once>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label" for="nik">NIK</label>
                <input type="text" name="nik" id="nik" class="form-control" placeholder="Contoh: KH-24074" value="<?= esc(old('nik') ?? '') ?>" autocomplete="username" required autofocus>
            </div>

            <div class="mb-3">
                <label class="form-label" for="birth_date">Tanggal Lahir</label>
                <input type="date" name="birth_date" id="birth_date" class="form-control" value="<?= esc(old('birth_date') ?? '') ?>" autocomplete="bday" required>
            </div>

            <button type="submit" class="btn btn-primary w-100 pwa-btn-primary" data-loading-label="Memeriksa data...">Masuk</button>
        </form>

        <p class="pwa-login-help">NIK atau tanggal lahir tidak cocok dengan data HRIS? Hubungi HRD.</p>
        <p class="text-center mb-0"><a href="<?= site_url('login') ?>" class="pwa-login-admin-link">Masuk sebagai Admin / Staff</a></p>
    </div>
</main>

<script src="<?= base_url('assets/js/pwa.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/pwa.js') ?: '1' ?>"></script>
</body>
</html>