<?php

namespace App\Filament\Resources\MataPelajarans\Pages;

use App\Filament\Resources\Impors\ImporResource;
use App\Filament\Resources\MataPelajarans\MataPelajaranResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageMataPelajarans extends ManageRecords
{
    protected static string $resource = MataPelajaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('template')->label('Unduh template Excel')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->url(route('template-mapel.unduh')),
            Action::make('impor')->label('Impor dari Excel')->icon(Heroicon::OutlinedArrowUpTray)->color('gray')
                ->url(ImporResource::getUrl()),
            CreateAction::make(),
        ];
    }
}
