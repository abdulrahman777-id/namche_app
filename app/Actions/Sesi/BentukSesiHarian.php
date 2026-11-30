<?php

namespace App\Actions\Sesi;

use App\Models\HariLibur;
use App\Models\JadwalPelajaran;
use App\Models\SesiPembelajaran;
use App\Models\TahunAjaran;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Menjabarkan jadwal pelajaran menjadi sesi pada satu tanggal (FR-09). Idempoten. */
class BentukSesiHarian
{
    /** @return int jumlah sesi baru yang dibuat */
    public function jalankan(CarbonInterface|string $tanggal): int
    {
        $tanggal = Carbon::parse($tanggal)->startOfDay();
        $ta = TahunAjaran::aktif();

        if (! $ta || $tanggal->lt($ta->tanggal_mulai->copy()->startOfDay()) || $tanggal->gt($ta->tanggal_selesai->copy()->startOfDay())) {
            return 0; // di luar tahun ajaran aktif
        }

        if (HariLibur::query()->whereDate('tanggal', $tanggal->toDateString())->exists()) {
            return 0; // hari libur tidak membentuk sesi
        }

        $sudah = SesiPembelajaran::query()->whereDate('tanggal', $tanggal->toDateString())->pluck('jadwal_pelajaran_id')->all();

        $jadwal = JadwalPelajaran::query()
            ->where('hari', $tanggal->dayOfWeekIso)
            ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $ta->id))
            ->when($sudah !== [], fn ($q) => $q->whereNotIn('id', $sudah))
            ->get(['id', 'kelas_id', 'guru_id']);

        $sekarang = now();
        $baris = $jadwal->map(fn (JadwalPelajaran $j) => [
            'jadwal_pelajaran_id' => $j->id,
            'kelas_id' => $j->kelas_id,
            'tanggal' => $tanggal->toDateString(),
            'guru_id_aktual' => $j->guru_id,
            'status' => SesiPembelajaran::BELUM,
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ])->all();

        foreach (array_chunk($baris, 500) as $bagian) {
            SesiPembelajaran::query()->insert($bagian);
        }

        return count($baris);
    }
}
