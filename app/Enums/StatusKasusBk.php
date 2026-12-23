<?php

namespace App\Enums;

/** Status penanganan sebuah catatan BK. */
enum StatusKasusBk: string
{
    case Terbuka = 'terbuka';
    case Ditangani = 'ditangani';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Terbuka => 'Terbuka',
            self::Ditangani => 'Dalam penanganan',
            self::Selesai => 'Selesai',
        };
    }

    /** Kelas warna lencana. */
    public function warna(): string
    {
        return match ($this) {
            self::Terbuka => 'bg-amber-50 text-amber-900 ring-amber-200',
            self::Ditangani => 'bg-sky-50 text-sky-900 ring-sky-200',
            self::Selesai => 'bg-green-50 text-green-800 ring-green-200',
        };
    }

    public function berjalan(): bool
    {
        return $this !== self::Selesai;
    }
}
