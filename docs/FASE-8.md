# Fase 8 — Penguatan, uji beban, dan serah terima

## Isi
| Bagian | Dokumen / alat |
|---|---|
| Audit keamanan | [KEAMANAN.md](KEAMANAN.md): 10 temuan (19 advisori dependensi ditutup), diperbaiki dan diuji; risiko diterima dan daftar periksa produksi |
| Uji beban dan performa | [UJI-BEBAN.md](UJI-BEBAN.md); `beban:siapkan`, `beban:bersihkan`, `beban:agregat`, `tools/uji-beban.mjs`, workflow *Uji beban (manual)* |
| Panduan pengguna per peran | [PANDUAN-PENGGUNA.md](PANDUAN-PENGGUNA.md) |
| Panduan operasional (backup/pulihkan, rotasi token dan rahasia, pemantauan, insiden, pergantian tahun ajaran, retensi) | [OPERASIONAL.md](OPERASIONAL.md), folder `deploy/` |
| Rencana uji coba 2–3 kelas | [UJI-COBA.md](UJI-COBA.md) |

## Perubahan kode
- `HeaderKeamanan` (web + panel admin), batas login per IP dan hash palsu, `URL::forceScheme('https')` dan cookie `secure` di produksi, `#[Locked]` pada `siswaId` formulir izin, penolakan `Sec-Fetch-Site: cross-site` untuk cetak password awal, `throttle:10,1` pada ekspor/cetak dashboard.
- Operasional: `kesehatan:periksa` (basis data, detak penjadwal, antrean, pekerjaan gagal, sesi hari ini, WhatsApp/perangkat, disk), `data:bersihkan` (retensi log WhatsApp 90 hari, kode kedaluwarsa, `failed_jobs`), detak penjadwal dan jadwal baru di `routes/console.php`.
- Uji beban: data fiktif besar (1,33 juta baris dalam ±42 detik), skrip jam masuk tanpa dependensi (skenario siswa, guru, Kepala Sekolah), dan workflow manual dengan PostgreSQL.
- Dependensi: `filament/*` 5.12.3, `livewire` 4.4.10; `composer audit` dan `npm audit` bersih.

## Temuan yang ditangkap CI (nilai tambah uji otomatis)
1. Verifikasi backup gagal karena `SIGPIPE` pada pipa dengan `pipefail`.
2. Dump dari klien PostgreSQL lebih baru (`transaction_timeout`) gagal dipulihkan ke server 16 → skrip pemulihan membuang baris itu, CI memakai klien 16, dan panduan mewajibkan versi klien = versi server.
3. Workflow uji beban awalnya gagal diam-diam (500 karena aset Vite belum dibangun, status keluar tertelan `tee`) → pemeriksaan awal, `pipefail`, dan langkah gagal eksplisit.
4. Uji tekan menemukan hash bcrypt biaya 12 sebagai penyempit lonjakan login → keputusan biaya 10 dan sesi 8 jam.

## Yang tersisa sebelum produksi (tidak dapat dikerjakan dari sini)
- Staging di VPS nyata: pasang (DEPLOYMENT.md), jalankan uji beban dan uji pemulihan di sana.
- Impor Dapodik dengan berkas asli (ditunda), isi token Fonnte, uji pesan nyata.
- Uji coba 2–3 kelas (UJI-COBA.md), lalu keputusan perluasan.
- Pertimbangkan: uji penetrasi pihak ketiga, autentikasi dua langkah admin, splash screen iOS, kebijakan arsip data akademik.
