<?php

namespace App\Enums;

enum JenisImpor: string
{
    case Guru = 'guru';
    case Siswa = 'siswa';
    case Jadwal = 'jadwal';
    case Karyawan = 'karyawan';
    case Ruang = 'ruang';

    /** Ekstensi berkas yang diterima untuk jenis ini. @return list<string> */
    public function ekstensi(): array
    {
        return $this === self::Jadwal ? ['csv', 'txt'] : ['xlsx'];
    }

    public function label(): string
    {
        return match ($this) {
            self::Guru => 'Daftar guru (Dapodik atau template guru/GTT)',
            self::Siswa => 'Daftar peserta didik',
            self::Jadwal => 'Jadwal pelajaran (CSV)',
            self::Karyawan => 'Karyawan/PTT (template Excel)',
            self::Ruang => 'Data ruang (template Excel)',
        };
    }
}
