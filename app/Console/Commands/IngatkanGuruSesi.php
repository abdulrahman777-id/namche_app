<?php

namespace App\Console\Commands;

use App\Services\Fonnte\PemberitahuanWaGuru;
use Illuminate\Console\Command;

/** Pengingat WhatsApp harian ke guru yang sesinya belum terisi lengkap, dan ringkasan jam kosong ke pimpinan. */
class IngatkanGuruSesi extends Command
{
    protected $signature = 'presensi:ingatkan {--ringkasan : kirim ringkasan jam kosong ke Kepala Sekolah dan Waka Kurikulum, bukan pengingat ke guru}';

    protected $description = 'Antrekan pengingat WhatsApp sesi belum terisi (ke guru) atau ringkasan jam kosong (ke pimpinan)';

    public function handle(PemberitahuanWaGuru $wa): int
    {
        if ($this->option('ringkasan')) {
            $this->info('Ringkasan jam kosong diantrekan ke '.$wa->ringkasanJamKosong().' penerima.');

            return self::SUCCESS;
        }

        $this->info('Pengingat diantrekan ke '.$wa->ingatkanSesiBelumTerisi().' guru.');

        return self::SUCCESS;
    }
}
