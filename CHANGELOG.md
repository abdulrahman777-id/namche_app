# Catatan perubahan

Dokumen keputusan rinci per fase ada di `docs/FASE-N.md`.

## BK lanjutan: rujukan ke BK
- Migrasi `2026_12_23_000001_buat_rujukan_bk` (tabel `rujukan_bk`). Wali kelas dan guru pengajar (penugasan mengajar tahun ajaran aktif) merujuk siswa kelasnya lewat menu **Rujuk siswa ke BK**; Guru BK kelas itu menerima (otomatis menjadi catatan BK berstatus terbuka milik penerima) atau menolak dengan alasan wajib di **Rujukan masuk**. Pengirim dapat menarik rujukan yang belum diputuskan; satu siswa hanya satu rujukan menunggu per pengirim.
- Tanpa izin (permission) baru, jadi tidak perlu `db:seed`; akses ditentukan penugasan. Kepala Sekolah tidak membaca rujukan. Audit tanpa isi. Angka rujukan baru tampil di menu BK. Tes: `tests/Feature/Fase7/RujukanBkTest.php`.

## BK lanjutan: status kasus dan pengingat tindak lanjut
- Migrasi `2026_12_22_000001_status_kasus_bk`: kolom `status` (terbuka, ditangani, selesai) dan `tanggal_tindak_lanjut` pada `catatan_bk`; catatan lama menjadi "terbuka" tanpa tanggal sehingga tidak memicu pengingat.
- Formulir catatan: status dan tanggal tindak lanjut (tidak boleh sebelum tanggal catatan; status selesai mengosongkan tanggal). Tombol cepat ubah status (`UbahStatusKasusBk`, tercatat di audit tanpa isi).
- `KasusBk`: kasus berjalan dan jumlah jatuh tempo; angka muncul pada menu BK di Beranda bagi Guru BK. Halaman BK punya tab **Kasus berjalan** (Guru BK: catatannya sendiri; Kepala Sekolah: semua, hanya baca). Hak akses tidak berubah.
- Tes pada `tests/Feature/Fase7/BkTest.php`.

## Dokumentasi impor data awal
- Panduan baru **docs/IMPOR-DATA-AWAL.md** (urutan impor, jam per hari, pelajaran agama, template penugasan, pemeriksaan kelengkapan, pemecahan masalah); panduan pengguna dan daftar prasyarat uji coba diperbarui. Tanpa perubahan kode.

## Pelajaran agama dibagi per agama
- Jadwal pelajaran punya kolom baru **Untuk siswa beragama** (Islam, Kristen, Katolik, Hindu, Buddha, Konghucu). Satu kelas boleh punya **beberapa guru pada jam yang sama**, masing-masing untuk satu agama; bentrok tetap dicegah (agama yang sama dua kali, guru yang sama di dua kelompok, atau jam biasa yang bertumpuk). Migrasi menambah `guru.agama`, `jadwal_pelajaran.kelompok_agama`, dan mengganti unique kelas+hari+jam agar memperhitungkan kelompok. **Jalankan `php artisan migrate --force`.**
- **Presensi per agama**: daftar siswa pada sesi pelajaran agama hanya siswa seagama dengan kelompok jadwalnya (penulisan Dapodik seperti "Katholik" atau "Kristen Protestan" dikenali). Sesi biasa tidak berubah. Rekap wali kelas menampilkan agama kelompok di kepala kolom.
- **Impor aSc**: pelajaran agama yang diajar beberapa guru dipecah menjadi satu jadwal per guru bila semua guru dikenali, punya **agama** (kolom baru di data Guru; terisi otomatis dari kolom Agama pada impor Dapodik PTK, atau isi manual di Data Induk → Guru) dan agamanya berbeda. Bila tidak, tetap hanya guru pertama dengan peringatan yang menyebut sebabnya. Impor ulang mengambil alih jadwal lama (satu guru tanpa agama) tanpa menggandakan.
- Peringatan impor aSc dirapikan: satu peringatan per guru yang belum diisi agamanya dan satu per susunan guru ganda (bukan per jam), agar laporan tidak berulang-ulang.
- Laporan **Kelengkapan data** mendapat kelompok *Pelajaran agama*: guru agama tanpa isian agama, agama siswa yang tidak dikenali, dan siswa yang agamanya tidak punya guru pada kelasnya.

## Kelengkapan data master
- Halaman baru **Data Induk → Kelengkapan data** (dan perintah `php artisan data:periksa [--json]`): laporan hanya-baca tentang apa yang masih kurang, dengan jumlah, contoh nama, dan langkah perbaikannya. Tingkat **Perlu** (fitur tidak berjalan benar) dan **Saran** (sebaiknya dilengkapi).
- Yang diperiksa: tahun ajaran/semester aktif, profil sekolah, kalender; kelas tanpa siswa/wali/Guru BK/jadwal; siswa tanpa kelas/akun/orang tua/WA orang tua/NIS/agama; guru tanpa akun/WA/NIP; jam pelajaran, jadwal yang memakai jam tidak berlaku pada harinya, guru di jadwal tanpa penugasan mengajar; bidang Waka dan hari piket kosong; jumlah Super Admin, Kepala Sekolah, dan Admin/TU. Tanpa migrasi; data tidak diubah.

