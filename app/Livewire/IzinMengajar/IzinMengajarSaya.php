<?php

namespace App\Livewire\IzinMengajar;

use App\Actions\IzinMengajar\AjukanIzinMengajar;
use App\Actions\IzinMengajar\BatalkanIzinMengajar;
use App\Enums\JenisIzinMengajar;
use App\Models\IzinMengajar;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Guru mengajukan izin tidak mengajar dan melihat statusnya (keputusan Kepala Sekolah). */
#[Layout('layouts.aplikasi')]
#[Title('Izin mengajar')]
class IzinMengajarSaya extends Component
{
    public string $jenis = 'sakit';

    public string $tanggal_mulai = '';

    public string $tanggal_selesai = '';

    public string $jam_dari = '';

    public string $jam_sampai = '';

    public string $alasan = '';

    public ?string $pesan = null;

    public function mount(): void
    {
        $user = $this->pengguna();
        abort_unless($user->can('ajukan', IzinMengajar::class), 403);

        $this->tanggal_mulai = $this->tanggal_selesai = now()->toDateString();
    }

    private function pengguna(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public function ajukan(AjukanIzinMengajar $aksi): void
    {
        $this->pesan = null;
        $this->resetErrorBag();

        try {
            $aksi->jalankan($this->pengguna(), [
                'jenis' => $this->jenis, 'tanggal_mulai' => $this->tanggal_mulai, 'tanggal_selesai' => $this->tanggal_selesai,
                'jam_dari' => $this->jam_dari, 'jam_sampai' => $this->jam_sampai, 'alasan' => $this->alasan,
            ]);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $kolom => $pesan) {
                $this->addError($kolom, $pesan[0]);
            }

            return;
        }

        $this->reset('alasan', 'jam_dari', 'jam_sampai');
        $this->pesan = 'Pengajuan terkirim. Menunggu keputusan Kepala Sekolah.';
    }

    public function batalkan(int $id, BatalkanIzinMengajar $aksi): void
    {
        $izin = IzinMengajar::query()->with('guru')->findOrFail($id);
        $aksi->jalankan($this->pengguna(), $izin);
        $this->pesan = 'Pengajuan dibatalkan.';
    }

    public function render(): View
    {
        $guruId = $this->pengguna()->guru()->value('id');

        return view('livewire.izin-mengajar.izin-mengajar-saya', [
            'daftar' => IzinMengajar::query()->with('guru')->where('guru_id', $guruId)->latest('id')->limit(30)->get(),
            'jenisOpsi' => JenisIzinMengajar::opsi(),
            'batasSesudah' => AjukanIzinMengajar::BATAS_HARI_SESUDAH,
        ]);
    }
}
