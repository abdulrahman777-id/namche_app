# Fase 1: Autentikasi, role, penugasan, audit log, kerangka PWA

Cakupan: FR-01, FR-02, FR-03 dan kerangka PWA (PRD Bagian 9).

## Yang dibangun

| Area | Isi |
| --- | --- |
| Akun (FR-01) | Kolom `username`, `tipe`, `must_change_password`, `terakhir_login` pada `users`. Masuk dengan username (NIS/NISN/NIP) **atau email**. Password awal acak (`BuatAkunAction`), wajib diganti saat login pertama (min. 8 karakter). Rate limiting: 5 gagal per kombinasi username+IP, terkunci 15 menit. |
| Role dan permission (FR-02) | `spatie/laravel-permission`. Seeder idempoten `PeranDanIzinSeeder` membuat 10 role dan 21 permission sesuai matriks PRD Bagian 6. Daftar ada di enum `App\Enums\Peran` dan `App\Enums\Izin`. |
| Penugasan (FR-02) | Tabel `wali_kelas`, `penugasan_bk`, `bidang_waka`, `penugasan_waka`, `jadwal_piket`, `piket_pengganti`; penugasan terikat `tahun_ajaran_id`. |
| Sekolah dan tahun ajaran (FR-03) | Tabel `sekolah`, `tahun_ajaran`, `semester`. Hanya satu tahun ajaran dan satu semester aktif, dijamin oleh partial unique index di database dan oleh `AktifkanTahunAjaran` / `AktifkanSemester`. |
| Audit log | Tabel `audit_log` dan `CatatAudit` (pelaku, objek, nilai lama/baru, alasan, IP, waktu). Dipakai untuk login, logout, ganti password, buat akun, pergantian tahun ajaran/semester. |
| PWA kerangka | `manifest.webmanifest`, ikon sementara (angka "6"; ganti dengan logo sekolah), `sw.js`, `offline.html`. |
| Antarmuka | Halaman `/masuk`, `/ganti-password`, `/beranda` (Livewire + Tailwind, mobile-first). Panel admin Filament di `/admin`. |

## Cara menjalankan

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm ci && npm run build
```

Tes: `vendor/bin/pest`. Lint: `vendor/bin/pint --test`. Analisis statis: `vendor/bin/phpstan analyse`.
Semua dijalankan otomatis oleh GitHub Actions (`.github/workflows/ci.yml`).

## Keputusan penting dan penyimpangan dari PRD

1. **Kolom `guru_id` dan `kelas_id` pada tabel penugasan belum memiliki foreign key.** Tabel `guru` dan `kelas` baru dibuat di Fase 2. Foreign key ditambahkan oleh migrasi Fase 2.
2. **Login "NIP" dan "email guru".** Tabel `guru` belum ada, sehingga Fase 1 mencocokkan `users.username` (diisi NIP, NIS, atau NISN) atau `users.email`. Fase 2 mengisi `username` saat akun dibuat dari impor.
3. **Login panel admin Filament memakai email** (bawaan Filament). Akun Super Admin dan TU wajib memiliki email.
4. **Akses panel admin** hanya untuk role dengan permission `akses-panel-admin` (Super Admin dan Admin/TU). Dashboard Kepala Sekolah/Waka dibangun di Fase 7.
5. **CRUD Filament untuk sekolah, tahun ajaran, dan semester belum dibuat.** Logikanya (model, aksi, aturan satu aktif) sudah ada dan teruji. Antarmuka adminnya digabung dengan CRUD data induk Fase 2.
6. **Cetak password awal per kelas (PDF, unduh sekali)** dari FR-01 belum dibuat karena membutuhkan data kelas dan siswa (Fase 2). `BuatAkunAction` sudah mengembalikan password awal satu kali untuk keperluan itu.
7. **Tes otorisasi berbasis data** ("orang tua tidak dapat membuka data anak orang lain", "guru tidak dapat mengisi sesi guru lain", "wali kelas hanya mengoreksi kelasnya") masih berstatus `todo` di `tests/Feature/PeranDanIzinTest.php` karena model terkait belum ada. Wajib dipenuhi di Fase 2 dan 4. Fase 1 menguji matriks permission dan struktur penugasan.
8. **Service worker tidak menyimpan halaman HTML** agar data pribadi tidak tertinggal di perangkat bersama. Cache data baca ditambahkan di Fase 7.
9. Workflow bawaan starter Laravel (auto-merge Dependabot, changelog, dsb.) dihapus; diganti `ci.yml`.

## Verifikasi

Saat Fase 1 ditulis, Pest dan Larastan tidak dapat terpasang di lingkungan pengembangan (unduhan paket GitHub diblokir). Sebagai gantinya migrasi dan alur login/ganti password/tahun ajaran diuji manual pada PostgreSQL 16 dengan stub sementara untuk paket Spatie. **Tes Pest dan Larastan baru terbukti setelah CI GitHub Actions hijau.**
