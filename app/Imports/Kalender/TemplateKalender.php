<?php

namespace App\Imports\Kalender;

use App\Imports\TemplateXlsx;

/** Template Excel kalender pendidikan (libur dan kegiatan). */
class TemplateKalender
{
    /** @var list<string> */
    public const KOLOM = ['Tanggal Mulai', 'Tanggal Selesai', 'Kegiatan', 'Jenis', 'Meniadakan KBM'];

    /** @param  list<list<string|null>>  $baris  baris data awal (opsional) */
    public function tulis(string $path, array $baris = []): void
    {
        TemplateXlsx::tulis(
            $path,
            [
                'Template kalender pendidikan - Aplikasi Sekolah SMAN 6 Yogyakarta',
                'Isi mulai baris ke-6; jangan ubah judul kolom di baris ke-5. Tanggal ditulis dd-mm-yyyy (mis. 17-08-2026). Tanggal Selesai dikosongkan bila hanya satu hari. Kegiatan dan Jenis wajib.',
                'Jenis: Libur (sesi presensi tidak dibentuk pada tanggal itu; rentang tidak memuat Sabtu/Ahad) atau Kegiatan. Meniadakan KBM (Ya/Tidak) hanya berlaku untuk Kegiatan yang menggantikan pelajaran biasa, mis. asesmen; kosong = Tidak.',
                'Entri dikenali dari nama kegiatan + tanggal mulai: mengunggah ulang memperbarui, bukan menggandakan. Entri yang tidak ada di berkas tidak dihapus.',
            ],
            self::KOLOM,
            [16, 16, 56, 12, 16],
            [0, 1],
            [
                3 => TemplateXlsx::daftar(['Libur', 'Kegiatan'], 'Pilih Libur atau Kegiatan.'),
                4 => TemplateXlsx::daftar(['Ya', 'Tidak'], 'Ya bila kegiatan meniadakan KBM.'),
            ],
            $baris,
        );
    }
}
