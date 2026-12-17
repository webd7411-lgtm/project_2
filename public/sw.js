/* Ali Cut Peace — Lightweight PWA Service Worker (Network-First, CSRF-Safe) */
const CACHE_NAME = 'acp-pwa-v1';
const STATIC_ASSETS = [
    '/manifest.json',
    '/icons/icon-192.png',
    '/icons/icon-512.png'
];

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE_NAME).then(function (cache) {
            return cache.addAll(STATIC_ASSETS).catch(function () {});
        })
    );
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(
                keys.filter(function (k) { return k !== CACHE_NAME; }).map(function (k) { return caches.delete(k); })
            );
        })
    );
    self.clients.claim();
});

self.addEventListener('fetch', function (event) {
    var req = event.request;
    // Never intercept non-GET requests (POST/PUT/DELETE forms, CSRF, API writes)
    if (req.method !== 'GET') return;

    var url = new URL(req.url);
    // Only handle same-origin requests
    if (url.origin !== self.location.origin) return;

    // Static assets: cache-first with network fallback
    if (url.pathname.startsWith('/icons/') || url.pathname === '/manifest.json') {
        event.respondWith(
            caches.match(req).then(function (cached) {
                return cached || fetch(req);
            })
        );
        return;
    }

    // Dynamic pages & assets: network-first (always fresh Laravel data)
    event.respondWith(
        fetch(req).catch(function () {
            return caches.match(req);
        })
    );
});