## Pemulihan akun admin
- Perintah baru `php artisan akun:reset-password <username atau email>` untuk jalan pulih bila semua admin lupa password: password acak baru tampil sekali dan wajib diganti saat masuk; dicatat di audit log. Bila autentikator 2FA juga hilang: `php artisan akun:reset-2fa <username>`.

## Impor penugasan guru (wali kelas, Guru BK, Waka, guru piket)
- Jenis impor baru **Penugasan** (Impor → Unduh template → *Template penugasan guru*; juga bisa diunduh dari menu yang sama). Satu baris = satu penugasan pada **tahun ajaran aktif**; kolom: Jenis Penugasan (daftar pilihan), Guru, Kelas, Bidang Waka, Hari Piket.
- **Wali Kelas**: satu kelas satu wali; bila kelas sudah punya wali lain, wali lama diganti dan dicatat sebagai peringatan (peran wali lama dicabut bila ia tidak memegang kelas lain). **Guru BK**: satu atau beberapa kelas dipisahkan titik koma. **Waka**: bidang (Kurikulum, Kesiswaan, Sarpras, ...; "Waka Kurikulum" juga dikenali). **Guru Piket**: satu atau beberapa hari.
- Guru dicocokkan lewat nama (gelar boleh dihilangkan), NIP, NIK, atau kode aSc; nama yang cocok untuk dua guru ditolak. Kelas dicocokkan lewat nama/kode aSc ("10 E-1" = "X E-1"). Peran akun guru diberikan otomatis seperti saat menambah lewat menu Penugasan.
- **Bidang Waka Humas** ditambahkan (migrasi; sekarang: Kurikulum, Kesiswaan, Sarpras, Humas). **Jalankan `php artisan migrate --force`.**
- Hanya menambah/mengganti wali kelas; penugasan yang tidak ada di berkas tidak dihapus. Aman diulang. Tanpa migrasi.

## Jam pelajaran berbeda per hari (Senin–Kamis dan Jumat)
- **Jam pelajaran kini punya rentang hari** (kolom baru `hari_mulai`/`hari_selesai`; jam yang sudah ada otomatis berlaku Setiap hari). Nomor jam ke- boleh sama untuk kelompok hari berbeda (mis. jam ke-2 Senin–Kamis 07.45–08.30 dan jam ke-2 Jumat 07.45–08.20); tumpang tindih hanya diperiksa pada hari yang beririsan. Unique `urutan` diganti unique (urutan, hari mulai, hari selesai). **Jalankan `php artisan migrate --force`.**
- **Jenis baru "Kegiatan"** untuk tadarus/kerohanian, senam/literasi, dan semutlis: tercatat sebagai waktu tetapi tidak dapat dijadwalkan. Nomor jam ke- boleh 0–20.
- **Template dan impor jam pelajaran** mendapat kolom **Hari** (Setiap hari, Senin-Kamis, Jumat, atau rentang lain; kosong = Setiap hari, sehingga berkas lama tetap dapat diimpor). Pencocokan dengan data lama memakai nomor jam ke- + irisan hari, sehingga jam lama yang berlaku setiap hari dipecah mengikuti berkas, dan **jadwal yang sudah ada otomatis dipindahkan ke jam yang berlaku pada harinya** (mis. jadwal Jumat ke jam Jumat).
- Formulir jadwal hanya menawarkan jam yang berlaku pada hari terpilih; impor jadwal CSV dan aSc mencari jam menurut hari (aSc: jam yang dipakai tiap hari harus sudah ada untuk hari itu).

