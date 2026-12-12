<?php

namespace App\Services\Supervisi;

use App\Models\SesiPembelajaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Jadwal terhadap sesi terisi (FR-19). Kategori, berurutan menurut prioritas:
 *  - belum_diisi ("jam kosong"): sesi sudah lewat (jam selesai terlampaui) tetapi presensi dan kemajuan kelas belum
 *    tersimpan lengkap (guru dianggap tidak mengajar);
 *  - pengganti: diajar guru pengganti (terlepas dari ketepatan waktu pengisian);
 *  - terlambat: terisi setelah hari sesi;
 *  - tepat_waktu: terisi pada hari sesi.
 * Sesi yang belum berlangsung tidak termasuk dalam supervisi.
 */
class SupervisiSesi
{
    public const KATEGORI = [
        'belum_diisi' => 'Jam kosong',
        'pengganti' => 'Guru pengganti',
        'terlambat' => 'Terisi terlambat',
        'tepat_waktu' => 'Terisi tepat waktu',
    ];

    /**
     * @return Builder<SesiPembelajaran>
     */
    public function kueri(Carbon $dari, Carbon $sampai, ?int $guruId, ?int $kelasId, ?string $kategori): Builder
    {
        $kueri = SesiPembelajaran::query()
            ->from('sesi_pembelajaran as s')
            ->join('jadwal_pelajaran as j', 'j.id', '=', 's.jadwal_pelajaran_id')
            ->join('jam_pelajaran as jp', 'jp.id', '=', 'j.jam_pelajaran_id')
            ->whereDate('s.tanggal', '>=', $dari->toDateString())
            ->whereDate('s.tanggal', '<=', $sampai->toDateString())
            ->when($guruId, fn ($q) => $q->where('s.guru_id_aktual', $guruId))
            ->when($kelasId, fn ($q) => $q->where('s.kelas_id', $kelasId))
            // Sesi yang belum berlangsung bukan bahan supervisi.
            ->whereRaw('('.$this->kasus().") <> 'belum_berlangsung'");

        if ($kategori !== null && array_key_exists($kategori, self::KATEGORI)) {
            $kueri->whereRaw('('.$this->kasus().') = ?', [$kategori]);
        }

        return $kueri->select('s.*')->orderByDesc('s.tanggal')->orderBy('jp.urutan')->orderBy('s.kelas_id');
    }

    /**
     * Jumlah sesi per kategori pada filter yang sama (tanpa filter kategori).
     *
     * @return array<string, int>
     */
    public function hitung(Carbon $dari, Carbon $sampai, ?int $guruId, ?int $kelasId): array
    {
        $baris = $this->kueri($dari, $sampai, $guruId, $kelasId, null)
            ->reorder()->select(DB::raw('('.$this->kasus().') as kategori'), DB::raw('count(*) as jumlah'))
            ->groupBy('kategori')->pluck('jumlah', 'kategori');

        $hasil = [];
        foreach (array_keys(self::KATEGORI) as $k) {
            $hasil[$k] = (int) ($baris[$k] ?? 0);
        }

        return $hasil;
    }

    /** @return LengthAwarePaginator<int, SesiPembelajaran> */
    public function halaman(Carbon $dari, Carbon $sampai, ?int $guruId, ?int $kelasId, ?string $kategori, int $perHalaman = 20): LengthAwarePaginator
    {
        return $this->kueri($dari, $sampai, $guruId, $kelasId, $kategori)
            ->with(['kelas', 'guruAktual', 'jadwal.guru', 'jadwal.mataPelajaran', 'jadwal.jamPelajaran', 'jurnal'])
            ->paginate($perHalaman);
    }

    /** Kategori satu sesi (dipakai untuk label di tampilan). */
    public function kategoriSesi(SesiPembelajaran $sesi, ?Carbon $sekarang = null): string
    {
        $sekarang ??= now();
        $sesi->loadMissing('jadwal.jamPelajaran', 'jurnal');
        $berakhir = $sesi->tanggal->copy()->setTimeFromTimeString($sesi->jadwal->jamPelajaran->jam_selesai);

        if (! $sesi->terisiLengkap()) {
            return $berakhir->lte($sekarang) ? 'belum_diisi' : 'belum_berlangsung';
        }
        if ($sesi->adaGuruPengganti()) {
            return 'pengganti';
        }

        return $sesi->diisi_pada !== null && $sesi->diisi_pada->copy()->startOfDay()->gt($sesi->tanggal->copy()->startOfDay()) ? 'terlambat' : 'tepat_waktu';
    }

    /**
     * Ekspresi SQL kategori. Nilai waktu sekarang berasal dari aplikasi (bukan masukan pengguna) dan di-quote.
     */
    public function kasus(): string
    {
        $pdo = DB::connection()->getPdo();
        $hari = $pdo->quote(now()->toDateString());
        $jam = $pdo->quote(now()->format('H:i:s'));

        return "CASE
            WHEN s.status = 'belum' OR NOT EXISTS (SELECT 1 FROM jurnal_mengajar jm WHERE jm.sesi_id = s.id AND TRIM(COALESCE(jm.kemajuan_kelas, '')) <> '') THEN
                CASE WHEN DATE(s.tanggal) < {$hari} OR (DATE(s.tanggal) = {$hari} AND jp.jam_selesai <= {$jam}) THEN 'belum_diisi' ELSE 'belum_berlangsung' END
            WHEN s.guru_id_aktual <> j.guru_id THEN 'pengganti'
            WHEN s.diisi_pada IS NOT NULL AND DATE(s.diisi_pada) > DATE(s.tanggal) THEN 'terlambat'
            ELSE 'tepat_waktu' END";
    }
}
