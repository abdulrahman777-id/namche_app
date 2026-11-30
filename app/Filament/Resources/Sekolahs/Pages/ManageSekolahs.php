<?php

namespace App\Filament\Resources\Sekolahs\Pages;

use App\Filament\Resources\Sekolahs\SekolahResource;
use App\Models\Sekolah;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSekolahs extends ManageRecords
{
    protected static string $resource = SekolahResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->visible(fn () => Sekolah::query()->doesntExist()),
        ];
    }
}
