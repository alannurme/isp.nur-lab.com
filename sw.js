const CACHE_NAME = 'isp-pwa-v3.5';
const urlsToCache = [
  './assets/css/style.css',
  './assets/fontawesome/css/all.min.css',
  './assets/js/pwa.js',
  './assets/img/logo.png',
  './assets/img/favicon.png'
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('SW: Pre-caching core app resources');
        return cache.addAll(urlsToCache).catch(err => console.log('SW Cache warning:', err));
      })
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames.map(cache => {
          if (cache !== CACHE_NAME) {
            console.log('SW: Removing old cache:', cache);
            return caches.delete(cache);
          }
        })
      );
    }).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  if (event.request.method !== 'GET') return;
  if (!event.request.url.startsWith('http')) return;

  // Do not intercept external CDNs to prevent CORS network errors in Service Worker
  const url = new URL(event.request.url);
  if (url.origin !== self.location.origin) {
    return;
  }

  event.respondWith(
    fetch(event.request)
      .then(response => {
        if (response && response.status === 200 && response.type === 'basic') {
          const responseToCache = response.clone();
          caches.open(CACHE_NAME).then(cache => {
            cache.put(event.request, responseToCache);
          });
        }
        return response;
      })
      .catch(() => {
        return caches.match(event.request).then(matching => {
          return matching || new Response('Offline', { status: 503, statusText: 'Service Unavailable' });
        });
      })
  );
});
