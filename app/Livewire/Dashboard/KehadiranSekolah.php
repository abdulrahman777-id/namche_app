<?php

namespace App\Livewire\Dashboard;

use App\Models\User;
use App\Services\Dashboard\DasborKehadiran;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Dashboard kehadiran siswa sesuai cakupan akun (FR-18). */
#[Layout('layouts.aplikasi')]
#[Title('Dashboard kehadiran')]
class KehadiranSekolah extends Component
{
    public string $periode = 'bulan';

    public string $dari = '';

    public string $sampai = '';

    public string $tahunAjaranId = '';

    public string $kelasId = '';

    public function mount(DasborKehadiran $dasbor): void
    {
        $this->dari = $this->sampai = now()->toDateString();

        abort_if($dasbor->ambil($this->pengguna(), ['periode' => 'hari']) === null, 403);
    }

    public function updatedTahunAjaranId(): void
    {
        $this->kelasId = '';
    }

    /** @return array<string, mixed> */
    private function filter(): array
    {
        return [
            'periode' => $this->periode, 'dari' => $this->dari, 'sampai' => $this->sampai,
            'tahun_ajaran_id' => $this->tahunAjaranId, 'kelas_id' => $this->kelasId,
        ];
    }

    public function render(DasborKehadiran $dasbor): View
    {
        $data = $dasbor->ambil($this->pengguna(), $this->filter());
        abort_if($data === null, 403);

        $parameter = array_filter([
            'periode' => $data['periode'], 'dari' => $data['dari']->toDateString(), 'sampai' => $data['sampai']->toDateString(),
            'tahun_ajaran_id' => $data['tahunAjaran']->id ?? null, 'kelas_id' => $data['kelasDipilih'],
        ], fn ($v) => $v !== null && $v !== '');

        return view('livewire.dashboard.kehadiran-sekolah', [
            'data' => $data,
            'periodeOpsi' => DasborKehadiran::PERIODE,
            'tahunOpsi' => $dasbor->daftarTahunAjaran(),
            'urlEkspor' => route('dashboard.ekspor', $parameter),
            'urlCetak' => route('dashboard.cetak', $parameter),
        ]);
    }

    private function pengguna(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
