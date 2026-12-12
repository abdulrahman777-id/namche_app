# Fase 2: Data induk dan impor Dapodik

Cakupan: FR-04, FR-05, FR-06 (PRD Bagian 4), serta antarmuka penugasan dan tahun ajaran yang ditunda dari Fase 1.

## Yang dibangun

| Area | Isi |
| --- | --- |
| Data induk | Tabel `guru`, `karyawan`, `siswa`, `orang_tua`, `kelas`, `rombel` (riwayat penempatan). NISN/NIK/NIPD bertipe teks. Soft delete pada data induk. |
| Panel admin (Filament) | Resource Guru, Siswa (tab Orang tua dan Riwayat kelas), Kelas (daftar siswa), Karyawan, Tahun Ajaran, Semester, Identitas Sekolah, Wali Kelas, Guru BK per kelas, Waka. Pencarian dan filter (status, tugas tambahan, kelas, akun). Hanya untuk hak `kelola-data-induk` (Super Admin, Admin/TU). |
| Impor Dapodik (FR-06) | Menu **Impor Dapodik**: unggah, pratinjau (baru/berubah/tetap/bermasalah), terapkan sebagai job antrean, laporan masalah CSV. Upsert siswa per NISN dan guru per NIK; impor ulang tidak menggandakan data. |
| Pembaca Excel | `PembacaDapodik` memakai OpenSpout (streaming, hemat memori). Header dicari berdasarkan **isi**, bukan nomor baris; kolom dicocokkan berdasarkan **nama header**; header siswa dua tingkat (Data Ayah/Ibu/Wali). |
| Akun otomatis (FR-01) | Impor membuat akun dengan password awal acak: guru (username NIP, atau email), siswa (NISN), orang tua (NIS; satu NIS = satu akun yang dipakai bersama semua baris orang tua siswa itu). |
| Cetak password awal | Menu **Akun** → tab **Password awal**: daftar per kelompok (kelas), dapat dibuka **satu kali** lalu dihapus. Cetak lewat peramban (Ctrl+P, simpan sebagai PDF). |
| Template guru | Tombol **Unduh template Excel** di daftar guru; kolom sama dengan impor, header di baris ke-5. |
| Pindah kelas | Aksi **Pindah kelas** di daftar siswa; penempatan lama ditutup, riwayat tersimpan, tercatat di audit log. |
| Penugasan memberi role | Penugasan wali kelas / guru BK / waka otomatis memberi (dan mencabut) role jabatan pada akun guru. |
| Foreign key | `guru_id` dan `kelas_id` pada tabel penugasan Fase 1 kini punya foreign key. |

## Aturan impor

- **Siswa**: kunci NISN (10 digit; angka 0 di depan yang hilang di Excel dipulihkan). Kelas dibentuk dari kolom *Rombel Saat Ini* pada **tahun ajaran aktif**; tingkat dari awalan nama (X/XI/XII). Berpindah rombel pada impor ulang menutup penempatan lama.
- **Orang tua**: dibuat dari data ibu, lalu ayah, lalu wali bila ada. Nomor WhatsApp tidak ada di Dapodik; dikelola di Fase 6.
- **Siswa tanpa NIS**: diimpor, ditandai di laporan, akun orang tua dibuat setelah NIS diisi (impor berikutnya atau edit manual).
- **Guru**: kunci NIK. NIP/NUPTK boleh kosong. Akun memakai NIP; bila kosong memakai email; bila keduanya kosong akun belum dibuat (ada peringatan).
- **Usulan role** dari *Tugas Tambahan* hanya ditampilkan di ringkasan; tidak diberikan otomatis.
- **Kolom sensitif** (NPWP, rekening, penghasilan, dsb.) tidak dibaca (Lampiran A).
- Baris bermasalah (nama/NIK/NISN kosong atau tidak valid, kembar di file) dilewati dan dilaporkan; baris lain tetap diproses.

## Cara menjalankan

```bash
php artisan migrate --seed          # role, permission, bidang waka
php artisan queue:work               # impor berjalan di antrean
```

Urutan pemakaian pertama: aktifkan **tahun ajaran** → unggah **daftar guru** → unggah **daftar peserta didik** → cetak **password awal** → konfirmasi penugasan wali kelas/BK/waka.

## Keputusan dan penyimpangan dari PRD

1. **Impor dibangun dari spesifikasi Lampiran A, belum diuji dengan berkas Dapodik asli.** Tes memakai berkas Excel fiktif yang meniru struktur itu. Pengujian dengan file asli (di luar repositori) wajib dilakukan sebelum dipakai; bila format berbeda, perbaikannya ada di `PembacaDapodik` dan `ImporDapodik`.
2. **Cetak password awal memakai halaman cetak peramban**, bukan PDF dari server, agar tidak menambah dependensi. Hasil akhirnya tetap PDF/kertas dan hanya bisa dibuka sekali.
3. **Password awal disimpan terenkripsi sementara** (tabel `password_awal`, kunci aplikasi) sampai dicetak, lalu dihapus. Tanpa penyimpanan ini password acak tidak dapat dicetak.
4. **Login orang tua memakai NIS** dan login siswa memakai NISN, sesuai K10. NIS yang sama dengan username akun lain menghasilkan peringatan, bukan error.
5. **Pembuatan akun ±1.700 pengguna** memakai bcrypt per akun sehingga impor siswa pertama dapat memakan beberapa menit di VPS 2 core; berjalan di antrean dengan batas waktu 30 menit.
6. **Karyawan** dapat dikelola manual tetapi belum punya akun (tidak ada di PRD Fase 2).
7. **Dua tes otorisasi berbasis data masih `todo`** (guru vs sesi guru lain, wali kelas vs kelas lain) karena tabel sesi/presensi baru ada di Fase 4. Tes "orang tua tidak dapat membuka data anak orang lain" menunggu halaman PWA orang tua (Fase 5).
8. Impor **jadwal** (FR-07) dan jam pelajaran/piket (FR-08) termasuk Fase 3.

## Verifikasi

Lihat hasil CI GitHub Actions pada commit terakhir. Pemeriksaan manual lokal (PostgreSQL 16 dan SQLite, dengan stub sementara untuk Spatie) memastikan seluruh halaman Filament tampil dan alur tambah guru, pindah kelas, aktivasi tahun ajaran, dan penugasan berjalan.
