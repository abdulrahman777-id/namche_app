<?php

namespace App\Services\Dashboard;

use App\Enums\StatusPresensi;
use App\Models\Kelas;
use App\Models\Rombel;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Agregasi kehadiran (FR-18). Semua kueri hanya menyentuh sesi dalam rentang tanggal dan kelas terpilih
 * (indeks sesi(kelas_id, tanggal) dan presensi(sesi_id)) lalu mengelompokkan di basis data.
 * Persentase kehadiran = (hadir + terlambat) dibagi seluruh baris presensi (per siswa per jam).
 */
class RekapKehadiran
{
    /**
     * @param  list<int>  $kelasIds
     * @return Collection<int, array{kelas_id: int, kelas: string, tingkat: int, hadir: int, terlambat: int, sakit: int, izin: int, izin_tidak_ikut: int, alpa: int, total: int, persen: ?float}>
     */
    public function perKelas(Carbon $dari, Carbon $sampai, array $kelasIds): Collection
    {
        if ($kelasIds === []) {
            return new Collection;
        }

        $hitung = $this->dasar($dari, $sampai, $kelasIds)
            ->groupBy('s.kelas_id', 'p.status')->selectRaw('s.kelas_id, p.status, count(*) as jumlah')->get();

        $perKelas = [];
        foreach ($hitung as $h) {
            $perKelas[(int) $h->kelas_id][(string) $h->status] = (int) $h->jumlah;
        }

        return Kelas::query()->whereIn('id', $kelasIds)->orderBy('tingkat')->orderBy('nama')->get()
            ->map(fn (Kelas $k) => ['kelas_id' => $k->id, 'kelas' => $k->nama, 'tingkat' => (int) $k->tingkat] + $this->baris($perKelas[$k->id] ?? []))
            ->values();
    }

    /**
     * @param  Collection<int, array{kelas_id: int, kelas: string, tingkat: int, hadir: int, terlambat: int, sakit: int, izin: int, izin_tidak_ikut: int, alpa: int, total: int, persen: ?float}>  $perKelas
     * @return Collection<int, array{tingkat: int, hadir: int, terlambat: int, sakit: int, izin: int, izin_tidak_ikut: int, alpa: int, total: int, persen: ?float}>
     */
    public function perAngkatan(Collection $perKelas): Collection
    {
        return $perKelas->groupBy('tingkat')->map(function (Collection $kelas, $tingkat) {
            $jumlah = [];
            foreach (StatusPresensi::cases() as $s) {
                $jumlah[$s->value] = (int) $kelas->sum($s->value);
            }

            return ['tingkat' => (int) $tingkat] + $this->baris($jumlah);
        })->sortKeys()->values();
    }

    /**
     * @param  Collection<int, array{kelas_id: int, kelas: string, tingkat: int, hadir: int, terlambat: int, sakit: int, izin: int, izin_tidak_ikut: int, alpa: int, total: int, persen: ?float}>  $perKelas
     * @return array{hadir: int, terlambat: int, sakit: int, izin: int, izin_tidak_ikut: int, alpa: int, total: int, persen: ?float}
     */
    public function total(Collection $perKelas): array
    {
        $jumlah = [];
        foreach (StatusPresensi::cases() as $s) {
            $jumlah[$s->value] = (int) $perKelas->sum($s->value);
        }

        return $this->baris($jumlah);
    }

