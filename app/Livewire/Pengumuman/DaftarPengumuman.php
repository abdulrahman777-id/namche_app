<?php

namespace App\Livewire\Pengumuman;

use App\Enums\Izin;
use App\Models\User;
use App\Services\Pengumuman\AudiensPengumuman;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/** Pengumuman sekolah untuk semua pengguna, disaring menurut sasaran (FR-22). */
#[Layout('layouts.aplikasi')]
#[Title('Pengumuman')]
class DaftarPengumuman extends Component
{
    use WithPagination;

    public function render(AudiensPengumuman $audiens): View
    {
        /** @var User $user */
        $user = auth()->user();

        return view('livewire.pengumuman.daftar-pengumuman', [
            'pengumuman' => $audiens->untuk($user)->with('kelas', 'pembuat')->paginate(10),
            'dapatMengelola' => $user->can(Izin::KelolaPengumuman->value),
        ]);
    }
}
