<?php

namespace Tests\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/** Berkas xlsx FIKTIF seperti template karyawan/ruang yang sudah diisi (judul di baris ke-5). */
class BerkasTemplate
{
    /**
     * @param  list<string>  $kolom
     * @param  list<array<string, mixed>>  $baris  kunci = judul kolom
     */
    public static function buat(string $path, array $kolom, array $baris, int $judul = 4): string
    {
        @mkdir(dirname($path), 0777, true);
        $writer = new Writer;
        $writer->openToFile($path);
        for ($i = 1; $i <= $judul; $i++) {
            $writer->addRow(Row::fromValues(["Catatan template baris {$i}"]));
        }
        $writer->addRow(Row::fromValues($kolom));
        foreach ($baris as $b) {
            $writer->addRow(Row::fromValues(array_map(fn (string $k) => $b[$k] ?? null, $kolom)));
        }
        $writer->close();

        return $path;
    }
}
