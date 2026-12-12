<?php

namespace App\Services\Supervisi;

use App\Models\Guru;
use App\Models\SesiPembelajaran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Rekap bulanan per guru terjadwal: berapa sesi terisi (tepat waktu atau terlambat), digantikan guru lain,
 * dan jam kosong (sesi lewat tanpa presensi dan kemajuan kelas tersimpan). Sesi tertutup izin disetujui tidak menjadi pembagi persen. Kategori mengikuti SupervisiSesi.
 */
class RekapGuruMengajar
{
    public function __construct(private SupervisiSesi $supervisi) {}

    /**
     * @return Collection<int, array{guru_id: int, nama: string, terjadwal: int, tepat_waktu: int, terlambat: int, pengganti: int, izin: int, jam_kosong: int, persen: int}>
     */
    public function bulan(Carbon $bulan, ?int $guruId = null): Collection
    {
        $awal = $bulan->copy()->startOfMonth();
        $akhir = $bulan->copy()->endOfMonth();
        $kasus = $this->supervisi->kasus();

        $baris = SesiPembelajaran::query()
            ->from('sesi_pembelajaran as s')
            ->join('jadwal_pelajaran as j', 'j.id', '=', 's.jadwal_pelajaran_id')
            ->join('jam_pelajaran as jp', 'jp.id', '=', 'j.jam_pelajaran_id')
            ->whereDate('s.tanggal', '>=', $awal->toDateString())
            ->whereDate('s.tanggal', '<=', $akhir->toDateString())
            ->when($guruId, fn ($q) => $q->where('j.guru_id', $guruId))
            ->whereRaw("({$kasus}) <> 'belum_berlangsung'")
            ->selectRaw("j.guru_id as guru_id, ({$kasus}) as kategori, count(*) as jumlah")
            ->groupBy('j.guru_id')->groupByRaw("({$kasus})")
            ->toBase()->get();

        $nama = Guru::query()->whereIn('id', $baris->pluck('guru_id')->unique())->pluck('nama', 'id');

        /** @var array<int, array{tepat_waktu: int, terlambat: int, pengganti: int, izin: int, jam_kosong: int}> $hitung */
        $hitung = [];
        foreach ($baris as $b) {
            $id = (int) $b->guru_id;
            $hitung[$id] ??= ['tepat_waktu' => 0, 'terlambat' => 0, 'pengganti' => 0, 'izin' => 0, 'jam_kosong' => 0];
            $jumlah = (int) $b->jumlah;
            match ((string) $b->kategori) {
                'tepat_waktu' => $hitung[$id]['tepat_waktu'] += $jumlah,
                'terlambat' => $hitung[$id]['terlambat'] += $jumlah,
                'pengganti' => $hitung[$id]['pengganti'] += $jumlah,
                'izin' => $hitung[$id]['izin'] += $jumlah,
                default => $hitung[$id]['jam_kosong'] += $jumlah, // belum_diisi
            };
        }

        $hasil = [];
        foreach ($hitung as $id => $h) {
            $terjadwal = $h['tepat_waktu'] + $h['terlambat'] + $h['pengganti'] + $h['izin'] + $h['jam_kosong'];
            $wajib = $terjadwal - $h['izin']; // sesi berizin tidak menjadi pembagi
            $hasil[] = [
                'guru_id' => $id,
                'nama' => (string) ($nama[$id] ?? '—'),
                'terjadwal' => $terjadwal,
                'tepat_waktu' => $h['tepat_waktu'],
                'terlambat' => $h['terlambat'],
                'pengganti' => $h['pengganti'],
                'izin' => $h['izin'],
                'jam_kosong' => $h['jam_kosong'],
                'persen' => $wajib > 0 ? (int) round(($h['tepat_waktu'] + $h['terlambat']) / $wajib * 100) : 0,
            ];
        }

        usort($hasil, fn (array $a, array $b) => [$b['jam_kosong'], $a['nama']] <=> [$a['jam_kosong'], $b['nama']]);

        return collect($hasil);
    }

    /**
     * @param  Collection<int, array{guru_id: int, nama: string, terjadwal: int, tepat_waktu: int, terlambat: int, pengganti: int, izin: int, jam_kosong: int, persen: int}>  $rekap
     * @return array{terjadwal: int, mengajar: int, pengganti: int, izin: int, jam_kosong: int, persen: int}
     */
    public function total(Collection $rekap): array
    {
        $terjadwal = (int) $rekap->sum('terjadwal');
        $mengajar = (int) $rekap->sum('tepat_waktu') + (int) $rekap->sum('terlambat');
        $izin = (int) $rekap->sum('izin');
        $wajib = $terjadwal - $izin;

        return [
            'terjadwal' => $terjadwal,
            'mengajar' => $mengajar,
            'pengganti' => (int) $rekap->sum('pengganti'),
            'izin' => $izin,
            'jam_kosong' => (int) $rekap->sum('jam_kosong'),
            'persen' => $wajib > 0 ? (int) round($mengajar / $wajib * 100) : 0,
        ];
    }
}
