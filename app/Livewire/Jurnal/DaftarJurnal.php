<?php

namespace App\Livewire\Jurnal;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\Guru;
use App\Models\JurnalMengajar;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Services\PenugasanService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Jurnal mengajar untuk supervisi (K6): Kepala Sekolah, Super Admin, dan Waka Kurikulum melihat semua;
 * wali kelas melihat jurnal kelasnya.
 */
#[Layout('layouts.aplikasi')]
#[Title('Jurnal mengajar')]
class DaftarJurnal extends Component
{
    use WithPagination;

    public string $dari = '';

    public string $sampai = '';

    public ?int $guruId = null;

    public ?int $kelasId = null;

    public function mount(PenugasanService $penugasan): void
    {
        abort_unless($this->lingkup($penugasan) !== null, 403);

        $this->sampai = now()->toDateString();
        $this->dari = now()->subDays(6)->toDateString();
    }

    public function updated(string $nama): void
    {
        $this->resetPage();
    }

    /** @return list<int>|true|null true = semua kelas; daftar id = kelas tertentu; null = tidak berhak */
    private function lingkup(PenugasanService $penugasan): array|true|null
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        if ($user->hasAnyRole([Peran::SuperAdmin->value, Peran::KepalaSekolah->value])
            || ($user->can(Izin::LihatJurnalSemua->value) && $penugasan->adalahWakaBidang($user, 'Kurikulum'))) {
            return true;
        }

        if ($user->can(Izin::LihatJurnalKelas->value)) {
            $kelas = $penugasan->kelasWaliIds($user)->all();

            return $kelas === [] ? null : $kelas;
        }

        return null;
    }

    public function render(PenugasanService $penugasan): View
    {
        $lingkup = $this->lingkup($penugasan);
        abort_if($lingkup === null, 403);

        $kueri = JurnalMengajar::query()
            ->with(['sesi.kelas', 'sesi.guruAktual', 'sesi.jadwal.mataPelajaran', 'sesi.jadwal.jamPelajaran'])
            ->whereHas('sesi', function ($q) use ($lingkup) {
                $q->when($this->dari !== '', fn ($w) => $w->whereDate('tanggal', '>=', $this->dari))
                    ->when($this->sampai !== '', fn ($w) => $w->whereDate('tanggal', '<=', $this->sampai))
                    ->when($this->guruId, fn ($w) => $w->where('guru_id_aktual', $this->guruId))
                    ->when($this->kelasId, fn ($w) => $w->where('kelas_id', $this->kelasId))
                    ->when(is_array($lingkup), fn ($w) => $w->whereIn('kelas_id', $lingkup));
            })
            ->latest('id');

        $kelasOpsi = Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)
            ->when(is_array($lingkup), fn ($q) => $q->whereIn('id', $lingkup))->orderBy('nama')->pluck('nama', 'id');

        return view('livewire.jurnal.daftar-jurnal', [
            'jurnal' => $kueri->paginate(15),
            'guruOpsi' => $lingkup === true ? Guru::query()->orderBy('nama')->pluck('nama', 'id') : collect(),
            'kelasOpsi' => $kelasOpsi,
            'semua' => $lingkup === true,
        ]);
    }
}
