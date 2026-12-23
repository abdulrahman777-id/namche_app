# PRD — Modul Pemilihan Mata Pelajaran Pilihan (kelas X)

| Informasi | Isi |
|---|---|
| Status | **Draf 1 untuk ditinjau**: belum dikerjakan |
| Tanggal | 23 Desember 2026 |
| Pemilik keputusan | Waka Kurikulum (usul), Kepala Sekolah |
| Modul | Baru: `mapel_pilihan` (didaftarkan di `RegistriModul`, lihat docs/MODUL.md) |
| Bergantung pada | Data induk (siswa, kelas, mapel), jadwal, presensi dan jurnal |

Dokumen ini mengikuti gaya docs/PRD.md: tiap persyaratan berkode (MP-xx) dengan kriteria penerimaan. Bagian 9 berisi **asumsi dan pertanyaan terbuka** yang perlu dijawab sebelum desain rinci.

## 1. Latar belakang dan tujuan
Pada semester depan siswa kelas X memilih mata pelajaran pilihan. Pemilihan hendak dilakukan **langsung oleh siswa** lewat aplikasi, tanpa formulir kertas atau rekap manual. Sekolah menawarkan **10 mata pelajaran pilihan**; tiap siswa memilih **4** dan mengurutkannya menurut **prioritas**; satu kelompok belajar berkuota **36 siswa**.

Tujuan:
1. Siswa memilih 4 dari 10 mapel dengan urutan prioritas, dalam periode yang ditetapkan sekolah.
2. Waka Kurikulum memantau siapa yang sudah dan belum memilih, lalu menjalankan **alokasi yang adil dan dapat dijelaskan** ketika peminat melebihi kapasitas.
3. Hasilnya menjadi **kelompok belajar** yang langsung dipakai jadwal, presensi, dan jurnal (siswa hanya muncul di daftar hadir mapel pilihannya).
4. Tidak ada pekerjaan rekap manual: daftar per kelompok, peminat versus kuota, dan siswa yang belum memilih tersedia sebagai laporan.

Di luar cakupan (versi ini): syarat nilai atau tes minat, validasi kombinasi mapel menurut kurikulum, pemilihan tingkat XI dan XII (model data dibuat umum per tingkat, tetapi hanya kelas X yang disiapkan), notifikasi WhatsApp (menunggu Fonnte), penyusunan jadwal otomatis.

## 2. Pengguna dan hak akses
| Peran | Hak |
|---|---|
| Siswa kelas X | Memilih dan mengubah pilihan sendiri selama periode buka; melihat hasil penempatan |
| Orang tua | Melihat pilihan dan hasil anak (hanya baca) |
| Wali kelas | Melihat status pilihan siswa kelasnya (sudah atau belum, dan pilihannya); tidak mengubah |
| Waka Kurikulum (bidang Kurikulum) dan Admin/TU | Mengelola periode dan tawaran; memantau; menjalankan alokasi; menempatkan manual; mengisi pilihan atas nama siswa (tercatat di audit) |
| Kepala Sekolah | Hanya lihat laporan |
| Guru pengampu | Melihat kelompok dan anggotanya; presensi lewat sesi biasa |

Izin baru ditambahkan di `Izin` dan `PeranDanIzinSeeder`, sehingga **rilis perlu `db:seed --class=PeranDanIzinSeeder`**.

## 3. Alur singkat
1. **Persiapan (Waka/TU):** buat *periode pemilihan* (semester tujuan, tingkat X, jumlah pilihan 4, tanggal buka dan tutup), lalu isi *tawaran* (10 mapel, kuota per kelompok 36, deskripsi singkat, batas jumlah kelompok bila ada).
2. **Pemilihan (siswa):** saat periode buka, siswa memilih 4 mapel, mengurutkan prioritas 1–4, lalu menekan **Kirim pilihan**. Boleh diubah sampai tutup.
3. **Pemantauan:** Waka dan wali kelas melihat siapa yang belum memilih, dan mengingatkan.
4. **Alokasi:** setelah tutup, Waka menetapkan jumlah kelompok per mapel, melihat **pratinjau alokasi**, lalu **menerapkannya**. Siswa yang tidak kebagian ditangani manual.
5. **Final:** hasil dikunci menjadi kelompok belajar; siswa dan orang tua melihat hasilnya.
6. **Jadwal dan presensi:** kelompok dijadwalkan dan dipakai seperti kelompok agama (bagian 6).

