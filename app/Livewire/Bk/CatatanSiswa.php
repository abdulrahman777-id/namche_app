<?php

namespace App\Livewire\Bk;

use App\Actions\Audit\CatatAudit;
use App\Actions\Bk\HapusCatatanBk;
use App\Actions\Bk\SimpanCatatanBk;
use App\Actions\Bk\UbahStatusKasusBk;
use App\Enums\JenisCatatanBk;
use App\Enums\StatusKasusBk;
use App\Models\CatatanBk;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\User;
use App\Services\Bk\LingkupBk;
use App\Services\Bk\PolaKetidakhadiran;
use App\Services\PenugasanService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Catatan BK satu siswa: Guru BK menulis dan mengelola catatannya; Kepala Sekolah hanya membaca (dan tercatat di audit log). */
#[Layout('layouts.aplikasi')]
#[Title('Catatan BK')]
class CatatanSiswa extends Component
{
    #[Locked]
    public int $siswaId;

    #[Locked]
    public ?int $catatanId = null;

    public string $jenis = 'pribadi';

    public string $isi = '';

    public string $tindakLanjut = '';

    public string $tanggal = '';

    public string $status = 'terbuka';

    public string $tanggalTindakLanjut = '';

    public function mount(Siswa $siswa, LingkupBk $lingkup, CatatAudit $audit): void
    {
        $pengguna = $this->pengguna();
        abort_unless($lingkup->berhak($pengguna) && $lingkup->mencakupSiswa($pengguna, $siswa), 403);

        $this->siswaId = $siswa->id;
        $this->tanggal = now()->toDateString();

        if ($lingkup->pembaca($pengguna)) {
            $audit->jalankan('bk.lihat', $siswa, null, ['siswa_id' => $siswa->id]);
        }
    }

    public function ubah(int $id): void
    {
        $catatan = CatatanBk::query()->where('siswa_id', $this->siswaId)->findOrFail($id);
        $this->authorize('ubah', $catatan);

        $this->catatanId = $catatan->id;
        $this->jenis = $catatan->jenis->value;
        $this->isi = $catatan->isi;
        $this->tindakLanjut = (string) $catatan->tindak_lanjut;
        $this->tanggal = $catatan->tanggal->toDateString();
        $this->status = $catatan->status->value;
        $this->tanggalTindakLanjut = (string) $catatan->tanggal_tindak_lanjut?->toDateString();
        $this->resetErrorBag();
    }

    public function batal(): void
    {
        $this->reset('catatanId', 'isi', 'tindakLanjut', 'tanggalTindakLanjut');
        $this->jenis = 'pribadi';
        $this->status = 'terbuka';
        $this->tanggal = now()->toDateString();
        $this->resetErrorBag();
    }

    public function simpan(SimpanCatatanBk $aksi): void
    {
        $catatan = $this->catatanId ? CatatanBk::query()->where('siswa_id', $this->siswaId)->findOrFail($this->catatanId) : null;

        $aksi->jalankan($this->pengguna(), Siswa::query()->findOrFail($this->siswaId), [
            'jenis' => $this->jenis, 'isi' => $this->isi, 'tindak_lanjut' => $this->tindakLanjut, 'tanggal' => $this->tanggal,
            'status' => $this->status, 'tanggal_tindak_lanjut' => $this->tanggalTindakLanjut,
        ], $catatan);

        $this->batal();
        session()->flash('status', 'Catatan disimpan.');
    }

    public function ubahStatus(int $id, string $status, UbahStatusKasusBk $aksi): void
    {
        $baru = StatusKasusBk::tryFrom($status);
        abort_if($baru === null, 422);

        $aksi->jalankan($this->pengguna(), CatatanBk::query()->where('siswa_id', $this->siswaId)->findOrFail($id), $baru);
        session()->flash('status', 'Status kasus diperbarui.');
    }

    public function hapus(int $id, HapusCatatanBk $aksi): void
    {
        $aksi->jalankan($this->pengguna(), CatatanBk::query()->where('siswa_id', $this->siswaId)->findOrFail($id));
        $this->batal();
        session()->flash('status', 'Catatan dihapus.');
    }

    public function render(LingkupBk $lingkup, PolaKetidakhadiran $pola, PenugasanService $penugasan): View
    {
        $pengguna = $this->pengguna();
        $siswa = Siswa::query()->findOrFail($this->siswaId);
        abort_unless($lingkup->mencakupSiswa($pengguna, $siswa), 403);

        $sampai = now()->startOfDay();
        $jendela = $pola->jendelaHari();
        $kelasId = Rombel::query()->where('siswa_id', $siswa->id)->whereNull('tanggal_selesai')->value('kelas_id');
        $ringkasan = $kelasId === null ? null : $pola->untukKelas([(int) $kelasId], $sampai->copy()->subDays($jendela - 1), $sampai)->firstWhere('siswa_id', $siswa->id);

        $catatan = CatatanBk::query()->with('guruBk')->where('siswa_id', $siswa->id)
            ->when(! $lingkup->pembaca($pengguna), fn ($q) => $q->where('guru_bk_id', $penugasan->guruId($pengguna)))
            ->orderByDesc('tanggal')->orderByDesc('id')->get();

        return view('livewire.bk.catatan-siswa', [
            'siswa' => $siswa, 'ringkasan' => $ringkasan, 'catatan' => $catatan, 'jendela' => $jendela,
            'bisaMenulis' => $lingkup->penulis($pengguna), 'jenisOpsi' => JenisCatatanBk::cases(), 'statusOpsi' => StatusKasusBk::cases(),
        ]);
    }

    private function pengguna(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
