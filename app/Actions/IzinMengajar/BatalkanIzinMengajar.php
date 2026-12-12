<?php

namespace App\Actions\IzinMengajar;

use App\Actions\Audit\CatatAudit;
use App\Enums\StatusIzin;
use App\Models\IzinMengajar;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

class BatalkanIzinMengajar
{
    public function __construct(private CatatAudit $audit) {}

    /** @throws AuthorizationException */
    public function jalankan(User $pengguna, IzinMengajar $izin): IzinMengajar
    {
        Gate::forUser($pengguna)->authorize('batalkan', $izin);

        $lama = $izin->status->value;
        $izin->forceFill(['status' => StatusIzin::Dibatalkan, 'diputuskan_pada' => now()])->save();
        $this->audit->jalankan('izin_mengajar.batal', $izin, ['status' => $lama], ['status' => StatusIzin::Dibatalkan->value], userId: $pengguna->id);

        return $izin;
    }
}
