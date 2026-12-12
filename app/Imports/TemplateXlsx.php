<?php

namespace App\Imports;

use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use ZipArchive;

/**
 * Penulis template Excel input manual: baris catatan, baris header, lalu daftar pilihan (dropdown) dan
 * format teks pada kolom tertentu. OpenSpout tidak mendukung keduanya, jadi berkas disunting setelah ditulis.
 *
 * Format teks mencegah Excel mengubah NIK 16 digit menjadi angka ilmiah (digit belakangnya hilang jadi nol).
 */
final class TemplateXlsx
{
    /** Jumlah baris data yang sudah diberi dropdown/format. */
    public const BARIS_DATA = 500;

    /** Batas Excel untuk daftar pilihan yang ditulis langsung di rumus. */
    private const MAKS_PANJANG_DAFTAR = 255;

    /**
     * @param  list<string>  $catatan  baris keterangan di atas header
     * @param  list<string>  $kolom  judul kolom (baris header tepat setelah catatan)
     * @param  list<int>  $lebar  lebar kolom per indeks
     * @param  list<int>  $kolomTeks  indeks kolom (mulai 0) berformat teks
     * @param  array<int, list<string>>  $pilihan  indeks kolom => daftar pilihan dropdown
     */
    public static function tulis(string $path, array $catatan, array $kolom, array $lebar, array $kolomTeks = [], array $pilihan = []): void
    {
        $opsi = new Options;
        foreach ($lebar as $i => $w) {
            $opsi->setColumnWidth((float) $w, $i + 1);
        }

        $writer = new Writer($opsi);
        $writer->openToFile($path);
        foreach ($catatan as $baris) {
            $writer->addRow(Row::fromValues([$baris]));
        }
        $writer->addRow(Row::fromValues($kolom, (new Style)->setFontBold()));
        $writer->close();

        self::sunting($path, count($catatan) + 1, $lebar, $kolomTeks, $pilihan);
    }

    /**
     * @param  list<int>  $lebar
     * @param  list<int>  $kolomTeks
     * @param  array<int, list<string>>  $pilihan
     */
    private static function sunting(string $path, int $barisHeader, array $lebar, array $kolomTeks, array $pilihan): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Template tidak dapat disunting.');
        }

        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $gaya = (string) $zip->getFromName('xl/styles.xml');

        if ($kolomTeks !== [] && preg_match('/<cellXfs count="(\d+)">/', $gaya, $m) === 1) {
            $indeksTeks = (int) $m[1];
            $gaya = str_replace($m[0], '<cellXfs count="'.($indeksTeks + 1).'">', $gaya);
            $gaya = str_replace('</cellXfs>', '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs>', $gaya);
            foreach ($kolomTeks as $i) {
                $sheet = preg_replace('/<col min="'.($i + 1).'" max="'.($i + 1).'"/', '<col style="'.$indeksTeks.'" min="'.($i + 1).'" max="'.($i + 1).'"', $sheet, 1) ?? $sheet;
            }
            $zip->addFromString('xl/styles.xml', $gaya);
        }

        if ($pilihan !== []) {
            $awal = $barisHeader + 1;
            $akhir = $barisHeader + self::BARIS_DATA;
            $xml = '';
            foreach ($pilihan as $i => $daftar) {
                $rumus = implode(',', $daftar);
                if (str_contains($rumus, '"') || strlen($rumus) > self::MAKS_PANJANG_DAFTAR) {
                    throw new InvalidArgumentException('Daftar pilihan terlalu panjang atau memuat tanda kutip.');
                }
                $huruf = self::huruf($i);
                $xml .= '<dataValidation type="list" allowBlank="1" showInputMessage="1" showErrorMessage="1" errorStyle="stop"'
                    .' errorTitle="Pilihan tidak valid" error="Pilih salah satu dari daftar." sqref="'.$huruf.$awal.':'.$huruf.$akhir.'">'
                    .'<formula1>"'.htmlspecialchars($rumus, ENT_XML1 | ENT_QUOTES).'"</formula1></dataValidation>';
            }
            $blok = '<dataValidations count="'.count($pilihan).'">'.$xml.'</dataValidations>';
            $sheet = str_contains($sheet, '<legacyDrawing')
                ? str_replace('<legacyDrawing', $blok.'<legacyDrawing', $sheet)
                : str_replace('</worksheet>', $blok.'</worksheet>', $sheet);
        }

        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();
    }

    private static function huruf(int $indeks): string
    {
        $hasil = '';
        for ($n = $indeks + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $hasil = chr(65 + ($n - 1) % 26).$hasil;
        }

        return $hasil;
    }
}
