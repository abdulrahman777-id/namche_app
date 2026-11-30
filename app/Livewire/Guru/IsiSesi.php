<?php

namespace App\Livewire\Guru;

use App\Actions\Presensi\SimpanSesiGuru;
use App\Enums\StatusPresensi;
use App\Models\Presensi;
use App\Models\SesiPembelajaran;
use App\Services\Izin\IzinPresensiService;
use App\Services\Presensi\JendelaPengisian;
use App\Services\Presensi\RosterSesi;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Presensi dan jurnal satu sesi dalam satu layar (FR-10, FR-11): semua siswa hadir secara bawaan,
 * guru hanya mengubah yang berbeda. Target: selesai dalam 2 menit.
 */
#[Layout('layouts.aplikasi')]
#[Title('Presensi dan jurnal')]
class IsiSesi extends Component
{
    #[Locked]
    public int $sesiId;

    /** @var array<int|string, string> siswa_id => nilai StatusPresensi */
    public array $status = [];

    /** @var array<int|string, string> siswa_id => keterangan */
    public array $keterangan = [];

    public string $materi = '';

    public string $kegiatan = '';

    public string $kemajuan_kelas = '';

    public string $catatan = '';

    /** @var array<int|string, string> siswa_id => label izin (siswa yang terisi otomatis dari izin disetujui) */
    public array $dariIzin = [];

    public ?string $pesan = null;

    public function mount(SesiPembelajaran $sesi, RosterSesi $roster, IzinPresensiService $izin): void
    {
        $this->authorize('lihat', $sesi);
        $this->sesiId = $sesi->id;

        $ada = Presensi::query()->where('sesi_id', $sesi->id)->get()->keyBy('siswa_id');
        $daftar = $roster->siswa($sesi);
        $dariIzin = $izin->statusAwal($sesi, $daftar->pluck('id')->map(fn ($i) => (int) $i)->all());

        foreach ($daftar as $siswa) {
            // Siswa berizin yang belum punya presensi sudah terisi otomatis dari izin yang disetujui.
            $awal = $ada->has($siswa->id) ? $ada[$siswa->id]->status : ($dariIzin[$siswa->id]['status'] ?? StatusPresensi::Hadir);
            $this->status[$siswa->id] = $awal->value;
            $this->keterangan[$siswa->id] = (string) ($ada[$siswa->id]->keterangan ?? '');

            $izinId = $ada->has($siswa->id) ? $ada[$siswa->id]->dari_izin_id : ($dariIzin[$siswa->id]['izin_id'] ?? null);
            if ($izinId !== null) {
                $this->dariIzin[$siswa->id] = 'Izin disetujui';
            }
        }

        $jurnal = $sesi->jurnal;
        $this->materi = (string) $jurnal?->materi;
        $this->kegiatan = (string) $jurnal?->kegiatan;
        $this->kemajuan_kelas = (string) $jurnal?->kemajuan_kelas;
        $this->catatan = (string) $jurnal?->catatan;
    }

    public function semuaHadir(): void
    {
        foreach (array_keys($this->status) as $id) {
            if (isset($this->dariIzin[$id])) {
                continue; // siswa berizin tetap berstatus izin
            }
            $this->status[$id] = StatusPresensi::Hadir->value;
            $this->keterangan[$id] = '';
        }
    }

    public function simpan(SimpanSesiGuru $aksi): void
    {
        $this->kirim($aksi, selesai: false);
    }

    public function simpanDanSelesai(SimpanSesiGuru $aksi): void
    {
        $this->kirim($aksi, selesai: true);
    }

    private function kirim(SimpanSesiGuru $aksi, bool $selesai): void
    {
        $this->pesan = null;
        $this->resetErrorBag();

        $presensi = [];
        foreach ($this->status as $siswaId => $nilai) {
            $presensi[(int) $siswaId] = ['status' => $nilai, 'keterangan' => $this->keterangan[$siswaId] ?? null];
        }

        $aksi->jalankan($this->sesi(), auth()->user(), $presensi, [
            'materi' => $this->materi,
            'kegiatan' => $this->kegiatan,
            'kemajuan_kelas' => $this->kemajuan_kelas,
            'catatan' => $this->catatan,
        ], $selesai);

        $this->pesan = $selesai ? 'Sesi ditandai selesai.' : 'Presensi dan jurnal tersimpan.';
    }

    private function sesi(): SesiPembelajaran
    {
        return SesiPembelajaran::query()->findOrFail($this->sesiId);
    }

    public function render(RosterSesi $roster, JendelaPengisian $jendela): View
    {
        $sesi = $this->sesi()->load(['kelas', 'guruAktual', 'jadwal.mataPelajaran', 'jadwal.jamPelajaran', 'jadwal.guru']);
        $bolehIsi = Gate::allows('isi', $sesi) && $jendela->bisaDiisiGuru($sesi);

        $hitung = array_count_values($this->status);

        return view('livewire.guru.isi-sesi', [
            'sesi' => $sesi,
            'siswa' => $roster->siswa($sesi),
            'bolehIsi' => $bolehIsi,
            'alasanTutup' => Gate::allows('isi', $sesi) ? $jendela->alasanTertutup($sesi) : 'Anda tidak mengajar sesi ini; tampilan hanya-baca.',
            'opsi' => StatusPresensi::opsi(),
            'jumlahHadir' => ($hitung['hadir'] ?? 0) + ($hitung['terlambat'] ?? 0),
            'jumlahBerizin' => ($hitung['sakit'] ?? 0) + ($hitung['izin'] ?? 0) + ($hitung['izin_tidak_ikut'] ?? 0),
            'jumlahAlpa' => $hitung['alpa'] ?? 0,
        ]);
    }
}
