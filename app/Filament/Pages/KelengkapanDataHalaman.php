<?php

namespace App\Filament\Pages;

use App\Enums\Izin;
use App\Services\DataInduk\PemeriksaKelengkapanData;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Laporan kelengkapan data master (hanya membaca): apa yang masih kurang sebelum aplikasi dipakai penuh. */
class KelengkapanDataHalaman extends Page
{
    protected string $view = 'filament.pages.kelengkapan-data';

    protected static ?string $slug = 'kelengkapan-data';

    protected static ?string $title = 'Kelengkapan data';

    protected static ?string $navigationLabel = 'Kelengkapan data';

    protected static string|\UnitEnum|null $navigationGroup = 'Data Induk';

    protected static ?int $navigationSort = 90;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(Izin::KelolaDataInduk->value) ?? false;
    }

    /** @return array{hasil: list<array<string, mixed>>, ringkasan: array{perlu: int, saran: int, baik: int}} */
    public function laporan(): array
    {
        $hasil = app(PemeriksaKelengkapanData::class)->periksa();

        return ['hasil' => $hasil, 'ringkasan' => PemeriksaKelengkapanData::ringkas($hasil)];
    }
}
