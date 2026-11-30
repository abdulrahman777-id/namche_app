<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.sekolah')]
#[Title('Beranda')]
class Beranda extends Component
{
    public function render(): View
    {
        /** @var User $user */
        $user = auth()->user();

        return view('livewire.beranda', [
            'user' => $user,
            'peran' => $user->getRoleNames(),
        ]);
    }
}
