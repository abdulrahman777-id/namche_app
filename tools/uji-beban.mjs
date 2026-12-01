#!/usr/bin/env node
/**
 * Uji beban jam masuk (PRD Fase 8): ±800 siswa dan guru masuk dalam ~10 menit.
 * Tanpa dependensi (Node >= 20). Jalankan setelah `php artisan beban:siapkan`.
 *
 *   BASE_URL=https://staging.example.sch.id SISWA=800 GURU=60 RAMP=600 node tools/uji-beban.mjs
 *
 * Variabel: BASE_URL, SISWA, GURU, KEPSEK (kunjungan dashboard/supervisi, bawaan 5), PASSWORD, RAMP (detik sebaran kedatangan), THINK (ms rata-rata jeda antar langkah),
 *           BATAS_P95_MS (bawaan 3000), BATAS_GALAT (persen, bawaan 1), KELUAR (berkas JSON hasil).
 * Skenario siswa: masuk > beranda > presensi > pengumuman. Skenario guru: masuk > beranda > sesi hari ini >
 * buka sesi > simpan presensi + jurnal dan tandai selesai.
 * HANYA untuk lingkungan uji dengan data fiktif (beban:siapkan). Jangan diarahkan ke produksi.
 */
import { writeFileSync } from 'node:fs';

const BASE = (process.env.BASE_URL ?? 'http://127.0.0.1:8000').replace(/\/$/, '');
const SISWA = Number(process.env.SISWA ?? 800);
const GURU = Number(process.env.GURU ?? 60);
const KEPSEK = Number(process.env.KEPSEK ?? 5);
const PASSWORD = process.env.PASSWORD ?? 'BebanUji#2026';
const RAMP = Number(process.env.RAMP ?? 600) * 1000;
const THINK = Number(process.env.THINK ?? 1500);
const BATAS_P95 = Number(process.env.BATAS_P95_MS ?? 3000);
const BATAS_GALAT = Number(process.env.BATAS_GALAT ?? 1);

if (/\.(sch\.id|go\.id)$/.test(new URL(BASE).hostname) && process.env.YA_INI_BUKAN_PRODUKSI !== '1') {
  console.error('BASE_URL tampak seperti domain sekolah. Setel YA_INI_BUKAN_PRODUKSI=1 hanya bila ini staging berisi data fiktif.');
  process.exit(2);
}

let tanpaSesi = 0;
const hasil = new Map(); // label -> { waktu: number[], galat: number }
const catat = (label, ms, ok) => {
  const h = hasil.get(label) ?? { waktu: [], galat: 0 };
  h.waktu.push(ms);
  if (!ok) h.galat++;
  hasil.set(label, h);
};
const tidur = (ms) => new Promise((r) => setTimeout(r, ms));
const jeda = () => tidur(THINK * (0.5 + Math.random()));

const decode = (s) => s.replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');

class Klien {
  constructor() { this.kuki = new Map(); }
  header(ekstra = {}) {
    const kuki = [...this.kuki].map(([k, v]) => `${k}=${v}`).join('; ');
    return { 'user-agent': 'uji-beban/1.0', ...(kuki ? { cookie: kuki } : {}), ...ekstra };
  }
  simpanKuki(res) {
    for (const baris of res.headers.getSetCookie?.() ?? []) {
      const [pasangan] = baris.split(';');
      const i = pasangan.indexOf('=');
      this.kuki.set(pasangan.slice(0, i), pasangan.slice(i + 1));
    }
  }
  async ukur(label, jalankan, sah) {
    const mulai = performance.now();
    try {
      const res = await jalankan();
      this.simpanKuki(res);
      const badan = await res.text();
      const ok = sah(res, badan);
      catat(label, performance.now() - mulai, ok);
      return { res, badan, ok };
    } catch (e) {
      catat(label, performance.now() - mulai, false);
      return { res: null, badan: '', ok: false };
    }
  }
  get(label, path) {
    return this.ukur(label, () => fetch(BASE + path, { headers: this.header(), redirect: 'follow' }), (r) => r.status === 200 && (path === '/masuk' || !new URL(r.url).pathname.startsWith('/masuk')));
  }
  async livewire(label, halaman, { updates = {}, calls = [] }, sah) {
    const kosong = { res: null, badan: '', ok: false };
    const snap = halaman.match(/wire:snapshot="([^"]*)"/);
    const csrf = halaman.match(/data-csrf="([^"]*)"/);
    const uri = halaman.match(/data-update-uri="([^"]*)"/);
    if (!snap || !csrf || !uri) { catat(label, 0, false); return kosong; }
    const badan = JSON.stringify({ _token: csrf[1], components: [{ snapshot: decode(snap[1]), updates, calls: calls.map((m) => ({ method: m, params: [], metadata: {} })) }] });
    return this.ukur(label, () => fetch(uri[1], {
      method: 'POST', body: badan, redirect: 'manual',
      headers: this.header({ 'content-type': 'application/json', 'x-livewire': 'true', 'x-csrf-token': csrf[1], accept: 'application/json' }),
    }), (r, t) => { try { return r.status === 200 && sah(JSON.parse(t)); } catch { return false; } });
  }
}

async function masuk(k, username) {
  const hal = await k.get('GET /masuk', '/masuk');
  if (!hal.ok) return false;
  const r = await k.livewire('LOGIN (livewire)', hal.badan, { updates: { identitas: username, password: PASSWORD }, calls: ['masuk'] },
    (j) => Boolean(j.components?.[0]?.effects?.redirect));
  return r.ok;
}

