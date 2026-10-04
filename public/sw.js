/**
 * Money Record — service worker.
 *
 * Strategy
 *   - App shell (CSS/JS/icons/manifest): cache-first, refreshed in background.
 *   - Navigations (HTML): network-first with an offline fallback, so a user on a
 *     flaky connection still gets the app instead of the browser's error page.
 *   - API/JSON: never cached — financial data must never be served stale.
 */

const VERSION = 'v3.0.0';
const SHELL_CACHE = `mr-shell-${VERSION}`;
const PAGE_CACHE = `mr-pages-${VERSION}`;

const SHELL_ASSETS = [
    '/',
    '/login',
    '/css/app.css',
    '/css/layout.css',
    '/css/chat.css',
    '/js/app.js',
    '/js/ai-chat.js',
    '/logo/logo1.png',
    '/logo/logo-192.png',
    '/logo/logo-512.png',
    '/manifest.json',
];

const OFFLINE_PAGE = '/offline';

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const cache = await caches.open(SHELL_CACHE);
        // Individually, so one 404 cannot fail the whole install.
        await Promise.allSettled(
            SHELL_ASSETS.map((url) => cache.add(new Request(url, { cache: 'reload' })))
        );
        await self.skipWaiting();
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        const current = [SHELL_CACHE, PAGE_CACHE];

        await Promise.all(
            keys.filter((k) => !current.includes(k)).map((k) => caches.delete(k))
        );

        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Never cache data endpoints — stale money data is worse than an error.
    if (url.pathname.startsWith('/api/') || request.headers.get('Accept')?.includes('application/json')) {
        return;
    }

    // HTML: network-first, fall back to cache, then to the offline page.
    if (request.mode === 'navigate') {
        event.respondWith((async () => {
            try {
                const fresh = await fetch(request);
                const cache = await caches.open(PAGE_CACHE);
                cache.put(request, fresh.clone());
                return fresh;
            } catch (_) {
                const cached = await caches.match(request);
                if (cached) return cached;

                const shell = await caches.match('/');
                if (shell) return shell;

                return new Response(
                    '<!doctype html><meta charset="utf-8">' +
                    '<title>Offline</title>' +
                    '<body style="font-family:system-ui;padding:40px;text-align:center">' +
                    '<h1>Kamu sedang offline</h1>' +
                    '<p>Hubungkan koneksi internet lalu muat ulang halaman.</p></body>',
                    { headers: { 'Content-Type': 'text/html; charset=utf-8' }, status: 503 }
                );
            }
        })());

        return;
    }

    // Static assets: cache-first, refresh in the background.
    event.respondWith((async () => {
        const cached = await caches.match(request);

        const network = fetch(request)
            .then(async (response) => {
                if (response.ok && response.type === 'basic') {
                    const cache = await caches.open(SHELL_CACHE);
                    cache.put(request, response.clone());
                }
                return response;
            })
            .catch(() => cached);

        return cached || network;
    })());
});

self.addEventListener('message', (event) => {
    if (event.data === 'skipWaiting') self.skipWaiting();
});
