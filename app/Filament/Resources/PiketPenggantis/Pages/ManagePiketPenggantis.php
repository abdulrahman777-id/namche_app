<?php

namespace App\Filament\Resources\PiketPenggantis\Pages;

use App\Filament\Resources\PiketPenggantis\PiketPenggantiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePiketPenggantis extends ManageRecords
{
    protected static string $resource = PiketPenggantiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
