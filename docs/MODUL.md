# Modul aplikasi

Aplikasi dibagi menjadi modul. Tujuannya: setiap pengguna hanya melihat menu modul yang relevan, dan modul baru
(BK lanjutan, UKS, peminjaman ruang, perpustakaan) dapat ditambah tanpa mengubah modul lain.

## Cara kerja
- **Daftar modul ada di kode**: `app/Services/Modul/RegistriModul.php` (satu `DefinisiModul` per modul: kunci, nama,
  deskripsi, role otomatis, apakah dapat ditugaskan per akun, role modul).
- **Database hanya menyimpan keadaan**: tabel `modul` (saklar; baris yang tidak ada dianggap menyala) dan
  `modul_pengguna` (modul yang ditugaskan per akun).
- Pengguna **memakai** sebuah modul bila modulnya menyala dan: ia memegang salah satu role otomatis modul
  (`'*'` = semua pengguna; Super Admin selalu), atau modul itu ditugaskan kepadanya di Akun → Atur modul.
- Izin di dalam modul tetap role + Policy seperti biasa. Modul hanya menjawab "apakah modul ini tersedia untuk saya".

## Tempat modul diterapkan
| Lapisan | Cara |
|---|---|
| Menu aplikasi (beranda, navigasi bawah) | `MenuAplikasi` memeriksa modul tiap menu |
| Alamat aplikasi | middleware `modul:<kunci>` di `routes/web.php` (403 bila tidak tersedia) |
| Menu panel admin | `canAccess()` resource memanggil `AksesModul::punyaSaya()` |
| Widget dasbor | `canView()` widget |

## Menambah modul baru
1. Tambahkan `DefinisiModul` di `RegistriModul::bawaan()` (dan role/izinnya di `Peran`, `Izin`, `PeranDanIzinSeeder`).
2. Bungkus rute dengan `middleware('modul:kunci')`, beri menu di `MenuAplikasi` dan/atau resource panel admin
   dengan pemeriksaan modul yang sama.
3. Tambahkan tes di `tests/Feature/ModulTest.php` dan perbarui `MatriksPeranMenuTest` bila hak akses berubah.
4. Rilis: `migrate` + `db:seed --class=PeranDanIzinSeeder`. Modul baru langsung menyala; matikan di Pengaturan → Modul bila belum siap.

## Panel pemantauan (`/pemantauan`)
Panel desktop kedua untuk Kepala Sekolah dan Waka (izin `akses-panel-pemantauan`), terpisah dari panel admin. Akunnya
harus punya email (Akun → Atur email) dan menyiapkan autentikasi dua langkah saat masuk pertama. Isinya mengikuti
modul Presensi dan jurnal; bila modul dimatikan, halamannya hilang. Cakupan data ditentukan `LingkupSupervisi`
(penuh: Kepala Sekolah, Super Admin, Waka Kurikulum; tindak lanjut: Waka lain, TU).

## Aturan sesi terisi dan jam kosong
Sesi dihitung **terisi** (guru mengajar) bila presensi dan kemajuan kelas tersimpan. Sesi yang jam selesainya
lewat tanpa itu adalah **jam kosong**. Satu sumber aturan: `SesiPembelajaran::terisiLengkap()` / scope `terisiLengkap`
dan `belumLengkap`, serta ekspresi SQL `SupervisiSesi::kasus()` yang dipakai supervisi dan rekap bulanan per guru.

## Izin tidak mengajar guru
Diajukan guru (`/izin-mengajar`), diputuskan Kepala Sekolah di panel pemantauan; Waka Kurikulum hanya bila
Kepala Sekolah menyalakan delegasi (`PenyetujuIzinMengajar`). Izin berstatus disetujui menutup sesi yang lewat tanpa
terisi menjadi kategori `izin` (ekspresi `SupervisiSesi::kasus()`), sehingga tidak menjadi jam kosong; persen mengajar
pada rekap tidak memasukkan sesi berizin sebagai pembagi. Batas: sesudah hari H paling lama 3 hari
(`AjukanIzinMengajar::BATAS_HARI_SESUDAH`), rentang paling panjang 14 hari.

## Notifikasi WhatsApp dan lampiran izin mengajar
`PemberitahuanWaGuru` (di samping `PemberitahuanWa` untuk siswa/orang tua) mengantre pesan ke guru dan pimpinan lewat
`AntreanWa` yang sama; nomor diambil dari `guru.no_wa`. Kejadian baru di `KejadianWa`: `izin_guru_baru`,
`izin_guru_disetujui`, `izin_guru_ditolak`, `pengingat_sesi`, `ringkasan_jam_kosong`. Pengingat dan ringkasan dijalankan
penjadwal (`presensi:ingatkan --otomatis` tiap 5 menit pada hari kerja; jam kirim di Pengaturan Fonnte, bawaan 15:30 dan
16:30; sekali per hari lewat cache) dan idempoten lewat kunci pencegah ganda per guru per hari. Perintah manual:
`presensi:ingatkan` dan `presensi:ingatkan --ringkasan`. `PemberitahuanWaGuru::kendalaPenerimaPimpinan()` melaporkan
pimpinan yang belum dapat menerima pesan (dipakai dasbor admin dan Pengaturan Fonnte). Pengingat mencakup sesi dalam jendela pengisian (`JendelaPengisian`) yang masih
berkategori jam kosong; sesi berizin disetujui dikecualikan. Lampiran izin: `LampiranIzinMengajarController`,
policy `IzinMengajarPolicy::lihat` (pemohon dan penyetuju).

## Rencana berikutnya (belum dikerjakan)
**Tahap 4 — modul baru** ditunda sampai modul Presensi dan jurnal berjalan baik di sekolah. Kandidat: modul Bimbingan
konseling lanjutan (status kasus dan rujukan sudah dikerjakan), UKS, peminjaman ruang, perpustakaan, serta **pemilihan mapel pilihan kelas X** (draf: docs/PRD-MAPEL-PILIHAN.md). Cara menambahkan modul ada di bagian "Menambah modul baru".
Catatan tambahan untuk Presensi dan jurnal yang belum dikerjakan: halaman persetujuan izin mengajar versi mobile untuk
Kepala Sekolah (kini hanya panel desktop dan WhatsApp).
