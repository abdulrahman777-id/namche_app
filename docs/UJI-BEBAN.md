# Uji beban dan performa (Fase 8)

Target PRD (bagian 7): halaman presensi ≤ 3 detik pada 4G; API umum ≤ 500 ms (p95) pada 100 pengguna aktif bersamaan; lonjakan jam masuk (±800 siswa dan guru dalam 10 menit) tidak membuat server kehabisan memori; kueri agregat responsif pada ±1,3 juta baris presensi.

## Cara menjalankan
**Otomatis di GitHub** (hasil indikatif): Actions → *Uji beban (manual)* → *Run workflow*. Workflow membuat PostgreSQL 16, memuat data fiktif (1.300 siswa, 80 guru, 36 kelas, 170 hari riwayat = ±1,33 juta baris presensi), mengukur halaman agregat, lalu menjalankan skenario jam masuk terhadap server PHP berpekerja 8 (setara `pm.max_children = 8`). Ringkasan di tab *Summary*, berkas di artefak `hasil-uji-beban`.

**Di staging VPS** (hasil yang menentukan):
```bash
# di server staging (BUKAN produksi), mis. APP_ENV=staging
php artisan beban:siapkan --siswa=1300 --guru=80 --kelas=36 --jam=6 --hari=170   # ±1,33 juta baris, ±1 menit
php artisan sesi:bentuk                                                          # sesi hari ini (hari sekolah)
php artisan beban:agregat --batas=2000                                           # waktu halaman agregat
# dari komputer lain (jaringan yang sama dengan pengguna nyata lebih baik):
BASE_URL=https://staging.example.sch.id YA_INI_BUKAN_PRODUKSI=1 SISWA=1300 GURU=80 RAMP=600 node tools/uji-beban.mjs
php artisan beban:bersihkan                                                      # hapus semua data uji
```
Pantau selama uji: `htop` (CPU/memori), `free -m` (swap), `sudo -u postgres psql -c "select count(*) from pg_stat_activity"`, log Nginx dan `storage/logs`. Skenario: siswa (masuk → beranda → presensi → pengumuman), guru (masuk → beranda → sesi → buka sesi → simpan presensi+jurnal dan tutup), Kepala Sekolah (dashboard dan supervisi, atas seluruh riwayat). Skrip menolak alamat berakhiran `.sch.id`/`.go.id` kecuali `YA_INI_BUKAN_PRODUKSI=1`.

Data uji seluruhnya fiktif dan bertanda (`UJI …`, akun `beban…`, NISN `B…`); `beban:siapkan` menolak berjalan di `APP_ENV=production`.

## Hasil (runner GitHub 2 vCPU, PostgreSQL 16, 1 Des 2026)
Indikatif: server PHP bawaan berpekerja 8 (bukan Nginx + PHP-FPM), basis data dan penghasil beban berbagi 2 core yang sama (sehingga hasil cenderung lebih buruk dari VPS terpisah), tanpa latensi jaringan 4G. Ulangi di staging sebelum uji coba.

### 1. Agregat pada 1.326.000 baris presensi (DB 271 MB, data dimuat dalam ±42 detik)
| Pengukuran | Waktu | Kueri |
|---|---|---|
| Dashboard: hari ini / bulan ini / minggu ini | 29–153 ms | 9 |
| Dashboard: seluruh tahun ajaran (seluruh riwayat) | 445–455 ms | 9 |
| Supervisi: hitung kategori 30 hari / halaman daftar | 6–23 ms | 1 / 9 |
| BK: pola satu kelas 30 hari | 17–20 ms | 5 |
| Siswa: riwayat presensi bulan ini | 1–2 ms | 1 |

Semua jauh di bawah batas 2 detik; **target "responsif pada ±1,3 juta baris" tercapai** tanpa tabel ringkasan tambahan.

### 2. Jam masuk sesuai PRD (1.385 login dalam 10 menit, `BCRYPT_ROUNDS=12`)
6.989 permintaan, 11,5/dtk, **0 galat**. Memori puncak seluruh proses PHP ±711 MB (jumlah RSS semua proses termasuk memori bersama, sehingga melebihi pemakaian sebenarnya).

| Langkah | p50 | p95 | maks |
|---|---|---|---|
| Login (Livewire, termasuk hash password) | 292 ms | 323 ms | 612 ms |
| Beranda / presensi saya / pengumuman | 41–51 ms | 62–74 ms | ≤ 370 ms |
| Buka sesi mengajar (daftar siswa) | 60 ms | 95 ms | 346 ms |
| **Simpan presensi + jurnal dan tutup sesi** | 77 ms | 102 ms | 123 ms |
| Dashboard / supervisi Kepala Sekolah (1,3 juta baris) | 115 / 59 ms | 157 / 94 ms | — |

Target PRD (halaman ≤ 3 dtk; API ≤ 500 ms p95) terpenuhi dengan margin besar.

### 3. Uji tekan: lonjakan 5× (1.385 login dalam 2 menit)
| Konfigurasi | Throughput | p95 semua langkah | Galat |
|---|---|---|---|
| `BCRYPT_ROUNDS=12` (bawaan) | 37/dtk (jenuh) | 21–24 **detik** (antre) | 0 |
| `BCRYPT_ROUNDS=10` | 55/dtk | 0,46–0,94 detik | 0 |

**Temuan utama**: hash password bcrypt biaya 12 memakai ±290 ms CPU per login, sehingga 2 core hanya sanggup ±7 login/detik; di atas itu semua permintaan antre (tidak gagal, tetapi sangat lambat). Pada beban PRD (±1,3 login/detik) tidak ada masalah, namun "semua orang masuk bersamaan saat bel" dapat melampaui kapasitas.

**Keputusan**: `.env.production.example` memakai `BCRYPT_ROUNDS=10` (batas bawah rekomendasi OWASP untuk bcrypt; login ±75 ms CPU) dan `SESSION_LIFETIME=480` (8 jam) agar pengguna tidak masuk ulang setiap 2 jam dan lonjakan login hanya terjadi sekali di pagi hari. Risiko: kata sandi tertebak lebih cepat bila basis data bocor; ditutup dengan batas laju login, kata sandi awal acak, dan kebijakan minimal 8 karakter. Hash lama (biaya 12) tetap sah. Tinjau ulang bila sekolah mengaktifkan autentikasi dua langkah.

### Batas kapasitas dan rekomendasi
- Kapasitas nyata 2 core: ±7 login/dtk (biaya 12) atau ±25 login/dtk (biaya 10); halaman biasa ±50 permintaan/dtk. Pada beban PRD (±1,3 login/dtk) hash login saja memakai ±19% dari 2 core (biaya 12) atau ±5% (biaya 10).
- `pm.max_children = 8` (DEPLOYMENT.md) sesuai; naikkan hanya bila memori bebas > 500 MB (tiap proses ±60–80 MB).
- Bila p95 > 3 dtk pada uji staging: periksa `pm.max_children`, `shared_buffers`, swap, dan apakah `config:cache/route:cache/view:cache` + OPcache aktif (hasil di atas memakainya).
- Pembentukan sesi harian (05:00) dan impor Dapodik berjalan di antrean/scheduler, bukan di jalur pengguna; hindari impor besar saat jam masuk.

### Yang belum diuji
Orang tua sebagai pengguna beban (mirip siswa), unggah lampiran paralel, pengiriman WhatsApp serentak (dibatasi jeda oleh desain), koneksi 4G nyata (gunakan *throttling* peramban pada staging), dan beban berkepanjangan berjam-jam.
