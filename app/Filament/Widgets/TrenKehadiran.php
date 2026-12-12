<?php

namespace App\Filament\Widgets;

use App\Enums\Izin;
use App\Filament\Widgets\Concerns\DataKelasAktif;
use App\Services\Dashboard\RekapKehadiran;
use App\Services\Modul\AksesModul;
use App\Services\Modul\RegistriModul;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;

/** Persentase kehadiran seluruh sekolah per hari selama 14 hari terakhir (hanya hari yang ada presensinya). */
class TrenKehadiran extends ChartWidget
{
    use DataKelasAktif;

    /** Dimuat bersama halaman (kueri ringan) agar tidak ada kotak kosong saat pertama dibuka. */
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return (bool) (auth()->user()?->can(Izin::DashboardSekolah->value) && app(AksesModul::class)->punyaSaya(RegistriModul::PRESENSI_JURNAL));
    }

    protected static ?int $sort = -7;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '260px';

    public function getHeading(): string|Htmlable|null
    {
        return 'Tren kehadiran 14 hari terakhir';
    }

    public function getDescription(): string|Htmlable|null
    {
        return 'Persentase hadir dan terlambat, seluruh kelas';
    }

    protected function getType(): string
    {
        return 'line';
    }

    /** @return array<string, mixed> */
    protected function getData(): array
    {
        $sampai = now()->startOfDay();
        $tren = app(RekapKehadiran::class)->tren($sampai->copy()->subDays(13), $sampai, $this->kelasAktifIds());

        return [
            'datasets' => [[
                'label' => 'Kehadiran (%)',
                'data' => $tren->pluck('persen')->all(),
                'borderColor' => '#1d819b',
                'backgroundColor' => 'rgba(29, 129, 155, 0.15)',
                'pointBackgroundColor' => '#176780',
                'fill' => true,
                'tension' => 0.35,
            ]],
            'labels' => $tren->map(fn ($t) => Carbon::parse($t['tanggal'])->format('d/m'))->all(),
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['min' => 0, 'max' => 100, 'ticks' => ['stepSize' => 25]]],
        ];
    }
}
