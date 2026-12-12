# Fase 6 — Notifikasi WhatsApp (FR-15, FR-16, FR-17)

Notifikasi lewat gateway Fonnte dengan antrean database, verifikasi nomor orang tua, dan halaman pengaturan Super Admin. **Aplikasi berjalan penuh tanpa token**: pesan tetap diantrekan dan menunggu, halaman pengaturan menampilkan peringatan.

Klien ditulis menurut dokumentasi Fonnte (docs.fonnte.com, dicek saat implementasi): `POST https://api.fonnte.com/send` dengan header `Authorization: <token>` (tanpa `Bearer`), parameter `target`, `message`, `countryCode`, dan `POST /device` untuk status perangkat. Karena nomor dinormalisasi sendiri, `countryCode=0` dikirim agar Fonnte tidak mengubah target. `connectOnly=true` dipakai supaya pesan gagal cepat bila perangkat putus. Parameter `delay` milik Fonnte hanya bekerja untuk banyak target, sehingga **jeda acak diatur oleh antrean kita**, bukan oleh Fonnte.

## Kejadian dan penerima

| Kejadian | Penerima | Pemicu |
|---|---|---|
| Siswa alpa | Orang tua (nomor terverifikasi) | Guru menyimpan presensi atau wali kelas mengoreksi menjadi alpa |
| Izin harian disetujui / ditolak | Orang tua | Keputusan akhir pengajuan |
| Izin per jam disetujui / ditolak | Orang tua | Keputusan akhir (setelah guru dan piket semua memutuskan) |
| Pengajuan izin baru | Penyetuju: wali kelas (sakit/izin), Waka Kesiswaan (dispensasi), guru pengajar tiap jam + guru piket (per jam) | Pengajuan dibuat |
| Pengumuman penting | Menyusul di Fase 7 (kejadian dan templat sudah tersedia) | — |
| Kode verifikasi | Nomor yang sedang diverifikasi | Orang tua meminta kode |

Keputusan desain:

- **Alpa: satu pesan per siswa per hari** (kunci unik), memuat jam pertama yang tercatat. Alpa di 7 jam tidak menjadi 7 pesan; ini menjaga orang tua tidak kebanjiran dan nomor pengirim tidak dianggap spam (risiko di PRD).
- Setiap kejadian dapat dimatikan lewat **Templat pesan** (`templat_wa.aktif`); kode verifikasi tidak dapat dimatikan.
- Pesan hanya ke nomor orang tua **terverifikasi**; nomor yang sama pada beberapa baris dikirimi sekali.
- Kegagalan mengantre pesan **tidak pernah** membatalkan presensi atau keputusan izin (pemicu berjalan setelah commit dan kesalahan hanya dilaporkan ke log).
- Nomor guru (untuk pengajuan izin baru) diisi admin di data Guru; guru tanpa nomor dilewati.

## Antrean dan pengiriman (FR-15)

- Tabel `notifikasi_wa`: kejadian, target (62…), pesan, status (`menunggu`, `mengirim`, `terkirim`, `gagal`), respons, percobaan, `dijadwalkan_pada`, `terkirim_pada`, relasi siswa/pengajuan, `kunci_unik`; indeks `(status, dijadwalkan_pada)`.
- Scheduler menjalankan `KirimNotifikasiWaJob` tiap menit (satu proses sekaligus); job memproses maksimal ±50 detik per putaran. Pesan diklaim secara atomik; pesan `mengirim` yang tertinggal >10 menit dikembalikan ke antrean.
- **Jeda acak** antar pesan (bawaan 5–15 detik) dan **jam kirim** (bawaan 06.00–20.00). Di luar jam kirim pesan menunggu; kode verifikasi didahulukan dan dikirim segera, di luar jam kirim.
- **Coba ulang otomatis** untuk gagal sementara (jaringan, HTTP 5xx/429, alasan lain) dengan jeda 5, 15, 60 menit, hingga `maks_percobaan` (bawaan 3), lalu `gagal`. `target invalid` langsung `gagal`.
- Masalah **token, kuota, atau perangkat putus** menahan pesan 15 menit tanpa menghabiskan percobaan dan menghentikan putaran (tidak membakar seluruh antrean).
- Kirim ulang manual (per pesan atau semua yang gagal) tercatat di audit log.

## Nomor orang tua dan verifikasi (FR-16)

- Nomor dinormalisasi ke `62…` (`08…`, `+62…`, `8…`, spasi/strip dibuang; selain ponsel ditolak). Mengganti nomor **membatalkan verifikasi** kecuali penyimpan sekaligus menetapkan statusnya.
- Halaman `/verifikasi-wa`: isi nomor → kode 6 digit lewat Fonnte → verifikasi. Kode disimpan sebagai hash HMAC, berlaku 10 menit, 5 kali salah mengunci kode, jeda 1 menit antar permintaan, maksimal 5 permintaan per jam.
- **Wajib saat login pertama** (middleware `paksa.verifikasi.wa`) hanya bila token terisi dan pengiriman aktif; tanpa token orang tua tidak dikunci. Admin dapat mematikan kewajiban ini di pengaturan, dan dapat mengisi nomor serta menandainya terverifikasi di tab **Orang tua** pada data siswa.
- Impor nomor orang tua lewat Excel **belum dibuat**; pengisian manual per siswa tersedia (kriteria PRD "mengisi atau mengimpor"). Usulan: tambahkan jenis impor ini bila sekolah mengumpulkan nomor secara massal.

## Halaman pengaturan (FR-17), hanya Super Admin

Menu **Pengaturan → WhatsApp** di panel admin (tiga tab):

- **Pengaturan Fonnte**: token (terenkripsi dengan `APP_KEY`, hanya penanda `••••` + 4 karakter terakhir yang tampil; kosongkan untuk mempertahankan, atau centang hapus), aktif/nonaktif global, kode negara, jeda, jam kirim, maksimal percobaan, kewajiban verifikasi; ringkasan antrean dan peringatan; tombol **Cek status perangkat** dan **Kirim pesan uji**.
- **Templat pesan**: per kejadian, placeholder `{nama_siswa} {kelas} {tanggal} {jam} {mapel} {status} {alasan} {jenis} {kode}`, pratinjau data contoh, validasi placeholder asing dan `{kode}` wajib pada templat verifikasi.
- **Log pengiriman**: filter status/kejadian, nomor tujuan disamarkan, lihat isi pesan, kirim ulang.
- Seluruh perubahan pengaturan dan templat masuk audit log; token dan kode tidak pernah dicatat.

## Pengujian

`tests/Feature/Wa` (71+ tes): normalisasi nomor, klien (header, parameter, semua jenis respons), enkripsi token, antrean dan pencegahan ganda, pengirim (jeda, jam kirim, coba ulang, tertahan, klaim ganda), pemicu alpa/izin, verifikasi kode dan middleware, halaman pengaturan/templat/log. Seluruh panggilan HTTP ke Fonnte ditiru (`Http::fake`); **belum diuji dengan token dan perangkat Fonnte sungguhan**. Lakukan di staging: isi token, **Cek status perangkat**, **Kirim pesan uji**, lalu satu alur verifikasi nomor.

## Hal yang perlu diputuskan/diketahui

- Retensi log `notifikasi_wa` (usulan 90 hari) belum diterapkan; ditambahkan bersama pembersihan data di Fase 8.
- Paket Fonnte dan kuota pesan menentukan kapasitas; pantau kuota di **Cek status perangkat**.
- Fonnte memakai WhatsApp tidak resmi (risiko di PRD): gunakan nomor khusus sekolah dan jangan memperpendek jeda secara berlebihan.
