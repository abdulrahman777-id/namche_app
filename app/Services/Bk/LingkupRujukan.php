<?php

namespace App\Services\Bk;

use App\Enums\StatusRujukanBk;
use App\Models\GuruMengajar;
use App\Models\Kelas;
use App\Models\Rombel;
use App\Models\RujukanBk;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WaliKelas;
use App\Services\PenugasanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Siapa boleh merujuk siswa ke BK dan siapa yang menerima rujukan.
 * Pengirim: wali kelas, atau guru yang mengajar di kelas itu (tahun ajaran aktif). Penerima: Guru BK pada kelas penugasannya.
 * Kepala Sekolah tidak ikut membaca rujukan; yang dibaca pimpinan tetap catatan BK (dengan jejak audit).
 */
class LingkupRujukan
{
    public function __construct(private PenugasanService $penugasan, private LingkupBk $lingkupBk) {}

    /**
     * Kelas yang boleh dirujuk siswanya oleh pengguna ini, id => nama.
     *
     * @return Collection<int, string>
     */
    public function kelasPengirim(User $user): Collection
    {
        $guruId = $this->penugasan->guruId($user);
        $ta = TahunAjaran::aktif();
        if ($guruId === null || ! $ta) {
            return collect();
        }

        $wali = WaliKelas::query()->where('guru_id', $guruId)->where('tahun_ajaran_id', $ta->id)->select('kelas_id');
        $mengajar = GuruMengajar::query()->where('guru_id', $guruId)->select('kelas_id');

        return Kelas::query()->where('tahun_ajaran_id', $ta->id)
            ->where(fn ($q) => $q->whereIn('id', $wali)->orWhereIn('id', $mengajar))
            ->orderBy('tingkat')->orderBy('nama')->pluck('nama', 'id');
    }

    /** Kelas tempat siswa berada sekarang bila pengguna boleh merujuknya; null bila tidak. */
    public function kelasRujukan(User $user, Siswa $siswa): ?int
    {
        $kelasIds = $this->kelasPengirim($user)->keys();
        if ($kelasIds->isEmpty()) {
            return null;
        }

        $kelasId = Rombel::query()->where('siswa_id', $siswa->id)->whereNull('tanggal_selesai')->whereIn('kelas_id', $kelasIds)->value('kelas_id');

        return $kelasId === null ? null : (int) $kelasId;
    }

    public function penerima(User $user): bool
    {
        return $this->lingkupBk->penulis($user) && ($this->lingkupBk->kelasIds($user) ?? []) !== [];
    }

    /**
     * Rujukan pada kelas penugasan Guru BK ini.
     *
     * @return Builder<RujukanBk>
     */
    public function masuk(User $user): Builder
    {
        $kelasIds = $this->penerima($user) ? ($this->lingkupBk->kelasIds($user) ?? []) : [];

        return RujukanBk::query()->whereIn('kelas_id', $kelasIds);
    }

    public function jumlahBaru(User $user): int
    {
        return $this->penerima($user) ? $this->masuk($user)->where('status', StatusRujukanBk::Baru->value)->count() : 0;
    }
}