async function siswa(n) {
  const k = new Klien();
  if (!(await masuk(k, `bebansiswa${n}`))) return;
  await jeda(); await k.get('GET /beranda', '/beranda');
  await jeda(); await k.get('GET /presensi', '/presensi');
  await jeda(); await k.get('GET /pengumuman', '/pengumuman');
}

async function guru(n) {
  const k = new Klien();
  if (!(await masuk(k, `bebanguru${n}`))) return;
  await jeda(); await k.get('GET /beranda', '/beranda');
  await jeda(); const daftar = await k.get('GET /guru/sesi', '/guru/sesi');
  const ids = [...new Set([...daftar.badan.matchAll(/\/guru\/sesi\/(\d+)/g)].map((m) => m[1]))];
  if (ids.length === 0) { tanpaSesi++; return; } // guru yang kebetulan tidak mengajar hari ini bukan galat
  const id = ids[Math.floor(Math.random() * ids.length)];
  await jeda(); const sesi = await k.get('GET /guru/sesi/{id} (isi presensi)', `/guru/sesi/${id}`);
  if (!sesi.ok) return;
  let updates = { materi: 'Materi uji beban', kegiatan: 'Latihan soal' };
  try {
    const snap = JSON.parse(decode(sesi.badan.match(/wire:snapshot="([^"]*)"/)[1]));
    const siswaId = Object.keys(snap.data.status[0] ?? {})[0];
    if (siswaId) updates = { ...updates, [`status.${siswaId}`]: 'alpa' };
  } catch { /* lanjut tanpa mengubah status */ }
  await jeda(); await k.livewire('SIMPAN presensi+jurnal (livewire)', sesi.badan, { updates, calls: ['simpanDanSelesai'] },
    (j) => /selesai|tersimpan/i.test(j.components?.[0]?.snapshot ?? ''));
}

async function kepsek() {
  const k = new Klien();
  if (!(await masuk(k, 'bebankepsek1'))) return;
  await jeda(); await k.get('GET /dashboard (agregat)', '/dashboard');
  await jeda(); await k.get('GET /supervisi (agregat)', '/supervisi');
}

const persentil = (a, p) => { const s = [...a].sort((x, y) => x - y); return s.length ? s[Math.min(s.length - 1, Math.ceil((p / 100) * s.length) - 1)] : 0; };

async function periksaAwal() {
  try {
    const res = await fetch(BASE + '/masuk');
    const html = await res.text();
    if (res.status !== 200 || !html.includes('wire:snapshot')) throw new Error(`HTTP ${res.status}, halaman masuk tidak memuat komponen Livewire`);
  } catch (e) {
    console.error(`Pemeriksaan awal GAGAL terhadap ${BASE}/masuk: ${e.message}`);
    process.exit(2);
  }
}

async function utama() {
  await periksaAwal();
  console.log(`Uji beban -> ${BASE} | siswa=${SISWA} guru=${GURU} | sebaran kedatangan ${RAMP / 1000}s`);
  const mulai = performance.now();
  const tugas = [];
  for (let i = 1; i <= SISWA; i++) tugas.push(tidur(Math.random() * RAMP).then(() => siswa(i)));
  for (let i = 1; i <= GURU; i++) tugas.push(tidur(Math.random() * RAMP).then(() => guru(i)));
  for (let i = 1; i <= KEPSEK; i++) tugas.push(tidur(Math.random() * RAMP).then(() => kepsek()));
  await Promise.all(tugas);
  const durasi = (performance.now() - mulai) / 1000;

  let permintaan = 0; let galat = 0; let lewatBatas = false;
  const baris = [];
  for (const [label, h] of [...hasil].sort()) {
    permintaan += h.waktu.length; galat += h.galat;
    const p95 = persentil(h.waktu, 95);
    if (p95 > BATAS_P95) lewatBatas = true;
    baris.push({ label, n: h.waktu.length, galat: h.galat, p50: Math.round(persentil(h.waktu, 50)), p95: Math.round(p95), p99: Math.round(persentil(h.waktu, 99)), maks: Math.round(Math.max(...h.waktu, 0)) });
  }
  console.table(baris);
  const persenGalat = permintaan ? (galat / permintaan) * 100 : 100;
  const ringkas = { durasiDetik: Math.round(durasi), permintaan, galat, persenGalat: Number(persenGalat.toFixed(2)), rps: Number((permintaan / durasi).toFixed(2)), batasP95Ms: BATAS_P95, langkah: baris };
  if (tanpaSesi) console.log(`${tanpaSesi} akun guru tidak memiliki sesi hari ini (tidak dihitung sebagai galat).`);
  console.log(`Total ${permintaan} permintaan dalam ${Math.round(durasi)} dtk (${ringkas.rps}/dtk), galat ${galat} (${ringkas.persenGalat}%).`);
  if (process.env.KELUAR) writeFileSync(process.env.KELUAR, JSON.stringify(ringkas, null, 2));
  const gagal = persenGalat > BATAS_GALAT || lewatBatas;
  console.log(gagal ? `GAGAL: galat > ${BATAS_GALAT}% atau p95 > ${BATAS_P95} ms.` : 'LULUS: galat dan p95 dalam batas.');
  process.exit(gagal ? 1 : 0);
}

utama();
