const CACHE_NAME = 'smarthome-static-v10';
const OFFLINE_URL = '/offline.html';
const STATIC_ASSETS = [
  '/assets/app.css',
  '/assets/app.js',
  '/assets/motion.js',
  '/assets/lottie/iot-pulse.json',
  '/assets/lottie/check-ok.json',
  '/manifest.webmanifest',
  '/favicon.ico',
  '/assets/icon.svg',
  '/assets/icons/icon-192.png',
  '/assets/icons/icon-512.png',
  OFFLINE_URL,
];

self.addEventListener('install', (event) => {
  self.skipWaiting();
  event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;
  const url = new URL(event.request.url);

  // Navigation requests: network-first with branded offline fallback for Android PWA/App
  if (event.request.mode === 'navigate') {
    event.respondWith(
      fetch(event.request).catch(() => caches.match(OFFLINE_URL))
    );
    return;
  }

  // Static assets: stale-while-revalidate
  if (url.origin === self.location.origin && STATIC_ASSETS.includes(url.pathname)) {
    event.respondWith(
      caches.open(CACHE_NAME).then((cache) =>
        cache.match(event.request).then((cached) => {
          const networkFetch = fetch(event.request).then((response) => {
            if (response && response.ok) cache.put(event.request, response.clone());
            return response;
          }).catch(() => cached);
          return cached || networkFetch;
        })
      )
    );
  }
});
