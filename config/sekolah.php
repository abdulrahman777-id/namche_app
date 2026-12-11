<?php

/**
 * Nilai bawaan pengaturan sekolah. Dapat diubah lewat menu Pengaturan di panel admin
 * (disimpan di tabel `pengaturan`; nilai di sana menimpa nilai bawaan ini).
 */
return [
    'keamanan' => [
        // Akun panel admin (Super Admin, Admin/TU) wajib memakai aplikasi autentikator. Matikan hanya untuk pengujian.
        'wajib_2fa_admin' => (bool) env('WAJIB_2FA_ADMIN', true),
    ],
    'presensi' => [
        // Guru dapat mengisi presensi sampai H+N dari tanggal sesi (PRD FR-10: H+1). Setelah itu hanya wali kelas.
        'batas_isi_hari' => 1,
        // Siswa dengan alpa pada >= N hari berbeda dalam jendela M hari terakhir muncul di daftar alpa berulang (FR-18).
        'ambang_alpa' => 3,
        'alpa_jendela_hari' => 30,
    ],
    'izin' => [
        // Izin susulan boleh diajukan hingga H+N (PRD FR-13: H+3). Dipakai di Fase 5.
        'batas_susulan_hari' => 3,
    ],
    // Notifikasi WhatsApp lewat Fonnte (FR-15–17). Token tidak pernah ditaruh di sini: simpan lewat halaman pengaturan.
    'wa' => [
        'aktif' => true,
        'kode_negara' => '62',
        'jeda_min' => 5, // detik, acak antar pesan
        'jeda_maks' => 15,
        'jam_mulai' => '06:00',
        'jam_selesai' => '20:00',
        'maks_percobaan' => 3,
        // Orang tua wajib memverifikasi nomor saat login pertama (hanya bila integrasi siap).
        'wajib_verifikasi' => true,
        // Log pengiriman (terkirim/gagal) dihapus setelah N hari oleh data:bersihkan.
        'retensi_hari' => 90,
    ],
];
