<?php

namespace App\Actions\Kalender;

use App\Actions\Sesi\TandaiHariLibur;
use App\Models\HariLibur;
use App\Models\KalenderAkademik;
use Illuminate\Support\Facades\DB;

/**
 * Menjabarkan entri kalender akademik (libur, atau kegiatan yang meniadakan KBM) menjadi baris hari_libur per hari.
 * Hari libur yang dibuat manual (tanpa kalender_id) atau milik entri lain tidak ditimpa.
 */
class SinkronkanKalender
{
    public function __construct(private TandaiHariLibur $tandai) {}

    /** @return int jumlah hari libur yang kini dikelola entri ini */
    public function terapkan(KalenderAkademik $kalender): int
    {
        return DB::transaction(function () use ($kalender) {
            $baru = $kalender->meniadakanKbm() ? $kalender->hariTerdampak() : [];

            foreach (HariLibur::query()->where('kalender_id', $kalender->id)->get() as $lama) {
                if (! in_array($lama->tanggal->toDateString(), $baru, true)) {
                    $this->tandai->batalkan($lama);
                }
            }

            $jumlah = 0;
            foreach ($baru as $tanggal) {
                $ada = HariLibur::query()->whereDate('tanggal', $tanggal)->first();
                if ($ada !== null && $ada->kalender_id !== $kalender->id) {
                    continue;
                }
                $this->tandai->jalankan($tanggal, $kalender->nama);
                HariLibur::query()->whereDate('tanggal', $tanggal)->update(['kalender_id' => $kalender->id]);
                $jumlah++;
            }

            return $jumlah;
        });
    }

    /** Hapus entri beserta hari liburnya; sesi hari mendatang dibentuk kembali. */
    public function hapus(KalenderAkademik $kalender): void
    {
        DB::transaction(function () use ($kalender) {
            foreach (HariLibur::query()->where('kalender_id', $kalender->id)->get() as $libur) {
                $this->tandai->batalkan($libur);
            }
            $kalender->delete();
        });
    }
}
