# Panduan impor data awal

Urutan mengisi data master dari nol sampai siap uji coba. Semua langkah lewat panel admin (`/admin`) oleh **Admin/TU atau Super Admin**, kecuali yang bertanda *server*. Setiap impor menampilkan **pratinjau** lebih dulu: tidak ada data berubah sebelum tombol **Terapkan** ditekan, dan mengunggah ulang berkas yang sama tidak membuat data ganda.

> Berkas berisi data pribadi (guru, siswa) **jangan** dimasukkan ke repositori Git atau dikirim lewat kanal terbuka.

## 0. Persiapan (server)
```bash
cd /var/www/namche_app
git pull origin main
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan optimize:clear
```
Lalu di panel: **Periode akademik → Tahun ajaran dan semester**: buat dan **aktifkan** satu tahun ajaran dan satu semester. Buat juga **akun Super Admin kedua** (Pengaturan → Akun → *Buat akun staf*) sebagai cadangan; bila semua admin lupa password: `sudo -u www-data php artisan akun:reset-password <username>` di server.

## 1. Impor (menu Impor Dapodik → Impor baru)
Urutan penting: setiap langkah memakai data langkah sebelumnya.

| # | Jenis data | Berkas | Catatan |
|---|---|---|---|
| 1 | Daftar guru | Ekspor Dapodik PTK, atau *Template guru (GTT)* | Akun guru dibuat otomatis; kolom **Agama** terbaca bila ada |
| 2 | Karyawan/PTT *(bila ada)* | *Template karyawan* | NIK 16 digit |
| 3 | Daftar peserta didik | Ekspor Dapodik peserta didik + rombel | Membentuk kelas (X E-1 dst.), siswa, dan data orang tua |
| 4 | Mata pelajaran *(opsional)* | *Template mata pelajaran* | Bila dilewati, mapel dibuat otomatis saat impor jadwal |
| 5 | Jam pelajaran | *Template jam pelajaran* | Lihat bagian "Jam per hari" di bawah |
| 6 | Kalender pendidikan | *Template kalender pendidikan* | Libur dan kegiatan; libur dijabarkan ke hari libur per tanggal |
| 7 | Jadwal pelajaran | **XML aSc Timetables** (atau CSV) | Jam ke- harus sudah ada (langkah 5); lihat "Pelajaran agama" |
| 8 | Ruang *(opsional)* | *Template ruang* | |
| 9 | Penugasan | *Template penugasan guru* | Wali kelas, Guru BK, Waka, guru piket |

Setelah langkah 7: **Penugasan → Guru mengajar → Buat dari jadwal** membuat penugasan (guru, kelas, mapel) dan daftar mapel tiap guru dari jadwal. Aman diulang.

### Jam per hari (Senin–Kamis dan Jumat)
Template jam punya kolom **Hari** (*Setiap hari*, *Senin-Kamis*, *Jumat*, atau rentang lain; kosong = setiap hari) dan jenis **Pelajaran**, **Istirahat**, **Kegiatan** (tadarus, senam, semutlis; tidak dijadwalkan). Nomor jam ke- boleh sama untuk kelompok hari berbeda. Jam yang tumpang tindih pada hari yang sama ditolak. Mengunggah ulang jam yang sudah dipakai jadwal **memindahkan jadwal otomatis** ke jam yang berlaku pada harinya.

### Pelajaran agama dibagi per agama
1. Isi **Agama** setiap guru Pendidikan Agama (Data Induk → Guru; atau otomatis dari kolom Agama di impor PTK).
2. Impor aSc: pelajaran agama yang diajar beberapa guru dipecah menjadi satu jadwal per guru (kolom *Untuk siswa beragama*) bila semua guru dikenali dan agamanya berbeda. Bila tidak, hanya guru pertama yang dicatat dan peringatan menyebut gurunya.
3. Presensi pelajaran agama hanya menampilkan siswa seagama. Pastikan **agama siswa** terisi (dari Dapodik); siswa tanpa agama atau agamanya tak punya guru muncul di laporan kelengkapan (tingkat *Perlu*).

### Template penugasan
Kolom: *Jenis Penugasan* (Wali Kelas, Guru BK, Waka, Guru Piket), *Guru* (nama tanpa gelar boleh, NIP, NIK, atau kode aSc), *Kelas* (BK boleh beberapa, pisah titik koma), *Bidang Waka*, *Hari Piket* (boleh beberapa). Satu kelas hanya satu wali: wali lama diganti dan dicatat sebagai peringatan. Akun guru otomatis mendapat peran yang sesuai.

## 2. Periksa kelengkapan
Panel: **Data Induk → Kelengkapan data**, atau di server:
```bash
sudo -u www-data php artisan data:periksa
```
Targetnya **tidak ada temuan tingkat *Perlu***. Temuan *Saran* (mis. nomor WhatsApp, NIS, piket kosong) dilengkapi bertahap. Laporan hanya membaca data dan dapat dijalankan kapan saja.

## 3. Cetak password awal
**Pengaturan → Akun → Password awal**: daftar per kelompok hanya dapat dibuka **sekali**; simpan sebagai PDF di tempat aman dan bagikan tertutup per orang.

## 4. Bila ada masalah
| Gejala | Penyebab umum | Tindakan |
|---|---|---|
| Impor aSc gagal: "Jam pelajaran ke-… belum ada" | Jam belum diimpor, atau hanya untuk sebagian hari | Impor *Template jam pelajaran* dengan jam untuk semua hari yang dipakai aSc (Jumat berbeda dari Senin–Kamis) |
| Guru/kelas "tidak ditemukan" | Nama beda penulisan, atau guru belum diimpor | Impor guru lebih dulu; tulis NIP/NIK/kode aSc. "10 E-1" otomatis = "X E-1" |
| Peringatan "belum diisi agamanya" | Guru agama belum punya isian Agama | Isi di Data Induk → Guru, lalu impor aSc ulang (jadwal lama diambil alih, tidak ganda) |
| Entri guru aSc berisi dua nama ("A / B") | Dua orang digabung di aSc | Pisahkan di aSc, atau daftarkan sebagai dua guru |
| Siswa tidak muncul di presensi agama | Agama siswa kosong atau tak dikenal | Lengkapi di Dapodik lalu impor ulang peserta didik |
| Lupa password admin | | `sudo -u www-data php artisan akun:reset-password <username>` di server |
