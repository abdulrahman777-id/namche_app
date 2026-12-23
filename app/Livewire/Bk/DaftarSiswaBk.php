<?php

namespace App\Livewire\Bk;

use App\Models\CatatanBk;
use App\Models\Rombel;
use App\Models\User;
use App\Services\Bk\KasusBk;
use App\Services\Bk\LingkupBk;
use App\Services\Bk\LingkupRujukan;
use App\Services\Bk\PolaKetidakhadiran;
use App\Services\PenugasanService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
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

    /** 'siswa' = pola ketidakhadiran; 'kasus' = kasus yang masih berjalan dan pengingat tindak lanjut. */
    public string $tampilan = 'siswa';

    public function mount(LingkupBk $lingkup): void
    {
        abort_unless($lingkup->berhak($this->pengguna()), 403);
    }

    public function render(LingkupBk $lingkup, PolaKetidakhadiran $pola, PenugasanService $penugasan, KasusBk $kasus, LingkupRujukan $rujukan): View
    {
        $pengguna = $this->pengguna();
        abort_unless($lingkup->berhak($pengguna), 403);

        $kelasOpsi = $lingkup->kelasOpsi($pengguna);
        $kelasIds = $this->kelasId !== '' && $kelasOpsi->has((int) $this->kelasId) ? [(int) $this->kelasId] : $kelasOpsi->keys()->map(fn ($i) => (int) $i)->all();

        $jumlahRujukanBaru = $rujukan->penerima($pengguna) ? $rujukan->jumlahBaru($pengguna) : null;

        if ($this->tampilan === 'kasus') {
            return $this->tampilKasus($kasus, $kelasOpsi, $kelasIds, $lingkup->pembaca($pengguna), $jumlahRujukanBaru);
        }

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
            'bacaSaja' => $lingkup->pembaca($pengguna), 'kasus' => collect(), 'siswaKelas' => collect(), 'jumlahRujukanBaru' => $jumlahRujukanBaru,
        ]);
    }

    /**
     * @param  Collection<int, string>  $kelasOpsi
     * @param  list<int>  $kelasIds
     */
    private function tampilKasus(KasusBk $kasus, Collection $kelasOpsi, array $kelasIds, bool $bacaSaja, ?int $jumlahRujukanBaru): View
    {
        $pengguna = $this->pengguna();
        $siswaKelas = Rombel::query()->whereNull('tanggal_selesai')->whereIn('kelas_id', $kelasIds)->pluck('kelas_id', 'siswa_id');

        $daftar = $kasus->berjalan($pengguna)->with('siswa')->whereIn('siswa_id', $siswaKelas->keys())
            ->orderByRaw('case when tanggal_tindak_lanjut is null then 1 else 0 end')->orderBy('tanggal_tindak_lanjut')->orderBy('id')->get();

        return view('livewire.bk.daftar-siswa-bk', [
            'siswa' => collect(), 'catatan' => collect(), 'kelasOpsi' => $kelasOpsi, 'jendela' => 0, 'bacaSaja' => $bacaSaja,
            'kasus' => $daftar, 'siswaKelas' => $siswaKelas, 'jumlahRujukanBaru' => $jumlahRujukanBaru,
        ]);
    }

    private function pengguna(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
