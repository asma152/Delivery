/* ════════════════════════════════════════════════════════════════
   Wassili Route — Service Worker PWA
   Version : 1.0.0
   Stratégie : Cache-first pour assets statiques,
               Network-first pour pages dynamiques Laravel
   ════════════════════════════════════════════════════════════════ */

const CACHE_NAME      = 'wassili-route-v1';
const STATIC_CACHE    = 'wassili-route-static-v1';

/* Assets à mettre en cache immédiatement à l'installation */
const PRECACHE_ASSETS = [
    '/',
    '/offline.html',
];

/* Extensions d'assets statiques (images, fonts, CSS, JS compilé) */
const STATIC_EXTENSIONS = ['.woff', '.woff2', '.ttf', '.eot', '.svg', '.png', '.jpg', '.jpeg', '.webp', '.ico'];

/* ── Installation : pré-cache minimal ──────────────────────────── */
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then((cache) => {
            return cache.addAll(PRECACHE_ASSETS).catch(() => {
                /* Ne jamais bloquer l'install si un asset manque */
            });
        }).then(() => self.skipWaiting())
    );
});

/* ── Activation : supprime les vieux caches ─────────────────────── */
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) =>
            Promise.all(
                cacheNames
                    .filter((name) => name !== CACHE_NAME && name !== STATIC_CACHE)
                    .map((name) => caches.delete(name))
            )
        ).then(() => self.clients.claim())
    );
});

/* ── Fetch : stratégie hybride ──────────────────────────────────── */
self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    /* Ignorer les requêtes non-GET, les API, les requêtes cross-origin */
    if (request.method !== 'GET') return;
    if (url.origin !== self.location.origin) return;
    if (url.pathname.startsWith('/api/')) return;

    const ext = url.pathname.split('.').pop().toLowerCase();
    const isStatic = STATIC_EXTENSIONS.includes('.' + ext);

    if (isStatic) {
        /* ── Assets statiques : Cache-first ── */
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) return cached;
                return fetch(request).then((response) => {
                    if (!response || response.status !== 200) return response;
                    const clone = response.clone();
                    caches.open(STATIC_CACHE).then((cache) => cache.put(request, clone));
                    return response;
                });
            })
        );
    } else {
        /* ── Pages Laravel : Network-first, fallback offline ── */
        event.respondWith(
            fetch(request)
                .then((response) => {
                    /* Mettre en cache les pages navigables pour l'offline */
                    if (response && response.status === 200 && request.mode === 'navigate') {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
                    }
                    return response;
                })
                .catch(() => {
                    /* Offline : retourner la page depuis le cache ou la page offline */
                    return caches.match(request)
                        .then((cached) => cached || caches.match('/offline.html'));
                })
        );
    }
});

/* ── Message : forcer la mise à jour ────────────────────────────── */
self.addEventListener('message', (event) => {
    if (event.data?.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});
