<?php

namespace App\Livewire;

use App\Actions\Akun\MasukAction;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.sekolah')]
#[Title('Masuk')]
class Masuk extends Component
{
    public string $identitas = '';

    public string $password = '';

    public bool $ingat = false;

    public function masuk(MasukAction $aksi): mixed
    {
        $this->validate([
            'identitas' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'identitas.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = $aksi->jalankan($this->identitas, $this->password, $this->ingat, request()->ip());

        session()->regenerate();

        if ($user->must_change_password) {
            return $this->redirectRoute('password.ganti');
        }

        return $this->redirectIntended(route('beranda'));
    }

    public function render(): View
    {
        return view('livewire.masuk');
    }
}
