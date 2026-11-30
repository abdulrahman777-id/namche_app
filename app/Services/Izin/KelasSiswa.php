<?php

namespace App\Services\Izin;

use App\Models\Rombel;
use App\Models\Siswa;

class KelasSiswa
{
    /** Kelas tempat siswa ditempatkan saat ini (rombel berjalan), atau null. */
    public function kelasAktifId(Siswa $siswa): ?int
    {
        $id = Rombel::query()->where('siswa_id', $siswa->id)->whereNull('tanggal_selesai')->latest('tanggal_mulai')->value('kelas_id');

        return $id === null ? null : (int) $id;
    }
}
