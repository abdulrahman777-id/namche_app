<?php

/**
 * Nilai bawaan pengaturan sekolah. Dapat diubah lewat menu Pengaturan di panel admin
 * (disimpan di tabel `pengaturan`; nilai di sana menimpa nilai bawaan ini).
 */
return [
    'presensi' => [
        // Guru dapat mengisi presensi sampai H+N dari tanggal sesi (PRD FR-10: H+1). Setelah itu hanya wali kelas.
        'batas_isi_hari' => 1,
    ],
    'izin' => [
        // Izin susulan boleh diajukan hingga H+N (PRD FR-13: H+3). Dipakai di Fase 5.
        'batas_susulan_hari' => 3,
    ],
];
