<?php

namespace App\Actions\Izin;

use App\Actions\Audit\CatatAudit;
use App\Enums\StatusIzin;
use App\Models\PengajuanIzin;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

class BatalkanIzin
{
    public function __construct(private CatatAudit $audit) {}

    /**
     * Pemohon (orang tua/siswa) membatalkan pengajuan yang masih berstatus diajukan.
     *
     * @throws AuthorizationException
     */
    public function jalankan(User $pengguna, PengajuanIzin $izin): PengajuanIzin
    {
        Gate::forUser($pengguna)->authorize('batalkan', $izin);

        $izin->forceFill(['status' => StatusIzin::Dibatalkan, 'diputuskan_pada' => now()])->save();
        $this->audit->jalankan('izin.batal', $izin, null, null, userId: $pengguna->id);

        return $izin;
    }
}
