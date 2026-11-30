<?php

namespace App\Livewire\Izin;

use App\Actions\Izin\PutuskanIzin;
use App\Models\PengajuanIzin;
use App\Models\PengajuanIzinJam;
use App\Models\PersetujuanIzin;
use App\Services\Izin\AntreanPersetujuan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Kotak masuk persetujuan: izin harian (wali kelas/Waka Kesiswaan), izin per jam (guru pengajar), dan guru piket. */
#[Layout('layouts.aplikasi')]
#[Title('Persetujuan izin')]
class Persetujuan extends Component
{
    /** Kunci kartu yang sedang ditolak, mis. "harian-12", "jam-7", "piket-12". */
    public ?string $tolakKunci = null;

    public string $catatan = '';

    public ?string $pesan = null;

    public function mount(AntreanPersetujuan $antrean): void
    {
        abort_unless(auth()->check(), 403);
        // Tampilkan halaman hanya bagi yang memiliki tugas persetujuan.
        abort_unless($this->berhak($antrean), 403);
    }

    private function berhak(AntreanPersetujuan $antrean): bool
    {
        $user = auth()->user();

        return $user->guru !== null || $antrean->harian($user)->isNotEmpty() || $user->hasAnyRole(['wali_kelas', 'waka']);
    }

    public function mulaiTolak(string $kunci): void
    {
        $this->tolakKunci = $kunci;
        $this->catatan = '';
        $this->resetErrorBag();
    }

    public function batalTolak(): void
    {
        $this->tolakKunci = null;
        $this->catatan = '';
        $this->resetErrorBag();
    }

    public function setujui(string $kunci, PutuskanIzin $aksi): void
    {
        $this->putuskan($kunci, true, null, $aksi);
    }

    public function tolak(PutuskanIzin $aksi): void
    {
        if ($this->tolakKunci !== null) {
            $this->putuskan($this->tolakKunci, false, $this->catatan, $aksi);
        }
    }

    private function putuskan(string $kunci, bool $setuju, ?string $catatan, PutuskanIzin $aksi): void
    {
        [$jenis, $id] = array_pad(explode('-', $kunci, 2), 2, '0');
        $user = auth()->user();

        match ($jenis) {
            'harian' => $aksi->harian($user, PengajuanIzin::query()->findOrFail((int) $id), $setuju, $catatan),
            'jam' => $aksi->jam($user, PengajuanIzinJam::query()->with('pengajuan')->findOrFail((int) $id), $setuju, $catatan),
            'piket' => $aksi->piket($user, PengajuanIzin::query()->findOrFail((int) $id), $setuju, $catatan),
            default => abort(404),
        };

        $this->pesan = $setuju ? 'Persetujuan disimpan.' : 'Penolakan disimpan.';
        $this->batalTolak();
    }

    public function render(AntreanPersetujuan $antrean): View
    {
        $user = auth()->user();

        return view('livewire.izin.persetujuan', [
            'harian' => $antrean->harian($user),
            'jam' => $antrean->jam($user),
            'piket' => $antrean->piket($user),
            'riwayat' => PersetujuanIzin::query()->with('pengajuan.siswa')->where('user_id', $user->id)->latest('id')->limit(8)->get(),
        ]);
    }
}
