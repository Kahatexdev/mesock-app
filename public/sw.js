const STATIC_CACHE = 'cuti-static-v2';
const BASE_URL = new URL('./', self.location).href;
const OFFLINE_URL = new URL('./offline.html', self.location).href;

const PRECACHE = [
    OFFLINE_URL,
    new URL('./assets/css/bootstrap.min.css', self.location).href,
    new URL('./assets/css/soft-ui-dashboard.min.css', self.location).href,
    new URL('./assets/css/open_sans_family.css', self.location).href,
    new URL('./assets/css/nucleo-icons.css', self.location).href,
    new URL('./assets/css/pwa.css', self.location).href,
    new URL('./assets/js/pwa.js', self.location).href,
    new URL('./assets/img/pwa/icon.svg', self.location).href,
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

    // Path relatif terhadap folder tempat sw.js berada (mendukung subdirektori).
    const basePath = new URL(BASE_URL).pathname;
    const relativePath = url.pathname.startsWith(basePath)
        ? url.pathname.slice(basePath.length)
        : url.pathname.replace(/^\//, '');

    // Cache aset statis saja.
    if (relativePath.startsWith('assets/')) {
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