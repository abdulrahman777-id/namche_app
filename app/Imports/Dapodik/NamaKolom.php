<?php

namespace App\Imports\Dapodik;

use DateTimeImmutable;
use DateTimeInterface;

/** Utilitas normalisasi nama header dan nilai sel Excel. */
final class NamaKolom
{
    /** "Desa/Kelurahan" -> "desa kelurahan"; "Data Ayah|Nama" -> "data ayah nama". */
    public static function normal(mixed $teks): string
    {
        $teks = mb_strtolower(trim((string) $teks));
        $teks = preg_replace('/[^a-z0-9]+/', ' ', $teks) ?? '';

        return trim($teks);
    }

    /**
     * Samakan huruf besar/kecil dengan entri daftar bila cocok; selain itu kembalikan teks apa adanya.
     *
     * @param  list<string>  $daftar
     */
    public static function samakanDenganDaftar(?string $nilai, array $daftar): ?string
    {
        if ($nilai === null) {
            return null;
        }
        foreach ($daftar as $item) {
            if (mb_strtolower($item) === mb_strtolower($nilai)) {
                return $item;
            }
        }

        return $nilai;
    }

    /** Ubah nilai sel menjadi teks bersih; angka tidak memakai notasi ilmiah. */
    public static function teks(mixed $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        if ($nilai instanceof DateTimeInterface) {
            return $nilai->format('Y-m-d');
        }

        if (is_float($nilai)) {
            $nilai = floor($nilai) === $nilai ? sprintf('%.0f', $nilai) : (string) $nilai;
        }

        $nilai = trim((string) $nilai);

        return $nilai === '' || $nilai === '-' ? null : $nilai;
    }

    /** Pad angka dengan nol di depan (NISN hilang nol saat Excel menyimpannya sebagai angka). */
    public static function angkaTeks(mixed $nilai, int $panjang): ?string
    {
        $teks = self::teks($nilai);

        if ($teks !== null && ctype_digit($teks) && strlen($teks) < $panjang) {
            return str_pad($teks, $panjang, '0', STR_PAD_LEFT);
        }

        return $teks;
    }

    /** Terima Y-m-d, d-m-Y, d/m/Y, atau objek tanggal. Kembalikan Y-m-d atau null bila tidak dapat dibaca. */
    public static function tanggal(mixed $nilai): ?string
    {
        if ($nilai instanceof DateTimeInterface) {
            return $nilai->format('Y-m-d');
        }

        $teks = self::teks($nilai);
        if ($teks === null) {
            return null;
        }

        // Nomor seri tanggal Excel (hari sejak 30-12-1899) bila format sel tanggalnya hilang saat disalin/tempel.
        if (preg_match('/^\d{5}$/', $teks) === 1 && (int) $teks >= 10000 && (int) $teks <= 80000) {
            return (new DateTimeImmutable('1899-12-30'))->modify('+'.(int) $teks.' days')->format('Y-m-d');
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d', 'j-n-Y', 'j/n/Y'] as $format) {
            $tanggal = DateTimeImmutable::createFromFormat('!'.$format, $teks);
            $galat = DateTimeImmutable::getLastErrors();

            if ($tanggal !== false && ($galat === false || ($galat['warning_count'] === 0 && $galat['error_count'] === 0))) {
                return $tanggal->format('Y-m-d');
            }
        }

        return null;
    }

    /** Terima "07:00", "7.30", "07:00:00", objek waktu, atau pecahan hari Excel. Kembalikan "HH:MM" atau null bila tidak terbaca. */
    public static function waktu(mixed $nilai): ?string
    {
        if ($nilai instanceof DateTimeInterface) {
            return $nilai->format('H:i');
        }

        if (is_float($nilai) && $nilai >= 0 && $nilai < 1) {
            $menit = (int) round($nilai * 1440);

            return $menit >= 1440 ? null : sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60);
        }

        $teks = self::teks($nilai);
        if ($teks === null || preg_match('/^(\d{1,2})[:.](\d{2})(?::\d{2})?$/', $teks, $m) !== 1) {
            return null;
        }

        return (int) $m[1] <= 23 && (int) $m[2] <= 59 ? sprintf('%02d:%s', (int) $m[1], $m[2]) : null;
    }

    public static function jenisKelamin(mixed $nilai): ?string
    {
        $teks = self::teks($nilai);
        if ($teks === null) {
            return null;
        }

        return match (strtoupper($teks[0])) {
            'L' => 'L',
            'P' => 'P',
            default => null,
        };
    }
}
