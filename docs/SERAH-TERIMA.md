# Checklist serah terima pemasangan pertama

Gunakan dokumen ini saat memasang aplikasi pertama kali di VPS dan menyerahkannya kepada sekolah. Centang tiap butir hanya setelah **bukti**-nya terlihat. Rujukan rinci: [DEPLOYMENT.md](DEPLOYMENT.md), [OPERASIONAL.md](OPERASIONAL.md), [KEAMANAN.md](KEAMANAN.md), [UJI-BEBAN.md](UJI-BEBAN.md), [UJI-COBA.md](UJI-COBA.md), [PANDUAN-PENGGUNA.md](PANDUAN-PENGGUNA.md).

Peran: **P** = pemilik/Kepala Sekolah (keputusan, penerima), **T** = pelaksana teknis, **U** = tata usaha (admin harian).
Urutan yang disarankan: pasang dan uji di **staging** (domain/subdomain terpisah, data fiktif) → lulus bagian 0–11 → ulangi di produksi tanpa `beban:*` → uji coba 2–3 kelas.

## 0. Keputusan dan bahan sebelum mulai (H-14)
| ☐ | Butir | Peran | Bukti |
|---|---|---|---|
| ☐ | VPS Ubuntu LTS (2 core, 2 GB RAM, disk ≥ 40 GB) aktif; akses SSH dengan kunci publik | P/T | `ssh` berhasil; `lsb_release -a` |
| ☐ | Domain/subdomain (mis. `sekolah.sman6…sch.id`) mengarah ke IP VPS; staging di subdomain lain | P/T | `dig +short <domain>` |
| ☐ | Nomor WhatsApp **khusus sekolah** (bukan nomor pribadi) + akun Fonnte, paket dan kuota sesuai perkiraan pesan (lihat UJI-BEBAN.md) | P | Dasbor Fonnte: perangkat terhubung |
| ☐ | Penanggung jawab data pribadi ditunjuk; surat pemberitahuan/persetujuan orang tua disiapkan | P | Dokumen |
| ☐ | Keputusan kebijakan: lama arsip presensi/izin, retensi log WhatsApp (bawaan 90 hari) | P | Catatan keputusan |
| ☐ | Setiap admin (Super Admin/TU) punya ponsel dengan aplikasi autentikator (Google Authenticator/Aegis/Microsoft Authenticator) — 2FA panel admin **wajib** | P | Daftar admin + ponsel |
| ☐ | Keputusan teknis tercatat: `BCRYPT_ROUNDS=10`, sesi 8 jam (alasan di UJI-BEBAN.md) — setuju/ubah | P/T | Catatan keputusan |
| ☐ | Berkas Dapodik asli (guru, peserta didik) dan jadwal (CSV) tersedia **di komputer TU**, tidak dikirim lewat chat/Git | U | Berkas ada, disimpan terenkripsi |
| ☐ | Pengelola kata sandi/brankas untuk rahasia (bagian 13) disepakati | P/T | Brankas dibuat |

> **Jalan pintas bagian 1–5 (dan akun pertama di bagian 6):** pada Ubuntu 24.04 baru jalankan `deploy/pasang-server.sh` (ringkasan di bawah). Skrip memasang paket, swap, firewall, PostgreSQL, PHP-FPM, Nginx, HTTPS, aplikasi, worker, cron, dan skrip backup, lalu mencetak ringkasan. Setelah itu tetap **periksa bukti** tiap butir di bagian 1–5, karena hasil skrip harus dipastikan, bukan dipercaya.
> ```bash
> git clone https://github.com/abdulrahman777-id/namche_app && cd namche_app && git checkout <tag>
> sudo DOMAIN=staging.sman6.sch.id EMAIL=admin@sman6.sch.id REF=<tag> ADMIN_NAMA="Admin" ADMIN_USERNAME=admin ADMIN_EMAIL=admin@sman6.sch.id bash deploy/pasang-server.sh --cek   # periksa prasyarat dulu
> sudo ... bash deploy/pasang-server.sh --ya
> ```
> Rahasia hasil pemasangan ada di `/root/.namche-rahasia` (salin ke brankas). Skrip **tidak** mengubah konfigurasi SSH.

