<?php

namespace App\Filament\Resources\WaliKelas\Pages;

use App\Filament\Resources\WaliKelas\WaliKelasResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageWaliKelas extends ManageRecords
{
    protected static string $resource = WaliKelasResource::class;

    protected static ?string $breadcrumb = 'Wali kelas';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
