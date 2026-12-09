<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'App') ?> | ProjectTrack</title>

    <link rel="apple-touch-icon" sizes="76x76" href="<?= base_url('assets/img/apple-icon.png') ?>">
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/favicon.png') ?>">
    <!--     Fonts and icons     -->
    <link href="<?= base_url('assets/css/open_sans_family.css') ?>" rel="stylesheet" />
    <!-- Nucleo Icons -->
    <link href="<?= base_url('assets/css/nucleo-icons.css') ?>" rel=" stylesheet" />
    <link href="<?= base_url('assets/css/nucleo-svg.css') ?>" rel=" stylesheet" />

    <!-- Font Awesome Icons -->
    <script src="<?= base_url('assets/fa/js/fontawesome.min.js') ?>"></script>
    <link href="<?= base_url('assets/fa/css/all.min.css') ?>" rel=" stylesheet" />

    <link href="<?= base_url('assets/css/nucleo-svg.css') ?>" rel=" stylesheet" />
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
    <link id="pagestyle" href="<?= base_url('assets/css/soft-ui-dashboard.css?v=1.0.7') ?>" rel="stylesheet" />
    <!-- Nepcha Analytics (nepcha.com) -->
    <!-- Nepcha is a easy-to-use web analytics. No cookies and fully compliant with GDPR, CCPA and PECR. -->
    <script src="<?= base_url('assets/js/jquery/jquery-3.7.1.min.js') ?>" crossorigin="anonymous"></script>
    <link href="<?= base_url('assets/css/dataTables.dataTables.css') ?>" rel="stylesheet">
    <script src="<?= base_url('assets/js/dataTables.min.js') ?>"></script>


    <link href="<?= base_url('assets/css/select2.min.css') ?>" rel="stylesheet" />
    <link href="<?= base_url('assets/node_modules/sweetalert2/dist/sweetalert2.min.css') ?>" rel="stylesheet">
    <!-- Select2 CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">

    <!-- kalender -->
    <link rel="stylesheet" href="<?= base_url('assets/calendar/fonts/icomoon/style.css') ?>">

    <link href='<?= base_url('assets/calendar/fullcalendar/packages/core/main.css') ?>' rel='stylesheet' />
    <link href='<?= base_url('assets/calendar/fullcalendar/packages/daygrid/main.css') ?>' rel='stylesheet' />
    <style>
        .comment-body img {
            max-width: 100%;
            height: auto;
            border-radius: 4px;
            margin: 4px 0;
        }

        .comment-body table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0;
        }

        @media (max-width: 1199.98px) {
            body.g-sidenav-pinned #sidenav-main {
                transform: translateX(0) !important;
                z-index: 1040;
            }

            .mobile-backdrop {
                display: none;
                position: fixed;
                inset: 0;
                background: rgba(0, 0, 0, .35);
                z-index: 1030;
            }

            body.g-sidenav-pinned .mobile-backdrop {
                display: block;
            }
        }

        .comment-body table td,
        .comment-body table th {
            border: 1px solid #dee2e6;
            padding: 4px 8px;
            font-size: .8rem;
        }

        .comment-body p {
            margin-bottom: .5rem;
        }

        .comment-body p:last-child {
            margin-bottom: 0;
        }

        .comment-body,
        .comment-body * {
            color: #344767 !important;
        }
    </style>
    <?= $this->renderSection('styles') ?>
</head>