## 1. Server dasar
| ☐ | Butir | Bukti |
|---|---|---|
| ☐ | Pembaruan OS; zona waktu `Asia/Jakarta` (`timedatectl`); NTP aktif | `timedatectl` |
| ☐ | Pengguna non-root untuk deploy; SSH hanya kunci, login root/password dimatikan | `sshd -T \| grep -E "permitrootlogin\|passwordauthentication"` |
| ☐ | Firewall: hanya 22 (idealnya dibatasi IP), 80, 443 | `sudo ufw status` |
| ☐ | Swap 2 GB, `vm.swappiness=10` | `free -m`, `swapon --show` |
| ☐ | Paket dasar terpasang (DEPLOYMENT.md §1), Composer dan Node.js LTS | `php -v` (8.3), `composer -V`, `node -v` |
| ☐ | Pembaruan keamanan otomatis (`unattended-upgrades`) | `systemctl status unattended-upgrades` |

## 2. PostgreSQL 16
| ☐ | Butir | Bukti |
|---|---|---|
| ☐ | Pengguna dan basis data aplikasi (`namche` / `namche_app`), kata sandi kuat | `psql -U namche -h 127.0.0.1 namche_app -c "select 1"` |
| ☐ | Hanya mendengarkan `127.0.0.1` | `ss -ltnp \| grep 5432` |
| ☐ | Penalaan ringan (`shared_buffers=256MB`, `max_connections=40`, dst.) dan restart | `SHOW shared_buffers;` |

## 3. PHP-FPM, Nginx, HTTPS
| ☐ | Butir | Bukti |
|---|---|---|
| ☐ | Pool `pm=ondemand`, `max_children=8`; `memory_limit=256M`, `upload_max_filesize=20M`, `post_max_size=24M`, OPcache aktif | `php-fpm8.3 -tt \| grep -E "pm\.\|memory"` |
| ☐ | Nginx memakai `deploy/nginx.conf.example` (server_name diganti), `nginx -t` lulus, situs aktif | `sudo nginx -t` |
| ☐ | Sertifikat Let's Encrypt terpasang; pembaruan otomatis | `sudo certbot renew --dry-run` |
| ☐ | HTTP dialihkan ke HTTPS; header keamanan dan HSTS terlihat | `curl -sI https://<domain>/masuk` |

## 4. Aplikasi
```bash
sudo mkdir -p /var/www/namche_app && sudo chown $USER /var/www/namche_app
git clone https://github.com/abdulrahman777-id/namche_app /var/www/namche_app && cd /var/www/namche_app
git checkout <tag/commit rilis yang disepakati>     # jangan menjalankan cabang kerja
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.production.example .env && php artisan key:generate   # lalu isi nilai GANTI
php artisan migrate --force
php artisan db:seed --class=PeranDanIzinSeeder --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo chown -R www-data:www-data storage bootstrap/cache
```
| ☐ | Butir | Bukti |
|---|---|---|
| ☐ | `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` https, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`, kredensial DB; **tidak ada token Fonnte** | `php artisan about` |
| ☐ | `.env` hanya terbaca pemilik/www-data (`chmod 640`), tidak masuk Git | `ls -l .env`; `git status` bersih |
| ☐ | Migrasi dan seeder sukses; 10 peran terbentuk | `php artisan tinker --execute="echo Spatie\Permission\Models\Role::count();"` → 10 |
| ☐ | Halaman `/masuk` terbuka lewat HTTPS dengan logo dan warna sekolah; `/up` menjawab 200 | Peramban / `curl -s -o /dev/null -w "%{http_code}" https://<domain>/up` |
| ☐ | `public/build` ada; `storage/app/private` ada dan **tidak** dapat diakses dari web | `curl -I https://<domain>/storage/app/private` → 404/403 |

## 5. Proses latar
| ☐ | Butir | Bukti |
|---|---|---|
| ☐ | Worker antrean (`deploy/supervisor-namche.conf`), **satu** proses, autostart | `sudo supervisorctl status namche-worker` → RUNNING |
| ☐ | Cron `deploy/crontab.example` di `/etc/cron.d/namche` (scheduler, backup, uji pulih, kesehatan) | `cat /etc/cron.d/namche` |
| ☐ | Scheduler hidup: detak terbaca | `php artisan schedule:list`; `php artisan kesehatan:periksa` → baris `penjadwal` OK dalam ±2 menit |

## 6. Akun pertama dan data awal
**Jalur A — seeder (`migrate:fresh --seed`)**: membuat Super Admin `admin.sekolah` / `admin@sman6.sch.id` (login panel memakai **email**). Password awalnya diserahkan terpisah oleh pelaksana teknis (di repositori hanya tersimpan hash-nya, karena repositori publik). Saat masuk pertama wajib ganti password dan menyiapkan 2FA; segera setelah itu **ganti email** akun ini bila perlu dan buat Super Admin kedua. Seeder aman dijalankan ulang (akun yang sudah ada tidak diubah).
> ⚠️ `migrate:fresh` **menghapus seluruh data**. Pakai hanya pada pemasangan pertama yang masih kosong; setelah ada data sungguhan gunakan `php artisan migrate --force` saja.

