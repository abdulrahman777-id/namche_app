<?php

namespace App\Policies;

use App\Enums\Izin;
use App\Enums\StatusIzin;
use App\Models\IzinMengajar;
use App\Models\User;
use App\Services\IzinMengajar\PenyetujuIzinMengajar;

class IzinMengajarPolicy
{
    public function __construct(private PenyetujuIzinMengajar $penyetuju) {}

    public function pemilik(User $user, IzinMengajar $izin): bool
    {
        return $izin->guru->user_id === $user->id;
    }

    public function batalkan(User $user, IzinMengajar $izin): bool
    {
        if (! $this->pemilik($user, $izin)) {
            return false;
        }

        // Yang sudah disetujui hanya dapat dibatalkan sebelum hari pertama izin.
        return $izin->status === StatusIzin::Diajukan
            || ($izin->status === StatusIzin::Disetujui && $izin->tanggal_mulai->isFuture());
    }

    /** Lampiran (mis. surat dokter) hanya untuk pemohon dan penyetuju yang berwenang. */
    public function lihat(User $user, IzinMengajar $izin): bool
    {
        return $this->pemilik($user, $izin) || $this->penyetuju->boleh($user);
    }

    public function putuskan(User $user, IzinMengajar $izin): bool
    {
        return $izin->status === StatusIzin::Diajukan
            && ! $this->pemilik($user, $izin)
            && $this->penyetuju->boleh($user);
    }

    public function ajukan(User $user): bool
    {
        return $user->can(Izin::AjukanIzinMengajar->value) && $user->guru()->exists();
    }
}
