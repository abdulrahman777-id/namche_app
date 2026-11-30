<?php

namespace App\Livewire\Izin;

use App\Actions\Izin\BatalkanIzin;
use App\Enums\Izin;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Daftar izin milik anak (orang tua) atau diri sendiri (siswa). */
#[Layout('layouts.aplikasi')]
#[Title('Izin')]
class IzinSaya extends Component
{
    public ?int $siswaId = null;

    public ?string $pesan = null;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->can(Izin::AjukanIzinHarian->value) || $user->can(Izin::AjukanIzinPerJam->value)), 403);

        $this->siswaId = $this->daftarSiswa()->first()?->id;
        abort_if($this->siswaId === null, 403, 'Akun ini belum terhubung dengan data siswa.');
    }

    /** @return Collection<int, Siswa> */
    private function daftarSiswa(): Collection
    {
        /** @var User $user */
        $user = auth()->user();

        if ($user->can(Izin::AjukanIzinHarian->value)) {
            return $user->anak();
        }

        $siswa = Siswa::query()->where('user_id', $user->id)->first();

        return $siswa ? new Collection([$siswa]) : new Collection;
    }

    public function batalkan(int $id, BatalkanIzin $aksi): void
    {
        $izin = PengajuanIzin::query()->where('siswa_id', $this->siswaId)->findOrFail($id);
        $aksi->jalankan(auth()->user(), $izin);
        $this->pesan = 'Pengajuan dibatalkan.';
    }

    public function render(): View
    {
        $siswa = $this->daftarSiswa();
        abort_unless($siswa->contains('id', $this->siswaId), 403);

        return view('livewire.izin.izin-saya', [
            'daftarSiswa' => $siswa,
            'siswa' => $siswa->firstWhere('id', $this->siswaId),
            'izin' => PengajuanIzin::query()->with('jam.jamPelajaran')->where('siswa_id', $this->siswaId)->latest('id')->limit(50)->get(),
            'sebagaiOrangTua' => auth()->user()->can(Izin::AjukanIzinHarian->value),
        ]);
    }
}