## 4. Persyaratan fungsional
**MP-01 Periode dan tawaran (P0).** Waka/TU membuat periode (tingkat, semester tujuan, jumlah pilihan, buka, tutup) dan menambah tawaran dari daftar mata pelajaran yang ada (kuota per kelompok, maksimal kelompok opsional, deskripsi, guru pengampu opsional).
- Satu periode aktif per tingkat dan semester. Tawaran tidak dapat diubah kuotanya menjadi di bawah jumlah anggota yang sudah ditempatkan.
- Status periode: *draf → buka → tutup → teralokasi → final*. Tombol "Buka kembali" tersedia sebelum alokasi diterapkan.

**MP-02 Pemilihan oleh siswa (P0).** Halaman mobile-first berisi 10 kartu mapel; siswa memilih tepat sejumlah pilihan, mengurutkan prioritas (tombol naik/turun, bukan seret-lepas), melihat ringkasan, lalu mengirim.
- Hanya siswa aktif tingkat X yang termasuk dalam periode. Siswa lain mendapat 403.
- Dapat mengirim ulang sampai tutup; yang tersimpan adalah pengiriman terakhir. Pengiriman tidak lengkap (kurang dari 4, ganda, mapel di luar tawaran) ditolak dengan pesan yang jelas.
- Setelah kirim siswa melihat bukti ("Pilihan Anda tersimpan pada ...") dan ringkasannya.
- **Jumlah peminat per mapel tidak ditampilkan** selama periode buka agar siswa tidak ikut-ikutan; kuota boleh ditampilkan. (Dapat diubah Waka; lihat pertanyaan 7.)
- Setelah tutup, siswa tidak dapat mengubah; yang belum memilih ditandai.

**MP-03 Pemantauan (P0).** Waka/TU melihat jumlah sudah/belum memilih per kelas dan daftar yang belum; wali kelas melihat kelasnya sendiri. Ada unduhan Excel.

**MP-04 Pengisian atas nama (P1).** Waka/TU dapat mengisi atau mengubah pilihan siswa (mis. siswa tanpa akses ponsel) selama periode atau sesudah tutup sebelum alokasi; tercatat di audit dengan alasan.

**MP-05 Alokasi (P0).** Setelah tutup, Waka menetapkan jumlah kelompok per mapel (bawaan: peminat dibagi 36, dibulatkan ke atas, dibatasi maksimal kelompok bila diisi). Kapasitas tiap mapel = jumlah kelompok × kuota.
Algoritma **bergilir menurut prioritas**:
1. Putaran 1: seluruh pilihan prioritas 1. Pada mapel yang peminatnya melebihi sisa kapasitas, pemenang dipilih dengan **undian** (acak berbenih); sisanya menunggu.
2. Putaran 2, 3, 4 memproses prioritas 2, 3, 4 pada kapasitas yang tersisa dengan aturan yang sama.
3. Siswa yang belum mendapat sejumlah mapel yang dipilihnya masuk daftar **perlu penempatan manual**, disertai mapel yang masih ada kursinya.
- Pratinjau menampilkan peminat versus kapasitas, jumlah siswa terpenuhi penuh, sebagian, dan belum; penerapan baru dilakukan setelah Waka menekan *Terapkan*.
- **Benih undian dan hasilnya dicatat** (dapat diaudit dan diulang dengan hasil identik); menjalankan ulang pratinjau dengan benih yang sama menghasilkan hasil yang sama.
- Penerapan idempotent: sebelum final, alokasi boleh diulang dan menggantikan hasil otomatis tanpa menghapus penempatan manual.

**MP-06 Penempatan manual (P0).** Waka memindahkan siswa antar kelompok, menambah siswa ke mapel yang masih ada kursi, atau melebihi kapasitas dengan peringatan dan alasan. Setiap perubahan tercatat di audit.

**MP-07 Kelompok belajar (P0).** Hasil alokasi menjadi kelompok bernama (mis. "Fisika-1") berisi anggota, dengan guru pengampu. Kelompok dalam satu mapel dibagi rata. Pengampu dapat diisi dari penugasan mengajar (guru yang sudah ditugaskan pada mapel itu).

