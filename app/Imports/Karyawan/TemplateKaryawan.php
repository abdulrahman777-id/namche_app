<?php

namespace App\Imports\Karyawan;

use App\Imports\TemplateXlsx;
use App\Models\Karyawan;

/** Template Excel karyawan (PTT, tata usaha, penjaga, dll.) yang tidak ada di Dapodik. */
class TemplateKaryawan
{
    /** @var list<string> */
    public const KOLOM = ['Nama', 'NIK', 'JK', 'Jabatan', 'Status Kepegawaian', 'No. WhatsApp/HP', 'Email', 'Buat Akun'];

    public function tulis(string $path): void
    {
        TemplateXlsx::tulis(
            $path,
            [
                'Template input karyawan - Aplikasi Sekolah SMAN 6 Yogyakarta',
                'Isi mulai baris ke-6; jangan ubah judul kolom di baris ke-5. Nama dan NIK (16 digit, unik) wajib; kolom lain boleh kosong. Mengunggah ulang NIK yang sama memperbarui datanya, bukan membuat ganda.',
                'Buat Akun = Ya: dibuatkan akun staf (username = NIK, password awal acak dicetak di Akun > Password awal). Peran jabatan diatur Super Admin. Satpam/penjaga umumnya Tidak.',
                'Kolom NIK dan No. WhatsApp/HP sudah berformat teks agar angka 0 di depan dan 16 digit NIK tidak rusak.',
            ],
            self::KOLOM,
            [28, 22, 6, 22, 20, 20, 28, 12],
            [1, 5],
            [2 => ['L', 'P'], 3 => Karyawan::JABATAN, 4 => Karyawan::STATUS_KEPEGAWAIAN, 7 => ['Ya', 'Tidak']],
        );
    }
}
