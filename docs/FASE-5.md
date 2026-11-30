# Fase 5 — Perizinan (FR-13, FR-14)

Izin harian oleh orang tua, izin per jam oleh siswa, persetujuan berjenjang, dan pengisian otomatis presensi.

## Alur

| Jenis | Pengaju | Penyetuju | Dampak pada presensi |
|---|---|---|---|
| Sakit / Izin | Orang tua (untuk anaknya) | Wali kelas siswa | Status `sakit` / `izin` |
| Dispensasi | Orang tua | Waka Kesiswaan | Status `izin` |
| Izin per jam | Siswa (akunnya sendiri) | Guru pengajar tiap jam **dan** guru piket (sekali per pengajuan) | Status `izin tidak ikut` pada jam yang disetujui |

Aturan keputusan per jam (`HitungStatusIzin`):

- Sebuah jam disetujui bila guru pengajar **dan** guru piket menyetujui; satu penolakan membatalkan jam itu.
- Penolakan guru piket menolak seluruh pengajuan.
- Persetujuan sebagian diizinkan: pengajuan berstatus disetujui bila minimal satu jam disetujui dan tidak ada yang menunggu.
- Setiap bagian hanya dapat diputuskan sekali; penolakan wajib disertai catatan.
- Bila guru pengganti ditugaskan, jam yang masih menunggu berpindah ke guru pengganti.

## Aturan input (default, dapat diubah di Pengaturan)

- Izin susulan maksimal H+3 (`izin.batas_susulan_hari`); rentang maksimal 30 hari; pengajuan hingga 60 hari ke depan.
- Tidak boleh tumpang tindih dengan pengajuan yang masih `diajukan`/`disetujui`.
- Izin per jam: tanggal hari ini s.d. 7 hari ke depan, bukan hari libur, jam harus milik jadwal kelas siswa pada hari itu.
- Lampiran opsional: JPG/PNG/PDF, maksimal 3 MB, disimpan di disk privat (`storage/app/private/izin`), disajikan lewat controller yang memeriksa Policy (`nosniff`, `no-store`, CSP ketat).

## Pengisian otomatis presensi

- Sesi yang dibuka guru: siswa dengan izin disetujui terisi otomatis dan diberi lencana "Izin disetujui"; baris presensi menyimpan `dari_izin_id`.
- Izin disetujui setelah presensi tersimpan: baris `alpa` diubah menjadi status izin (satu catatan audit `presensi.dari_izin`); status yang sudah diubah guru tidak ditimpa.
- Guru tetap dapat mengubah status siswa secara manual.

## Halaman

- `/izin` daftar milik pengaju (batalkan selama `diajukan`), `/izin/harian/baru`, `/izin/jam/baru`, `/izin/{id}` detail dan riwayat keputusan.
- `/persetujuan` kotak masuk untuk wali kelas, Waka Kesiswaan, guru, dan guru piket; lencana jumlah di Beranda.
- Admin: menu **Presensi → Perizinan** (hanya-baca, filter status/jenis/tanggal).

## Pengujian

`tests/Feature/Izin` (harian, per jam, halaman, panel admin) dan tes Policy akses silang orang tua. Catatan: harness unggah Livewire menyimpan berkas `.bin`, sehingga aturan lampiran diuji lewat Validator pada berkas nyata; alur unggah penuh diverifikasi manual di peramban.
