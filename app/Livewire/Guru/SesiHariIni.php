<?php

namespace App\Livewire\Guru;

use App\Actions\Sesi\BentukSesiHarian;
use App\Enums\Izin;
use App\Models\SesiPembelajaran;
use App\Services\PenugasanService;
use App\Services\Presensi\JendelaPengisian;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Daftar sesi mengajar guru: hari ini dan hari-hari yang masih dalam batas pengisian. */
#[Layout('layouts.aplikasi')]
#[Title('Sesi mengajar')]
class SesiHariIni extends Component
{
    public function render(PenugasanService $penugasan, JendelaPengisian $jendela, BentukSesiHarian $bentuk): View
    {
        $user = auth()->user();
        abort_unless($user && $user->can(Izin::IsiPresensiJurnal->value), 403);

        $guruId = $penugasan->guruId($user);
        abort_if($guruId === null, 403, 'Akun ini belum terhubung dengan data guru.');

        // Cadangan bila scheduler belum berjalan: bentuk sesi hari ini (idempoten dan ringan).
        $bentuk->jalankan(now());

        $mulai = now()->startOfDay()->subDays($jendela->batasHari());

        $sesi = SesiPembelajaran::query()
            ->with(['kelas', 'jadwal.mataPelajaran', 'jadwal.jamPelajaran', 'jurnal'])
            ->where('guru_id_aktual', $guruId)
            ->whereDate('tanggal', '>=', $mulai->toDateString())
            ->whereDate('tanggal', '<=', now()->toDateString())
            ->get()
            ->sortBy([['tanggal', 'desc'], fn ($a, $b) => $a->jadwal->jamPelajaran->urutan <=> $b->jadwal->jamPelajaran->urutan]);

        return view('livewire.guru.sesi-hari-ini', [
            'perTanggal' => $sesi->groupBy(fn (SesiPembelajaran $s) => $s->tanggal->toDateString()),
            'hariIni' => now()->toDateString(),
        ]);
    }
}
