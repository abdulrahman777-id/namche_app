# Fase 3: Jam pelajaran, jadwal, piket

Cakupan: FR-07 dan FR-08 (PRD Bagian 4.3 dan 4.4).

## Yang dibangun

| Area | Isi |
| --- | --- |
| Mata pelajaran | Tabel `mata_pelajaran` (nama unik, kode opsional, `kode_asc` disiapkan untuk aSc). |
| Jam pelajaran global (K2) | Tabel `jam_pelajaran`: `urutan` (jam ke-, unik), jam mulai/selesai, jenis `pelajaran` atau `istirahat`. Jam tidak boleh tumpang tindih; selesai harus setelah mulai. |
| Jadwal pelajaran | Tabel `jadwal_pelajaran`: kelas, hari (1 = Senin ... 7 = Minggu), jam, mata pelajaran, guru. |
| **Deteksi bentrok** | Satu guru tidak boleh mengajar dua kelas pada hari+jam yang sama; satu kelas tidak boleh punya dua pelajaran pada hari+jam yang sama; jam istirahat tidak bisa dijadwalkan. Dijaga di tiga lapis: form admin (pesan jelas), `SimpanJadwalPelajaran` (aksi), dan indeks unik di basis data. |
| Jadwal piket tetap (K9) | `jadwal_piket`: guru per hari. |
| Piket pengganti | `piket_pengganti`: guru per tanggal. Bila pada suatu tanggal ada penggantian, daftar penggantian **menimpa** jadwal tetap hanya pada tanggal itu. |
| `GuruPiketService` | `guruPada(tanggal)`, `sumber(tanggal)` (tetap / pengganti / kosong), `apakahPiket(guru, tanggal)`. Dipakai persetujuan izin per jam di Fase 5. |
| Panel admin | Grup menu **Jadwal**: Mata pelajaran, Jam pelajaran, Jadwal pelajaran (filter kelas/hari/guru), Jadwal piket tetap, Piket pengganti. Hanya hak `kelola-jadwal-piket` (Super Admin, Admin/TU). |
| Impor CSV jadwal (FR-07) | Jenis **Jadwal pelajaran (CSV)** di menu Impor Dapodik: pratinjau, laporan masalah, terapkan lewat antrean. Tombol **Unduh template CSV jadwal**. |

## Format CSV jadwal

Header (nama kolom ternormalisasi, urutan bebas): `kelas`, `hari`, `jam_ke`, `mata_pelajaran`, `guru`.

- Pemisah koma, titik koma, atau tab dideteksi otomatis; BOM UTF-8 diterima (Excel Indonesia memakai titik koma).
- `kelas`: nama rombel pada tahun ajaran aktif (mis. `X E-1`) atau `kode_asc`.
- `hari`: Senin–Minggu (singkatan seperti `Sen`, `Jum'at` diterima) atau angka 1–7.
- `jam_ke`: nomor `urutan` pada tabel jam pelajaran (harus jam pelajaran, bukan istirahat).
- `mata_pelajaran`: nama atau kode. Mata pelajaran yang belum ada dibuat otomatis (ditampilkan di pratinjau).
- `guru`: nama persis, atau NIP/NIK/kode aSc. Nama yang dipakai dua guru ditolak; tulis NIP atau NIK.
- Upsert pada kunci (kelas, hari, jam). Impor ulang berkas yang sama tidak mengubah data. Baris yang tidak ada di berkas **tidak dihapus**.
- Baris bentrok (dalam berkas atau dengan jadwal yang sudah ada), kelas/guru/hari/jam tidak dikenal dilewati dan dilaporkan; baris lain tetap diproses.

## Urutan pemakaian

1. Isi **Jam pelajaran** (jam ke-1 dan seterusnya, termasuk istirahat).
2. Isi **Mata pelajaran** (atau biarkan impor membuatnya).
3. Impor atau input **Jadwal pelajaran**.
4. Isi **Jadwal piket tetap**; pakai **Piket pengganti** untuk tanggal tertentu.

## Keputusan dan penyimpangan dari PRD

1. **Jam pelajaran belum diisi otomatis.** Jam sebenarnya sekolah tidak ada di PRD; admin mengisinya sekali.
2. **Piket pengganti menimpa seluruh daftar piket tetap pada tanggal itu** (bukan menambah). Untuk menambah guru, masukkan semua guru yang bertugas pada tanggal tersebut.
3. **Jadwal terikat kelas, dan kelas terikat tahun ajaran**, sehingga jadwal otomatis berganti saat kelas baru dibentuk untuk tahun ajaran berikutnya. Tidak ada tabel jadwal per semester; bila jadwal Ganjil dan Genap berbeda, perbarui lewat impor CSV.
4. **Mata pelajaran dan jam yang sedang dipakai jadwal tidak dapat dihapus** (dijaga basis data).
5. **Impor aSc Timetables tetap ditunda** (K13); hanya kolom `kode_asc` yang disiapkan.
6. Pembentukan **sesi harian** dari jadwal adalah Fase 4.

## Verifikasi

Tes Pest mencakup bentrok (guru, kelas, istirahat, indeks basis data), tumpang tindih jam, pembacaan hari, logika piket (tetap, pengganti, kosong), seluruh alur impor CSV (pratinjau, terapkan, idempotent, error per baris, pemisah dan BOM), halaman admin, dan hak akses. Dijalankan di CI GitHub Actions dan lokal.
