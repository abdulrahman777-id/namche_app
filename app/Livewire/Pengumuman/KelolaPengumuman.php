<?php

namespace App\Livewire\Pengumuman;

use App\Actions\Pengumuman\HapusPengumuman;
use App\Actions\Pengumuman\TerbitkanPengumuman;
use App\Enums\Izin;
use App\Enums\SasaranPengumuman;
use App\Models\Kelas;
use App\Models\Pengumuman;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Fonnte\PengaturanFonnte;
use App\Services\Pengumuman\AudiensPengumuman;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Admin/TU dan Waka menulis pengumuman dan memilih sasaran serta pengiriman WhatsApp (FR-22). */
#[Layout('layouts.aplikasi')]
#[Title('Kelola pengumuman')]
class KelolaPengumuman extends Component
{
    public string $judul = '';

    public string $isi = '';

    public string $sasaran = 'semua';

    public string $tingkat = '';

    public string $kelasId = '';

    public bool $kirimWa = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can(Izin::KelolaPengumuman->value), 403);
    }

    public function terbitkan(TerbitkanPengumuman $aksi): void
    {
        /** @var User $user */
        $user = auth()->user();

        $aksi->jalankan(
            $user, $this->judul, $this->isi, SasaranPengumuman::tryFrom($this->sasaran) ?? SasaranPengumuman::Semua,
            $this->tingkat === '' ? null : (int) $this->tingkat, $this->kelasId === '' ? null : (int) $this->kelasId, $this->kirimWa,
        );

        $this->reset('judul', 'isi', 'sasaran', 'tingkat', 'kelasId', 'kirimWa');
        session()->flash('status', 'Pengumuman diterbitkan.');
    }

    public function hapus(int $id, HapusPengumuman $aksi): void
    {
        /** @var User $user */
        $user = auth()->user();
        $aksi->jalankan($user, Pengumuman::query()->findOrFail($id));
        session()->flash('status', 'Pengumuman dihapus.');
    }

    public function render(AudiensPengumuman $audiens, PengaturanFonnte $fonnte): View
    {
        $sasaran = SasaranPengumuman::tryFrom($this->sasaran) ?? SasaranPengumuman::Semua;
        $nomor = $this->kirimWa
            ? $audiens->perkiraanNomorWa($sasaran, $this->tingkat === '' ? null : (int) $this->tingkat, $this->kelasId === '' ? null : (int) $this->kelasId)
            : 0;
        [$jedaMin, $jedaMaks] = $fonnte->jeda();

        return view('livewire.pengumuman.kelola-pengumuman', [
            'kelasOpsi' => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->orderBy('nama')->pluck('nama', 'id'),
            'daftar' => Pengumuman::query()->with('kelas')->latest('id')->limit(20)->get(),
            'perkiraanNomor' => $nomor,
            // Pesan dikirim berurutan dengan jeda acak; perkiraan memakai jeda rata-rata.
            'perkiraanJam' => round($nomor * (($jedaMin + $jedaMaks) / 2) / 3600, 1),
            'layananSiap' => $fonnte->siapKirim(),
            'maksIsiWa' => TerbitkanPengumuman::MAKS_ISI_WA,
        ]);
    }
}
