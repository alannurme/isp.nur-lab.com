const CACHE_NAME = 'reseller-cache-v2'; // Increment version
const STATIC_ASSETS = [
  'style.css',
  'mobile-enhancements.css',
  'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css',
  'https://code.jquery.com/jquery-3.6.0.min.js',
  '../assets/img/pwa-icon.png'
];

// PHP Pages to be available offline or fast-load
const DYNAMIC_PAGES = [
  'dashboard.php',
  'recharge.php',
  'inventory.php',
  'history.php',
  'manage_customers.php'
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => {
      console.log('Pre-caching assets');
      return cache.addAll([...STATIC_ASSETS, ...DYNAMIC_PAGES]);
    })
  );
  self.skipWaiting();
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => {
      return Promise.all(
        keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key))
      );
    })
  );
});

self.addEventListener('fetch', event => {
  const url = new URL(event.request.url);

  // Strategy for Static Assets: Stale-While-Revalidate
  if (STATIC_ASSETS.some(asset => event.request.url.includes(asset))) {
    event.respondWith(
      caches.match(event.request).then(cachedResponse => {
        const fetchPromise = fetch(event.request).then(networkResponse => {
          caches.open(CACHE_NAME).then(cache => cache.put(event.request, networkResponse.clone()));
          return networkResponse;
        });
        return cachedResponse || fetchPromise;
      })
    );
    return;
  }

  // Strategy for Dynamic Pages: Network-First (snappy experience with fallback)
  if (DYNAMIC_PAGES.some(page => url.pathname.endsWith(page))) {
    event.respondWith(
      fetch(event.request)
        .then(networkResponse => {
          const clone = networkResponse.clone();
          caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
          return networkResponse;
        })
        .catch(() => caches.match(event.request))
    );
    return;
  }

  // Default: Network Only
  event.respondWith(fetch(event.request).catch(() => caches.match(event.request)));
});

