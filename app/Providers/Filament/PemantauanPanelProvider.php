<?php

namespace App\Providers\Filament;

use App\Filament\Pemantauan\Widgets\IzinGuruMendatang;
use App\Filament\Pemantauan\Widgets\JamKosongHariIni;
use App\Filament\Pemantauan\Widgets\RingkasanMengajarBulanIni;
use App\Filament\Widgets\GuruPiketHariIni;
use App\Filament\Widgets\KehadiranHariIni;
use App\Filament\Widgets\PengumumanTerbaru;
use App\Filament\Widgets\TrenKehadiran;
use App\Providers\Filament\Concerns\TemaPanelSekolah;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

/**
 * Panel desktop pemantauan untuk Kepala Sekolah dan Wakil Kepala Sekolah: kehadiran, supervisi mengajar, jam kosong.
 * Hanya membaca (kecuali penugasan guru pengganti bagi yang berwenang). Autentikasi dua langkah sama seperti panel admin.
 */
class PemantauanPanelProvider extends PanelProvider
{
    use TemaPanelSekolah;

    public function panel(Panel $panel): Panel
    {
        return $this->dasarPanel($panel)
            ->id('pemantauan')
            ->path('pemantauan')
            ->discoverPages(in: app_path('Filament/Pemantauan/Pages'), for: 'App\Filament\Pemantauan\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
                RingkasanMengajarBulanIni::class,
                KehadiranHariIni::class,
                JamKosongHariIni::class,
                IzinGuruMendatang::class,
                TrenKehadiran::class,
                GuruPiketHariIni::class,
                PengumumanTerbaru::class,
            ]);
    }
}
