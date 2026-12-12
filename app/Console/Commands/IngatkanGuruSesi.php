<?php

namespace App\Console\Commands;

use App\Services\Fonnte\PemberitahuanWaGuru;
use App\Services\Fonnte\PengaturanFonnte;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Pengingat WhatsApp ke guru yang sesinya belum terisi lengkap, dan ringkasan jam kosong ke pimpinan.
 *
 * Tanpa opsi, perintah langsung mengantre (dipakai manual). Dengan --otomatis (dipanggil penjadwal tiap beberapa menit)
 * tiap jenis pesan dikerjakan sekali per hari, pada pemeriksaan pertama sesudah jam yang diatur di Pengaturan WhatsApp.
 */
class IngatkanGuruSesi extends Command
{
    protected $signature = 'presensi:ingatkan
        {--ringkasan : kirim ringkasan jam kosong ke Kepala Sekolah dan Waka Kurikulum, bukan pengingat ke guru}
        {--otomatis : jalankan sesuai jam di pengaturan, paling banyak sekali per hari (untuk penjadwal)}';

    protected $description = 'Antrekan pengingat WhatsApp sesi belum terisi (ke guru) dan ringkasan jam kosong (ke pimpinan)';

    public function handle(PemberitahuanWaGuru $wa, PengaturanFonnte $pengaturan): int
    {
        if ($this->option('otomatis')) {
            $this->otomatis($wa, $pengaturan);

            return self::SUCCESS;
        }

        if ($this->option('ringkasan')) {
            $this->info('Ringkasan jam kosong diantrekan ke '.$wa->ringkasanJamKosong().' penerima.');

            return self::SUCCESS;
        }

        $this->info('Pengingat diantrekan ke '.$wa->ingatkanSesiBelumTerisi().' guru.');

        return self::SUCCESS;
    }

    private function otomatis(PemberitahuanWaGuru $wa, PengaturanFonnte $pengaturan): void
    {
        $hari = now()->toDateString();
        $sekarang = now()->format('H:i');
        $akhirHari = now()->endOfDay();

        if ($sekarang >= $pengaturan->jamPengingat() && Cache::add('presensi:pengingat:'.$hari, true, $akhirHari)) {
            $this->info('Pengingat diantrekan ke '.$wa->ingatkanSesiBelumTerisi().' guru.');
        }
        if ($sekarang >= $pengaturan->jamRingkasan() && Cache::add('presensi:ringkasan:'.$hari, true, $akhirHari)) {
            $this->info('Ringkasan jam kosong diantrekan ke '.$wa->ringkasanJamKosong().' penerima.');
        }
    }
}
