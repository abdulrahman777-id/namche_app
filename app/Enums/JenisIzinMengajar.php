<?php

namespace App\Enums;

enum JenisIzinMengajar: string
{
    case Sakit = 'sakit';
    case Dinas = 'dinas';
    case Pribadi = 'pribadi';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Sakit => 'Sakit',
            self::Dinas => 'Tugas dinas atau pelatihan',
            self::Pribadi => 'Keperluan pribadi atau keluarga',
            self::Lainnya => 'Lainnya',
        };
    }

    /** @return array<string, string> nilai => label */
    public static function opsi(): array
    {
        $hasil = [];
        foreach (self::cases() as $j) {
            $hasil[$j->value] = $j->label();
        }

        return $hasil;
    }
}
