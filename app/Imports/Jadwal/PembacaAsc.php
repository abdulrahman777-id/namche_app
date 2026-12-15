<?php

namespace App\Imports\Jadwal;

use RuntimeException;
use SimpleXMLElement;

/**
 * Membaca ekspor "aSc Timetables 2012 XML": satu kartu (card) = satu kelas pada satu hari dan jam ke-.
 * Kelas, mata pelajaran, dan guru dirujuk lewat id; hasilnya diratakan menjadi baris (kelas, hari, jam, mapel, guru).
 */
class PembacaAsc
{
    /**
     * @return array{periode: array<int, array{mulai: string, selesai: string}>, baris: list<array<string, mixed>>}
     */
    public function baca(string $path): array
    {
        $isi = @file_get_contents($path);
        if ($isi === false || $isi === '') {
            throw new RuntimeException('Berkas XML tidak dapat dibaca.');
        }

        $galatLama = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($isi, SimpleXMLElement::class, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($galatLama);
        }

        if ($xml === false || $xml->getName() !== 'timetable' || ! isset($xml->lessons, $xml->cards)) {
            throw new RuntimeException('Berkas bukan ekspor XML aSc Timetables (elemen timetable, lessons, dan cards tidak ditemukan).');
        }

        $periode = [];
        foreach ($xml->periods->period ?? [] as $p) {
            $periode[(int) $p['period']] = ['mulai' => $this->jam((string) $p['starttime']), 'selesai' => $this->jam((string) $p['endtime'])];
        }

        $mapel = $this->peta($xml->subjects->subject ?? []);
        $guru = $this->peta($xml->teachers->teacher ?? []);
        $kelas = $this->peta($xml->classes->class ?? []);

        $pelajaran = [];
        foreach ($xml->lessons->lesson as $l) {
            $pelajaran[(string) $l['id']] = [
                'mapel' => $mapel[(string) $l['subjectid']] ?? null,
                'kelas' => array_values(array_filter(array_map(fn ($id) => $kelas[$id] ?? null, $this->daftarId((string) $l['classids'])))),
                'guru' => array_values(array_filter(array_map(fn ($id) => $guru[$id] ?? null, $this->daftarId((string) $l['teacherids'])))),
            ];
        }

        $baris = [];
        foreach ($xml->cards->card as $c) {
            $l = $pelajaran[(string) $c['lessonid']] ?? null;
            if ($l === null) {
                continue;
            }
            foreach (str_split((string) $c['days']) as $indeks => $aktif) {
                if ($aktif !== '1') {
                    continue;
                }
                foreach ($l['kelas'] as $namaKelas) {
                    $baris[] = [
                        'kelas' => $namaKelas,
                        'hari' => (string) ($indeks + 1),
                        'jam' => (string) (int) $c['period'],
                        'mapel' => $l['mapel'],
                        'guru' => $l['guru'][0] ?? null,
                        'guru_lain' => count($l['guru']) > 1 ? implode(' ; ', array_slice($l['guru'], 1)) : null,
                        'guru_semua' => $l['guru'],
                    ];
                }
            }
        }

        return ['periode' => $periode, 'baris' => $baris];
    }

    /** @return array<string, string> id => nama (spasi dirapikan) */
    private function peta(iterable $elemen): array
    {
        $hasil = [];
        foreach ($elemen as $e) {
            $nama = trim((string) preg_replace('/\s+/u', ' ', (string) $e['name']));
            if ($nama !== '') {
                $hasil[(string) $e['id']] = $nama;
            }
        }

        return $hasil;
    }

    /** @return list<string> */
    private function daftarId(string $teks): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $teks)), fn ($id) => $id !== ''));
    }

    /** "7:00" -> "07:00". */
    private function jam(string $teks): string
    {
        return preg_match('/^(\d{1,2}):(\d{2})/', trim($teks), $m) === 1 ? sprintf('%02d:%s', (int) $m[1], $m[2]) : trim($teks);
    }
}
