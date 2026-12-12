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