## Data master: karyawan/PTT, guru GTT, dan ruang
- **Impor karyawan (PTT, TU, penjaga, dll.)** dari template Excel (Impor Dapodik → Impor baru → *Karyawan/PTT*; template dapat diunduh dari halaman Karyawan atau menu Impor). Kolom: Nama, NIK (16 digit, kunci unik), JK, Jabatan, Status Kepegawaian, No. WhatsApp/HP, Email, Buat Akun. **Buat Akun = Ya** membuat akun staf (username = NIK, password awal acak di Akun → Password awal, **tanpa peran jabatan**; peran Admin/TU tetap diberikan Super Admin, yang mewajibkan email dan 2FA). NIK yang sudah terdaftar sebagai guru ditolak. Kolom baru di tabel `karyawan`: `nik`, `jk`, `status_kepegawaian`, `email`; formulir Karyawan di panel ikut diperluas.
- **Data ruang** (menu baru **Data Induk → Ruang**, juga impor dari template Excel): kode (opsional, unik), nama ruang (unik), jenis (ruang kelas, laboratorium, perpustakaan, aula, ruang guru, ruang Kepala Sekolah, ruang TU, ruang BK, UKS, masjid/mushola, ruang pertemuan, lapangan/olahraga, gudang, lainnya), kapasitas, gedung/lantai, kondisi (baik, rusak ringan, rusak berat), luas m² (opsional), keterangan, dan status aktif. Tabel baru `ruang`. Belum terhubung ke jadwal atau kelas; disiapkan sebagai dasar modul peminjaman ruang (Tahap 4). **Jalankan `php artisan migrate --force`.**
- **Template Excel lebih aman diisi**: kolom pilihan (JK, jabatan, status, jenis ruang, kondisi, Buat Akun) berupa daftar dropdown, dan kolom NIK/NIP/NUPTK/HP berformat teks agar Excel tidak memotong NIK 16 digit atau menghapus angka 0 di depan. Template guru memakai mekanisme yang sama.
- **Guru honor/GTT tanpa NIP kini otomatis dibuatkan akun** saat impor: username = NIP, bila kosong NUPTK, lalu email, lalu NIK (sebelumnya tanpa NIP dan email akun tidak dibuat).

## Penugasan guru mengajar otomatis dari jadwal
- Tombol **Buat dari jadwal** di **Penugasan → Guru mengajar**: menurunkan penugasan (guru + kelas + mata pelajaran) dari jadwal pelajaran **tahun ajaran aktif**, plus menambahkan mata pelajaran ke guru (Guru mapel) agar formulir penugasan tetap konsisten. Kotak konfirmasi menampilkan hitungan lebih dulu (berapa penugasan baru, yang sudah ada, dan yang tidak punya jadwal).
- Hanya **menambah**: penugasan yang sudah ada tidak diubah, dan yang tidak ada di jadwal tidak dihapus. Aman dijalankan berulang (tidak menggandakan) dan dicatat di audit. Tanpa migrasi.

## Impor jadwal dari aSc Timetables (XML)
- Jenis impor baru **Jadwal pelajaran dari aSc Timetables (XML)** (Impor → Impor baru): unggah ekspor XML aSc (*aSc Timetables 2012 XML*), lihat pratinjau, lalu terapkan. Satu kartu aSc = satu jadwal (kelas, hari, jam ke-); aturan upsert/bentrok sama dengan impor CSV.
- Penyesuaian khas aSc: nama kelas **"10 E-1" dicocokkan dengan "X E-1"** (10/11/12 = X/XI/XII); nama guru dicocokkan **tanpa gelar dan tanda baca** (juga lewat kode aSc/NIP/NIK; nama yang cocok untuk dua guru ditolak, bukan ditebak); entri "A / B" memakai orang pertama yang dikenali; mata pelajaran yang belum ada dibuat saat diterapkan (tercantum di pratinjau).
- **Jam ke- aSc harus sudah ada di Jam pelajaran** dengan nomor yang sama (jenis Pelajaran); bila belum, impor gagal dengan pesan jelas. Bila waktunya berbeda, muncul peringatan dan aplikasi memakai waktu miliknya.
- Pelajaran dengan beberapa guru (mis. Pendidikan Agama dibagi per agama dalam satu kelas) hanya mencatat **guru pertama**, karena jadwal aplikasi menyimpan satu guru per kelas per jam; sisanya dilaporkan sebagai peringatan. Tanpa migrasi.

## Kalender akademik: libur dan kegiatan
- Menu baru **Jadwal → Kalender akademik**: daftar libur dan kegiatan sekolah dengan **rentang tanggal** (mis. Asesmen Sumatif 10-18 September), jenis **Libur** atau **Kegiatan**, dan opsi **Meniadakan KBM** untuk kegiatan yang menggantikan pelajaran biasa. Tabel baru `kalender_akademik`; kolom `hari_libur.kalender_id`. **Jalankan `php artisan migrate --force`.**
- **Libur** (dan kegiatan yang meniadakan KBM) otomatis dijabarkan per hari ke **Hari libur**, sehingga sesi presensi tidak dibentuk. Rentang tidak memuat Sabtu/Ahad; libur satu hari selalu dicatat. Hari libur manual tidak ditimpa. Mengubah atau menghapus entri memperbarui hari liburnya (sesi hari mendatang dibentuk kembali). Hari libur bersumber kalender tidak dapat dibatalkan manual dari menu Hari libur (ubah lewat Kalender akademik); kolom **Sumber** ditambahkan.
- **Template Excel + impor** kalender pendidikan (Impor → Unduh template → *Template kalender pendidikan*; jenis impor *Kalender pendidikan*). Kolom: Tanggal Mulai, Tanggal Selesai, Kegiatan, Jenis, Meniadakan KBM. Entri dikenali dari nama + tanggal mulai (impor ulang tidak menggandakan).
- Kegiatan secara bawaan **tidak** meniadakan KBM, jadi perilaku presensi tidak berubah kecuali Anda mengaktifkannya.

