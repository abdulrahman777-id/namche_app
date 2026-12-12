<?php

namespace App\Livewire;

use App\Enums\Izin;
use App\Models\User;
use App\Services\Fonnte\VerifikasiNomor;
use App\Support\MenuAplikasi;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.aplikasi')]
#[Title('Beranda')]
class Beranda extends Component
{
    public function render(MenuAplikasi $menu, VerifikasiNomor $verifikasi): View
    {
        /** @var User $user */
        $user = auth()->user();
        $punyaAnak = $user->can(Izin::AjukanIzinHarian->value) && $user->anak()->isNotEmpty();

        return view('livewire.beranda', [
            'user' => $user,
            'peran' => $user->getRoleNames(),
            'menu' => $menu->untuk($user),
            'aksesPanel' => $user->can(Izin::AksesPanelAdmin->value),
            'nomorWa' => $punyaAnak,
            'nomorWaBelumVerifikasi' => $punyaAnak && ! $verifikasi->terverifikasi($user),
        ]);
    }
}
