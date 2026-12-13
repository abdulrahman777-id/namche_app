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
     * Pilihan dari daftar (dropdown). $ketat=false: nilai lain tetap boleh setelah peringatan (mis. istilah Dapodik).
     *
     * @param  list<string>  $daftar
     * @return array<string, mixed>
     */
    public static function daftar(array $daftar, string $petunjuk = 'Pilih dari daftar.', bool $ketat = true): array
    {
        return ['tipe' => 'list', 'daftar' => $daftar, 'petunjuk' => $petunjuk, 'ketat' => $ketat];
    }

    /** Teks dengan panjang tepat (mis. NIK 16 digit). @return array<string, mixed> */
    public static function panjangTepat(int $panjang, string $petunjuk): array
    {
        return ['tipe' => 'textLength', 'operator' => 'equal', 'nilai' => (string) $panjang, 'petunjuk' => $petunjuk, 'ketat' => true];
    }

    /** Jam dalam teks "HH:MM" (mis. 07:00); kolomnya harus berformat teks. @return array<string, mixed> */
    public static function waktu(string $petunjuk): array
    {
        return ['tipe' => 'custom', 'nilai' => 'AND(ISNUMBER(FIND(":",{sel})),LEN({sel})>=4,LEN({sel})<=5)', 'petunjuk' => $petunjuk, 'ketat' => true];
    }

    /** Bilangan bulat dalam rentang. @return array<string, mixed> */
    public static function bulat(int $min, int $maks, string $petunjuk): array
    {
        return ['tipe' => 'whole', 'operator' => 'between', 'nilai' => (string) $min, 'nilai2' => (string) $maks, 'petunjuk' => $petunjuk, 'ketat' => true];
    }

    /** Angka desimal tidak negatif. @return array<string, mixed> */
    public static function desimal(string $petunjuk): array
    {
        return ['tipe' => 'decimal', 'operator' => 'greaterThanOrEqual', 'nilai' => '0', 'petunjuk' => $petunjuk, 'ketat' => true];
    }

    /**
     * @param  list<string>  $catatan  baris keterangan di atas header
     * @param  list<string>  $kolom  judul kolom (baris header tepat setelah catatan)
     * @param  list<int>  $lebar  lebar kolom per indeks
     * @param  list<int>  $kolomTeks  indeks kolom (mulai 0) berformat teks
     * @param  array<int, array<string, mixed>>  $validasi  indeks kolom => aturan (lihat daftar(), panjangTepat(), bulat(), desimal())
     * @param  list<list<string|int|float|null>>  $baris  baris data awal setelah header (opsional)
     */
    public static function tulis(string $path, array $catatan, array $kolom, array $lebar, array $kolomTeks = [], array $validasi = [], array $baris = []): void
    {
        $opsi = new Options;
        foreach ($lebar as $i => $w) {
            $opsi->setColumnWidth((float) $w, $i + 1);
        }

        $writer = new Writer($opsi);
        $writer->openToFile($path);
        foreach ($catatan as $teks) {
            $writer->addRow(Row::fromValues([$teks]));
        }
        $writer->addRow(Row::fromValues($kolom, (new Style)->setFontBold()));
        foreach ($baris as $isi) {
            $writer->addRow(Row::fromValues($isi));
        }
        $writer->close();

        self::sunting($path, count($catatan) + 1, $kolomTeks, $validasi);
    }

    /**
     * @param  list<int>  $kolomTeks
     * @param  array<int, array<string, mixed>>  $validasi
     */
    private static function sunting(string $path, int $barisHeader, array $kolomTeks, array $validasi): void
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

        if ($validasi !== []) {
            $awal = $barisHeader + 1;
            $akhir = $barisHeader + self::BARIS_DATA;
            $xml = '';
            foreach ($validasi as $i => $aturan) {
                $xml .= self::aturanXml((string) $aturan['tipe'], $aturan, self::huruf($i).$awal.':'.self::huruf($i).$akhir);
            }
            $blok = '<dataValidations count="'.count($validasi).'">'.$xml.'</dataValidations>';
            $sheet = str_contains($sheet, '<legacyDrawing')
                ? str_replace('<legacyDrawing', $blok.'<legacyDrawing', $sheet)
                : str_replace('</worksheet>', $blok.'</worksheet>', $sheet);
        }

        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();
    }

    /** @param  array<string, mixed>  $a */
    private static function aturanXml(string $tipe, array $a, string $rentang): string
    {
        $e = fn (string $teks) => htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES);
        $ketat = (bool) ($a['ketat'] ?? true);
        $petunjuk = (string) ($a['petunjuk'] ?? '');

        if ($tipe === 'list') {
            $rumus = implode(',', $a['daftar']);
            if (str_contains($rumus, '"') || strlen($rumus) > self::MAKS_PANJANG_DAFTAR) {
                throw new InvalidArgumentException('Daftar pilihan terlalu panjang atau memuat tanda kutip.');
            }
            $isi = '<formula1>"'.$e($rumus).'"</formula1>';
            $galat = $ketat ? 'Pilih salah satu dari daftar.' : 'Nilai ini tidak ada di daftar. Lanjutkan hanya bila memang istilah yang benar.';
        } elseif ($tipe === 'custom') {
            $isi = '<formula1>'.$e(str_replace('{sel}', explode(':', $rentang)[0], (string) $a['nilai'])).'</formula1>';
            $galat = $petunjuk;
        } else {
            $isi = '<formula1>'.$e((string) $a['nilai']).'</formula1>'.(isset($a['nilai2']) ? '<formula2>'.$e((string) $a['nilai2']).'</formula2>' : '');
            $galat = $petunjuk;
        }

        return '<dataValidation type="'.$tipe.'"'.(in_array($tipe, ['list', 'custom'], true) ? '' : ' operator="'.$a['operator'].'"')
            .' errorStyle="'.($ketat ? 'stop' : 'warning').'" allowBlank="1" showInputMessage="1" showErrorMessage="1"'
            .' promptTitle="Petunjuk" prompt="'.$e($petunjuk).'" errorTitle="Isian tidak sesuai" error="'.$e($galat).'" sqref="'.$rentang.'">'
            .$isi.'</dataValidation>';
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
