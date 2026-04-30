const CACHE_NAME = 'autopost-v2';
const STATIC_ASSETS = [
    'assets/css/style.css',
    'assets/js/app.js',
];

// Background worker interval (runs every 5 seconds when SW is alive)
let workerTimer = null;

function startBackgroundWorker() {
    if (workerTimer) return;
    workerTimer = setInterval(async () => {
        try {
            await fetch('worker.php?key=autopost_secret', { credentials: 'same-origin' });
        } catch (e) { /* silent */ }
    }, 5000);
}

function stopBackgroundWorker() {
    if (workerTimer) {
        clearInterval(workerTimer);
        workerTimer = null;
    }
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
        )
    );
    self.clients.claim();
    // Start background worker on activation
    startBackgroundWorker();
});

self.addEventListener('fetch', (event) => {
    // Only cache GET requests for static assets
    if (event.request.method !== 'GET') return;
    if (event.request.url.includes('/api/')) return;
    if (event.request.url.includes('worker.php')) return;

    event.respondWith(
        fetch(event.request).catch(() => caches.match(event.request))
    );
});

// Listen for messages from the main thread to control the worker
self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'START_WORKER') {
        startBackgroundWorker();
    } else if (event.data && event.data.type === 'STOP_WORKER') {
        stopBackgroundWorker();
    }
});

// Periodic background sync (Chrome 80+ on Android)
self.addEventListener('periodicsync', (event) => {
    if (event.tag === 'autopost-worker') {
        event.waitUntil(
            fetch('worker.php?key=autopost_secret', { credentials: 'same-origin' }).catch(() => { })
        );
    }
});
