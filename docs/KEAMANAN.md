# Audit keamanan (Fase 8)

Cakupan: seluruh kode aplikasi (Laravel 13, Livewire 4, Filament 5) pada cabang pengembangan, konfigurasi, dependensi, dan alur data pribadi. Metode: tinjauan kode manual per rute/komponen/controller, `composer audit` dan `npm audit`, penelusuran SQL mentah, mass assignment, properti Livewire, unggahan, sesi/login, dan pengujian otomatis tiap temuan. **Bukan uji penetrasi pihak ketiga**; lakukan itu bila anggaran memungkinkan sebelum rilis penuh.

## Temuan dan tindak lanjut

| # | Temuan | Tingkat | Status |
|---|---|---|---|
| 1 | **19 advisori dependensi**: Filament 5.12.0 (otorisasi aksi ter-mount dapat dilewati, pengungkapan email pada login cacat, injeksi CSS palet, dll.), Livewire, Symfony (routing/http-kernel/mailer) | Tinggi | **Diperbaiki**: `filament/*` 5.12.3, `livewire` 4.4.10; `composer audit` bersih; CI lulus penuh |
| 2 | Tidak ada header keamanan di tingkat aplikasi (hanya contoh Nginx) | Sedang | **Diperbaiki**: middleware `HeaderKeamanan` (nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy, COOP, CSP dasar `frame-ancestors/base-uri/form-action/object-src`, HSTS di produksi); berlaku juga di panel admin |
| 3 | Pembatasan login hanya per akun+IP: satu IP dapat menebak banyak akun berbeda tanpa batas | Sedang | **Diperbaiki**: tambahan batas 300 kegagalan/IP/15 menit (longgar karena wifi sekolah satu IP) |
| 4 | Login: waktu respons berbeda untuk username tidak ada vs password salah (enumerasi akun) | Rendah | **Diperbaiki**: hash palsu diperiksa untuk akun tidak ada; pesan galat sama |
| 5 | Cookie sesi tidak `secure` secara bawaan; URL tidak dipaksa https | Sedang | **Diperbaiki**: bawaan `secure` aktif di `APP_ENV=production`, `URL::forceScheme('https')`, `.env.production.example` |
| 6 | `siswaId` di formulir izin harian dapat diubah dari klien (pertahanan berlapis: aksi sudah memeriksa kepemilikan) | Rendah | **Diperbaiki**: `#[Locked]` |
| 7 | `/alat/cetak-password-awal` mengubah data lewat GET (catatan dihapus setelah dibuka) sehingga dapat dipicu tautan lintas-situs | Rendah | **Dimitigasi**: `Sec-Fetch-Site: cross-site` ditolak 403; cookie `SameSite=Lax`; hanya akun berhak. Saran lanjutan: ubah menjadi POST dengan tombol konfirmasi |
| 8 | Ekspor/cetak dashboard (berat) tanpa batas laju | Rendah | **Diperbaiki**: `throttle:10,1` per pengguna |
| 9 | `.gitignore` tidak menolak `*.xlsx`, `*.sqlite`, `.env.*` | Sedang (privasi) | **Diperbaiki**; tes memastikan pola ada |
| 10 | Pemantauan operasional belum ada | Sedang | **Diperbaiki**: `kesehatan:periksa`, detak penjadwal, retensi log WhatsApp (`data:bersihkan`) |

## Pemulihan password lewat WhatsApp
Khusus akun orang tua dengan nomor terverifikasi. Respons permintaan selalu sama (tidak membocorkan akun), kode 6 digit disimpan sebagai HMAC, berlaku 10 menit, 5 kali salah mematikan kode, jeda 1 menit, maksimal 5 permintaan/jam/akun dan batas per IP; berhasil = semua sesi lama dikeluarkan dan tercatat di audit log. Akun siswa, guru, dan admin tidak dapat memakai jalur ini. Risiko yang diterima: orang yang menguasai ponsel/SIM orang tua dapat mengambil alih akun (batasi dengan memverifikasi nomor milik orang tua sendiri).

## Diperiksa dan dinyatakan aman

- **Injeksi SQL**: seluruh SQL mentah memakai binding; satu-satunya ekspresi yang disisipkan (waktu sekarang pada supervisi) dibuat aplikasi dan di-quote.
- **Mass assignment**: model memakai `$guarded = []` tetapi tidak ada `fill()/create()` dari input mentah; semua aksi memetakan field eksplisit; formulir Filament hanya menyimpan field yang dideklarasikan.
- **Otorisasi**: setiap halaman PWA memeriksa hak di `mount()`/`render()` (Policy atau pemeriksaan penugasan) dan tiap aksi memeriksa ulang di sisi server; ada tes akses silang per fase (orang tua↔anak orang lain, BK↔BK lain, wali↔kelas lain, TU↔catatan BK, dll.). Properti ID Livewire yang dapat dimanipulasi diperiksa ulang pada tiap render/aksi atau dikunci.
- **XSS**: seluruh keluaran Blade memakai `{{ }}` (escape); tes menyisipkan `<script>` pada pengumuman, catatan BK, dan nama siswa pada halaman cetak.
- **Unggahan lampiran**: tipe diperiksa dari isi berkas (finfo), maks 3 MB, disimpan di disk privat dengan nama acak, disajikan lewat controller yang memeriksa Policy dengan `nosniff`, `no-store`, dan CSP `default-src 'none'`.
- **Rahasia**: token Fonnte terenkripsi (APP_KEY) dan tidak pernah ditampilkan; kode verifikasi disimpan sebagai HMAC; password awal dicetak sekali lalu dihapus; audit log tidak memuat token, kode, atau isi catatan BK; tidak ada rahasia/data pribadi di Git (dipindai `git ls-files`).
- **Sesi**: ID sesi diregenerasi saat login, sesi dibatalkan saat keluar, remember-me tidak bawaan, `must_change_password` dipaksa middleware.
- **Ekspor Excel**: OpenSpout menulis string sebagai teks (bukan rumus), sehingga nama berawalan `=` tidak menjadi rumus.

