/**
 * DrawGuess PWA Service Worker
 * Enhanced caching strategy with automatic updates.
 */

const CACHE_VERSION = 'v20261217-2';
const CACHE_NAME = 'draw-guess-' + CACHE_VERSION;

const STATIC_ASSETS = [
    './'
];

// 1. Install - Pre-cache critical assets
self.addEventListener('install', event => {
    self.skipWaiting(); // Force the waiting service worker to become the active service worker
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => {
            return cache.addAll(STATIC_ASSETS);
        })
    );
});

// 2. Activate - Cleanup old caches
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys => {
            return Promise.all(
                keys.map(key => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            );
        }).then(() => {
            return self.clients.claim(); // Take control of all pages immediately
        })
    );
});

self.addEventListener('message', event => {
    if (!event.data || event.data.type !== 'PURGE_PWA_ICONS') {
        return;
    }

    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(
                keys.map(key =>
                    caches.open(key).then(cache =>
                        cache.keys().then(requests =>
                            Promise.all(
                                requests
                                    .filter(req => req.url.includes('/assets/pwa/') || req.url.includes('/favicon.ico') || req.url.includes('manifest'))
                                    .map(req => cache.delete(req))
                            )
                        )
                    )
                )
            )
        )
    );
});

// 3. Fetch Strategy: Network First for PHP/API, Stale-While-Revalidate for Assets
self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);

    // Only handle GET requests and http/https protocols
    if (event.request.method !== 'GET' || !url.protocol.startsWith('http')) {
        return;
    }

    // Never intercept third-party CDN/font/external requests from the Service Worker
    if (url.origin !== self.location.origin) {
        return;
    }

    // NETWORK ONLY: API, Admin calls, and Web App Manifests (must never serve stale icons/metadata)
    if (
        url.pathname.includes('/api/') ||
        url.pathname.includes('/admin') ||
        url.pathname.endsWith('.webmanifest') ||
        url.pathname.endsWith('/manifest.json')
    ) {
        return;
    }

    // NETWORK FIRST: PWA app icons & favicon.ico so newly uploaded icons take effect immediately
    if (url.pathname.includes('/assets/pwa/') || url.pathname.endsWith('/favicon.ico')) {
        event.respondWith(
            fetch(event.request, { cache: 'no-cache' })
                .then(networkResponse => {
                    if (networkResponse && networkResponse.status === 200) {
                        const copy = networkResponse.clone();
                        caches.open(CACHE_NAME).then(cache => cache.put(event.request, copy));
                    }
                    return networkResponse;
                })
                .catch(() => caches.match(event.request))
        );
        return;
    }

    // NETWORK FIRST: Navigation / HTML pages (always fresh)
    if (event.request.mode === 'navigate' || url.pathname.endsWith('/')) {
        event.respondWith(
            fetch(event.request)
                .catch(() => caches.match(event.request))
        );
        return;
    }

    // STALE-WHILE-REVALIDATE: CSS, JS, Images
    // Note: Since we use PHP versioning (filemtime), the URL will change when the file updates.
    // This naturally bypasses the cache for updated files.
    event.respondWith(
        caches.open(CACHE_NAME).then(cache => {
            return cache.match(event.request).then(response => {
                const fetchPromise = fetch(event.request)
                    .then(networkResponse => {
                        if (networkResponse && networkResponse.status === 200 && networkResponse.type === 'basic') {
                            cache.put(event.request, networkResponse.clone());
                        }
                        return networkResponse;
                    })
                    .catch(() => response || (typeof Response.error === 'function' ? Response.error() : new Response('', { status: 504, statusText: 'Offline' })));
                return response || fetchPromise;
            });
        })
    );
});
