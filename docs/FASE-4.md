# Fase 4: Sesi harian, presensi, jurnal, koreksi

Cakupan: FR-09, FR-10, FR-11, FR-12 (PRD Bagian 4.5).

## Yang dibangun

| Area | Isi |
| --- | --- |
| Sesi (FR-09) | Tabel `sesi_pembelajaran`: satu baris per jadwal per tanggal; guru aktual (`guru_id_aktual`) tercatat terpisah dari guru terjadwal. `BentukSesiHarian` idempoten; dijadwalkan setiap **05.00 WIB** lewat antrean (`BentukSesiHarianJob`, hari ini dan besok). Perintah manual: `php artisan sesi:bentuk {tanggal?} --hari=N`. Halaman guru juga membentuk sesi hari ini bila scheduler terlambat. |
| Hari libur | Tabel `hari_libur`. Tanggal libur tidak membentuk sesi; menandai libur menghapus sesi kosong pada tanggal itu dan mempertahankan yang sudah berisi presensi. Membatalkan libur membentuk sesi kembali. |
| Guru pengganti | Aksi **Guru pengganti** di panel admin (TU/Super Admin) dan Policy untuk Waka Kurikulum. Ditolak bila pengganti sudah mengajar kelas lain pada jam yang sama atau sesi sudah ditutup. Memilih guru terjadwal membatalkan penggantian. |
| Presensi per jam (FR-10) | Tabel `presensi` (unik per sesi+siswa). Enam status: hadir, terlambat, sakit, izin, izin tidak mengikuti pelajaran, alpa. Bawaan semua hadir. Disimpan dengan **satu kueri upsert**. `diisi_pada` tercatat untuk supervisi. |
| Jendela pengisian | Guru hanya dapat mengisi pada hari sesi sampai **H+1** (dapat diatur di menu Pengaturan). Setelah itu hanya wali kelas yang dapat mengoreksi. |
| Jurnal (FR-11) | Tabel `jurnal_mengajar` (materi, kegiatan, kemajuan kelas, catatan). **Materi wajib** sebelum sesi ditandai selesai. |
| Koreksi (FR-12) | Wali kelas (kelasnya) dan Super Admin mengoreksi presensi kapan pun; wajib alasan; nilai lama, nilai baru, pelaku, dan alasan masuk **audit log**. Rekap harian per siswa menggabungkan semua jam. |
| Halaman PWA (mobile-first) | `/guru/sesi` (daftar sesi), `/guru/sesi/{id}` (presensi + jurnal satu layar), `/wali/rekap` (rekap harian + koreksi), `/jurnal` (jurnal untuk supervisi). Menu di beranda mengikuti peran. |
| Panel admin | Grup **Presensi**: Sesi pembelajaran (filter, guru pengganti, bentuk sesi manual). Grup **Jadwal**: Hari libur, Pengaturan presensi dan izin. |

## Aturan akses

| Hak | Siapa |
| --- | --- |
| Mengisi presensi dan jurnal sesi | Hanya guru aktual sesi itu |
| Melihat formulir sesi (hanya-baca) | Guru aktual, wali kelas kelas itu, yang berhak melihat semua presensi |
| Koreksi presensi | Wali kelas kelasnya; Super Admin semua |
| Guru pengganti | Super Admin, Admin/TU, Waka bidang Kurikulum |
| Jurnal semua kelas | Super Admin, Kepala Sekolah, Waka Kurikulum |
| Jurnal kelasnya | Wali kelas |

## Keputusan dan penyimpangan dari PRD

1. **Waka Kurikulum belum punya halaman sendiri untuk menugaskan guru pengganti.** Hak dan aksinya sudah ada dan teruji, tetapi antarmukanya baru lewat panel admin (TU). Halaman PWA untuk Waka bergabung dengan supervisi guru di Fase 7 (FR-19).
2. **Siswa pada hari pindah kelas** dihitung milik kelas baru (`tanggal_selesai` eksklusif), agar tidak muncul di dua daftar presensi.
3. **Mengganti guru pada jadwal** ikut mengganti guru aktual pada sesi mendatang yang belum diisi; sesi yang sudah berjalan tidak berubah.
4. **Sesi yang sudah "selesai"** tetap dapat diedit guru selama masih dalam jendela pengisian; bila materi dikosongkan, status kembali "terisi".
5. **Pengisian otomatis dari izin disetujui** (FR-10/13/14) disiapkan lewat kolom `dari_izin_id`; logikanya dikerjakan di Fase 5.
6. **Uji beban**: Fase ini memuat uji beban sederhana (jumlah kueri dan waktu buka/simpan halaman 36 siswa). Uji beban sebenarnya pada jaringan 4G dan VPS 2 GB dijadwalkan di Fase 8.
7. Notifikasi WhatsApp siswa alpa belum ada (Fase 6).

## Cara menjalankan

```bash
php artisan migrate
php artisan schedule:work        # lokal; di server pakai cron `* * * * * php artisan schedule:run`
php artisan queue:work           # job pembentuk sesi dan impor
```

Urutan pemakaian: aktifkan tahun ajaran → isi jam pelajaran, jadwal → tandai hari libur → (otomatis) sesi terbentuk pukul 05.00 → guru mengisi presensi dan jurnal → wali kelas memantau dan mengoreksi.
