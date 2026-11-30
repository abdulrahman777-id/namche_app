<?php

namespace App\Livewire\Bk;

use App\Models\CatatanBk;
use App\Models\User;
use App\Services\Bk\LingkupBk;
use App\Services\Bk\PolaKetidakhadiran;
use App\Services\PenugasanService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Daftar siswa dengan pola ketidakhadiran bermasalah pada kelas penugasan BK (FR-20). */
#[Layout('layouts.aplikasi')]
#[Title('Bimbingan konseling')]
class DaftarSiswaBk extends Component
{
    public string $kelasId = '';

    public bool $hanyaBermasalah = true;

    public function mount(LingkupBk $lingkup): void
    {
        abort_unless($lingkup->berhak($this->pengguna()), 403);
    }

    public function render(LingkupBk $lingkup, PolaKetidakhadiran $pola, PenugasanService $penugasan): View
    {
        $pengguna = $this->pengguna();
        abort_unless($lingkup->berhak($pengguna), 403);

        $kelasOpsi = $lingkup->kelasOpsi($pengguna);
        $kelasIds = $this->kelasId !== '' && $kelasOpsi->has((int) $this->kelasId) ? [(int) $this->kelasId] : $kelasOpsi->keys()->map(fn ($i) => (int) $i)->all();

        $jendela = $pola->jendelaHari();
        $sampai = now()->startOfDay();
        $siswa = $pola->untukKelas($kelasIds, $sampai->copy()->subDays($jendela - 1), $sampai);
        if ($this->hanyaBermasalah) {
            $siswa = $siswa->where('bermasalah', true)->values();
        }

        // Jumlah catatan yang boleh dilihat pengguna (milik sendiri bagi Guru BK; semua bagi Kepala Sekolah).
        $catatan = CatatanBk::query()->whereIn('siswa_id', $siswa->pluck('siswa_id'))
            ->when(! $lingkup->pembaca($pengguna), fn ($q) => $q->where('guru_bk_id', $penugasan->guruId($pengguna)))
            ->selectRaw('siswa_id, count(*) as jumlah')->groupBy('siswa_id')->pluck('jumlah', 'siswa_id');

        return view('livewire.bk.daftar-siswa-bk', [
            'siswa' => $siswa, 'catatan' => $catatan, 'kelasOpsi' => $kelasOpsi, 'jendela' => $jendela,
            'bacaSaja' => $lingkup->pembaca($pengguna),
        ]);
    }

    private function pengguna(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
