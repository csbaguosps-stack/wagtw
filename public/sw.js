const WAGTW_CACHE = 'wagtw-pwa-v2';
const STATIC_ASSETS = [
  './manifest.json',
  './icons/icon-192.png',
  './icons/icon-512.png'
];

self.addEventListener('install', function (event) {
  event.waitUntil(
    caches.open(WAGTW_CACHE).then(function (cache) {
      return cache.addAll(STATIC_ASSETS);
    }).catch(function () {})
  );
  self.skipWaiting();
});

self.addEventListener('activate', function (event) {
  event.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(
        keys.filter(function (k) { return k !== WAGTW_CACHE; })
            .map(function (k) { return caches.delete(k); })
      );
    }).then(function () {
      return self.clients.claim();
    })
  );
});

self.addEventListener('fetch', function (event) {
  if (event.request.method !== 'GET') return;

  var url;
  try {
    url = new URL(event.request.url);
  } catch (e) {
    return;
  }

  // Hanya tangani origin yang sama; jangan pernah cache endpoint API/dinamis PHP
  if (url.origin !== self.location.origin) return;

  if (event.request.mode === 'navigate') {
    event.respondWith(
      fetch(event.request).catch(function () {
        return new Response(
          '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline - WAGTW</title><style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f8fafc;color:#1e293b;text-align:center;padding:24px}.card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:24px;max-width:360px;box-shadow:0 4px 20px rgba(0,0,0,.06)}button{margin-top:14px;background:#10b981;color:#fff;border:none;border-radius:10px;padding:10px 18px;font-weight:700;cursor:pointer}</style></head><body><div class="card"><h3>Koneksi Terputus</h3><p style="font-size:13px;color:#64748b">Tidak dapat terhubung ke server WAGTW. Pastikan internet aktif lalu coba lagi.</p><button onclick="location.reload()">Muat Ulang</button></div></body></html>',
          { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
        );
      })
    );
    return;
  }

  if (url.pathname.indexOf('/icons/') !== -1 || url.pathname.endsWith('/manifest.json')) {
    event.respondWith(
      caches.match(event.request).then(function (cached) {
        return cached || fetch(event.request);
      })
    );
  }
});
