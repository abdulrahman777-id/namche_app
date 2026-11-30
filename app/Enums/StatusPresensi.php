<?php

namespace App\Enums;

/**
 * Status presensi (FR-10). Sakit, izin, dan izin tidak mengikuti pelajaran dihitung "tidak hadir berizin";
 * alpa dihitung terpisah.
 */
enum StatusPresensi: string
{
    case Hadir = 'hadir';
    case Terlambat = 'terlambat';
    case Sakit = 'sakit';
    case Izin = 'izin';
    case IzinTidakIkut = 'izin_tidak_ikut';
    case Alpa = 'alpa';

    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Terlambat => 'Terlambat',
            self::Sakit => 'Sakit',
            self::Izin => 'Izin',
            self::IzinTidakIkut => 'Izin tidak mengikuti pelajaran',
            self::Alpa => 'Alpa',
        };
    }

    /** Singkatan untuk sel rekap yang sempit. */
    public function singkat(): string
    {
        return match ($this) {
            self::Hadir => 'H',
            self::Terlambat => 'T',
            self::Sakit => 'S',
            self::Izin => 'I',
            self::IzinTidakIkut => 'IT',
            self::Alpa => 'A',
        };
    }

    /** Tidak hadir tetapi berizin (sakit, izin, izin tidak mengikuti pelajaran). */
    public function berizin(): bool
    {
        return in_array($this, [self::Sakit, self::Izin, self::IzinTidakIkut], true);
    }

    /** Dianggap hadir secara fisik (hadir atau terlambat). */
    public function hadirFisik(): bool
    {
        return in_array($this, [self::Hadir, self::Terlambat], true);
    }

    /** @return array<string, string> nilai => label */
    public static function opsi(): array
    {
        $hasil = [];
        foreach (self::cases() as $s) {
            $hasil[$s->value] = $s->label();
        }

        return $hasil;
    }
}
