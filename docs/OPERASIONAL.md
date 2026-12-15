# Panduan operasional

Untuk penanggung jawab teknis (VPS Ubuntu LTS, Nginx, PHP-FPM 8.3, PostgreSQL 16, tanpa Redis). Berkas contoh siap pakai ada di folder `deploy/`. Instalasi awal: docs/DEPLOYMENT.md.

## 1. Berkas di `deploy/`
| Berkas | Dipasang ke |
|---|---|
| `pasang-server.sh` | Dijalankan sekali di server baru (`--cek` lalu `--ya`); aman diulang untuk rilis baru (ubah `REF`) |
| `nginx.conf.example` | `/etc/nginx/sites-available/namche_app` (batas laju, cache aset, blokir direktori sensitif) |
| `supervisor-namche.conf` | `/etc/supervisor/conf.d/namche-worker.conf` (satu worker antrean) |
| `crontab.example` | `/etc/cron.d/namche` (scheduler, backup, uji pemulihan bulanan, pemeriksaan kesehatan) |
| `namche-backup.sh`, `namche-pulihkan.sh` | `/usr/local/bin/` (`chmod +x`) |
| `../.env.production.example` | `/var/www/namche_app/.env` (isi nilai GANTI) |

## 2. Rutinitas
| Kapan | Tugas | Perintah / tempat |
|---|---|---|
| Otomatis tiap menit | Scheduler (pembentukan sesi 05:00, kirim WhatsApp, detak, retensi 03:30) | cron `schedule:run` |
| Otomatis tiap jam | Pemeriksaan kesehatan, hasil ke log bila bermasalah | `kesehatan:periksa --catat` |
| Harian | Lihat ringkasan: `php artisan kesehatan:periksa --perangkat` (semua `OK`); log pengiriman gagal di panel | — |
| Harian (02:15) | Backup DB + lampiran, terenkripsi, 14 hari, salin ke luar server | `namche-backup.sh` |
| Mingguan | `composer audit`, ruang disk, ukuran antrean/`failed_jobs`, kuota Fonnte | lihat §6 |
| **Bulanan** | **Uji pemulihan** ke DB sementara; perbarui dependensi + patch OS; tinjau akun admin | `namche-pulihkan.sh --uji <berkas>` |
| Awal tahun ajaran | Tahun ajaran baru, kelas, wali kelas/BK/Waka, impor siswa+jadwal; arsipkan | §8 |

## 3. Backup dan pemulihan
- Backup DB (`pg_dump`, gzip, GPG AES-256) **dan** lampiran izin (`storage/app/private`, karena tidak ada di DB). Berkas diverifikasi (dapat didekripsi dan berisi dump PostgreSQL) sebelum retensi berjalan.
- **Frasa sandi** (`/root/.namche-backup-pass`, chmod 600) wajib disimpan juga di pengelola kata sandi/brankas pemilik. Tanpa frasa sandi backup tidak dapat dibuka. Salinan di luar server (`SALIN_KE`, rclone) wajib; satu VPS yang hilang tidak boleh berarti data hilang.
- Pipeline CI menjalankan backup → pulihkan ke DB sementara → bandingkan jumlah baris pada data fiktif di setiap push, sehingga skrip diuji terus-menerus. Tetap uji di VPS sebenarnya tiap bulan.
- **Pemulihan nyata** (server baru atau data rusak):
  1. Pasang server sesuai DEPLOYMENT.md sampai `.env` dan basis data **kosong** (`createdb`).
  2. Hentikan worker: `sudo supervisorctl stop namche-worker`.
  3. `namche-pulihkan.sh --nyata /var/backups/namche/namche_db_YYYY-MM-DD_HHMM.sql.gz.gpg`
  4. Pulihkan lampiran: `gpg -d namche_lampiran_….tar.gz.gpg | tar -xz -C /var/www/namche_app/storage/app` lalu `chown -R www-data:www-data storage`.
  5. `php artisan migrate --force && php artisan db:seed --class=PeranDanIzinSeeder --force && php artisan config:cache && sudo supervisorctl start namche-worker`.
  6. Periksa `kesehatan:periksa`, masuk sebagai Super Admin, buka dashboard. **RPO** = sampai 24 jam data terakhir; **RTO** target < 2 jam.
