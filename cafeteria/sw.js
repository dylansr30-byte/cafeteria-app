const CACHE_NAME = 'cafe-roast-v1';
const ASSETS = [
  '/cafeteria/index.html',
  '/cafeteria/menu.html',
  '/cafeteria/carrito.html',
  '/cafeteria/pedidos.html',
  '/cafeteria/admin.html',
  '/cafeteria/css/style.css',
  '/cafeteria/js/app.js',
  '/cafeteria/js/carrito.js',
  '/cafeteria/manifest.json'
];

self.addEventListener('install', e => {
  e.waitUntil(
    caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS))
  );
  self.skipWaiting();
});

self.addEventListener('activate', e => {
  e.waitUntil(
    caches.keys().then(keys =>
      Promise.all(keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', e => {
  if (e.request.url.includes('/api/')) {
    // API calls: network first, fallback to cache
    e.respondWith(
      fetch(e.request)
        .then(res => {
          const clone = res.clone();
          caches.open(CACHE_NAME).then(cache => cache.put(e.request, clone));
          return res;
        })
        .catch(() => caches.match(e.request))
    );
  } else {
    // Static assets: cache first
    e.respondWith(
      caches.match(e.request).then(cached => cached || fetch(e.request))
    );
  }
});
