<?php

namespace App\Imports\Dapodik;

use App\Enums\JenisImpor;
use Generator;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;

/**
 * Membaca ekspor Dapodik (xlsx) secara streaming agar hemat memori.
 *
 * - Header dicari berdasarkan isi (bukan posisi baris), sehingga tahan terhadap
 *   perbedaan jumlah baris judul. Pada ekspor asli header guru ada di baris ke-5.
 * - Header siswa dua tingkat (baris ke-5 dan ke-6) dengan grup Data Ayah, Data Ibu, Data Wali.
 * - Pencocokan kolom memakai nama header, bukan urutan kolom.
 */
class PembacaDapodik
{
    private const BATAS_CARI_HEADER = 15;

    /**
     * @return Generator<int, array<string, mixed>> kunci: nomor baris sumber (urutan baris tak kosong),
     *                                              nilai: [nama header ternormalisasi => nilai sel]
     */
    public function baris(string $path, JenisImpor $jenis): Generator
    {
        $reader = new Reader;
        $reader->open($path);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                yield from $this->bacaSheet($sheet->getRowIterator(), $jenis);

                return; // hanya sheet pertama
            }
        } finally {
            $reader->close();
        }
    }

    /**
     * @param  iterable<Row>  $barisSheet
     * @return Generator<int, array<string, mixed>>
     */
    private function bacaSheet(iterable $barisSheet, JenisImpor $jenis): Generator
    {
        $nomor = 0;
        $header = null; // list<string|null> kunci kolom per indeks
        $menungguSubheader = false; // siswa: header tingkat-1 sudah ditemukan, tingkat-2 belum dibaca
        $barisAtas = [];
        $kolomKunci = 0;

        foreach ($barisSheet as $row) {
            $nomor++;
            $sel = $row->toArray();

            if ($header === null && ! $menungguSubheader) {
                if ($nomor > self::BATAS_CARI_HEADER) {
                    break;
                }

                if (! $this->barisHeader($sel, $jenis)) {
                    continue;
                }

                $kolomKunci = $this->indeksKolomKunci($sel, $jenis);

                if ($jenis === JenisImpor::Siswa) {
                    $menungguSubheader = true;
                    $barisAtas = $sel;

                    continue;
                }

                $header = $this->headerTunggal($sel);

                continue;
            }

            if ($header === null) {
                // Baris setelah header siswa: subheader bila sel kolom kunci kosong.
                $adaSubheader = NamaKolom::teks($sel[$kolomKunci] ?? null) === null;
                $header = $adaSubheader
                    ? $this->headerDuaTingkat($barisAtas, $sel)
                    : $this->headerTunggal($barisAtas);
                $menungguSubheader = false;

                if ($adaSubheader) {
                    continue;
                }
            }

            $data = [];
            $adaIsi = false;
            foreach ($header as $indeks => $kunci) {
                if ($kunci === null) {
                    continue;
                }
                $nilai = $sel[$indeks] ?? null;
                if (NamaKolom::teks($nilai) !== null) {
                    $adaIsi = true;
                }
                $data[$kunci] = $nilai;
            }

            if ($adaIsi) {
                yield $nomor => $data;
            }
        }

        if ($header === null) {
            throw new RuntimeException('Header tidak ditemukan: pastikan file sesuai jenis: '.$jenis->label().' (gunakan template atau ekspor Dapodik yang benar).');
        }
    }

    /** @param  array<int, mixed>  $sel */
    private function barisHeader(array $sel, JenisImpor $jenis): bool
    {
        $nama = array_map(fn ($v) => NamaKolom::normal($v), $sel);

        return match ($jenis) {
            // File siswa juga memiliki kolom Nama dan NIK; kolom khas PTK membedakannya dari file guru.
            JenisImpor::Guru => in_array('nama', $nama, true) && in_array('nik', $nama, true)
                && array_intersect(['nip', 'nuptk', 'jenis ptk', 'status kepegawaian'], $nama) !== []
                && ! in_array('buat akun', $nama, true), // template karyawan bukan template guru
            JenisImpor::Jadwal, JenisImpor::AscXml => false, // jadwal CSV/XML dibaca pembaca khusus
            JenisImpor::Siswa => in_array('nama', $nama, true) && in_array('nisn', $nama, true),
            JenisImpor::Karyawan => in_array('nama', $nama, true) && in_array('nik', $nama, true) && in_array('buat akun', $nama, true),
            JenisImpor::Ruang => in_array('nama ruang', $nama, true) && in_array('jenis ruang', $nama, true),
            JenisImpor::MataPelajaran => in_array('nama mata pelajaran', $nama, true),
            JenisImpor::JamPelajaran => in_array('jam ke', $nama, true) && in_array('jam mulai', $nama, true),
            JenisImpor::Kalender => in_array('tanggal mulai', $nama, true) && in_array('kegiatan', $nama, true),
            JenisImpor::Penugasan => in_array('jenis penugasan', $nama, true) && in_array('guru', $nama, true),
        };
    }

    /** @param  array<int, mixed>  $sel */
    private function indeksKolomKunci(array $sel, JenisImpor $jenis): int
    {
        $dicari = match ($jenis) {
            JenisImpor::Siswa => 'nisn',
            JenisImpor::Ruang => 'nama ruang',
            JenisImpor::MataPelajaran => 'nama mata pelajaran',
            JenisImpor::JamPelajaran => 'jam ke',
            JenisImpor::Kalender => 'kegiatan',
            JenisImpor::Penugasan => 'guru',
            default => 'nik',
        };

        foreach ($sel as $indeks => $nilai) {
            if (NamaKolom::normal($nilai) === $dicari) {
                return (int) $indeks;
            }
        }

        return 0;
    }

    /**
     * @param  array<int, mixed>  $sel
     * @return array<int, string|null>
     */
    private function headerTunggal(array $sel): array
    {
        $hasil = [];
        foreach ($sel as $indeks => $nilai) {
            $kunci = NamaKolom::normal($nilai);
            $hasil[$indeks] = $kunci === '' ? null : $kunci;
        }

        return $hasil;
    }

    /**
     * Gabungkan header tingkat-1 (grup, sel gabungan hanya terisi di kolom pertama) dan tingkat-2.
     *
     * @param  array<int, mixed>  $atas
     * @param  array<int, mixed>  $bawah
     * @return array<int, string|null>
     */
    private function headerDuaTingkat(array $atas, array $bawah): array
    {
        $hasil = [];
        $grup = '';
        $jumlah = max(array_key_last($atas) ?? 0, array_key_last($bawah) ?? 0);

        for ($i = 0; $i <= $jumlah; $i++) {
            $a = NamaKolom::normal($atas[$i] ?? null);
            $b = NamaKolom::normal($bawah[$i] ?? null);

            if ($a !== '') {
                $grup = $a;
            }

            if ($b === '') {
                // Kolom biasa (sel digabung vertikal): hanya tingkat-1.
                $hasil[$i] = $a !== '' ? $a : null;
                if ($a !== '') {
                    $grup = '';
                }

                continue;
            }

            $hasil[$i] = trim(($grup !== '' ? $grup.' ' : '').$b);
        }

        return $hasil;
    }
}
