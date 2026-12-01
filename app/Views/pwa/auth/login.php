<?php $errors = session()->getFlashdata('errors'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Masuk Cuti | ME Socks</title>

    <meta name="theme-color" content="#cb0c9f">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="<?= base_url('manifest.webmanifest') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/img/favicon.png') ?>">
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/favicon.png') ?>">

    <link rel="stylesheet" href="<?= base_url('assets/css/open_sans_family.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/soft-ui-dashboard.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/nucleo-icons.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/pwa.css') ?>">
</head>
<body class="pwa-app pwa-login-body">

<main class="pwa-login-wrap">
    <div class="pwa-login-card">
        <div class="pwa-login-brand">ME Socks Cuti</div>
        <p class="pwa-login-sub">Masuk dengan NIK dan tanggal lahir.</p>

        <?php if (session()->getFlashdata('error')) : ?>
            <div class="alert alert-danger text-white"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <?php if (! empty($errors)) : ?>
            <div class="alert alert-danger text-white">
                <ul class="mb-0 ps-3">
                    <?php foreach ((array) $errors as $error) : ?>
                        <li><?= esc($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="<?= site_url('cuti/masuk') ?>" method="post" class="pwa-form">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label" for="nik">NIK</label>
                <input type="text" name="nik" id="nik" class="form-control" value="<?= esc(old('nik') ?? '') ?>" autocomplete="username" required autofocus>
            </div>

            <div class="mb-3">
                <label class="form-label" for="birth_date">Tanggal Lahir</label>
                <input type="date" name="birth_date" id="birth_date" class="form-control" value="<?= esc(old('birth_date') ?? '') ?>" autocomplete="bday" required>
            </div>

            <button type="submit" class="btn btn-primary w-100 pwa-btn-primary">Masuk</button>
        </form>

        <p class="pwa-login-help">Butuh bantuan? Hubungi HRD.</p>
        <p class="text-center mb-0"><a href="<?= site_url('login') ?>" class="text-xs text-secondary">Login admin</a></p>
    </div>
</main>

<script src="<?= base_url('assets/js/pwa.js') ?>"></script>
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        const scope = new URL('<?= site_url('cuti') ?>').pathname.replace(/\/$/, '');
        navigator.serviceWorker.register('<?= base_url('sw.js') ?>', { scope }).catch(() => {});
    });
}
</script>
</body>
</html>