<?php

namespace App\Imports\MataPelajaran;

use App\Imports\TemplateXlsx;

/** Template Excel daftar mata pelajaran. */
class TemplateMataPelajaran
{
    /** @var list<string> */
    public const KOLOM = ['Kode', 'Nama Mata Pelajaran', 'Kode aSc'];

    public function tulis(string $path): void
    {
        TemplateXlsx::tulis(
            $path,
            [
                'Template mata pelajaran - Aplikasi Sekolah SMAN 6 Yogyakarta',
                'Isi mulai baris ke-6; jangan ubah judul kolom di baris ke-5. Hanya Nama Mata Pelajaran yang wajib; Kode (singkatan, mis. MTK) opsional tetapi unik; Kode aSc dipakai bila jadwal kelak diimpor dari aSc Timetables.',
                'Nama Mata Pelajaran unik (huruf besar/kecil tidak dibedakan). Mengunggah ulang nama yang sama memperbarui kode, bukan membuat ganda. Mata pelajaran yang tidak ada di berkas tidak dihapus.',
                'Tulis nama sesuai yang dipakai di jadwal, mis. "Matematika (Umum)" dan "Matematika Tingkat Lanjut" sebagai dua mata pelajaran terpisah.',
            ],
            self::KOLOM,
            [14, 44, 16],
            [0, 2],
        );
    }
}
