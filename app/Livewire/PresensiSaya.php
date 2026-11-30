<?php

namespace App\Livewire;

use App\Enums\Izin;
use App\Models\Siswa;
use App\Models\User;
use App\Services\Presensi\RiwayatPresensiSiswa;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Siswa melihat presensinya sendiri dan orang tua melihat presensi anaknya, per bulan (hanya baca). */
#[Layout('layouts.aplikasi')]
#[Title('Presensi')]
class PresensiSaya extends Component
{
    public ?int $siswaId = null;

    /** Format Y-m. */
    public string $bulan = '';

    public function mount(): void
    {
        $this->bulan = now()->format('Y-m');
        $this->siswaId = $this->daftarSiswa()->first()?->id;

        abort_if($this->siswaId === null, 403, 'Akun ini belum terhubung dengan data siswa.');
    }

    /** @return Collection<int, Siswa> */
    private function daftarSiswa(): Collection
    {
        /** @var User $user */
        $user = auth()->user();
        abort_unless($user->can(Izin::LihatPresensiTerbatas->value), 403);

        $anak = $user->anak();
        $sendiri = Siswa::query()->where('user_id', $user->id)->first();

        return new Collection($sendiri ? [$sendiri] : $anak->all());
    }

    public function geser(int $selisih): void
    {
        $baru = $this->tanggalBulan()->addMonthsNoOverflow($selisih);
        // Tidak melewati bulan berjalan.
        $this->bulan = $baru->gt(now()->startOfMonth()) ? now()->format('Y-m') : $baru->format('Y-m');
    }

    private function tanggalBulan(): Carbon
    {
        try {
            return preg_match('/^\d{4}-\d{2}$/', $this->bulan) === 1 ? Carbon::parse($this->bulan.'-01')->startOfMonth() : now()->startOfMonth();
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }

    public function render(RiwayatPresensiSiswa $riwayat): View
    {
        $siswa = $this->daftarSiswa();
        $dipilih = $siswa->firstWhere('id', $this->siswaId);
        abort_if($dipilih === null, 403);

        $bulan = $this->tanggalBulan();

        return view('livewire.presensi-saya', [
            'siswa' => $siswa,
            'dipilih' => $dipilih,
            'data' => $riwayat->bulan($dipilih, $bulan),
            'judulBulan' => $bulan->translatedFormat('F Y'),
            'bisaMaju' => $bulan->lt(now()->startOfMonth()),
        ]);
    }
}
