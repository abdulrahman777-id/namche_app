<?php

namespace App\Livewire;

use App\Enums\Izin;
use App\Models\User;
use App\Services\Fonnte\PengaturanFonnte;
use App\Services\Fonnte\VerifikasiNomor;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Orang tua mengisi dan memverifikasi nomor WhatsApp dengan kode dari Fonnte (FR-16). */
#[Layout('layouts.aplikasi')]
#[Title('Nomor WhatsApp')]
class VerifikasiWa extends Component
{
    public string $nomor = '';

    public string $kode = '';

    /** nomor | kode */
    public string $tahap = 'nomor';

    public function mount(VerifikasiNomor $verifikasi): void
    {
        abort_unless($this->pengguna()->can(Izin::AjukanIzinHarian->value), 403);

        $this->nomor = (string) $verifikasi->nomorSaatIni($this->pengguna());
    }

    public function kirimKode(VerifikasiNomor $verifikasi): void
    {
        $this->resetErrorBag();
        $verifikasi->kirimKode($this->pengguna(), $this->nomor);
        $this->tahap = 'kode';
        $this->kode = '';
    }

    public function periksa(VerifikasiNomor $verifikasi): mixed
    {
        $this->resetErrorBag();
        $verifikasi->periksaKode($this->pengguna(), $this->kode);

        session()->flash('status', 'Nomor WhatsApp berhasil diverifikasi.');

        return $this->redirectRoute('beranda');
    }

    public function ubahNomor(): void
    {
        $this->tahap = 'nomor';
        $this->kode = '';
        $this->resetErrorBag();
    }

    public function render(VerifikasiNomor $verifikasi, PengaturanFonnte $pengaturan): View
    {
        $pengguna = $this->pengguna();

        return view('livewire.verifikasi-wa', [
            'terverifikasi' => $verifikasi->terverifikasi($pengguna),
            'nomorTersimpan' => $verifikasi->nomorSaatIni($pengguna),
            'layananSiap' => $pengaturan->siapKirim(),
            'wajib' => $verifikasi->wajibUntuk($pengguna),
            'menunggu' => $verifikasi->kodeMenunggu($pengguna),
            'masaBerlaku' => VerifikasiNomor::BERLAKU_MENIT,
        ]);
    }

    private function pengguna(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
