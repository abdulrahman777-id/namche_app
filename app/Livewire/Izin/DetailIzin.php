<?php

namespace App\Livewire\Izin;

use App\Actions\Izin\BatalkanIzin;
use App\Models\PengajuanIzin;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.aplikasi')]
#[Title('Detail izin')]
class DetailIzin extends Component
{
    #[Locked]
    public int $izinId;

    public function mount(PengajuanIzin $izin): void
    {
        $this->authorize('lihat', $izin);
        $this->izinId = $izin->id;
    }

    public function batalkan(BatalkanIzin $aksi): void
    {
        $aksi->jalankan(auth()->user(), PengajuanIzin::query()->findOrFail($this->izinId));
        session()->flash('status', 'Pengajuan dibatalkan.');
    }

    public function render(): View
    {
        $izin = PengajuanIzin::query()
            ->with(['siswa', 'persetujuan.penyetuju', 'jam.jamPelajaran', 'jam.jadwal.mataPelajaran', 'jam.guruPengajar', 'jam.persetujuan'])
            ->findOrFail($this->izinId);

        return view('livewire.izin.detail-izin', [
            'izin' => $izin,
            'bisaBatal' => Gate::allows('batalkan', $izin),
            'pemilik' => Gate::allows('pemilik', $izin),
        ]);
    }
}
