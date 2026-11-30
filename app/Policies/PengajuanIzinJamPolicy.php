<?php

namespace App\Policies;

use App\Enums\Izin;
use App\Models\PengajuanIzinJam;
use App\Models\User;
use App\Services\PenugasanService;

class PengajuanIzinJamPolicy
{
    public function __construct(private PenugasanService $penugasan) {}

    /** Hanya guru yang mengajar jam itu yang menyetujui izin per jam untuk jamnya. */
    public function putuskanGuru(User $user, PengajuanIzinJam $jam): bool
    {
        return $user->can(Izin::SetujuiIzinPerJam->value)
            && $this->penugasan->guruId($user) === (int) $jam->guru_pengajar_id;
    }
}
