<?php
header("Content-Type: application/javascript");
header("Service-Worker-Allowed: /");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, no-cache, no-store, must-revalidate, no-transform");
header("Content-Security-Policy: default-src 'self' https: data:; script-src 'self' 'unsafe-inline' 'unsafe-eval' blob:; worker-src 'self' blob: https:;");
?>

/*
Lavdin Service Worker (PHP Wrapper)
Provides basic PWA capabilities and background notification handling.
*/

const CACHE_NAME = 'lavdin-v1';

const ASSETS_TO_CACHE = [
'/favicon.png',
'/assets/css/bootstrap.min.css'
];

self.addEventListener('install', (event) => {
self.skipWaiting();
event.waitUntil(
caches.open(CACHE_NAME).then((cache) => {
return cache.addAll(ASSETS_TO_CACHE).catch(err => console.warn('SW Precache error:', err));
})
);
});

self.addEventListener('activate', (event) => {
event.waitUntil(
caches.keys().then((cacheNames) => {
return Promise.all(
cacheNames.map((cacheName) => {
if (cacheName !== CACHE_NAME) {
return caches.delete(cacheName);
}
})
);
}).then(() => self.clients.claim())
);
});

self.addEventListener('fetch', (event) => {
const url = new URL(event.request.url);

// Ignore non-GET requests, API calls, and socket/pusher polling
if (event.request.method !== 'GET' || url.pathname.startsWith('/api/') || url.pathname.includes('pusher') ||
url.pathname.includes('socket')) {
return;
}

if (event.request.headers.has('X-Lavdin-Ajax') || event.request.headers.has('X-Lavdin-Prefetch')) {
return;
}

// Static assets: Cache First, fallback to Network
if (url.pathname.startsWith('/assets/') || url.pathname.match(/\.(css|js|png|jpg|jpeg|gif|svg|woff|woff2|ico)$/)) {
event.respondWith(
caches.match(event.request).then((cachedResponse) => {
if (cachedResponse) return cachedResponse;
return fetch(event.request).then((networkResponse) => {
if (!networkResponse || networkResponse.status !== 200 || networkResponse.type !== 'basic') {
return networkResponse;
}
return caches.open(CACHE_NAME).then((cache) => {
cache.put(event.request, networkResponse.clone());
return networkResponse;
});
}).catch(() => null);
})
);
return;
}

// HTML/PHP pages: Network First, fallback to Cache
event.respondWith(
fetch(event.request).then((networkResponse) => {
if (!networkResponse || networkResponse.status !== 200 || networkResponse.type !== 'basic') {
return networkResponse;
}
return caches.open(CACHE_NAME).then((cache) => {
cache.put(event.request, networkResponse.clone());
return networkResponse;
});
}).catch(() => {
return caches.match(event.request);
})
);
});

// Handle push notifications
self.addEventListener('push', (event) => {
    if (!event.data) return;

    try {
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

        event.waitUntil(
            self.registration.showNotification(title, options)
        );
    } catch (err) {
        console.warn('SW Push notification warning:', err);
    }
});

// Handle notification click
self.addEventListener('notificationclick', (event) => {
event.notification.close();
const urlToOpen = event.notification.data?.url || '/chat';

event.waitUntil(
clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
for (let client of windowClients) {
if (client.url.includes(urlToOpen) && 'focus' in client) {
return client.focus();
}
}
if (clients.openWindow) {
return clients.openWindow(urlToOpen);
}
})
);
});