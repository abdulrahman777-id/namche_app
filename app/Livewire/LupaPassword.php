<?php

namespace App\Livewire;

use App\Services\Fonnte\ResetPasswordWa;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Orang tua mengatur ulang password lewat kode WhatsApp. */
#[Layout('layouts.sekolah')]
#[Title('Lupa password')]
class LupaPassword extends Component
{
    public string $identitas = '';

    public string $kode = '';

    public string $passwordBaru = '';

    public string $passwordBaru_confirmation = '';

    /** identitas | kode */
    public string $tahap = 'identitas';

    public function minta(ResetPasswordWa $reset): void
    {
        $this->resetErrorBag();
        $this->validate(['identitas' => ['required', 'string', 'max:255']], ['identitas.required' => 'NIS anak wajib diisi.']);

        $reset->minta($this->identitas, request()->ip());
        $this->tahap = 'kode'; // sama untuk semua identitas: tidak membocorkan keberadaan akun
    }

    public function ubah(ResetPasswordWa $reset): mixed
    {
        $this->resetErrorBag();
        $this->validate([
            'kode' => ['required'],
            'passwordBaru' => ['required', 'confirmed'],
        ], [
            'kode.required' => 'Kode wajib diisi.',
            'passwordBaru.required' => 'Password baru wajib diisi.',
            'passwordBaru.confirmed' => 'Konfirmasi password baru tidak sama.',
        ]);

        $reset->ubah($this->identitas, $this->kode, $this->passwordBaru, request()->ip());

        session()->flash('status', 'Password berhasil diubah. Silakan masuk dengan password baru.');

        return $this->redirectRoute('masuk');
    }

    public function ulang(): void
    {
        $this->reset('kode', 'passwordBaru', 'passwordBaru_confirmation');
        $this->tahap = 'identitas';
        $this->resetErrorBag();
    }

    public function render(): View
    {
        return view('livewire.lupa-password');
    }
}