**MP-08 Jadwal (P0).** Jadwal pelajaran mendukung entri **kelompok belajar** (di samping kelas dan kelompok agama): impor aSc dan form jadwal mengenali kelompok. Pengecekan bentrok bertambah: **seorang siswa tidak boleh berada di dua kelompok pada hari dan jam yang sama**, dan tidak boleh bentrok dengan pelajaran kelasnya.

**MP-09 Presensi dan jurnal (P0).** Sesi mapel pilihan memuat hanya anggota kelompok (seperti `RosterSesi` untuk agama). Presensi siswa tetap terhitung pada rekap kelas induk siswa, wali kelas melihatnya, dan pola BK serta dashboard memakai **kelas siswa**, bukan kelas sesi.

**MP-10 Laporan dan ekspor (P0).** Excel dan layar: daftar anggota per kelompok, peminat versus kuota per mapel, siswa belum memilih, siswa belum ditempatkan, hasil per kelas (untuk wali kelas), dan rekap hasil alokasi (untuk bukti kepada orang tua).

**MP-11 Kelengkapan data (P1).** `data:periksa` dan halaman Kelengkapan data mendapat grup "Mapel pilihan": siswa kelas X tanpa penempatan penuh setelah alokasi, kelompok tanpa guru, kelompok tanpa jadwal, dan siswa yang bentrok.

**MP-12 Impor tawaran (P2).** Template Excel tawaran mapel pilihan, selaras dengan template data master lain.

## 5. Model data (usulan)
| Tabel | Isi |
|---|---|
| `periode_pilihan_mapel` | semester_id, tingkat, jumlah_pilihan, buka, tutup, status, benih_undian, dialokasi_pada |
| `tawaran_mapel_pilihan` | periode_id, mata_pelajaran_id, kuota, maks_kelompok, jumlah_kelompok, deskripsi, aktif |
| `pilihan_mapel_siswa` | periode_id, siswa_id, tawaran_id, prioritas (1–4), dikirim_pada, diisi_oleh_user_id; unik (periode, siswa, prioritas) dan (periode, siswa, tawaran) |
| `kelompok_belajar` | periode_id, tawaran_id, mata_pelajaran_id, nama, guru_id, kuota |
| `anggota_kelompok_belajar` | kelompok_id, siswa_id, sumber (alokasi/manual), prioritas_terpenuhi; unik (kelompok, siswa) |
| `jadwal_pelajaran` | + `kelompok_belajar_id` (nullable); indeks unik jadwal mencakup kelompok |

Pilihan siswa dan alokasi **tidak mengubah `rombel`** (siswa tetap satu kelas induk). Audit mencatat pengiriman, alokasi, dan perubahan manual tanpa memuat data di luar yang perlu.

## 6. Integrasi dengan fitur yang sudah ada
- **Pelajaran agama** (`jadwal_pelajaran.kelompok_agama`, `RosterSesi`, `CekBentrokJadwal`) menjadi contoh langsung: kelompok pilihan memakai pola yang sama (entri jadwal berkelompok, roster per kelompok, cek bentrok per anggota). Keputusan teknis di desain rinci: kolom `kelas_id` pada sesi diisi kelas induk kelompok agar laporan lama tetap berjalan; kolom kelompok menentukan roster.
- **Jam pelajaran per hari** dan impor aSc: aSc harus bisa memuat mapel pilihan sebagai kelompok.
- **Dashboard, rekap wali kelas, pola BK, jurnal**: semuanya diuji ulang agar siswa yang belajar di kelompok lain tetap dihitung di kelas induknya.
- **Penugasan mengajar**: pengampu kelompok memakai `guru_mengajar`; tombol "Buat dari jadwal" mengenali kelompok.

