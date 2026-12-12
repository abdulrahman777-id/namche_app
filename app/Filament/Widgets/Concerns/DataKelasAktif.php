<?php

namespace App\Filament\Widgets\Concerns;

use App\Models\Kelas;
use App\Models\TahunAjaran;

/** Kelas pada tahun ajaran aktif; dasar semua angka ringkas di dasbor admin. */
trait DataKelasAktif
{
    /** @return list<int> */
    protected function kelasAktifIds(): array
    {
        $ta = TahunAjaran::aktif();
        if (! $ta) {
            return [];
        }

        return Kelas::query()->where('tahun_ajaran_id', $ta->id)->pluck('id')->map(fn ($i) => (int) $i)->all();
    }
}
