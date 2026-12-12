<?php

namespace App\Imports\Karyawan;

use App\Imports\TemplateXlsx;
use App\Models\Karyawan;

/** Template Excel karyawan (PTT, tata usaha, penjaga, dll.) yang tidak ada di Dapodik. */
class TemplateKaryawan
{
    /** @var list<string> */
    public const KOLOM = ['Nama', 'NIK', 'JK', 'Jabatan', 'Status Kepegawaian', 'TMT di Sekolah Ini', 'No. WhatsApp/HP', 'Email', 'Buat Akun'];

    public function tulis(string $path): void
    {
        TemplateXlsx::tulis(
            $path,
            [
                'Template input karyawan - Aplikasi Sekolah SMAN 6 Yogyakarta',
                'Isi mulai baris ke-6; jangan ubah judul kolom di baris ke-5. Nama dan NIK (16 digit, unik) wajib; TMT di Sekolah Ini = tanggal mulai bertugas di sekolah ini (dd-mm-yyyy); kolom lain boleh kosong. Mengunggah ulang NIK yang sama memperbarui datanya, bukan membuat ganda.',
                'Buat Akun = Ya: dibuatkan akun staf (username = NIK, password awal acak dicetak di Akun > Password awal). Peran jabatan diatur Super Admin. Satpam/penjaga umumnya Tidak.',
                'Kolom NIK, TMT, dan No. WhatsApp/HP sudah berformat teks agar angka 0 di depan dan 16 digit NIK tidak rusak.',
            ],
            self::KOLOM,
            [28, 22, 6, 22, 20, 24, 20, 28, 12],
            [1, 5, 6],
            [
                1 => TemplateXlsx::panjangTepat(16, 'NIK 16 digit angka, tanpa spasi.'),
                2 => TemplateXlsx::daftar(['L', 'P'], 'Pilih L (laki-laki) atau P (perempuan).'),
                3 => TemplateXlsx::daftar(Karyawan::JABATAN, 'Pilih jabatan dari daftar.', ketat: false),
                4 => TemplateXlsx::daftar(Karyawan::STATUS_KEPEGAWAIAN, 'Pilih status kepegawaian.', ketat: false),
                8 => TemplateXlsx::daftar(['Ya', 'Tidak'], 'Ya = dibuatkan akun staf untuk masuk aplikasi.'),
            ],
        );
    }
}
