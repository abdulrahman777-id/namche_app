<?php

namespace App\Filament\Resources\PenugasanBks\Pages;

use App\Filament\Resources\PenugasanBks\PenugasanBkResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePenugasanBks extends ManageRecords
{
    protected static string $resource = PenugasanBkResource::class;

    protected static ?string $breadcrumb = 'Guru BK per kelas';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