## Data master: template mata pelajaran dan jam pelajaran
- **Template Excel + impor** untuk **Mata pelajaran** (kolom: Kode, Nama Mata Pelajaran, Kode aSc) dan **Jam pelajaran** (Jam ke-, Jenis, Jam Mulai, Jam Selesai, Keterangan). Unduh dari menu **Impor → Unduh template** atau dari tombol di halaman Mata pelajaran/Jam pelajaran; unggah lewat **Impor baru** dengan jenis baru *Mata pelajaran* atau *Jam pelajaran* (ada pratinjau sebelum diterapkan).
- Mata pelajaran: upsert berdasarkan nama (huruf besar/kecil tidak dibedakan), kode unik, impor ulang tidak membuat data ganda, yang tidak ada di berkas tidak dihapus.
- Jam pelajaran: upsert berdasarkan nomor jam ke-. Jam ditulis `HH:MM` (juga terbaca `7.30`, `07:00:00`, atau format jam Excel). Dropdown Jenis (Pelajaran/Istirahat), nomor 1-20, dan kolom jam divalidasi serta berformat teks. **Tumpang tindih diperiksa terhadap keadaan akhir**, jadi menggeser seluruh jam sekaligus tidak ditolak oleh jam lama; jam yang bertabrakan dengan jam lain (di berkas atau di basis data) ditolak dengan pesan jelas.
- Tanpa migrasi.

## Perbaikan: kotak centang kelas, dan batas reset password
- **Perbaikan bug** pada **Guru mengajar** dan **Guru BK**: mengeklik satu kotak kelas sebelumnya mencentang semuanya (kotak centang dan pilihan tunggal memakai nama state yang sama). Kini kotak centang memakai state tersendiri (`kelas_ids`) dan tiap kelas dapat dicentang sendiri-sendiri. Diverifikasi di browser.
- **Reset password** akun **Super Admin, Admin/TU, Kepala Sekolah, dan Waka** kini hanya dapat dilakukan **Super Admin** (mencegah Admin/TU mengambil alih akun pimpinan). Admin/TU tetap dapat mereset password guru, staf non-panel, siswa, dan orang tua. Pembatasan juga diberlakukan di sisi server, bukan hanya menyembunyikan tombol.

## Penugasan guru BK: beberapa kelas sekaligus
- Pada **Penugasan → Guru BK → Tugaskan guru BK ke kelas**, kolom Kelas kini berupa **kotak centang semua kelas** tahun ajaran terpilih (urut tingkat lalu nama, ada pencarian dan *pilih semua*), sehingga satu guru BK dapat ditugaskan ke banyak kelas sekaligus. Kelas yang sudah dipegang guru tersebut ditandai **(sudah)** dan dilewati bila tetap dicentang (tidak ada data ganda). Peran Guru BK tetap tersinkron otomatis. Formulir ubah tetap memakai pilihan satu kelas. Tanpa migrasi.

## Penugasan mengajar: kelas berupa kotak centang
- Pada **Penugasan → Guru mengajar → Tugaskan guru ke kelas**, kolom Kelas kini berupa **kotak centang semua kelas tahun ajaran aktif** (urut tingkat lalu nama, ada pencarian dan *pilih semua*), sehingga tinggal dicentang. Setelah guru dan mata pelajaran dipilih, kelas yang sudah ditugaskan ditandai **(sudah)** dan dilewati bila tetap dicentang (tidak ada data ganda). Formulir ubah tetap memakai pilihan satu kelas.

## Buat ulang password awal
- Daftar **Password awal** memang hanya dapat dibuka **satu kali** (setelah itu dihapus; sistem hanya menyimpan hash, jadi password asli tidak dapat ditampilkan lagi). Untuk akun yang **belum pernah masuk**, kini ada tombol **Buat ulang password awal** (Pengaturan → Akun → Password awal): pilih satu kelompok (Guru, Staf, atau kelas) atau semua; password lama tidak berlaku, yang baru muncul di daftar cetak, dikerjakan di antrean dan tercatat di audit log. Halaman juga menampilkan jumlah akun yang belum pernah masuk per jenis.
- Akun panel (Super Admin, Admin/TU, Kepala Sekolah, Waka), akun ber-2FA, akun yang sudah pernah masuk, dan akun yang daftar cetaknya masih menunggu **tidak** disentuh. Waktu masuk kini tercatat dari semua pintu (aplikasi, panel admin, panel pemantauan). Akun baru dari impor (guru, siswa, orang tua, karyawan) otomatis muncul di daftar cetak.

