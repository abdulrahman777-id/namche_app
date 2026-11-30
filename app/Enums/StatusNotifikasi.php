<?php

namespace App\Enums;

enum StatusNotifikasi: string
{
    case Menunggu = 'menunggu';
    case Mengirim = 'mengirim';
    case Terkirim = 'terkirim';
    case Gagal = 'gagal';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Mengirim => 'Sedang dikirim',
            self::Terkirim => 'Terkirim',
            self::Gagal => 'Gagal',
        };
    }
}