## Spam judi online dan iklan

Aplikasi tertutup (tanpa pendaftaran umum, semua halaman perlu login, tidak diindeks mesin pencari), sehingga jalur spam hanya lewat akun sah atau penyusupan. Lapisan pertahanan:

- **Masukan**: `PenyaringKonten` menolak tautan dan frasa judi/iklan (termasuk yang disamarkan) pada semua teks bebas; pengumuman staf boleh bertautan resmi.
- **Keluaran**: Blade di-escape; tidak ada tampilan HTML/markdown dari masukan pengguna; pesan WhatsApp menyembunyikan isian pengguna yang bertautan/beriklan; kode verifikasi dibatasi per akun dan per nomor tujuan.
- **Peramban**: CSP membatasi sumber ke domain sendiri; `X-Robots-Tag: noindex` dan `robots.txt` melarang indeks; tidak ada sumber daya pihak ketiga (font dan avatar dihosting sendiri).
- **Server**: nginx hanya mengeksekusi `index.php`; unggahan disimpan di disk privat; pemeriksaan kesehatan `berkas_publik` mendeteksi berkas asing/skrip PHP di `public/`.
- **Rantai pasok**: `composer audit` dan `npm audit --omit=dev` bersih pada rilis ini; perbarui dependensi tiap bulan.
- **Bila situs diretas**: ganti semua password dan `APP_KEY`, periksa `git status` di server (perubahan yang tak dikenal), jalankan `php artisan kesehatan:periksa`, dan pulihkan dari backup.

Catatan: ini pengerasan berlapis, bukan uji penetrasi oleh pihak ketiga.

## Risiko yang diterima / perlu perhatian pemilik

1. **CSP mengizinkan skrip inline dan `eval`** (dibutuhkan Livewire/Alpine/Filament), tetapi **semua sumber dibatasi ke domain sendiri** (`default-src 'self'`, tanpa bingkai, tanpa koneksi keluar), sehingga skrip atau iklan pihak ketiga tidak dapat dimuat. Pertahanan utama tetap escape keluaran. `CSP_KETAT=false` mengembalikan CSP lama bila ada yang terblokir.
2. **Salinan offline di perangkat**: lihat docs/FASE-7.md; tekan *Keluar* di perangkat bersama.
3. **Fonnte memakai WhatsApp tidak resmi**: nomor pengirim dapat diblokir; pantau perangkat dan siapkan nomor cadangan.
4. **Autentikasi dua langkah (2FA) admin sudah wajib** (`WAJIB_2FA_ADMIN=true`, bawaan): akun Super Admin/TU harus menyiapkan aplikasi autentikator (Google Authenticator, Aegis, dsb.) sebelum memakai `/admin`, dan menerima kode pemulihan sekali pakai. Rahasia 2FA tersimpan terenkripsi (APP_KEY). Sesi yang dibuat lewat `/masuk` (aplikasi guru) tidak melewati tantangan kode, sehingga membuka `/admin` dari sesi itu memaksa keluar dan masuk ulang di halaman panel. Sisa risiko: ponsel autentikator hilang → Super Admin lain mereset 2FA di *Pengaturan → Akun → Data akun*, atau `php artisan akun:reset-2fa <username>` di server.
5. **Biaya hash bcrypt 10 (bukan 12) di produksi** demi kapasitas lonjakan login (lihat docs/UJI-BEBAN.md); sesi 8 jam. Bila password tertebak offline setelah kebocoran basis data, bcrypt 10 sedikit lebih cepat dipecahkan; mitigasi: password awal acak, batas laju, backup terenkripsi, 2FA admin (wajib).
6. **Batas kegagalan login per akun bersifat per IP**: penyerang terdistribusi dengan banyak IP dapat menebak password lemah. Password awal dibuat acak; kebijakan minimal 8 karakter berlaku saat ganti. Pertimbangkan daftar password umum terlarang.
7. **Backup berisi data pribadi**: dienkripsi GPG; frasa sandi harus disimpan terpisah dari server.

## Daftar periksa sebelum produksi

- [ ] `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning` (lihat `.env.production.example`).
- [ ] HTTPS aktif (certbot) dan HSTS terlihat di respons; `php artisan about` tanpa peringatan.
- [ ] `composer audit` dan `npm audit --omit=dev` bersih pada hari rilis; perbarui dependensi tiap bulan.
- [ ] Akun Super Admin: password panjang unik, tidak dibagi; nonaktifkan akun admin yang tidak dipakai.
- [ ] Firewall: hanya 80/443 dan SSH (kunci publik, tanpa password); PostgreSQL hanya `127.0.0.1`.
- [ ] Backup berjalan, salinan di luar server, **uji pemulihan** lulus (`deploy/namche-pulihkan.sh --uji`).
- [ ] `php artisan db:seed --class=PeranDanIzinSeeder --force` setelah tiap rilis yang menambah permission.
- [ ] Token Fonnte diisi lewat panel (bukan `.env`); *Cek status perangkat* terhubung.