## TMT di sekolah ini (guru dan karyawan)
- **Kolom baru "TMT di sekolah ini"** (terhitung mulai tanggal bertugas di sekolah ini) pada data **Guru** dan **Karyawan**: ada di formulir dan tabel panel (tabel dapat diurutkan menurut TMT), serta di **template impor guru (GTT) dan karyawan (PTT)** sebagai kolom *TMT di Sekolah Ini* (tulis dd-mm-yyyy; kolom berformat teks). Tanggal yang tak terbaca diabaikan dengan peringatan. Impor ekspor Dapodik (yang tidak memuat kolom ini) **tidak menghapus** TMT yang sudah diisi. Kolom baru `guru.tmt_sekolah` dan `karyawan.tmt_sekolah` (migrasi `2026_12_17_000001`). **Jalankan `php artisan migrate --force`.**
- Tanggal berupa nomor seri Excel (mis. 44211, saat format sel hilang karena salin-tempel) kini ikut terbaca.

## Template impor lebih rapi: pulldown untuk semua kolom pilihan, guru tidak tetap
- **Guru tidak tetap (GTT/PTT, guru honor) dimasukkan lewat Impor → Jenis data "Daftar guru (Dapodik atau template guru/GTT)"**; menu Impor kini punya satu tombol pulldown **Unduh template** (jadwal CSV, guru/GTT, karyawan, ruang). Kolom **Status Kepegawaian** (PNS, PPPK, GTT/PTT Provinsi, GTT/PTT Kab/Kota, Guru Honor Sekolah, Tenaga Honor Sekolah, Lainnya) dan **Jenis PTK** berupa pulldown; huruf besar/kecil disamakan dengan daftar saat impor, nilai lain dari Dapodik tetap diterima (peringatan saja di Excel).
- **Semua template (guru, karyawan, ruang)** kini memakai aturan isian di Excel: pulldown untuk kolom pilihan, NIK harus tepat 16 karakter, kapasitas ruang bilangan bulat 0–65000, luas angka tidak negatif, serta petunjuk singkat yang muncul saat sel dipilih. Kolom NIK, NIP, NUPTK, tanggal lahir, RT/RW, dan HP berformat teks. Daftar yang boleh diperluas (jabatan, status, jenis PTK) hanya memberi peringatan, bukan memblokir.

## Pengerasan keamanan terhadap spam judi online dan iklan
- **Penyaring teks bebas** (`PenyaringKonten`): alasan izin (harian, per jam, mengajar), catatan keputusan, materi/kegiatan/kemajuan kelas/catatan jurnal, keterangan presensi, alasan koreksi, catatan BK, dan pengumuman ditolak bila memuat **tautan** (alamat web, nama domain, wa.me, t.me, penyingkat) atau **frasa khas judi online/iklan** (mis. "slot gacor", "togel", "maxwin"), termasuk yang disamarkan dengan spasi, tanda baca, angka pengganti huruf, atau karakter tak terlihat. Frasa dipilih khas spam, jadi materi tentang bahaya judi online tetap boleh. **Pengumuman staf boleh memuat tautan resmi**, tetapi frasa judi/iklan tetap ditolak.
- **Pesan WhatsApp**: isian pengguna (alasan, nama, dll.) yang membawa tautan/iklan diganti `[teks disembunyikan]` sebelum dikirim, jadi aplikasi tidak bisa dipakai menyebarkan spam ke WhatsApp orang lain. Kode verifikasi dibatasi **6 per nomor tujuan per jam** (selain batas per akun) agar satu nomor tidak dibanjiri dari banyak akun.
- **Header**: CSP kini membatasi semua sumber (skrip, gambar, font, koneksi, bingkai) ke domain sendiri, sehingga skrip/iklan pihak ketiga yang berhasil terselip tidak dapat dimuat; `X-Robots-Tag: noindex` dan `robots.txt` `Disallow: /` mencegah halaman terindeks mesin pencari. Bila ada fitur yang terblokir, `CSP_KETAT=false` di `.env` mengembalikan CSP lama (lalu laporkan).
- **Pemeriksaan kesehatan baru `berkas_publik`**: memberi peringatan bila ada berkas/folder asing di `public/` dan status gagal bila ada skrip PHP selain `index.php` (ciri halaman judi/webshell hasil peretasan).
- **Nginx**: contoh konfigurasi (`deploy/nginx.conf.example`) kini hanya mengeksekusi `index.php`; skrip PHP lain di `public/` menghasilkan 404. **Salin perubahan itu ke server lalu `sudo nginx -t && sudo systemctl reload nginx`.**
- **Dependensi diperbarui** (laravel/framework 13.46, guzzle 8.7, commonmark 2.10.12, carbon 3.15.2, dll.); `composer audit` bersih. Di server: `git pull`, `composer install --no-dev --optimize-autoloader`, `php artisan optimize:clear`.

