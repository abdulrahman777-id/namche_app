<?php

namespace App\Filament\Resources\JamPelajarans\Pages;

use App\Filament\Resources\Impors\ImporResource;
use App\Filament\Resources\JamPelajarans\JamPelajaranResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageJamPelajarans extends ManageRecords
{
    protected static string $resource = JamPelajaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('template')->label('Unduh template Excel')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->url(route('template-jam.unduh')),
            Action::make('impor')->label('Impor dari Excel')->icon(Heroicon::OutlinedArrowUpTray)->color('gray')
                ->url(ImporResource::getUrl()),
            CreateAction::make(),
        ];
    }
}
