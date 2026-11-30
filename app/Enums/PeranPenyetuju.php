<?php

namespace App\Enums;

enum PeranPenyetuju: string
{
    case WaliKelas = 'wali_kelas';
    case WakaKesiswaan = 'waka_kesiswaan';
    case GuruPengajar = 'guru_pengajar';
    case GuruPiket = 'guru_piket';

    public function label(): string
    {
        return match ($this) {
            self::WaliKelas => 'Wali kelas',
            self::WakaKesiswaan => 'Waka Kesiswaan',
            self::GuruPengajar => 'Guru pengajar',
            self::GuruPiket => 'Guru piket',
        };
    }
}
