<?php

namespace App\Jobs;

use App\Enums\KejadianWa;
use App\Models\Pengumuman;
use App\Services\Fonnte\AntreanWa;
use App\Services\Pengumuman\AudiensPengumuman;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Memasukkan pesan WhatsApp pengumuman untuk setiap nomor orang tua terverifikasi pada sasaran.
 * Satu nomor hanya menerima satu pesan per pengumuman (kunci unik), walau punya beberapa anak.
 */
class AntreWaPengumumanJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public int $pengumumanId) {}

    public function handle(AudiensPengumuman $audiens, AntreanWa $antrean): void
    {
        $pengumuman = Pengumuman::query()->find($this->pengumumanId);
        if ($pengumuman === null || ! $pengumuman->kirim_wa) {
            return;
        }

        $data = ['judul' => $pengumuman->judul, 'isi' => $pengumuman->isi];
        $jumlah = 0;

        $audiens->siswa($pengumuman->sasaran, $pengumuman->tingkat, $pengumuman->kelas_id)->orderBy('id')
            ->chunkById(200, function ($siswa) use ($antrean, $data, $pengumuman, &$jumlah) {
                $peta = $antrean->nomorOrangTua($siswa->pluck('id')->map(fn ($i) => (int) $i)->all());
                foreach ($peta as $nomor) {
                    foreach ($nomor as $no) {
                        $jumlah += $antrean->antre(KejadianWa::Pengumuman, $no, $data, null, null, 'pengumuman:'.$pengumuman->id) !== null ? 1 : 0;
                    }
                }
            });

        $pengumuman->update(['wa_diantre' => $jumlah]);
    }
}
