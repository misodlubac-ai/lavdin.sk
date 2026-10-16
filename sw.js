/*
Lavdin Service Worker (PHP Wrapper)
Provides basic PWA capabilities and background notification handling.
*/

importScripts("https://js.pusher.com/beams/service-worker.js");

const CACHE_NAME = 'lavdin-v2';

const ASSETS_TO_CACHE = [
    '/favicon.png',
    '/assets/css/bootstrap.min.css'
];

self.addEventListener('install', (event) => {
    // @ts-ignore
    self.skipWaiting();
    // @ts-ignore
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(ASSETS_TO_CACHE).catch(err => console.warn('SW Precache error:', err));
        })
    );
});

self.addEventListener('activate', (event) => {
    // @ts-ignore
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cacheName) => {
                    if (cacheName !== CACHE_NAME) {
                        return caches.delete(cacheName);
                    }
                })
            );
        // @ts-ignore
        }).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    // @ts-ignore
    const url = new URL(event.request.url);
    
    // Ignore non-GET requests, API calls, socket/pusher polling, and PJAX requests (which use no-store)
    // @ts-ignore
    if (event.request.method !== 'GET' || url.pathname.startsWith('/api/') || url.pathname.includes('pusher') || url.pathname.includes('socket') || event.request.headers.has('X-Lavdin-Ajax')) {
        return;
    }

    // Static assets: Cache First, fallback to Network
    if (url.pathname.startsWith('/assets/') || url.pathname.match(/\.(css|js|png|jpg|jpeg|gif|svg|woff|woff2|ico)$/)) {
        // @ts-ignore
        event.respondWith(
            // @ts-ignore
            caches.match(event.request).then((cachedResponse) => {
                if (cachedResponse) return cachedResponse;
                // @ts-ignore
                return fetch(event.request).then((networkResponse) => {
                    if (!networkResponse || networkResponse.status !== 200 || networkResponse.type !== 'basic') {
                        return networkResponse;
                    }
                    return caches.open(CACHE_NAME).then((cache) => {
                        // @ts-ignore
                        cache.put(event.request, networkResponse.clone());
                        return networkResponse;
                    });
                }).catch(() => new Response('', { status: 408, statusText: 'Offline' }));
            })
        );
        return;
    }

    // HTML/PHP pages: Network First, fallback to Cache
    // @ts-ignore
    event.respondWith(
        // @ts-ignore
        fetch(event.request).then((networkResponse) => {
            if (!networkResponse || networkResponse.status !== 200 || networkResponse.type !== 'basic') {
                return networkResponse;
            }
            return caches.open(CACHE_NAME).then((cache) => {
                // @ts-ignore
                cache.put(event.request, networkResponse.clone());
                return networkResponse;
            });
        }).catch(() => {
            // @ts-ignore
            return caches.match(event.request).then((cachedResponse) => {
                if (cachedResponse) return cachedResponse;
                return new Response('', { status: 408, statusText: 'Offline' });
            });
        })
    );
});

// Handle push notifications
self.addEventListener('push', (event) => {
    // @ts-ignore
    if (!event.data) return;

    try {
        // @ts-ignore
        const text = event.data.text();
        let data = null;
        try {
            data = JSON.parse(text);
        } catch (_) {
            // Plain text or DevTools test push payload
        }

        // If this is a Pusher Beams payload, Pusher Beams imported worker handles it
        if (data && (data.pusher || data.data?.pusher)) {
            return;
        }

        const title = (data && data.title) ? data.title : 'Lavdin';
        const body = (data && (data.body || data.message)) ? (data.body || data.message) : (text || 'Máte novú správu.');
        const icon = (data && data.icon) ? data.icon : '/favicon.png';
        const badge = (data && data.badge) ? data.badge : '/favicon.png';
        const targetUrl = (data && (data.url || data.link)) ? (data.url || data.link) : '/chat';

        const options = {
            body: body,
            icon: icon,
            badge: badge,
            data: { url: targetUrl }
        };

        // @ts-ignore
        event.waitUntil(
            // @ts-ignore
            self.registration.showNotification(title, options)
        );
    } catch (err) {
        console.warn('SW Push notification warning:', err);
    }
});

// Handle notification click
self.addEventListener('notificationclick', (event) => {
// @ts-ignore
event.notification.close();
// @ts-ignore
const urlToOpen = event.notification.data?.url || '/chat';

// @ts-ignore
event.waitUntil(
// @ts-ignore
clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
for (let client of windowClients) {
if (client.url.includes(urlToOpen) && 'focus' in client) {
return client.focus();
}
}
// @ts-ignore
if (clients.openWindow) {
// @ts-ignore
return clients.openWindow(urlToOpen);
}
})
);
});