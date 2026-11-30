<?php

namespace App\Services\Bk;

use App\Enums\StatusPresensi;
use App\Models\Rombel;
use App\Models\TahunAjaran;
use App\Services\PengaturanSekolah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pola ketidakhadiran siswa untuk Guru BK (FR-20). Siswa dianggap bermasalah bila alpa pada >= ambang hari
 * (pengaturan yang sama dengan dashboard) atau kehadiran fisiknya di bawah 80% pada jendela waktu.
 */
class PolaKetidakhadiran
{
    public const PERSEN_MINIMAL = 80.0;

    public function __construct(private PengaturanSekolah $pengaturan) {}

    public function jendelaHari(): int
    {
        return max(1, $this->pengaturan->angka('presensi.alpa_jendela_hari', 30));
    }

    /**
     * @param  list<int>|null  $kelasIds  null = semua kelas
     * @return Collection<int, array{siswa_id: int, nama: string, kelas: string, hari_alpa: int, jam_alpa: int, hari_berizin: int, total: int, persen: ?float, bermasalah: bool}>
     */
    public function untukKelas(?array $kelasIds, Carbon $dari, Carbon $sampai): Collection
    {
        $roster = Rombel::query()->with(['siswa', 'kelas'])->whereNull('tanggal_selesai')
            ->when($kelasIds !== null, fn ($q) => $q->whereIn('kelas_id', $kelasIds ?? []))
            ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', TahunAjaran::aktif()?->id))
            ->get();
        if ($roster->isEmpty()) {
            return new Collection;
        }

        $siswaIds = $roster->pluck('siswa_id')->map(fn ($i) => (int) $i)->all();
        $berizin = [StatusPresensi::Sakit->value, StatusPresensi::Izin->value, StatusPresensi::IzinTidakIkut->value];
        $hitung = [];

        foreach (array_chunk($siswaIds, 500) as $potongan) {
            $baris = DB::table('presensi as p')
                ->join('sesi_pembelajaran as s', 's.id', '=', 'p.sesi_id')
                ->whereIn('p.siswa_id', $potongan)
                ->whereDate('s.tanggal', '>=', $dari->toDateString())->whereDate('s.tanggal', '<=', $sampai->toDateString())
                ->groupBy('p.siswa_id', 'p.status')
                ->selectRaw('p.siswa_id, p.status, count(*) as jam, count(distinct s.tanggal) as hari')->get();
            foreach ($baris as $b) {
                $hitung[(int) $b->siswa_id][(string) $b->status] = ['jam' => (int) $b->jam, 'hari' => (int) $b->hari];
            }
        }

        $ambang = max(1, $this->pengaturan->angka('presensi.ambang_alpa', 3));

        return $roster->map(function (Rombel $r) use ($hitung, $berizin, $ambang) {
            $h = $hitung[$r->siswa_id] ?? [];
            $total = array_sum(array_column($h, 'jam'));
            $fisik = ($h['hadir']['jam'] ?? 0) + ($h['terlambat']['jam'] ?? 0);
            $persen = $total === 0 ? null : round($fisik / $total * 100, 1);
            $hariAlpa = $h['alpa']['hari'] ?? 0;

            return [
                'siswa_id' => (int) $r->siswa_id, 'nama' => (string) ($r->siswa->nama ?? '-'), 'kelas' => (string) ($r->kelas->nama ?? '-'),
                'hari_alpa' => $hariAlpa, 'jam_alpa' => $h['alpa']['jam'] ?? 0,
                // Hari berbeda dengan status berizin (tanpa menghitung ganda hari yang sama di status berbeda secara kasar).
                'hari_berizin' => max(array_map(fn ($s) => $h[$s]['hari'] ?? 0, $berizin)),
                'total' => $total, 'persen' => $persen,
                'bermasalah' => $hariAlpa >= $ambang || ($persen !== null && $persen < self::PERSEN_MINIMAL),
            ];
        })->sortBy([['bermasalah', 'desc'], ['hari_alpa', 'desc'], ['nama', 'asc']])->values();
    }
}
