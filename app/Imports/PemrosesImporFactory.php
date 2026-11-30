<?php

namespace App\Imports;

use App\Enums\JenisImpor;
use App\Imports\Dapodik\ImporDapodik;
use App\Imports\Jadwal\ImporJadwalCsv;

/** Memilih pemroses impor sesuai jenis berkas. */
class PemrosesImporFactory
{
    public function untuk(JenisImpor $jenis): ProsesImpor
    {
        return match ($jenis) {
            JenisImpor::Guru, JenisImpor::Siswa => app(ImporDapodik::class),
            JenisImpor::Jadwal => app(ImporJadwalCsv::class),
        };
    }
}
