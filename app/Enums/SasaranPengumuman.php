<?php

namespace App\Enums;

enum SasaranPengumuman: string
{
    case Semua = 'semua';
    case Angkatan = 'angkatan';
    case Kelas = 'kelas';

    public function label(): string
    {
        return match ($this) {
            self::Semua => 'Semua',
            self::Angkatan => 'Angkatan',
            self::Kelas => 'Kelas',
        };
    }
}
