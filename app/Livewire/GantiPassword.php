<?php

namespace App\Livewire;

use App\Actions\Akun\GantiPasswordAction;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.sekolah')]
#[Title('Ganti password')]
class GantiPassword extends Component
{
    public string $passwordLama = '';

    public string $passwordBaru = '';

    public string $passwordBaru_confirmation = '';

    public function simpan(GantiPasswordAction $aksi): mixed
    {
        $this->validate([
            'passwordLama' => ['required'],
            'passwordBaru' => ['required', 'confirmed'],
        ], [
            'passwordLama.required' => 'Password lama wajib diisi.',
            'passwordBaru.required' => 'Password baru wajib diisi.',
            'passwordBaru.confirmed' => 'Konfirmasi password baru tidak sama.',
        ]);

        /** @var User $user */
        $user = auth()->user();

        $aksi->jalankan($user, $this->passwordLama, $this->passwordBaru);

        session()->flash('status', 'Password berhasil diganti.');

        return $this->redirectRoute('beranda');
    }

    public function render(): View
    {
        return view('livewire.ganti-password');
    }
}
