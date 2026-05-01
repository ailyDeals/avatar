const cacheName = 'aviator-v1';
const assets = [
  './',
  './index.php',
  './manifest.json',
  './image/aviator.png'
];

// ইন্সটল ইভেন্ট
self.addEventListener('install', (e) => {
  e.waitUntil(
    caches.open(cacheName).then((cache) => {
      return cache.addAll(assets);
    })
  );
});

// ফেচ ইভেন্ট
self.addEventListener('fetch', (e) => {
  e.respondWith(
    caches.match(e.request).then((res) => {
      return res || fetch(e.request);
    })
  );
});