## Jam pengingat dapat diatur dan pemeriksaan kesiapan WhatsApp
- **Jam pengingat dan ringkasan jam kosong kini diatur** di **WhatsApp → Pengaturan Fonnte → Pengingat presensi guru** (bawaan 15:30 dan 16:30). Penjadwal memeriksa tiap 5 menit pada hari kerja dan mengerjakan tiap jenis pesan **sekali per hari**, pada pemeriksaan pertama sesudah jamnya (tidak ada pesan ganda dan tidak terlewat bila penjadwal sempat mati). Atur jamnya sesudah jam pelajaran terakhir selesai. Tidak perlu migrasi atau seeder; cukup `git pull` dan `php artisan optimize:clear`.
- **Pemeriksaan kesiapan penerima**: dasbor admin (Perlu perhatian) menandai bila Kepala Sekolah/Waka Kurikulum belum dapat menerima WhatsApp (belum ada akunnya, akun belum tertaut ke data guru, atau nomor kosong) dan jumlah guru mengajar yang belum punya nomor WhatsApp. Halaman Pengaturan Fonnte menampilkan rinciannya (siapa dan masalahnya).

## Notifikasi WhatsApp dan lampiran untuk presensi dan jurnal
- **Izin mengajar**: pengajuan baru dikabarkan lewat WhatsApp ke Kepala Sekolah (dan Waka Kurikulum bila delegasi menyala); keputusan (disetujui/ditolak, beserta catatannya) dikabarkan ke guru pemohon.
- **Pengingat sesi belum terisi** (harian, hari kerja; jam bawaan 15:30): satu pesan per guru berisi daftar sesi yang presensi dan/atau kemajuan kelasnya belum tersimpan, beserta batas pengisian (H+1 bawaan). Sesi berizin disetujui tidak diingatkan.
- **Ringkasan jam kosong** (harian, hari kerja; jam bawaan 16:30): ke Kepala Sekolah dan Waka Kurikulum, per guru, hanya bila ada jam kosong hari itu.
- Nomor tujuan diambil dari **No. WhatsApp pada data guru** (diisi admin); guru tanpa nomor dilewati tanpa mengganggu proses utama. Lima kejadian baru muncul di **WhatsApp → Templat pesan** (dapat diubah isinya dan dinonaktifkan satu per satu) dan memakai antrean, jam kirim, jeda, dan percobaan ulang yang sama dengan notifikasi lain. Perintah `presensi:ingatkan` dan `presensi:ingatkan --ringkasan` dapat dijalankan manual dan aman diulang (satu pesan per guru per hari).
- **Lampiran opsional** pada izin mengajar (surat dokter/surat tugas; JPG, PNG, PDF; maksimal 3 MB; tipe diperiksa dari isi berkas). Disimpan di disk privat dan hanya dapat dibuka pemohon dan penyetuju yang berwenang. Kolom baru `izin_mengajar.lampiran` (migrasi `2026_12_15_000001`). **Jalankan `php artisan migrate --force`.** Pastikan penjadwal (`schedule:run` tiap menit) aktif di server.

## Izin tidak mengajar guru (Tahap 3)
- **Guru mengajukan izin tidak mengajar** di aplikasi (menu **Izin mengajar**): jenis (sakit, tugas dinas/pelatihan, keperluan pribadi/keluarga, lainnya), rentang tanggal atau jam tertentu pada satu hari, dan alasan. Boleh diajukan sebelum hari izin, atau sesudahnya paling lama **3 hari**; rentang paling panjang 14 hari; pengajuan yang bertumpuk ditolak. Guru dapat membatalkan pengajuan yang menunggu (yang sudah disetujui hanya sebelum hari pertama izin).
- **Kepala Sekolah memutuskan** di panel pemantauan (**Izin mengajar guru**: setujui, atau tolak dengan alasan). Kepala Sekolah dapat **mendelegasikan** kepada Waka Kurikulum lewat tombol di halaman itu (dapat dicabut kapan saja); tidak seorang pun dapat memutuskan izinnya sendiri. Semua keputusan tercatat di audit log.
- **Dampak**: sesi yang sudah lewat tanpa terisi tetapi guru terjadwalnya berizin disetujui berstatus **Izin disetujui**, bukan jam kosong, di supervisi, dasbor, dan rekap. Rekap per guru mendapat kolom *Izin disetujui*; persen mengajar dihitung dari sesi yang tidak berizin. Waka Kurikulum menugaskan guru pengganti dari Supervisi mengajar (juga untuk sesi berizin). Dasbor pemantauan memuat kartu **Izin mengajar guru** (menunggu keputusan dan guru berizin 7 hari ke depan).
- Tabel baru `izin_mengajar` (migrasi `2026_12_14_000001`) dan izin `ajukan-izin-mengajar` serta `setujui-izin-mengajar`. **Jalankan `php artisan migrate --force` dan `php artisan db:seed --class=PeranDanIzinSeeder --force`.**

