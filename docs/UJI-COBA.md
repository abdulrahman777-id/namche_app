# Rencana uji coba terbatas (2–3 kelas)

Tujuan: membuktikan aplikasi dipakai nyata oleh guru, siswa, dan orang tua tanpa mengganggu pembelajaran, **sebelum** dibuka untuk seluruh sekolah. Uji coba berjalan **3 minggu** sambil presensi/jurnal lama tetap dipakai (paralel) sampai kriteria lulus.

## Prasyarat (H-14 s.d. H-1)
- [ ] Staging/produksi di VPS dengan HTTPS, backup harian, **uji pemulihan lulus**, `kesehatan:periksa` hijau (docs/OPERASIONAL.md).
- [ ] Impor Dapodik guru dan siswa **dengan berkas asli** (ditunda sampai fase ini); periksa laporan masalah, tidak ada kelas/siswa ganda. Impor jadwal untuk kelas uji coba.
- [ ] Data master lengkap menurut **docs/IMPOR-DATA-AWAL.md**: `php artisan data:periksa` **tanpa temuan tingkat Perlu** (kelas punya wali dan jadwal, guru punya akun, jam pelajaran Senin–Kamis dan Jumat benar, agama guru agama terisi).
- [ ] Pilih **2–3 kelas** (usul: 1 kelas X, 1 XI, 1 XII; wali kelas yang melek teknologi) dan guru pengajarnya, ±100 siswa, ±15 guru.
- [ ] Token Fonnte diisi, perangkat terhubung, nomor khusus sekolah; pesan uji berhasil. **Kuota Fonnte** cukup untuk tiga minggu.
- [ ] **Persetujuan orang tua**: surat pemberitahuan tentang data yang diproses (nama, presensi, nomor WhatsApp) dan tujuannya; orang tua boleh menolak WhatsApp (tetap melihat lewat aplikasi).
- [ ] Cetak password awal kelas uji coba dan bagikan tertutup (per orang). Sesi pelatihan: guru 45 menit, wali kelas 30 menit, siswa 15 menit (di kelas), orang tua lewat video/leaflet singkat.
- [ ] Tentukan **satu penanggung jawab** (TU) dan satu kanal bantuan (grup WhatsApp guru + nomor TU).

## Jadwal
| Minggu | Fokus | Dipakai |
|---|---|---|
| 1 | Guru isi presensi + jurnal; wali kelas rekap; siswa/orang tua masuk dan ganti password; verifikasi nomor WhatsApp | Presensi, jurnal, verifikasi |
| 2 | Izin harian (orang tua) dan izin per jam (siswa); notifikasi alpa/izin ke WhatsApp; pengumuman kelas | + Perizinan, WhatsApp |
| 3 | Penuh: dashboard, supervisi, koreksi wali kelas, guru pengganti, uji saat jam masuk; evaluasi | Semua |

## Skenario yang harus dicoba (ceklis harian guru/TU)
1. Guru mengisi satu sesi < 2 menit dari ponselnya sendiri (catat waktu nyata).
2. Alpa tersimpan → orang tua terverifikasi menerima WhatsApp ≤ 15 menit (di jam kirim).
3. Orang tua mengajukan izin sakit dengan foto → wali kelas menyetujui → presensi terisi otomatis.
4. Siswa mengajukan izin per jam → guru pengajar + guru piket menyetujui.
5. Guru berhalangan → Waka Kurikulum menugaskan pengganti → pengganti mengisi.
6. Wali kelas mengoreksi presensi dengan alasan; muncul di audit log.
7. Kepala Sekolah membuka dashboard dan supervisi; unduh Excel.
8. Siswa/orang tua melihat presensi di ponsel dengan sinyal lemah; mode offline menampilkan salinan.
9. Salah password 5 kali → terkunci → pulih setelah 15 menit.
10. Pengumuman ke kelas dengan WhatsApp; hanya nomor terverifikasi yang menerima.

## Metrik dan kriteria lulus (diukur mingguan)
| Metrik | Cara ukur | Lulus bila |
|---|---|---|
| Sesi terisi tepat waktu | Supervisi: tepat waktu / (seluruh sesi) | ≥ 90% minggu 3 |
| Waktu isi presensi | Pengamatan 10 guru | median ≤ 2 menit |
| Notifikasi WhatsApp terkirim | Log pengiriman: terkirim / (terkirim + gagal) | ≥ 95% (PRD) |
| Orang tua terverifikasi | Nomor terverifikasi / orang tua kelas uji | ≥ 70% minggu 2 |
| Kesalahan sistem | Log error, `kesehatan:periksa` | 0 insiden kehilangan data; kegagalan layanan ≤ 1 jam total |
| Kecepatan | Halaman presensi pada 4G | ≤ 3 detik (PRD) |
| Kepuasan | Formulir 5 pertanyaan guru/wali (skala 1–5) | rata-rata ≥ 4 |
| Kesesuaian data | Bandingkan 20 sesi acak dengan catatan manual | ≥ 98% sama |

## Kriteria berhenti/rollback
Hentikan dan kembali ke cara lama bila: kehilangan atau kebocoran data; nomor WhatsApp sekolah diblokir (matikan pengiriman di Pengaturan Fonnte; aplikasi tetap berjalan); halaman presensi tidak dapat dipakai > 1 jam pada jam sekolah dua kali berturut-turut. Data uji coba tetap berguna (presensi sah) sehingga tidak perlu dihapus.

## Umpan balik dan keputusan
- Formulir singkat tiap akhir minggu (guru, wali kelas, siswa, orang tua): "Apa yang paling mengganggu? Apa yang paling membantu?".
- Rapat evaluasi akhir minggu 3: tinjau metrik, daftar perbaikan (P0 harus selesai sebelum perluasan), keputusan **lanjut per angkatan** atau perpanjang uji coba.
- Sebelum perluasan: ulangi uji beban dengan jumlah pengguna nyata, perbarui panduan dengan temuan.
