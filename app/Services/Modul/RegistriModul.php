<?php

namespace App\Services\Modul;

/**
 * Daftar modul aplikasi. Modul baru (BK lanjutan, UKS, peminjaman ruang, perpustakaan, ...) ditambahkan di sini,
 * lengkap dengan role dan izinnya, lalu dapat dinyalakan di Pengaturan → Modul.
 */
final class RegistriModul
{
    public const PRESENSI_JURNAL = 'presensi_jurnal';

    public const BK = 'bk';

    /** @return list<DefinisiModul> */
    public static function bawaan(): array
    {
        return [
            new DefinisiModul(self::PRESENSI_JURNAL, 'Presensi dan jurnal', 'Presensi siswa, buku kemajuan kelas, izin, supervisi mengajar, dan dasbor kehadiran.'),
            new DefinisiModul(self::BK, 'Bimbingan konseling', 'Catatan bimbingan konseling siswa oleh Guru BK dan pimpinan.'),
        ];
    }
}
