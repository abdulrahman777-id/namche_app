<?php

namespace Tests\Support;

use App\Enums\JenisImpor;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Membuat berkas xlsx FIKTIF yang menyerupai struktur ekspor Dapodik (Lampiran A PRD):
 * baris judul, header guru di baris ke-5, header siswa dua tingkat di baris ke-5 dan ke-6.
 * Jangan pernah memakai data siswa/guru yang sebenarnya di tes.
 */
class BerkasDapodik
{
    /** @var list<string> */
    public const KOLOM_GURU = [
        'Nama', 'NIK', 'NIP', 'NUPTK', 'JK', 'Tempat Lahir', 'Tanggal Lahir', 'Status Kepegawaian',
        'Jenis PTK', 'Tugas Tambahan', 'Alamat Jalan', 'RT', 'RW', 'Desa/Kelurahan', 'Kecamatan', 'HP', 'Email',
        'NPWP', 'Nomor Rekening', // kolom sensitif yang TIDAK boleh diimpor
    ];

    /** @var list<array{0: string, 1: string, 2: string}> [tingkat-1, tingkat-2, kunci data] */
    public const KOLOM_SISWA = [
        ['Nama', '', 'Nama'], ['NISN', '', 'NISN'], ['NIPD', '', 'NIPD'], ['NIK', '', 'NIK'], ['JK', '', 'JK'],
        ['Tempat Lahir', '', 'Tempat Lahir'], ['Tanggal Lahir', '', 'Tanggal Lahir'], ['Agama', '', 'Agama'],
        ['Alamat', '', 'Alamat'], ['RT', '', 'RT'], ['RW', '', 'RW'], ['Dusun', '', 'Dusun'],
        ['Kelurahan', '', 'Kelurahan'], ['Kecamatan', '', 'Kecamatan'], ['HP', '', 'HP'],
        ['Data Ayah', 'Nama', 'Data Ayah|Nama'], ['', 'Pekerjaan', 'Data Ayah|Pekerjaan'], ['', 'Penghasilan', 'Data Ayah|Penghasilan'],
        ['Data Ibu', 'Nama', 'Data Ibu|Nama'], ['', 'Pekerjaan', 'Data Ibu|Pekerjaan'], ['', 'Penghasilan', 'Data Ibu|Penghasilan'],
        ['Data Wali', 'Nama', 'Data Wali|Nama'], ['', 'Pekerjaan', 'Data Wali|Pekerjaan'],
        ['Rombel Saat Ini', '', 'Rombel Saat Ini'], ['Sekolah Asal', '', 'Sekolah Asal'], ['No Rekening', '', 'No Rekening'],
    ];

    /**
     * @param  list<array<string, mixed>>  $baris  kunci = nama kolom ("Data Ayah|Nama" untuk grup siswa)
     * @param  int  $judul  jumlah baris judul sebelum header (Dapodik asli: 4)
     * @param  bool  $balik  (hanya guru) balik urutan kolom untuk menguji pencocokan berdasarkan nama header
     */
    public static function buat(string $path, JenisImpor $jenis, array $baris, int $judul = 4, bool $balik = false): string
    {
        @mkdir(dirname($path), 0777, true);

        $writer = new Writer;
        $writer->openToFile($path);

        for ($i = 1; $i <= $judul; $i++) {
            $writer->addRow(Row::fromValues(["Judul laporan Dapodik baris {$i}"]));
        }

        if ($jenis === JenisImpor::Guru) {
            $kolom = self::KOLOM_GURU;
            $urut = $balik ? array_reverse($kolom) : $kolom;
            $writer->addRow(Row::fromValues($urut));
            foreach ($baris as $b) {
                $writer->addRow(Row::fromValues(array_map(fn ($k) => $b[$k] ?? null, $urut)));
            }
        } else {
            // Urutan kolom siswa tidak dibalik: label grup pada Dapodik selalu ada di kolom paling kiri grup.
            $urut = self::KOLOM_SISWA;
            $writer->addRow(Row::fromValues(array_map(fn ($k) => $k[0], $urut)));
            $writer->addRow(Row::fromValues(array_map(fn ($k) => $k[1], $urut)));
            foreach ($baris as $b) {
                $writer->addRow(Row::fromValues(array_map(fn ($k) => $b[$k[2]] ?? null, $urut)));
            }
        }

        $writer->close();

        return $path;
    }
}
