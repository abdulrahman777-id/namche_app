<?php

namespace App\Services;

use App\Models\PenugasanWaka;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WaliKelas;
use Illuminate\Support\Collection;

/** Penugasan (wali kelas, waka) pada tahun ajaran aktif untuk sebuah akun. */
class PenugasanService
{
    public function guruId(User $user): ?int
    {
        $id = $user->guru()->value('id');

        return $id === null ? null : (int) $id;
    }

    /** @return Collection<int, int> id kelas yang diampu sebagai wali kelas pada tahun ajaran aktif */
    public function kelasWaliIds(User $user): Collection
    {
        $guruId = $this->guruId($user);
        $ta = TahunAjaran::aktif();
        if ($guruId === null || ! $ta) {
            return collect();
        }

        return WaliKelas::query()->where('guru_id', $guruId)->where('tahun_ajaran_id', $ta->id)->pluck('kelas_id')->map(fn ($i) => (int) $i);
    }

    public function adalahWaliKelas(User $user, int $kelasId): bool
    {
        return $this->kelasWaliIds($user)->contains($kelasId);
    }

    public function adalahWakaBidang(User $user, string $bidang): bool
    {
        $guruId = $this->guruId($user);
        $ta = TahunAjaran::aktif();
        if ($guruId === null || ! $ta) {
            return false;
        }

        return PenugasanWaka::query()
            ->where('guru_id', $guruId)->where('tahun_ajaran_id', $ta->id)
            ->whereHas('bidang', fn ($q) => $q->where('nama', $bidang))
            ->exists();
    }
}
