<?php

namespace App\Enums;

enum JenisIzin: string
{
    case Sakit = 'sakit';
    case Izin = 'izin';
    case Dispensasi = 'dispensasi';
    case PerJam = 'per_jam';

    public function label(): string
    {
        return match ($this) {
            self::Sakit => 'Sakit',
            self::Izin => 'Izin',
            self::Dispensasi => 'Dispensasi sekolah',
            self::PerJam => 'Tidak mengikuti pelajaran (per jam)',
        };
    }

    /** Izin harian (diajukan orang tua): sakit, izin, dispensasi. */
    public function harian(): bool
    {
        return $this !== self::PerJam;
    }

    /** Status presensi yang terisi otomatis setelah izin disetujui. */
    public function statusPresensi(): StatusPresensi
    {
        return match ($this) {
            self::Sakit => StatusPresensi::Sakit,
            self::Izin, self::Dispensasi => StatusPresensi::Izin,
            self::PerJam => StatusPresensi::IzinTidakIkut,
        };
    }

    /** @return array<string, string> jenis izin harian => label */
    public static function opsiHarian(): array
    {
        return [
            self::Sakit->value => self::Sakit->label(),
            self::Izin->value => self::Izin->label(),
            self::Dispensasi->value => self::Dispensasi->label(),
        ];
    }
}
