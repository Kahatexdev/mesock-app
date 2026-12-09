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
            }).catch(function () {
                setPushUi('unsupported', 'Service worker gagal dimuat. Pastikan akses lewat HTTPS.');
            });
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

    // Web Push (VAPID)
    var bodyEl = document.body;
    var vapidKey = bodyEl ? bodyEl.getAttribute('data-vapid-key') : null;
    var subscribeUrl = bodyEl ? bodyEl.getAttribute('data-push-subscribe') : null;
    var unsubscribeUrl = bodyEl ? bodyEl.getAttribute('data-push-unsubscribe') : null;
    var csrfHeader = bodyEl ? bodyEl.getAttribute('data-csrf-header') : 'X-CSRF-TOKEN';
    var csrfHash = bodyEl ? bodyEl.getAttribute('data-csrf-hash') : '';

    var pushStatusEl = document.getElementById('pwa-push-status');
    var pushToggleBtn = document.getElementById('pwa-push-toggle');
    var pushBanner = document.getElementById('pwa-push-banner');
    var pushBannerEnable = document.getElementById('pwa-push-banner-enable');
    var pushBannerDismiss = document.getElementById('pwa-push-banner-dismiss');
    var DISMISS_KEY = 'pwa_push_banner_dismissed';

    function urlBase64ToUint8Array(base64String) {
        var padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        var base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        var raw = window.atob(base64);
        var output = new Uint8Array(raw.length);

        for (var i = 0; i < raw.length; i++) {
            output[i] = raw.charCodeAt(i);
        }

        return output;
    }

    function postPush(url, payload) {
        var headers = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
        if (csrfHeader && csrfHash) {
            headers[csrfHeader] = csrfHash;
        }

        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: headers,
            body: JSON.stringify(payload),
        }).then(function (res) {
            return res.json().catch(function () {
                return { ok: false };
            }).then(function (data) {
                if (data && data.csrfHash) {
                    csrfHash = data.csrfHash;
                }
                if (!res.ok || !data || !data.ok) {
                    throw new Error((data && data.message) || 'Permintaan notifikasi gagal.');
                }

                return data;
            });
        });
    }

    function setPushUi(state, message) {
        if (pushStatusEl) {
            pushStatusEl.textContent = message;
        }

        if (pushToggleBtn) {
            if (state === 'subscribed') {
                pushToggleBtn.textContent = 'Nonaktifkan notifikasi HP';
                pushToggleBtn.classList.remove('pwa-btn-primary', 'd-none');
                pushToggleBtn.classList.add('btn-outline-danger');
                pushToggleBtn.disabled = false;
            } else if (state === 'unsubscribed') {
                pushToggleBtn.textContent = 'Aktifkan notifikasi HP';
                pushToggleBtn.classList.remove('btn-outline-danger', 'd-none');
                pushToggleBtn.classList.add('pwa-btn-primary');
                pushToggleBtn.disabled = false;
            } else {
                pushToggleBtn.classList.add('d-none');
            }
        }

        if (pushBanner) {
            var dismissed = false;
            try {
                dismissed = window.localStorage.getItem(DISMISS_KEY) === '1';
            } catch (err) {
                dismissed = false;
            }

            var showBanner = state === 'unsubscribed' && !dismissed && window.Notification && Notification.permission !== 'denied';
            pushBanner.classList.toggle('d-none', !showBanner);
        }
    }

    function subscribePush(registration) {
        if (pushToggleBtn) {
            pushToggleBtn.disabled = true;
        }
        if (pushBannerEnable) {
            pushBannerEnable.disabled = true;
        }

        return Notification.requestPermission().then(function (permission) {
            if (permission !== 'granted') {
                setPushUi('blocked', 'Izin notifikasi ditolak. Aktifkan lewat pengaturan browser bila perlu.');
                return;
            }

            return registration.pushManager.getSubscription().then(function (existing) {
                if (existing) {
                    return existing;
                }

                return registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(vapidKey),
                });
            }).then(function (subscription) {
                var json = subscription.toJSON();
                var encodings = window.PushManager && PushManager.supportedContentEncodings
                    ? PushManager.supportedContentEncodings
                    : ['aes128gcm'];

                return postPush(subscribeUrl, {
                    endpoint: json.endpoint,
                    keys: json.keys || {},
                    contentEncoding: encodings[0] || 'aes128gcm',
                }).then(function () {
                    setPushUi('subscribed', 'Notifikasi HP aktif di perangkat ini.');
                });
            });
        }).catch(function () {
            setPushUi('unsubscribed', 'Gagal mengaktifkan notifikasi HP. Coba lagi.');
        }).finally(function () {
            if (pushBannerEnable) {
                pushBannerEnable.disabled = false;
            }
        });
    }

    function unsubscribePush(registration) {
        if (pushToggleBtn) {
            pushToggleBtn.disabled = true;
        }

        return registration.pushManager.getSubscription().then(function (subscription) {
            if (!subscription) {
                setPushUi('unsubscribed', 'Notifikasi HP belum diaktifkan di perangkat ini.');
                return;
            }

            var endpoint = subscription.endpoint;

            return subscription.unsubscribe().then(function () {
                return postPush(unsubscribeUrl, { endpoint: endpoint });
            }).then(function () {
                setPushUi('unsubscribed', 'Notifikasi HP dinonaktifkan di perangkat ini.');
            });
        }).catch(function () {
            setPushUi('subscribed', 'Gagal menonaktifkan notifikasi HP.');
        });
    }

    function initWebPush() {
        if (!vapidKey || !subscribeUrl || !unsubscribeUrl) {
            if (pushStatusEl) {
                pushStatusEl.textContent = 'Notifikasi HP belum dikonfigurasi di server.';
            }
            return;
        }

        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            if (isIos() && !isStandalone()) {
                setPushUi('unsupported', 'Di iPhone/iPad, pasang aplikasi ke Layar Utama dulu untuk mengaktifkan notifikasi HP.');
            } else {
                setPushUi('unsupported', 'Browser ini tidak mendukung notifikasi push.');
            }
            return;
        }

        if (isIos() && !isStandalone()) {
            setPushUi('unsupported', 'Di iPhone/iPad, pasang aplikasi ke Layar Utama dulu untuk mengaktifkan notifikasi HP.');
            return;
        }

        if (Notification.permission === 'denied') {
            setPushUi('blocked', 'Izin notifikasi diblokir di pengaturan browser perangkat ini.');
            return;
        }

        navigator.serviceWorker.ready.then(function (registration) {
            return registration.pushManager.getSubscription().then(function (subscription) {
                if (subscription) {
                    setPushUi('subscribed', 'Notifikasi HP aktif di perangkat ini.');
                } else {
                    setPushUi('unsubscribed', 'Notifikasi HP belum diaktifkan di perangkat ini.');
                }

                if (pushToggleBtn) {
                    pushToggleBtn.onclick = function () {
                        registration.pushManager.getSubscription().then(function (current) {
                            if (current) {
                                unsubscribePush(registration);
                            } else {
                                subscribePush(registration);
                            }
                        });
                    };
                }

                if (pushBannerEnable) {
                    pushBannerEnable.onclick = function () {
                        subscribePush(registration);
                    };
                }

                if (pushBannerDismiss && pushBanner) {
                    pushBannerDismiss.onclick = function () {
                        try {
                            window.localStorage.setItem(DISMISS_KEY, '1');
                        } catch (err) {}
                        pushBanner.classList.add('d-none');
                    };
                }
            });
        }).catch(function () {
            setPushUi('unsupported', 'Service worker belum siap untuk notifikasi.');
        });
    }

    initWebPush();
})();
