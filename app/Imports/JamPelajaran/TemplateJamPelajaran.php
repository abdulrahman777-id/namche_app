<?php

namespace App\Imports\JamPelajaran;

use App\Imports\TemplateXlsx;

/** Template Excel jam pelajaran (dapat berbeda per kelompok hari, mis. Senin-Kamis dan Jumat). */
class TemplateJamPelajaran
{
    /** @var list<string> */
    public const KOLOM = ['Jam ke-', 'Hari', 'Jenis', 'Jam Mulai', 'Jam Selesai', 'Keterangan'];

    /** @param  list<list<string|int|null>>  $baris  baris data awal (opsional) */
    public function tulis(string $path, array $baris = []): void
    {
        TemplateXlsx::tulis(
            $path,
            [
                'Template jam pelajaran - Aplikasi Sekolah SMAN 6 Yogyakarta',
                'Isi mulai baris ke-6; jangan ubah judul kolom di baris ke-5. Jam ke- (0-20), Jam Mulai, dan Jam Selesai wajib. Tulis jam dengan format HH:MM, mis. 07:00. Hari: Setiap hari, Senin-Kamis, Jumat, atau rentang lain (mis. Senin-Jumat); kosong = Setiap hari.',
                'Jenis: Pelajaran (dapat dijadwalkan), Istirahat, atau Kegiatan (mis. tadarus, senam, semutlis; tidak dijadwalkan). Nomor Jam ke- boleh sama untuk kelompok hari yang berbeda (mis. jam ke-2 Senin-Kamis dan jam ke-2 Jumat). Istirahat/kegiatan juga diberi nomor yang belum dipakai pada hari itu.',
                'Mengunggah ulang memperbarui jam dengan nomor dan hari yang sama, bukan membuat ganda. Jam tidak boleh tumpang tindih pada hari yang sama. Bila jam lama berlaku setiap hari, jam itu dipecah mengikuti berkas dan jadwal Jumat dipindahkan ke jam Jumat.',
            ],
            self::KOLOM,
            [10, 16, 14, 14, 14, 32],
            [3, 4],
            [
                0 => TemplateXlsx::bulat(0, 20, 'Nomor jam ke-, angka bulat 0-20.'),
                1 => TemplateXlsx::daftar(['Setiap hari', 'Senin-Kamis', 'Senin-Jumat', 'Jumat'], 'Pilih kelompok hari, atau ketik rentang lain (mis. Senin-Rabu).', false),
                2 => TemplateXlsx::daftar(['Pelajaran', 'Istirahat', 'Kegiatan'], 'Pilih Pelajaran, Istirahat, atau Kegiatan.'),
                3 => TemplateXlsx::waktu('Tulis jam dengan format HH:MM, mis. 07:00.'),
                4 => TemplateXlsx::waktu('Tulis jam dengan format HH:MM, mis. 07:45.'),
            ],
            $baris,
        );
    }
}
