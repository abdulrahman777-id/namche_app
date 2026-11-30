/*
 * Service worker kerangka (Fase 1).
 * - Aset statis build di-cache (cache-first).
 * - Halaman HTML TIDAK di-cache agar data pribadi tidak tersimpan di perangkat bersama;
 *   saat offline, ditampilkan halaman offline.html.
 * - Cache data baca terakhir ditambahkan di Fase 7 (PWA lengkap).
 */
const VERSI = 'sman6-v1';
const OFFLINE_URL = '/offline.html';

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(VERSI).then((cache) => cache.addAll([OFFLINE_URL, '/icons/icon-192.png']))
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((nama) => Promise.all(nama.filter((n) => n !== VERSI).map((n) => caches.delete(n))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  // Navigasi: jaringan dulu, halaman offline bila gagal.
  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
    return;
  }

  // Aset build (bernama hash): cache-first.
  if (url.pathname.startsWith('/build/')) {
    event.respondWith(
      caches.match(request).then((hit) => hit || fetch(request).then((res) => {
        const salinan = res.clone();
        caches.open(VERSI).then((cache) => cache.put(request, salinan));
        return res;
      }))
    );
  }
});
