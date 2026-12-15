<?php

namespace App\Enums;

use App\Imports\Dapodik\NamaKolom;

/** Agama yang diakui; dipakai untuk membagi pelajaran agama per kelompok siswa. Disimpan sebagai nilai enum. */
enum Agama: string
{
    case Islam = 'islam';
    case Kristen = 'kristen';
    case Katolik = 'katolik';
    case Hindu = 'hindu';
    case Buddha = 'buddha';
    case Konghucu = 'konghucu';

    public function label(): string
    {
        return match ($this) {
            self::Islam => 'Islam',
            self::Kristen => 'Kristen',
            self::Katolik => 'Katolik',
            self::Hindu => 'Hindu',
            self::Buddha => 'Buddha',
            self::Konghucu => 'Konghucu',
        };
    }

    /** @return array<string, string> nilai => label */
    public static function opsi(): array
    {
        $hasil = [];
        foreach (self::cases() as $a) {
            $hasil[$a->value] = $a->label();
        }

        return $hasil;
    }

    /** Terima penulisan Dapodik/umum: "Islam", "Katholik", "Kristen Protestan", "Budha", "Khong Hu Cu", dst. */
    public static function cari(?string $teks): ?self
    {
        $t = NamaKolom::normal($teks);

        return match (true) {
            $t === '' => null,
            str_starts_with($t, 'islam') => self::Islam,
            str_starts_with($t, 'kristen') || str_starts_with($t, 'protestan') => self::Kristen,
            str_starts_with($t, 'katolik') || str_starts_with($t, 'katholik') || str_starts_with($t, 'katulik') => self::Katolik,
            str_starts_with($t, 'hindu') => self::Hindu,
            str_starts_with($t, 'budha') || str_starts_with($t, 'buddha') || str_starts_with($t, 'buda') => self::Buddha,
            str_starts_with($t, 'konghucu') || str_starts_with($t, 'khonghucu') || str_starts_with($t, 'khong hu') || str_starts_with($t, 'kong hu') || str_starts_with($t, 'konghu') => self::Konghucu,
            default => null,
        };
    }
}
