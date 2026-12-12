<?php

namespace App\Filament\Resources\TahunAjarans\Pages;

use App\Filament\Resources\TahunAjarans\TahunAjaranResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTahunAjarans extends ManageRecords
{
    protected static string $resource = TahunAjaranResource::class;

    protected static ?string $breadcrumb = 'Tahun ajaran';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
