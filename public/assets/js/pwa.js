(function () {
    'use strict';

    var offlineBanner = document.getElementById('offline-banner');

    function updateConnectivity() {
        if (!offlineBanner) {
            return;
        }

        offlineBanner.classList.toggle('d-none', navigator.onLine);
    }

    window.addEventListener('online', updateConnectivity);
    window.addEventListener('offline', updateConnectivity);
    updateConnectivity();

    var deferredPrompt = null;
    var installButton = document.getElementById('install-app');
    var installStatus = document.getElementById('pwa-install-status');
    var iosHint = document.getElementById('pwa-ios-hint');

    function isStandalone() {
        return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) ||
            window.navigator.standalone === true;
    }

    function isIos() {
        return /iphone|ipad|ipod/i.test(window.navigator.userAgent || '');
    }

    function updateInstallUi() {
        if (!installStatus && !installButton) {
            return;
        }

        if (isStandalone()) {
            if (installButton) {
                installButton.classList.add('d-none');
            }
            if (iosHint) {
                iosHint.classList.add('d-none');
            }
            if (installStatus) {
                installStatus.textContent = 'Aplikasi sudah terpasang di perangkat ini.';
            }
            return;
        }

        if (deferredPrompt) {
            if (installButton) {
                installButton.classList.remove('d-none');
            }
            if (iosHint) {
                iosHint.classList.add('d-none');
            }
            if (installStatus) {
                installStatus.textContent = 'Siap dipasang di layar utama untuk akses cepat.';
            }
            return;
        }

        if (isIos()) {
            if (iosHint) {
                iosHint.classList.remove('d-none');
            }
            if (installStatus) {
                installStatus.textContent = 'Pasang melalui menu Safari di iPhone atau iPad.';
            }
            return;
        }

        if (installStatus) {
            installStatus.textContent = 'Gunakan menu browser ("Tambahkan ke layar utama") bila tombol pasang belum muncul.';
        }
    }

    updateInstallUi();

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredPrompt = event;
        updateInstallUi();
    });

    if (installButton) {
        installButton.addEventListener('click', function () {
            if (!deferredPrompt) {
                return;
            }

            deferredPrompt.prompt();

            deferredPrompt.userChoice.finally(function () {
                deferredPrompt = null;
                updateInstallUi();
            });
        });
    }

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        updateInstallUi();
    });

    // Cegah double-submit pada jaringan lambat
    document.querySelectorAll('form[data-submit-once]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('button[type="submit"]');
            if (!btn || btn.disabled) {
                return;
            }

            btn.disabled = true;
            if (btn.getAttribute('data-loading-label')) {
                btn.textContent = btn.getAttribute('data-loading-label');
            }
        });
    });

    var swUrl = document.body ? document.body.getAttribute('data-sw-url') : null;
    var swScope = document.body ? document.body.getAttribute('data-sw-scope') : null;

    if ('serviceWorker' in navigator && swUrl) {
        window.addEventListener('load', function () {
            var scope = null;

            if (swScope) {
                try {
                    scope = new URL(swScope, window.location.origin).pathname.replace(/\/$/, '');
                } catch (error) {
                    scope = null;
                }
            }

            navigator.serviceWorker.register(swUrl, scope ? { scope: scope } : undefined).then(function (registration) {
                var refreshButton = document.getElementById('pwa-refresh');

                function showRefresh(worker) {
                    if (!refreshButton || !worker) {
                        return;
                    }

                    refreshButton.classList.remove('d-none');
                    refreshButton.onclick = function () {
                        worker.postMessage('SKIP_WAITING');
                        refreshButton.classList.add('d-none');
                    };
                }

                if (registration.waiting && navigator.serviceWorker.controller) {
                    showRefresh(registration.waiting);
                }

                registration.addEventListener('updatefound', function () {
                    var worker = registration.installing;

                    if (!worker) {
                        return;
                    }

                    worker.addEventListener('statechange', function () {
                        if (worker.state === 'installed' && navigator.serviceWorker.controller) {
                            showRefresh(worker);
                        }
                    });
                });
            }).catch(function () {});
        });

        var reloading = false;

        navigator.serviceWorker.addEventListener('controllerchange', function () {
            if (reloading) {
                return;
            }

            reloading = true;
            window.location.reload();
        });
    }
})();
