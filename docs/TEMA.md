# Tema dan logo

Warna tema diambil dari logo sekolah (`public/images/logo-sman6.png`, dibuat dari logo yang dikirim pemilik produk).

| Token | Hex | Pemakaian |
| --- | --- | --- |
| `brand-400` | `#4ab8d1` | Warna toska logo. Latar tombol utama Filament (dengan teks `brand-900`), aksen. |
| `brand-700` | `#176780` | Tombol utama halaman siswa/orang tua/guru, `theme-color` PWA. Kontras teks putih 6,4:1. |
| `brand-800` | `#145268` | Hover tombol. Kontras teks putih 8,6:1. |
| `brand-50` | `#ecfafd` | Latar halaman dan `background_color` PWA. |
| `emas` | `#b6a37d` | Rim logo; hanya aksen dekoratif (garis atas), bukan teks. |

Aturan: teks putih hanya di atas `brand-600` atau lebih gelap (toska `400` terlalu terang, kontras 2,3:1).
Palet didefinisikan di `resources/css/app.css` (`@theme`) dan `app/Providers/Filament/AdminPanelProvider.php`; keduanya harus sama.

Logo sumber hanya 200 × 200 piksel sehingga ikon PWA 512 px terlihat agak lembut. Ganti `public/images/logo-sman6.png` dan ketiga berkas di `public/icons/` dengan versi beresolusi tinggi atau SVG bila tersedia.
