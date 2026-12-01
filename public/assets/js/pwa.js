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
})();