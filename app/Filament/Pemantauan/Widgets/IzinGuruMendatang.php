<?php

namespace App\Filament\Pemantauan\Widgets;

use App\Enums\StatusIzin;
use App\Filament\Pemantauan\Pages\IzinMengajarHalaman;
use App\Models\IzinMengajar;
use App\Models\User;
use App\Services\IzinMengajar\PenyetujuIzinMengajar;
use Filament\Widgets\Widget;

/** Izin menunggu keputusan (untuk penyetuju) dan guru berizin dalam tujuh hari ke depan (untuk menyiapkan pengganti). */
class IzinGuruMendatang extends Widget
{
    protected string $view = 'filament.pemantauan.widgets.izin-guru-mendatang';

    protected int|string|array $columnSpan = 1;

    protected static bool $isLazy = false;

    protected static ?int $sort = -8;

    public static function canView(): bool
    {
        return IzinMengajarHalaman::canAccess();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $penyetuju = $user instanceof User && app(PenyetujuIzinMengajar::class)->boleh($user);
        $hariIni = now()->toDateString();

        return [
            'penyetuju' => $penyetuju,
            'menunggu' => $penyetuju ? IzinMengajar::query()->where('status', StatusIzin::Diajukan->value)->count() : 0,
            'berizin' => IzinMengajar::query()->with('guru')->where('status', StatusIzin::Disetujui->value)
                ->whereDate('tanggal_selesai', '>=', $hariIni)->whereDate('tanggal_mulai', '<=', now()->addDays(7)->toDateString())
                ->orderBy('tanggal_mulai')->limit(6)->get(),
            'url' => IzinMengajarHalaman::getUrl(),
        ];
    }
}
