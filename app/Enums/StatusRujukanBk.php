<?php

namespace App\Enums;

enum StatusRujukanBk: string
{
    case Baru = 'baru';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Baru => 'Menunggu BK',
            self::Diterima => 'Diterima BK',
            self::Ditolak => 'Ditolak',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Baru => 'bg-amber-50 text-amber-900 ring-amber-200',
            self::Diterima => 'bg-green-50 text-green-800 ring-green-200',
            self::Ditolak => 'bg-red-50 text-red-900 ring-red-200',
        };
    }
}