**Jalur B — perintah** (password acak baru, tampil sekali):
```bash
php artisan akun:buat-superadmin "Nama Admin" admin.sekolah admin@sman6.sch.id   # password awal tampil SATU kali
```
| ☐ | Butir | Peran | Bukti |
|---|---|---|---|
| ☐ | Super Admin pertama dibuat; masuk di `/admin` (login pakai **email**), pindai kode QR dengan aplikasi autentikator, **simpan kode pemulihan** di brankas, password diganti | T/P | Panel admin terbuka; kolom 2FA ✓ di *Akun dan peran* |
| ☐ | Akun Super Admin kedua untuk cadangan (orang berbeda): panel → *Akun → Akun dan peran* → *Buat akun staf* (atau beri peran ke akun guru yang ada) | P | Dapat masuk dengan 2FA |
| ☐ | Akun Admin/TU dibuat lewat *Buat akun staf* (email wajib); Kepala Sekolah diberi peran lewat *Atur peran jabatan* setelah impor guru | P/U | Kolom *Peran* sesuai |
| ☐ | Identitas sekolah (nama, NPSN, alamat, kontak) | U | Panel → Pengaturan → Data sekolah |
| ☐ | Tahun ajaran dan semester **aktif** (hanya satu), tanggal benar | U | Panel → Tahun ajaran/Semester |
| ☐ | Jam pelajaran global (jam ke-1…, istirahat), hari libur | U | Panel → Jam pelajaran/Hari libur |
| ☐ | **Impor Dapodik guru**: pratinjau → periksa laporan masalah → terapkan; hitung guru sesuai | U | Jumlah guru = berkas; unduh *laporan masalah* kosong/dijelaskan |
| ☐ | **Impor Dapodik peserta didik** (siswa, rombel, orang tua, akun otomatis) | U | Jumlah siswa/kelas = berkas; tidak ada siswa ganda |
| ☐ | Impor jadwal CSV (pratinjau → terapkan), tanpa bentrok guru | U | Panel → Jadwal pelajaran |
| ☐ | Jadwal piket tetap; wali kelas, Guru BK, Waka (bidang Kurikulum/Kesiswaan) ditetapkan | U | Panel → penugasan |
| ☐ | Cetak password awal per kelas (**hanya bisa dibuka sekali**), simpan PDF, bagikan tertutup per orang, hapus berkas sementara | U | PDF ada; halaman cetak kedua kali = kosong |
| ☐ | Akun guru piket/Waka/Kepala Sekolah punya peran benar (cek satu per jenis) | U/T | Masuk dan menu sesuai peran |
| ☐ | Sesi hari ini terbentuk (hari sekolah) | T | `php artisan sesi:bentuk` / panel → Sesi pembelajaran |
| ☐ | Pengaturan: batas guru isi (H+1), izin susulan (H+3), ambang alpa (3 hari/30 hari) sesuai keputusan sekolah | P/U | Panel → Pengaturan |

> **Catatan privasi**: berkas Dapodik `.xlsx` tidak boleh disalin ke repositori, server, atau tangkapan layar; hapus dari komputer bersama setelah impor.

## 7. WhatsApp (Fonnte)
| ☐ | Butir | Peran | Bukti |
|---|---|---|---|
| ☐ | Panel → WhatsApp → Pengaturan Fonnte: token diisi; jam kirim 06.00–20.00, jeda 5–15 detik, wajib verifikasi diputuskan | T/P | Token tampil `••••` |
| ☐ | **Cek status perangkat** = terhubung; kuota terlihat | T | Notifikasi hijau |
| ☐ | **Kirim pesan uji** ke nomor T dan diterima | T | Pesan masuk di ponsel |
| ☐ | Templat pesan ditinjau (bahasa, nama sekolah) dan diaktifkan per kejadian | P/U | Pratinjau |
| ☐ | Uji alur orang tua: login → verifikasi nomor (kode diterima) → izin → pesan keputusan diterima | T/U | Pesan diterima |
| ☐ | Alpa di sesi uji → pesan ke nomor terverifikasi **saja** (di jam kirim) | T | Log pengiriman: terkirim |
| ☐ | Pemahaman risiko: nomor dapat diblokir; **jangan** mempersingkat jeda; prosedur matikan pengiriman (OPERASIONAL §7) | P/T/U | Dibaca bersama |

