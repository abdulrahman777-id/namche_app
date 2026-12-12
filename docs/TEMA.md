# Tema dan logo

Tampilan aplikasi dan panel admin memakai satu sistem: warna dari logo sekolah, motif kawung (batik Yogyakarta), dan huruf Plus Jakarta Sans (rancangan Tokotype, Indonesia). Menu tidak memakai ikon; warna dan teks yang membedakan.

## Warna

| Keluarga | Asal di logo | Tingkat utama | Arti dalam aplikasi |
| --- | --- | --- | --- |
| `brand` (toska) | latar logo | `700 #176780`, `800 #145268`, `950 #0b2b39` | identitas: header, pita sambutan, tombol utama, sidebar admin |
| `daun` | daun | `600 #237d48`, `100 #d7f2df` | kehadiran: presensi, sesi mengajar, status hadir/disetujui |
| `kunyit` | bingkai emas | `400 #f2ae2c`, `100 #feedc3` | izin dan hal yang menunggu: tombol ajukan izin, persetujuan, menu admin aktif, garis fokus keyboard |
| `saga` | pita merah | `600 #b93a2c`, `100 #fbdcd6` | pengumuman, BK, alpa/ditolak, tombol keluar |
| `emas` | rim logo | `#b6a37d` | aksen dekoratif saja, bukan teks |
| `latar` | — | `#f2f8f9` | latar halaman |

Aturan kontras: teks putih hanya di atas tingkat 600 ke atas (toska, daun, saga). Latar kunyit selalu memakai teks `kunyit-900`. Warna lembut (`100`) memakai teks tingkat `800`/`900` keluarga yang sama.

Palet didefinisikan di `resources/css/app.css` (`@theme`), `resources/css/filament/admin/theme.css`, dan `app/Providers/Filament/AdminPanelProvider.php` (skala primer Filament digeser satu tingkat lebih gelap agar tombol berteks putih lolos kontras AA). Ketiganya harus sejalan.

## Motif kawung

Kelas `.kawung` (garis putih tipis di atas warna) dan `.kawung-lembut` (garis toska di atas latar terang) di `resources/css/app.css`. Dipakai hemat: pita sambutan beranda, pita atas halaman masuk/lupa/ganti password, ubin panel admin, sidebar dan halaman masuk panel admin, serta pita sambutan dasbor admin.

## Beranda

Menu disusun sebagai ubin dua kolom. Ubin pertama yang tampil untuk peran tersebut (guru: sesi mengajar; siswa/orang tua: presensi; kepala sekolah: dashboard) memakai warna penuh dan lebar penuh; ubin lain memakai warna lembut. Ubin terakhir yang sendirian di barisnya dilebarkan penuh. Pengaturan akun (nomor WhatsApp, ganti password, keluar) berupa daftar sederhana di bawah.

## Huruf

Plus Jakarta Sans 400–800, di-host sendiri saat `npm run build` (`vite.config.js`) dan dimuat dengan `Vite::fonts()` di layout aplikasi serta render hook panel admin. Tidak ada permintaan ke layanan font pihak ketiga saat aplikasi berjalan.

## Logo

Logo sumber hanya 200 × 200 piksel sehingga ikon PWA 512 px terlihat agak lembut. Ganti `public/images/logo-sman6.png` dan ketiga berkas di `public/icons/` dengan versi beresolusi tinggi atau SVG bila tersedia.
