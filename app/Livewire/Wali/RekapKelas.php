<?php

namespace App\Livewire\Wali;

use App\Actions\Presensi\KoreksiPresensi;
use App\Enums\Izin;
use App\Enums\Peran;
use App\Enums\StatusPresensi;
use App\Models\Kelas;
use App\Models\Presensi;
use App\Models\SesiPembelajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\PenugasanService;
use App\Services\Presensi\RosterSesi;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Rekap harian wali kelas (FR-12): semua jam pada satu tanggal dalam satu tampilan per siswa,
 * dengan koreksi presensi yang dicatat di audit log.
 */
#[Layout('layouts.aplikasi')]
#[Title('Rekap kelas')]
class RekapKelas extends Component
{
    public ?int $kelasId = null;

    public string $tanggal = '';

    #[Locked]
    public ?int $koreksiSesiId = null;

    #[Locked]
    public ?int $koreksiSiswaId = null;

    public string $koreksiStatus = 'hadir';

    public string $koreksiKeterangan = '';

    public string $koreksiAlasan = '';

    public ?string $pesan = null;

    public function mount(PenugasanService $penugasan): void
    {
        $user = auth()->user();
        abort_unless($user && $user->can(Izin::KoreksiPresensi->value), 403);

        $this->tanggal = now()->toDateString();
        $this->kelasId = $this->kelasDiizinkan($penugasan)->keys()->first();

        abort_if($this->kelasId === null, 403, 'Anda belum ditugaskan sebagai wali kelas.');
    }

    /** @return Collection<int, string> id kelas => nama */
    private function kelasDiizinkan(PenugasanService $penugasan): Collection
    {
        $user = auth()->user();
        $kueri = Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->orderBy('nama');

        if (! $user->hasRole(Peran::SuperAdmin->value)) {
            $kueri->whereIn('id', $penugasan->kelasWaliIds($user)->all());
        }

        return $kueri->pluck('nama', 'id');
    }

    public function updatedKelasId(): void
    {
        $this->batalKoreksi();
    }

    public function updatedTanggal(): void
    {
        $this->batalKoreksi();
    }

    public function mulaiKoreksi(int $sesiId, int $siswaId): void
    {
        $sesi = SesiPembelajaran::query()->where('kelas_id', $this->kelasId)->findOrFail($sesiId);
        $this->authorize('koreksi', $sesi);

        $ada = Presensi::query()->where('sesi_id', $sesiId)->where('siswa_id', $siswaId)->first();
        $this->koreksiSesiId = $sesiId;
        $this->koreksiSiswaId = $siswaId;
        $this->koreksiStatus = ($ada?->status ?? StatusPresensi::Hadir)->value;
        $this->koreksiKeterangan = (string) $ada?->keterangan;
        $this->koreksiAlasan = '';
        $this->pesan = null;
        $this->resetErrorBag();
    }

    public function batalKoreksi(): void
    {
        $this->koreksiSesiId = $this->koreksiSiswaId = null;
        $this->koreksiAlasan = $this->koreksiKeterangan = '';
        $this->resetErrorBag();
    }

    public function simpanKoreksi(KoreksiPresensi $aksi): void
    {
        $sesi = SesiPembelajaran::query()->where('kelas_id', $this->kelasId)->findOrFail($this->koreksiSesiId);
        $siswa = Siswa::query()->findOrFail($this->koreksiSiswaId);
        $status = StatusPresensi::tryFrom($this->koreksiStatus) ?? StatusPresensi::Hadir;

        $hasil = $aksi->jalankan($sesi, $siswa, $status, $this->koreksiAlasan, auth()->user(), $this->koreksiKeterangan);

        $this->pesan = $hasil ? "Presensi {$siswa->nama} dikoreksi dan dicatat di audit log." : 'Tidak ada perubahan.';
        $this->batalKoreksi();
    }

    public function render(PenugasanService $penugasan, RosterSesi $roster): View
    {
        $kelasOpsi = $this->kelasDiizinkan($penugasan);
        abort_unless($this->kelasId && $kelasOpsi->has($this->kelasId), 403);

        $sesi = SesiPembelajaran::query()
            ->with(['jadwal.mataPelajaran', 'jadwal.jamPelajaran', 'guruAktual', 'jurnal'])
            ->where('kelas_id', $this->kelasId)
            ->whereDate('tanggal', $this->tanggal)
            ->get()
            ->sortBy(fn ($s) => $s->jadwal->jamPelajaran->urutan)
            ->values();

        $siswa = $roster->siswaKelas($this->kelasId, $this->tanggal);

        $presensi = Presensi::query()->whereIn('sesi_id', $sesi->pluck('id'))->get()
            ->groupBy('siswa_id')->map(fn ($baris) => $baris->keyBy('sesi_id'));

        $ringkas = $siswa->mapWithKeys(function (Siswa $s) use ($presensi, $sesi) {
            $baris = $presensi->get($s->id, collect());
            $status = $sesi->map(fn ($x) => $baris->get($x->id)?->status);

            return [$s->id => [
                'alpa' => $status->filter(fn ($v) => $v === StatusPresensi::Alpa)->count(),
                'berizin' => $status->filter(fn ($v) => $v?->berizin())->count(),
                'terlambat' => $status->filter(fn ($v) => $v === StatusPresensi::Terlambat)->count(),
            ]];
        });

        return view('livewire.wali.rekap-kelas', [
            'kelasOpsi' => $kelasOpsi,
            'sesi' => $sesi,
            'siswa' => $siswa,
            'presensi' => $presensi,
            'ringkas' => $ringkas,
            'opsi' => StatusPresensi::opsi(),
            'koreksiSiswa' => $this->koreksiSiswaId ? $siswa->firstWhere('id', $this->koreksiSiswaId) : null,
            'koreksiSesi' => $this->koreksiSesiId ? $sesi->firstWhere('id', $this->koreksiSesiId) : null,
        ]);
    }
}
