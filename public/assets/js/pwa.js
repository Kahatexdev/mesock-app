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

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredPrompt = event;

        if (installButton) {
            installButton.classList.remove('d-none');
        }
    });

    if (installButton) {
        installButton.addEventListener('click', function () {
            if (!deferredPrompt) {
                return;
            }

            deferredPrompt.prompt();

            deferredPrompt.userChoice.finally(function () {
                deferredPrompt = null;
                installButton.classList.add('d-none');
            });
        });
    }

    window.addEventListener('appinstalled', function () {
        if (installButton) {
            installButton.classList.add('d-none');
        }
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