- Kunci aplikasi (`APP_KEY`) harus sama dengan sebelumnya, atau token Fonnte yang terenkripsi tidak terbaca (isi ulang token lewat panel).

## 4. Rotasi rahasia
| Rahasia | Kapan | Cara |
|---|---|---|
| **Token Fonnte** | Dicurigai bocor, staf berganti, tiap 6–12 bulan | Dasbor Fonnte: buat/ganti token → panel *Pengaturan → WhatsApp → Pengaturan Fonnte*, isi *Token perangkat* baru → Simpan → *Cek status perangkat*. Token lama dicabut di Fonnte. Perubahan tercatat di audit log (tanpa nilai token) |
| **Password Super Admin/TU** | Staf berganti, dicurigai bocor | Panel → *Pengaturan → Akun → Data akun* → ⋮ → *Atur ulang password* (Super Admin untuk sesama Super Admin); atau `php artisan tinker` bila terkunci: `User::where('username','…')->update(['password'=>Hash::make('…')])` (lalu wajib ganti) Semua admin lupa password: di server `php artisan akun:reset-password <username atau email>` (password acak tampil sekali, wajib diganti saat masuk; dicatat di audit log) |
| **Autentikator 2FA admin** | Ponsel hilang/diganti, staf berganti | Pemilik akun memakai salah satu *kode pemulihan*; atau Super Admin lain: *Pengaturan → Akun → Data akun* → ⋮ → *Reset 2FA*; atau di server `php artisan akun:reset-2fa <username>`. Saat masuk berikutnya akun diminta menyiapkan autentikator baru |
| **Peran jabatan** (TU, Kepala Sekolah, Super Admin) | Staf pindah/pensiun, pergantian kepala sekolah | Super Admin: *Pengaturan → Akun → Data akun* → ⋮ → *Atur peran jabatan* (perubahan tercatat di audit log `akun.peran`; Super Admin terakhir tidak dapat dicabut) |
| **Password basis data** | Tiap tahun atau saat bocor | `ALTER USER namche PASSWORD '…'` → ubah `DB_PASSWORD` di `.env` → `php artisan config:cache && sudo supervisorctl restart namche-worker` → `sudo systemctl reload php8.3-fpm` |
| **APP_KEY** | Hanya bila bocor (berdampak besar) | Simpan kunci lama di `APP_PREVIOUS_KEYS`, buat kunci baru (`php artisan key:generate`), `config:cache`. Seluruh sesi login berakhir; **isi ulang token Fonnte** karena terenkripsi dengan kunci. Hapus kunci lama setelah 1 minggu |
| **Frasa sandi backup** | Staf berganti | Buat frasa baru; backup lama tetap butuh frasa lama (simpan keduanya sampai backup lama kedaluwarsa) |
| **Sertifikat TLS** | Otomatis (certbot timer) | `sudo certbot renew --dry-run` tiap kuartal |

## 5. Pemantauan dan alarm
- `php artisan kesehatan:periksa [--perangkat] [--json]`: basis data, detak penjadwal (gagal bila > 5 menit), antrean (gagal bila ada pekerjaan tertua > 15 menit = worker mati), pekerjaan gagal 24 jam, sesi hari ini terbentuk, WhatsApp (token, perangkat, kuota), disk (peringatan < 15%). Kode keluar 1 bila ada `GAGAL`. Hubungkan ke pemantau uptime (mis. cron + `curl` ke URL ping bila sukses) atau email.
- Endpoint kesehatan Laravel: `GET /up` (tanpa data) untuk pemantau uptime eksternal.
- Log: `storage/logs/laravel-YYYY-MM-DD.log` (harian, tingkat `warning`); pasang Sentry (opsional) untuk error.
- Panel admin → *WhatsApp → Log pengiriman*: kegagalan, kirim ulang. Pengaturan Fonnte menampilkan menunggu/terkirim/gagal dan peringatan.
- Ambang bertindak: lihat §7.