<body class="g-sidenav-show bg-gray-100">
    <div class="mobile-backdrop" id="mobileBackdrop"></div>
    <!-- SIDEBAR -->
    <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl my-3 fixed-start ms-3 bg-gradient-dark" id="sidenav-main">
        <div class="sidenav-header position-relative">
            <button type="button" id="mobileMenuClose" class="btn btn-link text-white p-0 mb-0 d-xl-none position-absolute end-0 top-0 m-3" aria-label="Tutup menu">
                <i class="fa fa-times"></i>
            </button>
            <a class="navbar-brand m-0" href="<?= base_url('dashboard') ?>">
                <span class="ms-1 font-weight-bold text-white">ProjectTrack</span>
            </a>
        </div>
        <hr class="horizontal light mt-0 mb-2">
        <div class="collapse navbar-collapse w-auto" id="sidenav-collapse-main">
            <ul class="navbar-nav">

                <?php
                $menu = [
                    ['url' => 'dashboard', 'icon' => 'ni-tv-2',       'label' => 'Dashboard'],
                    ['url' => 'projects',  'icon' => 'ni-folder-17',  'label' => 'Semua Project'],
                    ['url' => 'tasks',     'icon' => 'ni-check-bold', 'label' => 'Checklist Pekerjaan'],
                    ['url' => 'meetings',  'icon' => 'ni-align-left-2', 'label' => 'Notulensi Meeting'], // baru
                ];

                if (is_super_team()) {
                    $menu[] = ['url' => 'planning',      'icon' => 'ni-calendar-grid-58',  'label' => 'Deadline & Planning'];
                    $menu[] = ['url' => 'evidence',      'icon' => 'ni-image',             'label' => 'Bukti Pekerjaan'];
                    $menu[] = ['url' => 'master',        'icon' => 'ni-settings-gear-65',  'label' => 'Konfigurasi Sistem'];
                    $menu[] = ['url' => 'users',         'icon' => 'ni-single-02',         'label' => 'User & Akses'];
                    $menu[] = ['url' => 'activity-logs', 'icon' => 'ni-book-bookmark',     'label' => 'Audit Sistem'];
                    $menu[] = ['url' => 'leaves', 'icon' => 'ni-air-baloon', 'label' => 'Cuti & Izin'];
                }

                if (auth()->user() !== null && auth()->user()->inGroup('staff')) {
                    $menu[] = ['url' => 'persetujuan/cuti', 'icon' => 'ni-check-bold', 'label' => 'Persetujuan Cuti'];
                }

                if (is_super_team() || (auth()->loggedIn() && auth()->user()?->inGroup('staff'))) {
                    $menu[] = ['url' => 'audit-mc/admin', 'icon' => 'ni-bullet-list-67', 'label' => 'Audit Knitting (MC)'];
                }

                $currentPath = trim(current_url(true)->getPath(), '/');
                ?>

                <?php foreach ($menu as $item) : ?>
                    <?php $isActive = str_starts_with($currentPath, $item['url']); ?>
                    <li class="nav-item">
                        <a class="nav-link text-white <?= $isActive ? 'active bg-gradient-primary' : '' ?>" href="<?= base_url($item['url']) ?>">
                            <div class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
                                <i class="ni <?= esc($item['icon']) ?> text-dark text-sm opacity-10"></i>
                            </div>
                            <span class="nav-link-text ms-1"><?= esc($item['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>

            </ul>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content position-relative border-radius-lg">

        <!-- TOPBAR -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur">
            <div class="container-fluid py-1 px-3">
                <div class="d-flex align-items-center">
                    <button type="button" id="mobileMenuBtn" class="btn btn-link text-body p-0 mb-0 me-3 d-xl-none" aria-label="Buka menu">
                        <i class="fa fa-bars fa-lg"></i>
                    </button>
                    <nav aria-label="breadcrumb">
                        <h6 class="font-weight-bolder mb-0"><?= esc($title ?? 'Dashboard') ?></h6>
                    </nav>
                </div>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <ul class="navbar-nav justify-content-end">
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link text-body font-weight-bold px-0" data-bs-toggle="dropdown">
                                <i class="fa fa-user me-sm-1"></i>
                                <span class="d-sm-inline d-none"><?= esc(auth()->user()->username ?? auth()->user()->email ?? 'User') ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end px-2 py-3">
                                <li>
                                    <a class="dropdown-item border-radius-md" href="<?= base_url('logout') ?>">Logout</a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
        <!-- /TOPBAR -->
        <div class="container-fluid py-4">
            <?php if (session()->getFlashdata('error')) : ?>
                <div class="alert alert-danger text-white"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>
            <?= $this->renderSection('content') ?>
        </div>

    </main>

    <script src="<?= base_url('assets/js/core/popper.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/core/bootstrap.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/plugins/perfect-scrollbar.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/soft-ui-dashboard.min.js') ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var body = document.body;
            var cls = 'g-sidenav-pinned';

            function closeMenu() {
                body.classList.remove(cls);
            }

            document.getElementById('mobileMenuBtn').addEventListener('click', function() {
                body.classList.toggle(cls);
            });
            document.getElementById('mobileMenuClose').addEventListener('click', closeMenu);
            document.getElementById('mobileBackdrop').addEventListener('click', closeMenu);

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') closeMenu();
            });

            // kalau layar dilebarin ke desktop pas menu masih kebuka, reset
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 1200) closeMenu();
            });
        });
    </script>
    <?= $this->renderSection('scripts') ?>
</body>

</html>