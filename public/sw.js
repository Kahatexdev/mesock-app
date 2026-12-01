const STATIC_CACHE = 'cuti-static-v1';
const OFFLINE_URL = '/offline.html';

const PRECACHE = [
    OFFLINE_URL,
    '/assets/css/bootstrap.min.css',
    '/assets/css/soft-ui-dashboard.min.css',
    '/assets/css/open_sans_family.css',
    '/assets/css/nucleo-icons.css',
    '/assets/css/pwa.css',
    '/assets/js/pwa.js',
    '/assets/img/pwa/icon.svg',
];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE)));
});

self.addEventListener('message', (event) => {
    if (event.data === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((key) => key !== STATIC_CACHE).map((key) => caches.delete(key)))
        )
    );

    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    // Jangan pernah cache halaman terautentikasi.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => {
                const cached = await caches.match(OFFLINE_URL);

                return cached || new Response('Offline', {
                    status: 503,
                    headers: { 'Content-Type': 'text/plain' },
                });
            })
        );

        return;
    }

    // Cache aset statis saja.
    if (url.pathname.startsWith('/assets/')) {
        event.respondWith(
            caches.match(request).then((cached) => {
                const network = fetch(request)
                    .then((response) => {
                        const copy = response.clone();

                        caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));

                        return response;
                    })
                    .catch(() => cached);

                return cached || network;
            })
        );
    }
});