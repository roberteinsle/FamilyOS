// FamilyOS service worker: keeps the home page and the module pages usable
// offline. Pages in OFFLINE_PAGES: network first, the last copy as fallback. Built assets and
// icons: cache first (build files carry a hash, icons a ?v= from App\Support\Brand). The API is never cached;
// profile pictures are kept with the pages until sign-out; offline changes wait in IndexedDB (resources/js/offline-queue.js).
const VERSION = 'v10';
// Signed-in pages kept for offline use (home and the module pages).
const OFFLINE_PAGES = ['/', '/tasks', '/recipes', '/shopping'];
// Recipes someone opened stay readable in a kitchen without signal.
const RECIPE_PAGE = /^\/recipes\/[0-9a-f-]{36}$/;
const PAGES = `pages-${VERSION}`;
const STATIC = `static-${VERSION}`;

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        for (const key of await caches.keys()) {
            if (key !== PAGES && key !== STATIC) {
                await caches.delete(key);
            }
        }
        await self.clients.claim();
    })());
});

self.addEventListener('message', (event) => {
    // Sent on sign-out: nothing of the family stays on the device.
    if (event.data === 'clear') {
        event.waitUntil(caches.delete(PAGES));
    }
    // Sent after changes reached the server: keep the offline copies current. The shopping
    // list changes often and only its own page and the home page card show it.
    if (event.data === 'refresh' || event.data === 'refresh-shopping') {
        const pages = event.data === 'refresh' ? OFFLINE_PAGES : ['/', '/shopping'];
        event.waitUntil(Promise.all(pages.map((path) => offlinePage(new Request(path, { credentials: 'same-origin' })).catch(() => {}))));
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        if (OFFLINE_PAGES.includes(url.pathname) || RECIPE_PAGE.test(url.pathname)) {
            event.respondWith(offlinePage(request));
        }
        return;
    }

    if (/^\/family\/members\/[^/]+\/avatar$/.test(url.pathname)) {
        event.respondWith(avatar(request));
        return;
    }

    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || url.pathname === '/manifest.webmanifest' || url.pathname === '/favicon.svg' || url.pathname === '/favicon.ico') {
        event.respondWith(cacheFirst(request));
    }
});

async function offlinePage(request) {
    const url = new URL(request.url);
    const path = url.pathname;
    // Searched, filtered or sorted lists are not kept: the offline copy is always the full page.
    const keep = url.search === '';
    const cache = await caches.open(PAGES);
    try {
        const response = await fetch(request);
        if (response.headers.get('X-Signed-Out')) {
            // The guest landing page (HomeController::SIGNED_OUT_HEADER): nobody is signed in on
            // this device any more, so no signed-in page may be served from the cache.
            await caches.delete(PAGES);
        } else if (response.ok && !response.redirected && keep) {
            await cache.put(path, response.clone());
        } else if (response.redirected || response.type === 'opaqueredirect') {
            // Signed out (guests on / go to the landing page in their language) or no family:
            // a redirect cannot carry a readable header here, so forget all signed-in copies.
            await caches.delete(PAGES);
        } else if (response.status === 404) {
            await cache.delete(path); // Deleted recipe.
        }
        return response;
    } catch (error) {
        const cached = await cache.match(path);
        if (cached) {
            return cached;
        }
        throw error;
    }
}

// Profile pictures: the URL changes with every new picture (?v=), so the copy never gets
// stale. Kept with the signed-in pages, so signing out removes them too.
async function avatar(request) {
    const cache = await caches.open(PAGES);
    const cached = await cache.match(request);
    if (cached) {
        return cached;
    }
    const response = await fetch(request);
    if (response.ok && !response.redirected) {
        await cache.delete(request, { ignoreSearch: true });
        await cache.put(request, response.clone());
    }
    return response;
}

async function cacheFirst(request) {
    const cache = await caches.open(STATIC);
    const cached = await cache.match(request);
    if (cached) {
        return cached;
    }
    const response = await fetch(request);
    if (response.ok) {
        await cache.put(request, response.clone());
    }
    return response;
}

// Web Push: the server sends {title, body, url, tag} (App\Services\Push\PushMessage).
self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch {
        data = { body: event.data?.text() };
    }
    event.waitUntil(self.registration.showNotification(data.title || 'FamilyOS', {
        body: data.body || '',
        tag: data.tag || undefined,
        icon: '/icons/icon-192.png',
        badge: '/icons/icon-192.png',
        data: { url: data.url || '/' },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = new URL(event.notification.data?.url || '/', self.location.origin);
    if (target.origin !== self.location.origin) {
        return; // Only ever open the app itself.
    }
    event.waitUntil((async () => {
        for (const client of await self.clients.matchAll({ type: 'window', includeUncontrolled: true })) {
            if (new URL(client.url).origin === target.origin) {
                await client.focus();
                return client.navigate(target.href);
            }
        }
        return self.clients.openWindow(target.href);
    })());
});
