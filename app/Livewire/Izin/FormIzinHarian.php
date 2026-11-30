<?php

namespace App\Livewire\Izin;

use App\Actions\Izin\AjukanIzinHarian;
use App\Enums\Izin;
use App\Enums\JenisIzin;
use App\Models\Siswa;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Orang tua mengajukan izin harian untuk anaknya (FR-13). */
#[Layout('layouts.aplikasi')]
#[Title('Ajukan izin harian')]
class FormIzinHarian extends Component
{
    use WithFileUploads;

    /** Batas lampiran: tipe dan ukuran dibatasi (PRD FR-13). */
    public const MAKS_KB = 3072;

    /** Aturan lampiran: foto/PDF, tipe diperiksa dari ISI berkas, maksimal 3 MB. */
    public const ATURAN_LAMPIRAN = ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:3072'];

    #[Locked]
    public ?int $siswaId = null;

    public string $jenis = 'sakit';

    public string $tanggalMulai = '';

    public string $tanggalSelesai = '';

    public string $alasan = '';

    /** @var TemporaryUploadedFile|null */
    public $lampiran = null;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->can(Izin::AjukanIzinHarian->value), 403);

        $this->siswaId = $user->anak()->first()?->id;
        abort_if($this->siswaId === null, 403, 'Akun ini belum terhubung dengan data siswa.');

        $this->tanggalMulai = $this->tanggalSelesai = now()->toDateString();
    }

    public function updatedLampiran(): void
    {
        $this->validateOnly('lampiran', $this->aturanLampiran(), $this->pesan());
    }

    /** @return array<string, list<string>> */
    private function aturanLampiran(): array
    {
        return ['lampiran' => self::ATURAN_LAMPIRAN];
    }

    /** @return array<string, string> */
    private function pesan(): array
    {
        return [
            'lampiran.mimes' => 'Lampiran harus berupa foto JPG/PNG atau PDF.',
            'lampiran.max' => 'Ukuran lampiran maksimal 3 MB.',
            'lampiran.file' => 'Lampiran tidak valid.',
            'lampiran.uploaded' => 'Lampiran gagal diunggah; ukuran maksimal 3 MB.',
        ];
    }

    public function hapusLampiran(): void
    {
        $this->lampiran = null;
    }

    public function kirim(AjukanIzinHarian $aksi): mixed
    {
        $this->validate($this->aturanLampiran(), $this->pesan());

        $siswa = Siswa::query()->findOrFail($this->siswaId);
        $jenis = JenisIzin::tryFrom($this->jenis) ?? JenisIzin::Sakit;

        // Validasi aturan bisnis dahulu agar berkas tidak tersimpan bila pengajuan ditolak.
        $path = null;
        try {
            $path = $this->lampiran?->store('izin', 'local');
            $izin = $aksi->jalankan(auth()->user(), $siswa, $jenis, $this->tanggalMulai, $this->tanggalSelesai, $this->alasan, $path);
        } catch (\Throwable $e) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }

        session()->flash('status', 'Pengajuan izin terkirim dan menunggu persetujuan.');

        return $this->redirectRoute('izin.detail', $izin);
    }

    public function render(): View
    {
        return view('livewire.izin.form-izin-harian', [
            'siswa' => Siswa::query()->find($this->siswaId),
            'opsiJenis' => JenisIzin::opsiHarian(),
        ]);
    }
}
