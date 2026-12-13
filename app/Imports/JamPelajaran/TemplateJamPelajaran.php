<?php

namespace App\Imports\JamPelajaran;

use App\Imports\TemplateXlsx;

/** Template Excel jam pelajaran (satu tabel untuk seluruh kelas). */
class TemplateJamPelajaran
{
    /** @var list<string> */
    public const KOLOM = ['Jam ke-', 'Jenis', 'Jam Mulai', 'Jam Selesai', 'Keterangan'];

    /** @param  list<list<string|int|null>>  $baris  baris data awal (opsional) */
    public function tulis(string $path, array $baris = []): void
    {
        TemplateXlsx::tulis(
            $path,
            [
                'Template jam pelajaran - Aplikasi Sekolah SMAN 6 Yogyakarta',
                'Isi mulai baris ke-6; jangan ubah judul kolom di baris ke-5. Jam ke- (1-20, unik), Jam Mulai, dan Jam Selesai wajib. Tulis jam dengan format HH:MM, mis. 07:00. Jenis dipilih dari daftar (kosong = Pelajaran).',
                'Istirahat juga diberi nomor urut dan jenis Istirahat (Keterangan opsional, mis. "Istirahat 1"). Jam tidak boleh tumpang tindih dan jam selesai harus setelah jam mulai.',
                'Mengunggah ulang nomor yang sama memperbarui jamnya, bukan membuat ganda. Nomor yang tidak ada di berkas tidak dihapus. Jadwal pelajaran memakai nomor ini.',
            ],
            self::KOLOM,
            [10, 14, 14, 14, 30],
            [2, 3],
            [
                0 => TemplateXlsx::bulat(1, 20, 'Nomor jam ke-, angka bulat 1-20.'),
                1 => TemplateXlsx::daftar(['Pelajaran', 'Istirahat'], 'Pilih Pelajaran atau Istirahat.'),
                2 => TemplateXlsx::waktu('Tulis jam dengan format HH:MM, mis. 07:00.'),
                3 => TemplateXlsx::waktu('Tulis jam dengan format HH:MM, mis. 07:45.'),
            ],
            $baris,
        );
    }
}
