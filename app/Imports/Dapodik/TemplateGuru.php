<?php

namespace App\Imports\Dapodik;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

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
        $writer = new Writer;
        $writer->openToFile($path);

        $writer->addRow(Row::fromValues(['Template input guru - Aplikasi Sekolah SMAN 6 Yogyakarta']));
        $writer->addRow(Row::fromValues(['Isi mulai baris ke-6. Jangan ubah baris judul kolom di baris ke-5.']));
        $writer->addRow(Row::fromValues(['NIK wajib dan unik. NIP/NUPTK boleh kosong (guru honor). JK: L atau P. Tanggal lahir: dd-mm-yyyy.']));
        $writer->addRow(Row::fromValues(['Tulis NIK/NIP/NUPTK sebagai teks agar angka 0 di depan tidak hilang.']));
        $writer->addRow(Row::fromValues(self::KOLOM));

        $writer->close();
    }
}
