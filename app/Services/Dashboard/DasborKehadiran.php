<?php

namespace App\Services\Dashboard;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\PengaturanSekolah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Menyusun seluruh data dashboard kehadiran (FR-18) untuk satu akun dan filter; dipakai halaman, ekspor, dan cetak. */
class DasborKehadiran
{
    public const PERIODE = ['hari' => 'Hari ini', 'minggu' => 'Minggu ini', 'bulan' => 'Bulan ini', 'tahun' => 'Tahun ajaran', 'kustom' => 'Rentang tanggal'];

    public const MAKS_HARI_KUSTOM = 366;

    public function __construct(private LingkupDashboard $lingkup, private RekapKehadiran $rekap, private PengaturanSekolah $pengaturan) {}

    /**
     * @param  array{periode?: ?string, dari?: ?string, sampai?: ?string, tahun_ajaran_id?: int|string|null, kelas_id?: int|string|null}  $filter
     * @return array<string, mixed>|null null bila akun tidak berhak melihat dashboard
     */
    public function ambil(User $user, array $filter): ?array
    {
        $lingkup = $this->lingkup->untuk($user);
        if ($lingkup === null) {
            return null;
        }

        $ta = $this->tahunAjaran($filter['tahun_ajaran_id'] ?? null);
        $kelasOpsi = Kelas::query()->where('tahun_ajaran_id', $ta?->id)
            ->when(! $lingkup['semua'], fn ($q) => $q->whereIn('id', $lingkup['kelasIds']))
            ->orderBy('tingkat')->orderBy('nama')->pluck('nama', 'id');

        $kelasId = isset($filter['kelas_id']) && $filter['kelas_id'] !== '' ? (int) $filter['kelas_id'] : null;
        $kelasIds = $kelasId !== null && $kelasOpsi->has($kelasId) ? [$kelasId] : $kelasOpsi->keys()->map(fn ($i) => (int) $i)->all();

        [$dari, $sampai, $periode, $galat] = $this->rentang($filter, $ta);

        $perKelas = $this->rekap->perKelas($dari, $sampai, $kelasIds);

        $ambang = max(1, $this->pengaturan->angka('presensi.ambang_alpa', 3));
        $jendela = max(1, $this->pengaturan->angka('presensi.alpa_jendela_hari', 30));
        $alpaSampai = now()->startOfDay();
        $alpaDari = $alpaSampai->copy()->subDays($jendela - 1);

        return [
            'dari' => $dari, 'sampai' => $sampai, 'periode' => $periode, 'galat' => $galat,
            'tahunAjaran' => $ta, 'kelasOpsi' => $kelasOpsi, 'kelasDipilih' => $kelasId !== null && $kelasOpsi->has($kelasId) ? $kelasId : null,
            'terbatas' => ! $lingkup['semua'],
            'perKelas' => $perKelas, 'perAngkatan' => $this->rekap->perAngkatan($perKelas), 'total' => $this->rekap->total($perKelas),
            'tren' => $this->rekap->tren($dari, $sampai, $kelasIds),
            'alpaBerulang' => $this->rekap->alpaBerulang($alpaDari, $alpaSampai, $kelasIds, $ambang),
            'ambang' => $ambang, 'jendela' => $jendela,
        ];
    }

    /** @return Collection<int, TahunAjaran> */
    public function daftarTahunAjaran(): Collection
    {
        return TahunAjaran::query()->orderByDesc('tanggal_mulai')->get();
    }

    private function tahunAjaran(int|string|null $id): ?TahunAjaran
    {
        $dipilih = $id !== null && $id !== '' ? TahunAjaran::query()->find((int) $id) : null;

        return $dipilih ?? TahunAjaran::aktif();
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array{0: Carbon, 1: Carbon, 2: string, 3: ?string}
     */
    private function rentang(array $filter, ?TahunAjaran $ta): array
    {
        $hariIni = now()->startOfDay();
        $periode = (string) ($filter['periode'] ?? 'bulan');
        if (! array_key_exists($periode, self::PERIODE)) {
            $periode = 'bulan';
        }

        switch ($periode) {
            case 'hari':
                return [$hariIni, $hariIni->copy(), 'hari', null];
            case 'minggu':
                return [$hariIni->copy()->startOfWeek(), $hariIni->copy(), 'minggu', null];
            case 'tahun':
                if ($ta) {
                    $akhir = $ta->tanggal_selesai->copy()->startOfDay();

                    return [$ta->tanggal_mulai->copy()->startOfDay(), $akhir->gt($hariIni) ? $hariIni->copy() : $akhir, 'tahun', null];
                }
                break;
            case 'kustom':
                try {
                    $dari = Carbon::parse((string) ($filter['dari'] ?? ''))->startOfDay();
                    $sampai = Carbon::parse((string) ($filter['sampai'] ?? ''))->startOfDay();
                } catch (\Throwable) {
                    return [$hariIni->copy()->startOfMonth(), $hariIni->copy(), 'bulan', 'Tanggal tidak valid; menampilkan bulan ini.'];
                }
                if ($sampai->lt($dari)) {
                    return [$hariIni->copy()->startOfMonth(), $hariIni->copy(), 'bulan', 'Tanggal akhir tidak boleh sebelum tanggal mulai; menampilkan bulan ini.'];
                }
                if ($dari->diffInDays($sampai) + 1 > self::MAKS_HARI_KUSTOM) {
                    return [$hariIni->copy()->startOfMonth(), $hariIni->copy(), 'bulan', 'Rentang maksimal '.self::MAKS_HARI_KUSTOM.' hari; menampilkan bulan ini.'];
                }

                return [$dari, $sampai, 'kustom', null];
        }

        return [$hariIni->copy()->startOfMonth(), $hariIni->copy(), 'bulan', null];
    }
}
