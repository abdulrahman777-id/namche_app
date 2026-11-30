<?php

namespace App\Services\Jadwal;

use App\Models\Guru;
use App\Models\JadwalPiket;
use App\Models\PiketPengganti;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Siapa guru piket pada suatu tanggal (K9): jadwal tetap per hari, dengan penggantian per tanggal.
 * Bila pada tanggal itu ada penggantian, daftar penggantian MENIMPA jadwal tetap hanya untuk tanggal itu.
 */
class GuruPiketService
{
    public const TETAP = 'tetap';

    public const PENGGANTI = 'pengganti';

    public const KOSONG = 'kosong';

    /** @return Collection<int, Guru> */
    public function guruPada(CarbonInterface|string $tanggal): Collection
    {
        $tanggal = Carbon::parse($tanggal);

        $pengganti = PiketPengganti::query()->whereDate('tanggal', $tanggal->toDateString())->pluck('guru_id');
        $ids = $pengganti->isNotEmpty()
            ? $pengganti
            : JadwalPiket::query()->where('hari', $tanggal->dayOfWeekIso)->pluck('guru_id');

        return Guru::query()->whereIn('id', $ids)->orderBy('nama')->get();
    }

    public function sumber(CarbonInterface|string $tanggal): string
    {
        $tanggal = Carbon::parse($tanggal);

        if (PiketPengganti::query()->whereDate('tanggal', $tanggal->toDateString())->exists()) {
            return self::PENGGANTI;
        }

        return JadwalPiket::query()->where('hari', $tanggal->dayOfWeekIso)->exists() ? self::TETAP : self::KOSONG;
    }

    public function apakahPiket(Guru $guru, CarbonInterface|string $tanggal): bool
    {
        return $this->guruPada($tanggal)->contains('id', $guru->id);
    }
}
