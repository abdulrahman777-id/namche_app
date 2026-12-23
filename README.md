# Aplikasi Sekolah SMAN 6 Yogyakarta

Presensi per jam, jurnal mengajar, perizinan, notifikasi WhatsApp, dashboard, supervisi, BK, dan pengumuman. Aplikasi web (PWA) mobile-first untuk guru, siswa, orang tua, dan pengelola sekolah. Spesifikasi lengkap: [docs/PRD.md](docs/PRD.md).

**Stack**: Laravel 13 · PHP 8.3 · PostgreSQL 16 · Livewire 4 · Filament 5 (panel admin) · Tailwind · Pest · Larastan · Pint. Antrean di database (tanpa Redis); berjalan di VPS 2 core / 2 GB.

## Status
Fase 0–8 selesai (lihat [CHANGELOG.md](CHANGELOG.md)). Berikutnya: impor Dapodik dengan berkas asli dan **uji coba 2–3 kelas** ([docs/UJI-COBA.md](docs/UJI-COBA.md)).

## Dokumentasi
| Dokumen | Isi |
|---|---|
| [docs/PANDUAN-PENGGUNA.md](docs/PANDUAN-PENGGUNA.md) | Cara pakai per peran |
| [docs/IMPOR-DATA-AWAL.md](docs/IMPOR-DATA-AWAL.md) | **Urutan impor data master** (Dapodik, jam per hari, aSc, penugasan) dan pemeriksaan kelengkapan |
| [docs/PRD-MAPEL-PILIHAN.md](docs/PRD-MAPEL-PILIHAN.md) | Draf PRD modul pemilihan mapel pilihan kelas X (belum dikerjakan) |
| [docs/SERAH-TERIMA.md](docs/SERAH-TERIMA.md) | **Checklist serah terima pemasangan pertama** |
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md), [docs/OPERASIONAL.md](docs/OPERASIONAL.md) | Pemasangan VPS, rutinitas, backup/pulihkan, rotasi rahasia, insiden |
| [docs/KEAMANAN.md](docs/KEAMANAN.md) | Audit keamanan dan daftar periksa produksi |
| [docs/UJI-BEBAN.md](docs/UJI-BEBAN.md) | Hasil dan cara uji beban/performa |
| [docs/UJI-COBA.md](docs/UJI-COBA.md) | Rencana uji coba terbatas |
| [docs/FASE-1.md … FASE-8.md](docs) | Keputusan desain per fase |
| [docs/TEMA.md](docs/TEMA.md) | Tema warna dari logo sekolah |

## Pengembangan
```bash
composer install && npm ci
cp .env.example .env && php artisan key:generate
php artisan migrate --seed   # atau: db:seed --class=PeranDanIzinSeeder
npm run dev                  # atau npm run build
vendor/bin/pest              # tes (SQLite di memori); CI memakai PostgreSQL
vendor/bin/pint              # gaya kode
vendor/bin/phpstan analyse   # Larastan
```
Tes dan CI berjalan di GitHub Actions (Pint, Larastan, Pest di PostgreSQL, uji backup/pemulihan). Uji beban manual: workflow **Uji beban** atau `tools/uji-beban.mjs` (lihat docs/UJI-BEBAN.md).

## Aturan privasi (wajib)
Jangan memasukkan data pribadi sungguhan, berkas `.xlsx` Dapodik, `.env`, token, atau dump basis data ke Git, log, tangkapan layar, atau data uji. Gunakan data fiktif (`php artisan beban:siapkan`). `.gitignore` menolak `*.xlsx`, `*.sqlite`, dan `.env.*`.
