<?php

namespace App\Services\Supervisi;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\User;
use App\Services\PenugasanService;

/**
 * Seberapa luas seorang pengguna boleh memantau pengisian sesi guru (FR-19):
 *  - penuh: Kepala Sekolah, Super Admin, Waka Kurikulum (seluruh kategori, jurnal, rekap per guru);
 *  - tindak_lanjut: TU dan Waka lain (hanya sesi jam kosong, untuk ditindaklanjuti);
 *  - null: tidak berhak.
 */
class LingkupSupervisi
{
    public const PENUH = 'penuh';

    public const TINDAK_LANJUT = 'tindak_lanjut';

    public function __construct(private PenugasanService $penugasan) {}

    /** @return 'penuh'|'tindak_lanjut'|null */
    public function untuk(User $user): ?string
    {
        if ($user->hasAnyRole([Peran::SuperAdmin->value, Peran::KepalaSekolah->value])
            || ($user->can(Izin::LihatJurnalSemua->value) && $this->penugasan->adalahWakaBidang($user, 'Kurikulum'))) {
            return self::PENUH;
        }

        return $user->can(Izin::LihatPresensiSemua->value) ? self::TINDAK_LANJUT : null;
    }
}
