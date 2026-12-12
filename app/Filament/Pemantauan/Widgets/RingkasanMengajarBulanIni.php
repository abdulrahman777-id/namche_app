<?php

namespace App\Filament\Pemantauan\Widgets;

use App\Filament\Pemantauan\Pages\RekapGuruHalaman;
use App\Models\User;
use App\Services\Modul\AksesModul;
use App\Services\Modul\RegistriModul;
use App\Services\Supervisi\LingkupSupervisi;
use App\Services\Supervisi\RekapGuruMengajar;
use Filament\Widgets\Widget;

/** Angka mengajar bulan ini: sesi terjadwal, guru mengajar, digantikan, dan jam kosong. Hanya cakupan penuh. */
class RingkasanMengajarBulanIni extends Widget
{
    protected string $view = 'filament.pemantauan.widgets.ringkasan-mengajar';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    protected static ?int $sort = -10;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && app(AksesModul::class)->punya($user, RegistriModul::PRESENSI_JURNAL)
            && app(LingkupSupervisi::class)->untuk($user) === LingkupSupervisi::PENUH;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $rekap = app(RekapGuruMengajar::class);
        $bulan = now();

        return [
            'nama' => auth()->user()?->name,
            'bulan' => $bulan->copy()->locale('id')->translatedFormat('F Y'),
            'total' => $rekap->total($rekap->bulan($bulan)),
            'url' => RekapGuruHalaman::getUrl(),
        ];
    }
}
