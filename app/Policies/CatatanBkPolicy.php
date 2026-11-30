<?php

namespace App\Policies;

use App\Models\CatatanBk;
use App\Models\User;
use App\Services\Bk\LingkupBk;
use App\Services\PenugasanService;

/**
 * Catatan BK hanya terbaca oleh Guru BK penulisnya dan Kepala Sekolah (FR-20, UU PDP).
 * Super Admin dan TU tidak memiliki akses baca. Hanya penulis yang dapat mengubah atau menghapus.
 */
class CatatanBkPolicy
{
    public function __construct(private LingkupBk $lingkup, private PenugasanService $penugasan) {}

    public function lihat(User $user, CatatanBk $catatan): bool
    {
        return $this->lingkup->pembaca($user) || $this->penulis($user, $catatan);
    }

    public function ubah(User $user, CatatanBk $catatan): bool
    {
        return $this->penulis($user, $catatan);
    }

    private function penulis(User $user, CatatanBk $catatan): bool
    {
        return $this->lingkup->penulis($user) && $this->penugasan->guruId($user) === (int) $catatan->guru_bk_id;
    }
}
