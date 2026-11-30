<?php

namespace App\Enums;

enum TipeAkun: string
{
    case Guru = 'guru';
    case Karyawan = 'karyawan';
    case Siswa = 'siswa';
    case OrangTua = 'orang_tua';
}
