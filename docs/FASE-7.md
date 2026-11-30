# Fase 7 — Dashboard, supervisi, BK, PWA, pengumuman (FR-18 s.d. FR-22)

Semua halaman berupa halaman PWA (Livewire, mobile-first) karena Kepala Sekolah, Waka, wali kelas, dan Guru BK tidak memakai panel admin.

## Halaman baru

| Halaman | Rute | Siapa |
|---|---|---|
| Lihat presensi | `/presensi` | Siswa (dirinya) dan orang tua (anak) |
| Pengumuman | `/pengumuman` | Semua pengguna (siswa/orang tua disaring menurut sasaran) |
| Tulis pengumuman | `/pengumuman/kelola` | Super Admin, TU, Waka (`kelola-pengumuman`) |
| Dashboard kehadiran | `/dashboard` (+ `/dashboard/ekspor`, `/dashboard/cetak`) | Super Admin, TU, Kepala Sekolah, Waka: seluruh sekolah; wali kelas dan Guru BK: kelas yang diampu |
| Supervisi mengajar | `/supervisi` | Super Admin, Kepala Sekolah, Waka Kurikulum: penuh; TU dan Waka lain: hanya daftar belum diisi |
| Bimbingan konseling | `/bk`, `/bk/siswa/{id}` | Guru BK (kelas penugasan, boleh menulis); Kepala Sekolah (semua kelas, hanya baca) |

## FR-18 Dashboard kehadiran

- Periode: hari ini, minggu ini (Senin), bulan ini, tahun ajaran, atau rentang kustom (maks. 366 hari); filter kelas dan tahun ajaran. Rentang tidak valid kembali ke bulan ini disertai pesan.
- **Persen hadir = (hadir + terlambat) / seluruh baris presensi** (per siswa per jam pelajaran); dicantumkan di layar, Excel, dan cetak. Sakit/izin dihitung di penyebut, alpa terpisah.
- Per kelas, per angkatan, total, dan tren per hari (per minggu bila rentang >31 hari).
- **Alpa berulang**: alpa pada ≥ N hari berbeda dalam M hari terakhir (bawaan 3 hari dalam 30 hari; keduanya diatur di Pengaturan panel admin: `presensi.ambang_alpa`, `presensi.alpa_jendela_hari`). Dihitung per hari, bukan per jam.
- **Excel** (OpenSpout, 4 lembar: Per kelas, Per angkatan, Tren, Alpa berulang) dan **PDF**: halaman cetak yang disimpan sebagai PDF lewat peramban (Cetak → Simpan sebagai PDF), sehingga tidak menambah pustaka PDF di VPS 2 GB. Ekspor dan cetak tercatat di audit log dan mengikuti cakupan akun.
- Kueri agregat dikelompokkan di basis data (`sesi(kelas_id, tanggal)` dan `presensi(sesi_id)`); tes performa memakai ±16 ribu baris (<15 kueri, <2 detik). **Uji pada ±1,3 juta baris dilakukan di Fase 8** (uji beban di VPS sebenarnya).

## FR-19 Supervisi

Kategori (berprioritas): **belum diisi** (jam selesai terlewati, belum diisi) > **guru pengganti** > **terisi terlambat** (diisi setelah hari sesi) > **tepat waktu**. Sesi yang belum berlangsung tidak ditampilkan. Filter guru, kelas, tanggal, kategori; jurnal terkait dibuka dalam kartu. **Waka Kurikulum dan TU dapat menugaskan guru pengganti langsung dari halaman ini** (aksi dan Policy yang sama dengan panel admin, termasuk pemeriksaan bentrok jam).

## FR-20 Guru BK

- Daftar siswa kelas penugasan dengan pola ketidakhadiran (alpa hari/jam, sakit/izin, % hadir). "Perlu perhatian" bila alpa ≥ ambang atau hadir < 80%.
- Catatan (jenis, isi, tindak lanjut, tanggal) **hanya terbaca penulisnya dan Kepala Sekolah**; BK lain di kelas yang sama, Super Admin, TU, dan Waka tidak dapat membaca. Hanya penulis yang mengubah/menghapus. Pembacaan oleh Kepala Sekolah tercatat (`bk.lihat`); isi catatan tidak pernah masuk audit log.

## FR-21 PWA

- Manifest (id, ikon any + maskable, pintasan Presensi/Izin/Pengumuman), service worker v2, banner offline, `Clear-Site-Data` saat keluar.
- **Cache baca offline** hanya untuk: beranda, izin (daftar dan detail), presensi, pengumuman, sesi mengajar hari ini. Jaringan dulu, salinan terakhir bila gagal, berlaku 12 jam, dibersihkan saat keluar dan saat halaman masuk dimuat. Tidak pernah di-cache: BK, lampiran, dashboard, supervisi, persetujuan, formulir, admin, cetak.
- Offline: banner "salinan terakhir (hanya baca)"; semua kirim formulir dan klik aksi server dicegah dengan pesan jelas; halaman dimuat ulang otomatis saat kembali online (token CSRF baru).
- Risiko yang diterima: salinan berisi nama anak tersimpan di perangkat sampai pengguna keluar atau 12 jam; pengguna yang tidak pernah menekan Keluar di perangkat bersama masih dapat terbaca saat offline. Panduan pengguna (Fase 8) perlu menegaskan "tekan Keluar di perangkat bersama".
- Diuji manual dengan Chromium: SW aktif, halaman tersimpan, tampil offline dengan banner, halaman tak diizinkan menampilkan offline.html, tombol Keluar diblokir saat offline, cache data kosong setelah keluar.
- **Belum dikerjakan / terbatas**: splash screen iOS (gambar `apple-touch-startup-image` per ukuran layar) belum ada, Android memakai warna latar + ikon dari manifest; skor Lighthouse belum diukur (PWA audit Lighthouse sudah dihapus di versi terbaru, diganti pemeriksaan installability di DevTools); butuh HTTPS di staging.

## FR-22 Pengumuman

- Sasaran: semua, angkatan, atau kelas (tahun ajaran aktif). Staf melihat semuanya; siswa/orang tua hanya yang mencakup kelas anaknya.
- **WhatsApp opsional** (maks. 1.000 karakter): satu pesan per nomor terverifikasi (nomor sama untuk beberapa anak → sekali), diantrekan oleh job. Pesan pengumuman **berprioritas paling rendah** di antrean agar kabar alpa/izin/kode verifikasi tidak tertunda.
- **Kapasitas**: dengan jeda rata-rata 10 detik dan jam kirim 14 jam, ±5.000 pesan/hari; pengumuman ke ±1.300 nomor memakan ±3,6 jam. Layar penulis menampilkan perkiraan itu sebelum diterbitkan. Menghapus pengumuman tidak menarik pesan yang sudah diantrekan.

## Pengujian

`tests/Feature/Fase7` (pengumuman, presensi saya, dashboard, supervisi, BK, PWA) ±100 tes. Total saat ini 562 tes.
