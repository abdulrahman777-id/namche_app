<?php

namespace App\Livewire\Supervisi;

use App\Actions\Sesi\TugaskanGuruPengganti;
use App\Enums\Izin;
use App\Enums\Peran;
use App\Exceptions\BentrokJadwal;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\SesiPembelajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\PenugasanService;
use App\Services\Supervisi\SupervisiSesi;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Supervisi kehadiran guru mengajar (FR-19). Kepala Sekolah, Super Admin, dan Waka Kurikulum melihat seluruh kategori
 * dan jurnal terkait; TU dan Waka lain hanya melihat daftar sesi belum diisi untuk ditindaklanjuti.
 * Penugasan guru pengganti tersedia bagi yang berwenang (Waka Kurikulum, TU, Super Admin).
 */
#[Layout('layouts.aplikasi')]
#[Title('Supervisi mengajar')]
class KehadiranGuru extends Component
{
    use WithPagination;

    public string $dari = '';

    public string $sampai = '';

    public string $guruId = '';

    public string $kelasId = '';

    public string $kategori = '';

    #[Locked]
    public ?int $terbukaId = null;

    #[Locked]
    public ?int $penggantiSesiId = null;

    public string $penggantiGuruId = '';

    public ?string $pesan = null;

    public function mount(): void
    {
        abort_if($this->lingkup() === null, 403);

        $this->sampai = now()->toDateString();
        $this->dari = now()->subDays(6)->toDateString();
        if ($this->lingkup() === 'tindak_lanjut') {
            $this->kategori = 'belum_diisi';
        }
    }

    public function updated(string $nama): void
    {
        if (in_array($nama, ['dari', 'sampai', 'guruId', 'kelasId', 'kategori'], true)) {
            $this->resetPage();
            $this->terbukaId = $this->penggantiSesiId = null;
        }
    }

    /** @return 'penuh'|'tindak_lanjut'|null */
    private function lingkup(): ?string
    {
        $user = $this->pengguna();

        if ($user->hasAnyRole([Peran::SuperAdmin->value, Peran::KepalaSekolah->value])
            || ($user->can(Izin::LihatJurnalSemua->value) && app(PenugasanService::class)->adalahWakaBidang($user, 'Kurikulum'))) {
            return 'penuh';
        }

        return $user->can(Izin::LihatPresensiSemua->value) ? 'tindak_lanjut' : null;
    }

    public function bukaJurnal(int $sesiId): void
    {
        abort_unless($this->lingkup() === 'penuh', 403);
        $this->terbukaId = $this->terbukaId === $sesiId ? null : $sesiId;
    }

    public function mulaiPengganti(int $sesiId): void
    {
        $sesi = SesiPembelajaran::query()->findOrFail($sesiId);
        $this->authorize('tugaskanPengganti', $sesi);

        $this->penggantiSesiId = $sesiId;
        $this->penggantiGuruId = '';
        $this->pesan = null;
        $this->resetErrorBag();
    }

    public function batalPengganti(): void
    {
        $this->penggantiSesiId = null;
        $this->resetErrorBag();
    }

    public function simpanPengganti(TugaskanGuruPengganti $aksi): void
    {
        $this->validate(['penggantiGuruId' => ['required', 'integer', 'exists:guru,id']], [
            'penggantiGuruId.required' => 'Pilih guru pengganti.', 'penggantiGuruId.exists' => 'Guru tidak ditemukan.',
        ]);

        $sesi = SesiPembelajaran::query()->with('jadwal')->findOrFail($this->penggantiSesiId);

        try {
            $aksi->jalankan($sesi, Guru::query()->findOrFail((int) $this->penggantiGuruId), $this->pengguna());
        } catch (BentrokJadwal $e) {
            $this->addError('penggantiGuruId', $e->getMessage());

            return;
        }

        $this->pesan = 'Guru pengganti ditetapkan.';
        $this->penggantiSesiId = null;
    }

    public function render(SupervisiSesi $supervisi): View
    {
        $lingkup = $this->lingkup();
        abort_if($lingkup === null, 403);

        $dari = $this->tanggal($this->dari) ?? now()->subDays(6)->startOfDay();
        $sampai = $this->tanggal($this->sampai) ?? now()->startOfDay();
        $kategori = $lingkup === 'tindak_lanjut' ? 'belum_diisi' : ($this->kategori === '' ? null : $this->kategori);
        $guruId = $this->guruId === '' ? null : (int) $this->guruId;
        $kelasId = $this->kelasId === '' ? null : (int) $this->kelasId;

        $sesi = $supervisi->halaman($dari, $sampai, $guruId, $kelasId, $kategori);

        return view('livewire.supervisi.kehadiran-guru', [
            'lingkup' => $lingkup,
            'sesi' => $sesi,
            'kategoriSesi' => $sesi->getCollection()->mapWithKeys(fn (SesiPembelajaran $s) => [$s->id => $supervisi->kategoriSesi($s)]),
            'hitung' => $supervisi->hitung($dari, $sampai, $guruId, $kelasId),
            'kategoriOpsi' => SupervisiSesi::KATEGORI,
            'guruOpsi' => Guru::query()->orderBy('nama')->pluck('nama', 'id'),
            'kelasOpsi' => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->orderBy('nama')->pluck('nama', 'id'),
        ]);
    }

    private function tanggal(string $nilai): ?Carbon
    {
        try {
            return $nilai === '' ? null : Carbon::parse($nilai)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function pengguna(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
