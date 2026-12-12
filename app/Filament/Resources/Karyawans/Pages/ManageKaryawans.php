<?php

namespace App\Filament\Resources\Karyawans\Pages;

use App\Filament\Resources\Impors\ImporResource;
use App\Filament\Resources\Karyawans\KaryawanResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageKaryawans extends ManageRecords
{
    protected static string $resource = KaryawanResource::class;

    /** Breadcrumb "Pengguna > Karyawan"; tanpa ini halaman Manage di dalam cluster berakhir kosong. */
    protected static ?string $breadcrumb = 'Karyawan';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('template')->label('Unduh template Excel')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->url(route('template-karyawan.unduh')),
            Action::make('impor')->label('Impor dari Excel')->icon(Heroicon::OutlinedArrowUpTray)->color('gray')
                ->url(ImporResource::getUrl()),
            CreateAction::make(),
        ];
    }
}
