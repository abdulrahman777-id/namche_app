<?php

namespace App\Enums;

enum JenisImpor: string
{
    case Guru = 'guru';
    case Siswa = 'siswa';
    case Jadwal = 'jadwal';
    case Karyawan = 'karyawan';
    case Ruang = 'ruang';
    case MataPelajaran = 'mapel';
    case JamPelajaran = 'jam';
    case Kalender = 'kaldik';
    case AscXml = 'asc';
    case Penugasan = 'tugas';

    /** Ekstensi berkas yang diterima untuk jenis ini. @return list<string> */
    public function ekstensi(): array
    {
        return match ($this) {
            self::Jadwal => ['csv', 'txt'],
            self::AscXml => ['xml'],
            default => ['xlsx'],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Guru => 'Daftar guru (Dapodik atau template guru/GTT)',
            self::Siswa => 'Daftar peserta didik',
            self::Jadwal => 'Jadwal pelajaran (CSV)',
            self::Karyawan => 'Karyawan/PTT (template Excel)',
            self::Ruang => 'Data ruang (template Excel)',
            self::MataPelajaran => 'Mata pelajaran (template Excel)',
            self::JamPelajaran => 'Jam pelajaran (template Excel)',
            self::Kalender => 'Kalender pendidikan: libur dan kegiatan (template Excel)',
            self::AscXml => 'Jadwal pelajaran dari aSc Timetables (XML)',
            self::Penugasan => 'Penugasan: wali kelas, Guru BK, Waka, guru piket (template Excel)',
        };
    }
}
