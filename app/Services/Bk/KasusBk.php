<?php

namespace App\Services\Bk;

use App\Enums\StatusKasusBk;
use App\Models\CatatanBk;
use App\Models\Rombel;
use App\Models\User;
use App\Services\PenugasanService;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kasus BK yang masih berjalan dan pengingat tindak lanjut.
 * Guru BK hanya melihat catatannya sendiri pada siswa di kelas penugasannya; Kepala Sekolah (hanya baca) melihat semuanya.
 */
class KasusBk
{
    public function __construct(private LingkupBk $lingkup, private PenugasanService $penugasan) {}

    /** @return Builder<CatatanBk> */
    public function terlihat(User $user): Builder
    {
        $query = CatatanBk::query();
        if ($this->lingkup->pembaca($user)) {
            return $query;
        }

        $kelasIds = $this->lingkup->kelasIds($user) ?? [];
        $guruId = $this->penugasan->guruId($user);
        if ($kelasIds === [] || $guruId === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('guru_bk_id', $guruId)->whereIn('siswa_id',
            Rombel::query()->whereNull('tanggal_selesai')->whereIn('kelas_id', $kelasIds)->select('siswa_id'));
    }

    /** @return Builder<CatatanBk> */
    public function berjalan(User $user): Builder
    {
        return $this->terlihat($user)->where('status', '!=', StatusKasusBk::Selesai->value);
    }

    /** Jumlah kasus berjalan yang tanggal tindak lanjutnya sudah tiba atau lewat (pengingat bagi Guru BK). */
    public function jumlahJatuhTempo(User $user): int
    {
        if (! $this->lingkup->penulis($user)) {
            return 0;
        }

        return $this->berjalan($user)->whereDate('tanggal_tindak_lanjut', '<=', now()->toDateString())->count();
    }
}
