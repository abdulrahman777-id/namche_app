<?php

namespace App\Livewire\Bk;

use App\Actions\Bk\PutuskanRujukanBk;
use App\Enums\StatusRujukanBk;
use App\Models\User;
use App\Services\Bk\LingkupRujukan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Rujukan masuk untuk Guru BK: terima (menjadi catatan BK berstatus terbuka) atau tolak dengan alasan. */
#[Layout('layouts.aplikasi')]
#[Title('Rujukan masuk')]
class RujukanMasuk extends Component
{
    #[Locked]
    public ?int $tolakId = null;

    public string $alasanTolak = '';

    public function mount(LingkupRujukan $lingkup): void
    {
        abort_unless($lingkup->penerima($this->pengguna()), 403);
    }

    public function terima(int $id, LingkupRujukan $lingkup, PutuskanRujukanBk $aksi): void
    {
        $rujukan = $lingkup->masuk($this->pengguna())->whereKey($id)->firstOrFail();
        $aksi->terima($this->pengguna(), $rujukan);
        session()->flash('status', 'Rujukan diterima dan dicatat sebagai kasus terbuka.');
    }

    public function mulaiTolak(int $id): void
    {
        $this->tolakId = $id;
        $this->alasanTolak = '';
        $this->resetErrorBag();
    }

    public function batalTolak(): void
    {
        $this->reset('tolakId', 'alasanTolak');
        $this->resetErrorBag();
    }

    public function tolak(LingkupRujukan $lingkup, PutuskanRujukanBk $aksi): void
    {
        abort_if($this->tolakId === null, 422);
        $rujukan = $lingkup->masuk($this->pengguna())->whereKey($this->tolakId)->firstOrFail();
        $aksi->tolak($this->pengguna(), $rujukan, $this->alasanTolak);

        $this->batalTolak();
        session()->flash('status', 'Rujukan ditolak; alasan terlihat oleh pengirim.');
    }

    public function render(LingkupRujukan $lingkup): View
    {
        $dasar = $lingkup->masuk($this->pengguna())->with(['siswa', 'kelas', 'pengirim']);

        return view('livewire.bk.rujukan-masuk', [
            'baru' => (clone $dasar)->where('status', StatusRujukanBk::Baru->value)->orderBy('id')->get(),
            'riwayat' => (clone $dasar)->where('status', '!=', StatusRujukanBk::Baru->value)->orderByDesc('diputuskan_pada')->limit(30)->get(),
        ]);
    }

    private function pengguna(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
