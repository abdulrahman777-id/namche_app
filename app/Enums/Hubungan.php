<?php

namespace App\Enums;

enum Hubungan: string
{
    case Ibu = 'ibu';
    case Ayah = 'ayah';
    case Wali = 'wali';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
