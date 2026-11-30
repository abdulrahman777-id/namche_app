<?php

namespace App\Enums;

enum JenisCatatanBk: string
{
    case Pribadi = 'pribadi';
    case Belajar = 'belajar';
    case Sosial = 'sosial';
    case Karier = 'karier';
    case Kedisiplinan = 'kedisiplinan';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Pribadi => 'Pribadi',
            self::Belajar => 'Belajar',
            self::Sosial => 'Sosial',
            self::Karier => 'Karier',
            self::Kedisiplinan => 'Kedisiplinan',
            self::Lainnya => 'Lainnya',
        };
    }
}
