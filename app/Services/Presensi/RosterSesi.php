<?php

namespace App\Services\Presensi;

use App\Enums\Agama;
use App\Models\SesiPembelajaran;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** Daftar siswa yang termasuk dalam sebuah sesi: penempatan rombel yang berlaku pada tanggal sesi. */
class RosterSesi
{
    /** @return Collection<int, Siswa> */
    public function siswa(SesiPembelajaran $sesi): Collection
    {
        // Pelajaran agama yang dibagi per agama: hanya siswa seagama dengan kelompok jadwalnya.
        return $this->siswaKelas((int) $sesi->kelas_id, $sesi->tanggal->toDateString(), $sesi->jadwal->kelompok_agama);
    }

    /** @return Collection<int, Siswa> siswa kelas itu pada tanggal tertentu (Y-m-d) */
    public function siswaKelas(int $kelasId, string $tanggal, ?string $kelompokAgama = null): Collection
    {
        return Siswa::query()
            ->where('aktif', true)
            ->whereHas('rombel', function (Builder $q) use ($kelasId, $tanggal) {
                $q->where('kelas_id', $kelasId)
                    ->whereDate('tanggal_mulai', '<=', $tanggal)
                    // tanggal_selesai bersifat eksklusif: pada hari pindah, siswa sudah milik kelas baru.
                    ->where(fn (Builder $w) => $w->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>', $tanggal));
            })
            ->orderBy('nama')
            ->get(['id', 'nama', 'nisn', 'agama'])
            ->when($kelompokAgama !== null, fn (Collection $c) => $c->filter(fn (Siswa $s) => Agama::cari($s->agama)?->value === $kelompokAgama)->values());
    }
}
