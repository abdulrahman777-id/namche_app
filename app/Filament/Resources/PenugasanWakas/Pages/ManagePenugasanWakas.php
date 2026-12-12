<?php

namespace App\Filament\Resources\PenugasanWakas\Pages;

use App\Filament\Resources\PenugasanWakas\PenugasanWakaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePenugasanWakas extends ManageRecords
{
    protected static string $resource = PenugasanWakaResource::class;

    protected static ?string $breadcrumb = 'Wakil kepala sekolah';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
