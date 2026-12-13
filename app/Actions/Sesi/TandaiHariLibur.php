<?php

namespace App\Actions\Sesi;

use App\Actions\Audit\CatatAudit;
use App\Models\HariLibur;
use App\Models\SesiPembelajaran;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TandaiHariLibur
{
    public function __construct(private CatatAudit $audit, private BentukSesiHarian $bentuk) {}

    /**
     * Tandai tanggal sebagai libur. Sesi pada tanggal itu yang belum diisi dihapus;
     * sesi yang sudah berisi presensi dipertahankan.
     *
     * @return int jumlah sesi kosong yang dihapus
     */
    public function jalankan(CarbonInterface|string $tanggal, ?string $keterangan = null): int
    {
        $tanggal = Carbon::parse($tanggal)->startOfDay();

        return DB::transaction(function () use ($tanggal, $keterangan) {
            $libur = HariLibur::query()->whereDate('tanggal', $tanggal->toDateString())->first() ?? new HariLibur(['tanggal' => $tanggal->toDateString()]);
            $libur->keterangan = $keterangan;
            $libur->save();

            $dihapus = SesiPembelajaran::query()
                ->whereDate('tanggal', $tanggal->toDateString())
                ->where('status', SesiPembelajaran::BELUM)
                ->whereDoesntHave('presensi')
                ->delete();

            $this->audit->jalankan('hari_libur.tandai', null, null, ['tanggal' => $tanggal->toDateString(), 'keterangan' => $keterangan, 'sesi_dihapus' => $dihapus]);

            return $dihapus;
        });
    }

    /** Hapus tanda libur; sesi untuk tanggal mendatang dibentuk ulang. @return int sesi yang dibentuk ulang */
    public function batalkan(HariLibur $libur): int
    {
        $tanggal = $libur->tanggal->copy();
        $libur->delete();
        $this->audit->jalankan('hari_libur.batal', null, null, ['tanggal' => $tanggal->toDateString()]);

        return $tanggal->gte(now()->startOfDay()) ? $this->bentuk->jalankan($tanggal) : 0;
    }
}
