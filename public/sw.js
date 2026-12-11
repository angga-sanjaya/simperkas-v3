/* SIMPERKAS V3 — Service Worker (PWA + Web Push) */
const CACHE = `simperkas-v3-static-v2:${self.registration.scope}`;
const STATIC_ASSETS = new Map([
  ['css/app.css', 'text/css'],
  ['icons/icon-192.png', 'image/png'],
  ['icons/icon-512.png', 'image/png'],
  ['icons/maskable-512.png', 'image/png'],
].map(([path, mime]) => [new URL(path, self.location.href).href, mime]));

/* Install: isi cache aset statis tanpa menghalangi aktivasi jika aset gagal. */
self.addEventListener('install', (e) => {
  e.waitUntil(Promise.all(Array.from(STATIC_ASSETS, ([url, mime]) =>
    fetchStatic(url, url, mime).catch(() => {})
  )).then(() => self.skipWaiting()));
});

/* Activate: hapus hanya cache lama milik SIMPERKAS. */
self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.delete('simperkas-v3-v1').then(() => self.clients.claim())
  );
});

/* Fetch: intersepsi hanya untuk URL aset statis yang persis cocok. */
self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET' || req.mode === 'navigate') return;

  const mime = STATIC_ASSETS.get(req.url);
  if (!mime) return;

  e.respondWith(fetchStatic(req, req.url, mime).catch(async (err) => {
    const cache = await caches.open(CACHE);
    const cached = await cache.match(req);
    if (cached) return cached;
    throw err;
  }));
});

async function fetchStatic(request, url, mime) {
  const response = await fetch(request);
  const contentType = (response.headers.get('content-type') || '').split(';')[0].trim().toLowerCase();
  if (response.status === 200 && !response.redirected && response.url === url && contentType === mime) {
    try {
      const cache = await caches.open(CACHE);
      await cache.put(request, response.clone());
    } catch (err) {
      // Kegagalan menyimpan cache tidak boleh menggagalkan respons jaringan.
    }
  }
  return response;
}

/* Push: tampilkan notifikasi. */
self.addEventListener('push', (e) => {
  let data = {};
  try {
    data = e.data ? e.data.json() : {};
  } catch (err) {
    data = { title: 'SIMPERKAS V3', body: e.data ? e.data.text() : '' };
  }

  const title = data.title || 'SIMPERKAS V3';
  const options = {
    body: data.body || '',
    icon: '/simperkas_v3/public/icons/icon-192.png',
    badge: '/simperkas_v3/public/icons/icon-192.png',
    data: { url: data.url || '/simperkas_v3/public/' },
  };

  e.waitUntil(self.registration.showNotification(title, options));
});

/* notificationclick: buka/focus URL tujuan. */
self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  const targetUrl = (e.notification.data && e.notification.data.url) || '/simperkas_v3/public/';

  e.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
      for (const c of list) {
        if ('focus' in c) {
          c.navigate(targetUrl);
          return c.focus();
        }
      }
      return clients.openWindow(targetUrl);
    })
  );
});
