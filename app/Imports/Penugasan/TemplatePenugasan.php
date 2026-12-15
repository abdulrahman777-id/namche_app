<?php

namespace App\Imports\Penugasan;

use App\Imports\TemplateXlsx;

/** Template Excel penugasan guru: wali kelas, Guru BK, Waka, dan guru piket. */
class TemplatePenugasan
{
    /** @var list<string> */
    public const KOLOM = ['Jenis Penugasan', 'Guru', 'Kelas', 'Bidang Waka', 'Hari Piket'];

    /** @param  list<list<string|int|null>>  $baris  baris data awal (opsional) */
    public function tulis(string $path, array $baris = []): void
    {
        TemplateXlsx::tulis(
            $path,
            [
                'Template penugasan guru - Aplikasi Sekolah SMAN 6 Yogyakarta',
                'Isi mulai baris ke-6; jangan ubah judul kolom di baris ke-5. Satu baris = satu penugasan. Guru ditulis dengan nama (gelar boleh dihilangkan), NIP, NIK, atau kode aSc; guru harus sudah ada di data guru.',
                'Wali Kelas: isi Kelas (satu kelas; satu kelas hanya punya satu wali, jadi wali lama diganti). Guru BK: isi Kelas, boleh beberapa kelas dipisahkan titik koma (mis. X E-1; X E-2). Waka: isi Bidang Waka (Kurikulum, Kesiswaan, Sarpras, Humas, ...). Guru Piket: isi Hari Piket, boleh beberapa hari dipisahkan titik koma (mis. Senin; Rabu).',
                'Kelas dicari pada tahun ajaran aktif ("10 E-1" dikenali sebagai "X E-1"). Penugasan dibuat untuk tahun ajaran aktif. Mengunggah ulang tidak menggandakan; penugasan yang tidak ada di berkas tidak dihapus. Akun guru otomatis mendapat peran sesuai penugasan, sama seperti saat menambah lewat menu Penugasan.',
            ],
            self::KOLOM,
            [18, 34, 28, 18, 24],
            [1],
            [
                0 => TemplateXlsx::daftar(JenisPenugasan::pilihan(), 'Pilih jenis penugasan dari daftar.'),
            ],
            $baris,
        );
    }
}
