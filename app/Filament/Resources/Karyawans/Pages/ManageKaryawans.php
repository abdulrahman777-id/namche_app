<?php

namespace App\Filament\Resources\Karyawans\Pages;

use App\Filament\Resources\Karyawans\KaryawanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageKaryawans extends ManageRecords
{
    protected static string $resource = KaryawanResource::class;

    /** Breadcrumb "Pengguna > Karyawan"; tanpa ini halaman Manage di dalam cluster berakhir kosong. */
    protected static ?string $breadcrumb = 'Karyawan';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