## 8. Backup dan pemulihan
| ☐ | Butir | Bukti |
|---|---|---|
| ☐ | `namche-backup.sh` dan `namche-pulihkan.sh` di `/usr/local/bin`, frasa sandi di `/root/.namche-backup-pass` (chmod 600) **dan di brankas** | `ls -l` |
| ☐ | Backup manual pertama sukses (DB + lampiran) | `sudo /usr/local/bin/namche-backup.sh` → "backup ok" |
| ☐ | Salinan keluar server berjalan (`SALIN_KE`/rclone) dan berkas terlihat di tujuan | Daftar berkas di tujuan |
| ☐ | **Uji pemulihan lulus** pada backup itu | `sudo namche-pulihkan.sh --uji <berkas>` → "UJI PEMULIHAN LULUS" |
| ☐ | Pemulihan nyata pernah dilatih di server cadangan/staging (minimal sekali) oleh T dan pendamping | Catatan waktu pulih (target < 2 jam) |

## 9. Pemantauan
| ☐ | Butir | Bukti |
|---|---|---|
| ☐ | `php artisan kesehatan:periksa --perangkat` semua OK (peringatan dipahami) | Keluaran |
| ☐ | Pemantau uptime eksternal pada `https://<domain>/up`, alarm ke email/WhatsApp T dan U | Uji dengan mematikan sementara Nginx di staging |
| ☐ | Log harian berjalan di `storage/logs`; ruang disk > 15% | `df -h` |
| ☐ | (Opsional) Sentry untuk galat aplikasi | Galat uji muncul |

## 10. Keamanan akhir
Ulangi daftar periksa di [KEAMANAN.md](KEAMANAN.md) dan tambahkan:
| ☐ | Butir | Bukti |
|---|---|---|
| ☐ | `composer audit --locked` dan `npm audit --omit=dev` bersih pada hari rilis | Keluaran |
| ☐ | Tidak ada akun/kata sandi bawaan, akun uji (`beban*`), atau data fiktif di produksi | `select count(*) from users where username like 'beban%'` → 0 |
| ☐ | Hanya Super Admin yang dapat membuka Pengaturan Fonnte; TU tidak (uji dengan akun TU) | 403 |
| ☐ | Catatan BK: Super Admin/TU **tidak** dapat membaca (uji) | 403 |
| ☐ | Orang tua A tidak dapat membuka anak orang tua B (ubah ID di URL `/izin/{id}`) | 403/404 |
| ☐ | Salah password 5 kali → terkunci 15 menit | Pesan terkunci |
| ☐ | Header keamanan dan HSTS ada; `APP_DEBUG=false` (halaman galat tidak menampilkan jejak) | `curl -sI`; buka URL ngawur |
| ☐ | Pemindaian SSL (mis. ssllabs) nilai A | Tangkapan hasil |

## 11. Uji penerimaan (UAT) di lingkungan terpasang
Dikerjakan oleh pengguna sebenarnya (U + 2 guru + 1 wali kelas + 1 siswa + 1 orang tua) dengan akun uji **di staging**:
| ☐ | Skenario | Lulus bila |
|---|---|---|
| ☐ | Guru mengisi sesi dari ponsel sendiri | ≤ 2 menit; presensi dan jurnal tersimpan |
| ☐ | Alpa → WhatsApp orang tua | Pesan diterima ≤ 15 menit (jam kirim) |
| ☐ | Izin harian (orang tua, foto surat) → wali kelas setuju → presensi terisi otomatis | Status dan lencana izin benar |
| ☐ | Izin per jam (siswa) → guru pengajar + guru piket setuju | Presensi jam itu = izin tidak ikut |
| ☐ | Guru berhalangan → Waka Kurikulum tugaskan pengganti | Pengganti dapat mengisi |
| ☐ | Wali kelas koreksi presensi | Tercatat di audit log (nilai lama/baru, alasan) |
| ☐ | Kepala Sekolah: dashboard, supervisi, unduh Excel, cetak PDF | Angka sesuai catatan manual |
| ☐ | Pengumuman ke 1 kelas (dengan WhatsApp) | Hanya sasaran melihat; nomor terverifikasi menerima |
| ☐ | Orang tua lupa password → **Lupa password?** → kode WhatsApp → masuk dengan password baru | Kode diterima, password lama tidak berlaku lagi |
| ☐ | Mode offline di ponsel siswa/orang tua | Pita offline; salinan terakhir tampil; **Keluar** membersihkan |
| ☐ | Pasang ke layar utama (Android dan iPhone) | Ikon dan layar penuh |

