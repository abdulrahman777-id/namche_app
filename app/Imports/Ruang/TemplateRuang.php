<?php

namespace App\Imports\Ruang;

use App\Enums\JenisRuang;
use App\Enums\KondisiRuang;
use App\Imports\TemplateXlsx;

/** Template Excel data ruangan sekolah. */
class TemplateRuang
{
    /** @var list<string> */
    public const KOLOM = ['Kode', 'Nama Ruang', 'Jenis Ruang', 'Kapasitas', 'Gedung/Lantai', 'Kondisi', 'Luas (m2)', 'Keterangan'];

    public function tulis(string $path): void
    {
        TemplateXlsx::tulis(
            $path,
            [
                'Template data ruang - Aplikasi Sekolah SMAN 6 Yogyakarta',
                'Isi mulai baris ke-6; jangan ubah judul kolom di baris ke-5. Jenis Ruang dan Kondisi memakai daftar pilihan. Nama Ruang dan Jenis Ruang wajib; Kapasitas = jumlah orang (angka bulat); kolom lain opsional.',
                'Nama Ruang unik. Mengunggah ulang nama yang sama memperbarui datanya, bukan membuat ganda. Ruang yang tidak ada di berkas tidak dihapus.',
                'Luas dalam meter persegi (m2), boleh desimal (contoh 63,5).',
            ],
            self::KOLOM,
            [12, 28, 24, 12, 20, 16, 12, 36],
            [0],
            [
                2 => TemplateXlsx::daftar(array_values(JenisRuang::opsi()), 'Pilih jenis ruang dari daftar.'),
                3 => TemplateXlsx::bulat(0, 65000, 'Jumlah orang, angka bulat.'),
                5 => TemplateXlsx::daftar(array_values(KondisiRuang::opsi()), 'Pilih kondisi ruang.'),
                6 => TemplateXlsx::desimal('Luas dalam m2, angka (boleh desimal).'),
            ],
        );
    }
}
