<?php

namespace App\Services\Presensi;

use App\Enums\StatusPresensi;
use App\Models\Siswa;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Riwayat presensi satu siswa per bulan, dikelompokkan per tanggal (dilihat siswa dan orang tua). */
class RiwayatPresensiSiswa
{
    /**
     * @return array{hari: Collection<string, Collection<int, array{jam: int, mapel: string, status: StatusPresensi, keterangan: ?string}>>, ringkasan: array<string, int>, persenHadir: ?float}
     */
    public function bulan(Siswa $siswa, Carbon $bulan): array
    {
        $awal = $bulan->copy()->startOfMonth();
        $akhir = $bulan->copy()->endOfMonth();

        $baris = DB::table('presensi as p')
            ->join('sesi_pembelajaran as s', 's.id', '=', 'p.sesi_id')
            ->join('jadwal_pelajaran as j', 'j.id', '=', 's.jadwal_pelajaran_id')
            ->join('jam_pelajaran as jp', 'jp.id', '=', 'j.jam_pelajaran_id')
            ->join('mata_pelajaran as m', 'm.id', '=', 'j.mata_pelajaran_id')
            ->where('p.siswa_id', $siswa->id)
            ->whereDate('s.tanggal', '>=', $awal->toDateString())
            ->whereDate('s.tanggal', '<=', $akhir->toDateString())
            ->orderByDesc('s.tanggal')->orderBy('jp.urutan')
            ->get(['s.tanggal', 'jp.urutan as jam', 'm.nama as mapel', 'p.status', 'p.keterangan']);

        $ringkasan = array_fill_keys(array_map(fn (StatusPresensi $s) => $s->value, StatusPresensi::cases()), 0);
        $perHari = [];

        foreach ($baris as $b) {
            $status = StatusPresensi::from($b->status);
            $ringkasan[$status->value]++;
            $kunci = substr((string) $b->tanggal, 0, 10);
            $perHari[$kunci][] = [
                'jam' => (int) $b->jam, 'mapel' => (string) $b->mapel, 'status' => $status, 'keterangan' => $b->keterangan === null ? null : (string) $b->keterangan,
            ];
        }

        $hari = (new Collection($perHari))->map(fn (array $jam) => new Collection($jam));
        $total = array_sum($ringkasan);

        return [
            'hari' => $hari,
            'ringkasan' => $ringkasan,
            'persenHadir' => $total === 0 ? null : round(($ringkasan['hadir'] + $ringkasan['terlambat']) / $total * 100, 1),
        ];
    }
}
