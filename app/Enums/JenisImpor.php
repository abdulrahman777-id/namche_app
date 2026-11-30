<?php

namespace App\Enums;

enum JenisImpor: string
{
    case Guru = 'guru';
    case Siswa = 'siswa';

    public function label(): string
    {
        return match ($this) {
            self::Guru => 'Daftar guru (PTK)',
            self::Siswa => 'Daftar peserta didik',
        };
    }
}
