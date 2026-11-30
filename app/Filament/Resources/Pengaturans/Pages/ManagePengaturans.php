<?php

namespace App\Filament\Resources\Pengaturans\Pages;

use App\Filament\Resources\Pengaturans\PengaturanResource;
use App\Models\Pengaturan;
use Filament\Resources\Pages\ManageRecords;

class ManagePengaturans extends ManageRecords
{
    protected static string $resource = PengaturanResource::class;

    public function mount(): void
    {
        parent::mount();

        // Pastikan setiap pengaturan yang dikenal punya baris agar dapat diedit.
        foreach (array_keys(PengaturanResource::definisi()) as $kunci) {
            Pengaturan::query()->firstOrCreate(['kunci' => $kunci]);
        }
    }
}
