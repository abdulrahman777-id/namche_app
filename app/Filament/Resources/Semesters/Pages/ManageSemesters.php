<?php

namespace App\Filament\Resources\Semesters\Pages;

use App\Filament\Resources\Semesters\SemesterResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSemesters extends ManageRecords
{
    protected static string $resource = SemesterResource::class;

    protected static ?string $breadcrumb = 'Semester';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
