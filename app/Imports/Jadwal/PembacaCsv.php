<?php

namespace App\Imports\Jadwal;

use App\Imports\Dapodik\NamaKolom;
use Generator;
use RuntimeException;

/**
 * Membaca CSV secara streaming. Pemisah (koma, titik koma, atau tab) dideteksi dari baris header,
 * karena Excel berbahasa Indonesia biasanya menyimpan CSV dengan titik koma. BOM UTF-8 diabaikan.
 */
class PembacaCsv
{
    /**
     * @param  array<string, list<string>>  $alias  kunci baku => daftar nama header (ternormalisasi) yang diterima
     * @param  list<string>  $wajib  kunci baku yang wajib ada
     * @return Generator<int, array<string, string|null>> nomor baris CSV (header = 1) => nilai per kunci baku
     */
    public function baris(string $path, array $alias, array $wajib): Generator
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('Berkas tidak dapat dibuka.');
        }

        try {
            $header = $this->bacaHeader($handle);
            $peta = $this->petaKolom($header['kolom'], $alias, $wajib);
            $nomor = $header['nomor'];

            while (($baris = fgetcsv($handle, 0, $header['pemisah'], '"', '')) !== false) {
                $nomor++;
                if ($baris === [null] || $this->kosong($baris)) {
                    continue;
                }

                $data = [];
                foreach ($peta as $kunci => $indeks) {
                    $data[$kunci] = $indeks === null ? null : NamaKolom::teks($baris[$indeks] ?? null);
                }

                yield $nomor => $data;
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  resource  $handle
     * @return array{kolom: list<string>, pemisah: string, nomor: int}
     */
    private function bacaHeader($handle): array
    {
        $nomor = 0;
        while (($baris = fgets($handle)) !== false) {
            $nomor++;
            $baris = ltrim($baris, "\xEF\xBB\xBF");
            if (trim($baris) === '') {
                continue;
            }

            $pemisah = $this->deteksiPemisah($baris);

            return [
                'kolom' => array_map(fn ($k) => (string) $k, str_getcsv(trim($baris, "\r\n"), $pemisah, '"', '')),
                'pemisah' => $pemisah,
                'nomor' => $nomor,
            ];
        }

        throw new RuntimeException('Berkas CSV kosong.');
    }

    private function deteksiPemisah(string $baris): string
    {
        $hitung = [',' => substr_count($baris, ','), ';' => substr_count($baris, ';'), "\t" => substr_count($baris, "\t")];
        arsort($hitung);

        return (string) array_key_first($hitung);
    }

    /**
     * @param  list<string>  $kolom
     * @param  array<string, list<string>>  $alias
     * @param  list<string>  $wajib
     * @return array<string, int|null>
     */
    private function petaKolom(array $kolom, array $alias, array $wajib): array
    {
        $normal = array_map(fn ($k) => NamaKolom::normal($k), $kolom);
        $peta = [];

        foreach ($alias as $kunci => $namaDiterima) {
            $peta[$kunci] = null;
            foreach ($normal as $indeks => $nama) {
                if (in_array($nama, $namaDiterima, true)) {
                    $peta[$kunci] = $indeks;
                    break;
                }
            }
        }

        $hilang = array_filter($wajib, fn ($k) => $peta[$k] === null);
        if ($hilang !== []) {
            throw new RuntimeException('Kolom wajib tidak ditemukan: '.implode(', ', $hilang).'. Header yang terbaca: '.implode(', ', $kolom).'.');
        }

        return $peta;
    }

    /** @param  array<int, string|null>  $baris */
    private function kosong(array $baris): bool
    {
        foreach ($baris as $sel) {
            if (trim((string) $sel) !== '') {
                return false;
            }
        }

        return true;
    }
}
