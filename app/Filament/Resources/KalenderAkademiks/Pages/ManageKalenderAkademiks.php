<?php

namespace App\Filament\Resources\KalenderAkademiks\Pages;

use App\Filament\Resources\Impors\ImporResource;
use App\Filament\Resources\KalenderAkademiks\KalenderAkademikResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageKalenderAkademiks extends ManageRecords
{
    protected static string $resource = KalenderAkademikResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('template')->label('Unduh template Excel')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->url(route('template-kaldik.unduh')),
            Action::make('impor')->label('Impor dari Excel')->icon(Heroicon::OutlinedArrowUpTray)->color('gray')
                ->url(ImporResource::getUrl()),
            CreateAction::make()->after(fn ($record) => KalenderAkademikResource::sinkron($record)),
        ];
    }
}
