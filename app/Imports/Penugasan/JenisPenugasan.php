<?php

namespace App\Imports\Penugasan;

use App\Imports\Dapodik\NamaKolom;

/** Jenis penugasan yang dikenali impor penugasan. */
enum JenisPenugasan: string
{
    case WaliKelas = 'Wali Kelas';
    case GuruBk = 'Guru BK';
    case Waka = 'Waka';
    case GuruPiket = 'Guru Piket';

    /** @return list<string> */
    public static function pilihan(): array
    {
        return array_map(fn (self $j) => $j->value, self::cases());
    }

    public static function cari(?string $teks): ?self
    {
        return match (NamaKolom::normal($teks)) {
            'wali kelas', 'wali', 'walas' => self::WaliKelas,
            'guru bk', 'bk', 'bimbingan konseling', 'guru bimbingan konseling', 'guru bimbingan dan konseling' => self::GuruBk,
            'waka', 'wakil kepala sekolah', 'wakil kepala', 'wakasek' => self::Waka,
            'guru piket', 'piket' => self::GuruPiket,
            default => null,
        };
    }
}