## 7. Non-fungsional
- **Lonjakan pembukaan:** ±300 siswa kelas X dapat mengirim dalam beberapa menit pertama. Pengiriman satu transaksi pendek; tanpa angka peminat langsung; tes beban (tests/Beban) mensimulasikan 300 pengiriman bersamaan pada VPS 2 GB.
- **Keadilan dan transparansi:** hasil alokasi dapat dijelaskan (putaran, prioritas, undian) dan dapat diaudit.
- **Privasi:** pilihan siswa hanya terbaca siswa itu, orang tuanya, wali kelasnya, dan pengelola; tidak ada data baru di luar yang perlu.
- **Keamanan:** hak per peran lewat Policy; siswa tidak dapat membuka atau mengubah pilihan siswa lain; penyaringan teks bebas bila ada.
- **Aksesibilitas:** target sentuh minimal 44 px, pengurutan tanpa seret-lepas, label terlihat.

## 8. Rilis bertahap
| Rilis | Isi | Syarat selesai |
|---|---|---|
| **R1: Pemilihan** (didahulukan karena terikat tanggal pemilihan) | MP-01 s.d. MP-04, pemantauan, ekspor Excel pilihan | Siswa dapat memilih, Waka dapat memantau dan mengekspor, tes dan CI hijau |
| **R2: Alokasi dan kelompok** | MP-05 s.d. MP-07, MP-10, MP-11 | Alokasi terjelaskan dan teruji; kelompok terbentuk; siswa dan orang tua melihat hasil |
| **R3: Jadwal dan presensi** | MP-08, MP-09, MP-12 | Jadwal kelompok, cek bentrok, roster presensi, rekap tidak terganggu |

## 9. Asumsi dan pertanyaan terbuka
Jawaban dari Anda sudah dipakai: periode untuk **semester depan**; **4 pilihan dari 10**; **kuota 36**; **prioritas**; **siswa memilih langsung**. Yang masih perlu dikonfirmasi:

1. **Apakah siswa mengambil keempat mapel yang dipilihnya** (prioritas hanya menentukan siapa yang kebagian bila rebutan), atau 4 pilihan itu daftar cadangan dengan lebih sedikit mapel yang akhirnya diambil? *Asumsi: semua empat diambil.*
2. **Kuota 36 berlaku per kelompok.** Berapa maksimal kelompok per mapel (batas guru dan ruang)? Tanpa batas, semua peminat tertampung dan prioritas tidak pernah menentukan. *Asumsi: ada batas yang diisi Waka per mapel.*
3. **Aturan ketika peminat melebihi kapasitas:** undian tercatat (asumsi), urutan pengiriman, nilai, atau keputusan Waka?
4. **Masa berlaku pilihan:** satu semester atau satu tahun ajaran, dan apakah siswa boleh pindah di tengah?
5. **Kombinasi:** ada mapel yang wajib dipilih bersama, tidak boleh dipilih bersama, atau satu rumpun yang wajib terwakili?
6. **Jadwal mapel pilihan:** apakah semua kelompok memakai **blok jam paralel** untuk seluruh kelas X, dan apakah jadwalnya sudah ada di aSc atau disusun sesudah alokasi? Ini menentukan R3.
7. **Transparansi:** perlukah siswa melihat jumlah peminat selama periode? *Asumsi: tidak.* Perlukah orang tua melihat pilihan dan hasil anak? *Asumsi: ya, hanya baca.*
8. **Siapa pengelola:** Waka Kurikulum dan Admin/TU (asumsi), Kepala Sekolah hanya lihat.
9. **Jadwal pemilihan:** tanggal buka dan tutup, serta tanggal mulai semester depan.
10. **Daftar 10 mapel pilihan** (nama, guru pengampu bila sudah ada, ruang khusus bila ada), untuk dibuatkan template dan data awal.

## 10. Risiko
| Risiko | Penanganan |
|---|---|
| Waktu pemilihan sangat dekat | R1 sengaja kecil dan mandiri; alokasi dapat dilakukan manual lewat Excel bila R2 belum siap |
| Siswa tanpa ponsel atau lupa password | Pengisian atas nama (MP-04), reset password lewat TU |
| Hasil alokasi dipersoalkan | Putaran, undian, dan benih tercatat; laporan hasil dapat dicetak |
| Laporan presensi lama terganggu oleh sesi lintas kelas | Kriteria penerimaan MP-09; tes regresi atas rekap wali kelas, dashboard, dan BK |
| Jadwal bentrok antar mapel pilihan | Cek bentrok anggota (MP-08) sebelum jadwal diterapkan |
