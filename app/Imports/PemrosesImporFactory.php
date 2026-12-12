<?php

namespace App\Imports;

use App\Enums\JenisImpor;
use App\Imports\Dapodik\ImporDapodik;
use App\Imports\Jadwal\ImporJadwalCsv;
use App\Imports\Karyawan\ImporKaryawan;
use App\Imports\Ruang\ImporRuang;

/** Memilih pemroses impor sesuai jenis berkas. */
class PemrosesImporFactory
{
    public function untuk(JenisImpor $jenis): ProsesImpor
    {
        return match ($jenis) {
            JenisImpor::Guru, JenisImpor::Siswa => app(ImporDapodik::class),
            JenisImpor::Jadwal => app(ImporJadwalCsv::class),
            JenisImpor::Karyawan => app(ImporKaryawan::class),
            JenisImpor::Ruang => app(ImporRuang::class),
        };
    }
}
