<?php

namespace App\Filament\Resources\GuruMapels\Pages;

use App\Filament\Resources\GuruMapels\GuruMapelResource;
use Filament\Resources\Pages\ManageRecords;

class ManageGuruMapels extends ManageRecords
{
    protected static string $resource = GuruMapelResource::class;

    protected static ?string $breadcrumb = 'Guru mapel';
}
