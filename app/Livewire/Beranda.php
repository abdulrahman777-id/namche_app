<?php

namespace App\Livewire;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\User;
use App\Services\PenugasanService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.sekolah')]
#[Title('Beranda')]
class Beranda extends Component
{
    public function render(PenugasanService $penugasan): View
    {
        /** @var User $user */
        $user = auth()->user();

        $guruId = $penugasan->guruId($user);
        $punyaKelasWali = $penugasan->kelasWaliIds($user)->isNotEmpty();

        return view('livewire.beranda', [
            'user' => $user,
            'peran' => $user->getRoleNames(),
            'menu' => [
                'sesi' => $guruId !== null && $user->can(Izin::IsiPresensiJurnal->value),
                'rekap' => $user->can(Izin::KoreksiPresensi->value) && ($punyaKelasWali || $user->hasRole(Peran::SuperAdmin->value)),
                'jurnal' => $user->hasAnyRole([Peran::SuperAdmin->value, Peran::KepalaSekolah->value])
                    || ($user->can(Izin::LihatJurnalSemua->value) && $penugasan->adalahWakaBidang($user, 'Kurikulum'))
                    || ($user->can(Izin::LihatJurnalKelas->value) && $punyaKelasWali),
            ],
        ]);
    }
}
