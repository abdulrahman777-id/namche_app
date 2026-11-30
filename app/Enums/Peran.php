<?php

namespace App\Enums;

/**
 * Nama role (jabatan). Hak yang bergantung pada kelas, jadwal atau tanggal
 * ditentukan lewat penugasan dan Policy, bukan role.
 */
enum Peran: string
{
    case SuperAdmin = 'super_admin';
    case AdminTu = 'admin_tu';
    case KepalaSekolah = 'kepala_sekolah';
    case Waka = 'waka';
    case WaliKelas = 'wali_kelas';
    case Guru = 'guru';
    case GuruPiket = 'guru_piket';
    case GuruBk = 'guru_bk';
    case Siswa = 'siswa';
    case OrangTua = 'orang_tua';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::AdminTu => 'Admin/TU',
            self::KepalaSekolah => 'Kepala Sekolah',
            self::Waka => 'Wakil Kepala Sekolah',
            self::WaliKelas => 'Wali Kelas',
            self::Guru => 'Guru',
            self::GuruPiket => 'Guru Piket',
            self::GuruBk => 'Guru BK',
            self::Siswa => 'Siswa',
            self::OrangTua => 'Orang Tua',
        };
    }
}
