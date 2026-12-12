# Tema dan logo

Tampilan aplikasi dan panel admin memakai satu sistem: warna dari logo sekolah, motif kawung (batik Yogyakarta), dan huruf Plus Jakarta Sans (rancangan Tokotype, Indonesia). Gaya kartu putih bersudut bulat dengan bayangan lembut; setiap menu memakai ikon garis (Heroicons, sudah terpasang bersama Filament) di dalam kotak berwarna lembut sesuai fungsinya.

## Warna

| Keluarga | Asal di logo | Tingkat utama | Arti dalam aplikasi |
| --- | --- | --- | --- |
| `brand` (toska) | latar logo | `700 #176780`, `800 #145268`, `950 #0b2b39` | identitas: pita sambutan, tombol utama, menu admin aktif, navigasi bawah aktif |
| `daun` | daun | `600 #237d48`, `100 #d7f2df` | kehadiran: presensi, sesi mengajar, status hadir/disetujui |
| `kunyit` | bingkai emas | `400 #f2ae2c`, `100 #feedc3` | izin dan hal yang menunggu: tombol ajukan izin, persetujuan, label peran, garis fokus keyboard |
| `saga` | pita merah | `600 #b93a2c`, `100 #fbdcd6` | pengumuman, BK, alpa/ditolak, tombol keluar |
| `emas` | rim logo | `#b6a37d` | aksen dekoratif saja, bukan teks |
| `latar` | — | `#f2f8f9` | latar halaman |

Aturan kontras: teks putih hanya di atas tingkat 600 ke atas (toska, daun, saga). Latar kunyit selalu memakai teks `kunyit-900`. Warna lembut (`100`) memakai teks tingkat `800`/`900` keluarga yang sama.

Palet didefinisikan di `resources/css/app.css` (`@theme`), `resources/css/filament/admin/theme.css`, dan `app/Providers/Filament/AdminPanelProvider.php` (skala primer Filament digeser satu tingkat lebih gelap agar tombol berteks putih lolos kontras AA). Ketiganya harus sejalan.

## Latar utama dan motif kawung

Kelas `.latar-utama`: gradasi toska (500 → 700 → 900) dengan satu bunga kawung besar yang samar di pojok kanan atas. Dipakai untuk pita sambutan beranda, pita atas halaman masuk/lupa/ganti password, pita sambutan dasbor admin, dan latar halaman masuk panel admin. Didefinisikan di `resources/css/app.css` dan (untuk panel) `resources/css/filament/admin/theme.css`.

Kelas pendukung: `.bayang-lembut` (bayangan kartu berlapis) dan `.chip-ikon` (kotak ikon 44 px bersudut bulat).

## Ikon

Ikon dipanggil dengan `@svg('heroicon-o-NAMA', 'size-6', ['aria-hidden' => 'true'])`; ikon selalu dekoratif dan didampingi teks. Pasangan ikon dan warna kotak ditetapkan sekali di `app/Support/MenuAplikasi.php` dan dipakai oleh beranda, navigasi bawah, serta judul halaman:

| Menu | Ikon | Warna |
| --- | --- | --- |
| Sesi mengajar | `academic-cap` | daun |
| Presensi | `calendar-days` | daun |
| Dashboard kehadiran | `chart-bar-square` | toska |
| Izin | `document-text` | kunyit |
| Persetujuan izin | `check-badge` | kunyit |
| Pengumuman | `megaphone` | saga |
| Rekap kelas | `table-cells` | daun |
| Jurnal mengajar | `book-open` | toska |
| Supervisi | `clipboard-document-list` | toska |
| Bimbingan konseling | `chat-bubble-left-right` | saga |

Menu panel admin memakai ikon `navigationIcon` tiap resource; sidebar terang, menu aktif berlatar toska tua dengan teks dan ikon putih. Avatar admin berupa inisial yang dibuat di server (`InisialAvatarProvider`), tanpa layanan luar.

## Beranda dan navigasi

Beranda: pita sambutan (tanggal, salam, nama, label peran), lalu kartu lebar untuk menu utama peran tersebut (guru: sesi mengajar; siswa/orang tua: presensi; kepala sekolah: dashboard), kisi dua kolom untuk menu lain dengan lencana angka (persetujuan menunggu, pengumuman baru), dan daftar akun (nomor WhatsApp, ganti password, keluar).

Navigasi bawah tetap di setiap halaman aplikasi: Beranda, dua menu utama peran tersebut, dan Pengumuman. Menu aktif memakai ikon penuh di atas latar toska lembut dan `aria-current="page"`. Syarat menu diperiksa berurutan dan berhenti setelah dua menu ditemukan, agar navigasi tidak menambah banyak kueri di setiap halaman.

## Huruf

Plus Jakarta Sans 400–800, di-host sendiri saat `npm run build` (`vite.config.js`) dan dimuat dengan `Vite::fonts()` di layout aplikasi serta render hook panel admin. Tidak ada permintaan ke layanan font pihak ketiga saat aplikasi berjalan.

## Logo

Logo sumber hanya 200 × 200 piksel sehingga ikon PWA 512 px terlihat agak lembut. Ganti `public/images/logo-sman6.png` dan ketiga berkas di `public/icons/` dengan versi beresolusi tinggi atau SVG bila tersedia.
