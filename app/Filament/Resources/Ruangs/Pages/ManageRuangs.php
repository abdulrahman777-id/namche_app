<?php

namespace App\Filament\Resources\Ruangs\Pages;

use App\Filament\Resources\Impors\ImporResource;
use App\Filament\Resources\Ruangs\RuangResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageRuangs extends ManageRecords
{
    protected static string $resource = RuangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('template')->label('Unduh template Excel')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->url(route('template-ruang.unduh')),
            Action::make('impor')->label('Impor dari Excel')->icon(Heroicon::OutlinedArrowUpTray)->color('gray')
                ->url(ImporResource::getUrl()),
            CreateAction::make(),
        ];
    }
}
