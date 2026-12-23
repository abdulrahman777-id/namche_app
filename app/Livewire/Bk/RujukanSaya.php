<?php

namespace App\Livewire\Bk;

use App\Actions\Bk\AjukanRujukanBk;
use App\Actions\Bk\BatalkanRujukanBk;
use App\Enums\JenisCatatanBk;
use App\Models\Rombel;
use App\Models\RujukanBk;
use App\Models\Siswa;
use App\Models\User;
use App\Services\Bk\LingkupRujukan;
use App\Services\PenugasanService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Wali kelas atau guru pengajar merujuk siswa ke Guru BK dan memantau keputusannya. */
#[Layout('layouts.aplikasi')]
#[Title('Rujuk siswa ke BK')]
class RujukanSaya extends Component
{
    public string $kelasId = '';

    public string $siswaId = '';

    public string $jenis = 'belajar';

    public string $alasan = '';

    public function mount(LingkupRujukan $lingkup): void
    {
        abort_unless($lingkup->kelasPengirim($this->pengguna())->isNotEmpty(), 403);
    }

    public function updatedKelasId(): void
    {
        $this->siswaId = '';
    }

    public function kirim(AjukanRujukanBk $aksi): void
    {
        $this->resetErrorBag();
        $siswa = $this->siswaId === '' ? null : Siswa::query()->find((int) $this->siswaId);
        if ($siswa === null) {
            $this->addError('siswaId', 'Pilih siswa yang dirujuk.');

            return;
        }

        $aksi->jalankan($this->pengguna(), $siswa, ['jenis' => $this->jenis, 'alasan' => $this->alasan]);

        $this->reset('siswaId', 'alasan');
        $this->jenis = 'belajar';
        session()->flash('status', 'Rujukan terkirim ke Guru BK.');
    }

    public function batalkan(int $id, BatalkanRujukanBk $aksi): void
    {
        $aksi->jalankan($this->pengguna(), RujukanBk::query()->findOrFail($id));
        session()->flash('status', 'Rujukan ditarik.');
    }

    public function render(LingkupRujukan $lingkup, PenugasanService $penugasan): View
    {
        $pengguna = $this->pengguna();
        $kelasOpsi = $lingkup->kelasPengirim($pengguna);

        $siswaOpsi = collect();
        if ($this->kelasId !== '' && $kelasOpsi->has((int) $this->kelasId)) {
            $siswaOpsi = Siswa::query()
                ->whereIn('id', Rombel::query()->where('kelas_id', (int) $this->kelasId)->whereNull('tanggal_selesai')->select('siswa_id'))
                ->orderBy('nama')->pluck('nama', 'id');
        }

        $rujukan = RujukanBk::query()->with(['siswa', 'kelas'])->where('pengirim_guru_id', $penugasan->guruId($pengguna))
            ->orderByDesc('id')->limit(50)->get();

        return view('livewire.bk.rujukan-saya', ['kelasOpsi' => $kelasOpsi, 'siswaOpsi' => $siswaOpsi, 'rujukan' => $rujukan, 'jenisOpsi' => JenisCatatanBk::cases()]);
    }

    private function pengguna(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