## 6. Perintah berguna
```bash
php artisan kesehatan:periksa --perangkat     # ringkasan kesehatan
php artisan queue:failed                      # pekerjaan gagal;  queue:retry all  untuk mengulang
php artisan sesi:bentuk 2026-12-07            # bentuk sesi hari tertentu (idempoten)
php artisan data:bersihkan                    # retensi log WhatsApp (90 hari), kode kedaluwarsa
php artisan queue:restart                     # setelah deploy
composer audit --locked && npm audit --omit=dev
```

## 7. Insiden dan tindakan
| Gejala | Kemungkinan | Tindakan |
|---|---|---|
| `penjadwal GAGAL` | Cron mati | `systemctl status cron`; periksa `/etc/cron.d/namche`; jalankan `schedule:run` manual |
| `antrean GAGAL` | Worker mati/tersangkut | `supervisorctl status`; `supervisorctl restart namche-worker`; lihat `/var/log/namche-worker.log` |
| `sesi_hari_ini GAGAL` | Pembentukan sesi tidak jalan | `php artisan sesi:bentuk`; cek hari libur dan jadwal |
| Pesan WhatsApp menumpuk "menunggu" | Di luar jam kirim, token kosong, perangkat putus | Panel *Cek status perangkat*; hubungkan ulang nomor di dasbor Fonnte; pesan tertahan otomatis dikirim setelah pulih |
| `perangkat Fonnte bermasalah` / banyak gagal | Nomor diblokir/terputus/kuota habis | Matikan pengiriman sementara (Pengaturan Fonnte → nonaktif) agar tidak menumpuk; ganti nomor/isi kuota; **jangan** mempersingkat jeda |
| Akun diduga bocor | Password lemah/dibagi | Atur ulang password (wajib ganti); periksa audit log akun itu; ganti token bila Super Admin |
| Data salah akibat kesalahan pengguna | Koreksi presensi/izin | Gunakan fitur koreksi (tercatat); pemulihan backup hanya untuk kerusakan data |
| Server lambat saat jam masuk | Pekerja PHP habis/memori | `pm.max_children`, `top`/`free`; lihat hasil uji beban di docs/UJI-BEBAN.md; tambah swap/naikkan spesifikasi |
| Disk hampir penuh | Log, backup lama, lampiran | Kurangi retensi backup lokal (sudah disalin ke luar), `journalctl --vacuum-size=200M`, bersihkan `storage/logs` |

## 8. Pergantian tahun ajaran
1. Buat tahun ajaran baru dan semester; jadikan aktif (hanya satu aktif).
2. Impor Dapodik terbaru (kelas, siswa, rombel); periksa laporan masalah. Penempatan lama diberi tanggal selesai (riwayat tetap).
3. Impor/ubah jadwal; tetapkan wali kelas, Guru BK, Waka; hari libur semester.
4. Akun siswa lulus dinonaktifkan (data presensi tetap untuk riwayat). Jalankan backup manual sebelum dan sesudah.
5. Periksa dashboard dan `kesehatan:periksa`.

## 9. Retensi data (UU PDP)
- Log pengiriman WhatsApp: 90 hari (`wa.retensi_hari`), kode verifikasi kedaluwarsa dihapus harian, `failed_jobs` 30 hari.
- **Tidak dihapus otomatis**: presensi, jurnal, izin (data akademik), audit log. Tetapkan kebijakan arsip dengan sekolah (mis. presensi 5 tahun) sebelum perangkat otomatisasi ditambah.
- Lampiran izin berisi data kesehatan: akses hanya lewat aplikasi (Policy); backup terenkripsi. Permintaan penghapusan data oleh orang tua ditangani admin lewat pengaturan data siswa dan dicatat.
