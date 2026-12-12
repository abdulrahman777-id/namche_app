<?php

namespace App\Imports\Dapodik;

use App\Imports\TemplateXlsx;
use App\Models\Guru;

/**
 * Template Excel input manual guru (untuk guru yang belum ada di Dapodik).
 * Kolomnya sama dengan impor sehingga dapat diunggah lewat halaman impor yang sama.
 */
class TemplateGuru
{
    /** @var list<string> */
    public const KOLOM = [
        'Nama', 'NIK', 'NIP', 'NUPTK', 'JK', 'Tempat Lahir', 'Tanggal Lahir', 'Status Kepegawaian', 'TMT di Sekolah Ini',
        'Jenis PTK', 'Tugas Tambahan', 'Alamat Jalan', 'RT', 'RW', 'Desa/Kelurahan', 'Kecamatan', 'HP', 'Email',
    ];

    public function tulis(string $path): void
    {
        TemplateXlsx::tulis(
            $path,
            [
                'Template input guru - Aplikasi Sekolah SMAN 6 Yogyakarta',
                'Isi mulai baris ke-6; jangan ubah judul kolom di baris ke-5. NIK wajib dan unik. NIP/NUPTK boleh kosong untuk guru tidak tetap (GTT/PTT atau Guru Honor Sekolah: pilih di kolom Status Kepegawaian). JK: L atau P. Tanggal lahir dan TMT di Sekolah Ini (tanggal mulai bertugas di sekolah ini): dd-mm-yyyy. HP dipakai sebagai nomor WhatsApp.',
                'Akun dibuat otomatis; username = NIP, bila kosong NUPTK, lalu email, lalu NIK. Password awal dicetak di Akun > Password awal.',
                'Kolom NIK, NIP, NUPTK, tanggal, RT/RW, dan HP sudah berformat teks agar angka 0 di depan dan 16 digit NIK tidak rusak.',
            ],
            self::KOLOM,
            [28, 20, 22, 20, 6, 16, 14, 24, 18, 18, 20, 24, 6, 6, 18, 18, 16, 26],
            [1, 2, 3, 6, 8, 12, 13, 16],
            [
                1 => TemplateXlsx::panjangTepat(16, 'NIK 16 digit angka, tanpa spasi.'),
                4 => TemplateXlsx::daftar(['L', 'P'], 'Pilih L (laki-laki) atau P (perempuan).'),
                7 => TemplateXlsx::daftar(Guru::STATUS_KEPEGAWAIAN, 'Guru tidak tetap: pilih GTT/PTT atau Guru Honor Sekolah.', ketat: false),
                9 => TemplateXlsx::daftar(Guru::JENIS_PTK, 'Pilih jenis PTK.', ketat: false),
            ],
        );
    }
}
