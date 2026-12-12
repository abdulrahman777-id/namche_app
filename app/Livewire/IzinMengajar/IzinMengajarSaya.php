<?php

namespace App\Livewire\IzinMengajar;

use App\Actions\IzinMengajar\AjukanIzinMengajar;
use App\Actions\IzinMengajar\BatalkanIzinMengajar;
use App\Enums\JenisIzinMengajar;
use App\Models\IzinMengajar;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Guru mengajukan izin tidak mengajar dan melihat statusnya (keputusan Kepala Sekolah). */
#[Layout('layouts.aplikasi')]
#[Title('Izin mengajar')]
class IzinMengajarSaya extends Component
{
    use WithFileUploads;

    /** Lampiran opsional (surat dokter, surat tugas): isi berkas diperiksa, maksimal 3 MB. */
    public const ATURAN_LAMPIRAN = ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:3072'];

    /** @var TemporaryUploadedFile|null */
    public $lampiran = null;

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

    /** @return array<string, string> */
    private function pesanLampiran(): array
    {
        return [
            'lampiran.mimes' => 'Lampiran harus berupa foto JPG/PNG atau PDF.',
            'lampiran.max' => 'Ukuran lampiran maksimal 3 MB.',
            'lampiran.file' => 'Lampiran tidak valid.',
            'lampiran.uploaded' => 'Lampiran gagal diunggah; ukuran maksimal 3 MB.',
        ];
    }

    public function updatedLampiran(): void
    {
        $this->validateOnly('lampiran', ['lampiran' => self::ATURAN_LAMPIRAN], $this->pesanLampiran());
    }

    public function hapusLampiran(): void
    {
        $this->lampiran = null;
        $this->resetErrorBag('lampiran');
    }

    public function ajukan(AjukanIzinMengajar $aksi): void
    {
        $this->pesan = null;
        $this->resetErrorBag();
        $this->validate(['lampiran' => self::ATURAN_LAMPIRAN], $this->pesanLampiran());

        // Aturan bisnis diperiksa dahulu oleh aksi; berkas yang sudah tersimpan dibuang bila pengajuan ditolak.
        $path = null;
        try {
            $path = $this->lampiran?->store('izin-mengajar', 'local');
            $aksi->jalankan($this->pengguna(), [
                'jenis' => $this->jenis, 'tanggal_mulai' => $this->tanggal_mulai, 'tanggal_selesai' => $this->tanggal_selesai,
                'jam_dari' => $this->jam_dari, 'jam_sampai' => $this->jam_sampai, 'alasan' => $this->alasan,
            ], $path);
        } catch (ValidationException $e) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            foreach ($e->errors() as $kolom => $pesan) {
                $this->addError($kolom, $pesan[0]);
            }

            return;
        } catch (\Throwable $e) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }

        $this->reset('alasan', 'jam_dari', 'jam_sampai', 'lampiran');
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