## 12. Uji beban dan pemulihan di staging
| ☐ | Butir | Bukti |
|---|---|---|
| ☐ | `beban:siapkan --siswa=1300 --guru=80 --kelas=36 --jam=6 --hari=170` lalu `beban:agregat` | Semua < 2 detik |
| ☐ | `tools/uji-beban.mjs` dengan `RAMP=600` dari jaringan lain: LULUS (galat ≤ 1%, p95 ≤ 3 dtk) | Keluaran dan `hasil.json` |
| ☐ | Pantau memori: swap tidak terus naik; `pm.max_children` memadai | `free -m`, `htop` |
| ☐ | `beban:bersihkan` dijalankan; **tidak pernah** dijalankan di produksi | `select count(*) from kelas where nama like 'UJI %'` → 0 |

## 13. Rahasia dan pemegangnya
Isi dan simpan di brankas; salinan kertas tertutup di tempat aman sekolah untuk dua butir pertama.
| Rahasia | Pemegang utama | Pemegang cadangan | Lokasi |
|---|---|---|---|
| Frasa sandi backup | ________ | ________ | Brankas + amplop tersegel |
| `APP_KEY` (salinan `.env`) | ________ | ________ | Brankas |
| Kata sandi Super Admin #1 / #2 | ________ | ________ | Brankas |
| Kunci SSH / akses VPS (penyedia, domain, DNS) | ________ | ________ | Brankas |
| Kata sandi basis data | ________ | ________ | Brankas |
| Akun Fonnte (login dasbor, token) | ________ | ________ | Brankas |
| Akun penyedia VPS dan domain, kontak penyedia | ________ | ________ | Brankas |

## 14. Pelatihan dan serah terima
| ☐ | Butir | Peran |
|---|---|---|
| ☐ | Pelatihan guru 45 menit, wali kelas 30 menit, TU 2 jam (impor, akun, pengumuman, perizinan), Kepala Sekolah/Waka 30 menit | T → semua |
| ☐ | PANDUAN-PENGGUNA.md dibagikan; pesan "tekan Keluar di perangkat bersama" disampaikan | U |
| ☐ | TU dilatih rutinitas OPERASIONAL §2 (harian/mingguan) dan §7 (insiden); T dilatih pemulihan dan rotasi token | T → U |
| ☐ | Kanal bantuan (grup WhatsApp guru + nomor TU) dan jam layanan ditetapkan; **jalur eskalasi ke T** dan waktu respons disepakati | P |
| ☐ | Akses repositori (read) dan dokumentasi diserahkan; pemilik akun GitHub/organisasi ditetapkan | T → P |
| ☐ | Rencana pemeliharaan: perbarui dependensi bulanan, uji pulih bulanan, tinjau akun admin, pergantian tahun ajaran (OPERASIONAL §8) | P/T |

## 15. Go / No-go produksi dan uji coba
Go bila **semua** butir bagian 0–12 tercentang tanpa pengecualian, atau pengecualiannya tertulis dan diterima P.
| ☐ | Butir |
|---|---|
| ☐ | Bagian 0–12 lengkap; temuan terbuka (jika ada) dicatat dengan pemilik dan tenggat |
| ☐ | Pemasangan produksi memakai tag rilis yang sama dengan staging; staging dibiarkan sebagai tempat uji |
| ☐ | Uji coba 2–3 kelas dimulai sesuai [UJI-COBA.md](UJI-COBA.md) dengan sistem lama tetap berjalan paralel |
| ☐ | Rencana mundur (rollback) dipahami: matikan WhatsApp, kembali ke cara lama, data uji coba tetap sah |

**Rilis berikutnya** (setelah serah terima): `git fetch && git checkout <tag>` → `composer install --no-dev --optimize-autoloader` → `npm ci && npm run build` → `php artisan migrate --force` → `php artisan db:seed --class=PeranDanIzinSeeder --force` → `config:cache route:cache view:cache` → `php artisan queue:restart` → `kesehatan:periksa`. Rollback kode: checkout tag sebelumnya + `queue:restart` (migrasi tidak dibalik otomatis; backup sebelum rilis).

### Tanda tangan serah terima
| | Nama | Tanggal | Tanda tangan |
|---|---|---|---|
| Pelaksana teknis (T) | | | |
| Tata usaha (U) | | | |
| Kepala Sekolah / pemilik (P) | | | |