## Panel pemantauan dan aturan jam kosong (Tahap 2)
- **Panel desktop baru `/pemantauan`** untuk Kepala Sekolah dan Wakil Kepala Sekolah (juga dapat dibuka Super Admin): dasbor (ringkasan mengajar bulan ini, kehadiran hari ini, jam kosong hari ini, tren, guru piket, pengumuman), **Supervisi mengajar** (tabel dengan penyaring tanggal, status, guru, kelas) dan **Rekap per guru** (per bulan, dapat diunduh Excel). Cakupan penuh untuk Kepala Sekolah, Super Admin, dan Waka Kurikulum; Waka lain hanya melihat jam kosong tanpa jurnal dan tanpa rekap. Waka Kurikulum dapat menugaskan guru pengganti dari tabel.
- Panel ini memakai **email dan autentikasi dua langkah** seperti panel admin. Izin baru `akses-panel-pemantauan`. Aksi baru **Atur email** (Akun → Data akun) untuk mengisi email akun guru/Waka/Kepala Sekolah; akun Super Admin hanya dapat diubah Super Admin. **Jalankan `php artisan db:seed --class=PeranDanIzinSeeder --force`.**
- **Aturan terisi/jam kosong**: sesi dihitung terisi (guru mengajar) bila **presensi dan kemajuan kelas tersimpan**; sesi yang sudah lewat tanpa itu dihitung **jam kosong** (sebelumnya "belum diisi"). Kemajuan kelas kini wajib untuk menandai sesi selesai, dan layar guru memberi tanda bila kemajuan kelas belum diisi. Berlaku di supervisi, dasbor admin, dan rekap.
- Terlambat mengisi tetap dihitung mengajar (ditandai terlambat); sesi yang diajar guru pengganti dicatat sebagai "digantikan" pada guru terjadwal.

## Arsitektur modul (Tahap 1)
- Aplikasi kini dibagi menjadi **modul**. Daftar modul ada di kode (`App\Services\Modul\RegistriModul`); modul awal: **Presensi dan jurnal** dan **Bimbingan konseling**. Keduanya otomatis untuk semua peran, sehingga tampilan pengguna tidak berubah; hak di dalam modul tetap diatur role dan Policy.
- Menu **Pengaturan → Modul** (Super Admin): saklar nyala/mati per modul. Modul yang dimatikan hilang dari menu aplikasi, menu panel admin, dan widget dasbor, dan alamatnya ditolak (403). Data tidak dihapus. Tercatat di audit log.
- Aksi **Atur modul** di Akun → Data akun: menugaskan modul per akun (dan memberi role modul). Aksi ini baru tampil setelah ada modul yang dapat ditugaskan.
- Widget dasbor admin kini dibatasi izin (kehadiran, tren, guru piket: izin dasbor sekolah dan modul presensi; siswa per tingkat: izin lihat data induk).
- Izin baru `kelola-modul` (Super Admin) dan dua tabel baru `modul` dan `modul_pengguna` (migrasi `2026_12_13_000001`). **Jalankan `php artisan migrate --force` dan `php artisan db:seed --class=PeranDanIzinSeeder --force`.** Tes baru `MatriksPeranMenuTest` (jaring pengaman role x menu) dan `ModulTest`.

## Menu admin lebih ringkas
- Dasbor admin dirancang ulang: kartu angka (siswa, guru, kelas, izin) kini dapat diklik, ditambah **Kehadiran hari ini** (persen hadir, enam status, kemajuan pengisian sesi), **Perlu perhatian** (izin menunggu, sesi belum diisi, guru tanpa mapel, kelas tanpa wali kelas, password awal menunggu, pesan WhatsApp gagal), **Tren kehadiran 14 hari**, **Siswa per tingkat**, **Guru piket hari ini**, dan **Pengumuman terbaru**.
- Siswa, Guru, dan Karyawan disatukan dalam satu menu **Pengguna** (grup Data Induk) dengan tiga tab. Alamat halaman kini `/admin/pengguna/siswas`, `/admin/pengguna/gurus`, `/admin/pengguna/karyawans`; `/admin/pengguna` langsung membuka tab Siswa.
- Tahun ajaran dan Semester disatukan dalam menu **Tahun ajaran dan semester** dengan dua tab (`/admin/periode-akademik/tahun-ajarans`, `/admin/periode-akademik/semesters`).
- Wali kelas, Guru BK per kelas, dan Wakil kepala sekolah disatukan dalam menu **Penugasan** (`/admin/penugasan/wali-kelas`, `/admin/penugasan/penugasan-bks`, `/admin/penugasan/penugasan-wakas`). Grup Data Induk kini berisi enam menu.
- Menu **Penugasan** bertambah dua tab: **Guru mapel** (mata pelajaran yang dapat diampu tiap guru; boleh lebih dari satu) dan **Guru mengajar** (kelas yang diampu guru untuk suatu mata pelajaran, bisa memilih beberapa kelas sekaligus; mata pelajaran dibatasi pada yang sudah ditetapkan di Guru mapel). Tabel baru `guru_mata_pelajaran` dan `guru_mengajar` (migrasi `2026_12_12_000001`); jalankan `php artisan migrate`. Data ini belum dipakai untuk memeriksa jadwal pelajaran.
- Menu **Mata pelajaran** dipindah dari grup Jadwal ke Data Induk.
- Grup baru **Pengaturan** dengan tiga menu: **Data sekolah** (sebelumnya Identitas sekolah), **Akun** (tab *Data akun* dan *Password awal*; Password Awal tidak lagi berupa tautan terpisah) dan **WhatsApp** (tab *Pengaturan Fonnte*, *Templat pesan*, *Log pengiriman*). Alamat: `/admin/akun/akuns`, `/admin/akun/password-awal`, `/admin/whatsapp/pengaturan-fonnte`, `/admin/whatsapp/templat-was`, `/admin/whatsapp/notifikasi-was`.

