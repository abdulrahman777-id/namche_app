<?php

namespace App\Imports\Dapodik;

use App\Imports\TemplateXlsx;

/**
 * Template Excel input manual guru (untuk guru yang belum ada di Dapodik).
 * Kolomnya sama dengan impor sehingga dapat diunggah lewat halaman impor yang sama.
 */
class TemplateGuru
{
    /** @var list<string> */
    public const KOLOM = [
        'Nama', 'NIK', 'NIP', 'NUPTK', 'JK', 'Tempat Lahir', 'Tanggal Lahir', 'Status Kepegawaian',
        'Jenis PTK', 'Tugas Tambahan', 'Alamat Jalan', 'RT', 'RW', 'Desa/Kelurahan', 'Kecamatan', 'HP', 'Email',
    ];

    public function tulis(string $path): void
    {
        TemplateXlsx::tulis(
            $path,
            [
                'Template input guru - Aplikasi Sekolah SMAN 6 Yogyakarta',
                'Isi mulai baris ke-6; jangan ubah judul kolom di baris ke-5. NIK wajib dan unik. NIP/NUPTK boleh kosong (guru honor/GTT). JK: L atau P. Tanggal lahir: dd-mm-yyyy. HP dipakai sebagai nomor WhatsApp.',
                'Akun dibuat otomatis; username = NIP, bila kosong NUPTK, lalu email, lalu NIK. Password awal dicetak di Akun > Password awal.',
                'Kolom NIK, NIP, NUPTK, dan HP sudah berformat teks agar angka 0 di depan dan 16 digit NIK tidak rusak.',
            ],
            self::KOLOM,
            [28, 20, 22, 20, 6, 16, 14, 18, 18, 20, 24, 6, 6, 18, 18, 16, 26],
            [1, 2, 3, 15],
            [4 => ['L', 'P']],
        );
    }
}
