<?php

namespace App\Livewire\Izin;

use App\Actions\Izin\AjukanIzinPerJam;
use App\Enums\Izin;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\PengajuanIzinJam;
use App\Models\Siswa;
use App\Models\User;
use App\Services\Izin\KelasSiswa;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Siswa mengajukan izin tidak mengikuti pelajaran untuk satu atau beberapa jam (FR-14). */
#[Layout('layouts.aplikasi')]
#[Title('Izin tidak mengikuti pelajaran')]
class FormIzinPerJam extends Component
{
    public string $tanggal = '';

    /** @var list<int|string> jadwal_pelajaran yang dipilih */
    public array $jadwal = [];

    public string $alasan = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->can(Izin::AjukanIzinPerJam->value) && $user->siswa, 403);

        $this->tanggal = now()->toDateString();
    }

    public function updatedTanggal(): void
    {
        $this->jadwal = [];
        $this->resetErrorBag();
    }

    private function siswaSaya(): Siswa
    {
        /** @var User $user */
        $user = auth()->user();

        return Siswa::query()->where('user_id', $user->id)->first() ?? abort(403);
    }

    public function kirim(AjukanIzinPerJam $aksi): mixed
    {
        $izin = $aksi->jalankan(auth()->user(), $this->siswaSaya(), $this->tanggal, array_map('intval', $this->jadwal), $this->alasan);

        session()->flash('status', 'Pengajuan terkirim. Guru pengajar dan guru piket akan memeriksanya.');

        return $this->redirectRoute('izin.detail', $izin);
    }

    /** @return Collection<int, JadwalPelajaran> */
    private function pelajaranPadaTanggal(KelasSiswa $kelasSiswa): Collection
    {
        try {
            $tanggal = Carbon::parse($this->tanggal);
        } catch (\Throwable) {
            return new Collection;
        }

        $kelasId = $kelasSiswa->kelasAktifId($this->siswaSaya());
        if ($kelasId === null) {
            return new Collection;
        }

        return JadwalPelajaran::query()
            ->with(['mataPelajaran', 'guru', 'jamPelajaran'])
            ->where('kelas_id', $kelasId)->where('hari', $tanggal->dayOfWeekIso)
            ->whereHas('jamPelajaran', fn ($q) => $q->where('jenis', JamPelajaran::PELAJARAN))
            ->get()
            ->sortBy(fn (JadwalPelajaran $j) => $j->jamPelajaran->urutan)
            ->values();
    }

    public function render(KelasSiswa $kelasSiswa): View
    {
        $pelajaran = $this->pelajaranPadaTanggal($kelasSiswa);

        $sudah = $pelajaran->isEmpty() ? collect() : PengajuanIzinJam::query()
            ->whereIn('jadwal_pelajaran_id', $pelajaran->pluck('id'))
            ->where('status', '!=', PengajuanIzinJam::DITOLAK)
            ->whereHas('pengajuan', fn ($q) => $q->where('siswa_id', $this->siswaSaya()->id)
                ->whereDate('tanggal_mulai', $this->tanggal)->whereIn('status', ['diajukan', 'disetujui']))
            ->pluck('jadwal_pelajaran_id');

        return view('livewire.izin.form-izin-per-jam', [
            'pelajaran' => $pelajaran,
            'sudah' => $sudah->all(),
            'maks' => now()->addDays(AjukanIzinPerJam::MAKS_HARI_KE_DEPAN)->toDateString(),
        ]);
    }
}