    /**
     * Tren persentase kehadiran per hari, atau per minggu (awal Senin) bila rentang panjang.
     *
     * @param  list<int>  $kelasIds
     * @return Collection<int, array{label: string, tanggal: string, total: int, persen: ?float}>
     */
    public function tren(Carbon $dari, Carbon $sampai, array $kelasIds): Collection
    {
        if ($kelasIds === []) {
            return new Collection;
        }

        $baris = $this->dasar($dari, $sampai, $kelasIds)
            ->groupBy('s.tanggal', 'p.status')->selectRaw('s.tanggal, p.status, count(*) as jumlah')->orderBy('s.tanggal')->get();

        $mingguan = $dari->diffInDays($sampai) > 31;
        $ember = [];
        foreach ($baris as $b) {
            $tanggal = Carbon::parse((string) $b->tanggal)->startOfDay();
            $kunci = ($mingguan ? $tanggal->copy()->startOfWeek() : $tanggal)->toDateString();
            $ember[$kunci][(string) $b->status] = ($ember[$kunci][(string) $b->status] ?? 0) + (int) $b->jumlah;
        }
        ksort($ember);

        return (new Collection($ember))->map(function (array $jumlah, string $tanggal) use ($mingguan) {
            $baris = $this->baris($jumlah);

            return [
                'label' => ($mingguan ? 'Minggu ' : '').Carbon::parse($tanggal)->format('d-m'),
                'tanggal' => $tanggal, 'total' => $baris['total'], 'persen' => $baris['persen'],
            ];
        })->values();
    }

    /**
     * Siswa dengan alpa pada >= $ambang hari berbeda dalam rentang (FR-18).
     *
     * @param  list<int>  $kelasIds
     * @return Collection<int, array{siswa_id: int, nama: string, kelas: string, hari: int, jam: int}>
     */
    public function alpaBerulang(Carbon $dari, Carbon $sampai, array $kelasIds, int $ambang): Collection
    {
        if ($kelasIds === []) {
            return new Collection;
        }

        $baris = $this->dasar($dari, $sampai, $kelasIds)->where('p.status', StatusPresensi::Alpa->value)
            ->groupBy('p.siswa_id')
            ->havingRaw('count(distinct s.tanggal) >= ?', [max(1, $ambang)])
            ->selectRaw('p.siswa_id, count(distinct s.tanggal) as hari, count(*) as jam')
            ->orderByDesc('hari')->orderByDesc('jam')->limit(200)->get();

        if ($baris->isEmpty()) {
            return new Collection;
        }

        $nama = DB::table('siswa')->whereIn('id', $baris->pluck('siswa_id'))->pluck('nama', 'id');
        $kelas = Rombel::query()->with('kelas')->whereIn('siswa_id', $baris->pluck('siswa_id'))->whereNull('tanggal_selesai')->get()
            ->mapWithKeys(fn (Rombel $r) => [$r->siswa_id => $r->kelas->nama ?? '-']);

        return $baris->map(fn ($b) => [
            'siswa_id' => (int) $b->siswa_id, 'nama' => (string) ($nama[$b->siswa_id] ?? '-'),
            'kelas' => (string) ($kelas[$b->siswa_id] ?? '-'), 'hari' => (int) $b->hari, 'jam' => (int) $b->jam,
        ])->values();
    }

    /** @param  list<int>  $kelasIds */
    private function dasar(Carbon $dari, Carbon $sampai, array $kelasIds): Builder
    {
        return DB::table('presensi as p')
            ->join('sesi_pembelajaran as s', 's.id', '=', 'p.sesi_id')
            ->whereIn('s.kelas_id', $kelasIds)
            ->whereDate('s.tanggal', '>=', $dari->toDateString())
            ->whereDate('s.tanggal', '<=', $sampai->toDateString());
    }

    /**
     * @param  array<string, int>  $jumlah  status => jumlah
     * @return array{hadir: int, terlambat: int, sakit: int, izin: int, izin_tidak_ikut: int, alpa: int, total: int, persen: ?float}
     */
    private function baris(array $jumlah): array
    {
        $baris = [];
        foreach (StatusPresensi::cases() as $s) {
            $baris[$s->value] = (int) ($jumlah[$s->value] ?? 0);
        }
        $total = array_sum($baris);

        return $baris + ['total' => $total, 'persen' => $total === 0 ? null : round(($baris['hadir'] + $baris['terlambat']) / $total * 100, 1)];
    }
}