## Tampilan baru
- Warna dari logo sekolah (toska, hijau daun, kunyit, merah saga), motif kawung, huruf Plus Jakarta Sans (di-host sendiri). Lihat docs/TEMA.md.
- Gaya modern: kartu putih bersudut bulat dengan bayangan lembut, pita bergradasi toska dengan satu bunga kawung, ikon pada setiap menu dan judul halaman.
- Beranda: kartu menu utama, kisi menu berikon dengan lencana angka, daftar akun berikon. Navigasi bawah tetap (Beranda, dua menu utama, Pengumuman) di semua halaman aplikasi.
- Halaman masuk: ikon pada kolom isian, logo dalam lingkaran di atas pita gradasi.
- Panel admin: sidebar terang dengan ikon, menu aktif toska, pita sambutan bergradasi dan kartu angka berikon, halaman masuk bergradasi, mode gelap dimatikan.
- Avatar admin kini inisial buatan server; sebelumnya nama staf dikirim ke ui-avatars.com.
- Perbaikan: font aplikasi sebelumnya tidak pernah termuat; kini dimuat dengan `Vite::fonts()`.

## Setelah Fase 8 — akun admin dan keamanan
- **2FA wajib untuk panel admin** (aplikasi autentikator + kode pemulihan; rahasia terenkripsi). Sesi dari `/masuk` diminta masuk ulang saat membuka `/admin`. Dapat dimatikan sementara dengan `WAJIB_2FA_ADMIN=false` (tidak disarankan).
- **Halaman *Akun dan peran***: daftar akun guru/staf, *Buat akun staf*, *Atur peran jabatan* (Super Admin, Admin TU, Kepala Sekolah; Super Admin terakhir dilindungi; tercatat di audit), atur ulang password, reset 2FA. Perintah `akun:reset-2fa`.
- Seeder `AdminAwalSeeder` (dipanggil `DatabaseSeeder`): Super Admin awal `admin.sekolah` dengan hash password acak; wajib ganti password + 2FA saat masuk pertama.
- Reset password lewat WhatsApp (`/lupa-password`), skrip pemasangan server otomatis (`deploy/pasang-server.sh`, diuji di CI), `akun:buat-superadmin`.

## Fase 8 — Penguatan, uji beban, dokumentasi
- Keamanan: 19 advisori dependensi ditutup (Filament 5.12.3, Livewire 4.4.10); header keamanan; batas login per IP; waktu respons login seragam; HTTPS/cookie secure di produksi; properti Livewire dikunci; batas laju ekspor; `.gitignore` privasi. Lihat docs/KEAMANAN.md.
- Perkakas uji beban: `beban:siapkan/bersihkan` (data fiktif hingga ±1,3 juta presensi), `beban:agregat`, `tools/uji-beban.mjs`, workflow manual.
- Operasional: `kesehatan:periksa`, detak penjadwal, `data:bersihkan` (retensi), skrip backup/pulihkan terenkripsi (diuji di CI), contoh Nginx/Supervisor/cron, `.env.production.example`.
- Dokumentasi: panduan pengguna per peran, panduan operasional, rencana uji coba.

## Fase 7 — Dashboard, supervisi, BK, PWA, pengumuman
Presensi siswa/orang tua, dashboard kehadiran (Excel/cetak), supervisi + guru pengganti di PWA, modul Guru BK (catatan rahasia), PWA offline baca, pengumuman dengan WhatsApp opsional.

## Fase 6 — Notifikasi WhatsApp (Fonnte)
Antrean berjeda dan berjam kirim, coba ulang, verifikasi nomor orang tua, panel pengaturan/templat/log.

## Fase 5 — Perizinan
Izin harian (orang tua) dan per jam (siswa), persetujuan berjenjang, pengisian otomatis presensi, lampiran privat.

## Fase 4 — Presensi dan jurnal · Fase 3 — Jadwal dan piket · Fase 2 — Data induk dan impor Dapodik · Fase 1 — Akun, peran, audit · Fase 0 — Fondasi
Lihat docs/FASE-1.md … FASE-4.md dan docs/PRD.md.
