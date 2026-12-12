<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\JadwalPikets\JadwalPiketResource;
use App\Services\Jadwal\GuruPiketService;
use Filament\Widgets\Widget;

/** Guru piket hari ini (jadwal tetap, atau pengganti bila ada penggantian pada tanggal ini). */
class GuruPiketHariIni extends Widget
{
    protected string $view = 'filament.widgets.guru-piket-hari-ini';

    protected int|string|array $columnSpan = 1;

    /** Dimuat bersama halaman (kueri ringan) agar tidak ada kotak kosong saat pertama dibuka. */
    protected static bool $isLazy = false;

    protected static ?int $sort = -5;

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $piket = app(GuruPiketService::class);

        return [
            'guru' => $piket->guruPada(now())->pluck('nama')->all(),
            'sumber' => $piket->sumber(now()),
            'urlAtur' => JadwalPiketResource::canAccess() ? JadwalPiketResource::getUrl() : null,
        ];
    }
}
