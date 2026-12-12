<?php

namespace App\Filament\Widgets;

use App\Enums\Izin;
use App\Models\Pengumuman;
use Filament\Widgets\Widget;

/** Empat pengumuman terakhir beserta sasarannya. */
class PengumumanTerbaru extends Widget
{
    protected string $view = 'filament.widgets.pengumuman-terbaru';

    protected int|string|array $columnSpan = 1;

    /** Dimuat bersama halaman (kueri ringan) agar tidak ada kotak kosong saat pertama dibuka. */
    protected static bool $isLazy = false;

    protected static ?int $sort = -4;

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return [
            'daftar' => Pengumuman::query()->latest()->limit(4)->get(),
            'urlKelola' => auth()->user()?->can(Izin::KelolaPengumuman->value) ? route('pengumuman.kelola') : null,
        ];
    }
}
