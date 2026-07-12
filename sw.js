const CACHE_NAME = 'ae-furniture-v2';
const ASSETS = [
    '/assets/css/index.css',
    '/assets/js/main.js',
    'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Inter:wght@300;400;600;700&display=swap'
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS))
    );
});

// Strategy: Network First for HTML/Dynamic, Cache First for Assets
self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);

    // For navigation requests (pages), try network first
    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request).catch(() => caches.match(event.request))
        );
        return;
    }

    // For assets, try cache first
    event.respondWith(
        caches.match(event.request).then(response => {
            return response || fetch(event.request);
        })
    );
});
