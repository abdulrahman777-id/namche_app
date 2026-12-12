/*
 * Service worker (Fase 1 kerangka, Fase 7 PWA lengkap).
 * - Aset build bernama hash: cache-first.
 * - Halaman BACA yang diizinkan (beranda, izin, presensi, pengumuman, sesi mengajar hari ini) disimpan setelah
 *   berhasil dimuat dan ditampilkan saat offline (jaringan dulu, salinan terakhir bila gagal). Salinan berlaku
 *   12 jam, dihapus saat keluar/masuk, dan tidak pernah memuat halaman sensitif (BK, lampiran, admin, persetujuan).
 * - Aksi tulis tidak pernah di-cache; di perangkat offline antarmuka menampilkan pesan (lihat resources/js/app.js).
 */
const VERSI = 'sman6-v3';
const DATA = 'sman6-data-v2';
const OFFLINE_URL = '/offline.html';
const MASA_BERLAKU_MS = 12 * 60 * 60 * 1000;

const HALAMAN_BACA = [/^\/beranda$/, /^\/izin$/, /^\/izin\/\d+$/, /^\/presensi$/, /^\/pengumuman$/, /^\/guru\/sesi$/];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(VERSI).then((cache) => cache.addAll([OFFLINE_URL, '/icons/icon-192.png', '/images/logo-sman6.png']))
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((nama) => Promise.all(nama.filter((n) => n !== VERSI && n !== DATA).map((n) => caches.delete(n))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('message', (event) => {
  if (event.data && event.data.tipe === 'bersihkan') {
    event.waitUntil(caches.delete(DATA));
  }
});

const bolehDisimpan = (res) => res.ok && res.type === 'basic' && !res.redirected
  && (res.headers.get('content-type') || '').includes('text/html');
// Catatan: Laravel mengirim "no-store" pada semua halaman bersesi; yang menentukan adalah daftar HALAMAN_BACA.

async function simpan(request, res) {
  const cache = await caches.open(DATA);
  const headers = new Headers(res.headers);
  headers.set('sw-waktu', String(Date.now()));
  await cache.put(request, new Response(await res.blob(), { status: res.status, statusText: res.statusText, headers }));
}

async function jaringanDulu(request) {
  let res;
  try {
    res = await fetch(request);
  } catch (e) {
    res = null;
  }

  if (res) {
    // Kegagalan menyimpan salinan tidak boleh mengganggu halaman yang sudah berhasil dimuat.
    if (bolehDisimpan(res)) {
      simpan(request, res.clone()).catch(() => {});
    }
    return res;
  }

  {
    const cache = await caches.open(DATA);
    const salinan = await cache.match(request);
    const waktu = salinan ? Number(salinan.headers.get('sw-waktu') || 0) : 0;
    if (salinan && Date.now() - waktu < MASA_BERLAKU_MS) {
      return salinan;
    }
    if (salinan) {
      await cache.delete(request);
    }
    return caches.match(OFFLINE_URL);
  }
}

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  if (request.mode === 'navigate') {
    // Halaman masuk berhasil dimuat = belum/tidak lagi login: buang salinan data pengguna sebelumnya.
    if (url.pathname === '/masuk') {
      event.respondWith(fetch(request).then((res) => { caches.delete(DATA); return res; }).catch(() => caches.match(OFFLINE_URL)));
      return;
    }
    if (HALAMAN_BACA.some((pola) => pola.test(url.pathname))) {
      event.respondWith(jaringanDulu(request));
      return;
    }
    event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
    return;
  }

  // Aset build (bernama hash), ikon, dan logo: cache-first.
  if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || url.pathname.startsWith('/images/')) {
    event.respondWith(
      caches.match(request).then((hit) => hit || fetch(request).then((res) => {
        const salinan = res.clone();
        caches.open(VERSI).then((cache) => cache.put(request, salinan));
        return res;
      }))
    );
  }
});
